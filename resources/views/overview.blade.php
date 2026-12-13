@extends('layouts.app')

@section('title', 'Pivota - Feel it. Understand it. Pivot.')
@section('meta_description', "You don't have to stop expressing dissatisfaction. Understand what sits beneath your feelings and turn them into constructive responses that move things forward.")
@section('canonical', route('overview'))

@section('content')
<div class="container-overview">
    @if (session('auth_error'))
        <div class="pivot-alert" role="alert">
            <span>{{ session('auth_error') }}</span>
            <button type="button" class="pivot-alert-close" data-dismiss-alert aria-label="Dismiss">&times;</button>
        </div>
    @endif

    <section class="hero-section">
        <p class="eyebrow">
            <span class="eyebrow-rule" aria-hidden="true"></span>
            <span>Emotional intelligence, in practice</span>
        </p>

        <h1 class="hero-title">
            Feel it.
            <span class="hero-title-muted">Understand it.</span>
            <span class="hero-title-muted">Pivot.</span>
        </h1>

        <p class="hero-subtitle">
            You don't have to stop expressing dissatisfaction. Learn to understand what sits beneath it, and turn it into a response that moves things forward.
        </p>

        <a href="{{ route('pivot.create') }}" class="btn-primary">
            <span>Pivot a thought</span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="5" y1="12" x2="19" y2="12"/>
                <polyline points="12 5 19 12 12 19"/>
            </svg>
        </a>
    </section>

    <section class="stats-grid" aria-label="Practice summary">
        <div class="card stat-card">
            <div class="card-label">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                </svg>
                <span>Logged today</span>
            </div>
            <div class="stat-value-row">
                <span class="stat-value">{{ $loggedToday }}</span>
            </div>
            <p class="stat-caption">Reflections today</p>
        </div>

        <div class="card stat-card">
            <div class="card-label">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>
                </svg>
                <span>Practice streak</span>
            </div>
            <div class="stat-value-row">
                <span class="stat-value">{{ $practiceStreak }}</span>
                <span class="stat-unit">days</span>
            </div>
            <p class="stat-caption">Consecutive days of awareness</p>
        </div>

        <div class="card stat-card">
            <div class="card-label">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="m9 12 2 2 4-4"/>
                </svg>
                <span>Actions taken</span>
            </div>
            <div class="stat-value-row">
                <span class="stat-value">{{ $actionsTaken }}</span>
            </div>
            <p class="stat-caption">Steps you've marked complete</p>
        </div>
    </section>

    <section class="insights-grid" aria-label="Patterns and themes">
        <div class="card insight-card">
            <div class="insight-card-top">
                <span class="card-label">Your patterns</span>
                <span class="insight-meta">Last 7 days</span>
            </div>
            <h2 class="insight-heading">Notice your rhythm.</h2>

            @php
                $maxDayCount = max(1, collect($weeklyRhythm)->max('count') ?? 0);
            @endphp

            <div class="rhythm-chart" role="img" aria-label="Reflections over the last 7 days">
                @foreach ($weeklyRhythm as $day)
                    <div class="rhythm-col">
                        <div class="rhythm-bar-wrap">
                            @if ($day['count'] > 0)
                                <span class="rhythm-count">{{ $day['count'] }}</span>
                                <div
                                    class="rhythm-bar"
                                    style="height: {{ max(18, (int) round(($day['count'] / $maxDayCount) * 62)) }}px;"
                                ></div>
                            @else
                                <div class="rhythm-dash"></div>
                            @endif
                        </div>
                        <span class="rhythm-day">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>

            <p class="rhythm-caption">
                This is awareness data, not a score. A higher count isn't a failure. The goal is to understand your patterns and choose your response.
            </p>
        </div>

        <div class="card insight-card">
            <div class="insight-card-top">
                <span class="card-label">What's on your mind</span>
            </div>
            <h2 class="insight-heading">Common themes.</h2>

            @if (count($commonThemes) === 0)
                <div class="themes-empty">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/>
                        <path d="M9 18h6"/>
                        <path d="M10 22h4"/>
                    </svg>
                    <p>Your themes will appear here as you reflect.</p>
                </div>
            @else
                <ul class="themes-list">
                    @foreach ($commonThemes as $theme)
                        <li class="themes-item">
                            <span class="themes-item-name">{{ $theme['category'] }}</span>
                            <span class="themes-item-count">{{ $theme['count'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            <a href="{{ route('reflections.index') }}" class="explore-link">
                <span>Explore reflections</span>
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12"/>
                    <polyline points="12 5 19 12 12 19"/>
                </svg>
            </a>
        </div>
    </section>

    @if ($lastReflection)
        <a href="{{ route('reflections.show', $lastReflection) }}" class="card last-reflection-card">
            <div class="last-reflection-body">
                <span class="card-label">Last reflection</span>
                <p class="last-reflection-statement">{{ $lastReflection->action_statement }}</p>
                <p class="last-reflection-meta">
                    {{ $lastReflection->feeling }} &middot; {{ $lastReflection->category }} &middot; {{ $lastReflection->created_at->format('M j') }}
                </p>
            </div>
            <span class="circle-arrow-btn" aria-hidden="true">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"/>
                    <polyline points="12 5 19 12 12 19"/>
                </svg>
            </span>
        </a>
    @endif

    <p class="overview-quote">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
        </svg>
        <span>Growth isn't about never feeling frustrated. It's about what you do with that feeling.</span>
    </p>
</div>
@endsection
