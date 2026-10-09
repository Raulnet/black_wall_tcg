# Task 161 — Fox-Fire, Guerilla Warfare, Kai'Sa, Blind Fury, King's Edict

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 14 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-25 (plan 26, troisième task)**, part au merge de la 160. Les sorts et unités
d'OGN qui restent hors des trois cas lourds de la 162. Règles du plan 24 inchangées ; numéros relus
dans le texte, à confirmer au `grep`. Aucune de ces cartes n'est dans une liste du corpus : la
mesure est faite de tests de moteur et de plateaux pré-montés, et la paire de référence doit rester
identique.

## Le fait — RELEVÉ (main `14439c8d`, OGN 32)

| Carte | Rang | Refus | Détail |
|---|---|---|---|
| Fox-Fire | 256 | `targeting_effect` | `kill:determiner:any` |
| Guerilla Warfare | 264 | `unsupported_node` | `modifier:operation:grant_permission` |
| Kai'Sa, Evolutionary (×2) | 112 | `unsupported_effect` | `optional:play:spell` |
| Blind Fury | 025 | `unsupported_field` | `reveal.target:zone:owner:target_binding` |
| King's Edict | 237 | `unsupported_node` | `for_each:reference:all_opponents` |

## 1. Fox-Fire — « *Kill any number of units at a battlefield with total Might 4 or less* » (355.13, 428, 711)

355.13 : « any number », zéro compris, et « *If they choose zero, the spell can be played without any
targets* ». La contrainte est une **somme** sur l'ensemble choisi (Might courante, 710) : le
`TargetRequirement` sait `$maximum` et une borne par objet (`MightBoundShape`) ; il lui faut une borne
sur le **total** de la sélection, vérifiée à chaque ajout (355.16 : ne pas offrir une unité qui ferait
dépasser). Le battlefield est unique : toutes les cibles au même lieu (la 157, `colocated`). `[Hidden]`
et `[Action]` écrits.

## 2. Guerilla Warfare — « *You can hide cards ignoring costs this turn* » (421.2.a, 811, 356.1.b)

Deux instructions. « *Return up to two cards with [Hidden] from your trash to your hand* » — un
`return` depuis la trash filtré par mot-clef (`hasKeywordIds`, la 155 pour Pack of Wonders), `up to
2` (355.13). Puis une **permission** pour le tour : le coût du Hide (421.2.a, le `[C]` du mot-clef)
est ignoré — 356.1.b par analogie, le coût de base mis à zéro. `GrantedPermission` porte des
permissions de geste ; celle-ci est une permission de **coût**, la forme de Swift Scout (160 n°3) :
écrire une fois, servir deux cartes. `DelayedWindow::ThisTurn` pour l'expiration.

## 3. Kai'Sa — « *play a spell from your trash with Energy cost less than your points without paying its Energy cost. Then recycle it* » (419.3, 356.1.b.2, 108.2, 383.4.c)

Un Conquer Effect (383.4.c, écrit) optionnel dont l'effet est un **Limited Play** (419.3, `LimitedPlay`
de la 150) depuis la trash, population filtrée par comparaison **coût imprimé < points du
contrôleur** (206 : le coût imprimé ; `ComparisonConditionShape` existe), en ignorant l'Énergie seule
(356.1.b.2 : la Power reste due — donc l'offre vérifie la Rune Pool, `#le-total-cost`), puis le sort
est recyclé après résolution au lieu d'aller à la trash (un remplacement de destination, la forme de
la 88 « bannir puis rejouer »). 419.3.c : rien d'éligible → rien. Le refus `optional:play:spell` :
`OptionalPlayShape` existe pour des unités ; l'étendre aux sorts avec leur ciblage à la volée.

## 4. Blind Fury — « *Each opponent reveals the top card of their Main Deck. Choose one and banish it, then play it, ignoring its cost. Then recycle the rest* » (424.1, 424.1.a.2, 427.1, 356.1.b.1, 419.3)

En 1v1, « each opponent » est un joueur (le moteur est 2 joueurs, `CLAUDE.md`) : un `reveal` du
dessus du deck **adverse** (424.1 : présenté à tous, reste dans sa zone — 424.1.a.2), un lot d'une
carte (`PoolSelection`, 150) dont on **banit** l'élue (427.1, vers la Banishment de son propriétaire,
108.6.a) puis on la **joue** en ignorant ses coûts (356.1.b.1, `LimitedPlay` — le joueur devient
contrôleur, 191.1) ; « the rest » est vide en 1v1 mais le `recycle` s'écrit. Le refus
`reveal.target:zone:owner:target_binding` dit que le `reveal` ne sait pas viser la zone **d'un autre
propriétaire** : c'est le champ à porter (la 155 a `reveal` du Rune Deck refusé pour une autre raison).

## 5. King's Edict — « *Starting with the next player, each other player chooses a unit you don't control that hasn't been chosen for this spell. Kill those units* » (411.1, 355.10.e, 428)

En 1v1 : l'adversaire choisit **une** unité que le lanceur ne contrôle pas — c'est-à-dire l'une des
siennes —, puis elle meurt. La forme de Cull the Weak (154, `each_seat_choice` / `EachSeatDesignation`)
avec deux différences : la population est « pas contrôlée par le lanceur » (pas « les miennes »), et
l'exclusion « hasn't been chosen for this spell » est une **mémoire de l'item** (les choix précédents
du même sort — `choices` de l'item, la 156 y écrit déjà `additional_kill:{rang}`). 355.10.e : ce
n'est pas un ciblage. Le lanceur ne choisit rien.

## Ce qui existe (fichiers)

- `TargetRequirement` (`$maximum`, `colocated`, `atLocationOfStep`), `MightBoundShape.php`,
  `RiftboundTargetChoice` ; `Game/Layers/GrantedPermission.php`, `HideCostShape.php`,
  `DelayedWindow` ; `OptionalPlayShape.php`, `Game/Play/LimitedPlay.php`, `PoolSelection`,
  `ComparisonConditionShape.php`, `#le-total-cost` ; `Game/Action/Banish`, `Game/Action/Reveal` (ou
  l'équivalent dans `EffectExecutor`) ; `Game/Play/EachSeatDesignation.php`,
  `RiftboundEachSeatChoice.php` (154), `ChainItem::$choices`.

## Tranches

- **T1** — Guerilla Warfare (n°2, la permission de coût, écrite pour Swift Scout aussi si la 160 ne
  l'a pas faite), Fox-Fire (n°1).
- **T2** — King's Edict (n°5), Blind Fury (n°4).
- **T3** — Kai'Sa (n°3).
- **T4 — la mesure** : couverture globale ET par Set ; Lux/Garen **identique** attendu (référence
  lue sur `main`), une seconde paire au choix parmi celles des 159/160 pour la non-régression, 30
  parties, 0 gel ; un plateau pré-monté pour Fox-Fire et Guerilla Warfare (gestes joueur) ; `make
  db-e2e`, `make js-e2e`, indices.

## Sortie attendue

−5 textes OGN (6 impressions) : OGN 9 → 3 ; aucun schéma attendu.

## Livrée

Worktree `agent-task-161`, commits `Task-161 T1` → `T5`, **opus-moteur**, 2026-09-29.

- **T1** — `Guerilla Warfare` : « *You can hide cards ignoring costs this turn* » compile en une passive
  RETARDÉE du tour posée au siège du contrôleur (`DelayedInstruction::$hidesIgnoringCosts`, 390.4) ; le
  site unique du coût d'un Hide la lit et met la composante de base à zéro AVANT tout coût alternatif
  (`CostResolver` `#cacher-sans-payer`, 356.1.b) ; elle tombe au 3d (317.2.c). Le `return` « *up to two
  cards with [Hidden] from your trash* » était déjà lisible. `Fox-Fire` : « *any number* » lu
  (`TargetRequirement::ANY_NUMBER`, 355.13), « *total Might 4 or less* » borne le GROUPE
  (`TargetRequirement::$totalMightAtMost`, `MightBoundShape::readTotal()`, 355.11 / 710) — l'offre n'admet
  jamais une candidate qui ferait dépasser la somme ni un autre Battlefield que celui de la première
  (355.11.a, 355.16), la somme est relue à la résolution (`EffectExecutor` `#la-somme-relue`).
- **T2** — `King's Edict` : le `for_each` sur les adversaires et le `kill` qui le suit compilent en UN pas
  `each_seat_choice` (`RiftboundEffectCompiler` `#les-autres-choisissent`) ; `EffectStep::$othersChooseForTheController`
  — les AUTRES sièges désignent en partant du suivant, la population se lit du point de vue du lanceur, un
  objet déjà désigné à ce rang n'est plus offert (`EachSeatDesignation::chosenAt()`) ; 411.1, 355.10.e,
  303.2.a, 740.1.a. `Blind Fury` : **grammaire** — « *Choose one and banish it, then play it, ignoring its
  cost* » était avalé par la branche générique du Choose en un `choose` VIDE, sans diagnostic ; il est
  normalisé en « *Banish one, then play it, …* » et la prise rendue obligatoire
  (`SequenceEffectParser::chooseOneAndActOnIt()` / `exactlyOneFromThePool()`, 355.5) ; **moteur** — le lot
  de la 136 au dessus du deck ADVERSE (`PoolSelection::$fromOpponent` / `deckOf()`, 424.1, 424.1.a.2), la
  prise au Bannissement de son propriétaire (427.1, 108.6.a), jouée depuis là par le lanceur, coût ignoré
  (356.1.b.1, 419.3), le reste sous le deck d'en face (416.1.c) ; le siège qui joue devient contrôleur
  (191.1 / 191.3, `PlayCard` `#qui-joue-controle`).
- **T3** — `Kai'Sa, Evolutionary` ×2 : **un SORT se joue en résolution**. Il est posé Pending et la
  résolution extérieure PARQUE (la frame de l'ADR 0070, `SuspendedResolution::awaitingSpell()`, qui n'avait
  jamais eu de producteur) jusqu'à sa sortie de Chain, puis reprend au rang suivant (`PlayCard`
  `#un-sort-joue-en-resolution`) ; une frame parquée n'est pas une question ouverte
  (`Boardgame::hasOpenQuestion()` / `parkedResolutionIsReleased()`, lus par la Chain, le moteur de tour,
  l'offre et les gardes « une autre question est ouverte ») ; l'étape 2 du sort passe par les énumérateurs
  d'une carte de la main et sa satisfiabilité est vérifiée avant la pose (`LimitedSpellReader`, 355.8,
  419.3.c) ; les termes de la 419.3.b se REDÉRIVENT de la frame qui attend le sort
  (`RiftboundPlayableCards` `#les-termes-dune-frame`). « *with Energy cost less than your points* » :
  `TargetCostBound::$energyBelowChooserPoints` (206, 194). « *Then recycle it* » recycle la carte depuis le
  Trash (`EffectExecutor` `#recycler-le-sort-joue`).
- **T4** — la mesure, ci-dessous. **T5** — la documentation.

**Aucun schéma ne monte** (1.67 reste la version), aucun ADR : la frame parquée était écrite depuis la 1.49.

### Écarts au cadrage, nommés

1. **Numéros de règle corrigés** : Fox-Fire cite **711** (la Might IMPRIMÉE hors Board) ; la Might d'un
   groupe au Board est la **710**, et la règle centrale est la **355.11** (355.11.a, 355.11.b). Le reste
   sous le deck d'un autre est la **416.1.c** (« *Each player Recycles cards to their own Main Deck* ») et
   non une 416.1.b, qui parle des runes. 108.2 (le Trash) est complétée par la **359.3.d** (un sort résolu
   va au Trash de son propriétaire) pour « *Then recycle it* ».
2. **« *Then recycle it* » n'est pas un remplacement de destination** : le cadrage lisait la forme de la 88
   (« recyclé au lieu d'aller au Trash ») ; la frame de l'ADR 0070 attend la SORTIE du sort, donc il va au
   Trash (359.3.d) et la résolution reprise le recycle de là — même état final, sans champ sur le
   `ChainItem`, sans schéma. Un sort non joué (décliné, impayable, sans cible) est recyclé aussi : le texte
   nomme la carte désignée.
3. **La 355.11.b n'est pas écrite** : un groupe de `Fox-Fire` qui ne tient plus sa somme (ou son
   Battlefield) à la résolution est IGNORÉ en entier plutôt que réduit à un sous-ensemble choisi par le
   contrôleur — moins que la carte (ADR 0006), jamais une réponse devinée.
4. **« *at a battlefield* » d'un « *any number* » lie le groupe à UN Battlefield** : l'artefact n'écrit pas
   le singulier (`#each-sans-zone`) ; le seul occupant (`Fox-Fire`) le porte, et la 355.11.b l'illustre ainsi.
5. **La lecture est générique, et trois cartes de SFD entrent avec elle** : `Emperor's Divide` et `Azir,
   Sovereign` ×2 (« *any number* ») — SFD 98 → 95. `Decree of Discord` et `Tricksy Tentacles` descendent
   d'une couche (`return:filter:domainIds`, `move:filter:namedConditions:is_same_controller`), `Fizz,
   Trickster` sort de l'enveloppe `optional:play:spell` pour `delayed:scope:none`.
6. **`Guerilla Warfare` compile mais n'est pas jouable depuis la main** : son coût imprime 1 Power pour
   deux domaines (Mind, Chaos), que la donnée normalisée ne désambiguïse pas (`CardCost` `#domaine`, 163.2,
   une des 41 cartes bi-domaine). Le chantier est celui du modèle de coût, hors de cette task ;
   `FoxFireAndGuerillaWarfareTest` le pin et rougira le jour où le coût se lira.
7. **Un sort d'un lot n'est toujours pas offert** (`PoolCandidates` `#moins-que-la-carte`) : `Blind Fury`
   recycle un sort révélé au lieu de le jouer. Le jeu d'un lot par CHAQUE siège (`Promising Future`) ne sait
   pas parquer, et lever le filtre changerait ce que les parties CPU désignent.
8. **La grammaire de `Blind Fury` renumérote 262 artefacts** (`binding_N` : le `choose` vide ne tire plus
   d'identifiant du compteur) ; **1 seul change canoniquement**. `make ast-report` identique. La branche
   générique du Choose jette toujours en silence le reste d'une phrase dont l'objet ne se lit pas
   (`priceChooseObjectResidue()` ne tarifie qu'un objet LU) — nommé, non tarifé ici.
9. **Aucun plateau `app:e2e:stage` pour `Fox-Fire` ni `Guerilla Warfare`** : aucune des 37 listes ne porte
   ces cartes, et un scénario se monte sur une liste importée (l'écart n°6 de la task-160). Le geste joueur
   de `Fox-Fire` est tenu par le chemin de session (`GameSessionFoxFireTest` : jouer, désigner deux unités,
   la troisième jamais offerte, les deux meurent), celui de `Kai'Sa` par `GameSessionSpellPlayedInResolutionTest`
   (humain : accepter, désigner, résoudre, reprendre ; CPU : décliner). Une remontée d'écran est consignée
   (`plateau.md#un-sort-joue-en-resolution-au-navigateur`).
10. **Un siège CPU décline le « *you may* » de Kai'Sa** : la seule `OptionalCostPolicy` écrite est
    `declines_optional_costs` (ADR 0065) — le mécanisme est livré, la décision viendra du plan.
11. **« *Starting with the next player* » de `King's Edict`** n'est pas écrit par la grammaire
    (`stripStartingWithNextPlayer()`) ; l'ordre est posé par la forme compilée (303.2.a), sans effet en Duel.

## Mesures

<a id="couverture-161"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`main` `b7257b75`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 160 / 691 / 329 | **165 / 695 / 320** |
| refusées OGN / OGS / SFD / UNL / VEN | 9 / 0 / 98 / 119 / 103 | **3 / 0 / 95 / 119 / 103** |

| Carte | avant | après |
|---|---|---|
| `Guerilla Warfare` (ogn-264-298) | `modifier:operation:grant_permission` | **entre** (T1) |
| `Fox-Fire` (ogn-256-298) | `kill:determiner:any` | **entre** (T1) |
| `Emperor's Divide` (sfd-043-221) | `move:determiner:any` | **entre** (T1, générique) |
| `Azir, Sovereign` ×2 (sfd-177, sfd-177a) | `optional:move:determiner:any` | **entrent** (T1, générique) |
| `Decree of Discord` (ven-107-166) | `return:determiner:any` | `return:filter:domainIds` |
| `Tricksy Tentacles` (unl-054-219) | `move:determiner:any` | `move:filter:namedConditions:is_same_controller` |
| `King's Edict` (ogn-237-298) | `for_each:reference:all_opponents` | **entre** (T2) |
| `Blind Fury` (ogn-025-298) | `reveal.target:zone:owner:target_binding` | **entre** (T2) |
| `Kai'Sa, Evolutionary` ×2 (ogn-112, ogn-112a) | `optional:play:spell` | **entrent** (T3) |
| `Fizz, Trickster` (sfd-140-221) | `optional:play:spell` | `delayed:scope:none` |

**−5 textes OGN (6 impressions) : OGN 9 → 3**, la sortie attendue ; **SFD 98 → 95** par la lecture générique
de « *any number* ». `Guerilla Warfare` compte parmi les exécutables mais n'est pas jouable depuis la main
(écart n°6).

<a id="cardast-161"></a>
### La grammaire — `riftbound:ast:generate`, diff de corpus

**262 artefacts** diffèrent de `main`, **1 seul canoniquement** (`binding_N` → `binding_N` : `Blind Fury`,
ogn-025-298). `make ast-report` identique avant/après : 7 diagnostics non résolus (tous `effect_text`),
aucun contexte non analysé, 15 cas de lacune sur 4 catégories.

<a id="cpu-161"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`

| Paire | avant (score / pas / gels) | après (score / pas / gels) |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 14-16 / 21 111 / 0 | **14-16 / 21 111 / 0** |
| `Teemo Turbo Tempo` / `Voilbear Dragon Storm` | 8-22 / 19 377 / 0 | **8-22 / 19 377 / 0** |
| `Vex Spiderlings` / `Best Of Ivern Rqutrecht` | 0-30 / 8 765 / 0 | **0-30 / 9 279 / 0** |

**Lux/Garen et Teemo/Voilbear ne bougent pas d'un pas** : aucune carte de la task ni des trois entrées
génériques n'est dans ces listes — l'écart est nul, et il est nommé. **Vex/Ivern bouge par « *any number* »** :
`Emperor's Divide` (×3 chez Vex, ×1 chez Ivern) et `Azir, Sovereign` (×2 chez Ivern) résolvent **52** `move`
sur 30 parties (zéro avant), +514 pas ; le score ne bouge pas. Le « *avant* » de cette paire est mesuré sur
`b7257b75` dans ce worktree (source et artefacts remis à `main`, puis restaurés). **0 gel sur 90 parties.**

<a id="session-161"></a>
### Le chemin de session (plateaux montés dans le test, faute de liste)

| Test | Ce qu'il joue |
|---|---|
| `GameSessionFoxFireTest` | le siège humain joue `Fox-Fire`, désigne 3 [M] puis 1 [M] ; la 5 [M] n'est jamais offerte ; les deux meurent |
| `GameSessionSpellPlayedInResolutionTest` (humain) | la capacité de `Kai'Sa` accepte, `Retreat` est posé depuis le Trash, désigne, résout ; la résolution reprend (`chain:resume_resolution`) et recycle le sort ; aucune Energy payée |
| `GameSessionSpellPlayedInResolutionTest` (CPU) | le siège CPU décline (`rescost:decline`), la résolution reprend, la Chain se vide |

<a id="e2e-161"></a>
### Les plateaux pré-montés — `make db-e2e`, `make js-e2e`

Les huit scénarios se montent (aucun ne bouge), `make js-e2e` rend **68 passed**. Aucun scénario nouveau :
aucune liste ne porte les cinq cartes (Livrée, écart n°9).

<a id="batteries-161-fin"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **3 842 tests, OK** (3 notices PHPUnit préexistantes) — 3 826 sur `main` ; `make test-suites-check` vert |
| `make stan`, `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make db-e2e` puis `make js-e2e` | **68 passed** |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#le-lot-dun-autre` réécrite au
  présent (le lot au dessus du deck adverse), `#les-autres-choisissent` (neuve), la frame parquée a un
  producteur (`#la-pile-de-continuations`), un sort d'un lot reste non offert ;
- `…/08-cacher-et-face-cachee.md` — `#cacher-sans-payer` (neuve) ;
- `…/10-ciblage.md` — `#nimporte-quel-nombre` (neuve), la ligne « *`determiner:any` reste refusé* » retirée ;
- `…/19-play-en-resolution.md` — `#un-sort-joue-en-resolution` (neuve), `play:spell` retiré des refus ;
- `src/Plugin/Riftbound/.agent/plateau.md` — une remontée consignée : `#un-sort-joue-en-resolution-au-navigateur` ;
- `src/Plugin/Riftbound/.agent/database.md` — **rien** : aucun schéma ne monte ;
- `.agent/*.md` racine (`@`-importés) : **rien**.
