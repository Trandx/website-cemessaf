<?php

namespace App\Http\Requests\Admin;

use App\Models\Page;
use Illuminate\Validation\Rule;

class PageRequest extends ContentRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'section' => ['required', Rule::in(array_keys(Page::SECTIONS))],
            'icon' => ['nullable', 'string', Rule::in(\App\View\Components\Icon::available())],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:100000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'cover' => self::imageRules(),
            'cover_library' => ['nullable', 'integer'],
            'remove_cover' => ['nullable', 'boolean'],
        ] + $this->slugRules('pages') + $this->publicationRules() + $this->seoRules() + $this->documentRules() + $this->mediaRules() + $this->contactRules();
    }
}
