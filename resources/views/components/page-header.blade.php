@props(['title', 'lead' => null, 'breadcrumbs' => []])
<section class="border-b border-line bg-muted">
    <div class="container-site pb-8 pt-8 md:pb-16">
        @if ($breadcrumbs)
            <x-breadcrumbs :items="$breadcrumbs" />
        @endif
        <div class="mt-5 grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
            <div>
                <h1 class="max-w-4xl">{{ fr_typo($title) }}</h1>
                @if ($lead)
                    <p class="lead measure mt-5">{{ $lead }}</p>
                @endif
            </div>
            {{ $slot }}
        </div>
    </div>
</section>
