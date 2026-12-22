@props(['title'])
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} | Web-X</title>
    <link rel="icon" href="{{ asset('brand/webx-favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
    <script nonce="{{ Vite::cspNonce() }}">try{if(sessionStorage.getItem('wx-admin-splash'))document.documentElement.classList.add('wx-splash-seen')}catch(e){}</script>
    <style nonce="{{ Vite::cspNonce() }}">.wx-splash-seen .wx-splash{display:none}</style>
</head>
<body class="wx grid grid-cols-1 min-h-screen bg-muted lg:grid-cols-[1fr_1.1fr]">
    <x-webx.splash />
    <aside class="relative hidden overflow-hidden bg-inverse p-10 text-on-inverse lg:flex lg:flex-col lg:justify-between" aria-hidden="true">
        <img src="{{ asset('brand/webx-logo-dark.svg') }}" alt="" class="h-8 w-auto self-start">
        <div class="max-w-md">
            <img src="{{ asset('brand/webx-mark-dark.svg') }}" alt="" class="mb-4 size-20">
            <p class="text-2xl font-bold leading-snug text-white">Votre présence numérique, administrée depuis un seul endroit.</p>
            <p class="mt-3 text-sm text-on-inverse-muted">Contenus, événements, réseaux sociaux, rendez-vous et identité visuelle.</p>
        </div>
        <p class="text-xs text-on-inverse-muted">Web-X CMS — administration de {{ \App\Support\Settings::get('site_name') }}</p>
    </aside>
    <main class="grid place-items-center p-5">
        <div class="w-full max-w-sm">
            <img src="{{ asset('brand/webx-logo.svg') }}" alt="Web-X" class="mb-4 h-8 w-auto lg:hidden">
            <h1 class="text-xl">{{ $title }}</h1>
            <x-admin.flash />
            {{ $slot }}
        </div>
    </main>
</body>
</html>
