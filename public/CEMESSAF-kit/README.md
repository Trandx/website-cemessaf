# CEMESSAF — kit d'identité visuelle

**Centre Médical Spécialisé Sans Frontière** · *Notre souci, c’est votre santé*

Le logo actuel (cadre, bâton à boucle, serpent, bandeau « CEMESSAF ») a été redessiné en vectoriel à partir de l'image fournie, dans les couleurs du logo d'origine : vert, bleu et blanc. Tous les textes des SVG sont vectorisés (contours) : aucune police à installer.

## Contenu

| Dossier | Ce qu'il contient |
|---|---|
| `00-pistes-modernisees/` | `planche-pistes.png` + 6 pistes modernisées (emblème épuré, badge arrondi, sans frontière, croix médicale, bouclier, cœur), chacune en symbole et en logo, sur fond clair et sombre (SVG). |
| `01-logos/` | Logo horizontal (emblème + CEMESSAF + nom complet + slogan), logo vertical, emblème seul, texte seul. 4 versions : fond clair, fond sombre, blanc, bleu (une couleur). SVG + PNG (fond transparent sauf « fond-sombre »). |
| `02-symbole/` | Le bâton et le serpent seuls (sans cadre ni bandeau), pour les petites tailles. 4 versions, SVG + PNG 256 / 512 / 1024. |
| `03-bannieres/` | LinkedIn 1584×396, X/Twitter 1500×500, Facebook 1640×624, YouTube 2560×1440, en-tête web 1920×600, partage Open Graph 1200×630 ; sombre et clair, SVG + PNG. Signature e-mail 600×160. |
| `04-splash/` | `universel/` 2732×2732, `ios/` 14 tailles iPhone/iPad, `android/` portrait et paysage + icône de splash Android 12 ; sombre et clair. |
| `05-icones/` | Toutes aux couleurs d'origine, sur fond blanc. Grandes tailles = l'emblème complet (cadre vert, bâton et serpent verts, bandeau bleu « CEMESSAF ») : iOS 1024, apple-touch-icon 180, Play Store 512, PWA 192/512 (+ maskable). Petites tailles = bâton et serpent verts dans un cadre vert, car le bandeau y serait illisible : Android `mipmap-*` et icône adaptative, favicon 16/32/48. `favicon.ico` contient les deux (16→48 simplifié, 64→256 emblème complet). |
| `06-animations/intro-logo/` | Apparition du logo (4,4 s : le cadre se trace, le bâton se dessine, le serpent s'enroule, le bandeau monte, puis le texte). MP4 1920×1080, WebM transparent, GIF. Sombre et clair. |
| `06-animations/loader/` | Loader en boucle (1,8 s : le serpent s'enroule autour du bâton puis se retire). PNG animé transparent 256, WebM transparent, GIF 256, MP4 512. |
| `06-animations/svg-css/` | **SVG animés en CSS** : `intro`, `intro-boucle` (l'intro puis la langue du serpent bouge de temps en temps), `symbole-intro`, `loader` ; sombre et clair. Chaque fichier est autonome. `cemessaf-animations.css` + `demo.html` (page autonome avec bouton « Rejouer ») pour intégrer le SVG directement dans l'app. |
| `07-chargement-bmp/` | `ecrans/` : écrans de chargement fixes en BMP 24 bits, 12 tailles, sombre et clair. `loader-images-256/` : le loader en 54 images BMP 256×256 (`loader_00.bmp` → `loader_53.bmp`), à enchaîner à 30 images/s. |
| `site.webmanifest`, `head-snippet.html` | Prêts à copier pour une app web / PWA. |

Les SVG animés respectent le réglage « réduire les animations » du système. Ils s'animent dans un navigateur ou une page web, pas dans une visionneuse d'images.

```html
<img src="cemessaf-loader-clair.svg" width="48" alt="Chargement">

<link rel="stylesheet" href="cemessaf-animations.css">
<svg class="cx cx-intro" viewBox="…">…</svg>  <!-- cx-intro | cx-intro-boucle | cx-symbole-intro | cx-loader -->
```

## Couleurs (celles du logo d'origine)

| Rôle | Hex |
|---|---|
| Vert du logo (bâton, serpent, cadre) | `#009541` |
| Bleu du bandeau, nom « CEMESSAF » | `#0068a4` |
| Blanc (fond de l'emblème, texte du bandeau) | `#ffffff` |
| Vert foncé : slogan sur fond clair (texte lisible) | `#007a35` |
| Bleu foncé : nom complet sur fond clair | `#0a3352` |
| Bleu nuit : fonds sombres | `#04233a` |

L'emblème garde toujours son aspect d'origine (fond blanc, vert, bandeau bleu), même sur fond sombre. Seuls le vert `#009541` et le bleu `#0068a4` sont utilisés pour le logo ; sur fond sombre, le nom et le slogan passent en blanc et gris clair.

## Typographies

**Archivo** Bold/ExtraBold (CEMESSAF) et **Inter** Medium/SemiBold (nom et slogan), libres sur Google Fonts.

## Règles d'usage

- Garder autour du logo un espace libre d'au moins la largeur du bandeau « CEMESSAF » divisée par 4.
- En dessous de 48 px de haut, utiliser le symbole (bâton + serpent) plutôt que l'emblème complet : le bandeau devient illisible.
- Sur photo ou fond coloré, utiliser la version blanche ou bleue.
