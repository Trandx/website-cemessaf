<x-layouts.public :seo="$seo">
    <x-page-header :title="$kind === 'service' ? 'Nos services' : 'Activités et réalisations'"
        :lead="$kind === 'service' ? 'Le CEMESSAF propose deux spécialités médicales dans chacun de ses centres. La prise de rendez-vous est gratuite.' : 'Les actions menées par le CEMESSAF dans ses centres de Yaoundé et de Douala.'"
        :breadcrumbs="$kind === 'service' ? ['Services' => route('services.index')] : ['Le CEMESSAF' => route('institution.index'), 'Activités et réalisations' => route('activities.index')]" />

    <div class="section">
        <div class="container-site">
            @forelse ($items as $item)
                <article class="grid grid-cols-1 items-center gap-5 border-b border-line py-8 first:pt-0 last:border-0 md:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] md:gap-8">
                    <x-picture :path="$item->cover_path" alt="" sizes="(min-width: 768px) 45vw, 100vw" :eager="$loop->first" class="aspect-[4/3] w-full rounded-card {{ $loop->even ? 'md:order-2' : '' }}" />
                    <div>
                        <span class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary"><x-icon :name="$item->icon ?: 'stethoscope'" /></span>
                        <h2 class="mt-5">{{ $item->title }}</h2>
                        <p class="lead mt-4">{{ $item->summary }}</p>
                        @if ($item->sites->isNotEmpty())
                            <p class="mt-5 flex flex-wrap items-center gap-2"><span class="text-sm font-bold text-strong">Disponible à</span>
                                @foreach ($item->sites as $s)<a href="{{ route('sites.show', $s) }}" class="badge badge-primary no-underline"><x-icon name="map-pin" /> {{ $s->city }}</a>@endforeach
                            </p>
                        @endif
                        <a href="{{ $item->publicUrl() }}" class="btn btn-primary mt-5">En savoir plus sur {{ \Illuminate\Support\Str::lcfirst($item->title) }}</a>
                    </div>
                </article>
            @empty
                <x-empty-state icon="heart-pulse" :title="$kind === 'service' ? 'Aucun service publié' : 'Aucune activité publiée pour le moment'" :action="route('news.index')" action-label="Lire les actualités">
                    Les activités et réalisations du CEMESSAF seront présentées ici dès leur publication.
                </x-empty-state>
            @endforelse
        </div>
    </div>
</x-layouts.public>
