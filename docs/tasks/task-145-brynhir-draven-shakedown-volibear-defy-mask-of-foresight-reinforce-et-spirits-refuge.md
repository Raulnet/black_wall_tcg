# Task 145 — un droit retiré à un JOUEUR (Brynhir), la Might qui lit les POINTS (Draven), « *unless its controller …* » (Shakedown), le SPLIT (355.14, Volibear), deux bornes sur un contre (Defy), « *attacks or defends alone* » (Mask of Foresight), le lot puis « *play it* » (Reinforce) et une passive sur les unités BUFFED (Spirit's Refuge) — huit textes OGN et leurs compagnes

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
