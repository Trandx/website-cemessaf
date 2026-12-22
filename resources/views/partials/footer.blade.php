<footer class="bg-inverse text-on-inverse" aria-labelledby="footer-title">
    <h2 id="footer-title" class="sr-only">Informations institutionnelles et contacts</h2>
    <div class="container-site grid grid-cols-1 gap-8 py-10 md:grid-cols-2 lg:grid-cols-[1.2fr_1fr_1fr_0.8fr]">
        <div>
            <div class="flex items-center gap-3">
                @php $themeSvc = app(\App\Services\ThemeService::class); @endphp
                <img src="{{ $themeSvc->logoUrl($currentTheme ?? null, 'dark') ?? $themeSvc->logoUrl($currentTheme ?? null, 'main') ?? asset('images/logo-cemessaf.svg') }}" alt="" height="48" class="h-12 w-auto max-w-44 object-contain">
                <div>
                    <p class="text-xl font-extrabold text-white">{{ $settings['site_name'] }}</p>
                    <p class="text-sm text-on-inverse-muted">{{ $settings['site_full_name'] }}</p>
                </div>
            </div>
            <p class="mt-4 font-secondary text-lg text-white">{{ fr_typo('« '.$settings['tagline'].' »') }}</p>
            <p class="mt-3 text-sm text-on-inverse-muted">Ophtalmologie et soins bucco-dentaires à Yaoundé et à Douala. {{ $settings['appointment_note'] }}</p>
            <div class="duochrome mt-4 max-w-40" aria-hidden="true"></div>
        </div>

        @foreach ($navSites as $s)
            <div>
                <h3 class="text-lg text-white"><a href="{{ route('sites.show', $s) }}" class="text-white no-underline hover:underline">{{ $s->city }}</a></h3>
                <p class="text-sm text-on-inverse-muted">{{ $s->neighborhood }}</p>
                <ul class="mt-4 space-y-3 text-sm [--icon-size:1.05rem]">
                    <li class="flex gap-3"><x-icon name="map-pin" class="mt-0.5 text-on-inverse-muted" /><span>{{ $s->address }}</span></li>
                    @foreach ($s->phones ?? [] as $phone)
                        <li class="flex gap-3"><x-icon name="phone" class="mt-0.5 text-on-inverse-muted" /><a class="text-white no-underline hover:underline" href="{{ tel_link($phone) }}">{{ $phone }}</a></li>
                    @endforeach
                    @foreach ($s->emails ?? [] as $email)
                        <li class="flex gap-3"><x-icon name="mail" class="mt-0.5 text-on-inverse-muted" /><a class="break-all text-white no-underline hover:underline" href="mailto:{{ $email }}">{{ $email }}</a></li>
                    @endforeach
                    @foreach ($s->opening_hours ?? [] as $slot)
                        <li class="flex gap-3"><x-icon name="clock" class="mt-0.5 text-on-inverse-muted" /><span>{{ $slot['days'] }} : {{ $slot['hours'] }}</span></li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        <nav aria-label="Liens du pied de page">
            <h3 class="text-lg text-white">Le site</h3>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ([
                    'Le CEMESSAF' => route('institution.index'), 'Services' => route('services.index'), 'Nos centres' => route('sites.index'),
                    'Actualités' => route('news.index'), 'Événements' => route('events.index'), 'Galerie' => route('gallery.index'),
                    'Vidéos' => route('videos.index'), 'Contact' => route('contact'),
                ] as $label => $url)
                    <li><a href="{{ $url }}" class="text-on-inverse-muted no-underline hover:text-white hover:underline">{{ $label }}</a></li>
                @endforeach
                @if ($settings['youtube_channel_url'] ?? null)
                    <li><a href="{{ $settings['youtube_channel_url'] }}" class="inline-flex items-center gap-2 text-on-inverse-muted no-underline hover:text-white" rel="noopener noreferrer" target="_blank"><x-icon name="circle-play" class="[--icon-size:1rem]" /> Chaîne YouTube</a></li>
                @endif
                @if ($settings['facebook_url'] ?? null)
                    <li><a href="{{ $settings['facebook_url'] }}" class="inline-flex items-center gap-2 text-on-inverse-muted no-underline hover:text-white" rel="noopener noreferrer" target="_blank"><x-icon name="external-link" class="[--icon-size:1rem]" /> Facebook</a></li>
                @endif
            </ul>
        </nav>
    </div>
    <div class="border-t border-line-inverse">
        <div class="container-site flex flex-col gap-2 py-6 text-sm text-on-inverse-muted sm:flex-row sm:items-center sm:justify-between">
            <p>© {{ now()->year }} {{ $settings['site_name'] }}, {{ $settings['site_full_name'] }}</p>
            <ul class="flex flex-wrap gap-x-6 gap-y-2">
                <li><a href="{{ route('information.show', 'confidentialite') }}" class="text-on-inverse-muted no-underline hover:text-white hover:underline">Confidentialité</a></li>
                <li><a href="{{ route('sitemap') }}" class="text-on-inverse-muted no-underline hover:text-white hover:underline">Plan du site (XML)</a></li>
            </ul>
        </div>
    </div>
</footer>
