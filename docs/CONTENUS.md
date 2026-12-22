# Contenus : sources, choix éditoriaux et éléments à compléter

## Règle appliquée

Le cahier des charges impose de ne pas inventer de services, de coordonnées, de chiffres ou de réalisations. **Tout contenu publié par les seeders provient d’une source publique** consultée en décembre 2026. Ce qui n’a pas pu être vérifié est créé en brouillon (non visible) ou omis.

## Informations reprises et sources

| Information | Valeur | Source |
| --- | --- | --- |
| Nom | Centre Médical Spécialisé Sans Frontières (CEMESSAF) | ancien site cemessaf.com |
| Slogan | « Notre souci c’est votre santé » | cemessaf.com |
| Prise de rendez-vous | gratuite | cemessaf.com (« Prendre Rendez-vous (C’est gratuit!) ») |
| Yaoundé : adresse | Ancien Shell Mvog-Ada | cemessaf.com |
| Yaoundé : précision | 1er étage de l’immeuble collé à l’ancien Shell Mvog-Ada | annuaire mont-pandi.com |
| Yaoundé : téléphones | +237 679 31 30 61, +237 660 91 33 44 | cemessaf.com |
| Yaoundé : e-mail | cemessaf@gmail.com | cemessaf.com |
| Yaoundé : spécialités | dentisterie et ophtalmologie | mont-pandi.com, réseaux de soins d’assureurs |
| Yaoundé : position | Plus Code VG7G+7GJ, soit environ 3,8632 N et 11,5263 E | goafricaonline.com (Plus Code), coordonnées décodées |
| Douala : adresse | Rue de l’ancien Hôtel Cheval Blanc, Bonamoussadi | cemessaf.com |
| Douala : téléphones | +237 691 81 02 18, +237 674 94 52 65 | cemessaf.com |
| Douala : e-mail | tsabimmo@gmail.com | cemessaf.com |
| Douala : spécialités | bucco-dentaire et ophtalmologie | fiche « CEMESSAF DOUALA (BUCCO-DENTAIRE & OPHTALMOLOGIE) » |
| Douala : horaires | lundi à samedi, 08:00 à 17:00 ; dimanche fermé | fiche Google Maps reprise par docteur.go.yo.fr (**à confirmer**) |
| Douala : position | Plus Code 3PRW+2C2, soit 4,0900 N et 9,7460 E | même fiche |
| Vidéos de l’ancien site | Ophtalmologique Yaoundé et Douala, Cabinet dentaire Yaoundé et Douala, Accueil Yaoundé et Douala | cemessaf.com (titres uniquement) |

## Choix éditoriaux

- **Pages publiées :** *Qui sommes-nous*, *Vision et missions* et *Organisation*. Elles reformulent uniquement les faits ci-dessus.
- **Pages en brouillon :** *Historique*, *Objectifs* et *Équipe et responsables*. Aucune source fiable n’a été trouvée ; chaque brouillon contient des consignes de rédaction.
- **Actualités :** trois annonces factuelles (lancement du site, gratuité du rendez-vous, adresses des deux centres). Aucun événement n’a été inventé ; l’agenda est vide.
- **Activités et réalisations :** aucune n’a été trouvée. La rubrique affiche un message d’attente.
- **Visuels :** les photos de l’ancien site n’ont pas pu être récupérées. Des **illustrations abstraites** aux couleurs du site les remplacent : iris, échelle d’acuité visuelle, test duochrome, verres, dentition, carte Yaoundé–Douala. Elles sont légendées « Illustration » ; leurs sources se trouvent dans `database/seeders/assets/`.
- **Équipe :** un nom de praticien apparaît dans un annuaire d’assureur. Il n’a pas été publié sans l’accord de l’intéressé, ni sans confirmation qu’il est à jour.

## Liste de contrôle avant la mise en ligne

- [ ] Renseigner l’URL YouTube des six vidéos (Médiathèque › Vidéos), puis les publier.
- [ ] Supprimer la « Vidéo de démonstration du lecteur », si elle est présente.
- [ ] Téléverser les photos réelles des centres, des consultations et des équipes, avec légende et description pour chaque photo.
- [ ] Remplacer les images des implantations, des services, des actualités et du carrousel.
- [ ] Rédiger puis publier *Historique*, *Objectifs* et *Équipe et responsables*.
- [ ] Confirmer les horaires de Douala et indiquer ceux de Yaoundé (Implantations).
- [ ] Vérifier que les adresses électroniques de chaque centre reçoivent bien les messages du formulaire.
- [ ] Remplacer le logo provisoire (`public/images/logo-cemessaf.svg`, `public/favicon.svg`) et ajuster les couleurs (`theme.css`).
- [ ] Renseigner la chaîne YouTube et la page Facebook (Paramètres).
- [ ] Remplacer l’image de partage par défaut `public/images/og-default.png` (1200 × 630 px).
