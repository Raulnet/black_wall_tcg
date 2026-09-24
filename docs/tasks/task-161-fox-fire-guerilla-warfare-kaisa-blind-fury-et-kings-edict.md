# Task 161 — Fox-Fire, Guerilla Warfare, Kai'Sa, Blind Fury, King's Edict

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
