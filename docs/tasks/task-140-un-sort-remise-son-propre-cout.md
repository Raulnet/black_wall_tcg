# Task 140 — un sort REMISE son propre coût sous condition (356.4.a, 359.3.f.4, 390.4) : « *This costs [2] less if you control a Mech* », « *reduced by the highest Might among units you control* », « *your non-token units cost [1] more this turn* » — cinq cartes, aucun schéma

> **REPRISE dans le plan 23 le 2026-09-22** ([ADR 0074](../adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md)) : ses cartes `Sky Splitter` (`ogn-014`) et `Find Your Center` (`ogn-047`) sont dans la première tranche d'OGN, donc elle passe **après la 143** (`ogn-002`) et **avant la 144** (`ogn-018`). Le cadrage ne change pas d'un mot ; sa mesure publie en plus **la couverture par Set** (ADR 0074 §4).

**Cadrée le 2026-09-16, plan 22 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-16, « ok cadre les 4 dossiers », les recommandations en A).** Zéro JS/CSS, **aucun
schéma** : un coût se CALCULE au site unique (356, `CostResolver::totalFor()`) et rien ne s'y
stocke — « *une remise n'a aucune durée et n'expire à aucune 317.2.c* » (`#le-total-cost`) ; la
seule exception, un surcoût « *this turn* », est la fenêtre que la 86 porte déjà.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `6f1ceff3`, 2026-09-16)

`unsupported_node:cost_modifier` — **5 cartes à obstacle unique** : le nœud est écrit dans une
CAPACITÉ (un `static` ou un `triggered`) et non dans un `cost_modifier` de passive, donc le
compilateur le refuse par sa forme sans lire son contenu.

| Carte | Le texte | Le nœud | Ce qu'il faut lire |
|---|---|---|---|
| `Production Surge` (sfd-076-221, sort) | *This costs [2] less if you control a Mech.* | `conditional {existence: Mech} → cost_modifier {appliesTo: own_play_cost, −2 energy}` | une EXISTENCE par tag (84, 113) sur « *the card being played* » (356.4.a) |
| `Find Your Center` (ogn-047-298, sort) | *If an opponent's score is within 3 points of the Victory Score, this costs [2] less.* | `conditional {comparison: points} → cost_modifier {own_play_cost, −2}` | une comparaison sur les POINTS d'un joueur (469, `Player::points()`, le Victory Score du mode) — un `BoardPredicate` de plus, la forme de `PlayerXpAtLeast` (64) |
| `Sky Splitter` (ogn-014-298, sort) | *This spell's Energy cost is reduced by the highest Might among units you control.* | `cost_modifier {own_play_cost, amount: stat_ref might, of: each friendly unit, aggregation: highest}` | un montant DÉRIVÉ d'une Might (101, `DerivedAmount`) — lu au site du COÛT, hors du point fixe de la 476 |
| `Vaults of Helia` (unl-219-219, Battlefield) | *When you hold here, your non-token units cost [1] more to play this turn.* | `triggered {held} → cost_modifier {matching_play_cost, filter: friendly unit non-token, +1, direction: increase, duration: this_turn}` | un SURCOÛT posé par un déclenchement pour le tour = la passive retardée `each` de la 86 (390.4, `DelayedWindow::ThisTurn`), lue par `CostResolver` `#la-remise-dune-fenetre` |
| `Undying Loyalty` (unl-168-219, sort) | *This costs [2] less if you choose a Bird, Cat, Dog, or Poro.* | `conditional {le CHOIX de la cible}` | **refusée par son nom** : la remise dépend d'une cible que la 355.5 choisit à la FINALISATION, après le Total Cost (356) — la 358.2 fait remonter un prix, jamais descendre après coup |

`CostModifierShape` refuse déjà par leur nom deux de ces formes, et ses docblocks disent ce qui
manque : `duration` (« *un surcoût `this turn` est un ActiveEffect de coût, une NATURE de plus que
rien ne stocke aujourd'hui (`Vaults of Helia`)* », `:271-274`) — **faux depuis la 86** : la
fenêtre retardée existe et `delayedModifierOf()` (`:140-160`) lit déjà une remise de fenêtre ; et
`amount:stat_ref` (« *demanderait au résolveur de coût de lire le résolveur de couches pendant un
calcul de coût — la dépendance de la 478* », `:342`) — **à relire** : la 478 borne une PASSIVE
dans le point fixe, or un coût se calcule à l'annonce (356), hors du fixe, et `UnitMight::of()`
s'y lit comme `RiftboundActivationDiscount` le fait depuis la 106 pour `Hextech Gauntlets`
(`#la-remise-imprimee-sur-une-activation` — « *une remise peut se lire sur la CIBLE* »).

## Ce qui existe, `fichier:ligne`

- `Game/Play/CostResolver.php` (`totalFor()` — 356.2 → 356.3 → 356.4 → 356.6, les deux sources de
  la 356.4.a : « *the card being played* » lue depuis la MAIN et « *any other card or effect* » sur
  les deux Boards ; `:72,403` `#la-remise-dune-fenetre`) ; `CostModifier` `#derive-jamais-stocke`
  (131.4) ; `Service/GameSetup/CostModifierShape.php:49` (`READ_SCOPES = own_play_cost,
  matching_play_cost`), `:140-160` (`delayedModifierOf()`), `:265-280` (les refus `step_condition`,
  `duration`, `appliesToOrdinal`), `:335-350` (le refus `amount:stat_ref`) ; `#un-seul-namer` ;
- `Service/GameSetup/RiftboundActivationDiscount.php` (106 — une remise chiffrée sur la cible,
  AVANT le Total Cost) ; `ActivationDiscountShape` ; `DerivedAmount` (101, `ofBoundStat()` 121) ;
  `UnitMight::of()` ;
- les prédicats : `ExistenceConditionShape` `#trois-appelants` (84 — « *un modificateur de coût*
  » est le troisième appelant), `BoardPopulation` (le tag, 113), `PlayerXpAtLeast` / `PlayerXpBelow`
  (64 — une ressource du JOUEUR lue par un `BoardPredicate`), `Player::points()`,
  `GameMode::victoryScore()` (469) ;
- la fenêtre : `Boardgame::$delayedAbilities` (1.38), `DelayedWindow::ThisTurn` (317.2.c),
  `DelayedInstruction::$applies` (« *the next spell you play this turn* »), `Boardgame::expireDelayedAbilities()` ;
  `GameEvent::Held` (469.2) ;
- `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#le-total-cost`, `#la-remise-imprimee-sur-une-activation`, `#une-capacite-retardee`.

## Spécification — deux tranches, un commit chacune

### T1 — les deux lectures

1. **⚖️ n°1 — « *This costs X less if …* » sur la carte JOUÉE entre par la source « the card being
   played » de la 356.4.a, avec une condition et un montant dérivé** : **option A** — le
   compilateur lit un `cost_modifier {appliesTo: own_play_cost}` niché dans une capacité `static`
   (ou sous un `conditional`) de la carte jouée comme un `CostModifier` conditionné : la condition
   par les lecteurs de la 84 (`ExistenceConditionShape`, troisième appelant — Production Surge), ou
   un `BoardPredicate` de plus pour les POINTS (`PlayerPointsWithin(seat, victoryScore, delta)`, la
   forme de `PlayerXpAtLeast` — Find Your Center, 469), relue au site unique à chaque calcul (offre,
   paiement, `pay.detail`) ; le montant par `DerivedAmount` (101 — `stat_ref might, aggregation:
   highest` sur les unités amies, lu par `UnitMight::of()` au site du COÛT, comme la 106 lit la
   cible : la 478 ne s'applique pas hors du point fixe, et le docblock `:342` est réécrit au
   présent), borné par la 356.6. **Une remise qui dépend d'une CIBLE** (Undying Loyalty) reste
   refusée par son nom (`cost_modifier:condition:target_choice`) : la 355.5 choisit après la 356.
   **Option B** — un `CostModifier` sans condition ni dérivation : les trois cartes resteraient
   dehors pour deux lecteurs qui existent.
2. **⚖️ n°2 — un SURCOÛT « *this turn* » posé par un déclenchement est la passive retardée de la
   86** : **option A** — `cost_modifier {direction: increase, duration: this_turn}` dans l'effet
   d'une déclenchée compile en une entrée `delayedAbilities` `each` / `ThisTurn` (390.4, schéma
   1.38 déjà porté — **aucun schéma**) dont la recette est le nœud, lue par
   `delayedModifierOf()` avec `appliesTo: matching_play_cost` et son filtre (« *your non-token
   units* » — `controller: friendly`, `lacksNamedConditions: is_token`, 179) ; le refus `duration`
   `:271` tombe pour cette forme et son docblock est réécrit (« *une NATURE de plus que rien ne
   stocke* » — faux depuis la 86). **Option B** — un `ActiveEffect` de coût : une couche de la 477
   pour ce qui n'est pas une Might, et la 86 a déjà tranché « la remise ne se consomme que sur le
   chemin qui paie ».
3. Tests : Production Surge coûte 2 de moins avec un Mech contrôlé (token synthétique de la 123
   compris), le prix normal sans, et remonte si le Mech meurt entre l'offre et le paiement
   (358.2) ; Find Your Center — remise quand l'adversaire est à ≤ 3 points du Victory Score, pas
   au-delà ; Sky Splitter — coût imprimé moins la plus haute Might amie (couches comprises, 477),
   plancher 356.6, aucune unité = coût plein ; Vaults of Helia — après un hold, les unités
   non-token du siège coûtent 1 de plus ce tour, un token non, l'adversaire non, plus rien au tour
   suivant ; l'offre et le paiement rendent le même nombre (`#jamais-deux-listes`).

### T2 — la mesure

4. `make effects-coverage` avant/après (relire l'état réel de `main` — **108/553/519** au cadrage),
   la somme close des cinq, le backlog ; **deux paires CPU**, 30 parties, graines 1..30,
   `php -d memory_limit=4G` : Lux/Garen (**11-19, 18 369 pas**) et une paire qui porte Production
   Surge, Sky Splitter ou Vaults of Helia ; 0 gel ; le compte de remises appliquées et de
   surcoûts posés. **`make db-e2e` dans la batterie.**
5. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#le-total-cost` (la source « card being played »
   gagne une condition et un montant dérivé, au présent) et `#une-capacite-retardee` (le surcoût) ;
   `CostModifierShape` `:271`, `:342` réécrits ; `make measures-index`, `make rules-index GAME=riftbound`.

## Hors périmètre — nommé

- **Undying Loyalty** (une remise conditionnée par le CHOIX de la cible, 355.5 après 356) ;
- **`static:cost_modifier:condition:existence`** (Keeper of Law, 118 — un « *with exactly two units
  there* » que la GRAMMAIRE perd) et `cost_modifier:countedBy:*` (2 chacun) — refusés par leur nom ;
- **une politique CPU** — ADR 0065.
