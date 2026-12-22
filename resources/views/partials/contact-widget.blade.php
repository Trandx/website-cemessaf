{{-- Bouton de contact flottant : généré à partir des profils et canaux actifs --}}
@if ($contactProfiles->isNotEmpty())
    <div data-contact-widget>
        <button type="button" class="btn btn-primary contact-fab" data-contact-toggle aria-expanded="false" aria-controls="contact-panel">
            <x-icon name="message-circle" /> <span>Nous contacter</span>
        </button>
        <div id="contact-panel" class="card contact-panel" role="dialog" aria-label="Moyens de contact" hidden>
            <div class="card-header">
                <p class="card-title">Comment nous joindre ?</p>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-contact-close><x-icon name="x" /><span class="sr-only">Fermer</span></button>
            </div>
            <div class="card-body min-h-0 flex-1 space-y-3 overflow-y-auto">
                @foreach ($contactProfiles as $profile)
                    <x-contact-profile :profile="$profile" />
                @endforeach
            </div>
            <div class="border-t border-line p-2">
                @module('appointments')<a href="{{ route('appointments.create') }}" class="btn btn-primary btn-sm w-full"><x-icon name="calendar-check" /> Demander un rendez-vous</a>@endmodule
            </div>
        </div>
    </div>
@endif
