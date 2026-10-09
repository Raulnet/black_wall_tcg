# Task 139 — une passive de LIEU qui vise sa GARNISON, les deux camps (363, 141.1.a.1, 740.1.a) : « *Units here have +1 [M]* », « *Units here have [Ganking]* » — cinq cartes, aucun schéma

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

> **DIFFÉRÉE le 2026-09-22** ([ADR 0074](../adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md)) : les chantiers se dépilent dans l'ordre des Sets, et ses cartes (`ogn-294`, `ogn-297`) sont à la fin de la pile OGN. Le cadrage et ses deux ⚖️ confirmés restent valables tels quels ; **son ⚖️ n°2 (la boucle de `KeywordsResolver::has()` sur une passive) est pris en avance par la task-144** pour `Raging Soul`, et elle le réemploiera.

**Cadrée le 2026-09-16, plan 22 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-16, « ok cadre les 4 dossiers », les recommandations en A).** Zéro JS/CSS, **aucun
schéma** : une passive se relit de l'artefact à chaque calcul (363), et ce qui manque est un
PÉRIMÈTRE de collecte et une boucle de lecteur — deux aveux datés, pas un état.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `6f1ceff3`, 2026-09-16)

### `unsupported_ability:static:target:each:any` — 4 Battlefields, 4 à obstacle unique

| Carte | Le texte | Ce que le lieu accorde | À qui |
|---|---|---|---|
| `Trifarian War Camp` (ogn-294-298) | *Units here have +1 [M]. (This includes attackers.)* | de la Might (477.3) | TOUTE unité au lieu, les deux camps (`controller: null`) |
| `Windswept Hillock` (ogn-297-298) | *Units here have [Ganking].* | une permission de Move (810) | idem |
| `Kinkou Temple` (ven-159-166) | *Units here with [Tank] have +1 [M].* | de la Might | celles qui ont `[Tank]` (815) — un filtre par mot-clef |
| `Black Flame Altar` (unl-208-219) | *Units here with [Temporary] have [Shield].* | `[Shield]` (807) | celles qui ont `[Temporary]` — un filtre par mot-clef |

### `static:condition:alone:controller:any` — 1 carte, laissée par la 131

| `Forbidding Waste` (unl-210-219) | *While a unit here is defending alone, it has −2 [M].* | −2 de Might, sous condition (131 : `and(is_defender, alone)` — lue) | l'unité qui défend seule ici, quel que soit son camp |

**Les deux aveux sont écrits au bon endroit et se citent l'un l'autre** :

- `LayersResolver::friendlyGrants()` `#chaque-ami` balaie **le Board du CONTRÔLEUR** de l'objet
  visité — « *friendly* » est relatif au contrôleur de la capacité (740.1.a), donc « une passive du
  siège d'en face ne peut pas atteindre cette boucle ». Un LIEU n'a pas ce mot : « *Units here* »
  n'a pas de camp, et la 141.1.a.1 fait d'un Battlefield une CASE dont la garnison est mixte. La 131
  l'a mesuré sur `Forbidding Waste` : « *un lieu qui vise les deux camps demande un second
  périmètre de collecte et une septième source au résolveur* » ;
- `#pas-le-carton-du-lieu` : « *Le carton d'un Battlefield (107.2) n'est PAS balayé, et ça ne
  coûte rien aujourd'hui* » — les trois cartes citées étaient refusées par leur filtre, donc
  balayer produisait la même liste vide. **Ce n'est plus vrai** : le filtre par tag est lu depuis
  la 113, la condition depuis la 131, et les quatre lieux du tableau sont refusés par la seule
  PORTÉE (`each:any`) ;
- `KeywordsResolver::has()` `#pas-la-passive-amie` : « *une passive amie qui accorderait
  `[Ganking]` ou `[Ambush]` échapperait à `has()`* … *Il n'en a aucun aujourd'hui, mesuré* … *Le
  jour où une carte accordera une permission de Move par une passive amie, c'est ICI qu'il faudra
  ajouter la boucle manquante* ». `Windswept Hillock` est cette carte, et la 113 a nommé le même
  trou sous `static:grant_keyword:{id}:no_continuous_reader` (`[Vision]`, `[Ganking]`,
  `[Weaponmaster]` accordés — `Gemcraft Seer` SORTANTE).

## Ce qui existe, `fichier:ligne`

- `Game/Layers/LayersResolver.php:697-730` (`friendlyGrants()`, `#chaque-ami`,
  `#pas-le-carton-du-lieu`), `:906-910` (`boardObjectsOf()` — les trois zones balayées : Base,
  garnisons, Legend Zone), `abilityLayer()` (les sept sources continues, `MightKeyword::cases()`),
  `#snapshotting` ; `Game/Layers/FriendlyGrant.php` (`condition`, `sourceOnly`, le tag de la 113
  `#le-quatrieme-predicat`, `#trois-predicats-et-pas-un-filtre`) ; `ContinuousGrant` ;
- `Game/Layers/KeywordsResolver.php:92-175` (`has()`, `#pas-la-passive-amie`, `#un-seul-lecteur`) ;
  `GrantableKeywords` (six familles, `tryFrom()` ne distingue pas la famille) ; `MoveKeyword` /
  `PlayKeyword` / `MightKeyword` / `AssignmentKeyword` (815.3 `hasTank()`) ;
- `Service/GameSetup/PassiveAbility.php` (`grantsIn()`, `targetOf()` — `each:any` refusé par sa
  portée), `ConditionalPassiveShape` (118), `ExistenceConditionShape` ; `#le-here-dun-lieu-cible-aussi`
  (118 — la carte d'un lieu résout « *here* » à son propre index, `RiftboundTargetView::locationOf()`
  `#la-carte-dun-lieu-est-le-lieu`) ; `PermissionRestrictions` `#les-deux-boards` (89 — le balayage
  des DEUX Boards, la carte d'un lieu en source : `Vilemaw's Lair`) ;
- `Battlefield::$card` (107.2), `$units` (141.1.a.1), `controllerIndex()` (190.2) ;
  `StandardMove::destinations()` (144.4, `[Ganking]` lu par `KeywordsResolver::has()`) ;
  `CombatProcess::totalMight()` (465.2.a/b — `[Shield]` en défense, `[Assault]` en attaque, 807) ;
- la 131 : `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md#compter-comparer-exister` (« un lieu qui vise les DEUX camps »),
  `docs/tasks/task-131-…#mesures` ; la 113 : `#le-tag-dune-population`.

## Spécification — deux tranches, un commit chacune

### T1 — le périmètre, puis la boucle

1. **⚖️ n°1 — le carton du lieu est une SOURCE pour toute sa garnison, les deux camps** : **option
   A** — `LayersResolver` gagne un second périmètre de collecte à côté de `friendlyGrants()` :
   `locationGrants(game, card)` lit la carte du Battlefield **où l'objet visité se trouve**
   (141.1.a.1 — une unité à la Base ou en Legend Zone n'en a aucune) et rend ses accords `static`
   de portée « *Units here* » (`target.determiner: each`, filtre sans `controller`, `location:
   here`), avec ses prédicats (le tag 113, le mot-clef — un filtre `hasKeywordIds` lu par
   `KeywordsResolver::has()` à la couche 0, JAMAIS par `of()`, la borne de la 476 —, la condition
   131). C'est la **huitième source continue** du résolveur, lue par les trois questions (`of()`,
   `hasTank()`, `deflectValueOf()`) sans une boucle dupliquée, et la 740.1.a n'y entre PAS :
   « *here* » nomme une case, pas un camp — la stance de `PermissionRestrictions` `#les-deux-boards`
   pour une interdiction de lieu (89, `Vilemaw's Lair`). **Rien n'est stocké** (363). Le timestamp
   de la 480 : après les sources du contrôleur, dans l'ordre de la 190. **Option B** — étendre
   `friendlyGrants()` au lieu : le mot « friendly » y est un prédicat de camp que ces cartes
   n'ont pas, et l'étendre ferait lire « *Your units here* » (un camp) et « *Units here* » (les
   deux) par le même chemin.
2. **⚖️ n°2 — `KeywordsResolver::has()` lit ENFIN les passives amies et de lieu** : **option A** —
   la boucle manquante de `#pas-la-passive-amie` est écrite : `has()` relit `friendlyGrants()` ET
   `locationGrants()` pour TOUTE famille de `GrantableKeywords` (pas seulement `MightKeyword`), ce
   qui fait entrer `[Ganking]` de `Windswept Hillock` (810, lu par `StandardMove::destinations()`)
   et **rouvre le refus de la 113** `static:grant_keyword:{id}:no_continuous_reader` — `[Vision]`,
   `[Ganking]`, `[Weaponmaster]` accordés par une passive amie, dont `Gemcraft Seer` (à mesurer :
   entre-t-elle, et par quel lecteur — un `[Vision]` accordé se lit à la POSE, 817, donc au site de
   `PlayCard::enterTheBoard()`). Le point fixe de la 476 ne se relance pas : un mot-clef n'est pas
   une Might. **Option B** — une boucle dans `LayersResolver` : il ne connaît que les mots-clefs de
   Might, et `#un-seul-lecteur` existe pour que `has()` soit le seul à répondre « cet objet a T ».
3. Cartes : Trifarian War Camp (+1 aux unités des DEUX camps, attaquants compris — la 807.1.d.1 ne
   borne pas une Might permanente), Windswept Hillock (`[Ganking]` aux deux camps : une unité
   ennemie AU lieu peut bouger de Battlefield à Battlefield), Kinkou Temple (`hasKeywordIds:
   [tank]` — `[Tank]` imprimé OU accordé, par `has()`), Black Flame Altar (`hasKeywordIds:
   [temporary]` — les tokens et `[Temporary]` de la 57 —, `[Shield]` accordé, 807 en défense),
   Forbidding Waste (131 : −2 sous `and(is_defender, alone)`, relu par objet, sur l'unité de
   l'UN OU L'AUTRE camp). Ce qui ne se lit pas garde un refus par son nom (`static:location:{forme}`).
4. Tests : une unité amie ET une ennemie à Trifarian War Camp lisent +1, une unité à la Base 0 ;
   une unité ennemie à Windswept Hillock a `move:` vers l'autre Battlefield, une unité à l'autre lieu
   non ; Kinkou Temple : +1 seulement avec `[Tank]`, imprimé ou accordé ; Black Flame Altar : un
   `[Temporary]` défend avec `[Shield]` ; Forbidding Waste : −2 sur l'unité ennemie qui défend
   seule, 0 avec une amie ; le point fixe converge (une passive de lieu ne lit aucune Might) ;
   `Gemcraft Seer` mesurée.

### T2 — la mesure

5. `make effects-coverage` avant/après (relire l'état réel de `main` — **108/553/519** au cadrage),
   la somme close des cinq, le backlog ; **deux paires CPU**, 30 parties, graines 1..30,
   `php -d memory_limit=4G` : Lux/Garen (**11-19, 18 369 pas**) et une paire dont un Battlefield est
   Trifarian War Camp, Windswept Hillock ou Kinkou Temple (les listes portent leurs Battlefields —
   grep) ; 0 gel ; le compte d'accords de lieu appliqués et de Moves `[Ganking]` gagnés.
   **`make db-e2e` dans la batterie.**
6. Documentation : ce dossier ; `.agent/moteur.md` — `#le-snapshotting` (« sept sources » → huit),
   `#compter-comparer-exister` (Forbidding Waste entre), `#le-tag-dune-population` (le refus
   `no_continuous_reader` tombe ou se réduit) ; `LayersResolver` `#pas-le-carton-du-lieu` et
   `KeywordsResolver` `#pas-la-passive-amie` réécrits au présent ; `make measures-index`,
   `make rules-index GAME=riftbound`.

## Hors périmètre — nommé

- **`Brush`** et tout lieu dont le filtre ne se lit toujours pas — refusés par leur nom ;
- **une passive de lieu qui INTERDIT** (89 — déjà lue par `PermissionRestrictions`) : rien à faire ;
- **une politique CPU** — ADR 0065 ; **le rendu de la Might** — `src/Plugin/Riftbound/.agent/plateau.md#unite-blessee`.
