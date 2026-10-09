# Task 197 — VEN, rangs 82 à 98 : de Profiteer à Stargazer

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 24 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-07 (plan 30, quatrième task)**, part au merge de la 196. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS, `riftbound:playbook:derive` rejoué en T5.

Cette task est **celle du nom** : trois textes comptent les cartes « with my name » (au Trash, au
lieu, dans le deck) — un compte par nom existe-t-il quelque part ? Consuming Curse (194) l'ouvre ; il
s'écrit une fois.

## Le fait — RELEVÉ (main `44cbdbe1` ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Profiteer | 82 | unité | `unsupported_node` | `cost_gated:optional:disempower:other` | — |
| Rampage | 83 | sort | `targeting_effect` | `modifier:determiner:the` | Ambessa Fox And Wolf, Renekton Nexus |
| Decree of Strength | 85 | sort | `targeting_effect` | `choose:filter:domainIds` | Renekton Nexus |
| Gangplank, Naval (×2, dont 181) | 86 | unité Champion | `unsupported_ability` | `static:empowered:replacement` | — |
| Wild Claw | 89 | sort | `targeting_effect` | `optional:empower:determiner:self` | — |
| Corrupted Dragon | 91 | unité | `unsupported_ability` | `replacement:entered_board:condition:logical` | — |
| Shadow Order Disciple | 95 | unité | `unsupported_node` | `cost_gated:optional:burn` | Kennen Draft, Zed Look At The Moves, Endless Riches Jinx, Zed Lex 1, Zed Champion Deck |
| Shadowblade Lurker | 96 | unité | `unsupported_ability` | `static:cost_modifier:countedBy:count:zone:filter:sharesNameWith` | Zed Champion Deck |
| Spiderling | 97 | unité | `unsupported_ability` | `static:amount:count:filter:excludes` | Vex Spiderlings |
| Stargazer | 98 | unité | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | — |

Dix textes, onze impressions ; `Shadow Order Disciple` est jouée par **cinq** listes.

## 1. Profiteer — « *When you play me, you may disempower something you control to empower a legend, unit, or gear.* » (383.4.a, 442.1, 441.1, 355.12)

Un coût optionnel en résolution qui **désigne** un objet Empowered du contrôleur (le `disempower` en
coût existe, 102 : `paidWith: disempower` — sur la source ; ici sur un **autre** objet, `other`,
désigné 355.12), puis un Empower sur une cible de trois types possibles. Le coût qui désigne (117)
étendu à `disempower`.

## 2. Rampage — « *As you play this, you may pay [Body] as an additional cost. Choose a friendly unit and an enemy unit. If you paid the additional cost, give the friendly unit +2 [M] this turn. They deal damage equal to their Mights to each other.* » (356.2.b, 356.4.f.1, 417, 121)

Un coût optionnel (126), deux cibles, un modificateur sous « if you paid » (`foldPaidCostCondition`,
169 — dont la cible est **désignée par son rôle** dans la phrase : « the friendly unit », le
`determiner:the` qui renvoie à une cible déjà choisie), puis le duel de la 121 (`DamageSource`,
deux pas au même rang). Deux listes.

## 3. Decree of Strength — « *Choose an opponent. They reveal their hand and you choose a Mind card from it. They recycle that card.* » (424.3.a, 355.10.a, 164.1, 416)

Révéler la main (97), choisir une carte dans la main révélée (183, Insightful Investigator) avec le
**filtre de domaine** (Mind — 194), recyclée par son propriétaire (416). Une liste.

## 4. Gangplank, Naval — « *[Empower] [Body][Body]. [Empowered][>] If a spell or ability that chooses me would stun me, give me -[M], or return me to hand, give me +3 [M] instead.* » (827, 828, 369.1, 370.1.b, 423, 129)

Une Dependent Ability d'`[Empowered]` qui est un **Replacement** sur trois événements visant la source
(Stun, modificateur négatif, Return en main) **venant d'un item qui la cible** — remplacés par un
+3 Might. Le point d'interception : les trois instructions quand leur cible est la source et que
l'item l'a choisie (355.9 : « chooses me »). L'enveloppe `[Empowered]` (195) sur un Replacement.
Deux impressions.

## 5. Wild Claw — « *Look at the top 5 cards of your Main Deck. You may banish a unit or gear from among them and play it, reducing its Energy cost by [5]. Recycle the rest. Then you may do this: Empower it.* » (424, 427, 419.3, 356.4, 387.1, 441.1)

Le lot regardé (136), un choix filtré par deux types, un **jeu depuis le Bannissement** (le chemin
de Cursed Sarcophagus, 184 — refusé là, nommé au reliquat d'UNL : à relever ; si le jeu depuis le
Bannissement n'existe pas, refus nommé ici aussi) avec une remise de 5 sur l'Energy, puis un
Reflexive Trigger optionnel (387.1, 162) qui Empower la carte jouée (`determiner:self` : « it » = la
carte jouée par ce sort, liée).

## 6. Corrupted Dragon — « *If your score is not within 3 points of the Victory Score, I enter ready. When I attack, you may move any number of enemy units here each with 5 [M] or less to their base.* » (369.3, 194.3, 483.3, 355.13, 420.1)

Le Replacement d'entrée conditionnel (179, 184) avec une condition **logique** sur le score du
contrôleur par rapport au Victory Score (194.3 : 8 par défaut ; 483.3 : par mode — lu dans l'état,
`sfd-201-221` l'a ouverte en 171 : « within 3 points »), puis un déclencheur d'attaque avec un Move
collectif optionnel « any number » (355.13) filtré par Might (≤ 5) vers la base de chacune.

## 7. Shadow Order Disciple — « *When I move, you may [Burn 1] to give me +1 [M] this turn.* » (440.1, 383.3.a, 355.12)

Un coût optionnel en résolution **en Burn** (`ResolutionCost`, 117 : étendre son vocabulaire à `burn`
— un coût qui déplace une carte du deck au Trash, 440.1, sans désigner). Cinq listes : la carte de
la task qui déplace le plus de graines.

## 8. Shadowblade Lurker — « *I cost [2] less for each card with my name in your trash.* » (356.4.b, 366.2, 366.2.a)

Une remise **comptée par nom** (le compte des cartes du même nom au Trash — Consuming Curse, 194 :
l'écrire une fois dans `DerivedAmount`), lue depuis la main (366.2.a). Une liste.

## 9. Spiderling — « *[Hidden]. I have +1 [M] for each other unit you control here with my name. Your deck can have any number of cards named Spiderling.* » (811, 364, 101)

Une passive de Might au montant compté (`count:filter:excludes` : les **autres** unités amies au
lieu, du même nom — `DerivedAmount` avec exclusion de la source, 132, et filtre par nom), et une
règle de **construction** (« any number of cards named… ») : sans effet en jeu, la stance de
`[Unique]` (169) — relever si l'importeur de deck la refuse (`Vex Spiderlings` en joue combien ?)
et, si oui, l'écrire comme une permission de construction nommée. Une liste.

## 10. Stargazer — « *Spells with [Flow] you play from your trash cost [2] less, to a minimum of [1].* » (829.1.b, 829.2, 356.4.b, 356.4.e)

Une remise sur les sorts à `[Flow]` (829.1.b : jouable depuis le Trash pour son coût de Flow, puis
banni — relever si Flow est écrit ; `Kennen` (113) accorde Flow) **joués depuis le Trash** (l'origine
de jeu, 179), filtrée par mot-clef (`hasKeywordIds` : Black Flame Altar, 187) avec un plancher
(356.4.e, Applied Researchers 195).

## Ce qui existe (fichiers)

- le coût qui désigne (117, 126), `paidWith: disempower` (102), `ResolutionCost` (117), `Burn` (440) ;
- `foldPaidCostCondition` (169), `DamageSource` (121), le coût optionnel (126) ;
- `revealHand` (97), le choix dans la main révélée (183), le filtre de domaine (194) ;
- l'enveloppe `[Empowered]` (195), les Replacements d'instruction (196, Mel) ;
- `PoolSelection` (136), le jeu depuis le Bannissement (184, s'il est entré), `ReflexiveTriggerInstruction` (162) ;
- le Replacement d'entrée conditionnel (179, 184), « within N points » (171), `ANY_NUMBER` (161) ;
- `DerivedAmount` (compte par nom : 194), `CostModifier` (168, plancher 195), `[Flow]` (829) ;
- `TargetExclusion` (132), `[Unique]` (169).

## Tranches

- **T1 — le nom** : Shadowblade Lurker (n°8), Spiderling (n°9), Consuming Curse si la 194 ne l'a
  pas fait entrer.
- **T2 — Empower et les coûts en résolution** : Profiteer (n°1), Shadow Order Disciple (n°7),
  Gangplank (n°4), Rampage (n°2).
- **T3** — Decree of Strength (n°3), Corrupted Dragon (n°6), Stargazer (n°10), Wild Claw (n°5).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué
  graine par graine : Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Zed Champion
  Deck` / Garen (Disciple, Lurker), `Zed Lex 1` / Garen et `Kennen Draft` / Garen (Disciple), `Vex
  Spiderlings` / Garen (Spiderling), `Renekton Nexus` / Garen (Rampage, Decree of Strength) ; 0 gel ;
  chaque déplacement **expliqué par la carte** ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent,
  `riftbound:playbook:derive` ; le relevé de VEN restant, par rang, pour la 198.

## Sortie attendue

−10 textes VEN (11 impressions). Aucun schéma attendu (tout se dérive). Aucun ⚖️ : chaque carte
suit une règle lue.

## Livrée

Worktree `agent-ad15d2ec9ef885c67` (branche `worktree-agent-ad15d2ec9ef885c67`), **opus-moteur**, 2026-10-07, sur `main`
`54ef0892` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `54ef0892` avant toute chose).
**Sept textes VEN entrent sur les neuf qui restaient au relevé d'entrée (huit impressions) : VEN refusées 61 → 53** ;
couverture 224 / 941 / 173 → **226 / 947 / 165** ([`#couverture-197`](#couverture-197)). **Aucun schéma ne monte**
(schéma d'état 1.86, CardAst 2.172, aucun ADR — le prochain reste **0124**). `Shadowblade Lurker` était déjà entrée
(task-194) ; `Wild Claw` et `Stargazer` gardent leur refus nommé ([`#ecarts-197`](#ecarts-197)).

- **T1-T3 — le code** (`eb4d35de`, un commit, écart n°2).
  - **`Spiderling`** : « *+1 [M] for each OTHER unit you control HERE WITH MY NAME* » — un compte de Board qui porte
    l'exclusion de la source (`TargetExclusion::source()`) et le nom de la source (`sharesNameWithSource`), lus par
    `BoardPopulation` (`DerivedAmountShape` `#lautre-du-meme-nom`, 740.1.a, 132.1, 359.3.f.1). « *Your deck can have any
    number of cards named Spiderling* » est une règle de CONSTRUCTION (002, 103.2.b) sans effet en partie
    (`PassiveAbility` `#une-regle-de-construction`) ; l'importeur ne la refuse pas — `RiftboundDeckLegality` la lit
    sur le texte, et `Vex Spiderlings` en joue 23.
  - **`Profiteer`** : `disempower` est la cinquième famille du coût qui désigne (`RiftboundEffectCompiler`
    `#desempouvoir-pour-payer`, 442.1.a, 355.12) — l'objet est un objet Empowered du contrôleur (« *something* » :
    unité, gear, rune, Legend), privé de l'état au paiement ; un objet qui l'a perdu ne paie rien (442.1.a.1,
    `EffectExecutor` `#payer-la-designation`). L'Empower de « *a legend, unit, or gear* » se lisait déjà.
  - **`Shadow Order Disciple`** : « *you may [Burn 1] to …* » — la forme de `#you-may-discard` : le oui/non à la
    finalisation (383.3.a), puis un Burn payé dans le même pas, sans question, Burn Out compris (440.3.a, 440.4 ;
    `RiftboundEffectCompiler` `#you-may-burn`, `PlayCard` `#bruler-pour-payer`, `EffectExecutor::burnAsCost()`).
  - **`Gangplank, Naval`** ×2 : un Replacement d'INSTRUCTION sous `[Empowered]` (369.1, 370.1.b, 370.1.c, 355.9,
    828.1.c) — `ChosenReplacement` / `ChosenInstruction`, lu par `ChosenReplacementShape` pour le compilateur et pour
    `PrintedCharacteristics::chosenReplacements()`, appliqué par `EffectExecutor` `#remplacer-ce-qui-me-choisit` avant
    un Stun, un modificateur de Might négatif ou un retour en main dont l'objet figure parmi les désignations de l'item.
  - **`Rampage`** : « *give THE friendly unit +2 [M]* » renvoie à l'UNIQUE `choose` antérieur de même filtre
    (`DefiniteReferenceShape` `#le-designe-par-son-role`, 359.3.e.14, 355.15), réécrit avant l'aplatissement ; le coût
    optionnel, « *if you paid* » et le duel par `DamageSource` se lisaient déjà.
  - **`Decree of Strength`** : « *They recycle that card* » — `ExecutableEffect::Recycle` entre dans
    `performedByChosenSeat()` (411.1, 416 ; `#ils-recyclent`).
  - **`Corrupted Dragon`** : « *If your score is NOT within 3 points of the Victory Score, I enter ready* » — une
    condition d'entrée niée, lue par le lecteur de sa nature puis enveloppée dans `Not` (`EntryStateShape`
    `#une-condition-niee`, 369.3, 194.3, 483.3) ; le Move « *any number* » borné par la Might se lisait déjà.
- **T4 — la mesure** ([`#cpu-197`](#cpu-197)). **T5 — la documentation**, [le relevé de VEN restant](#releve-ven-197)
  pour la 198.

<a id="ecarts-197"></a>
### Écarts au cadrage, nommés

1. **`Shadowblade Lurker` (rang 96) était déjà entrée** — par la task-194 (le compte par nom au Trash), constatée au
   relevé d'entrée ; aucun code ici. **`Decree of Strength` avait changé de refus** : `unsupported_field:
   recycle.source:player` (et non `targeting_effect: choose:filter:domainIds`) — le filtre de domaine (194) et le choix
   dans la main révélée (183) se lisaient, c'est le joueur qui recycle qui manquait. Il restait **neuf** textes (dix
   impressions).
2. **T1, T2 et T3 en UN commit de code** (`eb4d35de`) : `RiftboundEffectCompiler`, les recensements de
   `RiftboundPlayableCardsTest` et le test de scénario sont touchés par les trois tranches à la fois.
3. **`Wild Claw` (rang 89) garde son refus** (`targeting_effect: optional:empower:determiner:self`). Le jeu depuis le
   Bannissement (193) et le lot (136) se lisent — l'idiome `poolBanishThenPlaySiblings()` compile la prise, le jeu à
   remise et le recyclage du reste. Ce qui manque est « *Then you may DO THIS: Empower it* » : la 387.1 en fait un
   Reflexive Trigger (un item Pending, 388.1), que ce moteur ne pose que depuis une capacité DÉCLENCHÉE
   (`reflexive:not_triggered` — un sort n'a pas de rang de capacité à relire), et la grammaire l'écrit en `optional`
   nu, sans `doThis` (comme pour `Kharox`, rang 114). L'entrer comme un « *you may* » de résolution la jouerait FAUSSE
   (aucune fenêtre de réponse). Coût : une tranche de grammaire (`doThis` sur un `optional`) et l'adresse d'un Reflexive
   Trigger posé par un sort.
4. **`Stargazer` (rang 98) garde son refus** (`unsupported_ability: static:cost_modifier:filter:hasKeywordIds`). La
   grammaire PERD « *you play from your trash* » sans trace (l'`appliesToFilter` ne porte que `spell` / `friendly` /
   `flow`) : lire le filtre tel quel remiserait aussi un sort à `[Flow]` joué depuis la main — PLUS que la carte. Coût :
   une tranche de grammaire (l'origine du jeu sur un `appliesToFilter`, un schéma CardAst), une valeur
   `PlayOriginRequirement` « *from your trash* » (419.1.a, 829.1.b) et la lecture du mot-clef imprimé `[Flow]` d'un sort
   joué (829.2 ; `PrintedOnlyKeyword` ne connaît que `[Hidden]`).
5. **`Shadow Order Disciple` : le « *you may* » est lu à la FINALISATION (383.3.a)** et non en résolution comme le
   cadrage l'écrit (« `ResolutionCost` ») : c'est un « *you may* » de TÊTE d'une déclenchée, la forme de
   `#you-may-discard` (task-158). Le Burn, lui, ne pose aucune question.
6. **`Profiteer` ne désigne qu'un objet EMPOWERED** : 442.1.a.1 fait d'un Disempower sur un objet non Empowered un
   geste « *that will do nothing* » ; un coût qui ne fait rien ne paie pas « *to empower* ». L'état est posé sur la
   désignation (`#desempouvoir-pour-payer`).
7. **`Gangplank` : « *that chooses me* » est lu comme « figure parmi les désignations de l'item »** (355.9) — tous rangs
   confondus ; une population (`each`) ne choisit personne et n'est pas remplacée. Le `+3 [M]` est PERMANENT, la durée
   que la grammaire écrit (la carte n'en imprime aucune).
8. **Les paires CPU du cadrage ne sont pas toutes jouables** : `Decree of Strength` est en **Sideboard** de
   `Renekton Nexus` ; `Shadowblade Lurker` était entrée (194). Les paires mesurées sont celles dont le MainDeck porte une
   carte de la task : `Ambessa Fox And Wolf` et `Renekton Nexus` (`Rampage`), les CINQ listes de `Shadow Order Disciple`
   (`Kennen Draft`, `Zed Look At The Moves`, `Endless Riches Jinx`, `Zed Lex 1`, `Zed Champion Deck`), `Vex Spiderlings`
   (`Spiderling`), plus la référence.
9. **Les numéros relus, et ceux du cadrage corrigés.** Relus : 002, 103.2.b, 132.1, 740.1.a, 359.3.f.1, 442.1, 442.1.a,
   442.1.a.1, 441.1, 441.2, 355.12, 383.3.a, 440.1, 440.3.a, 440.4, 369.1, 370.1.b, 370.1.c, 355.9, 828.1.c, 359.3.e.14,
   355.15, 356.2.b, 356.4.f.1, 417, 411.1, 416, 424.3.a, 164.1, 369.3, 194.3, 483.3, 387.1, 388.1, 829.1.b, 829.2,
   356.4.b, 356.4.e, 366.2.a, 419.3. **Corrigés** : la négation de `NearVictoryShape` cite la **469.1**, qui est le
   Conquer — « *within N points of the Victory Score* » se lit sur la 194.3 / 483.3 (le cadrage les cite justement ; la
   citation 469.1 du lecteur existant n'est pas réécrite ici, elle est nommée) ; 97, 101, 102, 117, 121, 126, 132, 136,
   161, 162, 168, 169, 171, 179, 183, 184, 187, 193, 194, 195, 196 sont des numéros de TASK.
10. **`make db-e2e` / `make js-e2e*` non joués** (consigne de la session : l'e2e se joue sur `main` au merge).

<a id="mesures"></a>
## Mesures

<a id="releve-197"></a>
### Le relevé d'entrée — `main` `54ef0892`, avant toute ligne de code

`make effects-coverage` : **224 / 941 / 173** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 7 / 43 / 98, SFD 45 / 243 / 0, UNL 49 / 225 / 14, **VEN 30 / 146 / 61**. Des dix textes du
cadrage, **`Shadowblade Lurker` (rang 96) est exécutable** (task-194) ; **`Decree of Strength` a changé de refus**
(`unsupported_field: recycle.source:player`) ; les huit autres sont refusés sous les noms du cadrage, à l'identique
(`Gangplank` ×2 ; `Spiderling` porte un second refus, `static:granted_permission:any_number_of_copies_in_deck`).

<a id="couverture-197"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`54ef0892`) | 224 | 941 | 173 |
| après | **226** | **947** | **165** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 7 / 43 / 98 | 7 / 43 / 98 (non touché) |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 49 / 225 / 14 | 49 / 225 / 14 |
| VEN | 30 / 146 / 61 | **32 / 152 / 53** |

Comparaison carte à carte des deux `var/set-coverage.json` : **8 lignes changent, toutes VEN, toutes entrantes** — avec
effet `Rampage`, `Decree of Strength` ; sans effet `Profiteer`, `Gangplank, Naval` ×2, `Corrupted Dragon`, `Shadow Order
Disciple`, `Spiderling`. Aucun changement de refus ailleurs. Artefacts CardAst : **aucun** ne diffère (aucune grammaire
touchée — `DefiniteReferenceShape` réécrit le nœud au compilateur).

<a id="cpu-197"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur le code de `eb4d35de`, « avant » REJOUÉ dans le worktree sur le code de `54ef0892` (`git checkout 54ef0892 --
src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service src/Plugin/Riftbound/Ast`, `cache:clear`, VEN 30 / 146 / 61 relu,
puis `git checkout HEAD -- …`, VEN 32 / 152 / 53 relu), arbre sans autre modification, base de dev de la stack du worktree.
Les gestes relus dans `session_decisions` des parties « après » (siège 0, `accepted`).

**Le relevé des listes** (`grep` dans `Resources/Decks/*.txt`, MainDeck contre Sideboard) : `Rampage` en MainDeck
d'`Ambessa Fox And Wolf` (×3) et de `Renekton Nexus` (×2) ; `Decree of Strength` ×2 en **Sideboard** de `Renekton Nexus` ;
`Shadow Order Disciple` ×3 en MainDeck de `Kennen Draft`, `Zed Look At The Moves`, `Endless Riches Jinx`, `Zed Lex 1` et
`Zed Champion Deck` ; `Spiderling` ×23 en MainDeck de `Vex Spiderlings` ; `Shadowblade Lurker` (déjà entrée) dans `Zed
Champion Deck`. Aucune liste ne joue `Profiteer`, `Gangplank, Naval` ni `Corrupted Dragon` : leur partie scénarisée est
`VendettaRanksEightyTwoToNinetyEightTest`.

| Paire (contre Garen Proving Grounds) | avant (V / D, pas, cartes jouées) | après | Graines déplacées | Ce qui l'explique |
|---|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 (la référence) | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` identique | aucune carte de la task |
| Ambessa Fox And Wolf | 13-17, 17 988, 849 | **10-20, 18 869, 920** | 1, 3, 4, 5, 8, 9, 10, 15, 16, 18, 22, 23, 24, 28 (quatorze) | `Rampage` jouée aux quatorze ; jouée sur 23 graines (35 fois), refusée avant |
| Renekton Nexus | 1-29, 15 152, 777 | **1-29, 15 170, 796** | 8, 17 (deux) | `Rampage` jouée aux deux ; jouée sur 17 graines (20 fois) |
| Kennen Draft | 7-23, 17 702, 1 002 | **5-25, 17 842, 1 027** | 1, 7, 12, 21, 22 (cinq) | `Shadow Order Disciple` jouée aux cinq ; jouée sur 21 graines (31 fois) |
| Zed Look At The Moves | 6-24, 16 689, 965 | **6-24, 16 999, 992** | 2, 10, 12, 20, 21, 23, 24, 25, 26 (neuf) | `Shadow Order Disciple` jouée aux neuf ; jouée sur 23 graines (42 fois) |
| Endless Riches Jinx | 3-27, 18 773, 1 188 | **2-28, 19 885, 1 257** | 5, 7, 9, 10, 17, 18, 21, 22, 25, 26 (dix) | `Shadow Order Disciple` jouée aux dix ; jouée sur 28 graines (61 fois) |
| Zed Lex 1 | 8-22, 19 939, 1 059 | **8-22, 20 126, 1 090** | 3, 6, 7, 8, 11, 12, 14, 27 (huit) | `Shadow Order Disciple` jouée aux huit ; jouée sur 21 graines (39 fois) |
| Zed Champion Deck | 4-26, 16 519, 907 | **2-28, 17 107, 947** | 4, 5, 8, 9, 10, 12, 15, 18, 20 (neuf) | `Shadow Order Disciple` jouée aux neuf ; jouée sur 23 graines (35 fois) |
| Vex Spiderlings | 0-30, 11 760, 626 | **0-30, 13 852, 867** | 12, 13, 18, 23, 24 (cinq) | `Spiderling` jouée aux cinq ; jouée sur les 30 graines (252 fois), refusée avant |

**Toute graine déplacée a joué la carte de la task** (aucune exception sur 71). **Le Burn de `Shadow Order Disciple` n'est
jamais payé** : ses 207 questions (`basecost:pay` / `basecost:decline`, 383.3.a) sont toutes déclinées par la politique
d'aveu du profil (`decided_by: declines_optional_costs`) — le geste est offert, le CPU ne le prend pas ; ce qui déplace
les graines est l'unité jouée (2 Energy) et ses Moves. La mesure ne juge pas les paires : elle dit qu'une carte refusée
est désormais jouée. Séries « avant » / « après » : dans `var/measure-before/` et `var/measure-after/` du worktree (non
suivis), reproductibles par les commandes ci-dessous. **0 gel sur 510 parties retenues** (« Terminées 30/30 » et « sans
gagnant : 0 » partout : 240 avant, 270 après).

<a id="gardes-197"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 236 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 227 à l'entrée, +9 (`VendettaRanksEightyTwoToNinetyEightTest` +8, `EntryStateShapeTest` : le refus tenu sur une négation synthétique à deux membres, +1 ligne lisible `Corrupted Dragon`) ; recensements tenus (`RiftboundPlayableCardsTest` : +5 dans les deux listes, `Corrupted Dragon` parmi les écoutes de désignation ; `RiftboundUseRestrictionTest` : `Gangplank` ×2 exécutables, 54 offrables inchangé ; `RiftboundEmpoweredAbilityTest` : un Replacement « *that chooses me* » n'est pas un accord ; `RiftboundEffectCompilerTest` : la forme `recycle` de la main révélée est accomplie par le joueur désigné ; `GameSessionPlaySpellTest` → `Wild Claw`) |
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

<a id="releve-ven-197"></a>
## Le relevé de VEN restant — ce sur quoi la 198 se cadre (`main` + task-197)

Le rang 22 (`Endless Riches`) a sa task dédiée (task-194 `#endless-riches-194`) ; `Crumbling Sands` (39) et `Decree of
Focus` (40) attendent chacune une tranche avec sa grammaire (task-195, écarts n°2 et n°3) ; `Mel` (69) une tranche moteur
(task-196 écart n°3) ; `Wild Claw` (89) et `Stargazer` (98) une tranche de grammaire chacune (écarts n°3 et n°4
ci-dessus) ; la 198 part du rang 99.

**53 impressions VEN refusées** (41 noms), par motif : `unsupported_ability` 19, `unsupported_node` 13, `targeting_effect` 8, `unsupported_trigger` 6, `unsupported_effect` 4, `unsupported_keyword` 2, `unsupported_field` 1.

Par tranche de rang : 1–50 : 3, 51–100 : 5, 101–150 : 26, 151–200 : 19.

| Rang | Carte | Refus | Détail | Texte |
|---|---|---|---|---|
| 22 | `ven-022-166` Endless Riches | `targeting_effect` | `banish:determiner:all` | When you play this, banish your hand and trash, then [Burn 7]. Skip your Draw Phase. You may play cards from your trash. If a card would go to your trash from a… |
| 39 | `ven-039-166` Crumbling Sands | `unsupported_node` | `conditional:event_occurred:card_played` | [Reaction] (Play any time, even before spells and abilities resolve.) Counter a spell if an opponent has played another spell this turn. |
| 40 | `ven-040-166` Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` | [Reaction] (Play any time, even before spells and abilities resolve.) Choose a friendly unit that's in combat with an enemy Fury (:rb_rune_fury:) unit or that's… |
| 69 | `ven-069-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. [Empower] :rb_energy_3: (:rb_energy_3:: Empower me. Use only if not Empowered.) [Empowered][>] Your spells and abilities can't be coun… |
| 69 | `ven-069a-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. [Empower] :rb_energy_3: [Empowered][>] Your spells and abilities can't be countered. If a spell or ability you control would give -:rb… |
| 89 | `ven-089-166` Wild Claw | `targeting_effect` | `optional:empower:determiner:self` | Look at the top 5 cards of your Main Deck. You may banish a unit or gear from among them and play it, reducing its Energy cost by :rb_energy_5:. Recycle the res… |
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

- `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md` — `#desempouvoir-pour-payer`, `#you-may-burn`.
- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#une-condition-niee`,
  `#remplacer-ce-qui-me-choisit`.
- `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md` — `#ils-recyclent`.
- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — `#le-designe-par-son-role`.
- `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md` — `#lautre-du-meme-nom`.
- `src/Plugin/Riftbound/.agent/moteur/13-permissions.md` — `#une-regle-de-construction` ; `MOTEUR_INDEX.md` régénéré.
- Aucune remontée d'écran (`plateau.md` inchangé) : les gestes nouveaux passent par des attentes existantes (la cible
  d'un rang, le oui/non d'un coût de base). `.agent/mesures.md` et `docs/rules-citations.md` régénérés ; aucun ADR,
  aucune ligne de la table des versions d'état.
