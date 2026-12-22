<?php

namespace Database\Seeders;

use App\Models\ContactChannel;
use App\Models\ContactProfile;
use App\Models\Site;
use App\Models\Theme;
use App\Services\ThemeService;
use App\Support\Permissions;
use App\Support\Settings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Web-X : permissions par défaut, thème publié de l'entreprise cliente (CEMESSAF),
 * profils de contact et réglages des modules.
 *
 * Profils de contact : seuls les numéros publiés par le CEMESSAF sont utilisés.
 * L'usage de ces numéros sur WhatsApp n'étant pas confirmé, les canaux WhatsApp
 * sont créés DÉSACTIVÉS : à activer dans Paramètres › Profils de contact après vérification.
 */
class WebxSeeder extends Seeder
{
    public function run(): void
    {
        if (! DB::table('role_permissions')->exists()) {
            Permissions::reset();
        }

        // Thème publié (couleurs CEMESSAF).
        if (! Theme::query()->where('status', 'published')->exists()) {
            Theme::create(['status' => 'published', 'tokens' => ThemeService::DEFAULTS, 'published_at' => now(), 'label' => 'Thème initial']);
            app(ThemeService::class)->flush();
        }

        // Identité visuelle : logo provisoire du CEMESSAF, assaini et animable.
        $identity = app(\App\Services\IdentityService::class);
        if (! $identity->logo('main')) {
            $svg = file_get_contents(public_path('images/logo-cemessaf.svg'));
            $base = 'branding/'.Str::uuid();
            \App\Support\Media::disk()->put($base.'.svg', \App\Support\SvgSanitizer::sanitize($svg));
            \App\Support\Media::disk()->put($base.'-trace.svg', \App\Support\SvgSanitizer::sanitize($svg, true));
            $logo = ['type' => 'svg', 'path' => $base.'.svg', 'trace' => $base.'-trace.svg'];
            $identity->save(['main' => $logo, 'secondary' => $logo, 'favicon' => $logo]);
        }

        $sites = Site::query()->get()->keyBy('slug');
        $profiles = [
            ['name' => 'Centre de Yaoundé (Mvog-Ada)', 'site' => 'yaounde', 'phone' => '679 31 30 61', 'alt' => '660 91 33 44', 'email' => 'cemessaf@gmail.com', 'sort' => 1],
            ['name' => 'Centre de Douala (Bonamoussadi)', 'site' => 'douala', 'phone' => '691 81 02 18', 'alt' => '674 94 52 65', 'email' => 'tsabimmo@gmail.com', 'sort' => 2],
        ];
        foreach ($profiles as $p) {
            $profile = ContactProfile::query()->firstOrCreate(['name' => $p['name']], [
                'description' => 'Ophtalmologie et soins bucco-dentaires.',
                'country_code' => '+237', 'phone' => $p['phone'], 'site_id' => $sites[$p['site']]->id ?? null,
                'is_active' => true, 'show_in_widget' => true, 'use_for_appointments' => true, 'sort_order' => $p['sort'],
            ]);
            if ($profile->channels()->doesntExist()) {
                $profile->channels()->createMany([
                    ['type' => 'phone', 'label' => 'Appeler', 'is_active' => true, 'sort_order' => 1],
                    ['type' => 'phone', 'label' => 'Autre numéro', 'value' => '+237 '.$p['alt'], 'is_active' => true, 'sort_order' => 2],
                    ['type' => 'whatsapp', 'label' => 'WhatsApp (à confirmer)', 'prefilled_message' => 'Bonjour, je souhaite des informations.', 'is_active' => false, 'sort_order' => 3],
                    ['type' => 'email', 'label' => 'Écrire un e-mail', 'value' => $p['email'], 'is_active' => true, 'sort_order' => 4],
                ]);
            }
        }

        Settings::put([
            'appointments_whatsapp_message' => Settings::get('appointments_whatsapp_message') ?: 'Bonjour, je souhaite prendre un rendez-vous au CEMESSAF.',
            'appointments_reasons' => Settings::get('appointments_reasons') ?: "Consultation d’ophtalmologie\nSoins bucco-dentaires\nContrôle ou suivi\nAutre motif",
        ]);
    }
}
