<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Models\Reflection;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PivotViewController extends Controller
{
    public function overview(Request $request): View
    {
        $user = $request->user();

        if (! $user) {
            return view('overview', [
                'activeNav' => 'overview',
                'loggedToday' => 0,
                'practiceStreak' => 0,
                'actionsTaken' => 0,
                'weeklyRhythm' => $this->buildWeeklyRhythm(collect()),
                'commonThemes' => [],
                'lastReflection' => null,
            ]);
        }

        $reflections = $user->reflections()->latest()->get();
        $today = Carbon::today();

        $loggedToday = $reflections
            ->filter(fn (Reflection $r) => $r->created_at->isSameDay($today))
            ->count();

        $actionsTaken = $reflections
            ->where('is_completed', true)
            ->count();

        $practiceStreak = $this->calculateStreak($reflections, $today);
        $weeklyRhythm = $this->buildWeeklyRhythm($reflections);

        $commonThemes = $reflections
            ->groupBy('category')
            ->map(fn (Collection $items, string $category) => [
                'category' => $category,
                'count' => $items->count(),
            ])
            ->sortByDesc('count')
            ->values()
            ->all();

        return view('overview', [
            'activeNav' => 'overview',
            'loggedToday' => $loggedToday,
            'practiceStreak' => $practiceStreak,
            'actionsTaken' => $actionsTaken,
            'weeklyRhythm' => $weeklyRhythm,
            'commonThemes' => $commonThemes,
            'lastReflection' => $reflections->first(),
        ]);
    }

    public function create(Request $request): View
    {
        $pendingPivot = $request->session()->get(GoogleAuthController::SESSION_PENDING_PIVOT);
        $pendingAutoSubmit = $request->boolean('auto_submit')
            && (bool) $request->session()->get(GoogleAuthController::SESSION_PENDING_AUTO_SUBMIT, false);

        return view('pivot.create', [
            'activeNav' => '',
            'categories' => Reflection::CATEGORIES,
            'pendingPivot' => is_array($pendingPivot) ? $pendingPivot : null,
            'pendingAutoSubmit' => $pendingAutoSubmit,
        ]);
    }

    public function result(Request $request, Reflection $reflection): View
    {
        abort_unless($request->user() && $reflection->user_id === $request->user()->id, 403);

        return view('pivot.result', [
            'activeNav' => '',
            'reflection' => $reflection,
        ]);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $reflections = $user
            ? $user->reflections()->latest()->get()
            : collect();

        return view('reflections.index', [
            'activeNav' => 'reflections',
            'reflections' => $reflections,
        ]);
    }

    public function show(Request $request, Reflection $reflection): View
    {
        abort_unless($request->user() && $reflection->user_id === $request->user()->id, 403);

        return view('reflections.show', [
            'activeNav' => 'reflections',
            'reflection' => $reflection,
        ]);
    }

    /**
     * Build the 7-day bar chart ending today.
     *
     * @param  Collection<int, Reflection>  $reflections
     * @return array<int, array{date: string, label: string, count: int}>
     */
    private function buildWeeklyRhythm(Collection $reflections): array
    {
        $countsByDate = $reflections
            ->groupBy(fn (Reflection $r) => $r->created_at->toDateString())
            ->map->count();

        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $key = $day->toDateString();
            $days[] = [
                'date' => $key,
                'label' => $day->format('D'),
                'count' => (int) ($countsByDate[$key] ?? 0),
            ];
        }

        return $days;
    }

    /**
     * Count consecutive days ending today (or yesterday if nothing logged yet today)
     * with at least one reflection.
     *
     * @param  Collection<int, Reflection>  $reflections
     */
    private function calculateStreak(Collection $reflections, Carbon $today): int
    {
        if ($reflections->isEmpty()) {
            return 0;
        }

        $dates = $reflections
            ->map(fn (Reflection $r) => $r->created_at->toDateString())
            ->unique()
            ->flip();

        $cursor = $today->copy();
        if (! $dates->has($cursor->toDateString())) {
            $cursor->subDay();
            if (! $dates->has($cursor->toDateString())) {
                return 0;
            }
        }

        $streak = 0;
        while ($dates->has($cursor->toDateString())) {
            $streak++;
            $cursor->subDay();
        }

        return $streak;
    }
}
