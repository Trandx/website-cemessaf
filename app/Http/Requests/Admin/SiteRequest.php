<?php

namespace App\Http\Requests\Admin;

class SiteRequest extends ContentRequest
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->user()->can('manage-sites');
    }

    protected function prepareForValidation(): void
    {
        $lines = fn ($v) => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $v)), 'strlen'));
        $hours = [];
        foreach ($lines($this->input('opening_hours_text')) as $line) {
            [$days, $time] = array_pad(array_map('trim', explode(':', $line, 2)), 2, '');
            $hours[] = ['days' => $days, 'hours' => $time];
        }
        $this->merge([
            'phones' => $lines($this->input('phones_text')),
            'emails' => $lines($this->input('emails_text')),
            'specialties' => $lines($this->input('specialties_text')),
            'opening_hours' => $hours,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:80'],
            'neighborhood' => ['nullable', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
            'address_details' => ['nullable', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],
            'phones' => ['array', 'max:6'], 'phones.*' => ['string', 'max:32', 'regex:/^[0-9+().\s-]{6,32}$/'],
            'emails' => ['array', 'max:6'], 'emails.*' => ['email:rfc', 'max:190'],
            'specialties' => ['array', 'max:12'], 'specialties.*' => ['string', 'max:80'],
            'opening_hours' => ['array', 'max:10'], 'opening_hours.*.days' => ['required', 'string', 'max:60'], 'opening_hours.*.hours' => ['required', 'string', 'max:60'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'plus_code' => ['nullable', 'string', 'max:32'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'image' => self::imageRules(),
            'image_library' => ['nullable', 'integer'],
            'remove_image' => ['nullable', 'boolean'],
        ] + $this->slugRules('sites') + $this->seoRules();
    }

    public function messages(): array
    {
        return parent::messages() + [
            'phones.*.regex' => 'Chaque numéro ne peut contenir que des chiffres, espaces et les signes + ( ) - .',
            'emails.*.email' => 'L’adresse « :input » n’est pas une adresse électronique valide.',
            'opening_hours.*.hours.required' => 'Chaque ligne d’horaires doit suivre le format « Jours : horaires ».',
        ];
    }
}
