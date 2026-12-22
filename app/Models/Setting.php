<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Paramètre clé/valeur du site (nom, slogan, réseaux sociaux, SEO par défaut…).
 * Lecture via App\Support\Settings, qui met les valeurs en cache.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];
}
