<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Reflection;
use App\Models\UsageLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public const SESSION_PENDING_PIVOT = 'pending_pivot';

    public const SESSION_PENDING_AUTO_SUBMIT = 'pending_auto_submit';

    public const SESSION_INTENDED_URL = 'auth_intended_url';

    /**
     * Store a guest's in-progress thought in the session before Google sign-in
     * so it is restored and auto-submitted immediately after authentication.
     */
    public function savePendingPivot(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', Rule::in(Reflection::CATEGORIES)],
            'original_text' => ['required', 'string', 'min:1', 'max:1500'],
        ]);

        $request->session()->put(self::SESSION_PENDING_PIVOT, [
            'category' => $validated['category'],
            'original_text' => $validated['original_text'],
            'saved_at' => now()->toIso8601String(),
        ]);
        $request->session()->put(self::SESSION_PENDING_AUTO_SUBMIT, true);

        if ($request->expectsJson()) {
            return response()->json([
                'saved' => true,
                'redirect_url' => route('auth.google.redirect'),
            ]);
        }

        return redirect()->route('auth.google.redirect');
    }

    /**
     * Redirect the user to Google's OAuth consent screen.
     */
    public function redirect(Request $request): RedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()
                ->route($request->session()->has(self::SESSION_PENDING_PIVOT) ? 'pivot.create' : 'overview')
                ->with('auth_error', 'Google Sign-In is not configured yet. Please set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in your .env file.');
        }

        $intended = $request->query('intended');
        if (is_string($intended) && str_starts_with($intended, '/') && ! str_starts_with($intended, '//')) {
            $request->session()->put(self::SESSION_INTENDED_URL, $intended);
        }

        return Socialite::driver('google')
            ->redirectUrl($this->callbackUrl())
            ->redirect();
    }

    /**
     * Handle the OAuth callback from Google (seamless signup + sign-in).
     */
    public function callback(Request $request): RedirectResponse
    {
        $hasPending = $request->session()->has(self::SESSION_PENDING_PIVOT);

        if ($request->filled('error')) {
            return redirect()
                ->route($hasPending ? 'pivot.create' : 'overview')
                ->with('auth_error', 'Google Sign-In was cancelled. Your thought is still safe.');
        }

        try {
            $googleUser = Socialite::driver('google')
                ->redirectUrl($this->callbackUrl())
                ->user();
        } catch (Throwable $e) {
            Log::warning('Google OAuth callback failed.', ['message' => $e->getMessage()]);

            return redirect()
                ->route($hasPending ? 'pivot.create' : 'overview')
                ->with('auth_error', 'We could not complete Google Sign-In. Please try again.');
        }

        $email = $googleUser->getEmail();
        $googleId = (string) $googleUser->getId();

        if (! $email || ! $googleId) {
            return redirect()
                ->route($hasPending ? 'pivot.create' : 'overview')
                ->with('auth_error', 'Google did not provide an email address for this account.');
        }

        $now = now();
        $user = User::query()
            ->where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        $isNewUser = $user === null;

        if ($isNewUser) {
            $user = User::create([
                'name' => $googleUser->getName() ?: strstr($email, '@', true) ?: 'Pivot User',
                'email' => $email,
                'google_id' => $googleId,
                'avatar' => $googleUser->getAvatar(),
                'email_verified_at' => $now,
                'login_count' => 1,
                'last_login_at' => $now,
                'last_active_at' => $now,
            ]);
        } else {
            $user->forceFill([
                'google_id' => $googleId,
                'name' => $googleUser->getName() ?: $user->name,
                'avatar' => $googleUser->getAvatar() ?: $user->avatar,
                'email_verified_at' => $user->email_verified_at ?? $now,
                'login_count' => ($user->login_count ?? 0) + 1,
                'last_login_at' => $now,
                'last_active_at' => $now,
            ])->save();
        }

        // Preserve pending draft and intended URL across session regeneration
        $pendingPivot = $request->session()->get(self::SESSION_PENDING_PIVOT);
        $pendingAutoSubmit = (bool) $request->session()->get(self::SESSION_PENDING_AUTO_SUBMIT, false);
        $intendedUrl = $request->session()->pull(self::SESSION_INTENDED_URL);

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        if (is_array($pendingPivot)) {
            $request->session()->put(self::SESSION_PENDING_PIVOT, $pendingPivot);
            $request->session()->put(self::SESSION_PENDING_AUTO_SUBMIT, $pendingAutoSubmit);
        }

        UsageLog::create([
            'user_id' => $user->id,
            'event_type' => $isNewUser ? 'signup' : 'login',
            'status' => 'success',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => [
                'provider' => 'google',
                'had_pending_pivot' => is_array($pendingPivot),
            ],
        ]);

        if (is_array($pendingPivot) && $pendingAutoSubmit) {
            return redirect()->route('pivot.create', ['auto_submit' => 1]);
        }

        if (is_string($intendedUrl) && str_starts_with($intendedUrl, '/') && ! str_starts_with($intendedUrl, '//')) {
            return redirect()->to($intendedUrl);
        }

        return redirect()->route('overview');
    }

    /**
     * Sign out the currently authenticated user.
     */
    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            $user->forceFill(['last_active_at' => now()])->save();

            UsageLog::create([
                'user_id' => $user->id,
                'event_type' => 'logout',
                'status' => 'success',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'logged_out' => true,
                'redirect_url' => route('overview'),
            ]);
        }

        return redirect()->route('overview');
    }

    /**
     * Return current authentication state and any pending draft for the frontend.
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'authenticated' => $user !== null,
            'user' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatar,
            ] : null,
            'pending_pivot' => $request->session()->get(self::SESSION_PENDING_PIVOT),
            'pending_auto_submit' => (bool) $request->session()->get(self::SESSION_PENDING_AUTO_SUBMIT, false),
        ]);
    }

    private function callbackUrl(): string
    {
        $configured = config('services.google.redirect');

        return is_string($configured) && $configured !== ''
            ? $configured
            : route('auth.google.callback');
    }
}
