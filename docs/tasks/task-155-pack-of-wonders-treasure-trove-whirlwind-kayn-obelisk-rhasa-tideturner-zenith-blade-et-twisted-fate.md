# Task 155 — Pack of Wonders, Treasure Trove, Whirlwind, Kayn, Obelisk of Power / The Arena's Greatest, Rhasa, Tideturner / Zenith Blade, Twisted Fate

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 16 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-24 (plan 25, deuxième task)** : les rangs `ogn-181` à `ogn-200`, avec `ogn-284`,
`ogn-290` et `ogn-262` tirées à leur mécanique. Part au merge de la 154. Mêmes règles de plan que la
154 ; les numéros de règle se relisent au lancement.

## Le fait — RELEVÉ (main `91f97800`, OGN 91)

| Carte | Rang | Refus | Détail |
|---|---|---|---|
| Pack of Wonders | 181 | `targeting_effect` | `return:filter:hasKeywordIds` |
| Treasure Trove | 186 | `unemitted_event` | `left_board` |
| Whirlwind | 187 | `unsupported_field` | `optional:return` |
| Kayn, Unleashed (×2) | 189 | `unsupported_ability` | `static:condition:ordinal_occurrence` |
| Obelisk of Power / The Arena's Greatest | 284 / 290 | `unsupported_trigger` | `filters:ordinal_occurrence:scope:this_game` |
| Rhasa the Sunderer | 195 | `unsupported_ability` | `static:cost_modifier:countedBy:zone` |
| Tideturner | 199 | `unsupported_effect` | `optional:sequence` |
| Zenith Blade | 262 | `targeting_effect` | `optional:sequence` |
| Twisted Fate, Gambler | 200 | `unsupported_field` | `reveal.target:zone:rune_deck` |

## 1. Pack of Wonders — rendre un « *[Hidden] card* » : une carte FACE CACHÉE est un objet (421, 811, 107.3)

« *Return another friendly gear, unit, or [Hidden] card to its owner's hand.* » Trois populations en
union ; la troisième est une carte dans une zone face cachée, dont le mot-clef `Hidden` (811.5, une
caractéristique vérifiable) se lit sur la carte. `hasKeywordIds` doit accepter une carte cachée comme
membre de la population (le moteur 08 « cacher et face cachée » dit ce qu'un siège peut en voir : la
sienne, oui ; celle d'un adversaire, non — 128.6). Le `return` d'une carte cachée la rend à son
propriétaire et libère l'occupation (107.3.b).

## 2. Treasure Trove — l'événement `left_board` (319.6, 124.1)

« *When this leaves the board, draw 1 and channel 1 rune exhausted.* » `UnemittedEvent::LeftBoard`
existe et n'a **aucun émetteur** : le kill, le recycle, le banish, le return sortent tous du Board, et
chacun doit émettre le même fait (une émission au point commun de changement de zone, pas une par
action — moteur 09, zones et contrôle). La déclenchée s'évalue avec les **dernières informations
connues** (359.3.f.3 : la source n'est plus sur le Board quand l'effet se résout). L'activée
`[C], exhaust: Kill this` est écrite.

## 3. Whirlwind — « *each player MAY return* » dans l'ordre du tour (355.10.e, 411.1)

La forme de la 154 n°7 avec un `optional` par siège : à partir du joueur suivant, chaque joueur choisit
s'il rend une unité à la main de son propriétaire (n'importe quelle unité, pas seulement la sienne) et
laquelle. N questions à un rang, chacune optionnelle (`you may` → la 71/80 `cost_gated:optional` ne
s'applique pas : ici c'est l'effet qui est optionnel, 383.3.a.3 par analogie pour un sort).

## 4. Kayn — « *If I have moved twice this turn, I don't take damage* » (383.3.e.1, 437, 727)

Une passive conditionnée par un **compte** d'un fait du tour (`TurnLedger` : mouvements de cette
unité ce tour ≥ 2) dont l'effet est une prévention totale (437, la sorte `prevent` de la 151 à montant
illimité). Le compte se lit, jamais ne se stocke ; la prévention est une passive active tant que la
condition tient (727.1.b.2 par analogie). Le `ordinal_occurrence` existe pour les déclenchées ; il faut
sa forme pour une **condition** de passive (`ConditionalPassiveShape`).

## 5. Obelisk of Power et The Arena's Greatest — « *each player's FIRST Beginning Phase* » (115.2, 483.7, 485.7)

Une occurrence ordinale à l'échelle de la **partie**, par joueur : le premier tour de chacun. Le
snapshot sait déjà quel tour est le premier d'un siège (le montage l'écrit : 485.7 lit « le joueur qui
joue second »). Le déclencheur `scope:this_game` se résout par « ce siège n'a pas encore eu de
Beginning Phase », un fait dérivable du numéro de tour et de l'ordre des sièges (735-738 depuis la 150,
la file des tours : le premier tour reste le premier même si un tour supplémentaire s'insère).
Contrôle d'un battlefield : 190.6.a, l'effet est celui du **contrôleur** du battlefield, mais la règle
dit « that player » — le joueur dont c'est la phase, pas le contrôleur.

## 6. Rhasa — « *I cost [1] less for each card in your trash* » (356.4, 206, 108.2)

`CostModifierShape::countedBy()` compte déjà des choses (151) ; il lui faut la zone `trash` du
contrôleur comme population. Une remise plancher 0 sur l'énergie seule (356.4.e/f : la remise ne touche
pas la Power). L'affichage du coût remisé dans l'offre suit `#le-total-cost` (moteur 15).

## 7. Tideturner et Zenith Blade — une SÉQUENCE optionnelle (383.3.a.3, 433, 420, 423)

*Tideturner* : « *you may choose a friendly unit. Move me to its location and it to my original
location* » — c'est **Swap** (433) entre deux positions, optionnel dans son ensemble. *Zenith Blade* :
« *Stun an enemy unit at a battlefield. You may move a friendly unit to that enemy unit's battlefield* »
— un `stun` obligatoire puis un `move` optionnel dont la destination est celle de la première cible. Le
refus `optional:sequence` dit que le compilateur accepte un `optional` sur une action et pas sur une
séquence : lever ça, c'est porter le `you may` au niveau de la séquence, décidé une fois (383.3.a.3 :
décidé à la résolution). **⚖️ n°1** — Tideturner en `swap` (433, une action nommée) : **A**, un
`ExecutableEffect::Swap` de deux positions ; B, deux `move`. A recommandée : c'est le mot du règlement.

## 8. Twisted Fate — révéler le dessus du RUNE DECK, puis un mode par domaine (424, 161.2.b, 387.1.b)

« *reveal the top rune of your rune deck, then recycle it. Do one of the following based on its domain* »
Un `reveal` dont la zone est le Rune Deck (424 sur une zone non publique, 108), un `recycle` de rune
(161.2.b : retour au Rune Deck), puis un **mode déterminé par une caractéristique** de la carte révélée
(387.1.b : « Do one of the following » où le choix est fait par le jeu, 355.10.d — programmatiquement
choisi, donc **pas une décision de siège**). Trois modes déjà tous écrits (deal split, draw, stun).
Attention à `[Fury]` : « *Deal 2 to an enemy unit here and 1 to all other enemy units here* » = une cible
+ un `each` — deux actions.

## Ce qui existe (fichiers)

- `Game/Trigger/UnemittedEvent.php` (`LeftBoard`), `Game/Action/*` (les sorties du Board),
  `Game/Trigger/TurnLedger.php`, `Service/GameSetup/ConditionalPassiveShape.php`,
  `CostModifierShape::countedBy()`, `OptionChoiceShape.php`, `RiftboundModeChoice.php` ;
- `Game/Action/Hide.php`, `Game/Battlefield.php` (`occupancy`), `RiftboundHiddenCards.php`,
  `RiftboundHideView.php` ; `Game/Boardgame::$turnQueue` (1.61) ; `Game/Play/PlayCard.php`
  `#chaque-siege-joue` ; `ActiveEffect` sorte `prevent` (151).

## Tranches

- **T1** — Treasure Trove (n°2), Rhasa (n°6), Pack of Wonders (n°1).
- **T2** — Obelisk / Arena's Greatest (n°5), Kayn (n°4), Whirlwind (n°3).
- **T3** — Tideturner / Zenith Blade (n°7, ⚖️ n°1 en A), Twisted Fate (n°8).
- **T4 — la mesure** : couverture globale ET par Set, Lux/Garen, `Zed Lex 1` / `Kennen Miracle Yt`
  (Rhasa, Tideturner), `Annie Proving Grounds` / `Endless Riches Jinx` (Arena's Greatest), 30 parties
  chacune, 0 gel ; les six autres textes n'ont aucune liste au corpus : tests de moteur, plateau
  pré-monté quand le geste est joueur (Pack of Wonders, Zenith Blade) ; `make db-e2e`, `make js-e2e`,
  indices régénérés.

## Sortie attendue

−9 textes OGN (10 impressions) ; `left_board` émis ; aucun schéma attendu (`swap` est une action, pas
une donnée) — si `TurnLedger` doit porter un compte de mouvements par unité, le dire et monter avec
son ADR.

## Livrée

Worktree `agent-task-155`, commits `Task-155 T1` → `T5`, **opus-moteur**, 2026-09-24.

- **T1** — `Treasure Trove` : `left_board` a son cri au POINT COMMUN des changements de zone
  (`ZoneTransfer` `#quitter-le-board`, 319.6 / 124.1), après le déplacement, et il regarde en arrière
  (`GameEvent::LeftBoard`) ; « *leave the board* » est un verbe à la grammaire (`TriggerVerbMap`, le
  sujet redevient `self`). `Rhasa the Sunderer` : le `countedBy` d'une remise compte le Trash du
  contrôleur (`CostModifierShape` `#compter-le-trash`, 356.4 / 108.2.d). `Pack of Wonders` :
  `alternativeKeywordIds` (CardAst **2.164**) — « *or [Hidden] card* » est une population en UNION
  qui atteint une carte face cachée (811.5, 107.3 — `TargetRequirement` `#la-population-alternative`),
  révélée en changeant de zone (421.4).
- **T2** — `Obelisk of Power` / `The Arena's Greatest` : la première Beginning Phase d'un siège se lit
  sans registre (`hasChannelled()`, 115.2 / 483.7), « *each player's* » d'une phase est `any_player`
  (315.2), « *that player* » le siège du fait pour `channel` et `gain_point` (411.1), et un Battlefield
  SANS contrôleur écoute pour le Turn Player (190.6.b / 190.6.d). `Kayn, Unleashed` : le compte des
  Moves de la source au registre du tour (`SourceMovedThisTurn`, `of: self` CardAst 2.164) et un
  Prevent « *All* » tenu par une passive (`PassivePermission::TakeDamage` lu par `DamagePrevention`,
  437.1.b.1.b / 437.5.a). `Whirlwind` : l'arrêt `each_seat_choice` de la 154 pour un `return`, sans
  contrôleur, dans l'ordre du joueur suivant, chaque siège pouvant décliner (411.1, 355.10.e).
- **T3** — `Tideturner` : deux Moves en un pas (`EffectStep` `#echanger-avec-la-source`, 420.1) ;
  `Zenith Blade` : « *that enemy unit's battlefield* » désigne la cible du stun (le possessif
  anaphorique ne mint plus de `choose`, CardAst 2.164), et la destination en découle (446.1).
- **T4** — la mesure, ci-dessous. **T5** — la documentation.

### Écarts au cadrage, nommés

1. **⚖️ n°1 — la lettre de A n'est pas tenue, sa structure l'est.** Le cadrage retenait
   « *un `ExecutableEffect::Swap` de deux positions* » parce que « *c'est le mot du règlement* ». Relu
   au `grep`, la **433** dit l'inverse : « *Swapping is the act of increasing one numeric value and
   decreasing another* » — un échange de VALEURS, qu'une carte du corpus occupe déjà (`Switcheroo`,
   « *Swap the Might of two units* »). Et l'exemple de la **383.3.a** EST le texte de Tideturner, écrit
   en deux Moves. Ce qui est livré garde ce que A apportait — UN pas exécutable, aucune « *original
   location* » stockée — sous la Game Action Move (420.1) : `exchangesWithSource` sur un `move`. Nommer
   ce pas `Swap` aurait écrit une fausse citation de règle et pris la place que `Switcheroo` attend.
   **À trancher par Fable si la lettre doit l'emporter.**
2. **Twisted Fate reste REFUSÉ** (`reveal.target:zone:rune_deck`, inchangé). Relue, la **387** fait
   de chaque branche de « *Do one of the following based on its domain* » un **Reflexive Trigger** qui
   « *create[s] one or more Chain Items* » (387, 387.1.b) : la branche n'est pas un mode résolu dans la
   même instruction mais un Chain Item à part, dont les cibles se choisissent quand il est posé (le
   `[Order]` « *Stun an enemy unit* » en demande une). Ce moteur n'a aucun Reflexive Trigger ; il faut
   un item qui porte l'adresse de sa branche — donc, vraisemblablement, un schéma d'état. Le cadrage
   citait la 387.1.b pour « *choisi par le jeu* » sans en tirer le Chain Item. Écrire la branche en
   ligne jouerait sans fenêtre de réponse ce que la règle ouvre ; le refus reste donc par son nom.
3. **Deux cartes de plus entrent** : `Frozen Fortress` (unl-212-219, « *At the start of each player's
   Beginning Phase* ») par le rôle `any_player` d'une phase et le Battlefield sans contrôleur ;
   `Shadowblade Lurker` (ven-096-166) **change de nom de refus** — `countedBy:zone` devient
   `countedBy:count:zone:filter:sharesNameWithSource` : la lecture de zone de la task-149 ne listait pas
   ce champ et l'aurait IGNORÉ (un compte de tout le Trash, plus que la carte) ; les filtres d'un compte
   de zone sont désormais une liste blanche.
4. **Le Battlefield sans contrôleur (190.6.b) est une règle de plus que le cadrage ne nommait pas**, et
   sans elle `The Arena's Greatest` ne partirait presque jamais : ses premières Beginning Phases tombent
   aux tours 1-2, avant tout contrôle. Bornée aux rôles qui ne nomment pas « *you* » (190.6.d). Le
   contrôleur de l'item est le Turn Player (190.6.b) ; pour la famille « *When a player …, they …* »
   (`Abandoned Hall`), la 190.6.c en ferait le joueur du fait — l'effet est déjà accompli par ce siège
   (`EventIdentity`), seul le siège qui pose l'item et reçoit la Priority reste le Turn Player.
5. **« *Starting with the next player* » n'est pas dans l'artefact** : la grammaire le retire
   (`SequenceEffectParser::stripStartingWithNextPlayer()`). Comme pour `Promising Future` (task-150),
   l'ordre est porté par la lecture de la forme (`startsWithNextPlayer`), dont `Whirlwind` est l'unique
   occupant.
6. **« *you may choose a friendly unit* » (Tideturner) reste le oui/non d'un pas marqué**, décidé en
   résolution comme tout « *you may* » à un pas de ce moteur, alors que la 383.3.a le décide à la
   finalisation ; l'issue est la même (décliner ne déplace rien).
7. **Numéros de règle corrigés** (relus au `grep`) : **433** (Swap — numérique, voir n°1) ;
   **387.1.b** (Twisted Fate — un Reflexive Trigger, voir n°2) ; **383.3.e.1** (cité pour Kayn) borne
   une DÉCLENCHÉE « *N times each turn* » — remplacé par **420.1** (le Move compté) et **437.1.b.1.b**
   (« *All* ») ; **727 / 727.1.b.2** (Dependent Keyword) n'est pas la règle de Kayn — **363** (passive) ;
   **351.1** (cité par le dictionnaire pour `left_board`) ne parle que de l'entrée — **319.6** ;
   **190.6.a** (Obelisk) — c'est la **190.6.b** qui s'applique, la règle citant `The Arena's Greatest`.
8. **Le compte de la sortie attendue** : « −9 textes OGN (10 impressions) » — mesuré **−9 textes, −10
   impressions** OGN sans Twisted Fate (Kayn a deux impressions), et **−11 refusées** au total avec
   `Frozen Fortress`.
9. **Aucun schéma d'état** : les champs neufs (`EffectStep::$eachSeatMay`, `$exchangesWithSource`,
   `TriggerListener::$firstOfTheGame`, `TargetRequirement::$alternativeKeyword`) sont recompilés, jamais
   stockés ; les réponses par siège réemploient les clefs `designated:` de la 1.63 (la chaîne vide dit
   « décliné »). `Boardgame::SCHEMA_VERSION` reste **1.63**, aucun ADR. Le schéma CardAst monte
   **2.163 → 2.164** (`alternativeKeywordIds`, `OrdinalOccurrenceConditionNode.of`), **5 artefacts**
   changent et eux seuls (Pack of Wonders, Treasure Trove, Kayn ×2, Zenith Blade).

### Hors périmètre, et qui le reste

- les Reflexive Triggers (387), donc `Twisted Fate` — un chantier et vraisemblablement un schéma ;
- ce qu'un siège CPU DÉCIDE sous `each_seat_choice` quand il peut décliner (ADR 0065) ;
- le libellé de l'entrée « décliner » à l'écran (remontée consignée,
  `src/Plugin/Riftbound/.agent/plateau.md#decliner-au-navigateur`) ;
- la 190.6.c (le joueur du fait CONTRÔLE l'item d'un Battlefield) au-delà de ce que l'effet accomplit ;
- le marqueur « *Starting with the next player* » à la grammaire (`King's Edict` reste refusé plus tôt).

## Mesures

<a id="couverture-155"></a>
### La couverture — `make effects-coverage`

| | Jouables avec effet | Exécutables sans effet | Refusées | Déclencheurs inertes |
|---|---|---|---|---|
| avant (`96702203`) | 142 | 634 | 404 | 4 |
| **après** | **144** | **643** | **393** (−11) | 4 |

<a id="couverture-par-set-155"></a>
### Par Set — `var/set-coverage.php`

| Set | avant (jouables / sans effet / refusées) | après |
|---|---|---|
| OGS | 9 / 15 / **0** | 9 / 15 / **0** |
| OGN | 65 / 217 / **71** | 67 / 225 / **61** (−10) |
| SFD | 25 / 155 / **107** | 25 / 155 / **107** |
| UNL | 23 / 143 / **122** | 23 / 144 / **121** (−1) |
| VEN | 20 / 104 / **104** | 20 / 104 / **104** |

<a id="somme-close-155"></a>
### La somme close — chaque verdict qui a bougé

| Carte | Refus avant | Après |
|---|---|---|
| `Pack of Wonders` (ogn-181-298) | `targeting_effect:return:filter:hasKeywordIds` | **entre** (T1) |
| `Treasure Trove` (ogn-186-298) | `unemitted_event:left_board` | **entre** (T1) |
| `Rhasa the Sunderer` (ogn-195-298) | `unsupported_ability:static:cost_modifier:countedBy:zone` | **entre** (T1) |
| `Obelisk of Power` (ogn-284-298) | `unsupported_trigger:filters:ordinal_occurrence:scope:this_game` | **entre** (T2) |
| `The Arena's Greatest` (ogn-290-298) | `unsupported_trigger:filters:ordinal_occurrence:scope:this_game` | **entre** (T2) |
| `Kayn, Unleashed` (ogn-189-000, ogn-189-298) | `unsupported_ability:static:condition:ordinal_occurrence` | **entrent** (T2) |
| `Whirlwind` (ogn-187-298) | `unsupported_field:optional:return` | **entre** (T2) |
| `Frozen Fortress` (unl-212-219) | `unsupported_trigger:role:each_player` | **entre** (T2, hors cadrage) |
| `Tideturner` (ogn-199-298) | `unsupported_effect:optional:sequence` | **entre** (T3) |
| `Zenith Blade` (ogn-262-298) | `targeting_effect:optional:sequence` | **entre** (T3) |
| `Twisted Fate, Gambler` (ogn-200-298) | `unsupported_field:reveal.target:zone:rune_deck` | **reste** (écart n°2) |
| `Shadowblade Lurker` (ven-096-166) | `unsupported_ability:static:cost_modifier:countedBy:zone` | reste, `…:countedBy:count:zone:filter:sharesNameWithSource` |

Onze impressions entrent, une carte change de nom de refus. Le rapport CardAst (`make ast-report`)
est inchangé : 7 `UNRESOLVED_NODE` (6 en Effect Text et `ven-129-166`, tous antérieurs), et le diff de
corpus (liaisons canonicalisées) touche **5 artefacts** et eux seuls.

<a id="cpu-155"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`

« Avant » : les deux paires du cadrage rejouées sur le code de `96702203` dans ce worktree ; la
référence Lux/Garen est celle de `main`.

| Paire | avant (score / pas / gels) | après (score / pas / gels) | Ce que les entrantes y font |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 10-20 / 18 622 / 0 | **10-20 / 18 622 / 0** — identique | aucune entrante ; même table d'effets résolus |
| `Zed Lex 1` / `Kennen Miracle Yt` | 9-21 / 20 896 / 0 | **15-15 / 22 122 / 0** (+1 226 pas) | `move` 113 → **148** (Tideturner, deux Moves par échange), `attach` 621 → 704, 834 → 926 cartes jouées (Rhasa moins chère) |
| `Annie Proving Grounds` / `Endless Riches Jinx` | 17-13 / 24 902 / 0 | **16-14 / 23 910 / 0** (−992 pas) | `gain_point` **46** résolus (0 avant) : `The Arena's Greatest` part à la première Beginning Phase de chaque joueur, sur un Battlefield sans contrôleur (190.6.b) |

**0 gel sur 90 parties.** Le basculement `Zed Lex 1` / `Kennen Miracle Yt` est le résultat et pas un
défaut.

<a id="batteries-155-fin"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **3 753 tests, OK** (3 notices PHPUnit préexistantes) — 3 742 avant |
| `make stan`, `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make db-e2e` puis `make js-e2e` | **68 passed**, sans retouche |
| `make docs-check`, `make rules-check`, `make moteur-check GAME=riftbound`, `make moteur-index GAME=riftbound`, `make measures-index`, `make rules-index GAME=riftbound` | verts / régénérés |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#chaque-siege-peut-rendre` (neuve) ;
- `…/05-destinations-modes-et-retrait.md` — `#echanger-deux-places` (neuve) ;
- `…/10-ciblage.md` — `#une-carte-face-cachee-ciblee` (neuve) ;
- `…/13-permissions.md` — `#ne-pas-subir-de-degats` (neuve) ;
- `…/15-rune-pool-et-total-cost.md` — `#compter-le-trash` (neuve) ;
- `…/16-grain-du-refus-et-declenchements.md` — la phrase sur les `EngineFact` restants, réécrite au présent ;
- `…/17-sujet-des-declenchements.md` — `#la-premiere-de-la-partie`, `#un-battlefield-sans-controleur` (neuves) ;
- `src/Plugin/Riftbound/.agent/plateau.md` — une remontée consignée : `#decliner-au-navigateur` ;
- `.agent/*.md` racine (`@`-importés) : **rien**.
