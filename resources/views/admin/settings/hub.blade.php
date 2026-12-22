<x-layouts.admin title="Paramètres" subtitle="Configuration du site et du CMS, par section.">
    <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($sections as [$label, $description, $icon, $url, $permission, $allowed])
            @if ($allowed)
                <a href="{{ $url }}" class="card card-body flex flex-col gap-1.5 no-underline transition-colors hover:border-primary">
                    <span class="grid size-8 place-items-center rounded-md bg-primary-soft text-primary"><x-icon :name="$icon" /></span>
                    <span class="font-semibold text-strong">{{ $label }}</span>
                    <span class="text-xs text-subtle">{{ $description }}</span>
                </a>
            @else
                <div class="card card-body flex flex-col gap-1.5 opacity-60" aria-disabled="true">
                    <span class="grid size-8 place-items-center rounded-md bg-muted text-subtle"><x-icon name="lock" /></span>
                    <span class="font-semibold text-strong">{{ $label }}</span>
                    <span class="text-xs text-subtle">Accès réservé : contactez un administrateur.</span>
                </div>
            @endif
        @endforeach
    </div>
</x-layouts.admin>
