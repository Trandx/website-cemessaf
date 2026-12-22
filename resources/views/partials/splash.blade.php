@php
    $themes = app(\App\Services\ThemeService::class);
    $trace = $themes->traceSvg($currentTheme);
    $logoUrl = $themes->logoUrl($currentTheme, 'main');
    $initials = collect(preg_split('/[\s-]+/', $settings['site_name']))->filter()->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
@endphp
{{-- Écran de démarrage : logo de l'entreprise (tracé SVG, ou révélation d'une image), une fois par session --}}
<div class="site-splash" id="site-splash" aria-hidden="true">
    <div class="site-splash-inner">
        <div class="splash-logo">
            @if ($trace)
                {!! preg_replace('/^<svg\b/', '<svg class="splash-svg" focusable="false"', $trace, 1) !!}
            @else
                <svg class="splash-ring" viewBox="0 0 100 100" focusable="false"><circle cx="50" cy="50" r="48" pathLength="1" /></svg>
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="" decoding="async" fetchpriority="high">
                @else
                    <svg class="splash-svg" viewBox="0 0 100 100" focusable="false"><text x="50" y="62" text-anchor="middle" font-size="34" font-weight="800" fill="currentColor" data-trace pathLength="1">{{ mb_strtoupper($initials) }}</text></svg>
                @endif
            @endif
        </div>
        <p class="site-splash-name">{{ $settings['site_full_name'] ?: $settings['site_name'] }}</p>
    </div>
</div>
