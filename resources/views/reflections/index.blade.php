@extends('layouts.app')

@section('title', 'My reflections — ' . config('app.name', 'Pivot'))
@section('meta_description', 'Your personal journal of emotional awareness: revisit what you noticed, the actions you chose, and the steps you completed.')
@section('canonical', route('reflections.index'))

@section('content')
<div class="container-narrow">
    <div class="journal-header-row">
        <div>
            <p class="eyebrow">Your personal journal</p>
            <h1 class="page-title">Your reflections.</h1>
            <p class="page-subtitle">A record of what you noticed and how you chose to respond.</p>
        </div>

        <a href="{{ route('pivot.create') }}" class="btn-secondary">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"/>
                <line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            <span>New reflection</span>
        </a>
    </div>

    @if ($reflections->isEmpty())
        <div class="card empty-journal-card">
            <div class="empty-journal-icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                    <path d="M3 3v5h5"/>
                    <path d="M12 7v5l4 2"/>
                </svg>
            </div>
            <h2 class="empty-journal-title">Your journal starts with one honest thought.</h2>
            <p class="empty-journal-text">Each reflection helps you notice what you feel and decide what to do next.</p>
            <a href="{{ route('pivot.create') }}" class="btn-primary">
                <span>Write your first reflection</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12"/>
                    <polyline points="12 5 19 12 12 19"/>
                </svg>
            </a>
        </div>
    @else
        <div class="reflections-list">
            @foreach ($reflections as $reflection)
                <a href="{{ route('reflections.show', $reflection) }}" class="card reflection-list-card">
                    <div class="reflection-card-top">
                        <span class="category-tag">{{ $reflection->category }}</span>
                        <span class="reflection-date">{{ $reflection->created_at->format('M j') }}</span>
                    </div>

                    <div class="reflection-card-mid">
                        <p class="reflection-card-statement">{{ $reflection->action_statement }}</p>
                        <svg class="reflection-card-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="9 18 15 12 9 6"/>
                        </svg>
                    </div>

                    <p class="reflection-card-meta">
                        <span>{{ $reflection->feeling }}</span>
                        <span>&middot;</span>
                        @if ($reflection->is_completed)
                            <span class="reflection-status-done">Action completed</span>
                        @else
                            <span>Reflection saved</span>
                        @endif
                    </p>
                </a>
            @endforeach
        </div>

        <div class="clear-all-row">
            <button type="button" class="clear-all-btn" data-open-modal="clear-reflections-modal">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="3 6 5 6 21 6"/>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    <line x1="10" y1="11" x2="10" y2="17"/>
                    <line x1="14" y1="11" x2="14" y2="17"/>
                </svg>
                <span>Clear all reflections</span>
            </button>
        </div>
    @endif
</div>

{{-- Clear All Reflections Confirmation Modal --}}
<div id="clear-reflections-modal" class="pivot-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="clear-modal-title">
    <div class="pivot-modal">
        <h2 id="clear-modal-title" class="pivot-modal-title">Clear all reflections?</h2>
        <p class="pivot-modal-text">
            This will permanently delete all saved reflections from your journal. This action cannot be undone.
        </p>
        <div class="pivot-modal-actions">
            <button type="button" class="btn-secondary" data-close-modal="clear-reflections-modal">Cancel</button>
            <form method="POST" action="{{ route('reflections.clear') }}" style="margin: 0;">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-primary">Clear all</button>
            </form>
        </div>
    </div>
</div>
@endsection
