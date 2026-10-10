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

## Livrée

**Livrée le 2026-10-10, les trois impressions entrent** : `Lady of Clockwork` ×2 (rad-145-167, rad-171-167) et
`Chronobreak` (rad-140-167), toutes trois « sans effet » à la mesure ([écart n°4](#ecarts-220)). **Schéma d'état 1.99**
(la clef d'objet `becameType`, la clef de choix `chosen_amount`), **CardAst 2.186**,
[ADR 0144](../adr/0144-schema-1-99-et-cardast-2-186-un-type-pose-par-un-effet.md). Le prochain ADR est **0145**, le
prochain schéma d'état **1.100**, le prochain CardAst **2.187**. Aucun ⚖️. Zéro ligne de JS.
Numérotation RUP5 partout.

**RAD garde une refusée au vocabulaire connu, et c'est voulu** : `Neeko, Blending In` (rad-167-167) garde son refus nommé
(`unsupported_ability` · `static:condition:unresolved`) par décision de Raulnet du 2026-10-10 (« *On peut refuser Neeko
pour le moment, on crée une task dédiée* ») ; elle a son dossier, la
[task-221](task-221-neeko-blending-in-trois-legendes-declarees-a-la-construction.md), cadrée et non planifiée. Cette
task n'y a pas touché.

- **T1 — la grammaire et le type dans la couche des traits** (479.2.a, 479.2.b, 148, 206). « *It becomes a unit gear with
  Might equal to its Energy cost* » est un `set_trait` qui pose DEUX traits : `cardTypeIds` (les types, qui REMPLACENT
  ceux de l'objet) et la Base Might, un `stat_ref` `energy_cost` du gear choisi (`EffectWrapperParser::tryParseBecomesType()`).
  Le moteur le pose sur l'OBJET (`BecameType` `#sur-lobjet`, `CardInstance` `#le-type-pose`), relu par le lecteur unique
  des types et de la Might de base (`ReadsDeclaredCharacteristics`) et par la vue de la main — l'offre du Move (144,
  152.2 : « *A Gear that is a Unit can move to a Battlefield* ») et la désignation (355.9) le voient. Le coût imprimé est
  lu à la pose (`EffectExecutor` `#un-type-pose`, `DerivedAmount::ofBoundStat(…, EnergyCost)`).
- **T2 — la durée liée au choix suivant** : la lecture (b), un invariant par source ([écart n°2](#ecarts-220)). La pose
  suivante de la même source retire la précédente (`BecameType` `#la-pose-suivante`) ; un gear redevenu non-unité à un
  Battlefield est rappelé à la Base par la 149.3 (`Cleanup` `#le-gear-qui-cesse-detre-une-unite`, le second producteur
  de cette population).
- **T2 bis — Chronobreak** (204.2, 355.5, 355.15, 355.16, 428.3, 420.3, 412.1, 448.1). La grammaire lit « *pay any amount
  of Power* » en coût additionnel obligatoire à montant choisi (`CostClauseParser`), « *Banish that many units you
  control* » en groupe à quantité `chosen_amount`, « *then for each, its owner plays that unit back to the same location
  or to their base, ignoring its cost* » en `for_each` dont le corps joue par le propriétaire vers `toZone` OU
  `alternativeToZone` (`SequenceEffectParser::tryParseBanishThatManyThenEachPlaysBack()`). Le moteur offre une forme par
  X payable (`AdditionalCost::Amount`, `play:{id}:amount.{X}`, X ≤ unités contrôlées par la 355.16 — `RiftboundPlayableCards`
  `#un-montant-choisi`), fige X sur l'item (`ChainItem::CHOSEN_AMOUNT`), le paie en `[A]` × X au Total Cost, et le
  compilateur en tire X désignations exactes (`ChosenAmountShape`, `TargetRequirement::withExactly()`) puis le jeu de
  chaque bannie par son propriétaire vers sa case d'avant ou sa Base (`RiftboundEffectCompiler` `#joues-de-retour`,
  `LimitedPlayDestination::BoundOriginOrBase`). La question de case d'une carte bannie sert désormais la carte que le rang
  joue (`RiftboundPlayCardAction::locationChoice()`).
- **T3 — la mesure** ([`#mesures`](#mesures)) et **T4 — la documentation** (ce dossier, trois ancres moteur, `plateau.md`
  `#un-montant-choisi-au-geste-de-jeu`, la ligne 1.99 de `database.md`, le [bilan du reliquat](#reliquat-220)).

Code en un commit (`371b4c1f`), documentation ensuite. Les parties scénarisées : `RadianceRemainderPosedTypeTest` (7 — les
deux impressions compilent ; le gear choisi devient unité à [3] ; un second choix rend le premier gear ; re-choisir le même
le repose ; le Move offert à l'unité-gear seule ; le rappel de la 149.3 ; la sérialisation 1.99 et la 124.1),
`RadianceRemainderChronobreakTest` (4 — X = 0 ne fait rien ; X déclaré, deux pas ; l'offre bornée par les unités et le
pool ; deux unités bannies, payées `[A][A]`, rejouées l'une à son Battlefield sur question, l'autre à la Base).

<a id="ecarts-220"></a>
### Écarts au cadrage, nommés

1. **Le type posé vit sur l'OBJET, pas dans `Boardgame::$activeEffects`** (le cadrage disait « *un effet actif qui CHANGE LE
   TYPE* ») : le seul lecteur du type, `PrintedCharacteristics::cardTypesOf()`, ne reçoit que l'instance, et une trentaine
   de sites posent la question « est-ce une unité » sans le plateau sous la main. C'est la place des tags gagnés (479.2.a,
   schéma 1.82) — même couche, même raison. La Base Might posée va avec lui (`mightOf()`), et les couches 2 à 4
   s'appliquent dessus comme sur une imprimée ; une `set_trait` de Might posée APRÈS par un autre effet l'emporte (482),
   une posée AVANT est écrasée par elle — l'ordre de la 482 n'est donc tenu que dans ce sens-là, aucun occupant.
2. **La durée est la lecture (b), un invariant par source** : aucune règle ne nomme un « *until* » lié à un choix — le
   règlement écrit « *until* » sur 27 lignes, dont aucune ne dit « *until you choose* » (le cadrage disait que le `grep`
   ne rendait que 359.3.e.16 et 425.1.a.3 : il en rend davantage, aucun ne tranche) ; la 478.4 sépare le retrait d'un
   effet de son application, la 480 et la 482 ordonnent plusieurs effets d'une couche et ne disent rien d'une fin.
   La pose suivante de la même source (et elle seule) retire la précédente ; aucune valeur de durée neuve n'entre dans un
   payload — la lecture (a) aurait écrit la même chose sous un nom de durée qu'aucun Cleanup ne relit. La source qui
   quitte le Board ne retire rien (une Legend ne le quitte pas).
3. **La question de case de `Chronobreak` va au CONTRÔLEUR de la résolution, pas au propriétaire** (412.1 fait du
   propriétaire celui qui joue, donc celui qui choisit la case, 355.2) : l'arrêt de case n'a qu'un siège, celui de l'item
   (`SuspendedResolution::$seatIndex`). Occupant : une unité que l'on contrôle sans la posséder — aucune liste de référence
   n'en produit avec `Chronobreak`.
4. **Les trois entrent « sans effet », pas « ~26 · 112 · 39 »** : la mesure ne compte « avec effet » qu'un effet de sort ou de
   mode compilé SANS choix. `Lady of Clockwork` est une déclenchée (la stance de `Mechanical Bandit` à la 219) ;
   `Chronobreak` compile sans choix à X = 0, la forme nue, dont l'effet est vide (`ChosenAmountShape`
   `#le-x-se-lit-sur-les-choix`) — RAD **25 · 113 · 39**.
5. **« *(You choose the order.)* » n'est pas écrit dans l'artefact** : le segmenteur retire la dernière parenthèse d'une ligne
   comme texte de rappel (`AbilitySegmenter` `REMINDER_PATTERN`). L'ordre est celui où le contrôleur a désigné le groupe à
   la finalisation (355.5), que le Bannissement garde et que le jeu de chaque bannie suit — par siège propriétaire d'abord
   (`PlayCard` `#chaque-carte-bannie`).
6. **Aucune ligne dans `Game/Decision/` pour X** : chaque X est une OFFRE distincte du geste (`play:{id}:amount.{X}`),
   énumérée après la forme nue (X = 0) ; une politique qui prend la première offre jouable prend la nue — l'aveu X = 0 —, et
   une politique qui note voit les X comme des offres parmi d'autres, sans lecture qui les distingue. Aucune politique ne
   choisit X pour une raison — un aveu, jamais une stratégie ; à mesurer le jour où une liste porte la carte : aucune liste
   de `Resources/Decks/*.txt` ne porte `Chronobreak` ni `Lady of Clockwork` (`grep` vide). « *you may pay [1]* » de `Lady`
   passe par le chemin connu d'une déclenchée à coût optionnel.
7. **La 149.3 s'élargit au-delà de la 719.5** : jusqu'ici la seule population rappelée était le gear que la 719.5 venait de
   détacher ; un gear non-unité NON attaché à un Battlefield l'est aussi désormais, lu par son type COURANT. Aucun autre
   producteur n'en pose un (la 149.2 n'a pas d'occupant) — la paire Lux / Garen est identique graine par graine.
8. **Les témoins changent** : `RiftboundPlayableCardsTest` (deux listes : +`rad-140-167`), `RadianceRanks111To144Test` (le
   dernier refus de ces rangs entre), `RadianceRanks145To181Test` (Lady passe de REFUSED à ENTERED, Neeko reste refusée par
   décision), `ChainYieldTest` (plus aucun `node:unresolved` de déclenchée au corpus).
9. **Deux numéros du cadrage se relisent** : « 208 » (« *you may pay X to* ») n'est pas une règle du règlement RUP5 mais la
   task-208 ; la 144 dit le Standard Move inhérent aux unités, et c'est bien elle que l'unité-gear gagne. Relus aussi :
   141.1, 148, 149.3, 152.2, 204.2, 206, 355.5, 355.10, 355.15, 355.16, 356.2.a.1, 412.1, 420.3, 428.3, 448.1, 478.4, 479.2.a,
   479.2.b, 480, 482.
10. **L'écran ne compose ni ne nomme la forme à montant** (`play:{id}:amount.{X}`, `chosenAmount`) : remontée consignée,
    `plateau.md` `#un-montant-choisi-au-geste-de-jeu`. Zéro ligne de JS.

<a id="mesures"></a>
## Mesures

<a id="releve-dentree-220"></a>
### Le relevé d'entrée (main `0f712d2f`)

Couverture 258 / 1 067 / 42 ; RAD 25 · 110 · 42 ; cinq Sets à zéro refusée ; `make ast-report` 29 diagnostics / 5
`_unparsedContext` ; `report-gaps` 39 cas. Les trois impressions avaient le refus que le tableau du fait leur donne, mot
pour mot (`unsupported_node` · `unresolved`). Aucune liste de `Resources/Decks/*.txt` ne les porte.

<a id="couverture-220"></a>
### La couverture — `riftbound:effects:coverage` et `var/set-coverage.php`

| | avant | après |
|---|---|---|
| Global (avec effet / sans effet / refusées) | 258 / 1 067 / 42 | **258 / 1 070 / 39** |
| RAD | 25 · 110 · 42 | **25 · 113 · 39** |
| OGN · OGS · SFD · UNL · VEN | 0 refusée | **0 refusée** (inchangés : 84·269, 9·15, 45·243, 54·234, 41·196) |

| Carte | avant | après |
|---|---|---|
| `Lady of Clockwork` rad-145-167, rad-171-167 | refusées — `unsupported_node` · `unresolved` | sans effet ([écart n°4](#ecarts-220)) |
| `Chronobreak` rad-140-167 | refusée — `unsupported_node` · `unresolved` | sans effet (X = 0 sans choix, [écart n°4](#ecarts-220)) |
| `Neeko, Blending In` rad-167-167 | refusée — `unsupported_ability` · `static:condition:unresolved` | **inchangée, par décision** ([task-221](task-221-neeko-blending-in-trois-legendes-declarees-a-la-construction.md)) |

Les refus par motif, après : `unparsed_context` 1, `unsupported_ability` 7, `unsupported_keyword` 22, `unsupported_node` 7
(`create_token:destination:battlefield:non_unit` ×6, `choice:mode:0:targeting_effect:move:filter:hasKeywordIds` ×1 — les
trois `unresolved` sont sortis), `unsupported_trigger` 2. Rien d'autre ne bouge.

<a id="ast-220"></a>
### La grammaire — `make ast-report` et le diff de corpus

`report-unresolved` **29 → 26** diagnostics, `report-unparsed` **5 → 4** nœuds, `report-gaps` **39 → 35** cas. Le diff de
corpus (identifiants de liaison canonisés, schéma ignoré) est **trois artefacts**, exactement les visés (rad-140, rad-145,
rad-171). Les liaisons de `Chronobreak` sont des littéraux fixes (`banished_that_many_1`, `each_item`), jamais le compteur
partagé.

<a id="cpu-220"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |

**L'écart est nul** : la sortie entière est identique ligne à ligne hors durée — taps, choix de cible, choix 423.1.a et
résolutions (5 441 / 506 / 0 / 1 037), table des effets résolus. **0 gel sur 60 parties** (« Terminées 30/30 », « sans
gagnant : 0 »). Durée 407,6 s → 401,5 s (l'« après » tournait en même temps que `make test`) — une mesure de durée, pas de
comportement. L'élargissement de la 149.3 ([écart n°7](#ecarts-220)) ne déplace donc aucune graine.
`riftbound:playbook:derive` : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne, 0 refusé.

<a id="gardes-220"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 455 tests, OK** (67 883 assertions) après la mise à jour des quatre témoins ([écart n°8](#ecarts-220)) ; 3 notices PHPUnit, les mêmes qu'à la base — +11 tests |
| `make stan` / `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 455 = somme des suites) |
| `make db-e2e` | vert (`js-e2e` laissé au merge) |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` | verts |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |

<a id="reliquat-220"></a>
## Le bilan du reliquat — 218 → 220

Le reliquat de RAD comptait **11 noms, 15 impressions** au cadrage de la 218. Trois tasks l'ont vidé de tout ce qui se lit
au vocabulaire connu :

| Task | Ce qui est entré | Impressions |
|---|---|---|
| [218](task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md#ecarts-218) | `Last Caress`, `Boy Who Shattered Time` ×2, `Transpositionist`, `Zero Point Inflection` | 5 |
| [219](task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md#ecarts-219) | `Orianna, Mechanical Marvel` ×2, `Starry-Eyed Songstress` ×2, `Blade of the Exile`, `Mechanical Bandit` | 6 |
| 220 | `Lady of Clockwork` ×2, `Chronobreak` | 3 |

**Ce qui reste — 1 nom, 1 impression, par décision** :

| Carte | Refus | Coût (où il est écrit) | Task |
|---|---|---|---|
| `Neeko, Blending In` rad-167 | `static:condition:unresolved` | trois légendes déclarées à la construction — le format de liste ([214, écart n°5](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214)) | **221**, cadrée et non planifiée — décision Raulnet du 2026-10-10 |

Les **38 autres refus** de RAD sont les **30 noms à mot-clef neuf** de la 217 (`[Deploy]`, `[Disarm]`, `[Show Off]`,
`Bomb`) ; RAD n'a plus d'autre refusée au vocabulaire connu que `Neeko`.

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md` — `#un-type-pose`.
- `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md` — `#un-montant-choisi`.
- `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md` — `#joues-de-retour`.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#un-montant-choisi-au-geste-de-jeu` (la forme à montant, remontée d'écran).
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.99** de la table des versions.
