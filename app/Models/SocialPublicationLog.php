<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialPublicationLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['social_publication_id', 'attempt', 'status', 'message', 'http_status'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
