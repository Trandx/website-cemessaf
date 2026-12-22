# Évaluation de Vue.js pour l’administration Web-X

**Question posée (cahier « Amélioration et modernisation du CMS », § 8)** : faut-il migrer l’interface d’administration vers Vue.js, en partie ou en totalité, à condition que les gains soient mesurables et que Laravel reste la source de vérité ?

**Décision** : migration **partielle et progressive**. Vue.js est utilisé uniquement là où l’interface est une véritable application : la médiathèque et son sélecteur. Le reste de l’administration reste en Blade, rendu par le serveur, avec une couche JavaScript légère pour l’envoi dynamique des formulaires et la navigation sans rechargement. Aucune migration globale.

---

## 1. Ce qui a été mesuré

Les mesures ont été prises sur la version livrée : compilation Vite de production, serveur de développement local, Chromium via Playwright, médiane de 6 essais.

| Mesure | Valeur |
| --- | --- |
| JavaScript de l’administration chargé sur **chaque page** (`admin.js`) | 54 Ko, **19 Ko compressé** |
| Îlot Vue (médiathèque + Vue 3), chargé **à la demande** (`mount.js`) | 111 Ko, **38 Ko compressé** |
| JavaScript du site public (`app.js`) | 13 Ko, 4 Ko compressé, sans Vue |
| Pages d’administration en Blade | 51 vues |
| Code de la médiathèque (Vue) | 452 lignes (`MediaLibrary.vue`) + 119 lignes (API, montage) |
| Couche dynamique Blade (`ajax.js` + `dom.js`) | 372 lignes |
| Requêtes HTTP pour changer de page (Actualités) | rechargement complet : **8** ; navigation dynamique : **4** |
| Temps de changement de page en local | rechargement : 185 ms ; dynamique : 202 ms |
| Médiathèque prête (chargement de Vue compris) | 278 ms |

**Lecture** :

- En local, le temps de rendu serveur domine et la navigation dynamique n’est pas plus rapide. Son gain est ailleurs :
  - moitié moins de requêtes, sans revalidation des feuilles de style, des scripts ni des polices ;
  - aucun « flash » blanc ;
  - défilement, saisie et état des listes conservés ;
  - erreurs affichées sans perdre la saisie.

  Ce gain grandit avec la latence réseau. La connexion mobile des utilisateurs à Douala et Yaoundé est le cas visé.
- Charger Vue sur toutes les pages coûterait environ 38 Ko compressés de plus à chaque premier chargement, pour des écrans (formulaires, listes) qui n’en tirent aucun bénéfice. Le chargement à la demande limite ce coût à la médiathèque et au sélecteur de médias.

## 2. Pourquoi Vue pour la médiathèque

La médiathèque est la seule partie de l’administration dont l’état vit côté client pendant plusieurs minutes :

- arborescence des dossiers, filtres combinés (texte, type, disque, tri), affichage grille ou liste ;
- sélection multiple et actions groupées (déplacer, supprimer) ;
- file d’envoi avec progression par fichier et deux envois simultanés ;
- panneau de détails modifiable (nom, texte alternatif, dossier) qui reflète les usages du fichier ;
- même composant réutilisé comme sélecteur modal dans tous les formulaires (image, galerie, éditeur Markdown, ressources de marque).

En Blade, chaque interaction rechargerait la grille et ferait perdre la sélection, ou demanderait du code DOM impératif difficile à maintenir. En Vue, le composant est déclaratif, réutilisé tel quel en mode « page » et en mode « sélecteur », et isolé du reste.

**Laravel reste la source de vérité** :

- l’îlot ne fait qu’appeler une API JSON (`/admin/api/medias`) ;
- l’API valide tout côté serveur (permissions `media.view` et `media.manage`, types de fichiers contrôlés par leur contenu, références protégées) ;
- l’API renvoie des représentations sans chemin système ni clé ;
- aucune règle métier n’est dupliquée dans le navigateur.

## 3. Pourquoi pas Vue ailleurs

| Écran | Besoin réel | Réponse retenue |
| --- | --- | --- |
| Formulaires de contenu et de paramètres | enregistrer sans recharger, erreurs sous les champs, pas de double envoi | `ajax.js` : envoi en arrière-plan, réponses JSON produites par le middleware `AjaxResponses` **sans modifier les contrôleurs** |
| Listes, recherche, filtres, pagination | changer de page sans recharger | navigation dynamique : le serveur rend la page, seul le contenu est remplacé |
| Page d’accueil, menus | réordonner (glisser-déposer, clavier) | `initSortable()` (sans dépendance) |
| Thème | aperçu en direct | `postMessage` vers l’iframe, variables CSS calculées par le serveur |

Une SPA complète imposerait :

- de recréer le routage, les permissions affichées, les messages et la validation côté client ;
- de maintenir deux rendus (Blade pour le site public, Vue pour l’administration) ;
- de réécrire ou de doubler une partie des 208 tests serveur avec des tests de composants ;
- de livrer l’accessibilité (focus, annonces, navigation clavier) écran par écran.

Ces écrans n’y gagneraient rien de mesurable, et le risque de régression serait élevé.

## 4. Conditions pour étendre Vue plus tard

Un écran mérite de passer en Vue s’il remplit au moins deux de ces critères :

1. il garde un état client riche pendant plusieurs minutes (sélection, brouillon multi-étapes, édition simultanée de nombreux éléments) ;
2. il exige des mises à jour en temps réel (suivi de diffusions, notifications en direct) ;
3. le même composant doit être réutilisé à plusieurs endroits ;
4. une mesure montre un gain : moins de requêtes ou d’octets, ou un temps de tâche réduit lors d’un test utilisateur.

Candidats éventuels : un éditeur de diffusion sociale multi-plateformes avec aperçus simultanés, ou un planning des rendez-vous.

**Méthode** : un îlot par écran, monté sur un élément `data-*` et chargé à la demande (`import()`), alimenté par une API JSON validée par Laravel, et démonté lors de la navigation dynamique (voir `teardown()` dans `ajax.js`).
