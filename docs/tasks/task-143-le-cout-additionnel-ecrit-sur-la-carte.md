# Task 143 — le COÛT ADDITIONNEL écrit sur la CARTE (356.2.a, 356.2.b, 356.4.f.1, 357.2) : « *As you play me, you may discard 1 as an additional cost. If you do, …* » — sept textes OGN, et la famille entière du corpus qui vient avec

> **⚖️ CONFIRMÉS d'avance par Raulnet le 2026-09-22 (« a partout », options A)** — la task s'enchaîne au merge de la précédente sans resolliciter.

**Cadrée le 2026-09-22, plan 23 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Deuxième tranche de la pile**
([ADR 0074](../adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md)) : `Brazen Buccaneer`
(`ogn-002`) est la cinquième carte de la pile, et sa RÈGLE est celle de trente-cinq cartes du corpus
— la famille vient avec elle (ADR 0074 §3). Zéro JS/CSS. **Aucun schéma annoncé** : la déclaration
d'un coût additionnel vit déjà dans `ChainItem::$choices` (task-82, opaque), le paiement non
standard a son arrêt (`SuspensionStage::ActivationCost`, 1.44) et ses composantes (`ActivationCosts`,
102/114), et « *if you paid* » est une lecture de ce choix.

## Le fait — RELEVÉ par `var/set-coverage.php` (main `0d3fdd32`, 2026-09-22)

Le motif `unsupported_ability/additional_cost:*` (plus deux voisins qui lisent la même chose) :
**7 textes OGN, 36 cartes au corpus** (OGN 8, SFD 8, UNL 12, VEN 8 en comptant les réimpressions).
C'est le plus gros ricochet de tout OGN, et c'est UNE règle.

| Rang OGN | Carte | Le coût | Ce qui en dépend | Refus |
|---|---|---|---|---|
| 5 | `Brazen Buccaneer` (ogn-002, unit 6) | *you may discard 1* | *reduce my cost by [2]* | `additional_cost:optional:discard:cost_modifier` |
| — | `Clockwork Keeper` (ogn-044, unit 2) | *you may pay [Calm]* | *If you do, draw 1* (l'exemple de la 356.4.f.1) | `…:optional:resource:action` |
| — | `Meditation` (ogn-048, spell 2, `[Reaction]`) | *you may exhaust a friendly unit* | *If you do, draw 2. Otherwise, draw 1* | `…:optional:exhaust` |
| — | `Wallop` (ogn-146), `Call to Glory` (ogn-207) | *you may spend a buff* | *ignore this spell's cost* | `…:optional:spend_buff:waive_own_cost` |
| — | `Kraken Hunter` (ogn-150, unit 3[2]) | *spend any number of buffs* | *Reduce my cost by [Body] for each* | `…:optional:spend_buff:cost_modifier` |
| — | `Commander Ledros` (ogn-231, unit 6[4]) | *kill any number of friendly units* | *Reduce my cost by [Order] for each* | `…:optional:kill:cost_modifier` |
| — | `Cruel Patron` (ogn-208, unit 4) | **mandatory** — *kill a friendly unit* | rien | `…:mandatory:kill` |

**Les compagnes des autres Sets, par forme** (toutes dans la même task, code générique) :

| Forme | Cartes |
|---|---|
| ressource optionnelle + « *if you paid* » sur la déclenchée de pose | `Akshan, Mischievous`, `Blast Corps Cadet`, `Frostcoat Cub`, `Sea Monkey` (SFD) ; `Nami, Headstrong`, `Pyke, Dockside Butcher` ×2 (UNL) ; `Gust Monk`, `Masa, Crashing Thunder`, `Rampage` (VEN) |
| exhaust optionnel | `Bard, Mercurial` ×3 (SFD — exhauste sa LEGEND) |
| défausse optionnelle | `Ruthless Strike`, `Zed, From the Shadows` ×3 (VEN) |
| kill optionnel | `Zaun Punk` (SFD), `Atakhan` (UNL, `kill:cost_modifier` avec un montant DÉRIVÉ de la tuée — 359.3.e.13) |
| XP optionnel | `Conscription`, `Safety Inspector`, `Poppy` ×2 (UNL) |
| kill obligatoire | `Sacrifice`, `Heedless Resurrection`, `Stalking Wolf` (UNL) |
| une remise sur les coûts additionnels optionnels | `Ezreal, Prodigy` ×3 (SFD/VEN — `static:cost_modifier:appliesTo:optional_additional_costs_paid`, le lecteur d'à côté) |

**Restent NOMMÉES hors de la task**, chacune par son refus : `Dragon Roost` (`applies_to_other`, un
coût additionnel qu'un LIEU offre à tout joueur — 356.2.b.1 « *on the card being played or another
card* », un second site), `Curtain Call` (`repeat:instances`, 820.3), `Square Up`
(`repeat:discard`, un `[Repeat]` payé d'une défausse — à rejoindre quand le paiement non standard
sera écrit, à trancher en T3), `Atakhan` si son montant dérivé ne tombe pas de lui-même.

## La règle, en quatre pas du Process of Play

```
355.1.a.   This includes the choice of whether or not to pay an Optional Additional Cost.   (step 2)
356.2.a.1. Some Additional Costs specified by Passive Abilities on the card being played … are
           Mandatory, and must be paid …                                                   (step 3)
356.2.b.1. Some Optional Costs … are Non-Mandatory, and must be paid only if the player made the
           choice to pay them in step 2. They use the phrase "as an additional cost" …
356.4.f.   Discounts can reduce additional costs, including to 0.
356.4.f.1. An optional additional cost was "paid" if the player made the decision to pay it. It
           doesn't matter how much the player actually paid. Example: Clockwork Keeper …
357.2.     In addition, pay any non-standard Cost summed in step 3 in any order. Example: "As an
           additional cost to play me, kill a friendly unit and discard a unit." …            (step 4)
357.2.a.   Costs that are replaced … are still considered paid. Example: Cruel Patron + Zhonya's …
```

**Ce que le moteur sait déjà faire, et qui est exactement ces quatre pas pour DEUX mots-clefs** :
`[Accelerate]` (805) et `[Repeat]` (820) sont des coûts additionnels optionnels **dont le montant
est écrit par la règle** (`AdditionalCost` `#le-montant-vient-de-la-regle`), déclarés à l'annonce
par une SECONDE entrée d'offre (`play:{instance}[:{location}]:{coût}`, `RiftboundTurnActions`
`#une-action-par-forme`, offerte SEULEMENT si le pool couvre le total), portés par
`ChainItem::$choices`, et lus par le compilateur (`steps ++ steps` pour Repeat). **Ce que la
carte ajoute est que le COÛT est écrit par elle** — et il est non standard : une défausse, un
exhaust, un kill, un buff dépensé, de l'XP, ou une ressource — c'est-à-dire **exactement les
composantes d'`ActivationCosts`** (`resources`, `nonStandard[]`, `xp`, `recycle`, `discard`,
102/114), avec leur arrêt de paiement (1.44) et leur `paidWith` servi.

## Ce qui s'écrit

1. **`AdditionalCost` gagne une forme ÉCRITE PAR LA CARTE** — pas un `case` par verbe (ce serait
   `#le-montant-vient-de-la-regle` retourné) mais une clef de déclaration `card` dont le contenu est
   un `ActivationCosts` compilé depuis le nœud (`AdditionalCostShape`, à côté de
   `ActivationCostShape`). L'offre sert `gestures.additionalCost` par **présence**, comme
   `accelerate`/`repeat`, et l'identifiant est `play:{instance}[:{location}]:additional` — un seul
   coût écrit par carte au corpus (mesuré, à tenir par un refus `additional_cost:several`).
   `Kraken Hunter` et `Ledros` (« *any number* ») déclarent un NOMBRE : `play:…:additional:{n}`,
   borné par ce que le plateau permet (les buffs / les unités amies), la forme du `xp:{n}`.
2. **Le paiement passe par la 357.2 déjà écrite** : un item Pending dont le coût additionnel porte
   une composante qui DÉSIGNE (exhaust d'une unité, kill, discard, spend_buff) ouvre
   `SuspensionStage::ActivationCost` — le neuvième arrêt, réemployé pour une CARTE et non une
   capacité, ce que l'ADR 0061 n'excluait pas (« *un item Pending* »). `RiftboundPaymentAction::
   completeActivationCost()` referme et finalise si le pool couvre. Le `paidWith` servi est le même.
3. **La conséquence est une LECTURE de la déclaration**, trois formes :
   - une **remise** (356.4) : `CostModifier` conditionné par « *le coût additionnel est déclaré* »
     (`Brazen`, `Poppy`), ou proportionnel au nombre déclaré (`Kraken Hunter`, `Ledros` — un
     `countedBy` qui compte la DÉCLARATION et non le plateau), entré au site unique
     `CostResolver::totalFor()` (356.2 puis 356.4, dans l'ordre) ;
   - **« *ignore this spell's cost* »** (`Wallop`, `Call to Glory`) : la 356.1.b lue par
     `LimitedPlay::$ignoresCost` (88) — la composante de base à zéro EN TÊTE de la chaîne, le
     surcoût restant dû (356.1.b.3) ;
   - une **branche d'effet** (`Clockwork Keeper`, `Meditation`, les « *if you paid* » de la
     déclenchée de pose) : un `EffectStep` gardé par la déclaration — la forme du `CostGatedInstruction`
     (83) dont la porte est déjà répondue, ou un `conditional` dont le prédicat lit
     `ChainItem::$choices`. **Sur une déclenchée de pose** (« *When you play me, if you paid* »),
     le fait `card_played` doit dire que le coût a été déclaré : `EventFacts` gagne
     `additional_cost_paid` (355.14.i, un fait mesuré — la stance de `energy_spent`, 1.42) — **⚠️
     une clef de plus au vocabulaire fermé de la 1.42 est une montée de schéma** (ADR 0059) :
     voir ⚖️ n°2.
4. **`Ezreal, Prodigy`** : une remise dont `appliesTo` est le coût additionnel optionnel déclaré —
   `CostModifierShape:256-262` refuse le scope ; il entre comme un modificateur de la composante
   additionnelle au même site (356.4.f, « *including to 0* »).
5. **Le coût OBLIGATOIRE** (356.2.a, `Cruel Patron`, `Sacrifice`, `Heedless Resurrection`,
   `Stalking Wolf`) : pas de déclaration, le coût est dans le total dès l'offre, et une carte dont
   la composante n'est pas payable **n'est pas offerte** (416.3 lue pour une carte, la stance de la
   402.3 — `UnplayableReason::not_payable`, couche `not_payable`). `Heedless Resurrection` lit en plus
   la tuée (« *no more than the killed unit* », 359.3.e.13) — entre si la table de la 355.15 porte la
   désignation du coût (elle le fait pour le `kill` d'un `cost_gated`, 117), sinon nommée.

## ⚖️ à trancher

**⚖️ n°1 — un seul identifiant d'offre, `play:…:additional[:{n}]`.**
- **Option A (recommandée)** : une clef de déclaration `additional` avec un nombre optionnel, le
  contenu (quelle composante) étant lu sur la carte à la compilation — le navigateur compose ce
  qu'il dessine, et le menu porte déjà un suffixe par coût (`plateau.md`, la remontée
  `#deux-formes-un-menu` reste ouverte et gagne un occupant de plus, à consigner).
- Option B : un `case` d'`AdditionalCost` par verbe (`discard`, `exhaust`, `kill`, …). Refusé :
  la clef dirait ce que la carte dit déjà, et deux cartes à deux verbes demanderaient deux clefs
  pour un seul choix (355.1.a en parle au singulier par carte).

**⚖️ n°2 — « *When you play me, if you paid the additional cost* » : un fait ou une lecture ?**
- **Option A (recommandée)** : la déclenchée de pose lit l'item qui l'a posée — `PendingTrigger`
  porte `eventInstanceId` (1.52) et l'instance est celle que la carte vient de devenir ; la
  déclaration vit dans `ChainItem::$choices`, or l'item a QUITTÉ la Chain quand la déclenchée
  résout (337.2). Donc **un fait** : `EventFacts` gagne `additional_cost_paid` (booléen, posé
  seulement quand un coût additionnel optionnel existe sur la carte — ABSENT sinon, la stance de la
  1.42), crié par `card_played` à la pose. **Schéma 1.53, ADR à écrire** (une clef de plus au
  vocabulaire fermé, relecture qui lève — ADR 0059 mot pour mot).
- Option B : recopier la déclaration sur la `CardInstance`. Refusé : un état d'entrée qui ne sert
  qu'à une déclenchée, et qui survivrait au tour.

**⚖️ n°3 — `Square Up` (`[Repeat] — Discard 1`).** Une fois le paiement non standard écrit pour un
coût de carte, un `[Repeat]` payé d'une défausse est la même composante sur un autre coût.
- **Option A (recommandée)** : entre en T3 si la composante `discard` du `[Repeat]` se lit par le
  même `AdditionalCostShape` ; sinon reste sous `additional_cost:repeat:discard`, nommé.

## Ce qui existe, `fichier:ligne`

- `Game/Play/AdditionalCost.php:120-163` (`Accelerate`, `Repeat`, `#le-montant-vient-de-la-regle`,
  `#repeat`) ; `Service/GameSetup/RiftboundTurnActions` `#une-action-par-forme` (la seconde
  entrée d'offre, offerte si le pool couvre) ; `RiftboundSeatGestures` (`accelerate`, `repeat` par
  présence) ; `ChainItem::$choices` (opaque, 82) ;
- `Game/Play/ActivationCosts.php:121-133` (`resources`, `nonStandard`, `xp`, `recycle`, `discard`),
  `ActivationCost.php` (exhaust, kill, spend_buff, disempower — 102), `ActivationDiscard.php` (114),
  `ActivationCostComponent` (`componentDueAt()`, `.agent/moteur.md#deux-couts-qui-demandent`) ;
  `Game/Play/SuspensionStage.php` (`ActivationCost`, 1.44) ;
  `Service/GameSetup/RiftboundPaymentAction` (`completeActivationCost()`) ;
  `Game/Play/PlayCard.php` (`discardForCost()`, `recycleForCost()`, `assertXpPayable()`) ;
- `Game/Play/CostResolver.php` (`totalFor()`, l'ordre 356.2 → 356.3 → 356.4 → 356.6 ;
  `#le-total-cost`) ; `Game/Play/CostModifier.php`, `Service/GameSetup/CostModifierShape.php:256-262`
  (`appliesTo`, le refus `optional_additional_costs_paid`), `:445` (`countedBy`) ;
  `Game/Play/LimitedPlay.php` (`$ignoresCost`, 356.1.b) ;
- `Game/Effect/CostGatedInstruction.php` (83, 117 — la porte répondue), `EffectStep::$optional` ;
  `Game/Trigger/EventFacts.php` (1.42, le vocabulaire fermé — ⚖️ n°2), `EmittedEvent::$facts` ;
- `Service/GameSetup/RiftboundPlayableCards.php` (`costOf()`, `pending()` — la reprise depuis la
  CARTE, `#le-perimetre`), `UnplayableReason` / `UnplayableLayer` (`not_payable`).

## Tranches

- **T1 — la déclaration et le total** : `AdditionalCostShape`, la clef `additional[:{n}]`, la remise
  conditionnée / proportionnelle, « *ignore this spell's cost* », le coût obligatoire dans l'offre.
  Brazen Buccaneer, Kraken Hunter, Ledros, Wallop, Call to Glory, Cruel Patron, Poppy, Sacrifice
  entrent (les coûts en ressources et XP, payés au pool ; le kill/spend_buff désignent — T2).
- **T2 — le paiement qui DÉSIGNE** : l'arrêt `ActivationCost` ouvert sur un item de CARTE, les
  quatre composantes (exhaust, kill, discard, spend_buff), `paidWith` servi, `completeActivationCost()`
  réemployé. Meditation, Bard, Ruthless Strike, Zed, Zaun Punk, Heedless Resurrection, Stalking Wolf.
- **T3 — « *if you paid* »** : la branche d'effet (Clockwork Keeper, Meditation), le fait
  `additional_cost_paid` sur `card_played` (⚖️ n°2, schéma 1.53 + ADR), Ezreal, et Square Up
  (⚖️ n°3). Les neuf déclenchées de pose entrent.
- **T4 — la mesure** : couverture globale ET **par Set** (ADR 0074 §4), les deux paires CPU
  (Lux/Garen **11-19 / 18 369** ; `Jinx Champion Deck Origin` / `Viktor Champion Deck` — Brazen
  Buccaneer et Cruel Patron), **une politique CPU ne déclare JAMAIS** (ADR 0065 — `first_play_*`
  prend la forme nue, comme pour `[Repeat]`, et la mesure publie combien de `additional` ont été
  OFFERTS), `make db-e2e`, `make js-e2e`, la somme close des 36.

## Sortie attendue

514 → ~480 refusées ; OGN 142 → ~134 (les 8 réimpressions comprises). Publié : le tableau par Set,
le compte d'offres `additional` jamais déclarées, et les écarts nommés (Dragon Roost, Curtain Call,
Atakhan si son montant reste dehors, la remontée de menu de la remontée `#deux-formes-un-menu` de la task-42 consignée dans `.agent/plateau.md`).
