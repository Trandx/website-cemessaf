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
| Apparence (thème, modes clair/sombre) | `Services/ThemeService`, `Models/Theme`, `Admin/CustomizationController` |
| Identité visuelle (logos, favicon, image de partage, nom, slogan, ressources) | `Services/IdentityService`, `Support/SvgSanitizer`, `Admin/Site/IdentityController` |
| Navigation (menus) | `Models/MenuItem`, `Services/MenuService`, `config/navigation.php`, `Admin/Site/NavigationController` |
| Stockage public / privé (RustFS / S3) | `Models/StorageConnection` (connexions réutilisables), `Models/StorageDisk` (espaces : bucket + préfixe + mode d’accès), `Services/Storage/StorageManager`, `StorageDiagnostics` (diagnostic classé), `ObjectProbe` (état d’un objet), `IamPolicy`, `Admin/Cms/StorageController`, `storage:migrate` — voir [`STOCKAGE.md`](STOCKAGE.md) |
| Médiathèque | `Models/MediaFile`, `Models/MediaFolder`, `Services/MediaUsage`, `Admin/Cms/MediaLibraryController`, `resources/js/media/*` (îlot Vue), `media:sync`, `FileController` |
| Markdown | `Support/Markdown` (CommonMark + GFM), `Support/HtmlSanitizer`, `components/admin/markdown`, `MarkdownPreviewController` |
| CSP | `config/security.php`, `Support/ContentSecurityPolicy`, `Middleware/SecurityHeaders` |
| Navigation et formulaires dynamiques | `resources/js/admin/ajax.js`, `resources/js/admin/dom.js`, `Middleware/AjaxResponses` |
| Modules, maintenance, système | `Support/Modules`, `Middleware/EnsureModuleEnabled`, `Middleware/PublicMaintenance`, `Admin/Cms/ExtensionController`, `Admin/Cms/SystemController` |
| Contacts | `Models/ContactProfile`, `Models/ContactChannel`, `Concerns/HasContactProfiles`, `partials/contact-widget` |
| Rendez-vous | `Models/Appointment`, `AppointmentController` (public), `Admin/AppointmentController`, `Support/AppointmentSettings` |
| Notifications | `Notifications/WebxNotification` et dérivées, `Support/Notifier` |
| Permissions | `config/permissions.php`, table `role_permissions`, `Support/Permissions`, `AppServiceProvider` (Gates) |
| Paramètres | `Support/AdminNavigation` (espaces Site web / CMS), `Support/SettingsSections` (pages déclaratives), `Admin/SettingsSectionController`, `Admin/SettingsHubController` |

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

## 5. Apparence et identité visuelle

Les deux notions sont séparées :

- **Apparence** (Site web › Apparence, `ThemeService`) : comment le site s’affiche (palette, modes clair et sombre, typographie, composants). Elle suit un cycle brouillon → aperçu → publication, avec des versions.
- **Identité visuelle** (Site web › Identité visuelle, `IdentityService`) : qui est l’organisation (nom, slogan, logos, favicon, image de partage, ressources institutionnelles). Elle s’applique dès l’enregistrement et est stockée dans le paramètre `brand_logos` et sur le disque des médias. La migration `2026_12_22_000200` a recopié les logos de l’ancien thème.


- `Theme` : une version `published`, un `draft`, et jusqu’à 10 versions `archived` restaurables.
- Mode d’affichage `color_scheme` : `light`, `dark` ou `auto` (`prefers-color-scheme`), avec une palette sombre de 6 couleurs (`DARK_COLORS`). En mode sombre, le logo « fonds sombres » de l’identité est utilisé.
- Les jetons modifiables sont 9 couleurs, la police des titres, celle des textes, les arrondis, le style des boutons, le style des cartes et la densité. `ThemeService::validate()` n’accepte que des couleurs `#rrggbb` et des valeurs issues de listes fermées : aucune injection CSS n’est possible.
- `cssVariables()` traduit ces jetons en variables CSS. Les couleurs dérivées (survol, teintes, textes lisibles sur fond coloré) sont calculées. `contrastWarnings()` signale les contrastes inférieurs aux seuils WCAG AA.
- Aperçu en direct : l’iframe affiche le site avec le brouillon (`session('theme_preview')`, réservé à `theme.manage`). Chaque modification appelle `POST …/personnalisation/variables`, qui renvoie les variables calculées par le serveur, puis les transmet à l’iframe par `postMessage`, en vérifiant l’origine des deux côtés. Les variables sont appliquées via le CSSOM, compatible avec la CSP.
- Logos (identité visuelle) : les SVG passent par `SvgSanitizer`. Celui-ci applique une liste blanche d’éléments et d’attributs, refuse DOCTYPE et entités (XXE), `script`, `foreignObject`, les gestionnaires `on*` et les références externes. Il produit aussi une variante « tracé » (`pathLength=1`) pour l’animation du splash. Les images matricielles sont ré-encodées en PNG ; un favicon est généré en 32 et 180 px.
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

La matrice par défaut se trouve dans `config/permissions.php`. Le super administrateur la modifie dans **CMS › Utilisateurs et rôles › Permissions** ; elle est enregistrée dans la table `role_permissions` et mise en cache. Une Gate est déclarée pour chaque permission. Le super administrateur passe toujours (`Gate::before`) et lui seul peut modifier la matrice (`permissions.manage`). Toutes les vérifications ont lieu côté serveur, dans les contrôleurs, les *Form Requests* et les *Policies*.

## 9. Files d’attente

| File | Contenu |
| --- | --- |
| `social` | publications sur les réseaux (envoi de vidéos jusqu’à 10 min) |
| `notifications` | notifications Web-X (cloche et e-mails) |
| `default` | autres tâches (e-mails des visiteurs, messages de contact) |

Le worker de production est configuré dans [`DEPLOIEMENT.md`](DEPLOIEMENT.md). En développement, `QUEUE_CONNECTION=sync` exécute les tâches immédiatement.

## 10. Organisation de l’administration : Site web / CMS

`App\Support\AdminNavigation` est la **source unique** de la barre latérale, de la page Paramètres (`?espace=site|cms`) et du fil d’Ariane. La barre latérale (`components/admin/sidebar`, structure produite par `AdminNavigation::sidebar()`) suit la maquette de référence : un bloc « Tableau de bord », puis un bloc repliable par espace, avec une couleur par espace (violet, vert, orange), un compteur égal au nombre de liens accessibles et un chevron. Le bloc « Site web » regroupe Contenus, Médias, Communication et Réglages du site ; le bloc « CMS » regroupe les réglages internes. Les blocs fonctionnent en accordéon (`<details name>`, avec un repli JavaScript) : un seul est ouvert, celui de la page courante. Sur mobile et tablette (moins de 1024 px), la barre devient un tiroir avec un fond voilé : fermeture par Échap, par le fond ou après une navigation, et cibles tactiles de 40 px. Chaque réglage n’a qu’un emplacement principal (test `SiteStructureTest`). Les renvois éventuels sont de simples raccourcis.

| Site web | CMS |
| --- | --- |
| Général, Apparence, Identité visuelle, SEO, Pages (page d’accueil), Navigation (menus), Médias, Intégrations, Contacts et rendez-vous, Sécurité | Général, Utilisateurs et rôles, Stockage, Médiathèque, Sécurité (+ journal), Notifications, Système, Extensions et intégrations |

Les pages Général, SEO, Médias et Sécurité de chaque espace sont **déclaratives**. `SettingsSections` décrit les champs (type, libellé, règles de validation, aide) et un seul contrôleur, `SettingsSectionController`, les affiche, les valide côté serveur et les enregistre. Pour ajouter un réglage, ajoutez une ligne à `SettingsSections` et sa valeur par défaut à `SettingsSections::DEFAULTS`. La clé du cache des paramètres change avec les valeurs par défaut, ce qui évite qu’un cache ancien masque un nouveau réglage.

Réglages appliqués à l’exécution (`AppServiceProvider::applyRuntimeSettings()`) : fuseau horaire, langue des dates, durée de session, tentatives de connexion, longueur minimale des mots de passe, rôles soumis à la double authentification, limites des formulaires publics, éléments par page.

**Menus** : `menu_items` (en-tête et pied de page, deux niveaux). Un lien peut pointer vers une page du site (liste fermée `config/navigation.php`), une page de contenu, une adresse (`/…`, `https://`, `mailto:`, `tel:`) ou la liste automatique des pages institutionnelles. Les pages dépubliées disparaissent d’elles-mêmes. L’arbre est mis en cache et l’état « actif » est recalculé à chaque requête.

**Modules** (`Support/Modules`, CMS › Extensions) : rendez-vous en ligne, diffusion sociale, bouton de contact, écran d’ouverture. Un module désactivé est retiré du site public (`module:` middleware → 404, directive `@module` dans les vues) sans perte de données.

**Maintenance** (CMS › Système) : `PublicMaintenance` renvoie la page 503 aux visiteurs. L’administration, les webhooks et les utilisateurs connectés n’y sont pas soumis.

## 11. Markdown

Toutes les descriptions éditoriales sont saisies en Markdown, seule source enregistrée : le HTML n’est jamais stocké. Le rendu passe par trois étapes :

1. `League\CommonMark` avec GFM (tableaux, listes de tâches, texte barré, liens automatiques), le HTML brut étant supprimé (`html_input: strip`, `allow_unsafe_links: false`) ;
2. `HtmlSanitizer` : liste blanche DOM des balises et des attributs, URL limitées à http(s), mailto, tel et chemins relatifs, images en https ou sur le même hôte ;
3. mise en forme : tableaux dans un conteneur défilant, liens externes en `target=_blank rel="noopener noreferrer"`, images en `loading=lazy`.

L’éditeur (`x-admin.markdown`) propose une barre d’outils (titres, gras, italique, barré, listes, citation, lien, tableau, bloc de code, image de la médiathèque) et des raccourcis. Le bouton discret **Aperçu** ouvre une fenêtre qui affiche uniquement le rendu produit par le serveur, avec le même moteur que le site public. Le texte reste modifiable dans son champ.

## 12. Content Security Policy

La politique est centralisée dans `config/security.php` (`csp`) et construite par `ContentSecurityPolicy::build()` à chaque réponse, avec un nonce. Trois sources la composent :

- **configuration** : `frame-src` comprend YouTube sans cookie et OpenStreetMap ; `img-src` comprend `'self'`, `data:`, `blob:`, `i.ytimg.com` et `APP_URL` ; à quoi s’ajoutent les variables `CSP_EXTRA_*` ;
- **administration** : Site web › Sécurité, origines https validées une par une ;
- **stockage** : origines des espaces **publics** actifs (URL publique, CDN, endpoint), ajoutées à `img-src` et `media-src` et mises en cache 10 minutes. Un espace privé n’est jamais ajouté.

Pour ajouter une directive, ajoutez une clé au tableau `csp`. Aucun `'unsafe-inline'` : les styles dynamiques passent par le CSSOM.

## 13. Navigation et formulaires dynamiques

Amélioration progressive : sans JavaScript, tout fonctionne en liens et formulaires classiques.

- `ajax.js` envoie en arrière-plan les formulaires POST, PUT et DELETE de `/admin` (en-tête `X-Webx-Ajax`). Il bloque le double envoi, affiche un indicateur, place les erreurs sous les champs (422) en conservant la saisie, puis affiche un message.
- `AjaxResponses` (middleware) transforme la réponse habituelle « redirection + message flash » en JSON `{redirect, message, level}`, et `withErrors()` en 422 : **les contrôleurs ne changent pas**.
- Liens internes, filtres GET, recherche et pagination : la page est demandée au serveur, puis seuls la barre latérale, le fil d’Ariane et le contenu sont remplacés. L’historique est géré par `pushState` et `popstate`, et le titre est annoncé aux lecteurs d’écran.
- Après un enregistrement, la zone de contenu est rafraîchie depuis le serveur, qui reste la source de vérité.
- Les initialisations JavaScript sont idempotentes (`once()` / `fresh()` dans `dom.js`) et rejouées sur le contenu remplacé. Les îlots Vue sont démontés à la sortie de la page.
- Les modifications non enregistrées (`form[data-dirty-guard]`, listes ordonnables) déclenchent l’avertissement du navigateur. Si une page en contient, la navigation repasse en mode classique.
- Exclusions : `data-no-ajax`, `target=_blank`, téléchargements (réponse non HTML), pages hors de la mise en page d’administration. En cas d’échec réseau, le formulaire est renvoyé de façon classique.

Choix de Vue.js : voir [`EVALUATION-VUE.md`](EVALUATION-VUE.md).

## 14. Tests

```bash
php artisan test                                       # 208 tests, 1 056 assertions (4 tests S3 lancés par tests/s3/tester.sh)
bash tests/s3/tester.sh                                 # S3 avec IAM appliqué (moto) : permissions minimales
WEBX_STRICT_DEPRECATIONS=1 php artisan test            # toute dépréciation PHP fait échouer (audit 8.4/8.5)
python tests/e2e/smoke.py http://127.0.0.1:8000        # navigateur : site public
python tests/e2e/webx.py  http://127.0.0.1:8000 admin@… 'mot de passe'   # navigateur : modules Web-X
python tests/e2e/modernisation.py http://127.0.0.1:8000 admin@… 'mot de passe'   # navigation et formulaires dynamiques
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
| `Cms/StorageTest` | espaces public et privé sur une même connexion ou sur des serveurs distincts, préfixes séparés et non imbriqués, champs obligatoires et facultatifs selon le fournisseur, rien d’enregistré si le diagnostic échoue, clés chiffrées et jamais affichées, ancien espace conservé tant qu’il contient des fichiers, documents privés remis par URL signée courte, CSP sans l’espace privé, politique IAM minimale, ETag multipart, migration locale (simulation sans écriture, répertoires créés, reprise, `--force`, refus privé → public) |
| `Cms/StorageS3IntegrationTest` | contre un serveur S3 appliquant l’IAM (`bash tests/s3/tester.sh`) : diagnostic classé (réseau, identifiants, IAM, bucket), espace privé exposé refusé, parcours complet du CMS avec les cinq permissions, URL signées, migration sans faux échec puis reprise |
| `Cms/MediaLibraryTest` | envoi et métadonnées, filtrage des types, dossiers virtuels, réutilisation par référence, suppression protégée, URL stable, `media:sync`, droits |
| `Cms/SiteStructureTest` | barre latérale (blocs, compteurs, accordéon, droits), menus (défaut, ordre, masquage, liens sûrs, deux niveaux), modules, maintenance, système, réglages appliqués, origines CSP, réponses JSON des formulaires dynamiques, espaces sans doublon |
| `Unit/MarkdownTest` | syntaxe complète (GFM), 12 attaques XSS neutralisées, extraits |
| `Webx/SettingsPermissionsNotificationsTest` | espaces Site web / CMS, matrice des permissions, notifications internes, réglages d’e-mail, renouvellement des jetons, bouton de contact dynamique |

Les connecteurs sont testés contre des réponses simulées : le format des requêtes et le traitement des réponses suivent la documentation publique de chaque API. La publication réelle nécessite des comptes et des applications validés par chaque plateforme (voir [`ADMINISTRATION.md`](ADMINISTRATION.md#réseaux-sociaux)).
