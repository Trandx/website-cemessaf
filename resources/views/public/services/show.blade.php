<x-layouts.public :seo="$seo">
    <x-page-header :title="$item->title" :lead="$item->summary"
        :breadcrumbs="$kind === 'service' ? ['Services' => route('services.index'), $item->title => url()->current()] : ['Le CEMESSAF' => route('institution.index'), 'Activités' => route('activities.index'), $item->title => url()->current()]" />

    <div class="section">
        <div class="container-site grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <article>
                <x-picture :path="$item->cover_path" alt="" size="lg" :eager="true" class="aspect-[16/9] w-full rounded-card" />
                <div class="prose-site mt-6">{!! $item->html() !!}</div>
                <x-documents :documents="$item->documents" />
                <p class="meta mt-8">Mis à jour le {{ $item->updated_at->translatedFormat('j F Y') }}</p>
            </article>

            <aside class="space-y-4">
                @if ($item->extra_info)
                    <div class="card card-body bg-muted">
                        <h2 class="text-h4">Informations complémentaires</h2>
                        <div class="prose-site mt-3 text-sm">{!! $item->html('extra_info') !!}</div>
                    </div>
                @endif
                @foreach ($item->sites as $s)
                    <div class="card card-body">
                        <p class="meta">{{ $s->neighborhood }}</p>
                        <h2 class="text-h4">{{ $s->city }}</h2>
                        <ul class="mt-3 space-y-2 text-sm">
                            @foreach ($s->phones ?? [] as $phone)<li><a href="{{ tel_link($phone) }}" class="inline-flex items-center gap-2 font-bold [--icon-size:1rem]"><x-icon name="phone" /> {{ $phone }}</a></li>@endforeach
                        </ul>
                        <a href="{{ route('sites.show', $s) }}" class="btn btn-secondary btn-sm mt-4">Voir le centre</a>
                    </div>
                @endforeach
                @if ($item->contactProfiles()->exists())
                    <x-content-contacts :model="$item" title="Contacts" />
                @else
                    @module('appointments')<a href="{{ route('appointments.create') }}" class="btn btn-primary w-full"><x-icon name="calendar-check" /> Prendre rendez-vous</a>@else<a href="{{ route('contact') }}" class="btn btn-primary w-full"><x-icon name="phone" /> Nous contacter</a>@endmodule
                @endif
            </aside>
        </div>
    </div>

    @if ($others->isNotEmpty())
        <section class="section-tight bg-muted" aria-labelledby="others-title">
            <div class="container-site">
                <h2 id="others-title" class="text-h3">{{ $kind === 'service' ? 'Autres services' : 'Autres activités' }}</h2>
                <ul class="mt-4 grid gap-4 md:grid-cols-3">
                    @foreach ($others as $o)
                        <li class="card card-link flex items-center gap-4 p-5">
                            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-primary-soft text-primary"><x-icon :name="$o->icon ?: 'stethoscope'" /></span>
                            <a href="{{ $o->publicUrl() }}" class="stretched font-bold text-strong no-underline">{{ $o->title }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
</x-layouts.public>
