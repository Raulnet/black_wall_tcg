# Task 35 — le `conditional` exécuté : « *if* » comme lecture du plateau (740, 355.9.b)

**Cadrée le 2026-08-25, sur `main` à `042e82f`.** Moteur, **deux tranches**, zéro schéma attendu
(une condition se lit, elle ne se stocke pas), zéro CSS, zéro JS. **27 cartes** refusées sous
`unsupported_node: conditional` (126 artefacts en portent un, la plupart refusés plus haut), dont
`En Garde` — sortie de la liste jouable à la task-27 pour être **juste** — et c'est la première
task depuis la 23 qui puisse faire bouger la **première** colonne de la couverture (18 jouables
avec effet, inchangée depuis `Cleave`).

## Le fait

Un `conditional` est `{condition, then, else?}`. La task-27 a montré que la condition d'`En Garde`
(« *if it is the only unit you control there* ») est le prédicat **`alone`** que la 740.2.a
définit comme terme de carte, porté par l'artefact en `existence` niée + `excludes` +
`location_of_binding`. Ce que le moteur doit savoir faire est **évaluer un prédicat de plateau au
moment de la résolution** (359.3.d, de haut en bas ; 340.1, in their entirety) — jamais avant, la
355.8 ne demande une cible légale qu'à l'annonce.

**Le vocabulaire des conditions du corpus est à MESURER avant d'écrire** : combien de formes
(`existence`, `statComparison` sur Might — 708 « *is Mighty* » —, `event_occurred` « *if you've
played an Equipment this turn* », `controls`, `alone`, `cost_paid`…), et laquelle est exécutable
avec ce que le moteur lit déjà (`LayersResolver`, `Battlefield`, les compteurs). Le dossier de
task-27 en compte une partie.

## Références

- Règlement : 740 (les termes de carte : `alone` 740.2.a, `Mighty` 708…), 359.3.d, 340.1, 355.9.b
  (« *here* »), 419.3 (« *Then, if it had* » — le look-back de la 359.3.e.13, `Death from Below`).
- `RiftboundEffectCompiler` (le refus `conditional`, la construction des `CompiledInstruction`),
  `EffectExecutor` (la boucle des instructions, la suspension 7b), `TargetRequirement`
  (`atBattlefield`, la forme d'un prédicat déjà écrit), `LayersResolver` (Might courante = « is
  Mighty »), `ConditionalEffectParser` et le schéma CardAst (`condition.kind`).
- `docs/tasks/task-27-…` (« livrée » : la forme d'`alone`, les 11 autres cartes), `#en-garde-incomplet`.

## Spécification

### Tranche 1 — le prédicat, et `alone`

1. Une interface `BoardPredicate` (plugin, `Game/Effect/Condition/`) évaluée par `EffectExecutor`
   **au rang** de l'instruction, avec `then` exécuté ou non ; `else` s'il existe.
2. Le compilateur accepte un `conditional` dont la condition est d'une forme **implémentée** et
   refuse les autres **par leur nom** (`conditional:{kind}`), comme `grant_keyword:{keyword}` —
   `unsupported_node: conditional` se scinde en autant de lignes que de formes, chacune comptée.
3. `alone` d'abord (740.2.a) — `En Garde` **rentre** (17 → 18), un scénario rejouable qui tient
   les deux branches (seule à la Location → +2 ; accompagnée → +1).
4. Un test daté par forme refusée.

### Tranche 2 — les formes que le plateau lit déjà

`statComparison` sur Might (« *if it has 5+ [M]* », 708 — le résolveur), `controls` (« *if you
control a Battlefield* », 190), `event_occurred` **seulement** si un fait du tour est déjà stocké
(`scoredThisTurn` ; « *played an Equipment this turn* » demanderait un champ, donc un schéma → à
nommer, pas à écrire). Cartes entrantes nommées une par une ; les `optional` (« *you may* ») restent
dehors (une question, machinerie 7b).

## Décisions ⚖️

### ⚖️ n°1 — le look-back de la 359.3.e.13 (« *if it **had*** »)

`Death from Below` lit une propriété d'un objet **déjà parti** au Trash. **Option A** : hors
périmètre, refus nommé `conditional:look_back` — la 419.3 (rejeu depuis une zone) est de toute
façon sans producteur ; **Option B** : un instantané de l'objet pris au Kill, porté par le pas —
donc un état de plus. **Recommandation : A.**

**Tranché (Raulnet, 2026-08-25) : A.**

### ⚖️ n°2 — une condition qui demande un fait du tour non stocké

« *if you've played an Equipment this turn* » (14 cartes, la Legend d'Azir). **Option A** : ne pas
l'écrire dans cette task, refus nommé `conditional:event_occurred:{event}` ; **Option B** : un
journal de tour (`playedThisTurn`) sur `Boardgame`, schéma 1.23. **Recommandation : A** — un
schéma pour une forme se cadre seul, avec son compte de cartes.

**Tranché (Raulnet, 2026-08-25) : A.**

## Mesure de fin

Couverture : première colonne **18 → ≥ 19** (`En Garde` + ce que la tranche 2 ouvre, nommés),
`conditional` 27 → scindé en formes ; Lux/Garen : remesure (les deux decks ne portent pas `En
Garde` ; si une carte de la tranche 2 y est, l'issue bouge) ; `Lee Sin`/`Garen` pour `En Garde` si
elle y est ; `make test` +N ; stan, cs, db-e2e à l'identique.

## Hors périmètre — nommé

`optional` (« *you may* »), le look-back (⚖️ n°1), les faits de tour non stockés (⚖️ n°2), les
conditions de **coût** (`cost_gated`, 22 — task-29 tranche 2 en a écrit la moitié), `choose` (40).

---

## La mesure d'entrée — 2026-08-26, sur `main` à `740cced`

**Les deux chiffres du cadrage sont périmés, et le corpus a bougé entre les deux dates.** Le
cadrage annonçait « **126** `conditional`, **27** cartes refusées sous ce seul motif » ; la mesure
rend **135** nœuds et **32** cartes. L'écart vient de la task-27, qui a fait *produire* des
`conditional` à la grammaire là où elle en perdait (`En Garde` en est un), et de la task-39, qui a
ouvert 28 cartes sur un refus plus profond.

### Ce que la condition d'un `conditional` peut être — 135 nœuds, 8 formes

| `condition.kind` | nœuds | cartes | Évaluable avec ce que le moteur lit déjà ? |
|---|---|---|---|
| `named` | 46 | 44 | **selon l'identifiant** — `is_mighty` (708) oui, `is_empowered`/`paid_additional_cost` non |
| `existence` | 36 | 36 | **oui pour trois formes sur treize** — un compte d'unités à une Location |
| `comparison` | 24 | 24 | non — une statistique lue pendant la résolution |
| `matches_filter` | 11 | 10 | non |
| `logical` | 10 | 10 | non — une composition de prédicats |
| `event_occurred` | 4 | 4 | **non, et pas pour la raison prévue** — voir plus bas |
| `within_range` | 3 | 3 | non |
| `unresolved` | 1 | 1 | non — un trou de grammaire |

Les `named` se répartissent ainsi : `paid_additional_cost` 21, `is_empowered` 11,
`is_at_battlefield` 3, `is_stunned` 2, `is_equipped` 2, `is_beginning_phase` 2, `is_your_turn` 2,
`was_played_from_hand` 1, **`is_mighty` 1**, `is_attacker` 1.

### Ce qui BLOQUE réellement une carte — 38 nœuds sur 37 cartes

Un `conditional` ne refuse une carte que s'il est atteint par `flatten()`, et le motif rapporté est
le **premier** refus. Ces 37 cartes portent 38 nœuds bloquants, dont **32** rendent le détail
`conditional` ; les cinq autres tombent sur `choose`, `create_token` ou `delayed` d'abord.

| Forme de la condition | Cartes |
|---|---|
| `existence` **niée**, `excludes` + Location du sujet — **`alone`, 740.2.a** | **1** — `En Garde` |
| `existence` positive, unités amies | 5 — `Poro Herder`, `Dropboarder`, `Production Surge`, `Tomb-Raider Barbara`, `Siphoning Strike` |
| `existence` positive + `namedConditions` à un Battlefield | 5 — les cinq `Shen` |
| `logical` | 4 — `Drag Under`, `Smoke and Mirrors`, `Ivern` ×2 |
| `existence` positive + `namedConditions` | 3 — `The Grand Plaza`, `Monster Harpoon`, `Shock Blast` |
| `comparison` | 3 — `Kinkou Initiate`, `Death from Below`, `Wind and Ghosts` |
| `existence` niée sans exclusion | 2 — `Disintegrate`, `Smite` |
| `existence` niée + `excludes`, **sans** Location | 2 — les deux `Lonely Poro` |
| `existence` positive + `excludes` | 2 — `Loyal Poro`, `Patched Porobot` |
| `named:is_beginning_phase` | 2 — les deux `LeBlanc, Fragmented` |
| `named:is_empowered` | 2 — `Tomb-Raider Barbara`, `Guttural Roar` |
| `named:is_mighty` / `:is_stunned` / `:is_attacker` | 3 |
| `event_occurred:permanent_killed` / `:card_played` | 2 |
| `within_range` | 1 — `Find Your Center` |
| `existence` niée en Champion Zone | 1 — `Hallowed Tomb` |

**⚠️ ET LE ⚖️ n°2 N'A AUCUN PRODUCTEUR À TRANCHER.** Il opposait « écrire `event_occurred` sur un
fait de tour déjà stocké (`scoredThisTurn`) » à « un journal de tour, schéma 1.23 ». Les **quatre**
`event_occurred` du corpus nomment `reveal` (×2), `card_played` et `permanent_killed` — **aucun**
n'est `scoredThisTurn`, et aucun n'est lisible sur le plateau. L'option A est donc appliquée
**intégralement** : tous refusés par leur nom, et il n'y avait pas de moitié à écrire.

### Ce que ça décide

La tranche 1 écrit `alone` (740.2.a), la seule forme qui ait sa **définition dans le règlement** et
son prédicat déjà exprimé par la grammaire. La tranche 2 prend ce que le plateau lit déjà — le reste
des `existence` d'unités et le `named:is_mighty` de la 708 — et refuse le reste par son nom.

---

## Tranche 1 — livrée (2026-08-26)

### Livré

- **`BoardPredicate`** (`Game/Effect/Condition/`) — un `Boardgame` entre, un booléen sort, la
  méthode ne rend pas le plateau. Ses implémentations sont **fermées** comme les deux dictionnaires
  d'instructions : « *jamais un prédicat par carte* » ;
- **`UnitIsAlone`** (740.2.a) — aucune autre unité amie à la **Location** du sujet ;
- **`ConditionalInstruction`** — la **troisième** nature d'instruction, après la Game Action
  (408-444) et l'effet de couche (473-480). Elle occupe un **rang** et `EffectExecutor::branch()`
  l'évalue là, ce que la 359.3.d demande ;
- **`EffectStep::$boundToStep`** — la **liaison** de la 359.3.e.14, troisième façon de porter une
  cible après l'instance interne et la contrainte à choisir ;
- le compilateur **scinde** `unsupported_node: conditional` en une ligne par forme de condition ;
- **`En Garde` (ogn-046-298) RENTRE** : `modifier:might:increase:this_turn → conditional:alone` ;
- deux **scénarios rejouables** qui tiennent les deux branches, et un `#grant-declare` sur le runner
  qui est le `#kill-declare` de la task-16 appliqué à une carte à condition.

### Trouvé

- **⚠️ LA STRUCTURE ANNONCÉE PAR `CompiledEffect` `#plat` N'A PAS ÉTÉ RETENUE, et son objection
  non plus.** Ce docblock écrivait « *le jour où ils entrent, ils entrent comme structure ici — pas
  comme un champ `condition` sur `EffectStep`, qui rendrait chaque handler responsable de la logique
  de la carte* ». L'objection vise le **champ de garde** et elle est juste ; la forme retenue n'est
  ni l'un ni l'autre — une **instruction**, donc la condition vit à un seul endroit, aucun handler
  n'a gagné un paramètre, et `$steps` reste la **liste plate** dont l'index est le rang que la
  355.8 clefe. Une structure d'arbre aurait rendu composite la clef de `targetRequirements()` ;
- **⚠️ ET LA VRAIE DÉPENDANCE DE LA TRANCHE N'EST PAS DANS LE CADRAGE — c'est la LIAISON.**
  `En Garde` ne peut pas entrer par le seul `conditional` : sa branche vise « *it* », que l'artefact
  écrit `reference: {role: target_binding}` et que `requirement()` refusait sous
  `targeting_effect: …:reference`. Le docblock de cette méthode nommait déjà le travail —
  « *355.15 — une cible **déjà choisie**, rejouée plus loin : une table de liaisons, pas un choix* »
  — et c'est cette table qu'il a fallu écrire (`flattenInto()` `#liaisons`). Le cadrage ne
  mentionne ni la 359.3.e.14 ni ce refus ;
- **⚠️ 709 ARRIVE AVEC LA BRANCHE VRAIE, et personne ne l'avait prévu.** Une unité à 3 imprimés
  passe à **5** quand la condition tient — donc elle « *is Mighty* » (708) et `became_mighty` part
  au Cleanup suivant (task-25). La branche fausse s'arrête à 4 et ne crie rien : c'est le couple de
  scénarios qui rend le fait visible, et il est asserté plutôt que subi ;
- **la lecture de l'artefact et celle de la RÈGLE divergent sur un mot, et c'est la règle qui
  gagne.** La grammaire écrit `zone: {zoneId: battlefield, location: {reference:
  location_of_binding}}` pour « *there* » ; la 740.2.a dit « *at the same **location*** », et la
  141.1.a.1 fait de la Base une Location. Pris à la lettre, l'artefact rendrait `false` sur une
  unité seule à sa Base — c'est-à-dire appliquerait **moins** que la carte dans le cas le plus
  fréquent. `UnitIsAlone` `#la-location-et-pas-le-battlefield` retient la règle, et le scénario met
  sa cible à la **Base** exprès ;
- **l'aveu de `UnitMight` change de camp en changeant de lecteur**, ce que la task-38 avait payé et
  écrit : « *un aveu est sûr LÀ OÙ IL EST LU* ». La 323.5 en tire une **inaction**, ce prédicat en
  tire une **action** — une unité que le montage n'a pas décrite n'en est pas une, donc le sujet
  paraît seul et gagne un bonus qu'il ne devrait pas avoir. La conséquence est une discipline de
  **fixture**, écrite dans les deux tests qui la respectent.

### Mesuré

| | avant | après |
|---|---|---|
| jouables avec effet | 18 | **19** |
| exécutables sans effet | 89 | **89** |
| refusées | 1 073 | **1 072** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_node` | 190 | **189** |
| dont `conditional` | **32, opaque** | **0** — scindé en 8 lignes nommées |
| liste jouable, plateau vide | 48 | **48** |
| liste jouable, une unité au Battlefield | 54 | **55** (écart 6 → **7**) |
| `make test` | 1 949 | **1 973** (36 279 assertions) |

Le refus scindé : `conditional:existence` 18, `conditional:replaces_previous` 6,
`conditional:comparison` 2, `conditional:event_occurred:card_played` 1,
`conditional:event_occurred:permanent_killed` 1, `conditional:logical` 1,
`conditional:within_range` 1, `conditional:named:is_mighty` 1. **Total 31, plus `En Garde`
entrée = les 32 d'avant.**

`test-suites-check` 1 973 = 1181+205+499+88, `make stan` [OK] No errors, baseline inchangée,
`make cs` 0 fichier sur 694, `make db-e2e` remonte les **sept** plateaux aux mêmes comptes
(20/117/15/118/17/46/111, aucun checkpoint n'a rougi).

### CPU vs CPU — un ZÉRO, et sa cause est mesurée

`Lux Proving Grounds` / `Garen Proving Grounds` **identique graine par graine** : 17/50/32,1/σ9,5,
20-10, 427 cartes, 2 047 taps, 26 cibles, 276 résolutions, 13 630 pas, 0 Burn Out,
`draw` 138 / `deal_damage` 84 / `kill` 54. Aucun des deux ne porte `En Garde` — preuve de
non-régression.

**Deux decks du corpus la portent, et AUCUN des deux ne peut servir de seconde paire :**

- **`Yi Proving Grounds` (3 exemplaires) ne se monte pas** — « *has no Champion Legend to place in
  the Legend Zone* ». Sa ligne `Legend:` nomme « Master Yi, Wuju Bladesman », **que le corpus ne
  contient pas** (il connaît `Master Yi, Tempered` et `Master Yi, Unstoppable`). C'est un défaut de
  liste **antérieur** à cette task, constaté et non corrigé ici ;
- **`Azir Emperor Of The Sands Germany Rocklho` (3 exemplaires) se monte, et joue `En Garde`
  ZÉRO fois** — avant comme après, à la ligne près : 17/39/20,9/σ5,7, 0-30, 324 cartes, 811 taps,
  17 cibles, 39 résolutions (`draw` 39, `modifier:might:increase:this_turn` 39), même suite par
  graine.

**La cause est structurelle et se mesure en une ligne : ce deck n'a AUCUNE unité que le moteur
sache poser.** Ses seules cartes jouables au main deck sont six Gear (task-38), les runes, plus
`Discipline` et `En Garde`. La 355.8 exige une cible légale pour poser la carte sur la Chain, et
`En Garde` demande une unité **amie** (740.1.a) — donc elle n'est jamais offerte à ce siège. Les 39
`modifier` sont ceux de `Discipline`, qui vise « *a unit* » tout court et peut donc viser l'unité
adverse.

C'est la phrase que ce dossier écrit depuis la task-07 — « *une mesure CPU vs CPU est d'abord une
mesure de ce que le corpus laisse jouer* » — dans sa forme la plus stricte : ici ce n'est pas le
deck qui manque la carte, c'est la carte qui manque une **cible** que ce deck ne produit jamais.

### Écarté nommément

- **la seconde `existence`** (`Lonely Poro`, `Loyal Poro`, `Poro Herder`…) — c'est la tranche 2 ;
- **`replacesPrevious`** (158.2, 6 cartes) — la branche **remplace** le pas d'avant, donc l'exécuter
  comme un ajout appliquerait deux instructions là où la carte en applique une. Refusé par son nom,
  et le contrôle passe **avant** celui de la condition : c'est la propriété la plus dangereuse ;
- **une branche qui demande une cible NEUVE** — la table des cibles est clefée par le rang, et un
  pas niché n'en a pas. Refusé sous `targeting_effect`, avec un test ;
- **une branche qui fait choisir dans une main** (422.1.a) — une suspension porte UN rang
  (schéma 1.15) et pas un chemin ; `ConditionalInstruction::choosesFromHand()` répond `false` de
  bonne foi parce que ce refus la rend vraie ;
- **le look-back (⚖️ n°1)** et **les faits de tour (⚖️ n°2)**, tous deux appliqués en option A ;
- **aucun parcours Playwright, aucun plateau pré-monté neuf, aucune ligne de JS ni de CSS** : ce que
  la tranche rend visible est une Might qui monte de 1 de plus, c'est-à-dire la remontée
  `#unite-blessee` inchangée. Les sept plateaux existants sont remontés à l'identique.

### À vérifier au merge

`make js-e2e`, `make js-test` et `make js-e2e-full` n'ont pas été rejoués — aucune ligne de JS, de
CSS ni de projection ne bouge, et le parcours `@long` déroule `Lux` contre `Garen`, dont la remesure
est identique graine par graine. C'est une **prédiction, pas une mesure**. Les trois rapports
CardAst n'ont pas été rejoués non plus : la tranche ne touche pas la grammaire.

---

## Tranche 2 — livrée (2026-08-26)

**⚠️ ELLE N'OUVRE AUCUNE CARTE, ET LES TROIS FORMES QUE LE CADRAGE NOMMAIT SONT TOUTES BLOQUÉES.**
C'est le résultat, mesuré avant d'écrire une ligne, et il vaut mieux que ce que la spécification
prévoyait : chacune des trois est bloquée par une raison **différente**, et chacune est nommée.

| Ce que le cadrage demandait | Ce que le corpus en dit |
|---|---|
| `statComparison` sur Might (708) | **1 carte**, `Unsung Hero` — et c'est « *If I **was** Mighty* », un Deathknell : un **look-back**, hors périmètre par le ⚖️ n°1 |
| `controls` (190) | **aucune forme propre** — les seize `existence` restantes demandent un compte, un tag, un type ou un état nommé |
| `event_occurred` sur `scoredThisTurn` | **aucun producteur** — les quatre du corpus nomment `reveal` ×2, `card_played`, `permanent_killed` |

### Livré

- **`ChampionZoneIsEmpty`** (108.3) — la **seule** autre `existence` qu'un plateau sache honorer, et
  elle a été trouvée par la mesure et non prévue : elle ne demande ni type, ni tag, ni compte, mais
  si une **zone** contient une carte ;
- **le look-back refusé par son nom** — `conditional:look_back`, ⚖️ n°1 option A. La détection est
  `GameEvent::looksBack()` et jamais une lecture de temps grammatical : c'est l'**événement** qui dit
  que l'objet a pu quitter sa zone (808.1.d.3), et le détecteur de déclenchements pose déjà cette
  question ;
- **`conditional:existence` scindé en cinq lignes nommées**, chacune disant son travail ;
- des tests **datés** par forme, et un test de prédicat.

### Trouvé

- **⚠️ LA 708 N'EST PAS BLOQUÉE PAR LE RÉSOLVEUR, ELLE EST BLOQUÉE PAR LA ZONE.** Le cadrage
  écrivait « *`statComparison` sur Might (708, **le résolveur**)* », donc supposait que le travail
  était de lire une Might. Il ne l'est pas : `Unsung Hero` est la seule carte du corpus à porter
  `is_mighty`, c'est un **Deathknell**, et quand sa capacité résout la carte est déjà au Trash
  (808.1.d.2). Un `LayersResolver` y répondrait **toujours faux** — 711 rend la Might imprimée hors
  du Board, et la 359.3.e.12 la déclare indéfinie. Écrire le prédicat aurait produit une carte
  jouable dont la condition ne tient jamais : le silence exact que `#tout-ou-rien` refuse ;
- **le look-back N'EST PAS un cas de `Death from Below`**, contrairement à ce que le ⚖️ n°1
  laissait croire. Il le nommait comme « *une propriété d'un objet déjà parti au Trash* » sur une
  carte dont la 419.3 est de toute façon sans producteur ; le corpus en compte **quatre capacités
  réelles et atteignables** — `Unsung Hero`, les deux `Lonely Poro` et `Loyal Poro` — qui seraient
  entrées en promettant une condition fausse. L'arbitrage valait donc plus cher qu'annoncé ;
- **⚠️ ET LA GRAMMAIRE PERD LE « *here* » DES DEUX `Lonely Poro`.** Leur texte de rappel dit « *I'm
  alone if there are no other friendly units **here*** » et leur artefact écrit `zone: null` — donc
  un compte **global** là où la carte le borne à une Location. C'est le piège que `docs/CARDAST.md`
  décrit (« structurellement valide, sémantiquement faux »), invisible aux trois rapports. Il ne
  change rien ici — le look-back les refuse d'abord — et il est **nommé plutôt que corrigé** : le
  réparer est un travail de pipeline, pas de moteur ;
- **le seul mouvement de refus est un refus PLUS PROFOND**, et c'est le comportement voulu :
  `Hallowed Tomb` passe de `conditional:existence` à `unsupported_node: optional`, c'est-à-dire
  que sa condition compile désormais et que seule la suite la retient.

### Mesuré

| | tranche 1 | tranche 2 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 89 | **89** |
| refusées | 1 072 | **1 072** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_node` | 189 | **189** |
| dont `conditional:existence` | **18, opaque** | **0** — scindé en quatre lignes |
| dont `conditional:look_back` | 0 | **4** |
| dont `unsupported_node: optional` | 16 | **17** (`Hallowed Tomb`, refus plus profond) |
| listes de corpus | 48 / 55 | **48 / 55** |
| `make test` | 1 973 | **1 984** (36 310 assertions) |

Le refus scindé, après les deux tranches : `conditional:existence:named_conditions` 7,
`conditional:replaces_previous` 6, **`conditional:look_back` 4**,
`conditional:existence:count` 3, `conditional:comparison` 2,
`conditional:existence:reference` 2, `conditional:existence:tags` 2,
`conditional:event_occurred:card_played` 1, `conditional:event_occurred:permanent_killed` 1,
`conditional:logical` 1, `conditional:within_range` 1. **Onze lignes là où il y avait un mot.**

`test-suites-check` 1 984 = 1192+205+499+88, `make stan` [OK] No errors, baseline inchangée,
`make cs` 0 fichier sur 696, `make db-e2e` remonte les sept plateaux aux mêmes comptes
(20/117/15/118/17/46/111).

### CPU vs CPU

`Lux Proving Grounds` / `Garen Proving Grounds` **identique graine par graine**, aux mêmes chiffres
que la tranche 1 (17/50/32,1/σ9,5, 20-10, 427 cartes, 2 047 taps, 26 cibles, 276 résolutions,
13 630 pas, 0 Burn Out). Aucune seconde paire n'est mesurable et la raison a changé : la tranche
n'ouvre **aucune carte**, donc il n'y a pas de carte pour laquelle en choisir une. Base de mesure
supprimée.

### Écarté nommément

- **`UnitIsMighty` (708) n'est PAS écrit** — sa seule carte est un look-back, donc il serait un
  prédicat **sans appelant possible**, pas un « écrit et inatteignable » qu'une tranche ultérieure
  ouvrirait. La task-04 a payé une fois pour de la machinerie sans entrée ;
- **le compte** (`at_least`, `exactly`) — il demanderait un prédicat qui **dénombre**, donc une
  seconde famille de prédicats et non une forme de plus ; huit capacités, dont les cinq `Shen` ;
- **le type et le tag** sur le Board — `Game/` ne lit aucun corpus, donc « trois Gear » et « un
  Poro » demanderaient un lecteur de classifications au moteur, ce que §7.3 range dehors ;
- **`namedConditions`** — sept capacités, et aucun des trois états nommés n'a de producteur ;
- **`359.3.e.14.b`** (« *if this kills it* ») — une référence au **geste** et non à une population,
  que la règle distingue en toutes lettres ;
- **le « *here* » perdu des `Lonely Poro`** — un trou de grammaire, nommé et non corrigé ;
- **aucun scénario rejouable neuf** : la tranche n'ajoute aucun chemin de résolution qu'une partie
  puisse emprunter, et les deux scénarios de la tranche 1 tiennent déjà les deux branches d'un
  `conditional`.

### À vérifier au merge

Comme la tranche 1 : `make js-e2e`, `make js-test`, `make js-e2e-full` et les trois rapports CardAst
n'ont pas été rejoués — aucune ligne de JS, de CSS, de projection ni de grammaire ne bouge.
