<x-layouts.public :seo="$seo">
    <x-page-header :title="$page->title" :lead="$page->excerpt" :breadcrumbs="['Le CEMESSAF' => route('institution.index'), $page->title => url()->current()]" />

    <div class="section">
        <div class="container-site grid grid-cols-1 gap-8 lg:grid-cols-[16rem_minmax(0,1fr)]">
            <nav aria-label="Rubriques du CEMESSAF" class="order-2 lg:order-1">
                <ul class="space-y-1 lg:sticky lg:top-28">
                    <li><a href="{{ route('institution.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium text-strong no-underline hover:bg-muted"><x-icon name="building-2" class="text-subtle" /> Présentation</a></li>
                    @foreach ($siblings->where('slug', '!=', 'presentation') as $item)
                        <li>
                            <a href="{{ route('institution.show', $item) }}" @if($item->is($page)) aria-current="page" @endif
                               class="flex items-center gap-3 rounded-md px-3 py-2 font-medium no-underline {{ $item->is($page) ? 'bg-primary-soft text-primary-strong' : 'text-strong hover:bg-muted' }}">
                                <x-icon :name="$item->icon ?: 'file-text'" class="{{ $item->is($page) ? 'text-primary' : 'text-subtle' }}" /> {{ $item->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
            <article class="order-1 lg:order-2">
                @if ($page->cover_path)
                    <x-picture :path="$page->cover_path" alt="" size="lg" class="mb-6 aspect-[21/9] w-full rounded-card" :eager="true" />
                @endif
                <div class="prose-site">{!! $page->html() !!}</div>
                <x-content-media :model="$page" />
                <x-documents :documents="$page->documents" />
                @if ($page->contactProfiles()->exists())<x-content-contacts :model="$page" title="Contacts" class="mt-6 max-w-xl" />@endif
                <p class="meta mt-8">Mis à jour le {{ $page->updated_at->translatedFormat('j F Y') }}</p>
            </article>
        </div>
    </div>
</x-layouts.public>
