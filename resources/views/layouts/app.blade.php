<!DOCTYPE html>
<html lang="en">
<head>
    @php
        $siteName = config('app.name', 'Pivot');
        $defaultTitle = "{$siteName} — Feel it. Understand it. Pivot.";
        $defaultDescription = "Turn frustration into clarity and constructive action. Understand what sits beneath your feelings, build emotional intelligence, and choose a response that moves things forward.";
        $pageTitle = trim(html_entity_decode($__env->yieldContent('title', $defaultTitle), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $pageDescription = trim(html_entity_decode($__env->yieldContent('meta_description', $defaultDescription), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $pageRobots = trim(html_entity_decode($__env->yieldContent('meta_robots', 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $canonicalUrl = trim(html_entity_decode($__env->yieldContent('canonical', url()->current()), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $seoImageUrl = asset('images/seo.jpeg');
        $faviconUrl = asset('images/favicon.png');
        $logoUrl = file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : $faviconUrl;

        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'WebApplication',
            'name' => $siteName,
            'url' => route('overview'),
            'description' => $defaultDescription,
            'applicationCategory' => 'LifestyleApplication',
            'operatingSystem' => 'Web',
            'image' => $seoImageUrl,
            'logo' => $logoUrl,
            'offers' => [
                '@type' => 'Offer',
                'price' => '0',
                'priceCurrency' => 'USD',
            ],
        ];
    @endphp
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Primary SEO Meta Tags --}}
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="keywords" content="emotional intelligence, cognitive reframing, reflection journal, constructive response, emotional awareness, mindset pivot, personal growth">
    <meta name="author" content="{{ $siteName }}">
    <meta name="robots" content="{{ $pageRobots }}">
    <meta name="theme-color" content="#111111">
    <link rel="canonical" href="{{ $canonicalUrl }}">

    {{-- Favicons & App Manifest --}}
    <link rel="icon" type="image/png" sizes="512x512" href="{{ $faviconUrl }}">
    <link rel="shortcut icon" type="image/png" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" sizes="512x512" href="{{ $faviconUrl }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">

    {{-- Open Graph / Facebook / LinkedIn / WhatsApp --}}
    <meta property="og:type" content="website">
    <meta property="og:locale" content="en_US">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:image" content="{{ $seoImageUrl }}">
    <meta property="og:image:secure_url" content="{{ $seoImageUrl }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1600">
    <meta property="og:image:height" content="900">
    <meta property="og:image:alt" content="{{ $siteName }} — Emotional intelligence, in practice">

    {{-- Twitter / X Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ $canonicalUrl }}">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $seoImageUrl }}">
    <meta name="twitter:image:alt" content="{{ $siteName }} — Emotional intelligence, in practice">

    {{-- Structured Data (JSON-LD) --}}
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/pivot.css') }}">
</head>
<body>
<div class="pivot-shell">
    <header class="pivot-header">
        <div class="pivot-header-inner">
            <a href="{{ route('overview') }}" class="pivot-brand" aria-label="{{ $siteName }} home">
                @include('partials.logo')
            </a>

            <nav class="pivot-nav" aria-label="Primary navigation">
                <a
                    href="{{ route('overview') }}"
                    class="pivot-nav-link {{ ($activeNav ?? '') === 'overview' ? 'is-active' : '' }}"
                >
                    Overview
                </a>
                <a
                    href="{{ route('reflections.index') }}"
                    class="pivot-nav-link {{ ($activeNav ?? '') === 'reflections' ? 'is-active' : '' }}"
                >
                    My reflections
                </a>
            </nav>

            <div class="pivot-header-right">
                @auth
                    @php
                        $authUser = auth()->user();
                        $initials = collect(explode(' ', trim($authUser->name ?: 'P')))
                            ->filter()
                            ->take(2)
                            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
                            ->implode('');
                    @endphp
                    <div class="pivot-user-pill" title="{{ $authUser->name }} ({{ $authUser->email }})">
                        @if ($authUser->avatar)
                            <img
                                src="{{ $authUser->avatar }}"
                                alt="{{ $authUser->name }}"
                                class="pivot-avatar"
                                referrerpolicy="no-referrer"
                                onerror="this.style.display='none';this.nextElementSibling.style.display='inline-flex';"
                            >
                            <span class="pivot-avatar pivot-avatar-fallback" style="display:none;">{{ $initials }}</span>
                        @else
                            <span class="pivot-avatar pivot-avatar-fallback">{{ $initials }}</span>
                        @endif

                        <form method="POST" action="{{ route('auth.logout') }}" class="pivot-logout-form">
                            @csrf
                            <button type="submit" class="pivot-logout-btn">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                    <polyline points="16 17 21 12 16 7"/>
                                    <line x1="21" y1="12" x2="9" y2="12"/>
                                </svg>
                                <span>Sign out</span>
                            </button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('auth.google.redirect', ['intended' => '/' . ltrim(request()->path(), '/')]) }}" class="pivot-google-pill">
                        <svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.55-.2-2.27H12v4.3h6.45a5.52 5.52 0 0 1-2.39 3.62v3h3.87c2.26-2.08 3.56-5.15 3.56-8.65z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.91l-3.87-3c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.72-4.95H1.28v3.1A11.99 11.99 0 0 0 12 24z"/>
                            <path fill="#FBBC05" d="M5.28 14.29A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.57.38-2.29v-3.1H1.28A12 12 0 0 0 0 12c0 1.94.46 3.77 1.28 5.39l4-3.1z"/>
                            <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.59 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A11.99 11.99 0 0 0 1.28 6.61l4 3.1C6.23 6.86 8.88 4.75 12 4.75z"/>
                        </svg>
                        <span>Sign in with Google</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="pivot-main">
        @yield('content')
    </main>

    <footer class="pivot-footer">
        <div class="pivot-footer-inner">
            <span class="pivot-footer-brand">{{ strtolower($siteName) }}<span class="pivot-wordmark-dot">.</span></span>
            <span class="pivot-footer-center">Understand the feeling. Choose the response.</span>
            <span class="pivot-footer-right">Private practice, saved to your account.</span>
        </div>
    </footer>
</div>

<script src="{{ asset('js/pivot.js') }}"></script>
@stack('scripts')
</body>
</html>
