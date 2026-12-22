<?php

namespace App\Models;

use App\Models\Concerns\HasMediaItems;
use App\Models\Concerns\HasContactProfiles;
use App\Models\Concerns\HasPublication;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RendersMarkdown;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Page institutionnelle (historique, vision et missions, organisation, etc.)
 * ou page d'information (confidentialité).
 */
class Page extends Model
{
    use HasContactProfiles, HasFactory, HasMediaItems, HasPublication, HasSlug, RendersMarkdown;

    public const SECTIONS = [
        'institution' => 'Présentation institutionnelle',
        'information' => 'Informations légales et pratiques',
    ];

    protected $fillable = [
        'title', 'slug', 'section', 'icon', 'excerpt', 'body', 'cover_path', 'status', 'published_at',
        'sort_order', 'seo_title', 'seo_description', 'author_id',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /** Adresse publique selon la rubrique de la page. */
    public function publicUrl(): string
    {
        return $this->section === 'institution' ? route('institution.show', $this) : route('information.show', $this);
    }
}
