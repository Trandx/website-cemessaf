# Web-X — Documentation technique

Web-X est le CMS qui administre le site du CEMESSAF. Il ajoute au socle Laravel existant (contenus, médias, sécurité) les modules du cahier des charges Web-X : identité Web-X et écrans de démarrage, diffusion des événements sur les réseaux sociaux, personnalisation du site sans redéploiement, profils de contact, prise de rendez-vous, notifications, permissions par rôle et interface compacte (section 18).

Ce document s’adresse aux développeurs. Le guide d’utilisation est dans [`ADMINISTRATION.md`](ADMINISTRATION.md) et la mise en production dans [`DEPLOIEMENT.md`](DEPLOIEMENT.md).

---

## 1. Vue d’ensemble

| Module | Code principal |
| --- | --- |
| Identité Web-X, splash | `public/brand/*`, `resources/css/webx.css`, `components/webx/splash.blade.php`, `resources/js/admin/webx.js` |
| Splash du site public | `partials/splash.blade.php`, `resources/js/modules/splash.js`, `ThemeService::traceSvg()` |
| Page d’accueil composable | `Models/HomeSection`, `Support/HomeLayout`, `HomeController`, `Admin/HomePageController`, `views/public/home/*.blade.php`, `initSortable()` |
| Statuts de contenu | `Enums/ContentStatus`, `Models/Concerns/HasPublication`, `content:publish-scheduled` |
| Galerie et vidéos par contenu | `Models/MediaItem`, `Concerns/HasMediaItems`, `components/admin/media`, `components/content-media` |
| Réseaux sociaux | `app/Services/Social/*`, `Jobs/PublishToSocialNetwork`, `Admin/IntegrationController`, `Admin/SocialPublicationController`, `WebhookController` |
| Personnalisation | `Services/ThemeService`, `Models/Theme`, `Support/SvgSanitizer`, `Admin/CustomizationController` |
| Contacts | `Models/ContactProfile`, `Models/ContactChannel`, `Concerns/HasContactProfiles`, `partials/contact-widget` |
| Rendez-vous | `Models/Appointment`, `AppointmentController` (public), `Admin/AppointmentController`, `Support/AppointmentSettings` |
| Notifications | `Notifications/WebxNotification` et dérivées, `Support/Notifier` |
| Permissions | `config/permissions.php`, table `role_permissions`, `Support/Permissions`, `AppServiceProvider` (Gates) |
| Paramètres | `Admin/SettingsHubController` (8 sections) |

### Deux identités visuelles

- **Web-X** (back-office, connexion, splash d’administration) : classe `.wx` sur `<body>`, jetons dans `resources/css/webx.css` (violet `#5b3df5`, ambre `#ffb020`, encre `#15122b`, police Manrope). Logos dans `public/brand/` : complet, compact, clair, sombre, favicon. Le logo client n’apparaît jamais dans le splash d’administration.
- **Entreprise cliente** (site public) : jetons de `resources/css/theme.css`, surchargés à l’exécution par le thème publié (`<style nonce id="theme-vars">`).

## 2. Système de design compact (section 18)

Tous les jetons sont centralisés dans `resources/css/theme.css` :

| Famille | Jetons |
| --- | --- |
| Espacements | `--spacing-xs` 0,25 rem · `-sm` 0,375 · `-md` 0,5 · `-lg` 0,75 · `-xl` 1 rem ; `--card-padding` 0,75 rem ; `--section-gap` 1 rem ; `--component-gap` 0,5 rem |
| Contrôles | `--button-height` et `--input-height` 2,5 rem ; `--button-padding` ; `--input-font-size` ; `--tab-height` ; `--badge-padding` ; `--table-cell-padding` |
| Rayons | `--border-radius-sm` 0,25 · `-md` 0,375 · `-lg` 0,5 rem |
| Typographie | `--font-size-xs` 0,6875 · `-sm` 0,75 · `-base` 0,8125 · `-md` 0,875 · `-lg` 1 · `-xl` 1,25 rem |
| Icônes | `--icon-size` 1 rem (16 px), `-sm` 0,875 rem (14 px), `-lg` 1,125 rem (18 px) |

- L’échelle Tailwind est reliée à ces jetons (`--spacing: var(--space-unit)`) et la palette par défaut est désactivée : aucune taille ni couleur arbitraire ne peut s’introduire sans passer par un jeton.
- Sur écran tactile (`@media (pointer: coarse)`), boutons et champs passent à 2,75 rem et la police des champs à 16 px, ce qui préserve les cibles tactiles et évite le zoom automatique sur iOS.

## 3. Cycle de vie des contenus

`ContentStatus` : `draft`, `scheduled`, `published`, `archived`.

- Le trait `HasPublication` normalise le statut à l’enregistrement : un contenu « publié » dont la date est future devient « programmé ».
- La commande `content:publish-scheduled`, planifiée chaque minute, met en ligne les contenus échus. Pour les événements, elle déclenche aussi leurs diffusions sociales en attente.
- Un contenu archivé disparaît du site, sans être supprimé ; il peut être restauré en brouillon.
- Médias rattachés (`media_items`, relation polymorphe) : collection `gallery` (images ré-encodées en WebP) et `videos` (fichiers MP4, WebM ou MOV, ou YouTube).

## 3 bis. Page d’accueil composable

- Table `home_sections` : `type`, `title`, `lead`, `body` (blocs de texte), `settings` (nombre d’éléments, bouton, fond), `is_visible`, `sort_order`. La migration crée les sections par défaut dans l’ordre d’origine : le site ne change pas lors de la mise à jour.
- `HomeLayout::TYPES` est le catalogue des sections : libellé, icône, titre par défaut, bornes du nombre d’éléments. Un type de catalogue est unique et se masque sans se supprimer. Les types de `HomeLayout::REPEATABLE` (`text`) peuvent être ajoutés plusieurs fois et supprimés. Un type ajouté au catalogue après l’installation est créé masqué, en fin de liste, à l’ouverture de l’écran d’administration.
- `HomeController` ne charge que les données des sections visibles, en respectant le nombre d’éléments choisi. Une section sans contenu publié est omise du rendu.
- Gabarits : `resources/views/public/home/{type}.blade.php`. Ajouter un type revient à :
  1. déclarer le type dans `HomeLayout::TYPES` ;
  2. ajouter son chargement de données dans `HomeController::data()` ;
  3. créer son gabarit.
- Sécurité :
  - les textes sont échappés et le Markdown est rendu par l’assainisseur existant ;
  - le lien d’un bouton est limité aux chemins internes (`/…`, sauf `//`) et à `https://` ;
  - les contrôles d’accès utilisent la permission `structure.manage`.
- Interface : `initSortable()` (`resources/js/admin/webx.js`) gère le glisser-déposer à la souris (HTML5 DnD, actif seulement depuis la poignée), au doigt (Pointer Events) et au clavier (flèches sur la poignée, boutons Monter et Descendre). Chaque déplacement est annoncé aux lecteurs d’écran (`aria-live`) et l’ordre est reporté dans des champs cachés : l’enregistrement est un formulaire classique.

## 4. Diffusion sur les réseaux sociaux

### 4.1 Architecture

```
SocialConnector (interface)
 └── AbstractConnector            HTTP, classification des erreurs, masquage des secrets
      ├── FacebookConnector       Graph API /{page}/photos ou /feed
      ├── InstagramConnector      /{ig-user}/media puis /media_publish (image JPEG obligatoire)
      ├── LinkedInConnector       /rest/posts (en-tête LinkedIn-Version), renouvellement et révocation OAuth
      ├── TelegramConnector       Bot API sendPhoto / sendMessage
      ├── XConnector              API v2 /2/tweets, OAuth 2.0 (renouvellement, révocation)
      ├── WhatsAppConnector       Cloud API : message modèle approuvé aux abonnés + lien de partage assisté
      ├── YouTubeConnector        videos.insert en envoi « resumable », jeton Google renouvelé
      └── ShareConnector          partage assisté (TikTok, autre plateforme)
ConnectorRegistry                 lit config/social.php
SocialDistributor                 schedule(), dispatchPending(), retry(), cancel(), markShared(), preview()
PublishToSocialNetwork (job)      file « social », unique, limité en débit, relances espacées
```

### 4.2 Ajouter une plateforme

1. Créer une classe qui étend `AbstractConnector`, ou `ShareConnector` pour un partage assisté.
2. Implémenter `platform()`, `label()`, `icon()`, `capabilities()`, `accountField()`, `credentialFields()`, `maxLength()`, `test()` et `publish()`. Selon la plateforme, ajouter aussi `settingFields()`, `refresh()` et `revoke()`.
3. Déclarer la classe dans `config/social.php`.

Le formulaire d’administration, la validation, le chiffrement, le test et l’historique sont génériques. Ajoutez une couleur `--platform-<clé>` dans `theme.css` et la classe `.ch-<clé>` dans `app.css`.

### 4.3 Flux d’une diffusion

1. Dans l’éditeur d’événement, l’éditeur coche des comptes et peut personnaliser le texte. `SocialDistributor::schedule()` crée une `SocialPublication` par compte. Une contrainte unique `(post_id, social_integration_id)` empêche les doublons.
2. Quand l’événement est en ligne (immédiatement ou à sa date programmée), `dispatchPending()` réserve chaque publication de manière atomique (`UPDATE … WHERE dispatched_at IS NULL`) puis place un job dans la file `social`.
3. Le job publie, puis enregistre le statut (`pending`, `processing`, `published`, `failed`, `cancelled`), le nombre de tentatives, l’URL externe et un journal (`social_publication_logs`).
4. Traitement des erreurs :
   - **temporaire** (HTTP 429, 5xx, codes de limitation) : relance après 60 s, 5 min puis 15 min, ou selon `Retry-After` ;
   - **définitive** (refus de la plateforme) : statut « Échec » et notification ;
   - **jeton expiré** : l’intégration passe en « Jeton expiré » et les administrateurs sont alertés ;
   - chaque plateforme est traitée indépendamment, si bien qu’un échec n’affecte pas les autres.
5. Relance et annulation manuelles depuis **Diffusions sociales**. Pour un partage assisté, la publication reste « À partager » avec un lien prérempli, puis l’éditeur la marque « Publiée ».

`ShouldBeUnique` sur le job et un contrôle de statut au démarrage empêchent toute double publication, y compris en cas de doublon dans la file.

### 4.4 Texte adapté

`TextFormatter` compose le titre, la date, le lieu, le résumé et le lien, puis l’ajuste à la limite de chaque plateforme. Pour X, la limite est de 280 caractères et chaque URL compte pour 23 ; pour Telegram, le texte est échappé en HTML. Un texte personnalisé remplace le résumé. L’aperçu exact est disponible dans l’éditeur (`POST /admin/posts/{post}/apercu-social`).

### 4.5 Sécurité des identifiants

- Colonne `social_integrations.credentials` chiffrée (`encrypted:array` : AES-256-CBC + MAC, clé `APP_KEY`).
- Attribut caché : il n’est jamais sérialisé (JSON, vues, API). Le formulaire indique seulement « Configuré » ; un champ laissé vide conserve la valeur enregistrée.
- Lecture uniquement côté serveur, via `credential()`.
- `Redactor` masque les secrets connus et les motifs de jetons (`access_token=`, `Bearer …`, `bot123:…`, `EAA…`) dans les messages d’erreur. Le processeur Monolog `RedactSecrets` fait de même sur tous les canaux de journalisation : clés sensibles du contexte et traces d’exception.
- Suppression d’une intégration : révocation auprès de la plateforme (Meta, LinkedIn, X, Google), annulation des diffusions en attente, effacement des identifiants, puis suppression. L’historique est conservé.
- Accès réservé à la permission `integrations.manage`.

### 4.6 Webhooks

| URL | Vérification |
| --- | --- |
| `GET /webhooks/meta` | `hub.mode=subscribe` et `hub.verify_token` égal au jeton de vérification d’une intégration Meta |
| `POST /webhooks/meta` | signature `X-Hub-Signature-256` (HMAC-SHA256 du corps brut, clé secrète de l’application), comparée en temps constant |
| `POST /webhooks/telegram/{id}` | en-tête `X-Telegram-Bot-Api-Secret-Token` |

Une requête non vérifiée reçoit une réponse 403 et est consignée dans le journal de sécurité. Les statuts de remise WhatsApp (`delivered`, `read`, `failed`) sont agrégés dans la diffusion correspondante. Les webhooks sont exclus de la protection CSRF et limités à 120 requêtes par minute.

### 4.7 Renouvellement des jetons

`social:refresh-tokens` (toutes les heures) renouvelle les jetons LinkedIn, X et YouTube qui expirent dans les 7 jours (`expiry_warning_days`). Pour les autres, elle prévient les administrateurs avant l’expiration, une seule fois, puis à l’expiration.

## 5. Personnalisation du site

- `Theme` : une version `published`, un `draft`, et jusqu’à 10 versions `archived` restaurables.
- Les jetons modifiables sont 9 couleurs, la police des titres, celle des textes, les arrondis, le style des boutons, le style des cartes et la densité. `ThemeService::validate()` n’accepte que des couleurs `#rrggbb` et des valeurs issues de listes fermées : aucune injection CSS n’est possible.
- `cssVariables()` traduit ces jetons en variables CSS. Les couleurs dérivées (survol, teintes, textes lisibles sur fond coloré) sont calculées. `contrastWarnings()` signale les contrastes inférieurs aux seuils WCAG AA.
- Aperçu en direct : l’iframe affiche le site avec le brouillon (`session('theme_preview')`, réservé à `theme.manage`). Chaque modification appelle `POST …/personnalisation/variables`, qui renvoie les variables calculées par le serveur, puis les transmet à l’iframe par `postMessage`, en vérifiant l’origine des deux côtés. Les variables sont appliquées via le CSSOM, compatible avec la CSP.
- Logos : les SVG passent par `SvgSanitizer`. Celui-ci applique une liste blanche d’éléments et d’attributs, refuse DOCTYPE et entités (XXE), `script`, `foreignObject`, les gestionnaires `on*` et les références externes. Il produit aussi une variante « tracé » (`pathLength=1`) pour l’animation du splash. Les images matricielles sont ré-encodées en PNG ; un favicon est généré en 32 et 180 px.
- La publication vide le cache `theme.css` : le site change sans redéploiement.

## 6. Contacts et rendez-vous

- `ContactProfile` (nom, indicatif, numéro, implantation) possède des `ContactChannel` : téléphone, WhatsApp, Telegram, Messenger, Instagram, SMS, e-mail ou autre. `href()` construit les liens `tel:`, `https://wa.me/…?text=`, `sms:`, `https://t.me/…`, `m.me`, `ig.me` et `mailto:`. Une URL personnalisée n’est acceptée qu’en `https:`, `mailto:`, `tel:` ou `sms:`.
- Le bouton flottant liste les profils marqués « bouton de contact ». Une page, une actualité ou un service peut définir ses propres profils (table `contactables`).
- Rendez-vous :
  - **Appel** : liens `tel:` des profils.
  - **WhatsApp** : message composé, puis redirection vers `wa.me`.
  - **Formulaire** : pot de miel, délai minimal chiffré, 5 envois par minute et 20 par jour par adresse IP.
  - **Statuts** : `pending`, `confirmed`, `refused`, `rescheduled`, `completed`, `cancelled`, avec des transitions contrôlées côté serveur. L’historique de chaque demande enregistre les changements de statut, les e-mails et les commentaires internes ; ces derniers ne sont jamais visibles du visiteur.
  - **Référence** : de la forme `RDV-AAMM-XXXXX`. Le suivi public exige la référence **et** l’adresse électronique.

## 7. Notifications

`WebxNotification` (en file d’attente) envoie vers la base de données (cloche) et, si les réglages le permettent, par e-mail. `Notifier::send($type, $notification)` choisit les destinataires selon la permission associée au type :

| Type | Permission |
| --- | --- |
| `appointments` | `appointments.manage` |
| `content` | `content.publish` |
| `social` | `social.publish` |
| `integrations` | `integrations.manage` |

Chaque type peut aussi envoyer des copies à des adresses supplémentaires. Chaque utilisateur peut refuser les e-mails depuis son profil. La redirection depuis une notification n’accepte que des URL internes au site.

## 8. Permissions

La matrice par défaut se trouve dans `config/permissions.php`. Le super administrateur la modifie dans **Paramètres › Sécurité et permissions** ; elle est enregistrée dans la table `role_permissions` et mise en cache. Une Gate est déclarée pour chaque permission. Le super administrateur passe toujours (`Gate::before`) et lui seul peut modifier la matrice (`permissions.manage`). Toutes les vérifications ont lieu côté serveur, dans les contrôleurs, les *Form Requests* et les *Policies*.

## 9. Files d’attente

| File | Contenu |
| --- | --- |
| `social` | publications sur les réseaux (envoi de vidéos jusqu’à 10 min) |
| `notifications` | notifications Web-X (cloche et e-mails) |
| `default` | autres tâches (e-mails des visiteurs, messages de contact) |

Le worker de production est configuré dans [`DEPLOIEMENT.md`](DEPLOIEMENT.md). En développement, `QUEUE_CONNECTION=sync` exécute les tâches immédiatement.

## 10. Tests

```bash
php artisan test                                       # 153 tests, 698 assertions
python tests/e2e/smoke.py http://127.0.0.1:8000        # navigateur : site public
python tests/e2e/webx.py  http://127.0.0.1:8000 admin@… 'mot de passe'   # navigateur : modules Web-X
```

| Fichier | Couverture (critères WX) |
| --- | --- |
| `Webx/SocialConnectorsTest` | requêtes envoyées à chaque API (Facebook, Instagram, LinkedIn, Telegram, X, WhatsApp, YouTube) avec `Http::fake`, classification des erreurs, absence de secret dans les messages |
| `Webx/SocialDistributionTest` | une tâche par plateforme, diffusion à la publication programmée, idempotence, statuts, échec isolé, jeton expiré, relance, annulation, partage assisté, aperçu |
| `Webx/IntegrationSecurityTest` | chiffrement au repos, non-exposition, champ vide conservé, droits, test de connexion, révocation à la suppression, masquage dans les journaux, webhooks Meta et Telegram |
| `Webx/BrandingAndThemeTest` | identité Web-X, splash et mouvement réduit, assainissement SVG, brouillon, aperçu, publication, versions, injection CSS, contrastes, jetons compacts |
| `Webx/AppointmentsTest` | onglets, WhatsApp désactivé, formulaire, notifications, suivi, anti-robots, limitation, transitions, historique, filtres |
| `Webx/ContentLifecycleTest` | programmation automatique, archivage, galerie et vidéos, modalités, auteur, contacts propres à une page |
| `Webx/HomePageCompositionTest` | composition par défaut, ordre, masquage, titres, nombre d’éléments, sections vides omises, blocs de texte (Markdown assaini, liens sûrs), suppression limitée aux blocs, composition par défaut, droits |
| `Webx/SettingsPermissionsNotificationsTest` | 8 sections, matrice des permissions, notifications internes, réglages d’e-mail, renouvellement des jetons, bouton de contact dynamique |

Les connecteurs sont testés contre des réponses simulées : le format des requêtes et le traitement des réponses suivent la documentation publique de chaque API. La publication réelle nécessite des comptes et des applications validés par chaque plateforme (voir [`ADMINISTRATION.md`](ADMINISTRATION.md#réseaux-sociaux)).
