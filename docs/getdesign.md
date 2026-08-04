# Guide de design — thème *Neon Rift* (Bootstrap 5.3)

> État : **socle implémenté** — étapes 1–8, 8bis, 11–13 et 13ter du plan §18. Restent ouverts :
> le rail latéral (§9.2), les onglets secondaires de la fiche de deck (§9.4, §12.3), la recherche
> par besoin (§11) et les petits multiples par domaine (§12.4). Le **jeu courant** de §8.2 n'est
> plus une hypothèse : il est en session (`Core\Game\Context\CurrentGame`), le sélecteur de la
> navbar le fixe et les écrans rattachés à un jeu l'appliquent par défaut. Le rail latéral §9.2,
> qui l'attendait, devient faisable.
> Dernière mise à jour : 2026-08-04.
>
> Le règlement (§12.5-12.6, étape 13ter) est en place — `/rules`, `/rules/{numéro}` et
> `/api/rules/{jeu}/{numéro}`, sur 2 381 entrées chargées en base par `riftbound:rules:import`,
> renvois résolus **dans les deux sens**. Trois éléments de §12.5-12.6 en sont absents, et
> chacun parce qu'il demande une donnée que le dépôt n'a pas :
> les **termes définis** ne sont pas liés (il manque l'index terme → règle de définition,
> §20) ; le **titre court en français** de la fiche n'existe pas rule par rule, la section
> faisant autorité tient ce rôle ; et **« Appliquée dans le produit »** demanderait une table
> règle → code que rien ne porte — l'inventer donnerait une liste plausible et fausse.
>
> Les **symboles de domaine et de type** (§15.5, §15.5bis) sont livrés en assets et en CSS ; leurs
> **pages d'épreuve ne sont pas dans le dépôt** — voir §19.
>
> Ce document définit la couche de présentation. Il ne décrit ni le moteur, ni les KPI, ni le
> pipeline CardAst — il décrit **comment leurs sorties s'affichent, et comment on navigue entre
> elles**. Les principes de `docs/PROJECT_GUIDELINES.md` s'appliquent ici aussi : vocabulaire
> fermé (les tokens ci-dessous sont la seule source de couleur autorisée), rien d'écarté
> silencieusement, hypothèses non confirmées marquées comme telles (§20).
>
> Livrables associés, **aux chemins réels du projet** — qui n'a aucune chaîne d'assets
> (`.agent/frontend.md` : ni AssetMapper, ni Webpack, ni npm), donc rien ne vit sous `assets/` :
> `public/css/theme-neon-rift.css` (implémentation, resynchronisée telle quelle),
> `public/css/app.css` (les rares ajouts applicatifs, pour ne pas forker le thème),
> `public/css/rb-sym.css` + `rb-domain.css` + `rb-type.css` (§15.5, §15.5bis),
> `public/icons/domains/` + `public/icons/types/` (les douze symboles, **livrés**),
> `public/css/fonts.css` + `public/fonts/` (polices auto-hébergées, régénérées par
> `tools/design/fetch-fonts.py`), et les sept maquettes servies par l'application :
> `/design/demo.html`, `/design/home.html`, `/design/deck.html`, `/design/rules.html`,
> `/design/kpi.html`, `/design/form-kit.html`, `/design/nav-table-kit.html`.
> `tools/design/contrast.py` est **absent du dépôt** : la table §3 est reprise telle quelle,
> non revérifiée ici. Les épreuves `domains.html` et `types.html` citées en §15.5 et §15.5bis
> le sont aussi — voir §19.

**Sommaire.** §1–7 : le système (tokens, typo, formes, mapping Bootstrap). §8–14 : les écrans
(architecture, navigation, listes, recherche, détail, formulaires, états). §15–17 : composants,
FX, accessibilité. §18–20 : migration, arborescence, hypothèses.

---

## 1. Ce que ce document décide, et ce qu'il refuse

L'inspiration est l'UI de *Cyberpunk 2077*. Elle a deux moitiés très inégales, et les confondre
est l'erreur la plus courante quand on « refait un thème cyberpunk ».

| On garde | On refuse |
|---|---|
| Coins coupés (chamfer), aucun arrondi | Le rouge monochrome de la map — illisible, critiqué par tout le monde |
| Typographie technique condensée, capitales espacées | Le glitch permanent sur du contenu à lire |
| Fond quasi-noir, accents néon rares | Les éléments décoratifs « FUI » qui imitent des données |
| Hiérarchie par le trait (hairlines, rails), pas par la boîte | La densité d'icônes sans étiquette |
| Chiffres monospacés, alignés | La couleur unique partagée entre décor et information |
| — | Les onglets en carrousel, qui détruisent la mémoire spatiale (§9.4) |

**Le critère de tri.** La critique la plus documentée de l'interface de *Cyberpunk 2077* est
qu'elle partage la même teinte entre les éléments fonctionnels et décoratifs, ce qui rend
l'information difficile à extraire. Or ce projet affiche exactement le genre de contenu qui ne
pardonne pas ça : tables de KPI hypergéométriques, ~950 cartes à parcourir et filtrer,
diagnostics de nœuds AST non résolus, listes de 40+8 cartes, formulaires d'import de deck.

D'où la règle qui gouverne tout le reste :

> **Un accent néon signifie toujours quelque chose.** Si une couleur vive apparaît sans porter
> d'information (état, domaine, seuil, action), c'est un bug de design, pas une décoration.

Le décor passe donc par la **forme** (chamfer, rails, crochets, hairlines) et la **typographie**,
jamais par la couleur. C'est ce qui permet d'avoir un thème très typé sans dégrader la lecture
d'une table de 15 KPI ni d'une grille de 950 cartes.

### Deux niveaux, un seul socle

- **Socle** (par défaut, partout) — tokens, typo, formes, densité. Aucune animation coûteuse,
  aucun effet sur le texte.
- **Couche FX** (§16, opt-in via `data-rb-fx="on"`) — scanlines, aberration chromatique, glitch
  au survol, animation de boot. **Interdite** sur toute zone contenant des données à lire :
  tables, formulaires, prose de règles, listes de résultats. Réservée aux écrans d'accueil, aux
  en-têtes de page, aux visuels de carte.

---

## 2. Tokens de couleur

Préfixe `--rb-` (Riftbound). Ces valeurs sont la source ; les variables Bootstrap (§7) sont
dérivées et ne doivent jamais recevoir une couleur littérale.

### 2.1 Surfaces et traits

| Token | Hex | Emploi |
|---|---|---|
| `--rb-void` | `#05060A` | Fond de page. Le seul noir. |
| `--rb-surface-1` | `#0C0F16` | Panneaux, cartes, barre de navigation, en-têtes de table |
| `--rb-surface-2` | `#141922` | Surface élevée : modale, popover, ligne survolée |
| `--rb-surface-3` | `#1D242F` | Champs de saisie, ligne sélectionnée, code inline |
| `--rb-line` | `#2A3440` | Hairline structurelle (séparateurs de table, bordures internes) |
| `--rb-line-strong` | `#5C7089` | Contour d'élément interactif (contraste 3,99:1 sur `void`) |

Quatre niveaux suffisent. Un cinquième amène systématiquement à empiler des panneaux dans des
panneaux — la mise à plat par hairline est préférable (§5.4).

### 2.2 Texte

| Token | Hex | Emploi | Contrainte |
|---|---|---|---|
| `--rb-text` | `#E6EDF3` | Corps, valeurs | — |
| `--rb-text-muted` | `#9AA9BA` | Libellés, unités, légendes | — |
| `--rb-text-dim` | `#6E7F92` | Texte désactivé, méta | **`void`/`surface-1` uniquement** (3,80:1 sur `surface-3` → échec AA) |

### 2.3 Accents fonctionnels

| Token | Hex | Sens | Sur fond plein, le texte est |
|---|---|---|---|
| `--rb-primary` | `#FCEE0A` | Action principale, focus, sélection | `--rb-void` (16,76:1) |
| `--rb-info` | `#22E7F5` | Lien, information, valeur calculée | `--rb-void` (13,33:1) |
| `--rb-success` | `#2BE08A` | Seuil atteint, validation, résolu | `--rb-void` (11,70:1) |
| `--rb-warning` | `#FF9A3C` | Seuil limite, hypothèse ouverte, « à vérifier » | `--rb-void` (9,59:1) |
| `--rb-danger` | `#C5003C` | Erreur, nœud non résolu, destruction | `--rb-text` (5,17:1) |
| `--rb-danger-text` | `#FF5C74` | **La même sémantique, en texte sur fond sombre** | — |
| `--rb-accent` | `#FF3D8B` | Rareté, mise en avant éditoriale (usage rare) | `--rb-void` (6,07:1) |

**Le piège du crimson.** `#C5003C` est la couleur signature, mais elle plafonne à **3,32:1** sur
`--rb-void` : illisible en texte, conforme uniquement en remplissage ou en trait. C'est pourquoi
il existe deux tokens pour un seul concept. Toute erreur écrite en `--rb-danger` est un bug
d'accessibilité — utiliser `--rb-danger-text`.

Ce dédoublement n'est pas propre au rouge : c'est la règle générale. Une couleur saturée sombre
sert de *fond*, sa version claire sert de *texte*. Ne jamais utiliser une couleur pour les deux
sans avoir vérifié le ratio.

### 2.4 Domaines Riftbound

Les six domaines ont une couleur canonique dans le jeu. Voici la version néon, recalée pour
atteindre AA sur fond sombre :

| Domaine | Couleur du jeu | Token | Hex néon | Contraste `/void` |
|---|---|---|---|---|
| Fury | `#D01B23` rouge | `--rb-domain-fury` | `#FF4D5E` | 6,24:1 |
| Calm | `#488C38` vert | `--rb-domain-calm` | `#3DE38C` | 12,12:1 |
| Mind | `#0F6FA6` bleu | `--rb-domain-mind` | `#4DA8FF` | 8,06:1 |
| Body | `#E87500` orange | `--rb-domain-body` | `#FF9A3C` | 9,59:1 |
| Order | `#CAAD16` jaune | `--rb-domain-order` | `#FCEE0A` | 16,76:1 |
| Chaos | `#643D8A` violet | `--rb-domain-chaos` | `#C77DFF` | 7,53:1 |

**Les hex de la colonne « Couleur du jeu » sont mesurés, pas supposés** : ce sont les valeurs
relevées au pixel sur les six icônes de domaine officielles (aplat uni, une seule teinte par
icône). Ils ne remplacent pas un référentiel de marque, mais ils ferment la première moitié de
l'hypothèse ouverte de §20 : on connaît désormais les teintes canoniques, et l'écart avec la
version néon est un choix de contraste documenté, plus une approximation.

**Les teintes canoniques ne remplacent pas la colonne néon**, et le calcul le dit sans ambiguïté.
Ratios mesurés sur `--rb-void` : Order 9,16 · Body 6,73 · Calm 4,90 · Fury 3,73 · Mind 3,71 ·
**Chaos 2,48**. Chaos passe sous le seuil de 3:1 des composants d'interface — un badge Chaos en
couleur canonique est invisible ; Fury et Mind franchissent 3:1 mais restent sous 4,5:1, donc
hors norme pour du texte. La palette canonique est une **référence documentaire**, pas une
palette d'écran.

Elle n'est pas non plus une palette d'impression prête à l'emploi : sur blanc, Order tombe à
2,21:1 et Body à 3,01:1. Toute sortie papier doit passer par le traitement achromatique de §15.5,
où c'est le symbole qui porte l'information.

**La collision Order / primary est structurelle**, pas un accident de palette : le jaune est à la
fois l'accent identitaire de *Cyberpunk 2077* et la couleur du domaine Order. Deux façons de la
résoudre, il faut en choisir une et s'y tenir :

- **Retenue ici** — le jaune reste l'action, et **un badge de domaine n'est jamais un aplat** :
  toujours contour + symbole. Aucun badge ne peut alors être confondu avec un bouton, quelle que
  soit sa couleur.
- Alternative — basculer `--rb-primary` sur le cyan et laisser le jaune aux domaines. Plus sûr,
  mais l'identité visuelle s'affaiblit nettement.

**Le symbole est obligatoire, la couleur est un renfort.** Un badge de domaine affiche le symbole
*et* la couleur, jamais la couleur seule. C'est ce qui rend l'interface utilisable en deutéranopie
(Fury/Calm/Body se confondent) et en impression noir et blanc — et c'est décisif dans une grille
de 950 cartes filtrable par domaine.

**Les six symboles existent maintenant comme assets**, vectorisés depuis les icônes officielles :
`public/icons/domains/{fury,calm,mind,body,order,chaos}.svg`, un tracé unique par domaine,
`viewBox 0 0 24 24`, `fill="currentColor"`, **aucune couleur dans les fichiers**. Le sprite
`rb-domains.svg` et le manifeste `domains.json` complètent le jeu. Voir §15.5 pour le composant
et `public/design/domains.html` pour l'épreuve (absente du dépôt, §19).
`Resources/Knowledge/SymbolDictionary.json` reste
l'autorité sur les symboles *de texte de règles* (§12.2) ; les symboles de domaine, eux, sont
désormais résolus.

**L'épreuve confirme le raisonnement plutôt qu'elle ne l'illustre.** Passés au filtre de
deutéranopie, Fury, Body et Order convergent vers un même jaune, et Chaos et Mind vers un même
bleu-violet — c'est exactement la collision à ΔE 1,2 relevée en §12.4. Les six badges restent
distinguables uniquement parce que le tourbillon, le croissant, le chevron et la couronne n'ont
rien en commun. C'est la démonstration que le symbole n'est pas un ornement : il est le seul
encodage qui survit.

### 2.5 Halo néon

`--rb-glow-primary`, `--rb-glow-info`, `--rb-glow-danger` : `box-shadow` diffuse de la teinte
correspondante à ~35 % d'opacité.

**Le halo signale l'état actif, pas l'importance.** Il apparaît au focus, au survol d'un élément
actionnable, et sur la ligne courante — jamais en permanence. Un halo statique sur dix éléments
à l'écran annule sa fonction et fatigue la lecture.

---

## 3. Contraste — table vérifiée

Ratios WCAG 2.1 calculés (pas estimés) sur les quatre surfaces. `AA` = 4,5:1 pour le texte
normal, 3:1 pour le texte large et les composants d'interface.

| Couleur | /void | /surface-1 | /surface-2 | /surface-3 |
|---|---|---|---|---|
| `text` `#E6EDF3` | 17,14 | 16,22 | 14,91 | 13,21 |
| `text-muted` `#9AA9BA` | 8,45 | 7,99 | 7,35 | 6,51 |
| `text-dim` `#6E7F92` | 4,93 | 4,67 | 4,29 | **3,80** |
| `primary` `#FCEE0A` | 16,76 | 15,86 | 14,58 | 12,91 |
| `info` `#22E7F5` | 13,33 | 12,61 | 11,59 | 10,27 |
| `success` `#2BE08A` | 11,70 | 11,07 | 10,18 | 9,02 |
| `warning` `#FF9A3C` | 9,59 | 9,07 | 8,34 | 7,39 |
| `danger` `#C5003C` | **3,32** | **3,14** | **2,89** | **2,56** |
| `danger-text` `#FF5C74` | 6,78 | 6,42 | 5,90 | 5,23 |
| `accent` `#FF3D8B` | 6,07 | 5,74 | 5,28 | **4,68** |
| `domain-fury` `#FF4D5E` | 6,24 | 5,91 | 5,43 | **4,81** |
| `line-strong` `#5C7089` | 3,99 | 3,78 | 3,48 | 3,07 |

Les valeurs en gras sont les seules limites du système. Elles se lisent comme trois règles :

1. `danger` ne porte jamais de texte.
2. `text-dim` ne descend pas sous `surface-1`.
3. `accent` et `domain-fury` restent au-dessus de 4,5:1 partout, mais avec peu de marge — les
   éviter en petit corps sur `surface-3`.

**Régénérer plutôt que corriger à la main** après toute modification de palette :

```bash
python3 tools/design/contrast.py    # imprime la table ci-dessus
```

---

## 4. Typographie

Trois familles, trois rôles disjoints. Toutes sous licence OFL, **à auto-héberger** — le projet
est local et non-commercial, une dépendance CDN casserait le fonctionnement hors ligne.

| Rôle | Police | Emploi |
|---|---|---|
| **Chrome** | **Rajdhani** 500/600/700 | Titres, libellés, boutons, onglets, en-têtes de table, badges, navigation |
| **Corps** | **Inter** 400/500 | Prose, texte de règles, descriptions, effets de carte, aide de formulaire |
| **Données** | **JetBrains Mono** 400/500 | Chiffres, probabilités, IDs de carte, numéros de règle, `ast_path`, JSON |

**Rajdhani est la police de l'UI de *Cyberpunk 2077*** — c'est elle qui porte l'identité. Elle est
condensée et à faible hauteur d'x : excellente en capitales espacées et en libellé court,
fatigante au-delà de deux lignes de prose. D'où la séparation stricte chrome / corps. Ne pas
étendre Rajdhani au texte de règles : c'est le contenu le plus long et le plus dense du produit.

**Orbitron** est la seconde police du jeu, réservée aux affichages diégétiques. Ici : titre de
l'application et écrans de chargement uniquement. Ses chiffres sont larges et peu lisibles en
tableau — jamais de données en Orbitron.

**JetBrains Mono en `font-variant-numeric: tabular-nums`** est non négociable sur toute colonne
numérique. Une colonne de probabilités dont les chiffres ne s'alignent pas ne se compare pas en
lecture verticale, et c'est précisément l'usage des sorties de `DeckAnalyse`.

### 4.1 Échelle

Base 16 px, ratio 1,25 pour le chrome, 1,2 pour le corps.

| Token | Taille | Interlignage | Emploi |
|---|---|---|---|
| `--rb-fs-display` | 2,75 rem | 1,05 | Titre d'écran (Rajdhani 700) |
| `--rb-fs-h1` | 2 rem | 1,15 | Titre de page |
| `--rb-fs-h2` | 1,5 rem | 1,2 | Sous-section |
| `--rb-fs-h3` | 1,125 rem | 1,3 | Titre de panneau |
| `--rb-fs-body` | 1 rem | 1,6 | Prose (Inter) |
| `--rb-fs-sm` | 0,875 rem | 1,5 | Table, formulaire, liste |
| `--rb-fs-label` | 0,75 rem | 1,2 | Libellé HUD, capitales, `letter-spacing: .12em` |
| `--rb-fs-stat` | 2,25 rem | 1 | Valeur de KPI (mono, tabular) |

### 4.2 Capitales et interlettrage

Les capitales espacées sont la signature typographique — et la source d'illisibilité la plus
rapide si on les laisse filer. Bornes :

- Capitales autorisées : libellés, boutons, onglets, en-têtes de colonne, badges, entrées de
  navigation. **Jamais** une phrase, jamais un nom de carte ou de deck (les noms propres perdent
  leur casse distinctive), jamais plus de 3 mots.
- `letter-spacing` : `.12em` pour `--rb-fs-label`, `.06em` pour les boutons et la navigation,
  `0` partout ailleurs. L'interlettrage positif sur du bas-de-casse en corps de texte est un
  anti-pattern.

---

## 5. Formes

### 5.1 Aucun arrondi

`--bs-border-radius*: 0` sur toute la famille. C'est le changement à plus fort rendement du
thème : à lui seul il retire 80 % du « Bootstrap par défaut » perçu, avant même la couleur.

**Une seule exception dans tout le système : le bouton radio garde son rond** (§13.6). La forme
y porte une information — choix exclusif contre choix multiple — qu'aucune couleur ne remplace.

### 5.2 Le chamfer (coin coupé)

L'angle coupé à 45° est la forme signature. Deux tailles seulement :

| Token | Valeur | Emploi |
|---|---|---|
| `--rb-cut-sm` | 8 px | Boutons, badges, champs, chips |
| `--rb-cut-md` | 14 px | Panneaux, cartes, modales, vignettes |

**Diagonale sur deux coins opposés, jamais quatre.** Quatre coins coupés produisent un octogone
qui lit comme un bouton d'arcade ; deux coins en diagonale (haut-gauche + bas-droite) produisent
une forme directionnelle, cohérente avec les lignes obliques de la référence.

**Le piège du `clip-path` : il découpe aussi la bordure.** Un `border: 1px` sur un élément
`clip-path` disparaît sur les segments coupés. La bordure doit donc être un *fond* :

```html
<div class="rb-frame">           <!-- fond = couleur du trait, padding 1px, clip-path -->
  <div class="rb-frame__body">   <!-- fond = surface, même clip-path -->
    …contenu…
  </div>
</div>
```

Le pseudo-élément avec `inset: 1px` est une alternative séduisante mais impose de gérer le
`z-index` de tous les enfants — le double conteneur est plus verbeux et n'a aucun cas limite.
Pour un élément à fond plein sans contour (bouton primaire), l'utilitaire mono-élément `.rb-cut`
suffit.

`clip-path` rogne aussi les `box-shadow` extérieurs : un élément chamfré ne peut pas porter de
halo. Le halo se pose sur un conteneur non découpé, ou se rend en `filter: drop-shadow()`.

**Le chamfer coûte.** Sur une grille de 60 vignettes, 60 `clip-path` sont acceptables ; sur une
table de 500 lignes, ne pas chamfrer les lignes. Les listes denses utilisent le rail (§5.3), pas
la forme.

### 5.3 Crochets d'angle et rails

Le second motif de la référence, plus discret et beaucoup plus réutilisable :

- **Crochets** (`.rb-brackets`) — quatre équerres de 12 px aux angles, en `--rb-line-strong`.
  Marque une zone active ou sélectionnée sans ajouter de boîte. Une seule bordure masquée aux
  quatre coins, aucun surcoût.
- **Rail** (`.rb-rail`) — barre verticale de 3 px en accent, collée au bord gauche d'un bloc.
  Porte le code couleur (domaine, sévérité, état) sans colorer ni le fond ni le texte. C'est le
  véhicule à privilégier pour toute information catégorielle en liste, et la seule marque d'état
  autorisée sur une ligne de données.
- **Titre HUD** (`.rb-hud-title`) — barre d'accent + libellé en capitales espacées + hairline
  filant jusqu'au bord droit. Remplace les `<h5>` de panneau ; structure sans encadrer.

### 5.4 Espacement et densité

Grille de 4 px. Pas d'échelle exotique : `4 8 12 16 24 32 48 64`.

**La densité est une propriété de l'archétype d'écran, pas du thème.** C'est la nuance qui fait
échouer la plupart des thèmes denses : ils serrent tout, y compris les formulaires, où le gain de
place se paie en erreurs de saisie.

| Archétype | Densité | Padding de référence |
|---|---|---|
| Liste / table | **serrée** | cellule `6px 12px` |
| Détail | moyenne | bloc `16px`, gouttière `24px` |
| Analyse (KPI) | moyenne | panneau `16px` |
| **Formulaire** | **aérée** | `24px` entre groupes de champs |
| Navigation | serrée | entrée de rail `8px 12px` |

En contrepartie de la densité des listes, **les gouttières entre panneaux ne descendent pas sous
16 px** : la densité se prend à l'intérieur des blocs, jamais entre eux.

---

## 6. Mouvement

| Token | Valeur | Emploi |
|---|---|---|
| `--rb-dur-fast` | 90 ms | Survol, focus, changement d'état |
| `--rb-dur-base` | 160 ms | Ouverture de panneau, onglet, offcanvas |
| `--rb-ease` | `cubic-bezier(.2, 0, 0, 1)` | Sortie franche, pas de rebond |
| `--rb-ease-step` | `steps(3, end)` | Effets glitch uniquement |

Aucun `ease-in-out` lent, aucun rebond, aucun `transform: scale()` au survol : le registre est
mécanique et instantané. La transition la plus utilisée du thème est un simple changement de
couleur de trait en 90 ms.

**`prefers-reduced-motion: reduce` neutralise intégralement la couche FX** et ramène toutes les
durées à 1 ms. Ce n'est pas une dégradation : le socle est conçu pour être complet sans animation.

---

## 7. Mapping Bootstrap 5.3

### 7.1 Un mode de couleur, pas une surcharge sauvage

Bootstrap 5.3 accepte des modes de couleur personnalisés. Le thème s'enregistre comme tel :

```html
<html lang="fr" data-bs-theme="neon-rift">
```

```css
[data-bs-theme="neon-rift"] { --bs-body-bg: var(--rb-void); /* … */ }
```

C'est la voie idiomatique en 5.3, et la seule qui compose correctement avec les composants JS
(dropdown, offcanvas, modal) sans `!important`. **Ne pas recompiler le SCSS** : tout ce dont ce
thème a besoin passe par les variables CSS natives. Une recompilation figerait les couleurs à la
compilation et ferait perdre le basculement de thème à chaud.

Ordre de chargement, strict :

```html
<link rel="stylesheet" href="…/bootstrap.min.css">
<link rel="stylesheet" href="/css/theme-neon-rift.css">
```

### 7.2 Variables globales à surcharger

| Variable Bootstrap | Valeur |
|---|---|
| `--bs-body-bg` / `--bs-body-color` | `--rb-void` / `--rb-text` |
| `--bs-body-font-family` | Inter |
| `--bs-emphasis-color` | `--rb-text` |
| `--bs-secondary-color` / `--bs-tertiary-color` | `--rb-text-muted` / `--rb-text-dim` |
| `--bs-secondary-bg` / `--bs-tertiary-bg` | `--rb-surface-2` / `--rb-surface-1` |
| `--bs-border-color` | `--rb-line` |
| `--bs-border-radius` *(et `-sm -lg -xl -xxl -pill`)* | `0` |
| `--bs-link-color` / `--bs-link-hover-color` | `--rb-info` / `--rb-primary` |
| `--bs-code-color` | `--rb-info` |
| `--bs-focus-ring-color` / `--bs-focus-ring-width` | halo primaire / `2px` |
| `--bs-primary-rgb`, `--bs-danger-rgb`, … | composantes RGB des tokens (§2.3) |

`--bs-*-rgb` alimente les utilitaires `.text-primary`, `.bg-danger`, `.border-info`. L'oublier
laisse ces utilitaires sur les couleurs d'origine — c'est le symptôme classique d'un thème
« à moitié appliqué ».

### 7.3 Les trois pièges de la surcharge Bootstrap

**1. `--bs-primary` ne restyle pas `.btn-primary`.** Les boutons lisent leurs propres variables
locales (`--bs-btn-bg`, `--bs-btn-hover-bg`, `--bs-btn-active-bg`, `--bs-btn-color`,
`--bs-btn-border-color`, `--bs-btn-disabled-*`). Chaque variante doit être redéfinie explicitement :

```css
[data-bs-theme="neon-rift"] .btn-primary {
  --bs-btn-color: var(--rb-void);
  --bs-btn-bg: var(--rb-primary);
  --bs-btn-hover-bg: #FFF75E;
  /* … */
}
```

Passer par `--bs-primary` seul donne un bouton resté bleu et une demi-heure de recherche.

**2. Les composants ont leurs propres préfixes.** `--bs-card-*`, `--bs-table-*`, `--bs-nav-*`,
`--bs-modal-*`, `--bs-dropdown-*`, `--bs-form-*`, `--bs-accordion-*`, `--bs-progress-*`,
`--bs-pagination-*`, `--bs-breadcrumb-*`, `--bs-list-group-*`. Surcharger `--bs-body-bg` ne suffit
jamais : une modale non traitée reste blanche sur un thème sombre. La checklist §18 les énumère.

**3. `.table-striped` est un anti-pattern ici.** Le zébrage superpose une couche translucide qui
casse les hairlines et brouille la coloration de ligne par état. Le thème l'annule au profit de
`--bs-table-hover-bg` et d'un rail gauche pour l'état.

---

## 8. Architecture d'écran

### 8.1 Six archétypes, pas davantage

Tout écran du produit relève de l'un de ces six modèles. Un écran qui n'entre dans aucun est le
signe qu'on invente une mise en page de plus — presque toujours à tort.

| # | Archétype | Objets concernés | Squelette |
|---|---|---|---|
| A | **Index / liste** | Jeux, éditions, decks, cartes | En-tête + filtres + table ou grille + pagination |
| B | **Détail** | Carte, deck, édition, jeu | En-tête d'objet + colonne principale + colonne latérale |
| C | **Analyse** | KPI de deck | Bandeau de `.rb-stat` + tables + graphes |
| D | **Formulaire** | Création/édition, import de deck | Une colonne 640 px + barre d'actions collante |
| E | **Recherche par besoin** | Cartes, par intention (§11) | Barre de requête + intention corrigeable + résultats expliqués |
| F | **Console / diagnostic** | Sorties de commande, nœuds non résolus | Liste de `.rb-diag` + filtres de sévérité |
| G | **Accueil** | Point d'entrée du jeu courant | Bandeau d'état + reprise + santé + accès directs (§8.4) |
| H | **Référence** | Règlement (2 332 règles) | Sommaire + lecture en gouttière + point de règle (§12.5-12.6) |

### 8.2 Le shell

```
┌──────────────────────────────────────────────────────────────┐
│ NAVBAR   marque · sélecteur de JEU · recherche · compte      │  56 px, surface-1
├────────────┬─────────────────────────────────────────────────┤
│            │ fil d'Ariane                                    │
│ RAIL       │ ─────────────────────────────────────────────── │
│ contextuel │ EN-TÊTE DE PAGE  titre · compteur · actions     │
│ au jeu     │ ─────────────────────────────────────────────── │
│            │                                                 │
│ Cartes     │ contenu de l'archétype                          │
│ Éditions   │                                                 │
│ Decks      │                                                 │
│ Diagnostics│                                                 │
└────────────┴─────────────────────────────────────────────────┘
   200 px                       max 1440 px
```

**Le sélecteur de jeu vit dans la navbar, pas dans le rail.** Le Core dispatche par
`Game::getSlug()` et le produit est explicitement multi-jeux : « la liste des decks » n'a aucun
sens hors d'un jeu. Si le contexte de jeu n'est pas visible en permanence, l'utilisateur finit
par importer un deck Riftbound dans un autre jeu. Le jeu courant est donc affiché en clair dans
la navbar, avec la couleur `--rb-primary` sur son nom.

**Le rail est contextuel au jeu courant.** Il change si le jeu change. Ses entrées sont les
sections du jeu, pas les sections de l'application.

**Largeur maximale du contenu : 1440 px.** Au-delà, une table de KPI devient illisible : l'œil ne
relie plus la première colonne à la dernière. Les grilles de cartes peuvent déborder cette limite
(elles se lisent par tuile, pas par ligne) — c'est la seule exception.

### 8.3 En-tête de page (`.rb-pagehead`)

Présent sur tous les archétypes, toujours au même endroit, toujours dans cet ordre :

1. **Fil d'Ariane** (§9.3) ;
2. **Titre** en `--rb-fs-h1`, Rajdhani 700, casse naturelle ;
3. **Compteur** collé au titre en `--rb-text-muted` mono — `Cartes 947`. Obligatoire sur tout
   archétype A : une liste sans total ne permet pas de savoir si un filtre est actif ;
4. **Métadonnées** en `.rb-label` (édition, date de dernière analyse, `schemaVersion`) ;
5. **Actions** alignées à droite : une seule action primaire, le reste en `.btn-secondary` ou
   dans un menu `⋯`.

**Une seule action primaire par écran.** Deux boutons jaunes côte à côte, c'est zéro action
primaire.

### 8.4 Écran d'accueil (archétype G)

Maquette de référence : **`home.html`**.

**Un accueil d'outil n'est pas une page d'atterrissage.** Personne n'est à convertir : la seule
personne qui ouvre cet écran est celle qui l'a construit, et elle l'ouvre pour reprendre un
travail. Tout pixel qui ne raccourcit pas le chemin vers ce travail est du gaspillage — et le
jumbotron est le gaspillage type.

**Ce qui ne va pas dans un jumbotron.** Il occupe 400 à 600 px pour porter un titre et un
bouton, c'est-à-dire une densité d'information proche de zéro sur le premier écran. Sur un site
public il achète de l'attention ; sur un outil, il devient un écran de démarrage qu'on saute
chaque jour au scroll. Le remplacer par « la même chose en plus petit » ne règle rien : le défaut
est la nature du contenu, pas sa taille.

**Le remplacement : `.rb-hero`, un bandeau qui porte de l'état.** Deux différences de fond avec
le jumbotron.

1. **Budget de hauteur ~260 px**, tenu par la discipline du contenu : un sur-titre, un titre,
   **une** phrase, deux à trois actions. Pas de `max-height` en CSS — il rognerait le texte sur
   un écran étroit au lieu de signaler le dépassement. Si la phrase déborde, c'est la phrase
   qu'il faut couper.
2. **Il gagne sa hauteur en portant l'état réel.** La phrase n'est pas une accroche mais un
   résumé calculé (« Corpus résolu à 100 %. Douze decks, dont trois sans analyse à jour »), et la
   `.rb-metricbar` collée dessous répond à « où en suis-je ? » avant tout clic : cartes,
   résolution AST, decks, analyses à jour, date du dernier calcul.

Le décor du bandeau vient de la **forme** — grille en fond masquée en diagonale, rail jaune à
gauche — conformément à §1. Aucun aplat de couleur, aucune illustration.

**Structure sous le bandeau**, dans cet ordre, parce qu'il suit la probabilité d'usage :

| Bloc | Contenu | Pourquoi à cette place |
|---|---|---|
| **Reprendre** | 4 derniers decks touchés, avec l'âge de leur analyse | C'est ce que cherche quelqu'un qui revient. Avant tout le reste. |
| **Santé du pipeline** | Corpus résolu, nœuds à vérifier, analyses périmées, `schemaVersion` | Un état qui se dégrade doit être vu sans le chercher |
| **Aller directement** | 4 tuiles `.rb-tile` : un verbe, une cible, rien d'autre | Raccourcis, pas navigation — le rail reste la navigation |

**Trois interdits sur cet écran**, chacun coûteux ici :

- **Pas de carrousel.** Il cache la moitié du contenu derrière une attente, et c'est exactement le
  reproche fait aux onglets défilants de la référence (§9.4).
- **Pas d'illustration décorative pleine largeur.** Elle repousse le travail sous la ligne de
  flottaison, ce qui est le défaut du jumbotron sous un autre nom.
- **Pas de texte de bienvenue ni de présentation du produit.** L'utilisateur connaît son propre
  outil ; chaque phrase de politesse est une ligne de moins pour l'état réel.

**Chaque chiffre affiché est cliquable vers sa source.** « 4 nœuds à vérifier » mène à la liste
filtrée, « 3 analyses périmées » à ces trois decks. Un compteur qui ne mène nulle part oblige à
retrouver soi-même ce qu'il désigne — et finit par être ignoré.

---

## 9. Navigation

### 9.1 Navbar

Échantillon : **`nav-table-kit.html` §01**. Base Bootstrap `.navbar`, surchargée par variables.

**Anatomie — quatre groupes, dans cet ordre, séparés par une hairline verticale** (`.rb-nav-sep`) :

| Groupe | Contenu | Rôle |
|---|---|---|
| Marque | `RIFTBOUND//AI` en Orbitron | Ancrage, retour à l'accueil |
| **Contexte** | Sélecteur de jeu (`.rb-gamepick`, menu déroulant) | Sans lui, « la liste des decks » est ambiguë (§8.2) |
| Navigation | 5 entrées maximum | Au-delà de 5, le rail latéral prend le relais |
| Outils | Recherche globale, menu de compte | Alignés à droite (`ms-auto`) |

Hauteur 56 px, fond `--rb-surface-1`, hairline basse `--rb-line-strong`, **jamais d'ombre** — la
hairline suffit, et une ombre portée réintroduit une profondeur que le thème n'utilise nulle part
ailleurs. Collante en haut (`sticky-top`) : c'est le seul repère de contexte, il ne défile pas.

**Ce qui n'a pas le droit d'y être** — la liste compte autant que la précédente :

| Élément | Pourquoi il n'y est pas |
|---|---|
| Actions de la page | Elles vivent dans `.rb-pagehead`, près de l'objet qu'elles modifient |
| Fil d'Ariane | Il appartient à la page, pas au shell |
| Filtres de liste | Un filtre hors de sa liste est un filtre qu'on oublie (§10.2) |
| Second niveau de navigation | C'est le rôle du rail ; une navbar à deux étages est un rail couché |

**Entrée active : trait bas 2 px + texte `--rb-primary`, jamais un aplat.** Un rectangle jaune
plein dans la navbar entre en concurrence directe avec l'action primaire de la page, qui est
jaune elle aussi et se trouve 60 px plus bas — la page perd alors sa hiérarchie.

**Pastille de notification (`.rb-nav-badge`) : un nombre, jamais un point nu.** « Il se passe
quelque chose » sans dire combien n'aide personne à décider s'il faut cliquer maintenant.

**Menu déroulant.** Filet supérieur 2 px `--rb-primary` pour rattacher visuellement le menu à son
déclencheur, `margin-top: 0` pour éviter le trou où le survol se perd. Entrées en Inter (ce sont
des noms, pas des libellés d'interface), hauteur minimale 32 px.

**Responsive.** Sous 992 px, la navigation part en **`offcanvas`, pas en accordéon** : l'accordéon
pousse le contenu vers le bas et fait sauter la page à chaque ouverture. Le sélecteur de jeu reste
visible dans l'en-tête de l'offcanvas — c'est la seule information qu'on ne peut pas perdre. Le
champ de recherche se replie en bouton-loupe qui ouvre un champ pleine largeur.

### 9.2 Rail latéral (`.rb-rail-nav`)

200 px, fond `--rb-surface-1`, entrées en Rajdhani 600 capitales `--rb-fs-sm`.

- **Actif** : rail gauche 3 px `--rb-primary` + texte `--rb-primary` + fond `--rb-surface-2`.
- **Survol** : fond `--rb-surface-2` seul.
- Sous 1200 px : réduit à 56 px, icônes seules, **avec `title` et `aria-label`** — une icône sans
  étiquette est exactement le défaut reproché à la map de la référence.
- Sous 768 px : remplacé par un `offcanvas` déclenché depuis la navbar.

Un compteur discret par entrée (`Cartes 947`, `Decks 12`) en `--rb-text-dim` mono aligné à
droite. Il évite un aller-retour pour savoir si une section est vide.

### 9.3 Fil d'Ariane

**Obligatoire dès le second niveau.** La hiérarchie du produit fait trois niveaux
(`Jeu → Édition → Carte`, `Jeu → Deck → Analyse`) et les noms d'édition ne sont pas
auto-descriptifs : sans fil d'Ariane, on ne sait pas d'où l'on vient.

Séparateur `/` en `--rb-line-strong`, jamais de chevron. Dernier segment non cliquable, en
`--rb-text`. Segments précédents en `--rb-text-muted`, `--rb-info` au survol.

**Le fil d'Ariane est le bouton retour.** Pas de bouton « ← Retour » maison en plus : il duplique
la fonction, et son comportement (retour navigateur ou remontée hiérarchique ?) est toujours
ambigu.

### 9.4 Onglets

Réservés aux **vues différentes d'un même objet** : `Deck → Liste / Analyse / Courbe / Synergies`,
`Carte → Aperçu / Texte de règles / AST / Métriques`. Jamais pour naviguer entre objets — ça,
c'est le rôle du rail.

**Le carrousel d'onglets est interdit.** C'est l'un des reproches les plus concrets faits à
l'interface de référence : quand les onglets défilent en boucle, la position d'un onglet change
selon d'où l'on vient, et la mémoire spatiale est détruite. Les onglets restent fixes ; s'ils ne
tiennent pas, c'est qu'il y en a trop.

L'onglet actif porte le nom de la vue **dans l'URL** — un onglet non adressable ne peut pas être
partagé ni rechargé.

### 9.5 Recherche globale

Champ dans la navbar, raccourci `/`. Elle cherche **les cartes du jeu courant, par nom et par
id** — c'est-à-dire le lookup exact. La recherche par fonctionnement est un écran à part
entière (§11), pas une variante de ce champ : mélanger les deux produit un composant qui ne fait
bien ni l'un ni l'autre.

---

## 10. Écrans de liste (archétype A)

Concerne : liste des jeux, des éditions, des decks, des cartes.

### 10.1 Table ou grille : le critère

| Forme | Quand | Objets |
|---|---|---|
| **Table** | L'objet se compare par ses attributs | Jeux, éditions, decks |
| **Grille de vignettes** | L'objet s'identifie par son image | Cartes (parcours) |
| **Bascule des deux** | L'objet a les deux usages | Cartes (parcours vs deckbuilding) |

Les cartes sont le seul objet à mériter la bascule (`.rb-viewswitch`, deux icônes dans l'en-tête
de page) : on parcourt un set en grille, mais on construit un deck en table (coût, domaine, type,
Might se comparent en colonne, pas en illustration). Le choix est mémorisé par utilisateur.

Les jeux et les éditions sont peu nombreux : une table suffit, une grille d'affiches serait du
décor.

### 10.2 Filtres

**Barre de filtres persistante en haut de la liste, jamais une modale.** Un filtre dans une modale
est un filtre qu'on oublie avoir posé.

- **Filtres actifs affichés en chips supprimables** (`.rb-filter-chip`, chamfer `sm`, croix
  intégrée) + un lien « Tout effacer » dès qu'il y en a deux. C'est ce qui empêche le bug le plus
  courant des listes filtrées : *une liste vide sans indication qu'un filtre l'a vidée*.
- **Filtre de domaine = les badges de §2.4 en mode bouton-bascule**, pas un `<select multiple>`.
  Six valeurs fermées, symbole + couleur déjà définis : le multi-select est un downgrade.
- **Filtre de coût / de Might = un groupe de boutons** `0 1 2 3 4 5 6+`, pas un slider. Les
  valeurs sont discrètes et peu nombreuses ; un slider ne permet pas de sélectionner `2 et 5`.
- **Filtre de mot-clé** = champ à autocomplétion sur les 25 mots-clés de la section 800, jamais
  une liste déroulante de 25 entrées.
- Le compteur de l'en-tête se met à jour : `Cartes 947` → `Cartes 38 sur 947`.

### 10.3 Recherche dans la liste

Champ dédié dans la barre de filtres, `debounce` 250 ms, **jamais de bouton « Rechercher »**.
Terme surligné dans les résultats via `<mark>` restylé (fond `--rb-primary` à 22 %, texte
inchangé — pas d'aplat jaune plein qui rendrait la ligne illisible).

### 10.4 Tri

En-tête de colonne cliquable, indicateur `▲`/`▼` en `--rb-primary`, **une seule colonne triée à
la fois**. Les colonnes numériques trient en décroissant au premier clic (on cherche le plus
grand). Le tri courant est dans l'URL.

### 10.5 Pagination

**Pagination classique, pas de défilement infini.** Un deckbuilder fait des allers-retours entre
la liste et une fiche : le défilement infini perd la position au retour, et rend impossible de
partager « page 4 ». Taille de page : 60 en grille (multiple de 6, 4, 3 et 2), 50 en table.

Le composant affiche toujours `N–M sur T`. Sans le total, on ne sait pas si on a tout vu.

### 10.6 Sélection multiple

Colonne de cases à cocher en première position, case d'en-tête pour « tout sélectionner **sur
cette page** » (le libeller ainsi ; le nombre sélectionné est affiché). Les actions groupées
apparaissent dans une **barre contextuelle collée en bas** (`.rb-bulkbar`) — jamais un bouton par
ligne, qui multiplie les cibles et alourdit chaque ligne pour un usage rare.

### 10.7 États vides — trois cas, trois écrans

Les confondre est la première cause d'utilisateur bloqué. Le composant `.rb-empty` prend un
variant :

| Cas | Message | Action proposée |
|---|---|---|
| **Rien n'existe encore** | « Aucun deck pour Riftbound » | Bouton primaire de création / d'import |
| **Le filtre ne renvoie rien** | « Aucune carte ne correspond » + **rappel des filtres actifs** | « Effacer les filtres » |
| **Échec de chargement** | « Impossible de charger la liste » + message technique repliable | « Réessayer » |

Un écran vide générique pour les trois est un bug fonctionnel, pas une imperfection graphique.

---

## 11. Écran de recherche par besoin (archétype E)

Écran spécifique décrit par `claude/recherche-de-cartes-par-fonctionnement.md`. Sa contrainte de
design vient directement de ses principes d'architecture — elle n'est pas négociable côté UI.

### 11.1 La requête et l'intention

L'utilisateur écrit un besoin en clair (« on détruit mes Gears, comment les remplacer ? »). Le
routeur déterministe en déduit une intention (`replace`, `answer`, `draw`, `ramp`…).

> « Le routeur propose, il ne décide pas. L'intention détectée est affichée et corrigeable. »

Traduction en interface, obligatoire :

- L'intention détectée s'affiche **sous le champ, en chip `--rb-info`**, avec son sujet
  (`replace` · `gear`) — pas dans un coin, pas au survol.
- Elle est **corrigeable en un clic** : la chip ouvre la liste fermée des intentions. Le piège
  documenté (« on détruit **mes** gears » → `replace`, pas `answer`) rend cette correction
  fréquente, donc primaire.
- Changer l'intention relance la recherche immédiatement, sans revalider le texte.

### 11.2 Les résultats sont expliqués

> « Tout est explicable. Chaque résultat porte son `ast_path` et ses raisons. »

Ligne de résultat (`.rb-hit`) :

```
[rail de score] Nom de la carte          [domaines]  [cadence]  score 8.4
                raisons : removal · définitif · coût 2
                abilities[1].effect[0]                        ← mono, --rb-text-muted
```

- **Le score n'est pas la seule information affichée.** Un score nu sans raisons est une boîte
  noire — exactement ce que `PROJECT_GUIDELINES.md §2.1` interdit au moteur ; l'interface ne doit
  pas le réintroduire.
- La **cadence** (`one_shot` / `repeatable` / `recurring` / `static`) est une puce à part : c'est
  elle qui explique qu'une pioche de 1 par tour batte une pioche de 2 ponctuelle. Sans elle, le
  classement paraît faux.
- L'`ast_path` est en mono `--rb-text-muted`, cliquable vers l'onglet AST de la fiche.

### 11.3 Rien n'est écarté silencieusement

> « Prédicat non évaluable → `null`, résultat marqué “à vérifier”. `effectId` hors vocabulaire →
> famille `unknown`, classé en bas. Un faux positif visible vaut mieux qu'un faux négatif
> invisible. »

- **« À vérifier »** est un badge `--rb-warning` sur la ligne, avec la raison (« condition
  `attacked_this_turn` non décidable hors partie »). Ces résultats restent dans la liste, à leur
  rang — les reléguer en bas les rendrait invisibles, ce qui est précisément le faux négatif
  qu'on refuse.
- Les résultats `unknown` forment une **section repliée en fin de liste**, avec son compteur
  visible : `12 résultats de famille inconnue`. Repliée, pas masquée — le compteur est toujours
  affiché, replié ou non.
- Si une troncature a lieu (top-N), **elle est écrite** : `50 premiers sur 214`. Une liste
  tronquée sans le dire se lit comme une liste exhaustive.

---

## 12. Écrans de détail (archétype B)

### 12.1 Fiche de carte

Deux colonnes : illustration à gauche (largeur fixe 320 px), contenu à droite. Ordre du contenu :
**du jeu vers la technique**, jamais l'inverse — un joueur cherche le texte de règles, pas
l'AST.

1. Nom (Rajdhani 700, casse naturelle), catégorie, coût, badges de domaine ;
2. **Texte de règles** rendu (§12.2) ;
3. Mots-clés en puces `.rb-keyword` cliquables vers la règle 8xx ;
4. Texte d'ambiance en Inter italique `--rb-text-dim` ;
5. Onglets : `Métriques` (CardKnowledge) · `AST` (JSON) · `Cartes liées` (synergies) ;
6. Pied : `cardId`, `schemaVersion`, `computedFromRulesTextHash` en mono `--rb-text-dim`.

Le bloc AST est en `<pre>` mono, replié par défaut, avec un bouton « Copier ». C'est un outil de
mise au point du pipeline, pas le contenu principal de la page.

### 12.2 Rendu du texte de règles

Le composant le plus délicat du produit, parce qu'il mélange prose et symboles :

- Les **symboles** viennent de `SymbolDictionary.json` en **SVG inline**, dimensionnés à `1em` et
  alignés sur la hauteur d'x. *Les six symboles de domaine sont déjà livrés sous cette forme —
  classe `.rb-sym`, voir §15.5 ; le reste du dictionnaire suit la même règle.* Jamais d'emoji (rendu dépendant du système), jamais d'image à
  taille fixe en px (ne suit pas le zoom). Le SVG inline hérite de `currentColor`, ce qu'aucune
  autre solution ne fait sans contournement.
- Les **mots-clés** reconnus sont soulignés en pointillé `--rb-line-strong` et ouvrent la règle
  correspondante. Ils ne sont **pas colorés** : dix mots-clés colorés dans un paragraphe le
  rendent illisible.
- Les **capacités** sont séparées par un espacement, pas par une bordure. Le déclencheur
  (`Deathknell —`) est en Rajdhani 600, l'effet en Inter.
- Un fragment non résolu par le pipeline s'affiche **tel quel**, marqué d'un liseré
  `--rb-warning` et d'une infobulle « non résolu ». Ne jamais le masquer : c'est le signal qui
  fait avancer le parseur.

### 12.3 Fiche de deck

Maquette de référence : **`deck.html`**. L'architecture reprend celle de
[Piltover Archive](https://piltoverarchive.com/decks/) — c'est la référence du domaine et les
joueurs l'ont déjà en tête — avec quatre écarts assumés, listés en fin de section.

#### Squelette

```
EN-TÊTE DE DECK   nom · domaines · Legend · légalité (checklist) · actions
┌──────────────────────────────────────┬───────────────────────────┐
│ COMPOSITION                          │ ANALYSE (COLLANTE)        │
│   bascule Grille · Liste · Texte     │   2 KPI de tête           │
│   1. Legend            1/1   103.1   │   Courbe de coût          │
│   2. Champion          1/1   103.2.a │   Équilibre de domaine    │
│   3. Battlefields      3/3   485.4.a │   Main d'ouverture        │
│   4. Rune deck       12/12   103.3.a │   Santé (épuisement…)     │
│   5. Main deck        ≥ 40   103.2   │   Petits multiples        │
│   6. Sideboard        8/—    §20     │                           │
└──────────────────────────────────────┴───────────────────────────┘
ONGLETS   Analyse complète · Synergies · Parties · Versions
```

Les numéros ci-dessus ont été **relus dans `RiftboundCoreRules_en_EN.md`** (2026-08-03) et
remplacent les `r.173 / r.169 / r.160 / r.101.2` de la rédaction initiale, qui ne
correspondaient à aucune règle du document. Trois écarts comptent plus que le renumérotage :

- **Le Chosen Champion est un groupe à part entière** (`103.2.a`) et il est **compté dans les
  40** (`103.2` : « A Main Deck of at least 40 cards: A Chosen Champion Unit, as well as… »).
  Le corpus le range dans sa propre section — 39 + 1 — donc n'afficher que `main` montrerait
  39/40 et déclarerait illégal chaque deck préconstruit du jeu.
- **Le main deck est un plancher**, « at least 40 », pas une taille exacte : le compteur s'écrit
  `≥ 40` et un deck de 42 cartes est légal.
- **Le nombre de Battlefields vient du mode de jeu** (`103.4.a`), pas de la construction. Les
  trois viennent de `485.4.a`, la règle du Duel — le seul mode que ce projet couvre.

#### L'ordre des groupes n'est pas graphique

Legend → Battlefields → Rune deck → Main → Sideboard est **l'ordre de mise en place d'une
partie** (rule 110, *Setup Process*). Il se justifie donc par les règles, pas par le goût — et
c'est l'ordre dans lequel un joueur pense son deck quand il le sort de sa boîte. Chaque en-tête
de groupe porte son compteur `n / max` et le numéro de règle qui fixe ce maximum.

**Le Legend a un traitement distinct** (`.rb-legend-card`, rail `--rb-primary`) : c'est la 41ᵉ
carte, et surtout le **prior d'archétype** de §6. La reléguer en ligne de liste ferait perdre
l'information la plus structurante du deck. La distribution d'archétypes qu'elle induit est
affichée à côté, marquée comme non calibrée (§20).

**Le rune deck est un groupe à part entière.** Piltover Archive l'affiche comme un attribut du
Legend (« 6× Calm, 6× Mind ») ; ici c'est un deck de 12 cartes qui a sa propre population
hypergéométrique dans `DeckAnalyse` — il mérite le même rang que le main deck.

#### Trois vues de la liste

| Vue | Quand | Détail |
|---|---|---|
| **Grille** | Parcourir, reconnaître à l'illustration | `.rb-cardgrid`, quantité en pastille d'angle |
| **Liste** *(défaut)* | Vérifier une composition, comparer les coûts | `.rb-cardline` — quantité, coût, nom, domaines, mots-clés |
| **Texte** | Copier, partager, réimporter | `.rb-decktext` — **exactement le format `Resources/Decks/*.txt`** |

La vue Texte n'est pas un gadget : c'est le format d'import du projet, donc le seul export qui
revient sans perte. Elle remplace le bouton « Code » de la référence.

#### La colonne d'analyse est collante — c'est l'écart principal

Piltover Archive place *Stats / Hands / Collection* en **onglets sous la liste**. Conséquence :
on ne peut pas regarder un KPI et la carte qui le cause en même temps, alors que c'est
exactement le va-et-vient que fait quelqu'un qui règle une courbe.

Ici l'analyse occupe une colonne de 380 px collée en haut (`.rb-deck-aside`), et le contenu long
(les 15 KPI, les synergies) descend dans les onglets. Corollaire recommandé : **survoler une
carte éclaire sa contribution** dans la courbe et l'équilibre de domaine, le reste s'atténuant
(`.is-dimmed`). Coût de mise en œuvre nul, et c'est ce qui relie la composition à l'analyse.

Sous 1200 px la colonne repasse sous la liste — la collance n'a plus de sens sur une colonne
unique.

#### La légalité est une checklist ancrée sur des numéros de règle

La référence affiche un badge « Illegal » et une carte marquée « BANNED ». C'est un statut sans
sa cause : il faut deviner quelle contrainte est violée. `.rb-legality` liste chaque contrainte
avec son état et **le numéro de règle exact** :

```
✓ Main deck 41 (≥ 40)                            103.2
✓ Rune deck 12 / 12                              103.3.a
✕ Battlefield « The Arena's Greatest » banni     103.2.e
✕ « Gust » hors identité de domaine (Fury/Order) 103.1.b
! Sideboard 8 — aucune règle trouvée             §20 — à confirmer
✓ Contrainte Unique respectée                    825
```

C'est l'application directe du principe §2.3 de `PROJECT_GUIDELINES.md` : une contrainte sans
numéro de règle est une hypothèse, et doit s'afficher comme telle — d'où la ligne `!` sur le
sideboard, dont le règlement ne parle **nulle part** (zéro occurrence, vérifié deux fois).

**L'identité de domaine est la contrainte structurante, et elle manquait à cette liste.**
`103.1.b` : toute carte du deck doit respecter la Domain Identity dictée par le Champion Legend
— une carte multi-domaine n'est permise que dans une identité qui contient **tous** ses domaines
(`103.1.b.4`), et la règle est rappelée séparément pour le rune deck (`103.3.a.1`) et les
battlefields (`103.4.b`). Mesuré sur le corpus : les Legends portent deux domaines, donc poser
un Legend rend **inéligibles les deux tiers des cartes** (403 sur 1181 pour `fury + order`).
Ce n'est donc pas seulement une ligne de checklist, c'est le filtre par défaut du catalogue de
construction.

Deux autres contraintes du règlement, longtemps absentes de toute vérification, sont désormais
dans la checklist : `103.4.c` (pas deux battlefields de même nom) et `825` (**Unique**, qui est
littéralement une *Deck Constraint Permission*). La seconde repère le mot-clé sur sa forme
**entre crochets** — `[Unique]`, la façon dont le corpus écrit tous ses mots-clés — parce que
l'index faisant autorité (`KeywordDictionary.json`, artefacts CardAst) n'est pas en base et que
l'y lire obligerait une vérification d'écran à ouvrir 1181 fichiers.

**Une ligne en échec nomme ses coupables.** Chaque contrainte qui peut désigner des cartes porte
leurs identifiants, ce qui rend son libellé cliquable jusqu'à la ligne fautive du panneau Deck ;
une contrainte de taille, elle, n'accuse personne en particulier et reste du texte — un bouton
sans destination est pire qu'une absence de bouton.

#### Onglets secondaires

`Analyse complète` · `Synergies` · `Parties` · `Versions`, avec leur compteur.

Adaptés de `Guide / Matchups / Matches / Versions` : **Guide** disparaît (pas de contenu
éditorial dans un outil mono-utilisateur) et **Matchups** aussi — il suppose un méta connu, qui
est une hypothèse ouverte tant qu'aucune partie n'a tourné (§20). À la place, **Synergies**
expose le graphe `CardKnowledge` (§5.2) et **Parties** les snapshots rejouables (§9).

#### Ce qui est retiré

Auteur, abonnés, commentaires, partage social. Le produit est local et mono-utilisateur : ces
blocs occuperaient de la place sans porter d'information. Le même espace sert à l'état
d'analyse (`à jour` / `périmée`), au `schemaVersion` et à la date du dernier calcul — c'est
ce qui dit si les chiffres affichés sont encore vrais.

### 12.4 Graphes

Trois graphes vivent sur cette page, et leur forme est contrainte par une vérification, pas par
un goût.

**La palette de domaines échoue au test toutes-paires.** Passée au validateur de palette
catégorielle sur `--rb-surface-1` :

| Vérification | Résultat |
|---|---|
| Séparation CVD, paires **adjacentes** | ✅ pire cas `Calm ↔ Fury` ΔE 12,4 (deutan) |
| Séparation CVD, **toutes paires** | ❌ **`Chaos #C77DFF` ↔ `Mind #4DA8FF` : ΔE 1,2 (deutan)** |
| Contraste sur la surface | ✅ les 6 ≥ 3:1 |

ΔE 1,2 signifie *indiscernables* en deutéranopie. Les couleurs de domaine étant imposées par le
jeu, on ne peut pas les re-choisir : c'est donc la **forme des graphes** qui doit s'adapter.

| Graphe | Forme retenue | Pourquoi |
|---|---|---|
| **Courbe de coût** | Colonnes, **une série, une teinte** (`--rb-info`), pic étiqueté seul | Le travail du lecteur est une magnitude, pas une identité → séquentiel |
| **Ventilation par domaine** | **Petits multiples** (une mini-courbe par domaine, étiquetée) | Supprime l'identification par la couleur : chaque facette porte son nom |
| **Équilibre de domaine** | Barre empilée **horizontale**, ordre fixe, **étiquette + symbole dans le segment**, écart de 2 px | Part-à-tout ; l'étiquette directe est un encodage secondaire obligatoire ici |
| **Main d'ouverture, épuisement** | `.rb-meter` + valeur | Un ratio contre une borne n'est pas un graphe |

**Une courbe empilée par domaine est donc écartée**, alors que c'est le réflexe du genre : elle
force à comparer des segments non adjacents, donc à identifier les domaines par la couleur
seule. **Aucun camembert ni donut**, pour la même raison et parce que comparer des angles est
moins précis que comparer des longueurs alignées.

Règles de marque appliquées : marques fines, grille en **hairlines solides** (jamais pointillées,
qui se lisent comme un seuil), écart de 2 px entre segments **plutôt qu'une bordure**, étiquetage
direct **sélectif** — le pic, pas un nombre sur chaque barre.

**Deux écarts assumés au réglage habituel :**

1. **Extrémités de barre carrées** au lieu de 4 px arrondis — imposé par la règle « aucun
   arrondi » du thème (§5.1), qui prime ici car elle est visible sur toute l'interface.
2. **Chiffres monospacés sur les valeurs de tuile**, là où l'usage recommande des chiffres
   proportionnels aux grandes tailles. Le monospace est l'identité « console » du thème (§4) ;
   en revanche `tabular-nums` est bien désactivé hors colonne — il ne sert que là où les
   chiffres s'alignent verticalement (tables, axes).

### 12.5 Navigateur de règlement (archétype H)

Maquette de référence : **`rules.html`**, vue A.

**Le règlement est mesuré, pas supposé.** Les décisions ci-dessous découlent de chiffres
relevés sur `RiftboundCoreRules_en_EN.md` :

| Mesure | Valeur | Conséquence de design |
|---|---|---|
| Règles numérotées | **2 332** | Jamais une page unique. L'unité de page est la **section** (45) |
| Profondeur | 1 à 5 (max `135.2.b.5.a`) | Indentation **plafonnée à 4 crans** (§ ci-dessous) |
| Répartition | 360 / 797 / 759 / 365 / 51 | Les niveaux 4-5 pèsent 18 % — ils ne doivent pas dicter la largeur |
| **Longueur médiane** | **105 caractères** | Une règle est **une phrase**, pas un paragraphe → §12.6 |
| p90 / max | 279 / 1 807 caractères | La queue est longue : le bloc doit encaisser 1 800 caractères sans casser |
| Renvois `See rule NNN` | **198** | Auto-liables mécaniquement, dans les deux sens |
| Blocs `_Example:_` | **231** | Type de contenu distinct, sorti du flux |
| Termes en gras | 4 107 occurrences, **891 uniques** | Le glossaire — mais voir le piège de coloration |

#### Mise en page

Trois colonnes : **sommaire** collant (les 45 sections groupées par les 4 parties 000/100/300/700)
· **texte** · **mini-plan** de la section courante. Sous 1400 px le mini-plan disparaît, sous
992 px le sommaire passe au-dessus.

#### Le numéro vit dans une gouttière

C'est la décision qui change le plus la lisibilité. Dans le document source le numéro est en
ligne (`103.2.b. Your Main Deck can…`) : rendu tel quel, **chaque phrase commence par un
numéro** et la lecture se hache sur 2 332 entrées.

Le numéro passe donc dans une colonne de gouttière de 84 px, aligné à droite, en JetBrains Mono
`--rb-text-dim`. Il devient une échelle qu'on balaie, et il est **l'ancre permanente** : c'est
un `<a href="#r-103-2-b">`, il passe en `--rb-primary` au survol, et un `#` discret apparaît en
fin de règle pour copier le lien. `scroll-margin-top: 88px` sur chaque règle, sans quoi l'arrivée
par ancre place la règle sous la navbar collante.

**Indentation plafonnée à 4 crans** (12 / 24 / 32 / 32 px) alors que la profondeur va à 5. Le
numéro complet porte déjà toute la hiérarchie ; l'indentation n'a qu'à la suggérer, et cinq
crans mangeraient la largeur de lecture pour 51 règles.

#### Deux enrichissements automatiques, un piège

- **Renvois.** Les 198 occurrences de `_See_ **_rule NNN. Titre_**` sont un motif régulier :
  elles deviennent des liens (`.rb-rule__xref`, `--rb-info` souligné). Détection mécanique,
  aucune saisie manuelle.
- **Termes définis.** Les 891 termes en gras uniques sont le glossaire. Chacun lie vers sa règle
  de définition — **quand elle est connue** ; sinon le terme reste en gras simple, jamais un lien
  mort.
- **Le piège : ne pas colorer les gras.** 4 107 occurrences dans le document. Les colorer ou les
  souligner en plein transformerait le texte en champ de mines — c'est la même règle qu'en §12.2
  pour le texte de carte. Soulignement **pointillé** discret, couleur seulement au survol.

#### Exemples

Les 231 blocs `_Example:_` sortent du flux dans un `.rb-example` (rail `--rb-info`, fond
`surface-1`, corps `--rb-fs-sm`). Laissés dans la phrase, ils doublent la longueur perçue de la
règle qu'ils illustrent — or c'est la règle qu'on vient chercher, l'exemple ne sert qu'en cas de
doute.

#### Recherche à double mode

Le `CLAUDE.md` du plugin décrit déjà les deux accès : *numéro connu* → saut direct ; *sujet* →
index. L'interface doit refléter les deux dans **un seul champ**, en détectant la forme de la
saisie : une entrée qui matche `^\d{3}(\.[0-9a-z]+)*$` propose immédiatement le saut
(`.rb-rulesearch__hint`), toute autre entrée lance la recherche plein texte. Deux champs séparés
obligeraient à choisir avant de savoir.

#### Le texte reste en anglais

Le règlement fait autorité et le projet s'y ancre **par numéro exact** (principe §2.3 de
`PROJECT_GUIDELINES.md`). Une traduction maison divergerait en silence à la première mise à jour
du document, et rendrait les numéros non vérifiables. Le texte porte donc `lang="en"` et n'est
jamais paraphrasé ; le chrome — sommaire, « Voir aussi », libellés, notes — est en français.

### 12.6 Point de règle

Maquette de référence : **`rules.html`**, vue B.

**Une règle isolée ne veut rien dire.** La médiane à 105 caractères le rend évident :
*« Your Main Deck can include up to 3 copies of the same named card »* ne se comprend qu'en
sachant que `103.2` dit *« A Main Deck of at least 40 cards »*. Afficher `103.2.b` seule sur une
page serait à la fois vide et faux.

#### Un composant, deux conteneurs

`.rb-ruleview` sert **à l'identique** en page (`/rules/103.2.b`, arrivée par URL) et en panneau
latéral (`offcanvas` 480 px, ouvert depuis un contexte de travail). Deux rendus séparés
divergeraient ; c'est le même composant qui change de boîte.

**Le panneau est le mode par défaut depuis la fiche de deck** : on ne quitte pas le deck pour
lire pourquoi il est illégal. C'est la règle qui vient à l'écran de travail, pas l'inverse.

#### Contenu, dans cet ordre

| # | Bloc | Rôle |
|---|---|---|
| 1 | **Chemin de règle** (`.rb-rulepath`) | `100 / 101 Deck Construction / 103 / 103.2 / 103.2.b`, chaque segment cliquable |
| 2 | **Titre court en français** | « Copies par nom » — un repère, pas une traduction de la règle |
| 3 | **Contexte** : les parents, en `--rb-text-muted` | Sans eux la règle n'a pas de sens |
| 4 | **La règle**, `.rb-rule--focus` | Rail `--rb-primary`, fond `surface-2` |
| 5 | **Précisions** : les enfants, avec leurs exemples | Les exceptions vivent là (`103.2.b.1` inclut le Chosen Champion) |
| 6 | **Voir aussi** | Règles citées **et rétroliens** |
| 7 | **Appliquée dans le produit** | La boucle inverse |
| 8 | **Navigation frères** | `← 103.2.a` · `103.2.c →` — lire la contrainte voisine sans repasser par l'index |

#### Les deux blocs qui font la différence

**Les rétroliens.** Les 198 renvois étant détectables mécaniquement, on connaît non seulement
les règles que celle-ci cite, mais **celles qui la citent**. C'est l'information qu'aucun PDF de
règlement ne donne, et elle répond à la question réelle : « qu'est-ce qui dépend de cette
contrainte ? ». Les rétroliens sont marqués comme tels (`cite cette règle —`), jamais mélangés
aux renvois sortants.

**« Appliquée dans le produit ».** Depuis la règle, voir ce qu'elle contraint dans le code :
`103.2.b` → `DeckLegalityChecker::copiesPerName()`, `Kpi\UsageBound`, `DeckImport\ListParser`.
Chaque entrée porte une pastille d'état (vert si le contrôle passe, rouge s'il échoue sur l'objet
courant). Sans ce bloc, le règlement reste un document mort posé à côté de l'application ; avec
lui, il devient la table des matières de ses propres contraintes — ce qui est exactement
l'ambition du principe « chaque hypothèse adossée à un numéro de règle exact ».

#### La puce d'index (`.rb-ruleref`)

Le point d'entrée, réutilisé partout : checklist de légalité (§12.3), infobulle de mot-clé
(§15.6), diagnostics, message de validation d'import. Format `§ 103.2.b` en mono, contour
`--rb-line-strong`, `--rb-info` au survol. Elle prend la couleur de la sévérité quand elle
accompagne un échec (`--rb-danger-text`) ou une hypothèse ouverte (`--rb-warning`, cas du
sideboard).

**Une puce d'index mène toujours quelque part.** Si le projet cite un numéro qui n'existe pas
dans le document — par exemple une contrainte supposée comme le sideboard 8/10 — la puce affiche
`§20` (l'hypothèse ouverte) et non un faux numéro de règle. Inventer un numéro plausible est
exactement ce que §2.3 interdit.

### 12.7 Analyse de deck — les 27 KPI

Maquette de référence : **`kpi.html`**. Source : `document/deck-analyse/KPI_INDEX.md`.

#### Page ou tiroir ? Les deux, avec des rôles disjoints

C'est la question à trancher avant tout le reste, et la réponse n'est pas « l'un ou l'autre » :
**27 KPI dans un tiroir de 560 px sont illisibles**, et une page qu'il faut ouvrir pour vérifier
une seule probabilité fait perdre le contexte du deck. Trois niveaux, chacun avec un périmètre
strict :

| Niveau | Contenu | Ouvert depuis |
|---|---|---|
| **Colonne collante** de la fiche de deck (§12.3) | 4 à 6 KPI de tête | Toujours visible |
| **Tiroir** (`offcanvas` 560 px) | **UN** KPI, complet | N'importe où : colonne, page, carte |
| **Page** `/decks/{id}/analyse` | Les 27, groupés par famille | Onglet « Analyse complète » |

**Le tiroir n'est pas « voir toutes les analyses ».** C'est le pendant exact du point de règle
(§12.6) : même composant, deux conteneurs, un objet à la fois. Confondre les deux produit un
tiroir surchargé qu'on ne lit pas et une page qu'on n'ouvre jamais.

#### Le groupement est celui du code, pas un thème

> « Le découpage suit la population tirée, pas le thème : c'est cette frontière-là qui rend
> visible une couture entre deux KPI qui échantillonnent la même chose. »

Les 7 familles de l'interface sont donc exactement celles du code, et **chacune affiche sa
population sous son nom** — dans le rail comme dans les titres de section :

| Famille | Population | KPI |
|---|---|---|
| Pioche | main deck seul | 8 |
| Ressources | main deck × rune deck | 7 |
| Auto-fourniture | ce que le deck s'apporte | 2 |
| Combo | main deck, par groupes | 1 |
| Plateau | unités et battlefields | 6 |
| Permissions | aucune pile tirée | 3 |
| Borne d'usage | ni l'une ni l'autre | — |

Regrouper par « consistance / vitesse / pression » serait plus vendeur et **effacerait exactement
ce que le découpage sert à voir**. C'est le même principe qu'en §12.3 pour l'ordre des groupes de
cartes : la structure de l'interface est celle du modèle, pas une mise en scène par-dessus.

#### Le KPI 12 devient du chrome, pas une ligne parmi 27

> « Le KPI 12 est le méta-KPI. Il dit jusqu'à quel tour les 26 autres disent vrai : au-delà de
> `validThroughTurn`, la pile est épuisée et toute probabilité de pioche devient une fiction. »

Un KPI qui borne la validité de tous les autres ne peut pas être une carte parmi les autres.
Trois traitements, à appliquer partout où une série par tour s'affiche :

1. **Bandeau d'horizon** (`.rb-horizon`) en tête de page et de tiroir — « ces chiffres disent
   vrai jusqu'au tour 14 », avec le lien vers le KPI 12.
2. **Les colonnes au-delà de l'horizon sont hachurées, jamais masquées.** Masquer serait mentir
   par omission sur ce que le calcul continue de produire ; hachurer dit « ceci sature à 1,0 par
   épuisement de la pile, pas par le deck ». Même traitement sur les sparklines
   (`.rb-spark__beyond` + tracé atténué).
3. **La carte du KPI 12 est épinglée en tête de sa famille** (`.rb-kpi--meta`, rail
   `--rb-warning`) — elle reste dans « Pioche », parce que c'est sa population, mais elle se
   distingue.

C'est la traduction directe de `clampDrawn()` documenté dans `DECK_ANALYSE.md` : « passé
l'épuisement, les probabilités saturent silencieusement à 1,0 ». L'interface doit rendre ce
silence bruyant.

#### Aucune valeur n'est colorée

> « Aucun KPI ne porte de seuil ni de couleur. […] Colorer sans seuil reviendrait à inventer le
> seuil. »

Cette règle vient du modèle, pas du design — elle confirme §15.3 et la ferme. Conséquences :

- Les seules couleurs de la page sont **l'orange de l'horizon** (le KPI 12 *est* une borne, pas
  une appréciation) et **le cyan des séries** (une teinte, une série).
- **Une exception, encadrée** : `consistencyThreshold` est une hypothèse d'appelant. Un KPI qui
  en dépend peut être coloré **à condition que le seuil soit affiché à côté** (`.rb-param--live`)
  et que la couleur dise seulement « au-dessus / en dessous du seuil *que vous avez fixé* ».
- Le jour où un corpus fixera des seuils métier, la coloration s'ajoutera **avec son seuil
  visible** — jamais en dur dans le CSS.

#### Les hypothèses d'appelant sont visibles et modifiables

`getParameters()` existe déjà côté modèle. Le bandeau `.rb-params` affiche les hypothèses
effectives du calcul (`onThePlay`, `consistencyThreshold`, `extraDrawsByTurn`,
`extraRunesByTurn`) avec un bouton **« Modifier & relancer »**. Chaque KPI qui dépend d'un
paramètre le porte dans son pied, pour qu'on sache quoi bouger plutôt que de chercher.

C'est ce qui rend le déterminisme palpable : les mêmes paramètres donnent les mêmes nombres, et
les paramètres sont sous les yeux.

#### « Mesuré, non injecté » — le piège des KPI 13 et 27

> « Aucun des deux n'alimente son paramètre : étaler un potentiel sur les tours supposerait qu'on
> joue la carte dès qu'elle est payable, ce qui est une décision. »

Sans marque explicite, un lecteur qui voit « le deck peut piocher 6 cartes tout seul » croira que
les autres KPI en tiennent compte. Ils n'en tiennent pas compte. La famille Auto-fourniture porte
donc un bandeau `.rb-notinjected` et chaque carte la mention « non injecté », avec une action
**« Reporter dans les paramètres… »** qui pré-remplit `extraDrawsByTurn` — et qui rend le geste
volontaire, tracé, réversible, au lieu d'une injection implicite.

#### Les contradictions assumées sont montrées

> « Deux KPI se contredisent parfois, et c'est voulu. […] Réconcilier de force ferait répondre
> faux à l'une des questions. »

Un lecteur qui voit deux Might différents pour le même deck conclut à un bug. Les paires en
tension (`#18` vs `#21`, et les deux lectures de `#15`) sont donc **appariées explicitement**
dans un bloc `.rb-tension` : les deux valeurs côte à côte, et la phrase qui dit pourquoi l'écart
*est* l'information. Ne jamais les afficher loin l'une de l'autre sans cette mention.

#### La borne d'usage a son propre axe

`maxUses` n'entre pas dans la grille des 27 : pas de pourcentage, pas de jauge, pas de sparkline,
et surtout **aucune moyenne avec les autres**. Bloc dédié, valeurs entières alignées à droite.

**`null` s'affiche « non bornée », jamais « — » ni « 0 ».** `null` signifie non bornée, jamais
« non calculée » : la distinction est sémantique dans le payload, elle doit rester lisible à
l'écran. Un tiret laisserait croire à une absence de calcul.

#### Anatomie d'une carte KPI (`.rb-kpi`)

Numéro en gouttière mono · **nom de méthode** en mono `--rb-info` (c'est l'identifiant stable,
pas le titre français) · titre court en français · **la question, reprise mot pour mot de
`KPI_INDEX.md`** — la reformuler la ferait diverger de la définition · la valeur · une sparkline
· le pied : paramètres dont il dépend, numéros de règle, lien vers son fichier de famille.

Sparkline : marque fine 2 px, une seule série, axe de base en hairline solide, **point terminal
seul étiqueté** — jamais un nombre sur chaque point. La zone au-delà de l'horizon est grisée et
le tracé y passe en `--rb-text-dim`.

### 12.8 Bibliothèques de graphes — décision

> État : **recommandation, non implémentée**. Chiffres relevés le 2026-08-02 (npm + mesure locale
> des bundles minifiés/gzip).

#### La question préalable : qu'est-ce qui a réellement besoin d'une bibliothèque ?

Sur les 27 KPI, la réponse est **presque rien**. Ce qui est déjà rendu en SVG/CSS maison, pour
un coût nul :

| Besoin | Rendu actuel | Verdict |
|---|---|---|
| Sparkline par tour (×27) | `<svg>` polyline, ~15 lignes | Une bibliothèque serait une régression |
| Courbe de coût (7 colonnes) | flexbox + hauteurs en % | idem |
| Équilibre de domaine (barre empilée) | flexbox + `gap: 2px` | idem |
| Jauges, mètres, ratios | `.rb-meter` | idem |
| Petits multiples | grille de 3 sparklines | idem |

Charger 68 à 359 Ko pour tracer sept barres est le mauvais réflexe classique. **Trois besoins
seulement justifient une dépendance** :

1. **Séries multiples par tour, avec curseur et infobulle** — le tiroir KPI (§12.7) affiche
   « en main / payable / jouable » sur 15 tours. Échelles, axes, crosshair et tooltip
   représentent du code non trivial et sans valeur métier.
2. **Le graphe de synergie** (§5.2, `CardKnowledge`) — layout de force, zoom/pan, et surtout
   **les algorithmes de graphe** que §5.5 exige (Tarjan SCC pour la détection de cycles, plus
   courts chemins, centralité). Ici la bibliothèque remplace du code métier, pas seulement du
   rendu.
3. **Matrice de win-rate entre versions d'IA** (§8) — une heatmap n×n. Optionnelle tant que le
   self-play n'existe pas.

#### Le critère qui tranche : SVG, pas Canvas

Toute la guideline repose sur des tokens CSS et sur la règle « aucune couleur littérale hors
`theme-neon-rift.css` » (§2, §18). Une bibliothèque **canvas** rompt ça de quatre façons :

- elle ne lit pas `var(--rb-info)` — il faut **dupliquer la palette en JavaScript**, c'est-à-dire
  créer une seconde source de couleur ;
- pas de `prefers-reduced-motion`, pas de `forced-colors`, pas de sélection de texte, impression
  floue, zoom pixelisé ;
- aucun DOM : l'accessibilité se limite à ce que la bibliothèque veut bien émettre ;
- le thème sombre/clair ne suit pas un changement de `data-bs-theme` sans re-render manuel.

Le contournement existe — lire les tokens au démarrage via `getComputedStyle` et les injecter
dans la config — mais c'est un pont à maintenir. **Il n'est justifié que si le volume de points
l'impose**, et 15 tours × 3 séries n'est pas ce cas.

#### Comparaison mesurée

| Bibliothèque | Version · date | Licence | Poids gzip | Rendu | Verdict pour ce projet |
|---|---|---|---|---|---|
| **Observable Plot** | 0.6.17 · 2025-02 | ISC | **67 Ko** | **SVG** | **Retenue** pour les séries du tiroir |
| **Cytoscape.js** | 3.34.0 · 2026-06 | MIT | 133 Ko | Canvas | **Retenue** pour le graphe de synergie |
| uPlot | 1.6.32 · 2025-03 | MIT | **21 Ko** | Canvas | Le plus léger, mais conçu pour 100 k points — surdimensionné ici |
| Chart.js | 4.5.1 · 2025-10 | MIT | 68 Ko | Canvas | Correct, mais canvas sans gain de poids sur Plot |
| ECharts | 6.1.0 · 2026-05 | Apache-2.0 | 359 Ko | Canvas | Disqualifié : 359 Ko pour trois formes de graphe |
| ApexCharts | 6.7.0 · 2026-08 | **« SEE LICENSE IN LICENSE »** | — | SVG | À écarter tant que la licence n'est pas vérifiée |
| D3 (seul) | 7.9.0 · 2024-03 | ISC | ~90 Ko | SVG | Trop bas niveau — on réécrirait Observable Plot |
| Sigma.js | 3.0.3 · 2026-04 | MIT | — | WebGL | Pour de très grands graphes ; sans les algorithmes |
| vis-network | 10.1.0 · 2026-05 | Apache/MIT | — | Canvas | Édition interactive de réseau ; pas le besoin ici |

**Observable Plot** est du même auteur que D3, produit du **SVG** (donc `currentColor`, tokens
CSS, impression, `forced-colors`), et son API en grammaire des graphiques exprime directement les
formes de §12.4 — y compris les **petits multiples** (`fx`/`fy`), qui sont ici une contrainte
d'accessibilité et pas un ornement. Réserve honnête : **dernière version en février 2025**, soit
18 mois sans publication. Le projet n'est pas abandonné mais la cadence a ralenti ; à surveiller,
et acceptable pour un usage local et non-commercial.

**Cytoscape.js** est le seul candidat qui apporte les **algorithmes** en plus du rendu — c'est ce
qui le distingue de Sigma.js et vis-network, qui rendent des graphes sans les analyser. Comme
§5.5 demande explicitement une détection de cycles par Tarjan SCC, la bibliothèque supprime du
code au lieu d'en ajouter. Son rendu canvas est acceptable là où il ne l'est pas ailleurs : un
graphe de force n'est de toute façon pas lisible au lecteur d'écran — il **doit** être doublé
d'une table des paires à haute synergie, qui devient la version accessible.

#### Règles d'intégration, quelle que soit la bibliothèque

1. **Un adaptateur unique**, `rbChartTheme()`, lit les tokens via
   `getComputedStyle(document.documentElement).getPropertyValue('--rb-info')` et construit la
   configuration. **Aucun hexadécimal dans les options de graphe** — sinon la règle « une seule
   source de couleur » (§18) est morte, et `git grep '#[0-9A-Fa-f]{3,8}'` cesse de la garder.
2. **Les règles de forme de §12.4 priment sur les défauts de la bibliothèque** : aucun camembert,
   une teinte par série unique, petits multiples pour la ventilation par domaine (la palette de
   domaines échoue au test CVD toutes-paires), hachure au-delà de l'horizon (§12.7).
3. **Une table de données accompagne chaque graphe**, visible ou en `.visually-hidden`. Avec une
   bibliothèque canvas, elle n'est pas une option.
4. **Chargement dynamique par page.** Aucune bibliothèque de graphes sur la fiche de deck, la
   liste de cartes ou le règlement — seulement sur la page d'analyse et l'onglet Synergies.
5. **Le désactiver ne casse rien.** Si le script ne charge pas, la table reste : les 27 KPI
   doivent être lisibles sans JavaScript, comme ils le sont aujourd'hui.

#### Conclusion

- **24 KPI sur 27 : rien.** Garder le SVG maison.
- **Séries du tiroir : Observable Plot**, si et seulement si le curseur et l'infobulle sont
  réellement voulus. Sinon, la table suffit et reste plus précise.
- **Graphe de synergie : Cytoscape.js**, à l'arrivée de `CardKnowledge` — pas avant.

### 12.4 Fiche d'édition et fiche de jeu

Archétype B minimal : en-tête d'objet + compteurs + liste des cartes de l'édition (archétype A
imbriqué). Aucune mise en page spécifique — s'il faut en inventer une, c'est qu'on a un besoin
qui n'est pas décrit ici.

---

## 13. Formulaires (archétype D)

### 13.1 Mise en page

- **Une colonne, largeur maximale 640 px.** Le formulaire multi-colonnes rend l'ordre de
  tabulation ambigu et provoque des saisies dans le mauvais champ. Exception unique : deux champs
  qui forment une paire naturelle et courte (quantité + unité).
- **Densité aérée** : 24 px entre groupes de champs, contre 6 px dans une table (§5.4). Un
  formulaire serré au même pas qu'une table est une fabrique d'erreurs.
- Libellé **au-dessus** du champ, jamais dans le `placeholder` : le placeholder disparaît à la
  saisie, et l'utilisateur perd le nom du champ au moment où il en a besoin.
- Le `placeholder` sert à donner un **exemple de format**, jamais à répéter le libellé.
- **Texte d'aide sous le champ**, `--rb-fs-sm`, `--rb-text-muted`, **présent avant l'erreur** —
  pas seulement en réaction.
- Champs requis : si la majorité l'est, marquer les **optionnels** (`facultatif`) plutôt que de
  semer des astérisques.

### 13.2 Validation

- **À la sortie du champ (`blur`), jamais à chaque frappe.** Valider pendant la saisie affiche
  une erreur sur un champ que l'utilisateur est en train de remplir correctement.
- **Une fois le champ en erreur, revalider à chaque frappe** — pour que la correction efface
  l'erreur immédiatement. C'est cette asymétrie qui rend une validation agréable ; l'appliquer
  dans un seul sens produit soit du bruit, soit une erreur qui s'attarde.
- Erreur de champ : trait bas `--rb-danger`, message en `--rb-danger-text` avec une icône —
  **jamais la couleur seule**. `aria-invalid` + `aria-describedby` vers le message.
- **Résumé d'erreurs en tête de formulaire** dès qu'il y a plus de 3 erreurs ou qu'un champ
  fautif est hors écran, chaque entrée ancrée vers son champ.
- Erreur serveur non rattachable à un champ : `.alert-danger` en tête, avec le détail technique
  replié — jamais un message générique seul.

### 13.3 Barre d'actions

Collante en bas du formulaire (`.rb-formbar`), fond `--rb-surface-1`, hairline haute.

- **Action primaire à gauche**, alignée sur le début des champs : c'est la position que l'œil
  atteint en descendant la colonne.
- « Annuler » est un **lien**, pas un bouton — il ne doit pas concurrencer visuellement.
- L'état « modifications non enregistrées » s'affiche dans cette barre (`•  modifié`, en
  `--rb-warning`) et déclenche un `beforeunload`. Un formulaire long perdu au clic sur le fil
  d'Ariane est un incident, pas une maladresse.
- Le bouton primaire passe en état occupé pendant l'envoi (libellé « Enregistrement… »,
  désactivé) — **sans changer de largeur**, sinon la barre saute.

### 13.4 Actions destructives

- Jamais de bouton `.btn-danger` sans confirmation.
- **Suppression en cascade → confirmation par saisie du nom.** Supprimer un jeu supprime ses
  éditions, ses cartes, ses decks et leurs analyses : la modale énumère ce qui sera détruit, avec
  les compteurs réels, et demande de saisir le nom de l'objet. Une case à cocher ne suffit pas
  pour une action irréversible à cette portée.
- La modale de confirmation a son action destructive **à droite** et le focus initial sur
  « Annuler ».

### 13.5 Import de deck

Cas concret : les listes `Resources/Decks/*.txt`.

- `<textarea>` en **JetBrains Mono**, numéros de ligne affichés, hauteur minimale 12 lignes.
- **Validation ligne par ligne**, avec le numéro de ligne et la raison :
  `ligne 14 — carte « Yasou » introuvable · vouliez-vous dire « Yasuo » ?`. Un message global
  « format invalide » oblige à chercher soi-même, sur 60 lignes.
- Les lignes valides sont conservées et prévisualisées ; l'import n'est pas tout-ou-rien tant que
  l'utilisateur n'a pas tranché.
- Prévisualisation avant validation : les compteurs par section, pour attraper un `main` à 39
  cartes avant l'enregistrement.

### 13.6 Catalogue des contrôles

Échantillon complet et interactif : **`form-kit.html`** — chaque contrôle dans tous ses états
(défaut, focus, rempli, erreur, valide, désactivé, lecture seule, trois tailles).

| Contrôle | Traitement | Point d'attention |
|---|---|---|
| `input` texte | fond `surface-3`, trait bas seul, chamfer `sm` | hauteurs 32 / 38 / 46 px, alignées sur les boutons |
| `input` numérique | idem + JetBrains Mono `tabular-nums` | toute valeur comparable est monospacée |
| `select` | idem + **chevron redéfini** | celui de Bootstrap est sombre → illisible |
| `textarea` | **coupe haut-gauche seule**, `resize: vertical` | voir le piège ci-dessous |
| `checkbox` | carré, marque `--rb-void` | voir le piège du contraste |
| `radio` | **rond conservé** | seule exception à « aucun arrondi » |
| `switch` | rectangulaire, curseur carré | sa largeur le distingue de la case |
| `range` | piste 4 px, curseur carré | réservé au **continu** (§10.2) |
| `file` | `::file-selector-button` en Rajdhani capitales | le bouton natif reste blanc sinon |
| `input-group` | chamfer sur le **conteneur** | sur les membres, il ouvre une encoche |
| `btn-group` | idem | idem |
| `.rb-choice` | radio ou case en carte cliquable | contour `--rb-primary` quand coché |

**Quatre corrections non cosmétiques.** Bootstrap encode plusieurs glyphes en SVG *data-URI* avec
une couleur figée, choisie pour un thème clair. Sur celui-ci, elles ne sont pas juste laides :

1. **La coche est blanche.** Sur le jaune primaire, le contraste est de **1,07:1** — une case
   cochée paraît vide. Toutes les marques (coche, point de radio, tiret indéterminé, curseur
   d'interrupteur) passent en `--rb-void`.
2. **Le chevron du `select` est sombre**, donc quasi invisible sur `surface-3`. Redéfini en
   `--rb-text-muted`.
3. **Le trait d'erreur ne peut pas être `--rb-danger`** : sur `surface-3`, le crimson tombe à
   **2,56:1**, sous le seuil de 3:1 des composants d'interface. Le trait utilise
   `--rb-danger-text` ; `--rb-danger` reste réservé aux *aplats*, où le texte est clair (§2.3).
4. **Le chamfer bas-droite mangeait la poignée de redimensionnement** du `textarea`, qui vit
   exactement à cet angle : invisible et incliquable. D'où `--rb-cut-path-tl`, coupe haut-gauche
   seule.

**L'exception au « aucun arrondi ».** Le radio garde son rond. Un radio carré est indiscernable
d'une case à cocher, or la forme *est* l'information : choix exclusif contre choix multiple. Le
thème perd un pixel de cohérence formelle et gagne un affordance que rien d'autre ne remplace.
L'interrupteur, lui, n'a pas besoin de l'exception : sa largeur suffit à le distinguer, il reste
donc rectangulaire.

**Le libellé flottant (`.form-floating`) est interdit.** Il replace le libellé dans le champ : à
la saisie, le nom du champ se réduit à 10 px et se confond avec le texte d'aide — exactement le
défaut que §13.1 corrige en mettant le libellé au-dessus.

**Les libellés de case et de radio sont en Inter, pas en Rajdhani capitales.** Ce sont des
phrases (« Lancer l'analyse après l'import »), pas des libellés de champ — la règle des 3 mots
maximum de §4.2 s'applique. La cible cliquable inclut le libellé et fait au moins 24 px de haut.

---

## 14. États transverses

### 14.1 Chargement

| Cas | Composant |
|---|---|
| Forme connue à l'avance (table, grille) | **Skeleton** `.rb-skeleton` — blocs `--rb-surface-2` avec balayage lent |
| Action ponctuelle (bouton) | Bouton occupé, libellé au participe présent |
| Traitement long et étapé (analyse, génération d'AST) | **Barre de progression avec l'étape nommée** |

Un spinner anonyme sur un calcul de 30 secondes ne dit pas si ça avance. L'analyse de deck est
déterministe et séquentielle : afficher l'étape en cours (`Calcul des KPI de tirage…`) coûte peu
et change tout.

Le skeleton ne s'affiche **qu'au-delà de 200 ms** d'attente — en deçà, il produit un
clignotement plus désagréable que l'attente elle-même.

### 14.2 Notifications

`toast` Bootstrap en bas à droite, chamfer `sm`, rail gauche coloré par sévérité, 5 s pour un
succès, **persistant pour une erreur** (une erreur qui disparaît toute seule est une erreur non
lue). Maximum 3 empilés ; au-delà, fusionner (`3 échecs d'import`).

### 14.3 Permissions et indisponibilité

Le produit est local et mono-utilisateur : pas d'écran de permission. En revanche, un état
mérite un traitement propre — **les artefacts absents**. `Resources/Knowledge/CardAst/*.json`
n'est pas versionné : un clone frais n'en a aucun. Tout écran qui en dépend doit afficher un
`.rb-empty` variant « prérequis manquant » avec **la commande exacte à lancer** :

```
Aucun CardAst généré.
php bin/console riftbound:ast:generate
```

C'est une erreur de configuration attendue, pas une panne — elle doit être explicite et
actionnable, jamais une page vide ou une erreur 500.

---

## 15. Composants — spécifications

### 15.1 Panneau (`.rb-frame`)

Contour `--rb-line-strong` 1 px, fond `--rb-surface-1`, chamfer `--rb-cut-md`. En-tête via
`.rb-hud-title`. Pas d'ombre portée. **Profondeur maximale : deux niveaux** — au-delà, mettre à
plat avec des hairlines.

### 15.2 Table (`.rb-table`)

C'est le composant le plus utilisé du produit ; il prime sur l'esthétique en cas de conflit.
Échantillon complet : **`nav-table-kit.html` §02–04**.

#### Conteneur

`.rb-table-wrap` : conteneur de défilement, contour `--rb-line-strong`, `max-height: 70vh`.
Il est **obligatoire** — `position: sticky` sur le `thead` exige un ancêtre scrollable, et échoue
silencieusement si un ancêtre porte `overflow: hidden`.

`<caption>` obligatoire (visible ou `.visually-hidden`) : c'est ce qu'annonce un lecteur d'écran
avant d'entrer dans la grille.

#### `thead`

Collant, fond `--rb-surface-1`, Rajdhani 600 capitales `--rb-fs-label`, `--rb-text-muted`,
hairline basse `--rb-line-strong`, `white-space: nowrap`, aligné en bas de cellule.

**Un en-tête triable est un `<button>` occupant toute la cellule** (`.rb-th-sort`), pas un
`onclick` sur le `<th>` : sans bouton, l'en-tête n'est ni focusable au clavier, ni annoncé comme
actionnable. `aria-sort` porte l'état sur le `<th>` ; l'indicateur est `↕` atténué au repos,
`▲`/`▼` en `--rb-primary` sur la colonne triée. **Une seule colonne triée à la fois** ; les
colonnes numériques trient en décroissant au premier clic.

#### `tbody`

- Cellules `6px 12px` (`.rb-table--comfy` → `12px` quand une vignette est présente ; 6 px écrase
  une image).
- Séparateurs `--rb-line` horizontaux uniquement — **aucune bordure verticale** : les colonnes se
  séparent par l'alignement, pas par des traits.
- Survol et `:focus-within` : fond `--rb-surface-2`. Aucun mouvement, aucune ombre.
- Sélection : fond `--rb-surface-2` + rail gauche `--rb-primary`.
- État de ligne : rail gauche coloré (`success` / `warning` / `danger-text`), **jamais de fond
  teinté** — un fond coloré sur une ligne de données déplace la lecture des chiffres.
- Zébrage : désactivé (§7.3).
- Ligne de groupe (`.rb-group`, sections d'un deck) : `<th colspan>` sur fond `--rb-surface-2`.

**Alignement — texte à gauche, nombres à droite, rien au centre.** Le centrage rend les deux
bords irréguliers et détruit la comparaison verticale, qui est la seule raison d'avoir une table.
Les colonnes numériques sont en JetBrains Mono `tabular-nums`, `white-space: nowrap`,
`width: 1%` (elles prennent leur largeur naturelle, la première colonne absorbe le reste).

#### `tfoot`

Totaux et moyennes. Collant en bas, filet haut `--rb-line-strong`, Rajdhani 700. Un total calculé
dans le `tfoot` évite de le chercher en bas de page après 200 lignes.

#### Lignes navigables — trois cas, une décision

| Cas | Technique | Quand |
|---|---|---|
| **A — cellule navigable** *(défaut)* | `<a class="rb-cell-link">` dans la 1ʳᵉ colonne | Dès qu'une donnée est à copier ou qu'un autre contrôle est présent |
| **B — ligne navigable** | Même `<a>`, étendu par `::after { inset: 0 }` sur `<tr>` | Table sans identifiant à copier **et** sans autre contrôle |
| **C — `onclick` sur `<tr>`** | — | **Jamais** |

**Le cas C est interdit**, quatre défauts rédhibitoires ici : la sélection de texte est cassée
(on ne peut plus copier un `cardId`), <kbd>Ctrl</kbd>+clic et clic milieu n'ouvrent pas d'onglet,
la ligne n'est ni focusable ni annoncée comme lien, et le moindre bouton ou case à cocher dans la
ligne entre en conflit avec le handler. **Si une ligne mène quelque part, elle contient un `<a>`.**

**Le cas B a un coût explicite : le lien étendu tue la sélection de texte de toute la ligne.**
C'est acceptable sur une liste d'éditions, inacceptable sur une liste de cartes où l'on copie des
identifiants. D'où la règle : **le cas A est le défaut**, le cas B est l'exception justifiée.

**`.rb-cell-link` n'est pas coloré au repos.** Cinquante noms bleus soulignés forment un mur, et
la table devient illisible. L'affordance vit au niveau de la ligne (surlignage + rail au survol) ;
le soulignement et `--rb-info` arrivent au survol et au focus. Le lecteur d'écran, lui, l'annonce
comme lien dans tous les cas — la perte est purement visuelle, et compensée. Contrepartie
obligatoire : **c'est toujours la première colonne qui porte le lien**, pour que la convention
s'apprenne en une fois.

**Actions de ligne (`.rb-rowactions`)** : toujours présentes dans le DOM — jamais `display: none`,
sinon le clavier ne les atteint pas. Atténuées à 45 % d'opacité, pleines au survol de la ligne, au
`:focus-within` et au focus du bouton lui-même. Icônes seules avec `aria-label` **et** `title`.

#### Responsive

Défilement horizontal dans `.rb-table-wrap` + `.rb-table--stickycol` qui fige la première colonne.
Pour une table de KPI c'est la seule réponse honnête : les colonnes de tours n'ont aucune
hiérarchie permettant d'en masquer, et l'empilement en fiches détruirait la comparaison verticale
qui est le but de la table.

#### Table vide

Le `thead` **reste affiché** — il dit ce que la table contiendrait et évite le saut de mise en
page au retour des résultats. Le corps porte un `<td colspan>` avec le `.rb-empty` du bon variant
(§10.7), jamais un « Aucun résultat » nu.

### 15.3 Bloc de statistique (`.rb-stat`)

Pour une valeur de `DeckAnalyse` isolée. Trois strates verticales :

1. libellé — `--rb-fs-label`, capitales, `--rb-text-muted` ;
2. valeur — `--rb-fs-stat`, mono, `--rb-text` ; l'unité (`%`) en `0.45em`, `--rb-text-muted` ;
3. contexte — jauge ou delta, `--rb-fs-sm`.

**La valeur n'est pas colorée par défaut.** Ce n'est pas une préférence graphique : `KPI_INDEX.md`
pose que « aucun KPI ne porte de seuil ni de couleur — colorer sans seuil reviendrait à inventer
le seuil ». Une valeur ne prend un accent que si un seuil **explicite et affiché** est franchi
(§12.7). Colorer par habitude est exactement le défaut « décor indiscernable de l'information »
que §1 refuse.

### 15.4 Jauge de probabilité (`.rb-meter`)

Les KPI hypergéométriques sont des probabilités bornées `[0,1]` : une jauge horizontale, hauteur
6 px, fond `--rb-surface-3`, remplissage `--rb-info`, graduations à 25/50/75 % en hairline.

- **Toujours accompagnée de la valeur numérique.** La jauge donne l'ordre de grandeur, le chiffre
  donne la valeur — l'une ne remplace pas l'autre.
- **Aucun camembert, aucune jauge circulaire.** Comparer des angles est moins précis que comparer
  des longueurs alignées, et ces KPI existent pour être comparés entre decks.
- Attributs `role="meter"`, `aria-valuenow/min/max` obligatoires.

### 15.5 Badge de domaine (`.rb-domain`)

> Implémenté : `public/css/rb-sym.css` + `rb-domain.css`, `public/icons/domains/`.
> Épreuve : `public/design/domains.html` — **pas dans le dépôt**, cf. §19.
>
> `.rb-sym` — le symbole générique — vit dans son propre fichier : c'est le socle commun aux
> deux familles d'icônes (domaines et types de carte, §15.5bis). Le charger avant les deux.

Contour + symbole + libellé, **jamais d'aplat** (§2.4). Couleur = trait et texte ; fond = la
teinte à 12 % d'opacité. En mode filtre (§10.2), il gagne un état pressé : fond à 22 %, trait
plein, `aria-pressed`.

#### Les assets

Six SVG, un tracé chacun, `viewBox 0 0 24 24`, `fill="currentColor"`, entre 0,8 et 1,5 Ko.
Vectorisés depuis les PNG officiels 64×64 (IoU ≥ 0,976 par rapport à la source), plus un sprite
de 7 Ko et un manifeste `domains.json` qui porte le chemin de tracé, le token et les deux hex.

**Aucune couleur n'entre dans les fichiers d'icône.** C'est ce qui rend `git grep -nE
"#[0-9A-Fa-f]{3,8}"` (§18) encore valable après leur ajout, et c'est aussi ce qui fait que le
symbole suit le token sans qu'on ait à générer six variantes par teinte.

*Une exception, assumée et unique :* `domains.json` porte les hex canoniques et néon de §2.4,
parce que c'est sa fonction — être le manifeste documentaire de la famille. Ce n'est ni un
template ni du CSS applicatif, donc il sort du périmètre du contrôle de §18 ; en revanche il
apparaîtra dans un `git grep` naïf, et c'est le seul fichier de `public/icons/` dans ce cas.

#### Le marquage

```html
<span class="rb-domain rb-d-fury">
  <span class="rb-domain__in">
    <svg class="rb-domain__sym" aria-hidden="true"><use href="#rb-domain-fury"/></svg>
    <span class="rb-domain__label">Fury</span>
  </span>
</span>
```

**Deux éléments, pas un.** C'est le double conteneur de §5.2 : `clip-path` découpe aussi la
bordure, donc le trait est un fond de 1 px sur l'élément extérieur. Le contourner avec un
pseudo-élément imposerait de gérer le `z-index` du symbole et du libellé — le verbeux est ici le
choix sans cas limite.

**`.rb-d-*`, pas `.rb-domain--*`.** La classe de domaine ne modifie pas le badge : elle déclare
une teinte (`--rb-dc`) et rien d'autre. On la pose donc aussi sur un `<tr>` pour son rail
(§5.3), sur un segment de barre empilée (§12.4) ou sur un `<span>` autour d'un symbole en ligne
(§12.2), c'est-à-dire sur des éléments qui ne sont pas des badges. Un modificateur BEM y serait
faux. Corollaire : `.rb-d-*` **ne colore rien par elle-même** ; l'utilitaire `.rb-tint`
(`color: var(--rb-dc)`) est là pour ça, ce qui évite qu'un `<tr class="rb-d-fury">` teinte
toutes ses cellules.

#### Taille plancher : 14 px

En dessous, la découpe interne de Chaos et de Fury se referme et le symbole devient une tache.
Conséquence directe : **la variante compacte de table garde son symbole à 14 px** et ne descend
pas plus bas ; s'il faut plus petit, c'est le libellé seul, jamais un symbole illisible qu'on
croit avoir affiché.

#### Trois états, une source de vérité

L'état vit dans `aria-pressed`, jamais dans une classe seule — sans lui, l'état n'est pas
annoncé. Le CSS le lit directement (`button.rb-domain[aria-pressed="true"]`), ce qui rend
impossible le désaccord classique entre l'apparence et l'attribut.

| État | Trait | Fond | Texte |
|---|---|---|---|
| Non pressé | `--rb-line-strong` | aucun | `--rb-text-muted` |
| Survol | teinte | 12 % | teinte |
| Pressé | teinte | 22 % | teinte |

Le focus passe par `outline` + `filter: drop-shadow()` : `clip-path` rogne les `box-shadow`
extérieurs, donc le halo de §15.13 ne peut pas être une ombre portée ici. C'est le cas limite
annoncé en §5.2, rencontré pour de vrai.

#### Impression et contraste forcé

Les deux modes sont traités dans le composant, en noir et blanc purs — des mots-clés, pas des
hexadécimaux, pour ne pas entrer dans le vocabulaire de couleur du thème. En `forced-colors`, le
badge repasse sur `Canvas`/`CanvasText` et l'état pressé sur `Highlight`. Dans les deux cas, le
symbole reste, et c'est lui qui porte l'information.

### 15.5bis Type de carte (`.rb-type`)

> Implémenté : `public/css/rb-type.css`, `public/icons/types/`.
> Épreuve : `public/design/types.html` — **pas dans le dépôt**, cf. §19.

Six symboles : **Legend, Champion, Unit, Gear, Spell, Battlefield.** Même filière que les
domaines — sources officielles 64×64, tracé unique, `viewBox 0 0 24 24`, `currentColor`, aucune
couleur dans les fichiers, IoU ≥ 0,977 par rapport à la source.

#### Deux écarts avec le règlement, à trancher avant de câbler

Le jeu d'icônes ne recouvre pas la liste des types du règlement, et l'écart n'est pas cosmétique.

**Champion n'est pas un type, c'est un supertype.** La règle 133.7.a est explicite : *« Champion
is a supertype that applies exclusively to units. »* Une carte Champion **est** une carte Unit.
Conséquence pour §10.2 : mis dans la même barre de filtres que les cinq autres, Champion produit
deux valeurs non exclusives là où toutes les autres le sont — cocher `Unit` et `Champion` ne veut
pas dire la même chose que cocher `Unit` et `Spell`. Soit Champion sort de ce filtre pour
rejoindre les supertypes (avec `Signature`, règle 133.7.b), soit la barre affiche explicitement
qu'elle mélange deux dimensions. La première option est la seule qui reste vraie vis-à-vis du
règlement.

**Rune manque.** C'est un type de carte à part entière (règle 133.5.a), avec son propre deck de
12 cartes et son propre groupe dans la fiche de deck (§12.3). Aucune icône n'a été fournie. Tant
qu'elle manque, la colonne « Type » d'une liste de cartes ne peut pas être exhaustive — à traiter
comme un trou connu, pas à masquer en repliant les runes sur un autre symbole.

#### Le type n'est pas coloré

Décision structurante, et elle ne se rediscute pas au cas par cas : six valeurs d'un
**vocabulaire fermé**, pas six états. C'est l'argument de §15.6 pour les 25 mots-clés, avec une
raison supplémentaire propre à celui-ci :

> **Le type cohabite avec le domaine sur la même ligne.** Colorer les deux dimensions oblige le
> lecteur à mémoriser laquelle des deux palettes il regarde, sur chacune des 947 lignes. Une
> seule dimension porte la couleur — le domaine — et le type est gris. Le lecteur n'a alors rien
> à apprendre.

Corollaire pour l'état pressé du filtre : il prend `--rb-primary`, l'accent d'action du thème, et
non une teinte de type, qui n'existe pas.

#### Trois formes

| Forme | Classe | Quand |
|---|---|---|
| **Symbole + libellé, sans boîte** *(défaut)* | `.rb-type` | Colonne « Type » d'une table, en-tête de fiche de carte |
| **Puce** | `.rb-type--chip` | Filtre, mise en avant. Traitement de §15.6 : chamfer `sm`, `surface-3`, trait `--rb-line` |
| **Symbole seul** | `.rb-type--icon` | Uniquement là où le type est déjà nommé — voir la contrainte ci-dessous |

La forme par défaut n'a **pas** de boîte, contrairement au badge de domaine. Une puce encadrée
dans une colonne de table ajoute une bordure par ligne pour une information qui ne se filtre pas
à cet endroit ; le badge de domaine, lui, gagne son contour parce qu'il *est* le filtre (§10.2).

#### Un seul élément, pas deux

`.rb-type--chip` obtient son trait par `box-shadow: inset`, pas par `border`. L'ombre interne est
peinte *à l'intérieur* de la forme, donc `clip-path` ne la rogne pas — le double conteneur de
§5.2, imposé au badge de domaine, est inutile ici. **C'est la solution à préférer partout où le
trait peut être intérieur** ; le double conteneur reste nécessaire quand le trait doit border la
forme par l'extérieur.

#### Taille plancher : 14 px, et le libellé est obligatoire

Le plancher est le même que celui des domaines. Le libellé, lui, ne l'est pas — et la raison est
mesurée, pas ressentie.

**Legend et Champion sont deux casques.** Passés au recouvrement de masses, taille de rendu par
taille de rendu, la paire reste à **0,71 à 12 px et 0,69 à 32 px** : l'écart ne se creuse pas
quand on agrandit. Ce n'est donc **pas** un défaut de finesse du tracé — les premières sources
étaient en 17×17, les remplacer par du 64×64 a réglé la netteté sans rien changer à la proximité.
C'est la famille de formes qui est resserrée. À titre de repère, la paire de domaines la plus
proche (`mind` / `chaos`) est à 0,57.

> **Et il n'y a pas de couleur pour rattraper**, puisque le type est achromatique par
> construction. Là où Chaos et Mind s'appuient sur la forme quand la couleur tombe (§2.4), le
> type n'a que la forme. **Le libellé accompagne donc toujours le symbole**, sauf dans une
> colonne déjà intitulée « Type », où le contexte le nomme.

C'est la seule contrainte réellement nouvelle qu'apporte cette famille, et c'est celle à ne pas
oublier au moment de faire de la place dans une ligne dense.

#### Épreuves

L'épreuve niveaux de gris est sans objet, et c'est précisément le but : la famille est déjà
achromatique, donc rien ne peut se perdre. L'impression et `forced-colors` sont traités dans le
composant, en mots-clés achromatiques — jamais en hexadécimal (§18).

### 15.6 Puce de mot-clé (`.rb-keyword`)

Les 25 mots-clés de la section 800 du règlement. Chamfer `--rb-cut-sm`, fond `--rb-surface-3`,
trait `--rb-line`, Rajdhani 600 capitales. **Une seule couleur pour les 25** : ce sont des
étiquettes de vocabulaire fermé, pas des états. Les colorer individuellement produirait un
arc-en-ciel sans clé de lecture. Au survol : trait `--rb-info` + infobulle portant le numéro de
règle (`819. Quick-Draw`).

### 15.7 Chip de filtre (`.rb-filter-chip`)

Filtre actif, supprimable. Chamfer `sm`, fond `--rb-surface-3`, trait `--rb-line-strong`, libellé
`clé : valeur` avec la clé en `--rb-text-muted`, croix à droite (cible ≥ 24 px). Rend visible
*pourquoi* une liste est courte.

### 15.8 Ligne de diagnostic (`.rb-diag`)

Sortie de `riftbound:ast:generate --show-diagnostics` et de `report-unresolved`. Rail gauche
coloré par sévérité, ID de carte en mono `--rb-info`, message en Inter, chemin du nœud en mono
`--rb-text-muted`. Fond `--rb-surface-1`, jamais teinté par la sévérité — une liste de 200
diagnostics rouges est illisible ; le rail suffit à scanner.

### 15.9 Ligne de résultat de recherche (`.rb-hit`)

Voir §11.2. Rail gauche dont l'opacité suit le score, nom, badges de domaine, puce de cadence,
score en mono à droite, raisons et `ast_path` en seconde ligne. Badge `à vérifier` en
`--rb-warning` le cas échéant.

### 15.10 Vignette de carte (`.rb-card-tile`)

Chamfer `--rb-cut-md`, contour `--rb-line`, illustration en haut, bandeau bas
`--rb-surface-1`. Le contour prend la couleur du domaine **au survol et à la sélection
uniquement** — en permanence, une grille de 60 vignettes cerclées de six couleurs devient un
damier. Coût en haut à gauche, mono, sur pastille `--rb-void`.

C'est la seule zone où la couche FX (§16) est autorisée en usage courant.

### 15.11 Formulaire

Fond `--rb-surface-3`, trait bas 1 px `--rb-line-strong` seulement (pas de boîte complète),
chamfer `--rb-cut-sm`. Au focus : trait `--rb-primary` + halo `--rb-glow-primary`. Libellé en
capitales espacées au-dessus, jamais en `placeholder` seul.

### 15.12 État vide (`.rb-empty`)

Trois variants (§10.7). Structure fixe : icône ou glyphe discret, titre en Rajdhani 600, une
phrase d'explication en `--rb-text-muted`, **une action**. Pas d'illustration décorative.

### 15.13 Focus

`:focus-visible` → contour 2 px `--rb-primary` + halo. **Ne jamais poser `outline: none` sans
remplacement visible** : c'est la régression d'accessibilité la plus fréquente des thèmes sombres
stylisés, et elle rend le produit inutilisable au clavier.

---

## 16. Couche FX (optionnelle)

Activée par `data-rb-fx="on"` sur un conteneur. Neutralisée par `prefers-reduced-motion`.

| Effet | Classe | Portée autorisée |
|---|---|---|
| Scanlines | `.rb-fx-scanlines` | Fond d'écran d'accueil, en-tête de page |
| Aberration chromatique | `.rb-fx-chroma` | Titre de display uniquement, ≥ 2 rem |
| Glitch au survol | `.rb-fx-glitch` | Vignette de carte, bouton d'action primaire |
| Boot / balayage | `.rb-fx-boot` | Apparition d'un panneau, une seule fois |

Trois interdits absolus, chacun correspondant à un défaut identifié de la référence :

1. **Jamais sur une zone de données.** Table, formulaire, prose de règles, liste de diagnostics,
   résultats de recherche.
2. **Jamais en boucle infinie.** Un glitch se déclenche sur une interaction et se termine.
3. **Jamais sur le texte lu.** L'aberration chromatique dédouble les caractères ; sous 2 rem, elle
   ne se distingue pas d'un défaut d'affichage.

Les scanlines se rendent en `repeating-linear-gradient` sur un pseudo-élément
`pointer-events: none`, jamais en image ni en `backdrop-filter` (coûteux et sans bénéfice ici).

---

## 17. Accessibilité — les points non négociables

1. **Contraste** : §3 fait foi ; aucune couleur hors table.
2. **Jamais la couleur seule** : domaine → symbole obligatoire ; sévérité → libellé + icône ;
   seuil → valeur affichée ; erreur de champ → message texte.
3. **Focus toujours visible** (§15.13), y compris sur les chips, les vignettes et les entrées de
   rail.
4. **`prefers-reduced-motion`** neutralise la couche FX intégralement.
5. **Capitales bornées** (§4.2) : la casse visuelle vient de `text-transform`, jamais du texte
   source.
6. **Zoom 200 %** sans perte : la densité de §5.4 est en `rem`, pas en `px`.
7. **Icônes seules toujours étiquetées** (`aria-label` + `title`) — rail réduit, bascule de vue,
   bouton de suppression de chip.
8. **Tables annoncées** : `<caption>` ou `aria-label`, `scope="col"` sur les en-têtes,
   `aria-sort` sur la colonne triée.
9. **Cibles de pointage ≥ 24 px**, ce qui contraint la densité des listes : le padding se prend
   en horizontal, jamais au point de descendre sous 24 px de hauteur de ligne cliquable.

---

## 18. Plan de migration

Ordonné par rendement décroissant. Chaque étape est visible isolément — ne pas les fusionner.

| # | Étape | Effet |
|---|---|---|
| 1 | Charger `theme-neon-rift.css` après Bootstrap, poser `data-bs-theme="neon-rift"` | Fond, texte, liens, bordures |
| 2 | Passer tous les `--bs-border-radius*` à `0` | Retire l'essentiel du « look Bootstrap » |
| 3 | Auto-héberger et câbler les 3 polices (§4) | Bascule l'identité typographique |
| 4 | Shell : navbar (§9.1) + rail + fil d'Ariane + `.rb-pagehead` | Structure commune à tous les écrans |
| 5 | Variantes de boutons (`--bs-btn-*`, §7.3-1) | Actions cohérentes |
| 6 | Tables : `.rb-table-wrap`, `thead`/`tfoot`, tri, lignes navigables (§15.2) | Le composant le plus vu — valider contre `nav-table-kit.html` |
| 7 | Listes : barre de filtres, chips actives, pagination, compteurs (§10) | Rend les listes utilisables |
| 8 | États vides et de chargement (§10.7, §14) | Supprime les impasses |
| 8bis | Remplacer le jumbotron par `.rb-hero` + `.rb-metricbar` (§8.4) | Le premier écran cesse d'être un écran perdu |
| 9 | Formulaires : contrôles (§13.6), validation, `:focus-visible` | Accessibilité et fiabilité de saisie — valider contre `form-kit.html` |
| 10 | Composants JS : `modal`, `dropdown`, `offcanvas`, `tooltip`, `toast`, `pagination`, `breadcrumb` | Élimine les surfaces blanches résiduelles |
| 11 | `.rb-frame` / `.rb-hud-title` sur les panneaux existants | Signature de forme |
| 12 | Composants métier : `.rb-stat`, `.rb-meter`, `.rb-domain`, `.rb-keyword`, `.rb-diag`, `.rb-hit` | Écrans d'analyse et de recherche |
| 13 | Fiche de deck : squelette, légalité, colonne collante, graphes (§12.3-12.4) | L'écran de travail principal |
| 13bis | Rendu du texte de règles (§12.2) | Le composant le plus délicat, à faire une fois le reste stable |
| 13qua | Analyse : page des 27 KPI, tiroir, bandeau d'horizon (§12.7) | Rend l'analyse consultable au-delà des 4 KPI de tête |
| 13ter | Règlement : navigateur + point de règle + puces `.rb-ruleref` (§12.5-12.6) | Rend vérifiable chaque contrainte affichée ailleurs |
| 14 | Couche FX, écrans d'accueil uniquement | Finition |

**Vérification à chaque étape** — ouvrir `demo.html` (et `form-kit.html` pour l'étape 9), puis
balayer l'écran concerné au clavier seul (`Tab`) : toute zone où le focus disparaît est un blocage, pas une finition à reporter.

**Contrôle de non-régression** : `git grep -nE "#[0-9A-Fa-f]{3,8}"` dans les templates et le CSS
applicatif doit ne remonter que `theme-neon-rift.css`. Toute couleur littérale ailleurs est une
fuite hors du vocabulaire fermé — même principe qu'un `effectId` inventé hors dictionnaire.

---

## 19. Correspondance avec l'arborescence

L'arborescence ci-dessous est celle **effectivement en place**. Elle diffère de celle qu'on
imagine naturellement sur un point structurant : le projet n'a aucune chaîne d'assets
(`.agent/frontend.md`), donc CSS, polices et icônes sont servis statiquement depuis `public/` et
référencés en dur dans `base.html.twig`.

```
public/                          → racine web : tout ce qui est servi tel quel au navigateur
├─ css/
│  ├─ theme-neon-rift.css      → thème resynchronisé tel quel — ne jamais l'éditer
│  ├─ app.css                  → les ajouts applicatifs, pour ne pas forker le thème
│  ├─ rb-sym.css               → §12.2 — le symbole, socle des deux familles d'icônes
│  ├─ rb-domain.css            → §15.5 — badge de domaine, rail, segment de barre
│  ├─ rb-type.css              → §15.5bis — type de carte
│  └─ fonts.css                → @font-face auto-hébergés (Rajdhani, Inter, JetBrains Mono)
├─ fonts/                      → .woff2, sous-ensemble latin (9 fichiers, 236 Ko)
├─ icons/                      → aucune couleur dans aucun fichier d'icône
│  ├─ domains/                 → §2.4, §15.5 — six symboles de domaine
│  │  ├─ fury.svg  calm.svg  mind.svg  body.svg  order.svg  chaos.svg
│  │  ├─ rb-domains.svg        → sprite <symbol>, à inliner dans le layout
│  │  └─ domains.json          → manifeste : id, token, hex canonique, hex néon, tracé
│  └─ types/                   → §15.5bis — six symboles de type de carte
│     ├─ legend.svg  champion.svg  unit.svg  gear.svg  spell.svg  battlefield.svg
│     ├─ rb-types.svg          → sprite <symbol>, à inliner dans le layout
│     └─ types.json            → manifeste : id, nature (type ou supertype), IoU, tracé
├─ js/navbar.js                → raccourci « / » vers la recherche globale (§9.5)
├─ favicon.svg                 → chamfer §5.2, tokens void + primary
└─ design/                     → les 7 maquettes, ouvrables à /design/*.html
                                 (dont rules.html, navigateur de règlement §12.5-12.6)

templates/
├─ base.html.twig              → data-bs-theme + ordre de chargement §7.1
├─ _navbar.html.twig           → navbar §9.1 : marque · contexte · nav · outils
├─ _pagination.html.twig       → pagination §10.5, avec le total
├─ home/index.html.twig        → archétype G §8.4 : .rb-hero + .rb-metricbar + reprise + santé
├─ deck/
│  ├─ show.html.twig           → squelette §12.3 : deckhead, légalité, colonne collante
│  ├─ _analysis.html.twig      → graphes §12.4 (courbe, barre empilée, jauge)
│  └─ {_default,riftbound}/cards.html.twig → groupes en ordre de mise en place + 3 vues
├─ card/
│  ├─ _grid.html.twig          → grille de vignettes .rb-card-tile (§15.10)
│  ├─ _domains.html.twig       → badges de domaine (§15.5), sans symbole — cf. §20
│  └─ {_default,riftbound}/detail.html.twig → panneaux de fiche (§12.1)
└─ rule/
   ├─ index.html.twig          → navigateur §12.5 : sommaire · section · mini-plan
   ├─ show.html.twig           → page de la fiche — un conteneur, rien d'autre
   ├─ _ruleview.html.twig      → LE composant §12.6, prévu aussi pour l'offcanvas
   ├─ _rule.html.twig          → une règle : numéro en gouttière, data-depth
   └─ _toc.html.twig           → les 45 sections groupées par les 4 parties

src/
├─ Core/Card/Query/CardFilterChip.php        → critères actifs en puces (§10.2)
├─ Core/Deck/Query/DeckAnalysisSummary.php   → KPI persistés → formes de graphe (§12.4)
├─ Core/Deck/Legality/LegalityCheck.php      → une ligne de checklist (§12.3)
├─ Core/Rule/Entity/{GameRule,GameRuleText,RuleKind}.php → le règlement en base (§12.5)
├─ Core/Rule/Query/{RulePoint,RulePointFactory}.php      → le contexte d'une règle (§12.6)
├─ Core/Contract/{DeckLegalityInterface,PipelineHealthInterface}.php
├─ Api/RuleController.php                    → GET /api/rules/{jeu}/{numéro}
├─ Controller/RuleController.php             → /rules et /rules/{numéro}
├─ Plugin/Riftbound/Service/RiftboundDeckLegality.php  → les numéros de règle, côté plugin
├─ Core/Rule/Import/                         → lit les règlements, extrait les renvois
├─ Plugin/Riftbound/Service/CardAstPipelineHealth.php  → lit var/cardast-run.json
├─ Twig/RuleTextExtension.php                → markdown du règlement → HTML (§12.5)
└─ Twig/NavigationExtension.php              → les jeux du sélecteur de contexte (§9.1)

tools/design/
└─ fetch-fonts.py              → régénère public/fonts/ + public/css/fonts.css (§4)

docs/getdesign.md              → ce document
```

**Les épreuves d'icônes ne sont pas dans le dépôt.** §15.5 et §15.5bis annoncent
`public/design/domains.html` et `public/design/types.html` ; `public/design/` ne contient que les
sept maquettes. Les CSS et les douze SVG, eux, sont bien là — c'est la page qui les montre côte à
côte qui manque, et avec elle la vérification visuelle du plancher de 14 px et de l'épreuve
deutéranopie. À rapatrier depuis l'atelier de design, pas à réécrire ici.

**Non implémenté à ce jour** : `tools/design/contrast.py`, le rail latéral §9.2 (« contextuel
au jeu courant », et l'application n'a pas de jeu courant persisté), la pastille
`.rb-nav-badge` et les onglets secondaires de §12.3 (leurs écrans n'existent pas — un onglet
qui ne mène nulle part coûte plus cher qu'un onglet absent), les petits multiples par domaine
(§12.4), et le rendu du texte de règles §12.2 (dépend des symboles).

Trois manques propres au règlement, tous faute de donnée et non faute de temps : les **termes
définis** ne sont pas liés (§20 — rien ne dit laquelle des 106 occurrences en gras de
`**Battlefield**` le définit, et un terme sans définition connue doit rester en gras simple
plutôt que devenir un lien mort) ; le **titre court en français** de la fiche §12.6 n'existe
nulle part rule par rule, la section faisant autorité l'a remplacé ; et **« Appliquée dans le
produit »** demande une table règle → code que le dépôt ne porte pas. La déduire d'un `grep`
sur les numéros cités en commentaire produirait une liste plausible et fausse — précisément
ce que §2.3 de `PROJECT_GUIDELINES.md` interdit. Ce dernier bloc est celui qui manque le
plus : c'est lui qui ferme la boucle règle → contrainte du code.

---

## 20. Hypothèses ouvertes

Marquées comme telles plutôt qu'implémentées comme réglées (principe §2.3 de
`PROJECT_GUIDELINES.md`).

- **Teintes exactes des six domaines** — *partiellement fermée.* Les hex canoniques de §2.4 sont
  désormais mesurés au pixel sur les six icônes officielles, et non plus déduits d'un nom de
  couleur. Ce qui reste ouvert : ces valeurs viennent d'assets d'icône, pas d'une charte de
  marque — un aplat d'icône peut différer de la couleur de référence du jeu. À reconfirmer sur un
  référentiel officiel si un jour il existe. La colonne néon, elle, reste une adaptation assumée
  de contraste et n'a pas vocation à changer.
- **Ids des domaines** — *fermée, et il y en a sept.* Vérifiés en base le 2026-08-03 et
  confirmés par le vocabulaire fermé `DomainId` de `CardAst.schema.json` : `chaos`, `mind`,
  `body`, `calm`, `fury`, `order` — et `colorless`. Les six premiers ont leur classe `.rb-d-*` ;
  **`colorless` n'en a pas**. Il correspond à ce que le règlement appelle « no domain »
  (`163.1.a`), il couvre 78 cartes du corpus, et n'étant contraint par aucune identité de domaine
  il est toujours éligible — donc il lui faut un rendu neutre, pas une septième teinte qui le
  ferait passer pour un domaine. Les noms des six fichiers d'icône concordent avec ces ids ;
  c'est une corroboration, la source faisant autorité reste le schéma.
- **Rendu des symboles de domaine** — *fermée.* Tranché : **SVG, tracé unique, `currentColor`,
  servi par un sprite `<symbol>` inliné dans le layout**. Ni police d'icônes (pas de
  `currentColor` propre, et une police entière pour six glyphes), ni `<img>` (ne suit ni la
  couleur ni le zoom), ni SVG inline dupliqué dans chaque gabarit. Assets livrés dans
  `public/icons/domains/`, composant en §15.5. Reste applicable à `SymbolDictionary.json` pour
  les symboles **de texte de règles** (§12.2), qui sont un autre jeu et restent ouverts.
- **Place de Champion et absence de Rune dans le filtre de type** (§15.5bis, §10.2) — le jeu
  d'icônes de type livré couvre Legend, Champion, Unit, Gear, Spell et Battlefield. Or la règle
  133.7.a fait de **Champion un supertype des units**, pas un type, et la règle 133.5.a fait de
  **Rune un type à part entière** sans icône fournie. Deux décisions restent à prendre : sortir
  Champion du filtre de type pour en faire un filtre de supertype (avec `Signature`), ou assumer
  une barre qui mélange deux dimensions en le disant ; et obtenir une icône de rune, ou afficher
  explicitement que la colonne « Type » ne couvre pas les runes. Ne pas replier les runes sur un
  symbole voisin : ce serait inventer une équivalence que le règlement ne fait pas.

  *État au 2026-08-05 :* la question ne se pose plus **sur la fiche de carte**, qui sépare
  désormais « Type » et « Supertypes » en deux lignes (`card/_types.html.twig`). La donnée le
  permettait déjà — `Classification` distingue `cardType` et `superType`, et `champion` y est
  rangé en supertype conformément à 133.7.a. Ce qui reste ouvert est la **barre de filtres**
  de §10.2, qu'aucun écran ne pose encore. `rune` reste sans symbole et s'affiche en libellé
  seul, comme les supertypes `basic`, `signature` et `token` que la famille livrée ne couvre
  pas — le trou est visible plutôt que comblé par approximation.
- ~~**Seuils de coloration des KPI** (§15.3, §12.7)~~ — **tranchée le 2026-08-04 : relative à la
  distribution du corpus, jamais absolue.** Le corpus existe (20 listes), il est mesuré par
  `app:deck:baseline`, et la forme retenue est un **rang dans une distribution** : « 18ᵉ sur
  20 » avec ses cinq statistiques d'ordre affichées à côté, ce qui satisfait §15.3 par
  construction — le seuil est toujours visible parce qu'il voyage avec la valeur. Cela rejoint
  ce que pose `KPI_INDEX.md` : aucune couleur tant qu'aucun seuil n'existe, et le seul seuil
  légitime aujourd'hui (`consistencyThreshold`) est une hypothèse d'appelant, affichée comme
  telle dans le bandeau de paramètres.

  Ce qui reste refusé, et le restera : traduire ce rang en « bon » ou « risqué ». Aucune règle
  ne fournit l'échelle, donc la charge utile ne porte ni `severity`, ni couleur, ni note — un
  test vérifie cette absence. La coloration reste donc **hors sujet** pour les valeurs
  elles-mêmes ; ce qui peut se colorer un jour est la **position**, et seulement quand elle est
  montrée avec son dénominateur. Voir
  `src/Plugin/Riftbound/document/deck-analyse/corpus-baseline.md`.

  Question qui reste ouverte, elle : **quels champs méritent d'être situés à l'écran.** 680
  champs sont distribuables, 220 d'entre eux ne distinguent aucun deck, et les afficher tous
  ferait un mur. C'est une décision de design, pas de mesure — non tranchée.
- **Cadence de publication d'Observable Plot** (§12.8) — 0.6.17 date de février 2025. Réévaluer
  au moment de l'intégration : si le projet reste sans publication, uPlot (canvas, 21 Ko) ou un
  rendu maison redeviennent les options par défaut.
- **Sélection de la carte observée** (§12.7) — plusieurs KPI (1, 2, 3, 10…) répondent *pour une
  carte donnée*. Le tiroir propose un sélecteur, mais l'entrée par défaut n'est pas tranchée :
  la carte survolée dans la liste ? la plus chère ? la moins consistante ? À décider une fois
  l'usage réel observé.
- **Liste fermée des intentions** (§11) — le registre est extensible par classe taggée
  `app.card_intent` ; le sélecteur d'intention doit donc être alimenté dynamiquement, pas codé en
  dur dans le template.
- **Index des règles de définition des 891 termes en gras** (§12.5) — le lien terme → règle de
  définition n'est pas dérivable mécaniquement : `**Battlefield**` apparaît 106 fois, mais rien
  ne marque *laquelle* de ces occurrences le définit. Table à construire, probablement à partir
  des sous-titres nus de `RULES_INDEX.md`. D'ici là, un terme sans définition connue reste en
  gras simple — jamais un lien mort.
- **Ventilation par domaine des KPI** — les petits multiples de §12.4 supposent que chaque carte
  n'appartient qu'à un domaine. Les cartes bi-domaine (`Vi Destructive` : Fury + Order) ne sont
  pas encore arbitrées : compter dans les deux facettes, ou créer une facette « multi » ?
- **Densité en mobile** — la grille de §5.4 est conçue pour un écran large. Le comportement des
  tables de KPI sous 768 px (scroll horizontal, empilement en fiches, colonnes masquées) n'est
  pas tranché. Hypothèse de travail : scroll horizontal avec première colonne figée, car les
  colonnes de KPI n'ont pas de hiérarchie permettant d'en masquer certaines.
- **Version de Bootstrap effectivement en place** — ce document cible 5.3. Sur 5.0–5.2, les
  variables de composants (`--bs-btn-*`, `--bs-card-*`) sont partielles et §7.3 ne s'applique
  qu'en partie ; vérifier avec `npm ls bootstrap` avant l'étape 5 de la migration.

---

## Sources d'inspiration

- Vladimír Vilimovský — *Cyberpunk 2077 — User Interface*, [partie 1](https://www.behance.net/gallery/118663901/Cyberpunk-2077User-Interface-(Part-1)) et [partie 2](https://www.behance.net/gallery/133185623/Cyberpunk-2077User-Interface-(Part-2))
- [Cyberpunk 2077 — UX/UI Critique, Interface In Game](https://interfaceingame.com/articles/cyberpunk-2077-ux-ui-critique/) — source des contre-exemples de §1 et §9.4
- [Fonts In Use — Cyberpunk 2077](https://fontsinuse.com/uses/60926/cyberpunk-2077-video-game) — Rajdhani et Orbitron
- [Pixso — Cyberpunk UI](https://pixso.net/tips/cyberpunk-ui/)
- [Riftbound: Domain — League of Legends Wiki](https://wiki.leagueoflegends.com/en-us/Riftbound:Domain) — couleurs des six domaines
