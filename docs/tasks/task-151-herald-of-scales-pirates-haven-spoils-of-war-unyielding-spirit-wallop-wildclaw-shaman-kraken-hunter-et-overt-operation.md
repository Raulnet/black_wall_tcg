# Task 151 — une remise par TAG avec plancher (Herald of Scales, 356.4.e, 150.2), l'OBJET d'un fait de Readying (Pirate's Haven, 415, 383.4.a), une remise sur SOI conditionnée par un fait du tour (Spoils of War, 356.4.a, 383.1.b), PRÉVENIR des dégâts (Unyielding Spirit, Ki Barrier, 437), `spend_buff` en coût additionnel de CARTE (Wallop, Call to Glory, Kraken Hunter, 356.2, 702.2.b), un coût de résolution qui DÉSIGNE un buff (Wildclaw Shaman) et « *for each friendly unit, you may …* » (Overt Operation) — huit textes OGN, `ogn-140` à `ogn-153`

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 9 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

> **⚖️ CONFIRMÉS d'avance par Raulnet le 2026-09-23 (« Ok je confirme, a partout », options A)** — la task s'enchaîne au merge de la précédente sans resolliciter.
>
> *(au cadrage :)* — huit ⚖️, recommandations en A ; **un schéma possible** (n°4, le
> Prevent Value) qui monterait AVEC son ADR. Quatrième et dernière tranche du plan 24
> ([ADR 0074](../adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md)) ; `Sabotage`
> (ogn-156, la révélation d'une main — nommée par la 97) ouvre la suivante.

**Cadrée le 2026-09-23, plan 24 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). Zéro JS/CSS. **Trois cartes tombent sur le MÊME site**
(`AdditionalCostShape::componentsOf()`, qui ne lit que `resource` et `discard`) et entrent ensemble.

## Le fait — RELEVÉ par `var/set-coverage.php` (main `2c088c0e`, 2026-09-23 : 124/594/462, OGN 114)

| Rang | Carte | Texte | Refus | Compagnes / decks |
|---|---|---|---|---|
| 27 | `Herald of Scales` (ogn-140, unit 4 3[M]) | *Your Dragons' Energy costs are reduced by [2], to a minimum of [1].* | `static:cost_modifier:filter:tags` | deck `Voilbear Dragon Storm` |
| 28 | `Pirate's Haven` (ogn-143, gear 3) | *When you ready a friendly unit, give it +1 [M] this turn.* | `targeting_effect:modifier:determiner:self` | — |
| 29 | `Spoils of War` (ogn-144, spell 4[1], `[Reaction]`) | *If an enemy unit has died this turn, this costs [2] less. Draw 2.* | `cost_modifier:condition:event_occurred` | — |
| 30 | `Unyielding Spirit` (ogn-145, spell 1[1], `[Reaction]`) | *Prevent all spell and ability damage this turn.* | `unsupported_effect:prevent_damage` | `Ki Barrier` (ven-126 — *Prevent the next 7 damage that would be dealt to it this turn*) ; decks `Baron Do Mf Things` ; `Ambessa Fox and Wolf`, `Shen Champion Deck` |
| 31 | `Wallop` (ogn-146, spell 2, `[Action]`) | *As you play this, you may spend a buff as an additional cost. If you do, ignore this spell's cost. Ready a unit.* | `additional_cost:optional:spend_buff:waive_own_cost` | `Call to Glory` (ogn-207 — même forme, +3 [M]) ; deck `Best Of Ivern Rqutrecht` |
| 32 | `Wildclaw Shaman` (ogn-147, unit 4 3[M]) | *When you play me, you may spend a buff to buff me and ready me.* | `cost_gated:resolution:spend_buff:other` | deck `Lee Sin Champion Deck` |
| 33 | `Kraken Hunter` (ogn-150, unit 3[2] 5[M]) | *[Accelerate] [Assault] As you play me, you may spend any number of buffs as an additional cost. Reduce my cost by [Body rune] for each buff you spend.* | `additional_cost:optional:spend_buff:cost_modifier` | — |
| 34 | `Overt Operation` (ogn-153, spell 5[2], `[Action]`) | *For each friendly unit, you may spend its buff to ready it. Then buff all friendly units.* | `unsupported_node:for_each` | `Cataclysmic Duel` (ven-090), `Divine Judgment` (ogn-244), `King's Edict` (ogn-237), `Safety Inspector` (unl-164) — **à vérifier à l'artefact** : « *each player chooses* » n'est pas « *for each unit* » |

## 1. Herald of Scales — une remise filtrée par TAG, avec plancher (356.4, 356.4.e, 150.2)

`CostModifierShape::appliesTo()` `:589-617` lit `READ_FILTERS = [cardTypeIds, controller]` et
refuse `tags` par son nom (`#le-filtre`) ; le plancher (`minimumOf()`, 356.4.e) passe déjà. Le tag
est lu ailleurs par `TagVocabulary` (113) et `FriendlyGrant::$tags` / `LayersResolver::carriesTags()`
(150.2 mot pour mot). **⚖️ n°1 — Option A (recommandée)** : `appliesTo()` lit `tags` par
`TagVocabulary` dans le `TargetRequirement` qu'il rend (qui porte déjà `tags` pour le ciblage —
821.1.c), un tag inconnu LÈVE. Aucun schéma. Deck `Voilbear Dragon Storm` (une paire de mesure).

## 2. Pirate's Haven — l'OBJET d'un fait de Readying (415, 383.4.a)

`GameEvent::UnitReadied` (415) existe ; `EffectStep::$onEventObject` (138) porte « *it* » = l'objet
du fait ; ce qui refuse est `EVENT_OBJECT_PARAMS = ['card', 'unit']` `:391` — la grammaire écrit
`eventParam: object` pour cette carte, une TROISIÈME écriture du même antécédent. **⚖️ n°2 — Option A
(recommandée)** : `object` entre dans la liste, avec un test qui tient que les trois écritures
désignent le même objet. Aucun schéma, une ligne.

## 3. Spoils of War — une remise sur SOI conditionnée par un FAIT DU TOUR (356.4.a, 383.1.b, 189)

`CostModifierShape::ownCostOf()` (140, `#la-carte-jouee`) lit déjà une existence, les points d'en
face, l'origine ; `predicateFor()` `:722-726` refuse `event_occurred`. La 144 a écrit
`CardDiscardedThisTurn` (un fait du siège au registre, 1.35) ; « *an enemy unit has died this
turn* » est le même geste sur `permanent_killed` avec un filtre sur l'OBJET — dont le contrôleur
SURVIT au Trash (189) et que le registre nomme (1.52). **⚖️ n°3 — Option A (recommandée)** :
`EventOccurredThisTurn(event, filter)` généralise le lecteur de la 144 (l'instance retrouvée,
le filtre borné à ce qui survit — la même borne que la 150 pose pour Wraith), et `predicateFor()`
l'accepte. Aucun schéma.

## 4. Unyielding Spirit / Ki Barrier — PRÉVENIR des dégâts (437)

```
437.1.   Preventing damage is the act of reducing the Damage …
437.2-4. (un Prevent Value suivi sur l'unité, consommé par les dégâts qu'il absorbe)
437.7.   Prevent is a Delayed Replacement Effect.
```

`BonusDamage` (142, 712-715) est le mécanisme SYMÉTRIQUE — relu à chaque Deal au site unique
`EffectExecutor::dealDamage()` `:1633-1670`, jamais stocké. Un Prevent, lui, se CONSOMME (« *the next
7 damage* ») : il faut un compte qui décroît, et rien ne le redérive. `ActiveEffect::$amount` existe
et expire à la 317.2.c. **Unyielding Spirit** prévient TOUT dégât de sort et de capacité pour le tour
— une FENÊTRE (390.4, la passive retardée de la 86) lue au site des dégâts d'effet (417.6, la source
est un sort ou une capacité) ; **⚠️ la grammaire perd « *and ability damage* »** (`CardAst.schema.json:2798`
l'avoue) : la carte entre pour les SORTS seuls, l'écart nommé, ou attend la grammaire.

**⚖️ n°4 — Option A (recommandée), SCHÉMA + ADR** : `ActiveEffect` gagne la sorte `prevent`
(437.2, `amount` = le Prevent Value restant, décrémenté par le site unique des dégâts AVANT la
marque, 437.1.a.1 Bonus compris ; `0` retire l'effet) — pour Ki Barrier ; Unyielding Spirit est une
passive retardée `each`/`ThisTurn` lue par le même site pour les sources non-unité (417.6), sans
schéma. La relecture LÈVE sur une sorte inconnue. Option B : les deux nommées.

## 5. Wallop, Call to Glory, Kraken Hunter — `spend_buff` en COÛT ADDITIONNEL DE CARTE (356.2.b, 702.2.b, 356.1.b, 356.4.f)

Les trois butent sur `AdditionalCostShape::componentsOf()` `:266-337`, qui ne lit que `resource`
et `discard` — les conséquences (`waive_own_cost`, lu `:221-223` ; `cost_modifier` + `countedBy`,
lu par `CostModifierShape::countedBy()` `:624-651`) sont DÉJÀ lisibles. `spend_buff` DÉSIGNE une
unité buffée amie (702.2.b — « *A player can only spend buffs on units they control* »), donc c'est
le coût qui désigne de la 143 (`#le-cout-additionnel-dune-carte`, l'arrêt de la 1.44 sur un item
de CARTE) avec une population du Board ; Kraken Hunter en désigne « *any number* » (355.13,
`maximum`, la 132) et la remise compte les désignées.

**⚖️ n°5 — Option A (recommandée)** : `componentsOf()` lit `spend_buff` comme une composante
DÉSIGNANTE (un `TargetRequirement` amie buffée, `maximum` pour « *any number* »), payée par
`Buff::spend()` à l'étape 4 ; `waivesBaseCost` et la remise comptée suivent. Aucun schéma
(`choices` opaque). La 143 avait nommé `:cost_modifier` sous `countedBy` : Kraken Hunter le lève.

## 6. Wildclaw Shaman — un coût de résolution qui DÉSIGNE un buff (383.3.a.3, 355.12, 702.2.b)

`designatedFamily()` `:3278-3288` ne connaît que `kill` (117) et `recall` (126) ; « *spend a buff* »
(`determiner: a`) est la même famille — payer en désignant un objet du Board qui n'est pas la
source. **⚖️ n°6 — Option A (recommandée)** : `spend_buff` entre dans `designatedFamily()`, la
cible figée à la finalisation (355.12), accepter dépense (`Buff::spend()`) puis exécute le `then`
(« *buff me and ready me* »). Aucun schéma. Deck `Lee Sin Champion Deck`.

## 7. Overt Operation — « *for each friendly unit, you may …* » : N questions à un rang (355.10.d, 383.3.a.3)

`flattenInto()` n'a aucune branche `for_each` ; `#executer-n-fois` (82) déroule N copies à la
COMPILATION quand N est écrit, et nomme « *un N lu au plateau* » comme refusé. Ici N est la
population AU MOMENT DE RÉSOUDRE, et chaque membre porte SA question (« *you may spend ITS buff* »)
— la forme de la 132 (« *up to N* » : N désignations successives à UN rang, `remaining` décroissant)
appliquée à un `rescost:accept:{instance}` par membre, dont l'identifiant porte déjà l'instance.

**⚖️ n°7 — Option A (recommandée)** : un pas `forEach` (population + corps `cost_gated`) que
l'exécuteur déroule membre par membre ; chaque membre pose la question de la 83
(`rescost:accept:{instance}` / `decline`), les membres déjà répondus sont figés dans `choices`
(`foreach:{rang}:{instance}`, opaque) et la population se relit à chaque question. Aucun schéma.
L'aveu CPU `declines_optional_costs` décline pour chacun. Les quatre compagnes du RELEVÉ portent le
même MOT (`for_each`) pour un autre geste (« *each player chooses* ») — T1 lit leurs artefacts et ne
prend que celles qui sont ce nœud ; les autres restent nommées.

## Ce qui existe, `fichier:ligne`

- `Service/GameSetup/CostModifierShape.php:41,63,589-617,722-726,753-756` (`appliesTo()`,
  `predicateFor()`, `refuse()`), `ownCostOf()` `:149-227` (140), `countedBy()` `:624-651`,
  `Game/Layers/FriendlyGrant.php:130-155` (`$tags`), `LayersResolver::carriesTags()` `:895-918`,
  `TagVocabulary` (113) ;
- `RiftboundEffectCompiler::requirement()` `:12011-12058`, `targetsTheEventObject()` `:8845-8863`,
  `EVENT_OBJECT_PARAMS` `:391`, `EffectStep::$onEventObject` `:321`, `GameEvent::UnitReadied` `:1017` ;
- `Game/Effect/Condition/CardDiscardedThisTurn.php`, `AnotherCardFinalizedThisTurn.php` (144),
  `Game/Trigger/TurnLedger.php` (1.35), `EmittedEvent` (1.52) ;
- `Game/Damage/BonusDamage.php`, `BonusDamageModifier.php` (142), `EffectExecutor::dealDamage()`
  `:1633-1670`, `Game/Layers/ActiveEffect.php` (`#pas-d-attribut`, 1.36), `DelayedWindow::ThisTurn`
  (86), `CardAst.schema.json:2798` ;
- `Service/GameSetup/AdditionalCostShape.php:158-224,266-337,486-543`, `Game/Play/CardAdditionalCost.php`
  (143), `Game/Play/ActivationCost.php:85` (`SpendBuff`), `PlayCard.php:3932,4015`,
  `Game/Action/Buff.php:162` (`spend()`), `CardInstance::spendBuff()` `:637`, `TargetRequirement::$maximum`
  (132) ;
- `RiftboundEffectCompiler::optionalNonStandardCost()` `:3185-3244`, `designatedFamily()` `:3278-3288`,
  `CostGatedInstruction` (117, 126) ;
- `RiftboundEffectCompiler::flattenInto()` `:5778-5945`, `#executer-n-fois` (82), `RiftboundResolutionCost`
  (83), `RiftboundTargetChoice` (`remaining`, 132).

## Tranches

- **T1** — Herald (n°1), Pirate's Haven (n°2), Spoils of War (n°3) : trois lectures sans schéma.
- **T2** — Wallop / Call to Glory / Kraken Hunter (n°5), Wildclaw Shaman (n°6).
- **T3** — Overt Operation (n°7) ; puis Ki Barrier et Unyielding Spirit (n°4, schéma + ADR — le
  numéro se lit sur `main` au lancement).
- **T4 — la mesure** : couverture globale ET par Set, Lux/Garen (**10-20 / 18 622**),
  `Voilbear Dragon Storm` / `Orn Power Nexus 9 Seals` (Herald), `Lee Sin Champion Deck` /
  `Best Of Ivern Rqutrecht` (Wildclaw, Call to Glory), `Shen Champion Deck` / `Baron Do Mf Things`
  (Ki Barrier, Unyielding Spirit), 30 parties chacune, 0 gel, le compte de buffs dépensés en coût
  et de dégâts prévenus, `make db-e2e`, `make js-e2e` ; les sections du plugin, `make moteur-index
  GAME=riftbound`, `make adr-index`, `make measures-index`, `make rules-index GAME=riftbound`.

## Sortie attendue

−8 textes OGN (8 impressions) et Ki Barrier, Call to Glory ; un schéma ; l'écart « *and ability
damage* » nommé à la grammaire ; les compagnes de `for_each` triées à l'artefact.

## Livrée

Worktree `agent-task-151`, quatre commits (`Task-151 T1` → `T4`), **opus-moteur**, 2026-09-24.

- **T1** — Herald of Scales (⚖️ n°1 : `CostModifierShape` `#le-tag`, `CostResolver::admits()` lit les
  tags imprimés, un tag inconnu lève), Pirate's Haven (⚖️ n°2 : `object` entre dans
  `EVENT_OBJECT_PARAMS`), Spoils of War (⚖️ n°3 : `EventOccurredThisTurn` +
  `EventOccurredConditionShape`, `permanent_killed` seul, filtre borné à ce qui survit). **Entrante
  non annoncée** : `Blast Cone` (unl-133-219, « *… stun it* ») — la même troisième écriture.
- **T2** — Wallop, Call to Glory (⚖️ n°5 : `ActivationSpendBuff`, `ActivationCostComponent::SpendBuff`,
  `PlayCard::spendBuffForCost()` ; une carte payable DÉCLARÉE seule est offerte, sa forme nue non —
  `RiftboundPlayableCards` `#la-forme-declaree-seule`), Wildclaw Shaman (⚖️ n°6 :
  `ExecutableEffect::SpendBuff` en troisième famille de `designatedFamily()`). **Entrante non
  annoncée** : `Monastery of Hirana` (ogn-282-298, « *you may spend a buff to draw 1* »).
- **T3** — Overt Operation (⚖️ n°7 : `ForEachInstruction`, `PlayCard` `#une-question-par-membre`,
  `RiftboundResolutionCost` `#un-membre-a-la-fois`) ; Ki Barrier et Unyielding Spirit (⚖️ n°4 :
  schéma **1.62**, [ADR 0093](../adr/0093-schema-1-62-le-prevent-value.md), `ModifierOperation::Prevent`,
  `Game/Damage/DamagePrevention` aux trois sites de dégâts, `DelayedInstruction::$preventsSpellAndAbilityDamage`).
- **T4** — la mesure, ci-dessous, et la documentation.

### Écarts au cadrage, nommés

1. **Kraken Hunter reste refusé** (`additional_cost:optional:spend_buff:cost_modifier`), contre le
   ⚖️ n°5 qui l'annonçait levé. Deux obstacles, aucun d'eux lisible sans une décision : « *any number* »
   (355.13) n'a pas de valeur — `TargetRequirement` `#le-sans-borne-na-aucun-occupant` —, et la
   grammaire écrit « *for each buff you spend* » comme `countedBy: count(each friendly)`, un compte
   d'objets amis qui ne dit pas « désignés » : le lire comme tel serait réinterpréter l'artefact.
2. **« *and ability damage* » n'est PAS perdu** : l'artefact d'`Unyielding Spirit` porte
   `includesAbilities: true` (grammaire 2.130) ; la carte entre pour les sorts ET les capacités, et
   l'écart que le cadrage anticipait n'existe pas.
3. **Une ligne de grammaire, mais pour Wildclaw et non pour Herald** : Herald n'en demandait aucune ;
   Wildclaw coupait « *buff me and ready me* » hors de la porte parce que `spend` se canonicalise en
   `lose` (docs/CARDAST.md §2) et que le garde « coût composé » ne lisait que la forme canonique. Lu
   aussi sur le mot brut (`SequenceEffectParser::tryParseTwoClausesJoinedByAnd()`). **Diff de corpus :
   un seul artefact** (ogn-147-298), liaisons canonisées.
4. **Un défaut préexistant trouvé et corrigé** : « *ready me* » et « *buff me* » (`onSource`) ne
   faisaient RIEN — les deux handlers lisaient la table des cibles seule (`onBoard()`), la forme du
   défaut que la task-119 a trouvé sur `modify()`. Vérifié sur `Eclipse Herald` (« *ready me and give
   me +1 [M]* » : le modificateur posait, pas le Ready). Ils passent par `actedUpon()`
   (`EffectExecutor` `#ready-me-et-buff-me`), et **tout** « *ready me* » / « *buff me* » du corpus en
   hérite — c'est ce qui fait bouger les paires CPU qui ne portent aucune entrante.
5. **437.5.a écrit en passant** : le létal d'une assignation de combat compte la Prevent Value de la
   cible — trois lignes, et la règle l'exige dès qu'un Prevent Value existe.
6. **La couverture du vocabulaire dit `spend_buff` « écrit, en coût seulement (702.2.b) »** et non
   « exécutable » : un pas nu reste refusé (`Albus Ferros`).
7. **Le siège CPU composait `rescost:*:{source}`** (`RiftboundAdvanceSession::decideResolutionCost()`) :
   il lit désormais `memberInstanceId` quand la question en porte un. Aucune liste mesurée ne joue
   `Overt Operation`.

### Hors périmètre, et qui le reste

- les quatre `for_each` de JOUEURS (`Cataclysmic Duel`, `Divine Judgment`, `King's Edict`,
  `Safety Inspector`) — nommés `for_each:reference:{rôle}` au lieu du mot nu ;
- `Counter Strike` (`would_instead`), `Esteemed Hierophant` (`static:action`, `damageSource`),
  « *All* » comme Prevent Value (zéro occupant) ;
- deux remontées plateau consignées, zéro JS : `plateau.md#une-valeur-de-prevent`,
  `plateau.md#un-membre-demande`.

## Mesures

<a id="couverture-151"></a>
### La couverture — `make effects-coverage`

| | Jouables avec effet | Exécutables sans effet | Refusées | Déclencheurs inertes |
|---|---|---|---|---|
| avant (`988cb29d`) | 132 | 622 | 426 | 4 |
| **après** | **138** | **627** | **415** (−11) | 4 |

Au vocabulaire des effets : `prevent_damage` passe de « sans handler » à « écrit, inatteignable
(355.8) » (437), `spend_buff` à « écrit, en coût seulement (702.2.b) ».

<a id="couverture-par-set-151"></a>
### Par Set — `var/set-coverage.php`

| Set | avant (jouables / sans effet / refusées) | après |
|---|---|---|
| OGS | 9 / 15 / **0** | 9 / 15 / **0** |
| OGN | 56 / 206 / **91** | 61 / 210 / **82** (−9) |
| SFD | 25 / 155 / **107** | 25 / 155 / **107** |
| UNL | 23 / 142 / **123** | 23 / 143 / **122** (−1 : `Blast Cone`) |
| VEN | 19 / 104 / **105** | 20 / 104 / **104** (−1 : `Ki Barrier`) |

<a id="somme-close-151"></a>
### La somme close — les refus de départ, et ce que chacun devient

| Carte | Refus avant | Après |
|---|---|---|
| `Herald of Scales` (ogn-140-298) | `static:cost_modifier:filter:tags` | **entre** (T1) |
| `Pirate's Haven` (ogn-143-298) | `targeting_effect:modifier:determiner:self` | **entre** (T1) |
| `Blast Cone` (unl-133-219) | `targeting_effect:stun:determiner:self` | **entre** (T1, non annoncée) |
| `Spoils of War` (ogn-144-298) | `cost_modifier:condition:event_occurred` | **entre** (T1) |
| `Wallop` (ogn-146-298) | `additional_cost:optional:spend_buff:waive_own_cost` | **entre** (T2) |
| `Call to Glory` (ogn-207-298) | idem | **entre** (T2) |
| `Wildclaw Shaman` (ogn-147-298) | `cost_gated:resolution:spend_buff:other` | **entre** (T2, une ligne de grammaire) |
| `Monastery of Hirana` (ogn-282-298) | `cost_gated:optional:spend_buff:other` | **entre** (T2, non annoncée) |
| `Kraken Hunter` (ogn-150-298) | `additional_cost:optional:spend_buff:cost_modifier` | **reste**, écart n°1 |
| `Overt Operation` (ogn-153-298) | `unsupported_node:for_each` | **entre** (T3) |
| `Cataclysmic Duel`, `Divine Judgment`, `Safety Inspector` | `unsupported_node:for_each` | restent, `for_each:reference:each_player` |
| `King's Edict` | `unsupported_node:for_each` | reste, `for_each:reference:all_opponents` |
| `Unyielding Spirit` (ogn-145-298) | `unsupported_effect:prevent_damage` | **entre** (T3, 1.62) |
| `Ki Barrier` (ven-126-166) | `unsupported_effect:prevent_damage` | **entre** (T3, 1.62) |

**11 entrées pour 10 annoncées** : −8 textes OGN du cadrage moins `Kraken Hunter`, plus `Ki Barrier`,
`Call to Glory`, et les deux non annoncées (`Blast Cone`, `Monastery of Hirana`).

<a id="cpu-151"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`

« Avant » : `main` `988cb29d` — les deux premières lignes sont l'« après » de la task-150 ; les deux
dernières sont rejouées ici sur le code de `988cb29d` (artefact `ogn-147-298` d'avant la grammaire).

| Paire | avant (score / pas / gels) | après (score / pas / gels) | Ce que les entrantes y font |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 10-20 / 18 622 / 0 | **10-20 / 18 622 / 0** — identique | aucune entrante ; même table d'effets résolus |
| `Orn Power Nexus 9 Seals` / `Voilbear Dragon Storm` | 13-17 / 20 791 / 0 | **12-18 / 19 275 / 0** (−1 516 pas) | `Herald of Scales` remise les Dragons de `Voilbear` ; « *ready me* » agit désormais (écart n°4) |
| `Lee Sin Champion Deck` / `Best Of Ivern Rqutrecht` | 28-2 / 14 951 / 0 | **28-2 / 15 799 / 0** (+848 pas) | `cost_gated` **33** questions (`Wildclaw` 21, `Monastery` 12), toutes DÉCLINÉES par l'aveu `declines_optional_costs` ; `Call to Glory` jouée **10** fois, sa forme déclarée jamais offerte (aucune unité buffée à ce moment) |
| `Shen Champion Deck` / `Baron Do Mf Things` | 23-7 / 15 821 / 0 | **22-8 / 16 185 / 0** (+364 pas) | `Ki Barrier` jouée **17** fois : 17 Prevent Values de 7 posées, aucune réduction partielle, 16 expirent au tour (317.2.c) sans avoir servi, une disparaît dans le tour (7 absorbés au plus) ; `Unyielding Spirit` jamais jouée par `Baron` |

**0 gel sur 120 parties.** **Buffs dépensés en coût : ZÉRO**, et c'est l'aveu qui le dit, pas le
mécanisme : le profil par défaut (`deck_plan`) répond à toute question de coût optionnel par
`declines_optional_costs` (`RiftboundAdvanceSession` `#le-meme-aveu-a-un-autre-moment`) — le
mécanisme est livré, la décision vient du plan de jeu (ADR 0065). **Dégâts prévenus : au plus 7.**

<a id="batteries-151-fin"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **3 725 tests, 60 817 assertions, OK** (3 notices PHPUnit préexistantes) — 3 705 avant |
| `make test-suites-check` | OK — 3 725 = la somme des suites |
| `make stan`, `make cs` | verts |
| `make db-e2e` puis `make js-e2e` | **67 passed, 1 failed**, puis le rouge corrigé : `session-activate.spec.js` « *une carte REFUSÉE garde son entrée* » lisait sa carte refusée sur `capacite-offerte`, dont elle était `Wildclaw Shaman` — entrée ; toute la main y est jouable. Le test lit désormais `equipement-offert` (quatre cartes SFD refusées) : **6 passed** sur le fichier. Les 67 autres passent sans retouche |
| `make docs-check`, `make moteur-index GAME=riftbound`, `make adr-index`, `make measures-index`, `make rules-index GAME=riftbound` | verts / régénérés |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md` — `#pour-chaque-membre`, `#depenser-un-buff-en-resolution` (neuves) ;
- `…/07-etat-dentree-replacement-retardees.md` — `#prevenir` (neuve) ;
- `…/10-ciblage.md` — `#ready-me-lit-la-source` (neuve) ;
- `…/14-couts-additionnels.md` — `#le-buff-designe` (neuve) ;
- `…/15-rune-pool-et-total-cost.md` — `#une-remise-par-tag` (neuve) ;
- `…/17-sujet-des-declenchements.md` — `#la-troisieme-ecriture` (neuve) ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.62** de la table des versions ;
- `src/Plugin/Riftbound/.agent/plateau.md` — deux remontées consignées : `#une-valeur-de-prevent`, `#un-membre-demande` ;
- `.agent/*.md` racine (`@`-importés) : **rien**.
