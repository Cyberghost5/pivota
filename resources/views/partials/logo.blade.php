@php
    $svgLogoPath = public_path('images/logo.svg');
    $pngLogoPath = public_path('images/logo.png');
    $customLogoUrl = null;

    if (file_exists($svgLogoPath)) {
        $customLogoUrl = asset('images/logo.svg');
    } elseif (file_exists($pngLogoPath)) {
        $customLogoUrl = asset('images/logo.png');
    }
@endphp

@if ($customLogoUrl)
    <img src="{{ $customLogoUrl }}" alt="{{ config('app.name', 'Pivot') }}" class="pivot-logo-img" width="78" height="44" decoding="async">
@else
    {{-- Logo placeholder: upload your logo to public/images/logo.svg or public/images/logo.png to replace automatically --}}
    <span class="pivot-logo-badge" aria-hidden="true">P</span>
    <span class="pivot-wordmark">pivot<span class="pivot-wordmark-dot">.</span></span>
@endif
