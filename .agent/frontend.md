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

## Le thème Neon Rift ne se modifie jamais

`public/css/theme-neon-rift.css` est un **livrable de design, pas du code applicatif**. Il
est produit hors du dépôt et resynchronisé tel quel (copie intégrale) à chaque mise à jour
du design, avec sa spécification `docs/getdesign.md`. Sa version de référence vit hors du
dépôt, dans un dossier gitignoré.

**Ne jamais l'éditer, même d'une ligne.** Ce n'est pas une question de propreté : toute
modification y est *silencieusement perdue* à la resynchronisation suivante, et elle
disparaîtra sans conflit, sans trace dans le diff, au moment précis où on l'aura oubliée.
Le symptôme est un correctif qui « revient tout seul » quelques jours plus tard.

Toute surcharge va dans **`public/css/app.css`**, chargé après lui dans `base.html.twig` :

- même spécificité que le thème + fichier postérieur = la surcharge gagne, sans `!important` ;
- ne redéfinir que la **propriété** à changer (`flex-basis`), pas toute la règle — le reste
  continue alors de suivre le thème quand celui-ci évolue ;
- **aucune couleur littérale** : uniquement les tokens `--rb-*`. Le contrôle est
  `git grep -nE "#[0-9A-Fa-f]{3,8}" -- templates public/css`, qui ne doit remonter que
  `theme-neon-rift.css` lui-même ;
- chaque règle porte en commentaire *pourquoi* le thème ne convenait pas — sinon la
  surcharge devient indistinguable d'un oubli lors de la prochaine mise à jour du thème.

Un besoin qui ne se règle pas par une surcharge (un composant manquant, une règle du thème
franchement fausse) se remonte à la spécification pour être corrigé à la source, pas
contourné dans `app.css`.

**Un cas limite qui revient, et sa forme licite** : un composant que le thème n'a pas du tout mais
dont il porte déjà les **morceaux**. `.rb-bd-menu` (task-32, le menu contextuel du plateau) en est
l'exemple courant — la liste, ses entrées et leur état désactivé sont ceux de Bootstrap, employés
tels quels ; seul l'**ancrage à un point** manque, parce que la seule liste flottante du thème est
un `dropdown` de navbar que Popper accroche sous un bouton. La surcharge se borne donc aux trois
propriétés que rien d'autre ne peut donner (`position`, `z-index`, `margin`), chacune commentée, et
la remontée au design est écrite **avec** elle plutôt qu'à sa place. La règle qui décide : on
surcharge ce qui n'existe nulle part, jamais ce que le thème dirait autrement.

**Les coordonnées d'un élément flottant, elles, se posent en JS** et ce n'est pas le `style=""`
inline que les templates interdisent : la position d'un menu au pointeur n'existe qu'au moment du
geste, donc aucune feuille de style ne peut l'écrire d'avance.

## Pas de chaîne d'assets

Le projet n'a **aucun build front** : ni AssetMapper/`importmap.php`, ni Webpack Encore,
ni Vite, ni npm. `symfony/asset-mapper`, `symfony/asset`, `symfony/stimulus-bundle` et
`symfony/ux-turbo` ont été retirés volontairement, ainsi que le dossier `assets/`.

Conséquences à respecter :

- Le CSS/JS tiers est chargé par **CDN** dans `base.html.twig`, avec `integrity` + `crossorigin`, ou servi
  **en local** sous `public/lib/`, avec sa version, sa licence et son empreinte ([ADR 0646](../docs/adr/0646-d3-sankey-est-servi-en-local-le-sankey-se-dessine-au-navigateur.md)).
- **Une courbe s'écrit en SVG dans le module de son écran**, sans bibliothèque. Une série se reconnaît à son trait et à la forme de ses points,
  jamais à sa seule couleur ; une valeur absente est un trou, jamais un zéro ; tous ses nombres sont aussi dans une table.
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
- `<html lang>` dit la langue de la requête (`app.locale`), celle que le Core retient en session
  ([ADR 0514](../docs/adr/0514-la-langue-choisie-tient-sur-tout-le-site-retenue-en-session.md)).
- Le JS d'interaction (composants Bootstrap, appels API async) va dans des fichiers
  statiques de `public/js/`, chargés dans le bloc `javascripts`.

## Structure des templates

- `templates/base.html.twig` — squelette HTML, chargement Bootstrap, blocs `title`,
  `stylesheets`, `body`, `javascripts`
- `templates/{domaine}/` — un dossier par controller Twig (`home/`, `deck/`, `game/`,
  `replay/`, `security/`)

Conformément à `.agent/routing.md`, les templates restent un « thin shell » : structure
HTML + données d'initialisation en `data-*`, le reste est chargé en async par le JS.
