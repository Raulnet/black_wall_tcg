# Task 85 — l'ÉTAT D'ENTRÉE (359.2.c/d) : « *I enter ready* », « *This enters exhausted* », « *Your tokens enter ready* »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-06, plan 10 (après la 84) — affectée à OPUS** (`opus-moteur`, effort medium,
en worktree, un seul agent, une commande à la fois). **Deux ⚖️ tranchés par la règle, un avec
recommandation.** Zéro JS/CSS, **aucun schéma** : l'état d'entrée se décide au moment de l'entrée
et se stocke déjà (`exhausted`).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `cd61a47c`)

`unsupported_ability: replacement` est la **première ligne du backlog** : 32 cartes au premier
refus, **23 au seul obstacle**. Relevées une par une, **17 des 21 cartes distinctes** ne sont pas
des Replacements au sens de la 370 (« *would … instead* ») mais **l'état d'entrée** d'un permanent —
la grammaire les écrit `replacement {watchedEvent: entered_board, replacement: ready|exhaust
self}` parce que la 359.2.c fait entrer une unité **épuisée** par défaut et que « *I enter ready* »
remplace ce défaut :

| forme | cartes | ce que la carte écrit |
|---|---|---|
| **inconditionnelle, sur soi** | 5 | « *I enter ready* » — Arena Kingpin, Eager Drakehound, Vanguard Attendant, Yi Honed, Warwick Hunter (déjà `entered ready`?) ; « *This enters exhausted* » (un Gear, l'inverse de la 359.2.d) — Iron Ballista, Scryer's Bloom, Hextech Formula |
| **conditionnelle, sur soi** | 9 | « *I enter ready if you control another Dragon* » (Direwing), « *… if you have two or fewer cards in hand* » (Dunebreaker), « *… if you have a card with my name in your trash* » (Shadow Assassin), « *If a friendly unit died during your Beginning Phase this turn* » (Shadow Watcher), « *If a unit died this turn* » (Towering Pairofant), « *If an opponent controls a battlefield* » (Vayne Hunter ×2), « *… two or more other units in your base* » (Xin Zhao), « *If an opponent controls a stunned unit, I cost 2 less and enter ready* » (Monch), `[Level 3] +1 [M] and enter ready` (Scorchclaw) |
| **sur les AUTRES** | 3 | « *Other friendly units enter ready* » (Magma Wurm), « *Your tokens enter ready* » (Renata Glasc), « *Friendly units enter ready this turn* » (Bushwhack — **retardé**, task-86) |
| **vrais Replacements (370)** | 4 | Otterpus (« *would score … draw 1 instead* »), Void Hatchling, Zilean, + `static:would_instead` 5 (Zhonya, The Boss ×2, Altar of Blood) — **hors périmètre** |

```
359.2.c.  If it is a Unit, it enters the Board exhausted at the Location that was chosen.
359.2.d.  If it is a Non-Unit Gear, it enters the Board Ready at the player's Base.
805.6.    [Accelerate — « does not enter exhausted and then become ready »]
363.      Passive Abilities apply as long as their source is on the board.
370.1.c.  Replacement Effects are applied before any qualifying event has actually occurred.
```

<a id="trois-sources"></a>
## L'état d'entrée a TROIS sources, et deux sont déjà écrites (remarque Raulnet, 2026-09-06)

**`[Accelerate]` n'est pas un état d'entrée mais un COÛT** — « *pay [1][C] to have me enter ready* »
(805) : l'état est la **conséquence** d'un coût additionnel déclaré à l'annonce, et c'est ce que la
task-42 a écrit (`AdditionalCost::entersReady()`, `PlayCard:1899`). « *Enter ready* » sans coût est
une autre chose, et le corpus l'écrit à **trois endroits** :

| source | ce qui décide | exemple | état |
|---|---|---|---|
| un **coût payé** à l'annonce | le joueur, en payant (805) | `[Accelerate]` | **écrit** (42) |
| l'**instruction qui joue l'objet** | l'effet, sur son descripteur (184.1 : « *the effect may state that the token enters ready or exhausted* ») | « *Play a **ready** 3 [M] Sprite unit token* » (Sprite Burst, Trevor Snoozebottom, Sprite Mother — 16 nœuds `entersReady: true`), « *play a Gold gear token **exhausted*** » (30 nœuds `false`) | **écrit** (55, `CreatedToken::$entersReady`, `CreateToken.php:81`) |
| le **texte de la carte qui entre**, ou une **passive amie** | la carte elle-même (359.2.c remplacée) | « *I enter ready* », « *This enters exhausted* », « *Other friendly units enter ready* », « *Your tokens enter ready* » | **CETTE task** |
| une **fenêtre** | un sort résolu plus tôt (390.4) | « *Units you play this turn enter ready* » | task-86 |

**Ce que ça décide pour le site** : `PlayCard:1899` lit aujourd'hui deux sources (le type par
défaut, le coût déclaré) ; il en lira **une de plus** (la carte et les passives amies), puis la 86
une quatrième (la fenêtre). Un token, lui, passe par `CreateToken` où la 184.1 est déjà lue — et un
token « *your tokens enter ready* » (Renata) demande que **les deux sites** consultent la passive
amie : c'est le ⚖️ n°1 de T2, avec deux lecteurs et un seul producteur.

**Ce que le moteur fait déjà** : `PlayCard.php:1895-1905` décide l'état d'entrée en **un seul
appel** — `$entersReady = $isNonUnitGear || [Accelerate] déclaré` puis `setExhausted(!$entersReady)`
— avec le commentaire « *805.6 : does not enter exhausted and then become ready* ». `CreatedToken`
(55) a le même site pour un token. **La 805 est un état d'entrée écrit par la règle ; cette task
écrit ceux que la CARTE écrit**, au même site, une lecture de plus.

## Mesure d'entrée (à rejouer)

Coverage **après la 84** ; la ligne `replacement` (32) + `static:would_instead` (5) +
`static:replacement`/`static:empowered:replacement`/`static:level:replacement` (1+2+1) avec leurs
cartes, **triées entrée / vrai Replacement** par `watchedEvent: entered_board` ; pour chaque
conditionnelle, la condition est-elle écrite par la 84 (compte, comparaison, existence) ou par la 75
(registre : « *a unit died this turn* ») ; `game:measure` Lux/Garen et **une paire portant `Eager
Drakehound`, `Vanguard Attendant` ou `Vayne, Hunter`** (`Lux Proving Grounds` porte-t-elle Vayne ?).

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Game/Play/PlayCard.php:1895-1905` — **le site** (359.2.c/d + 805.6) ;
  `AdditionalCost::entersReady()` (`:250`) — la source « coût » ; `CreatedToken.php:36-60`
  `#le-descripteur-ecrit-letat` et `CreateToken.php:78-81` — la source « instruction » (184.1),
  **déjà lue** : un token « *ready* » entre prêt, un Gold « *exhausted* » entre épuisé ;
- `src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php` — les passives amies (363), la
  condition (`#la-condition-na-aucun-occupant` — la 84 la remplit), `#pas-la-portee-self` ;
  `RiftboundEffectCompiler::assertStaticAbility()` ; `EmpoweredAbility`, `LevelAbility` (les deux
  Dependent Abilities, dont **Scorchclaw** « *[Level 3] enter ready* ») ;
- `src/Plugin/Riftbound/Game/Trigger/TurnLedger.php` (75) — « *if a unit died this turn* »
  (Towering Pairofant), « *during your Beginning Phase* » (Shadow Watcher — le registre porte-t-il
  la phase ? sinon nommer) ;
- `src/Plugin/Riftbound/Game/Effect/Condition/` (84) — `CountMatches`, la comparaison de main ;
- `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` — `friendlyGrantsIn()` `#chaque-ami` : le
  balayage des passives **amies** sur le Board — « *Other friendly units enter ready* » (Magma Wurm)
  est une passive amie lue **à l'entrée d'une autre unité**, pas une couche de Might ;
- `docs/tasks/task-42-*.md` T1 — `[Accelerate]` entre prête : « *l'unité entre PRÊTE (359.2.d)* ».

## Spécification — trois tranches, un commit chacune

### T1 — l'état d'entrée écrit sur SOI, inconditionnel

1. **Tranché par la règle** : `replacement {watchedEvent: entered_board, subject: self,
   replacement: ready|exhaust self}` sans `filters` est une **caractéristique d'entrée** de la
   carte (359.2.c remplacée par le texte de la carte), lue par `RiftboundPrintedCharacteristics`
   (ou le lecteur courant des caractéristiques imprimées) comme `entersReady: bool|null` — `null`
   = le défaut de la règle. `PlayCard:1899` la lit à côté de `[Accelerate]` : **une lecture de
   plus au même site**, `setExhausted()` appelé **une fois** (805.6). Le compilateur cesse de
   refuser cette forme sous `replacement` ; toute autre `watchedEvent` reste `replacement`, par son
   nom (`replacement:{event}`).
2. Un Gear « *enters exhausted* » (Iron Ballista) : l'inverse, même champ, `false`.
3. Coverage : `replacement` 32 → N, somme close carte par carte (Scryer's Bloom retombe sur son
   coût `kill this`, Arena Kingpin sur son activation ?).

### T2 — CONDITIONNEL, et sur les AUTRES

4. `filters[]` sur l'entrée = la condition (`existence`, `comparison`, le registre) lue par
   `ExistenceConditionShape` (84) — **relue à l'entrée**, jamais stockée ; une condition que la 84
   refuse laisse la carte refusée sous **le nom de la condition** et non sous `replacement`.
   Shadow Assassin (« *a card with my name in your trash* ») : un compte au Trash par nom — le
   `TargetRequirement` a-t-il une zone ? sinon nommer.
5. **⚖️ n°1 — « *Other friendly units enter ready* » / « *Your tokens enter ready* »** : une
   **passive amie** (363) lue à l'entrée d'une autre unité — **option A (recommandée)** : le site
   de `PlayCard:1899` interroge `PassiveAbility::friendlyGrantsIn()` étendu d'une sorte
   `entry_state` (le balayage `#chaque-ami` existe, la sorte manque), avec le filtre de la passive
   (`unit`, `friendly`, `token`, `excludes: self`) ; **option B** : un `ActiveEffect` — refusée, une
   passive ne se stocke pas (363, `#derive-jamais-stocke`). Magma Wurm et Renata entrent si leur
   filtre compile.
6. **Tranché par la règle — l'ordre** : « enter ready » écrit par la carte, par `[Accelerate]`, ou
   par une passive amie disent tous **prêt**, et « *enters exhausted* » **épuisé** ; si les deux
   s'appliquent à la même entrée (un Gear « *enters exhausted* » sous une passive « *your gear enter
   ready* » — **aucun occupant au corpus**, mesurer), c'est la 370.2 (un remplacement par événement)
   et l'ordre de la 476 (le contrôleur choisit) — **refuser par son nom** plutôt que trancher sans
   occupant.

### T3 — la mesure

7. Lux/Garen graine par graine (Vayne Hunter est-elle dans une liste ? — si oui la partie **bouge** :
   une unité prête au tour où elle entre peut bouger le même tour, 144.2) ; la paire de la mesure
   d'entrée : unités entrées prêtes par leur texte / par condition vraie / par une passive amie, et
   ce que ça change (Moves supplémentaires au tour d'entrée).
8. Documentation : ce dossier ; `.agent/moteur.md` (§ « Ce que l'OFFRE porte » : l'état d'entrée ;
   `PlayCard:1899` trois lectures) ; `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close (32 + 5 + 4), listes de corpus, `make test` / `test-suites-check`
/ `stan` / `cs` / `rules-check` / `db-e2e`, backlog (la ligne `replacement` ne porte plus que les
vrais Replacements, **renommée** `replacement:{event}`).

## Hors périmètre — nommé

- **les vrais Replacements (370)** — « *would … instead* » : Otterpus, Void Hatchling, Zilean, Zhonya,
  The Boss, Altar of Blood, Symbol of the Solari — un point d'interception **avant** l'événement
  (370.1.c), une task à part et un ⚖️ de conception ;
- **« *this turn* »** (Bushwhack, Confront, Sun Disc — « *units you play this turn enter ready* ») —
  task-86, qui réutilise le site de T2 avec une fenêtre ;
- « *a card with my name in your trash* » si le filtre n'a pas de zone ;
- tout JS/CSS.

## Livrée — 2026-09-06, trois tranches, trois commits

| Tranche | Commit | Ce qu'elle écrit |
|---|---|---|
| T1 | `922866a5` | l'état d'entrée **inconditionnel** qu'une carte écrit sur elle-même (359.2.c/d), lu par `EntryStateShape` et `PrintedCharacteristics::entryStateOf()`, appliqué à `PlayCard::entersReady()` — **une lecture de plus au même site**, `setExhausted()` appelé une fois (805.6) |
| T2 | `8d2f467d` | le **conditionnel** (la condition relue à l'entrée par les trois lecteurs de la task-84) et l'état que les **AUTRES** écrivent (363, ⚖️ n°1 option A) ; `EntryStateResolver` devient le lecteur unique des deux sites d'entrée — `PlayCard::enterTheBoard()` (359.2) et `CreateToken::forSeat()` (184.1) |
| T3 | *ce commit* | la mesure, la documentation, et la réparation d'un plateau pré-monté que le changement a périmé |

### Les écarts au cadrage, nommés

- **`Warwick, Hunter` et `Hextech Formula` ne sont PAS parmi les six entrantes de T1**, alors que
  le cadrage les rangeait avec les inconditionnelles. Elles ne sont pas perdues : leur état
  d'entrée **compile** désormais, et chacune retombe sur un **second obstacle** que le cadrage
  n'avait pas relevé — `Warwick, Hunter` (`ogn-159-298`) sur
  `targeting_effect:kill:filter:namedConditions:has_been_dealt_damage_this_turn`,
  `Hextech Formula` (`ven-062-166`) sur `targeting_effect:empower:filter:excludes`. C'est le
  régime que le `CLAUDE.md` racine décrit pour la couverture : **un compilateur s'arrête au premier
  refus**, donc écrire une mécanique fait entrer moins de cartes que son compte, et le reste tombe
  sur la colonne suivante. Elles sont comptées ci-dessous parmi les **six** qui retombent ailleurs ;
- **`Bushwhack`, `Confront`, `Sun Disc`** (« *units you play this turn enter ready* ») restent hors
  périmètre, task-86 — la quatrième source, une **fenêtre** (390.4) ;
- **les vrais Replacements de la 370** (`Otterpus`, `Void Hatchling`, `Zilean`, plus les cinq
  `static:would_instead`) sont dehors et **leurs chiffres n'ont pas bougé d'une unité** ;
- **`Iron Ballista` et `Dunebreaker` ne sont dans aucune liste du corpus**, donc aucune partie
  mesurée ne les joue. `Vayne, Hunter` non plus — et elle reste refusée de toute façon, sous
  `replacement:entered_board:condition:existence`.


<a id="mesures"></a>
## Mesures

Tout ce qui suit est **rejoué**, jamais recopié : `main` (`e14bb923`) contre la branche, la même
base, les mêmes artefacts CardAst, la même journée.

<a id="couverture-85"></a>
### La couverture — 51 / 288 / 841 → 51 / **299** / **830**

| | `main` | T1 | T2 (branche) |
|---|---|---|---|
| jouables **avec** effet | 51 | 51 | **51** |
| exécutables **sans** effet | 288 | 294 | **299** |
| refusées | 841 | 835 | **830** |
| déclencheurs neutralisés | 1 | 1 | **1** |

**Onze cartes quittent le refus et aucune n'y entre**, mesuré par différence des ensembles de
cartes refusées : `unl-001-219` Arena Kingpin, `sfd-006-221` Eager Drakehound, `ogs-016-024`
Vanguard Attendant, `ogs-009-024` Yi, Honed, `ogn-017-298` Iron Ballista, `unl-136-219` Scryer's
Bloom (T1) ; `ogn-011-298` Magma Wurm, `sfd-171-221` et `sfd-171a-221` Renata Glasc, Industrialist,
`unl-035-219` Monch, `sfd-027-221` Dunebreaker (T2).

**La colonne « jouables avec effet » ne bouge pas, et c'est ce qu'on attendait** : un état d'entrée
n'exécute aucune instruction — il remplace une caractéristique. Les onze entrent donc en
« exécutables **sans** effet ».

<a id="somme-close-85"></a>
### La somme close de la ligne `replacement` — 32 = 11 + 6 + 15

`unsupported_ability:replacement` valait **32** cartes au premier refus sur `main`. Le mot a disparu
de la couverture comme du backlog : il n'existe plus de ligne `replacement` nue.

| Ce qu'elles deviennent | Cartes |
|---|---|
| **11 compilent** | les onze ci-dessus |
| **6 retombent sur un autre premier refus** | `ogn-159-298` Warwick, Hunter → `targeting_effect:kill:filter:namedConditions:has_been_dealt_damage_this_turn` ; `ven-062-166` Hextech Formula → `targeting_effect:empower:filter:excludes` ; `unl-049-219` Honeyfruit → `unsupported_effect:add_resource:power_without_domain` ; `ven-075-166` Platewyrm Egg → `unsupported_node:conditional:replaces_previous` ; `unl-194-219` Shadow → `unsupported_ability:activated_cost:power_without_domain` ; `unl-196-219` Daisy! → `unsupported_ability:static:cost_modifier:countedBy:tag_coverage_count` |
| **15 restent, sous le nom de l'ÉVÉNEMENT ou de la CONDITION** | voir la table suivante |

| Nouveau détail | Cartes |
|---|---|
| `replacement:entered_board:condition:existence` | 5 — Direwing, Shadow Assassin, Vayne, Hunter ×3 |
| `replacement:entered_board:condition:within_range` | 2 — Leona, Zealot ×2 |
| `replacement:entered_board:condition:event_occurred` | 2 — Shadow Watcher, Towering Pairofant |
| `replacement:entered_board:condition:logical` | 1 — Corrupted Dragon |
| `replacement:entered_board:condition:comparison` | 1 — Scorchclaw |
| `replacement:entered_board:condition:zone:base` | 1 — Xin Zhao, Vigilant |
| `replacement:conquered` | 1 — Otterpus |
| `replacement:reveal` | 1 — Void Hatchling |
| `replacement:card_played` | 1 — Zilean, Time Mage |

**Les trois derniers sont les vrais Replacements de la 370**, hors périmètre : ils ne portent plus
le mot `replacement` seul, ils portent l'événement qu'ils regardent.

<a id="hors-perimetre-85"></a>
### Ce qui n'a PAS bougé, vérifié plutôt que promis

| Ligne | `main` | branche |
|---|---|---|
| `unsupported_ability:static:would_instead` | 5 | **5** |
| `unsupported_ability:static:replacement` | 1 | **1** |
| `unsupported_ability:static:empowered:replacement` | 2 | **2** |
| `unsupported_ability:static:level:replacement` | 1 | **1** |
| `unsupported_node:would_instead` | 1 | **1** |

Les cinq + quatre du cadrage sont intacts : la task n'a touché que la ligne qu'elle visait.

<a id="backlog-85"></a>
### Le backlog — la ligne `replacement` est partie

`make mechanics-backlog GAME=riftbound` ne porte plus aucune ligne
`unsupported_ability:replacement`. Elle est remplacée par les neuf `replacement:{event}` ci-dessus,
dont la somme des « cartes » vaut **15** et celle des « au plafond » **12** (les trois autres —
Leona, Zealot ×2 et Corrupted Dragon — portent un second obstacle et n'apparaissent donc dans
aucune section de plafond).

<a id="cpu-85"></a>
### Les remesures CPU contre CPU — les DEUX paires bougent

`riftbound:game:measure`, 30 parties, graines 1..30, `deck_plan` des deux côtés.

| | `main` | branche | écart |
|---|---|---|---|
| **Lux Proving Grounds / Garen Proving Grounds** | | | |
| victoires | 20 / 10 | **24 / 6** | +4 pour le siège 0 |
| pas au total | 13 715 | **15 032** | +1 317 |
| cartes jouées | 625 | **728** | +103 |
| `move:` consignés | 781 | **922** | **+141** |
| demi-tours (min/max/moy) | 17 / 40 / 23,7 | 17 / 34 / **24,2** | — |
| graines dont la longueur diffère | — | — | **18 sur 30** |
| **Vex Champion Deck / Voilbear Dragon Storm** | | | |
| victoires | 14 / 16 | **16 / 14** | +2 pour le siège 0 |
| pas au total | 8 904 | **9 260** | +356 |
| cartes jouées | 226 | **265** | +39 |
| `move:` consignés | 490 | **574** | **+84** |
| graines dont la longueur diffère | — | — | **16 sur 30** |

**QUELLE carte fait bouger la paire de référence : `Vanguard Attendant` (`ogs-016-024`), et elle
seule.** C'est la seule entrante des onze que l'une ou l'autre liste porte — **3 exemplaires dans
chacune**, donc six unités qui entrent désormais **prêtes** au lieu d'épuisées. Une unité prête au
tour où elle entre peut bouger le même tour (144.2), et c'est exactement ce que les **+141 `move:`
consignés** comptent : le geste supplémentaire que le cadrage annonçait.

**La seconde paire porte trois entrantes** — `Scryer's Bloom` ×1 et `Monch` ×1 au Vex, `Eager
Drakehound` ×2 au Volibear — pour **+84 `move:`**. `Scryer's Bloom` est le cas **inverse** : c'est
un Gear qui « *enters exhausted* », donc il n'ajoute aucun Move et en **retire** la possibilité.

**Ce que ces chiffres ne disent PAS** : ils ne mesurent pas la force de la mécanique. Comme les
treize remesures qui les précèdent, une mesure CPU contre CPU est d'abord une mesure de ce que le
corpus laisse jouer, et deux listes ne sont pas un verdict sur le jeu.

<a id="plateaux-85"></a>
### Le plateau pré-monté que le changement a périmé — `attaque-cible`

`make db-e2e` est **rouge** sur la branche avant réparation, et il l'est pour la bonne raison :
`attaque-cible` rejoue des gestes contre `Garen Proving Grounds` / `Lux Proving Grounds`, les deux
listes qui portent trois `Vanguard Attendant` chacune. Le siège CPU garnit donc autrement, et au
pas **63** la capacité de `Crackshot Corsair` **demande** sa cible là où une seule candidate ne
demandait rien (355.10.d.2) : le `pass` du script est refusé.

**Sept scénarios sur huit passent sans bouger** — mesuré un par un. Seul celui-ci dépend de ce que
l'adversaire garnit, ce que son propre docblock annonçait déjà.

La réparation est un **geste de plus**, jamais une re-dérivation : la graine reste **4**, le script
gagne la réponse que le moteur réclame (`target:0:p1:ogn-084-298:1`), et le checkpoint passe de
**trois** candidates finales à **deux** — `p1:ogn-088-298:1` et `p1:ogn-219-298:2`, inchangées, la
troisième ayant disparu du Battlefield. Le parcours qui le consomme n'exige que « plus d'une »
(355.10.d.2), donc il garde tout son sens. Le scénario passe de 369 à **385** pas.

**Les deux candidates légales ont été essayées** et rendent le **même** état final : le choix inséré
ne décide de rien, seule la réponse manquait.

<a id="verts-85"></a>
### Les verts

| Contrôle | Résultat |
|---|---|
| `make test` | **2 754 tests, 53 094 assertions, OK** (3 PHPUnit Notices) |
| `make test-suites-check` | 2 754 = engine 1 878 + cardast 255 + deck 499 + core 122 |
| `make stan` | No errors |
| `make cs-check` | 0 of 905 files |
| `make deck-remeasure` | 429 valeurs, **0 écart** — aucun KPI publié n'a bougé |
| `make db-e2e` | vert **après** la réparation ci-dessus |
| `make rules-check` | vert après régénération du recensement |

**`make js-e2e` n'a PAS été lancé** : `tests/js/node_modules` est absent de ce worktree, et le
docblock du parcours dit lui-même que le garde est `make db-e2e` — « *un moteur qui déplacerait la
partie fait rougir `make db-e2e` avant ce parcours* ». C'est le contrôle à rejouer avant merge.

