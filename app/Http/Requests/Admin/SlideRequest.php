<?php

namespace App\Http\Requests\Admin;

use App\Models\Slide;
use Illuminate\Validation\Rule;

class SlideRequest extends ContentRequest
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->user()->can('manage-structure');
    }

    public function rules(): array
    {
        return [
            'placement' => ['required', Rule::in(array_keys(Slide::PLACEMENTS))],
            'title' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:300'],
            'image' => self::imageRules(! $this->route('slide')?->image_path && ! $this->filled('image_library')),
            'image_library' => ['nullable', 'integer'],
            'image_alt' => ['nullable', 'string', 'max:180'],
            'cta_label' => ['nullable', 'required_with:cta_url', 'string', 'max:60'],
            // Liens internes (/page) ou externes en https uniquement : pas de javascript:
            'cta_url' => ['nullable', 'required_with:cta_label', 'string', 'max:255', 'regex:#^(/[^/\s][^\s]*|/|https://[^\s]+)$#'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ] + $this->publicationRules();
    }

    public function messages(): array
    {
        return parent::messages() + ['cta_url.regex' => 'Le lien doit commencer par / (page du site) ou par https://.'];
    }
}
