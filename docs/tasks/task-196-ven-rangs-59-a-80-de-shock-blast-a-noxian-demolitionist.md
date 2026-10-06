# Task 196 — VEN, rangs 59 à 80 : de Shock Blast à Noxian Demolitionist

**Cadrée le 2026-10-07 (plan 30, troisième task)**, part au merge de la 195. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS, `riftbound:playbook:derive` rejoué en T5.

Cinq des dix textes portent `[Empower]` / `[Empowered]` : l'enveloppe générique de la 195 doit en
faire entrer en avance — le relevé d'entrée le dira. Trois autres sont des **coûts d'Empower non
standard** (827.1.c.2, 827.1.c.3) : « [1] or [Body] », « [1], exhaust », et une remise sous
condition d'un Empowered quelconque.

## Le fait — RELEVÉ (main `44cbdbe1` ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Shock Blast | 59 | sort | `unsupported_node` | `cost_modifier:condition:existence:filter:no_type` | — |
| Decree of Insight | 61 | sort | `unsupported_node` | `modifier:operation:ignore_keyword` | Ornn Fire Below The Mountain |
| Nasus, Guardian of Knowledge (×3, dont 178) | 63 | unité Champion | `unsupported_trigger` | `filter.namedConditions:is_at_my_battlefield` | — |
| Swain, Visionary (×2, dont 173) | 65 | unité Champion | `unsupported_node` | `conditional:event_occurred:card_played` | — |
| Bottled Constellation | 67 | gear | `unsupported_node` | `cost_gated:optional:kill:several` | — |
| Jayce, Brilliant Inventor (×2) | 68 | unité Champion | `unsupported_trigger` | `alt:0:filter.lacksNamedConditions` | Jayce Aurora Blue 1 |
| Mel, Newly Awakened (×2) | 69 | unité Champion | `unsupported_ability` | `static:empowered:target:each` | Lux Infinite 1, Kai'Sa Daughter Of The Void |
| Legion Marauder | 74 | unité | `unsupported_ability` | `activated_cost:cost_choice` | Ambessa Fox And Wolf, Renekton Nexus |
| Platewyrm Egg | 75 | gear | `unsupported_effect` | `add_resource:conditional` | — |
| Noxian Demolitionist | 80 | unité | `targeting_effect` | `optional:kill:filter:statComparisons:energy_cost` | Ambessa Fox And Wolf |

Dix textes, quinze impressions ; six listes de référence en jouent.

## 1. Shock Blast — « *[Action]. This costs [2] less if you control something that's [Empowered]. Deal 4 to a unit at a battlefield.* » (356.4.b, 366.2, 828)

Une remise conditionnée par l'**existence** d'un objet Empowered sous le contrôle du joueur, de
**tout type** (`filter:no_type` : unité, gear ou Legend — « something »). `CostModifier` (168) avec
une condition d'existence (182, `ExistenceConditionShape`) sur l'état Empowered.

## 2. Decree of Insight — « *[Reaction]. Ignore [Deflect] while paying this spell's cost. Give an enemy Body unit -5 [M] this turn.* » (809.1.c, 356.2.a.2, 164.1)

« Ignore [X] » pendant le paiement — le `static:operation:ignore_keyword` de Dune Surfer (194),
ici sur **Deflect** (809.1.c : un coût additionnel obligatoire par cible, 356.2.a.2) et borné au
paiement de ce sort. Le filtre de domaine (Body) : 194. Une liste.

## 3. Nasus, Guardian of Knowledge — « *Once each turn, when an enemy unit here dies, channel 1 rune exhausted.* » (383.3.e, 430)

Le déclencheur limité par tour (`$perTurn`, 184) sur une mort ennemie **au lieu de la source**
(« here » : la condition `is_at_my_battlefield` sur le sujet — la 184 a retiré « while I'm at a
battlefield » du sujet pour Pyke ; ici la condition porte sur le lieu de l'unité morte, égal à celui
de la source, lu dans les faits de la mort, 181). Channel exhausted (430) existe. Trois impressions.

## 4. Swain, Visionary — « *[Vision]. When I conquer, if you've played a non-token unit, a non-token gear, and a spell this turn, you score 1 point.* » (817, 383.4.c, 419.4, 468.1)

Un Conquer Effect conditionné par **trois faits du tour** conjoints (une unité non-jeton, un gear
non-jeton, un sort joués par le contrôleur — `card_played` au registre avec type et « non-token »,
la 184 lit déjà « non-token » pour Star Spring), puis un Score par effet (167, 194.1.c). Deux
impressions.

## 5. Bottled Constellation — « *At the start of your Main Phase, you may kill 3 other friendly units and/or gear to score 1 point.* » (390.2, 316, 355.12, 468.1)

Un déclencheur « at the start of your Main Phase » (390.2 — relever l'événement du début de Main
Phase, celui qu'Iascylla attendait, 180) avec un coût optionnel en résolution qui **désigne
plusieurs** objets de deux types (« 3 other friendly units and/or gear » — `cost_gated:optional:kill:
several` : le coût qui désigne, 117, pour N objets, 355.12), puis un Score. Un gear à 10 Energy que
personne ne joue en liste : une partie scénarisée.

## 6. Jayce, Brilliant Inventor — « *When you play me or the first time you play a non-token gear each turn, you may ready something besides me that's exhausted.* » (383.4.a, 383.1.b, 75, 415.1)

Deux déclencheurs alternatifs (« me or the first time… » : Gentle Gemdragon, 182, pour l'alternative ;
`ordinal` 75 pour « the first time… each turn », non-token 184), et un Ready optionnel d'**une
chose quelconque** (unité, gear, rune — `TargetRequirement` sans type, « besides me » :
`TargetExclusion` 132) en état exhausted. Deux impressions, une liste.

## 7. Mel, Newly Awakened — « *When you play me, draw 1. [Empower] [3]. [Empowered][>] Your spells and abilities can't be countered. If a spell or ability you control would give -[M] to a unit it chooses, it gives an additional -1 [M].* » (827, 828.1.b, 425, 369.1, 370.1.b)

Une Dependent Ability d'`[Empowered]` à **deux** effets : une immunité au Counter pour tous les sorts
et capacités du contrôleur (l'immunité de Decree of Rage, 194, portée par une passive à une
population) et un Replacement sur les modificateurs négatifs de Might de ses propres items (« would
give -[M] … gives an additional -1 » : un remplacement d'instruction, 370.1.b, sur le montant d'un
`ModifierInstruction` ciblé). Deux impressions, deux listes.

## 8. Legion Marauder — « *[Empower] — [1] or [Body]. [Empowered][>] I have +1 [M].* » (827.1.c.2, 827.1.c.3, 828)

Un **coût d'Empower à choix** (« pay either cost » : deux formes, 827.1.c.3) — `activated_cost:
cost_choice` : une activation dont le coût est l'une de N formes, choisie par le joueur (le
`eitherDiscount` de la 168 est une union pour une remise ; ici c'est le coût lui-même). Deux listes.

## 9. Platewyrm Egg — « *This enters exhausted. [Empower] — [1], [E]. [Reaction][>] [E]: [Add] [1]. If this is [Empowered], [Add] [2] instead.* » (369.3, 827.1.c.2, 429.2, 429.3)

Un Empower à coût composite (Energy + exhaust de la source, 827.1.c.2), et un `[Add]` dont le
montant dépend de l'état Empowered (« instead » : un seul Add, 1 ou 2 — `replaces_previous` sous
condition d'état de la source). L'`[Add]` à montant existe (171, 180).

## 10. Noxian Demolitionist — « *When I conquer, you may kill a gear with Energy cost no more than my Might.* » (383.4.c, 206, 355.9.b)

Un Conquer Effect optionnel dont la cible est filtrée par **comparaison entre le coût imprimé de la
cible (206) et la Might courante de la source** — une borne dérivée (`mightBound` de la 101 relue à
la résolution, mais sur le coût de la cible). Une liste.

## Ce qui existe (fichiers)

- l'enveloppe `[Empowered]` (195), `EmpoweredAbility`, l'Empower à coût (827) ;
- `CostModifier` (168), `ExistenceConditionShape` (182), le filtre de domaine (194), « ignore [X] » (194) ;
- `TriggerListener` (`$perTurn` 184, alternatives 182, `ordinal` 75), les faits de la mort (181) ;
- `card_played` au registre (non-token : 184), le Score par effet (167) ;
- le coût qui désigne (117, 126), `ResolutionCost` (117) ;
- `TargetExclusion` (132), `replaces_previous` (179, 180), `AddAbility` (171, 180) ;
- l'immunité au Counter (194 si elle est entrée), `ModifierInstruction` ;
- `mightBound` (101), le coût imprimé (206).

## Tranches

- **T1 — Empower et ses coûts** : Legion Marauder (n°8), Platewyrm Egg (n°9), Shock Blast (n°1), Mel
  (n°7).
- **T2 — les déclencheurs** : Nasus (n°3), Swain (n°4), Jayce (n°6), Noxian Demolitionist (n°10).
- **T3** — Bottled Constellation (n°5), Decree of Insight (n°2).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué
  graine par graine : Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Ambessa Fox
  And Wolf` / Garen (Legion Marauder, Noxian Demolitionist), `Jayce Aurora Blue 1` / Garen (Jayce),
  `Lux Infinite 1` / Garen (Mel, `-d memory_limit=2G`), `Ornn Fire Below The Mountain` / Garen
  (Decree of Insight) ; 0 gel ; chaque déplacement **expliqué par la carte** ; `make db-e2e`,
  `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent,
  `riftbound:playbook:derive` ; le relevé de VEN restant, par rang, pour la 197.

## Sortie attendue

−10 textes VEN (15 impressions). Schéma possible (le compte des cartes jouées par type au registre
s'il n'y est pas) — un numéro, un ADR. Aucun ⚖️ : chaque carte suit une règle lue.
