@extends('layouts.app')

@section('title', "Here's another way to approach it — " . config('app.name', 'Pivot'))
@section('meta_description', 'A constructive response, underlying need, and practical next step for your reflection.')
@section('meta_robots', 'noindex, nofollow')

@section('content')
@php
    $donationUrl = config('services.pivot.donation_url');
    $hasDonationUrl = is_string($donationUrl) && trim($donationUrl) !== '';
@endphp

<div class="container-result">
    <a href="{{ route('overview') }}" class="back-link">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="19" y1="12" x2="5" y2="12"/>
            <polyline points="12 19 5 12 12 5"/>
        </svg>
        <span>Back to overview</span>
    </a>

    <div class="result-header">
        <p class="eyebrow">A more constructive response</p>
        <h1 class="page-title">Here's another way<br>to approach it.</h1>
        <p class="page-subtitle">Keep the feeling. Change what you do with it.</p>
    </div>

    <div class="result-grid">
        <div>
            <div class="card result-main-card">
                <div class="result-section">
                    <span class="card-label">What you may be feeling</span>
                    <h2 class="result-feeling">{{ $reflection->feeling }}</h2>
                </div>

                <div class="result-section">
                    <span class="card-label">What matters beneath it</span>
                    <p class="result-beneath">{{ $reflection->what_matters_beneath }}</p>
                </div>

                <div class="action-statement-box">
                    <span class="card-label">Try an action statement</span>
                    <p class="action-statement-quote" id="action-statement-text">&ldquo;{{ $reflection->action_statement }}&rdquo;</p>
                    <button
                        type="button"
                        class="copy-statement-btn"
                        data-copy-statement="{{ $reflection->action_statement }}"
                    >
                        Copy statement
                    </button>
                </div>

                <div class="next-step-block">
                    <span class="card-label">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="7" y1="7" x2="17" y2="17"/>
                            <polyline points="17 7 17 17 7 17"/>
                        </svg>
                        <span>One next step</span>
                    </span>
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
            </div>

            <div class="result-actions-row">
                <a href="{{ route('overview') }}" class="btn-secondary">View my progress</a>
                <a href="{{ route('pivot.create') }}" class="btn-primary">
                    <span>Pivot another thought</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                </a>
            </div>

            <a
                href="{{ $hasDonationUrl ? $donationUrl : '#' }}"
                @if ($hasDonationUrl) target="_blank" rel="noopener noreferrer" @endif
                class="donation-note-link"
            >
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                </svg>
                <span>Enjoying this? Consider making a donation to the developers</span>
            </a>
        </div>

        <aside class="card original-words-card" aria-label="Your original words">
            <span class="card-label">Your original words</span>
            <p class="original-words-text">{{ $reflection->original_text }}</p>
            <span class="category-tag">{{ $reflection->category }}</span>
        </aside>
    </div>
</div>
@endsection
