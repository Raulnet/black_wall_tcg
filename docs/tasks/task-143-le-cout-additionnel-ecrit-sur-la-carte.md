# Task 143 — le COÛT ADDITIONNEL écrit sur la CARTE (356.2.a, 356.2.b, 356.4.f.1, 357.2) : « *As you play me, you may discard 1 as an additional cost. If you do, …* » — sept textes OGN, et la famille entière du corpus qui vient avec

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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
  `ActivationCostComponent` (`componentDueAt()`, `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#deux-couts-qui-demandent`) ;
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

## Mesures

<a id="mesures"></a>

**Livrée le 2026-09-22**, en quatre tranches, sur la branche `worktree-agent-task-143` (base
`d43cff51`, c'est-à-dire la task-142 mergée). Les trois ⚖️ sont tranchés en **option A**, comme
Raulnet l'avait confirmé d'avance.

<a id="couverture-143"></a>
### La couverture — `make effects-coverage`, avant et après

```bash
make effects-coverage
```

| | avant (`d43cff51`) | après | écart |
|---|---|---|---|
| jouables avec effet | 111 | **112** | **+1** |
| exécutables sans effet | 564 | **570** | **+6** |
| **refusées** | **505** | **498** | **−7** |
| déclencheurs neutralisés | 4 | 4 | 0 |

<a id="couverture-par-set-143"></a>
### La couverture PAR SET (ADR 0074 §4)

```bash
docker compose exec -T -e APP_ENV=test php php var/set-coverage.php   # écrit var/set-coverage.json
```

| Set | Cartes | Jouables | Exécutables | Refusées avant | **Refusées après** |
|---|---|---|---|---|---|
| **OGS Proving Grounds** | 24 | 9 | 15 | 0 | **0** |
| OGN Origins | 353 | 42 | 173 → **174** | 138 | **137** |
| SFD Spiritforged | 287 | 22 | 148 → **149** | 117 | **116** |
| UNL Unleashed | 288 | 20 → **21** | 131 → **135** | 136 | **132** |
| VEN Vendetta | 228 | 17 → **18** | 97 | 114 | **113** |

**OGS reste à ZÉRO** — la task-142 l'y avait mise et aucune de ses 24 cartes n'écrit de coût
additionnel. **UNL porte les deux tiers du gain** (−4 sur −7), ce qui est la mesure et non une
supposition : c'est le Set où le corpus écrit le plus de coûts additionnels **payables au pool**
(XP, ressource), les autres écrivant surtout des coûts qui **DÉSIGNENT**.

<a id="somme-close-143"></a>
### La somme close — QUARANTE ET UNE impressions mesurées, SEPT entrantes

**⚠️ C'EST LE RÉSULTAT DE LA TASK, ET IL EST PUBLIÉ TEL QUEL.** La « Sortie attendue » ci-dessus
écrivait « *514 → ~480 refusées* » ; la mesure rend **505 → 498**. L'écart n'est pas un manque de
tranches : il est **structurel**, et `#ecart-au-cadrage-143` le nomme.

**Quarante et une impressions sont mesurées** : les **36** cartes que le cadrage compte, ses
**3** `Ezreal, Prodigy` (« *le lecteur d'à côté* ») et les **2** qu'il nommait déjà hors task et que
la mesure retrouve au même endroit. Elles se répartissent en **7 entrantes**, **22 encore sous un
refus de cette famille** et **12 descendues d'une couche** — et `7 + 22 + 12 = 41`.

**Les SEPT entrantes** :

| Carte | Set | La forme du coût, telle que le cadrage la range |
|---|---|---|
| `Brazen Buccaneer` (ogn-002-298) | OGN | *you may discard 1* → *reduce my cost by [2]* — refusée sous `unsupported_ability: additional_cost:optional:discard:cost_modifier`, le seul identifiant que le cadrage cite mot pour mot |
| `Sea Monkey` (sfd-098-221) | SFD | ressource optionnelle + « *if you paid* » sur la déclenchée de pose |
| `Pyke, Dockside Butcher` (unl-028-219) | UNL | ressource optionnelle + « *if you paid* » |
| `Pyke, Dockside Butcher` (unl-028a-219) | UNL | idem (réimpression) |
| `Poppy, Defender of the Meek` (unl-178-219) | UNL | *You may spend 3 XP as an additional cost to play me. If you do, I cost [3] less* |
| `Poppy, Defender of the Meek` (unl-178a-219) | UNL | idem (réimpression) |
| `Ruthless Strike` (ven-008-166) | VEN | défausse optionnelle |

**Les refus d'AVANT ne sont cités que là où le cadrage les écrit** : la couverture ne garde pas
l'historique d'une carte entrée, et les recopier de mémoire serait un fait que personne n'a mesuré.
Ce qui est mesuré des six autres est leur **forme**, que le cadrage range, et leur **entrée**.

**Les VINGT-DEUX qui restent sous un refus de cette famille, chacune sous son nom** — et le nom dit le chantier :

| Refus courant | Cartes |
|---|---|
| `additional_cost:optional:exhaust` | `Bard, Mercurial` ×3 (SFD), `Meditation` (OGN) |
| `additional_cost:optional:kill` | `Zaun Punk` (SFD) |
| `additional_cost:optional:kill:cost_modifier` | `Atakhan` (UNL), `Commander Ledros` (OGN) |
| `additional_cost:optional:spend_buff:cost_modifier` | `Kraken Hunter` (OGN) |
| `additional_cost:optional:spend_buff:waive_own_cost` | `Wallop` (OGN), `Call to Glory` (OGN) |
| `additional_cost:optional:resource:action` | `Clockwork Keeper` (OGN) |
| `additional_cost:mandatory:kill` | `Cruel Patron` (OGN), `Heedless Resurrection` (UNL), `Sacrifice` (UNL) |
| `additional_cost:mandatory:kill:action` | `Stalking Wolf` (UNL) |
| `additional_cost:applies_to_other` | `Dragon Roost` (VEN) — **nommée hors task** |
| `additional_cost:repeat:instances` | `Curtain Call` (UNL) — **nommée hors task** |
| `additional_cost:repeat:discard` | `Square Up` (UNL) — **⚖️ n°3, resté dehors** |
| `static:additional_cost` | `Crescent Guardian` (UNL) — le coût qu'une PASSIVE conditionnelle pose |
| `static:cost_modifier:appliesTo:optional_additional_costs_paid` | `Ezreal, Prodigy` ×3 (SFD ×2, VEN) — **le lecteur d'à côté, non livré** |

**ET DOUZE IMPRESSIONS ONT CHANGÉ DE REFUS SANS ENTRER** — leur motif `additional_cost:*` est tombé
et elles butent une couche plus bas, ce qui est un gain de **lisibilité** et pas un gain de
couverture :

| Carte | Set | Refus courant |
|---|---|---|
| `Akshan, Mischievous` (sfd-109-221) | SFD | `unsupported_effect: move:to:base:owner:controller` |
| `Blast Corps Cadet` (sfd-013-221) | SFD | `targeting_effect: conditional:then:deal_damage` |
| `Frostcoat Cub` (sfd-067-221) | SFD | `targeting_effect: conditional:then:modifier:might:decrease:this_turn` |
| `Nami, Headstrong` (unl-052-219) | UNL | `targeting_effect: conditional:then:stun` |
| `Masa, Crashing Thunder` (ven-120-166) | VEN | `targeting_effect: conditional:then:stun` |
| `Gust Monk` (ven-101-166) | VEN | `targeting_effect: banish:filter:no_type` |
| `Rampage` (ven-083-166) | VEN | `targeting_effect: modifier:determiner:the` |
| `Conscription` (unl-140-219) | UNL | `targeting_effect: conditional:then:choose` |
| `Safety Inspector` (unl-164-219) | UNL | `unsupported_node: for_each` |
| `Zed, From the Shadows` ×3 (VEN) | VEN | `unsupported_node: conditional:then:create_object` |

<a id="ecart-au-cadrage-143"></a>
### ⚠️ L'ÉCART AU CADRAGE, et pourquoi il était prévisible

Le cadrage comptait **36 cartes** sous le motif `additional_cost:*` et en déduisait **~34 entrantes**.
La mesure dit que ce compte était celui d'un **PREMIER refus**, pas celui d'un chantier :
`riftbound:effects:coverage` compte le premier refus de chaque carte (`CLAUDE.md`, « *une carte à
trois obstacles n'y figure que sous le premier* »), donc **écrire une mécanique fait entrer moins de
cartes que son compte** — et c'est exactement ce que le tableau du dessus mesure : **douze**
impressions tombent sur la colonne suivante au lieu d'entrer.

**Les vingt-deux autres restent sous un refus `additional_cost:*` qui est réellement le leur**, et
chacune nomme le travail qui manque. Deux obstacles les tiennent, et une carte peut porter les deux :

- **le coût qui DÉSIGNE** — `exhaust`, `kill`, `spend_buff`, optionnels comme obligatoires,
  **14 cartes** (le compte que `src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md#le-cout-additionnel-dune-carte` publie) : leur
  population se décrit par un **filtre**, donc elle demande le lecteur de cibles du compilateur et
  non le namer statique ;
- **la CONSÉQUENCE de la 356.4.f.1** — un « *If you do, draw 1* » (`:action`) ajoute une INSTRUCTION
  que rien ne pose, un `countedBy` (`:cost_modifier`) demande une remise **proportionnelle au nombre
  déclaré** que la clef `additional` ne porte pas (elle ne dit que « oui »), et un
  `:waive_own_cost` demande la 356.1.b sur un coût de base que l'étape 2 vient d'écraser.

S'y ajoutent **quatre** cartes nommées hors périmètre — **trois par le cadrage** (`Dragon Roost`,
`Curtain Call`, `Square Up`) et `Crescent Guardian`, que la T1 a nommée sous `static:additional_cost`
en découvrant qu'une passive CONDITIONNELLE pouvait poser un coût — et les **trois** `Ezreal,
Prodigy`, dont le refus n'a jamais été `additional_cost:*` mais
`static:cost_modifier:appliesTo:optional_additional_costs_paid`.

**Ce qui est livré est donc la MOITIÉ PAYABLE AU POOL de la 356.2** — ressource, XP, défausse sans
clause — plus le fait de la 356.4.f.1 qui la rend lisible. L'autre moitié est une task à elle,
cadrable sur un refus qui porte désormais son nom.

<a id="cpu-143"></a>
### Les paires CPU contre CPU — 30 parties, graines 1..30, `APP_ENV=prod`

```bash
docker compose exec -T -e APP_ENV=prod php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
docker compose exec -T -e APP_ENV=prod php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Zed Champion Deck" --deck2="Garen Proving Grounds" --runs=30
docker compose exec -T -e APP_ENV=prod php php -d memory_limit=4G bin/console riftbound:game:measure \
    --deck1="Viktor Champion Deck" --deck2="Garen Proving Grounds" --runs=30
```

| | Lux / Garen avant (142) | Lux / Garen **après** | Zed / Garen | Viktor / Garen (témoin) |
|---|---|---|---|---|
| Victoires | 10 / 20 | **10 / 20** | 1 / 29 | 0 / 30 |
| Pas au total | 18 621 | **18 621** | 14 594 | 16 646 |
| Demi-tours (min/max/moy/σ) | 17 / 33 / 22.1 / 4.0 | **17 / 33 / 22.1 / 4.0** | 15 / 28 / 19.7 / 2.8 | 17 / 25 / 19.8 / 2.3 |
| Cartes jouées | 1 078 | **1 078** | 714 | 704 |
| Terminées | 30/30 | **30/30** | 30/30 | 30/30 |
| Gels | 0 | **0** | 0 | 0 |

**LA PAIRE DE RÉFÉRENCE NE BOUGE D'AUCUN PAS**, graine par graine et effet par effet : aucune des
deux listes ne porte l'une des sept entrantes, donc l'écart devait être NUL et il l'est. C'est le
garde de non-régression de cette task.

**Les deux autres paires n'ont AUCUN avant publié**, et c'est dit plutôt que comblé : `Zed / Garen`
est introduite ici (elle porte `Ruthless Strike` ×3, entrante) et `Viktor / Garen` sert de témoin
sans entrante. Leurs chiffres se refont par les commandes ci-dessus ; ils ne se comparent à rien.

<a id="les-offres-additional"></a>
### Les offres `additional` — 35 offertes, ZÉRO déclarée

```bash
docker compose exec -T -e APP_ENV=prod php bin/console dbal:run-sql \
  "SELECT paire, count(*) AS parties, sum(offres) AS offres, sum(declarees) AS declarees FROM ( \
     SELECT p.*, row_number() OVER (PARTITION BY p.paire ORDER BY p.id DESC) AS rn FROM ( \
       SELECT gs.id, \
         (SELECT string_agg(coalesce(d.name,'?'), ' / ' ORDER BY s.position) \
            FROM game_session_seats s LEFT JOIN deck d ON d.id=s.deck_id WHERE s.session_id=gs.id) AS paire, \
         (SELECT coalesce(sum((SELECT count(*) FROM jsonb_array_elements_text(sd.alternatives::jsonb) a \
            WHERE a LIKE '%:additional%')),0) FROM session_decisions sd WHERE sd.session_id=gs.id) AS offres, \
         (SELECT count(*) FROM session_decisions sd2 WHERE sd2.session_id=gs.id \
            AND sd2.action_id LIKE '%:additional%') AS declarees \
       FROM game_sessions gs) p) q WHERE rn <= 30 GROUP BY paire"
```

| Paire | Parties | `additional` OFFERTS | **DÉCLARÉS** |
|---|---|---|---|
| `Zed Champion Deck` / `Garen Proving Grounds` | 30 | **35** | **0** |
| `Lux Proving Grounds` / `Garen Proving Grounds` | 30 | 0 | 0 |
| `Viktor Champion Deck` / `Garen Proving Grounds` | 30 | 0 | 0 |

**C'est l'aveu publié plutôt que caché** ([ADR 0065](../adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) :
`first_play_*` prend la forme **nue**, toujours offerte en tête, exactement comme pour un `[Repeat]`
(task-82). Les 35 offres viennent des trois `Ruthless Strike` de `Zed Champion Deck` ; l'offre n'a
rien perdu — le journal consigne chaque `play:{instance}:additional` en `alternatives`, donc « il
n'avait rien à déclarer » se distingue après coup de « il a choisi de ne pas ».

<a id="larret-392"></a>
### ⚠️ L'ARRÊT — `Jinx Champion Deck Origin` fait LEVER la 392, et ce n'est PAS un chemin de cette task

La seconde paire que le cadrage nommait — `Jinx Champion Deck Origin` / `Viktor Champion Deck` — **ne
se mesure pas** : elle s'arrête à la **graine 3** sur

```
LogicException: Rule 392: a delayed ability has no source instance on the board.
  ChainItem::sourceInstanceId()             src/…/Game/Chain/ChainItem.php:225
  PlayCard::openTriggeredTarget()           src/…/Game/Play/PlayCard.php:1746
  RiftboundPlayCardAction::targetStep()     …:2354
  RiftboundPlayCardAction::pendingAbility() …:2050
  RiftboundAdvanceSession::performEngineStep()
```

**Quatre faits mesurés, et aucun n'accuse la task-143** :

1. l'arrêt suit le deck **`Jinx Champion Deck Origin`** et pas l'adversaire — `Jinx / Viktor` et
   `Jinx / Garen` échouent tous les deux à la graine 3 ; `Viktor / Garen`, `Zed / Garen` et
   `Lux / Garen` passent 30/30 ;
2. **aucune ligne du chemin qui lève n'est de cette task** — le diff `d43cff51..a0580390` sur
   `PlayCard.php` ne touche que `begin()` et `complete()`, `ChainItem.php` n'est pas dans le diff
   du tout, et les cinq hunks de `RiftboundPlayCardAction.php` sont aux lignes 681, 717, 895, 1061
   et 2518, donc **aucun** dans `pendingAbility()` (2050) ni dans `targetStep()` (2354), qui ne
   sont que DÉCALÉS ;
3. c'est le refus que `ChainItem` `#la-source-garantie` annonce depuis la task-90 : « *ce qui la
   tient hors de ces chemins est une REFUSE de compilation* » — une capacité RETARDÉE qui **CIBLE**
   n'est pas couverte par ce refus, et ce chemin-là n'a jamais eu de garde ;
4. ce que la task a changé pour cette paire est qu'elle **diverge** : `Jinx Champion Deck Origin`
   joue trois `Brazen Buccaneer`, entrante, donc les parties ne sont plus les mêmes.

**Ce qui reste donc INCONNU et se dit plutôt que se supposer** : si la graine 3 de cette paire
levait déjà sur `d43cff51`. Le prouver demande de rejouer la commande sur la base, ce qu'un worktree
d'agent ne peut pas faire sans un second montage — donc c'est une **task à cadrer**, pas une ligne à
écrire ici.

<a id="batteries-143"></a>
### Les batteries

| Commande | Verdict |
|---|---|
| `make test` | **3 558 tests, 60 704 assertions, OK** (3 PHPUnit notices, préexistantes) |
| `make test-suites-check` | somme des quatre suites = total = **3 558** |
| `make stan` | **No errors** (niveau 8) |
| `make cs` | **0 fichier sur 1 083** |
| `make rules-check` | vert **après** `make rules-index GAME=riftbound` — le recensement bouge parce que ce dossier cite des numéros |
| `make adr-index` | 76 ADR |
| `make measures-index` | 175 ancres résolues, 0 orpheline |
| `make check-anchors` | 1 395 références, 0 cassée |
| `make js-e2e` | **68 passed** (10,0 min) |
| `make js-e2e-full` | **69 passed** (23,3 min) — le `@long` seul coûte **13,0 min** |

## Journal des .agent

**`.agent/moteur.md`** gagne `#le-cout-additionnel-dune-carte` (T1 → T3, écrite au fil des tranches
et **mesurée en T4**) : les deux moitiés d'un coût additionnel écrit par la carte — ce qu'il faut
payer (356.7, 357.2) et ce que payer déclenche (356.4.f.1) —, la clef unique `additional` du ⚖️ n°1,
le Total Cost comme site unique, l'arrêt de la 1.44 réemployé pour un item de CARTE, et
`#le-fait-du-cout-declare` pour le schéma 1.53. Sa ligne de mesure est **corrigée en T4** : elle
annonçait « *129 offerts sur 95 parties* », un agrégat que rien ne savait rejouer ; elle publie
désormais **35 offerts sur 30 parties** (`Zed Champion Deck` / `Garen Proving Grounds`), avec la
commande qui le refait. La liste « Écarté nommément » perd la 356.1 et les coûts non standard sur
une carte, et garde la 356.5 et la **conséquence** de la 356.4.f.1.

**`.agent/database.md`** porte la ligne **1.53** de la table des schémas, au format des précédentes,
avec son [ADR 0075](../adr/0075-schema-1-53-le-cout-additionnel-declare.md).

**`.agent/plateau.md`** — la remontée `#deux-formes-un-menu` gagne son **troisième occupant** et
**zéro ligne de JS** : `gestures` sert désormais `additional` par présence, servie exactement comme
`accelerate` et `repeat`, et `context-menu.js` lit toujours le premier par littéral. Ce que le
troisième ajoute à la question est un **libellé que la carte n'imprime pas entre crochets** — un
coût de la 356.2.b n'a aucun mot-clef pour le nommer, donc l'écran devra dire « en défaussant une
carte » à partir d'un identifiant qui ne dit que « oui ».
