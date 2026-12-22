<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentStatus;
use App\Models\Site;
use App\Support\YouTube;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class VideoRequest extends ContentRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'youtube' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'site_id' => ['nullable', 'integer', Rule::exists(Site::class, 'id')],
            'recorded_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'poster' => self::imageRules(),
            'poster_library' => ['nullable', 'integer'],
            'remove_poster' => ['nullable', 'boolean'],
        ] + $this->slugRules('videos') + $this->publicationRules();
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $raw = $this->input('youtube');
            $id = YouTube::extractId($raw);
            if (filled($raw) && ! $id) {
                $validator->errors()->add('youtube', 'Cette adresse n’est pas une vidéo YouTube reconnue. Collez l’URL de la vidéo (youtube.com/watch?v=… ou youtu.be/…) ou son identifiant à 11 caractères.');
            }
            if ($this->input('status') === ContentStatus::Published->value && ! $id) {
                $validator->errors()->add('youtube', 'Une vidéo ne peut être publiée qu’avec son URL YouTube.');
            }
        }];
    }

    public function youtubeId(): ?string
    {
        return YouTube::extractId($this->input('youtube'));
    }
}
