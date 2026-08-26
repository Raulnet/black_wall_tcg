# Task 42 — les coûts additionnels de la 356.2 : Accelerate (805), Deflect (809), et les passives « *as an additional cost* »

**Cadrée le 2026-08-26, troisième task du troisième plan.** Moteur, **trois tranches**, zéro schéma
attendu (un choix fait à l'annonce se porte par l'action qui annonce), zéro CSS, un peu de JS
possible à la tranche 1 (une entrée de menu), et l'attente `pay` qui apprend à dire un surcoût.

## Le fait

```
356.2.     Apply additional costs in any order.
356.2.a.1. Mandatory Additional Costs … use the phrase "as an additional cost" and don't include
           the word "may."
356.2.a.2. The cost imposed by the Deflect keyword is a Mandatory Additional Cost.
356.2.b.1. Optional Additional Costs … must be paid only if the player made the choice to pay
           them in step 2. … declares their intention to pay the additional cost in step 2, applies
           that additional cost in rule 356.2, … and discards a card to pay that additional cost in
           rule 357.2.
356.4.f.1. An optional additional cost was "paid" if the player made the decision to pay it.
805.1.a.   Accelerate is functionally short for "As you play me, you may pay [1][C] as an
           additional cost. If you do, I enter ready."  (805.2 : an Optional Additional Cost.)
809.1.c.   Deflect: "Spells and abilities an opponent controls that target [me] cost an amount of
           Power equal to [Deflect Value] more to play as an additional cost for each time they
           choose [me]."  (809.1.c.1 : any Domain. 809.2 : values are summed.)
```

**La task-16 a placé l'étape 2 (355, la cible) AVANT l'étape 4 (357, le paiement) précisément
pour la 356.2.a.2** — « *le surcoût de `[Deflect]` dépend de la cible qu'on vient de choisir : payer
d'abord l'aurait rendu inexprimable pour toujours* ». Le jour est venu. Et `PlayCard` a déjà les
quatre étapes dans l'ordre (354-359) : ce que cette task ajoute est **ce qui se passe entre la 355
et la 357**, c'est-à-dire la 356 elle-même, qui aujourd'hui recopie le coût imprimé.

## Mesure d'entrée (2026-08-26, `main`)

- `unsupported_keyword: accelerate` **39**, `deflect` **37** (41 capacités `[Deflect]` au corpus,
  4 refusées ailleurs d'abord) ; `unsupported_ability: additional_cost` **53** (47 capacités
  `additional_cost` au corpus, plus des `cost_gated` de tête refusés sous ce nom — l'agent recoupe).
- Les 47 passives `additional_cost` : **15 sont le mot-clef `[Repeat]`** (`keywordId: repeat`, un
  surcoût en Energy pour rejouer l'effet — l'agent lit sa règle 8xx et le compte à part),
  6 en ressource (Energy ou Power d'un domaine), 3 `discard`, 2 `exhaust` d'un Legend, 4 avec une
  **conséquence** `cost_modifier` (« *I cost 3 less* » — la 356.4), le reste à nommer. **Toutes
  sont `optional: true`** sauf ce que l'agent trouvera de mandatory (356.2.a.1 : « *kill a friendly
  unit as an additional cost to play me* », `Atakhan` — un coût qui **cible**, 357.2).
- `Kai'Sa, Survivor` (task-40) et `Red Brambleback` portent `[Accelerate]` : deux cartes qui
  entreront dans la couverture **par les deux tasks** — à mesurer dans l'ordre.

## Références

- `Game/Play/PlayCard.php` (`begin()` 354-355, la 356 à écrire, `pay()` 357, `#pool-et-pas-le-nombre`
  de la 5.1.3), `Game/Play/PlayLocation` (le précédent d'un choix porté par l'action :
  `play:{instance}:{location}`), `RiftboundPlayableCard` (`#locations`, `forReactionWindow()`
  `#ambush`), `RiftboundPlayableCards::kindOf()`, `PaymentSolver`, `CardCost::isRepresentable()`
  (les 41 bi-domaines, `#pourquoi-pas-jouable`), `RiftboundSeatGestures` (une entrée de menu par
  destination — le modèle pour une entrée « avec Accelerate »), l'attente `pay` et son `detail`
  `{energy, power, paidWith}` (`.agent/routing.md`, task-29 tranche 2), `RiftboundTargetView` /
  `RiftboundTargetChoice` (le surcoût de Deflect se calcule là où la cible est connue),
  `Game/Layers/MightKeyword.php` `#tank` (le motif qui refuse un faux frère par son nom), la task-28
  (`AmbushPermission` : une permission lue au couple carte + Location — Deflect se lit au couple
  sort + cible).
- 805, 809, 356, 357.2, 363 (Passive Abilities), 359.2.d (entrer prêt / épuisé — Accelerate
  modifie **comment** la carte entre).

## Spécification — trois tranches

### Tranche 1 — Accelerate (805), l'optionnel qui change l'entrée

1. **Le choix se fait à l'annonce (356.2.b.1 : « *in step 2* ») et se porte par l'action** :
   `play:{instance}:{location}:accelerate` (⚖️ n°1). L'offre énumère les deux formes quand le pool
   **peut** couvrir le surcoût (`PaymentSolver` sur le coût total, 805.1.a.1 : le Power du domaine
   de l'unité, 805.1.a.2 : universel si sans domaine — le Power universel n'a aucun producteur,
   donc une unité sans domaine à `[Accelerate]` reste **sans** la seconde forme, nommé).
2. **La 356 existe enfin dans `PlayCard`** : le Total Cost = imprimé + additionnels **déclarés**,
   calculé une fois, lu par la 357 et servi par l'attente `pay` (`energy`/`power` montent d'autant,
   forme inchangée). Le CPU : `first_play_then_first_move` prend la **première** forme offerte
   (sans Accelerate — l'ordre de l'offre est l'aveu), `best_score` note les deux comme deux
   candidates (`energy_cost` lit le total).
3. **359.2.d : « *If you do, I enter ready* »** — l'unité entre prête au lieu d'épuisée, ce que
   `PlayCard::complete()` sait déjà faire pour un Gear (task-38, `isNonUnitGear` en argument) : même
   mécanique, second producteur.
4. **Le compilateur cesse de refuser `accelerate`** (un mot-clef purement de coût : 805.3 « *has no
   function while on the board* »), les 39 cartes re-classées et nommées — attendu : une poignée
   entre, le reste plus profond.
5. Le menu contextuel gagne une entrée par forme (le précédent de la destination) — l'agent dit
   si c'est zéro JS (`gestures` sert `destination` ; il servira un `accelerate: true`).

### Tranche 2 — Deflect (809, 356.2.a.2), l'obligatoire qui dépend de la cible

1. **Le surcoût se calcule à la 355.8**, quand la cible est connue : Deflect Value de la cible ×
   nombre de fois choisie (809.1.c, « *for each time they choose* »), sommé si accordé plusieurs
   fois (809.2), en Power de **n'importe quel** domaine (809.1.c.1 — le premier coût de ce moteur
   payable par tout Power : `PaymentSolver` doit savoir dire « un Power, quel qu'il soit »).
   Seulement pour un **adversaire** de la source (809.1.c) : viser sa propre unité Deflect est gratuit.
2. **L'attente `pay` sert le surcoût** dans `power` (forme inchangée ; l'agent dit si un domaine
   `any` demande une clef — c'est une forme que le `{energy, power}` n'a pas encore).
3. **L'offre** : un sort à cible reste offert si **au moins une** cible est payable (355.8 + 356) ;
   les candidates trop chères ne sont pas offertes à la 355.8 (⚖️ n°2) — c'est le seul endroit où
   « injouable » dépend de la cible ET du pool.
4. **Le CPU** : `first_legal_target` prend la tête de la liste **payable** ; `most_runes_ready` paie
   le surcoût ; `best_score` voit `energy_cost` monter — l'agent mesure ce que ça change sur une
   paire où un deck porte du Deflect (`Volibear, Furious` — `Vi Champion Deck` ?).
5. **Le compilateur cesse de refuser `deflect`** (809.3 : une caractéristique lue, comme Assault),
   37 cartes re-classées et nommées.

### Tranche 3 — les passives « *as an additional cost* » (356.2.a.1, 356.2.b.1, 363)

1. **Optionnelles à ressource** (6) et **`[Repeat]`** (15, si sa règle en fait un optionnel de la
   même forme) par le mécanisme de la tranche 1 : une forme de plus dans l'action, un surcoût dans
   le total, une **conséquence** exécutée à la résolution si payé (356.4.f.1 — « payé » = décidé).
2. **Optionnelles à `discard`** (3, 357.2) : le coût non standard de la task-29 tranche 2, posé
   sur une **carte** jouée et non une capacité — l'agent vérifie que `paidWith` sait le dire.
3. **Obligatoires** (356.2.a.1) : `Atakhan` « *kill a friendly unit* » cible (355.5 → la 355.8
   sur un coût, donc `awaiting.kind: target` **avant** `pay`) — la forme est celle de la task-40
   tranche 3 ; l'agent mesure combien sont obligatoires et lesquelles ciblent.
4. **Les conséquences `cost_modifier`** (356.4, 4 cartes) : une remise sur le coût de la carte
   elle-même — écrite si la forme est `own_play_cost` à montant constant, refusée par son nom sinon.

## Décisions ⚖️ — TRANCHÉS

**TRANCHÉS le 2026-08-26 (Raulnet) : n°1 = A (l'action porte le choix — `play:{instance}:{location}:accelerate`, le glissé pose sans, le menu offre les deux), n°2 = A (une cible trop chère n'est pas offerte).**

Le texte des options est gardé pour ce qu'il a coûté de les écarter.

**⚖️ n°1 — comment un humain déclare un coût optionnel (356.2.b.1, « *in step 2* »).**
**A (recommandée)** — l'action le porte : `play:{instance}:{location}:accelerate`, la stance de
`PlayLocation` (« *un choix fait à l'annonce se porte par l'action qui annonce* ») ; le glissé pose
sans, le menu offre les deux ; aucune attente de plus, `gestures` sert les deux formes. **B** — une
attente `choice` posée après l'annonce : une question de plus pour un choix que la règle situe à
l'annonce, et le glissé devrait y répondre. **C** — toujours payer si on peut : un choix pré-fait par
le serveur, ce que le ⚖️ de la 5.1 refuse.

**⚖️ n°2 — une cible trop chère (Deflect).** **A (recommandée)** — elle **n'est pas offerte**
comme candidate à la 355.8 (l'offre est vraie : `#lannulation-suit-la-ressource`), et un sort dont
aucune cible n'est payable est injouable sous `not_payable`. **B** — offerte, et le paiement échoue
ensuite : un `422` là où l'offre aurait dû se taire, et un humain qui reprend (444.2.a) une carte
qu'on lui a laissé poser.

## Mesure de fin

`unsupported_keyword` 163 → **~87** (`accelerate` et `deflect` à zéro), `additional_cost` 53 → N
(les obligatoires à cible et les conséquences hors forme nommées) ; les colonnes de
`effects:coverage` par tranche avec les entrantes nommées ; les deux listes de corpus de
`RiftboundPlayableCardsTest` (elles bougent : un `[Accelerate]` à Power Fury ne se paie pas avec
des runes Mind — nommé) ; `make test` +N, stan, cs, suites ; Lux/Garen à chaque tranche (les deux
decks portent-ils du Deflect ? l'agent mesure — si oui, **l'issue peut bouger** et c'est le
résultat) ; `db-e2e` : `cible-attendue` peut changer de candidates ; `js-e2e` ; un parcours
Playwright pour l'entrée de menu « avec Accelerate » si un plateau le permet.

## Hors périmètre — nommé

Le Power universel comme **source** (163.2.b, aucun producteur — Deflect n'a besoin que du côté
**dépense**) ; les 356.3 (cost increases) et 356.5 hors Deflect ; les remises d'un **autre** objet
(356.4.a, `Eager Apprentice` — une capacité `static`, task-43) ; les 41 bi-domaines de
`CardCost::isRepresentable()` (une lecture du coût imprimé, pas ce chantier) ; `[Repeat]` si sa
règle en fait autre chose qu'un coût optionnel (à mesurer avant la tranche 3).
