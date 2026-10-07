# Task 197 — VEN, rangs 82 à 98 : de Profiteer à Stargazer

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
