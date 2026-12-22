{{-- Activités et réalisations --}}
<section class="section-tight border-t border-line" aria-labelledby="{{ $section->anchor() }}">
    <div class="container-site">
        <x-section-heading :id="$section->anchor()" :title="$section->displayTitle()" :lead="$section->displayLead()" :link="route('activities.index')" link-label="Toutes les activités" class="!mb-4" />
        <x-carousel :label="$section->displayTitle()" :per-view="3">
            @foreach ($activities as $activity)
                <x-carousel.slide :index="$loop->index" :total="$activities->count()">
                    <a href="{{ $activity->publicUrl() }}" class="card block h-full overflow-hidden no-underline">
                        <x-picture :path="$activity->cover_path" alt="" class="aspect-[16/9] w-full" />
                        <span class="card-body block"><span class="block text-h4 font-bold text-strong">{{ $activity->title }}</span><span class="text-sm text-subtle">{{ $activity->summary }}</span></span>
                    </a>
                </x-carousel.slide>
            @endforeach
        </x-carousel>
    </div>
</section>
