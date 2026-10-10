# Task 215 — RAD, rangs 158 à 166 : les huit battlefields, et la fin du vocabulaire connu

**Cadrée le 2026-10-10, sixième et dernière task par rang du plan 32** ([le plan et sa population en
attente](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#plan-32)), écrite sur le relevé que la 214 a
rendu ([`#releve-215`](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#releve-215)) : **huit battlefields,
neuf impressions**, les derniers textes RAD au vocabulaire connu hors reliquat. Numérotation **RUP5** partout (relue au
`grep -nE "^NNN\."`). Règles inchangées : code générique (écrit pour X), relevé d'entrée refait au lancement, une carte
qui n'entre pas garde un refus nommé avec sa raison et son coût et rejoint le reliquat (11 noms / 15 impressions,
[`#reliquat-214`](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#reliquat-214)), ADR 0065, zéro ligne de
JS, `riftbound:playbook:derive` rejoué en T5. Les 30 noms à mot-clef neuf attendent la 217.

**Cette task publie le bilan du plan 32** : RAD par rang, de la 210 à la 215, ce qui est entré, ce que le reliquat
porte, et ce que la 217 ouvre — la sœur du [bilan des cinq Sets de la 209](task-209-zilean-et-iascylla-la-question-au-site-de-creation-et-l-identite-d-un-retarde.md#bilan-final).

## La règle commune aux huit (190.6, 190.6.a, 190.6.b, 190.6.c)

Un battlefield est contrôlé ou non (190.2.a) ; ses capacités suivent son contrôle (190.6.a), sont sans contrôleur quand
il n'en a pas (190.6.b), et **une capacité qui nomme un joueur a ce joueur pour contrôleur** (190.6.c : « *Each player
may use* », « *For each player, the first time …* »). La 201 (VEN) a écrit cette lecture pour neuf battlefields ; les
huit de RAD la réemploient, et trois d'entre eux sont la **même forme** « *For each player, the first time/unit … each
turn* » — à écrire une fois.

## Le fait — RELEVÉ (main après la 214 ; à refaire au lancement)

| Carte | Rang | Refus | Détail | Diagnostic CardAst | Listes |
|---|---|---|---|---|---|
| Black Market | 158 | `unsupported_node` | `optional:unresolved` | « *Each player may use this ability once on their turn (even if they don't control this battlefield)* » | — |
| Black Rose Sanctum | 159 | `unsupported_ability` | `static:for_each` | « *For each player, the first time each turn a non-token unit they control dies here, they play a … token to their base* » | — |
| Cosmic Vista | 160 | `unsupported_node` | `conditional:unresolved` | « *if your Rune Deck is empty* » | — |
| Firelights' Hideout | 162 | `unsupported_node` | `unresolved` | « *the next unit you play this turn has [Accelerate]* » | — |
| Hunters' Circle | 163 | `unsupported_ability` | `static:for_each` | « *For each player, the first unit or gear they play here on their turn costs [1] less* » | — |
| Packed Amphitheater | 164 (et 184) | `unsupported_ability` | `unresolved` | « *Champion units here have +1 [M]* » : sujet non reconnu | — |
| Rakelstake | 165 | `unsupported_ability` | `static:for_each` | « *For each player, the first time they play a unit or gear here each turn, they [Predict]* » | — |
| Ruined Monastery | 166 | `unsupported_node` | `optional:discard:suspends` | — | — |

Aucune liste de référence ne joue l'un des huit (`grep -l` au lancement pour le confirmer) : les paires CPU sont
attendues identiques, sauf si un scénario e2e ou une liste pré-montée en porte un.

## 1. Black Market — « *[C][C]: Draw 1. Each player may use this ability once on their turn (even if they don't control this battlefield).* » (190.6.c, 377.2.b, 414, 445)

Une activée de battlefield **ouverte à chaque joueur, une fois par tour, sans contrôle** (190.6.c : celui qui l'active la
contrôle ; 377.2.b : la condition d'usage — « *once on their turn* » = sur son propre tour, une fois ; la 213 a écrit
« *Use this ability only once each turn* » au registre du tour pour une activée d'unité) : l'offre doit proposer
l'activée au joueur du tour **même sans contrôle du battlefield** et la retirer après usage ce tour. Écrire pour X : une
permission d'activation « *each player … once on their turn* » qui ne lit pas le contrôle.

## 2. Black Rose Sanctum, 5. Hunters' Circle, 7. Rakelstake — « *For each player, the first time/unit … each turn, they …* » (190.6.c, 383.1, 383.3.e.1, 429, 187.1, 356.4.a, 437)

**Une forme, trois cartes** — un déclencheur (ou une remise) **par joueur**, borné à **la première occurrence par tour et
par joueur** : le refus `static:for_each` dit que la grammaire lit « *For each player* » comme une statique à itérer
et que le compilateur ne sait pas poser N écouteurs (un par siège), chacun avec son compte par tour (le registre, 209 /
213, clefé par siège). Puis les trois corps, tous connus : Black Rose Sanctum — la mort d'une unité **non-jeton** du
joueur **ici** (429 ; filtre `non_token`, lieu « *here* »), un jeton Recruit **à sa Base** (187.1) ; Hunters' Circle —
la **première** unité ou gear jouée ici ce tour coûte 1 de moins (356.4.a : une remise par une autre carte ; la 211
l'a nommée pour Orianna comme « une seconde forme de l'offre », ici elle est **obligatoire** donc une remise ordinaire
sur la première pose au lieu) ; Rakelstake — la première pose ici ce tour fait `[Predict]` (437, le joueur qui a posé).
Écrire pour X : « *For each player, the first <événement> each turn* » = un écouteur par siège à usage unique par tour.

## 3. Cosmic Vista — « *When you hold here, if your Rune Deck is empty, you score 1 point.* » (315.2.b.2, 469, 194.1.c, 108)

Un déclencheur sur le Hold (315.2.b.2, 469 — le Hold crie déjà, 209), une condition **sur la taille du Rune Deck** (une
zone vide : `BoardPopulation` / un compte de zone), et **marquer un point par effet** (194.1.c : la 211 a nommé ce point
pour Zero Point Inflection — `gain_point` existe, à relire ici sur le contrôleur). Écrire pour X : « *<zone> is empty* ».

## 4. Firelights' Hideout — « *When you conquer here, the next unit you play this turn has [Accelerate].* » (348.2.a.1, 469, 391.2, 805)

Un déclencheur sur le Conquer (348.2.a.1 ; le fait `conquered` de la 214), puis une **retardée qui accorde un mot-clef
à la prochaine unité jouée ce tour** (391.2 ; `DelayedAbility`, 211 : « *the next unit you play this turn* » est la forme
que Last Caress a laissée au reliquat pour une PERMISSION de pose ; ici c'est un **accord de mot-clef** à l'objet du fait
— `grant_keyword` sur l'unité jouée, 805 Accelerate dont le coût additionnel s'offre à la pose). Si la forme retardée
« sur l'unité jouée » entre ici, dire ce qu'elle laisse pour Last Caress.

## 6. Packed Amphitheater — « *Champion units here have +1 [M].* » (133.7.a, 190.6, 479.3)

Une statique de battlefield **filtrée par supertype** (133.7.a : Champion, un supertype d'unité — le filtre de
population par type de carte existe, 211 Watchful Curator : `gear` ; ici c'est un supertype, à côté du type et des
tags), +1 Might **ici** (479.3, la couche arithmétique). Deux impressions.

## 8. Ruined Monastery — « *When you conquer here, you may discard 1 and channel 1 rune exhausted.* » (348.2.a.1, 383.3.a.3, 423, 431.2)

Un déclencheur sur le Conquer, puis un **« you may » en résolution** (383.3.a.3) qui porte **deux actions liées** : la
défausse (423) et le channel épuisé (431.2 — lu depuis la 210). Le refus `optional:discard:suspends` dit que le
Discard optionnel suspend (la question de défausse) et que le pas suivant ne sait pas reprendre après la suspension —
le même geste que « *you may pay X to* » (208) mais avec un Discard comme première action. Écrire pour X : un « *you
may <A> and <B>* » = une question, puis les deux pas.

## Ce qui existe (fichiers)

- la 201 (VEN, neuf battlefields) : la lecture de la 190.6, `BattlefieldAbility`, le contrôleur d'une capacité de
  battlefield ;
- `TurnLedger` (209, 213 : usage par tour, par source — à clefer par SIÈGE), `TriggerListener`, `GameEvent` (`conquered`
  avec `was_uncontrolled`, 214 ; le Hold, 209 ; `unit_exhausted`, 211) ;
- `CreateToken` (187.1), `CostReduction` / `CostModifierShape` (211), `PoolSelection` (Predict), `Discard` (423),
  `Channel` épuisé (210), `gain_point` (211) ;
- `DelayedAbility` (`remaining`, 211), `grant_keyword` (211, 214 `valueOf`) ;
- le filtre de population par type (211, `FriendlyGrant::$gearOnly`) — à généraliser au supertype ;
- la question « *you may pay X to* » en résolution (208), `ActivationCosts`.

## Tranches

- **T0** — le relevé d'entrée ; Lux / Garen « avant » graine par graine (worktree de base détaché) ; les listes et
  scénarios qui portent l'un des huit.
- **T1** — la forme « *For each player, the first … each turn* » : Black Rose Sanctum, Hunters' Circle, Rakelstake
  (n°2, 5, 7) ; Black Market (n°1).
- **T2** — les déclencheurs de Hold et de Conquer : Cosmic Vista (n°3), Ruined Monastery (n°8), Firelights' Hideout (n°4).
- **T3** — Packed Amphitheater (n°6).
- **T4** — la mesure : couverture globale ET par Set ; Lux / Garen (**identique attendu**) ; 0 gel ; `make db-e2e` ;
  pas de `js-e2e`.
- **T5** — la documentation : Livrée (écarts nommés), Mesures, Journal des .agent, `riftbound:playbook:derive` ; **le
  bilan du plan 32** (`#bilan-plan-32` : la table 210 → 215, RAD entrée / sortie, le reliquat à jour avec ses coûts, les
  30 à mot-clef neuf, ce que le moteur approxime) ; **le cadrage d'entrée de la task de reliquat** (par mécanique, comme
  la 187 l'a fait pour UNL : les 11 noms regroupés par ce qu'ils demandent, chaque groupe avec son coût et son schéma
  probable).

## Sortie attendue

−8 textes RAD (9 impressions) : **RAD 24 · 91 · 62 → ~24 · 100 · 53** si tout entre (aucun sort). Schéma d'état
possible (un usage par tour clefé par siège sur une capacité de battlefield) — un numéro (**1.98**), un ADR
(**0142**) ; CardAst **2.184** si la grammaire gagne une forme (courant 2.183). Aucun ⚖️ : chaque carte suit une règle lue.

<a id="livree"></a>
## Livrée

Worktree `agent-task-215` (branche `worktree-agent-task-215`), **opus-moteur**, 2026-10-10, sur `main` `cb025c9e`.
**Les huit textes entrent — les neuf impressions** : RAD **24 · 91 · 62 → 24 · 100 · 53**, couverture globale 257 / 1 048 /
62 → **257 / 1 057 / 53** ([`#couverture-215`](#couverture-215)) ; les cinq Sets publiés restent à zéro refusée. Les 53 RAD
refusées sont désormais exactement les deux populations nommées : les 30 noms à mot-clef neuf (38 impressions, la 217) et
le reliquat (11 noms, 15 impressions, [`#reliquat-215`](#reliquat-215)). **CardAst 2.184**, **schéma d'état inchangé
(1.97)**, un **[ADR 0142](../adr/0142-cardast-2-184-chaque-joueur-nomme-par-un-battlefield-et-le-supertype.md)**. Le prochain
ADR est **0143**, le prochain schéma d'état **1.98**, le prochain CardAst **2.185**. Aucun ⚖️. Tous les numéros cités sont
ceux de RUP5.

- **T1 — chaque joueur nommé par un lieu** (190.6.c, 383.1, 377.2.b, 304, 356.4.a, 437.1, 187.1, 808.1.d.3).
  « *For each player, the first time … each turn, they …* » est écrit UNE fois (`ForEachPlayerFirstTime`
  `#pour-chaque-joueur`) : la grammaire le relit en déclencheur ordinaire (« *When <fait>, <effet>* ») dont le « *they* »
  est le contrôleur, plus le rang `ordinal_occurrence` 1 et `forEachPlayer: true` (CardAst 2.184) ; le compilateur fait
  contrôler la capacité par le joueur du fait (`ChooserControlsShape` `#pour-chaque-joueur`), et le rang se compte par son
  siège — `Rakelstake` (le joueur qui a joué), `Black Rose Sanctum` (le contrôleur de l'unité morte, `Kill::announce()`
  notant la Location : le refus `ordinal:filtered_subject:location` ne vaut plus pour une mort). `Hunters' Circle` est la
  même forme sur une REMISE (`ForEachPlayerFirstTime` `#la-remise-de-chacun`) : `CostModifier::$forEachPlayer` relit la
  condition « *on their turn* » et le premier jeu du tour ICI sur le siège qui paie (`CostResolver` `#le-premier-ici`), la
  carte en cours de jeu étant à la Location que son item a choisie (355.2). `Black Market` : « *Each player may use this
  ability once on their turn* » est `ActivationRestriction::OncePerOwnTurn` (CardAst 2.184 `byEachPlayer`/`onOwnTurn`) ;
  le carton d'un Battlefield devient une source d'activation (`RiftboundActivations` `#chaque-joueur-a-son-tour`, `PlayCard`
  `#la-capacite-dun-lieu`), à son contrôleur ou, sous cette restriction, au joueur du tour, une fois.
- **T2 — le Hold et le Conquer** (469, 108.5, 194.1.c, 348.2.a, 391.4, 805.1.b, 805.2.a, 383.3.a, 383.3.b, 423.1.a, 431.2).
  `Cosmic Vista` : « *if your Rune Deck is empty* » est l'existence niée de `Hallowed Tomb` sur une autre zone du joueur
  (`InEffectConditionParser::tryParseYourZoneIsEmpty()`, `OwnZoneIsEmpty` `#une-zone-vide`, écrit pour le Trash, le Main
  Deck, le Rune Deck et la main). `Firelights' Hideout` : « *the next unit you play this turn has [Accelerate]* » est la
  passive retardée `grant_keyword` sur l'objet du fait (`EffectWrapperParser`), lue à l'offre (`DelayedInstruction`
  `#un-accelerate-a-la-prochaine`, `CostResolver` `#un-accelerate-accorde`) et consommée par la première unité jouée.
  `Ruined Monastery` : un « *you may* » devant deux instructions coordonnées les porte TOUTES DEUX
  (`SequenceEffectParser::tryParseTwoClausesJoinedByAnd()`, borné à une seconde moitié qui n'agit pas sur l'objet de la
  première) ; le compilateur relit « *you may discard N and <instruction>* » en tête de déclenchée comme le coût de base
  optionnel de `Super Mega Death Rocket!` (`RiftboundEffectCompiler` `#discard-puis-la-suite`).
- **T3 — le supertype** (133.7.a, 479.3). `Packed Amphitheater` ×2 : « *Champion units* » est `superTypeIds: [champion]`
  (`TargetPhraseParser`, CardAst 2.184), lu par `FriendlyGrant::$superTypes` (`#un-supertype`) sur les classifications
  imprimées, des deux côtés comme `Kinkou Temple`.

Code en un commit (`9f3aca1d`), documentation ensuite. Les parties scénarisées : `RadianceBattlefieldsTest` (9).

<a id="ecarts-215"></a>
### Écarts au cadrage, nommés

1. **`Ruined Monastery` défausse à la FINALISATION et ne channelle rien main vide.** La 383.3.a fait décider le « *you
   may* » de tête à la finalisation, mais la carte ne fait pas de la défausse un coût (aucun « *to* ») : elle se fait à la
   résolution, et main vide « *oui* » channellerait quand même (359.3.e.6). Le moteur pose la seule forme qu'il sait — le
   oui puis la défausse de `Super Mega Death Rocket!`, puis le channel en résolution — et la défausse impayable retire la
   capacité (383.3.b.1). Les deux écarts font MOINS que la carte ; aucune carte du corpus ne répond à une défausse d'un
   autre siège entre la finalisation et la résolution.
2. **`Hunters' Circle` ne remise qu'au PAIEMENT.** L'offre chiffre une carte en main avant le choix de sa Location (355.2),
   donc au prix plein ; le paiement, qui lit la Location de l'item, est le prix vrai — la stance de `Sandswept Tomb`
   (task-201, écart n°8). Une unité qui n'est payable qu'avec la remise n'est pas offerte : moins que la carte.
3. **« *the first … they play* » compte les `card_played`, pas les finalisations** (420.4.b) : seuls une unité ou un gear se
   jouent à un lieu, et ils résolvent dès leur finalisation (337.2) — le fait `card_played` est le seul qui note la
   Location (`EventFact::At`), et il dit la même chose.
4. **Le « *For each player* » est une NORMALISATION de texte** (`ForEachPlayerFirstTime`), dans la lignée de
   `stripStartingWithNextPlayer()` : « *they <verbe>* » devient « *a player <verbe>s* », « *they control* » tombe et le
   « *they* » de l'effet devient le « *you* » implicite (190.6.d) de son contrôleur ; ce que la récriture retire est porté
   par `forEachPlayer` et le rang. La remise de `Hunters' Circle` est construite directement (une statique de coût).
5. **Le « *you may A and B* » de la grammaire est borné** : appliqué sans borne, il récrivait onze artefacts du corpus
   (`Ornn, Blacksmith`, `Rell, Magnetic`, `Baited Hook`… — « *you may reveal X from among them and draw it* », la sélection
   d'un lot que le moteur lit comme sa propre forme). Il ne vaut que pour une seconde moitié sans sujet et qui ne désigne
   pas l'objet de la première : le diff de corpus final est les neuf impressions, rien d'autre.
6. **Aucun schéma d'état ne monte** (le cadrage le disait possible) : le rang par joueur se recompte au registre du tour,
   la passive retardée d'`[Accelerate]` se recompile depuis l'adresse que l'entrée porte, et l'usage de `Black Market` est
   au registre clefé par source — un seul joueur a un tour à la fois.
7. **Les numéros du cadrage relus autrement.** « *383.3.e.1* » pour les trois « *For each player* » : la 383.3.e borne les
   EXÉCUTIONS d'une déclenchée (« *once each turn* ») ; « *the first time* » est un RANG de fait, la 383.1 (`TurnLedger`
   `#avant-celui-ci`). « *429* » pour la mort ici : la Location notée est la 808.1.d.3. « *315.2.b.2* » pour le Hold de
   `Cosmic Vista` : le Hold est la 469 et la 315.2.b.2 l'étape qui le fait. Relus : 103.1, 108.2, 108.4, 108.5, 108.7,
   133.7.a, 185.1, 187.1, 190.6, 190.6.a, 190.6.b, 190.6.c, 190.6.d, 194.1.c, 304, 315.2.b.2, 337.2, 348.2.a, 355.2,
   356.4.a, 359.3.e.6, 377.2.b, 383.1, 383.3.a, 383.3.b, 383.3.b.1, 391.2, 391.4, 420.4.b, 423.1.a, 429.1, 431.2, 437.1,
   469, 479.3, 805.1.b, 805.2.a, 808.1.d.3.
8. **Aucune carte du reliquat n'entre** : `Last Caress` partage la lecture d'une passive retardée sur « *the next unit you
   play* » à l'offre, mais sa charge utile est une permission de PLACEMENT (391.4, « *can be played to any battlefield* »),
   lue par `PlayPermissions::permissionsFor()` et non par le prix — le site que `#un-accelerate-accorde` ouvre est voisin,
   pas le même ([`#entree-reliquat`](#entree-reliquat), groupe 2).
9. **Les témoins changent** : `RiftboundPlayableCardsTest` (−2 lignes `optional`, somme 3 → 1), `RiftboundPassiveAbilityTest`
   (61 → 63 passives de Might, `each:any` 3 → 5), `ChainYieldTest` (`Firelights' Hideout` sort des `node:unresolved`),
   `RefusalCodeTest` (+2 sites, `assertBattlefieldAbilityControl()`), `RiftboundEffectCompilerTest` (le refus d'un rang
   « *here* » se témoigne sur `unit_exhausted`, une mort notant désormais sa Location).
10. **Aucune liste de référence ni aucun plateau pré-monté ne joue l'un des huit** (`grep -l` sur `Resources/Decks/*.txt`
    et `tests/js/e2e/scenarios/`, vide) : Lux / Garen identique graine par graine ([`#cpu-215`](#cpu-215)).
11. **Zéro ligne de JS** ; l'activée de `Black Market` passe par l'offre d'activation existante, la défausse par l'arrêt
    de coût de base, l'`[Accelerate]` par la forme `play:…:accelerate` existante.

<a id="mesures"></a>
## Mesures

<a id="releve-dentree-215"></a>
### Le relevé d'entrée (main `cb025c9e`)

Couverture 257 / 1 048 / 62 ; RAD 24 · 91 · 62 ; cinq Sets publiés à zéro refusée ; `make test` 4 413 ; `make ast-report`
44 diagnostics / 7 `_unparsedContext` ; `report-gaps` 57 cas. Les neuf impressions avaient le refus que le tableau du fait
leur donne, mot pour mot.

<a id="couverture-215"></a>
### La couverture — `riftbound:effects:coverage` et `var/set-coverage.php`

| | avant | après |
|---|---|---|
| Global (avec effet / sans effet / refusées) | 257 / 1 048 / 62 | **257 / 1 057 / 53** |
| RAD | 24 · 91 · 62 | **24 · 100 · 53** |
| OGN · OGS · SFD · UNL · VEN | 0 refusée | **0 refusée** (inchangés : 84·269, 9·15, 45·243, 54·234, 41·196) |

Carte par carte, et rien d'autre ne bouge :

| Carte | avant | après |
|---|---|---|
| rad-158-167 `Black Market` | refusée · optional:unresolved | sans effet |
| rad-159-167 `Black Rose Sanctum` | refusée · static:for_each | sans effet |
| rad-160-167 `Cosmic Vista` | refusée · conditional:unresolved | sans effet |
| rad-162-167 `Firelights' Hideout` | refusée · unresolved | sans effet |
| rad-163-167 `Hunters' Circle` | refusée · static:for_each | sans effet |
| rad-164-167 `Packed Amphitheater` | refusée · unresolved | sans effet |
| rad-184-167 `Packed Amphitheater` | refusée · unresolved | sans effet |
| rad-165-167 `Rakelstake` | refusée · static:for_each | sans effet |
| rad-166-167 `Ruined Monastery` | refusée · optional:discard:suspends | sans effet |

<a id="grammaire-215"></a>
### La grammaire — 1 367 artefacts, ligne de base copiée avant régénération, liaisons et version canonisées

**9 artefacts** diffèrent, exactement les impressions visées. Une première passe sans borne en récrivait 19 (écart n°5).

| Rapport | avant | après |
|---|---|---|
| `report-unresolved` | 44 diagnostics | **36** (les huit textes qui en portaient un ; `Ruined Monastery` n'en avait pas) |
| `report-unparsed` | 7 | **7** |
| `report-gaps` | 57 : SILENT_DISCARD 3 · NO_ABILITY_FROM_TEXT 1 · DIAGNOSTIC 44 · UNPARSED_CONTEXT 7 · DANGLING_REFERENCE 2 | **49** : 3 · 1 · 36 · 7 · 2 |

<a id="cpu-215"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Avant » sur `cb025c9e` (worktree de base détaché `var/basewt`, son `vendor/` lié, ses artefacts copiés de la ligne de
base), « après » sur l'arbre de la task (code de `9f3aca1d`) ; base de dev (`make db`), `cache:clear --no-debug` avant.

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |

**L'écart est nul** : aucune des deux listes ne joue l'un des huit lieux ; taps, choix de cible, choix 423.1.a et
résolutions identiques (5 441 / 506 / 0 / 1 037), table des effets résolus identique ligne pour ligne. **0 gel sur 60
parties** (« Terminées 30/30 », « sans gagnant : 0 » aux deux passes).

<a id="gardes-215"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 422 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 413 à l'entrée, +9 (`RadianceBattlefieldsTest`) |
| `make stan` / `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 422 = somme des suites) |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` | verts |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` | rejoué, vert ; `make js-e2e*` **non joués** (Fable au merge), aucune ligne de JS |

`riftbound:playbook:derive` : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge.

<a id="bilan-plan-32"></a>
## Le bilan du plan 32 — Radiance au vocabulaire connu, de la 210 à la 215

Le plan 32 ([la 210](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#plan-32)) partait de **RAD 12 · 50 ·
115** (177 impressions) et séparait les 115 refusées en deux populations : 77 impressions au vocabulaire connu (61 noms),
38 à mot-clef neuf (30 noms). Il rend **RAD 24 · 100 · 53** : **62 impressions entrées** (12 avec effet, 50 sans), et les
53 qui restent sont exactement le reliquat (15) et la population de la 217 (38).

| Task | Rangs | RAD entrée | RAD sortie | Entrées | CardAst · état · ADR |
|---|---|---|---|---|---|
| [210](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#ecarts-210) | 6-34 | 12 · 50 · 115 | 15 · 60 · 102 | 11 textes / 13 impressions | 2.179 · 1.95 · 0137 |
| [211](task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#ecarts-211) | 37-69 | 15 · 60 · 102 | 18 · 72 · 87 | 9 + 2 textes / 15 impressions | 2.180 · 1.96 · 0138 |
| [212](task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md#ecarts-212) | 70-110 | 18 · 72 · 87 | 22 · 79 · 76 | 10 + 1 textes / 11 impressions | 2.181 · — · 0139 |
| [213](task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#ecarts-213) | 111-144 | 22 · 79 · 76 | 22 · 86 · 69 | 6 textes / 8 impressions, `Elnuk Herd` réparé, `Ntofo Strikes` révélée | — · — · — |
| [214](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214) | 145-181 | 22 · 86 · 69 | 24 · 91 · 62 | 5 textes / 7 impressions | 2.183 · 1.97 · 0141 |
| **215** | 158-166 | 24 · 91 · 62 | **24 · 100 · 53** | **8 textes / 9 impressions** | 2.184 · — · 0142 |

(La 216 — le règlement RUP5, ADR 0140 — s'est intercalée entre la 212 et la 213 sans toucher la couverture.)

**Ce que la 217 ouvre** : les 30 noms à mot-clef neuf (38 impressions — `[Deploy]` 18 avec les quatre porteurs du jeton
Bomb, `[Disarm]` 8, `[Show Off]` 3, `Hexplosive Minefield` 1), nommés à la
[210](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#attend-le-reglement) et inchangés : ils attendent le
règlement de Radiance, une task par mot-clef dans l'ordre Deploy, Disarm, Show Off.

<a id="ce-que-le-moteur-approxime-sur-rad"></a>
**Ce que le moteur approxime encore sur RAD** — des écarts NOMMÉS, chacun moins que la carte, jamais plus : la défausse de
`Ruined Monastery` à la finalisation et son channel perdu main vide (écart n°1) ; la remise de `Hunters' Circle` absente de
l'offre (écart n°2) ; et ceux que les tasks précédentes ont nommés dans leurs sections « Écarts » (la 210 à la 214, liens
du tableau ci-dessus) — par exemple le CPU qui ne choisit qu'une forme d'offre là où une carte en ouvre deux, et les
questions que l'écran sert sans les avoir dessinées.

<a id="reliquat-215"></a>
## Le reliquat à jour — 11 noms, 15 impressions (inchangé depuis la 214)

| Carte(s) | Refus | Coût (où il est écrit) |
|---|---|---|
| `Orianna, Mechanical Marvel` rad-068, rad-068a | `static:cost_modifier:optional` | une forme remisée de l'offre, l'usage au registre du tour, un aveu CPU ([211, écart n°1](task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#ecarts-211)) |
| `Zero Point Inflection` rad-069 | `unrecorded/any` | la taille de l'acte de pioche, « *other cards* », l'adversaire choisi ([211, écart n°2](task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#ecarts-211)) |
| `Mechanical Bandit` rad-111 | `reveal.target:zone:owner:target_binding` | un Reveal par joueur, la comparaison dans le lot ([213, écart n°4](task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#ecarts-213)) |
| `Transpositionist` rad-115 | `optional:play` | la Might notée au départ d'un rang ([213, écart n°3](task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#ecarts-213)) |
| `Boy Who Shattered Time` rad-139, rad-168 | `delayed:applied:unresolved` | la remise retardée lue, un accord de déclenchée hors d'un sort ([213, écart n°2](task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#ecarts-213)) |
| `Chronobreak` rad-140 | `unresolved` | un coût additionnel à montant libre, un `ForEach` ordonné ([213, écart n°1](task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#ecarts-213)) |
| `Lady of Clockwork` rad-145, rad-171 | `unresolved` | « *becomes a unit gear* », un type posé, une durée liée au choix suivant ([214, écart n°1](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214)) |
| `Blade of the Exile` rad-150 | `activated_cost:cost_choice:not_resources` | une activée à deux formes ([214, écart n°2](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214)) |
| `Starry-Eyed Songstress` rad-151, rad-174 | `unresolved` | un coût additionnel optionnel sur d'autres cartes ([214, écart n°3](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214)) |
| `Last Caress` rad-154 | `unresolved` | une passive retardée de placement ([214, écart n°4](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214)) |
| `Neeko, Blending In` rad-167 | `static:condition:unresolved` | trois légendes déclarées à la construction — le format de liste ([214, écart n°5](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214)) |

<a id="entree-reliquat"></a>
## Le cadrage d'entrée de la task de reliquat — les 11 noms par mécanique

La forme de la 187 pour UNL : chaque groupe dit ce qu'il demande, son coût et son schéma probable. Six groupes, ordonnés
par ce que chacun ouvre ; trois débordent sur d'autres Sets.

| # | Mécanique | Cartes (impressions) | Ce qu'il demande | Schéma probable |
|---|---|---|---|---|
| 1 | **Une seconde forme de l'offre** — un prix que le joueur choisit | `Orianna` (2), `Starry-Eyed Songstress` (2), `Blade of the Exile` (1) — et `Dragon Roost` (VEN 157, [201](task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#ven-laisse-ouvert)) | une forme `play:…`/`activate:…` remisée ou à coût alternatif à côté de la forme nue (le geste d'`AlternatePlayCost::OpenedThisTurn`), l'usage noté au registre (Orianna, une fois par tour), l'arrêt de coût qui désigne les unités à épuiser (Songstress : la source et trois unités ; Blade : une unité), un aveu CPU par genre dans `Game/Decision/` (ADR 0065) | **1.98** pour la forme retenue par l'arrêt de coût (Blade, Songstress) ; CardAst 2.185 pour le coût optionnel ouvert par une passive sur d'autres cartes (Songstress) |
| 2 | **Les retardées sur la prochaine unité jouée** | `Last Caress` (1), `Boy Who Shattered Time` (2) | Last Caress : une permission de placement retardée lue par `PlayPermissions::permissionsFor()` depuis les entrées retardées (le voisin de `#un-accelerate-accorde`) et consommée au jeu, face cachée comprise (811), puis « *When you play it, [Buff] it* » (la retardée de `Rally the Troops`, sa seule grammaire) ; Boy : la remise retardée de `Raging Firebrand` posée par une ACTIVÉE, et l'accord d'une déclenchée « *Kill me at end of turn* » à l'objet d'une retardée (`grant_ability:in_ability`) | CardAst 2.185 (la phrase de placement) ; état inchangé si l'accord se recompile depuis l'entrée |
| 3 | **Un nombre noté au départ** | `Transpositionist` (1), `Chronobreak` (1), `Zero Point Inflection` (1) | une Might NOTÉE au départ d'un rang (`StepBinding::notedMight()`, comparée à une carte en main) ; un coût additionnel à montant LIBRE porté par l'item puis un `ForEach` ordonné qui rejoue par le propriétaire ; la taille d'un acte de pioche sur le cri, « *other cards* » et l'adversaire choisi | **1.98** (le X d'un coût libre sur l'item ; la taille de l'acte sur le fait) |
| 4 | **Un lot par joueur** | `Mechanical Bandit` (1) | un Reveal par CHAQUE joueur de son deck (le lot de `Drakehound` ouvert au contrôleur), une comparaison dans le lot (« *the lowest Energy cost* », l'égalité comprise), le Recycle chez chaque propriétaire | état inchangé (le lot se recompose) |
| 5 | **Un type posé par un effet** | `Lady of Clockwork` (2) | « *becomes a unit gear with Might equal to its Energy cost* » dans la couche des traits (479.2.b), un effet actif qui CHANGE LE TYPE lu par tout ce qui demande « est-ce une unité » (149.3, 152.2), une durée « *jusqu'au choix suivant* » | **1.98** (un type et une durée sur l'effet actif) ; CardAst 2.185 |
| 6 | **La construction du deck** | `Neeko, Blending In` (1) | trois légendes déclarées à la construction (103.1) — une ligne de plus au format des listes et à `riftbound:decks:import`, donc un ⚖️ à poser avant la task — puis l'ajout à la Legend Zone tant que Neeko est sur le Board (107.4.d.1, 107.4.d.2) | **1.98** (les légendes déclarées sur le siège) ; un ⚖️ |

**Ordre proposé** : 2 (le plus court, et Last Caress réemploie un site écrit ici), 1 (le plus large, cinq impressions et
VEN 157), 3, 4, 5, puis 6 sous son ⚖️. Les groupes 1, 3 et 5 montent probablement le schéma d'état : à cadrer un par task.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md` — `#chaque-joueur-sa-premiere-fois`.
- `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md` — `#la-remise-de-chaque-joueur`.
- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#un-accelerate-retarde`.
- `src/Plugin/Riftbound/.agent/moteur/13-permissions.md` — `#le-supertype-dune-population`.
- `src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md` — `#une-activee-de-chaque-joueur`.
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md` — `#une-zone-du-joueur-vide`.
- `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md` — `#un-may-sur-deux-instructions`.
- Aucune ligne dans `.agent/database.md` : le schéma d'état ne monte pas.
- `MOTEUR_INDEX.md`, `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés.
