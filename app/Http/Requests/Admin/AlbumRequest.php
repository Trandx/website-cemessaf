<?php

namespace App\Http\Requests\Admin;

use App\Models\Site;
use Illuminate\Validation\Rule;

class AlbumRequest extends ContentRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'site_id' => ['nullable', 'integer', Rule::exists(Site::class, 'id')],
            'event_date' => ['nullable', 'date'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ] + $this->slugRules('albums') + $this->publicationRules();
    }
}
