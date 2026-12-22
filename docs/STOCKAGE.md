# Web-X — Stockage des fichiers et médiathèque

Ce guide s’adresse aux administrateurs techniques. Il couvre :

- les deux espaces de stockage, public et privé ;
- leur configuration sur RustFS (ou tout service compatible S3) ;
- les permissions IAM du compte utilisé par le CMS ;
- la médiathèque ;
- la migration des fichiers existants.

---

## 1. Principes

- Tout passe par les **Filesystems de Laravel**. Le code manipule un *disque* et des chemins relatifs, par exemple `posts/2026/03/5b1e…`.
- Les chemins relatifs sont **identiques sur tous les disques**. Une migration vers RustFS ne modifie donc aucun contenu en base, seulement le disque de chaque fichier indexé.
- Deux espaces se configurent indépendamment dans **CMS › Stockage** :

| Espace | Contenu | Accès |
| --- | --- | --- |
| **Stockage public** | images, vidéos, logos, fichiers de la médiathèque | URL publique, CDN facultatif |
| **Stockage privé** | documents joints (PDF…) | **jamais d’accès direct** : le site vérifie les droits, puis remet le fichier, soit en flux, soit par une URL signée temporaire |

- Chaque espace est soit le **disque du serveur** (`storage/app/public` ou `storage/app/private`), soit un **emplacement S3**, c’est-à-dire un bucket et un préfixe, sur une **connexion**.
- Une connexion regroupe les paramètres d’accès à un serveur : fournisseur, endpoint, région, clés, path-style, SSL. Elle est **réutilisable**. Les deux espaces peuvent donc partager le même serveur RustFS et le même compte sans rien ressaisir, ou utiliser deux serveurs différents.
- Le CMS **n’envoie aucune ACL** et ne lit jamais celles des objets. L’exposition publique se règle **sur le bucket ou le CDN**, séparément des permissions IAM du compte (§ 4).

## 2. Configurer un espace

**CMS › Stockage › Stockage public** (ou **Stockage privé**) › **Configurer**. Le formulaire distingue les champs obligatoires (marqués \*) des champs facultatifs, et n’affiche que ceux qui sont pertinents.

| Paramètre | Obligatoire | Remarque |
| --- | --- | --- |
| Fournisseur | oui | Serveur (disque local) ou stockage objet S3 |
| Connexion | oui (S3) | connexion existante, ou « Nouvelle connexion… » |
| — Fournisseur S3 | oui | RustFS, MinIO, Amazon S3, autre compatible |
| — Endpoint | RustFS, MinIO, autre | `hôte:port`, sans chemin. Amazon S3 : facultatif (point d’accès régional par défaut) |
| — Région | facultatif | `us-east-1` par défaut (RustFS, MinIO) ; région du bucket pour Amazon S3 |
| — Access key / Secret key | selon le fournisseur | obligatoires sauf pour Amazon S3, qui peut utiliser le rôle de l’instance |
| — HTTPS (SSL) | selon l’endpoint | saisir `http://…` ou `https://…` règle l’option automatiquement |
| — Path-style | selon le fournisseur | requis par RustFS et MinIO, masqué pour Amazon S3 |
| Bucket | oui (S3) | doit exister : **le CMS ne crée pas de bucket** |
| Préfixe | facultatif | « dossier » logique dans le bucket ; **obligatoire et distinct** si les deux espaces partagent le bucket |
| URL publique | facultatif, public seulement | racine du bucket ; le préfixe est ajouté automatiquement |
| CDN | facultatif, public seulement | prioritaire pour les liens s’il est renseigné |
| Durée des URL signées | facultatif, privé seulement | 15 minutes par défaut |

**Tester la configuration** lance un diagnostic sans rien enregistrer (§ 3). **Vérifier et enregistrer** relance le même diagnostic et n’enregistre **que s’il réussit**. Les avertissements sont affichés mais ne bloquent pas. Les clés sont chiffrées en base avec `APP_KEY` et ne sont jamais réaffichées : laisser un champ vide conserve la clé enregistrée. Elles n’apparaissent ni dans les réponses, ni dans les journaux, ni dans la session après une erreur.

### Configurations types

| Situation | Stockage public | Stockage privé |
| --- | --- | --- |
| Un serveur RustFS, un compte, un bucket | connexion « RustFS », bucket `web-x`, préfixe `public` | **même connexion**, bucket `web-x`, préfixe `private` |
| Un serveur, deux buckets | connexion « RustFS », bucket `web-x` | même connexion, bucket `web-x-prive` |
| Deux fournisseurs | connexion « CDN / S3 public » | connexion « RustFS interne » (réseau privé) |
| Sans stockage objet | Serveur (disque local) | Serveur (disque local) |

Quand les deux espaces partagent un bucket, le CMS refuse un préfixe vide, identique ou imbriqué (par exemple `public` et `public/docs`). Sans cette règle, une lecture publique accordée au préfixe public pourrait couvrir des fichiers privés.

**Changer d’emplacement** (autre bucket, préfixe ou connexion) alors que l’espace contient déjà des fichiers crée un nouvel espace. L’ancien reste servi, sous « Autres espaces », jusqu’à la migration de ses fichiers (§ 6). La page affiche la commande à lancer.

### Variante `.env`

Les espaces `rustfs` (public) et `rustfs-private` (privé) peuvent aussi être définis par les variables `RUSTFS_*` (voir `.env.example`).

- La connexion (endpoint, clés, région) est partagée par défaut.
- `RUSTFS_PRIVATE_BUCKET` ou `RUSTFS_PRIVATE_ROOT` active l’espace privé.
- `RUSTFS_PRIVATE_ENDPOINT` et `RUSTFS_PRIVATE_ACCESS_KEY` permettent un serveur ou un compte distincts.

Ces espaces se testent depuis **CMS › Stockage**, mais ne se modifient pas depuis l’administration.

## 3. Diagnostic de connexion

Chaque étape n’utilise que les permissions de la politique de référence. Chaque résultat est classé : **Réseau**, **Identifiants**, **Permissions IAM**, **Bucket**, **Configuration** ou **Exposition publique**.

| Étape | Opération | Exemple d’erreur signalée |
| --- | --- | --- |
| Paramètres | contrôle local | endpoint invalide ; avertissement si HTTPS est désactivé |
| Bucket et liste des fichiers | `ListObjectsV2` sur le préfixe (`s3:ListBucket`) | Réseau : hôte introuvable, connexion refusée, délai dépassé, échec TLS. Identifiants : access key inconnue, secret key incorrecte. Bucket : bucket inexistant (« créez-le, le CMS ne crée pas de bucket »). IAM : accès refusé |
| Région du bucket | `GetBucketLocation` | région incorrecte ; permission absente : simple avertissement |
| Téléverser | `PutObject` d’un fichier témoin, sans ACL | IAM : `s3:PutObject` manquante |
| Lire | `GetObject` et comparaison du contenu | IAM : `s3:GetObject` manquante |
| Exposition | requête **anonyme** sur le fichier témoin | **privé lisible publiquement : échec bloquant** ; public non lisible : avertissement |
| Supprimer | `DeleteObject` du témoin | IAM : `s3:DeleteObject` manquante |

Un endpoint qui répond mais pas comme une API S3 est signalé comme une erreur de configuration (par exemple le port de la console RustFS au lieu de celui de l’API). Les connexions (**CMS › Stockage › Connexions S3**) se modifient séparément. Par exemple, pour changer les clés : chaque espace qui utilise la connexion est revérifié avant l’enregistrement. Une connexion encore utilisée ne peut pas être supprimée, et ses clés sont effacées au moment de sa suppression.

## 4. Permissions IAM

### Compte du CMS

Le CMS fonctionne avec cinq permissions seulement. Politique de référence pour un bucket `web-x` :

```json
{
  "Version": "2012-10-17",
  "Statement": [
    { "Effect": "Allow", "Action": ["s3:ListBucket", "s3:GetBucketLocation"], "Resource": ["arn:aws:s3:::web-x"] },
    { "Effect": "Allow", "Action": ["s3:GetObject", "s3:PutObject", "s3:DeleteObject"], "Resource": ["arn:aws:s3:::web-x/*"] }
  ]
}
```

| Permission | Utilisation |
| --- | --- |
| `s3:ListBucket` | médiathèque (synchronisation), migrations, diagnostic. Elle permet aussi d’obtenir une réponse 404, et non 403, pour un fichier absent |
| `s3:GetBucketLocation` | vérification de la région (facultative : son absence ne donne qu’un avertissement) |
| `s3:GetObject` | lecture, URL signées, vérification d’intégrité par relecture |
| `s3:PutObject` | téléversements |
| `s3:DeleteObject` | suppressions |

Le CMS n’utilise ni `s3:CreateBucket`, ni `s3:ListAllMyBuckets`, ni les ACL (`s3:PutObjectAcl`, `s3:GetObjectAcl`), ni aucune permission d’administration. Si le bucket n’existe pas, le diagnostic l’indique et demande une intervention : aucune création automatique n’est tentée.

**CMS › Stockage › Permissions IAM** propose la politique correspondant aux espaces configurés. Les actions sur les objets y sont **restreintes aux préfixes** des espaces (`arn:aws:s3:::web-x/public/*` et `arn:aws:s3:::web-x/private/*`). `s3:ListBucket` reste au niveau du bucket : avec une condition `s3:prefix`, certains services répondent 403 au lieu de 404 pour un fichier absent, ce qui fausse les vérifications. Si les espaces utilisent deux buckets, la politique couvre les deux. Il est aussi possible de créer deux comptes, un par bucket, chacun avec sa propre connexion.

### Accès public : politique du bucket, pas IAM

La lecture publique des fichiers **ne se donne pas au compte du CMS** : elle se configure sur le bucket (ou par le CDN), et seulement pour l’espace public :

```json
{
  "Version": "2012-10-17",
  "Statement": [
    { "Effect": "Allow", "Principal": { "AWS": ["*"] }, "Action": ["s3:GetObject"], "Resource": ["arn:aws:s3:::web-x/public/*"] }
  ]
}
```

L’espace privé ne doit **jamais** être couvert par une telle règle. Le diagnostic le vérifie à chaque enregistrement par une requête anonyme : un espace privé lisible publiquement est refusé.

## 5. Médiathèque (CMS › Médiathèque)

- **Envoi** : glisser-déposer, plusieurs fichiers à la fois. Les images sont optimisées en WebP (480, 960 et 1600 px). Les autres types autorisés (`config/media.php`) sont contrôlés d’après leur contenu réel.
- **Métadonnées** : nom, texte alternatif, type, poids, dimensions, date, auteur, emplacement, empreinte SHA-256.
- **Dossiers** virtuels : déplacer un fichier ne change pas son chemin, donc aucun lien n’est cassé.
- **Réutilisation** par référence dans les formulaires. **Suppression protégée** tant qu’un contenu utilise le fichier.
- **URL stable** `/fichiers/{chemin}?taille=sm|md|lg` : elle redirige vers l’URL actuelle du fichier, qui reste donc valable après une migration.
- `php artisan media:sync` indexe les fichiers déjà présents sur l’espace public.

Sur S3, les « dossiers » ne sont que des préfixes de clés : rien n’est créé à l’avance. Sur le disque du serveur, les répertoires manquants (y compris la racine) sont créés automatiquement à l’écriture, pour les téléversements comme pour les migrations.

## 6. Migrer les fichiers : `storage:migrate`

```bash
# 1. Simulation : aucune écriture (ni fichier, ni journal)
php artisan storage:migrate --from=public --to=public-espace --dry-run

# 2. Migration (interruptible : relancer la même commande reprend où elle s'est arrêtée)
php artisan storage:migrate --from=public --to=public-espace

# 3. Bascule de l'espace par défaut et de l'index une fois tout migré
php artisan storage:migrate --from=public --to=public-espace --switch

# Documents : uniquement vers un espace privé
php artisan storage:migrate --from=local --to=private-espace --switch
```

Le nom de l’espace cible est affiché dans **CMS › Stockage**. Avec la variante `.env`, il s’agit de `rustfs` ou de `rustfs-private`.

**Contrôle préalable.** Avant d’examiner le moindre fichier, la commande vérifie que les disques sont déclarés et initialisables, et que la cible est joignable et autorisée. En simulation, ce contrôle se fait en lecture seule (liste du préfixe) ; en migration réelle, c’est le diagnostic complet du § 3. Une erreur de configuration est donc signalée **une seule fois**, avec sa catégorie, au lieu de produire un échec par fichier. Si plusieurs fichiers de suite échouent pour la même raison (réseau, identifiants, permissions), la commande s’arrête : le problème ne vient pas des fichiers.

**État de la destination.** Une erreur de vérification n’est jamais prise pour une absence :

- 404 → fichier absent ;
- 403 → nouvelle tentative par la liste (`ListObjectsV2` sur la clé exacte) ;
- autre erreur → **état inconnu**, signalé comme anomalie.

C’était la cause des faux échecs « Unable to check existence ».

**Intégrité.**

- Le SHA-256 (et le MD5) de la source est calculé en flux, puis déposé en métadonnée `sha256` sur la cible.
- Après transfert, la cible est comparée :
  - l’ETag n’est utilisé comme MD5 que s’il en est un : pas pour un envoi multipart (`…-N`), ni quand il ne correspond pas ;
  - sinon le fichier est **relu** et son SHA-256 comparé ;
  - si la relecture est impossible (permission manquante), le fichier est signalé **« intégrité non vérifiable »**, sans faux échec ni fausse réussite.
- En simulation, un fichier déjà présent est comparé de la même façon (métadonnée, ETag ou relecture), sans rien écrire.

**Rapport.** La commande affiche :

- les fichiers détectés, à transférer (ou transférés) et déjà présents et identiques ;
- les fichiers différents sur la cible (remplacés seulement avec `--force`) ;
- les fichiers ignorés et les anomalies ;
- la taille à transférer ;
- les intégrités vérifiées et non vérifiables ;
- la durée et le pic mémoire.

Une ligne « Bilan : … » résume le tout pour les scripts. Le code de sortie est non nul s’il reste des anomalies. Le journal se trouve dans la table `storage_migration_items` et dans `storage/logs/storage-*.log`. Les sources sont conservées : supprimez-les après contrôle. Les fichiers privés ne sont jamais copiés vers un espace public : la commande refuse.

| Option | Effet |
| --- | --- |
| `--from=` (répétable) | disque(s) source ; défaut : `public` et `local` |
| `--to=` | espace cible |
| `--path=` | limiter à un sous-dossier |
| `--dry-run` | simulation sans aucune écriture |
| `--verify=checksum\|size` | contrôle d’intégrité (défaut : `checksum`) |
| `--fresh` | ignorer le journal et tout réexaminer |
| `--force` | remplacer les fichiers différents déjà présents |
| `--switch` | sans anomalie : espace par défaut et index mis à jour |

## 7. Tests

- `php artisan test` : configuration des espaces (diagnostic simulé), champs facultatifs, chiffrement des clés, URL signées, migration entre disques locaux.
- `bash tests/s3/tester.sh` : intégration contre un serveur S3 de test **qui applique l’IAM** (moto), avec les seules permissions de référence. Ce test couvre :
  - les comptes privés de `s3:ListBucket` ou de `s3:GetObject` ;
  - le classement des erreurs (réseau, identifiants, IAM, bucket) ;
  - le refus d’un espace privé exposé ;
  - le parcours complet du CMS (téléversement, document privé, suppression) ;
  - la migration (simulation, transfert, reprise).

  Prérequis : `pip install "moto[server]" boto3`.

## 8. Dépannage

| Message | Cause probable |
| --- | --- |
| Réseau — nom d’hôte introuvable / connexion refusée / délai dépassé | endpoint, port, pare-feu |
| Réseau — échec TLS | HTTPS sur un port HTTP (ou l’inverse), certificat invalide |
| Identifiants — access key inconnue / secret key incorrecte | clés |
| Permissions IAM — accès refusé : la permission s3:… manque | politique du compte (§ 4) ; ou bucket inexistant hors des permissions du compte |
| Bucket — le bucket n’existe pas | créez-le côté serveur ; le CMS ne le crée pas |
| Configuration — réponse inattendue | endpoint de la console au lieu de l’API S3 |
| Exposition — espace privé lisible publiquement | retirez la lecture publique de ce bucket ou de ce préfixe |
| Exposition — fichiers publics non lisibles | ajoutez la politique de lecture publique du préfixe, ou configurez le CDN |
