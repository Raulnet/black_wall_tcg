# Task 145 — un droit retiré à un JOUEUR (Brynhir), la Might qui lit les POINTS (Draven), « *unless its controller …* » (Shakedown), le SPLIT (355.14, Volibear), deux bornes sur un contre (Defy), « *attacks or defends alone* » (Mask of Foresight), le lot puis « *play it* » (Reinforce) et une passive sur les unités BUFFED (Spirit's Refuge) — huit textes OGN et leurs compagnes

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 8 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

> **⚖️ CONFIRMÉS d'avance par Raulnet le 2026-09-22 (« a partout », options A)** — la task s'enchaîne au merge de la précédente sans resolliciter.

**Cadrée le 2026-09-22, plan 23 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Quatrième tranche de la pile**
([ADR 0074](../adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md)) — `ogn-026` à `ogn-063`,
les cartes que la 142 (`ogn-032`), la 143 (`ogn-044`, `ogn-048`) et la 140 (`ogn-047`) n'ont pas
prises. Huit motifs sans parenté ; zéro JS/CSS ; **deux d'entre eux peuvent demander un schéma**
(⚖️ n°1 et n°4) et monteraient AVEC leur ADR. Les six autres relisent ce que le plateau ou la table
de la 355.15 portent déjà.

## Le fait — RELEVÉ par `var/set-coverage.php` (main `0d3fdd32`, 2026-09-22)

| Rang | Carte | Texte | Refus | Compagnes |
|---|---|---|---|---|
| 15 | `Brynhir Thundersong` (ogn-026, unit 6) | *When you play me, opponents can't play cards this turn.* | `modifier:permission:play_cards` | — (7 nœuds au corpus sous `modifier:permission:*`, dont `play_spells`, `activate_this_ability` ×2) |
| 16 | `Draven, Showboat` (ogn-028, unit 5[1] 3[M]) | *My Might is increased by your points.* | `static:amount:stat_ref:passive` | `Draven, Showboat` (ven-172) |
| 18 | `Shakedown` (ogn-033, spell 2[1], `[Reaction]`) | *Choose an enemy unit. Deal 6 to it **unless its controller has you draw 2**.* | `unless` | `Hard Bargain` (sfd-136 — *Counter a spell unless its controller pays [2]*) |
| 19 | `Volibear, Furious` (ogn-041 ×2, unit 10[2] 9[M]) | *When I attack, deal 5 damage **split among any number** of enemy units here.* | `deal_damage:determiner:any` | `Alpha Strike` (`deal_damage.distribution`, 119) |
| 21 | `Defy` (ogn-045, spell 1[1], `[Reaction]`) | *Counter a spell that costs no more than [4] and no more than [1 Power].* | `counter:filter:statComparisons:multiple` | — |
| 24 | `Mask of Foresight` (ogn-060, gear 2) | *When a friendly unit attacks or defends **alone**, give it +1 [M] this turn.* | `unsupported_trigger_restriction: designation` | `Fiora, Peerless` ×2 (sfd-110 — *When I attack or defend **one on one**, double my Might this combat*) |
| 25 | `Reinforce` (ogn-062, spell 5) | *Look at the top 5. You may banish a unit from among them, then play it, reducing its cost by [5]. Recycle the remaining.* | `play:binding:unrecorded` | `Void Burrower` (sfd-243, legend — *reveal the top 2 … You may banish one, then play it. Recycle the rest.*) |
| 26 | `Spirit's Refuge` (ogn-063, gear 2[1]) | *When you play this, buff a friendly unit. Friendly **buffed** units have [Deflect] if they didn't already.* | `static:target:filter:namedConditions:is_buffed` | `Lillia, Protector of Dreams` (unl-058 — *Your **token** units have [Tank]*, `is_token`) |

## 1. Brynhir — un droit retiré à un JOUEUR, pour un tour

La 76 a posé le droit retiré sur un OBJET (`ActiveEffect::$permission`, 1.36 ; `move`,
`chosen_by_enemy_spells`, `be_countered`) et a nommé le reste : « *`play_cards`, `play_spells`,
`activate_this_ability` … retirent un droit à un **JOUEUR**, or un `ActiveEffect` vit sur un objet* »
(`src/Plugin/Riftbound/.agent/moteur/13-permissions.md#la-permission-retiree`). Ce qui manque est un **porteur** : le joueur.

**⚖️ n°1 — où vit une permission retirée à un joueur.**
- **Option A (recommandée)** : `Player` gagne `restrictions[]` — `{permission, expiresAt}` avec le
  vocabulaire fermé `PlayerRestriction` (`play_cards`, `play_spells` ; `activate_this_ability` reste
  dehors : il retire un droit sur UNE capacité, un troisième porteur), expirant à la 317.2.c avec les
  effets « *this turn* ». **Schéma 1.53 (ou 1.54 si la 143 a pris le 1.53), ADR à écrire** : la
  lecture EXACTE d'un payload antérieur est « aucun joueur n'est interdit de rien », et la relecture
  lève sur un identifiant inconnu. Le lecteur est unique — `RiftboundPlayableCards` (l'offre de la
  main, les DEUX fenêtres, `UnplayableReason::restricted`) et `PlayCard::begin()` (le refus doublé).
- Option B : un `ActiveEffect` sur la LEGEND du joueur. Refusé : une Legend n'est pas le joueur
  (107.4.d), et un effet « sur un objet » que rien ne calcule dans une couche mentirait sur sa nature.

## 2. Draven — la Might qui lit les POINTS, comme `[Level N]` lit l'XP (824, 469)

La 101 a rangé `static:amount:stat_ref:passive` sous « *la dépendance de la 478-479* ». **C'est
faux pour cette carte** : les points ne sont pas une Might ni une caractéristique calculée par une
couche — c'est une ressource du JOUEUR (469, `Player::$points`), exactement ce que `[Level N]` (64)
lit sur l'XP sans relancer le point fixe de la 476 (`PlayerXpAtLeast`). `DerivedAmount` gagne
`ofPlayerStat(points)` pour une passive `sourceOnly`, relue à chaque calcul et jamais posée en
`ActiveEffect` — le régime d'Empowered et de Level mot pour mot. **Aucun schéma.** Ce qui reste sous
le nom de la 478-479 est un montant qui lit une Might d'un AUTRE objet — zéro occupant ici.

## 3. Shakedown / Hard Bargain — « *unless its controller …* » : un coût PUNITIF posé à l'AUTRE siège

« *Deal 6 to it unless its controller has you draw 2* » et « *Counter a spell unless its controller
pays [2]* » posent une question en résolution **à l'adversaire du contrôleur** : accepter le coût
(faire piocher / payer) ou subir l'effet. C'est l'arrêt `ResolutionCost` de la 83 (383.3.a.3 —
`rescost:accept:`/`rescost:decline:`) dont le **siège attendu est l'autre** — ce que la 97 a écrit
pour une défausse (« *la première question posée à l'autre siège en pleine résolution* »,
`SuspendedResolution::$seatIndex`) — et dont la sémantique est INVERSÉE : `accept` paie et **saute**
l'instruction, `decline` la laisse s'exécuter. Le coût de Shakedown n'est pas des runes mais un
`draw` par l'adversaire (« *has you draw* » — le contrôleur pioche, 413) ; celui de Hard Bargain
est `[2]` du pool adverse (444.1). `CostGatedInstruction` porte déjà `cost` + `designates` ; il gagne
une **direction** (`punitive`) et un payeur (`opponent_of_controller`). La politique CPU est
`declines_optional_costs` — un siège CPU subit toujours (ADR 0065), et la mesure le publie.

**⚖️ n°2 — un `unless` est un `cost_gated` inversé.**
- **Option A (recommandée)** : ci-dessus, aucun arrêt de plus, aucun schéma (`ContinuationKind`
  inchangé, la frame porte le siège).

## 4. Volibear — le SPLIT (355.14) : N cibles à la pose, la répartition à la résolution

```
355.14.a. … each Unit chosen is Targeted.
355.14.b. The Targets are chosen when the spell or ability is finalized on the chain.
355.14.c. A number of Targets can only be chosen up to … the initial amount of damage …
355.14.e. The choice of how much damage is divided across the split is not decided until the
          resolution …
355.14.h. If, at resolution, there are more Targets than available damage … the controller
          determines which Targets cease being Targets …
```

Deux moitiés : la **désignation** est un « *up to N* » (132, `TargetRequirement::$maximum` = le
montant, 355.14.c), déjà écrit ; la **répartition** est une question NEUVE — des montants par cible,
en résolution (355.14.e). C'est le `deal_damage.distribution` que la 119 a nommé pour Alpha Strike.

**⚖️ n°4 — la répartition est-elle un dixième arrêt ?**
- **Option A (recommandée)** : **oui**, `SuspensionStage::Split` (schéma, ADR) et une attente
  `choice` d'une FORME de plus — `{stepIndex, source, remaining, candidates[{…, min: 1}]}` où la
  réponse est `split:{rang}:{instance}:{montant}`, une cible à la fois, `remaining` décroissant, la
  dernière prenant le reste (355.14.f/g — chaque cible ≥ 1). Politique CPU : `first_legal_target`
  donne 1 à chacune et le reste à la première — un aveu. La 715.3 (Bonus Damage sur le montant à
  répartir, la 142) s'applique AVANT.
- Option B : répartir uniformément sans demander. Refusé : la 355.14.e fait de la répartition une
  décision du contrôleur.

## 5. Defy — deux bornes sur un contre (355.9.a.2, 425)

`TargetCostBound` (88) porte déjà « *no more than [3] and no more than [1 Power]* » pour une
carte dans une zone hors Board ; `Defy` la pose sur un **Chain Item** (`onChain`, la 72). Ce qui
refuse est `counter:filter:statComparisons:multiple` — la grammaire écrit deux comparaisons, le
compilateur n'en lit qu'une pour un contre. **Une ligne** : le lecteur de `costBound` de la 88
appelé depuis la branche `onChain`, sur le coût IMPRIMÉ du sort (356.1 — pas son Total Cost, à
tenir par un test : un sort remisé reste contrable selon son imprimé). Aucun schéma.

## 6. Mask of Foresight / Fiora Peerless — « *attacks or defends alone* » (740.2.a, 323.2)

Le genre `designation` attend « *le compte des unités d'un camp à l'instant du fait* ». Le fait est
`gains_attacker_designation` / `gains_defender_designation` (323.2, les émetteurs existent), l'objet
est l'unité désignée, et « *alone* » est `UnitIsAlone` (131, 740.2.a) lu **à la détection** sur le
Board — la 118 lit une condition de déclenchée à cet instant, et la 323.2 pose les désignations
pendant le Cleanup, donc le Board est celui du fait. `TriggerListener` gagne la restriction
`designation: {alone | one_on_one}` lue par `UnitIsAlone` (et `one on one` = les deux `alone`,
740.2.b). « *double my Might this combat* » est le `double` de la 119 avec la durée `this_combat`
— **`modifier:duration:this_combat`** est un refus voisin (`Fortified Position`, ogn-279, plus
loin dans la pile) : si la durée ne tombe pas d'elle-même, Fiora entre sur la seule Mask et la
durée est nommée.

## 7. Reinforce / Void Burrower — le lot de la 136, dont la prise est un BANISH puis un PLAY LIÉ

C'est `PoolSelection` (136) dont la sortie n'est ni « jouer » ni « mettre en main » mais **banish
puis play** (94, `#bannir-puis-rejouer`) avec une remise (356.4.a, `LimitedPlay::$costReduction`)
— le refus `play:binding:unrecorded` dit que la liaison du `play` vers la carte bannie est nichée
sous l'`optional`, sans rang lisible. **Grammaire ou compilateur** : si `PoolSelection` porte la
prise comme un pas LIÉ au même rang (`#un-seul-rang`), le `banish → play` de la 94 s'y lit sans que
la grammaire bouge. À mesurer en T1 ; sinon `play:binding:unrecorded` reste et nomme la grammaire.

## 8. Spirit's Refuge / Lillia — une population de passive bornée par un ÉTAT

La 113 a borné une population de passive par un TAG (`FriendlyGrant::$tags`) ; la 76 a donné à
une cible un ÉTAT (`TargetState`, sept valeurs). `FriendlyGrant` gagne `state: ?TargetState`
(`is_buffed` — 704, un champ stocké 1.17 ; `is_token` — 179, stocké 1.28), relu à chaque passe du
point fixe **sans lire de Might** (la borne de la 476 tient : un compteur n'est pas une Might).
« *if they didn't already* » est la redondance de la 810.2, déjà lue. `[Deflect]` accordé est la
sixième famille de `GrantableKeywords` (91) ; `[Tank]` la quatrième (`AssignmentKeyword`, 815.3).
**Aucun schéma.**

## Ce qui existe, `fichier:ligne`

- `Game/Layers/ActiveEffect.php` (`$permission`, 1.36), `Game/Play/PermissionRestrictions.php`
  (`forbiddenByEffect()`, le lecteur unique de la 100), `Game/Player.php` (`$points`, `$xp`),
  `Service/GameSetup/RiftboundPlayableCards.php`, `Game/Play/PlayCard.php` (`begin()`, 338.1.a.2) ;
- `Game/Effect/DerivedAmount.php:220-256`, `Game/Effect/Condition/PlayerXpAtLeast.php` (64),
  `Game/Layers/FriendlyGrant.php:104-154` (`$condition`, `$sourceOnly`, `$tags`),
  `Game/Play/TargetState.php` (76, 131), `Game/Layers/GrantableKeywords`, `AssignmentKeyword` ;
- `Game/Effect/CostGatedInstruction.php` (83, 117, 126), `Game/Play/SuspendedResolution.php`
  (`$seatIndex`, 97), `Service/GameSetup/RiftboundResolutionCost` (`rescost:accept:`) ;
- `Game/Play/TargetRequirement.php:165` (`$costBound`), `:237` (`$maximum`), `:162` (`$onChain`) ;
  `Service/GameSetup/RiftboundTargetChoice` (`remaining`, `done`) ; `Game/Play/SuspensionStage.php`
  (neuf arrêts) ; `Game/Effect/EffectExecutor.php:1590` (`dealDamage()`) ;
- `Service/GameSetup/TriggerListener.php` (les six genres de restriction, `#la-condition`),
  `Game/Effect/Condition/UnitIsAlone.php` (131), `Game/Trigger/GameEvent.php:540-562`
  (`GainsAttackerDesignation`, `GainsDefenderDesignation`) ;
- `Game/Effect/PoolSelection.php` (136), `Game/Play/LimitedPlay.php` (`$costReduction`),
  `Game/Action/Banish.php` (94), `PlayCard::fromOrigin()` (`#la-quatrieme-origine`).

## Tranches

- **T1** — Draven, Defy, Spirit's Refuge/Lillia, Mask of Foresight/Fiora, Reinforce/Void Burrower :
  six lectures sans schéma.
- **T2** — Shakedown/Hard Bargain (⚖️ n°2) et Brynhir (⚖️ n°1, schéma + ADR).
- **T3** — Volibear (⚖️ n°4, schéma + ADR, la porte navigateur consignée dans `plateau.md`).
- **T4 — la mesure** : couverture globale ET **par Set**, Lux/Garen (**11-19 / 18 369**),
  `Viktor Champion Deck` / `Lee Sin Champion Deck` (Mask of Foresight chez Lee Sin) et une paire qui
  joue Volibear ou Draven si une liste en porte (à mesurer — sinon le dire), `make db-e2e`,
  `make js-e2e`, la somme close des treize.

## Sortie attendue

−11 refusées au corpus (OGN −9), deux schémas possibles avec leurs ADR, et les écarts nommés :
`activate_this_ability` (un troisième porteur), `this_combat` si Fiora n'entre qu'à moitié, la
grammaire de Reinforce si la liaison ne se lit pas.

## Livrée

<a id="livree"></a>
**Livrée le 2026-09-23 en quatre tranches** (`eb3df9b5` T1, `75f3d1b6` T2, `09815a7c` T3, T4 la
mesure), deux schémas et leurs ADR — **1.54** ([ADR 0077](../adr/0077-schema-1-54-un-droit-retire-a-un-joueur.md))
et **1.55** ([ADR 0078](../adr/0078-schema-1-55-la-repartition-dun-split.md)) —, **aucune ligne de
JS ni de CSS**, et la grammaire **ne bouge pas** (aucun artefact à régénérer).

| # | Lecture | Ce qui est écrit | ⚖️ |
|---|---|---|---|
| 1 | `Draven, Showboat` — les POINTS du contrôleur (194) | `DerivedAmount::ofPlayerStat()`, `PlayerStat`, `ContinuousGrant::$playerStat`, relu au site du compte d'une passive | n°3, A — aucun schéma |
| 2 | `Defy` — deux bornes sur un contre (425, 356.1) | le plafond de coût IMPRIMÉ de la 88 lu sur un Chain Item (`RiftboundEffectCompiler` `#le-plafond-dun-contre`) | — |
| 3 | `Spirit's Refuge`, `Lillia` — une population d'ÉTAT (704, 185.1) | `FriendlyGrant::$state`, `TargetState::Token` (le huitième état) | — |
| 4 | `Mask of Foresight` — « *attacks or defends alone* » (740.2) | `TriggerDesignation`, `TriggerListener::$designation`, le modificateur « *give it* » sur l'objet du fait | — |
| 5 | `Reinforce`, `Void Burrower` — bannir puis jouer, dans un lot (427, 419.3) | `RiftboundEffectCompiler` `#bannir-puis-jouer-dans-un-lot`, `PoolSelection::$cardTypeIds`, `PlayCard` `#bannir-dans-le-lot` | — |
| 6 | `Shakedown`, `Hard Bargain` — « *unless its controller …* » (383.3.a.3, 189) | `CostGatedInstruction` `punitive`/`price`/`payerStep`, la question au contrôleur de la cible (`PlayCard` `#la-question-a-lautre-siege`) | n°2, A — aucun arrêt, aucun schéma |
| 7 | `Brynhir Thundersong` — un droit retiré à un JOUEUR (054.1) | `Player::$restrictions`, `PlayerRestriction`, `PlayerRestrictionInstruction`, verdict `play_forbidden`, refus doublé de `PlayCard::begin()` | n°1, A — **schéma 1.54** |
| 8 | `Volibear, Furious` — le SPLIT (355.14) | la désignation relue en « *up to N* », `SuspensionStage::Split` (le dixième arrêt), `RiftboundSplitChoice`, `PlayCard::assignSplit()`, l'aveu `first_legal_target` (`FirstLegalTargetSplitPolicy`) | n°4, A — **schéma 1.55** |

**Deux remontées au design sont consignées** (`src/Plugin/Riftbound/.agent/plateau.md`) :
`#repartir-un-split-au-navigateur` et `#unless-a-lautre-siege`.

## Mesures

<a id="mesures"></a>

<a id="couverture-145"></a>
### La couverture — `make effects-coverage`, avant et après

```bash
make effects-coverage
```

| | avant (`dfcf4b30`) | après | écart |
|---|---|---|---|
| jouables avec effet | 119 | **124** | **+5** |
| exécutables sans effet | 579 | **594** | **+15** |
| **refusées** | **482** | **462** | **−20** |
| déclencheurs neutralisés | 4 | 4 | 0 |

**−20 là où le cadrage attendait −11** : quatorze impressions de la tranche (seize, moins les deux
`Fiora`) et **six compagnes de motif** que la même lecture fait entrer (ADR 0074 §3) — nommées
ci-dessous.

<a id="couverture-par-set-145"></a>
### La couverture PAR SET (ADR 0074 §4)

```bash
docker compose exec -T -e APP_ENV=test php php var/set-coverage.php   # écrit var/set-coverage.json
```

| Set | Cartes | Jouables | Exécutables | Refusées avant | **Refusées après** |
|---|---|---|---|---|---|
| **OGS Proving Grounds** | 24 | 9 | 15 | 0 | **0** |
| **OGN Origins** | 353 | 46 → **49** | 182 → **190** | 125 | **114** |
| SFD Spiritforged | 287 | 24 → **25** | 149 → **150** | 114 | **112** |
| UNL Unleashed | 288 | 22 → **23** | 136 → **139** | 130 | **126** |
| VEN Vendetta | 228 | 18 | 97 → **100** | 113 | **110** |

**OGN −11** (neuf impressions de la tranche et les deux `Lee Sin, Centered`), SFD −2 (`Hard Bargain`,
`Void Burrower`), UNL −4 (`Lillia` ×2, `Lilting Lullaby`, `Soul Shepherd`), VEN −3 (`Draven` VEN,
`Illaoi` ×2).

<a id="somme-close-145"></a>
### La somme close — les HUIT textes du cadrage, seize impressions, et six compagnes

| Carte | `cardId` | Refus avant | Après |
|---|---|---|---|
| `Brynhir Thundersong` | ogn-026-298 | `modifier:permission:play_cards` | **exécutable** (⚖️ n°1, schéma 1.54) |
| `Draven, Showboat` ×2 | ogn-028-298, ven-172-166 | `static:amount:stat_ref:passive` | **exécutables** (⚖️ n°3) |
| `Shakedown` | ogn-033-298 | `unless` | **exécutable** (⚖️ n°2) |
| `Hard Bargain` | sfd-136-221 | `unless` | **exécutable** (⚖️ n°2) |
| `Volibear, Furious` ×2 | ogn-041-298, ogn-041a-298 | `deal_damage:determiner:any` | **exécutables** (⚖️ n°4, schéma 1.55) |
| `Defy` | ogn-045-298 | `counter:filter:statComparisons:multiple` | **exécutable** |
| `Mask of Foresight` | ogn-060-298 | `designation` | **exécutable** |
| `Fiora, Peerless` ×2 | sfd-110-221, sfd-110a-221 | `designation` | **refusées** — `double:duration:this_combat` (`#ecart-fiora`) |
| `Reinforce` | ogn-062-298 | `play:binding:unrecorded` | **exécutable** |
| `Void Burrower` | sfd-243-221 | `play:binding:unrecorded` | **exécutable** |
| `Spirit's Refuge` | ogn-063-298 | `static:target:filter:namedConditions:is_buffed` | **exécutable** |
| `Lillia, Protector of Dreams` ×2 | unl-058-219, unl-058a-219 | `…:is_token` | **exécutables** |
| *`Lilting Lullaby`* | unl-190-219 | `modifier:permission:play_spells` | **exécutable** — compagne de `Brynhir` |
| *`Lee Sin, Centered`* ×2 | ogn-151-298, ogn-151a-298 | `…:is_buffed+is_at_my_battlefield` | **exécutables** — compagnes de `Spirit's Refuge` |
| *`Soul Shepherd`* | unl-077-219 | `…:is_token` | **exécutable** — compagne de `Lillia` |
| *`Illaoi, Prophet of the Great Kraken`* ×2 | ven-109-166, ven-182-166 | `static:amount:count:filter:named:is_token` | **exécutables** — `is_token` entre dans `TargetState`, donc un COMPTE de tokens se lit |

Quatorze impressions sur seize entrent, plus six compagnes : **vingt**, le compte exact de la
couverture (−20).

<a id="ecart-au-cadrage-145"></a>
### ⚠️ Les écarts au cadrage, nommés

<a id="ecart-fiora"></a>
- **`Fiora, Peerless` n'entre pas** : sa désignation « *one on one* » (740.2.b) se lit, et c'est sa
  DURÉE « *double my Might this combat* » qui bute (`double:duration:this_combat`) — une valeur de
  plus d'`EffectDuration`, sérialisée dans `activeEffects[]`, donc un troisième schéma que ce
  cadrage n'ouvre pas. C'est l'issue que le cadrage annonçait (« *Fiora entre sur la seule Mask et
  la durée est nommée* »), et le refus voisin est `Fortified Position` (ogn-279, plus loin dans la
  pile).
- **Le payeur d'un « *unless* » est le CONTRÔLEUR DE LA CIBLE, lu à la résolution**, et non un
  `opponent_of_controller` figé : c'est ce que l'artefact écrit (`payer.role: controller_of_binding`)
  et ce que la 189 nomme. Les deux coïncident sur `Shakedown` (« *an enemy unit* ») ; sur `Hard
  Bargain` (« *a spell* »), contrer SON propre sort pose la question au lanceur lui-même.
- **Six compagnes entrent en plus** (tableau ci-dessus) : ce sont les mêmes motifs, lus par le même
  code, que l'ADR 0074 §3 fait entrer avec la carte qui les ouvre.
- **La 715.3 ne fait pas grandir N** : le Bonus Damage s'ajoute au montant RÉPARTI, jamais au nombre
  de cibles désignables (355.14.c) — moins que la règle, jamais plus ; zéro occupant (aucun Bonus
  Damage ne coexiste avec `Volibear` dans le corpus).
- **Le message du commit T2 nomme `unl-190-219` « Shut Out »** : la carte est `Lilting Lullaby`, et
  le code, l'ADR et les tests la nomment ainsi depuis la T4.

<a id="cpu-145"></a>
### Les paires CPU contre CPU — 30 parties, graines 1..30, `APP_ENV=dev`

```bash
make db
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Viktor Champion Deck" --deck2="Lee Sin Champion Deck" --runs=30
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Voilbear Dragon Storm" --deck2="Orn Power Nexus 9 Seals" --runs=30
docker compose exec -T php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Renekton Draft" --deck2="Zed Look At The Moves" --runs=30
```

Les « avant » sont rejoués sur le code de `dfcf4b30` (`git checkout dfcf4b30 --
src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service`, la même base, les mêmes artefacts — la
grammaire ne bouge pas —, puis restauré).

| | Lux / Garen | Viktor / Lee Sin | Voilbear / Orn | Renekton / Zed |
|---|---|---|---|---|
| Entrantes portées | aucune | `Mask of Foresight`, `Lee Sin, Centered` (Lee Sin) | `Volibear, Furious` | `Shakedown` (Renekton), `Hard Bargain` et `Brynhir` (Zed) |
| Victoires avant → après | 10 / 20 → **10 / 20** | 2 / 28 → **1 / 29** | 12 / 18 → **17 / 13** | 20 / 9 → **22 / 7** |
| Pas avant → après | 18 622 → **18 622** | 16 379 → **16 758** | 18 235 → **18 762** | 18 423 → **17 714** |
| Demi-tours après (min/max/moy/σ) | 17 / 33 / 22.1 / 4.0 | 13 / 25 / 19.6 / 2.6 | 16 / 28 / 22.5 / 2.9 | 16 / 35 / 22.6 / 5.3 |
| Cartes jouées avant → après | 1 078 → **1 078** | 677 → **712** | 686 → **716** | 800 → **792** |
| Terminées | 30/30 | 30/30 | 30/30 | **29/30** (avant : 29/30) |
| Gels (exception) | 0 | 0 | 0 | 0 |

**LA PAIRE DE RÉFÉRENCE NE BOUGE D'AUCUN PAS**, graine par graine (« *Par graine :
17,21,25,22,18,…* », identique) : aucune des deux listes ne porte une entrante.

**`Renekton / Zed` a une partie SANS GAGNANT, avant comme après** — antérieure, hors périmètre, et
nommée plutôt que comblée : aucune exception n'est levée, la commande rend `exit 0`.

**Ce que les entrantes ont fait** (`session_decisions`, même base) : sur `Renekton / Zed`, les
questions `rescost:` passent de **14 à 30** — les **16** portes INVERSÉES de `Shakedown` et `Hard
Bargain` (`cost_gated` résolu 16 fois), toutes déclinées par `declines_optional_costs` : **un siège
CPU subit toujours**, ce que l'ADR 0065 veut d'un aveu. **Aucune répartition n'a été demandée sur
`Voilbear / Orn`** (zéro `split:` consigné) : `Volibear` n'y a jamais attaqué face à deux unités
ennemies ou plus au même lieu — le `deal_damage` résolu 16 fois l'a été sur une cible unique, qui
prend tout sans question (355.10.d.2). **La 355.14 est donc mesurée sur un plateau monté à la main**
(`SplitDamageTest` : trois cibles, répartition 2 / 1 / reste, et l'aveu 3 / 1 / 1). **Aucune liste
ne porte `Draven, Showboat`, `Reinforce`, `Spirit's Refuge`, `Lillia` ni `Void Burrower`.**

<a id="batteries-145"></a>
### Les batteries

| Commande | Verdict |
|---|---|
| `make test` | **3 621 tests, 60 743 assertions, OK** (3 PHPUnit notices, préexistantes — la task-144 les publiait déjà) |
| `make test-suites-check` | somme des quatre suites = total = **3 621** |
| `make stan` | **No errors** (niveau 8) |
| `make cs` | **0 fichier sur 1 107** |
| `make rules-check` | vert **après** `make rules-index GAME=riftbound` — le recensement bouge parce que ce dossier cite des numéros |
| `make moteur-check GAME=riftbound` | `MOTEUR_INDEX.md` correspond à `moteur/`, **après** `make moteur-index GAME=riftbound` |
| `make check-anchors` | 1 532 références, **0 cassée** |
| `make adr-index` | **79 ADR**, aucun diff après régénération |
| `make db-e2e` | vert — les plateaux pré-montés se rejouent |
| `make js-e2e` | **68 passed** (9,9 min), après `make js-install` — le worktree n'avait pas son `node_modules` |

## Journal des .agent

**`.agent/moteur.md` et `.agent/database.md` racine ne reçoivent rien** (ADR 0076). Les sections
vivent dans le plugin, au présent, une ancre par section neuve :

- **`moteur/13-permissions.md`** gagne `#un-droit-retire-a-un-joueur` (054.1, schéma 1.54) et
  `#une-population-bornee-par-un-etat` (704, 185.1) ; `play_cards` et `play_spells` quittent les
  droits refusés, `activate_this_ability` y reste ;
- **`moteur/12-montants-derives.md`** gagne `#les-points-du-joueur` (194) ; `stat_ref:passive` ne
  nomme plus que la Might d'un objet ;
- **`moteur/10-ciblage.md`** gagne `#le-split` (355.14, schéma 1.55) et `#le-plafond-dun-contre`
  (425) ; `TargetState` passe à **huit** valeurs (`is_token`) ;
- **`moteur/04-cout-en-resolution.md`** gagne `#un-unless` (la porte inversée) ;
- **`moteur/17-sujet-des-declenchements.md`** gagne `#seul-a-la-detection` (740.2) — les six genres
  de circonstance sont écrits ;
- **`moteur/03-fenetres-continuations-et-regards.md`** gagne `#bannir-dans-un-lot` et compte
  **dix** arrêts ;
- **`moteur/19-play-en-resolution.md`** : `play:binding:unrecorded` n'a plus d'occupant.

**`routing.md`** (plugin) gagne la DIXIÈME source du genre `choice` (la répartition d'un split) ;
**`database.md`** (plugin) les lignes **1.54** et **1.55**. **`plateau.md`** (plugin) consigne
`#repartir-un-split-au-navigateur` et `#unless-a-lautre-siege` — **zéro ligne de JS ni de CSS**.

`MOTEUR_INDEX.md` est **régénéré** (`make moteur-index GAME=riftbound`), jamais édité ;
`.agent/mesures.md` aussi (`make measures-index`), `docs/adr/README.md` (`make adr-index`) et
l'index du règlement (`make rules-index GAME=riftbound`).
