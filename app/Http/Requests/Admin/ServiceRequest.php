<?php

namespace App\Http\Requests\Admin;

use App\Models\Service;
use App\Models\Site;
use Illuminate\Validation\Rule;

class ServiceRequest extends ContentRequest
{
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(array_keys(Service::KINDS))],
            'title' => ['required', 'string', 'max:180'],
            'icon' => ['nullable', 'string', Rule::in(\App\View\Components\Icon::available())],
            'summary' => ['required', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:100000'],
            'extra_info' => ['nullable', 'string', 'max:20000'],
            'is_featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'sites' => ['nullable', 'array'],
            'sites.*' => ['integer', Rule::exists(Site::class, 'id')],
            'cover' => self::imageRules(),
            'cover_library' => ['nullable', 'integer'],
            'remove_cover' => ['nullable', 'boolean'],
        ] + $this->slugRules('services') + $this->publicationRules() + $this->seoRules() + $this->documentRules() + $this->contactRules();
    }
}
