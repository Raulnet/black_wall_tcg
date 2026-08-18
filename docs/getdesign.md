# Guide de design — thème *Neon Rift* (Bootstrap 5.3)

> État : **socle implémenté** — étapes 1–8, 8bis, 11–13, 12bis, 13qua et 13ter du plan §18.
> Restent ouverts : le rail latéral (§9.2), le **plateau** (§12.9, étape 13qui), la **mise en
> place** (§12.11, étape 13sex), les onglets secondaires de la fiche de deck (§9.4, §12.3), la
> recherche par besoin (§11) et les petits multiples par domaine (§12.4).
> Le **jeu courant** de §8.2 n'est plus une hypothèse : il est en session
> (`Core\Game\Context\CurrentGame`), le sélecteur de la navbar le fixe et les écrans
> rattachés à un jeu l'appliquent par défaut. Le rail latéral §9.2, qui l'attendait, devient
> faisable.
> **Mise à jour du 2026-08-12 — quatre corrections et une section neuve**, portées depuis le relevé
> `getdesignupdates20260812.md` fait en validant `boardgame_ux.md` contre le dépôt :
> **(1)** §12.12 ne parle plus d'`events[]` ni de `SnapshotStore` — `POST /advance` fait un pas par
> appel, chaque pas écrit son snapshot dans `game_snapshots`, et la suite des états *est* le flux ;
> **(2)** l'inventaire des producteurs d'`awaiting.kind` sort du document, `AwaitingKind::producers()`
> fait foi (le tableau kind → composant, lui, reste la référence) ;
> **(3)** la bande de phases passe de sept à **six** — un Cleanup est une Outstanding Task
> (318, 319, 322), pas une position du tour ; `turn-indicator.html` est corrigé ;
> **(4)** le Rune Pool se vide **à l'entrée en Main Phase** (167, 316.3) et **en fin de tour**
> (317.2.d), pas « à chaque Cleanup » — la 323 ne vide aucun pool.
> S'y ajoutent **§12.13** et la **section 30 du thème** : les huit composants du plateau interactif
> que la spec annonçait sans qu'aucune classe ne les porte (épreuve `board-kit.html`), et
> l'arbitrage explicite entre ce document et `boardgame_ux.md` (encadré en tête de §12.9) — la
> forme ici, le comportement là-bas, aucune fusion.
>
> **Complément du même jour, sur réception de l'enum `Phase`** : six cases confirmées
> (`awaken · beginning · channel · draw · main · ending`), et la question du `step` est tranchée
> — `Phase::steps()` ne nomme que **quatre pas sur deux phases**, donc le pas s'écrit en suffixe du
> segment allumé plutôt qu'en seconde bande (§12.9).
>
> **Mise à jour du 2026-08-13, sur réception de l'enum `AwaitingKind`** : les neuf valeurs de §12.12
> sont exactement celles du code, `producers()` en rend trois, et la question « `AwaitingKind` et
> `DecisionRequest.type` sont-ils le même enum ? » est tranchée — **non**, ils coupent à deux
> niveaux, table de correspondance en §12.12. Deux corrections en sortent : **`rule()` cite 756 et
> 750 là où il faut 355.8 et 355.3** (les deux règles existent mais disent autre chose — c'est la
> puce `.rb-ruleref` qui devient trompeuse), et l'état **Pending** de §12.13 gagne son ancrage,
> `354.2`. Il reste **deux** écarts, tous deux suspendus à la classe de projection : `seq` contre
> `gameVersion`, `awaiting` contre `decision`.
>
> **Ajout du 2026-08-13 — §14.2 développée et la section 31 du thème** : les toasts avaient cinq
> lignes, ils ont maintenant leur spécification et leur épreuve (`toast.html`). Quatre niveaux, et
> **deux comportements** : ce qui demande une action ne disparaît pas tout seul (WCAG 2.2.1). Le
> reste tient dans le tableau **« ce qui n'est PAS un toast »** — dont le **409 sur un `seq`
> périmé, qui doit être silencieux** : l'utilisateur n'a rien fait de mal et l'état qu'il voit est
> déjà le bon.
>
> Mise à jour du 2026-08-10 — resynchro partielle, en trois passes le même jour : la source
> a apporté **§15.10bis** (effets de carte) + l'épreuve `card-fx.html`, puis **§12.11** (mise en
> place) + `setup.html` + la **section 28 du thème**, puis **§12.12** (contrat d'état) +
> `game-state.html`. Le thème a été recopié intégralement — son
> diff est purement additif, 128 lignes ajoutées, rien de retiré. Du **texte** de la source,
> **rien d'autre que ces deux sections n'a été repris** : le reste de sa copie réintroduisait les
> numéros de règle `r.173 / r.169 / r.160`, le main deck à `40/40`, le trou `194.2.b` refermé et
> une arborescence `assets/` que ce projet n'a pas ; §12.3 et §19 disent depuis longtemps qu'il
> faut les rejeter à chaque copie.
>
> **§12.12 est une étude, et cinq de ses projections étaient fausses** — le workflow posé sur
> `Boardgame` plutôt que sur `GameSession`, cinq places de cycle de vie au lieu de trois, une garde
> métier dans le Core, des routes `/api/game/{id}` que ce projet n'a pas, et une graine
> hexadécimale accompagnée du `rngDrawCount` retiré en 1.1. Toutes sont corrigées **dans** la
> section, chacune dans son encadré, et rejoignent la liste des choses à rejeter à chaque copie. Ce
> qu'elle affirme sur le fond — **deux machines, pas une** — tient et commande l'implémentation.
> Les deux places écartées (`draft`, `abandoned`) sont nommées dans `.agent/roadmap.md`.
>
> **Les symboles ne sont plus une hypothèse** (§2.4bis, étape 12bis) : `public/icons/domains/`
> et `public/icons/types/` sont en place, `rb-sym.css` et `rb-type.css` sont chargés par
> `base.html.twig` (qui explique pourquoi `rb-domain.css`, lui, ne l'est pas), et
> `card/_domains.html.twig` / `card/_types.html.twig` les rendent. Une seule pièce manque, et
> §20 la nomme : **l'icône `Rune`**.
>
> **Le plateau est spécifié, il n'est pas rendu.** §12.9 et les sections 27 / 27.b du thème
> existent — `.rb-bd*`, la case terminale, les trois variantes de piste de score — mais
> **aucun template ne les utilise** : `templates/session/play.html.twig` reste un shell de
> panneaux `.rb-frame` qui charge son état par `GET /api/sessions/{id}/state`. C'est l'étape
> 13qui, et elle est entière. Le pendant Riftbound de §12.9, celui qui porte les numéros de
> règle, vit dans `src/Plugin/Riftbound/document/boardgame.md` — les deux documents doivent
> rester d'accord sur la case terminale.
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
> `public/css/{rb-sym,rb-type}.css` (les symboles §2.4bis),
> `public/css/fonts.css` + `public/fonts/` (polices auto-hébergées, régénérées par
> `tools/design/fetch-fonts.py`), et les maquettes servies par l'application :
> `/design/demo.html`, `/design/home.html`, `/design/deck.html`, `/design/rules.html`,
> `/design/kpi.html`, `/design/form-kit.html`, `/design/nav-table-kit.html`,
> `/design/score-rail.html` (la piste de score, §12.9), `/design/card-fx.html`
> (les effets de carte, §15.10bis) et `/design/game-state.html` (le contrat d'état, §12.12).
> `tools/design/contrast.py` est **absent du dépôt** : la table §3 est reprise telle
> quelle, non revérifiée ici.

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

| Domaine | Couleur du jeu | Token | Hex | Contraste `/void` |
|---|---|---|---|---|
| Fury | rouge | `--rb-domain-fury` | `#FF4D5E` | 6,24:1 |
| Calm | vert | `--rb-domain-calm` | `#3DE38C` | 12,12:1 |
| Mind | bleu | `--rb-domain-mind` | `#4DA8FF` | 8,06:1 |
| Body | orange | `--rb-domain-body` | `#FF9A3C` | 9,59:1 |
| Order | jaune | `--rb-domain-order` | `#FCEE0A` | 16,76:1 |
| Chaos | violet | `--rb-domain-chaos` | `#C77DFF` | 7,53:1 |

**La collision Order / primary est structurelle**, pas un accident de palette : le jaune est à la
fois l'accent identitaire de *Cyberpunk 2077* et la couleur du domaine Order. Deux façons de la
résoudre, il faut en choisir une et s'y tenir :

- **Retenue ici** — le jaune reste l'action, et **un badge de domaine n'est jamais un aplat** :
  toujours contour + symbole. Aucun badge ne peut alors être confondu avec un bouton, quelle que
  soit sa couleur.
- Alternative — basculer `--rb-primary` sur le cyan et laisser le jaune aux domaines. Plus sûr,
  mais l'identité visuelle s'affaiblit nettement.

**Le symbole est obligatoire, la couleur est un renfort.** `Resources/Knowledge/SymbolDictionary.json`
existe déjà et fait autorité sur le rendu des symboles : un badge de domaine affiche le symbole
*et* la couleur, jamais la couleur seule. C'est ce qui rend l'interface utilisable en deutéranopie
(Fury/Calm/Body se confondent) et en impression noir et blanc — et c'est décisif dans une grille
de 950 cartes filtrable par domaine.

### 2.4bis Filière des symboles

Domaines (§2.4) et types de carte (§15.5bis) partagent **une seule filière**, et c'est ce qui
permet de les mélanger sur une même ligne sans que rien ne jure. Elle vaut pour toute famille
d'icônes ajoutée plus tard.

| Règle | Pourquoi |
|---|---|
| Source officielle **64 × 64** minimum | Une source en 17 × 17 produit un tracé mou une fois redessiné ; le passage en 64 × 64 a réglé la netteté sans rien changer d'autre |
| **Tracé unique**, `viewBox="0 0 24 24"` | Un seul chemin par symbole : pas de groupe, pas de masque, rien qui casse à la mise à l'échelle |
| **`currentColor`**, aucune couleur dans le fichier | Le symbole hérite de son contexte — c'est ce qu'aucune autre solution ne fait sans contournement (§12.2) |
| **Fidélité mesurée**, IoU ≥ 0,977 contre la source | Un redessin se vérifie, il ne s'apprécie pas |
| **Confusabilité mesurée** par recouvrement de masses | Deux symboles trop proches se détectent avant la mise en production, pas après |
| **Plancher 14 px** | En deçà, le tracé ne se distingue plus de son voisin |

**Le recouvrement de masses est la mesure qui décide du libellé.** Deux repères relevés :
`mind` / `chaos` est à **0,57** — la paire de domaines la plus proche ; `Legend` / `Champion`
est à **0,71 à 12 px et 0,69 à 32 px**, et l'écart ne se creuse pas quand on agrandit. Une paire
au-dessus de ~0,65 ne se distingue pas par la forme seule : **elle exige un libellé**, ou une
seconde dimension qui la départage.

C'est cette mesure, et non un jugement à l'œil, qui explique pourquoi les domaines peuvent parfois
se passer de libellé (la couleur les départage, §2.4) et pourquoi les types ne le peuvent
jamais (ils sont achromatiques, §15.5bis).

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
| **Plateau** | **dérivée** | tout en `calc(--bd-h × n / 900)` — aucune valeur en px (§12.9) |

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
<link rel="stylesheet" href="/assets/css/theme-neon-rift.css">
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
| I | **Plateau** | Partie en cours | Cadre 16/9 piloté par une seule variable — **hors du shell** (§12.9) |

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
  alignés sur la hauteur d'x. Jamais d'emoji (rendu dépendant du système), jamais d'image à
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

Les numéros ci-dessus ont été **relus dans `RiftboundCoreRules_en_EN.md`** (2026-08-03, revérifiés
le 2026-08-09) et remplacent les `r.173 / r.169 / r.160 / r.101.2` de la rédaction initiale, qui
ne correspondaient à aucune règle du document. **La source hors dépôt les réintroduit à chaque
resynchro** — c'est le premier endroit à revérifier après une copie. Trois écarts comptent plus
que le renumérotage :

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
   **les algorithmes de graphe** que `PROJECT_GUIDELINES.md` §5.5 exige (Tarjan SCC pour la
   détection de cycles, plus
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
`PROJECT_GUIDELINES.md` §5.5 demande explicitement une détection de cycles par Tarjan SCC, la
bibliothèque supprime du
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

### 12.9 Plateau de jeu (archétype I)

Spécification de référence : `document/boardgame.md`. Implémentation : `.rb-bd*`, section 27 de
`theme-neon-rift.css`. Cette section ne redit pas la géométrie — elle pose ce que le plateau
doit au reste du système.

> **Lequel fait foi, de ce document ou de `boardgame_ux.md` ? Les deux, sur deux objets
> différents — et aucun n'absorbe l'autre.**
>
> **`getdesign.md` fait foi sur la forme** : tokens, contraste, formes, vocabulaires fermés, quel
> composant rend quel état. **`boardgame_ux.md` fait foi sur le comportement** : ce que le front a
> le droit de savoir, quand il doit s'arrêter, ce qu'il ne doit jamais exposer, dans quel ordre les
> choses arrivent. Ses règles `RFT-UX-001…015` sont **normatives et gagnent** dès qu'elles portent
> sur une séquence d'interaction ; §12.9, §12.12 et §12.13 s'y conforment plutôt que de les redire.
>
> **Pourquoi pas de fusion.** `boardgame_ux.md` est un document de *conformité* — niveaux
> REQUIS/RECOMMANDÉ/OPTIONNEL, phasage V1/V1.5/V2. C'est un autre genre : un phasage est daté par
> nature, et l'absorber mettrait dans ce document une chose qui doit lui survivre. À l'inverse, y
> déverser la palette et les chamfers ferait de la spec UX un second système de design, et un
> système de design en double diverge — c'est le raisonnement de §12.13 sur le CSS de page, un cran
> plus haut.
>
> **La couture est vérifiable, et c'est ce qui la rend tenable.** Une règle `RFT-UX-*` qui nomme
> une couleur ou une forme est mal placée : elle relève d'ici. Une règle d'ici qui décrit une
> séquence d'interaction est mal placée : elle relève de là-bas. Quand les deux décrivent le même
> objet — la chaîne, le paiement, la main — **le comportement vient de `boardgame_ux.md`, le rendu
> vient d'ici**, et §12.13 est écrit dans cet ordre. Une contradiction franche entre les deux n'est
> pas à arbitrer au cas par cas : c'est un bug dans l'un des deux, à inscrire en §20.

#### Le plateau sort du shell

C'est le seul écran du produit qui **ne vit pas dans `.rb-shell`** (§8.2). Pas de rail latéral,
pas de fil d'Ariane, pas de `.rb-pagehead` : une partie en cours occupe la fenêtre, et chaque
élément de chrome lui vole de la hauteur — donc de la taille de carte, puisque tout dérive de
`--bd-h`. Une navbar réduite suffit à garder la sortie et le contexte de jeu.

La hauteur consommée par ce chrome est **paramétrée**, `--bd-chrome`, et non écrite en dur :
sinon la hauteur du shell existe à deux endroits et diverge au premier ajustement.

#### Une seule variable libre

> « Le seul paramètre libre est la hauteur de carte `Hc`. Tout le reste en découle. »

C'est le principe le plus réutilisable de cette spec, et il mérite d'être énoncé comme règle
générale du thème : **sur un cadre à ratio fixe, une seule dimension est écrite ; toutes les
autres sont des `calc()` de celle-là**, exprimées en `n / 900` pour qu'on relise dans le CSS les
valeurs du tableau de référence. Aucune largeur en dur ⇒ rien n'est jamais en boîte à lettres.

Corollaire à tenir : **deux gabarits, et rien d'autre** — `5/7` piloté par la hauteur, `*` qui
absorbe la largeur restante. Une troisième catégorie ferait réapparaître les largeurs écrites.

#### Ce que le plateau ajoute au vocabulaire de formes

| Élément | Règle du thème appliquée |
|---|---|
| Étiquette de zone `.rb-bd__tag` | **Derrière** les cartes : elle nomme une case vide, la carte parle ensuite |
| Piste de score | Un score est un **cumul**, pas une position : la piste se remplit jusqu'au nombre atteint. Un jeton dirait « le joueur est ici », faux d'un compteur |
| Case terminale | **Une seule couleur, celle du gagnant**, et le mot **FIN** : l'état terminal se dit, il ne se déduit pas d'une teinte. Le motif avancé — « le second ne l'atteindra jamais » — est faux au regard de `194.2.b`, d'où l'état contesté qui manque encore (encadré §12.9) |
| Pioche vide | La case **reste** et se voit vide (trait pointillé). Une zone ne disparaît pas parce qu'elle est vide |
| Rune épuisée | **Couchée**, pas grisée (415.1.a) — une conséquence de règle, pas un choix de rendu |
| Chevauchement | Borné à 60 % de la carte : en deçà, une ligne ne dit plus ce qu'elle contient |

Le chevauchement mérite d'être noté comme **la bonne réponse au débordement dans une zone de
jeu** : réduire `Hc` déplacerait tout le plateau, et un défilement cacherait de l'information
publique (107.1.d). C'est le même raisonnement qu'en §10.5 contre le défilement infini — cacher
pour faire tenir est toujours le mauvais arbitrage quand l'information est publique.

#### Écarts au thème relevés à la promotion

Trois corrections ont été apportées en promouvant `.rb-bd*` dans le thème. À reporter dans la
maquette :

1. **Halo permanent sur la case terminale.** `box-shadow: var(--rb-glow-primary)` était appliqué
   en permanence. §2.5 : « le halo signale l'état actif, pas l'importance — jamais en
   permanence ». Il ne s'allume plus que sur `.is-reached-*`.
2. **Orbitron sur le `8`.** `var(--rb-font-display, …)` sur `.rb-bd__goal-n`. §4 : « jamais de
   données en Orbitron » — et 8 est une valeur, altérable (194.3.a). Passé en JetBrains Mono.
3. **Chemins d'images en dur dans le CSS.** `url(../../public/images/…)` liait le thème à
   l'arborescence de l'application. Remplacés par `--bd-back-main` / `--bd-back-rune`, fournies
   par le template — le thème ne connaît aucun chemin de fichier.

Un quatrième point n'est pas un écart mais une dette à surveiller : le plateau porte **une
soixantaine de `clip-path`**, alors que §5.2 pose que « sur une table de 500 lignes, ne pas
chamfrer ». Soixante tient largement ; mais les zones `*` n'ont pas de plafond, et une base à
trente permanents ferait grimper le compte. Si le rendu se dégrade, **le chamfer des cartes en
flux est la première chose à retirer** — pas la taille de carte.

#### Piste de score — le vocabulaire de forme

**Diagnostic : la piste de base étiquette ses seize cases.** Ce n'est pas un manque de couleur
qui la rend terne, c'est l'absence de hiérarchie — seize chiffres de même poids, et le score,
seule information qui compte, ne se lit pas plus vite que les graduations. C'est l'anti-patron
« un nombre sur chaque donnée » que §12.4 refuse sur les graphes ; il ne devient pas acceptable
parce qu'on l'applique à une piste.

Comparaison des sept traitements : **`/design/score-rail.html`**. Aucun ne change la palette ni les
règles ; ils changent la forme et **ce qui est étiqueté**.

| Variante | Forme | Étiquetage | Apport |
|---|---|---|---|
| V1 — actuelle | Rectangles pleins | Toutes les cases | Référence, sans hiérarchie |
| V2 — chevrons | Chevrons vers la case terminale | Toutes | La **direction** de la progression, sans une couleur de plus |
| V3 — barre + tête | Aplat continu, relief sur la tête | 0, seuil, valeur | Le score se lit **sans compter** |
| V4 — barre numérotée | Barre continue (V3) + numérotation complète (V1) | Toutes, la tête agrandie | La position se voit sans lire, le chiffre reste pour le détail |
| V5 — chevrons + écart | Chevrons + crochets d'angle sur la tête | Valeur courante et écart | Direction, tête lisible, et l'écart entre joueurs |
| V6 — segments | Segments biseautés + repère à mi-course | Toutes | Vocabulaire de jauge ; le repère à 4 permet de comparer les deux joueurs |
| **V7 — segments, tête seule** | Segments biseautés, **sans** repère de mi-course | Toutes, la tête agrandie | **Retenue.** V6 débarrassée de son seul élément non porteur : une seule chose capte l'œil |

**Pourquoi V7.** C'est V6 débarrassée de ce qui ne portait rien. Le repère de mi-course supposait
qu'on veuille comparer les deux joueurs à mi-parcours ; en pratique **l'écart se lit en regardant
les deux têtes**, pas en cherchant une marque à mi-hauteur — et il ajoutait une marque de plus
dans une piste qui en avait déjà trop. Retiré, il ne manque pas.

Reste ce qui porte : le vocabulaire de **segments**, dont les biseaux et les gouttières donnent à
la piste une texture que la barre continue n'a pas, et la surbrillance **réservée à la seule case
courante**. Une seule chose capte l'œil sur toute la hauteur du plateau, et c'est le score.

**Les cases franchies gardent une teinte atténuée**, et ce n'est pas négociable : sans elles le
cumul disparaîtrait, et une piste qui n'affiche que la position redeviendrait un jeton — ce que
§12.9 refuse depuis le début.

**V4 reste le repli** si la numérotation doit primer sur la texture : barre continue, tous les
chiffres, tête en relief. Elle ajoute de la lisibilité sans rien retirer, là où V7 assume de
retirer une marque.

Implémentation additive, trois modificateurs indépendants : **`.rb-bd__rail--seg`** (V7,
retenue), **`.rb-bd__rail--bar`** (V4) et **`.rb-bd__rail--chevron`** (V5), avec `.is-head` sur
la case du score courant, `.is-labelled` sur celles qui gardent leur numéro, et `.rb-bd__gap`
pour l'écart. La piste de base reste valide — rien ne casse si aucun modificateur n'est posé.

**La case terminale** utilise `.is-won-p1` / `.is-won-p2` (une seule des deux, jamais les deux) et
porte `.rb-bd__goal-end` pour le mot « FIN ».

> **Trou connu, relevé le 2026-08-09 en relisant le règlement — il ne se referme pas par une
> teinte.** « Le second ne l'atteindra jamais » n'est pas vrai : `194.2` exige le seuil **et**
> plus de points que tout adversaire, `194.2.a` tranche entre deux joueurs au-dessus du seuil
> par le nombre de points, et `194.2.b` conclut que **s'ils sont à égalité, la partie
> continue**. Deux joueurs peuvent donc être sur la case terminale sans que personne n'ait
> gagné — c'est un état atteignable, pas une hypothèse (§20 l'a longtemps rangé comme telle).
> Conséquence : le vocabulaire livré ici ne sait pas le représenter, puisque `.is-won-p1` et
> `.is-won-p2` s'excluent et que le mot « FIN » annoncerait une fin qui n'a pas lieu. Il
> **manque un troisième état, contesté**, et il est réservé à l'étape 13qui. Le thème n'est
> pas modifié pour l'occasion (`.agent/frontend.md` : il se resynchronise, il ne s'édite
> pas) ; le manque est nommé ici plutôt que masqué, et `src/Plugin/Riftbound/document/
> boardgame.md` porte le même avertissement à côté de la règle.

**Ce qui a été écarté, et pourquoi.** Pas de dégradé ni de lueur permanente (§2.5 : le halo
signale l'état actif — il n'apparaît qu'à la fin de partie). Pas de glitch ni de scanlines : le
plateau est une zone de données et §16 les y interdit. Pas d'animation de remplissage : le
registre du thème est mécanique, et une barre qui se remplit en fondu retarde la lecture d'un
score qui vient de changer. Si une transition est voulue, c'est 90 ms, linéaire, sur la couleur
seule.

**Le compteur reste un cumul dans toutes les variantes** : à 5 points, on a franchi 0 à 5. Un
jeton unique dirait « le joueur est ici », ce qui est faux d'un compteur — c'est le seul point
sur lequel aucune variante ne transige.

#### Indicateur de tour — trois repères, pas un

Épreuve : **`turn-indicator.html`**. Composants : `.rb-turnbar`, `.rb-phase`,
`.rb-bp.is-turn`, `.rb-bp.has-priority`, `.rb-bd__hand`, `.rb-turnbar__state`.

> **La bande de phases en compte six, et un Cleanup n'en est pas une.** La première épreuve en
> montrait sept ; la question est tranchée sur relecture de la 318 (2026-08-12, `docs/tasks/task-05`).
> Un Cleanup est une **Outstanding Task** déclenchée après chaque Move, chaque résolution et chaque
> transition (319.1, 319.2), répétée jusqu'au point fixe (322) : il peut s'en produire dix dans un
> tour comme aucun, et il n'a pas de place dans l'ordre. Le dessiner en septième segment ferait lire
> « après Ending vient Cleanup », ce que le règlement ne dit nulle part.
>
> **La bande rend l'enum, et l'enum ne bougera pas** : `Awaken · Beginning · Channel · Draw · Main ·
> Ending`. Si un Cleanup doit se voir un jour — il n'est pas certain qu'il le doive — c'est un
> indicateur transitoire du bandeau, jamais un segment de la bande. Même distinction qu'entre une
> position et un événement, déjà tranchée pour la piste de score.
>
> **Vérifié sur l'enum le 2026-08-12** (`App\Plugin\Riftbound\Game\Phase`) : six cases,
> `awaken · beginning · channel · draw · main · ending`, dans cet ordre. Le commentaire de l'enum
> ajoute la raison pour laquelle on pouvait croire à sept ailleurs : **« Start of Turn » (315) est
> un intitulé de regroupement, pas une phase** — ses quatre enfants sont les phases réelles.

#### Le pas (`Step`) vit dans le segment, pas dans une seconde bande

`Phase::steps()` rend **quatre pas nommés répartis sur deux phases** : Beginning → *Beginning Step*
(315.2.a) et *Scoring Step* (315.2.b) ; Ending → *Ending Step* (317.1) et *Expiration Step* (317.2).
Awaken (315.1), Channel (315.3) et Draw (315.4) n'ont qu'une Outstanding Task sans pas nommé, et
Main « *has no defined structure* » (316.5). UX §10 exige pourtant le `step` dans la vue : il faut
donc bien le rendre, mais pas n'importe où.

**Deux raisons de le mettre dans le segment courant.** La première est arithmétique : une bande
dédiée serait **vide quatre fois sur six** — exactement le défaut qui fait disparaître une bande
d'état permanente (encadré ci-dessus). La seconde est logique : **un pas est un enfant de la phase,
pas son frère.** Le sortir en second niveau referait, un cran plus bas, l'erreur du septième
segment Cleanup. Il s'écrit donc en suffixe du segment allumé, en registre discret
(`.rb-phase__step`, corps de texte, pas de capitales) : le pas *qualifie*, il n'annonce pas.

**Et il mérite d'être rendu, parce que les quatre pas nommés sont exactement les moments où une
quantité visible du plateau bouge.** Le Scoring Step est celui où le Turn Player marque
(315.2.b → 467) : c'est là que la piste de score avance. L'Expiration Step est celui où le Rune
Pool se vide (317.2.d) : c'est là que `.rb-bd__res` retombe à `0`. Un joueur qui ne voit pas venir
ces deux pas voit deux compteurs changer sans cause apparente — c'est le même argument que « vidé,
il affiche `0`, jamais `—` », déplacé d'un cran en amont.

> **Les pas de Combat ne sont pas dans l'enum, et c'est cohérent.** 463 décrit bien des steps, mais
> un Combat **survient** pendant la Main Phase à la suite d'une Discretionary Action (316.6, 316.7) :
> il n'est pas une position du tour. Le plateau le rend par l'**emphase** de §12.13, pas par la
> bande. Même frontière que pour le Cleanup — la bande rend ce qui a une place, le reste se dit
> autrement. Le fait que l'enum `Step` ne les porte pas est une confirmation, pas un oubli.

> **Redondance assumée, et à ne pas « corriger ».** Le premier pas de Beginning s'appelle *Beginning
> Step*, ce qui affiche `BEGINNING · Beginning`. C'est laid et c'est juste : ce sont les noms du
> règlement, et RFT-UX-015 impose le vocabulaire officiel. Le raccourcir en le masquant ferait
> disparaître la distinction avec le Scoring Step, qui est précisément celle qui compte.

> **Effet de bord à surveiller en situ.** La bande est calée à droite (`margin-left: auto`) : quand
> le pas apparaît, le segment s'élargit et toute la bande glisse vers la gauche, deux fois par tour.
> Non observable hors du chrome réel. Si ça gêne à l'usage, le remède tient en une ligne — ancrer
> la bande à gauche d'un emplacement de largeur fixe — et non en supprimant le pas.

**« À qui le tour » et « qui peut jouer » sont deux choses différentes**, et c'est le règlement
qui les sépare : 312.2.d fait passer la priorité au joueur suivant dès qu'une chaîne existe —
donc **l'adversaire peut avoir la main pendant votre tour**. Un indicateur unique qui dit « Tour
de J1 » devient faux à chaque échange, c'est-à-dire souvent.

| Repère | Règle | Change | Traitement | Où |
|---|---|---|---|---|
| **Le tour** | 315+ | 1× par tour | Liseré 2 px au bord **extérieur** du BoardPlayer, couleur du joueur | Plateau, ambiant |
| **La main** (priorité) | 312 | plusieurs fois par tour | **Crochets d'angle** `--rb-primary` + puce `.rb-bd__hand` | Plateau, net |
| **L'état** | 310 | à chaque chaîne | Bande, **seulement hors Neutral Open** | Bandeau de tour |
| Focus | 313 | en Showdown | Un mot dans la puce — 313.2 le fait impliquer la priorité | — |

**Le bandeau vit dans le chrome, la main vit sur le plateau.** Tout le plateau dérive de
`--bd-h` : lui prendre une bande de 32 px réduit la taille de toutes les cartes. Le bandeau de
tour va donc dans la navbar réduite du mode partie, où il ne coûte rien. La main, elle, change
plusieurs fois par tour et **commande l'action** — la chercher en haut de l'écran à chaque
passage de priorité serait un aller-retour permanent.

**Pourquoi des crochets pour la priorité, et pas un second liseré.** Deux liserés de bord se
confondraient : il faudrait mémoriser lequel dit quoi. Les crochets d'angle sont déjà le
« celui-ci » du système (§5.3 — sélection de carte, tirage de battlefield), et `--rb-primary` est
son accent d'action, ce qu'est exactement la priorité. Le vocabulaire existait.

**La main hors de son tour se dit.** Quand la priorité est chez le joueur dont ce n'est pas le
tour (312.2.d), crochets et puce passent en `--rb-warning` et la puce porte « hors tour ». C'est
le cas que l'indicateur existe pour rendre lisible : il ne doit pas se déduire d'une absence de
liseré.

**La bande d'état n'apparaît que hors Neutral Open.** C'est l'état par défaut — il n'a rien à
annoncer, et une bande permanente devient invisible en trois tours. Elle sort quand la situation
restreint ce qui est jouable, et **les cartes non jouables s'atténuent alors** (309.1.a,
308.1.a). Cette atténuation est de l'**information**, pas un effet : elle survit à
`prefers-reduced-motion`, contrairement à toute la famille C de §15.10bis.

**« L'IA calcule » n'est pas « votre tour mais rien ne marche ».** Quand `awaiting.kind` vaut
`none` (§12.12), le bandeau porte `.rb-bd__waiting`, une barre indéterminée. Un plateau muet
pendant deux secondes se lit comme un bug — c'est la première chose qu'on signale sur un jeu au
tour par tour.

> **Collision de noms rencontrée à l'implémentation.** `.rb-bd__state` était déjà pris par le
> résumé textuel accessible du plateau (section 27), en `width: 1px; clip-path: inset(50%)`. La
> bande d'état réutilisant ce nom se retrouvait écrasée à 24 × 4 px **tout en restant
> `display: flex`** : les styles calculés la disaient visible, l'écran non. Elle s'appelle
> `.rb-turnbar__state`, ce qui dit aussi où elle vit. À retenir pour tout ajout au préfixe
> `.rb-bd__` — c'est le namespace le plus chargé du thème.

#### Accessibilité — le manque principal de la maquette

Un plateau est, pour un lecteur d'écran, une image de soixante `div`. Trois obligations, aucune
n'étant satisfaite aujourd'hui :

1. **Un résumé textuel de l'état** (`.rb-bd__state`), qui est au plateau ce que la table est à un
   graphe (§15.4) : scores, contenu de chaque zone, unités par champ de bataille. En
   `visually-hidden` par défaut, affichable. Sans lui, l'état de la partie est inaccessible.
2. **Une seule entrée dans l'ordre de tabulation.** Tabuler soixante cases est hostile : patron
   de grille — `role="grid"`, un `tabindex="0"` roving, les flèches déplacent le curseur.
   C'est le même patron qu'une table de données, et les cases *sont* une grille.
3. **`aria-live="polite"`** sur le résumé pour les changements d'état (un score qui monte, une
   carte jouée). Poli, jamais `assertive` : une partie produit beaucoup d'événements.

Rappel du point 2 de §17 : le domaine d'une rune ne peut pas reposer sur la couleur seule — le symbole de
`SymbolDictionary.json` doit apparaître sur la carte, y compris couchée.

#### Le Rune Pool manque, et il manque vraiment

> « Ce n'est pas une zone (rien n'y réside), c'est le réservoir d'Energy et de Power qu'un joueur
> dépense (166.2) et qui se vide à chaque Cleanup (316.3). »

Le compteur `.rb-bd__pool` de la maquette compte les **runes couchées** — ce n'est pas la même
chose, et son libellé « exhausted » le dit bien. Il manque un afficheur de ressources :
`.rb-bd__res`, ancré au bord **extérieur** du BoardPlayer (comme le flux des cartes), deux
valeurs en mono, Energy en `--rb-info` et Power en `--rb-primary`.

> **« À chaque Cleanup » est faux — le pool se vide à deux moments précis.** La 167 et la 316.3
> le vident **à l'entrée en Main Phase** (« *at the start of each player's Main Phase* »), et la
> 317.2.d le vide **en fin de tour**, à l'Expiration Step. La liste des tâches d'un Cleanup — règle
> 323 — ne vide aucun pool. Comme un Cleanup se produit après chaque transition (319), rattacher la
> remise à zéro au Cleanup ferait afficher `0` pendant toute la Channel Phase, c'est-à-dire
> exactement pendant que le joueur constitue son pool.

**Il affiche `0`, jamais `—`.** Même distinction qu'entre `null` et « non calculée » pour `maxUses`
(§12.7) : un tiret dirait « inconnu » là où la valeur est connue et vaut zéro. Et il **remonte à
zéro visiblement** aux deux moments ci-dessus : une ressource qui disparaît sans que rien ne le
signale se lit comme une perte de données.

#### Les zones sans case, et où elles vont

Quatre `ZoneId` n'ont pas de case, et ce n'est pas un oubli — mais chacune a besoin d'un
logement décidé, sinon l'omission se transforme en trou fonctionnel :

| `ZoneId` | Pourquoi pas de case | Où elle va |
|---|---|---|
| `hand` | Privée (108.7, 128) | HUD du joueur, sous le plateau — jamais dans le cadre 16/9 partagé |
| `chain` | Hors plateau (108.1), transitoire | **Surimpression** pendant la résolution, avec la pile visible et l'ordre de passage — spécifiée en **§12.13** (`.rb-chain`) |
| `facedown_zone` | Sous-zone *par* Battlefield, occupation 1 (107.3.a) | Un emplacement **dans** la case, à prendre sur la bande d'unités |
| `banishment` | Hors plateau (108.6), rarement consultée | **Tiroir** (`offcanvas`), comme le point de règle (§12.6) |

`board` n'est pas une zone où une carte se trouve : c'est l'agrégat (rule 107) — rien à dessiner,
et c'est correct.

#### L'asymétrie assumée

La carte de lieu alignée en haut donne **3 places en bande haute contre 4 en bande basse**, et
c'est toujours le même siège qui paie. L'arbitrage — place contre symétrie — a été tranché en
faveur de la place, et la maquette le mesure à l'écran plutôt que de l'affirmer.

**C'est le bon réflexe et il devrait être généralisé** : le panneau « Mesuré dans le navigateur »
compare la géométrie réelle aux valeurs de la spec et marque les écarts. C'est l'équivalent, pour
une mise en page, de `contrast.py` pour la palette (§3) — une vérification exécutable plutôt
qu'une affirmation. Toute future maquette à géométrie contrainte devrait en porter une.

> **Composant manquant relevé à l'usage : le Turn Player (rule 304).** §12.9 spécifie le plateau,
> ses zones et la piste de score, et ne dit **rien** de qui prend le tour — ni `.rb-bd`, ni
> `.rb-bp*`, ni les cases n'ont d'état « c'est à lui ». C'est pourtant la première question qu'on
> pose en reprenant une partie. Le dépôt le rend en attendant, dans `app.css` : un liseré
> `--rb-primary` sur le bord **extérieur** du BoardPlayer (le plateau étant symétrique par
> rotation de 180°, c'est le même bord physique des deux côtés) et un libellé en toutes lettres
> dans le bandeau — §17 interdisant que la couleur porte seule une information. À spécifier à la
> source plutôt qu'à laisser s'installer.

### 12.10 Fiche d'édition et fiche de jeu

Archétype B minimal : en-tête d'objet + compteurs + liste des cartes de l'édition (archétype A
imbriqué). Aucune mise en page spécifique — s'il faut en inventer une, c'est qu'on a un besoin
qui n'est pas décrit ici.

### 12.11 Mise en place de partie (rule 110)

Maquette : **`/design/setup.html`**. Composants : `.rb-setup`, `.rb-steps`, `.rb-draw`,
`.rb-seed`, `.rb-hand`, `.rb-houserule` (section 28 du thème).

#### Le constat qui commande tout

La séquence de la règle 110 fait huit étapes. **Une seule porte une décision.**

| Règle | Étape | Nature | Interface |
|---|---|---|---|
| 101 | Légalité du deck | Contrôle | Aucune — **modale seulement si ça échoue** |
| 111-112 | Legend et Champion en zone | Automatique | Sur le plateau, animée |
| 113 · 485.5 | Battlefield | **Aléatoire** | Modale de révélation |
| 114 | Mélange des deux decks | Automatique | Sur le plateau, animée |
| 115 | Ordre du tour | **Aléatoire** | Modale de révélation |
| 116 | Pioche de 4 | Automatique | Sur le plateau, animée |
| **117** | **Mulligan** | **DÉCISION** | **Modale interactive — la seule** |
| 118 | Début | Automatique | Récapitulatif, un bouton |

> **Une modale par décision, jamais par étape.** Une boîte de dialogue dont le seul bouton est
> « OK » est un ralentisseur, pas une interface. Les étapes automatiques se jouent **sur le
> plateau**, pas derrière un voile : le joueur voit sa Legend se poser et ses decks se mélanger.

**Les huit numéros ci-dessus ont été relus dans `RiftboundCoreRules_en_EN.md` le 2026-08-10**,
et cette fois la source était juste — 113, 114, 115, 116, 117.1, 117.3, 485.5 et 485.7 disent
exactement ce qu'elle leur fait dire. Le contrôle reste obligatoire à chaque resynchro : §12.3
porte la trace de la fois où il ne l'a pas été.

#### Deux écarts avec le règlement, à ne pas implémenter par réflexe

**Le battlefield n'est pas choisi, il est tiré.** 485.5 : « *Each player **randomly selects** one
(1) of their three Battlefields* ». Le choix a eu lieu au **deck-building** — trois battlefields
dans la liste (103.4) — pas au lancement. Une modale « choisissez votre battlefield »
implémenterait une règle qui n'existe pas.

> Précision qui n'est pas dans la source, et qui compte le jour où un second mode arrive :
> **c'est le mode qui rend ce tirage aléatoire, pas le jeu.** 486.5 (1v1 Match) écrit
> « *selects* » là où 485.5 écrit « *randomly selects* » — même geste, décision du joueur dans un
> cas, tirage dans l'autre. Ce projet ne couvre que le Duel, donc l'affirmation tient ; elle
> cesserait de tenir telle quelle en mode Match. À noter aussi que 485.4.a dit « *chosen during
> setup* » quand 485.5 dit « *randomly selects* » : le règlement se contredit dans son propre
> mode, et c'est 485.5, la règle de Setup, qui décrit le geste.

**Personne ne choisit qui commence.** 115 : « *Determine Turn Order using any fair random
method* ». Le mode Duel ne redéfinit aucun First Player — 485.1 à 485.7 couvrent le nombre de
joueurs, le Victory Score, les battlefields, le format et le First Turn Process, rien d'autre
(vérifié) — alors même que 115.1.a prévoit qu'un mode puisse le faire. Ce que le Duel donne, c'est
une Rune supplémentaire au **second** joueur lors de sa première Channel Phase (485.7) : la
compensation du mode, **à la place** du choix. La convention « le gagnant du tirage choisit de
commencer » vient d'autres jeux.

Si cette convention est voulue quand même, elle doit être un **paramètre de mode déclaré comme
règle maison** (`.rb-houserule`), jamais un comportement par défaut. C'est le principe §2.3 de
`PROJECT_GUIDELINES.md` appliqué à l'interface : une hypothèse non adossée à un numéro de règle
s'affiche comme telle.

#### Chaque étape porte son numéro de règle

Le rail `.rb-steps` affiche `101 · 111-112 · 485.5 · 114 · 115 · 116 · 117 · 118`. Une mise en
place qui ne dit pas d'où vient chaque étape est une mise en place qu'on ne peut pas vérifier —
et c'est précisément le moment où une erreur d'implémentation se fige pour toute la partie.
L'étape qui demande une décision est marquée `·choix` : on distingue ce qu'on subit de ce qu'on
décide avant même d'y arriver.

#### Un tirage se constate, il ne se contemple pas

Le joueur n'a **aucune agence** sur 485.5 ni sur 115 : le résultat est déjà calculé quand la
modale s'ouvre. D'où trois règles :

1. **Animation bornée à 600 ms et interruptible au clic.** Faire patienter devant un résultat
   acquis est du temps volé — et le bouton « Passer l'animation » est visible, pas caché.
2. **Les écartés restent affichés, atténués** (`.is-out`). On doit voir ce qui n'a *pas* été tiré,
   sinon le tirage n'est pas vérifiable.
3. **Le tiré porte les crochets d'angle** (§5.3), pas un halo : les crochets disent « celui-ci »,
   un halo dirait « important ».

#### La graine est affichée dès la mise en place

Trois des quatre sources d'aléa du jeu tombent ici — ordre du tour (115), sélection du
battlefield (485.5), mélange des deux decks (114). `.rb-seed` affiche la graine sur chaque écran
de la séquence.

Ce n'est pas du décor de développeur : c'est **la promesse de déterminisme du projet rendue
visible** plutôt qu'affirmée, et c'est ce qui rend la partie rejouable à l'identique (§9 de
`PROJECT_GUIDELINES.md`). Une mise en place qui cache sa graine produit des parties non
reproductibles sans que personne ne le remarque.

> **La source nomme un champ qui n'existe plus.** Elle écrit « `.rb-seed` affiche `rngSeed` et
> `rngDrawCount` » ; `rngDrawCount` a été retiré par `Boardgame` **1.1**, qui l'a remplacé par
> `rngOperationCounts` — un compteur **par opération nommée**, parce que `randomizerFor('shuffle:…')`
> dérive un flux propre à chaque opération. C'est ce qui permet à un snapshot de reprendre sans que
> personne ait à compter combien d'aléa un mélange a consommé. `rngSeed`, lui, existe bien et vit
> sur `GameSession`. L'écran affiche donc **une graine et un compteur par opération**, ou la graine
> seule — jamais un compteur global de tirages, qui donnerait un nombre faux.

#### Le mulligan, seule décision

- Quatre cartes, **jusqu'à deux** écartées (117.1), le compteur `n / 2` toujours visible.
- **« Écartée » n'est pas « défaussée ».** 117.1 dit *set aside* et 117.3 *Recycle* : les cartes
  reviennent au fond du deck. La carte écartée reste donc **affichée et marquée**, elle ne
  disparaît pas — et le libellé dit « Recyclées », jamais « défaussées ».
- Le bouton primaire porte l'action réelle : « Garder cette main » à zéro, « Mulligan de *n* »
  sinon. Jamais « Valider », qui ne dit pas ce qui va se passer.

#### Le récapitulatif n'est pas une politesse

L'étape 118 ne demande rien, mais elle existe pour qu'on puisse **vérifier la mise en place avant
qu'elle devienne irréversible** : battlefield tiré, premier joueur, taille du mulligan, et la Rune
supplémentaire de 485.7 attribuée au bon joueur. C'est le dernier point où une erreur se rattrape
sans rejouer la partie.

#### Ce que le moteur fait déjà, et où l'écran se branche

§12.11 arrive **après** le code, pas avant, et la séquence est déjà découpée exactement là où la
maquette la coupe :

- `RiftboundStartGameSession` — le service que la commande `riftbound:game:init` **et**
  `POST /api/sessions` traversent tous les deux — joue 110 → **116** et s'arrête là. Le snapshot 0
  est donc l'état « quatre cartes en main, rien de décidé » : précisément l'entrée de la modale de
  mulligan. `SessionStatus::Setup` est un état **fini** pour ce qu'il prétend être.
- **117 est une étape de la partie**, appliquée siège par siège sur un `Boardgame` relu depuis un
  snapshot. C'est ce qui rend la modale possible : une mise en place qui aurait pris la décision
  à la place du joueur n'aurait pas été sa partie.
- **118 est hors périmètre** aujourd'hui. Le récapitulatif ci-dessus est donc le premier écran de
  la séquence qui n'a encore rien derrière lui.
- Un siège CPU ne voit jamais cette modale : son `behaviour` nomme une `MulliganPolicy` résolue à
  la création. L'écran de mise en place est la vue d'un siège **humain** ; les autres sièges y
  sont un résultat, pas une attente.

> **`.rb-hand` appartient au mulligan — le plateau a cédé le nom (2026-08-10).** La section 28 du
> thème définit `.rb-hand` / `.rb-hand__card` pour la main de quatre cartes de cet écran : flex,
> cartes de 120 px, bandeau « ÉCARTÉE ». Le dépôt utilisait **les mêmes noms** depuis la veille
> pour un composant sans rapport — la main en éventail du plateau, `position: fixed` avec ses
> cartes en `position: absolute` placées par `hand.js`. Ce n'était pas une gêne théorique : le
> thème est chargé avant, mais sa règle `.rb-hand__card:hover { transform: translateY(-6px) }`
> (spécificité 0,1,1) l'emportait sur le `transform` de `.rb-hand__card` du dépôt (0,1,0), donc
> survoler une carte de la main **d'en face** — la seule qui ne soit pas `.rb-hand--interactive` —
> lui faisait perdre sa place dans l'éventail ; `cursor: pointer` y fuitait aussi.
>
> Le composant du dépôt s'appelle donc **`.rb-bd-hand`** (`public/css/rb-bd-hand.css`), ce qui est
> aussi le nom juste : la main du plateau est un composant du plateau, famille `.rb-bd*` de §12.9.
> C'est le dépôt qui cède, jamais le thème — il se resynchronise, il ne s'édite pas
> (`.agent/frontend.md`) — et la neutraliser dans `app.css` aurait produit une surcharge qui
> désactive la moitié d'un composant du thème, indistinguable d'un oubli à la copie suivante.
> Les variables `--hand-*` gardent leur nom : le thème n'en définit aucune.

### 12.12 Contrat d'état pour le front (§ rule 307-318)

Note d'architecture : **`/design/game-state.html`**. Cette section ne décide pas du moteur — elle
décide **ce que l'interface a le droit de savoir**, ce qui est un sujet de design.

> **C'est une étude, et elle projetait du code qui n'existe pas.** La source a été écrite en
> regardant le règlement, pas le dépôt : cinq de ses affirmations nomment une classe, une place ou
> une route que le code contredit. Elles sont corrigées ci-dessous, chacune dans un encadré comme
> celui-ci, **et il faut les rejeter à chaque copie** — même consigne que §12.3 et §19. Le fond de
> la section, lui, tient entièrement : deux machines, pas une.

#### Le verdict : deux machines, deux tempos

Symfony Workflow est le bon outil pour le **cycle de vie** d'une partie, et le mauvais pour la
**structure du tour**. Les mélanger produit soit un workflow qui explose combinatoirement, soit un
moteur inutilisable dans la recherche de l'IA.

| | Cycle de vie | Structure du tour |
|---|---|---|
| Outil | `state_machine` Symfony Workflow | moteur pur (`enum Phase` + `next()`) |
| Tempo | quelques transitions par partie | des milliers d'états par décision d'IA |
| Persistance | une colonne, un index | rien — dérivé de la donnée |

Trois raisons pour lesquelles le tour n'est pas un workflow, et elles viennent du règlement :

- **L'état du tour est un produit, pas un marking** (310). 308.1 dit « *if a Showdown or Combat is
  in progress* », 309.1 dit « *if a Chain exists* » : deux axes orthogonaux et **dérivés**. Les
  stocker dans un marking duplique une dérivation, et garantit qu'elle se désynchronisera.
- **La chaîne est une pile** (325, 337-340). Un Showdown s'imbrique dans un Combat, qui s'imbrique
  dans une phase. Un state machine n'a ni pile, ni imbrication, ni réentrance : à plat il faudrait
  un état par combinaison profondeur × phase × axe, et la profondeur n'est pas bornée.
- **L'IA simule.** Chaque transition Symfony Workflow passe par le conteneur, le `Registry`, un
  `MarkingStore` et un `EventDispatcher` : parfait à dix transitions par partie, inutilisable à
  cent mille par décision — et §2.1 des guidelines exige une fonction pure et traçable, qu'un
  workflow à écouteurs contredit par construction.

Les phases se succèdent dans un ordre fixe et ne se choisissent pas. La seule qui demande quelque
chose au joueur est **Main**, et 316.5 dit qu'elle « *has no defined structure* » — précisément ce
qu'un state machine ne sait pas modéliser.

> **La source place le workflow sur `Boardgame`. Il va sur `GameSession`.** Elle écrit
> `supports: [App\Plugin\Riftbound\Game\Boardgame]` avec `property: status`, et cela ne peut pas
> fonctionner : `Boardgame` n'est pas une entité Doctrine, rien ne le persiste, et un `marking`
> dessus vivrait **dans le payload du snapshot** — donc rejoué à chaque relecture. Ce ne serait pas
> un cycle de vie, ce serait un champ d'état de jeu de plus, exactement ce que l'encadré « ne pas
> persister les axes de 310 » interdit deux paragraphes plus bas.
>
> `GameSession` porte déjà `SessionStatus` persisté, avec l'index `(game_id, status)` et le filtre
> `?status=` de `/sessions` par-dessus. La machine existe déjà ; elle n'est simplement pas déclarée.
> Et sa place est dans le **Core** : tout TCG a un montage, une partie en cours et une partie finie,
> même raisonnement que `banned` et `game_rules` (`.agent/database.md`). Aucun FQCN de plugin dans
> `config/packages/workflow.yaml`.

> **La source liste cinq places. Il y en a trois.** Elle propose
> `draft · setup · playing · finished · abandoned` ; les places sont les valeurs que
> `SessionStatus` porte déjà — `setup`, `in_progress`, `finished`.
>
> `playing` est un **renommage** de `in_progress` qui casserait les lignes existantes pour rien.
> `draft` et `abandoned` n'ont **aucun producteur** : rien ne crée de session avant le montage
> (`RiftboundStartGameSession` écrit la session *et* le snapshot 0 dans le même geste), et aucun
> écran n'abandonne. Une place que rien n'atteint, c'est l'état « restreinte » que
> `.agent/database.md` a explicitement refusé de modéliser dans `card_legality` avant qu'un
> document le définisse. Les deux sont **nommées et mises de côté** dans `.agent/roadmap.md`, pas
> oubliées.

> **La garde de `begin_play` est une règle du jeu, elle ne peut pas vivre dans le Core.**
> `setup → in_progress` se franchit quand **tous les sièges ont résolu leur mulligan** (117), et
> « ce jeu-là a un mulligan » est une connaissance de plugin. La garde passe donc par une interface
> taguée par jeu, appelée depuis un écouteur `workflow.*.guard` du Core — une garde qui répond
> oui/non, jamais un écouteur qui distribue des cartes : c'est l'interdit que pose l'encadré
> « trois pièges » ci-dessous, et une garde ne le franchit pas.

#### Le front affiche, le moteur décide

Le front **ne reçoit pas un nom d'état pour en déduire ce qui est jouable**. Il reçoit la liste des
actions légales, calculée côté moteur, et il en rejoue une par son identifiant :

```
POST /api/sessions/{id}/action   { "seq": 42, "actionId": "a7", "targets": { "0": "u19" } }
```

C'est le principe de `recherche-de-cartes-par-fonctionnement.md` transposé — « le SQL pré-filtre,
le moteur décide » devient **« le front affiche, le moteur décide »**. Toute autre répartition
oblige à réimplémenter en JavaScript la légalité des fenêtres de priorité (312), les restrictions
Action/Reaction (308.1.a, 309.1.a) et le paiement des coûts composés (444) — donc à maintenir deux
implémentations des règles, qui divergeront.

`seq` rend l'action idempotente : un numéro périmé renvoie `409`, ce qui tue le double-clic et le
désordre sans une ligne de logique côté front.

> **La source écrit `/api/game/{id}`. Les routes de ce projet sont `/api/sessions/{id}`.**
> `GET /api/sessions/{id}/state` existe déjà (`src/Api/GameSessionStateController.php`) et
> `.agent/routing.md` dit pourquoi le pluriel : c'est la convention réellement suivie par le code
> écrit depuis (`/api/decks/{id}`, `/api/rules`). Une seconde famille de routes de partie ferait
> deux façons d'atteindre le même plateau.
>
> Même encadré pour la graine du payload : la source écrit `"rngSeed": "0x7F3A9C21"` et
> `"rngDrawCount": 7`. `rngSeed` est un **entier signé 32 bits** (`GameSession::$rngSeed`, et la
> colonne est un `INTEGER`), pas une chaîne hexadécimale ; et `rngDrawCount` a été retiré par
> `Boardgame` **1.1** au profit de `rngOperationCounts`, pour la raison que §12.11 détaille déjà.

#### `awaiting.kind` — vocabulaire fermé, un composant chacun

C'est l'unique champ que l'interface consulte pour savoir **quoi afficher**. Neuf valeurs, et le
lien avec les composants du système est fixe :

| `kind` | Règle | Quand | Composant |
|---|---|---|---|
| `mulligan` | 117 | Mise en place, une fois par siège | Modale `.rb-setup` (§12.11) |
| `discretionary` | 410.1 | Neutral Open, priorité au joueur | Plateau actif : cartes jouables surlignées + « Passer » |
| `reaction` | 309.1.a | Closed State | Bandeau de chaîne + fenêtre de réponse restreinte |
| `showdown` | 308.1.a | Showdown Open, focus au joueur | Plateau restreint aux Action/Reaction |
| `target` | ~~756~~ **355.8** | Un effet attend ses cibles | `.fx-target` sur les candidats (§15.10bis, famille A) |
| `pay` | 444 | Un coût composé doit être réglé | Modale de paiement, runes sélectionnables |
| `order_triggers` | 382 | Plusieurs déclenchements simultanés | Liste réordonnable |
| `choice` | ~~750~~ **355.3** | Choix modal dans un effet | Modale à options |
| `none` | — | Tour adverse, IA en calcul | Plateau en lecture seule + indicateur d'attente |

> **Deux de ces numéros étaient faux, et c'est la puce `.rb-ruleref` qui en pâtissait.** Relu le
> 2026-08-13, sur réception de l'enum. Les deux règles **existent** — ce n'est pas une citation
> fantôme — mais elles ne fondent pas ce qu'on leur fait dire :
>
> - **756 est *Untargetability***. Elle dit quels objets **ne peuvent pas** être choisis (757 :
>   « can't be chosen by [Category] spells and abilities »). C'est une contrainte sur l'ensemble des
>   candidats, pas la règle qui ouvre une attente de cibles. Celle-là est **355.8** : « *In order to
>   put a spell or ability on the chain, valid choices must be made for all targets* » — et 758
>   renvoie elle-même à 355.6.
> - **750 est *Making New Choices***. Elle porte sur le fait de **refaire** les choix d'un élément
>   **déjà finalisé** (751 : « *for a finalized item on the chain* »). Un choix modal fait en jouant
>   une carte est un **premier** choix, fait pendant la finalisation : **355.3**, « *For Spells and
>   Abilities with a bulleted list of modes to choose from* ». 750 est la règle de l'exception, pas
>   la règle du cas — 355.15 le dit dans ce sens : les choix « *cannot be changed after this step
>   unless instructed to by a spell or ability. See rule 750* ».
>
> **Pourquoi ça compte plus qu'une coquille** : `rule()` alimente la puce `.rb-ruleref` affichée à
> côté de la demande, et §12.6 en fait *le* moyen de vérifier que la demande est légitime. Une puce
> « 756 » à côté de « choisissez une cible » envoie le joueur — ou le développeur — vers un
> paragraphe sur l'intargetabilité. Le mécanisme conçu pour rendre la demande vérifiable la rend
> invérifiable. **À corriger dans `AwaitingKind::rule()`**, pas seulement ici.
>
> **756 n'est pas à jeter, elle est à reloger** : c'est exactement la règle qui fonde « ce qui n'est
> pas éligible n'a aucun style » de §12.13 (RFT-UX-005). Elle a sa place dans la spécification du
> surlignage, pas dans l'ouverture de l'attente.

**Un `kind` inconnu du front est une erreur bruyante, pas un repli silencieux.** Même principe que
les vocabulaires fermés de §4.1 des guidelines : un `default:` qui retomberait sur « plateau en
lecture seule » masquerait un blocage de partie au lieu de le signaler.

**Chaque attente cite sa règle** (`awaiting.rule`). C'est ce qui permet à l'interface d'afficher une
puce `.rb-ruleref` (§12.6) à côté de ce qu'elle demande — et de rendre vérifiable le fait que la
demande est légitime.

> **Les neuf valeurs sont une cible, pas un inventaire — et le moteur ne doit pas prétendre les
> connaître.** Sept des neuf supposent la pile, la priorité et le combat, qui n'existent pas :
> `LayersResolver`, `EffectExecutor` et `SearchEngine` ne sont écrits nulle part. Le vocabulaire
> reste fermé et complet **côté design**, parce que c'est ce qui empêche d'inventer un dixième
> `kind` en passant ; côté moteur, une valeur qu'aucun code ne produit encore doit lever plutôt que
> figurer dans un `match` qui ne s'exécute jamais. **Quels `kind` ont un producteur se lit dans
> `AwaitingKind::producers()`, qui fait foi** — pas ici : la liste bouge au rythme du chantier
> (`docs/tasks/task-02` → `task-06`), et une phrase d'état recopiée dans un document de design est
> périmée le lendemain. Au relevé du 2026-08-12, `discretionary` en a un (305 + 164.2), en plus de
> `mulligan` et `none`. Même remarque pour `legalActions` : la liste n'a de sens qu'une fois le moteur
> d'effets écrit — avant, elle ne peut porter que les actions de la 117.
>
> **Le tableau `kind` → composant, lui, ne bouge pas** : il dit ce que l'interface doit montrer quand
> le moteur demande, ce qui se décide avant que le moteur sache demander. C'est la référence ; seul
> l'inventaire des producteurs vit dans le code.

**Enum reçu le 2026-08-13 — le tableau ci-dessus est le bon.** `App\Plugin\Riftbound\Game\AwaitingKind`
porte les **neuf** valeurs, avec les mêmes chaînes (`mulligan`, `discretionary`, `reaction`,
`showdown`, `target`, `pay`, `order_triggers`, `choice`, `none`), une méthode `rule()` et
`producers()` qui en rend **trois** — `Mulligan`, `Discretionary`, `None`. Rien à renommer ici : le
document et le code disent la même chose, et `producers()` est bien ce qui fait foi sur l'état
d'avancement.

#### `AwaitingKind` (9) et `DecisionRequest.type` (13) ne sont pas le même enum

C'était la question ouverte de §20, et la réponse est **non — et ils ne se contredisent pas non
plus.** Ils **coupent à deux niveaux différents**, et la spec UX le montre elle-même : sa liste de
`type` est donnée comme « *valeurs envisagées* », extensible, et quatre de ses treize entrées
reparaissent dans son propre champ `actions` (§6 : `PLAY_CARD`, `STANDARD_MOVE`, `USE_ABILITY`,
`END_TURN`).

| `DecisionRequest.type` | `AwaitingKind` | Nature |
|---|---|---|
| `MULLIGAN` | `mulligan` | attente |
| `DISCRETIONARY_ACTION` | `discretionary` | attente |
| `REACTION` | `reaction` | attente |
| `SHOWDOWN_ACTION` | `showdown` | attente |
| `CHOOSE_TARGET` | `target` | attente |
| `CHOOSE_PAYMENT` | `pay` | attente |
| `CHOOSE_MODE`, `CHOOSE_OPTION` | `choice` | attente — **deux types, un composant** |
| `CHOOSE_STAGED_COMBAT` | `choice` | attente, sauf preuve du contraire |
| `PLAY_CARD`, `PASS_PRIORITY`, `END_TURN` | *(aucun)* | **actions**, pas attentes → `legalActions` |
| `CHOOSE_LOCATION` | *(aucun)* | **choix de finalisation** (355.2) → voir ci-dessous |

**Trois des treize sont des actions et n'ont pas à être des `kind`.** « Jouer une carte », « passer
la priorité », « finir le tour » sont ce qu'on **peut faire** pendant une attente `discretionary`,
pas des attentes distinctes : ils appartiennent à `legalActions`. Les mettre au niveau du `kind`
obligerait le front à déduire le composant d'un nom d'action — c'est-à-dire à faire exactement ce
que « le front affiche, le moteur décide » interdit deux paragraphes plus haut.

**`CHOOSE_LOCATION` est le seul cas qui demande un arbitrage, et le règlement le cadre.** 355
énumère les choix pertinents faits pendant la finalisation, et 752.1 les récapitule : **« *locations
to be played to, modes, destinations, and targets* »**. Quatre choix, une seule fenêtre — 355.2 pour
le lieu où entre une unité, 355.3 pour les modes, 355.4 pour la destination d'un Move, 355.6-355.8
pour les cibles. Deux complétions restent cohérentes, et une seule garde la puce `.rb-ruleref`
honnête :

1. **Un dixième `kind`, `location` (355.2)** — cohérent avec le fait que `target` et `choice` sont
   déjà deux `kind` distincts alors qu'ils sortent de la même fenêtre. Coût : ouvrir un vocabulaire
   que l'enum ferme volontairement.
2. **Un paramètre de l'action**, transporté comme les cibles le sont déjà
   (`{ "actionId": "a7", "targets": {…} }`). Coût : le lieu n'a alors pas de puce de règle propre,
   alors que 355.2 existe et le fonde.

**Recommandation : (1), mais seulement quand un producteur existera.** Le rendu, lui, est déjà
là — `.rb-bd__slot.fx-drop` de §12.13 marque les emplacements valides, et RFT-UX-004 exige que
seuls ceux-là soient utilisables. Ce qui manque n'est pas le composant, c'est le nom de l'attente.
Tant que rien ne la produit, l'inscrire dans l'enum reviendrait à ajouter une dixième valeur sans
producteur — ce que le commentaire de l'enum refuse explicitement.

#### Ce que le front n'a pas le droit de savoir

- **Les axes de l'état du tour ne sont pas persistés.** 308.1 et 309.1 sont des **dérivations**. La
  projection les expose calculés (`state.showdown`, `state.closed`) ; ni la base ni le front ne les
  stockent.
- **La représentation interne de la chaîne reste privée.** La projection est un contrat versionné ;
  si le front connaît la structure du moteur, un refactor du moteur casse l'interface.
- **Aucun écouteur métier sur le workflow de cycle de vie.** Un `workflow.*.transition` qui
  distribuerait des cartes rendrait la mise en place non rejouable. Le workflow marque, le moteur
  agit.

#### Ce que le front anime est ce que le replay rejoue

Le fond de ce bloc tient — **une seule structure pour animer et pour rejouer** — mais sa réalisation
a changé, et la version qui parlait d'un journal d'événements est périmée.

> **Il n'y a pas d'`events[]`, et `SnapshotStore` n'existe pas.** La source écrivait « la réponse à
> une action renvoie `events[]` depuis `seq` », persisté par un `SnapshotStore`. La décision actée
> depuis (roadmap, « résolu en n'existant pas ») dit l'inverse : **`POST /advance` fait UN pas par
> appel**, chaque pas écrit son propre snapshot, et la table est `game_snapshots`. Un journal
> d'événements parallèle aux snapshots aurait été la seconde structure que ce bloc existe pour
> refuser.

**La structure unique est la suite des pas, pas un journal.** Le front appelle `advance`, reçoit
l'état d'après, et anime l'écart entre deux états consécutifs — écart *donné* par le pas, pas
reconstitué. Le replay rejoue la même suite de snapshots dans le même ordre : il n'y a rien à
synchroniser entre deux formats, parce qu'il n'y en a qu'un.

Un pas par appel est aussi ce qui rend l'animation possible : un `advance` qui résoudrait toute une
chaîne d'un coup ne laisserait au front qu'un état initial et un état final, et il faudrait bien
inventer un journal pour raconter ce qui s'est passé entre les deux.

**Conséquence de design** : les effets de carte de §15.10bis (famille A — état de jeu) sont déclenchés
**par le pas d'`advance`**, jamais par une déduction du front — ce point-là ne bouge pas. Un flash de
dégâts qui se joue parce que le front a comparé deux états est un flash qui manquera le jour où deux
dégâts arrivent dans le même pas.

---

### 12.13 Les huit composants du plateau interactif

Épreuve : **`/design/board-kit.html`**. Implémentation : **section 30** de `theme-neon-rift.css`.

Relevé du 2026-08-12, en écrivant `docs/tasks/task-11..13` : huit besoins que ce document
**annonçait déjà** — la chaîne en surimpression (§12.9), le surlignage de cibles (§15.10bis), la
modale de paiement et la liste réordonnable (§12.12), l'état contesté (§12.9) — et pour lesquels
**aucune classe n'existait**. Un besoin annoncé sans vocabulaire est un besoin qui sera réinventé
en CSS de page, différemment à chaque écran.

**Pourquoi le thème plutôt que `public/css/`.** L'arbitrage se pose composant par composant, et il
tombe du même côté pour les huit : chacun est un **vocabulaire**, pas une mise en page. Une chaîne,
une cible, un paiement, un réordonnancement se ressemblent d'un écran à l'autre — et un vocabulaire
dupliqué dans une feuille de page diverge au premier ajustement. Ce qui resterait légitimement en
CSS de page, ce sont les **positions** (où la surimpression s'ancre dans *cette* mise en page), pas
les signes.

| Composant | Classes | Ce qui décide de sa forme |
|---|---|---|
| Surimpression de chaîne | `.rb-chain`, `.rb-chain-veil`, `.rb-chain__item/ord/name/by` | 108.1 (hors plateau), 340 (résout du sommet) |
| Pending / Finalized | `.is-pending` / `.is-final`, `.rb-chain__state` | **354.2**, UX §38 — et la transition vient du moteur |
| Emphase Combat/Showdown | `.rb-bd[data-emphasis]`, `.rb-bd__slot.is-focused`, `.rb-bd__emph` | UX §52-54 — jamais un écran séparé |
| Surlignage (famille A) | `.fx-source`, `.fx-target`, `.fx-target.is-chosen`, `.fx-select`, `.rb-bd__slot.fx-drop` | UX §94, RFT-UX-004/005/013 |
| Éventail de main | `.rb-hand`, `.rb-hand__card` (`--n`, `--i`), `.rb-hand--opponent` | UX §15-16 — et 108.7 pour l'adverse |
| Modale de paiement | `.rb-pay__cost/runes/rune/total` | 444, UX §35 |
| Liste réordonnable | `.rb-order`, `.rb-order__n/btns/btn/grip` | 382, RFT-UX-006 |
| Case terminale contestée | `.rb-bd__goal.is-contested`, `.rb-bd__goal-scores` | **194.2 et 194.2.b** |

#### Les six décisions qui ne se déduisent pas du besoin

**1. La chaîne est une surimpression, pas une modale.** Le voile ne couvre que l'aire de jeu et
reste léger : la chaîne se lit *pendant* qu'on regarde le plateau. Un plein écran de chaîne ferait
exactement ce que UX §54 interdit au Combat — perdre le contexte au moment précis où il compte.
Et **l'ordre de résolution s'écrit en toutes lettres** (« résout du haut ») : une flèche seule est
ambiguë, elle se lit aussi bien « A puis B » que « B nourrit A ».

**2. Pending réemploie le pointillé.** Le trait pointillé dit déjà « pas encore établi » ailleurs
dans le thème (`.rb-bd__slot.is-empty`) : on réemploie le signe, on n'en invente pas un troisième.
Le mot « En attente » l'accompagne — §17 refuse qu'une forme, comme une couleur, porte seule. Et
**le front ne détermine jamais cette transition** (UX §38) : elle arrive par le pas d'`advance`
(§12.12), l'animation ne fait que la rendre.

> **L'état Pending a un numéro de règle, trouvé le 2026-08-13 :** `354.2` — « *This item becomes
> **Pending**, awaiting the finalization process (steps 2 - 5)* ». La spec UX demandait de
> distinguer Pending de Finalized sans dire d'où venait la distinction ; elle vient du règlement,
> et « Pending » y est un terme défini, pas une commodité d'interface. Le composant peut donc
> porter sa puce `.rb-ruleref` comme les autres.

**3. Une seule teinte pour Showdown et Combat — c'est le mot qui les distingue.** `--rb-info` est
déjà la couleur de la bande d'état pour Showdown (§12.9). En inventer une seconde pour le Combat
obligerait à mémoriser laquelle dit quoi, alors que §17 exige de toute façon un libellé. Le
libellé nomme aussi le champ concerné, comme UX §52 le demande.

> **Piège trouvé à l'écriture, et il aurait cassé la lisibilité.** §12.9 atténue déjà les cartes
> non jouables à `.42` en Closed State ; l'emphase atténue le reste du plateau à `.5`. Les deux
> opacités se **multiplient** : `.21`, sous le seuil de lecture — et le joueur perd le contexte
> global que UX §54 lui garantit. En emphase, l'atténuation de Closed State est neutralisée :
> l'emphase est plus locale, donc elle gagne. C'est le genre de collision que seule une épreuve
> montée révèle, comme la collision de noms `.rb-bd__state` de §12.9.

**4. La famille A quitte la page d'épreuve pour le thème.** Les effets de famille A *portent* une
information (§15.10bis) : les laisser dans `card-fx.html` revenait à les recopier à la main dans
le projet, donc à les faire diverger. Les familles B et C, qui se coupent sans perte, restent
optionnelles (§16). **Trois marques et pas une** — UX §94 demande les sources, les cibles *et* les
emplacements : la source en `--rb-info` (elle explique, elle ne se clique pas), les candidats en
`--rb-primary` (l'accent d'action). **Ce qui n'est pas éligible n'a aucun style** : pas de croix
rouge — on ne décore pas ce qui n'est pas un choix (RFT-UX-004, RFT-UX-005).

**5. L'éventail se resserre au lieu de s'élargir.** Deux variables seulement, `--n` et `--i` ;
l'angle se calcule. C'est le principe de §12.9 (tout dérive de `--bd-h`) appliqué à la main —
aucun angle n'est écrit carte par carte. Au-delà de neuf cartes l'angle par carte diminue : un
éventail qui grandit avec la main finit hors cadre, même arbitrage que le chevauchement borné à
60 % sur le plateau. Le relevé s'obtient aussi **au clavier** (`:focus-within`) : une main relevée
seulement à la souris n'est jouable qu'à la souris.

**6. Les boutons sont le chemin principal du réordonnancement, le glisser est l'option.**
RFT-UX-006 exige une alternative au glisser-déposer ; la prendre comme défaut n'est pas une
concession — un ordre de résolution se décide plus vite en montant une ligne d'un cran qu'en
visant une position. Le numéro porte la typographie de `.rb-chain__ord`, parce que c'est dans la
chaîne qu'on le relira.

#### La case terminale contestée corrige une affirmation de §12.9

§12.9 écrit que la case terminale « prend la couleur du premier qui l'atteint », au motif que le
second ne l'atteindra jamais. **C'est faux, et 194.2 le dit :** la partie n'est gagnée que par un
joueur qui a *strictement plus* de points que tout autre. 194.2.b ajoute qu'à égalité au-dessus du
score de victoire, **la partie continue**. Une case qui prendrait toujours la couleur du premier
décrirait un état qui n'existe pas.

Le partage gauche/droite de `.is-contested` **réemploie exactement la convention des ticks** —
`--rb-info` à gauche pour J2, `--rb-accent` à droite pour J1, comme les seize cases au-dessus et
au-dessous. Aucun halo : rien n'est acquis, et §2.5 réserve le halo à l'état actif. Le mot passe de
« FIN » à « ÉGALITÉ », parce que c'est le mot, pas la teinte, qui dit que ça continue.

**Au-dessus du score de victoire, la piste devient aveugle.** Elle a seize crans ; 9-9 et 12-12 s'y
dessinent identiquement. Les deux valeurs réelles s'écrivent alors en mono dans la case
(`.rb-bd__goal-scores`) — même réflexe qu'en §12.7 : quand la représentation ne peut plus porter la
donnée, on écrit la donnée.

#### Deux bugs de thème trouvés en montant l'épreuve

Les deux sont du même genre que ceux de §12.9 : des styles que les valeurs calculées déclarent
corrects et que l'écran dément.

- **`--rb-sp-5` n'existe pas.** L'échelle d'espacement va de 4 en 4 : 1, 2, 3, 4, 6, 8, 12, 16 —
  il n'y a pas de 5. Deux règles de la section 28 (`.rb-setup__lead`, `.rb-steps`) l'utilisaient :
  `margin: 0 0 var(--rb-sp-5)` avec une variable indéfinie et sans repli produit une déclaration
  **invalide**, donc jetée en silence — la marge basse n'existait pas. Corrigé en `--rb-sp-6`.
  À retenir : `var()` sans second argument échoue muettement, et un token hors échelle ne se voit
  qu'à l'écran.
- **Le pointillé de rune suggérée était invisible.** `[aria-pressed="true"]` passe la bordure en
  `--rb-primary` ; un pointillé `--rb-primary` sur un fond `--rb-primary` ne se voit pas. La
  suggestion se trace en `--rb-void`, la seule couleur qui se lit sur le jaune (§3).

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

### 14.2 Notifications (toasts)

Épreuve : **`/design/toast.html`**. Implémentation : **section 31** de `theme-neon-rift.css`.

`toast` Bootstrap en bas à droite, chamfer `sm`, rail gauche coloré par sévérité, 5 s pour un
succès, **persistant pour une erreur** (une erreur qui disparaît toute seule est une erreur non
lue). Maximum 3 empilés ; au-delà, fusionner (`3 échecs d'import`).

**Un toast est le seul composant du système qui parle sans qu'on lui demande.** Tout le reste
s'affiche parce qu'on a ouvert un écran. C'est de là que découle tout ce qui suit — y compris le
tableau de ce qui *n'est pas* un toast, qui est la partie la plus utile de cette section.

#### Quatre niveaux, deux comportements

| Niveau | Bande | Durée | Rôle ARIA | Pourquoi cette durée |
|---|---|---|---|---|
| **Erreur** | `--rb-danger-text` | **persistante** | `alert` | Quelque chose a échoué : il y a une décision à prendre, même si c'est « réessayer » |
| **Avertissement** | `--rb-warning` | **persistante** | `alert` | Un avertissement que personne n'a lu ne se distingue pas d'un avertissement absent |
| **Succès** | `--rb-success` | 5 s | `status` | Confirme ce que l'utilisateur vient de faire — il le sait déjà |
| **Info** | `--rb-info` | 5 s | `status` | Contexte, jamais une demande |

**La règle tient en une phrase : si l'utilisateur doit faire quelque chose, ça ne part pas tout
seul.** Ce n'est pas une préférence de goût — WCAG 2.1 critère **2.2.1 (*Timing Adjustable*)**
interdit qu'un contenu essentiel disparaisse sur une minuterie que l'utilisateur ne contrôle pas, et
un message d'erreur est essentiel par construction. Le vocabulaire est **fermé** à ces quatre
valeurs, comme partout ailleurs : un niveau inconnu lève, il ne retombe pas sur `info`.

**L'erreur emploie `--rb-danger-text`, pas `--rb-danger`.** La table §3 donne **2,89:1** pour
`--rb-danger` sur `surface-2`, sous le plancher de 3:1 des composants d'interface ;
`--rb-danger-text` y est à 5,90:1. C'est le même arbitrage que pour `.is-invalid` en §13.2 — même
cause, même remède. Il fallait le refaire pour cette surface plutôt que de le supposer acquis.

**Une bande pleine hauteur porte le niveau, le fond prend 16 % de la couleur, et le signe se lit
à côté du titre.** Épreuve comparative : **`/design/toast-variants.html`**, six traitements avec
les ratios recalculés depuis les couleurs réellement rendues.

> **Le rail seul était trop discret, et l'argument qui l'avait imposé était mal appliqué.** « Pas
> d'aplat » vise les fonds **saturés derrière du texte**, où « ceci est une erreur » et « ceci est
> important » se confondent — le défaut que §1 refuse. Une bande qui ne contient qu'un signe, et une
> teinte de fond à 16 %, ne font pas cela : elles **portent le niveau**, ce qui est exactement ce à
> quoi §1 destine la couleur (« chaque accent néon doit porter une information »). Le principe n'a
> pas changé ; c'est son application à ce composant qui était trop prudente.

**La bande est le rail, élargi — un aplat qui ne contient rien.** Sa seule fonction est de rendre
le niveau lisible de loin et sur une dalle mal calibrée, ce qu'une teinte de fond à 16 % ne garantit
pas seule. Et **la bordure reste neutre** : la bande porte déjà le niveau, un trait coloré en plus
ne serait plus un porteur d'information mais de la décoration.

**Le signe se lit à côté du titre, pas dans la bande.** Une version intermédiaire logeait l'icône
dans la bande ; c'était une erreur pour deux raisons. La première est de lecture : **l'icône double
le mot**, donc elle doit se lire *avec* lui — dans la bande, l'œil faisait un aller-retour entre un
signe à gauche et le mot qu'il répète à droite. La seconde est géométrique, et c'est elle qui
tranche.

**Le biseau fait exactement la largeur de la bande** — `--rb-toast-band` commande les deux, donc la
diagonale consomme le coin haut-gauche de la bande et s'arrête pile à son bord intérieur : le
chamfer cesse d'être une fioriture posée sur un rectangle, il devient **la terminaison de la
bande**. Mais cette dépendance se lit dans un seul sens. Loger l'icône forçait la bande à 28 px,
donc le chamfer à 28 px — **hors d'échelle avec tout le reste du thème**, où `--rb-cut-md` vaut 14.
Le contenu de la bande dictait la géométrie du cadre, ce qui est l'inverse du bon ordre. L'icône
partie, la bande n'a plus rien à contenir et redescend au jeton nu : `--rb-toast-band:
var(--rb-cut-md)`. **C'est le chamfer qui commande la bande, pas la bande qui commande le chamfer.**
Cran suivant si elle doit maigrir encore : `--rb-cut-sm`, 8 px.

**16 % est un plafond mesuré, pas un réglage de goût.** Le texte principal n'est jamais le facteur
limitant — `#E6EDF3` tient au-dessus de 7:1 même à 30 % de teinte. C'est **la ligne de détail** qui
décide :

| Teinte | erreur | avertissement | succès | info |
|---|---|---|---|---|
| 8 % | 6,70 | 6,48 | 6,32 | 6,27 |
| **16 %** | **5,97** | **5,48** | **5,24** | **5,09** |
| 24 % | 5,22 | **4,60** | **4,25** | **4,08** |

À 24 % le succès et l'info passent sous 4,5:1. La variable `--rb-toast-tint` existe pour qu'on
puisse **baisser** cette valeur, jamais la monter sans régénérer la table.

**Le titre sur le fond teinté est le point le plus serré du composant** : l'erreur y mesure
**4,79:1**, au-dessus du plancher mais avec moins d'une demi-décimale de marge. Toute modification
de `--rb-danger-text` ou de `--rb-toast-tint` doit refaire cette mesure ; c'est le premier ratio qui
tombera.

**La gouttière entre la bande et le texte est portée par les bandes de contenu**, pas par un
`column-gap` de la grille : la bande doit rester à fleur du bord, et un gap l'aurait décollée elle
aussi. Même valeur à gauche qu'à droite (`--rb-sp-3`), pour que le bloc de texte soit centré dans ce
qui lui reste plutôt que poussé contre le trait.

**La bande ne porte rien** — le plancher applicable y est donc celui des composants d'interface,
3:1. `--rb-danger` pur reste malgré tout exclu (3,32 sur `void`, et §3 règle 1 dit qu'il ne porte
jamais de texte) : l'erreur emploie `--rb-danger-text`, comme `.is-invalid` en §13.2. Garder la
même couleur pour la bande et pour le titre évite d'avoir à justifier deux rouges.

Et chaque niveau porte **un mot et un signe** : quatre silhouettes franchement différentes — croix,
triangle, coche, I capital — et non quatre variantes du même triangle. Le premier jet de l'épreuve
donnait à l'erreur et à l'avertissement le même triangle à point d'exclamation, ce qui annulait
exactement le service que le signe rend ; le couple rouge/orange étant celui qui fusionne en
deutéranopie, c'était le pire endroit où faire l'économie.

#### Le compte à rebours est de l'information, pas une décoration

La barre de 2 px qui se vide **est la différence visible entre les deux comportements** : un toast
qui en porte une va partir, un toast qui n'en porte pas attend qu'on le ferme. C'est la seule chose
à retenir de ce composant, et elle se lit sans avoir rien mémorisé.

Elle anime `width` linéairement — ni transform ni clignotement, rien de ce que
`prefers-reduced-motion` existe pour supprimer — et elle **survit** à ce réglage : la couper
retirerait de l'information, ce qui est précisément le test de la famille A en §15.10bis. L'entrée
en translation, elle, est de pure affordance et se coupe sans perte.

**Survol et focus suspendent le décompte, minuteur JS compris.** Sans cela, cinq secondes suffisent
pour un message court et pas pour un message long : la longueur du message déciderait de qui a le
droit de le lire. Suspendre l'animation seule ne fait qu'une promesse que le JS ne tient pas.

**Le plafond retire le plus ancien, jamais le plus récent** — celui que personne n'a encore eu le
temps de lire. Et la fusion se fait sur `niveau + texte identiques`, avec un compteur `×n` : cinq
toasts qui disent la même chose disent moins qu'un seul qui dit `×5`.

#### Ce qui n'est PAS un toast

| Cas | Où ça va | Pourquoi pas un toast |
|---|---|---|
| Champ de formulaire invalide | `.is-invalid` sur le champ (§13.2) | Un toast oblige à chercher *quel* champ ; l'erreur doit être là où on la corrige |
| Artefact absent (`CardAst`) | `.rb-empty` « prérequis manquant » (§14.3) | C'est un **état** de l'écran, pas un événement — encore vrai au rechargement |
| Événement de jeu (dégâts, carte jouée) | Plateau, famille A (§15.10bis) ; Game Log (UX §69) | Un toast par événement ferait un second journal, en concurrence avec le vrai |
| Annulation avant engagement | *rien* | RFT-UX-014 : annuler est un droit, pas un incident |
| **409 sur un `seq` périmé** | *rien* | Voir ci-dessous |
| Rejet serveur d'une action (UX §79) | **Toast d'erreur** | Le seul cas de jeu qui en mérite un : l'état revient en arrière, il faut le dire |

> **Le 409 du double-clic doit être silencieux, et c'est §12.12 qui le décide.** Un `seq` périmé
> renvoie 409, « ce qui tue le double-clic et le désordre sans une ligne de logique côté front ».
> Dans ce cas l'utilisateur n'a rien fait de mal et l'état qu'il voit est **déjà le bon** : lui
> afficher une erreur, c'est lui signaler un problème qui n'existe pas. Pire — c'est ainsi qu'on
> apprend à quelqu'un à ignorer les toasts, après quoi celui qui comptait vraiment passera
> inaperçu. Un rejet dû à une annulation est muet pour la même raison : UX §79 ne demande une
> explication que « lorsque le rejet n'est pas simplement dû à une interaction annulée ».

#### Placement — et la collision qu'il fallait éviter

**En bas à droite, parce que la chaîne garde le haut à droite.** La surimpression de chaîne (§12.13)
est ancrée en haut à droite de l'aire de jeu, et les deux composants parlent au même moment : une
réaction adverse arrive, la chaîne s'ouvre, et c'est exactement là qu'un rejet serveur peut tomber.
Au même coin, ils se seraient recouverts au pire moment. Le partage est délibéré, et il est écrit
ici pour qu'il le reste.

**En mode partie, la pile remonte au-dessus de la main** (`--rb-toast-bottom`), qui occupe le bas de
l'écran : un toast par-dessus masquerait des cartes jouables. C'est une **variable**, pas une
seconde position — deux ancrages selon l'écran, ce sont deux endroits à corriger le jour où la main
change de hauteur.

**Le plus récent est en bas** (`flex-direction: column-reverse`) : la pile grandit vers le haut, et
le dernier arrivé — le seul dont l'utilisateur ignore encore le contenu — n'oblige pas à remonter
les yeux.

> **En mode partie, jamais d'`assertive` pour un événement de jeu.** §12.9 pose que le résumé
> accessible du plateau est en `aria-live="polite"` parce qu'une partie produit beaucoup
> d'événements. Cette règle n'interdit pas `role="alert"` sur une **erreur** — un rejet serveur est
> une interruption légitime — mais elle interdit d'en faire un pour ce que le plateau rend déjà.
> C'est la même frontière que le tableau ci-dessus, vue depuis le lecteur d'écran.

#### Trois défauts de Bootstrap à neutraliser

Du même genre que ceux de §7.3 : des valeurs par défaut raisonnables sur un thème clair qui
deviennent des bugs sur celui-ci.

| Défaut | Effet s'il reste | Correctif |
|---|---|---|
| `--bs-toast-bg: rgba(…, .85)` | **Translucide** — sur un plateau, le décor traverse et le texte devient illisible | `--rb-surface-2`, opaque |
| `--bs-toast-box-shadow` | §5.2 : `clip-path` **rogne les ombres**, elle disparaît sans prévenir | `none` — le toast se détache par son trait |
| `.toast-container { position: absolute }` | Suppose un ancêtre positionné, sinon la pile **défile avec la page** | `position: fixed` sur `.rb-toasts` |

Le troisième est le plus sournois : il ne se voit qu'une fois la page assez longue pour défiler.

#### Trois pièges relevés en montant les variantes

Aucun n'était visible dans le code — les trois ne se voient qu'à l'écran ou en mesurant.

- **`--rb-text-dim` sur `--rb-surface-2` = 4,29:1**, sous le plancher, et §3 règle 2 l'interdit
  explicitement (« *text-dim ne descend pas sous surface-1* »). La première version de
  `.rb-toast__meta` l'utilisait. Elle est en `--rb-text-muted`, qui tient à 7,35:1 nu et 5:1 teinté.
  **La faute était dans la livraison initiale, pas dans les variantes** — et c'est une règle que ce
  document énonce depuis §3 sans que rien ne la vérifie automatiquement.
- **`getComputedStyle().backgroundColor` ne rend pas toujours `rgb()`.** Une valeur issue de
  `color-mix()` sort en **`color(srgb 0.22 0.14 0.18)`**, composantes **0–1** et non 0–255. Un
  contrôleur de contraste qui prend les trois premiers nombres lit alors du **noir** — et annonce
  des ratios flatteurs et faux. C'est exactement ce qui est arrivé au panneau de mesure de
  l'épreuve, qui affichait 17,76 partout. Tout script de vérification doit reconnaître les deux
  formes ; à retenir avant d'automatiser §3.
- **Une couleur d'icône posée par le niveau bat une couleur posée sur le parent.**
  `.rb-toast--error .rb-toast__icon` a une spécificité de 0,2,0 : sur un aplat de la même couleur,
  l'icône devient invisible. Même piège que la rune suggérée de §12.13, et même remède — viser
  l'icône, pas son conteneur. Tout aplat au niveau doit reposer la question.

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

Contour + symbole + libellé, **jamais d'aplat** (§2.4). Couleur = trait et texte ; fond =
`transparent` ou la teinte à 12 % d'opacité. Le symbole provient de `SymbolDictionary.json`.
En mode filtre (§10.2), il gagne un état pressé : fond à 22 %, trait plein, `aria-pressed`.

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

### 15.10bis Effets de carte (`.fx-*`)

Catalogue : **`/design/card-fx.html`** — seize effets, HTML + CSS + une vingtaine de lignes de JS.

> **La famille A est passée dans le thème le 2026-08-12** (section 30, §12.13) : `.fx-source`,
> `.fx-target`, `.fx-target.is-chosen`, `.fx-select` et `.rb-bd__slot.fx-drop`. Elle porte de
> l'information, donc elle ne pouvait pas rester dans une page d'épreuve — l'y laisser revenait à
> la recopier à la main dans le projet, donc à la faire diverger. Les familles B et C restent
> optionnelles et hors thème (§16), et c'est exactement la frontière que le tableau ci-dessous
> trace.

#### Trois familles, et la frontière compte plus que les effets

| Famille | Rôle | Se coupe ? |
|---|---|---|
| **A — État de jeu** | Porte de l'information : épuisée, sélectionnée, ciblée, touchée, face cachée, pile | **Jamais** |
| **B — Affordance** | Aide à agir : relief au survol, inclinaison 3D, reflet, aperçu | Oui, sans perte |
| **C — Parure** | Décoratif : foil, balayage, liseré, glitch, bannissement | Oui, sans perte |

> **Un effet de parure ne doit jamais ressembler à un effet d'état.** Sinon « cette carte brille »
> et « cette carte est épuisée » se lisent pareil — exactement le défaut que §1 refuse, appliqué
> aux cartes.

**Le test qui range un effet dans sa famille :** couper l'effet fait-il perdre une information ?
Si oui, il est de famille A et `prefers-reduced-motion` ne doit pas le neutraliser — il doit
seulement en retirer la transition. C'est le cas de la rotation d'épuisement : elle *est* l'état
(415.1.a), pas une animation de l'état.

#### Où chaque famille a le droit d'apparaître

| Contexte | A | B | C |
|---|---|---|---|
| Plateau (≈ 60 cartes) | Tous | Relief, sélection | **Aucun** |
| Grille de cartes (60/page) | — | Relief, liseré de domaine, aperçu | **Aucun** |
| Fiche de carte (1 carte) | — | Inclinaison, reflet | Tous |
| Aperçu détaché, ouverture de booster | — | Inclinaison, reflet | Tous, combiné compris |
| Liste dense, table | — | Survol de ligne seul | **Aucun** |

#### La règle de coût

Inclinaison, reflet et foil sont pilotés au pointeur : ils repeignent la carte à chaque mouvement.
Sur une carte c'est gratuit, sur soixante c'est un diaporama.

- **Les effets pilotés au pointeur ne s'appliquent qu'à la carte survolée**, une seule à la fois.
- **`will-change: transform` est posé à l'entrée et retiré à la sortie.** Le laisser en permanence
  crée une couche de composition par carte et coûte plus cher que l'effet qu'il accélère.
- Le `clip-path` du chamfer s'ajoute à tout ça : c'est la première chose à retirer si le rendu se
  dégrade (§12.9), avant la taille de carte.

#### Le JS n'écrit que deux paires de nombres

Un écouteur délégué unique met à jour `--px` / `--py` (position dans la carte, 0→1) et
`--tx` / `--ty` (écart au centre, −1→1). Tout le reste est du CSS. Deux conséquences qui valent
la contrainte : **couper un effet, c'est retirer une classe** — jamais démonter du code — et le
produit reste fonctionnel sans JS, simplement sans inclinaison.

#### Deux réglages, et un piège

`--fx-foil-strength` et `--fx-glare-strength` sont des variables, pas des valeurs en dur : le bon
dosage dépend des visuels réels — il faut monter sur des illustrations sombres, descendre sur des
claires. Ce sont les deux seuls effets qu'on rerègle après coup.

**Le piège : le foil doit refléter une donnée, ou ne pas exister.** S'il apparaît sur des cartes
qui ne sont pas réellement rares, il devient une information *fausse* — pire que pas d'effet du
tout. Soit il est branché sur la rareté réelle du corpus, soit il reste un traitement d'aperçu que
l'utilisateur déclenche lui-même.

#### Ce qui est implémenté, et sous quel autre nom

**Un seul des seize effets existe dans le produit : C1, le foil** — livré la veille de cette
spécification, donc **sous un vocabulaire différent du sien**, et il faut le savoir avant de citer
une classe `.fx-*` comme si elle existait :

| La spécification dit | Le dépôt écrit |
|---|---|
| `.fx-foil` sur un porte-carte, couches en `::before` / `::after` | `.rb-foil` + trois `<span class="rb-foil__layer--{spectrum,sheen,glare}">` (`public/css/rb-foil.css`) |
| `--px` / `--py`, `--tx` / `--ty` | `--foil-x` / `--foil-y`, `--foil-tilt-x` / `--foil-tilt-y`, plus `--foil-active` (`public/js/card-foil.js`) |
| `--fx-foil-strength`, `--fx-glare-strength` | `--rb-foil-{spectrum,sheen,glare,saturation}`, quatre intensités au lieu de deux |
| Un écouteur **délégué** unique | Trois écouteurs `pointer*` **par carte**, posés sur les seuls `[data-rb-foil]` |

L'écart est assumé et non un oubli : le foil du dépôt est branché sur la colonne `card.foil`
— donc sur une donnée, ce que le « piège » ci-dessus exige — et `card/_visual.html.twig` existe
précisément pour qu'il ne puisse pas fuiter dans les cinq autres vues qui posent une `<img>`.
Ce qui reste vrai de la spécification malgré le renommage : la règle de coût, la frontière des
trois familles, et le fait que le JS n'écrive que des nombres. **Aucun effet de famille A n'est
rendu** — l'épuisement, la sélection, le ciblage et la pile appartiennent au plateau, étape 13qui.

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
   résultats de recherche, **et le plateau de jeu** — c'est la zone de données ultime : chaque
   case y porte un état de partie qu'un glitch rendrait douteux.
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
| 12bis | Symboles : filière §2.4bis, `rb-type.css`, icône `Rune` manquante | Débloque la colonne « Type » et les filtres |
| 13 | Fiche de deck : squelette, légalité, colonne collante, graphes (§12.3-12.4) | L'écran de travail principal |
| 13bis | Rendu du texte de règles (§12.2) | Le composant le plus délicat, à faire une fois le reste stable |
| 13sex | Mise en place : `.rb-setup`, rail d'étapes, tirages, mulligan (§12.11) | Sans elle le plateau démarre déjà joué — et le moteur s'arrête déjà à 116, donc l'écran a son point d'accroche |
| 13qui | Plateau : `.rb-bd*`, résumé accessible, Rune Pool (§12.9) | L'écran de jeu — hors shell, à traiter isolément |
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
imagine naturellement — et de celle que la source hors dépôt décrit — sur un point structurant :
le projet n'a aucune chaîne d'assets (`.agent/frontend.md`), donc CSS, polices et icônes sont
servis statiquement depuis `public/` et référencés en dur dans `base.html.twig`. Il n'y a ni
`templates/layout/`, ni `templates/components/` : les partiels vivent à plat sous
`templates/{domaine}/`, et le shell est `templates/base.html.twig`.

```
public/
├─ css/
│  ├─ theme-neon-rift.css      → tokens + surcharges Bootstrap + composants .rb-*
│  │                             (resynchronisé tel quel, jamais édité — .agent/frontend.md)
│  ├─ app.css                  → les rares ajouts applicatifs, pour ne pas forker le thème
│  ├─ rb-sym.css               → §2.4bis, socle commun des symboles
│  ├─ rb-type.css              → §15.5bis, famille de symboles de type
│  ├─ rb-foil.css              → §15.10bis, le seul effet de carte rendu (famille C, foil)
│  ├─ rb-bd-hand.css           → la main en éventail du plateau (§12.9) ; PAS .rb-hand, qui est
│  │                             la main de mulligan du thème (§12.11)
│  ├─ rb-domain.css            → NON chargé : le thème définit déjà .rb-domain (cf. base.html.twig)
│  └─ fonts.css                → @font-face auto-hébergés (Rajdhani, Inter, JetBrains Mono)
├─ fonts/                      → .woff2, sous-ensemble latin (9 fichiers, 236 Ko)
├─ icons/
│  ├─ domains/                 → §2.4-2.4bis — six SVG + rb-domains.svg + domains.json
│  └─ types/                   → §15.5bis — cinq SVG + rb-types.svg + types.json ; `Rune` manque (§20)
├─ js/navbar.js                → raccourci « / » vers la recherche globale (§9.5)
├─ js/card-foil.js             → les nombres du foil §15.10bis (--foil-*), rien d'autre
├─ favicon.svg                 → chamfer §5.2, tokens void + primary
└─ design/                     → les dix épreuves, ouvrables à /design/*.html (détail plus bas)

templates/
├─ base.html.twig              → data-bs-theme + ordre de chargement §7.1
├─ _navbar.html.twig           → navbar §9.1 : marque · contexte · nav · outils
├─ _pagination.html.twig       → pagination §10.5, avec le total
├─ home/index.html.twig        → archétype G §8.4 : .rb-hero + .rb-metricbar + reprise + santé
├─ deck/
│  ├─ show.html.twig           → squelette §12.3 : deckhead, légalité, colonne collante
│  ├─ analyse.html.twig        → page des 27 KPI (§12.7), avec _kpi_{rail,card,bound,horizon,…}
│  ├─ build.html.twig          → catalogue de construction, filtré par identité de domaine
│  ├─ _analysis.html.twig      → graphes §12.4 (courbe, barre empilée, jauge)
│  └─ {_default,riftbound}/cards.html.twig → groupes en ordre de mise en place + 3 vues
├─ card/
│  ├─ _grid.html.twig          → grille de vignettes .rb-card-tile (§15.10)
│  ├─ _domains.html.twig       → badges de domaine avec leur symbole (§15.5, §2.4bis)
│  ├─ _types.html.twig         → symboles de type (§15.5bis)
│  └─ {_default,riftbound}/detail.html.twig → panneaux de fiche (§12.1)
├─ session/
│  ├─ new.html.twig            → création d'une partie (sièges, decks, seed)
│  └─ play.html.twig           → shell de partie — PAS le plateau §12.9, cf. étape 13qui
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

src/Plugin/Riftbound/document/boardgame.md   → le pendant Riftbound de §12.9, avec ses numéros
docs/getdesign.md              → ce document
```

```
public/design/                  → les quinze épreuves, ouvrables à /design/*.html
├─ demo.html                    → kitchen-sink de validation visuelle (16 sections)
├─ home.html                    → écran d'accueil de référence (§8.4)
├─ deck.html                    → fiche de deck de référence (§12.3-12.4)
├─ rules.html                   → navigateur de règlement + point de règle (§12.5-12.6)
├─ kpi.html                     → page d'analyse + tiroir KPI (§12.7)
├─ form-kit.html                → catalogue des contrôles de formulaire (§13.6)
├─ nav-table-kit.html           → navbar et tables (§9.1, §15.2)
├─ score-rail.html              → sept traitements de la piste de score (§12.9)
├─ card-fx.html                 → seize effets de carte, trois familles (§15.10bis)
├─ setup.html                   → mise en place de partie, rule 110 (§12.11)
├─ game-state.html              → contrat d'état pour le front (§12.12) — **une étude**,
│                                 dont cinq projections sont fausses et corrigées en §12.12
├─ turn-indicator.html          → tour / priorité / état, trois repères (§12.9) — **six phases**
│                                 depuis le 2026-08-12, un Cleanup n'en est pas une (318, 319)
├─ board-kit.html               → les huit composants du plateau interactif (§12.13)
├─ toast.html                   → toasts : quatre niveaux, deux comportements (§14.2)
└─ toast-variants.html          → six traitements de couleur comparés, ratios mesurés (§14.2)
```

**Les épreuves sont versionnées — écart assumé avec la source, arbitré le 2026-08-09.** La
source hors dépôt pose l'inverse : ce sont des bancs de vérification, ils se régénèrent depuis
le composant, et les suivre en dépôt garantirait qu'ils divergent du CSS qu'ils sont censés
éprouver. L'argument est juste sur le fond mais il ne s'applique pas ici, pour une raison de
fait : ces épreuves ne sont **pas** régénérables depuis le dépôt — elles sont produites hors
dépôt, dans `.local/design/`, qui est gitignoré et absent de tout clone. Les dé-suivre ne
rendrait donc pas la reconstruction possible, elle rendrait la consultation impossible : ce
sont les seules références visuelles des composants, et l'application les sert à `/design/*.html`
justement pour qu'on puisse comparer un écran à son modèle. Elles restent citées comme
livrables en tête de ce document.

Ce que la source avait raison de rappeler, et qui reste vrai : **le CSS fait foi.** Une épreuve
n'est jamais une source — quand elle contredit le thème, c'est elle qui a vieilli. Et une
épreuve absente n'est pas une épreuve manquante : `boardgame.html`, que le §19 de la source
annonce, n'a jamais été livrée ; la géométrie du plateau se vérifie dans
`src/Plugin/Riftbound/document/boardgame.md`.

**Non implémenté à ce jour** : `tools/design/contrast.py`, le rail latéral §9.2, la pastille
`.rb-nav-badge` et les onglets secondaires de §12.3 (leurs écrans n'existent pas — un onglet
qui ne mène nulle part coûte plus cher qu'un onglet absent), les petits multiples par domaine
(§12.4), le **plateau §12.9** (le CSS est là, aucun template ne l'appelle), le rendu du texte
de règles §12.2, et **quinze des seize effets de carte §15.10bis** — seul le foil est rendu, sous
le vocabulaire `.rb-foil*` du dépôt et non les `.fx-*` de l'épreuve (tableau d'écart en §15.10bis).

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

- **Teintes exactes des six domaines** — les couleurs canoniques (rouge/vert/bleu/orange/jaune/
  violet) sont confirmées, mais les hex de §2.4 sont une adaptation néon contrainte par le
  contraste, pas les valeurs officielles. À recaler sur les visuels de rune officiels lorsqu'un
  référentiel fiable existe.

  **Les ids, eux, ne sont plus une hypothèse** (vérifiés en base le 2026-08-03) : la table
  `domain` en porte **sept**, `chaos`, `mind`, `body`, `calm`, `fury`, `order` — et
  `colorless`. Les six premiers ont leur classe `.rb-domain--*` ; **`colorless` n'en a pas**.
  Il correspond à ce que le règlement appelle « no domain » (`163.1.a`), il couvre 78 cartes du
  corpus, et n'étant contraint par aucune identité de domaine il est toujours éligible — donc
  il lui faut un rendu neutre, pas une septième teinte qui le ferait passer pour un domaine.
  L'enum `DomainId` de `CardAst.schema.json` porte les mêmes sept. La source hors dépôt rouvre
  cette question à chaque resynchro (« seul l'id `fury` est confirmé ») : elle est fermée.
- ~~**Rendu des symboles de domaine**~~ — **tranché** (§2.4bis) : SVG inline, tracé unique,
  `viewBox="0 0 24 24"`, `currentColor`, source 64 × 64, fidélité vérifiée à l'IoU. Reste à
  câbler le lien avec `SymbolDictionary.json`.
- **`Champion` est un supertype, pas un type** (§15.5bis, règle 133.7.a) — mis dans la même barre
  de filtres que les cinq types, il produit deux valeurs non exclusives là où les autres le sont.
  Deux issues : le sortir vers un filtre « supertypes » (avec `Signature`, 133.7.b), ou afficher
  que la barre mélange deux dimensions. La première est la seule qui reste vraie vis-à-vis du
  règlement — à trancher avant de câbler le filtre de §10.2.
- **L'icône `Rune` manque** (§15.5bis) — c'est pourtant un type de carte à part entière
  (133.5.a), avec son propre deck et son propre groupe en §12.3. Tant qu'elle manque, la colonne
  « Type » d'une liste ne peut pas être exhaustive : trou connu, à ne pas masquer en repliant les
  runes sur un autre symbole.
- ~~**Seuil atteint simultanément**~~ (§12.9) — **ce n'est plus une hypothèse : le règlement
  l'écrit** (relu le 2026-08-09). `194.2.a` prévoit explicitement « *more than one player has
  points greater than or equal to the Victory Score* » et départage par le nombre de points ;
  `194.2.b` conclut que **à égalité, la partie continue jusqu'à ce qu'un joueur ait plus de
  points dans un cleanup**. Deux joueurs sur la case terminale, personne de gagnant, est donc un
  état du jeu et non un cas de bord. Ce qui reste ouvert n'est plus « est-ce atteignable » mais
  **comment le dessiner** : il faut un troisième état, contesté, distinct de la victoire et
  distinct du repos, que ni `.is-won-p1` / `.is-won-p2` ni le mot « FIN » ne savent porter.
  ~~À traiter dans l'étape 13qui, sans éditer le thème.~~ — **fait le 2026-08-12** : le troisième
  état existe, c'est `.rb-bd__goal.is-contested` (§12.13, section 30 du thème). Il réemploie le
  partage gauche/droite des ticks, ne porte aucun halo, et dit « ÉGALITÉ » plutôt que « FIN ».
  S'y ajoute `.rb-bd__goal-scores` pour les scores au-dessus de 8, que seize crans ne peuvent
  plus distinguer.
- **Choix du premier joueur** (§12.11) — 115 impose un tirage aléatoire, 115.1.a autorise un mode
  à le redéfinir, et le Duel (485.1-485.7) **ne le redéfinit pas** : il compense le second joueur
  par une Rune (485.7). La convention « le gagnant du tirage choisit » n'a donc aucun ancrage ici.
  Si elle est retenue, c'est comme paramètre de mode déclaré règle maison, et il faudra décider si
  485.7 s'applique encore — une compensation qui survit à la disparition de ce qu'elle compensait
  serait un avantage net offert au second joueur.
- ~~**Nom du composant `.rb-hand`**~~ (§12.11) — **tranché le 2026-08-10** : le nom reste au thème
  (main de mulligan) et le dépôt a renommé la sienne en **`.rb-bd-hand`**, `public/css/rb-bd-hand.css`.
  Détail et spécificités en cause dans l'encadré de §12.11. Ce qu'il faut en retenir au-delà du
  cas : **un composant inventé dans le dépôt sous un préfixe `.rb-` peut se faire prendre son nom
  à la resynchro suivante**, sans conflit et sans avertissement — le thème gagne toujours, et le
  seul signe avant-coureur est une règle qui se met à s'appliquer là où on ne l'attendait pas.
  Un nom neuf gagne à porter la famille à laquelle il appartient (`.rb-bd*` pour le plateau).
- **Seuils de coloration des KPI** (§15.3, §12.7) — tranché côté modèle : `KPI_INDEX.md` interdit
  toute couleur tant qu'aucun seuil n'existe, et le seul seuil légitime aujourd'hui
  (`consistencyThreshold`) est une hypothèse d'appelant affichée dans le bandeau de paramètres.
  Reste ouvert : quels seuils métier ajouter quand un corpus de decks existera, et sous quelle
  forme (fixes, ou relatifs à une distribution du corpus).
- **Chevauchement des bandes d'unités** (§12.9) — les zones `*` l'ont, les bandes non, alors
  qu'elles ont le même problème et que la carte de lieu vient de leur retirer une place. Il leur
  manque aussi le sens de remplissage : de quel bout une unité arrive-t-elle sur un champ de
  bataille ?
- **Logement du `facedown_zone`** (§12.9) — un emplacement par Battlefield, à prendre sur la
  hauteur des bandes d'unités, déjà contrainte. Non tranché.
- ~~**Surimpression de la Chain**~~ (§12.9) — **tranché le 2026-08-12** (§12.13) : bande latérale
  ancrée sur l'aire de jeu, voile léger sur le plateau seul, ordre de résolution écrit en toutes
  lettres. Ce qui reste ouvert est plus étroit : **où l'ancrer quand la chaîne dépasse cinq
  éléments** — la bande défilerait, or défiler cache de l'information publique (107.1.d), ce que
  §10.5 refuse ailleurs. Piste : replier les éléments déjà résolus, jamais les éléments en attente.

#### Vocabulaire à aligner avec `boardgame_ux.md` — relevé du 2026-08-12, mis à jour le 08-13

Six points au relevé initial, **deux restent ouverts**. Aucun n'était un désaccord de design : ce
sont deux documents qui ont nommé la même chose deux fois, et il fallait savoir lequel des deux noms
le code porte réellement. Les enums reçus depuis ont tranché tout ce qu'ils pouvaient trancher.

- ~~**`awaiting.kind` (9) contre `DecisionRequest.type` (13).**~~ — **tranché le 2026-08-13, sur
  réception de l'enum** : ce ne sont **pas** le même enum, et ils ne se contredisent pas — ils
  coupent à deux niveaux. Trois des treize (`PLAY_CARD`, `PASS_PRIORITY`, `END_TURN`) sont des
  **actions** et vont dans `legalActions` ; deux (`CHOOSE_MODE`, `CHOOSE_OPTION`) tombent sur le
  même `choice`. Table de correspondance complète en §12.12. **`AwaitingKind` fait foi** pour le
  choix du composant.
- **Le seul cas non couvert : `CHOOSE_LOCATION`** (355.2). Deux complétions cohérentes — un dixième
  `kind` `location`, ou un paramètre de l'action à la manière des cibles. Recommandation et
  arbitrage en §12.12 ; à trancher **quand un producteur existera**, pas avant, sous peine
  d'ajouter une dixième valeur sans producteur.
- **`AwaitingKind::rule()` cite deux règles qui ne fondent pas la demande** — `target` → 756
  (*Untargetability*) au lieu de **355.8**, `choice` → 750 (*Making New Choices*, sur un élément
  déjà finalisé) au lieu de **355.3**. Les deux règles existent, mais elles disent autre chose. À
  corriger **dans le code**, pas seulement ici : `rule()` alimente la puce `.rb-ruleref` qui est
  censée rendre la demande vérifiable. Détail et citations en §12.12.
- **`seq` contre `gameVersion`.** §12.12 fait porter l'idempotence par `seq` (« un numéro périmé
  renvoie 409 ») ; la spec UX nomme le même compteur `gameVersion` (§6, §80). Un seul des deux
  noms est dans le code.
- **`awaiting` contre `decision`.** La projection de §12.12 expose `awaiting` ; le `PlayerGameView`
  de la spec UX expose `decision` (§10).
- ~~**Le `step`, et si la bande de phases doit le montrer.**~~ — **tranché le 2026-08-12, sur
  l'enum** (`Phase::steps()`). Quatre pas nommés sur deux phases seulement : une bande dédiée
  serait vide quatre fois sur six. Le pas s'écrit **en suffixe du segment allumé**
  (`.rb-phase__step`), parce qu'il est un enfant de la phase et non son frère. Détail et
  contre-arguments en §12.9. Les pas de Combat (463) restent hors bande : un Combat survient
  pendant Main (316.6), il n'a pas de place dans l'ordre — le plateau le rend par l'emphase
  (§12.13).

**Ce que les enums ont fermé, et ce qui reste ouvert.** `Phase` (2026-08-12) : six cases
`awaken · beginning · channel · draw · main · ending`, plus `steps()` — les questions de phase et de
pas sont closes, et l'enum a confirmé que « Start of Turn » (315) est un intitulé de regroupement et
non une phase. `AwaitingKind` (2026-08-13) : neuf valeurs identiques à celles de §12.12, `rule()` et
`producers()` — la question du découpage est close, et deux citations de règle sont à corriger dans
le code. **Reste la classe de projection**, que je n'ai pas vue : `seq`/`gameVersion` et
`awaiting`/`decision` en dépendent, et **c'est le dépôt qui doit trancher** — ce document ne renomme
rien qu'il n'a pas vu.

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
