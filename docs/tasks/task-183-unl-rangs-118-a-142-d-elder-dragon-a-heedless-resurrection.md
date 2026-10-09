# Task 183 — UNL, rangs 118 à 142 : d'Elder Dragon à Heedless Resurrection

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 14 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-06 (plan 29, cinquième task)**, part au merge de la 182. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS.

Cette task est **celle des coûts additionnels** : quatre textes en portent un (XP, rune, kill, et
un `[Repeat]`), et deux font jouer une carte **sans son coût** — l'une par l'adversaire.

## Le fait — RELEVÉ (main `5b66b223`, relevé de la 171 ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Elder Dragon (×2) | 118 | unité | `unsupported_ability` | `static:lethal_damage_override` | Baron Do Mf Things, Jayce Aurora Blue 1, Voilbear Dragon Storm |
| Crescent Guardian | 122 | unité | `unsupported_ability` | `static:additional_cost` | — |
| Isolate | 124 | sort | `unsupported_effect` | `move:from:battlefield:chosen` | — |
| Existential Dread | 134 | sort | `unsupported_node` | `conditional:replaces_previous:then:differs` | Vex Champion Deck, Vex Spiderlings |
| Insightful Investigator | 135 | unité | `targeting_effect` | `choose:zone:owner:target_binding` | — |
| The List | 138 | gear | `unsupported_node` | `name_tag` | — |
| Bone Skewer | 139 | sort | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` | Baron Do Mf Things, Teemo Turbo Tempo |
| Conscription | 140 | sort | `targeting_effect` | `conditional:then:choose` | — |
| Evelynn, Entrancing | 141 | unité Champion | `targeting_effect` | `optional:move:filter:namedConditions:is_different_location` | Vex Champion Deck |
| Heedless Resurrection | 142 | sort | `targeting_effect` | `play:filter:statComparisons:energy_cost` | Endless Jinx, Baron Do Mf Things |

Dix textes, onze impressions ; six sont jouées par une liste de référence.

## 1. Elder Dragon — « *Any amount of your damage is enough to kill enemy units. When you play me, choose up to one enemy unit at each location. Deal 1 to them.* » (142.4, 323.5, 465.2.c.5, 417)

Une passive qui **redéfinit le létal** : pour les dégâts dont le contrôleur est la source, toute
quantité est létale sur une unité ennemie. Relever où le moteur décide qu'un dégât est létal
(142.4 à la lecture, 323.5 au Cleanup, 465.2.c.5 à l'assignation de Combat — trois sites, comme le
Prevent de la 170) : c'est une **règle de létal par source**, à poser à un seul endroit que les
trois lisent. Le Play Effect : « up to one … at each location » est un choix par lieu (355.13),
puis un Deal collectif — qui, avec la passive, tue tout ce qu'il touche. Trois listes la jouent.

## 2. Crescent Guardian — « *If you've played a spell this turn, you may pay [Chaos] as an additional cost to play me. If you do, I enter ready.* » (356.2.b, 356.2.b.1, 356.4.f.1, 805.2.b, 369.3)

Un coût additionnel optionnel **sous condition d'un fait du tour** (un sort joué par le contrôleur,
au registre) — l'Accelerate (805) à condition. Le coût optionnel existe (126) ; la condition d'offre
manque. « *If you do* » : payé = décidé (356.4.f.1), l'entrée prête est le Replacement retardé de
la 805.2.b.

## 3. Isolate — « *Move an enemy unit from a battlefield to its base. Then, if there's an enemy unit alone at that battlefield, draw 1.* » (420.1, 740.2.a)

Un Move **vers la base** d'une unité ennemie prise à un battlefield (origine contrainte, destination
dérivée : sa base), puis une condition sur **le lieu d'origine** après le Move (« alone », 740.2.a :
aucune autre unité amie au même lieu — « amie » du point de vue de l'unité restée). Le lieu
d'origine d'un Move au registre, comme Lillia (181).

## 4. Existential Dread — « *[Action]. [Repeat] [2]. [Stun] an attacking enemy unit. If it's already stunned, return it to its owner's hand instead.* » (820, 423.1.a.1, 369.1)

Un « instead » sur l'**état** de la cible (déjà Stunned, 423.1.a.1 : un Stun sur une unité étourdie
ne fait rien) : la cible est une unité **attaquante** (filtre d'état de Combat), et c'est le `[Repeat]`
qui donne son sens à la carte — la seconde exécution trouve la cible étourdie par la première et la
renvoie en main (820.2 : les choix se refont, 820.2.a). Le `replaces_previous` existe (179) ; la
condition d'état `stunned` sur la cible liée manque. Deux listes.

## 5. Insightful Investigator — « *When you play me, choose an opponent. They reveal their hand. You may pay 2 XP to choose a card from their hand. If you do, they discard that card and draw 1.* » (424.3.a, 730.2, 355.10.a)

Révéler la main existe (97) ; le coût optionnel en résolution existe (117, `ResolutionCost`) — en
**XP** ici (730.2), relever si `ResolutionCost` sait dépenser de l'XP. La cible est **dans la main
adverse révélée** (355.10.a : révélée, elle est choisissable) ; la défausse est accomplie par
l'adversaire (411), puis sa pioche.

## 6. The List — « *As you play this, name a tag. [E]: Give a unit with the named tag -2 [M] this turn.* » (763, 148)

**Nommer un tag** au jeu (763 : un tag qui existe sur une carte ou un jeton) — un choix dont les
options sont **tout le vocabulaire des tags** (`TagVocabulary`, 113), mémorisé sur l'instance
(schéma : le tag nommé). L'activée filtre sur ce tag mémorisé. `Ivern, Friend to All` (177 : « choose
Bird, Cat, Dog, or Poro ») est le même choix restreint à quatre options — écrire le nommage pour X.

## 7. Bone Skewer — « *[Hidden]. Choose a battlefield. An opponent reveals their hand. You may choose a unit from it. They play that unit to that battlefield, ignoring any and all costs. When they do, [Stun] it.* » (424.3.a, 411, 349, 423.1)

Une carte jouée **par l'adversaire**, depuis sa main révélée, **sans coût**, à un lieu choisi par le
lanceur : le jeu par un autre siège d'une carte désignée existe (le sort joué en résolution par la
frame parquée, ADR 0070, 161 ; `ignoresCost`, 135) — ici le contrôleur de l'item n'est pas celui
qui joue (`playedBy`, 162). « When they do » : un déclencheur lié à ce jeu (390.5), qui étourdit
l'unité entrée. Deux listes.

## 8. Conscription — « *You may spend 5 XP as an additional cost to play this. Choose an enemy unit at a battlefield with 3 [M] or less. If you paid the additional cost, choose any enemy unit at a battlefield instead. Take control of it, exhaust it, and recall it.* » (356.2.b, 730.2, 355.9.b, 455, 456)

Un coût additionnel optionnel **en XP** (730.2), et une cible dont le **filtre dépend du coût payé**
(« instead » : la borne de Might tombe) — `foldPaidCostCondition` (169) sait lire « if you paid » ;
ici il porte sur le `TargetRequirement`, résolu au moment des choix (355). Prendre le contrôle
(130, `GainControl`), exhaust, recall (455-456 : pas un Move).

## 9. Evelynn, Entrancing — « *[Hidden]. [Backline]. When you play me from face down on your turn, you may move an enemy unit at a different location to my battlefield.* » (811.1.c.3, 826, 420.2.a)

Un déclencheur sur **l'origine du jeu** (depuis la face cachée, 811.1.c.3 — l'origine d'un item
existe, 135) et **le tour** (« on your turn »), avec un Move optionnel dont la cible est contrainte
par rapport à la source (« at a different location » — la contrainte de lieu relationnelle de Smoke
and Mirrors, 182). Une liste.

## 10. Heedless Resurrection — « *[Reaction]. As an additional cost to play this, kill a friendly unit. Play a unit from your trash that costs no more Energy and no more Power than the killed unit, ignoring its cost.* » (356.2.a.1, 357.2.a, 349, 206)

Un coût additionnel **obligatoire** qui désigne (117 : le `kill` en coût), puis un jeu depuis le
Trash **sans coût**, filtré par le coût **imprimé** (206) de l'unité tuée — un filtre de cible
**dérivé d'un objet du coût** (le modèle de Forgotten Signpost, 180). Deux listes.

## Ce qui existe (fichiers)

- le Prevent à trois sites (170), `DamagePrevention`, le Combat (465) ;
- le coût optionnel composite (126), `Accelerate` (42), `TurnLedger` ;
- le lieu d'origine d'un Move (181), le Move optionnel (125) ;
- `[Repeat]` (42, 171), `replaces_previous` (179) ;
- `revealHand` (97), `ResolutionCost` (117), `GainControl` (130), `Recall` (120) ;
- `TagVocabulary` (113), `OptionChoiceShape` (148) ;
- la frame parquée (ADR 0070), `playedBy` (162), `ignoresCost` (135), `foldPaidCostCondition` (169).

## Tranches

- **T1 — les coûts additionnels** : Crescent Guardian (n°2), Conscription (n°8), Heedless
  Resurrection (n°10), Insightful Investigator (n°5).
- **T2 — les Moves et les états** : Isolate (n°3), Evelynn (n°9), Existential Dread (n°4), The
  List (n°6).
- **T3** — Elder Dragon (n°1), Bone Skewer (n°7).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué :
  Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Baron Do Mf Things` / Garen
  (Elder Dragon, Bone Skewer, Heedless Resurrection), `Voilbear Dragon Storm` / Garen (Elder
  Dragon), `Vex Champion Deck` / Garen (Existential Dread, Evelynn), `Endless Jinx` / Garen ;
  0 gel ; chaque déplacement **expliqué par la carte** ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; le relevé d'UNL
  restant, par rang, pour la 184.

## Sortie attendue

−10 textes UNL (11 impressions). Schéma probable (le tag nommé de The List) — un numéro, un ADR.
Aucun ⚖️ : chaque carte suit une règle lue.

## Livrée

Worktree `agent-afdc0f2bb0934a74b` (branche `worktree-agent-afdc0f2bb0934a74b`), **opus-moteur**, 2026-10-06, sur
`main` `682c3857`. **Six textes entrent sur dix, six impressions : UNL refusées 71 → 65** ; couverture 201 / 869 / 267
→ **204 / 872 / 261** ([`#couverture-183`](#couverture-183)). **Aucun schéma ne monte** (état 1.80, CardAst 2.168) :
rien de ce qui entre ne stocke un fait que le plateau ne porte déjà, donc aucun ADR (0116 reste libre). Deux artefacts
réécrits par la grammaire (`Heedless Resurrection`, `Evelynn, Entrancing`). Commits `62059b42` (T1), `2aa21587` (T2),
`a3b70f78` (T3), puis T4-T5. **Quatre textes gardent leur refus nommé** — `Elder Dragon` (×2), `The List`, `Bone
Skewer`, `Heedless Resurrection` — et chacun dit ce qu'il coûte (écart 1).

- **T1 — les coûts additionnels.** `Conscription` : « *If you paid the additional cost, choose any enemy unit … instead* »
  est UNE désignation dont la population suit la décision de l'étape 2 (355.1.a, 356.4.f.1) — `PaidCostChoiceShape`
  réécrit l'artefact avec les choix figés (`#une-decision-de-letape-2`) ; le coût de 5 XP se lisait déjà (730.2).
  `Crescent Guardian` : la passive qui offre son coût sous condition d'un fait du tour (356.2.b.1, 363 —
  `RiftboundEffectCompiler` `#un-cout-sous-condition`, la condition lue par `EventOccurredConditionShape` et relue à
  chaque offre) et « *If you do, I enter ready* » comme remplacement de l'entrée (369.3, 805.6 — `CardAdditionalCost`
  `#entrer-pret`, lu par `PlayCard::enterTheBoard()`). `Insightful Investigator` : la désignation qui ouvre le `then`
  de la porte de coût est hissée avec les autres cibles (355.12, `#la-designation-en-tete-du-then`), la main d'en face se
  lit par les pas d'avant la porte, un `discard` LIÉ ne s'arrête pas dans une branche (lu sur le pas), et « *they draw
  1* » est pioché par le joueur désigné (`ExecutableEffect::Draw`, huitième effet `performedByChosenSeat()`, 413 / 411.1).
  `Heedless Resurrection` : la grammaire nomme désormais l'objet du COÛT (« *the killed unit* » → la liaison du Kill,
  359.3.e.14, `AstAssembler::resolveKilledByCost()`), et le refus dit ce qu'il reste (écart 1).
- **T2 — les Moves et les états.** `Isolate` : un Move note la case qu'il quitte (`CardInstance` `#la-case-davant`, son
  second écrivain) et « *at THAT battlefield* » compte la population à cette case, le rang du Move devenant le sujet
  (`AtTheBoundLocation`, 359.3.e.14 / 740.2.a). `Evelynn, Entrancing` : « *at a different location* » est
  `TargetRequirement::$awayFromSource` (`#ailleurs-que-la-source`), et la grammaire écrit « *to my battlefield* » comme la
  Location de la source (359.3.f.1). `Existential Dread` : « *If it's already stunned, return it … instead* » choisit
  entre deux instructions par l'état de la cible, lu AVANT l'instruction remplacée (369.1, 423.1.a.1 —
  `InsteadOnTheTargetStateShape`) ; le `[Repeat]` fait renvoyer à la seconde exécution ce que la première a étourdi.
- **T3** — `Elder Dragon` et `Bone Skewer` (et `The List`) gardent leur refus, tenus par un test.
- **T4 — la mesure** ([`#cpu-183`](#cpu-183)).
- **T5 — la documentation** ci-dessous et le [relevé d'UNL restant](#unl-restant-183) pour la 184.

### Écarts au cadrage, nommés

1. **Quatre textes n'entrent pas**, et ce qui les débloquerait :
   - `Elder Dragon` ×2 (`static:lethal_damage_override`) — « *Any amount of YOUR damage is enough to kill enemy units* »
     (142.4.c) demande de savoir **qui** a infligé les dégâts marqués : `CardInstance::$damage` est un nombre, sans
     provenance. Il faudrait la marquer (un schéma), la lire aux trois sites — 142.4.b au Cleanup (323.5), l'assignation
     de Combat (465.2.c.5 : 1 dégât suffit à assigner le létal) — et, derrière, son Play Effect « *up to one enemy unit
     at EACH location* » est une désignation PAR Location (355.13) que la grammaire avoue (`unrecordedRestriction`) ;
   - `The List` (`name_tag`) — « *As you play this, name a tag* » (763) : un choix parmi tout le vocabulaire de 763.1,
     mémorisé sur l'instance (un schéma), puis un filtre de cible sur ce tag. La grammaire l'écrit en déclenchée de pose
     et non en choix de l'étape 2 (355.1) ; zéro liste de référence ;
   - `Bone Skewer` (`reveal.from:hand:owner:chosen_opponent`) — « *An opponent reveals their hand … They play that unit to
     that battlefield, ignoring any and all costs* » : la grammaire écrit un rôle et non une désignation de joueur, et le
     jeu par l'ADVERSAIRE d'une carte de sa main vers un Battlefield qu'il ne contrôle pas forcément (au-delà de la
     355.2.a) n'a pas de chemin ; « *When they do, [Stun] it* » serait ensuite un déclencheur lié à ce jeu ;
   - `Heedless Resurrection` (`play:filter:statComparisons:energy_cost:than_the_designated`, nom affiné) — la cible se
     choisit à l'étape 2, le Kill du coût se paie à l'étape 4 (357.2) : il faudrait borner la cible par les unités amies
     tuables puis le Kill par la cible choisie (355.16, dont l'exemple est cette forme exacte).
2. **Aucun schéma, donc aucun ADR** : le cadrage prévoyait le tag nommé de `The List`, qui n'entre pas. La case quittée
   par un Move est TRANSITOIRE (non sérialisée, lue dans la même résolution), la stance de la case d'un Banish.
3. **`Conscription` : l'offre vérifie la forme nue.** `RiftboundTargetChoice::satisfiable()` compile sans choix, donc la
   carte n'est offerte que s'il existe un ennemi à 3 Might ou moins à un Battlefield, même quand le coût en XP lèverait la
   borne — moins que la carte, jamais plus ; la désignation elle-même compile avec la déclaration.
4. **`Insightful Investigator` : la carte se désigne à l'étape 2**, comme toute main révélée de ce moteur (task-99,
   `#la-main-revelee`) ; la 355.10.a, citée par le cadrage, dit le contraire pour une zone non publique — c'est l'écart
   que la task-99 a déjà nommé, pas un nouveau.
5. **`Isolate` : « *alone* » est lu « exactement une unité ennemie »** (l'artefact écrit `exactly 1`) : en Duel, une
   unité ennemie seule (740.2.a) est la seule unité ennemie du lieu.
6. **Déplacement hors UNL, nommé** : `Bedeviling Stranger` (RAD, Set non vérifié, non touché) change de refus,
   `conditional:existence:zone:role:target_binding` → `targeting_effect: conditional:then:return` — la Location liée se lit
   désormais, et la carte bute un cran plus bas. Toujours refusée.
7. **Les numéros relus** : tous ceux du cadrage existent (349 est le titre de section « *Playing Cards* », 148 est
   `Gear`). 126, 42, 170, 181, 171, 179, 97, 117, 130, 120, 113, 162, 135, 169, 180 et 125 sont des numéros de TASK.
8. **Le relevé d'entrée** était celui du cadrage : aucune des onze impressions n'était entrée ni n'avait changé de refus.
9. **La mesure ne voit qu'une carte** : sur 300 parties, seule `Evelynn, Entrancing` est jouée (9 parties de
   `Vex Champion Deck`), toujours depuis la main — sa déclenchée « *from face down* » ne part donc jamais en partie CPU.
   `Existential Dread` (deux listes) n'est jamais jouée : un `[Action]` contre une unité ATTAQUANTE demande une réponse en
   Showdown que `pass_always` ne donne pas.

<a id="mesures"></a>
## Mesures

<a id="releve-183"></a>
### Le relevé d'entrée — `main` `682c3857`, avant toute ligne de code

`make effects-coverage` : **201 / 869 / 267** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 6 / 42 / 99, SFD 45 / 243 / 0, **UNL 36 / 181 / 71**, VEN 21 / 119 / 97. Les dix textes du
cadrage (11 impressions) portent exactement les refus du tableau du relevé de la 171.

<a id="couverture-183"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`682c3857`) | 201 | 869 | 267 |
| après | **204** | **872** | **261** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 6 / 42 / 99 | 6 / 42 / 99 |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 36 / 181 / 71 | **39 / 184 / 65** |
| VEN | 21 / 119 / 97 | 21 / 119 / 97 |

Comparaison carte à carte des deux `var/set-coverage.json` : **8 lignes changent** — les six impressions entrées
(`Isolate`, `Existential Dread`, `Conscription` avec effet ; `Crescent Guardian`, `Insightful Investigator`, `Evelynn`
sans effet), `Heedless Resurrection` (refus affiné) et `Bedeviling Stranger` (écart 6). CardAst : 2 artefacts réécrits.

<a id="cpu-183"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Avant » rejoué sur le code de `682c3857` (`git checkout 682c3857 -- src` sur un arbre propre, artefacts et index
régénérés), « après » sur `a3b70f78`, base de la stack du worktree (`var/measure-setup.sh`, `var/measure-run.sh`, non
suivis).

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — identique graine par graine |
| Baron Do Mf Things / Garen Proving Grounds | 25-5, 23 205, 970 | **25-5, 23 205, 970** | aucune — identique graine par graine |
| Voilbear Dragon Storm / Garen Proving Grounds | 24-6, 22 463, 1 240 | **24-6, 22 463, 1 240** | aucune — identique graine par graine |
| Vex Champion Deck / Garen Proving Grounds | 2-28, 14 470, 839 | **3-27, 14 950, 862** | 2 (3, 8) |
| Endless Jinx / Garen Proving Grounds | 10-20, 19 840, 1 012 | **10-20, 19 840, 1 012** | aucune — identique graine par graine |

**0 gel sur 300 parties** (30/30 terminées partout). Baron, Voilbear et Endless Jinx ne jouent que des cartes qui
n'entrent pas (`Elder Dragon`, `Bone Skewer`, `Heedless Resurrection`), donc identiques. **Les deux graines déplacées de
Vex sont des parties où `Evelynn, Entrancing` a été jouée** (sonde du journal `session_decisions`, gestes `play:`
acceptés : 9 parties, graines 1, 2, 3, 8, 10, 24, 25, 26, 30 — les sept autres gardent leur longueur, la stance de
l'écart 13 de la 181) ; elle n'était pas jouable avant. `Existential Dread` n'est jouée dans aucune partie (écart 9).

**Les gardes** : `make test` **4 149** verts (3 notices PHPUnit, les mêmes qu'à la base ; 4 141 à la base, +8 dans
`UnleashedRanksHundredEighteenToHundredFortyTwoTest`), `make test-suites-check`, `make stan`, `make cs-check`,
`make moteur-check`, `make docs-check`, `make adr-index`, `make js-check`, `make js-test`, `make db-e2e` et
`make js-e2e-full` : **99 passés** (23,5 min), aucun rouge.

<a id="unl-restant-183"></a>
### Le relevé d'UNL restant, par rang — pour la 184 (après `a3b70f78`, 65 impressions refusées)

| Rang | Carte | Refus | Détail |
|---|---|---|---|
| 13 | Lotus Trap | `unsupported_effect` | `double:attribute:none` |
| 17 | Square Up | `unsupported_ability` | `additional_cost:repeat:discard` |
| 20 | Dancing Grenade | `unsupported_effect` | `play:source:controller_of_binding` |
| 45 | Forgotten Signpost | `unsupported_ability` | `activated_cost:exhaust:not_self` |
| 50 | Iascylla | `unsupported_node` | `delayed:applied:suspends:move` |
| 51 (×2) | Ivern, Nurturer | `unsupported_node` | `conditional:event_occurred:reveal` |
| 83 | Smoke and Mirrors | `targeting_effect` | `choose:unrecorded_restriction` |
| 86 | Zilean, Time Mage | `unsupported_ability` | `replacement:card_played` |
| 89 (×2) | Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` |
| 101 | Call to Battle | `unsupported_effect` | `move:to:battlefield:chosen` |
| 118 (×2) | Elder Dragon | `unsupported_ability` | `static:lethal_damage_override` |
| 138 | The List | `unsupported_node` | `name_tag` |
| 139 | Bone Skewer | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` |
| 142 | Heedless Resurrection | `targeting_effect` | `play:filter:statComparisons:energy_cost:than_the_designated` |
| 144 | Maduli the Gatekeeper | `unsupported_node` | `conditional:comparison:right:stat_ref` |
| 145 (×2) | Pyke, Returned | `trigger_subject_unknown` | `filtered/unrecorded` |
| 146 | Syndra, Transcendent | `unsupported_keyword` | `grant_keyword:repeat` |
| 147, 238 (×3) | Baron Nashor | `unsupported_node` | `create_token:battlefield` |
| 148 | Cursed Sarcophagus | `unsupported_field` | `banish.fromZone` |
| 150 (×2) | Vex, Apathetic | `trigger_subject_unknown` | `any/unrecorded` |
| 151 | Bandle Soldier | `unsupported_ability` | `static:level:replacement` |
| 154 | Crimson Pigeons | `unsupported_ability` | `static:target:self` |
| 156 | Loyal Poro | `unsupported_node` | `conditional:look_back` |
| 163 | Mageseeker Investigator | `unsupported_ability` | `static:applied_cost` |
| 164 | Safety Inspector | `unsupported_node` | `for_each:reference:each_player` |
| 165 | Shadow's Call | `targeting_effect` | `choose:filter:lacksKeywordIds` |
| 166 | Stalking Wolf | `unsupported_ability` | `additional_cost:mandatory:kill:action` |
| 167 | Starhound | `targeting_effect` | `return:filter:tags` |
| 168 | Undying Loyalty | `unsupported_node` | `cost_modifier:condition:unrecorded` |
| 169 | Ashe, Focused | `targeting_effect` | `choose:filter:no_type` |
| 170 | Atakhan | `unsupported_ability` | `additional_cost:optional:kill:cost_modifier` |
| 173 | Sacrifice | `unsupported_ability` | `additional_cost:mandatory:kill` |
| 174 | Shard of Undoing | `unsupported_trigger` | `filters:ordinal_occurrence:phase:beginning` |
| 177 (×2) | Ivern, Friend to All | `unsupported_node` | `choose_option:chosen_option:grant_tag` |
| 181, 226 (×3) | Virtuoso | `unsupported_node` | `conditional:existence:zone:banishment` |
| 182 | Curtain Call | `unsupported_ability` | `additional_cost:repeat:instances` |
| 186 | Death from Below | `unsupported_node` | `conditional:comparison:stat:might:target_binding` |
| 191, 231 (×3) | Wuju Master | `unsupported_ability` | `static:level:target:each` |
| 192 | Alpha Strike | `unsupported_field` | `deal_damage.distribution` |
| 196 | Daisy! | `unsupported_ability` | `static:cost_modifier:countedBy:tag_coverage_count` |
| 198 | Moonfall | `targeting_effect` | `choose:unrecorded_restriction` |
| 199, 235 (×3) | Deceiver | `unsupported_node` | `optional:discard:suspends` |
| 200 | Mirror Image | `unsupported_node` | `become_copy_of:source` |
| 205 | Abandoned Hall | `targeting_effect` | `optional:modifier:filter:controllerRef` |
| 206 | Altar of Blood | `unsupported_ability` | `would_instead:die:optional:payer:controller_of_binding` |
| 208 | Black Flame Altar | `unsupported_ability` | `static:target:filter:hasKeywordIds` |
| 210 | Forbidding Waste | `unsupported_ability` | `static:condition:alone:controller:any` |
| 211 | Forgotten Library | `unsupported_node` | `conditional:then:predict` |
| 213 | Gardens of Becoming | `unsupported_ability` | `static:grant_ability:activated:target:filter:namedConditions` |
| 214 | Ripper's Bay | `trigger_subject_unknown` | `unrecorded/any` |
| 215 | Star Spring | `unsupported_trigger` | `filter.lacksNamedConditions` |

Les rangs 13 à 101 sont les refus nommés des tasks précédentes du plan, 118 à 142 ceux de cette task (écart 1) ; la 184
commence au rang 144.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/` — six ancres au présent : `04` `#la-designation-en-tete-du-then`, `10`
  `#ailleurs-que-la-source`, `11` `#le-lieu-du-rang-lie` et `#un-etat-qui-choisit-linstruction`, `14`
  `#la-designation-decidee-par-le-cout` et `#un-cout-sous-condition` ; `MOTEUR_INDEX.md` régénéré ;
- `src/Plugin/Riftbound/.agent/database.md` — **rien** : aucun schéma ne monte ;
- `src/Plugin/Riftbound/.agent/plateau.md` — **rien** : les gestes des six cartes passent par des écrans qui existent
  (`play:…:additional`, `target:`, `rescost:`) ; zéro ligne de JS ;
- aucun ADR ; `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés ; `.agent/*.md` racine
  (`@`-importés) : **rien**.
