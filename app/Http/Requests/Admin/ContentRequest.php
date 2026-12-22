<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Règles communes aux formulaires de contenu du back-office.
 * L'autorisation fine est vérifiée dans les contrôleurs via les Policies.
 */
abstract class ContentRequest extends FormRequest
{
    /**
     * Contrôle d'accès avant validation : modification d'un contenu existant
     * selon sa Policy ; la création est vérifiée par le contrôleur.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user?->is_active) {
            return false;
        }
        foreach ($this->route()?->parameters() ?? [] as $parameter) {
            if ($parameter instanceof \Illuminate\Database\Eloquent\Model) {
                return $user->can('update', $parameter);
            }
        }

        return true;
    }

    /**
     * Vérifie le type MIME réel du fichier en lisant son contenu (signature),
     * indépendamment de l'extension et du type annoncé par le navigateur.
     *
     * @param  list<string>  $allowed
     */
    public static function realMime(array $allowed): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($allowed) {
            if (! $value instanceof \Illuminate\Http\UploadedFile || ! $value->isValid()) {
                return;
            }
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($value->getRealPath());
            if (! in_array($mime, $allowed, true)) {
                $fail('Le contenu du fichier ne correspond pas à un format autorisé.');
            }
        };
    }

    /** Image : type réel vérifié (finfo), poids et dimensions bornés. */
    public static function imageRules(bool $required = false): array
    {
        return [
            $required ? 'required' : 'nullable', 'file',
            'mimetypes:'.implode(',', config('security.uploads.image_mimes')),
            'mimes:jpg,jpeg,png,webp',
            'max:'.min((int) config('security.uploads.image_max_kb'), (int) \App\Support\Settings::get('media_image_max_kb', (string) config('security.uploads.image_max_kb'))),
            'dimensions:min_width=320,min_height=200,max_width=10000,max_height=10000',
            self::realMime(config('security.uploads.image_mimes')),
        ];
    }

    /** @return array<string, mixed> */
    protected function publicationRules(): array
    {
        return [
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'published_at' => ['nullable', 'date'],
        ];
    }

    /** @return array<string, mixed> */
    protected function seoRules(): array
    {
        return [
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ];
    }

    /** @return array<string, mixed> */
    protected function documentRules(): array
    {
        return [
            'documents' => ['nullable', 'array', 'max:10'],
            'documents.*' => ['file', 'mimetypes:'.implode(',', array_keys(\App\Services\MediaService::DOCUMENT_MIMES)), 'mimes:pdf,docx,xlsx,odt', 'max:'.config('security.uploads.document_max_kb'), self::realMime(array_keys(\App\Services\MediaService::DOCUMENT_MIMES))],
            'document_titles' => ['nullable', 'array'],
            'document_titles.*' => ['nullable', 'string', 'max:150'],
        ];
    }

    /** Galerie d'images et vidéos rattachées (téléversées ou YouTube). @return array<string, mixed> */
    /** Profils de contact affichés sur la page du contenu. */
    protected function contactRules(): array
    {
        return [
            'contact_profiles' => ['nullable', 'array', 'max:10'],
            'contact_profiles.*' => ['integer', Rule::exists('contact_profiles', 'id')],
        ];
    }

    protected function mediaRules(): array
    {
        return [
            'gallery' => ['nullable', 'array', 'max:30'],
            'gallery.*' => self::imageRules(true),
            'video_files' => ['nullable', 'array', 'max:5'],
            'video_files.*' => ['file', 'mimetypes:'.implode(',', config('security.uploads.video_mimes')), 'max:'.config('security.uploads.video_max_kb'), self::realMime(config('security.uploads.video_mimes'))],
            'video_urls' => ['nullable', 'string', 'max:2000'],
            'media_caption' => ['nullable', 'array'],
            'media_caption.*' => ['nullable', 'string', 'max:500'],
            'media_alt' => ['nullable', 'array'],
            'media_alt.*' => ['nullable', 'string', 'max:180'],
            'remove_media' => ['nullable', 'array'],
            'remove_media.*' => ['integer'],
            'gallery_library' => ['nullable', 'array', 'max:30'],
            'gallery_library.*' => ['integer'],
        ];
    }

    /** Champs à exclure de la sauvegarde du modèle (traités séparément). @return list<string> */
    public static function nonModelFields(): array
    {
        return ['cover', 'remove_cover', 'documents', 'document_titles', 'gallery', 'video_files', 'video_urls', 'media_caption', 'media_alt', 'remove_media', 'contact_profiles', 'social', 'social_message', 'image', 'remove_image', 'poster', 'remove_poster', 'youtube', 'cover_library', 'image_library', 'poster_library', 'gallery_library'];
    }

    /** @return array<string, mixed> */
    protected function slugRules(string $table): array
    {
        return ['slug' => ['nullable', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique($table, 'slug')->ignore($this->route()?->parameter(rtrim($table, 's'))?->id ?? null)]];
    }

    public function attributes(): array
    {
        return [
            'title' => 'titre', 'slug' => 'adresse (slug)', 'excerpt' => 'chapô', 'summary' => 'résumé', 'body' => 'contenu',
            'cover' => 'image', 'image' => 'image', 'status' => 'statut', 'published_at' => 'date de publication',
            'seo_title' => 'titre SEO', 'seo_description' => 'description SEO', 'documents.*' => 'document',
            'category_id' => 'catégorie', 'site_id' => 'implantation', 'event_starts_at' => 'début', 'event_ends_at' => 'fin',
            'youtube' => 'URL ou identifiant YouTube', 'sites' => 'implantations', 'icon' => 'icône',
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'L’adresse ne peut contenir que des lettres minuscules non accentuées, des chiffres et des tirets.',
            'mimetypes' => 'Le fichier :attribute n’est pas d’un format autorisé.',
        ];
    }
}
