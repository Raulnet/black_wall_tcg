# Task 195 — VEN, rangs 34 à 55 : de Resonating Strike à Applied Researchers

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
