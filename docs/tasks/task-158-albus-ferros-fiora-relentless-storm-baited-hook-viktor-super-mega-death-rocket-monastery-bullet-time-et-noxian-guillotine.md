# Task 158 — Albus Ferros, Fiora Victorious / Relentless Storm, Baited Hook, Viktor, Super Mega Death Rocket! / Monastery of Hirana, Bullet Time, Noxian Guillotine

**Cadrée le 2026-09-24 (plan 25, cinquième task)** : les rangs `ogn-230` à `ogn-254`, avec `ogn-282`
tirée au `cost_gated`. Part au merge de la 157. Elle ferme le plan 25 ; le plan 26 (les Legends, les
battlefields et les restes) se cadre à son merge.

## Le fait — RELEVÉ (main `91f97800`, OGN 91)

| Carte | Rang | Refus | Détail |
|---|---|---|---|
| Albus Ferros | 230 | `unsupported_effect` | `spend_buff` |
| Fiora, Victorious | 232 | `unsupported_ability` | `static:condition:named:is_mighty` |
| Relentless Storm (legend ×3) | 249 | `unsupported_trigger` | `filter.namedConditions:is_mighty` |
| Baited Hook | 242 | `targeting_effect` | `optional:banish:filter:statComparisons:might:bound:binary` |
| Viktor, Leader (×2) | 246 | `unsupported_trigger` | `filter.lacksTags` |
| Super Mega Death Rocket! | 252 | `unsupported_node` | `cost_gated:optional:discard` |
| ~~Monastery of Hirana~~ | 282 | — | **entrée avec la 151** (même coût `spend_buff` que Wildclaw Shaman) : plus rien à écrire ici |
| Bullet Time | 268 | `unsupported_node` | `cost_gated:sequence:resource` |
| Noxian Guillotine | 254 | `unsupported_ability` | `static:action` |

## 1. Albus Ferros — dépenser des buffs comme EFFET, N fois (701, 430)

« *spend any number of buffs. For each buff spent, channel 1 rune exhausted.* » Le `spend_buff` est écrit
en **coût** (151) ; ici c'est une instruction, à cardinalité libre sur les unités amies buffées, et le
montant du `channel` en dérive (`DerivedAmount`). Une décision de siège (combien, lesquels).

## 2. Fiora et Relentless Storm — « *Mighty* » comme condition (707-711, 727)

*Fiora* : « *While I'm [Mighty], I have [Deflect], [Ganking], and [Shield]* » — une passive dépendante
(727.1.b.2, active exactement tant que la condition tient) sur la Might **courante** (710, lue par
`LayersResolver` à chaque question) accordant trois mots-clefs. `is_mighty` existe dans
`ConditionalInstruction` et `PassiveAbility` pour d'autres formes ; le refus dit qu'une passive
**conditionnelle** ne le lit pas. *Relentless Storm* : « *When you play a [Mighty] unit* » — 711 : une
unité **hors Board** s'évalue sur sa Might **imprimée** ; au moment du « play » elle est sur la Chain,
donc imprimée. Le filtre de déclenchée `is_mighty` doit savoir laquelle des deux lire selon la zone.
« *you may exhaust me to* » : cost_gated écrit.

## 3. Baited Hook — un lot regardé, une borne RELATIVE (427, 431.1.c, 356.1.b.1, 428)

« *Kill a friendly unit. Look at the top 5 cards of your Main Deck. You may banish a unit from among
them that has Might up to 1 more than the killed unit and play it, ignoring its cost. Then recycle the
rest.* » Un `PoolSelection` (150) sur 5 cartes regardées (431.1.c : moins si le deck est plus court),
un choix optionnel filtré par une comparaison de Might dont la borne est **dérivée de la première
instruction** (la Might imprimée de l'unité tuée, 711 — elle est dans la trash), puis `banish` (427) et
`play ignoring its cost` (écrit), puis recycle. `MightBoundShape` existe ; il lui manque une borne
dérivée d'un objet lié (`bound:binary`).

## 4. Viktor — « *another non-Recruit unit you control* » (187.1, 428, 439)

Le filtre `lacksTags` existe pour d'autres formes (22 fichiers) ; le refus dit qu'un **déclencheur** ne
le lit pas. L'effet crée un token Recruit à la base (187.1, `CreatedToken` écrit). Sans ce filtre, Viktor
bouclerait sur ses propres Recruits — le filtre est la correction, pas un détail.

## 5. Super Mega Death Rocket! — `cost_gated` avec `discard`, depuis la TRASH (204.3.a, 422, 385.2)

> *Monastery of Hirana* (« *you may spend a buff to draw 1* ») est **entrée avec la 151** : le `spend_buff` cost_gated d'une unité autre que la source est écrit. Ne reste ici que SMDR.

*SMDR* : « *When you conquer, you may discard 1 to return this from your trash to your hand* » — une
déclenchée qui vit **dans la trash** (385.2 : elle se décrit elle-même), coût dans l'instruction
`discard 1` (204.3.a, la première partie de l'effet), effet `return this to hand`. Le déclencheur
`conquer` depuis la trash : l'écoute d'une carte hors Board (moteur 16). *Monastery* : « *you may spend a
buff to draw 1* » — le `spend_buff` cost_gated d'une unité **autre** que la source (un battlefield n'a
pas de buff), le joueur désigne laquelle. `CostGatedInstruction` (117, 126) porte le cadre ; les deux
composantes manquent.

## 6. Bullet Time — « *Pay any amount of [C] to deal that much* » (444, 204.3.b, 417)

Un coût dans l'instruction à **montant libre** X, et un montant d'effet égal à X. Le siège choisit X
borné par sa Rune Pool (moteur 15) ; `each` sur un battlefield choisi (la 157). Chiffré au pire cas
dans l'offre (règle du plan). **⚖️ n°1** — la décision X : **A**, une question `amount:` de siège avec
sa politique d'aveu (le CPU paie tout ce qu'il peut — un aveu, pas une stratégie, ADR 0065) ; B,
X = max sans question. A recommandée : B déciderait à la place du joueur.

## 7. Noxian Guillotine — une retardée « *the next time* » et `[Legion]` (389-390, 812, 428)

« *Choose a unit. Kill it the next time it takes damage this turn. [Legion] — Kill it now instead.* »
Sans Legion : une retardée **à usage unique** sur une cible nommée, écoutant `deal_damage` (la 157 n°2 en
écrit la forme « any unit » ; ici c'est **la** cible, une fois). Avec Legion (812, `LegionAbility`
écrit) : le remplacement de tout l'effet par un `kill` immédiat. Le refus `static:action` dit que le
compilateur lit la ligne `[Legion] — …` comme une passive : c'est une **dépendante** de mot-clef
(727.1) sur un sort, la forme que `LegionAbility` porte déjà pour les unités.

## Ce qui existe (fichiers)

- `Game/Play/ActivationCost.php` (`SpendBuff`), `Game/Action/Buff.php` (`spend()`), `CardInstance::spendBuff()` ;
- `Service/GameSetup/PassiveAbility.php`, `ConditionalPassiveShape.php`, `EffectCompilationRefusal.php`
  (`is_mighty`), `LayersResolver` (Might courante), `RiftboundPrintedCharacteristics.php` (711) ;
- `PoolSelection`, `LimitedPlay` (150), `MightBoundShape.php`, `Game/Action/Banish` ;
- `RiftboundTriggerDetector` (`lacksTags` ailleurs), `Game/Effect/CreatedToken.php`, `RiftboundTokenIdentity.php` ;
- `CostGatedInstruction` (117, 126), `RiftboundDiscardChoice.php`, `Game/Trigger/*` (écoute hors Board) ;
- `#le-total-cost`, `RiftboundPaymentAction.php`, `RiftboundResolutionCost` (83) ;
- `DelayedAbilityShape.php`, `LegionAbility.php`.

## Tranches

- **T1** — Viktor (n°4), Fiora / Relentless Storm (n°2), Albus Ferros (n°1).
- **T2** — SMDR / Monastery (n°5), Noxian Guillotine (n°7).
- **T3** — Baited Hook (n°3), Bullet Time (n°6, ⚖️ n°1 en A).
- **T4 — la mesure** : couverture globale ET par Set, Lux/Garen (**14-16 / 20 309** depuis la 156 : Back to Back est dans les deux listes), `Voilbear Dragon Storm` / `Orn Power
  Nexus 9 Seals` (Relentless Storm, Stormbringer), `Endless Jinx` / `Endless Riches Jinx` (SMDR),
  `Lee Sin Champion Deck` / `Best Of Ivern Rqutrecht` (Monastery, Udyr), 30 parties chacune, 0 gel,
  le compte de retours depuis la trash et de X payés ; les cinq autres textes : tests de moteur,
  plateau pré-monté pour Bullet Time et Albus Ferros ; `make db-e2e`, `make js-e2e`, indices
  régénérés ; **et le relevé par Set complet** qui ouvre le plan 26.

## Sortie attendue

−9 textes OGN (12 impressions, la legend en compte 3) ; OGN attendu autour de **91 − 8 (151) − 44
(plan 25) ≈ 39** cartes refusées avant le plan 26, publié tel quel.
