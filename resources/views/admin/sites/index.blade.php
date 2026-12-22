<x-layouts.admin title="Implantations" subtitle="Informations pratiques de chaque centre, affichées sur le site et dans le pied de page.">
    <x-slot:actions>@can('manage-sites')<a href="{{ route('admin.sites.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" /> Nouvelle implantation</a>@endcan</x-slot:actions>
    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($sites as $site)
            <article class="card overflow-hidden">
                <x-picture :path="$site->image_path" class="aspect-[16/7] w-full" />
                <div class="card-body">
                    <div class="flex items-start justify-between gap-3">
                        <div><h2 class="text-h3">{{ $site->name }}</h2><p class="meta">{{ $site->neighborhood }}, {{ $site->city }}</p></div>
                        @if ($site->is_active)<span class="badge badge-success">Visible</span>@else<span class="badge">Masquée</span>@endif
                    </div>
                    <ul class="mt-4 space-y-1.5 text-sm [--icon-size:1rem]">
                        <li class="flex gap-2"><x-icon name="map-pin" class="mt-0.5 text-primary" /> {{ $site->address }}</li>
                        <li class="flex gap-2"><x-icon name="phone" class="mt-0.5 text-primary" /> {{ implode(' / ', $site->phones ?? []) }}</li>
                        <li class="flex gap-2"><x-icon name="mail" class="mt-0.5 text-primary" /> {{ implode(', ', $site->emails ?? []) }}</li>
                        <li class="flex gap-2"><x-icon name="clock" class="mt-0.5 text-primary" /> {{ collect($site->opening_hours)->map(fn ($h) => $h['days'].' : '.$h['hours'])->join(' ; ') ?: 'Horaires non renseignés' }}</li>
                    </ul>
                    <p class="meta mt-4">{{ $site->services_count }} service(s), {{ $site->posts_count }} publication(s), {{ $site->videos_count }} vidéo(s)</p>
                    <div class="mt-4 flex gap-2">
                        @can('update', $site)<a href="{{ route('admin.sites.edit', $site) }}" class="btn btn-secondary btn-sm"><x-icon name="pencil" /> Modifier</a>@endcan
                        <a href="{{ route('sites.show', $site) }}" target="_blank" class="btn btn-ghost btn-sm"><x-icon name="eye" /> Voir</a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</x-layouts.admin>
