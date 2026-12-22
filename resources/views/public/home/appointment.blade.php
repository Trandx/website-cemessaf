{{-- Appel à prendre rendez-vous --}}
    <section class="border-t border-line bg-primary-soft" aria-labelledby="{{ $section->anchor() }}">
        <div class="container-site grid grid-cols-1 gap-5 py-9 md:grid-cols-[1fr_auto] md:items-center">
            <div>
                <h2 id="{{ $section->anchor() }}">{{ $section->displayTitle() }}</h2>
                @if ($section->displayLead())<p class="lead mt-3">{{ $section->displayLead() }}</p>@endif
            </div>
            <div class="flex flex-wrap gap-3">
                @module('appointments')<a href="{{ route('appointments.create') }}" class="btn btn-primary"><x-icon name="calendar-check" /> Demander un rendez-vous</a>@endmodule
                @foreach ($sites as $site)
                    @if ($site->primaryPhone())
                        <a href="{{ tel_link($site->primaryPhone()) }}" class="btn btn-secondary"><x-icon name="phone" /> {{ $site->city }}</a>
                    @endif
                @endforeach
                <a href="{{ route('contact') }}" class="btn btn-ghost"><x-icon name="mail" /> Écrire</a>
            </div>
        </div>
    </section>
