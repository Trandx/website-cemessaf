<x-layouts.public :seo="$seo">
    <x-page-header :title="$meta['label']"
        :lead="$type === 'news' ? 'La vie du CEMESSAF, les informations pratiques et les conseils de prévention.' : 'Journées de consultation, campagnes et rencontres organisées par le CEMESSAF.'"
        :breadcrumbs="[$meta['label'] => route($meta['route'].'.index')]">
        <nav aria-label="Type de publication" class="flex gap-2">
            <a href="{{ route('news.index') }}" class="btn btn-sm {{ $type === 'news' ? 'btn-primary' : 'btn-secondary' }}" @if($type === 'news') aria-current="page" @endif><x-icon name="newspaper" /> Actualités</a>
            <a href="{{ route('events.index') }}" class="btn btn-sm {{ $type === 'event' ? 'btn-primary' : 'btn-secondary' }}" @if($type === 'event') aria-current="page" @endif><x-icon name="calendar-days" /> Événements</a>
        </nav>
    </x-page-header>

    <div class="section pt-8">
        <div class="container-site">
            @if ($featured->count() > 1)
                <section aria-labelledby="featured-title" class="mb-16">
                    <h2 id="featured-title" class="text-h3 mb-4">À la une</h2>
                    <x-carousel label="Actualités à la une" :autoplay="true">
                        @foreach ($featured as $f)
                            <x-carousel.slide :index="$loop->index" :total="$featured->count()">
                                <a href="{{ $f->publicUrl() }}" class="grid overflow-hidden rounded-card border border-line no-underline md:grid-cols-2">
                                    <x-picture :path="$f->cover_path" alt="" class="aspect-[16/10] w-full" />
                                    <span class="flex flex-col justify-center gap-3 bg-card p-5">
                                        <span class="text-h3 font-bold text-strong">{{ $f->title }}</span>
                                        <span class="text-subtle">{{ $f->excerpt }}</span>
                                    </span>
                                </a>
                            </x-carousel.slide>
                        @endforeach
                    </x-carousel>
                </section>
            @endif

            @if ($categories->isNotEmpty())
                <nav aria-label="Filtrer par catégorie" class="mb-6 flex flex-wrap gap-2">
                    <a href="{{ route($meta['route'].'.index') }}" class="badge no-underline {{ ! $currentCategory ? 'badge-primary' : '' }} px-4 py-2 text-sm" @if(! $currentCategory) aria-current="page" @endif>Toutes</a>
                    @foreach ($categories as $cat)
                        <a href="{{ route($meta['route'].'.index', ['categorie' => $cat->slug]) }}" class="badge no-underline px-4 py-2 text-sm {{ $currentCategory?->is($cat) ? 'badge-primary' : '' }}" @if($currentCategory?->is($cat)) aria-current="page" @endif>{{ $cat->name }}</a>
                    @endforeach
                </nav>
            @endif

            @if ($posts->isEmpty())
                <x-empty-state :icon="$type === 'news' ? 'newspaper' : 'calendar-days'" :title="$type === 'news' ? 'Aucune actualité dans cette catégorie' : 'Aucun événement programmé pour le moment'" :action="route('contact')" action-label="Contacter le CEMESSAF">
                    {{ $type === 'news' ? 'Revenez bientôt ou consultez une autre catégorie.' : 'Les prochains événements du CEMESSAF seront annoncés ici. Pour toute question, contactez le centre le plus proche.' }}
                </x-empty-state>
            @else
                <h2 class="sr-only">Liste des {{ \Illuminate\Support\Str::lower($meta['label']) }}</h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($posts as $post)<x-post-card :post="$post" />@endforeach
                </div>
                {{ $posts->links() }}
            @endif
        </div>
    </div>
</x-layouts.public>
