<?php

namespace App\Http\Requests;

use App\Models\Site;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation du formulaire de contact, avec deux protections anti-spam
 * invisibles : un champ piège (honeypot) et un délai minimal de saisie.
 */
class ContactRequest extends FormRequest
{
    public const MIN_SECONDS = 3;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim(strip_tags((string) $this->input('name'))),
            'subject' => trim(strip_tags((string) $this->input('subject'))),
            'phone' => trim((string) $this->input('phone')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'site_id' => ['required', 'integer', Rule::exists(Site::class, 'id')->where('is_active', true)],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc,strict', 'max:190'],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+().\s-]{6,32}$/'],
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'consent' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return [
            'site_id' => 'centre', 'name' => 'nom', 'email' => 'adresse électronique', 'phone' => 'téléphone',
            'subject' => 'objet', 'message' => 'message', 'consent' => 'consentement',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Le numéro de téléphone ne peut contenir que des chiffres, espaces et les signes + ( ) - .',
            'consent.accepted' => 'Merci de confirmer que vous acceptez que vos informations servent à vous répondre.',
        ];
    }

    /** Vrai si le formulaire présente les signes d'un envoi automatisé. */
    public function looksLikeSpam(): bool
    {
        if (filled($this->input('website'))) {
            return true; // champ piège rempli
        }
        $started = (int) decrypt_safe($this->input('started_at'));

        return $started === 0 || (time() - $started) < self::MIN_SECONDS || (time() - $started) > 86400;
    }
}
