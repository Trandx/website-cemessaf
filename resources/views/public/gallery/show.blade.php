<x-layouts.public :seo="$seo">
    <x-page-header :title="$album->title" :lead="\App\Support\Markdown::excerpt($album->description, 220) ?: null" :breadcrumbs="['Galerie' => route('gallery.index'), $album->title => url()->current()]" />
    <div class="section pt-8">
        <div class="container-site">
            @if (mb_strlen(\App\Support\Markdown::excerpt($album->description, 10000)) > 220)
                <div class="prose-site mb-6">{!! \App\Support\Markdown::toHtml($album->description) !!}</div>
            @endif
            <p class="meta mb-4">{{ $album->photos->count() }} {{ \Illuminate\Support\Str::plural('visuel', $album->photos->count()) }}. Cliquez sur une image pour l’agrandir.</p>
            <ul class="columns-1 gap-4 sm:columns-2 lg:columns-3 [&>li]:mb-4">
                @foreach ($album->photos as $photo)
                    <li class="break-inside-avoid">
                        <figure>
                            <a href="{{ \App\Support\Media::url($photo->path, 'lg') }}" data-lightbox="album-{{ $album->id }}" data-caption="{{ $photo->caption }}" class="group block overflow-hidden rounded-md">
                                <x-picture :path="$photo->path" :alt="$photo->altText()" sizes="(min-width: 1024px) 380px, (min-width: 640px) 50vw, 100vw" class="w-full transition duration-500 group-hover:scale-[1.03]" />
                                <span class="sr-only">Agrandir</span>
                            </a>
                            @if ($photo->caption)<figcaption class="meta mt-2">{{ $photo->caption }}</figcaption>@endif
                        </figure>
                    </li>
                @endforeach
            </ul>

            @if ($others->isNotEmpty())
                <section class="mt-10 border-t border-line pt-8" aria-labelledby="others">
                    <h2 id="others" class="text-h3">Autres albums</h2>
                    <x-carousel label="Autres albums" :per-view="3" class="mt-4">
                        @foreach ($others as $o)
                            <x-carousel.slide :index="$loop->index" :total="$others->count()">
                                <a href="{{ route('gallery.show', $o) }}" class="card block overflow-hidden no-underline">
                                    <x-picture :path="$o->cover?->path" alt="" class="aspect-[4/3] w-full" />
                                    <span class="card-body block font-bold text-strong">{{ $o->title }}</span>
                                </a>
                            </x-carousel.slide>
                        @endforeach
                    </x-carousel>
                </section>
            @endif
        </div>
    </div>
</x-layouts.public>
