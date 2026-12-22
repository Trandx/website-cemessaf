<x-layouts.admin title="Paramètres" :subtitle="$spaces[$space]['description']">
    <nav class="tabs mb-3 w-fit" aria-label="Espaces de paramètres">
        @foreach ($spaces as $key => $s)
            <a href="{{ route('admin.settings.hub', ['espace' => $key]) }}" class="tab" @if($space === $key) aria-current="page" @endif><x-icon :name="$s['icon']" /> {{ $key === 'site' ? 'Paramètres du site web' : 'Paramètres du CMS' }}</a>
        @endforeach
    </nav>
    <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($entries as $entry)
            @if ($entry['allowed'])
                <a href="{{ $entry['url'] }}" class="card card-body flex flex-col gap-1.5 no-underline transition-colors hover:border-primary">
                    <span class="grid size-8 place-items-center rounded-md bg-primary-soft text-primary"><x-icon :name="$entry['icon']" /></span>
                    <span class="font-semibold text-strong">{{ $entry['label'] }}</span>
                    <span class="text-xs text-subtle">{{ $entry['description'] }}</span>
                </a>
            @else
                <div class="card card-body flex flex-col gap-1.5 opacity-60" aria-disabled="true">
                    <span class="grid size-8 place-items-center rounded-md bg-muted text-subtle"><x-icon name="lock" /></span>
                    <span class="font-semibold text-strong">{{ $entry['label'] }}</span>
                    <span class="text-xs text-subtle">Accès réservé : contactez un administrateur.</span>
                </div>
            @endif
        @endforeach
    </div>
</x-layouts.admin>
