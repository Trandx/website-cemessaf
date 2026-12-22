{{-- Nos centres --}}
    <section class="section bg-muted" aria-labelledby="{{ $section->anchor() }}">
        <div class="container-site">
            <x-section-heading :id="$section->anchor()" :title="$section->displayTitle()" :lead="$section->displayLead()" :link="route('sites.index')" link-label="Tous les détails pratiques" />
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach ($sites as $site)
                    <article class="card overflow-hidden">
                        <div class="grid grid-cols-1 sm:grid-cols-[0.9fr_1.1fr]">
                            <x-picture :path="$site->image_path" alt="" sizes="(min-width: 1024px) 280px, 40vw" class="aspect-[4/3] h-full w-full sm:aspect-auto" />
                            <div class="card-body">
                                <p class="meta">{{ $site->neighborhood }}</p>
                                <h3 class="text-h3"><a href="{{ route('sites.show', $site) }}" class="text-strong no-underline hover:underline">{{ $site->city }}</a></h3>
                                <ul class="mt-4 space-y-2 text-sm [--icon-size:1.05rem]">
                                    <li class="flex gap-3"><x-icon name="map-pin" class="mt-0.5 text-primary" /> {{ $site->address }}</li>
                                    @foreach ($site->phones ?? [] as $phone)
                                        <li class="flex gap-3"><x-icon name="phone" class="mt-0.5 text-primary" /><a href="{{ tel_link($phone) }}" class="font-bold">{{ $phone }}</a></li>
                                    @endforeach
                                    @foreach ($site->opening_hours ?? [] as $slot)
                                        <li class="flex gap-3"><x-icon name="clock" class="mt-0.5 text-primary" /> {{ $slot['days'] }} : {{ $slot['hours'] }}</li>
                                    @endforeach
                                </ul>
                                <div class="mt-5 flex flex-wrap gap-2">
                                    @foreach ($site->specialties ?? [] as $sp)<span class="badge badge-primary">{{ $sp }}</span>@endforeach
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
