# Web-X — CMS et site institutionnel du CEMESSAF

Site du **Centre Médical Spécialisé Sans Frontières** (CEMESSAF) : ophtalmologie et soins bucco-dentaires à **Yaoundé** (Mvog-Ada) et à **Douala** (Bonamoussadi), administré par **Web-X**.

Application **Laravel 12** complète :

- un **site public** responsive : écran de démarrage au logo de l’entreprise, prise de rendez-vous (appel, WhatsApp, formulaire), bouton de contact dynamique ;
- **Web-X**, le back-office sécurisé, avec sa propre identité visuelle :
  - page d’accueil composée depuis le CMS : sections choisies, ordonnées par glisser-déposer, blocs de texte libres ;
  - contenus avec statuts Brouillon, Programmé, Publié et Archivé ;
  - événements diffusés automatiquement sur **Facebook, Instagram, LinkedIn, Telegram, X, WhatsApp et YouTube** ;
  - **apparence** (couleurs, modes clair, sombre ou automatique, typographie) avec aperçu en direct, séparée de l’**identité visuelle** (logos, favicon, nom, slogan, ressources) ;
  - **menus** du site modifiables, **médiathèque** centralisée (dossiers, métadonnées, réutilisation), espaces de stockage **public et privé** (serveur ou **RustFS / S3**, même serveur possible), permissions IAM minimales, migration vérifiée ;
  - textes éditoriaux en **Markdown** (aperçu, rendu assaini) ;
  - administration organisée en deux espaces, **Site web** et **CMS** ;
  - enregistrements et navigation **sans rechargement** ;
  - profils de contact, rendez-vous, notifications, permissions par rôle, modules activables, maintenance ;
  - interface compacte (section 18 du cahier des charges).

**Guides :**

- [`docs/ADMINISTRATION.md`](docs/ADMINISTRATION.md) : utilisation du back-office ;
- [`docs/TECHNIQUE.md`](docs/TECHNIQUE.md) : architecture des modules Web-X ;
- [`docs/DEPLOIEMENT.md`](docs/DEPLOIEMENT.md) : worker, planificateur, webhooks, versions d’API ;
- [`docs/STOCKAGE.md`](docs/STOCKAGE.md) : espaces public et privé, RustFS / S3, permissions IAM, médiathèque, migration des fichiers ;
- [`docs/COMPATIBILITE-PHP.md`](docs/COMPATIBILITE-PHP.md) : audit PHP 8.4 / 8.5 ;
- [`docs/EVALUATION-VUE.md`](docs/EVALUATION-VUE.md) : évaluation de Vue.js et choix retenu.

| Brique | Choix |
| --- | --- |
| Back-end | Laravel 12 (PHP 8.3+, compatible 8.4 et 8.5) |
| Front-end | Blade, JavaScript natif (modules ES) avec navigation dynamique ; Vue 3 pour la médiathèque seulement (chargé à la demande) ; Vite 7 |
| CSS | Tailwind CSS 4, thème centralisé dans `resources/css/theme.css` |
| Icônes | Lucide (SVG en ligne, rendu côté serveur) |
| Base de données | PostgreSQL 14+ (recommandé) ou MySQL 8 / MariaDB 10.6+ |
| Médias | Filesystems Laravel : disque local ou stockage objet compatible S3 (RustFS), images ré-encodées en WebP (3 tailles), médiathèque indexée |
| Contenus éditoriaux | Markdown (League CommonMark + GFM), HTML assaini par liste blanche |
| Polices | Site : Atkinson Hyperlegible Next ; Web-X : Manrope. Toutes auto-hébergées |
| Files d’attente | Laravel Queue (base de données ou Redis) : diffusions sociales et notifications |
| Intégrations | Graph API Meta, LinkedIn Posts API, Telegram Bot API, X API v2, WhatsApp Cloud API, YouTube Data API v3 |

---

## Sommaire

1. [Prérequis](#1-prérequis)
2. [Installation](#2-installation)
3. [Base de données](#3-base-de-données)
4. [Variables d’environnement](#4-variables-denvironnement)
5. [Migrations et contenus initiaux](#5-migrations-et-contenus-initiaux)
6. [Premier compte administrateur](#6-premier-compte-administrateur)
7. [Développement](#7-lancement-en-développement)
8. [Tests](#8-tests)
9. [Déploiement en production](#9-déploiement-en-production)
10. [Sauvegardes](#10-sauvegardes)
11. [Personnaliser le thème (`theme.css`)](#11-personnaliser-le-thème)
12. [Architecture](#12-architecture)
13. [Rôles et permissions](#13-rôles-et-permissions)
14. [Sécurité](#14-sécurité)
15. [Contenus : sources et éléments à compléter](#15-contenus--sources-et-éléments-à-compléter)

Documents complémentaires : [`docs/ADMINISTRATION.md`](docs/ADMINISTRATION.md), [`docs/TECHNIQUE.md`](docs/TECHNIQUE.md), [`docs/DEPLOIEMENT.md`](docs/DEPLOIEMENT.md), [`docs/THEME.md`](docs/THEME.md), [`docs/SECURITE.md`](docs/SECURITE.md), [`docs/CONTENUS.md`](docs/CONTENUS.md), [`deploy/`](deploy/).

---

## 1. Prérequis

- **PHP 8.3 ou plus** (testé sur 8.3, 8.4 et 8.5), avec les extensions : `pdo_pgsql` (ou `pdo_mysql`), `gd` (avec WebP), `intl`, `mbstring`, `fileinfo`, `exif`, `openssl`, `tokenizer`, `xml`, `ctype`, `bcmath` (facultative).
- **Composer 2**
- **Node.js 20 ou plus** et **npm** (uniquement pour compiler les ressources CSS/JS).
- **PostgreSQL 14+** ou **MySQL 8 / MariaDB 10.6+**
- En production : un serveur web (Nginx ou Apache), HTTPS, et `cron` pour les tâches planifiées.

Vérifier la prise en charge du WebP par GD :

```bash
php -r 'var_dump(gd_info()["WebP Support"] ?? false);'   # doit afficher bool(true)
```

## 2. Installation

```bash
# 1. Récupérer le projet (archive ZIP décompressée ou dépôt Git)
cd cemessaf

# 2. Dépendances PHP
composer install

# 3. Dépendances front-end et compilation des ressources
npm ci
npm run build

# 4. Configuration
cp .env.example .env
php artisan key:generate
php artisan storage:link
```

L’archive ne contient ni `vendor/`, ni `node_modules/`, ni `public/build/`, ni `.env` : ils sont recréés par les commandes ci-dessus.

## 3. Base de données

### PostgreSQL (recommandé)

```sql
CREATE ROLE cemessaf LOGIN PASSWORD 'mot-de-passe-robuste';
CREATE DATABASE cemessaf OWNER cemessaf ENCODING 'UTF8';
```

Dans `.env` :

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=cemessaf
DB_USERNAME=cemessaf
DB_PASSWORD=mot-de-passe-robuste
```

### MySQL / MariaDB

```sql
CREATE DATABASE cemessaf CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'cemessaf'@'localhost' IDENTIFIED BY 'mot-de-passe-robuste';
GRANT ALL PRIVILEGES ON cemessaf.* TO 'cemessaf'@'localhost';
```

Dans `.env` : `DB_CONNECTION=mysql` et `DB_PORT=3306`.

Le code n’utilise aucune requête propre à un moteur : les filtres utilisent `whereLike` et le tri reste portable.

## 4. Variables d’environnement

Toutes les variables sont commentées dans [`.env.example`](.env.example). Les plus importantes :

| Variable | Rôle | Production |
| --- | --- | --- |
| `APP_ENV` | `local` ou `production` | `production` |
| `APP_DEBUG` | Affichage des erreurs détaillées | **`false`** (obligatoire) |
| `APP_KEY` | Clé de chiffrement (sessions, secrets 2FA) | générée par `key:generate`, à conserver |
| `APP_URL` | URL publique complète | `https://…` |
| `DB_*` | Connexion à la base | — |
| `SESSION_ENCRYPT` | Chiffrement des sessions | `true` |
| `SESSION_SECURE_COOKIE` | Cookie de session envoyé uniquement en HTTPS | `true` |
| `MAIL_*` | Envoi des e-mails (réinitialisation, messages de contact) | SMTP réel |
| `SECURITY_HSTS` | En-tête Strict-Transport-Security | `true` une fois HTTPS actif |
| `SECURITY_REQUIRE_2FA_FOR_ADMINS` | Impose la double authentification aux administrateurs | `true` recommandé |
| `SECURITY_LOGIN_ATTEMPTS` | Tentatives de connexion autorisées par minute | `5` |
| `TRUSTED_PROXIES` | IP du proxy inverse ou du répartiteur de charge, le cas échéant | selon l’hébergement |
| `LOG_LEVEL` | Niveau de journalisation | `warning` |
| `QUEUE_CONNECTION` | Files d’attente (diffusions, notifications) | `database` ou `redis`, avec un worker (voir `docs/DEPLOIEMENT.md`) |
| `META_GRAPH_VERSION`, `LINKEDIN_API_VERSION` | Versions des API sociales | à vérifier chaque semestre |

> Le fichier `.env` contient des secrets : ne le versionnez jamais, et limitez ses droits (`chmod 600 .env`).

## 5. Migrations et contenus initiaux

```bash
php artisan migrate          # crée les tables
php artisan db:seed          # contenus initiaux vérifiés (implantations, pages, services, actualités…)
```

Les seeders sont idempotents : vous pouvez les relancer sans créer de doublons. Pour repartir de zéro en développement : `php artisan migrate:fresh --seed`.

## 6. Premier compte administrateur

Aucun compte n’est créé automatiquement. Créez le premier super administrateur :

```bash
php artisan webx:create-admin
```

La commande demande le nom, l’adresse électronique, le rôle et le mot de passe (saisie masquée). Le mot de passe doit faire 12 caractères minimum, avec des majuscules, des minuscules, des chiffres et des symboles. En production, il est en plus vérifié contre les bases de mots de passe compromis.

Version non interactive (pour un script de provisionnement) :

```bash
php artisan webx:create-admin --name="Prénom Nom" --email="admin@exemple.cm" --role=super_admin
```

Le back-office est accessible à l’adresse **`/admin`**. Les autres comptes se créent ensuite depuis **Administration › Utilisateurs**.

## 7. Lancement en développement

```bash
composer dev        # serveur Laravel (http://127.0.0.1:8000), worker de file d’attente et Vite avec rechargement à chaud
```

ou, dans deux terminaux :

```bash
php artisan serve
npm run dev
```

Les e-mails sont écrits dans `storage/logs/laravel-*.log` (`MAIL_MAILER=log`).

## 8. Tests

```bash
php artisan test                    # 208 tests, 1 056 assertions (SQLite en mémoire par défaut ; 4 tests S3 ignorés sans serveur de test : bash tests/s3/tester.sh)
```

Pour exécuter la suite sur PostgreSQL ou MySQL :

```bash
DB_CONNECTION=pgsql DB_DATABASE=cemessaf_test DB_USERNAME=… DB_PASSWORD=… php artisan test
```

| Fichier | Couverture |
| --- | --- |
| `tests/Feature/Public/PublicPagesTest.php` | toutes les pages publiques, brouillons et publications programmées invisibles, pagination et filtres, partage, Open Graph, données structurées, carrousels, vidéos, galerie, sitemap, robots.txt, page 404 |
| `tests/Feature/Public/ContactFormTest.php` | envoi et notification, validation côté serveur, CSRF, pot de miel, délai minimal, limitation de débit, échappement HTML |
| `tests/Feature/Public/SecurityHeadersTest.php` | CSP avec nonce, en-têtes de sécurité, protection XSS, pages d’administration non mises en cache |
| `tests/Feature/Auth/AuthenticationTest.php` | connexion et déconnexion, message unique en cas d’échec, verrouillage, compte désactivé, double authentification, codes de secours, réinitialisation du mot de passe, hachage |
| `tests/Feature/Admin/RolesAndPermissionsTest.php` | contributeur, éditeur, administrateur, super administrateur ; protection du dernier super administrateur ; journal d’audit |
| `tests/Feature/Admin/ContentManagementTest.php` | CRUD des pages, actualités, événements, services, activités, vidéos, carrousels, albums et photos, implantations, paramètres ; documents ; aperçu Markdown |
| `tests/Feature/Admin/UploadSecurityTest.php` | fichiers PHP déguisés, SVG, poids maximal, noms aléatoires, documents privés, non-exécution dans le dossier de stockage public |
| `tests/Unit/*` | extraction des identifiants YouTube, TOTP (vecteur de référence RFC 6238, anti-rejeu), Markdown sécurisé |
| `tests/Feature/Cms/*` | stockage public/privé (connexions partagées, préfixes séparés, champs facultatifs, enregistrement après diagnostic, URL signées, clés chiffrées), migration (simulation sans écriture, répertoires créés, intégrité, reprise) ; `bash tests/s3/tester.sh` : intégration S3 avec IAM minimal, médiathèque, menus, modules, maintenance, CSP, réponses des formulaires dynamiques (`S3_TEST_ENDPOINT=… php artisan test` pour un vrai serveur S3) |
| `tests/Feature/Webx/*` | modules Web-X : composition de la page d’accueil, connecteurs des 7 plateformes, diffusion et statuts, sécurité des identifiants et webhooks, thème et splash, rendez-vous, cycle de vie des contenus, paramètres, permissions et notifications (détail dans `docs/TECHNIQUE.md`) |

**Tests navigateur** (responsive, menu mobile, carrousel, visionneuse, lecteur YouTube, absence de violation CSP) :

```bash
pip install playwright && python -m playwright install chromium
php artisan serve &
python tests/e2e/smoke.py http://127.0.0.1:8000
python tests/e2e/modernisation.py http://127.0.0.1:8000 admin@… 'mot de passe'   # navigation et formulaires dynamiques, menus, médiathèque
python tests/e2e/webx.py http://127.0.0.1:8000 admin@exemple.cm 'mot de passe'   # splash, rendez-vous, aperçu du thème, administration compacte
```

## 9. Déploiement en production

Exemple pour un serveur Linux (Nginx + PHP-FPM). Des fichiers prêts à adapter se trouvent dans [`deploy/`](deploy/).

```bash
# Sur le serveur, dans le dossier de l'application
composer install --no-dev --optimize-autoloader
npm ci && npm run build              # ou compiler en CI et déployer public/build

cp .env.example .env && nano .env    # APP_ENV=production, APP_DEBUG=false, APP_URL=https://…, DB_*, MAIL_*
php artisan key:generate             # UNE SEULE FOIS (changer la clé invalide sessions et secrets 2FA)
php artisan storage:link
php artisan migrate --force
php artisan db:seed --force          # premier déploiement uniquement
php artisan webx:create-admin    # premier déploiement uniquement

php artisan optimize                 # met en cache configuration, routes, vues et événements
```

**Points de contrôle :**

1. La racine web pointe sur **`public/`** et non sur la racine du projet.
2. `storage/` et `bootstrap/cache/` sont accessibles en écriture par l’utilisateur PHP (`www-data`), et rien d’autre.
3. HTTPS est actif (Let’s Encrypt) ; ensuite `SECURITY_HSTS=true` et `SESSION_SECURE_COOKIE=true`.
4. Aucun script n’est exécuté dans `/storage` : c’est déjà configuré dans `deploy/nginx.conf`, et pour Apache par `storage/app/public/.htaccess`.
5. Worker des files d’attente (diffusions sociales, notifications) : voir [`docs/DEPLOIEMENT.md`](docs/DEPLOIEMENT.md) et [`deploy/webx-worker.conf`](deploy/webx-worker.conf).
6. Tâche cron du planificateur (publications programmées, jetons des réseaux sociaux, sauvegardes, purges) :
   ```
   * * * * * cd /var/www/cemessaf && php artisan schedule:run >> /dev/null 2>&1
   ```
7. `APP_DEBUG=false` : vérifiez-le avec `php artisan about`.
8. Après chaque mise à jour : `git pull` (ou nouvelle archive), `composer install --no-dev -o`, `npm ci && npm run build`, `php artisan migrate --force`, `php artisan optimize`, `php artisan queue:restart`.
9. Mises à jour de sécurité : `composer audit` et `npm audit`, puis `composer update` et `npm update` régulièrement. La CI GitHub ([`.github/workflows/tests.yml`](.github/workflows/tests.yml)) exécute les tests et l’audit à chaque envoi.

## 10. Sauvegardes

La commande `php artisan cemessaf:backup` crée dans `storage/app/private/backups/` (dossier non accessible depuis le web, droits `0600`) :

- `base-AAAA-MM-JJ_HHMMSS.sql.gz` : export complet de la base (`pg_dump` ou `mysqldump`) ;
- `fichiers-AAAA-MM-JJ_HHMMSS.tar.gz` : images publiques et documents privés.

Elle est **planifiée chaque nuit à 2 h 30** (`routes/console.php`) et conserve **14 jours** d’historique (option `--keep`). Le serveur doit disposer de `pg_dump` ou de `mysqldump`, ainsi que de `gzip` et `tar`.

> Une sauvegarde laissée sur le même serveur ne protège pas d’une panne de disque. Copiez chaque jour le dossier vers un stockage externe : un autre serveur, un stockage objet ou un disque chiffré. Voir l’exemple `deploy/backup-offsite.sh`.

**Restauration (PostgreSQL) :**

```bash
gunzip -c storage/app/private/backups/base-….sql.gz | psql -h 127.0.0.1 -U cemessaf cemessaf
tar -xzf storage/app/private/backups/fichiers-….tar.gz -C storage/app
```

Pour MySQL : `gunzip -c base-….sql.gz | mysql -u cemessaf -p cemessaf`.

Testez la restauration au moins une fois par trimestre sur un environnement séparé.

## 11. Personnaliser le thème

L’apparence de tout le site, public et administration, est pilotée par un seul fichier : **[`resources/css/theme.css`](resources/css/theme.css)**.

```css
:root {
    --brand-primary: #0b5563;      /* couleur principale */
    --brand-secondary: #1f6f4a;    /* couleur secondaire */
    --brand-accent: #c0392b;       /* accentuation */
    --font-family-primary: "Atkinson Hyperlegible Next Variable", system-ui, sans-serif;
    --button-radius: var(--shape-radius-pill);
    --card-radius: var(--shape-radius-lg);
    --carousel-interval: 6500;     /* défilement automatique (ms) */
    /* … */
}
```

1. Modifiez une variable : couleurs, arrière-plans, textes, bordures, états, polices, tailles, graisses, interlignes, rayons, ombres, espacements, boutons, cartes, formulaires, navigation ou carrousels.
2. Lancez `npm run build` (ou laissez tourner `npm run dev`).
3. Tous les composants qui utilisent cette variable sont mis à jour.

Les composants n’emploient **que** les jetons du thème. La palette par défaut de Tailwind est désactivée (`--color-*: initial`), si bien qu’une couleur « en dur » ne peut pas se glisser dans une vue. Les classes utilitaires (`bg-primary`, `text-subtle`, `rounded-card`, `shadow-md`…) lisent les variables à l’exécution.

Le fichier prévoit aussi :

- un **mode sombre** complet (`<html data-theme="dark">`), activable sans code dans **Site web › Apparence** (clair, sombre ou automatique) ;
- des **variantes de couleurs** (`<html data-palette="ocean">`, à dupliquer) ;
- l’ajout de nouveaux jetons, présenté dans **[`docs/THEME.md`](docs/THEME.md)**, avec la correspondance complète entre jetons et classes Tailwind.

> Les couleurs actuelles sont une proposition : un bleu pétrole institutionnel, et le rouge et le vert du test duochrome, un examen de la vue. **Ajustez-les sur le logo officiel du CEMESSAF** dès qu’il sera fourni. Remplacez aussi `public/images/logo-cemessaf.svg` et `public/favicon.svg`, qui sont des marques provisoires.

**Ajouter une icône Lucide :** ajoutez son nom (voir [lucide.dev/icons](https://lucide.dev/icons)) dans `resources/icons/icons.json`, puis lancez `npm run icons`. Elle s’utilise ensuite avec `<x-icon name="nom-de-l-icone" />`.

## 12. Architecture

```
app/
├── Console/Commands/        webx:create-admin, cemessaf:backup, content:publish-scheduled, social:refresh-tokens,
│                            storage:migrate (local → RustFS/S3), media:sync (indexation de la médiathèque)
├── Enums/                   Role (4 niveaux), ContentStatus
├── Http/
│   ├── Controllers/         contrôleurs publics (un par rubrique)
│   │   ├── Admin/           CRUD du back-office (+ Concerns/HandlesContent : statut, images, documents, audit)
│   │   │   ├── Site/        Identité visuelle, Navigation (menus)
│   │   │   └── Cms/         Stockage, Médiathèque (API JSON), Système, Extensions
│   │   └── Auth/            connexion, double authentification, réinitialisation du mot de passe
│   ├── Middleware/          SecurityHeaders (CSP + nonce), AdminSecurity, AjaxResponses, PublicMaintenance,
│   │                        EnsureModuleEnabled, TrustProxies
│   └── Requests/            validation côté serveur (ContactRequest, Admin/*Request)
├── Models/                  Site, Page, Service, Post, Category, Album, Photo, Video, Slide, Document,
│   │                        ContactMessage, AuditLog, Setting, User
│   └── Concerns/            HasPublication (brouillon/publié/programmé), HasSlug, RendersMarkdown
├── Notifications/           e-mails : nouveau message de contact, réinitialisation du mot de passe
├── Policies/                ContentPolicy, UserPolicy
├── Services/                MediaService (images/documents), MediaUsage, Storage/StorageManager, IdentityService,
│                            ThemeService, MenuService, AuditLogger, TwoFactorService (TOTP)
├── Support/                 Markdown + HtmlSanitizer (rendu sûr), ContentSecurityPolicy, AdminNavigation,
│                            SettingsSections, Modules, Media (URL/srcset), Seo (meta + JSON-LD), Settings, YouTube
└── View/Components/Icon.php icône Lucide côté serveur

resources/
├── css/theme.css            ← système de design centralisé
├── css/app.css              base + composants (boutons, cartes, champs, carrousel, visionneuse…)
├── icons/                   icônes Lucide utilisées (icons.json + SVG)
├── js/app.js, js/modules/   navigation, carrousel, YouTube différé, visionneuse, partage
├── js/admin.js              éditeur Markdown, aperçus, QR code 2FA, confirmations
├── js/admin/ajax.js         formulaires et navigation sans rechargement (amélioration progressive)
├── js/media/                médiathèque : îlot Vue 3 chargé à la demande
└── views/
    ├── components/          layouts (public, admin, auth), carrousel, lecteur vidéo, cartes, formulaires admin…
    ├── public/              pages du site
    └── admin/               pages du back-office
```

**Principes :**

- Contrôleurs courts. La logique commune est regroupée dans des traits et des services.
- Validation dans des *Form Requests*, autorisations dans les *Policies* et les *Gates*.
- Vues sans logique métier, construites à partir de composants Blade réutilisables.
- Routes publiques en français (`/nos-centres`, `/actualites`…), routes d’administration sous `/admin`.

**Le contenu rédactionnel est saisi en Markdown.** La barre d’outils et l’aperçu de l’éditeur facilitent la saisie. Le Markdown est rendu par un moteur qui supprime tout HTML brut et neutralise les liens dangereux.

## 13. Rôles et permissions

| Action | Contributeur | Éditeur | Administrateur | Super administrateur |
| --- | :---: | :---: | :---: | :---: |
| Créer des contenus | brouillons | ✓ | ✓ | ✓ |
| Modifier des contenus | ses brouillons | ✓ | ✓ | ✓ |
| Publier, dépublier, programmer | — | ✓ | ✓ | ✓ |
| Supprimer des contenus | — | ✓ | ✓ | ✓ |
| Carrousels, catégories | — | ✓ | ✓ | ✓ |
| Messages de contact | — | ✓ | ✓ | ✓ |
| Implantations | lecture | lecture | ✓ | ✓ |
| Utilisateurs | — | — | rôles inférieurs | ✓ |
| Paramètres, journal d’activité | — | — | ✓ | ✓ |

Toutes les autorisations sont vérifiées **côté serveur**, avant la validation des formulaires. L’interface masque aussi les actions non autorisées. Il reste toujours au moins un super administrateur actif, et personne ne peut supprimer son propre compte.

## 14. Sécurité

Résumé ci-dessous ; le détail est dans **[`docs/SECURITE.md`](docs/SECURITE.md)**.

- **Injections SQL :** ORM Eloquent et requêtes paramétrées exclusivement.
- **XSS :** échappement Blade systématique ; Markdown sans HTML brut ; *Content Security Policy* stricte avec nonce (aucun script ni style en ligne non signé).
- **CSRF :** jeton sur tous les formulaires.
- **Authentification :** bcrypt (coût 12), mots de passe robustes, verrouillage après 5 échecs, même message d’erreur quel que soit le motif, double authentification TOTP avec codes de secours et protection anti-rejeu, réinitialisation par jeton à usage unique valable 60 minutes.
- **Sessions :** chiffrées, `HttpOnly`, `SameSite=Lax`, `Secure` en production ; régénérées à la connexion ; fermées après un changement de mot de passe ou une désactivation.
- **Fichiers :**
  - type réel vérifié en lisant la signature du fichier ;
  - formats et poids limités ;
  - images entièrement ré-encodées, métadonnées EXIF supprimées ;
  - noms aléatoires (UUID) ;
  - documents stockés hors de la racine web ;
  - aucune exécution de script dans le stockage public.
- **En-têtes :** CSP, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, HSTS.
- **Traçabilité :** journal d’audit en base, consultable dans l’administration et non modifiable, doublé des fichiers `storage/logs/audit-*.log` et `security-*.log` (échecs de connexion, verrouillages, spam, limitations de débit).
- **Formulaire de contact :** validation côté serveur, pot de miel, délai minimal de saisie, 3 envois par minute et 20 par jour par adresse IP.

## 15. Contenus : sources et éléments à compléter

Les contenus publiés reprennent **uniquement des informations publiques vérifiées** : ancien site cemessaf.com et annuaires professionnels. Aucun service, chiffre, coordonnée ou réalisation n’a été inventé. Le détail des sources figure dans **[`docs/CONTENUS.md`](docs/CONTENUS.md)**.

**À compléter par le CEMESSAF depuis le back-office :**

1. **Vidéos YouTube** : les six vidéos de l’ancien site (« Ophtalmologique Yaoundé », « Cabinet Dentaire Douala »…) sont créées **en brouillon**, faute d’avoir pu récupérer leurs identifiants. Collez l’URL de chacune puis publiez-la. Supprimez ensuite la vidéo de démonstration, si elle a été ajoutée pour les captures.
2. **Photographies** : la galerie, les implantations et les actualités utilisent des **illustrations** aux couleurs du site, légendées comme telles. Remplacez-les par des photos réelles.
3. **Pages en brouillon** : *Historique*, *Objectifs*, *Équipe et responsables*. Chaque brouillon contient des consignes de rédaction.
4. **Horaires de Yaoundé** : non trouvés. Le site invite à appeler le centre.
5. **Logo et couleurs officiels** : voir la section 11.
6. **Chaîne YouTube et page Facebook** : à renseigner dans **Paramètres**.
