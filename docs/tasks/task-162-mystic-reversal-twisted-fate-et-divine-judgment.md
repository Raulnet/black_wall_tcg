# Task 162 — Mystic Reversal (le contrôle d'un sort et les nouveaux choix), Twisted Fate (les Reflexive Triggers), Divine Judgment (chaque joueur garde deux de chaque)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 21 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-25 (plan 26, quatrième task)**, part au merge de la 161. Les trois textes
d'OGN que chaque task précédente a laissés parce que chacun demande une **mécanique de Chain** que
le moteur n'a pas. Trois textes, trois mécaniques, probablement trois ADR : c'est la task la plus
lourde du plan, et elle finit OGN. Règles relues dans le texte, à confirmer au `grep`. Aucune n'est
dans une liste du corpus.

## Le fait — RELEVÉ (main `14439c8d`, OGN 32)

| Carte | Rang | Refus | Détail |
|---|---|---|---|
| Mystic Reversal | 080 | `unsupported_effect` | `gain_control:on_chain` |
| Twisted Fate, Gambler | 200 | `unsupported_field` | `reveal.target:zone:rune_deck` (la 155 : Reflexive Triggers) |
| Divine Judgment | 244 | `unsupported_node` | `for_each:reference:each_player` |

## 1. Mystic Reversal — « *Gain control of a spell. You may make new choices for it* » (191.2, 191.2.a-c, 751, 752.1, 752.2, 753, 753.1, 754, 755)

Une Reaction qui cible un **sort sur la Chain** (355.9.a : un item de la Chain peut être cible) et en
change le contrôleur (191.2 : le contrôleur d'un sort choisit cibles et modes) — donc l'item porte un
contrôleur qui peut différer de celui qui l'a joué, et c'est **lui** qui résoudra les « you ». Puis
« new choices » : 752.1 énumère ce qui se refait (lieu de jeu, modes, destinations, **cibles**) et
752.2 ce qui ne se refait pas (les « as you play » et les coûts additionnels optionnels) ; 753 : tout
sous-ensemble, jamais vers un état illégal ; 754 : une nouvelle cible déclenche ses Targeting
Effects ; 755 : aucun coût nouveau. C'est un **arrêt** (le nouveau contrôleur décide) et une
**réécriture des choix d'un item** (`ChainItem::$choices`, la 156). `ExecutableEffect::GainControl`
existe pour des permanents : le refus `on_chain` dit qu'il ne sait pas viser un item. **⚖️ n°1** —
**A**, l'item porte `controllerSeat` (schéma + ADR) et un arrêt `new_choices` qui rejoue la
finalisation des choix listés en 752.1 sur l'offre courante ; B, refuser « new choices » et ne faire
que le contrôle (le moteur ferait **moins** que la carte : permis par la doctrine, mais alors la
carte n'entre pas — la couverture refuse ce qui ment). A, et si la finalisation ne se rejoue pas
proprement, l'agent le dit et la carte reste refusée **par son nom**.

## 2. Twisted Fate — « *Do one of the following based on its domain* » (387, 387.1, 387.1.b, 387.2, 388, 388.1, 388.2, 424, 161.2.b)

387 : un Reflexive Trigger **crée un ou plusieurs Chain Items** quand sa condition est remplie ;
387.1.b : « *Do one of the following* » et l'effet dit **lequel** ; 388.1 : l'item créé est un Pending
Item, ajouté par les étapes de la 398 ; 388.2 : plusieurs items sont créés dans l'ordre. Donc : l'Attack
Trigger de Twisted Fate résout `reveal` (424, du Rune Deck — la lecture de zone que la 155 a nommée)
puis `recycle` (161.2.b : au Rune Deck), puis **pose un nouvel item** dont l'effet est la branche du
domaine révélé — programmatiquement choisi (355.10.d), donc **pas** une décision de siège, mais un
item de plus que l'adversaire peut **répondre** (la fenêtre que la 155 refusait de fermer). Trois
branches écrites (deal split, draw, stun). Ce qu'il faut : un `ExecutableEffect` « pose un Pending
Item dérivé » et la forme d'item qu'il produit (source = la carte, contrôleur = le sien, 191.4.a).
**⚖️ n°2** — schéma : **A**, un item de Chain gagne une origine `reflexive_of: {itemId, branche}`
(ADR) ; l'ordre de la 388.2 pour N items. A. Une fois écrit, les autres « Do this / Do one of the
following » du corpus (à relever : `grep -l 'Do one of the following\|Do this' cards.normalized.json`)
entrent ou se nomment.

## 3. Divine Judgment — « *Each player chooses 2 units, 2 gear, 2 runes, and 2 cards in their hands. Recycle the rest* » (411.1, 355.10.e, 416, 355.13)

Quatre populations par joueur, chacune « garde 2, recycle le reste » : la forme de `each_seat_choice`
(154) avec **quatre questions par siège** (ou une question à quatre volets), `up to 2` par
population (355.13 — moins si moins), et le `recycle` du complément (416 ; les runes retournent au
Rune Deck, 161.2.b ; les cartes de la main au Main Deck). Le lanceur choisit aussi. L'ordre des
sièges : à partir du lanceur (pas « next player » ici). Ce qui manque est la **référence
`each_player`** du `for_each` (154 a fait `each_seat_choice` pour une population par siège ; ici
quatre) et le complément d'une sélection (« the rest ») sur des zones différentes. Pas de schéma
attendu si les questions s'enchaînent dans l'arrêt existant.

## Ce qui existe (fichiers)

- `Game/Chain/ChainItem` (`$choices`, contrôleur ?), `RiftboundChainView.php`, `Game/Effect/ExecutableEffect.php`
  (`GainControl`), `RiftboundChoiceActions.php`, `RiftboundTargetChoice`, `RiftboundModeChoice.php`,
  `RiftboundLocationChoice.php` (les choix de finalisation, à rejouer) ;
- `Game/Trigger/*` (Attack Triggers, pose d'un Pending Item — 398), `Ast/Grammar/EffectWrapperParser.php`
  (`Reflexive`), `Game/Action/Reveal`, `Game/Action/Recycle` (`runeToRuneDeck`, 156) ;
- `Game/Play/EachSeatDesignation.php`, `RiftboundEachSeatChoice.php`, `PoolSelection`.

## Tranches

- **T1** — Divine Judgment (n°3).
- **T2** — Twisted Fate (n°2, ⚖️ n°2 en A, schéma + ADR) ; puis le relevé des autres « Do this /
  Do one of the following » du corpus, entrés ou nommés.
- **T3** — Mystic Reversal (n°1, ⚖️ n°1 en A, schéma + ADR ; refus nommé si la finalisation ne se
  rejoue pas).
- **T4 — la mesure** : couverture globale ET par Set ; Lux/Garen identique attendu ; une paire
  Twisted Fate n'existe pas au corpus : tests de moteur, un plateau pré-monté pour Mystic Reversal
  (geste joueur : répondre à un sort adverse) ; `make db-e2e`, `make js-e2e`, indices ; **le relevé
  par Set complet** de fin de plan (SFD entier par motif, cartes nommées : le plan 27 se cadre dessus).

## Sortie attendue

−3 textes OGN (3 impressions) : **OGN → 0**, publié tel quel s'il reste une carte refusée par son
nom ; deux schémas probables.

## Livrée

Worktree `agent-task-162`, commits `Task-162 T1` → `T5`, **opus-moteur**, 2026-09-29. **OGN : 3 → 0 refusée.**

- **T1** — `Divine Judgment` : le `for_each` sur `each_player` et ses quatre `recycle` « *the rest* »
  compilent en UN pas `EachSeatKeepsInstruction` (`EachSeatKeepsShape`) ; chaque siège GARDE parmi SES
  objets, dans l'ordre du tour à partir du Turn Player (303.2.a), une population puis l'autre, un objet à
  la fois (`kept:{rang}:{siège}:{population}:{n}`, `PlayCard` `#chaque-siege-garde`) ; une population qui
  n'a pas plus d'objets que son nombre est gardée entière sans question (359.3.e.11) ; la main se choisit
  en privé (108.7, `RiftboundEachSeatChoice` `#une-main-gardee`) ; le reste est recyclé à son propriétaire
  (416.1.c) — les runes sous le Rune Deck (416.1.b), le Board et la main sous le Main Deck en un acte par
  propriétaire (416.5, `#le-reste-ensemble`). **Générique** : `Cataclysmic Duel` (VEN, « *Each player
  chooses a unit they control. Kill the rest* ») entre par la même forme.
- **T2** — `Twisted Fate, Gambler` : un **Reflexive Trigger** (387, 387.1.b, 388.1, 401.2). Le `reveal`
  du dessus du Rune Deck, le `recycle` et le `domain_branch` compilent en UN pas
  `ReflexiveTriggerInstruction` (`RiftboundEffectCompiler` `#la-branche-reflexe`), chaque branche aplatie
  à part ; à la résolution la rune est révélée (424), recyclée (416.1.b), son domaine imprimé
  (`PrintedCharacteristics::domainsOf()`, nouveau) choisit la branche (355.10.d), posée comme un NOUVEL
  item Pending de la même capacité au-dessus de l'item qui résout — `ChainProcess::resolve()` retire
  désormais l'item qui a résolu par son identité (`#la-branche-au-dessus`). La branche est finalisée par le
  chemin de toute capacité déclenchée (402.2 : la cible de `[Order]`, celle de `[Fury]`), et l'adversaire
  peut y répondre. Schéma 1.68, `ChainItem::$reflexiveBranch` ([ADR 0099](../adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md)).
  **Relevé** : aucun autre « *Do one of the following* » ni « *Do this* » au corpus.
- **T3** — `Mystic Reversal` : « *Gain control of a spell* » vise la Chain (355.9.a.2) et transfère le
  contrôle de l'ITEM (`EffectExecutor` `#le-controle-dun-sort`, `ChainItem::transferControl()`) ; le
  siège qui l'a JOUÉ reste celui du `card_played` de sa résolution (`playedBy`, 419.4.a). « *You may make
  new choices for it* » est l'arrêt `new_choices` (`NewChoicesInstruction` `#un-arret-par-rang`,
  `SuspensionStage::NewChoices`) : les cibles de l'item sont défaites (`ChainItem::forgetTargets()`, la
  seule exception à la 355.15, que la 751 ouvre) puis reposées par la question de cible de la
  finalisation (`RiftboundTargetChoice` `#nouveaux-choix`, attente `target`), sans coût (755), « garder »
  en queue de chaque rang (753, `target:{rang}:keep`) ; un rang sans autre candidate est gardé sans
  question (753.2) ; une cible nouvelle crie `chosen` (754). Schéma 1.68 complété (`playedBy`, `stage:
  new_choices`, même ADR 0099).
- **T4** — la mesure (ci-dessous), dont le relevé par Set complet de fin de plan.
- **T5** — la documentation.

### Écarts au cadrage, nommés

1. **Numéros corrigés** : le « *moins si moins* » de `Divine Judgment` n'est pas la 355.13 (« *any number* /
   *up to* », que la carte n'écrit pas) mais la **359.3.e.11** (suivre une instruction autant que
   possible) ; « *un item de la Chain peut être cible* » est la **355.9.a.2** plutôt que la 355.9.a.
2. **`Divine Judgment` part du Turn Player (303.2.a), pas « du lanceur »** : la carte n'a ni `[Action]` ni
   `[Reaction]`, donc son lanceur EST le Turn Player — les deux lectures coïncident, la règle citée est la
   303.2.a.
3. **« *2 units, 2 gear, 2 runes* » se lit « les siens »** : l'artefact ne porte le possessif (« *their* »)
   que sur la main ; `EachSeatKeepsShape` `#leurs-objets` lit les quatre populations comme les objets du
   siège qui choisit — garder l'unité d'un autre ne servirait qu'à perdre la sienne, et « *the rest* » est
   le même ensemble. Une LECTURE, nommée ; un contrôleur écrit autre refuse par son nom.
4. **Plusieurs runes recyclées ensemble rentrent dans l'ordre de la Base** : la 416.5.a laisse cet ordre à
   leur propriétaire, une décision que ce moteur ne pose pas (la stance de `Recycle`
   `#une-rune-sous-son-deck`).
5. **⚖️ n°2, `reflexive_of: {itemId, branche}`** : ce moteur n'a pas d'identifiant d'item de la Chain, et
   l'item d'origine a résolu quand la branche est finalisée ; ce qui l'identifie encore est son ADRESSE
   (source, section, rang de capacité), que l'item créé recopie. Le champ nouveau est donc la seule
   branche, `reflexiveBranch`. L'ordre de la 388.2 pour N items n'a pas d'occupant.
6. **La pose n'est pas un `ExecutableEffect`** (le cadrage disait « *un `ExecutableEffect` "pose un Pending
   Item dérivé"* ») : c'est une instruction (`CompiledInstruction`), comme `ForEachInstruction`, parce
   qu'elle porte ses branches ; et elle ne lit que le dessus d'un **Rune Deck**, la seule forme du corpus.
   Elle est le DERNIER pas de sa capacité (`reflexive:not_last`, la 401.2 la fait attendre la fin de la
   résolution) ; une carte, une capacité activée ou une capacité à coût de base qui en porterait une
   refuse par son nom (`reflexive:not_triggered`, `reflexive:base_cost`) — aucun texte du corpus.
7. **« *all OTHER enemy units here* » (branche `[Fury]`)** : la grammaire écrit `excludes: {role: self}`
   (la source), qui sur une population ENNEMIE n'exclut rien — l'unité désignée aurait pris 2 puis 1. Le
   compilateur réécrit l'exclusion vers l'objet désigné juste avant (`OtherThanTheDesignatedShape`,
   355.9.b), la stance de `#le-referent-est-une-designation` ; la grammaire ne bouge pas, et c'est la
   seule paire de ce genre au corpus.
8. **⚖️ n°1, `controllerSeat`** : l'item portait déjà `controllerIndex` ; il cesse d'être `readonly` (un
   seul écrivain), et ce que le schéma apprend à porter est l'autre moitié — le siège qui a JOUÉ
   (`playedBy`).
9. **Les MODES ne se refont pas** (752.1 les liste) : le mode choisi est gardé, seules ses cibles se
   refont. Les Locations (355.2) ne concernent que les permanents, et les destinations d'un sort se
   choisissent à sa résolution (449.1), donc par son contrôleur du moment.
10. **« *You may* » ne pose pas de oui/non** : ne rien refaire est le sous-ensemble vide de la 753, donc
    « garder » à chaque rang EST décliner — un arrêt de moins. Un siège CPU répond par sa politique de
    cible, « garder » étant en queue de l'offre (comme le `done` de la 355.13).
11. **`Rebuttal`** (ven-152-166, « *gain control of it and you may make new choices for it* ») garde son
    refus d'AMONT, `choose:unrecorded_restriction` : le moteur sait désormais faire sa seconde moitié.
12. **Aucun plateau `app:e2e:stage`** pour `Mystic Reversal` : aucune des listes ne porte la carte ; le
    geste joueur (répondre à un sort adverse, en refaire la cible) est rejoué par `POST /action` sur un
    plateau monté dans le test (`GameSessionMysticReversalTest`), la forme de la task-161.
13. **L'écart de grammaire de la 161** (la branche générique de Choose laisse tomber la fin d'une phrase
    dont l'objet ne se lit pas) **n'a pas été croisé** sur ces trois cartes : leurs artefacts portent
    chaque clause.
14. **Un seul schéma pour la task, 1.68**, pour les deux ⚖️ — la forme de la 160.

## Mesures

<a id="couverture-162"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`main` `60203530`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 165 / 695 / 320 | **168 / 696 / 316** |
| refusées OGN / OGS / SFD / UNL / VEN | 3 / 0 / 95 / 119 / 103 | **0 / 0 / 95 / 119 / 102** |

| Carte | avant | après |
|---|---|---|
| `Divine Judgment` (ogn-244-298) | `for_each:reference:each_player` | **entre** (T1) |
| `Cataclysmic Duel` (ven-090-166) | `for_each:reference:each_player` | **entre** (T1, générique) |
| `Twisted Fate, Gambler` (ogn-200-298) | `reveal.target:zone:rune_deck` | **entre** (T2) |
| `Mystic Reversal` (ogn-080-298) | `gain_control:on_chain` | **entre** (T3) |

**−3 textes OGN (3 impressions) : OGN 3 → 0**, la sortie attendue ; **VEN 103 → 102** par `Cataclysmic Duel`.
Aucune carte ne change de nom de refus. `Safety Inspector` (unl-164-219) garde `for_each:reference:each_player`
(« *each player must kill one of their units* » : un `kill` par siège, pas « *the rest* ») ; `Rebuttal` garde
`choose:unrecorded_restriction`.

<a id="releve-par-set-162"></a>
### Le relevé par Set de fin de plan 26 — refusées par motif (`refus · deux premiers segments du détail`)

SFD entier, cartes nommées (le plan 27 se cadre dessus) ; UNL et VEN par motif, les motifs à une carte
comptés ensemble. Rejouer : `docker compose exec -T php php var/set-coverage.php`, puis grouper `var/set-coverage.json`.

#### OGN — 353 cartes : 84 jouables avec effet / 269 sans effet / 0 refusées

#### OGS — 24 cartes : 9 jouables avec effet / 15 sans effet / 0 refusées

#### SFD — 287 cartes : 29 jouables avec effet / 163 sans effet / 95 refusées

| Motif | Cartes | Détail exact |
|---|---|---|
| `unsupported_ability · static:cost_modifier` | 9 — `Battering Ram`, `Ezreal, Prodigy` ×2, `Irelia, Graceful` ×2, `Jaull-Fish`, `Marai Spire`, `Needlessly Large Yordle`, `Ornn's Forge` | `static:cost_modifier:appliesTo:optional_additional_costs_paid`, `static:cost_modifier:condition:existence`, `static:cost_modifier:countedBy:event_count`, `static:cost_modifier:filter:namedConditions`, `static:cost_modifier:reduction:choice` |
| `unsupported_ability · activated:use_restriction` | 6 — `Azir, Ascendant` ×2, `Emperor of the Sands` ×2, `Prodigal Explorer` ×2 | `activated:use_restriction:event_occurred`, `activated:use_restriction:once_per_turn` |
| `unsupported_trigger_restriction · participant` | 5 — `Aphelios, Exalted` ×3, `Jax, Unrelenting` ×2 | `participant` |
| `unsupported_ability · static:condition` | 4 — `Forge of the Fluft`, `Sivir, Mercenary` ×2, `Svellsongur` | `static:condition:existence`, `static:condition:named:is_attached`, `static:condition:resource_spent:power` |
| `unsupported_ability · static:permission` | 4 — `Forgotten Monument`, `Renata Glasc, Mastermind` ×2, `Tianna Crownguard` | `static:permission:duration:until_turn`, `static:permission:duration:while_condition`, `static:permission:score_points` |
| `targeting_effect · conditional:then` | 3 — `Blast Corps Cadet`, `Frostcoat Cub`, `Zaun Punk` | `conditional:then:deal_damage`, `conditional:then:kill`, `conditional:then:modifier:might:decrease:this_turn` |
| `unsupported_ability · additional_cost:optional` | 3 — `Bard, Mercurial` ×3 | `additional_cost:optional:exhaust` |
| `unsupported_ability · static:target` | 3 — `Ancient Warmonger`, `Jax, Unmatched` ×2 | `static:target:self`, `static:target:zone` |
| `unsupported_ability · would_instead:die` | 3 — `Soraka, Wanderer` ×3 | `would_instead:die:condition` |
| `unsupported_keyword · unique` | 3 — `Forgefire Cape`, `Rabadon's Deathcrown`, `Shurelya's Requiem` | `unique` |
| `targeting_effect · choose:filter` | 2 — `Angle Shot`, `Strike Down` | `choose:filter:controllerRef`, `choose:filter:namedConditions:is_attached` |
| `targeting_effect · cost_gated:resolution` | 2 — `Jayce, Man of Progress`, `Pickpocket` | `cost_gated:resolution:kill:unrecorded_restriction`, `cost_gated:resolution:then:play` |
| `targeting_effect · optional:exhaust` | 2 — `Blade Dancer` ×2 | `optional:exhaust:determiner:self` |
| `unsupported_effect · move:to` | 2 — `Akshan, Mischievous`, `Temptation` | `move:to:base:owner:controller`, `move:to:battlefield:chosen` |
| `unsupported_keyword · grant_keyword:accelerate` | 2 — `Rek'Sai, Breacher` ×2 | `grant_keyword:accelerate` |
| `unsupported_node · conditional:look_back` | 2 — `Lonely Poro`, `Unsung Hero` | `conditional:look_back` |
| `unsupported_node · cost_gated:optional` | 2 — `Rumble, Hotheaded` ×2 | `cost_gated:optional:recycle` |
| `unsupported_node · keyword_value` | 2 — `Lucian, Gunslinger` ×2 | `keyword_value` |
| `unsupported_node · modifier:amount` | 2 — `Against the Odds`, `Deathgrip` | `modifier:amount:binary`, `modifier:amount:stat_ref` |
| `unsupported_node · optional:deal_damage` | 2 — `Sivir, Ambitious` ×2 | `optional:deal_damage` |
| `unsupported_trigger · role:self_or_teammate` | 2 — `Chem-Baroness` ×2 | `role:self_or_teammate` |
| `targeting_effect · counter:filter` | 1 — `Not So Fast` | `counter:filter:includesAbilities` |
| `targeting_effect · counter:reference` | 1 — `Riposte` | `counter:reference` |
| `targeting_effect · delayed:applied` | 1 — `Rally the Troops` | `delayed:applied:buff:determiner:self` |
| `targeting_effect · excludes:self` | 1 — `Piercing Light` | `excludes:self:on_spell` |
| `targeting_effect · modifier:filter` | 1 — `Danger Zone` | `modifier:filter:no_type` |
| `targeting_effect · ready:determiner` | 1 — `Guards!` | `ready:determiner:self` |
| `targeting_effect · ready:filter` | 1 — `Bubble Bot` | `ready:filter:no_type` |
| `unemitted_event · ability_activated` | 1 — `Prize of Progress` | `ability_activated` |
| `unsupported_ability · activated_cost:banish` | 1 — `The Zero Drive` | `activated_cost:banish` |
| `unsupported_ability · replacement:entered_board` | 1 — `Xin Zhao, Vigilant` | `replacement:entered_board:condition:zone:base` |
| `unsupported_ability · replacement:reveal` | 1 — `Void Hatchling` | `replacement:reveal` |
| `unsupported_ability · static:action` | 1 — `Legion Quartermaster` | `static:action` |
| `unsupported_ability · static:operation` | 1 — `Gearhead` | `static:operation:double_attribute` |
| `unsupported_effect · optional:detach` | 1 — `Veiled Temple` | `optional:detach` |
| `unsupported_effect · optional:play` | 1 — `Rell, Magnetic` | `optional:play:from:unrecorded` |
| `unsupported_effect · return:to` | 1 — `Beast Below` | `return:to:hand:owner:foreign_binding` |
| `unsupported_effect · swap_values` | 1 — `Switcheroo` | `swap_values` |
| `unsupported_field · attach:target` | 1 — `Grandmaster at Arms` | `attach.target:determiner:a` |
| `unsupported_field · draw:target` | 1 — `Called Shot` | `draw.target` |
| `unsupported_field · optional:attach` | 1 — `Relentless Pursuit` | `optional:attach` |
| `unsupported_keyword · delayed:applied` | 1 — `Temporal Portal` | `delayed:applied:grant_keyword:repeat` |
| `unsupported_node · choice:mode` | 1 — `Royal Entourage` | `choice:mode:0:targeting_effect:ready:no_target` |
| `unsupported_node · cost_gated:sequence` | 1 — `Ancient Henge` | `cost_gated:sequence:resource` |
| `unsupported_node · count:filter` | 1 — `Seat of Power` | `count:filter:type:battlefield` |
| `unsupported_node · delayed:scope` | 1 — `Fizz, Trickster` | `delayed:scope:none` |
| `unsupported_node · each_player_optional` | 1 — `Card Sharp` | `each_player_optional` |
| `unsupported_node · modifier:operation` | 1 — `Kato the Arm` | `modifier:operation:become_copy_of` |
| `unsupported_node · repeat:times` | 1 — `Arise!` | `repeat:times:for_each` |
| `unsupported_node · would_instead` | 1 — `Counter Strike` | `would_instead` |
| `unsupported_trigger · direction:from` | 1 — `Harpoon Squad` | `direction:from:location:battlefield` |

#### UNL — 288 cartes : 25 jouables avec effet / 144 sans effet / 119 refusées

| Motif | Cartes |
|---|---|
| `unsupported_ability · static:level` | 8 |
| `unsupported_node · conditional:existence` | 4 |
| `targeting_effect · cost_gated:resolution` | 3 |
| `unsupported_ability · replacement:entered_board` | 3 |
| `unsupported_effect · replace` | 3 |
| `unsupported_node · create_token:battlefield` | 3 |
| `unsupported_node · optional:discard` | 3 |
| `unsupported_trigger · role:self_or_teammate` | 3 |
| `targeting_effect · choose:filter` | 2 |
| `targeting_effect · choose:unrecorded_restriction` | 2 |
| `targeting_effect · conditional:then` | 2 |
| `trigger_subject_unknown · any/unrecorded` | 2 |
| `trigger_subject_unknown · filtered/unrecorded` | 2 |
| `trigger_subject_unknown · self/unrecorded` | 2 |
| `unsupported_ability · additional_cost:mandatory` | 2 |
| `unsupported_ability · additional_cost:repeat` | 2 |
| `unsupported_ability · static:condition` | 2 |
| `unsupported_ability · static:cost_gated` | 2 |
| `unsupported_ability · static:lethal_damage_override` | 2 |
| `unsupported_ability · static:target` | 2 |
| `unsupported_ability · static:trigger_suppressor` | 2 |
| `unsupported_effect · optional:move` | 2 |
| `unsupported_node · choose_option:chosen_option` | 2 |
| `unsupported_node · conditional:comparison` | 2 |
| `unsupported_node · conditional:event_occurred` | 2 |
| `unsupported_node · conditional:look_back` | 2 |
| `unsupported_node · conditional:replaces_previous` | 2 |
| `unsupported_node · create_token:undescribed_might` | 2 |
| `unsupported_trigger · role:self` | 2 |

| *47 motifs à une carte* | 47 |

#### VEN — 228 cartes : 21 jouables avec effet / 105 sans effet / 102 refusées

| Motif | Cartes |
|---|---|
| `unsupported_ability · static:cost_modifier` | 9 |
| `unsupported_ability · static:empowered` | 8 |
| `unsupported_node · cost_gated:optional` | 4 |
| `targeting_effect · choose:unrecorded_restriction` | 3 |
| `targeting_effect · conditional:then` | 3 |
| `unsupported_ability · static:target` | 3 |
| `unsupported_effect · move:to` | 3 |
| `unsupported_node · conditional:event_occurred` | 3 |
| `unsupported_node · conditional:named` | 3 |
| `unsupported_node · conditional:then` | 3 |
| `unsupported_trigger · filter:namedConditions` | 3 |
| `targeting_effect · optional:choose` | 2 |
| `targeting_effect · optional:empower` | 2 |
| `unemitted_event · ability_activated` | 2 |
| `unsupported_ability · replacement:entered_board` | 2 |
| `unsupported_ability · static:granted_permission` | 2 |
| `unsupported_ability · static:operation` | 2 |
| `unsupported_keyword · grant_keyword:flow` | 2 |
| `unsupported_node · choice:mode` | 2 |
| `unsupported_node · marked_damage` | 2 |
| `unsupported_node · modifier:operation` | 2 |
| `unsupported_trigger · alt:0` | 2 |
| `unsupported_trigger · filter:ownedBy` | 2 |


| *33 motifs à une carte* | 33 |

<a id="cpu-162"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`

| Paire | avant (score / pas / gels) | après (score / pas / gels) |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 14-16 / 21 111 / 0 | **14-16 / 21 111 / 0** |
| `Teemo Turbo Tempo` / `Voilbear Dragon Storm` | 8-22 / 19 377 / 0 | **8-22 / 19 377 / 0** |
| `Vex Spiderlings` / `Best Of Ivern Rqutrecht` | 0-30 / 9 279 / 0 | **0-30 / 9 279 / 0** |

**Écart nul sur les trois paires, et il est nommé** : aucune des quatre cartes entrées n'est dans une liste du
corpus, et les deux changements généraux — l'item qui a résolu sort de la Chain par son identité, le
`card_played` d'un sort crié pour qui l'a JOUÉ — rendent la même chose tant qu'aucun item n'est posé au-dessus
d'un item qui résout ni aucun sort volé. **0 gel sur 90 parties.** Le « *avant* » est celui que le cadrage
relève sur `main` `60203530`.

<a id="session-162"></a>
### Le chemin de session et les tests de moteur (plateaux montés dans le test, faute de liste)

| Test | Ce qu'il joue |
|---|---|
| `GameSessionMysticReversalTest` | le siège humain répond à `Blast of Power` du siège CPU par `Mystic Reversal` (`POST /action`), en refait la cible sous l'attente `target` : l'unité adverse meurt, la sienne reste |
| `MysticReversalNewChoicesTest` | le contrôle change, `playedBy` retenu ; recibler, garder, un rang gardé sans question (753.2) ; aller-retour `playedBy` |
| `TwistedFateReflexiveTriggerTest` | `[Mind]` pose un item Pending qui pioche ; `[Order]` demande sa cible à la finalisation ; `[Fury]` : 2 à l'unité désignée, 1 aux AUTRES ennemies d'ici ; `[Calm]` ne pose rien ; aller-retour `reflexiveBranch` |
| `DivineJudgmentAndCataclysmicDuelTest` | garder 2 unités sur 3 puis 2 cartes de main sur 3 (en privé), la population sous son nombre gardée d'office, le reste recyclé — runes au Rune Deck ; `Cataclysmic Duel` tue ce que personne n'a gardé |

<a id="e2e-162"></a>
### Les plateaux pré-montés — `make db-e2e`, `make js-e2e`

**68 passed** (10,2 min), comme à la task-161 : aucune spec ne touche les quatre cartes (aucune liste ne les
porte), et l'écran de l'arrêt `new_choices` est une remontée consignée
(`src/Plugin/Riftbound/.agent/plateau.md#les-nouveaux-choix-au-navigateur`).

<a id="gardes-162"></a>
### Les gardes d'avant de rendre

`make test` **3 857 tests / 61 148 assertions** (3 842 / 61 045 avant, +15 tests) ; `make stan` vert, baseline
inchangée ; `make cs-check` vert ; `make test-suites-check`, `make docs-check`, `make rules-check`,
`make moteur-check GAME=riftbound`, `make check-anchors` verts.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#chaque-siege-garde` et
  `#la-branche-reflexe` (neuves) ; la phrase « *`Twisted Fate` est nommé `reveal.target:zone:rune_deck`* »
  retirée ;
- `…/09-banish-burn-zones-controle.md` — `#le-controle-dun-sort` (neuve), remplace « *ce qui reste refusé :
  `gain_control:on_chain`* » (seule une capacité le garde) ;
- `src/Plugin/Riftbound/.agent/plateau.md` — une remontée consignée : `#les-nouveaux-choix-au-navigateur` ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.68** de la table des versions
  ([ADR 0099](../adr/0099-schema-1-68-la-branche-reflexe-et-le-controle-d-un-sort.md)) ;
- `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md` et `docs/rules-citations.md` régénérés ;
- `.agent/*.md` racine (`@`-importés) : **rien**.

