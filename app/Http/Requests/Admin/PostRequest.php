<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use App\Models\Post;
use App\Models\Site;
use Illuminate\Validation\Rule;

class PostRequest extends ContentRequest
{
    public function rules(): array
    {
        $isEvent = $this->input('type') === 'event';

        return [
            'type' => ['required', Rule::in(array_keys(Post::TYPES))],
            'title' => ['required', 'string', 'max:180'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:100000'],
            'category_id' => ['nullable', 'integer', Rule::exists(Category::class, 'id')],
            'site_id' => ['nullable', 'integer', Rule::exists(Site::class, 'id')],
            'is_featured' => ['nullable', 'boolean'],
            'event_starts_at' => [$isEvent ? 'required' : 'nullable', 'date'],
            'event_ends_at' => ['nullable', 'date', 'after_or_equal:event_starts_at'],
            'event_location' => ['nullable', 'string', 'max:180'],
            'event_participation' => ['nullable', 'string', 'max:5000'],
            'event_registration_url' => ['nullable', 'url:https,http', 'max:255'],
            'author_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'social' => ['nullable', 'array'],
            'social.*' => ['integer', Rule::exists('social_integrations', 'id')->where('is_active', true)],
            'social_message' => ['nullable', 'array'],
            'social_message.*' => ['nullable', 'string', 'max:5000'],
            'cover' => self::imageRules(),
            'cover_library' => ['nullable', 'integer'],
            'cover_alt' => ['nullable', 'string', 'max:180'],
            'remove_cover' => ['nullable', 'boolean'],
        ] + $this->slugRules('posts') + $this->publicationRules() + $this->seoRules() + $this->documentRules() + $this->mediaRules() + $this->contactRules();
    }
}
