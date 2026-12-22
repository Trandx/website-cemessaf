# Web-X — Guide d’administration

Ce guide s’adresse aux personnes qui gèrent le site du CEMESSAF au quotidien. Le back-office est accessible à l’adresse **`/admin`**.

À l’ouverture, une courte animation présente le logo Web-X. Elle ne s’affiche qu’une fois par session, et instantanément si votre système demande de réduire les animations.

---

## Sommaire

1. [Tableau de bord et notifications](#tableau-de-bord-et-notifications)
2. [Page d’accueil : choisir et ordonner les sections](#page-daccueil--choisir-et-ordonner-les-sections)
3. [Contenus : statuts et programmation](#contenus--statuts-et-programmation)
4. [Événements](#événements)
5. [Réseaux sociaux](#réseaux-sociaux)
6. [Diffusions sociales : suivi et relance](#diffusions-sociales--suivi-et-relance)
7. [Apparence](#apparence)
8. [Identité visuelle](#identité-visuelle)
9. [Navigation (menus)](#navigation-menus)
10. [Profils de contact](#profils-de-contact)
11. [Rendez-vous](#rendez-vous)
12. [Paramètres : Site web et CMS](#paramètres)
13. [Médiathèque](#médiathèque)
14. [Éditeur de texte (Markdown)](#éditeur-de-texte-markdown)
15. [Utilisateurs, rôles et permissions](#utilisateurs-rôles-et-permissions)

---

## Tableau de bord et notifications

Le tableau de bord présente :

- les chiffres clés : pages, actualités, événements, rendez-vous à traiter ;
- les dernières modifications et les brouillons à relire ;
- l’état des comptes de réseaux sociaux et les dernières diffusions ;
- les demandes de rendez-vous en attente ;
- l’activité récente.

La **cloche** en haut à droite affiche les notifications qui vous concernent selon vos droits :

- nouvelle demande de rendez-vous ;
- événement publié ;
- diffusion réussie ou en échec ;
- jeton bientôt expiré ou expiré.

Cliquer sur une notification la marque comme lue et ouvre la page concernée. Pour recevoir aussi ces notifications par e-mail, cochez **Mon profil › Notifications**.

## Page d’accueil : choisir et ordonner les sections

**Contenus › Page d’accueil** (droit « Composer la page d’accueil, gérer les carrousels et les catégories » : éditeurs et administrateurs par défaut).

La page d’accueil est composée de sections, affichées dans l’ordre de la liste :

| Section | Contenu |
| --- | --- |
| Bandeau d’accueil | titre principal, présentation, boutons et numéros des centres |
| Carrousel « À la une » | diapositives de **Médias › Carrousels** |
| Présentation et spécialités | extrait de la page de présentation et services publiés |
| Nos centres | adresse, téléphones et horaires des implantations actives |
| Actualités, Événements à venir, Activités et réalisations | derniers contenus publiés |
| Vidéos, Galerie photo | vidéos en ligne, dernières photos des albums publiés |
| Appel à prendre rendez-vous | boutons de demande en ligne, d’appel et d’écriture |
| Bloc de texte | texte libre, autant de blocs que nécessaire |

**Choisir les sections** : cochez ou décochez **Affichée**. Une section masquée garde ses réglages ; il suffit de la recocher pour la retrouver.

**Ordonner les sections**, au choix :

- glissez une section par sa poignée (⠿), à la souris ou au doigt ;
- utilisez les flèches **Monter** et **Descendre** ;
- au clavier : placez le focus sur la poignée et utilisez les flèches haut et bas.

**Régler une section** (lien **Réglages**) :

- **Titre** et **Introduction** : laissés vides, la section garde ses textes par défaut ;
- **Nombre d’éléments** pour les actualités, événements, activités, vidéos et photos, dans les limites indiquées.

**Blocs de texte** : **Ajouter un bloc de texte** crée un bloc masqué en fin de liste. Rédigez-le (titre, texte en Markdown, bouton facultatif et choix du fond), placez-le, cochez **Affichée**, puis enregistrez. Le lien du bouton doit être une adresse du site (`/rendez-vous`) ou une adresse `https://`. Seuls les blocs de texte peuvent être supprimés ; les autres sections se masquent.

Cliquez sur **Enregistrer la page d’accueil** pour appliquer vos changements : ils sont visibles immédiatement sur le site. **Voir la page d’accueil** ouvre le site dans un nouvel onglet.

**À savoir :**

- Une section cochée mais **sans contenu publié** (badge « Aucun contenu publié ») reste cachée sur le site. Elle apparaît d’elle-même dès qu’un contenu est publié : par exemple, la section des événements dès le premier événement à venir.
- Sans bandeau d’accueil, la page conserve un titre principal invisible, lu par les lecteurs d’écran et les moteurs de recherche.
- **Composition par défaut** remet les sections dans l’ordre d’origine, toutes affichées, avec leurs titres par défaut. Les blocs de texte sont conservés, masqués.
- Chaque enregistrement est consigné dans le journal d’activité.

## Contenus : statuts et programmation

Chaque page, actualité, événement, service ou vidéo a un statut :

| Statut | Signification |
| --- | --- |
| **Brouillon** | invisible sur le site |
| **Programmé** | publié automatiquement à la date choisie |
| **Publié** | en ligne |
| **Archivé** | retiré du site sans être supprimé ; restaurable en brouillon |

Pour programmer un contenu, choisissez **Publié** et une **date de publication future**. Le contenu passe alors en « Programmé » et sera mis en ligne à la minute près. Depuis les listes, les actions rapides permettent de publier, dépublier, archiver ou restaurer.

Les pages et actualités acceptent une **galerie d’images** et des **vidéos**, téléversées ou YouTube. Elles s’affichent sous le texte, avec une visionneuse.

**Contacts affichés sur cette page** (colonne de droite) : choisissez les profils de contact propres à ce contenu, par exemple « Service ophtalmologie ». Si aucun n’est coché, les contacts par défaut sont proposés.

## Événements

Un événement comporte :

- un titre, une description courte et une description détaillée ;
- une date de début et une date de fin, et un lieu ;
- des **modalités de participation** (entrée libre, inscription, public concerné…) et un lien d’inscription facultatif ;
- une image principale, une galerie, des vidéos et des documents à télécharger ;
- une catégorie, une implantation et un auteur.

La carte **Diffusion sur les réseaux sociaux** apparaît dans le formulaire de l’événement :

1. Cochez les comptes sur lesquels publier.
2. Facultatif : cliquez sur **Texte** pour personnaliser le message d’un compte. **Actualiser l’aperçu** montre le texte exact qui sera publié et son nombre de caractères. Le texte est adapté automatiquement à chaque plateforme : 280 caractères pour X, par exemple.
3. Enregistrez :
   - si l’événement est **publié**, la diffusion part immédiatement, en arrière-plan ;
   - s’il est **programmé**, elle partira à sa mise en ligne ;
   - s’il est en **brouillon**, rien ne part.

Chaque compte a son propre statut : **En attente**, **En cours**, **Publiée**, **Échec** ou **Annulée**. Un échec sur un réseau n’empêche pas la publication sur les autres. Un même événement n’est jamais publié deux fois sur le même compte.

**Rappel sur les plateformes :**

- **Instagram** exige une image principale.
- **YouTube** exige une vidéo téléversée (MP4) dans l’événement.
- **WhatsApp** n’a pas de publication publique : voir ci-dessous.

## Réseaux sociaux

**Site web › Intégrations.** Cette section est réservée aux personnes qui ont le droit « Gérer les intégrations ».

### Principes de sécurité

- Les clés et jetons sont **chiffrés** avant d’être enregistrés et ne sont **jamais réaffichés**. Une fois enregistré, un champ indique seulement « Configuré ».
- Pour remplacer une clé, saisissez la nouvelle valeur. **Laissez le champ vide pour conserver la valeur actuelle.**
- **Tester la connexion** vérifie les accès sans rien publier. Le nom du compte, la date d’expiration du jeton (si elle est connue) et le statut sont mis à jour.
- **Supprimer et révoquer** retire les autorisations auprès de la plateforme quand elle le permet, efface les identifiants et annule les diffusions en attente. L’historique est conservé.
- Vous pouvez connecter plusieurs comptes d’une même plateforme, par exemple une page Facebook par centre.

### Préparer chaque plateforme

Les plateformes exigent une **application développeur** et, souvent, une **validation** de leur part avant toute publication réelle. Ces démarches se font une seule fois, sur le site de chaque plateforme, avec le compte propriétaire de la page.

| Plateforme | Ce qu’il faut | Champs Web-X |
| --- | --- | --- |
| **Facebook** | Une application Meta (developers.facebook.com) avec les autorisations `pages_manage_posts` et `pages_read_engagement`, et un **jeton d’accès de page** longue durée | identifiant de la page, jeton de page ; facultatif : ID et clé secrète de l’application, pour connaître l’expiration du jeton et vérifier les webhooks |
| **Instagram** | Un compte Instagram **professionnel** relié à la page Facebook, et les autorisations `instagram_basic` et `instagram_content_publish` | identifiant du compte Instagram professionnel, jeton d’accès |
| **LinkedIn** | Une application LinkedIn avec accès à la publication pour les organisations (portée `w_organization_social`) ; l’utilisateur qui autorise doit administrer la page | identifiant de l’organisation, jeton d’accès ; facultatif : jeton de renouvellement, Client ID et Client Secret, pour le renouvellement automatique |
| **Telegram** | Un bot créé avec **@BotFather**, ajouté comme **administrateur** du canal | `@nomducanal`, ou identifiant `-100…` pour un canal privé ; jeton du bot |
| **X (Twitter)** | Une application X avec OAuth 2.0 et les portées `tweet.write`, `tweet.read`, `users.read` et `offline.access`. La publication dépend de l’offre d’accès souscrite auprès de X | jeton d’accès ; jeton de renouvellement, Client ID et Client Secret pour le renouvellement |
| **WhatsApp** | WhatsApp Business Platform (Cloud API) : numéro professionnel, jeton d’utilisateur système (`whatsapp_business_messaging`), **modèle de message approuvé** à 3 variables (titre, date, lien) | identifiant du numéro, jeton, nom et langue du modèle, liste des destinataires **ayant donné leur accord** |
| **YouTube** | Un projet Google Cloud avec l’API YouTube Data v3, un client OAuth et un jeton de renouvellement (portée `youtube.upload`) | Client ID, Client Secret, jeton de renouvellement, visibilité des vidéos |
| **TikTok, autre** | Rien : **partage assisté** | modèle d’URL de partage, pour « autre plateforme » |

**À savoir :**

- **WhatsApp** ne permet pas de publier librement. Web-X envoie un **message modèle approuvé** uniquement aux personnes qui ont accepté de recevoir vos informations. À défaut, utilisez le **partage assisté** : un lien `wa.me` ouvre WhatsApp avec le texte prérempli.
- **YouTube** : tant que le projet Google n’a pas été audité par Google, les vidéos envoyées par l’API peuvent être limitées à une visibilité privée.
- **Jetons qui expirent** : Web-X renouvelle automatiquement ceux de LinkedIn, X et YouTube quand un jeton de renouvellement est fourni. Pour les autres, une notification vous prévient 7 jours avant l’expiration, puis à l’expiration. Saisissez alors un nouveau jeton.
- **Webhooks** (facultatif, accusés de lecture WhatsApp) : déclarez l’URL `https://votre-site/webhooks/meta` chez Meta, avec le même « jeton de vérification » que dans Web-X, et renseignez la clé secrète de l’application.

## Diffusions sociales : suivi et relance

Le menu **Communication › Diffusions sociales** liste toutes les diffusions. Elles se filtrent par statut, par plateforme ou par événement.

- **Journal** : chaque tentative, avec le message de la plateforme.
- **Relancer** : remet une diffusion en échec ou annulée dans la file.
- **Annuler** : empêche une diffusion en attente de partir.
- **Partage assisté** (TikTok, autre plateforme, WhatsApp sans API) : la diffusion reste « À partager ». Cliquez sur **Partager**, publiez sur la plateforme, puis sur **Marquer publiée**. Vous pouvez coller le lien de la publication.

Les erreurs temporaires (réseau indisponible, limite de débit) sont relancées automatiquement 3 fois, à intervalles croissants, avant de passer en échec.

## Apparence

**Site web › Apparence** (droit « Personnaliser le thème »). L’apparence décide **comment** le site s’affiche. Les logos sont dans **Identité visuelle**.

1. **Couleurs** : principale, secondaire, accentuation, titres, textes, arrière-plan, surfaces, bordures, pied de page. Un **avertissement de contraste** apparaît si le texte risque d’être difficile à lire (seuils WCAG AA).
2. **Modes clair et sombre** : *Clair*, *Sombre* ou *Automatique* (le site suit le réglage de l’appareil du visiteur), avec une palette dédiée au mode sombre.
3. **Typographie** : police des titres et police des textes.
4. **Composants** : forme des boutons, style des cartes, arrondis, densité.
5. **Aperçu en direct** : la page d’accueil s’affiche à droite et change à chaque réglage, sans rien enregistrer.
   - Le soleil et la lune basculent l’aperçu en mode clair ou sombre.
   - Les boutons ordinateur, tablette et mobile changent sa largeur.
   - **Naviguer en aperçu** ouvre tout le site avec le brouillon, visible par vous seul.
6. **Enregistrer le brouillon**, puis **Publier**. Le site public change immédiatement, sans intervention technique.
7. **Versions** : chaque publication conserve la précédente. **Restaurer** recharge une ancienne version dans le brouillon. **Restaurer le thème par défaut** ne touche pas à l’identité visuelle.

## Identité visuelle

**Site web › Identité visuelle**. L’identité décide **qui** s’affiche. Elle s’applique dès l’enregistrement, sans brouillon.

- **Logos** : principal (en-tête, écran de démarrage animé), secondaire (compact), pour fonds sombres (pied de page et mode sombre), **favicon** (32 et 180 px générés automatiquement).
  - Les SVG sont **nettoyés automatiquement** : aucun script n’est conservé.
  - PNG, JPEG et WebP sont aussi acceptés, jusqu’à 2 Mo.
- **Image de partage** : affichée quand une page partagée sur les réseaux sociaux n’a pas d’image propre (1200 px de large conseillés).
- **Nom de l’organisation** et **slogan**.
- **Ressources institutionnelles** : charte graphique, logos haute définition, kit presse… choisis dans la médiathèque.

## Navigation (menus)

**Site web › Navigation**, avec deux onglets : **Menu principal (en-tête)** et **Liens du pied de page**.

- **Ordre** : glissez la poignée, ou utilisez les flèches ↑ ↓ (au clavier : flèches haut et bas sur la poignée).
- **Visible** : décochez pour masquer un lien sans le supprimer.
- **Réglages du lien** :
  - libellé ;
  - type : page du site, page de contenu, adresse personnalisée (`/…`, `https://`, `mailto:`, `tel:`), ou liste automatique des pages institutionnelles ;
  - emplacement : premier niveau ou sous-menu d’un autre lien (deux niveaux au maximum) ;
  - icône ;
  - ouverture dans un nouvel onglet.
- **Ajouter un lien** : il est ajouté en fin de menu, masqué. Réglez-le, cochez « Visible », puis enregistrez.
- Une page de contenu dépubliée disparaît du menu d’elle-même. **Rétablir le menu par défaut** remet les menus d’origine.

## Profils de contact

**Site web › Contacts et rendez-vous › Profils de contact.** Un profil, par exemple « Centre de Douala », regroupe un numéro principal et plusieurs **canaux** :

- appel ;
- WhatsApp ;
- Telegram ;
- Messenger ;
- Instagram ;
- SMS ;
- e-mail ;
- autre plateforme, avec son URL.

Pour chaque canal :

- **Libellé du bouton** : le texte affiché aux visiteurs.
- **Numéro, identifiant ou adresse** : laissez vide pour utiliser le numéro principal.
- **Message prérempli** : pour WhatsApp et le SMS.
- **Actif** : seuls les canaux actifs sont affichés.

**Options du profil :**

- **Afficher dans le bouton de contact** : le bouton flottant « Nous contacter », présent sur toutes les pages du site.
- **Proposer pour les rendez-vous** : les numéros apparaissent dans l’onglet Appel et l’onglet WhatsApp de la prise de rendez-vous.

> **WhatsApp** : les canaux WhatsApp des deux centres ont été créés **désactivés**. L’utilisation de ces numéros sur WhatsApp n’est pas confirmée. Activez-les après vérification.

## Rendez-vous

Sur le site, la page **Rendez-vous** propose trois onglets.

1. **Appel téléphonique** : les numéros des centres.
2. **Conversation WhatsApp** : le visiteur choisit le centre, le motif et une date, puis WhatsApp s’ouvre avec un message prérempli.
3. **Formulaire** :
   - champs : nom, e-mail, téléphone, motif, date, heure et message ;
   - le visiteur reçoit une **référence** (par exemple `RDV-2612-K7Q4M`) et un accusé de réception par e-mail ;
   - il peut suivre sa demande avec cette référence et son adresse électronique.

Dans le back-office, **Communication › Rendez-vous** :

- **Rechercher** par nom, e-mail, téléphone ou référence ; **filtrer** par statut, par centre et par période.
- **Traiter** une demande :
  - **Confirmer** : vous pouvez ajuster la date et l’heure ;
  - **Proposer une autre date** ;
  - **Refuser** ;
  - **Marquer comme effectué** ;
  - **Annuler** ;
  - **Remettre en attente**.
- Un message facultatif accompagne chaque décision. Si **Informer le visiteur par e-mail** est coché, le visiteur reçoit la décision par e-mail.
- **Commentaire interne** : visible uniquement par l’équipe.
- L’**historique** conserve toutes les actions, avec leur date et leur auteur.

Statuts : En attente, Confirmé, Refusé, Reporté, Terminé, Annulé.

**Site web › Contacts et rendez-vous › Prise de rendez-vous** :

- moyens proposés : appel, WhatsApp, formulaire ;
- texte d’introduction ;
- motifs proposés, un par ligne ;
- message WhatsApp prérempli ;
- délai minimal et horizon de réservation ;
- premier et dernier créneau (créneaux de 30 minutes) ;
- e-mails aux visiteurs.

## Paramètres

La barre latérale commence par le **Tableau de bord**, suivi de deux blocs repliables : **Site web** (contenus, médias, communication et réglages du site) et **CMS** (réglages internes). Le nombre à droite d’un bloc indique combien de liens il contient ; un seul bloc est ouvert à la fois, celui de la page affichée. Sur téléphone et tablette, le bouton de menu en haut à gauche ouvre la barre ; elle se ferme en touchant le fond ou avec la touche Échap. Chaque réglage a un seul emplacement. Les sections auxquelles vous n’avez pas accès sont grisées sur la page **Paramètres**.

**Site web** (ce que voient les visiteurs) :

| Section | Contenu |
| --- | --- |
| Général | nom court du site, description, mention sur les rendez-vous, langue, fuseau horaire, liens YouTube et Facebook |
| Apparence | thème, modes clair et sombre (voir plus haut) |
| Identité visuelle | logos, favicon, image de partage, nom, slogan, ressources |
| SEO | description par défaut, séparateur des titres, indexation par les moteurs (désactivable pendant la préparation), codes Google Search Console et Bing |
| Pages | composition de la page d’accueil |
| Navigation | menus de l’en-tête et du pied de page |
| Médias | qualité des images WebP, poids maximal d’une image |
| Intégrations | réseaux sociaux et services externes |
| Contacts et rendez-vous | profils de contact, réglages de la prise de rendez-vous |
| Sécurité | domaines externes autorisés (images, vidéos, iframes, API), limites anti-abus des formulaires publics |

**CMS** (fonctionnement interne) :

| Section | Contenu |
| --- | --- |
| Général | éléments par page dans les listes, animation d’ouverture, adresse des alertes techniques |
| Utilisateurs et rôles | comptes, matrice des permissions |
| Stockage | **stockage public** (médias) et **stockage privé** (documents), chacun sur le serveur ou sur RustFS / S3 ; connexions réutilisables ; diagnostic avant enregistrement ; politique IAM suggérée ; migration (voir [`STOCKAGE.md`](STOCKAGE.md)) |
| Médiathèque | tous les fichiers (voir ci-dessous) |
| Sécurité | double authentification obligatoire par rôle, tentatives de connexion, longueur des mots de passe, durée de session, journal d’activité |
| Notifications | événements signalés, e-mails, destinataires |
| Système | versions, planificateur, tâches en attente ou échouées, journal technique, vider les caches, **maintenance du site public** |
| Extensions et intégrations | activer ou désactiver les modules : rendez-vous en ligne, diffusion sociale, bouton de contact, écran d’ouverture |

Les modifications s’enregistrent **sans recharger la page**. Un message confirme l’enregistrement et les erreurs s’affichent sous les champs concernés, sans perte de saisie.

## Médiathèque

**CMS › Médiathèque** centralise tous les fichiers du site.

- **Ajouter** : glissez des fichiers sur la page ou cliquez sur **Téléverser**. La progression s’affiche pour chaque fichier. Les photos sont optimisées automatiquement.
- **Organiser** : créez des dossiers, puis déplacez-y un ou plusieurs fichiers (cases à cocher, **Déplacer**). Les liens ne sont jamais cassés.
- **Rechercher et filtrer** : par nom, type (images, vidéos, documents), stockage ; tri par date, nom ou poids ; affichage en grille ou en liste.
- **Détails** : nom, texte alternatif (décrit l’image pour les personnes malvoyantes), dossier, type, poids, dimensions, date, emplacement. Vous y trouvez aussi la liste des contenus qui utilisent le fichier et **Copier le lien**.
- **Réutiliser** : dans un formulaire, le bouton **Médiathèque** à côté d’une image (ou **Ajouter depuis la médiathèque** pour une galerie) choisit un fichier existant, sans le dupliquer.
- **Supprimer** : impossible tant que le fichier est utilisé. La médiathèque indique les contenus concernés.

## Éditeur de texte (Markdown)

Les descriptions, corps de pages, blocs de la page d’accueil, descriptions d’albums et de vidéos s’écrivent en **Markdown**. La barre d’outils insère la syntaxe pour vous :

| Résultat | Saisie |
| --- | --- |
| Titre | `## Titre` |
| **Gras**, *italique*, ~~barré~~ | `**gras**`, `*italique*`, `~~barré~~` |
| Liste | `- élément` ou `1. élément` |
| Lien | `[texte](https://…)` |
| Image | bouton « image » (choix dans la médiathèque) |
| Citation | `> texte` |
| Tableau | bouton « tableau » |
| Code | bouton « code » |

Raccourcis : Ctrl+B (gras), Ctrl+I (italique), Ctrl+K (lien). Le bouton **Aperçu**, à droite du libellé, montre le rendu exact du site dans une fenêtre. Le texte reste modifiable dans son champ. Le HTML saisi n’est jamais exécuté : il est supprimé à l’affichage.

## Utilisateurs, rôles et permissions

Rôles : **Contributeur**, **Éditeur**, **Administrateur**, **Super administrateur**.

Le super administrateur ajuste les droits de chaque rôle dans **CMS › Utilisateurs et rôles › Permissions**. La matrice est regroupée en trois familles :

- **Contenus** : créer, publier, supprimer, structure ;
- **Communication** : diffusion sociale, rendez-vous, messages, contacts ;
- **Médias** : consulter et gérer la médiathèque ;
- **Configuration sensible** : intégrations et clés API, apparence et identité, paramètres, stockage, système, implantations, utilisateurs, journal.

Les changements s’appliquent immédiatement et sont consignés dans le journal d’activité. Le bouton **Restaurer les permissions par défaut** revient à la configuration d’origine.

La double authentification est fortement recommandée pour tous les comptes qui ont accès aux intégrations et aux permissions (**Mon profil**).
