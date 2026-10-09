# Task 196 — VEN, rangs 59 à 80 : de Shock Blast à Noxian Demolitionist

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 12 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

## Livrée

Worktree `agent-a45e07bd81bf3f26e` (branche `worktree-agent-a45e07bd81bf3f26e`), **opus-moteur**, 2026-10-08, sur `main`
`c122dd24` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `c122dd24` avant toute chose).
**Neuf textes VEN entrent sur les neuf qui restaient au relevé d'entrée hors `Mel` (onze impressions) : VEN refusées
72 → 61** ; couverture 222 / 932 / 184 → **224 / 941 / 173** ([`#couverture-196`](#couverture-196)). **Aucun schéma ne
monte** (schéma d'état 1.86, CardAst 2.172, aucun ADR) : ce qui voyage se portait déjà — les ordinaux d'un rang
(`target:{rang}:{n}`), la clef `EventFact::At`. `Jayce, Brilliant Inventor` était déjà entrée (task-187) ; `Mel, Newly
Awakened` garde son refus nommé ([`#ecarts-196`](#ecarts-196)).

- **T1-T3 — le code** (`f0431fba`, un commit, écart n°2).
  - **`Legion Marauder`** : un coût d'activation à FORMES (827.1.c.3) — `CardCost::$alternatives` (`CardCost`
    `#lune-ou-lautre-forme`), lu par `RiftboundEffectCompiler::costChoiceForms()` ; `variants()` rend chaque forme, le
    `PaymentSolver` offre la réunion de leurs options, le paiement retient la première forme couverte (l'ordre du texte),
    une addition (356.2) se distribue sur chaque forme. Le précédent est la remise « *[1] or [A]* » (task-168).
  - **`Platewyrm Egg`** : un `[Add]` dont le montant se lit sur le statut Empowered de la SOURCE (429.2, 828.1.c) —
    `RiftboundActivatedAdds::insteadOf()` (la source passée par `RiftboundBaseView`) pour l'offre, le montant conditionnel
    `#fusionner` (`readsSource`) pour la résolution ; le coût d'Empower composite (827.1.c.2) se lisait déjà.
  - **`Shock Blast`** : « *something that's [Empowered]* » — un ÉTAT décrit la population (441.2,
    `ExistenceConditionShape` `#quelque-chose-dans-un-etat`, `TargetRequirement` admet une contrainte sans type qui porte
    un état), et une population sans type ni tag balaie la Legend Zone (`BoardPopulation` `#quelque-chose`).
  - **`Nasus, Guardian of Knowledge`** ×3 : la mort note sa Location (`Kill::announce()`, `EventFact::At`, 808.1.d.3) ;
    `is_at_my_battlefield` sur un `permanent_killed` est lu comme `location: here` (`#ici-ecrit-en-predicat`) et
    comparé à la Location de la source (`TriggerListener` `#un-jeu-ici`) ; « *once each turn* » (`$perTurn`) existait.
  - **`Swain, Visionary`** ×2 : une condition d'EFFET sur le registre du tour (`RiftboundEffectCompiler`
    `#un-fait-du-tour-dans-un-effet`, 383.1.b, 419.4.b), « *non-token* » relu sur l'instance (`EventOccurredThisTurn`
    `#non-jeton`, 185.1). Un `card_played` d'un autre siège garde son refus (`Crumbling Sands`, task-195 écart n°2).
  - **`Noxian Demolitionist`** : un plafond de coût imprimé par la Might COURANTE de la source (206, 710,
    `TargetCostBound` `#sous-la-might-de-la-source`), lue par `RiftboundTargetView` ; sans Might lue, rien n'est admis.
  - **`Bottled Constellation`** : un coût de porte qui tue EXACTEMENT N objets (355.12, 355.13) — une contrainte
    `minimum = maximum = N` au rang de la porte (`#n-objets-pour-un-cout`), payée toute ou pas du tout
    (`EffectExecutor` `#n-objets-pour-un-cout`, `ChainItem::designationsAt()`) ; « *up to N* » garde son refus.
  - **`Decree of Insight`** : « *Ignore [Deflect] while paying this spell's cost* » est un fait du COÛT (809.1.c,
    356.2.a.2) — retiré de l'effet par `withoutOwnCost()`, relu par `RiftboundDeflectCost` `#ignorer-en-payant` pour la
    carte dont on paie le coût (offre, désignation, surcoût engagé).
- **T4 — la mesure** ([`#cpu-196`](#cpu-196)). **T5 — la documentation**, [le relevé de VEN restant](#releve-ven-196)
  pour la 197.

<a id="ecarts-196"></a>
### Écarts au cadrage, nommés

1. **`Jayce, Brilliant Inventor` (rang 68, ×2) était déjà entrée** — par la task-187 (le code générique de `Star Spring` :
   le rang par joueur d'un `card_played`, « *non-token* »), constatée au relevé d'entrée ; aucun code ici. Le cadrage
   comptait dix textes, il en restait **neuf** (treize impressions).
2. **T1, T2 et T3 en UN commit de code** (`f0431fba`) : `RiftboundEffectCompiler`, `RiftboundTargetView` et
   `RiftboundTargetChoice` sont touchés par les trois tranches, et leurs recensements de tests bougent ensemble. Son
   message dit « *huit textes* » : ce sont **neuf** textes (onze impressions), compte relu sur `var/set-coverage.json`.
3. **`Mel, Newly Awakened` (rang 69, ×2) garde son refus** (`unsupported_ability: static:empowered:target:each`). Ses
   DEUX [Text] sont des populations sous `[Empowered]` et aucun n'a de lecteur : (a) « *Your spells and abilities can't
   be countered* » — une restriction PASSIVE de population sur `be_countered` (425.1) que `Counter::perform()` ne lit
   aujourd'hui que comme effet (`PermissionRestrictions::forbiddenByEffect()`) : il faut une `PassivePermission` de plus,
   portée par `PrintedCharacteristics` et relue sur le contrôleur de l'item contré, sous la condition de la SOURCE ;
   (b) « *If a spell or ability you control would give -[M] to a unit it chooses, it gives an additional -1 [M]* » — un
   amplificateur de modificateur (370.1.b, le pendant de `BonusDamage` pour la Might), qui n'existe pas. La faire entrer
   à moitié la jouerait FAUSSE. Coût : une tranche moteur (deux lecteurs + `PrintedCharacteristics`). `Aurok General`
   (130) n'entre pas en avance non plus : l'enveloppe `each` demande que `FriendlyGrant` lise une condition de SOURCE.
4. **`Legion Marauder` : quand le pool couvre les DEUX formes** (une Energy et un Power Body flottants), le paiement
   retient la première dans l'ordre du texte — la convention de la remise « *[1] or [A]* » (task-168), le joueur
   choisissant la forme par ce qu'il tape. L'écran n'affiche que la première forme : remontée consignée
   (`plateau.md` `#un-cout-a-formes-a-lecran`).
5. **La mort note désormais sa Location sur TOUT `permanent_killed`** (`EventFact::At`) : un `moveWithEventObject` sur
   une mort (« *to its location* ») lit donc la Location où l'objet est mort au lieu de rien. Mesuré : la référence
   `Lux Proving Grounds` / `Garen Proving Grounds` est identique graine par graine.
6. **`Bottled Constellation` désigne ses trois objets à la mise sur la Chain** (le modèle de la task-117, ⚖️ n°2 :
   une porte qui désigne choisit à l'étape 2), et le oui/non se pose à la résolution ; trois objets sont requis
   (355.8) — avec moins de trois candidates, la capacité n'a pas de choix légal. Un objet parti avant la résolution
   rend le coût impayable : rien n'est tué, aucun point (359.3.e.6).
7. **Les paires CPU du cadrage ne sont pas toutes jouables** : le relevé des listes (`#cpu-196`) place `Decree of
   Insight` (Ornn), `Mel` (Lux Infinite 1, Kai'Sa) et `Noxian Demolitionist` (Ambessa) en **Sideboard**, et `Jayce` était
   déjà entré. Les paires mesurées sont celles dont le MainDeck porte une carte de la task : `Ambessa Fox And Wolf` et
   `Renekton Nexus` (`Legion Marauder` ×3 chacune), plus la référence.
8. **Aucun schéma, aucun ADR** : les N désignations d'un rang voyagent sous les ordinaux existants (`target:{rang}:{n}`)
   et la Location d'une mort sous la clef existante `EventFact::At`. Le prochain ADR reste **0124**.
9. **Les numéros relus, et ceux du cadrage corrigés.** Relus : 827.1.c.1, 827.1.c.2, 827.1.c.3, 828.1.b, 828.1.c,
   356.2, 356.2.a.2, 356.4.b, 366.2, 441.1, 441.2, 429.2, 429.3, 809.1.c, 808.1.d.3, 359.3.f.1, 359.3.f.4, 383.3.e,
   383.1.b, 383.4.a, 383.4.c, 419.4, 419.4.b, 185.1, 206, 710, 355.9.b, 355.12, 355.13, 359.3.e.6, 194.1.c, 316, 390.2,
   164.1, 425, 369.1, 370.1.b. **Corrigés** : « *Score par effet (167)* » — la 167 est le vidage du Rune Pool, le Score
   par effet est la **194.1.c** (167 est un numéro de TASK) ; `Bottled Constellation` cite la **390.2** (Delayed
   Triggers) alors que « *At the start of your Main Phase* » est un déclenchement ordinaire sur le début de la Main Phase
   (316, `main_phase_started`) que le moteur lisait déjà ; 75, 101, 117, 132, 168, 171, 179, 180, 181, 182, 184, 194,
   195 sont des numéros de TASK.
10. **`make db-e2e` / `make js-e2e*` non joués** (consigne de la session : l'e2e se joue sur `main` au merge).
11. **L'« avant » a été rejoué avec les seules sections `.agent/` non commitées** (aucun code) : les trois répertoires de
    code étaient remis à `c122dd24`, puis à `HEAD`.

<a id="mesures"></a>
## Mesures

<a id="releve-196"></a>
### Le relevé d'entrée — `main` `c122dd24`, avant toute ligne de code

`make effects-coverage` : **222 / 932 / 184** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 7 / 43 / 98, SFD 45 / 243 / 0, UNL 49 / 225 / 14, **VEN 28 / 137 / 72**. Des dix textes du
cadrage, **`Jayce, Brilliant Inventor` (rang 68, ×2) est exécutable** (task-187) ; les neuf autres sont refusés sous les
noms du cadrage, à l'identique (`Swain` ×2, `Nasus` ×3, `Mel` ×2).

<a id="couverture-196"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`c122dd24`) | 222 | 932 | 184 |
| après | **224** | **941** | **173** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 7 / 43 / 98 | 7 / 43 / 98 (non touché) |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 49 / 225 / 14 | 49 / 225 / 14 |
| VEN | 28 / 137 / 72 | **30 / 146 / 61** |

Comparaison carte à carte des deux `var/set-coverage.json` : **11 lignes changent, toutes VEN, toutes entrantes** — avec
effet `Shock Blast`, `Decree of Insight` ; sans effet `Nasus, Guardian of Knowledge` ×3, `Swain, Visionary` ×2, `Bottled
Constellation`, `Legion Marauder`, `Platewyrm Egg`, `Noxian Demolitionist`. Aucun changement de refus ailleurs
(`Crumbling Sands` garde `conditional:event_occurred:card_played`). Artefacts CardAst : **aucun** ne diffère (aucune
grammaire touchée).

<a id="cpu-196"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur le code de `f0431fba`, « avant » REJOUÉ dans le worktree sur le code de `c122dd24` (`git checkout c122dd24 --
src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service src/Plugin/Riftbound/Ast`, `cache:clear`, VEN 28 / 137 / 72 relu,
puis `git checkout HEAD -- …`), base de dev de la stack du worktree. Les gestes relus dans `session_decisions` (parties
« après », `activate:` acceptés).

**Le relevé des listes** (`grep` dans `Resources/Decks/*.txt`, MainDeck contre Sideboard) : `Legion Marauder` ×3 en
MainDeck d'`Ambessa Fox And Wolf` et de `Renekton Nexus` ; `Noxian Demolitionist` ×2 en **Sideboard** d'`Ambessa Fox And
Wolf` ; `Decree of Insight` ×2 en **Sideboard** d'`Ornn Fire Below The Mountain` ; `Mel, Newly Awakened` en **Sideboard**
de `Lux Infinite 1` (×1) et de `Kai'Sa Daughter Of The Void` (×2) ; `Jayce, Brilliant Inventor` Champion de `Jayce Aurora
Blue 1` (déjà entré, 187). Aucune liste ne joue `Shock Blast`, `Nasus`, `Swain`, `Bottled Constellation` ni `Platewyrm
Egg` : leur partie scénarisée est `VendettaRanksFiftyNineToEightyTest`.

| Paire (contre Garen Proving Grounds) | avant (V / D, pas, cartes jouées) | après | Graines déplacées | Ce qui l'explique |
|---|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 (la référence) | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` identique | aucune carte de la task |
| Ambessa Fox And Wolf | 15-15, 17 896, 838 | **13-17, 17 988, 849** | 2, 3, 6, 8, 10, 11, 14, 15, 16, 17, 18, 19, 23, 27, 28 (quinze) | l'`[Empower]` de `Legion Marauder` activé aux quinze (1 à 3 fois) ; activé sur 25 graines, jamais offert avant (refusé) |
| Renekton Nexus | 1-29, 15 029, 759 | **1-29, 15 152, 777** | 6, 21, 24, 28 (quatre) | `Legion Marauder` activée aux quatre (1 à 3 fois) ; activée sur 15 graines |

Séries « avant » / « après » : `Ambessa Fox And Wolf`
`17,23,20,22,20,22,28,17,18,37,19,19,18,18,21,19,17,26,21,25,22,19,22,20,25,25,25,23,19,18` /
`17,19,29,22,20,20,28,20,18,19,21,19,18,21,19,20,20,22,19,25,22,19,28,20,25,25,18,19,19,18` ; `Renekton Nexus`
`17,18,21,19,18,20,19,21,18,22,18,21,18,18,18,23,20,20,21,19,17,18,19,19,19,17,18,22,21,18` /
`17,18,21,19,18,18,19,21,18,22,18,21,18,18,18,23,20,20,21,19,19,18,19,23,19,17,18,18,21,18`. La mesure ne juge pas les
paires : elle dit qu'une activation refusée est désormais jouée. **0 gel sur 180 parties retenues** (« Terminées 30/30 »
et « sans gagnant : 0 » partout : 90 avant, 90 après).

<a id="gardes-196"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 227 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 218 à l'entrée, +9 (`VendettaRanksFiftyNineToEightyTest`) ; recensements tenus (`RiftboundPlayableCardsTest` : +9 / +10 dans les deux listes, `Shock Blast` dans `AT_A_BATTLEFIELD_SPELLS`, l'occupant `targeting_effect` passe à `Ocean Drake`, 15 → 14 lignes `optional` ; `RiftboundUseRestrictionTest` 53 → 54 offrables, +2 ; `RiftboundActivationWindowsTest` +1 ; `GameSessionPlaySpellTest` → `Decree of Strength`, `GameSessionUnplayableHandTest` → `Tornado Warrior`) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert |
| `make js-check` / `make js-test` | verts ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR inchangé (aucun ADR) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis pour chaque paire
`riftbound:game:measure --no-debug --deck1=… --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-ven-196"></a>
## Le relevé de VEN restant — ce sur quoi la 197 se cadre (`main` + task-196)

Le rang 22 (`Endless Riches`) a sa task dédiée (task-194 `#endless-riches-194`) ; `Crumbling Sands` (39) et `Decree of
Focus` (40) attendent chacune une tranche avec sa grammaire (task-195, écarts n°2 et n°3) ; `Mel` (69) une tranche moteur
(écart n°3 ci-dessus) ; la 197 part du rang 82.

**61 impressions VEN refusées** (48 noms), par motif : `unsupported_ability` 23, `unsupported_node` 15, `targeting_effect` 9, `unsupported_trigger` 6, `unsupported_effect` 4, `unsupported_field` 2, `unsupported_keyword` 2.

Par tranche de rang : 1–50 : 3, 51–100 : 12, 101–150 : 26, 151–200 : 20.

| Rang | Carte | Refus | Détail | Texte |
|---|---|---|---|---|
| 22 | `ven-022-166` Endless Riches | `targeting_effect` | `banish:determiner:all` | When you play this, banish your hand and trash, then [Burn 7]. Skip your Draw Phase. You may play cards from your trash. If a card would go to your trash from a… |
| 39 | `ven-039-166` Crumbling Sands | `unsupported_node` | `conditional:event_occurred:card_played` | [Reaction] (Play any time, even before spells and abilities resolve.) Counter a spell if an opponent has played another spell this turn. |
| 40 | `ven-040-166` Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` | [Reaction] (Play any time, even before spells and abilities resolve.) Choose a friendly unit that's in combat with an enemy Fury (:rb_rune_fury:) unit or that's… |
| 69 | `ven-069-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. [Empower] :rb_energy_3: (:rb_energy_3:: Empower me. Use only if not Empowered.) [Empowered][>] Your spells and abilities can't be coun… |
| 69 | `ven-069a-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. [Empower] :rb_energy_3: [Empowered][>] Your spells and abilities can't be countered. If a spell or ability you control would give -:rb… |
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
| 152 | `ven-152-166` Rebuttal | `targeting_effect` | `choose:unrecorded_restriction` | [Reaction] (Play any time, even before spells and abilities resolve.) Choose a spell with Energy cost no more than :rb_energy_4:.  You may pay :rb_rune_rainbow:… |
| 156 | `ven-156-166` Lightning Rush | `targeting_effect` | `optional:choose:filter:no_type` | Look at the top 3 cards of your Main Deck. You may choose a card from among them and draw it. Put the rest into your trash. [Flow] :rb_energy_2::rb_rune_rainbow… |
| 157 | `ven-157-166` Dragon Roost | `unsupported_ability` | `additional_cost:applies_to_other` | Any player may pay :rb_rune_rainbow::rb_rune_rainbow: as an additional cost to play a Dragon. If they do, they play it to this battlefield. |
| 158 | `ven-158-166` Heisho, Shell of the World | `unsupported_ability` | `static:operation:ignore_keyword` | Players ignore [Deflect] while paying for spells and abilities choosing something here. |
| 160 | `ven-160-166` Mystic Vortex | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | During showdowns here, cards with [Reaction] cost :rb_rune_rainbow: more to play. (Hidden cards have [Reaction].) |
| 161 | `ven-161-166` Piltovan Forge | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | While you control this battlefield, the first friendly gear activated ability played each turn costs :rb_energy_1: less. |
| 162 | `ven-162-166` Protective Sands | `unsupported_node` | `conditional:branch:cost_gated:suspends` | When you conquer here, if you control 4 or fewer runes, you may pay :rb_energy_1: to draw 1. |
| 163 | `ven-163-166` Risen Altar | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | [Empower] costs of your units here cost :rb_energy_1: or :rb_rune_rainbow: less. |
| 164 | `ven-164-166` Sandswept Tomb | `unsupported_ability` | `static:cost_modifier:filter:targetsFilter` | Each spell that chooses one or more units here that are friendly to it costs :rb_rune_rainbow: less. |
| 166 | `ven-166-166` Threshold of the Gray | `unsupported_field` | `add_resource.source` | When combat starts here, the attacker and defender each [Add] :rb_energy_1:. |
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

- `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md` — `#n-objets-pour-un-cout`.
- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — `#sous-la-might-de-la-source`.
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md` — `#quelque-chose-dans-un-etat`,
  `#un-fait-du-tour-dans-un-effet`.
- `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md` — `#un-cout-a-formes`, `#un-add-au-lieu-de`,
  `#ignorer-deflect-en-payant`.
- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md` — `#une-mort-ici` ; `MOTEUR_INDEX.md` régénéré.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#un-cout-a-formes-a-lecran` (l'écran n'affiche que la première forme d'un
  coût d'activation à formes). `.agent/mesures.md` et `docs/rules-citations.md` régénérés ; aucun ADR, aucune ligne de
  la table des versions d'état.
