{{-- Présentation et spécialités --}}
    <section class="section pt-8" aria-labelledby="{{ $section->anchor() }}">
        <div class="container-site">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-[0.8fr_1.2fr] lg:gap-20">
                <div>
                    <h2 id="{{ $section->anchor() }}">{{ $section->displayTitle() }}</h2>
                    @if (filled($section->lead))
                        <p class="lead mt-5">{{ $section->lead }}</p>
                    @elseif ($presentation)
                        <p class="lead mt-5">{{ $presentation->excerpt }}</p>
                    @endif
                    <a href="{{ route('institution.index') }}" class="btn btn-secondary btn-sm mt-5">Découvrir le CEMESSAF</a>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($services->where('is_featured', true)->take(2) as $service)
                        <article class="card card-link flex flex-col overflow-hidden">
                            <x-picture :path="$service->cover_path" alt="" sizes="(min-width: 1024px) 340px, 50vw" class="aspect-[4/3] w-full" />
                            <div class="card-body flex flex-1 flex-col gap-3">
                                <span class="grid size-11 place-items-center rounded-full bg-primary-soft text-primary"><x-icon :name="$service->icon ?: 'stethoscope'" /></span>
                                <h3><a href="{{ $service->publicUrl() }}" class="stretched text-strong no-underline">{{ $service->title }}</a></h3>
                                <p class="text-subtle">{{ $service->summary }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>

            @if ($services->where('is_featured', false)->isNotEmpty())
                <ul class="mt-6 grid gap-4 md:grid-cols-2">
                    @foreach ($services->where('is_featured', false) as $service)
                        <li class="card card-link flex items-center gap-4 p-5">
                            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-secondary-soft text-secondary"><x-icon :name="$service->icon ?: 'stethoscope'" /></span>
                            <div>
                                <a href="{{ $service->publicUrl() }}" class="stretched font-bold text-strong no-underline">{{ $service->title }}</a>
                                <p class="text-sm text-subtle">{{ $service->summary }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
