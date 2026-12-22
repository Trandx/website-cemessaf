{{-- Bandeau d'accueil : la planche d'acuité visuelle, signature du site --}}
    <section class="relative overflow-hidden border-b border-line" aria-labelledby="{{ $section->anchor() }}">
        <div class="container-site grid grid-cols-1 items-center gap-8 py-9 md:py-12 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] lg:gap-16 lg:py-24">
            <div>
                <p class="text-lg font-bold text-primary">{{ $settings['site_full_name'] }}</p>
                <h1 id="{{ $section->anchor() }}" class="mt-4 text-display leading-[0.98]">{{ $section->displayTitle() }}</h1>
                @if (filled($section->lead))
                    <p class="lead measure mt-7">{{ $section->lead }}</p>
                @else
                    <p class="lead measure mt-7">
                        Le CEMESSAF vous reçoit en <strong class="text-strong">ophtalmologie</strong> et en <strong class="text-strong">soins bucco-dentaires</strong>
                        dans ses centres de Yaoundé et de Douala. {{ $settings['appointment_note'] }}
                    </p>
                @endif
                <div class="mt-9 flex flex-wrap gap-3">
                    @module('appointments')<a href="{{ route('appointments.create') }}" class="btn btn-primary"><x-icon name="calendar-check" /> Prendre rendez-vous</a>@endmodule
                    <a href="{{ route('sites.index') }}" class="btn btn-secondary"><x-icon name="map-pin" /> Trouver un centre</a>
                </div>

                <ul class="mt-8 grid gap-px overflow-hidden rounded-card border border-line bg-line sm:grid-cols-2" aria-label="Appeler un centre">
                    @foreach ($sites as $site)
                        <li class="bg-card">
                            <a href="{{ $site->primaryPhone() ? tel_link($site->primaryPhone()) : route('sites.show', $site) }}" class="group flex items-center gap-4 p-5 no-underline hover:bg-muted">
                                <span class="grid size-12 shrink-0 place-items-center rounded-full {{ $loop->first ? 'bg-secondary-soft text-secondary' : 'bg-accent-soft text-accent' }}"><x-icon name="phone-call" /></span>
                                <span>
                                    <span class="block font-bold text-strong">{{ $site->city }}, {{ $site->neighborhood }}</span>
                                    <span class="block text-lg font-bold text-primary group-hover:underline">{{ $site->primaryPhone() }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Planche d'acuité : décorative (le titre et le texte portent l'information) --}}
            <div class="relative mx-auto w-full max-w-md" aria-hidden="true">
                <div class="rounded-[1.75rem] border border-line bg-card px-5 pb-8 pt-6 shadow-lg">
                    <div class="acuity">
                        <span class="l1">C</span>
                        <span class="l2">E M</span>
                        <span class="l3">E S S</span>
                        <span class="l4">A F</span>
                        <span class="l5">YAOUNDÉ  DOUALA</span>
                        <span class="l6">OPHTALMOLOGIE  DENTAIRE</span>
                    </div>
                    <div class="duochrome mt-5"></div>
                </div>
            </div>
        </div>
    </section>
