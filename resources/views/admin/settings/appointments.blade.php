<x-layouts.admin title="Prise de rendez-vous" subtitle="Moyens proposés aux visiteurs, motifs, créneaux et messages." :breadcrumbs="['Paramètres' => route('admin.settings.hub')]">
    <form method="POST" action="{{ route('admin.appointment-settings.update') }}" novalidate>
        @csrf @method('PUT')
        <div class="grid gap-3 lg:grid-cols-2">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Moyens proposés</h2></div>
                <div class="card-body space-y-2.5">
                    <x-admin.checkbox name="appointments_call_enabled" label="Appel téléphonique" :checked="($s['appointments_call_enabled'] ?? '1') === '1'" hint="Numéros des profils de contact « Proposer pour les rendez-vous »." />
                    <x-admin.checkbox name="appointments_whatsapp_enabled" label="WhatsApp" :checked="($s['appointments_whatsapp_enabled'] ?? '1') === '1'" hint="Affiché seulement si un canal WhatsApp est actif dans un profil de contact." />
                    <x-admin.checkbox name="appointments_form_enabled" label="Formulaire en ligne" :checked="($s['appointments_form_enabled'] ?? '1') === '1'" />
                    @error('appointments_form_enabled')<p class="field-error"><x-icon name="circle-alert" /> {{ $message }}</p>@enderror
                    <x-admin.textarea name="appointments_intro" label="Texte d’introduction" :value="$s['appointments_intro'] ?? ''" rows="2" maxlength="300" />
                    <x-admin.textarea name="appointments_whatsapp_message" label="Message WhatsApp prérempli" :value="\App\Support\AppointmentSettings::whatsappTemplate()" rows="2" maxlength="300" required hint="Le visiteur peut le compléter avant l’envoi." />
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h2 class="card-title">Formulaire</h2></div>
                <div class="card-body grid gap-3 sm:grid-cols-2">
                    <x-admin.textarea name="appointments_reasons" label="Motifs proposés (un par ligne)" :value="$reasons" rows="5" class="sm:col-span-2" required />
                    <x-admin.input name="appointments_min_days" type="number" label="Délai minimum (jours)" :value="\App\Support\AppointmentSettings::minDays()" min="0" max="30" required />
                    <x-admin.input name="appointments_max_days" type="number" label="Réservation jusqu’à (jours)" :value="\App\Support\AppointmentSettings::maxDays()" min="7" max="365" required />
                    <x-admin.input name="appointments_slot_start" type="time" label="Premier créneau" :value="$s['appointments_slot_start'] ?? '08:00'" required />
                    <x-admin.input name="appointments_slot_end" type="time" label="Dernier créneau" :value="$s['appointments_slot_end'] ?? '17:00'" required hint="Créneaux de 30 minutes." />
                    <x-admin.checkbox name="appointments_visitor_emails" label="E-mails aux visiteurs" :checked="($s['appointments_visitor_emails'] ?? '1') === '1'" class="sm:col-span-2" hint="Accusé de réception, confirmation, nouvelle date, refus ou annulation." />
                </div>
            </div>
        </div>
        <x-admin.form-actions :cancel="route('admin.settings.hub')" />
    </form>
</x-layouts.admin>
