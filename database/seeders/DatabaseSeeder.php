<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Contenus initiaux du site.
 *
 * Toutes les informations publiées proviennent de sources publiques sur le
 * CEMESSAF (ancien site cemessaf.com, annuaires professionnels) : nom,
 * slogan, adresses, téléphones, e-mails, spécialités et horaires de Douala.
 * Les rubriques pour lesquelles aucune information fiable n'était
 * disponible (historique détaillé, objectifs, équipe) sont créées en
 * brouillon, avec des indications de rédaction, et ne sont pas publiées.
 *
 * Les seeders sont idempotents : ils peuvent être relancés sans doublons.
 * Aucun compte utilisateur n'est créé ici : voir `php artisan cemessaf:create-admin`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            SiteSeeder::class,
            ContentSeeder::class,
            MediaSeeder::class,
            WebxSeeder::class,
        ]);
    }
}
