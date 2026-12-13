<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Models\Reflection;
use App\Models\UsageLog;
use App\Services\GeminiPivotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class ReflectionController extends Controller
{
    /**
     * Process a user's thought through the Gemini API, persist it in MySQL, and log usage.
     */
    public function store(Request $request, GeminiPivotService $gemini): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', Rule::in(Reflection::CATEGORIES)],
            'original_text' => ['required', 'string', 'min:1', 'max:1500'],
        ]);

        $user = $request->user();
        $category = $validated['category'];
        $originalText = trim($validated['original_text']);

        // Prevent accidental auto-submit loops if an error occurs
        $request->session()->forget(GoogleAuthController::SESSION_PENDING_AUTO_SUBMIT);

        try {
            $result = $gemini->pivot($category, $originalText);
        } catch (Throwable $e) {
            Log::error('Pivot Gemini processing failed.', [
                'user_id' => $user->id,
                'category' => $category,
                'error' => $e->getMessage(),
            ]);

            UsageLog::create([
                'user_id' => $user->id,
                'event_type' => 'pivot_error',
                'category' => $category,
                'model' => config('services.gemini.model', 'gemini-4-hydrogen'),
                'input_chars' => mb_strlen($originalText),
                'status' => 'error',
                'error_message' => $e->getMessage(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return redirect()
                ->route('pivot.create')
                ->withInput($validated)
                ->with('pivot_error', $e->getMessage());
        }

        $data = $result['data'];

        $reflection = Reflection::create([
            'user_id' => $user->id,
            'category' => $category,
            'original_text' => $originalText,
            'feeling' => $data['feeling'],
            'what_matters_beneath' => $data['what_matters_beneath'],
            'action_statement' => $data['action_statement'],
            'one_next_step' => $data['one_next_step'],
            'insight' => $data['insight'],
            'is_completed' => false,
            'completed_at' => null,
        ]);

        $user->forceFill(['last_active_at' => now()])->save();

        UsageLog::create([
            'user_id' => $user->id,
            'reflection_id' => $reflection->id,
            'event_type' => 'pivot_created',
            'category' => $category,
            'model' => $result['model'],
            'input_chars' => mb_strlen($originalText),
            'prompt_tokens' => $result['prompt_tokens'],
            'output_tokens' => $result['output_tokens'],
            'total_tokens' => $result['total_tokens'],
            'latency_ms' => $result['latency_ms'],
            'status' => 'success',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $request->session()->forget(GoogleAuthController::SESSION_PENDING_PIVOT);

        return redirect()->route('pivot.result', $reflection);
    }

    /**
     * Toggle a reflection's action completion status (done <-> undone).
     */
    public function toggleComplete(Request $request, Reflection $reflection): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $reflection->user_id === $user->id, 403);

        $nowCompleted = ! $reflection->is_completed;
        $reflection->forceFill([
            'is_completed' => $nowCompleted,
            'completed_at' => $nowCompleted ? now() : null,
        ])->save();

        $user->forceFill(['last_active_at' => now()])->save();

        UsageLog::create([
            'user_id' => $user->id,
            'reflection_id' => $reflection->id,
            'event_type' => $nowCompleted ? 'action_completed' : 'action_reopened',
            'category' => $reflection->category,
            'status' => 'success',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $reflection->id,
                'is_completed' => $reflection->is_completed,
                'completed_at' => $reflection->completed_at?->toIso8601String(),
            ]);
        }

        return redirect()->route('reflections.show', $reflection);
    }

    /**
     * Permanently clear all reflections belonging to the authenticated user.
     */
    public function clearAll(Request $request): RedirectResponse
    {
        $user = $request->user();
        $deletedCount = $user->reflections()->count();

        $user->reflections()->delete();
        $user->forceFill(['last_active_at' => now()])->save();

        UsageLog::create([
            'user_id' => $user->id,
            'event_type' => 'reflections_cleared',
            'status' => 'success',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'deleted_count' => $deletedCount,
            ],
        ]);

        return redirect()->route('reflections.index');
    }
}
