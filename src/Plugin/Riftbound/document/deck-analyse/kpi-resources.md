# Les KPI de ressources — `RiftboundResourceKpi`

> Famille de KPI de l'analyse de deck Riftbound. Voir
> [`README.md`](README.md) pour le modèle de jeu et les paramètres,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.

Les KPI qui font intervenir le **rune deck**. Ils sont ensemble parce que la règle 164.2 les
lie : une rune de base porte deux capacités — l'exhauster pour ajouter 1 Energy (164.2.a,
sans domaine) ou la **recycler** pour ajouter 1 Power de son propre domaine (164.2.b).

Une carte à `E` energy et `P` power demande **`max(E, P)` runes**, pas leur somme — voir
[le coût en runes](#cout-en-runes) —, dont au moins `P` portant l'un de ses domaines.

Main deck et rune deck sont deux piles séparées (103.4) : un tirage dans l'une est
indépendant d'un tirage dans l'autre, ce qui rend la jointure du KPI 10 **exacte** et non
approchée.

| # | Méthode | Ce qu'elle répond |
|---|---|---|
| 4 | `runeConsistency` | P(assez de runes d'une couleur) par tour |
| 8 | `screwRisk` | P(aucun coup jouable) par tour |
| 10 | `playability` | **P(l'avoir en main ET pouvoir la payer)** par tour |
| 11 | `openingHandKeep` | **P(la main d'ouverture soit gardable)** + ce que le mulligan rapporte |
| 15 | `domainBalance` | **Les couleurs dominantes** : la demande du main deck contre l'offre du rune deck |
| 16 | `runeEconomy` | **La vitesse** : jusqu'où la courbe est payable, tour par tour |
| 17 | `powerBalance` | **L'équilibrage energy / power** : à quelle vitesse le deck consume son plateau |

<a id="kpi-4"></a>
## KPI 4 — consistance des runes

avec le main deck. « Assez » n'est pas un chiffre arbitraire : c'est la plus forte exigence
en power qu'une carte du deck de ce domaine imprime (`CardRiftbound::$power`), jamais moins
de 1.

**Vérifié après la correction du [coût en runes](#cout-en-runes) (2026-08-02) : intact.**
`maxPowerDemand()` lit `getPower()` seul et n'est jamais passé par `getConvertedCost()`, donc
l'erreur `E + P` ne l'a pas touché — et la question qu'il pose reste la bonne sous le modèle
corrigé : il faut bien `P` runes du domaine **parmi celles channelées**, ce sont celles qu'on
recycle (164.2.b).

Deux points contrôlés sur le corpus à cette occasion :

- le **plancher à 1** (« jamais moins de 1 ») ne se déclenche sur aucun deck : toute couleur
  effectivement jouée dans le rune deck a au moins une carte qui en exige 1 power. Il reste
  donc un garde-fou muet, pas une valeur inventée en circulation ;
- les exigences réelles vont de **1 à 4** sur les 32 paires (deck × couleur) du corpus,
  distribuées 20 / 7 / 3 / 2.

**Limite connue** : le KPI compte les runes *channelées*, pas les runes *présentes*. Recycler
en retire du plateau (417.1.b), donc après quelques paiements en power le plateau est plus
petit que le cumul channelé. C'est précisément l'écart que mesure le [KPI 17](#kpi-17).

<a id="kpi-8"></a>
## KPI 8 — screw risk

- `probability` — la main seule est bloquée ;
- `championProbability` + `probabilityWithChampion` — ce qui décide vraiment si le tour est
  blanc.

Écraser le premier avec le second perdrait de l'information ; ne garder que le premier
serait faux.

Depuis l'ajout du KPI 10, il est calculé **sur les répartitions de runes**, pas sur un
plateau supposé : quelles cartes sont payables dépend des domaines réellement channelés,
et ceux-ci sont tirés sans remise dans la même pile de 12 — les domaines se disputent donc
les mêmes emplacements et ne peuvent pas être traités un par un. Chaque répartition
atteignable est énumérée, les copies payables comptées sous cette répartition, puis
pondérées. Conséquence sur la charge utile : `playableCopies` est une **espérance** et non
un compte, et `championPlayable` (booléen) est devenu `championProbability`.

<a id="kpi-10"></a>
## KPI 10 — jouabilité

« est-elle en main », le KPI 4 répond « ai-je cette couleur », et **rien ne les multipliait** :
une carte réclamant 2 power Fury était comptée jouable par le KPI 8 sur un plateau de six
runes Order.

L'ancrage règle est la 164.2, et il a deux moitiés. Le nombre de runes exigées est
`max(E, P)` — c'est `getConvertedCost()`, que le KPI 8 vérifiait déjà, voir
[le coût en runes](#cout-en-runes). Ce que rien ne vérifiait, c'est que `P` d'entre elles
doivent porter l'un des domaines de la carte : ce sont celles qu'on recycle.

```
P(jouable) = P(≥1 copie parmi les cartes vues) × P(≥P runes de son domaine)
```

**Le produit est exact, pas une approximation** : main deck et rune deck sont deux piles
séparées (103.4), donc les deux tirages sont indépendants par construction — exactement le
découpage autour duquel `RiftboundDeckComposition` est bâti.
Le nombre de runes channelées n'est pas aléatoire (2 par tour, 315.3.b) : la solvabilité est
un fait, pas une probabilité. Sous le coût total la réponse est un 0 franc, et `affordable`
dit derrière lequel des deux murs la carte se trouve.

<a id="kpi-11"></a>
## KPI 11 — la main d'ouverture gardable

*nommée*. La question réellement posée à la règle 117 est autre, et restait sans réponse :
**« cette main-là, je la garde ? »**

Elle se pose sur les 4 cartes de la 116, **avant la première pioche** — c'est pourquoi
aucune lecture du KPI 8 ne la couvre : celui-ci compte déjà `cardsSeen(1) = 5`, une carte
que la décision n'a pas encore. Le calcul tourne dans la même énumération jointe des runes
que le KPI 8 : ce qui est payable dépend des domaines channelés, donc « gardable » est
moyenné sur les répartitions possibles, pas supposé sur un plateau.

Le modèle de mulligan est celui du KPI 3, appliqué au critère au lieu d'une carte : les
cartes mises de côté sont supposées **ne pas être** les jouables — sinon ce ne serait pas un
mulligan — et partent en fond de deck (117.3), donc la repioche creuse dans les
`mainDeckSize − openingHandSize` restantes.

**`criterion` dit ce qui a été mesuré, et c'est volontairement étroit** : `at_least_one_playable_card`.
Ce qu'un joueur pèse aussi — « y a-t-il une menace, ou quatre cartes chères et aucun plan » —
demande une notion de rôle fonctionnel que les classifications imprimées ne portent pas
([la borne d'usage](usage-bound.md) de `PROJECT_GUIDELINES.md` : dériver, pas inventer). Elle n'est donc **pas** repliée en
douce dans le nombre. Une main peut être `keepable` ici et mauvaise en pratique ; le champ
dit à quelle question on a répondu, pour que la valeur ne passe pas pour un verdict.

<a id="couleur-et-reductions"></a>
## Limites connues — la couleur est traitée, les réductions non

**Résolu (2026-08-02).** La version initiale posait « carte jouable si
`getConvertedCost() ≤` runes channelées » et ignorait la distinction énergie / power
coloré. C'était un défaut, pas une simplification : le KPI 4 mesurait la couleur dans son
coin et rien ne joignait les deux. Le KPI 10 ([les KPI](README.md#les-documents)) fait la jointure, ancrée sur la règle
164.2, et le KPI 8 énumère désormais les répartitions de runes au lieu de supposer un
plateau.

Mesuré sur les 13 decks : **53 cartes** ont une exigence de couleur qui mord réellement
(elles sont solvables mais pas certaines d'être payables), et **0 carte** est injouable
faute de couleur — aucun deck préconstruit ne joue hors de ses domaines, ce qui est le
contrôle de vraisemblance du modèle. Les cas les plus francs :

| Deck | Carte | Exigence | Tour | P(couleur) |
|---|---|---|---|---|
| Shen | Charm | 1 power Calm | T1 | 0,7727 |
| Fiora | Punch First | 2 power Body | T2 | 0,7273 |
| Fiora | Vengeance | 2 power Order | T3 | 0,9600 |

Effet sur le screw risk du deck Shen au T1 : `playableCopies` passe de 16 (compte) à 15,55
(espérance), et P(tour blanc) de 0,058443 à 0,066133 — le modèle daltonien sous-estimait le
risque de 13 %.

**Ce qui reste hors modèle** : les réductions de coût (« costs 1 less for each… ») et le
power universel de la règle 163.2.b, qu'aucune rune du corpus ne produit — les 18 runes
sont toutes des runes de base mono-domaine, donc le `colorless` du
`RiftboundDeckCompositionBuilder` est aujourd'hui du code mort. Un power universel
n'arriverait que par effet de carte, ce que ce calcul statique ne voit pas.

<a id="bi-domaines"></a>
## Les cartes bi-domaines ne disent pas comment leur power se répartit

La donnée source ne porte qu'**un seul compteur `power` et une liste de domaines** — aucune
ventilation par domaine. Pour une carte `[mind][body]` à power 1, c'est sans ambiguïté : un
symbole hybride payable par l'un ou l'autre. Pour power ≥ 2, ça devient ambigu : « 2 power
parmi {mind, body} » et « 1 mind ET 1 body » ne se distinguent pas dans les données.

Le modèle retient l'union des domaines — exact pour le coût hybride, **optimiste** pour les
**15 cartes** bi-domaines réclamant 2 power ou plus (14 à power 2, 1 à power 3) si leur coût
réel est un de chaque. Inventer une répartition serait exactement l'heuristique que
`PROJECT_GUIDELINES.md` interdit ; lever l'ambiguïté demande une source qui distingue les
symboles imprimés, pas un choix de modélisation.


<a id="kpi-15"></a>
## KPI 15 — les couleurs dominantes, demande contre offre

`.agent/ai.md` promet des « couleurs dominantes » dans le profil de deck depuis le début. Le
[KPI 4](#kpi-4) ne regardait que le rune deck — ce que le deck **fournit**. Celui-ci ajoute ce
que le main deck **demande**, et l'écart entre les deux est le nombre qui a de la valeur.

### « Dominante » a deux réponses, et elles divergent

| Lecture | Ce que c'est |
|---|---|
| `printedCopies` | Copies du main deck portant le domaine — ce qu'un joueur appelle les couleurs du deck |
| `powerDemanded` | Σ copies × power, **uniquement les cartes qui exigent du power** — ce que le rune deck doit assumer |

Une carte à 0 power n'exige **aucune** couleur même si elle en imprime une : `Sai Scout` est
une carte Body que le rune deck n'a jamais à soutenir. Sur `Shen`, les deux lectures classent
différemment — `calm` mène à l'impression (21 contre 19), `order` mène à la demande (8 contre
6). N'en garder qu'une répondrait faux à l'autre question, exactement comme la
[courbe de coûts](kpi-draw.md#kpi-14) garde son histogramme à côté de son espérance.

`colourlessCopies` compte les copies **ne portant aucun domaine**, et vaut donc normalement
**0** : toute carte incolore du jeu est un battlefield, un token ou un marqueur, et aucun des
trois n'est jamais pioché. Le champ est gardé plutôt que supprimé parce que zéro est la
réponse, et qu'un champ absent ne la dirait pas.

**Ce n'est pas « la carte n'exige aucun Power »**, et les confondre a rendu ce compteur faux
sur tout le corpus jusqu'au 2026-08-03 : 33 des 39 cartes du deck Lee Sin en sortaient, parce
qu'elles ne coûtent que de l'Energy — `Honeyfruit` est Calm, `World Atlas` est Mind. La barre
de couleurs de la vue les dessinait sous une teinte qu'elles n'ont pas. Cette lecture-là existe
déjà, correctement nommée, dans `zeroPowerCopies` du [KPI 17](#kpi-17) ; voir
[la vérification](verification.md#incolore).

### L'écart

`gap = supplyShare − demandShare`. Négatif = domaine sous-servi. C'est un **diagnostic, pas
une prescription** : le rune deck fait exactement 12 cartes (103.4.a), les parts ne peuvent
donc pas s'ajuster finement et un petit écart est normal.

| Deck | Demande | Offre | Écart |
|---|---|---|---|
| **Zed** | chaos 50 % / fury 50 % | 6/6 | **0,00** — parfaitement aligné |
| Annie, Jinx, Shen, Lux PG | — | — | ±0,04 à 0,07 |
| **Lux Infinite 1** | mind **79 %** | **7/5** | −0,20 |
| Lux Infinite Combo | mind 64 % | 6/6 | −0,14 |
| **Fiora, Jayce, Vi** | body ou fury **73 %** | 6/6 | **−0,23** |

Le cas instructif est la paire Lux. Les deux listes du même archétype exigent massivement
`mind`, et **la première corrige son rune deck (7/5) là où la seconde reste à 6/6**. Le KPI
retrouve donc une décision de construction réelle, prise par un joueur, sans qu'on la lui
souffle.

À l'autre bout, trois decks tournent à −0,23 : ils demandent près des trois quarts de leur
power dans une couleur et fournissent la moitié. C'est le signal le plus fort du corpus, et il
recoupe le [KPI 10](#kpi-10) — ce sont des decks où `colour` mord réellement.

**Limite connue, partagée avec [KPI 10](#kpi-10)** : une carte bi-domaine compte son power
sous **chacun** de ses domaines, la donnée source ne portant qu'un compteur unique. Voir
[les cartes bi-domaines](#bi-domaines).

<a id="kpi-15-contre-budget"></a>
### Ce KPI et le budget de Power ne répondent pas à la même question

Depuis le 2026-08-16, l'écran d'analyse porte un **budget de Power par domaine**
([étape 14.6](roadmap.md#etape-14-6)) qui publie lui aussi un nombre par domaine. Les deux ne se
recalculent pas l'un l'autre et **divergent volontairement** :

| | Question | Bi-domaines |
|---|---|---|
| ce KPI | quelle **part** du power va à quelle couleur, contre la part de runes | comptés sous **chacun** de leurs domaines (optimiste, ci-dessus) |
| le budget | **combien** chaque domaine demande et offre | mis à part, dans une ligne d'aveu |

Trois conséquences à ne pas confondre en lisant l'écran :

- **le budget ne remplace pas ce KPI** : une part et un total ne se substituent pas, et l'écart
  `supplyShare − demandShare` reste ce que ce KPI seul sait dire ;
- **la somme des `powerDemanded` de ce KPI dépasse le total du [KPI 17](#kpi-17)** dès qu'un deck
  porte une carte bi-domaine à power non nul, précisément parce qu'il la compte deux fois. Le
  budget, lui, retombe **exactement** sur le KPI 17 (vérifié sur les 35 decks du corpus) ;
- **le budget ajoute deux sources que ce KPI ne voit pas** : les coûts que le **texte** demande
  (157 cartes) et les capacités `[Add]` qui **produisent** du power (les 6 Seals). Ce KPI ne
  connaît que le coût imprimé et le rune deck.

<a id="kpi-16"></a>
## KPI 16 — la vitesse, lue sur la queue de la courbe

`.agent/ai.md` promet une « vitesse (0.0→1.0) » dans le profil de deck depuis le début, à côté
de la courbe de mana ([KPI 14](kpi-draw.md#kpi-14)) et des couleurs dominantes ([KPI 15](#kpi-15))
qui existent maintenant. C'est cet axe — et volontairement **pas** un score de 0 à 1 : aucune
règle ne fournit d'échelle sur laquelle 0,7 voudrait dire quelque chose, et en inventer une
serait l'heuristique que `PROJECT_GUIDELINES.md` interdit. L'unité que les règles fournissent
est le tour, donc la réponse est un tour.

### La première version était fausse, et c'est la mesure qui l'a dit

La forme essayée d'abord comparait les runes dépensables cumulées au tour T au coût total
tiré à ce moment-là. Elle classait le corpus proprement — et ne valait rien : la demande vaut
`moyenne × cardsSeen(T)` et le budget ne dépend pas du deck, donc **toute la réponse se
reproduisait depuis `costCurve.mean` sans avoir le deck sous la main**. Vérifié en rejouant le
classement à partir des seules 16 moyennes : identique, ligne pour ligne.

Un deck n'est pas lent parce que sa carte moyenne est chère. Il est lent parce que ses cartes
**chères** restent mortes en main pendant que les petites sont jouées depuis longtemps. Le KPI
lit donc la **queue** de la distribution, pas son centre.

### Les deux lectures

| Champ | Ce que c'est |
|---|---|
| `reachableCost` | Le plus haut coût imprimé que le tour T peut payer |
| `strandedCopies` | Espérance de cartes en main coûtant **strictement plus** que ça |
| `curveClearedTurn` | Premier tour où plus aucune carte n'est individuellement hors de portée |
| `beyondRuneDeck` | Copies coûtant plus que le rune deck entier — voir plus bas |

Ancrage : une rune channelée reste en jeu et se réengage chaque tour, donc le tour T offre
toutes les runes channelées jusque-là (2 par tour, 315.3.b, +1 au T1 en second, 487.7,
plafonné aux 12 de 103.4.a). Une carte demande `max(energy, power)` runes
(`getConvertedCost()`, voir [le coût en runes](#cout-en-runes)), donc une carte de coût `c`
est payable exactement quand `c ≤ runesInPlay`. `strandedCopies`
est l'espérance linéaire du [KPI 14](kpi-draw.md#kpi-14), sommée sur la seule queue haute.

### Ce que ça donne sur le corpus

<!-- remeasure: runeEconomy | deck=0 | costCurve:mean=1 | maxCost=2 | curveClearedTurn=3 | byTurn.1.strandedCopies=4 | byTurn.3.strandedCopies=5 -->
| Deck | Coût moyen | Coût max | `clear` | Échouées T1 | T3 |
|---|---|---|---|---|---|
| Shen Champion Deck | 2,79 | 5 | **T3** | 2,44 | 0,00 |
| **Garen Proving Grounds** | **3,92** | 6 | **T3** | 4,23 | 0,00 |
| Vex Champion Deck | 2,90 | 7 | T4 | 2,82 | 0,18 |
| **Lux Infinite Combo** | **2,90** | 9 | **T5** | 1,92 | 0,18 |
| Yi Proving Grounds | 3,97 | 9 | T5 | 2,82 | 1,08 |
| Jayce Aurora Blue 1 | 4,10 | 12 | T6 | 2,56 | 1,44 |

**Vex et Lux Infinite Combo ont exactement le même coût moyen (2,90) et déverrouillent à
un tour d'écart.** Symétriquement, Garen est un point plus cher en moyenne que Lux Infinite
Combo et déverrouille **deux tours plus tôt** : cher partout, mais sans sommet. C'est
précisément l'information que la moyenne détruit.

Aucun deck du corpus n'échoue à déverrouiller dans la fenêtre. Le plus tardif est Jayce
Aurora Blue 1 au T6, avec son `Elder Dragon` à 12 runes — le plafond exact du rune deck
(103.4.a).

<a id="hors-portee"></a>
### `beyondRuneDeck` — un garde-fou, pas un constat

Le rune deck fait exactement 12 cartes (103.4.a) et rien n'en channèle une treizième. Une
carte exigeant plus de 12 runes ne serait donc pas lente : elle serait **impayable en runes
à n'importe quel tour de n'importe quelle partie**, et seule une réduction de coût ou une
ressource ajoutée pourrait la lancer.

**Le champ vaut 0 sur tout le corpus**, la carte la plus lourde exigeant exactement 12
(`Elder Dragon`, 12 Energy et 4 Power : douze runes épuisées, dont quatre ensuite recyclées).
Il reste comme garde sur ce plafond — et non comme découverte : une lecture antérieure en
`E + P` le faisait déclencher sur trois cartes réelles, ce qui est exactement ce qui a permis
d'attraper l'erreur de modèle.

### Ce que le KPI ne dit pas

Il n'affirme jamais qu'une carte est **jouée** : choisir quoi lancer sous un budget est une
décision, et cette couche n'en prend aucune. « Échouée » veut dire « impayable seule ce
tour-ci », pas « n'aurait de toute façon pas été jouée ». Les domaines sont ignorés aussi —
une carte peut être à portée ici et rester injouable faute de couleur, ce qui est la question
du [KPI 10](#kpi-10), et le [KPI 8](#kpi-8) répond si la main est bloquée tout court.

<a id="kpi-17"></a>
## KPI 17 — power contre energy, l'équilibrage

Le [KPI 16](#kpi-16) dit *combien* le deck coûte. Celui-ci dit **dans laquelle des deux
monnaies** il demande à être payé — et les deux ne sont pas interchangeables :

| | Ce que ça consomme | Ce qu'il en reste |
|---|---|---|
| **Energy** (164.2.a) | épuise une rune | elle se réengage au tour suivant — c'est un **loyer** |
| **Power** (164.2.b) | **recycle** la rune sous le rune deck (417.1.b) | le plateau rétrécit d'autant — c'est du **capital** |

Toutes les autres charges utiles lisent les deux comme un seul nombre, via
`getConvertedCost()`. C'est le seul endroit où la distinction *est* la réponse.

### Le taux : les deux côtés sont fixés par les règles

Chaque tour un joueur pioche 1 carte (414.2.a) et channèle 2 runes (315.3.b). Le plateau
absorbe donc `runesPerTurn` runes recyclées par tour, indéfiniment, et la carte piochée en
réclame en moyenne `powerDemanded / mainDeckSize`. `attritionPressure` est le rapport des
deux :

- **au-dessus de 1** — jouer tout ce qu'on pioche recycle plus vite que ça ne revient. Le
  plateau rétrécit, et les grosses cartes deviennent *plus* dures à sortir à mesure qu'on
  en joue ;
- **près de 0** — le deck ne recycle jamais. Les runes s'accumulent et restent, et une fois
  passé le `curveClearedTurn` du [KPI 16](#kpi-16) il n'y a plus rien sur quoi les dépenser.

### La queue : `recoveryTurns`

Ce n'est pas une moyenne. Après avoir payé le power le plus lourd du deck, c'est le nombre
de tours de channel nécessaires pour remettre ces runes sur le plateau —
`ceil(heaviestRecycle / runesPerTurn)`. Un deck peut avoir une pression confortable et caler
quand même sur une carte qui vide un tiers de son plateau d'un coup. C'est pourquoi la queue
est rapportée à côté du taux.

### Ce que ça donne sur le corpus

<!-- remeasure: powerBalance | deck=0 | energyDemanded=1 | powerDemanded=2 | powerShare%=3 | heaviestRecycle=4 | recoveryTurns=5 | runeDeckTurnover=6 | attritionPressure=7 | runeEconomy:curveClearedTurn=8 -->
| Deck | E | P | part P | `max` | `rec` | rotation | pression | `clear` |
|---|---|---|---|---|---|---|---|---|
| **Orn Power Nexus 9 Seals** | 124 | 45 | **27 %** | **4** | **2** | **3,75** | **0,577** | T5 |
| **Jayce Aurora Blue 1** | 160 | 33 | **17 %** | **4** | **2** | **2,75** | **0,423** | **T6** |
| Lux Infinite 1 | 139 | 28 | 17 % | 4 | 2 | 2,33 | 0,359 | T5 |
| Fiora Champion Deck | 115 | 24 | 17 % | 2 | 1 | 2,00 | 0,308 | T4 |
| Viktor Champion Deck | 109 | 12 | 10 % | **3** | **2** | 1,00 | 0,154 | T3 |
| Lux Infinite Combo | 113 | 11 | 9 % | **3** | **2** | 0,92 | 0,141 | T5 |
| **Zed Champion Deck** | 128 | 7 | **5 %** | 1 | 1 | 0,58 | **0,090** | **T3** |
| **Lee Sin Champion Deck** | 135 | 6 | **4 %** | 1 | 1 | **0,50** | **0,077** | T5 |

Les deux extrémités de l'axe sont exactement celles qu'on attend :

- **Orn** est le cas extrême, et il a été trouvé par la [ligne de base](corpus-baseline.md) et
  non par lecture : il est premier du corpus sur **six** des sept champs de ce KPI à la fois
  (`powerDemanded`, `powerShare`, `heaviestRecycle`, `recoveryTurns`, `runeDeckTurnover`,
  `attritionPressure`) et **dernier** sur `zeroPowerCopies` — 8 cartes sans exigence de power
  là où la médiane du corpus est à 26. Un deck qui demande du power sur les trois quarts de sa
  liste, et le paie sur tous les axes en même temps.
- **Jayce** est le cas « gros dragons » : 17 % du coût imprimé en power, un `Elder Dragon` à
  4 power qui coûte **2 tours de channel** à récupérer, une rotation de 2,75 (jouer tout le
  deck recyclerait presque trois fois le rune deck entier) — et c'est aussi le deck qui
  déverrouille sa courbe le plus tard, au T6. Les deux lectures pointent le même deck par
  deux chemins indépendants.
- **Zed et Garen** sont le cas inverse : 5 % de power, rien qui coûte plus d'1 rune, courbe
  déverrouillée dès le **T3**. Ils channèlent leurs 12 runes et n'ont plus rien à en faire à
  partir du T3 — les runes dorment.

**Aucun deck du corpus n'a une pression supérieure à 1** (le maximum est 0,577, Orn). Au niveau
du *taux*, le recyclage ne dépasse donc jamais le channel : c'est la **queue** qui mord, pas
la moyenne. Le contraste Fiora / Viktor le montre bien — Fiora a deux fois la pression de
Viktor (0,308 contre 0,154) mais rien au-dessus de 2 power, là où Viktor concentre tout sur
une seule carte à 3. Même flux de runes, deux problèmes différents.

### Distinct du KPI 15

Le [KPI 15](#kpi-15) répartit le **même** total de power par couleur et le confronte au rune
split : il répond « *quelles* runes ». Celui-ci le confronte au rythme auquel les runes
reviennent : il répond « *à quelle vitesse* je les perds ». Partager une entrée n'en fait pas
une seule question.

`byPower` est un histogramme du power imprimé, sur le principe de la courbe de coûts : les
valeurs imprimées, jamais un regroupement que les règles ne portent pas.

<a id="cout-en-runes"></a>
## Le coût en runes est `max(E, P)`, pas `E + P`

C'est le point qui a été **compris de travers pendant tout le développement de cette couche**,
et qui a faussé cinq KPI à la fois. Il vaut donc d'être écrit en entier.

Une rune de base porte deux capacités (164.2) :

| Capacité | Coût de la capacité | Effet |
|---|---|---|
| 164.2.a | `[E]` — **épuiser** | Add 1 Energy (sans domaine) |
| 164.2.b | **Recycler cette rune** | Add 1 Power du domaine de la rune (164.2.b.1) |

**Les deux ne s'excluent pas sur un même paiement.** Le coût de 164.2.b est « recycler », pas
« épuiser » : il n'y a aucun symbole `[E]` devant. Or la règle 415.1.b n'interdit que
d'épuiser deux fois — elle ne dit rien sur le fait de recycler quelque chose de déjà épuisé.
Une rune déjà épuisée pour de l'Energy peut donc encore être recyclée pour du Power.

Concrètement, pour lancer `Elder Dragon` à 12 Energy + 4 Power :

1. épuiser **12** runes → 12 Energy ;
2. recycler **4 de ces mêmes 12** → 4 Power de leur domaine ;
3. il reste **8 runes épuisées** sur le plateau, les 4 recyclées étant parties sous le rune
   deck (417.1.b).

Total : **12 runes**, pas 16.

### La conséquence n'est pas qu'arithmétique

Le Power ne se paie pas dans la même monnaie que l'Energy. Il **n'augmente pas** ce qu'un tour
doit fournir ; il coûte des runes **définitivement**, remboursées seulement en rechannelant.
C'est de l'attrition de plateau, pas du budget de tour. Sommer les deux, ce que faisait
`getConvertedCost()`, comptait cette attrition comme un second tour d'Energy.

Mesuré sur le corpus, le sommet passe d'un fantôme à 16 à un réel à **12** — et 12 est
exactement la taille du rune deck, donc plus aucune carte n'est structurellement impayable.
Ce qui en dépendait :

| KPI | Ce qui changeait |
|---|---|
| 14 — courbe de coûts | Toute la courbe et la moyenne de chaque deck |
| 16 — vitesse | `maxCost`, `curveClearedTurn`, `strandedCopies`, `beyondRuneDeck` |
| 10 — jouabilité | `affordable` : Firestorm au T1 et non au T2, Tibbers au T3 et non au T4 |
| 8 — screw risk | `playableCopies` et la probabilité de main bloquée |
| 11 — main gardable | `keepable` |

`energy` et `power` restent séparés dans la charge utile du [KPI 10](#kpi-10) précisément
parce qu'ils ne sont pas la même monnaie : un nombre unique le cacherait.
