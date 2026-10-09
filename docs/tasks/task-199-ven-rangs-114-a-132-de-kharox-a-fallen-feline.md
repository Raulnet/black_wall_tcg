# Task 199 — VEN, rangs 114 à 132 : de Kharox à Fallen Feline

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 17 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-07 (plan 30, sixième task)**, part au merge de la 198. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS, `riftbound:playbook:derive` rejoué en T5.

Cette task est **celle de la population exacte d'un lieu** : trois textes lisent « exactly one
other unit you control » / « exactly two units there » — un compte au lieu comparé à un nombre, et
non une solitude (740.2.a) ni une présence.

## Le fait — RELEVÉ (main `44cbdbe1` ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Kharox | 114 | unité | `targeting_effect` | `optional:sequence` | — |
| Ocean Drake | 115 | unité | `targeting_effect` | `optional:return:filter:lacksTags` | — |
| Disciple of Shen | 117 | unité | `unsupported_ability` | `static:target:self` | Shen Champion Deck |
| Keeper of Law | 119 | unité | `unsupported_ability` | `static:cost_modifier:condition:existence:battlefield:control` | Shen Champion Deck |
| Hungry Wolf | 125 | unité | `unsupported_node` | `modifier:permission:activate_this_ability` | — |
| Lacerate | 127 | sort | `unsupported_effect` | `disempower` | Shen Champion Deck |
| Sacred Protector | 129 | unité | `unsupported_ability` | `static:condition:unresolved` | Shen Champion Deck |
| Aurok General | 130 | unité | `unsupported_ability` | `static:empowered:target:each` | — |
| Decree of Unity | 131 | sort | `targeting_effect` | `kill:filter:domainIds` | Azir Emperor Of The Sands, Kennen Miracle Yt |
| Fallen Feline | 132 | unité | `unsupported_node` | `name_tag` | Kennen Miracle Yt |

Dix textes, dix impressions ; `Shen Champion Deck` en joue quatre.

## 1. Kharox — « *[Empower] [6][Chaos][Chaos]. When I become [Empowered], choose an opponent. They [Burn 3]. Then you may do this: Choose a unit in their trash and play it, ignoring its cost.* » (441, 440, 411.1, 387.1, 355.10.a, 419.3)

Le déclencheur « when I become Empowered » (Tail-Cloaked Matriarch, 198), un Burn accompli **par
l'adversaire** (411.1), puis un Reflexive Trigger optionnel (387.1, 162) qui désigne une unité **au
Trash adverse** (182) et la joue sans coût (`optional:sequence` : la séquence optionnelle « you may
do this: » avec une cible en son sein — la 162 pose la branche en Pending ; la cible se choisit à ce
moment). Jamais jouée en liste : une partie scénarisée.

## 2. Ocean Drake — « *You may play me to an open battlefield. When you play me, you may return a non-Dragon unit to its owner's hand.* » (355.2.b, 190.2, 129, 113)

Une **permission de lieu** au jeu (355.2.b : un lieu non valide par défaut devient valide — un
battlefield **non contrôlé**, « open », 190.2.b ; `[Ambush]` 822 et Stalking Wolf 185 en sont
d'autres : écrire la permission pour X filtre de lieu) et un Return optionnel filtré par **absence de
tag** (`lacksTags` : le pendant de `$anyTags` de la 185).

## 3. Disciple of Shen — « *[Hidden]. I have [Shield 3] while I'm at a battlefield with exactly one other unit you control.* » (814.1.c, 364.3.a, 740)

Une passive conditionnelle sur soi (`static:target:self`, le chemin de Crimson Pigeons 184) accordant
un mot-clef à valeur, sous une condition de **population exacte** au lieu de la source (« exactly
one other unit you control » : le compte des unités amies au lieu, source exclue, comparé à 1 —
`AtTheBoundLocation` de la 183 compte ; l'égalité stricte et l'exclusion de la source s'écrivent
pour X). Une liste.

## 4. Keeper of Law — « *I cost [2][Order] less if you control a battlefield with exactly two units there.* » (356.4.b, 366.2.a, 190.2)

Une remise (168) depuis la main (366.2.a) conditionnée par l'**existence** d'un battlefield contrôlé
par le joueur dont la population (toutes unités) est exactement 2 (`condition:existence:battlefield:
control` — la population exacte du n°3, sur un lieu quelconque contrôlé). Une liste.

## 5. Hungry Wolf — « *[Order]: Ready me and give me +1 [M] this turn. Use only if you've chosen an enemy unit this turn and only once each turn.* » (377.2.b, 383.3.e, 355.9)

Une activée à **deux restrictions d'usage** (377.2.b) : un fait du tour (« you've chosen an enemy
unit this turn » — les désignations de cibles au registre : relever si le registre note qui a
choisi quoi ; `Blade Dancer` (170) lit « when you choose ») et « once each turn »
(`ActivationRestriction::TurnHistory`, 170 ; `$perTurn`, 184). `modifier:permission:
activate_this_ability` : la grammaire lit « use only if » comme une permission plutôt qu'une
restriction d'usage — un défaut de grammaire à nommer et corriger.

## 6. Lacerate — « *Choose a unit. If it's [Empowered], disempower it. Then kill it if it has 3 [M] or less. [Flow] [4][Order][Order].* » (442.1, 758.1, 829)

Une cible, un Disempower conditionnel (l'instruction `disempower` existe en coût, 102 ; comme
**effet** elle manque — `unsupported_effect:disempower`), puis un Kill conditionné par la Might
courante relue (758.1, Wind and Ghosts 198), et `[Flow]` (829 : jouable depuis le Trash — Stargazer
197, Kennen 198). Une liste.

## 7. Sacred Protector — « *I don't deal combat damage unless I'm at a battlefield with exactly one other unit you control.* » (465.2.a, 423.1.b, 364.3.a)

Une passive qui **retire la contribution de la source aux dégâts de Combat** (465.2.a : la somme
des Might attaquantes — le Stun produit le même effet, 423.1.b : « does not contribute its might »)
sous la condition de population exacte du n°3 (`static:condition:unresolved` : la grammaire ne lit
pas « unless »). Une liste.

## 8. Aurok General — « *[Empower] [3][Order]. [Empowered][>] Your units that are [Empowered] have +2 [M] (including me).* » (827, 828, 477.2.a)

L'enveloppe `[Empowered]` (195) sur un `FriendlyGrant` filtré par **état** Empowered (la population
« your units that are Empowered », source comprise). `Mel` (196) partage `static:empowered:target:
each` : si la 196 l'a écrite, constater.

## 9. Decree of Unity — « *Kill an enemy Chaos unit or gear.* » (164.1, 355.9)

Un Kill avec le filtre de domaine (194) sur **deux types** (unité ou gear). Deux listes.

## 10. Fallen Feline — « *When you play me, name a spell. While I'm at a battlefield, opponents can't play spells with that name.* » (762, 762.1, 762.2, 419.2.a, 364.3.a)

**Nommer une carte** (762 : une carte légale du Format, pas un jeton — un choix parmi **tous les
sorts du corpus**, mémorisé sur l'instance : schéma, le modèle de The List 183 pour un tag,
refusée là et nommée au reliquat d'UNL : si The List n'est pas entrée, les deux s'écrivent ici
ensemble — nommer une carte ou un tag, pour X vocabulaire), puis une interdiction de jeu pour les
adversaires sur les sorts de ce nom, tant que la source est à un battlefield (`PassivePermission`
de jeu par nom, 166). Une liste.

## Ce qui existe (fichiers)

- l'enveloppe `[Empowered]` (195), « when I become Empowered » (198), Empower / Disempower (102, 195) ;
- `Burn` par un autre siège (411, 185), `ReflexiveTriggerInstruction` (162), le Trash adverse (182) ;
- la permission de lieu au jeu (`[Ambush]` 822, Stalking Wolf 185), `$anyTags` (185) ;
- `AtTheBoundLocation` (183), `FriendlyGrant`, `KeywordsResolver`, Shield (814) ;
- `CostModifier` (168), `ExistenceConditionShape` (182) ;
- `ActivationRestriction::TurnHistory` (170), `$perTurn` (184), le registre des désignations (170, Blade Dancer) ;
- `InsteadOnTheTargetStateShape` (183), `[Flow]` (829, 197-198) ;
- le Combat (465), le Stun (423) ;
- The List / nommer (183, reliquat), `PassivePermission` (166), le filtre de domaine (194).

## Tranches

- **T1 — la population exacte d'un lieu** : Disciple of Shen (n°3), Keeper of Law (n°4), Sacred
  Protector (n°7).
- **T2 — Empower et les coûts** : Lacerate (n°6), Aurok General (n°8), Kharox (n°1), Hungry Wolf
  (n°5).
- **T3** — Ocean Drake (n°2), Decree of Unity (n°9), Fallen Feline (n°10).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué
  graine par graine : Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Shen
  Champion Deck` / Garen (quatre cartes), `Kennen Miracle Yt` / Garen (Decree of Unity, Fallen
  Feline), `Azir Emperor Of The Sands Germany Rocklho` / Garen ; 0 gel ; chaque déplacement
  **expliqué par la carte** ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent,
  `riftbound:playbook:derive` ; le relevé de VEN restant, par rang, pour la 200.

## Sortie attendue

−10 textes VEN (10 impressions). Schéma probable (le sort nommé de Fallen Feline ; les
désignations au registre si elles n'y sont pas) — un numéro, un ADR. Aucun ⚖️ : chaque carte suit
une règle lue.

## Livrée

Worktree `agent-ab72dcb2b54e6549d` (branche `worktree-agent-ab72dcb2b54e6549d`), **opus-moteur**, 2026-10-08, sur `main`
`af0b54fc` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `af0b54fc` avant toute chose).
**Sept des dix textes entrent (sept impressions) : VEN refusées 41 → 34** ; couverture 229 / 956 / 153 → **229 / 963 /
146** ([`#couverture-199`](#couverture-199)). **CardAst 2.174 sous l'[ADR 0125](../adr/0125-cardast-2-174-la-population-dun-lieu-et-le-do-this.md)**,
**aucun schéma d'état** (le prochain ADR est **0126**). `Lacerate` et `Decree of Unity` étaient déjà entrées, `Fallen
Feline` garde son refus ([`#ecarts-199`](#ecarts-199), écarts n°1 à 3).

- **T1-T3 — le code** (`ea5c3f1e`, un commit, écart n°4).
  - **`Disciple of Shen`** et **`Sacred Protector`** : « *while / unless I'm at a battlefield with exactly one other unit
    you control* » — deux clauses, telles qu'imprimées : `is_at_battlefield` sur la source ET le compte `exactly 1` «
    *here* » de `Shen` (`InEffectConditionParser::tryParseSourceAtBattlefieldWithCount()`, 364.3.a). La grammaire ne
    réclamait pas le « *while* » (l'accord de `Disciple` était PERMANENT dans l'artefact) et gardait un `unresolved` sous
    le « *unless* » ; le moteur lisait déjà le compte, l'accord `sourceOnly` conditionnel et le droit retiré
    `deal_combat_damage` conditionnel (465.2.a).
  - **`Keeper of Law`** : « *if you control a battlefield with exactly two units there* » — la grammaire jetait « *with
    exactly two units there* » (journalisé `existenceQualifier`) ; `containsCount` (CardAst 2.174) dit combien d'objets
    du `containsFilter` occupent la case, et `ControlsABattlefieldWithOccupants` (190.2 / 170.11.a) répond pour X camp,
    X population et X comparaison — la case du camp de la source, ses occupants de tout camp.
  - **`Aurok General`** : « *[Empowered][>] Your units that are [Empowered] have +2 [M] (including me)* » — un `[Text]` qui
    vise une POPULATION est une passive amie (363) sous la condition de l'enveloppe (828.1.b.1), lue par
    `PassiveAbility::friendlyGrantsIn()` (`EmpoweredAbility` `#une-population-sous-lenveloppe`), le chemin de
    `LevelAbility::targetsAPopulation()`.
  - **`Kharox`** : « *Then you may do this: Choose a unit in their trash and play it, ignoring its cost* » — « *do this:* »
    est un Reflexive Trigger (387.1, `OptionalEffectNode.reflexive`, CardAst 2.174) sans condition (387.2,
    `ReflexiveTriggerInstruction::$always`), posé par une DÉCLENCHÉE (une adresse) sous le « *you may* » du pas
    (383.3.a.3) ; « *their trash* » nomme le joueur désigné au rang 0, lu en rôle (Duel) ; la Limited Action lit le
    Trash d'en face (`PlayCard` `#le-trash-dun-autre`, 419.3 / 355.10.a).
  - **`Hungry Wolf`** : « *Use only if you've chosen an enemy unit this turn and only once each turn* » — la grammaire
    en faisait un troisième pas d'effet (`modifier:permission:activate_this_ability`) ; c'est un `UseRestrictionNode` à
    DEUX champs, `condition` (le fait du tour, `chosen`) et `frequency` (`once_per_turn`), tous deux vrais (377.2.b,
    `RiftboundActivation` `#deux-conditions`) ; le motif grisé nomme la condition qui manque.
  - **`Ocean Drake`** : la permission de lieu « *to an open battlefield* » était lue (`Sai Scout`, `OptionalPlayShape`) ;
    « *a non-Dragon unit* » écarte un TAG — `TargetRequirement::$lacksTags` (133.8.a, `#sans-ce-tag`).
- **T4 — la mesure** ([`#cpu-199`](#cpu-199)). **T5 — la documentation** (`aa81b2ba` pour les sections moteur), [le relevé de
  VEN restant](#releve-ven-199) pour la 200.

<a id="ecarts-199"></a>
### Écarts au cadrage, nommés

1. **`Lacerate` (rang 127) était entrée** par la task-198 (sa lecture de `Wind and Ghosts`), et **`Decree of Unity`
   (rang 131) était déjà exécutable avec effet** au relevé d'entrée (le filtre de domaine de la 194 sur « *unit or gear*
   »). Aucun code ici pour l'une ni l'autre ; il restait **huit** textes (huit impressions). `Keeper of Law` avait changé
   de nom de refus (`…:battlefield:controller:friendly`, pas `…:battlefield:control`).
2. **`Fallen Feline` (rang 132) garde son refus `unsupported_node: name_tag`, et `The List` (unl-138) avec elle.**
   Nommer une carte (762, 762.1, 762.2) ou un tag est une décision en RÉSOLUTION que ce moteur ne sait pas poser : il y
   faudrait un arrêt de plus (`SuspensionStage`, donc un schéma d'état), un énumérateur sur un vocabulaire (les noms des
   sorts du corpus, sans jeton ; les tags de `TagVocabulary`), une septième source du genre `choice` avec sa forme de
   `awaiting.detail`, une politique CPU par genre, la valeur mémorisée sur `CardInstance` (un champ d'état), et deux
   lecteurs — la restriction de jeu par nom pour les adversaires tant que la source est à un Battlefield (054.1, à côté de
   `Player::forbiddenToPlay()`) et la cible « *with the named tag* ». C'est une task à elle (un schéma, un ADR, une
   remontée d'écran), pas une tranche de celle-ci ; les deux cartes sont au Sideboard de `Kennen Miracle Yt` au plus.
3. **`Mel, Newly Awakened` (rang 69) n'entre pas avec `Aurok General`** : son `[Text]` `each` est une interdiction de
   contre et un amplificateur de -[M], que la passive amie ne lit pas ; il garde `static:empowered:target:each`.
4. **T1, T2 et T3 en UN commit de code** (`ea5c3f1e`) : `RiftboundEffectCompiler`, la grammaire et les recensements de
   tests sont touchés par les trois tranches à la fois.
5. **Le « *do this* » de `Wild Claw` (rang 89) devient aussi un Reflexive Trigger dans l'artefact** (CardAst 2.174) : un
   SORT n'a pas d'adresse de capacité, et son refus descend sur le « *it* » de sa branche (`targeting_effect:
   empower:determiner:self`, au lieu d'`optional:empower:determiner:self`).
6. **`Hand Hammer` (ven-027-166) change d'artefact** : son Effect Text « *I have +2 [M] while I'm at a battlefield with
   exactly one other unit you control* » retrouve la condition qu'il perdait ; son verdict ne bouge pas (une passive
   d'Effect Text qui nomme « *I* » n'est pas appliquée, `EffectTextPassive` `#lue-depuis-lattache`).
7. **`Kharox` : le CPU ne crée jamais le Reflexive Trigger** — `declines_optional_costs` décline tout « *you may* » en
   résolution — et aucune liste ne le joue ; sa partie scénarisée est `VendettaRanksOneHundredFourteenToOneHundredThirtyTwoTest`.
8. **Les paires CPU du cadrage, relevées sur les listes** : `Decree of Unity` et `Fallen Feline` sont au **Sideboard** de
   `Kennen Miracle Yt` et d'`Azir Emperor Of The Sands Germany Rocklho` (`Decree of Unity` seule pour Azir) ; aucune carte
   entrante n'y est jouée, donc ces deux paires ne sont pas remesurées. `Shen Champion Deck` joue `Disciple of Shen` ×3,
   `Keeper of Law` ×2, `Sacred Protector` ×2 et `Lacerate` ×1 (MainDeck) ; aucune liste ne joue `Kharox`, `Ocean Drake`,
   `Hungry Wolf` ni `Aurok General`.
9. **Les numéros relus, et ceux du cadrage corrigés.** Relus : 814.1.c, 364.3.a, 740.2.a, 356.4.b, 366.2.a, 190.2,
   190.2.b, 170.11.a, 170.11.c, 198.1, 465.2.a, 423.1.b, 355.2.b, 377.2.b, 383.3.e, 383.3.a.3, 387.1, 387.2, 388.1,
   419.2.a, 419.3, 355.10.a, 108.2.d, 411.1, 441.1, 442.1, 758.1, 827, 828.1, 477.2.a, 164.1, 133.8.a, 762, 762.1, 762.2.
   **Corrigés** : « *open battlefield* » est la **170.11.c** (« *unoccupied and uncontrolled* »), pas la 190.2.b ;
   « *only once each turn* » d'une capacité ACTIVÉE est la **377.2.b** (la 383.3.e parle des déclenchées) ; la **446.1**
   est le Move et non la définition d'une Location (198 / 198.1) — l'erreur, présente dans le docblock
   d'`AtTheBoundLocation`, n'a pas été recopiée ; 102, 113, 129, 162, 166, 168, 170, 182, 183, 184, 185, 194, 195, 197,
   198 sont des numéros de TASK.
10. **`make db-e2e` / `make js-e2e*` non joués** (consigne de la session : l'e2e se joue sur `main` au merge).

<a id="mesures"></a>
## Mesures

<a id="releve-199"></a>
### Le relevé d'entrée — `main` `af0b54fc`, avant toute ligne de code

`make effects-coverage` : **229 / 956 / 153** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 7 / 43 / 98, SFD 45 / 243 / 0, UNL 49 / 225 / 14, **VEN 35 / 161 / 41**. Des dix textes du
cadrage, **`Lacerate` (127) et `Decree of Unity` (131) sont exécutables** ; les huit autres sont refusés sous les noms du
cadrage, `Keeper of Law` sous `static:cost_modifier:condition:existence:battlefield:controller:friendly`.

<a id="couverture-199"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`af0b54fc`) | 229 | 956 | 153 |
| après | **229** | **963** | **146** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 7 / 43 / 98 | 7 / 43 / 98 (non touché) |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 49 / 225 / 14 | 49 / 225 / 14 |
| VEN | 35 / 161 / 41 | **35 / 168 / 34** |

Comparaison carte à carte des deux `var/set-coverage.json` : **8 lignes changent, toutes VEN** — sept entrantes, toutes
sans effet de résolution (`Kharox`, `Ocean Drake`, `Disciple of Shen`, `Keeper of Law`, `Hungry Wolf`, `Sacred Protector`,
`Aurok General`), et `Wild Claw` dont le refus change de nom (écart n°5). Artefacts CardAst : **7 diffèrent** au-delà du
numéro de schéma (ADR 0125) ; `report-unresolved` 84 → 83 (l'aveu de `Sacred Protector`), `report-unparsed` identique
(22 cartes, 22 nœuds).

<a id="cpu-199"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur le code de `ea5c3f1e`, « avant » REJOUÉ dans le worktree sur le code d'`af0b54fc` (`git checkout af0b54fc --
src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service src/Plugin/Riftbound/Ast src/Plugin/Riftbound/Resources/Schema`,
artefacts régénérés, `cache:clear`, 229 / 956 / 153 relu, puis `git checkout HEAD -- …`, artefacts régénérés, 229 / 963 /
146 relu), tout commité, base de dev de la stack du worktree. Les gestes relus dans `session_decisions` des parties « après
» (siège 0, `accepted`, `play:`).

| Paire (contre Garen Proving Grounds) | avant (V / D, pas, cartes jouées) | après | Graines déplacées | Ce qui l'explique |
|---|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 (la référence) | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` identique | aucune carte de la task |
| Shen Champion Deck | 7-23, 16 953, 940 | **8-22, 17 225, 988** | 3, 4, 6, 10, 11, 14, 15, 17, 18, 22, 24, 26, 28, 29 (quatorze) | `Disciple of Shen`, `Keeper of Law` ou `Sacred Protector` jouée aux quatorze ; Disciple jouée sur 23 graines (39 fois), Keeper sur 13 (15 fois), Sacred Protector sur 16 (22 fois) |

Séries de demi-tours de `Shen Champion Deck` — avant `15,18,21,22,16,21,19,17,18,30,21,21,16,18,19,17,19,24,17,21,17,18,19,19,21,22,16,22,19,18`,
après `15,18,22,20,16,19,19,17,18,17,19,21,16,16,17,17,18,28,17,21,17,20,19,23,21,21,16,18,24,18`. **Toute graine
déplacée a joué une carte de la task** (aucune exception sur 14). L'« avant » de `Shen` est exactement l'« après » de la
task-198 (7-23, 16 953, 940). Séries « avant » / « après » : dans `var/measure-before/` et `var/measure-after/` du
worktree (non suivis). **0 gel sur 120 parties retenues** (« Terminées 30/30 » et « sans gagnant : 0 » partout).

<a id="gardes-199"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 254 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 246 à l'entrée, +8 (`VendettaRanksOneHundredFourteenToOneHundredThirtyTwoTest`) ; recensements tenus (`RiftboundPlayableCardsTest` : +4 dans les deux listes, 13 → 10 lignes « *you may* », le témoin de cascade devient `Rebuttal` ; `RiftboundPassiveAbilityTest` : `Disciple` lue sous sa condition, 14/29 → 15/28 ; `SemanticCompletenessTest` : l'« *unless* » de `Sacred Protector` lu ; `ChoosingAPlayerTest` : `Kharox` entre ; `RiftboundEmpoweredAbilityTest` : la population sous l'enveloppe ; `RiftboundUseRestrictionTest` : `Kharox`, `Aurok General` ; `VendettaRanksEightyTwoToNinetyEightTest` : le refus de `Wild Claw` ; `GameSessionUnplayableHandTest` → `Fallen Feline`) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 254) |
| `make js-check` / `make js-test` | verts (287 / 287) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 126 (ADR 0125) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis pour chaque paire
`riftbound:game:measure --no-debug --deck1=… --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-ven-199"></a>
## Le relevé de VEN restant — ce sur quoi la 200 se cadre (`main` + task-199)

Le rang 22 (`Endless Riches`) a sa task dédiée (task-194 `#endless-riches-194`) ; `Crumbling Sands` (39) et `Decree of
Focus` (40) attendent chacune une tranche avec sa grammaire (task-195) ; `Mel` (69) une tranche moteur (task-196, écart
n°3 ici) ; `Wild Claw` (89) et `Stargazer` (98) une tranche de grammaire chacune (task-197) ; `Fallen Feline` (132) la
task du NOM (écart n°2, avec `The List`) ; la 200 part du rang 134.

**34 impressions VEN refusées (24 noms)**, par motif : `unsupported_ability` 15, `unsupported_node` 7, `unsupported_trigger` 6, `targeting_effect` 5, `unsupported_field` 1.

Par tranche de rang : 1–50 : 3, 51–100 : 4, 101–150 : 8, 151–200 : 19.

| Rang | Carte | Refus | Détail | Texte |
|---|---|---|---|---|
| 22 | `ven-022-166` Endless Riches | `targeting_effect` | `banish:determiner:all` | When you play this, banish your hand and trash, then [Burn 7]. Skip your Draw Phase. You may play cards from your trash. If a card would go to your trash from a… |
| 39 | `ven-039-166` Crumbling Sands | `unsupported_node` | `conditional:event_occurred:card_played` | [Reaction] (Play any time, even before spells and abilities resolve.) Counter a spell if an opponent has played another spell this turn. |
| 40 | `ven-040-166` Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` | [Reaction] (Play any time, even before spells and abilities resolve.) Choose a friendly unit that's in combat with an enemy Fury (:rb_rune_fury:) unit or that's… |
| 69 | `ven-069-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. [Empower] :rb_energy_3: (:rb_energy_3:: Empower me. Use only if not Empowered.) [Empowered][>] Your spells and abilities can't be coun… |
| 69 | `ven-069a-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. [Empower] :rb_energy_3: [Empowered][>] Your spells and abilities can't be countered. If a spell or ability you control would give -:rb… |
| 89 | `ven-089-166` Wild Claw | `targeting_effect` | `empower:determiner:self` | Look at the top 5 cards of your Main Deck. You may banish a unit or gear from among them and play it, reducing its Energy cost by :rb_energy_5:. Recycle the res… |
| 98 | `ven-098-166` Stargazer | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | Spells with [Flow] you play from your trash cost :rb_energy_2: less, to a minimum of :rb_energy_1:. |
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

- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#do-this-sans-condition`.
- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#une-population-sous-lenveloppe`.
- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — `#sans-ce-tag`.
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md` — `#la-population-exacte-dun-lieu`.
- `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md` — `#deux-conditions-dusage`.
- `src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md` — `#le-trash-dun-autre` ; `MOTEUR_INDEX.md` régénéré.
- Aucune ligne de la table des versions d'état (`database.md`) : aucun schéma d'état ne monte (ADR 0125).
- Aucune remontée d'écran (`plateau.md` inchangé) : le « *you may* » du Reflexive Trigger passe par l'attente
  `resolution_cost` existante, sa branche par l'attente `target` existante (un Trash est public, 108.2.d). Nommer une
  carte (`Fallen Feline`) en demanderait une, nommée à l'écart n°2. `.agent/mesures.md`, `docs/adr/README.md` et
  `docs/rules-citations.md` régénérés.
