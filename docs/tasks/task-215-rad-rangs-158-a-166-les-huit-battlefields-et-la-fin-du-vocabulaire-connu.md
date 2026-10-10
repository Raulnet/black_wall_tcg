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
