@props(['seo' => null])
@php
    $seo ??= new \App\Support\Seo();
    $themes = app(\App\Services\ThemeService::class);
    $favicon = $identity->logo('favicon');
    $themeTokens = $themes->tokens($currentTheme);
@endphp
<!DOCTYPE html>
<html lang="{{ $settings['site_locale'] ?? 'fr' }}" @if($themeTokens['color_scheme'] === 'dark') data-theme="dark" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seo->fullTitle() }}</title>
    <meta name="description" content="{{ $seo->metaDescription() }}">
    <link rel="canonical" href="{{ $seo->canonicalUrl() }}">
    @if ($seo->noindex || $themePreview || ! \App\Support\Settings::bool('seo_indexing'))<meta name="robots" content="noindex, nofollow">@endif
    @if ($settings['google_site_verification'] ?? null)<meta name="google-site-verification" content="{{ $settings['google_site_verification'] }}">@endif
    @if ($settings['bing_site_verification'] ?? null)<meta name="msvalidate.01" content="{{ $settings['bing_site_verification'] }}">@endif
    <meta property="og:site_name" content="{{ $settings['site_name'] }}">
    <meta property="og:locale" content="{{ ($settings['site_locale'] ?? 'fr') === 'en' ? 'en_US' : 'fr_FR' }}">
    <meta property="og:type" content="{{ $seo->type }}">
    <meta property="og:title" content="{{ $seo->title ?? $settings['site_name'].' | '.$settings['site_full_name'] }}">
    <meta property="og:description" content="{{ $seo->metaDescription() }}">
    <meta property="og:url" content="{{ $seo->canonicalUrl() }}">
    <meta property="og:image" content="{{ $seo->imageUrl() }}">
    @if ($seo->publishedAt)<meta property="article:published_time" content="{{ $seo->publishedAt }}">@endif
    <meta name="twitter:card" content="summary_large_image">

    @if ($favicon)
        @if (($favicon['type'] ?? '') === 'svg')<link rel="icon" href="{{ \App\Support\Media::fileUrl($favicon['path']) }}" type="image/svg+xml">@endif
        @isset($favicon['png32'])<link rel="icon" href="{{ \App\Support\Media::fileUrl($favicon['png32']) }}" sizes="32x32" type="image/png">@endisset
        @isset($favicon['png180'])<link rel="apple-touch-icon" href="{{ \App\Support\Media::fileUrl($favicon['png180']) }}">@endisset
    @else
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @endif
    <meta name="theme-color" content="{{ $themeTokens['color_scheme'] === 'dark' ? $themeTokens['dark_background'] : $themeTokens['color_primary'] }}">
    @if ($themeTokens['color_scheme'] === 'auto')<meta name="color-scheme" content="light dark">@endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Thème de l'entreprise (Site web › Apparence), appliqué sans redéploiement --}}
    <style nonce="{{ Vite::cspNonce() }}" id="theme-vars">{!! $themeCss !!}</style>
    <script nonce="{{ Vite::cspNonce() }}">try{if(sessionStorage.getItem('wx-splash'))document.documentElement.classList.add('splash-seen')}catch(e){}</script>
    <noscript><style nonce="{{ Vite::cspNonce() }}">.site-splash{display:none}</style></noscript>
    <script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! $seo->jsonLdScript() !!}</script>
</head>
<body class="flex min-h-screen flex-col" @if($themePreview) data-theme-preview @endif>
    @module('public_splash')@include('partials.splash')@endmodule
    <a class="skip-link" href="#contenu">Aller au contenu principal</a>
    @include('partials.header')

    <main id="contenu" tabindex="-1" class="flex-1 focus:shadow-none">
        {{ $slot }}
    </main>

    @include('partials.footer')
    @module('contact_widget')@include('partials.contact-widget')@endmodule

    @if ($themePreview)
        <div class="preview-ribbon card flex items-center gap-2 px-3 py-1.5 shadow-lg">
            <x-icon name="palette" class="text-primary" /><span class="text-sm font-bold text-strong">Aperçu du thème (brouillon)</span>
            <a href="{{ route('theme.preview.exit') }}" class="btn btn-secondary btn-sm">Quitter l’aperçu</a>
        </div>
    @endif
</body>
</html>
