@extends('layouts.app')

@section('title', 'A closer look — ' . config('app.name', 'Pivot'))
@section('meta_description', 'Review the feeling, underlying need, action statement, and next step from your reflection.')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="container-narrow">
    <div class="journal-header-row">
        <div>
            <p class="eyebrow">Your personal journal</p>
            <h1 class="page-title">A closer look.</h1>
            <p class="page-subtitle">Notice the feeling, the need, and the action you chose.</p>
        </div>

        <a href="{{ route('pivot.create') }}" class="btn-secondary">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"/>
                <line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            <span>New reflection</span>
        </a>
    </div>

    <article class="card detail-card">
        <a href="{{ route('reflections.index') }}" class="detail-back-link">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"/>
                <polyline points="12 19 5 12 12 5"/>
            </svg>
            <span>All reflections</span>
        </a>

        <div class="detail-meta">
            {{ $reflection->category }} &middot; {{ $reflection->created_at->format('M j') }}
        </div>

        <div class="detail-two-col">
            <div>
                <span class="card-label">What you said</span>
                <p class="detail-col-text">{{ $reflection->original_text }}</p>
            </div>
            <div>
                <span class="card-label">What you may be feeling</span>
                <p class="detail-col-text">{{ $reflection->feeling }}</p>
            </div>
        </div>

        <div class="action-statement-box">
            <span class="card-label">Your action statement</span>
            <p class="action-statement-quote">&ldquo;{{ $reflection->action_statement }}&rdquo;</p>
        </div>

        <div class="detail-next-step">
            <span class="card-label">One next step</span>
            <p class="next-step-text">{{ $reflection->one_next_step }}</p>
        </div>

        <div class="insight-callout">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/>
                <path d="M9 18h6"/>
                <path d="M10 22h4"/>
            </svg>
            <span>{{ $reflection->insight }}</span>
        </div>

        <div class="detail-action-row">
            <form method="POST" action="{{ route('reflections.toggle', $reflection) }}" id="toggle-action-form" style="margin: 0;">
                @csrf
                @method('PATCH')
                <button
                    type="submit"
                    id="toggle-action-btn"
                    class="{{ $reflection->is_completed ? 'btn-completed' : 'btn-primary' }}"
                    data-completed="{{ $reflection->is_completed ? '1' : '0' }}"
                >
                    @if ($reflection->is_completed)
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        <span>Action completed</span>
                    @else
                        <span>Mark action as done</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>
                    @endif
                </button>
            </form>
        </div>
    </article>
</div>
@endsection
