# Task 195 — VEN, rangs 34 à 55 : de Resonating Strike à Applied Researchers

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 23 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-07 (plan 30, deuxième task)**, part au merge de la 194. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS, `riftbound:playbook:derive` rejoué en T5.

Cette task est **celle d'Empower / Empowered** (827, 828, 441, 442) : quatre textes en portent, et
VEN en compte dix de plus dans les tasks suivantes — ce qui s'écrit ici (une Dependent Ability
d'`[Empowered]` de toute nature, le Disempower, l'Empower en coût ou à fin de tour) sert au reste
du Set. `EmpoweredAbility` (la 828 routée) existe pour une partie des formes : relever lesquelles.

## Le fait — RELEVÉ (main `44cbdbe1` ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Resonating Strike | 34 | sort | `targeting_effect` | `choose:unrecorded_restriction` | Shen Champion Deck |
| Sanction | 35 | sort | `unsupported_node` | `choice:mode:0:unsupported_effect:delayed:applied:disempower` | — |
| Sandstone Chimera | 36 | unité | `unsupported_ability` | `static:replacement` | — |
| Tomb-Raider Barbara | 37 | unité | `targeting_effect` | `conditional:then:choose` | Azir Emperor Of The Sands |
| Crumbling Sands | 39 | sort | `unsupported_node` | `conditional:event_occurred:card_played` | — |
| Decree of Focus | 40 | sort | `targeting_effect` | `choose:unrecorded_restriction` | Ornn Fire Below The Mountain |
| Astral Heron | 44 | unité | `unsupported_node` | `delayed:scope:none` | — |
| Helm of Suppression | 45 | gear | `unsupported_ability` | `static:cost_modifier:condition:instead` | Ornn Fire Below The Mountain |
| Otterpus | 53 | unité | `unsupported_ability` | `replacement:conquered` | — |
| Applied Researchers | 55 | unité | `unsupported_ability` | `static:empowered:cost_modifier` | Lux Infinite 1 |

Dix textes, dix impressions ; cinq listes de référence en jouent.

## 1. Resonating Strike — « *[Hidden]. [Reaction]. Choose a battlefield you control and a unit you control at a different location. Move that unit to that battlefield and give it +2 [M] this turn.* » (355.5, 811.1.d.2, 420.1)

Deux cibles dont la seconde est contrainte **par rapport à la première** (« at a different location
» — `$awayFromSource` de la 183 contraint par rapport à la SOURCE ; ici par rapport à une autre
cible : l'aveu 355.5 qui attend une contrainte entre cibles, le même manque que Smoke and Mirrors,
182, nommé au reliquat d'UNL). Puis un Move vers la première cible et un modificateur. Jouée
depuis la face cachée, le lieu caché est le battlefield choisi (811.1.d.2). Une liste.

## 2. Sanction — « *[Reaction]. Choose one — Empower a unit. Disempower it at end of turn. / Disempower a unit that's [Empowered]. Empower it at end of turn.* » (355.3, 441, 442.1, 390.2)

Deux modes symétriques, chacun un geste immédiat et son **inverse retardé à la fin du tour** (un
Delayed Trigger 390.2 sur « at end of turn » — le même événement que Sona, 194 — lié à la cible).
L'Empower et le Disempower existent (102 : `disempower` en coût ; 827-828) ; ce qui manque est
l'instruction retardée `disempower` / `empower` (`DelayedInstruction`, 160 : étendre son vocabulaire
d'actions) et le filtre « that's [Empowered] » (relever s'il existe pour une cible).

## 3. Sandstone Chimera — « *While I'm at a battlefield, players only channel 1 rune at the start of their Channel Phase.* » (315.3.b, 430, 369.1, 485.7)

Un Replacement **permanent et conditionnel** sur la tâche de la Channel Phase (315.3.b : « channels
2 runes » → 1), pour **les deux joueurs**, tant que la source est à un battlefield. Relever comment
la Channel Phase est jouée et poser le remplacement sur sa tâche — le modèle du Skip d'Endless
Riches (194, Draw Phase) : une **tâche de phase remplaçable**, écrite pour X (la 485.7, rune
supplémentaire du second joueur, en est une autre modulation : vérifier qu'elles se composent).

## 4. Tomb-Raider Barbara — « *When you play me, if you control 7 or more runes, choose an enemy gear. If it's [Empowered], disempower it. Otherwise, kill it.* » (383.4.a, 355, 442.1, 828)

Un Play Effect conditionné (le compte de runes, comme Esteemed Hierophant 194) dont la **cible est
choisie sous la condition** (`conditional:then:choose` : la condition se lit au jeu pour savoir s'il
y a une cible à désigner — 355 ; si elle ne tient pas, aucune cible), puis une branche sur
l'**état** de la cible (Empowered ou non — `InsteadOnTheTargetStateShape` de la 183, écrit pour
Stunned : l'étendre à Empowered). Une liste.

## 5. Crumbling Sands — « *[Reaction]. Counter a spell if an opponent has played another spell this turn.* » (425.1, 419.4)

Un `counter` (165, 182) sous condition d'un fait du tour **par siège adverse** (« an opponent has
played another spell this turn » : les sorts joués par l'adversaire au registre, hors celui qui est
contré — `card_played` existe au registre ; le compte par siège et l'exclusion de la cible manquent).

## 6. Decree of Focus — « *[Reaction]. Choose a friendly unit that's in combat with an enemy Fury unit or that's being chosen by an enemy Fury spell. Give it +4 [M] this turn.* » (355.5, 459, 355.9, 164.1)

Une cible amie filtrée par une **disjonction** de deux états : en Combat contre une unité d'un
domaine (459 : les participants d'un Combat ; le domaine, 164.1 — le filtre de Decree of Rage, 194)
**ou** actuellement ciblée par un sort ennemi d'un domaine (355.9 : les cibles d'un item de la Chain
— lisibles, 359.3.e.9.a, la 182 l'a fait pour Repulse). Une liste.

## 7. Astral Heron — « *When you play your first card each turn, if I'm at a battlefield, your next card costs [2][A][A] less.* » (383.1, 75, 356.4, 390.4)

Un déclencheur ordinal (« your first card each turn », `ordinal` au registre, 75) conditionné par le
lieu de la source, dont l'effet est une **remise retardée** (390.4 : une passive retardée) sur **la
prochaine carte** du contrôleur — une remise consommée à la première carte jouée ensuite (`delayed:
scope:none` : la portée « next card » n'est pas lue). `CostModifier` (168, 171) avec une
consommation « une fois » : le modèle de `CostModifier::$firstEachTurn` (Ornn's Forge, 171) mais
posé par un effet et non par une passive.

## 8. Helm of Suppression — « *[Empower] [4][Calm]. Opponents' spells cost [1] more. If this is [Empowered], they cost [1][A] more instead.* » (827.1.c.1, 356.5, 828.1.b, 369.1)

Un **surcoût** aux sorts adverses (356.5 : une modification du coût total — relever si `CostResolver`
sait un surcoût sur les cartes d'un AUTRE joueur ; Deflect, 809, en est un par cible) dont le
montant change sous `[Empowered]` (« instead » : un seul surcoût, +1 ou +1+A — le `replaces_previous`
sous condition, Combat Experience 180). L'Empower à coût de la 827.1.c.1 existe. Une liste.

## 9. Otterpus — « *If a player would score 1 point from conquering or holding during their first or second turn, they draw 1 instead.* » (369.1, 370.1.b, 468.1, 471.2, 115.1.c)

Un Replacement sur l'événement **Score** (468.1 : scorer est gagner des points — le point
d'interception est le Conquer / Hold, 471.2, pas le Gain) pour **tout joueur** pendant ses deux
premiers tours (le compte des tours par joueur, `turnsStartedBy()`, 171), remplacé par une pioche
**par ce joueur**. Le modèle de Forgotten Monument (171 : « can't score here until their third
turn ») en interdiction ; ici un remplacement.

## 10. Applied Researchers — « *[Empower] [3]. [Empowered][>] Your spells cost [1][A] less, to a minimum of [1].* » (827.1.c.1, 828.1.b, 356.4.b, 356.4.e)

Une Dependent Ability d'`[Empowered]` dont le [Text] est une **remise** (356.4.b) avec un **plancher**
(356.4.e : le minimum ne vaut que pour cette remise). `CostModifier` sait les remises par composante ;
le plancher par remise et l'enveloppe `[Empowered]` sur une remise manquent (`static:empowered:
cost_modifier`). Écrire l'enveloppe pour toute nature de [Text], comme le Level (180) : `Mel` (69),
`Aurok General` (130), `Gangplank` (86), `Defender of Tomorrow` (149) attendent la même. Une liste.

## Ce qui existe (fichiers)

- `EmpoweredAbility`, `Empower` / `Disempower` (102, 441-442), `KeywordsResolver` ;
- `$awayFromSource` (183), `TargetRequirement`, les cibles d'un item (182), le domaine (194) ;
- `DelayedInstruction` (160), `TurnLedger` (`ordinal`, 75 ; `card_played`) ;
- `CostModifier` (168, 171 : `$firstEachTurn`, `$onlyOnAdditionalCost`), `CostResolver`, `[Deflect]` (42) ;
- `InsteadOnTheTargetStateShape` (183), `replaces_previous` (179, 180) ;
- le Conquer / Hold et le Score (166, 171), `turnsStartedBy()` (171) ;
- la Channel Phase et la Draw Phase (le Skip de la 194 si elle est entrée).

## Tranches

- **T1 — Empower / Empowered** : Applied Researchers (n°10, l'enveloppe générique), Helm of
  Suppression (n°8), Sanction (n°2), Tomb-Raider Barbara (n°4).
- **T2 — les cibles et les conditions** : Resonating Strike (n°1), Decree of Focus (n°6), Crumbling
  Sands (n°5), Astral Heron (n°7).
- **T3 — les remplacements de tâche** : Sandstone Chimera (n°3), Otterpus (n°9).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué
  graine par graine : Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Ornn Fire
  Below The Mountain` / Garen (Decree of Focus, Helm), `Shen Champion Deck` / Garen (Resonating
  Strike), `Azir Emperor Of The Sands Germany Rocklho` / Garen (Barbara), `Lux Infinite 1` / Garen
  (Applied Researchers, `-d memory_limit=2G`) ; 0 gel ; chaque déplacement **expliqué par la carte** ;
  `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent,
  `riftbound:playbook:derive` ; le relevé de VEN restant, par rang, pour la 196.

## Sortie attendue

−10 textes VEN (10 impressions), plus ce que l'enveloppe `[Empowered]` fait entrer en avance.
Schéma possible (une remise retardée consommée, le compte des sorts par siège) — un numéro, un ADR.
Aucun ⚖️ : chaque carte suit une règle lue.

## Livrée

Worktree `agent-aba5c7c741648ae49` (branche `worktree-agent-aba5c7c741648ae49`), **opus-moteur**, 2026-10-08, sur `main`
`e64c03d6` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `e64c03d6` avant toute chose).
**Sept textes VEN entrent sur les neuf qui restaient au relevé d'entrée (sept impressions) : VEN refusées 79 → 72** ;
couverture 221 / 926 / 191 → **222 / 932 / 184** ([`#couverture-195`](#couverture-195)). Schéma d'état **1.86**
([ADR 0123](../adr/0123-schema-1-86-la-remise-jusqua-son-usage.md)) ; CardAst reste **2.172** (aucune grammaire ne
bouge, aucun artefact réécrit). `Resonating Strike` était déjà entrée (task-192) ; `Crumbling Sands` et `Decree of
Focus` gardent un refus nommé ([`#ecarts-195`](#ecarts-195)).

- **T1 — Empower / Empowered** (`10b0fc5b`).
  - **`Applied Researchers`** : l'enveloppe `[Empowered]` sur une REMISE (`EmpoweredAbility` `#lenveloppe`,
    `costModifiersIn()`) — le `[Text]` est lu par le lecteur de coût, la condition `is_empowered` de la 828.1.c relue sur
    la source à chaque calcul (`CostResolver::reaches()`), le plancher de la 356.4.e propre à cette remise.
  - **`Helm of Suppression`** : le « *instead* » d'un coût (`CostModifierShape` `#au-lieu-de`) — deux modificateurs aux
    conditions disjointes, la négation (`Not`) posée sur le tarif d'avant (`CostModifier::underCondition()`), jamais
    1 + 1 (356.5) ; le surcoût de `[A]` rejoint la composante `[A]` du coût (135.2.e.5) et non la couleur de la carte.
  - **`Sanction`** : l'effet `Disempower` (`ExecutableEffect::Disempower`, 442.1 / 442.1.a.1, `EffectExecutor::
    disempower()`) ; l'inverse retardé « *at end of turn* » passe par la capacité retardée liée existante (390.2), et le
    filtre « *that's [Empowered]* » était déjà lu.
  - **`Tomb-Raider Barbara`** : un CHOIX gardé par sa condition (`RiftboundEffectCompiler` `#un-choix-sous-condition`) —
    le `choose` porte le prédicat (`EffectStep::$activeWhile`, désormais écrit pour toute condition), sa cible n'est
    demandée qu'à 7 runes (355.5), et l'état de la cible tranche disempower / kill (359.3.e.14).
- **T2-T3** (`6261c78f`, `5f90f093`).
  - **`Astral Heron`** : la remise retardée sans borne de temps (`DelayedWindow::UntilConsumed`, 390.4, schéma 1.86),
    « *your next card* » lu sur les cartes qui se jouent (unité, gear, sort — `DelayedAbilityShape` `#sans-borne`), la
    condition de source de tête relevée dans la Trigger Condition (383.2.a.1, `TriggerEventConditionShape` : une capacité
    retardée ne vit pas dans une branche).
  - **`Sandstone Chimera`** et **`Otterpus`** : une procédure du jeu remplacée par une passive du Board
    (`ProcedureReplacement`, `ReplacedProcedure`, `ProcedureReplacementShape`, `PrintedCharacteristics::
    procedureReplacements()`), relue au site par `ProcedureReplacements` — la tâche de la Channel Phase
    (`RiftboundTurnEngine`, 315.3.b) et le point d'un Conquer ou d'un Hold (`CombatProcess`, `ScoreHolds`, 468.1 / 471.2,
    « *during their first or second turn* » sur le tour du joueur qui score, 115.1.c).
- **T4 — la mesure** ([`#cpu-195`](#cpu-195)), et le gel qu'elle a trouvé (`559ddffa`, écart n°8). **T5 — la
  documentation**, [le relevé de VEN restant](#releve-ven-195) pour la 196.

<a id="ecarts-195"></a>
### Écarts au cadrage, nommés

1. **`Resonating Strike` (rang 34) était déjà entrée** — par la task-192 (`StepBinding`, `notAtLocationOf`) ; constatée
   au relevé d'entrée, aucun code ici. Le cadrage comptait dix textes, il en restait **neuf**.
2. **`Crumbling Sands` garde son refus** (`unsupported_node: conditional:event_occurred:card_played`). La grammaire
   écrit délibérément que « *another* » n'ajoute rien (`InEffectConditionParser`, « *the countered spell is already
   excluded* ») — c'est faux pour ce moteur : un sort sur la Chain est **finalisé** (`ChainProcess::finalize()`, 419.4.b),
   donc le sort contré est au registre et compterait. La faire entrer sans « *another* » la ferait jouer FAUSSE. Coût :
   CardAst (le filtre `excludes` du fait pointant la cible du `counter`, qui n'a pas de liaison aujourd'hui) + un
   prédicat qui lit la cible de la branche à la résolution, et `$bySeat` à lever pour un `card_played` ennemi
   (`EventOccurredConditionShape`). Une tranche avec sa grammaire.
3. **`Decree of Focus` garde son refus** (`targeting_effect: choose:unrecorded_restriction`) : la grammaire n'écrit pas
   « *that's in combat with an enemy Fury unit or that's being chosen by an enemy Fury spell* ». Coût : CardAst (une
   disjonction de deux relations) + deux prédicats de cible — en Combat contre une unité ennemie d'un domaine (459, 164.1)
   et désignée par un sort ennemi d'un domaine sur la Chain (355.9). Une tranche avec sa grammaire. La carte n'est qu'en
   **Sideboard** d'`Ornn Fire Below The Mountain`.
4. **L'enveloppe `[Empowered]` est écrite pour la REMISE** et garde, pour trois natures, un refus par sa sorte
   (`static:empowered:{kind}`) : `activated` (`Defender of Tomorrow`, 149/194 — l'offre et le paiement d'une activée qui
   n'existe que sous le statut), `replacement` (`Gangplank, Naval`, 86/181 — un Replacement sur trois événements ciblés)
   et la population `each` (`Aurok General` 130, `Mel` 69 — la condition porte sur la SOURCE alors que `FriendlyGrant`
   lit la sienne sur l'objet visé, `#la-condition-porte-sur-le-visite` ; `Mel` demande en plus le `stat_grant_amplifier`).
   Aucune n'est dans le périmètre ; chacune garde son nom, et rien n'entre en avance par l'enveloppe.
5. **Le surcoût de `[A]` change une carte déjà entrée** : `Vex, Cheerless` (sfd-146-221, « *opponents' spells cost
   [1][A] more* » en combat) posait son `[A]` sur la composante de couleur ; il rejoint `[A]` (135.2.e.5). Mesuré : la
   paire `Vex Champion Deck` est identique graine par graine (le cas n'arrive pas dans ses 30 parties).
6. **`Sandstone Chimera` et la 485.7** : le remplacement fixe la tâche (1 rune), et la rune « *extra* » du second joueur
   s'ajoute APRÈS (2 à sa première Channel Phase) — la 485.7 nomme une rune de plus, pas la tâche. Deux passives qui
   remplacent la même tâche donnent le plus petit nombre (aucune carte n'en monte deux).
7. **`Otterpus`** : « *during their first or second turn* » se lit sur le tour du joueur qui score
   (`Boardgame::turnsStartedBy()` < 3 et c'est son tour) ; un tour additionnel n'est pas compté (l'écart de
   `turnsStartedBy()`, `Boardgame` `#lecart-du-tour-additionnel`). Le remplacement n'est posé qu'à un point qui serait
   scoré : un Score interdit (054.1) ou un Final Point refusé (471.1.b) ne se remplace pas. Une pioche sur un deck vide
   ne pioche rien (`Draw::fromMainDeck()`), comme toute pioche.
8. **Un gel trouvé par la mesure, et levé** (`559ddffa`) : graine 2 de `Lux Infinite 1` / `Garen Proving Grounds`,
   « *Rule 444: seat 0 … left a Pending Chain Item nothing can pay* ». Ce n'est pas une carte de la task : `Promising
   Future` jouait `Sacrifice` (un jeu LIMITÉ, 419.3) avec une unité [Mighty] au Board, et le chemin limité ne pose pas la
   désignation d'un coût additionnel OBLIGATOIRE (357.2) — l'item restait Pending. La trajectoire y menait parce
   qu'`Applied Researchers` est désormais jouée. Corrigé côté sûr : `RiftboundLimitedSpellReader::playable()` refuse
   un jeu limité d'un sort à coût obligatoire qui désigne (419.3.c — MOINS que la carte, jamais un gel). Coût du vrai
   geste : poser la désignation du coût sur le chemin limité (`PlayCard::playSpellByEffect()`, la question de la 355.15).
   `Lux Infinite Combo` porte la même paire de cartes et n'a pas été remesurée (aucune carte de la task).
9. **T2 et T3 en un commit** (plus un commit de recensements) : `ProcedureReplacements` et la remise retardée touchent
   les mêmes sites de coût et de tour que leurs tests, écrits ensemble.
10. **Les numéros relus, et ceux du cadrage corrigés.** Relus : 827.1.c.1, 828.1.b, 828.1.b.1, 828.1.c, 441.1,
    441.1.c, 442.1, 442.1.a.1, 356.4.b, 356.4.e, 356.5, 135.2.e.5, 369.1, 370.1.b, 390.2, 390.4, 317.2.c, 355.3, 355.5,
    355.9, 359.3.e.6, 359.3.e.14.a, 383.1, 383.2.a.1, 383.4.a, 419.1, 419.4, 425.1, 413.1, 428, 459, 164.1, 315.3.b,
    485.7, 468.1, 471.2, 115.1.c, 811.1.d.2, 420.1. **Corrigés** : `Helm of Suppression` cite la 828.1.b, la règle qui
    décide du statut est la **828.1.c** (l'activité de la Dependent Ability) et, pour le « *instead* », la **356.5** lue
    avec la 369.1 ; `Astral Heron` cite « 75 » — un numéro de TASK, la règle du « *first card each turn* » étant la
    383.1 ; le surcoût de `[A]` relève de la **135.2.e.5**, que le cadrage ne citait pas. 102, 160, 171, 180, 182, 183,
    186, 191, 192, 194, 165, 166, 168, 179 sont des numéros de TASK.
11. **`make db-e2e` / `make js-e2e*` non joués** (consigne de la session : l'e2e se joue sur `main` au merge).

<a id="mesures"></a>
## Mesures

<a id="releve-195"></a>
### Le relevé d'entrée — `main` `e64c03d6`, avant toute ligne de code

`make effects-coverage` : **221 / 926 / 191** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 7 / 43 / 98, SFD 45 / 243 / 0, UNL 49 / 225 / 14, **VEN 27 / 131 / 79**. Des dix textes du
cadrage, **`Resonating Strike` (rang 34) est exécutable** (entrée par la task-192) ; les neuf autres sont refusés sous
les noms du cadrage, à l'identique.

<a id="couverture-195"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`e64c03d6`) | 221 | 926 | 191 |
| après | **222** | **932** | **184** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 7 / 43 / 98 | 7 / 43 / 98 (non touché) |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 49 / 225 / 14 | 49 / 225 / 14 |
| VEN | 27 / 131 / 79 | **28 / 137 / 72** |

Comparaison carte à carte des deux `var/set-coverage.json` : **8 lignes changent, toutes VEN** — entre avec effet
`Sanction` ; entrent sans effet `Applied Researchers`, `Helm of Suppression`, `Tomb-Raider Barbara`, `Astral Heron`,
`Sandstone Chimera`, `Otterpus` ; `Lacerate` change de refus (`unsupported_effect: disempower` →
`unsupported_node: conditional:comparison:stat:might:target_binding` — son Disempower passe, sa borne de Might non). Aucune
autre. Artefacts CardAst : **aucun** ne diffère (aucune grammaire touchée).

<a id="cpu-195"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur le code de `5f90f093` (puis `559ddffa` pour `Lux Infinite 1`, le gel levé), « avant » REJOUÉ dans le
worktree sur le code de `e64c03d6` (`git checkout e64c03d6 -- src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service
src/Plugin/Riftbound/Ast`, artefacts et index régénérés — VEN 27 / 131 / 79 relu —, `cache:clear --no-debug`, puis
`git checkout HEAD -- …` et régénération), base de dev de la stack du worktree. Les gestes relus dans
`session_decisions` (parties « après », `play:` / `activate:` acceptés).

**Le relevé des listes** (`grep` dans `Resources/Decks/*.txt`, MainDeck contre Sideboard) : `Helm of Suppression` ×1 en
MainDeck d'`Ornn Fire Below The Mountain` (dont `Decree of Focus` ×2 est en **Sideboard**) ; `Applied Researchers` ×3 en
MainDeck de `Lux Infinite 1` ; `Tomb-Raider Barbara` ×2 en **Sideboard** d'`Azir Emperor Of The Sands Germany Rocklho` ;
`Resonating Strike` ×1 en MainDeck de `Shen Champion Deck` (entrée par la 192) ; `Vex, Cheerless` ×1 en MainDeck de
`Vex Champion Deck` (le surcoût de `[A]`, écart n°5). Aucune liste ne joue `Sanction`, `Sandstone Chimera`, `Crumbling
Sands`, `Astral Heron` ni `Otterpus`.

| Paire (contre Garen Proving Grounds) | avant (V / D, pas, cartes jouées) | après | Graines déplacées | Ce qui l'explique |
|---|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 (la référence) | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` identique à la référence | aucune carte de la task |
| Ornn Fire Below The Mountain | 11-19, 21 665, 1 032 | **11-19, 21 549, 1 039** | 14, 20, 29 (trois) | `Helm of Suppression` jouée aux trois (jouée sur 12 graines ; refusée avant, donc injouable) |
| Lux Infinite 1 | 0-30, 26 053, 1 785 | **1-29, 27 412, 1 871** | 2, 4-11, 13, 15-24, 26-29 (vingt-quatre) | `Applied Researchers` jouée aux trente graines (2 à 6 fois) ; six graines restent identiques. Graine 2 : le gel de l'écart n°8, levé |
| Vex Champion Deck | 2-28, 15 563, 892 | **2-28, 15 563, 892** | aucune | le surcoût de `[A]` de `Vex, Cheerless` n'arrive pas |
| Azir Emperor Of The Sands Germany Rocklho | 0-30, 14 470, 885 | **0-30, 14 470, 885** | aucune | `Tomb-Raider Barbara` en Sideboard |
| Shen Champion Deck | 6-24, 16 895, 923 | **6-24, 16 895, 923** | aucune | `Resonating Strike` déjà entrée (192) |

Séries « avant » / « après » : `Ornn Fire Below The Mountain`
`21,22,20,17,16,25,30,24,20,19,20,23,18,24,16,19,19,22,17,15,20,29,17,18,19,17,21,23,22,18` /
`21,22,20,17,16,25,30,24,20,19,20,23,18,21,16,19,19,22,17,17,20,29,17,18,19,17,21,23,25,18` ; `Lux Infinite 1`
`20,26,26,22,25,24,25,26,20,25,27,29,26,25,24,21,22,25,24,23,22,25,17,24,27,24,20,22,25,18` /
`20,28,26,26,32,26,24,22,27,27,28,29,28,25,27,22,21,28,22,22,19,26,26,27,27,25,21,23,22,18`. La mesure ne juge pas les
paires : elle dit que deux cartes refusées sont désormais jouées.

**Le gel** : la première passe « après » de `Lux Infinite 1` s'est arrêtée à la graine 2 (écart n°8) ; rejouée sur
`559ddffa`, **30/30**. **0 gel sur 360 parties retenues** (« Terminées 30/30 » et « sans gagnant : 0 » partout : 180
avant, 180 après). Les textes qu'aucune liste ne joue ont leur partie scénarisée (`VendettaRanksThirtyFourToFiftyFiveTest`).

<a id="gardes-195"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 218 tests, OK** (3 notices PHPUnit, les mêmes qu’à la base) — 4 209 à l’entrée, +9 (`VendettaRanksThirtyFourToFiftyFiveTest`) ; recensements tenus (`RiftboundPlayableCardsTest` +4 dans les deux listes, `RiftboundUseRestrictionTest` +2, l’exemple sans handler `disempower` → `burn_out` dans `ExecutableEffectTest` et `RiftboundEffectCompilerTest`, `RiftboundEmpoweredAbilityTest` écarte la remise des accords) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 218 = somme des suites) |
| `make js-check` / `make js-test` | verts (287 tests) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 124 (ADR 0123) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis pour chaque paire
`riftbound:game:measure --no-debug --deck1=… --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-ven-195"></a>
## Le relevé de VEN restant — ce sur quoi la 196 se cadre (`main` + task-195)

Le rang 22 (`Endless Riches`) a sa task dédiée (task-194 `#endless-riches-194`) ; `Crumbling Sands` (39) et `Decree of
Focus` (40) attendent chacune une tranche avec sa grammaire (écarts n°2 et n°3) ; la 196 part du rang 56.

**72 impressions VEN refusées** (56 noms), par motif : `unsupported_ability` 24, `unsupported_node` 20, `targeting_effect` 10, `unsupported_trigger` 9, `unsupported_effect` 5, `unsupported_field` 2, `unsupported_keyword` 2.

Par tranche de rang : 1–50 : 3, 51–100 : 21, 101–150 : 26, 151–200 : 22.

| Rang | Carte | Refus | Détail | Texte |
|---|---|---|---|---|
| 22 | `ven-022-166` Endless Riches | `targeting_effect` | `banish:determiner:all` | When you play this, banish your hand and trash, then [Burn 7]. Skip your Draw Phase. You may play cards from your trash. If a card would go to your trash from a… |
| 39 | `ven-039-166` Crumbling Sands | `unsupported_node` | `conditional:event_occurred:card_played` | [Reaction] (Play any time, even before spells and abilities resolve.) Counter a spell if an opponent has played another spell this turn. |
| 40 | `ven-040-166` Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` | [Reaction] (Play any time, even before spells and abilities resolve.) Choose a friendly unit that's in combat with an enemy Fury (:rb_rune_fury:) unit or that's… |
| 59 | `ven-059-166` Shock Blast | `unsupported_node` | `cost_modifier:condition:existence:filter:no_type` | [Action] (Play on your turn or in showdowns.) This costs :rb_energy_2: less if you control something that's [Empowered]. Deal 4 to a unit at a battlefield. |
| 61 | `ven-061-166` Decree of Insight | `unsupported_node` | `modifier:operation:ignore_keyword` | [Reaction] (Play any time, even before spells and abilities resolve.) Ignore [Deflect] while paying this spell's cost. Give an enemy Body (:rb_rune_body:) unit … |
| 63 | `ven-063-166` Nasus, Guardian of Knowledge | `unsupported_trigger` | `filter.namedConditions:is_at_my_battlefield` | Once each turn, when an enemy unit here dies, channel 1 rune exhausted. |
| 63 | `ven-063a-166` Nasus, Guardian of Knowledge | `unsupported_trigger` | `filter.namedConditions:is_at_my_battlefield` | Once each turn, when an enemy unit here dies, channel 1 rune exhausted. |
| 65 | `ven-065-166` Swain, Visionary | `unsupported_node` | `conditional:event_occurred:card_played` | [Vision] (When you play me, look at the top card of your Main Deck. You may recycle it.) When I conquer, if you've played a non-token unit, a non-token gear, an… |
| 67 | `ven-067-166` Bottled Constellation | `unsupported_node` | `cost_gated:optional:kill:several` | At the start of your Main Phase, you may kill 3 other friendly units and/or gear to score 1 point. |
| 69 | `ven-069-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. [Empower] :rb_energy_3: (:rb_energy_3:: Empower me. Use only if not Empowered.) [Empowered][>] Your spells and abilities can't be coun… |
| 69 | `ven-069a-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. [Empower] :rb_energy_3: [Empowered][>] Your spells and abilities can't be countered. If a spell or ability you control would give -:rb… |
| 74 | `ven-074-166` Legion Marauder | `unsupported_ability` | `activated_cost:cost_choice` | [Empower] — :rb_energy_1: or :rb_rune_body: (Pay either cost: Empower me. Use only if not Empowered.) [Empowered][>] I have +1 :rb_might:. |
| 75 | `ven-075-166` Platewyrm Egg | `unsupported_effect` | `add_resource:conditional` | This enters exhausted. [Empower] — :rb_energy_1:, :rb_exhaust: (Pay the cost: Empower this. Use only if not Empowered.) [Reaction][>] :rb_exhaust:: [Add] :rb_en… |
| 80 | `ven-080-166` Noxian Demolitionist | `targeting_effect` | `optional:kill:filter:statComparisons:energy_cost` | When I conquer, you may kill a gear with Energy cost no more than my Might. |
| 82 | `ven-082-166` Profiteer | `unsupported_node` | `cost_gated:optional:disempower:other` | When you play me, you may disempower something you control to empower a legend, unit, or gear. |
| 83 | `ven-083-166` Rampage | `targeting_effect` | `modifier:determiner:the` | As you play this, you may pay :rb_rune_body: as an additional cost. Choose a friendly unit and an enemy unit. If you paid the additional cost, give the friendly… |
| 85 | `ven-085-166` Decree of Strength | `unsupported_field` | `recycle.source:player` | Choose an opponent. They reveal their hand and you choose a Mind (:rb_rune_mind:) card from it. They recycle that card. |
| 86 | `ven-086-166` Gangplank, Naval | `unsupported_ability` | `static:empowered:replacement` | [Empower] :rb_rune_body::rb_rune_body: (:rb_rune_body::rb_rune_body:: Empower me. Use only if not Empowered.) [Empowered][>] If a spell or ability that chooses … |
| 89 | `ven-089-166` Wild Claw | `targeting_effect` | `optional:empower:determiner:self` | Look at the top 5 cards of your Main Deck. You may banish a unit or gear from among them and play it, reducing its Energy cost by :rb_energy_5:. Recycle the res… |
| 91 | `ven-091-166` Corrupted Dragon | `unsupported_ability` | `replacement:entered_board:condition:logical` | If your score is not within 3 points of the Victory Score, I enter ready. When I attack, you may move any number of enemy units here each with 5 :rb_might: or l… |
| 95 | `ven-095-166` Shadow Order Disciple | `unsupported_node` | `cost_gated:optional:burn` | When I move, you may [Burn 1] to give me +1 :rb_might: this turn. (To Burn 1, put the top card of your Main Deck into your trash.) |
| 97 | `ven-097-166` Spiderling | `unsupported_ability` | `static:amount:count:filter:excludes` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) I have +1 :rb_might: for each other unit you control here with my name. Your de… |
| 98 | `ven-098-166` Stargazer | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | Spells with [Flow] you play from your trash cost :rb_energy_2: less, to a minimum of :rb_energy_1:. |
| 99 | `ven-099-166` Tornado Warrior | `targeting_effect` | `optional:empower:filter:no_type` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) When you play me from face down, you may empower something here. Disempower it … |
| 101 | `ven-101-166` Gust Monk | `unsupported_node` | `cost_gated:banish` | You may pay :rb_energy_1: as an additional cost to play me. When you play me, if you paid the additional cost, banish a card from any trash to give a unit [Assa… |
| 103 | `ven-103-166` Shadows of the Past | `unsupported_effect` | `return:from:trash:owner:none` | Return up to 2 units from trashes to their owners' hands. |
| 104 | `ven-104-166` Tail-Cloaked Matriarch | `unsupported_effect` | `play:binding:unrecorded` | [Empower] :rb_energy_2::rb_rune_chaos: (:rb_energy_2::rb_rune_chaos:: Empower me. Use only if not Empowered.) When I become [Empowered], you may choose a unit i… |
| 106 | `ven-106-166` Wind and Ghosts | `unsupported_node` | `conditional:comparison:stat:might:target_binding` | [Action] (Play on your turn or in showdowns.) Choose a unit at a battlefield. If it has 3 :rb_might: or less, banish it. Otherwise, return it to its owner's han… |
| 108 | `ven-108-166` Forgotten Relic | `unsupported_node` | `delayed:nested:subject` | When you play this or at the start of your Beginning Phase, [Burn 1]. When you burn a unit this way, do this: Give a friendly unit +:rb_might: equal to the burn… |
| 111 | `ven-111-166` Minah Swiftfoot | `unsupported_node` | `choice:mode:0:unsupported_field:discard.source:each_player:chooses` | When I move to a battlefield, choose one — Each player discards 1. Each player draws 1. |
| 112 | `ven-112-166` Zed, Without a Sound | `unsupported_effect` | `move:to:battlefield:ref:location_of_binding` | When I conquer, play a 0 :rb_might: Shadow Clone unit token to your base. (It has "When I attack, you may banish a unit from your trash. If you do, give me [Ass… |
| 112 | `ven-112a-166` Zed, Without a Sound | `unsupported_effect` | `move:to:battlefield:ref:location_of_binding` | When I conquer, play a 0 :rb_might: Shadow Clone unit token to your base. [Action][>] :rb_energy_1::rb_rune_chaos:: Move me and a Shadow Clone you control to ea… |
| 113 | `ven-113-166` Kennen, Storm of Shuriken | `unsupported_keyword` | `grant_keyword:flow` | When you play me, [Burn 2]. (Put the top 2 cards of your Main Deck into your trash.) When I conquer, give a spell in your trash [Flow] equal to its cost this tu… |
| 113 | `ven-113a-166` Kennen, Storm of Shuriken | `unsupported_keyword` | `grant_keyword:flow` | When you play me, [Burn 2]. When I conquer, give a spell in your trash [Flow] equal to its cost this turn. |
| 114 | `ven-114-166` Kharox | `targeting_effect` | `optional:sequence` | [Empower] :rb_energy_6::rb_rune_chaos::rb_rune_chaos: (:rb_energy_6::rb_rune_chaos::rb_rune_chaos:: Empower me. Use only if not Empowered.) When I become [Empow… |
| 115 | `ven-115-166` Ocean Drake | `targeting_effect` | `optional:return:filter:lacksTags` | You may play me to an open battlefield. When you play me, you may return a non-Dragon unit to its owner's hand. |
| 117 | `ven-117-166` Disciple of Shen | `unsupported_ability` | `static:target:self` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) I have [Shield 3] while I'm at a battlefield with exactly one other unit you co… |
| 119 | `ven-119-166` Keeper of Law | `unsupported_ability` | `static:cost_modifier:condition:existence:battlefield:controller:friendly` | I cost :rb_energy_2::rb_rune_order: less if you control a battlefield with exactly two units there. |
| 125 | `ven-125-166` Hungry Wolf | `unsupported_node` | `modifier:permission:activate_this_ability` | :rb_rune_order:: Ready me and give me +1 :rb_might: this turn. Use only if you've chosen an enemy unit this turn and only once each turn. |
| 127 | `ven-127-166` Lacerate | `unsupported_node` | `conditional:comparison:stat:might:target_binding` | Choose a unit. If it's [Empowered], disempower it. Then kill it if it has 3 :rb_might: or less. [Flow] :rb_energy_4::rb_rune_order::rb_rune_order: (You may play… |
| 129 | `ven-129-166` Sacred Protector | `unsupported_ability` | `static:condition:unresolved` | I don't deal combat damage unless I'm at a battlefield with exactly one other unit you control. |
| 130 | `ven-130-166` Aurok General | `unsupported_ability` | `static:empowered:target:each` | [Empower] :rb_energy_3::rb_rune_order: (:rb_energy_3::rb_rune_order:: Empower me. Use only if not Empowered.) [Empowered][>] Your units that are [Empowered] hav… |
| 132 | `ven-132-166` Fallen Feline | `unsupported_node` | `name_tag` | When you play me, name a spell. While I'm at a battlefield, opponents can't play spells with that name. |
| 134 | `ven-134-166` Kayle, Justified | `unsupported_ability` | `static:granted_permission:be_empowered_again` | [Empower] :rb_energy_3: (:rb_energy_3:: Empower me.) I can be [Empowered] up to three times. I have +2 :rb_might: for each time I'm [Empowered]. While I'm [Empo… |
| 137 | `ven-137-166` Shady Spectacles | `unsupported_ability` | `static:choose` | [Equip] :rb_energy_1::rb_rune_order: (:rb_energy_1::rb_rune_order:: Attach this to a unit you control.) As this is attached to a unit, choose another friendly u… |
| 139 | `ven-139-166` Rogue Assassin | `unsupported_node` | `conditional:named:is_your_turn` | [Empower] :rb_energy_3::rb_rune_rainbow: (:rb_energy_3::rb_rune_rainbow:: Empower this. Use only if not Empowered.) [Action][>] :rb_exhaust:: If it's your turn,… |
| 142 | `ven-142-166` Dominus | `unsupported_node` | `grant_ability:activated` | [Action] (Play on your turn or in showdowns.) This turn, double a unit's Might and give it ":rb_rune_rainbow::rb_rune_rainbow:: Ready me." |
| 143 | `ven-143-166` Master of Shadows | `unsupported_trigger` | `filter.ownedBy` | When you banish a card you own, empower me. (I become Empowered if I'm not already.) [Action][>] Disempower me, :rb_exhaust:: Discard 1, then draw 1. |
| 145 | `ven-145-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 149 | `ven-149-166` Defender of Tomorrow | `unsupported_ability` | `static:empowered:activated` | [Empower] :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: (:rb_energy_2::rb_rune_rainbow::rb_rune_rainbow:: Empower me. Use only if not Empowered.) :rb_energy_1… |
| 152 | `ven-152-166` Rebuttal | `targeting_effect` | `choose:unrecorded_restriction` | [Reaction] (Play any time, even before spells and abilities resolve.) Choose a spell with Energy cost no more than :rb_energy_4:. You may pay :rb_rune_rainbow:.… |
| 156 | `ven-156-166` Lightning Rush | `targeting_effect` | `optional:choose:filter:no_type` | Look at the top 3 cards of your Main Deck. You may choose a card from among them and draw it. Put the rest into your trash. [Flow] :rb_energy_2::rb_rune_rainbow… |
| 157 | `ven-157-166` Dragon Roost | `unsupported_ability` | `additional_cost:applies_to_other` | Any player may pay :rb_rune_rainbow::rb_rune_rainbow: as an additional cost to play a Dragon. If they do, they play it to this battlefield. |
| 158 | `ven-158-166` Heisho, Shell of the World | `unsupported_ability` | `static:operation:ignore_keyword` | Players ignore [Deflect] while paying for spells and abilities choosing something here. |
| 160 | `ven-160-166` Mystic Vortex | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | During showdowns here, cards with [Reaction] cost :rb_rune_rainbow: more to play. (Hidden cards have [Reaction].) |
| 161 | `ven-161-166` Piltovan Forge | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | While you control this battlefield, the first friendly gear activated ability played each turn costs :rb_energy_1: less. |
| 162 | `ven-162-166` Protective Sands | `unsupported_node` | `conditional:branch:cost_gated:suspends` | When you conquer here, if you control 4 or fewer runes, you may pay :rb_energy_1: to draw 1. |
| 163 | `ven-163-166` Risen Altar | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | [Empower] costs of your units here cost :rb_energy_1: or :rb_rune_rainbow: less. |
| 164 | `ven-164-166` Sandswept Tomb | `unsupported_ability` | `static:cost_modifier:filter:targetsFilter` | Each spell that chooses one or more units here that are friendly to it costs :rb_rune_rainbow: less. |
| 166 | `ven-166-166` Threshold of the Gray | `unsupported_field` | `add_resource.source` | When combat starts here, the attacker and defender each [Add] :rb_energy_1:. |
| 173 | `ven-173-166` Swain, Visionary | `unsupported_node` | `conditional:event_occurred:card_played` | [Vision] When I conquer, if you've played a non-token unit, a non-token gear, and a spell this turn, you score 1 point. |
| 178 | `ven-178-166` Nasus, Guardian of Knowledge | `unsupported_trigger` | `filter.namedConditions:is_at_my_battlefield` | Once each turn, when an enemy unit here dies, channel 1 rune exhausted. |
| 181 | `ven-181-166` Gangplank, Naval | `unsupported_ability` | `static:empowered:replacement` | [Empower] :rb_rune_body::rb_rune_body: [Empowered][>] If a spell or ability that chooses me would stun me, give me -:rb_might:, or return me to hand, give me +3… |
| 185 | `ven-185-166` Kayle, Justified | `unsupported_ability` | `static:granted_permission:be_empowered_again` | [Empower] :rb_energy_3: (:rb_energy_3:: Empower me.) I can be [Empowered] up to three times. I have +2 :rb_might: for each time I’m [Empowered]. While I'm [Empo… |
| 189 | `ven-189-166` Rogue Assassin | `unsupported_node` | `conditional:named:is_your_turn` | [Empower] :rb_energy_3::rb_rune_rainbow: [Action][>] :rb_exhaust:: If it's your turn, move a friendly unit in a showdown to base and if I'm [Empowered], ready i… |
| 189 | `ven-189-star-166` Rogue Assassin | `unsupported_node` | `conditional:named:is_your_turn` | [Empower] :rb_energy_3::rb_rune_rainbow: [Action][>] :rb_exhaust:: If it's your turn, move a friendly unit in a showdown to base and if I'm [Empowered], ready i… |
| 191 | `ven-191-166` Master of Shadows | `unsupported_trigger` | `filter.ownedBy` | When you banish a card you own, empower me. [Action][>] Disempower me, :rb_exhaust:: Discard 1, then draw 1. |
| 191 | `ven-191-star-166` Master of Shadows | `unsupported_trigger` | `filter.ownedBy` | When you banish a card you own, empower me. [Action][>] Disempower me, :rb_exhaust:: Discard 1, then draw 1. |
| 192 | `ven-192-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 192 | `ven-192-star-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 194 | `ven-194-166` Defender of Tomorrow | `unsupported_ability` | `static:empowered:activated` | [Empower] :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: :rb_energy_1:, :rb_exhaust:: Ready a gear. [Empowered][>] :rb_energy_1:, :rb_exhaust:: Ready 2 gear. |
| 194 | `ven-194-star-166` Defender of Tomorrow | `unsupported_ability` | `static:empowered:activated` | [Empower] :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: :rb_energy_1:, :rb_exhaust:: Ready a gear. [Empowered][>] :rb_energy_1:, :rb_exhaust:: Ready 2 gear. |

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md` — `#disempower-en-effet`.
- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#la-remise-jusqua-son-usage`,
  `#une-procedure-remplacee`.
- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — `#un-choix-sous-condition`.
- `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md` — `#lenveloppe-empowered-sur-une-remise`,
  `#un-surcout-au-lieu-de` ; `MOTEUR_INDEX.md` régénéré.
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.86** de la table des versions d'état ; ADR 0123.
  `docs/adr/README.md`, `.agent/mesures.md` et `docs/rules-citations.md` régénérés ; `src/Plugin/Riftbound/.agent/plateau.md` :
  rien (aucun écart d'écran — les deux procédures remplacées ne demandent aucune question, et l'effet Disempower se lit
  sur le statut `empowered` que les vues servent déjà).
