{{-- Carrousel « À la une » (Médias › Carrousels) --}}
    <section class="section-tight" aria-labelledby="{{ $section->anchor() }}">
        <div class="container-site">
            <h2 id="{{ $section->anchor() }}" class="sr-only">{{ $section->displayTitle() }}</h2>
            <x-carousel :label="$section->displayTitle()" :autoplay="true">
                @foreach ($slides as $slide)
                    <x-carousel.slide :index="$loop->index" :total="$slides->count()">
                        <div class="grid grid-cols-1 overflow-hidden rounded-card bg-inverse md:grid-cols-[1.35fr_1fr]">
                            <x-picture :path="$slide->image_path" :alt="$slide->image_alt ?? ''" :eager="$loop->first" sizes="(min-width: 768px) 60vw, 100vw" class="aspect-[16/10] h-full w-full md:aspect-auto md:min-h-[24rem]" />
                            <div class="flex flex-col justify-center gap-5 p-5 text-on-inverse md:p-12">
                                <p class="text-sm font-bold text-on-inverse-muted">{{ $loop->iteration }} / {{ $slides->count() }}</p>
                                <h3 class="text-h2 text-white">{{ $slide->title }}</h3>
                                @if ($slide->subtitle)<p class="text-lg text-on-inverse-muted">{{ $slide->subtitle }}</p>@endif
                                @if ($slide->cta_label && $slide->cta_url)
                                    <a href="{{ $slide->cta_url }}" class="btn btn-inverse self-start">{{ $slide->cta_label }}</a>
                                @endif
                            </div>
                        </div>
                    </x-carousel.slide>
                @endforeach
            </x-carousel>
        </div>
    </section>
