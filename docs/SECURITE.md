# Sécurité de l’application

La sécurité a été prise en compte dès la conception, suivant les bonnes pratiques Laravel et les recommandations OWASP (Top 10, ASVS niveau 1 à 2 sur les points concernés).

## Protection des données

| Risque | Mesure | Où |
| --- | --- | --- |
| Injection SQL | Eloquent et requêtes paramétrées uniquement ; aucune valeur interpolée dans du SQL brut | modèles, contrôleurs |
| XSS | Échappement `{{ }}` systématique ; le Markdown est rendu avec `html_input=strip` et `allow_unsafe_links=false` ; CSP avec nonce | `app/Support/Markdown.php`, `SecurityHeaders` |
| CSRF | Jeton sur tous les formulaires (middleware `ValidateCsrfToken`) | groupe `web` |
| Validation | *Form Requests* côté serveur pour chaque formulaire, messages en français | `app/Http/Requests` |
| Exposition de données | Attributs sensibles masqués (`password`, secrets 2FA) ; adresses IP visibles des seuls administrateurs ; documents privés servis par contrôleur | `User::$hidden`, `DocumentController` |
| Redirections ouvertes | Liens des carrousels limités à `/…` ou `https://…` ; liens sociaux limités aux domaines youtube.com et facebook.com | `SlideRequest`, `SettingsController` |

## Authentification et autorisation

- **Mots de passe :**
  - hachage bcrypt, coût 12 ;
  - politique minimale : 12 caractères, majuscules, minuscules, chiffres et symboles ;
  - en production, vérification contre les fuites connues (*Have I Been Pwned*, k-anonymat).
- **Connexion :**
  - limite de 5 tentatives par minute pour chaque couple e-mail + IP, et de 20 par minute par IP ;
  - message d’erreur identique pour un mot de passe faux, un compte inconnu ou un compte désactivé ;
  - comparaison à temps constant, même pour un compte inexistant ;
  - session régénérée après connexion.
- **Double authentification (TOTP, RFC 6238) :**
  - activable par chaque utilisateur, et imposable aux administrateurs avec `SECURITY_REQUIRE_2FA_FOR_ADMINS=true` ;
  - secret chiffré en base ;
  - QR code généré dans le navigateur ;
  - 8 codes de secours à usage unique, stockés hachés ;
  - un même code ne peut pas être réutilisé (anti-rejeu).
- **Réinitialisation du mot de passe :**
  - jeton à usage unique valable 60 minutes ;
  - réponse identique que le compte existe ou non ;
  - toutes les sessions sont fermées après le changement.
- **Sessions :**
  - stockées en base et chiffrées (`SESSION_ENCRYPT=true`) ;
  - cookies `HttpOnly`, `SameSite=Lax`, et `Secure` en production ;
  - expiration après 120 minutes d’inactivité ;
  - fermées lors d’un changement de mot de passe, d’une désactivation ou d’une suppression de compte.
- **Autorisations :**
  - *Policies* (`ContentPolicy`, `UserPolicy`) et *Gates* (`manage-settings`, `manage-sites`, `manage-structure`, `manage-messages`, `view-audit`) ;
  - vérifiées dans les *Form Requests*, donc avant la validation, puis de nouveau dans les contrôleurs ;
  - un compte désactivé est déconnecté dès sa requête suivante (`AdminSecurity`).

## Fichiers téléversés

1. **Type réel** : la signature binaire est lue avec `finfo`, sans se fier à l’extension ni au type annoncé par le navigateur. Les extensions sont aussi contrôlées.
2. **Formats autorisés** : images JPEG, PNG et WebP (8 Mo maximum, de 320 × 200 à 10 000 × 10 000 px) ; documents PDF, DOCX, XLSX et ODT (10 Mo maximum). SVG, HTML et scripts sont refusés.
3. **Ré-encodage complet des images** en WebP avec GD (480, 960 et 1600 px). Cela supprime métadonnées et charges utiles cachées, et l’original n’est pas conservé.
4. **Noms imprévisibles** (UUID v4), rangés par année et par mois.
5. **Documents** stockés sur le disque privé (`storage/app/private`), hors de la racine web. Ils sont servis par `DocumentController` seulement si le contenu parent est publié, avec l’en-tête `X-Content-Type-Options: nosniff`.
6. **Non-exécution** dans le stockage public : `storage/app/public/.htaccess` pour Apache, bloc `location ^~ /storage/` dans `deploy/nginx.conf` pour Nginx.

## Infrastructure

- HTTPS obligatoire en production : `URL::forceScheme('https')`, CSP `upgrade-insecure-requests`, HSTS activable.
- `APP_DEBUG=false` en production, sinon les traces d’erreur révèlent du code et des secrets.
- **En-têtes HTTP envoyés sur toutes les réponses :**
  - `Content-Security-Policy`, qui n’autorise que les ressources suivantes :
    - celles du site lui-même (`'self'`) ;
    - les scripts et styles portant un nonce ;
    - les images de i.ytimg.com (miniatures YouTube) ;
    - les cadres de youtube-nocookie.com et openstreetmap.org ;
    - en outre `object-src 'none'`, `frame-ancestors 'self'`, `base-uri 'self'` et `form-action 'self'` ;
  - `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin` ;
  - `Permissions-Policy` (caméra, micro et géolocalisation désactivés), `Cross-Origin-Opener-Policy: same-origin` ;
  - pages d’administration : `Cache-Control: no-store` et `X-Robots-Tag: noindex`.
- **Secrets** : uniquement dans `.env`, qui n’est ni versionné ni inclus dans l’archive (droits conseillés : `600`).
- **Dépendances** : `composer audit` et `npm audit` sont exécutés par la CI ; à relancer au moins une fois par mois en production.
- **Sauvegardes** : quotidiennes, chiffrement du transfert hors site recommandé (voir le README, section 10).

## Journalisation et surveillance

| Source | Contenu |
| --- | --- |
| Table `audit_logs` (menu *Journal d’activité*) | créations, modifications (liste des champs), publications, suppressions, connexions et déconnexions, double authentification, gestion des comptes, paramètres |
| `storage/logs/audit-*.log` | copie des entrées d’audit, conservée 365 jours |
| `storage/logs/security-*.log` | échecs de connexion, verrouillages, échecs de double authentification, demandes de réinitialisation, spam du formulaire, limitations de débit |
| `storage/logs/laravel-*.log` | erreurs applicatives, sans affichage au public |

**Surveillance conseillée :**

- alerte si plus de 20 lignes `login.failed` en une heure dans `security-*.log` ;
- outil d’agrégation de journaux, ou au minimum `grep` quotidien ;
- `fail2ban` sur ce fichier pour bannir les IP abusives au niveau du pare-feu.

---

## Modules Web-X

| Risque | Mesure |
| --- | --- |
| Fuite des clés API des réseaux sociaux | Chiffrement en base (`encrypted:array`, AES-256 + MAC). Attribut jamais sérialisé ni réaffiché. Déchiffrement uniquement côté serveur. Accès limité à la permission `integrations.manage`. |
| Secrets dans les journaux ou les messages d’erreur | `Redactor` sur les erreurs des API. Processeur Monolog `RedactSecrets` sur tous les canaux : clés sensibles, URL avec jeton, en-têtes `Bearer`, jetons Telegram et Meta. |
| Accès conservés après suppression d’un compte | Révocation auprès de la plateforme (Meta, LinkedIn, X, Google), effacement des identifiants, annulation des diffusions en attente. |
| Webhooks falsifiés | Signature HMAC-SHA256 (Meta), secret d’en-tête (Telegram), comparaison en temps constant, rejet 403 journalisé, limitation de débit. |
| Double publication | Contrainte unique (événement, compte), réservation atomique de chaque diffusion, tâche `ShouldBeUnique`. |
| Logo SVG piégé | Liste blanche d’éléments et d’attributs ; DOCTYPE et entités refusés (XXE) ; aucune référence externe ; contrôle final. |
| Injection CSS par le thème | Couleurs `#rrggbb` et listes fermées uniquement ; variables générées côté serveur. |
| Aperçu du thème visible du public | Aperçu lié à la session d’un administrateur qui a le droit `theme.manage` ; pages marquées `noindex`. |
| Spam de rendez-vous | Pot de miel, délai minimal chiffré, 5 demandes par minute et 20 par jour par adresse IP. |
| Consultation du rendez-vous d’un tiers | Suivi par référence **et** adresse électronique, sans révéler si une référence existe. |
| Redirection ouverte (notifications) | Seules les URL internes au site sont suivies. |
| Liens de contact malveillants | URL personnalisées limitées à `https:`, `mailto:`, `tel:` et `sms:`. |
| Escalade de privilèges | Matrice des permissions modifiable uniquement par le super administrateur. Contrôles côté serveur (Gates, Policies, Form Requests). Modifications journalisées. |
| Clés RustFS / S3 exposées | Chiffrées en base (`encrypted:array`), jamais réaffichées, jamais journalisées (messages d’erreur expurgés), jamais conservées en session après une erreur de validation (`dontFlash`), effacées à la suppression du disque. Accès limité à `storage.manage`. |
| Documents privés rendus publics | Le stockage privé n’accepte qu’un espace local ou à URL signées ; les documents sont remis après vérification des droits (flux ou URL signée de courte durée, jamais d’URL permanente). Le diagnostic refuse un espace privé lisible par une requête anonyme ; public et privé sur un même bucket exigent des préfixes distincts et non imbriqués ; `storage:migrate` refuse de copier des fichiers privés vers un espace public. |
| Permissions excessives du compte de stockage | Cinq permissions suffisent (ListBucket, GetBucketLocation, GetObject, PutObject, DeleteObject) ; aucune ACL, aucune création de bucket ; politique suggérée limitée aux préfixes des espaces. Vérifié par des tests contre un serveur S3 appliquant l’IAM. |
| Fichier piégé dans la médiathèque | Type vérifié sur le contenu réel (`finfo`), liste fermée (`config/media.php`) ; images ré-encodées en WebP ; noms de fichiers générés (UUID). |
| Suppression d’un fichier encore utilisé | Recherche des références dans les contenus (colonnes et textes) avant toute suppression ; refus 409 avec la liste des contenus. |
| XSS par les textes éditoriaux | Markdown seul enregistré ; HTML brut supprimé ; rendu assaini par liste blanche (balises, attributs, protocoles d’URL) ; 12 attaques couvertes par les tests. |
| Lien de menu malveillant | Adresses limitées à `/…`, `https://`, `mailto:` et `tel:` ; destinations internes prises dans une liste fermée. |
| Origine CSP arbitraire saisie dans l’administration | Origines `https://` uniquement, sans chemin ni mot-clé, validées une par une. |
| Désynchronisation de la page après un envoi dynamique | Le serveur reste la source de vérité : la page est rafraîchie depuis le serveur après chaque enregistrement ; jeton CSRF sur chaque requête ; mêmes contrôles d’autorisation que sans JavaScript. |
