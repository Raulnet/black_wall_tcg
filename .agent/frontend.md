# Front-end et design

## Librairie de design : Bootstrap 5.3

**Bootstrap 5.3 est la seule librairie de design du projet.** Tout le HTML des templates
Twig doit être écrit avec les classes Bootstrap 5.3 — pas de framework CSS concurrent
(Tailwind, Bulma...), pas de système de grille maison.

Chargement : via CDN jsDelivr dans `templates/base.html.twig`, avec les attributs
`integrity` et `crossorigin` :

- CSS dans le `<head>` : `bootstrap@5.3.x/dist/css/bootstrap.min.css`
- JS en fin de `<body>` : `bootstrap@5.3.x/dist/js/bootstrap.bundle.min.js`
  (le bundle inclut Popper, nécessaire aux dropdowns, tooltips et popovers)

Un changement de version de Bootstrap implique de mettre à jour **les deux** balises et
leurs hashes `integrity` en même temps.

## Pas de chaîne d'assets

Le projet n'a **aucun build front** : ni AssetMapper/`importmap.php`, ni Webpack Encore,
ni Vite, ni npm. `symfony/asset-mapper`, `symfony/asset`, `symfony/stimulus-bundle` et
`symfony/ux-turbo` ont été retirés volontairement, ainsi que le dossier `assets/`.

Conséquences à respecter :

- Tout le CSS/JS tiers est chargé par **CDN** dans `base.html.twig`, avec `integrity` +
  `crossorigin`.
- Ne pas utiliser les fonctions Twig `asset()`, `importmap()`, `stimulus_controller()`
  ni les attributs `data-controller` — elles n'existent plus.
- La protection CSRF est en mode **session (stateful)**, cf. `config/packages/csrf.yaml` :
  le mode stateless nécessiterait le contrôleur Stimulus `csrf-protection`.
- Réintroduire une chaîne d'assets est une décision d'architecture — en discuter avant,
  ne pas réinstaller un bundle front « en passant ».

## Règles

- Utiliser en priorité les **composants** Bootstrap (`navbar`, `card`, `modal`, `alert`,
  `table`, `form-control`, `btn`...) et les **classes utilitaires** (`d-flex`, `mb-3`,
  `text-muted`, `container`...) plutôt que d'écrire du CSS.
- **Aucun `style=""` inline** dans les templates.
- Le CSS custom (uniquement ce que Bootstrap ne couvre pas : plateau de jeu, cartes,
  animations) va dans un fichier statique servi depuis `public/`, référencé en dur dans
  le bloc `stylesheets`. Il complète Bootstrap, il ne le réécrit pas.
- Personnaliser via les **variables CSS Bootstrap** (`--bs-*`) plutôt qu'en surchargeant
  les sélecteurs de la librairie.
- Le thème sombre passe par l'attribut natif `data-bs-theme="dark"` sur `<html>`, pas par
  une feuille de style parallèle.
- Le JS d'interaction (composants Bootstrap, appels API async) va dans des fichiers
  statiques de `public/js/`, chargés dans le bloc `javascripts`.

## Structure des templates

- `templates/base.html.twig` — squelette HTML, chargement Bootstrap, blocs `title`,
  `stylesheets`, `body`, `javascripts`
- `templates/{domaine}/` — un dossier par controller Twig (`home/`, `deck/`, `game/`,
  `replay/`, `security/`)

Conformément à `.agent/routing.md`, les templates restent un « thin shell » : structure
HTML + données d'initialisation en `data-*`, le reste est chargé en async par le JS.
