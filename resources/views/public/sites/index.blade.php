<x-layouts.public :seo="$seo">
    <x-page-header title="Nos centres" lead="Le CEMESSAF vous accueille à Yaoundé et à Douala. Retrouvez ici les adresses, les numéros à appeler et les plans d’accès." :breadcrumbs="['Nos centres' => route('sites.index')]" />

    <div class="section space-y-20">
        @foreach ($sites as $site)
            <section class="container-site" aria-labelledby="site-{{ $site->id }}">
                <div class="grid gap-6 lg:grid-cols-2 lg:gap-8">
                    <div class="{{ $loop->even ? 'lg:order-2' : '' }}">
                        <p class="text-lg font-bold text-primary">{{ $site->neighborhood }}</p>
                        <h2 id="site-{{ $site->id }}" class="mt-1">{{ $site->city }}</h2>
                        <p class="lead mt-4">{{ $site->summary }}</p>

                        <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt class="flex items-center gap-2 font-bold text-strong"><x-icon name="map-pin" class="text-primary" /> Adresse</dt>
                                <dd class="mt-1">{{ $site->address }}@if($site->address_details)<br><span class="text-sm text-subtle">{{ $site->address_details }}</span>@endif</dd>
                            </div>
                            <div>
                                <dt class="flex items-center gap-2 font-bold text-strong"><x-icon name="phone" class="text-primary" /> Téléphone</dt>
                                <dd class="mt-1 space-y-1">@foreach ($site->phones ?? [] as $phone)<a href="{{ tel_link($phone) }}" class="block font-bold">{{ $phone }}</a>@endforeach</dd>
                            </div>
                            <div>
                                <dt class="flex items-center gap-2 font-bold text-strong"><x-icon name="mail" class="text-primary" /> E-mail</dt>
                                <dd class="mt-1">@foreach ($site->emails ?? [] as $email)<a href="mailto:{{ $email }}" class="block break-all">{{ $email }}</a>@endforeach</dd>
                            </div>
                            <div>
                                <dt class="flex items-center gap-2 font-bold text-strong"><x-icon name="clock" class="text-primary" /> Horaires</dt>
                                <dd class="mt-1">
                                    @forelse ($site->opening_hours ?? [] as $slot)
                                        <span class="block">{{ $slot['days'] }} : {{ $slot['hours'] }}</span>
                                    @empty
                                        <span class="text-subtle">Appelez le centre pour connaître les horaires.</span>
                                    @endforelse
                                </dd>
                            </div>
                        </dl>
                        <div class="mt-5 flex flex-wrap gap-3">
                            <a href="{{ route('sites.show', $site) }}" class="btn btn-primary">Voir le centre de {{ $site->city }}</a>
                            @if ($site->mapUrl())<a href="{{ $site->mapUrl() }}" class="btn btn-secondary" target="_blank" rel="noopener noreferrer"><x-icon name="navigation" /> Itinéraire</a>@endif
                        </div>
                    </div>
                    <div class="{{ $loop->even ? 'lg:order-1' : '' }}">
                        @if ($site->mapEmbedUrl())
                            <iframe src="{{ $site->mapEmbedUrl() }}" title="Carte : CEMESSAF {{ $site->city }}" loading="lazy" referrerpolicy="no-referrer" class="aspect-[4/3] w-full rounded-card border border-line bg-sunken"></iframe>
                            <p class="meta mt-2">Carte © contributeurs OpenStreetMap{{ $site->plus_code ? '. Plus Code : '.$site->plus_code : '' }}</p>
                        @else
                            <x-picture :path="$site->image_path" alt="" class="aspect-[4/3] w-full rounded-card" />
                        @endif
                    </div>
                </div>
            </section>
        @endforeach
    </div>
</x-layouts.public>
