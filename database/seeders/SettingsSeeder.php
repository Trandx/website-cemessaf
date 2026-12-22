<?php

namespace Database\Seeders;

use App\Support\Settings;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        Settings::put([
            'site_name' => 'CEMESSAF',
            'site_full_name' => 'Centre Médical Spécialisé Sans Frontières',
            'tagline' => "Notre souci, c'est votre santé",
            'appointment_note' => 'La prise de rendez-vous est gratuite.',
        ]);
    }
}
