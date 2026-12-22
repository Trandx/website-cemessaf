{{-- Actualités --}}
    <section class="section" aria-labelledby="{{ $section->anchor() }}">
        <div class="container-site">
            <x-section-heading :id="$section->anchor()" :title="$section->displayTitle()" :lead="$section->displayLead()" :link="route('news.index')" link-label="Toutes les actualités" />
            <x-carousel label="Dernières actualités" :per-view="3">
                @foreach ($news as $post)
                    <x-carousel.slide :index="$loop->index" :total="$news->count()">
                        <x-post-card :post="$post" />
                    </x-carousel.slide>
                @endforeach
            </x-carousel>
        </div>
    </section>
