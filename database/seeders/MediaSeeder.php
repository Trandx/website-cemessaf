<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\Album;
use App\Models\Photo;
use App\Models\Site;
use App\Models\Slide;
use App\Models\Video;
use App\Services\MediaService;
use Illuminate\Database\Seeder;

/**
 * Carrousel d'accueil, galerie et vidéos.
 *
 * - Galerie : des illustrations aux couleurs du site, légendées comme telles,
 *   à remplacer par les photographies du CEMESSAF depuis le back-office.
 * - Vidéos : l'ancien site présentait six vidéos YouTube (« Ophtalmologique
 *   Yaoundé », « Cabinet Dentaire Douala »…). Leurs identifiants n'ont pas pu
 *   être récupérés : elles sont créées en brouillon, sans identifiant, et
 *   n'apparaissent qu'une fois l'URL YouTube saisie et la vidéo publiée.
 */
class MediaSeeder extends Seeder
{
    public function run(): void
    {
        $media = app(MediaService::class);
        $published = ContentStatus::Published;
        $yaounde = Site::query()->where('slug', 'yaounde')->value('id');
        $douala = Site::query()->where('slug', 'douala')->value('id');

        // Carrousel principal ------------------------------------------------
        $slides = [
            ['title' => 'Ophtalmologie et soins bucco-dentaires', 'subtitle' => 'Deux spécialités, proposées dans nos centres de Yaoundé et de Douala.', 'cta_label' => 'Voir nos services', 'cta_url' => '/services', 'image' => 'iris.jpg', 'sort_order' => 1],
            ['title' => 'La prise de rendez-vous est gratuite', 'subtitle' => 'Appelez le centre de votre choix ou écrivez-nous depuis la page Contact.', 'cta_label' => 'Contacter un centre', 'cta_url' => '/contact', 'image' => 'duochrome.jpg', 'sort_order' => 2],
            ['title' => 'Mvog-Ada à Yaoundé, Bonamoussadi à Douala', 'subtitle' => 'Adresses, téléphones et plans d’accès de nos deux centres.', 'cta_label' => 'Trouver un centre', 'cta_url' => '/nos-centres', 'image' => 'route.jpg', 'sort_order' => 3],
        ];
        foreach ($slides as $data) {
            $image = $data['image'];
            unset($data['image']);
            $slide = Slide::query()->updateOrCreate(['placement' => 'home', 'title' => $data['title']], $data + ['status' => $published, 'image_alt' => 'Illustration']);
            if (! $slide->image_path) {
                $slide->update(['image_path' => $media->storeImage(__DIR__.'/assets/'.$image, 'slides')['path']]);
            }
        }

        // Galerie -------------------------------------------------------------
        $albums = [
            ['slug' => 'ophtalmologie', 'title' => 'Ophtalmologie', 'site_id' => null, 'sort_order' => 1,
                'description' => 'Illustrations de la spécialité. Les photographies des consultations seront ajoutées par le centre.',
                'photos' => [['iris.jpg', 'Illustration : l’iris'], ['chart.jpg', 'Illustration : échelle d’acuité visuelle'], ['duochrome.jpg', 'Illustration : test duochrome'], ['lenses.jpg', 'Illustration : verres correcteurs']]],
            ['slug' => 'soins-bucco-dentaires', 'title' => 'Soins bucco-dentaires', 'site_id' => null, 'sort_order' => 2,
                'description' => 'Illustrations de la spécialité. Les photographies du cabinet dentaire seront ajoutées par le centre.',
                'photos' => [['teeth.jpg', 'Illustration : la dentition']]],
            ['slug' => 'nos-centres', 'title' => 'Nos centres', 'site_id' => null, 'sort_order' => 3,
                'description' => 'Yaoundé et Douala. Les photographies des locaux seront ajoutées par le centre.',
                'photos' => [['route.jpg', 'Illustration : nos deux villes']]],
        ];
        foreach ($albums as $data) {
            $photos = $data['photos'];
            unset($data['photos']);
            $album = Album::query()->updateOrCreate(['slug' => $data['slug']], $data + ['status' => $published]);
            if ($album->photos()->doesntExist()) {
                foreach ($photos as $i => [$file, $caption]) {
                    $stored = $media->storeImage(__DIR__.'/assets/'.$file, 'gallery');
                    Photo::create([
                        'album_id' => $album->id, 'path' => $stored['path'], 'width' => $stored['width'], 'height' => $stored['height'],
                        'caption' => $caption, 'alt' => $caption, 'is_cover' => $i === 0, 'sort_order' => $i,
                    ]);
                }
            }
        }

        // Vidéos (brouillons : identifiants YouTube à renseigner) -------------
        $videos = [
            ['Ophtalmologie — Yaoundé', $yaounde], ['Ophtalmologie — Douala', $douala],
            ['Cabinet dentaire — Yaoundé', $yaounde], ['Cabinet dentaire — Douala', $douala],
            ['Accueil — Yaoundé', $yaounde], ['Accueil — Douala', $douala],
        ];
        foreach ($videos as $i => [$title, $siteId]) {
            Video::query()->firstOrCreate(['title' => $title], [
                'site_id' => $siteId,
                'description' => 'Vidéo présentée sur l’ancien site du CEMESSAF. Renseignez son URL YouTube pour la publier.',
                'status' => ContentStatus::Draft,
                'sort_order' => $i + 1,
            ]);
        }
    }
}
