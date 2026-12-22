<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Site;
use App\Services\MediaService;
use Illuminate\Database\Seeder;

/**
 * Pages institutionnelles, services et premières actualités.
 *
 * Règle éditoriale : ne rien inventer. Les textes publiés reprennent
 * uniquement des faits vérifiés (spécialités, implantations, gratuité de
 * la prise de rendez-vous, slogan). Les rubriques sans source fiable sont
 * créées en brouillon avec des consignes de rédaction pour l'équipe.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $media = app(MediaService::class);
        $yaounde = Site::query()->where('slug', 'yaounde')->first();
        $douala = Site::query()->where('slug', 'douala')->first();
        $published = ContentStatus::Published;
        $draft = ContentStatus::Draft;

        // ------------------------------------------------------------------
        // Pages institutionnelles
        // ------------------------------------------------------------------
        $pages = [
            [
                'slug' => 'presentation', 'title' => 'Qui sommes-nous', 'icon' => 'building-2', 'sort_order' => 1, 'status' => $published,
                'excerpt' => 'Le CEMESSAF, Centre Médical Spécialisé Sans Frontières, propose des consultations en ophtalmologie et en soins bucco-dentaires à Yaoundé et à Douala.',
                'body' => <<<'MD'
Le **CEMESSAF** — Centre Médical Spécialisé Sans Frontières — est un centre médical spécialisé présent dans les deux principales villes du Cameroun.

Il réunit deux spécialités :

- l'**ophtalmologie**, pour la santé des yeux et de la vision ;
- les **soins bucco-dentaires**, pour la santé de la bouche et des dents.

Le centre accueille les patients à **Yaoundé**, au quartier Mvog-Ada, et à **Douala**, au quartier Bonamoussadi. Dans les deux villes, la prise de rendez-vous est gratuite.
MD,
            ],
            [
                'slug' => 'vision-et-missions', 'title' => 'Vision et missions', 'icon' => 'target', 'sort_order' => 2, 'status' => $published,
                'excerpt' => "« Notre souci, c'est votre santé » : rapprocher des patients des soins spécialisés en ophtalmologie et en santé bucco-dentaire.",
                'body' => <<<'MD'
## Notre devise

> Notre souci, c'est votre santé.

## Nos missions

- Offrir des consultations spécialisées en ophtalmologie et en soins bucco-dentaires.
- Être accessible dans deux villes : Yaoundé et Douala.
- Faciliter l'accès aux soins grâce à une prise de rendez-vous gratuite.
MD,
            ],
            [
                'slug' => 'historique', 'title' => 'Historique', 'icon' => 'history', 'sort_order' => 3, 'status' => $draft,
                'excerpt' => 'Les grandes étapes du CEMESSAF.',
                'body' => <<<'MD'
*Brouillon — à compléter par le CEMESSAF avant publication.*

Informations à renseigner : année de création, fondateurs, ouverture du centre de Yaoundé, ouverture du centre de Douala, étapes marquantes (nouveaux équipements, partenariats, campagnes).
MD,
            ],
            [
                'slug' => 'objectifs', 'title' => 'Objectifs', 'icon' => 'flag', 'sort_order' => 4, 'status' => $draft,
                'excerpt' => 'Nos objectifs pour les années à venir.',
                'body' => <<<'MD'
*Brouillon — à compléter par le CEMESSAF avant publication.*

Indiquez ici les objectifs officiels du centre (qualité des soins, accessibilité, prévention, développement des implantations…).
MD,
            ],
            [
                'slug' => 'organisation', 'title' => 'Organisation', 'icon' => 'network', 'sort_order' => 5, 'status' => $published,
                'excerpt' => 'Deux centres, deux spécialités, une même organisation.',
                'body' => <<<'MD'
Le CEMESSAF est organisé autour de **deux implantations**, qui proposent chacune les deux spécialités du centre.

| Implantation | Quartier | Spécialités |
| --- | --- | --- |
| Yaoundé | Mvog-Ada | Ophtalmologie, soins bucco-dentaires |
| Douala | Bonamoussadi | Soins bucco-dentaires, ophtalmologie |

Chaque centre dispose de ses propres numéros de téléphone et de sa propre adresse électronique : retrouvez-les sur la page **Nos centres**.
MD,
            ],
            [
                'slug' => 'equipe', 'title' => 'Équipe et responsables', 'icon' => 'users', 'sort_order' => 6, 'status' => $draft,
                'excerpt' => 'Les professionnels de santé du CEMESSAF.',
                'body' => <<<'MD'
*Brouillon — à compléter par le CEMESSAF avant publication.*

Présentez les responsables et les praticiens de chaque centre (nom, fonction, spécialité, implantation), avec leur accord.
MD,
            ],
            [
                'slug' => 'confidentialite', 'section' => 'information', 'title' => 'Confidentialité et données personnelles', 'icon' => 'shield-check', 'sort_order' => 10, 'status' => $published,
                'excerpt' => 'Comment le site traite les informations transmises par le formulaire de contact.',
                'body' => <<<'MD'
## Formulaire de contact

Lorsque vous écrivez au CEMESSAF depuis ce site, nous enregistrons votre nom, votre adresse électronique, votre numéro de téléphone s'il est indiqué, le centre concerné et votre message. Ces informations servent uniquement à vous répondre.

Ne transmettez pas d'informations médicales détaillées par ce formulaire : pour toute question sur votre santé, appelez directement le centre.

## Cookies

Le site utilise uniquement les cookies nécessaires à son fonctionnement (session et protection des formulaires). Les vidéos YouTube ne sont chargées que lorsque vous cliquez sur le bouton de lecture, via le domaine youtube-nocookie.com.

## Vos droits

Pour consulter ou faire supprimer les informations que vous nous avez transmises, écrivez au centre concerné.
MD,
            ],
        ];

        foreach ($pages as $data) {
            Page::query()->updateOrCreate(['slug' => $data['slug']], $data + ['section' => 'institution']);
        }

        // ------------------------------------------------------------------
        // Services (spécialités) et activités
        // ------------------------------------------------------------------
        $services = [
            [
                'slug' => 'ophtalmologie', 'kind' => 'service', 'title' => 'Ophtalmologie', 'icon' => 'eye', 'sort_order' => 1,
                'is_featured' => true, 'image' => 'iris.jpg',
                'summary' => 'Consultations pour la santé des yeux et de la vision, à Yaoundé et à Douala.',
                'body' => <<<'MD'
L'ophtalmologie est la spécialité médicale consacrée aux yeux et à la vision. Le CEMESSAF propose des consultations d'ophtalmologie dans ses deux centres.

Pour connaître les examens et les soins disponibles, ou pour préparer votre visite, appelez le centre de votre choix.
MD,
                'extra_info' => "**Rendez-vous :** gratuit, par téléphone.\n\n**Centres :** Yaoundé (Mvog-Ada) et Douala (Bonamoussadi).",
            ],
            [
                'slug' => 'soins-bucco-dentaires', 'kind' => 'service', 'title' => 'Soins bucco-dentaires', 'icon' => 'smile', 'sort_order' => 2,
                'is_featured' => true, 'image' => 'teeth.jpg',
                'summary' => 'Consultations et soins pour la santé de la bouche et des dents, à Yaoundé et à Douala.',
                'body' => <<<'MD'
Les soins bucco-dentaires concernent la santé des dents, des gencives et de la bouche. Le CEMESSAF dispose d'un cabinet dentaire dans chacun de ses deux centres.

Pour connaître les soins proposés ou préparer votre visite, appelez le centre de votre choix.
MD,
                'extra_info' => "**Rendez-vous :** gratuit, par téléphone.\n\n**Centres :** Yaoundé (Mvog-Ada) et Douala (Bonamoussadi).",
            ],
            [
                'slug' => 'prise-de-rendez-vous', 'kind' => 'service', 'title' => 'Prise de rendez-vous', 'icon' => 'calendar-check', 'sort_order' => 3,
                'is_featured' => false, 'image' => 'route.jpg',
                'summary' => 'La prise de rendez-vous est gratuite : appelez le centre de Yaoundé ou de Douala.',
                'body' => <<<'MD'
Prendre rendez-vous au CEMESSAF est **gratuit**.

- **Yaoundé (Mvog-Ada) :** +237 679 31 30 61 ou +237 660 91 33 44
- **Douala (Bonamoussadi) :** +237 691 81 02 18 ou +237 674 94 52 65

Vous pouvez aussi nous écrire depuis la page Contact : le centre concerné vous recontactera.
MD,
                'extra_info' => null,
            ],
        ];

        foreach ($services as $data) {
            $image = $data['image'];
            unset($data['image']);
            $service = Service::query()->updateOrCreate(['slug' => $data['slug']], $data + ['status' => $published]);
            $service->sites()->sync(array_filter([$yaounde?->id, $douala?->id]));
            if (! $service->cover_path) {
                $service->update(['cover_path' => $media->storeImage(__DIR__.'/assets/'.$image, 'services')['path']]);
            }
        }

        // ------------------------------------------------------------------
        // Catégories et actualités (annonces factuelles)
        // ------------------------------------------------------------------
        $categories = [];
        foreach ([
            ['slug' => 'vie-du-centre', 'name' => 'Vie du centre', 'sort_order' => 1],
            ['slug' => 'informations-pratiques', 'name' => 'Informations pratiques', 'sort_order' => 2],
            ['slug' => 'prevention-et-sante', 'name' => 'Prévention et santé', 'sort_order' => 3],
        ] as $cat) {
            $categories[$cat['slug']] = Category::query()->updateOrCreate(['slug' => $cat['slug']], $cat);
        }

        $posts = [
            [
                'slug' => 'nouveau-site-internet-du-cemessaf', 'title' => 'Le CEMESSAF lance son nouveau site internet',
                'category' => 'vie-du-centre', 'image' => 'lenses.jpg', 'days_ago' => 0, 'featured' => true,
                'excerpt' => 'Spécialités, adresses, horaires, actualités et vidéos : retrouvez toutes les informations utiles sur nos deux centres.',
                'body' => <<<'MD'
Le CEMESSAF met en ligne une nouvelle version de son site internet. Il a été pensé pour vous permettre de trouver rapidement l'information utile, depuis un ordinateur comme depuis un téléphone.

## Ce que vous y trouverez

- la présentation de nos deux spécialités : l'ophtalmologie et les soins bucco-dentaires ;
- les adresses, numéros de téléphone et horaires de nos centres de **Yaoundé** et de **Douala** ;
- nos actualités et nos vidéos ;
- un formulaire pour écrire directement au centre de votre choix.
MD,
            ],
            [
                'slug' => 'prendre-rendez-vous-gratuitement', 'title' => 'Prendre rendez-vous : un service gratuit',
                'category' => 'informations-pratiques', 'image' => 'chart.jpg', 'days_ago' => 1, 'featured' => false,
                'excerpt' => 'Au CEMESSAF, la prise de rendez-vous ne coûte rien. Voici les numéros à appeler à Yaoundé et à Douala.',
                'body' => <<<'MD'
La prise de rendez-vous au CEMESSAF est **gratuite**, que ce soit pour une consultation d'ophtalmologie ou de soins bucco-dentaires.

## Yaoundé — Mvog-Ada

Appelez le +237 679 31 30 61 ou le +237 660 91 33 44.

## Douala — Bonamoussadi

Appelez le +237 691 81 02 18 ou le +237 674 94 52 65. Le centre est ouvert du lundi au samedi, de 8 h à 17 h.
MD,
            ],
            [
                'slug' => 'deux-centres-yaounde-et-douala', 'title' => 'Deux centres pour vous accueillir, à Yaoundé et à Douala',
                'category' => 'informations-pratiques', 'image' => 'route.jpg', 'days_ago' => 2, 'featured' => false,
                'excerpt' => 'Mvog-Ada à Yaoundé, Bonamoussadi à Douala : comment trouver nos centres.',
                'body' => <<<'MD'
Le CEMESSAF vous accueille dans deux villes.

## À Yaoundé

Le centre se trouve au 1er étage de l'immeuble attenant à l'ancienne station Shell de **Mvog-Ada**.

## À Douala

Le centre se trouve à **Bonamoussadi**, rue de l'ancien Hôtel Cheval Blanc.

Les deux centres proposent l'ophtalmologie et les soins bucco-dentaires. Retrouvez le plan d'accès de chacun sur la page **Nos centres**.
MD,
            ],
        ];

        foreach ($posts as $data) {
            $post = Post::query()->updateOrCreate(['slug' => $data['slug']], [
                'type' => 'news',
                'title' => $data['title'],
                'excerpt' => $data['excerpt'],
                'body' => $data['body'],
                'category_id' => $categories[$data['category']]->id,
                'status' => $published,
                'published_at' => now()->subDays($data['days_ago'])->setTime(9, 0),
                'is_featured' => $data['featured'],
            ]);
            if (! $post->cover_path) {
                $post->update([
                    'cover_path' => $media->storeImage(__DIR__.'/assets/'.$data['image'], 'posts')['path'],
                    'cover_alt' => 'Illustration',
                ]);
            }
        }
    }
}
