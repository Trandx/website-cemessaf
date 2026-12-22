{{-- Événements à venir --}}
<section class="section-tight border-t border-line" aria-labelledby="{{ $section->anchor() }}">
    <div class="container-site">
        <x-section-heading :id="$section->anchor()" :title="$section->displayTitle()" :lead="$section->displayLead()" :link="route('events.index')" link-label="Agenda" class="!mb-4" />
        <ul class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($events as $event)
                <li class="card card-link flex items-center gap-5 p-4">
                    <span class="grid w-16 shrink-0 rounded-md bg-primary py-2 text-center text-on-primary">
                        <span class="text-2xl font-extrabold leading-none">{{ $event->event_starts_at?->format('d') }}</span>
                        <span class="text-xs font-bold">{{ $event->event_starts_at?->translatedFormat('M Y') }}</span>
                    </span>
                    <div><a href="{{ $event->publicUrl() }}" class="stretched font-bold text-strong no-underline">{{ $event->title }}</a>
                        <p class="meta">{{ $event->event_location ?? $event->site?->city }}</p></div>
                </li>
            @endforeach
        </ul>
    </div>
</section>
