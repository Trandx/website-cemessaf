<?php

namespace Database\Seeders;

use App\Models\Site;
use App\Services\MediaService;
use Illuminate\Database\Seeder;

/**
 * Implantations de Yaoundé et de Douala.
 *
 * Sources : ancien site cemessaf.com (adresses, téléphones, e-mails),
 * annuaires professionnels (spécialités, étage à Yaoundé, horaires et
 * coordonnées GPS de Douala, codes Plus Code des deux centres).
 * Les horaires de Yaoundé n'ont pas été trouvés : ils restent vides.
 */
class SiteSeeder extends Seeder
{
    public function run(): void
    {
        $media = app(MediaService::class);

        $sites = [
            [
                'slug' => 'yaounde',
                'name' => 'CEMESSAF Yaoundé',
                'city' => 'Yaoundé',
                'neighborhood' => 'Mvog-Ada',
                'address' => 'Ancien Shell Mvog-Ada, Yaoundé',
                'address_details' => "1er étage de l'immeuble attenant à l'ancienne station Shell de Mvog-Ada",
                'summary' => 'Ophtalmologie et soins bucco-dentaires au cœur de Yaoundé, à Mvog-Ada.',
                'description' => "Le centre de Yaoundé accueille les patients au 1er étage de l'immeuble attenant à l'ancienne station Shell de Mvog-Ada.\n\nIl propose des consultations en **ophtalmologie** et en **soins bucco-dentaires**. La prise de rendez-vous est gratuite : appelez le centre pour convenir d'un créneau.",
                'phones' => ['+237 679 31 30 61', '+237 660 91 33 44'],
                'emails' => ['cemessaf@gmail.com'],
                'opening_hours' => null,
                'specialties' => ['Ophtalmologie', 'Soins bucco-dentaires'],
                'latitude' => 3.8632,
                'longitude' => 11.5263,
                'plus_code' => 'VG7G+7GJ Yaoundé',
                'sort_order' => 1,
                'image' => 'chart.jpg',
            ],
            [
                'slug' => 'douala',
                'name' => 'CEMESSAF Douala',
                'city' => 'Douala',
                'neighborhood' => 'Bonamoussadi',
                'address' => "Rue de l'ancien Hôtel Cheval Blanc, Bonamoussadi, Douala",
                'address_details' => null,
                'summary' => 'Soins bucco-dentaires et ophtalmologie à Bonamoussadi, Douala.',
                'description' => "Le centre de Douala est situé à Bonamoussadi, rue de l'ancien Hôtel Cheval Blanc.\n\nIl propose des consultations en **soins bucco-dentaires** et en **ophtalmologie**, du lundi au samedi. La prise de rendez-vous est gratuite : appelez le centre pour convenir d'un créneau.",
                'phones' => ['+237 691 81 02 18', '+237 674 94 52 65'],
                'emails' => ['tsabimmo@gmail.com'],
                'opening_hours' => [
                    ['days' => 'Lundi – samedi', 'hours' => '08:00 – 17:00'],
                    ['days' => 'Dimanche', 'hours' => 'Fermé'],
                ],
                'specialties' => ['Soins bucco-dentaires', 'Ophtalmologie'],
                'latitude' => 4.0900039,
                'longitude' => 9.7460212,
                'plus_code' => '3PRW+2C2 Douala',
                'sort_order' => 2,
                'image' => 'teeth.jpg',
            ],
        ];

        foreach ($sites as $data) {
            $image = $data['image'];
            unset($data['image']);
            $site = Site::query()->updateOrCreate(['slug' => $data['slug']], $data);

            if (! $site->image_path) {
                $site->update(['image_path' => $media->storeImage(__DIR__.'/assets/'.$image, 'sites')['path']]);
            }
        }
    }
}
