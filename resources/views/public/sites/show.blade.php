<x-layouts.public :seo="$seo">
    <x-page-header :title="'CEMESSAF '.$site->city" :lead="$site->summary" :breadcrumbs="['Nos centres' => route('sites.index'), $site->city => url()->current()]">
        <div class="flex flex-wrap gap-3">
            @if ($site->primaryPhone())<a href="{{ tel_link($site->primaryPhone()) }}" class="btn btn-primary"><x-icon name="phone" /> Appeler</a>@endif
            <a href="{{ route('contact', ['centre' => $site->slug]) }}#formulaire" class="btn btn-secondary"><x-icon name="mail" /> Écrire</a>
        </div>
    </x-page-header>

    <div class="section">
        <div class="container-site grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_24rem]">
            <div>
                <x-picture :path="$site->image_path" alt="" size="lg" :eager="true" class="aspect-[16/9] w-full rounded-card" />
                <div class="prose-site mt-6">{!! $site->html('description') !!}</div>

                @if ($services->isNotEmpty())
                    <section class="mt-8" aria-labelledby="services-title">
                        <h2 id="services-title" class="text-h3">Spécialités proposées à {{ $site->city }}</h2>
                        <ul class="mt-4 grid gap-4 sm:grid-cols-2">
                            @foreach ($services as $service)
                                <li class="card card-link flex items-center gap-4 p-5">
                                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-primary-soft text-primary"><x-icon :name="$service->icon ?: 'stethoscope'" /></span>
                                    <a href="{{ $service->publicUrl() }}" class="stretched font-bold text-strong no-underline">{{ $service->title }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($videos->isNotEmpty())
                    <section class="mt-8" aria-labelledby="site-videos">
                        <h2 id="site-videos" class="text-h3">En vidéo</h2>
                        <div class="mt-4 grid gap-4 sm:grid-cols-2">@foreach ($videos as $video)<x-video-player :video="$video" />@endforeach</div>
                    </section>
                @endif

                @if ($news->isNotEmpty())
                    <section class="mt-8" aria-labelledby="site-news">
                        <h2 id="site-news" class="text-h3">Actualités du centre</h2>
                        <div class="mt-4 grid gap-4 md:grid-cols-2">@foreach ($news as $post)<x-post-card :post="$post" />@endforeach</div>
                    </section>
                @endif
            </div>

            <aside class="space-y-4" aria-label="Informations pratiques">
                <div class="card card-body space-y-3">
                    <h2 class="text-h4">Informations pratiques</h2>
                    <div class="flex gap-3"><x-icon name="map-pin" class="mt-1 text-primary" /><p>{{ $site->address }}@if($site->address_details)<br><span class="text-sm text-subtle">{{ $site->address_details }}</span>@endif</p></div>
                    <div class="flex gap-3"><x-icon name="phone" class="mt-1 text-primary" /><p>@foreach ($site->phones ?? [] as $phone)<a href="{{ tel_link($phone) }}" class="block font-bold">{{ $phone }}</a>@endforeach</p></div>
                    <div class="flex gap-3"><x-icon name="mail" class="mt-1 text-primary" /><p>@foreach ($site->emails ?? [] as $email)<a href="mailto:{{ $email }}" class="block break-all">{{ $email }}</a>@endforeach</p></div>
                    <div class="flex gap-3"><x-icon name="clock" class="mt-1 text-primary" />
                        <p>@forelse ($site->opening_hours ?? [] as $slot)<span class="block">{{ $slot['days'] }} : {{ $slot['hours'] }}</span>@empty<span class="text-subtle">Horaires communiqués par téléphone.</span>@endforelse</p></div>
                </div>
                @if ($site->mapEmbedUrl())
                    <div>
                        <iframe src="{{ $site->mapEmbedUrl() }}" title="Carte : CEMESSAF {{ $site->city }}" loading="lazy" referrerpolicy="no-referrer" class="aspect-square w-full rounded-card border border-line bg-sunken"></iframe>
                        <a href="{{ $site->mapUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm mt-3 w-full"><x-icon name="navigation" /> Ouvrir la carte</a>
                    </div>
                @endif
                @foreach ($others as $other)
                    <a href="{{ route('sites.show', $other) }}" class="card card-link block p-5 no-underline">
                        <span class="meta block">Autre centre</span>
                        <span class="text-lg font-bold text-strong">{{ $other->city }}, {{ $other->neighborhood }}</span>
                    </a>
                @endforeach
            </aside>
        </div>
    </div>
</x-layouts.public>
