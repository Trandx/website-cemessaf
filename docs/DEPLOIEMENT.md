# Web-X — Instructions de déploiement

Ce document complète la section « Déploiement en production » du [`README`](../README.md) avec ce que les modules Web-X exigent : **worker de files d’attente**, **planificateur**, **webhooks** et **versions d’API**.

## 1. Prérequis serveur

- PHP 8.3 ou plus (testé sur 8.3, 8.4 et 8.5 : voir [`COMPATIBILITE-PHP.md`](COMPATIBILITE-PHP.md)) avec `pdo_pgsql` ou `pdo_mysql`, `gd` (WebP), `intl`, `mbstring`, `fileinfo`, `exif`, `openssl`, `curl`.
- PostgreSQL 14+ (recommandé) ou MySQL 8 / MariaDB 10.6+.
- Node.js 20+ pour compiler les ressources, ou une compilation en CI qui déploie `public/build`.
- **Supervisor** (ou systemd) pour le worker, et **cron** pour le planificateur.
- HTTPS obligatoire : les plateformes sociales et les webhooks l’exigent.
- Sortie HTTPS autorisée vers :
  - `graph.facebook.com` ;
  - `api.linkedin.com` et `www.linkedin.com` ;
  - `api.telegram.org` ;
  - `api.x.com` ;
  - `oauth2.googleapis.com` et `www.googleapis.com`.
- Les plateformes doivent pouvoir télécharger les images publiques du site : Instagram et Facebook vont chercher `…/storage/…-social.jpg`.

## 2. Installation ou mise à jour

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --force             # premier déploiement : contenus, thème, permissions, profils de contact
php artisan webx:create-admin           # premier déploiement : super administrateur
php artisan storage:link
php artisan media:sync                  # indexe les fichiers existants dans la médiathèque (sans effet s'ils le sont déjà)
php artisan optimize
php artisan queue:restart               # après chaque mise à jour : les workers rechargent le code
```

**Mise à jour vers la version « modernisation du CMS »** : les migrations créent le stockage, la médiathèque et les menus. Elles recopient aussi les logos du thème dans l’identité visuelle et convertissent les descriptions d’albums en texte long. Aucune donnée n’est supprimée. Lancez ensuite `php artisan media:sync` une fois. Les menus par défaut reproduisent la navigation précédente.

**Mise à jour « espaces public et privé »** : la migration `2026_12_23_000100` regroupe les paramètres de connexion des disques S3 existants dans des connexions réutilisables (sans perte de clés). Les espaces existants et leurs fichiers restent servis. Vérifiez ensuite chaque espace dans **CMS › Stockage** (bouton Tester) : le nouveau diagnostic contrôle aussi qu’un espace privé n’est pas lisible publiquement.

Le seeder `WebxSeeder` est idempotent. Il crée la matrice des permissions par défaut, le thème publié initial aux couleurs du CEMESSAF et les profils de contact des deux centres, à partir des numéros publiés. Les canaux WhatsApp sont créés désactivés. Il ajoute aussi les motifs de rendez-vous par défaut.

## 3. Variables d’environnement

| Variable | Valeur conseillée | Rôle |
| --- | --- | --- |
| `APP_KEY` | générée une seule fois | **Clé de chiffrement des identifiants des réseaux sociaux**, des secrets 2FA et des sessions. La changer rend illisibles les identifiants enregistrés : il faudrait les ressaisir. Sauvegardez-la hors du serveur. |
| `QUEUE_CONNECTION` | `database` (ou `redis`) | Diffusions et notifications en arrière-plan. `sync` est réservé au développement. |
| `DB_QUEUE_RETRY_AFTER` | `960` | Doit dépasser la durée maximale d’une tâche (envoi de vidéo YouTube : 900 s). |
| `MAIL_*` | SMTP réel | Notifications par e-mail, accusés de réception des rendez-vous. |
| `META_GRAPH_VERSION` | `v23.0` | Version de l’API Graph de Meta (Facebook, Instagram, WhatsApp). |
| `LINKEDIN_API_VERSION` | `202510` | En-tête `LinkedIn-Version` (format AAAAMM). |
| `MEDIA_MAX_UPLOAD_KB` | `51200` | Poids maximal d’un fichier de la médiathèque (50 Mo). Mêmes réglages PHP et Nginx à ajuster. |
| `RUSTFS_*` | facultatif | Espaces RustFS public (`rustfs`) et privé (`rustfs-private`, activé par `RUSTFS_PRIVATE_BUCKET` ou `RUSTFS_PRIVATE_ROOT`) définis par l’environnement, sur une connexion commune. Recommandé : les configurer dans **CMS › Stockage**, où les clés sont chiffrées en base. Voir [`STOCKAGE.md`](STOCKAGE.md). |
| `CSP_EXTRA_IMG`, `CSP_EXTRA_MEDIA`, `CSP_EXTRA_FRAME`, `CSP_EXTRA_CONNECT` | vide | Origines https supplémentaires autorisées par la CSP, séparées par des virgules. Les disques de stockage actifs sont ajoutés automatiquement. |
| `UPLOAD_VIDEO_MAX_KB` | `102400` | Poids maximal des vidéos téléversées (100 Mo). Ajustez aussi `upload_max_filesize`, `post_max_size` (PHP) et `client_max_body_size` (Nginx). |

> **Versions d’API.** Meta et LinkedIn retirent régulièrement les anciennes versions de leurs API, en général au bout d’un à deux ans. Vérifiez une fois par semestre que les versions configurées sont toujours prises en charge, puis mettez à jour `.env`, lancez `php artisan config:cache` et testez chaque intégration (**Tester la connexion**).

### Stockage objet (RustFS)

1. Créez côté RustFS le bucket (par exemple `web-x`) et un compte limité à la politique de référence (cinq permissions : voir [`STOCKAGE.md`](STOCKAGE.md) § 4). Pour l’espace public seulement, ajoutez une politique de bucket de lecture publique limitée au préfixe `public/*`.
2. Dans **CMS › Stockage**, configurez le **stockage public** : nouvelle connexion, bucket `web-x`, préfixe `public`. Puis configurez le **stockage privé** : même connexion, bucket `web-x`, préfixe `private`. Chaque espace n’est enregistré qu’après un diagnostic réussi.
3. Lancez `php artisan storage:migrate --from=public --to=<espace public> --dry-run`, puis la même commande sans `--dry-run`. Faites de même pour `--from=local` vers l’espace privé. Ajoutez `--switch` pour basculer l’index.

Procédure complète, options et retour arrière : [`STOCKAGE.md`](STOCKAGE.md).

## 4. Worker des files d’attente

Les diffusions sociales et les notifications sont traitées par un worker permanent. Modèle Supervisor : [`deploy/webx-worker.conf`](../deploy/webx-worker.conf).

```bash
sudo cp deploy/webx-worker.conf /etc/supervisor/conf.d/
sudo nano /etc/supervisor/conf.d/webx-worker.conf    # chemins, utilisateur
sudo supervisorctl reread && sudo supervisorctl update
sudo supervisorctl status
```

Commande du worker :

```bash
php artisan queue:work --queue=social,notifications,default --sleep=3 --tries=3 --timeout=900 --max-time=3600
```

- Les diffusions définissent leurs propres tentatives (4 au total), leurs délais (1 min, 5 min, 15 min) et une limitation de débit par plateforme (`config/social.php`).
- Les tâches définitivement échouées restent visibles dans **Diffusions sociales** et peuvent être relancées depuis l’interface. `php artisan queue:failed` liste les échecs techniques.

## 5. Planificateur

Une seule entrée cron :

```
* * * * * cd /var/www/cemessaf && php artisan schedule:run >> /dev/null 2>&1
```

| Tâche | Fréquence |
| --- | --- |
| `content:publish-scheduled` : mise en ligne des contenus programmés et départ de leurs diffusions | chaque minute |
| `social:refresh-tokens` : renouvellement des jetons et alertes d’expiration | toutes les heures |
| `cemessaf:backup` : sauvegarde de la base et des fichiers | chaque nuit à 2 h 30 |
| purges (jetons de réinitialisation, sessions…) | voir `routes/console.php` |

Contrôle : `php artisan schedule:list`.

## 6. Webhooks (facultatif)

| Plateforme | URL à déclarer | Secret |
| --- | --- | --- |
| Meta (WhatsApp, Facebook, Instagram) | `https://VOTRE-DOMAINE/webhooks/meta` | « Jeton de vérification » saisi dans l’intégration Web-X, identique à celui déclaré chez Meta. La clé secrète de l’application sert à la signature `X-Hub-Signature-256`. |
| Telegram | `https://VOTRE-DOMAINE/webhooks/telegram/{id}` (`{id}` : numéro de l’intégration, visible dans l’URL de sa page d’édition) | « Secret du webhook » de l’intégration, déclaré avec `setWebhook` (`secret_token`) |

Toute requête dont la signature ou le secret est invalide est rejetée (HTTP 403) et consignée dans `storage/logs/security-*.log`.

## 7. Contrôles après déploiement

1. `php artisan about` : environnement `production` et débogage désactivé.
2. `sudo supervisorctl status` : le worker tourne.
3. `php artisan schedule:list` : les tâches sont planifiées.
4. Back-office :
   - **Site web › Intégrations** : **Tester la connexion** sur chaque intégration ;
   - **Site web › Apparence** : le thème est publié ; **Site web › Identité visuelle** : logos et favicon présents ;
   - **Site web › Contacts et rendez-vous** : activez les canaux WhatsApp une fois les numéros vérifiés.
5. Créez un événement de test en brouillon et diffusez-le sur un compte de test. Vérifiez son statut dans **Diffusions sociales**, puis supprimez l’événement.
6. Envoyez une demande de rendez-vous depuis le site. Vérifiez la notification interne, l’e-mail à l’équipe, l’accusé de réception et le suivi par référence.

## 8. Sauvegardes et restauration

Voir le README, section 10. Les identifiants des réseaux sociaux sont sauvegardés **chiffrés** avec la base. Pour les restaurer sur un autre serveur, il faut la **même `APP_KEY`**.
