@extends('layouts.app')

@section('title', "What's bothering you? — " . config('app.name', 'Pivot'))
@section('meta_description', "Write what's on your mind without editing or judgement. Identify what matters beneath the frustration and get a constructive action statement and next step.")
@section('canonical', route('pivot.create'))

@section('content')
@php
    $selectedCategory = old('category', $pendingPivot['category'] ?? 'Work');
    $initialText = old('original_text', $pendingPivot['original_text'] ?? '');
    $initialLen = mb_strlen($initialText);
    $isAuthenticated = auth()->check();
    $shouldAutoSubmit = $isAuthenticated && $pendingAutoSubmit && $initialText !== '';
@endphp

<div class="container-narrow">
    <a href="{{ route('overview') }}" class="back-link">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="19" y1="12" x2="5" y2="12"/>
            <polyline points="12 19 5 12 12 5"/>
        </svg>
        <span>Back to overview</span>
    </a>

    @if (session('auth_error'))
        <div class="pivot-alert" role="alert">
            <span>{{ session('auth_error') }}</span>
            <button type="button" class="pivot-alert-close" data-dismiss-alert aria-label="Dismiss">&times;</button>
        </div>
    @endif

    @if (session('pivot_error'))
        <div class="pivot-alert" role="alert">
            <span>{{ session('pivot_error') }}</span>
            <button type="button" class="pivot-alert-close" data-dismiss-alert aria-label="Dismiss">&times;</button>
        </div>
    @endif

    <div id="pivot-inline-error" class="pivot-alert" role="alert" style="display: none;">
        <span id="pivot-inline-error-text"></span>
        <button type="button" class="pivot-alert-close" data-dismiss-alert aria-label="Dismiss">&times;</button>
    </div>

    <div class="input-header">
        <p class="eyebrow">A moment of awareness</p>
        <h1 class="page-title">What's bothering you?</h1>
        <p class="page-subtitle">Write it as it comes. No editing, no judgement. Start with the honest version.</p>
    </div>

    <form
        id="pivot-form"
        class="card input-card"
        method="POST"
        action="{{ route('pivot.store') }}"
        data-authenticated="{{ $isAuthenticated ? '1' : '0' }}"
        data-pending-url="{{ route('auth.pending-pivot') }}"
        data-google-redirect="{{ route('auth.google.redirect') }}"
        data-auto-submit="{{ $shouldAutoSubmit ? '1' : '0' }}"
    >
        @csrf

        <div class="field-group">
            <label class="field-label">Where is it happening?</label>
            <input type="hidden" name="category" id="pivot-category-input" value="{{ $selectedCategory }}">
            <div class="category-pills" role="radiogroup" aria-label="Where is it happening?">
                @foreach ($categories as $category)
                    <button
                        type="button"
                        class="category-pill {{ $selectedCategory === $category ? 'is-selected' : '' }}"
                        data-category-pill="{{ $category }}"
                        aria-pressed="{{ $selectedCategory === $category ? 'true' : 'false' }}"
                    >
                        {{ $category }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="field-group" style="margin-bottom: 0;">
            <label for="pivot-thought-input" class="field-label">Say what's on your mind</label>
            <textarea
                id="pivot-thought-input"
                name="original_text"
                class="thought-textarea"
                maxlength="1500"
                placeholder="I'm frustrated because..."
                required
            >{{ $initialText }}</textarea>
        </div>

        <div class="input-card-footer">
            <span class="char-counter" id="pivot-char-counter">{{ $initialLen }}/1500</span>

            <button
                type="submit"
                id="pivot-submit-btn"
                class="btn-primary"
                @if (trim($initialText) === '') disabled @endif
            >
                <span class="btn-label-idle" style="display: inline-flex; align-items: center; gap: 8px;">
                    <span>Help me pivot</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>
                        <path d="M5 3v4"/>
                        <path d="M19 17v4"/>
                        <path d="M3 5h4"/>
                        <path d="M17 19h4"/>
                    </svg>
                </span>
                <span class="btn-label-loading" style="display: none; align-items: center; gap: 8px;">
                    <svg class="icon-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/>
                        <path d="M21 3v5h-5"/>
                    </svg>
                    <span>Listening...</span>
                </span>
            </button>
        </div>
    </form>

    <p class="privacy-note">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
        </svg>
        <span>Your reflections are saved securely to your account. Your text is sent securely for AI processing when you ask for a pivot.</span>
    </p>
</div>

{{-- Option B Google Sign-In Gate Modal --}}
<div id="google-signin-modal" class="pivot-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="google-signin-modal-title">
    <div class="pivot-modal">
        <div class="pivot-modal-badge">
            @include('partials.logo')
        </div>
        <h2 id="google-signin-modal-title" class="pivot-modal-title">Sign in to get your pivot</h2>
        <p class="pivot-modal-text">
            Your thought is safe and ready. Sign in with Google to process your reflection—we'll submit it automatically the moment you return.
        </p>
        <button type="button" id="modal-google-continue-btn" class="pivot-modal-google-btn">
            <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.55-.2-2.27H12v4.3h6.45a5.52 5.52 0 0 1-2.39 3.62v3h3.87c2.26-2.08 3.56-5.15 3.56-8.65z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.91l-3.87-3c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.72-4.95H1.28v3.1A11.99 11.99 0 0 0 12 24z"/>
                <path fill="#FBBC05" d="M5.28 14.29A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.57.38-2.29v-3.1H1.28A12 12 0 0 0 0 12c0 1.94.46 3.77 1.28 5.39l4-3.1z"/>
                <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.59 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A11.99 11.99 0 0 0 1.28 6.61l4 3.1C6.23 6.86 8.88 4.75 12 4.75z"/>
            </svg>
            <span>Continue with Google</span>
        </button>
        <button type="button" class="pivot-modal-cancel-link" data-close-modal="google-signin-modal">
            Keep editing
        </button>
    </div>
</div>
@endsection
