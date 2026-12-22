<?php

namespace App\Http\Requests;

use App\Models\ContactProfile;
use App\Support\AppointmentSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Formulaire public de demande de rendez-vous (anti-robots : champ piège + délai minimal + limitation). */
class AppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array('form', AppointmentSettings::modes(), true);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim(strip_tags((string) $this->input('name'))),
            'phone' => trim((string) $this->input('phone')),
            'message' => trim((string) $this->input('message')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'contact_profile_id' => ['required', 'integer', Rule::exists(ContactProfile::class, 'id')->where('is_active', true)->where('use_for_appointments', true)],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc,strict', 'max:190'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^[0-9+().\s-]{6,32}$/'],
            'reason' => ['required', 'string', Rule::in(AppointmentSettings::reasons())],
            'preferred_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now()->addDays(AppointmentSettings::minDays())->toDateString(), 'before_or_equal:'.now()->addDays(AppointmentSettings::maxDays())->toDateString()],
            'preferred_time' => ['required', Rule::in(AppointmentSettings::timeSlots())],
            'message' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return [
            'contact_profile_id' => 'centre ou service', 'name' => 'nom et prénom', 'email' => 'adresse électronique', 'phone' => 'téléphone',
            'reason' => 'motif', 'preferred_date' => 'date souhaitée', 'preferred_time' => 'heure souhaitée', 'message' => 'message', 'consent' => 'consentement',
        ];
    }

    public function messages(): array
    {
        return [
            'preferred_date.after_or_equal' => 'Choisissez une date à partir du :date.',
            'preferred_date.before_or_equal' => 'Choisissez une date avant le :date.',
            'phone.regex' => 'Le numéro ne peut contenir que des chiffres, espaces et les signes + ( ) - .',
            'consent.accepted' => 'Merci d’accepter que vos informations servent à traiter votre demande.',
        ];
    }

    public function looksLikeSpam(): bool
    {
        if (filled($this->input('website'))) {
            return true;
        }
        $started = (int) decrypt_safe($this->input('started_at'));

        return $started === 0 || (time() - $started) < 4 || (time() - $started) > 86400;
    }
}
