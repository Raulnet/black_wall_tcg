# Task 150 — un lot regardé PAR CHAQUE JOUEUR puis joué dans l'ordre du tour (Promising Future, 436, 303.2.a), « *the first time a friendly unit dies* » (Wraith of Echoes, 383.1.b), un compte par mot-clef dans un lot RÉVÉLÉ (Teemo, 811.5 — la moitié OGN de la 141), un TOUR SUPPLÉMENTAIRE (Time Warp, 735-738), « *all enemy units in combat* » (Cannon Barrage, 464) et « *if you couldn't channel N* » (Mobilize, Catalyst of Aeons, 430.3) — six textes OGN, `ogn-115` à `ogn-138`

> **⚖️ CONFIRMÉS d'avance par Raulnet le 2026-09-23 (« Ok je confirme, a partout », options A)** — la task s'enchaîne au merge de la précédente sans resolliciter.
>
> *(au cadrage :)* — six ⚖️, recommandations en A ; **un schéma possible** (n°4, la
> file de tours) qui monterait AVEC son ADR. Troisième tranche du plan 24
> ([ADR 0074](../adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md)).

**Cadrée le 2026-09-23, plan 24 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). Zéro JS/CSS. Le règlement cite QUATRE de ces cartes en
exemple : Wraith of Echoes (383.1.b), Time Warp ET Promising Future (738), Catalyst of Aeons (430.5).

## Le fait — RELEVÉ par `var/set-coverage.php` (main `2c088c0e`, 2026-09-23 : 124/594/462, OGN 114)

| Rang | Carte | Texte | Refus | Compagnes / decks |
|---|---|---|---|---|
| 20 | `Promising Future` (ogn-115, spell 5[1]) | *Each player looks at the top 5 cards of their Main Deck, chooses one, then recycles the rest. Starting with the next player, each player plays those cards, ignoring Energy costs.* | `predict.target:zone:owner:target_binding` | decks `Lux Infinite 1`, `Lux Infinite Combo`, `Jayce Aurora Blue 1` |
| 21 | `Wraith of Echoes` (ogn-118, unit 6[1] 5[M]) | *The first time a friendly unit dies each turn, draw 1.* | `ordinal:filtered_subject` | `The Dreaming Tree` (ogn-292) ; deck `Viktor Champion Deck` |
| 22 | `Teemo, Strategist` ×2 (ogn-121, unit 2[1] 2[M]) | *[Hidden] When I defend or I'm played from [Hidden], reveal the top 5 cards of your Main Deck. Deal 1 to an enemy unit here for each card with [Hidden], then recycle them.* | `count:filter:no_type` | `Riven, Shattered` ×2 (ven-041, ven-171), `Teemo` ×2 (sfd-230) ; deck `Teemo Turbo Tempo` |
| 23 | `Time Warp` (ogn-122, spell 10[4]) | *Take a turn after this one. Banish this.* | `unsupported_effect:take_additional_turn` | decks `Kai'Sa Daughter of the Void`, `Orn Power Nexus 9 Seals`, `Lux Infinite 1` |
| 24 | `Cannon Barrage` (ogn-127, spell 2[1], `[Reaction]`) | *Deal 2 to all enemy units in combat.* | `deal_damage:filter:namedConditions:is_in_combat` | decks `Renekton Draft`, `Yi Proving Grounds` |
| 25-26 | `Mobilize` (ogn-134, spell 2) / `Catalyst of Aeons` (ogn-138, spell 4) | *Channel 1 rune exhausted. If you can't, draw 1.* / *Channel 2 runes exhausted. If you couldn't channel 2 runes this way, draw 1.* | `unsupported_node:shortfall` | decks `Baron Do Mf Things`, `Jayce Aurora Blue 1`, `Voilbear Dragon Storm`, `Yi Proving Grounds` |

## 1. Promising Future — le lot de la 136, PAR CHAQUE JOUEUR, puis un `play` par joueur dans l'ORDRE DU TOUR (436.1, 419.3, 303.2.a, 356.1.b.1)

```
303.2.a. If one or more game actions … are activated simultaneously, then Turn Order is referenced
         to organize the sequence of actions, starting with the current Turn Player.
```

`PoolSelection` (136) regarde le dessus du deck du CONTRÔLEUR ; `EffectStep::$byEachSeat` (107)
fait accomplir un pas par chaque siège dans l'ordre du tour ; `LimitedPlayCost` porte « *ignoring
Energy costs* » (356.1.b.1). Ce qui manque est l'assemblage : un lot PAR SIÈGE (chaque joueur
regarde SON deck, choisit, recycle le reste), puis un `play` PAR SIÈGE de la carte QU'IL a retenue,
« *starting with the next player* ». La grammaire écrit le propriétaire de la zone comme une
référence AVANT vers le `choose` (`owner: target_binding pool_selection_1`), ce que `predictCount()`
`:10671-10680` refuse.

**⚖️ n°1 — Option A (recommandée)** : `byEachSeat` s'étend au pas de `PoolSelection` (chaque siège
répond à la question sur SON deck, l'arrêt `Predict` porte déjà le siège demandé — 97), la carte
retenue est figée par siège dans `choices` (`predict:{rang}:{siège}`, opaque), et le pas de `play`
suivant est un `byEachSeat` dont l'ORDRE part du joueur SUIVANT (303.2.a lu avec « *starting with
the next player* » — un drapeau sur le pas, `startsWithNextPlayer`), chaque siège jouant SA carte
depuis le dessus de son deck (419.3, `LimitedPlay` avec `BaseCostWaiver::Energy`). En Duel : deux
regards, deux jeux. Aucun schéma (`choices` opaque). **La référence avant de la grammaire est lue
comme « le lot de ce siège »** ; si elle ne peut pas l'être sans supposer, le refus reste nommé et
c'est la GRAMMAIRE. Option B : nommé.

## 2. Wraith of Echoes — un rang sur un sujet FILTRÉ dont le filtre SURVIT (383.1.b, 189, 1.52)

```
383.1.b. … Example: Wraith of Echoes reads "The first time another friendly unit dies each turn,
         draw 1." …
```

La 137 a fermé la branche « le siège du fait » (`permanent_killed` n'y entre pas : une amie meurt de
l'action d'en face) et a laissé `ordinal:filtered_subject` à « *zéro occupant* » parce que le
registre porte des faits et non les objets « *tels qu'ils étaient* ». Mais ce filtre-ci ne lit que
le CONTRÔLEUR, qui SURVIT au changement de zone (189, `#le-sujet-est-un-objet`) — et le registre
porte l'instance depuis la 1.52 (`eventInstanceId`), retrouvable au Trash.

**⚖️ n°2 — Option A (recommandée)** : le compte de la 383.1 sur un sujet filtré lit le registre, retrouve
chaque instance (Trash compris, 808.1.d.3) et applique le filtre — ADMIS quand le filtre ne porte
que des critères qui survivent (contrôleur, types, tags), REFUSÉ par son nom quand il porte un état
qui tombe (`ordinal:filtered_subject:state` — la 148 donne à `stunned` un instantané, pas aux
autres). Aucun schéma. `The Dreaming Tree` (75) entre ou reste nommé, mesuré.

## 3. Teemo — un compte par MOT-CLEF IMPRIMÉ dans un lot RÉVÉLÉ (811.5, 424, 136) — le ⚖️ n°2 de la 141, confirmé

La 141 (différée, UNL/VEN) a cadré exactement ceci et son ⚖️ n°2 est CONFIRMÉ : « *`DerivedAmountShape`
accepte une population sans type dès qu'un tag, un prédicat d'attache ou un mot-clef imprimé
(`hasKeywordIds`, 811.5) la borne ; le compte de Teemo se fait sur le LOT révélé (`PoolCandidates`)
et non sur le Board* ». Teemo est repris ici À SON RANG (ADR 0074) ; ses deux réimpressions et les
deux Riven (« *for each card with [Hidden]* » aussi) entrent avec lui. **Ce que la 141 garde** : les
occupants UNL/VEN de sa PREMIÈRE moitié (la clause de queue perdue, grammaire) — elle se relit
au merge pour retirer ce que celle-ci a pris.

**⚖️ n°3 — Option A (recommandée)** : telle que la 141 l'écrit. Aucun schéma. Deck `Teemo Turbo
Tempo` pour la mesure.

## 4. Time Warp — une FILE DE TOURS (735-738)

```
735. Certain Game Effects will instruct a player to "take a turn after this." These effects create
     a temporary Additional Turn owned by that player that is inserted into the turn queue after
     the current turn.
737. When an Additional Turn is inserted into this queue, it does not change the Turn Order …
```

`Boardgame::advanceToNextTurn()` `:2469-2478` écrit `turnPlayerIndex = 1 - turnPlayerIndex` : une
alternance codée en dur, aucune file. La 736 décrit une FILE (« *a looping queue of turns* ») et le
docblock de la 317.3 la nomme déjà (« *the next player with their Turn queued* ») sans la porter.

**⚖️ n°4 — Option A (recommandée), SCHÉMA + ADR** : `Boardgame` gagne `additionalTurns[]`, la liste
des tours INSÉRÉS (siège, dans l'ordre d'insertion — 738 : deux Time Warps = deux tours), consommée
en tête par `advanceToNextTurn()` avant l'alternance ; la lecture d'un payload antérieur est EXACTE
(« aucun tour n'a été inséré »). `ExecutableEffect::TakeAdditionalTurn` (735) insère pour le
contrôleur ; « *Banish this* » est la 94. La 485.7 (la rune du second joueur) ne joue qu'au premier
tour du match et ne se rejoue pas. Un test tient l'exemple de la 738 en Duel (A, A*, B). Option B :
nommé — trois listes le jouent, dont `Orn Power Nexus 9 Seals`, une paire de mesure.

## 5. Cannon Barrage — « *in combat* » comme FILTRE d'une population (464.2.c.3, 344.1, 323.2)

`SourceIsInShowdown(combatOnly)` sait répondre « *suis-je en combat* » pour une SOURCE (118) : être
au Battlefield contesté du Combat courant. `TargetState` (huit valeurs stockées) ne porte pas
`is_in_combat`, et ne doit pas : ce n'est pas un état stocké mais une DÉRIVATION (la Location + le
Showdown ouvert), la doctrine de `#letat-dun-objet`.

**⚖️ n°5 — Option A (recommandée)** : `TargetRequirement` gagne `inCombat` (464.2.c.3 — une unité
au Battlefield du Combat courant portant la désignation Attacker ou Defender), lu par le même
prédicat que `SourceIsInShowdown` appliqué à chaque candidate, dans `admits()` et `BoardPopulation`.
Hors Combat, la population est VIDE et le sort fait « rien » (359.3.e.6) ; en Reaction pendant un
Combat, c'est le cas d'usage. Aucun schéma. Deck `Renekton Draft` pour la mesure (la paire de la 147).

## 6. Mobilize / Catalyst of Aeons — « *if you couldn't* » : le RÉSULTAT d'un pas antérieur (430.3, 430.5)

```
430.3. If there aren't sufficient runes in the Rune Deck, channel as many as possible.
430.5. … e.g., "Channel 2 runes exhausted. If you couldn't channel 2 runes this way, draw 1."
```

`Channel` (107) channelle ce qu'il peut ; « *if you couldn't* » compare le DEMANDÉ au FAIT. Le nœud
`shortfall` n'a aucune branche dans `flattenInto()`, et `CompiledEffect` `#plat` le nomme hors
périmètre. Rien ne suspend entre les deux pas (un Channel ne pose aucune question, un Draw non plus),
donc le résultat du premier vit le temps de la résolution — TRANSITOIRE, jamais sérialisé (la
stance de `#la-case-davant`).

**⚖️ n°6 — Option A (recommandée)** : `shortfall` compile en DEUX pas — l'action, puis un pas
conditionné par `shortfallOf: {rang}` — et `EffectExecutor` garde le compte que `Channel` rend
(runes posées) pour la durée de la résolution ; `ifShort` s'exécute si `posées < demandées`. Aucun
schéma. Option B : un `EventFacts` sur un cri `channel` — il n'existe aucun cri de Channel et
aucune carte n'en écoute.

## Ce qui existe, `fichier:ligne`

- `Game/Effect/PoolSelection.php` (136), `PoolCandidates`, `PoolRest`, `EffectStep::$byEachSeat`
  `:279-295` (107), `RiftboundEffectCompiler::predictCount()` `:10609-10680`,
  `Game/Play/LimitedPlay.php:118-131` (`LimitedPlayCost`, `BaseCostWaiver::Energy`),
  `SuspendedResolution::$seatIndex` (97) ;
- `RiftboundEffectCompiler::subject()` `:3613-3738` (le refus `:3738`), `#le-siege-redit` `:4123-4138`,
  `Game/Trigger/TurnLedger.php`, `EmittedEvent` (1.52 `eventInstanceId`), `GameEvent::PermanentKilled`
  `:203`, `Cleanup::deathTriggers()` ;
- `docs/tasks/task-141-*.md` (le cadrage de Teemo), `Service/GameSetup/DerivedAmountShape.php:304,396`,
  `PrintedCharacteristics` (811.5), `PoolCandidates` ;
- `Game/Boardgame.php:1115-1119,1696-1720,2469-2478` (`advanceToNextTurn()`), `Game/Turn/
  RiftboundTurnEngine.php:53-90`, `GameMode::extraRuneOnTheDraw()` (485.7),
  `RiftboundEffectCompiler::step()` `:9762-9780`, `ExecutableEffect::handlerFor()` `:1276` ;
- `Game/Effect/Condition/SourceIsInShowdown.php` (`combatOnly`), `Service/GameSetup/
  SourceConditionShape.php:83-113`, `RiftboundEffectCompiler::assertOnlyHere()` `:12470-12487`,
  `Game/Play/TargetState.php:44-152`, `RiftboundTargetView::admits()`, `CombatProcess` ;
- `RiftboundEffectCompiler::flattenInto()` `:5778-5945`, `Game/Effect/CompiledEffect.php:20-25`
  (`#plat`), `EffectStep::$entersExhausted` (107), `Game/Action/Channel`, `Player::$runeDeck`.

## Tranches

- **T1** — Cannon Barrage (n°5), Mobilize/Catalyst (n°6), Teemo (n°3) : trois lectures sans schéma.
- **T2** — Wraith of Echoes (n°2), Promising Future (n°1).
- **T3** — Time Warp (n°4, schéma + ADR) — le numéro se lit sur `main` au lancement.
- **T4 — la mesure** : couverture globale ET par Set, Lux/Garen (**10-20 / 18 622**),
  `Renekton Draft` / `Zed Look At The Moves` (Cannon Barrage — après la 147, 30/30 attendues),
  `Orn Power Nexus 9 Seals` / `Voilbear Dragon Storm` (Time Warp, Mobilize, Catalyst),
  `Teemo Turbo Tempo` / une paire (Teemo), 30 parties chacune, 0 gel, le compte de tours
  supplémentaires pris et de `shortfall` déclenchés, `make db-e2e`, `make js-e2e` ; les sections du
  plugin, `make moteur-index GAME=riftbound`, `make adr-index`, `make measures-index`,
  `make rules-index GAME=riftbound` ; la 141 relue et amputée de Teemo.

## Sortie attendue

−6 textes OGN (8 impressions) et les Riven ; un schéma ; trois paires de mesure qui JOUENT les
entrantes ; le refus de Promising Future renvoyé à la grammaire s'il y reste.

## Mesures

> **Provisoire, tenu au fil de l'eau** (consigne de la 149 : deux agents coupés en plein T4). Les
> chiffres « avant » sont relevés sur la base `24d281f2`, dans le worktree, AVANT toute
> modification de `src/`.

<a id="couverture-150"></a>
### La couverture — `make effects-coverage`

| | Jouables avec effet | Exécutables sans effet | Refusées | Déclencheurs inertes |
|---|---|---|---|---|
| avant (`24d281f2`) | 127 | 615 | 438 | 4 |

<a id="couverture-par-set-150"></a>
### Par Set — `var/set-coverage.php`

| Set | avant (jouables / sans effet / refusées) |
|---|---|
| OGS | 9 / 15 / **0** |
| OGN | 51 / 203 / **99** |
| SFD | 25 / 153 / **109** |
| UNL | 23 / 142 / **123** |
| VEN | 19 / 102 / **107** |

Les refus de départ des textes de la task, relevés sur la base :

| Carte | Refus avant |
|---|---|
| `Promising Future` (ogn-115-298) | `unsupported_field:predict.target:zone:owner:target_binding` |
| `Wraith of Echoes` (ogn-118-298) | `unsupported_trigger:ordinal:filtered_subject` |
| `The Dreaming Tree` (ogn-292-298) | `unsupported_trigger:ordinal:filtered_subject` |
| `Teemo, Strategist` ×4 (ogn-121-298, -a, sfd-230-221, -star) | `unsupported_node:count:filter:no_type` |
| `Riven, Shattered` ×2 (ven-041-166, ven-171-166) | `unsupported_node:count:filter:no_type` |
| `Time Warp` (ogn-122-298) | `unsupported_effect:take_additional_turn` |
| `Cannon Barrage` (ogn-127-298) | `targeting_effect:deal_damage:filter:namedConditions:is_in_combat` |
| `Mobilize` (ogn-134-298) | `unsupported_node:shortfall` |
| `Catalyst of Aeons` (ogn-138-298) | `unsupported_node:shortfall` |

<a id="cpu-150"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`

| Paire | avant (score / pas / gels) |
|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 10-20 / 18 622 / 0 |
| `Renekton Draft` / `Zed Look At The Moves` | 22-8 / 18 121 / 0 |
| `Orn Power Nexus 9 Seals` / `Voilbear Dragon Storm` | 17-13 / 20 676 / 0 |
| `Teemo Turbo Tempo` / `Kai Sa Daughter Of The Void By Prohell` | 1-29 / 17 190 / 0 |
| `Lux Infinite 1` / `Jayce Aurora Blue 1` | 18-12 / 30 482 / 0 |

### Relevés intermédiaires (au fil de l'eau)

**Après T1** (Cannon Barrage, Mobilize, Catalyst, Teemo) — `var/set-coverage.php` : OGN 99 → **94**,
SFD 109 → **107**, VEN 107 → **105** (UNL et OGS inchangés). Les neuf mouvements, tous vers
l'exécutable, sans une sortante :

| Carte | avant → après T1 |
|---|---|
| `Cannon Barrage` (ogn-127-298) | `targeting_effect:deal_damage:filter:namedConditions:is_in_combat` → **entre** |
| `Mobilize` (ogn-134-298) | `unsupported_node:shortfall` → **entre** |
| `Catalyst of Aeons` (ogn-138-298) | `unsupported_node:shortfall` → **entre** |
| `Teemo, Strategist` ×4 | `unsupported_node:count:filter:no_type` → **entrent** |
| `Riven, Shattered` ×2 (ven-041, ven-171) | `unsupported_node:count:filter:no_type` → **entrent** |

Le sort témoin de `GameSessionPlaySpellTest` (`UNPLAYABLE_SPELL`, la couche `not_executable`) était
`Catalyst of Aeons` : il devient `Bullet Time` (ogn-268-298), 1 Energy, refusé sous
`unsupported_node:cost_gated:sequence:resource` (`#elle-a-change-150`).

**Après T2** (Wraith of Echoes, Promising Future) — OGN 94 → **92**, les autres Sets inchangés :

| Carte | avant → après T2 |
|---|---|
| `Wraith of Echoes` (ogn-118-298) | `unsupported_trigger:ordinal:filtered_subject` → **entre** |
| `Promising Future` (ogn-115-298) | `unsupported_field:predict.target:zone:owner:target_binding` → **entre** — la référence avant de la grammaire est LUE (`RiftboundEffectCompiler` `#chaque-joueur-regarde-puis-joue`), **aucune ligne de `Ast/`** |
| `The Dreaming Tree` (ogn-292-298) | `unsupported_trigger:ordinal:filtered_subject` → `…:filtered_subject:location` — le refus nomme désormais ce qui manque, un LIEU passé que rien ne relit |

Fumée CPU, `Lux Infinite 1` / `Jayce Aurora Blue 1`, graines 1..4 : 4/4 terminées, aucune exception.

**Après T3** (Time Warp, schéma **1.61**, [ADR 0084](../adr/0084-schema-1-61-la-file-des-tours.md)) —
OGN 92 → **91** : `Time Warp` (ogn-122-298) `unsupported_effect:take_additional_turn` → **entre**.
**Écart au cadrage** : le champ s'appelle `turnQueue` et non `additionalTurns[]` — il porte aussi le
tour RÉGULIER que l'insertion repousse, sans quoi un tour inséré pour l'AUTRE siège ferait repartir
l'alternance de travers (737, voir l'ADR).
