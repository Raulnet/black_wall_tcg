# Task 158 — Albus Ferros, Fiora Victorious / Relentless Storm, Baited Hook, Viktor, Super Mega Death Rocket! / Monastery of Hirana, Bullet Time, Noxian Guillotine

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 16 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

## Livrée

Worktree `agent-task-158`, commits `Task-158 T1` → `T5`, **opus-moteur**, 2026-09-24.

- **T1** — `Viktor, Leader` ×2 : « *another non-Recruit unit* » — `TriggerListener::$lacksTags`
  (`#sans-ce-tag`), les tags imprimés ou déclarés d'un token lus au look-back d'une mort (133.8.a,
  187.1). `Relentless Storm` ×3 : `SubjectCondition::Mighty` (`#mighty`), la Might courante sur le
  Board (710) et l'imprimée hors du Board (711) par `LayersResolver::of()` — une unité jouée est sur la
  Chain. `Fiora, Victorious` : `FriendlyGrant::$whileSourceMighty` (`#tant-que-je-suis-mighty`), la
  couche Ability re-vérifiée sur la Might de la passe PRÉCÉDENTE (`LayersResolver`
  `#la-might-de-la-passe`) — l'exemple de la 476.3 mot pour mot. `Albus Ferros` : la grammaire lie le
  `for_each` « *for each buff SPENT* » au `spend_buff` qui précède (359.3.e.14) ; le compilateur fait
  des deux nœuds un `ForEachInstruction` sur les unités amies buffées (`#des-buffs-depenses`, 702.2.b.2 /
  702.3 / 355.13 — un buff par unité, dépensé seulement sur les siennes).
- **T2** — `Super Mega Death Rocket!` : une déclenchée qui se décrit depuis le Trash y écoute, et
  seulement là (`TriggerListener::$listensFromTrash`, `RiftboundEffectCompiler` `#le-trash-se-decrit`,
  385.1 / 385.2 — l'exemple de la 385.2 est cette carte) ; « *you may discard 1 to* » pose ENSEMBLE le
  oui/non sans prix et la défausse de base qu'un oui ouvre (`#you-may-discard`, 383.3.a + 383.3.b) ;
  « *return this from your trash* » est un `place_in_zone` sur la source (`CardPlacement::$sourceOrigin`,
  355.10.d / 359.3.f.2.a). `Noxian Guillotine` : « *[Legion] — Kill it now instead* » est le `[Text]`
  d'une Dependent Ability qui remplace la dernière instruction du sort (`LegionAbility`
  `#kill-it-now-instead`, 812.1.b.1 / 727.1.b.2) — une instruction conditionnelle à côté de la retardée
  « *the next time it takes damage this turn* » (`quantifier: first`, 390.2), qui porte la même condition
  en « *sauf si* » (`DelayedInstruction::$unless`, `#sauf-si`).
- **T3** — `Baited Hook` : « *the killed unit* » lié au pas du `kill` par la grammaire
  (`TargetPhraseParser::KILLED_UNIT`) ; « *Might up to 1 more than* » est `MightBound::$offset`
  (`#une-marge`) ; le banish et le `play` d'un lot écrits en deux nœuds frères
  (`#banir-puis-jouer-en-deux-noeuds`), la borne lue par `PoolCandidates` sur les Might IMPRIMÉES du lot
  et du tué (`PoolSelection::$mightBound`, 427 / 431.1.c / 711 / 356.1.b.1). `Bullet Time` (⚖️ n°1 en
  **A**) : « *Pay any amount of [A] to deal that much* » est une porte au montant choisi
  (`CostGatedInstruction::$chosenAmount`, `#un-montant-choisi`) — une réponse `rescost:amount:{X}:{source}`
  par X que le pool couvre en Power de n'importe quel domaine, le `then` exécuté avec X ; le Battlefield
  désigné à l'étape 2 (355.10.b). Le siège CPU paie le plus grand X offert, l'aveu `pays_all_it_can`
  (`RiftboundAdvanceSession` `#payer-tout-ce-quil-peut`, ADR 0065).
- **T4** — la mesure, ci-dessous. **T5** — la documentation.

### Écarts au cadrage, nommés

1. **Numéros de règle corrigés** (relus au `grep`) : **701** (Albus) est le titre de la section Buffs —
   **702.2.b / 702.2.b.2 / 702.3** ; **707-711** ramené à **708 / 710 / 711** (707 est la définition, 709
   « *becomes Mighty* » n'est lu par aucune des deux cartes) ; **727.1.b.2** (Fiora) parle d'un Dependent
   Keyword, que Fiora n'a pas — la règle est **476.3**, dont l'exemple est `Fiora, Victorious` ;
   **117 / 126** (cités pour `CostGatedInstruction`) sont le Mulligan et une règle d'introduction — la
   règle est **383.3.a / 383.3.b** (et **204.3.a** pour la forme) ; **389** est un titre — **390.2** ;
   **812** ramené à **812.1.b.1 / 812.1.c** ; **428 / 439** (Viktor) ne décident rien du filtre — **133.8.a**
   (les tags) et **187.1** ; **444** (Bullet Time) ramené à **444.1 / 444.2**, avec **204.3.b** dont
   l'exemple est `Bullet Time` ; **356.1.b.1** tient (« *ignoring its cost* »). En passant : le code cite
   **150.2** pour les TAGS en quatre endroits préexistants (`LayersResolver`, `TargetRequirement`,
   `CostResolver`, `RiftboundTargetView`), or 150.2 dit « *Equipment have effect text and a Might bonus* » —
   le tag est la **133.8.a** ; non corrigé ici (hors périmètre, une passe de citations).
2. **Aucun schéma** : `Boardgame::SCHEMA_VERSION` reste **1.65**, aucun ADR. Tout ce qui est neuf est
   recompilé (`$lacksTags`, `$listensFromTrash`, `$whileSourceMighty`, `$unless`, `$offset`, `$mightBound`,
   `$chosenAmount`, `$sourceOrigin`) ; la réponse `amount` exécute son `then` dans le geste même, donc X
   n'est écrit nulle part ; le oui de SMDR se lit sur l'arrêt `BaseCost` qu'il ouvre (une défausse répondue
   dit que le oui a été donné). Le schéma CardAst ne monte pas : **2 artefacts sur 1 180** changent
   (Albus Ferros, Baited Hook), liaisons canonisées.
3. **Albus Ferros n'est pas un « montant dérivé »** : le cadrage proposait un `channel` au montant
   `DerivedAmount`. Relue, la 702.3 (un buff par unité) et la 702.2.b.2 (sur les siennes) font de
   « *spend any number of buffs* » exactement un oui/non par unité amie buffée — la forme d'`Overt
   Operation`, réemployée (`ForEachInstruction`) plutôt qu'une seconde forme.
4. **Monastery of Hirana** est entrée avec la 151, comme le dossier le disait ; rien n'y est écrit.
5. **Une entrante non annoncée** : `Hextech Anomaly` (sfd-083-221, « *[Reaction] — Pay any amount of [A]
   to [Add] that much Energy* », l'autre exemple de la 204.3.b) entre avec la porte de Bullet Time.
6. **`Wild Claw` descend d'une couche** (`recycle.target` → `optional:empower:determiner:self`) : son
   banish-puis-play d'un lot est lu par la forme en deux nœuds de Baited Hook.
7. **Deux défauts de grammaire corrigés** : « *the killed unit* » de Baited Hook se liait à la carte banie
   elle-même (sa propre sélection), et « *for each buff spent* » d'Albus écrivait un `for_each` sur
   « n'importe quoi ». Les deux étaient des nœuds valides et faux (`docs/CARDAST.md#discipline`).
8. **Noxian Guillotine avec Legion tue à la résolution sans question** : le « *now* » du `[Text]` lit la
   cible désignée à l'étape 2 ; sans Legion, la retardée part une fois (« *the next time* »,
   `quantifier: first`).
9. **Bullet Time n'offre pas `0`** : payer zéro est l'instruction ignorée de la 444.2, donc `decline`.

### Hors périmètre, et qui le reste

- ce qu'un siège CPU DÉCIDE de X, du oui de SMDR, de l'activation de Baited Hook (ADR 0065) ;
- `Kraken Hunter` (« *for each buff you spend* » en coût), `Twisted Fate` (Reflexive Trigger, 387) ;
- les citations `150.2` pour les tags (écart n°1) ;
- deux remontées plateau consignées, zéro JS : `plateau.md#un-montant-au-navigateur`,
  `plateau.md#decliner-une-defausse-de-base-au-navigateur`.

<a id="mesures"></a>
## Mesures

<a id="couverture-158"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`da40b600`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 157 / 658 / 365 | **160 / 667 / 353** |
| refusées OGN / SFD / UNL / VEN | 43 / 101 / 119 / 102 | **32 / 100 / 119 / 102** |

| Carte | avant | après |
|---|---|---|
| `Viktor, Leader` ×2 (ogn-246-298, ogn-246a-298) | `unsupported_trigger` · `filter.lacksTags` | **entre** (T1) |
| `Relentless Storm` ×3 (ogn-249-298, ogn-300-298, ogn-300-star-298) | `unsupported_trigger` · `filter.namedConditions:is_mighty` | **entre** (T1) |
| `Fiora, Victorious` (ogn-232-298) | `unsupported_ability` · `static:condition:named:is_mighty` | **entre** (T1) |
| `Albus Ferros` (ogn-230-298) | `unsupported_effect` · `spend_buff` | **entre** (T1) |
| `Super Mega Death Rocket!` (ogn-252-298) | `unsupported_node` · `cost_gated:optional:discard` | **entre** (T2) |
| `Noxian Guillotine` (ogn-254-298) | `unsupported_ability` · `static:action` | **entre** (T2) |
| `Baited Hook` (ogn-242-298) | `targeting_effect` · `optional:banish:filter:statComparisons:might:bound:binary` | **entre** (T3) |
| `Bullet Time` (ogn-268-298) | `unsupported_node` · `cost_gated:sequence:resource` | **entre** (T3) |
| `Hextech Anomaly` (sfd-083-221) | `unsupported_node` · `cost_gated:sequence:resource` | **entre**, non annoncée (T3) |
| `Wild Claw` (ven-089-166) | `unsupported_field` · `recycle.target` | reste, `optional:empower:determiner:self` |

**−9 textes OGN (11 impressions)**, la sortie attendue ; OGN finit le plan 25 à **32** contre « ≈ 39 »
annoncé, et **−12 refusées** au total. Diff de corpus CardAst (liaisons canonisées) : **2 artefacts sur
1 180** — `Albus Ferros` (T1) et `Baited Hook` (T3), eux seuls ; le schéma CardAst ne monte pas.

<a id="cpu-158"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`

« Avant » : les quatre paires rejouées sur le code de `da40b600` dans ce worktree (les sources recopiées
par `git checkout da40b600 -- src/` sur un arbre sans modification, artefacts et index régénérés), puis
`git checkout HEAD -- src/` et les mêmes commandes.

| Paire | avant (score / pas / gels) | après (score / pas / gels) | Ce que les entrantes y font |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 14-16 / 20 309 / 0 | **14-16 / 20 309 / 0** (écart **nul**, la référence) | aucune entrante dans les deux listes |
| `Voilbear Dragon Storm` / `Orn Power Nexus 9 Seals` | 17-13 / 20 481 / 0 | **17-13 / 22 624 / 0** (+2 143 pas) | `Relentless Storm` (la Legend de Voilbear) part à chaque unité Mighty jouée : **236** `cost_gated` résolus (« *exhaust me to channel 1 rune exhausted* »), `channel` 171 → 178, `shortfall:channel` 111 → 118 ; 14 graines sur 30 changent de longueur, le score non |
| `Endless Jinx` / `Endless Riches Jinx` | 26-4 / 21 582 / 0 | **26-4 / 21 675 / 0** (+93 pas) | `Super Mega Death Rocket!` (×2 et ×1) écoute depuis le Trash et sa question s'ouvre, et **0 retour** depuis le Trash (`place_in_zone:hand` 124 → 124) : la politique du coût optionnel du profil `deck_plan` décline — un aveu (ADR 0065) ; par graine identique |
| `Lee Sin Champion Deck` / `Best Of Ivern Rqutrecht` | 28-2 / 17 621 / 0 | **28-2 / 17 621 / 0** (écart **nul**) | `Monastery of Hirana` est entrée avec la 151 ; `Udyr` n'est pas touché |

**0 gel sur 120 parties.** **Aucun X payé** : ni `Bullet Time` ni `Hextech Anomaly` ne sont dans une liste
mesurée, et le chemin de la réponse `amount` est tenu par `RelativeMightPoolAndChosenAmountTest`. Les
autres textes n'ont aucune liste au corpus ; leurs tests de moteur sont `MightyNonRecruitAndSpentBuffsTest`
(Viktor, Relentless Storm, Fiora, Albus sur plateau pré-monté), `TrashTriggerAndLegionInsteadTest` (SMDR,
Noxian Guillotine avec et sans Legion) et `RelativeMightPoolAndChosenAmountTest` (Baited Hook, Bullet Time).

<a id="e2e-158"></a>
### Les plateaux pré-montés — `make db-e2e`, `make js-e2e`

Aucun scénario ne bouge : `make db-e2e` monte les scénarios sans refus, et `make js-e2e` rend
**68 passed** — aucune entrante n'est dans leurs listes.

<a id="releve-par-set-158"></a>
### Le relevé par Set qui ouvre le plan 26 — `var/set-coverage.php` sur le code livré

Un motif est le couple `refusal` · `detail` du premier refus de chaque carte (la couverture) ; les
cartes sont nommées, les impressions comptées (`×N`). OGN en entier, les quinze motifs les plus peuplés
de SFD, UNL et VEN.

#### OGN — 32 refusées, 21 motifs

| Motif (`refusal` · `detail`) | Cartes | Lesquelles |
|---|---|---|
| `unsupported_ability` · `would_instead:die:optional` | 4 | The Boss ×3, Unlicensed Armory |
| `targeting_effect` · `place_in_zone:filter:tags` | 3 | Swift Scout ×3 |
| `trigger_subject_unknown` · `filtered/unrecorded` | 3 | Nine-Tailed Fox ×3 |
| `unsupported_node` · `choice:mode:1:unsupported_effect:move:from:base` | 3 | Unforgiven ×3 |
| `unsupported_ability` · `static:target:each:any` | 2 | Trifarian War Camp, Windswept Hillock |
| `unsupported_effect` · `optional:play:spell` | 2 | Kai'Sa, Evolutionary ×2 |
| `targeting_effect` · `kill:determiner:any` | 1 | Fox-Fire |
| `unsupported_ability` · `additional_cost:optional:spend_buff:cost_modifier` | 1 | Kraken Hunter |
| `unsupported_ability` · `static:granted_permission:hide_additional_card_here` | 1 | Bandle Tree |
| `unsupported_ability` · `static:victory_score_modifier` | 1 | Aspirant's Climb |
| `unsupported_effect` · `gain_control:on_chain` | 1 | Mystic Reversal |
| `unsupported_effect` · `optional:return:to:champion_zone` | 1 | Hallowed Tomb |
| `unsupported_effect` · `win_game` | 1 | The Grand Plaza |
| `unsupported_field` · `reveal.target:zone:owner:target_binding` | 1 | Blind Fury |
| `unsupported_field` · `reveal.target:zone:rune_deck` | 1 | Twisted Fate, Gambler |
| `unsupported_node` · `activate_triggers` | 1 | Reckoner's Arena |
| `unsupported_node` · `for_each:reference:all_opponents` | 1 | King's Edict |
| `unsupported_node` · `for_each:reference:each_player` | 1 | Divine Judgment |
| `unsupported_node` · `modifier:duration:this_combat` | 1 | Fortified Position |
| `unsupported_node` · `modifier:operation:grant_permission` | 1 | Guerilla Warfare |
| `unsupported_trigger` · `ordinal:filtered_subject:location` | 1 | The Dreaming Tree |

#### SFD — 100 refusées, 70 motifs (les 15 premiers)

| Motif (`refusal` · `detail`) | Cartes | Lesquelles |
|---|---|---|
| `unsupported_trigger_restriction` · `participant` | 5 | Aphelios, Exalted ×3, Jax, Unrelenting ×2 |
| `unsupported_ability` · `activated:use_restriction:event_occurred` | 4 | Emperor of the Sands ×2, Prodigal Explorer ×2 |
| `unsupported_ability` · `additional_cost:optional:exhaust` | 3 | Bard, Mercurial ×3 |
| `unsupported_ability` · `would_instead:die:condition` | 3 | Soraka, Wanderer ×3 |
| `unsupported_keyword` · `unique` | 3 | Forgefire Cape, Rabadon's Deathcrown, Shurelya's Requiem |
| `targeting_effect` · `optional:exhaust:determiner:self` | 2 | Blade Dancer ×2 |
| `targeting_effect` · `optional:move:determiner:any` | 2 | Azir, Sovereign ×2 |
| `unsupported_ability` · `activated:use_restriction:once_per_turn` | 2 | Azir, Ascendant ×2 |
| `unsupported_ability` · `static:condition:resource_spent:power` | 2 | Sivir, Mercenary ×2 |
| `unsupported_ability` · `static:cost_modifier:appliesTo:optional_additional_costs_paid` | 2 | Ezreal, Prodigy ×2 |
| `unsupported_ability` · `static:cost_modifier:condition:existence` | 2 | Marai Spire, Ornn's Forge |
| `unsupported_ability` · `static:cost_modifier:countedBy:event_count` | 2 | Battering Ram, Needlessly Large Yordle |
| `unsupported_ability` · `static:cost_modifier:reduction:choice` | 2 | Irelia, Graceful ×2 |
| `unsupported_ability` · `static:permission:duration:while_condition` | 2 | Renata Glasc, Mastermind ×2 |
| `unsupported_ability` · `static:target:zone` | 2 | Jax, Unmatched ×2 |

#### UNL — 119 refusées, 90 motifs (les 15 premiers)

| Motif (`refusal` · `detail`) | Cartes | Lesquelles |
|---|---|---|
| `targeting_effect` · `cost_gated:resolution:then:ready` | 3 | Piltover Enforcer ×3 |
| `unsupported_ability` · `static:level:target:each` | 3 | Wuju Master ×3 |
| `unsupported_effect` · `replace` | 3 | Green Father ×3 |
| `unsupported_node` · `conditional:existence:zone:banishment` | 3 | Virtuoso ×3 |
| `unsupported_node` · `create_token:battlefield` | 3 | Baron Nashor ×3 |
| `unsupported_node` · `optional:discard:suspends` | 3 | Deceiver ×3 |
| `unsupported_trigger` · `role:self_or_teammate` | 3 | Gloomist ×3 |
| `targeting_effect` · `choose:unrecorded_restriction` | 2 | Moonfall, Smoke and Mirrors |
| `trigger_subject_unknown` · `any/unrecorded` | 2 | Vex, Apathetic ×2 |
| `trigger_subject_unknown` · `filtered/unrecorded` | 2 | Pyke, Returned ×2 |
| `trigger_subject_unknown` · `self/unrecorded` | 2 | Lillia, Fae Fawn ×2 |
| `unsupported_ability` · `replacement:entered_board:condition:event_occurred` | 2 | Shadow Watcher, Towering Pairofant |
| `unsupported_ability` · `static:cost_gated` | 2 | Jhin, Meticulous Killer ×2 |
| `unsupported_ability` · `static:lethal_damage_override` | 2 | Elder Dragon ×2 |
| `unsupported_ability` · `static:target:each:any` | 2 | Black Flame Altar, Brush |

#### VEN — 102 refusées, 79 motifs (les 15 premiers)

| Motif (`refusal` · `detail`) | Cartes | Lesquelles |
|---|---|---|
| `targeting_effect` · `choose:unrecorded_restriction` | 3 | Decree of Focus, Rebuttal, Resonating Strike |
| `unsupported_ability` · `static:empowered:target:each` | 3 | Aurok General, Mel, Newly Awakened ×2 |
| `unsupported_node` · `conditional:event_occurred:card_played` | 3 | Crumbling Sands, Swain, Visionary ×2 |
| `unsupported_node` · `conditional:then:create_object` | 3 | Zed, From the Shadows ×3 |
| `unsupported_trigger` · `filter.namedConditions:is_at_my_battlefield` | 3 | Nasus, Guardian of Knowledge ×3 |
| `unemitted_event` · `ability_activated` | 2 | Curator of the Sands ×2 |
| `unsupported_ability` · `static:cost_modifier:filter:hasKeywordIds` | 2 | Mystic Vortex, Stargazer |
| `unsupported_ability` · `static:empowered:activated` | 2 | Defender of Tomorrow ×2 |
| `unsupported_ability` · `static:empowered:replacement` | 2 | Gangplank, Naval ×2 |
| `unsupported_ability` · `static:granted_permission:be_empowered_again` | 2 | Kayle, Justified ×2 |
| `unsupported_ability` · `static:operation:ignore_keyword` | 2 | Dune Surfer, Heisho, Shell of the World |
| `unsupported_ability` · `static:target:self` | 2 | Disciple of Shen, Repair Specialist |
| `unsupported_effect` · `move:to:battlefield:ref:location_of_binding` | 2 | Zed, Without a Sound ×2 |
| `unsupported_keyword` · `grant_keyword:flow` | 2 | Kennen, Storm of Shuriken ×2 |
| `unsupported_node` · `conditional:named:is_your_turn` | 2 | Rogue Assassin ×2 |

<a id="batteries-158-fin"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **3 796 tests, OK** (3 notices PHPUnit préexistantes) — 3 787 avant ; `make test-suites-check` vert |
| `make stan`, `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make db-e2e` puis `make js-e2e` | **68 passed** |
| `make docs-check`, `make rules-check`, `make moteur-check GAME=riftbound` | verts ; `make moteur-index`, `make rules-index GAME=riftbound` (144 citations vers un numéro inexistant, inchangé), `make measures-index` régénérés ; `riftbound:ast:generate` puis `riftbound:index:build` rejoués |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md` — `#des-buffs-depenses`, `#un-montant-choisi` (neuves) ;
- `…/07-etat-dentree-replacement-retardees.md` — `#sauf-si` (neuve) ;
- `…/12-montants-derives.md` — `#tant-que-je-suis-mighty` (neuve) ;
- `…/17-sujet-des-declenchements.md` — `#sans-ce-tag`, `#mighty`, `#depuis-le-trash` (neuves) ;
- `…/19-play-en-resolution.md` — `#banir-puis-jouer-en-deux-noeuds` (neuve) ;
- `src/Plugin/Riftbound/.agent/plateau.md` — deux remontées consignées : `#un-montant-au-navigateur`,
  `#decliner-une-defausse-de-base-au-navigateur` ;
- `src/Plugin/Riftbound/.agent/database.md` — **rien** (aucun schéma) ;
- `.agent/*.md` racine (`@`-importés) : **rien**.
