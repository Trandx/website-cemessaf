# Système de design : `resources/css/theme.css`

Ce fichier est **la seule source** de l’apparence du site public et du back-office. Il est organisé en quatre blocs.

1. **Jetons de conception** (`:root`) : le seul bloc à modifier au quotidien.
2. **Variante sombre** (`[data-theme="dark"]`) : déjà renseignée.
3. **Variantes de couleurs** (`[data-palette="…"]`) : déclinaisons de la palette.
4. **Raccordement à Tailwind** (`@theme inline`) : relie chaque jeton à une classe utilitaire.

Après chaque modification : `npm run build` (ou `npm run dev` en développement).

## Jetons disponibles

### Couleurs

| Jeton | Rôle | Classes Tailwind |
| --- | --- | --- |
| `--brand-primary`, `-strong`, `-soft`, `--brand-on-primary` | couleur principale, survol, fond teinté, texte sur la couleur principale | `bg-primary`, `text-primary`, `bg-primary-soft`, `text-on-primary`… |
| `--brand-secondary`, `-soft` | couleur secondaire | `bg-secondary`, `text-secondary`, `bg-secondary-soft` |
| `--brand-accent`, `-soft` | accentuation (indicateur de navigation, bouton lecture vidéo) | `bg-accent`, `text-accent`, `bg-accent-soft` |
| `--surface-page`, `-muted`, `-sunken`, `-card`, `-inverse`, `-overlay` | arrière-plans et surfaces | `bg-page`, `bg-muted`, `bg-sunken`, `bg-card`, `bg-inverse`, `bg-overlay` |
| `--ink-strong`, `-body`, `-muted`, `-inverse`, `-inverse-muted` | textes | `text-strong`, `text-body`, `text-subtle`, `text-on-inverse`, `text-on-inverse-muted` |
| `--border-default`, `-strong`, `-inverse` | bordures | `border-line`, `border-line-strong`, `border-line-inverse` |
| `--state-success`, `-warning`, `-danger`, `-info` (+ `-soft`) | états | `text-success`, `bg-danger-soft`, etc. et les classes `.alert-*`, `.badge-*` |

### Typographie

| Jeton | Rôle |
| --- | --- |
| `--font-family-primary` | police principale (`font-sans`) |
| `--font-family-secondary` | police secondaire : citations, slogan (`font-secondary`) |
| `--text-size-xs` … `--text-size-display` | échelle des tailles (`text-sm`, `text-h2`, `text-display`…) |
| `--font-weight-regular`, `-medium`, `-bold`, `-heavy` | graisses |
| `--leading-tight`, `-snug`, `-body` | hauteurs de ligne |
| `--measure` | longueur de ligne maximale du texte courant |

**Changer de police :** installez-la avec npm (`npm i @fontsource-variable/nom-de-la-police`). Remplacez l’`@import` en tête de `resources/css/app.css`, puis modifiez `--font-family-primary`. Les polices sont auto-hébergées : aucun appel à un service externe, ce qui est conforme à la CSP.

### Composants

| Groupe | Jetons |
| --- | --- |
| Formes | `--shape-radius-sm/md/lg/pill` (`rounded-sm`, `rounded-card`…) |
| Ombres | `--elevation-sm/md/lg` (`shadow-md`…) |
| Espacements | `--space-gutter`, `--space-section`, `--container-max` |
| Boutons | `--button-height`, `--button-height-sm`, `--button-padding-x`, `--button-radius`, `--button-font-weight` |
| Cartes | `--card-radius`, `--card-padding`, `--card-border`, `--card-shadow`, `--card-shadow-hover` |
| Formulaires | `--field-height`, `--field-radius`, `--field-bg`, `--field-border`, `--field-border-focus` |
| Navigation | `--nav-height`, `--nav-bg`, `--nav-link`, `--nav-link-active`, `--nav-indicator` |
| Carrousels | `--carousel-radius`, `--carousel-dot-size`, `--carousel-dot`, `--carousel-dot-active`, `--carousel-interval` (ms), `--carousel-transition` |
| Icônes | `--icon-size`, `--icon-stroke` |
| Accessibilité | `--focus-ring` (contour de focus clavier) |

## Exemples

**Boutons carrés plutôt qu’arrondis :**

```css
--button-radius: var(--shape-radius-sm);
```

**Défilement des carrousels plus lent :**

```css
--carousel-interval: 9000;
```

**Activer le mode sombre selon la préférence du système :** décommentez le bloc `@media (prefers-color-scheme: dark)` de la section 2 et recopiez-y les valeurs de `[data-theme="dark"]`.

**Créer une variante :** dupliquez le bloc `[data-palette="ocean"]` sous un autre nom. Activez-la en ajoutant `data-palette="nom"` sur la balise `<html>` dans `resources/views/components/layouts/public.blade.php`.

## Ajouter un jeton

1. Déclarez-le dans `:root`, par exemple `--brand-highlight: #f4c430;`.
2. Si vous voulez une classe utilitaire, ajoutez-le dans `@theme inline` : `--color-highlight: var(--brand-highlight);`. Vous obtenez ainsi `bg-highlight`, `text-highlight`…
3. Utilisez-le dans les vues ou dans `app.css`.

## Règles à respecter

- N’écrivez jamais de couleur en dur dans une vue. La palette Tailwind par défaut est désactivée pour l’empêcher.
- Pas de `style="…"` dans le HTML : la Content Security Policy les bloque.
- Vérifiez le contraste (WCAG AA : 4,5:1 pour le texte courant) après chaque changement de couleur, par exemple avec l’outil de contraste des outils de développement du navigateur.

---

## Densité compacte (cahier des charges Web-X, section 18)

Les dimensions de tous les composants, publics et d’administration, dérivent de jetons centralisés dans `theme.css`. Une valeur arbitraire (`px`, `rem` en dur) dans une vue ou un composant est à proscrire : ajoutez ou ajustez un jeton.

| Jeton | Valeur |
| --- | --- |
| `--spacing-xs` / `-sm` / `-md` / `-lg` / `-xl` | 0,25 / 0,375 / 0,5 / 0,75 / 1 rem |
| `--button-height`, `--input-height` | 2,5 rem (2,75 rem sur écran tactile) |
| `--card-padding` · `--section-gap` · `--component-gap` | 0,75 · 1 · 0,5 rem |
| `--border-radius-sm` / `-md` / `-lg` | 0,25 / 0,375 / 0,5 rem |
| `--font-size-xs` … `-xl` | 0,6875 · 0,75 · 0,8125 · 0,875 · 1 · 1,25 rem |
| `--icon-size-sm` / `--icon-size` / `-lg` | 14 / 16 / 18 px |

L’échelle Tailwind (`p-2`, `gap-3`…) est indexée sur `--space-unit` : réduire ou agrandir cette unité ajuste toute l’interface d’un coup.

## Personnalisation sans redéploiement

Les valeurs de `theme.css` sont les **valeurs par défaut**. Les administrateurs autorisés les surchargent depuis **Site web › Apparence** : couleurs, modes clair et sombre, polices, arrondis, style des boutons et des cartes, densité. Les logos sont dans **Site web › Identité visuelle**. Le thème publié est injecté dans chaque page sous forme de variables CSS, avec un nonce compatible avec la CSP, et mis en cache. Le détail du fonctionnement est dans [`TECHNIQUE.md`](TECHNIQUE.md#5-apparence-et-identité-visuelle).

Le back-office garde l’identité **Web-X** (`resources/css/webx.css`, classe `.wx`). Il n’est pas affecté par la personnalisation du site client.
