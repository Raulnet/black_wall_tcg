# Le contrat d'état 1.17 — ce qu'un snapshot Cyberpunk porte

<a id="contrat"></a>

Un snapshot de partie porte **l'état du moteur tel quel** : celui que `state::write` (`native/cyberpunk/src/state/`) écrit, sans rien y ajouter ni en
retirer ([ADR 0662](../../../../../docs/adr/0662-le-moteur-cyberpunk-est-pur-et-sa-partie-est-en-base-des-le-palier-a.md)).
Ce fichier dit chaque clef telle que le code l'écrit, et la règle qu'elle cite. La forme est tenue par
[`Resources/Schema/GameState.schema.json`](../../Resources/Schema/GameState.schema.json), la relecture par
[`state::read_value`](../../../../../native/cyberpunk/src/state/mod.rs). Le contrat est né avec la fiche
[cyberpunk E8/1.3](../../../../../docs/tasks/cyberpunk/E8-moteur/1.3-le-contrat-d-etat-1-0.md) et porte le tour depuis
la [E8/1.4](../../../../../docs/tasks/cyberpunk/E8-moteur/1.4-le-tour-dans-l-etat-et-le-contrat-1-1.md), ses demandes depuis la
[E8/1.5](../../../../../docs/tasks/cyberpunk/E8-moteur/1.5-les-demandes-et-les-actions-du-tour.md), le pas de la phase
depuis la [E8/2.6](../../../../../docs/tasks/cyberpunk/E8-moteur/2.6-la-start-phase.md), les pas de la fin du tour depuis la
[E8/2.10](../../../../../docs/tasks/cyberpunk/E8-moteur/2.10-la-fin-du-tour-l-overtime-et-la-fin-de-partie.md), les effets depuis la
[E8/1.7](../../../../../docs/tasks/cyberpunk/E8-moteur/1.7-les-effets-dans-l-etat-et-le-contrat-1-5.md), les demandes des effets depuis la
[E8/1.8](../../../../../docs/tasks/cyberpunk/E8-moteur/1.8-les-demandes-d-effet.md), le pas des déclencheurs de fin de
tour depuis la [E8/2.18](../../../../../docs/tasks/cyberpunk/E8-moteur/2.18-les-declencheurs-ecrits-en-clair.md), les remplacements depuis la
[E8/2.21](../../../../../docs/tasks/cyberpunk/E8-moteur/2.21-les-remplacements.md#livree), le mot-clef d'une ligne donné
pour un temps depuis la [E8/2.22](../../../../../docs/tasks/cyberpunk/E8-moteur/2.22-les-mots-clefs-d-effet.md#livree), le porteur d'un Gear joué par un effet
depuis la [E8/2.23](../../../../../docs/tasks/cyberpunk/E8-moteur/2.23-le-corpus-entier.md#livree), le Gig mesuré, la réponse
d'un siège et la mémoire d'un Program depuis la [E8/2.23.1](../../../../../docs/tasks/cyberpunk/E8-moteur/2.23.1-les-formes-des-verbes-ecrits.md#livree), le fight qu'un
perdant en attente garde depuis la [E11/2.2.2](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/2.2.2-l-attaque-prend-fin-des-qu-une-de-ses-cartes-quitte-le-terrain.md#livree), un compte de tirages par source depuis la
[E14/0.1](../../../../../docs/tasks/cyberpunk/E14-simulations/0.1-le-hasard-tire-par-source.md#livree), la dernière Power d'un voleur parti depuis la
[E14/4.3](../../../../../docs/tasks/cyberpunk/E14-simulations/4.3-gorilla-arms-garde-pour-voleur-l-unit-partie.md#livree) ; ses versions sont dans
[`.agent/database.md`](../../.agent/database.md#versions).

## La version

<a id="version"></a>

- **`1.17`** est `state::CURRENT`, que le service rend et que `game_snapshots.schema_version` reçoit — **à côté** du payload,
  jamais dedans ; le `$comment` du schéma nomme la même, et un test tient les deux ensemble.
- **La relecture lit `1.0` à `1.17`, et lève** (`state::read_value`, `400 unreadable_state`) sur une autre version,
  et sur un payload qu'elle ne réécrirait pas à l'identique : une clef manquante ou en trop, un type faux, une valeur
  hors d'un vocabulaire fermé, un dé au-delà de ses faces. Les objets se comparent clefs triées, l'ordre d'une liste
  compte.
- **Un payload `1.0` se relit exactement** : c'est un état de la mise en place, qu'aucun tour n'a touché, et chaque
  clef de la 1.1 y prend la seule valeur qui le dit — aucune carte en Lag ni équipée, rien de vendu ni d'appelé, aucune
  attaque, aucun tour commencé Fixers vides, pas d'overtime, pas de résultat. Un payload `1.0` qui porte déjà l'une de
  ces clefs, ou la phase `end`, lève : ce n'est pas un payload `1.0`. Les parties de fixture enregistrées en `1.0`
  (`tests/js/e2e/fixtures/cyberpunk-setup.json`) se relisent ainsi, sans réenregistrement.
- **Un payload `1.1` se relit tel quel** : la 1.2 n'ajoute aucune clef, seulement les quatre demandes du tour aux valeurs
  de `request.kind`. Un payload `1.0` ou `1.1` qui pose l'une d'elles lève.
- **Un payload `1.0`, `1.1` ou `1.2` se relit avec `phaseStep: null`** : aucun pas imposé du tour ne s'y prenait, et
  aucun ne s'arrêtait dans la Start Phase. Un tel payload qui porte déjà `phaseStep` lève.
- **Un payload `1.3` se relit tel quel** : la 1.4 n'ajoute aucune clef, seulement les quatre pas du contrôle de fin de
  tour aux valeurs de `phaseStep`. Un payload d'avant la 1.4 qui en porte un lève.
- **Un payload d'avant la `1.5` se relit sans effet** (`Effects::none()`) : le palier B n'exécute aucun effet de carte
  (ADR 0692). Un tel payload qui porte déjà `effects`, même vide, lève. Les trois parties de fixture enregistrées en
  `1.4` se relisent ainsi.
- **Un payload `1.5` se relit tel quel** : la 1.6 n'ajoute aucune clef, seulement les cinq demandes des effets aux
  valeurs de `request.kind`. Un payload d'avant la 1.6 qui pose l'une d'elles lève.
- **Un payload `1.5` ou `1.6` se relit avec `effects.resolver: null`** : personne ne résout, et la file sert alors le
  joueur du tour (10.13), ce que ces versions faisaient. Un tel payload qui porte déjà `resolver` lève.
- **Un payload `1.7` se relit tel quel** : la 1.8 n'ajoute que le pas `end_of_turn_triggers` ; un payload d'avant la 1.8
  qui le porte lève.
- **Un payload de `1.5` à `1.8` se relit avec `effects.replaced: []` et `effects.suspended: null`** : aucun
  remplacement ne s'y offrait. Un tel payload qui porte déjà l'une de ces clefs lève.
- **Un payload d'avant la `1.13` se relit tel quel** : la 1.13 n'ajoute aucune clef, seulement la demande
  `order_replacements` aux valeurs de `request.kind` ([ADR 0710](../../../../../docs/adr/0710-l-ordre-des-remplacements-d-une-action-se-demande-au-joueur-affecte.md)).
  Un payload d'avant la 1.13 qui la pose lève.
- **Un payload d'avant la `1.14` se relit tel quel** : la 1.14 n'ajoute aucune clef, seulement deux places — une
  liaison `triggers.N`, l'Unit qu'un Gear portait quand son {Defeated} s'est déclenché (`11.6.3`), et un effet à durée
  qui nomme un Program qu'aucune zone ne tient, envoyé sous le deck une fois résolu (`11.15.3`)
  ([ADR 0711](../../../../../docs/adr/0711-le-porteur-d-un-gear-vaincu-et-le-program-envoye-sous-le-deck-sont-deux-places-du-contrat-1-14.md)).
  Un payload d'avant la 1.14 qui en porte une lève.
- **Un payload d'avant la `1.15` se relit tel quel** : la 1.15 ajoute une clef facultative, `fight` sur une marque de
  `effects.replaced` — le fight qu'un perdant dont la défaite attend un remplacement a perdu, ses bonus « while
  fighting » et « while attacking » gardés jusqu'à sa défaite quand l'attaque a pris fin avant elle (`9.13`,
  `11.4.2.3.1`, `11.23.3`) ([ADR 0880](../../../../../docs/adr/0880-le-perdant-d-un-fight-garde-son-bonus-de-combat-jusqu-a-sa-defaite-meme-apres-la-fin-de-l-attaque.md)).
  Avant la 1.15 aucune attaque ne finissait pendant qu'un perdant attendait : un tel payload qui en porte une lève.
<a id="tirages-1-16"></a>
- **Un payload d'avant la `1.16` se relit avec un `randomDraws` par source** : il comptait ses tirages en UN nombre, le rang
  dans un flux que le moteur ne tire plus. À graine, chaque source y est à `0` : aucune n'a encore rien donné, la partie
  se poursuit et ses tirages à venir sont ceux d'une source neuve. Déclarée, en mise en place, le nombre se range là où la
  déclaration en est : `chooser` avant que les mains soient données, les deux mélanges de chaque siège après ; au tour,
  tout est à `0`, un jet déclaré se lisant à l'état. Un tel payload qui porte déjà la forme par source, ou un nombre
  négatif, lève. **Ce qui ne se redérive plus** : le pas d'un rang d'avant la 1.16 qui avait TIRÉ sous une graine (un
  mélange, un jet) ne se rejoue pas à l'identique, et son détail est `null` au journal, jamais un autre ; l'état de ce
  rang et les pas sans tirage restent servis.
<a id="voleur-1-17"></a>
- **Un payload d'avant la `1.17` se relit tel quel** : la 1.17 ajoute une clef facultative, `thief` sur un effet
  ([le voleur parti](#thief)). Un tel payload qui la porte lève ; celui dont le voleur est déjà parti ne l'a pas, et le
  voleur s'y lit là où il est, à sa Power imprimée ([ADR 0907](../../../../../docs/adr/0907-la-derniere-power-et-la-zone-du-voleur-parti-se-stockent-l-etat-monte-en-1-17.md)).
- **La validation contre le schéma** est une seconde vérification, de la FORME seule : `Schema/GameStateSchema`, par le
  contrat `JsonSchemaValidatorInterface` du Core, que `Schema/CyberpunkJsonSchemaValidator` implémente
  ([`GameStateSchema`](../../Schema/GameStateSchema.php#couche)).
- **Toutes les clefs sont toujours écrites**, `null` compris, sauf deux clefs facultatives, `fight` (1.15) et `thief` (1.17),
  écrites seulement quand elles disent quelque chose.
- **Ce que ni le schéma ni la relecture ne tiennent** est le travail du vérificateur `GameStateInvariants` : six dés
  par siège, un dé du Fixer à sa valeur maximale, une identité une fois, ready/spent dans les seules zones orientées,
  le propriétaire du Fixer, du trash et de la pile retirée, la demande ouverte à son moment ; et, par
  [`invariants/mod.rs`](../../../../../native/cyberpunk/src/invariants/mod.rs), ce que la 1.1 ajoute — chaque clef nouvelle a le sien,
  nommé plus bas.

## La racine

<a id="racine"></a>

| Clef | Ce qu'elle porte | Règle |
|---|---|---|
| `seed` | la graine de la partie, entière, ou `null` pour une partie déclarée dont les tirages sont déclarés | ADR 0665 |
| `randomDraws` | le nombre de tirages déjà faits de chaque source — le rang du prochain ([le hasard](README.md#le-hasard)) : `chooser`, qui choisit de commencer ; `decks`, les cartes du siège 0 puis du siège 1 ; `dice`, les dés de Gig des deux sièges ; chacun `≥ 0` | `7.5.1` ; `7.6.1`, `7.7.1`, `7.9.3.2`, `11.15.1.3` ; `8.6.5.2`, `6.2` ; ADR 0665 |
| `turn` | le tour, `0` pendant la mise en place ; `≥ 0` | `7.4`, `8.2` |
| `firstPlayer` | le siège qui joue en premier, `0` ou `1`, `null` avant qu'il soit annoncé | `7.5.2` |
| `activeSeat` | le siège dont c'est le tour, `null` avant le premier tour | `8.2` |
| `phase` | `start`, `main` ou `end` — le contrôle de fin de tour —, `null` avant le premier tour | `8.1`, `8.1.1` |
| `seats` | les deux sièges, `0` puis `1` ([plus bas](#seats)) | ADR 0664 |
| `request` | **la** demande ouverte, `null` sans demande ([plus bas](#request)) | `7.5.2`, `7.9.2` |
| `attack` | **l'**attaque en cours, `null` hors d'une attaque ([plus bas](#attack)) — 1.1 | `9.4` |
| `emptyFixerTurns` | le nombre de tours consécutifs commencés les deux Fixers vides, compté quand un tour commence ; `≥ 0` — 1.1 | `1.11.1` |
| `overtime` | l'overtime a commencé — 1.1 | `1.11.1`, `8.17` |
| `result` | la fin de la partie, `null` tant qu'elle continue ([plus bas](#result)) — 1.1 | `1.13`, `1.17` |
| `phaseStep` | le dernier pas imposé pris dans la phase en cours ([plus bas](#le-pas-de-la-phase)) — 1.3, 1.4 | `8.4.1`, `8.6`, `8.16` → `8.18` |
| `effects` | les effets de la partie ([plus bas](#effects)) — 1.5 | chapitre `10` |

Une partie : deux joueurs, une manche, sans side deck (ADR 0664) — l'état ne porte ni score de match ni side deck.

**`end` est un moment, pas une phase de la règle** : `8.1` compte deux phases, `8.1.1` conclut le tour par un contrôle
automatique ; ses pas (`8.16` → `8.18`) se prennent un à un et l'écran l'anime (`cp-anim-kit.html`, B10). **Invariants**
— le tour 0 n'a ni phase ni siège actif ; `emptyFixerTurns` ne dépasse pas `turn` ; `overtime` suppose
`emptyFixerTurns ≥ 2`.

**`emptyFixerTurns` n'est pas dérivé** : au milieu d'un tour, aucune zone ne dit si les deux Fixers étaient vides quand
il a commencé (un effet du palier C peut y remettre un dé), et aucune ne dit rien du tour d'avant ; l'overtime commence
« *after two consecutive turns* » (`1.11.1`). **`overtime` non plus** : il commence à la fin d'un tour (`8.17`), donc
`emptyFixerTurns ≥ 2` ne dit pas s'il a déjà commencé.

<a id="le-pas-de-la-phase"></a>
**`phaseStep` n'est pas dérivé** : après le contrôle des 7 Gigs (`8.6.1`), les effets de début de tour (`8.6.2`) et
le Ready Step (`8.6.3`), aucune zone ne dit lequel vient d'être pris — un Ready Step qui ne redresse rien laisse les
zones telles quelles. Ses valeurs : `check_seven_gigs`, `start_of_turn_effects`, `ready`, `draw` dans la Start
Phase ; `end_of_turn_triggers` (`8.16.1`, 1.8, pris seulement quand un déclencheur est dû), `end_of_turn_effects`
(`8.16.2`), `lose_lag` (`11.3.2`), `reset_turn_actions` (ADR 0667, `8.11.1`, `11.14.2`),
`begin_overtime` (`8.17`) dans le contrôle de fin de tour — 1.4, les effets de fin de tour ne laissant, eux non plus,
aucune trace au palier B ; `null` avant le premier pas d'une phase et dans la Main Phase, que `open_main_phase` et
`begin_turn` remettent à `null`. **Invariant** — une valeur seulement dans la phase à laquelle elle appartient
(`start` ou `end`) ; une demande `roll_in` seulement après `draw` (`8.6.4`, `8.6.5`).

<a id="legendes-7-7-4"></a>
**Les deux Legends de `7.7.4` qui ne se redressent pas au premier tour n'ont pas de clef** : avant le Ready Step
(`8.6.3`) du tour 1, rien d'autre que `7.7.4` ne dépense une carte, et le field et l'Eddies area sont vides. Les cartes
`spent` du Legends area du premier joueur, quand `turn = 1` et `activeSeat = firstPlayer`, sont donc exactement ses deux
Legends les plus à gauche, et aucune autre carte n'est dépensée, ce que les invariants tiennent
(`SetupStatesSchemaTest`). Le Ready Step du tour 1 ne redresse rien du Legends area du premier joueur.

## Un siège — `seats[i]`

<a id="seats"></a>

`{seat, zones, soldThisTurn, calledThisTurn}` : `seat` est l'index, `0` ou `1`, à sa place dans la liste ; `zones` porte
**les neuf zones** du chapitre `05`, chacune une liste ordonnée, toujours écrite, vide comprise.

| Zone | Tient | Index 0 | Règle |
|---|---|---|---|
| `hand` | des cartes | — | `5.4` |
| `deck` | des cartes | le dessus | `5.5` |
| `field` | des cartes | — | `5.6` |
| `legends` | des cartes | la Legend la plus à gauche | `5.7`, `7.7.4` |
| `eddies` | des cartes | — | `5.8` |
| `trash` | des cartes | le dessus | `5.9` |
| `fixer` | des dés | le dessus de la pile, le d4 en bas | `5.10`, `7.8.1` |
| `gig` | des dés | — | `5.11` |
| `removed` | des cartes | le dessus | `5.13` |

**Rien de dérivé n'y est écrit** : ni Street Cred (`5.11.3`), ni nombre d'Eddies (`5.8.1.1`, toute carte ready de
l'Eddies area, quelle que soit sa face — ADR 0689), ni compte de Gigs, ni compte de cartes, ni contrôleur (`1.7.2`) —
ils se lisent des zones.

<a id="une-fois-par-tour"></a>
**Les deux actions d'une fois par tour** — 1.1 :

| Clef | Ce qu'elle porte | Règle |
|---|---|---|
| `soldThisTurn` | l'identité de la carte vendue par l'action « Sell for Turn » de ce siège ce tour, `null` sinon ; une vente par effet ne compte pas | `8.11.1`, `11.12.2.2`, ADR 0667, ADR 0689 |
| `calledThisTurn` | l'identité de la Legend appelée par ce siège ce tour, en sa phase principale ou en React Step au tour adverse, `null` sinon | `8.12.1`, `8.12.2`, `11.14.2` |

Une par siège, parce que les deux sièges peuvent appeler une Legend au même tour (`11.14.2.2`) ; les deux retombent à
`null` **sur les deux sièges** à la fin de chaque tour (`reset_turn_actions`), la carte vendue retournée face cachée
juste avant. **Ni l'une ni l'autre ne se dérive** : une carte face visible de l'Eddies area ne dit
plus que la vente a eu lieu une fois sortie de la zone, ni une Legend face visible qu'elle a été appelée ce tour.
**Invariants** — rien avant le premier tour ; seul le siège actif vend, et sa propre carte ; une carte face visible
de l'Eddies area est celle que son siège a vendue ce tour (ADR 0667, ADR 0690) ; la Legend appelée appartient à son
siège (`11.14.1.1`).

## Une carte

<a id="card"></a>

| Clef | Ce qu'elle porte | Règle |
|---|---|---|
| `id` | l'identité dans la partie, stable d'un état à l'autre ; deux exemplaires sont deux identités | — |
| `card` | la carte du corpus, **opaque** à l'état : l'identifiant que la fiche 2.2 lui donne | ADR 0563 |
| `owner` | le siège qui l'a apportée, `0` ou `1` ; il ne change jamais | `1.7.1`, `1.7.3` |
| `faceUp` | face visible ou cachée, écrite sur toute carte : le Legends area, l'Eddies area et le field portent les deux faces | `5.7.1`, `5.8.1.2`, `11.30.1.2`, ADR 0667 |
| `state` | `ready` ou `spent` dans le field, le Legends area et l'Eddies area, `null` ailleurs **et sur un Gear équipé** | `8.6.3`, `11.9.1` |
| `lag` | la condition Lag, `false` partout sauf dans le field — 1.1 | `5.6.4`, `4.5.2`, `11.3` |
| `equippedTo` | l'identité de l'Unit ou de la Legend face visible qui porte ce Gear, `null` pour toute carte qui n'est pas un Gear équipé — 1.1 | `4.10`, `11.9.1` |

**Un Gear équipé est dans la liste de la zone de son porteur** (`11.9.1.3`), le field ou le Legends area ; il n'a pas
d'orientation à lui — on ne le dépense ni ne le redresse, c'est son porteur — et jamais de Lag. **La Power n'est pas
écrite** : celle d'une Unit équipée se lit de sa carte imprimée et de celles de ses Gears (`3.17.2`, ADR 0692).
**Invariants** — le Lag seulement dans le field et à partir du tour 1, jamais sur un Gear ; un Gear équipé dans le field
ou le Legends area (`4.10.2`), dans la même zone du même siège que son porteur (`11.9.1.3`), porteur qui n'est ni
lui-même ni un Gear équipé, face visible dans le Legends area (`4.10.1`).

## Un dé de Gig

<a id="die"></a>

| Clef | Ce qu'elle porte | Règle |
|---|---|---|
| `owner` | le siège qui l'a apporté, `0` ou `1` ; son contrôleur est le siège dont le Gig area le liste | `1.7.1`, `6.1.2` |
| `shape` | `d4`, `d6`, `d8`, `d10`, `d12` ou `d20` | `6.1.1`, `7.2` |
| `value` | sa face du dessus, **toujours** un entier de `1` au nombre de ses faces ; au Fixer, sa valeur maximale | `6.3`, `6.3.3`, ADR 0666 |

**Un dé n'a pas d'identifiant** : son propriétaire et sa forme suffisent, chaque joueur apportant un dé de chaque forme
(`7.2`). **Sa zone n'est pas écrite sur lui** : c'est la liste qui le tient. Le schéma tient la valeur selon la forme
(une branche par forme) ; qu'un dé du Fixer soit à son maximum est un invariant.

## La demande ouverte — `request`

<a id="request"></a>

`{seat, kind}` ou `null` : le siège qui doit répondre et ce qu'on lui demande — à la mise en place `first_or_second`
(`7.5.2`) ou `mulligan` (`7.9.2`) ; depuis la 1.2, pendant un tour, `roll_in` (`8.6.5.1`), `main_phase` (`8.10`),
`react` (`9.7`) ou `steal` (`11.5.1.4`) ; depuis la 1.6, pendant un effet, `optional_effect` (`2.1.1`),
`choose_targets` (`10.31.2`), `choose_option` (`10.31`), `choose_number` (`10.31.3`) ou `order_effects` (`10.12`) ;
depuis la 1.13, `order_replacements` (`10.28.1`), au joueur affecté par une action qui rencontre plusieurs
remplacements de même sorte, aucun encore décidé dans `effects.replaced`.
**Ses réponses ne sont pas écrites** : `LegalActions::offer()` les lit de
l'état ([les demandes](README.md#demandes)). Chaque demande a son moment, tenu par
[`invariants/mod.rs`](../../../../../native/cyberpunk/src/invariants/mod.rs) : `roll_in` au joueur du tour dans sa Start Phase, un dé
restant dans son Fixer ; `main_phase` au joueur du tour dans sa Main Phase, hors d'une attaque ; `react` au défenseur
dans la React Step ; `steal` à l'attaquant dans la Steal Step, un dé restant à choisir. Les quatre premières des
effets pendant qu'un effet se résout, `order_effects` quand rien ne se résout, au siège qui a deux effets en attente
ou plus ; `order_replacements` tant que deux marques au moins, non décidées, portent sur la même action.

## L'attaque en cours — `attack`

<a id="attack"></a>

`{attacker, target, step, chosen}` ou `null` — 1.1 :

| Clef | Ce qu'elle porte | Règle |
|---|---|---|
| `attacker` | l'identité de l'Unit qui attaque, dans le field du siège actif | `9.4.3` |
| `target` | l'identité de l'Unit qui défend, ou **`null` pour le Gig area qui défend** — les deux seules cibles | `9.3`, `9.4.4`, `9.4.5` |
| `step` | `declare`, `react`, `fight` ou `steal` | `9.3`, `9.7`, `9.16`, `9.20` |
| `chosen` | les dés choisis pour le vol jusqu'ici, un à un, chacun `{owner, shape}`, aucun encore déplacé ; vide hors du Steal Step | `11.5.1.4`, `11.5.1.6.1` |

Une attaque terminée (`9.21` → `9.24`) n'est plus une attaque : `attack` revient à `null`. **Ne s'écrivent pas** : le
joueur qui attaque (le siège actif, `9.4.1`), celui qui défend (l'autre, `9.4.2`), la Power de l'attaquant et le nombre
de dés qu'il vole (`9.20.1`). **Invariants** — une attaque en phase principale (`9.2`) ; l'attaquant dans le field du
siège actif, la cible dans le field de l'autre (`9.13`) ; un Fight contre une Unit, un Steal contre le Gig area
(`9.15`, `9.18`) ; des dés choisis au Steal Step seulement, chacun dans le Gig area qui défend, une fois (`11.5.1.4`).

## La fin de la partie — `result`

<a id="result"></a>

`{winner, cause}` ou `null` — 1.1 : `winner` est le siège vainqueur, **`null` pour une égalité** (`1.13.1`,
`1.17.1`) ; `cause` est `seven_gigs` (`1.10`), `overtime` (`1.11`, `1.11.2`), `empty_deck` (`1.14`) ou `concession`
(`1.16`). La victoire et la défaite sont instantanées (`1.13`, `1.17`) : l'état final se fige tel qu'il est, une
attaque en cours comprise. **Invariants** — aucune demande ouverte une fois la partie finie ; une victoire d'overtime
en overtime ; une égalité seulement sur deux decks vides, la seule fin que deux joueurs atteignent ensemble sans effet
de carte.

## Les effets — `effects`

<a id="effects"></a>

`{sequence, pending, resolving, lasting, delayed, oncePerTurn, resolver, replaced, suspended}` — 1.5, `resolver`
depuis la 1.7, `replaced` et `suspended` depuis la 1.9
([`Effects`](../../../../../native/cyberpunk/src/state/effects.rs)). Les déclencheurs à mot-clef et l'exécuteur les écrivent
([les effets](README.md#les-effets)) ; les effets à durée, les déclencheurs créés et les premières fois attendent leurs
fiches du palier C.

| Clef | Ce qu'elle porte | Règle |
|---|---|---|
| `sequence` | le nombre d'effets devenus en attente ou activés dans la partie, le rang du dernier ; `≥ 0` | — |
| `pending` | les effets en attente, **dans leur ordre d'arrivée** | `10.11` → `10.14` |
| `resolving` | l'effet en cours de résolution et où il en est, `null` sinon | `10.2`, `10.2.3`, `10.3.3` |
| `lasting` | les effets à durée qui s'appliquent encore, dans l'ordre où ils ont commencé ; `at` nomme le nœud qui donne — une instruction, ou depuis la 1.10 un mot-clef de la ligne, `keywords.N` (une Legend jouée par {Go Solo} peut attaquer ce tour) ; `amount` est `null` quand ce qui est donné n'est pas une Power (un mot-clef) | `10.23`, `11.29.1` |
| `delayed` | les déclencheurs qu'un effet a créés, en attente de leur moment | `10.16`, `8.16.1` |
| `oncePerTurn` | les « first time … each turn » déjà passées ce tour | FAQ Q127, Q227 → Q229, Q299, Q303 |
| `resolver` | le siège qui résout ses effets en attente, `null` quand rien n'attend ni ne se résout : il les finit tous, nouveaux compris, avant son Rival | `10.14.1` |
| `replaced` | les remplacements offerts à une action qui n'a pas encore eu lieu, chacun `{card, line, verb, cards, dice, applied}` : la carte et la ligne du remplacement, l'action (`defeat` d'une carte, `steal` d'un dé), `applied` `null` à offrir, `true` appliqué, `false` refusé ou impossible ; vidé quand l'action est réglée. La marque de la défaite d'un perdant de fight porte en plus `fight`, `{attacker, target}`, le fight perdu, que sa Power lit tant qu'il attend (1.15, ADR 0880) ; aucune autre marque ne l'écrit | `10.25`, `10.28`, `10.29.1` |
| `suspended` | l'effet dont l'instruction attend un remplacement, `{effect, next, done}` comme `resolving`, `null` sinon : il reprend la même instruction quand le remplacement a fini | `10.25` |

**Un effet** (`pending[i]`, `resolving.effect`) est `{id, controller, source, line, trigger, node, bound}` : son rang
d'arrivée (à partir de `1`, ce qu'une demande désigne), le siège qui le contrôle et le résout (`10.1.6`), sa source, la
ligne de son CardAst (`effect/ability.rs`), l'index du déclencheur rempli (`10.17.1`) ou `null`, la place du nœud
`delayed` dont il résout les effets ou `null`, et ce que l'événement déclencheur a lié. **Une source** est
`{id, card, owner, seat, zone, faceUp, power}` : la carte **telle que connue en dernier** dans la zone où l'effet l'a
vue (`10.10.1`) — `seat`/`zone` à `null` pour une carte hors de toute zone, `power` à `null` sans Power. **Une
liaison** (`bound`, `done`) est `{at, cards, dice, seats, amount, option}` : une place de la capacité écrite comme
l'`antecedent.at` du CardAst (`triggers.0.event.target`, `effects.0.target`, `effects.0`), et ce qu'elle désigne —
cartes par identité, dés par `{owner, shape}`, joueurs par siège, un nombre choisi ou compté (`10.31.3`), l'option
choisie (`10.31`) — sur la liaison d'un montant (`effects.0.amount`), `option: 1` dit « diminuer » : un ajustement
signé garde un nombre jamais négatif et sa direction à part (`6.4`, [l'ajustement](../../../../../native/cyberpunk/src/effect/gig_values.rs)). Une instruction qui a eu lieu écrit une liaison à sa propre place ; « *if you do* » lit sa présence. Un Gear qu'un effet joue lie son porteur à `effects.N.holder`, un rôle qu'aucun texte n'imprime (`4.10.2`, depuis la 1.11).
Depuis la 1.12, trois places de plus : `effects.N.measured`, le Gig qu'une « *power equal to a … Gig* » mesure ;
`….by.{siège}`, la réponse d'un siège quand chaque joueur agit (`effects.0.target.by.1`, `effects.1.modality.by.0` —
un refus y écrit `option: 0`, `10.33`) ; et, dans le `bound` d'un effet, `lines.{L}.…`, ce qu'une ligne plus tôt du
même Program a lié (`4.14.2`).
Un « *may … instead* » refusé écrit `option: 0` à sa modalité (`effects.1.modality`), un choix pris l'option à sa
place (`effects.0`), et un Program joué est la source, `seat`/`zone` à `null`, des effets de son texte : hors de
toute zone tant qu'ils le tiennent (`4.14.2`), aucun champ de plus ([E8/2.17](../../../../../docs/tasks/cyberpunk/E8-moteur/2.17-les-textes-de-program-et-les-choix.md#livree)).

<a id="thief"></a>
**Un effet dont le voleur est parti** porte en plus `thief: {zone, power}` (depuis la 1.17) : la zone, `field` ou
`legends`, et la Power qu'avait la pièce juste avant de quitter le plateau, Gears et bonus à durée compris (`10.10.1`,
`11.23.3`). La clef s'écrit au départ, sur chaque effet en attente, en cours ou suspendu dont un vol reste à résoudre et
que cette pièce ferait. Laquelle c'est se relit de `bound`, son siège de `controller` : ni l'une ni l'autre n'est recopiée
([`thief.rs`](../../../../../native/cyberpunk/src/effect/thief.rs#parti)).

**L'effet en cours** est `{effect, next, done}` : `next` la place de la prochaine instruction (celle qui attend une
réponse quand une demande est ouverte), **passé la dernière de sa liste quand il ne reste rien** (`effects.1` d'une
ligne à une instruction : son pas suivant le termine), `done` ce que chaque instruction a déjà choisi ou fait — une
réponse à sa place (`effects.0.modality` pour « *you may* », `effects.0.amount` pour « *up to* », le rôle choisi, vide
pour « aucune cible »), puis l'instruction faite à la sienne ([l'exécuteur](../../../../../native/cyberpunk/src/effect/executor.rs)). **Un effet à durée**
est `{source, controller, line, at, cards, amount, duration, while, turn}` : `at` l'instruction qui le donne — ce qui
est donné (Power, permission, interdiction) se relit du nœud —, les cartes qui le reçoivent, le montant **figé** à la
résolution (signé), la durée (`this_turn`, `until_your_next_turn`, `turn_played`, `during_your_turn`, `next_turn` de
`durations.json`, et `next_time_this_turn` pour une permission `bound`), `while` (`while_attacking`,
`while_fighting`) et le tour où il a commencé. **Un déclencheur créé** est
`{source, controller, line, at, timing, turn, bound}` : `at` le nœud `delayed`, `timing` `next_time_this_turn`,
`end_of_this_turn` ou `end_of_your_turn`. **Une première fois passée** est `{card, line, seat, about, turn}` : la
carte du corpus et non un exemplaire (chaque exemplaire lit la même première fois), le siège pour qui l'événement se
lit, la pièce que « *this Unit* » désigne ou `null`, le tour.

**Ne s'écrivent pas** : un effet persistant sans durée (`10.22`, relu de sa source), la validité d'un effet (`10.5`,
`10.10`), une condition (`10.16.1.1`, lue à la résolution), le texte d'un effet (relu du CardAst), la fin d'une durée
(lue de `duration`, `turn` et `controller`), l'ordre qu'un joueur choisit pour ses effets en attente (`10.12`, demandé).
**Invariants** ([`invariants/mod.rs`](../../../../../native/cyberpunk/src/invariants/mod.rs)) — aucun effet avant le premier tour ; la
file dans son ordre d'arrivée, chaque rang au plus `sequence`, l'effet en cours hors de la file ; une source est cette
carte de ce propriétaire dans la partie (`1.7.3`) — hors de toute zone, la source d'un effet en attente ou en cours
l'y tient (`4.14.2`) —, toute carte nommée est dans la partie ; aucune action du tour
(`roll_in`, `main_phase`, `react`, `steal`) demandée tant qu'un effet attend ou se résout (`10.11.1`) ; une durée dans
sa borne (`this_turn`, `turn_played`, `next_time_this_turn` le tour même, `next_turn` un tour de plus,
`until_your_next_turn` deux), un déclencheur créé dans son échéance ; une première fois passée du tour courant, une
fois par carte, ligne, siège et pièce ; personne ne résout quand rien n'attend ni ne se résout (`10.14.1`).

**Un remplacement** (`10.24`) est un effet comme un autre : il se résout dans `resolving`, son événement « *would* »
lié à l'action qu'il remplace (`effects.0.condition.event.target` ou `triggers.0.event.target`) ; l'action, venue d'un
pas du tour ou d'une instruction, n'a lieu qu'une fois chacun de ses remplacements décidé
([les remplacements](../../../../../native/cyberpunk/src/effect/replacement.rs)).

## Ce que la 1.17 ne porte pas

<a id="hors-1-1"></a>

Chacun entre par une version du contrat, jamais comme une clef que personne n'écrit : sur la carte, une Legend face
cachée connue de son joueur (`5.7.4.2`) ; sur la partie, les fins d'un effet de carte (`1.12`, `1.15`) ; sur la demande, la pièce qu'elle désigne. Une
carte du trash ou de la pile retirée face cachée (`5.9.4.2`) serait aussi une montée de version (ADR 0668).

## Ce qu'un siège en voit — la projection

<a id="projection"></a>

La projection n'est jamais stockée : `GameSessionPlayInterface::project(…, forSeat)` la calcule à chaque lecture
(`Service/GameSetup/CyberpunkRustProjection`, `view/mask.rs`, `view/hidden.rs`,
[fiche E8/4.3](../../../../../docs/tasks/cyberpunk/E8-moteur/4.3-la-projection-par-siege.md)). Pour un siège
(`masked: true`), chaque clef de l'état reste à sa place, ce que le siège ne voit pas en moins ; sans siège
(`forSeat: null`), l'état entier (`masked: false`).

**Une carte cachée** est servie `{"id": "s1-hand-03", "hidden": true, "state": null}` : son nom est sa **place**
(siège, zone, rang depuis l'index 0 de la zone), jamais son identité, et `state` dit si elle est prête ou dépensée. Le
nombre de cartes de chaque zone reste servi.

| Clef | Ce qu'un siège en voit | Règle |
|---|---|---|
| `seed`, `randomDraws` | **rien** : avec eux, chaque mélange se recalcule | fiche 2.1 |
| `turn`, `firstPlayer`, `activeSeat`, `phase` | tels quels | — |
| `attack`, `emptyFixerTurns`, `overtime`, `result`, `seats[].soldThisTurn`, `seats[].calledThisTurn` | tels quels : tous publics ; la carte vendue, face visible jusqu'à la fin du tour, se nomme par identité, puis par sa place une fois retournée | `9.4`, `1.11`, `1.13`, ADR 0667, ADR 0680 |
| `request` | la demande ouverte telle quelle, quel que soit le siège interrogé : son genre et ce siège sont publics ([ADR 0681](../../../../../docs/adr/0681-la-nature-de-la-demande-posee-a-l-autre-siege-est-publique-ses-choix-restent-caches.md)) | `7.5.2`, `7.9.2`, `7.9.3.1` |
| `effects` | une source qu'il ne voit pas `{id, hidden: true}` par sa place, toute carte nommée qu'il ne voit pas par sa place, une première fois passée seulement pour une carte dont il voit un exemplaire ([le plancher](../../../../../native/cyberpunk/src/view/mask.rs)) | `5.3.2.1`, `5.3.1.2` |
| `seats[].zones.hand` | la sienne en clair, celle de l'adversaire cachée | `5.4.2`, `5.4.3`, `5.4.4` |
| `seats[].zones.deck` | cachés, les deux decks, le sien compris | `5.5.2`, `5.5.4`, `5.5.5` |
| `seats[].zones.legends` | une Legend face cachée cachée aux deux sièges, la sienne comprise ; face visible, en clair | `5.7.4`, `5.7.4.1`, `7.7` |
| `seats[].zones.eddies` | une carte face cachée cachée aux deux sièges ; face visible, en clair | `5.8.3`, `5.8.3.1` |
| `seats[].zones.field` | en clair, une carte face cachée cachée aux deux sièges | `5.3.1.1`, `5.3.1.2`, `5.6.3` |
| `seats[].zones.trash`, `removed` | tels quels | `5.9.2`, `5.13.1` |
| `seats[].zones.fixer`, `gig` | tels quels, chaque dé et sa valeur | `5.10.2`, `5.11.2` |

**À côté de l'état**, `awaiting` est la demande ouverte, servie aux deux sièges (son genre, son libellé, sa règle et le
siège interrogé), `legalActions` son offre, servie au seul siège interrogé (vide pour l'autre), une carte qu'il ne voit
pas désignée par sa place (une Legend face cachée de `call_legend`), dans son ordre servi pour un effet, `board` ce
que l'écran peint sans le calculer (comptes, €$ payables, Street Cred, Power courante, orientation, Lag et Gears de
chaque corps face visible, Powers de l'attaque — [la forme](../../../../../native/cyberpunk/src/view/board/mod.rs)), la
source d'un modificateur que le siège ne voit pas nommée par sa place, sa `card` `null` (E9/5.44), `effects` la file servie, l'effet en cours —
chacun avec le texte de sa ligne, `null` pour une source cachée (E9/5.26) —, les remplacements marqués avec la carte de
leur pièce et le texte de leur ligne, dans l'ordre que `r{i}` désigne (E9/5.39), et les cartes qu'un effet montre au siège ([la forme](../../../../../native/cyberpunk/src/view/effects.rs)), et `step` le pas qui a écrit le rang, masqué de même : ni `draws`, ni le rang d'un tas mélangé, une carte
cachée par sa place (`spent`, `drawn`, `paid`, `unlagged`, `flipped` par l'état d'après, `returned` par l'état
d'avant ; la carte vendue retournée en fin de tour est cachée à tous, ADR 0680), les deux d20 et le
siège qui choisit en clair (`7.5.1`) ; la carte `sold`, la Legend `called`, la carte `played` (révélée : 4.6, 4.10,
4.14) et les cartes de `skipped` sont face visible après la réponse, donc servies telles quelles aux deux sièges. Les
pas d'une attaque (E8/2.9) ne cachent rien : le field, le trash, le removed pile et les Gig areas sont publics.

**Ce que l'écran calculerait sinon** est servi à côté, recalculé à chaque lecture et jamais stocké
([E9/4.2](../../../../../docs/tasks/cyberpunk/E9-plateau/4.2-ce-que-la-projection-sert-au-plateau.md#livree)) :

| Clef | Ce qu'elle porte | Règle |
|---|---|---|
| `board.seats[].dice` | `{fixer, gig}`, chaque dé `{id, owner, shape, value, min, max}`, l'`id` celui que les offres désignent | `6.3.1`, `6.3.2` |
| `board.seats[].eddies` | `{ready, total}` | `5.8.1`, `5.8.3` |
| `board.seats[].bodies[].cannotAttack` | la règle qui interdit l'attaque (`2.6`, `9.3.1.1`), `null` sinon ou hors du field | `2.6`, `9.3.1.1` |
| `board.seats[].bodies[].cannotAttackReason` | la même lecture en mots : `{cause: 'lag', card: null, text: 'LAG'}` ou `{cause: 'prohibition', card, text: 'ne peut pas attaquer · {nom}'}`, `card` la carte imprimée de l'interdiction, `null` et le texte sans son nom quand le siège ne la voit plus ; `null` avec `cannotAttack` (E9/5.25.1) | `2.6`, `9.3.1.1` |
| `board.seats[].bodies[].goSolo` | le badge « GO SOLO · PEUT ATTAQUER » d'une Legend du field qu'un effet de sa ligne `{Go Solo}` nomme encore ce tour, `{text, rule}`, `null` sinon ou quand `cannotAttack` est servi (E9/5.38, [{Go Solo}](../../../../../native/cyberpunk/src/view/board/legends_away.rs)) | `11.29.1` |
| `board.seats[].legendsAway` | ses Legends face visible hors de son Legends area, le field puis le removed pile : `[{card, zone, text}]`, ce que leur place du Legends area dit (« sur le field · Go Solo », « sur le field », « hors du jeu ») ; l'état ne garde pas la place quittée (E9/5.38) | `4.4.1`, `4.5`, `11.29.1` |
| `board.attack.chosen`, `board.attack.toSteal` | les Gigs choisis pendant un Steal, le nombre à voler quand la cible est le Gig area (`null` sinon) | `9.20.1.2`, `11.5.1.4` |
| `legalActions[].cost` | le prix en €$ de l'offre, `null` pour une offre qui ne coûte rien ; pour `apply_effect`, le N d'une instruction facultative « You may pay N €$ » (E9/5.31) | `2.7`, `8.13`, `11.11.2`, `11.14.1` |
| `legalActions[].gain` | les €$ que l'offre rapporte : `1` pour `sell_for_turn`, `null` pour toute autre (E9/4.4) | `11.12.1.1`, `5.8.1.2`, `5.8.1.3` |
| `costs` | `[{id, cost}]`, le coût en vigueur de chaque carte de sa main (les deux mains sans siège) | `3.11.1.2`, `11.11.2` |
| `cards` | par carte vue dans l'état servi : `{name, text, keywords, keywordDefinitions, ram}`, `keywordDefinitions` étant chaque mot-clef de `keywords` en `{id, name, definition, rule}`, la définition le texte de `{rule}.1` (E9/4.4) | — |
| `step.label` | au pas `roll_for_chooser` : « Égalité · on relance » quand les deux d20 sont égaux, `null` sinon (E9/4.4) ; à un pas qui pioche (`shuffle_and_draw`, `mulligan_redraw`, `draw`, `resolve_instruction` du verbe `draw`) : « Pioche N », `null` sans carte piochée (E9/5.25.1) | `7.5.1`, `7.9.1`, `8.6.4`, `11.8` |
| `acts` | au seul siège interrogé par la demande `main_phase`, `null` sinon : `{play, sell, call, attack, effects}`, chaque geste `null` sans offre de ses genres — `{count, text}`, `{cost, text}` pour `call`, `{count, cards, text}` pour `attack`, et par offre `activate` `{id, card, line, label, text}` (E9/5.25.1) | `8.11.1`, `8.14`, `8.15`, `11.14.2.1` |
| `legendCall` | au siège qui lit, quand il a une Legend face cachée et que la partie n'est pas finie, `null` sinon : `{label, cost, reason}`, le bouton « Call a Legend » du menu de ses Legends face cachée — son libellé, son prix, et `reason` `null` quand l'appel est offert, sinon `{cause, rule, text}` : `called` 11.14.2, `eddies` 11.1.2, `pending` 10.11.1 ou 9.1, `turn` et `phase` 11.14.2.1 (E9/5.6.1, ADR 0839, [l'appel](../../../../../native/cyberpunk/src/view/legend_call.rs)) | `10.11.1`, `11.1.2`, `11.14.2`, `11.14.2.1` |
| `journalSteps` | les lignes du journal écrites par les pas imposés jusqu'au rang lu — `{sequence, seat, name, turn, step, text}`, un compte et jamais une carte, les mêmes pour tout lecteur ; la pioche, les mélanges, le d20 et la Ready Step, recomposés à chaque lecture (E9/5.24.2, ADR 0835, [les pas imposés](../../../../../native/cyberpunk/src/journal/steps.rs)) | `7.5`, `7.6.1`, `7.9`, `8.6.3`, `8.6.4`, `11.8` |
| `result` | `{winner, cause, rule}` | `1.10`, `1.11`, `1.14`, `1.16` |
| `awaiting.label` | « … · à vous » au siège interrogé, « … · à l'adversaire » à l'autre, la forme nue sans siège | — |
| `awaiting.effect.source`, `card`, `text` | la source d'une demande d'effet partie dans une zone que le siège ne voit pas : sa place, `card` `null`, et `text` (le texte imprimé de l'instruction) `null` pour le seul siège qui n'est pas interrogé — le siège interrogé lit toujours ce qu'on lui demande ; le siège qui voit la source lit tout (E9/5.43, E9/5.44, [la source](../../../../../native/cyberpunk/src/view/awaiting.rs)) | — |
| `awaiting.attack`, `awaiting.question` | pour une React Step : l'attaque et « X attaque Y. Réagir ? » | `9.7` |
| `awaiting.options` | pour une demande `choose_option` : `[{option, text}]`, dans l'ordre offert, le texte de chaque option lu du CardAst de la source (`o0`, `o1`…), ou le type de carte imprimé (`unit` → `Unit`) ; absent pour toute autre demande (E9/5.35, [les options](../../Service/GameSetup/CyberpunkOptionTexts.php#les-options)) | `10.31` |
| `legalActions[].names`, `effects.*.name`, `effects.replaced[].name`, `awaiting.effect.name`, `step.chosenNames`, `step.about.name` | ce que le siège lit de chaque désignation du moteur, dans l'ordre de `designates` pour une offre : une carte par son nom imprimé ou, cachée, « Carte cachée de la main de {siège} » (sa zone et son siège, jamais son rang), un dé « d6 (4) de {siège} », un Gig area « Gig area de {siège} », un effet par sa carte source, une option par son texte, un nombre par son écart signé (« +1 »), une ligne par son texte imprimé ; l'écran n'écrit aucun identifiant (E9/5.42, ADR 0870, [les noms](../../Service/GameSetup/CyberpunkDesignationNames.php#les-noms)) | — |
