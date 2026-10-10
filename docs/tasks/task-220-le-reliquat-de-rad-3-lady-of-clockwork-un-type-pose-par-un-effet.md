# Task 220 — Le reliquat de RAD (3/3) : Lady of Clockwork, un type posé par un effet — et Chronobreak

**Cadrée le 2026-10-10**, troisième et dernière task de reliquat de Radiance
([le découpage](task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md)), **groupe 5** du cadrage d'entrée de
la 215 ([`#entree-reliquat`](task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md#entree-reliquat))
**plus `Chronobreak`**, que la 218 puis la 219 ont laissé avec son coût relu deux fois
([219, écart n°1](task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md#ecarts-219)). Part au merge
de la 219 (`main` `492f340d` : 258 / 1067 / 42, **RAD 25 · 110 · 42**) ; relevé d'entrée à refaire au lancement. Numérotation **RUP5** partout (relue au
`grep -nE "^NNN\."`). Règles inchangées : code générique (écrit pour X), une carte qui n'entre pas garde un refus nommé
avec sa raison et son coût, ADR 0065 tenu, zéro ligne de JS, `riftbound:playbook:derive` rejoué en T5.

**Le groupe 6 (Neeko) n'est pas ici — décision Raulnet du 2026-10-10** : « *On peut refuser Neeko pour le moment, on
crée une task dédiée* ». `Neeko, Blending In` garde son refus nommé (`static:condition:unresolved`) et a son propre
dossier, la [task-221](task-221-neeko-blending-in-trois-legendes-declarees-a-la-construction.md), cadrée et **non
planifiée** : elle touche le format des listes de decks et l'import, ce que le reliquat ne touche pas. Cette task-ci
doit le dire dans sa Livrée : RAD garde une refusée au vocabulaire connu, et c'est voulu.

## Le fait — RELEVÉ (main `492f340d` ; à refaire au lancement)

| Carte | Rang | Refus | Laissée par | Coût nommé |
|---|---|---|---|---|
| Lady of Clockwork ×2 | 145, 171 | `unsupported_node` · `unresolved` | [214, écart n°1](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214) | la grammaire d'un « *becomes a <type>* » de la couche des traits avec une Base Might lue sur le coût imprimé ; un effet actif qui CHANGE LE TYPE, lu par tout ce qui demande « est-ce une unité » ; une durée « *jusqu'à ce que la source refasse ce choix* » |
| Chronobreak | 140 | `unsupported_node` · `unresolved` | [219, écart n°1](task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md#ecarts-219) | la grammaire (trois formes neuves : « *pay any amount of Power* » en coût additionnel, « *Banish that many* », un `for_each` par PROPRIÉTAIRE à deux destinations, « *You choose the order* ») ; le moteur : X à l'étape 2 (une clef de `choices`), un Banish de X, un `ForEach` ordonné, un `LimitedPlay` par le propriétaire, un aveu CPU |

Deux textes, trois impressions. Aucune liste de référence n'en joue une (la 219 : `grep` vide) — à confirmer au
lancement ; les paires CPU sont attendues identiques.

> **Lady of Clockwork** — *At the start of your Main Phase, you may pay [1] to choose a friendly gear. It becomes a unit
> gear with Might equal to its Energy cost until you choose another gear with me.*
>
> **Chronobreak** — *As an additional cost to play this, pay any amount of Power. / Banish that many units you control,
> then for each, its owner plays that unit back to the same location or to their base, ignoring its cost. (You choose
> the order.)*

## Les trois morceaux — 479.2, 479.2.a, 479.2.b, 206, 148, 149.3, 152.2, 144, 478, 480

1. **La grammaire** : « *It becomes a unit gear with Might equal to its Energy cost until you choose another gear with
   me* » — un `modifier` de la couche des traits (479.2.b : « *become(s)* » identifie la couche ; 479.2.a : le TYPE est un
   trait, à côté du nom, du supertype, des tags, du contrôleur, du coût, du domaine, de la Base Might) qui pose DEUX
   traits — le type (`unit`, sur un gear : 148 « *Unit Gear* ») et la Base Might, lue sur le coût **imprimé** (206) — et
   une durée liée à un fait de la source. CardAst **2.186 ou 2.187** selon ce que la 219 aura pris : un `set_trait` qui
   porte un type et une Base Might dérivée ; une durée `until_source_chooses_again`.
2. **L'effet actif qui change le type** : aujourd'hui `set_trait` ne pose qu'une Might (`RiftboundEffectCompiler`
   `modifier:layer:trait`, la couche 479.2 écrite par la 149 — `LayersResolver` `#snapshotting`). Le TYPE doit entrer
   dans la couche : tout ce qui demande « est-ce une unité » le lit à travers les couches et non sur l'impression —
   relever les lecteurs (`isUnit()`, les populations « *units* », la Standard Move 144, l'attaque, le Hold, la recall des
   gears non-unités 149.3 et 152.2 : un unit gear RESTE à un Battlefield, il n'est pas rappelé au Cleanup). Écrire pour X :
   un trait de type posé par un effet actif, et la relecture du type par les couches. Une Base Might posée sur un gear
   qui n'en a pas (`MightBound`, `LayersResolver` : la Base Might d'un gear est absente, pas zéro — relire).
3. **La durée « *until you choose another gear with me* »** : ni `EffectDuration` (`ThisTurn`, `Permanent`,
   `ThisCombat`, `WhileSourceOnBoard`) ni `DelayedWindow` ne la portent. C'est une durée **liée au prochain choix de la
   même source** : l'effet actif suivant posé par cette capacité RETIRE le précédent (un seul unit gear par Lady à la
   fois). Deux lectures possibles, à trancher par la règle lue et à nommer : (a) une durée `UntilSourceChoosesAgain`
   portée par l'effet actif (schéma **1.99 / 1.100** : une valeur de durée neuve dans un payload) et relue à la pose du
   suivant ; (b) une clef de remplacement par source sur la couche (« la capacité `a` de la source `s` n'a qu'un effet
   actif à la fois »). La (b) n'écrit pas de durée mais un invariant. **Aucune règle lue ne nomme un « *until* » lié à un
   choix** (le `grep` de « *until* » sur le règlement ne rend que 359.3.e.16, la durée d'une retardée, et 425.1.a.3) :
   relire 478 et 480 (plusieurs effets dans la même couche, l'ordre d'application) avant de choisir, et nommer la lecture
   dans un écart — si une règle dit comment ce « *until* » se termine, la suivre.

Et le début : « *At the start of your Main Phase, you may pay [1] to choose a friendly gear* » — un déclencheur de phase
(connu), un « *you may pay X to* » en résolution (208, `#pay-any-amount` voisin : ici un montant fixe) puis un choix de
gear ami (connu).

## Chronobreak — un coût à montant libre, et ce qu'il commande (204.2, 355.16, 428, 412.1, 420)

Le coût est écrit deux fois, à la [218](task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md#ecarts-218)
(écart n°1) et à la [219](task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md#ecarts-219)
(écart n°1), et il est **relu** ici, pas réécrit :

- **la grammaire d'abord** (CardAst +1) : `CostClauseParser` ne sait « *any amount of* » que suivi d'un symbole, et le
  marqueur de tête n'admet pas « *pay* » sans « *you may* » — lire « *As an additional cost to play this, pay any amount of
  Power* » comme un `additional_cost` au montant `chosen_amount` (le voisin de `#pay-any-amount`, qui vit en résolution) ;
  puis « *Banish that many units you control* » (un compte lié au X du coût), « *then for each, its owner plays that unit
  back to the same location or to their base, ignoring its cost* » (un `for_each` dont le joueur est le PROPRIÉTAIRE,
  deux destinations) et « *(You choose the order.)* » (l'ordre du `for_each` au contrôleur) ;
- **le moteur** : X décidé à l'étape 2 et payé à l'étape 4 (une clef de `choices`, sans schéma si la stance de
  `AdditionalCost` `#declare-jamais-derive` tient — la 219 a tenu sans schéma pour la forme et la remise), borné par la
  355.16 (pas plus d'unités que de bannissables) et par le Rune Pool ; un Banish de X unités désignées à la résolution
  (428) ; un `ForEachInstruction` ordonné par le contrôleur ; un `LimitedPlay` par le **propriétaire** (412.1, 420 —
  `$byOwner`, `CardInstance::$playableFromBanishmentBy`) vers `LimitedPlayDestination::BoundOrigin` (« *the same
  location* ») ou sa Base, « *ignoring its cost* » ; l'aveu CPU pour X dans `Game/Decision/` (`X = 0`, ou le plus grand
  payable — jamais une stratégie).

## Ce qui existe (fichiers)

- `LayersResolver` (`#snapshotting`, la couche 479.2 des traits — task-149, schéma 1.59, ADR 0082), `ActiveEffect`,
  `EffectDuration`, `TraitLayer`/`set_trait` dans `RiftboundEffectCompiler` (`modifier:layer:trait`) ;
- `MightBound`, `FriendlyGrant` (`$superTypes`, 215), les populations par type (`gearOnly`, 211) ;
- le « *you may pay X to* » en résolution (208), le déclencheur « *At the start of your Main Phase* » ;
- `DelayedWindow`, `DelayedInstruction` (ce qu'elles ne portent PAS : une durée liée à un choix) ;
- pour Chronobreak : `CostClauseParser`, `AdditionalCost` (`#declare-jamais-derive`, la 219 : `Discount`),
  `CostGatedInstruction` (`$chosenAmount`, `#pay-any-amount`), `ForEachInstruction`, `LimitedPlay` (`$byOwner`),
  `LimitedPlayDestination` (`BoundOrigin`), `Banish`, `Game/Decision/MainPhase/` (`TakesOfferedDiscount`, l'aveu de la
  219 — le modèle d'un aveu pour X).

## Tranches

- **T0** — le relevé d'entrée ; Lux / Garen « avant » graine par graine ; les lecteurs du type (le `grep` de « est-ce
  une unité »).
- **T1** — la grammaire et le type dans la couche des traits (n°1, n°2).
- **T2** — la durée liée au choix suivant (n°3), lecture nommée.
- **T2 bis** — Chronobreak : la grammaire, puis le X à l'étape 2, le Banish, le `ForEach` ordonné, le jeu par le
  propriétaire.
- **T3** — la mesure : couverture globale ET par Set ; Lux / Garen (**identique attendu**) ; 0 gel ; `make db-e2e` ;
  pas de `js-e2e`.
- **T4** — la documentation : Livrée (écarts nommés ; **Neeko refusée par décision**, pointer la 221), Mesures, Journal
  des .agent, `riftbound:playbook:derive` ; **le bilan du reliquat** (218 → 220 : ce qui est entré, ce qui reste — Neeko
  et les 30 noms de la 217) ; ligne de `database.md` si le schéma monte.

## Sortie attendue

−2 textes RAD (3 impressions) : **RAD 25 · 110 · 42 → ~26 · 112 · 39** si tout entre (Lady ×2 « sans effet », Chronobreak
« avec effet »). Schéma d'état **1.99** probable (une durée neuve, ou un invariant par source), **ADR 0144**, CardAst
**2.186** (le `set_trait` à deux traits et sa durée ; les trois formes de Chronobreak). Aucun ⚖️ : la durée se tranche par
la règle lue, les deux lectures sont nommées. À la fin du reliquat, RAD n'a plus qu'**une refusée au vocabulaire connu**
(Neeko, 221) et les 38 impressions de la 217.
