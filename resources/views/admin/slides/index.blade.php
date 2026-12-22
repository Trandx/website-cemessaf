<x-layouts.admin title="Carrousels" subtitle="Éléments défilants de la page d’accueil et de la page « Le CEMESSAF ». Les carrousels d’actualités, d’activités et de photos se remplissent automatiquement.">
    <x-slot:actions>@can('manage-structure')<a href="{{ route('admin.slides.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" /> Nouvel élément</a>@endcan</x-slot:actions>
    @foreach (\App\Models\Slide::PLACEMENTS as $placement => $label)
        <section class="mb-6" aria-labelledby="p-{{ $placement }}">
            <div class="mb-4 flex items-center justify-between"><h2 id="p-{{ $placement }}" class="text-h4">{{ $label }}</h2>
                @can('manage-structure')<a href="{{ route('admin.slides.create', ['placement' => $placement]) }}" class="btn btn-ghost btn-sm"><x-icon name="plus" /> Ajouter</a>@endcan</div>
            @php $slides = $groups->get($placement, collect()); @endphp
            @if ($slides->isEmpty())
                <p class="rounded-card border border-dashed border-line-strong p-4 text-center text-subtle">Aucun élément : ce carrousel n’est pas affiché sur le site.</p>
            @else
                <ol class="space-y-3">
                    @foreach ($slides as $slide)
                        <li class="card flex flex-col gap-4 p-4 sm:flex-row sm:items-center">
                            <span class="w-6 text-center font-bold text-subtle tabular-nums">{{ $slide->sort_order }}</span>
                            <x-picture :path="$slide->image_path" size="sm" class="aspect-[16/9] w-40 shrink-0 rounded-md" />
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-strong">{{ $slide->title }}</p>
                                <p class="meta truncate">{{ $slide->subtitle }}</p>
                                @if ($slide->starts_at || $slide->ends_at)<p class="meta">Diffusion : {{ $slide->starts_at?->translatedFormat('j M Y') ?? '…' }} au {{ $slide->ends_at?->translatedFormat('j M Y') ?? '…' }}</p>@endif
                            </div>
                            <x-admin.status-badge :model="$slide" />
                            <x-admin.row-actions :model="$slide" :edit="route('admin.slides.edit', $slide)" type="slides">
                                <x-admin.delete-form :action="route('admin.slides.destroy', $slide)" :label="'« '.$slide->title.' »'" /></x-admin.row-actions>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    @endforeach
</x-layouts.admin>
