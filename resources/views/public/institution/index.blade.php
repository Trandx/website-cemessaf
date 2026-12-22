<x-layouts.public :seo="$seo">
    <x-page-header title="Le CEMESSAF" :lead="$presentation?->excerpt" :breadcrumbs="['Le CEMESSAF' => route('institution.index')]" />

    <section class="section">
        <div class="container-site grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <div>
                @if ($presentation)
                    <h2 class="sr-only">{{ $presentation->title }}</h2>
                    <div class="prose-site text-lg">{!! $presentation->html() !!}</div>
                @endif

                @if ($slides->isNotEmpty())
                    <div class="mt-8">
                        <x-carousel label="Le CEMESSAF en images" :autoplay="true">
                            @foreach ($slides as $slide)
                                <x-carousel.slide :index="$loop->index" :total="$slides->count()">
                                    <figure>
                                        <x-picture :path="$slide->image_path" :alt="$slide->image_alt ?? $slide->title" class="aspect-[16/9] w-full rounded-card" />
                                        <figcaption class="meta mt-3">{{ $slide->title }}</figcaption>
                                    </figure>
                                </x-carousel.slide>
                            @endforeach
                        </x-carousel>
                    </div>
                @endif
            </div>

            <aside aria-labelledby="sites-aside" class="lg:pt-2">
                <h2 id="sites-aside" class="text-h4">Nos implantations</h2>
                <ul class="mt-4 space-y-3">
                    @foreach ($sites as $site)
                        <li class="card card-link p-5">
                            <a href="{{ route('sites.show', $site) }}" class="stretched text-lg font-bold text-strong no-underline">{{ $site->city }}</a>
                            <p class="meta">{{ $site->neighborhood }}</p>
                            <p class="text-sm">{{ implode(', ', $site->specialties ?? []) }}</p>
                        </li>
                    @endforeach
                </ul>
            </aside>
        </div>
    </section>

    @if ($pages->isNotEmpty())
        <section class="section bg-muted" aria-labelledby="rubriques-title">
            <div class="container-site">
                <x-section-heading id="rubriques-title" title="En savoir plus" />
                <ul class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($pages as $page)
                        <li class="card card-link flex flex-col gap-4 p-7">
                            <span class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary"><x-icon :name="$page->icon ?: 'file-text'" /></span>
                            <h3><a href="{{ route('institution.show', $page) }}" class="stretched text-strong no-underline">{{ $page->title }}</a></h3>
                            <p class="text-subtle">{{ $page->excerpt }}</p>
                        </li>
                    @endforeach
                    <li class="card card-link flex flex-col gap-4 p-7">
                        <span class="grid size-12 place-items-center rounded-full bg-secondary-soft text-primary"><x-icon name="heart-pulse" /></span>
                        <h3><a href="{{ route('activities.index') }}" class="stretched text-strong no-underline">Activités et réalisations</a></h3>
                        <p class="text-subtle">Les actions menées par le CEMESSAF dans ses centres.</p>
                    </li>
                </ul>
            </div>
        </section>
    @endif
</x-layouts.public>
