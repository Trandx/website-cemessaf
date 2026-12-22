{{-- Galerie photo --}}
    <section class="section" aria-labelledby="{{ $section->anchor() }}">
        <div class="container-site">
            <x-section-heading :id="$section->anchor()" :title="$section->displayTitle()" :lead="$section->displayLead()" :link="route('gallery.index')" :link-label="$albumCount > 1 ? 'Voir les '.$albumCount.' albums' : 'Voir la galerie'" />
            <ul class="grid grid-cols-2 gap-3 md:grid-cols-4">
                @foreach ($photos as $photo)
                    <li class="{{ $loop->first ? 'col-span-2 row-span-2' : '' }}">
                        <a href="{{ \App\Support\Media::url($photo->path, 'lg') }}" data-lightbox="home" data-caption="{{ $photo->caption }}" class="group block h-full overflow-hidden rounded-md border border-line bg-muted">
                            <x-picture :path="$photo->path" :alt="$photo->altText()" sizes="(min-width: 768px) 25vw, 50vw" class="aspect-square size-full transition duration-500 group-hover:scale-105" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
