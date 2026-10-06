# Les KPI de plateau — `RiftboundBoardKpi`

> Famille de KPI de l'analyse de deck Riftbound. Voir
> [`README.md`](README.md) pour le modèle de jeu et les paramètres,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.

Les KPI qui lisent le **plateau** plutôt que la main. Toutes les autres familles
répondent à une question de ressources — ce qui est pioché, ce qui est payable, à quelle
vitesse. Aucune ne touchait ce avec quoi la partie se gagne.

Or les points viennent de **conquérir ou tenir des battlefields** (468–471), le Victory Score
est de 8 (485.3), et le contrôle d'un battlefield se règle sur la somme des **Might**
(465.2.a–b). Deux angles morts en découlaient :

| Angle mort | Ce que c'était |
|---|---|
| `CardRiftbound::$might` | Imprimé sur **630 cartes** du corpus, lu par **aucun** KPI — exactement la position de `getConvertedCost()` avant la courbe de coûts |
| La section `battlefield` | La **dernière section** d'une deck list que rien ne lisait, le sideboard ayant cessé de l'être une migration plus tôt |

Le [KPI 21](#kpi-21) a été ajouté ici plus tard, et pour une raison différente : il échantillonne
la **même** population que le KPI 18 — les unités du deck — et existe pour corriger l'angle mort
que le KPI 18 se donne à lui-même, en déclarant le Might « la statistique sur laquelle le combat
se résout » tout en n'en lisant que la valeur imprimée.

| # | Méthode | Ce qu'elle répond |
|---|---|---|
| 18 | `boardPressure` | **Quel corps le deck peut poser**, et ce qu'il coûte en runes |
| 19 | `battlefieldSelection` | **Avec quel battlefield on va jouer**, à quelle probabilité, et combien de surfaces le deck peut mettre en jeu |
| 21 | `combatModifiers` | **Le Might imprimé n'est pas celui qui se bat** — de combien le 18 se trompe |
| 23 | `removalDensity` | **Ce que le deck retire du plateau d'en face** |
| 24 | `tokenPressure` | **Les corps qui ne sont jamais piochés** — ce que le 18 ne voit pas |
| 26 | `pointScoring` | **Les points marqués sans conquérir ni tenir** — l'autre route vers la victoire |

<a id="kpi-18"></a>
## KPI 18 — la pression au sol

Trois lectures, et seules les deux premières discriminent :

- **`reachableMight`** — le plus haut Might parmi les unités que le tour T peut payer. Un
  seuil sur la distribution jointe (coût, Might), donc il porte sur la **queue** ;
- **`bestRatio`** — le meilleur Might par rune disponible ce tour-là. De l'efficacité, pas de
  la taille : une unité à 3 Might pour 2 runes bat une à 5 pour 5 quand le tour est court ;
- **`expectedMightInHand`** — descriptif. C'est `meanMight × cardsSeen` et ça ne dit donc rien
  que la moyenne ne dise déjà. Gardé à côté des seuils comme la courbe de coûts garde son
  histogramme, et **étiqueté comme tel** pour qu'on ne le prenne pas pour un discriminant.

Cette précaution n'est pas rhétorique : la première version du [KPI 16](kpi-resources.md#kpi-16)
s'est effondrée exactement sur cette erreur et a dû être refaite.

Une unité est identifiée par le fait d'**imprimer un Might**, pas par une classification : le
Might est la statistique sur laquelle le combat se résout, donc une carte qui en porte un peut
se tenir sur un battlefield quel que soit son type.

`guaranteedMight` est celui du Chosen Champion, rapporté à part parce que cette copie n'est
pas tirée au sort — elle est en Champion Zone et jouable de là (108.3.d, 419.1.a), le même
coup gratuit que comptent déjà les [KPI 6](kpi-combo.md#kpi-6) et [8](kpi-resources.md#kpi-8).

### Ce que ça donne sur le corpus

<!-- remeasure: boardPressure | deck=0 | unitCopies=1 | totalMight=2 | meanMight=3 | mightPerRune=4 | byTurn.1.reachableMight=5 | byTurn.2.reachableMight=6 | byTurn.3.reachableMight=7 -->
| Deck | Unités | Might | moy | M/rune | portée T1 | T2 | T3 |
|---|---|---|---|---|---|---|---|
| Viktor Champion Deck | 19 | 63 | 3,32 | **1,03** | 2 | 6 | 6 |
| Zed Champion Deck | 30 | 103 | 3,43 | 0,99 | 2 | 4 | 5 |
| Shen Champion Deck | 27 | 84 | 3,11 | 0,97 | 2 | 6 | 6 |
| Lux Infinite Combo | 15 | 38 | 2,53 | **0,78** | 1 | 3 | 5 |
| **Jayce Aurora Blue 1** | **5** | 42 | **8,40** | 0,82 | **0** | **0** | **0** |

**Jayce ne peut poser aucun corps avant le tour 4.** Cinq unités seulement, à 8,40 de Might
moyen : le deck ne dispute pas les battlefields, il les concède. C'est un défaut sévère et
mesurable — pendant ce temps l'adversaire tient et marque à chaque tour (469.2) —, et **trois
KPI indépendants convergent dessus** : c'est aussi le deck qui déverrouille sa courbe le plus
tard ([KPI 16](kpi-resources.md#kpi-16), T6) et celui dont la pression d'attrition est la plus
forte ([KPI 17](kpi-resources.md#kpi-17), 0,423). Trois chemins, un même diagnostic.

À l'autre bout, Viktor sort le meilleur Might par rune du corpus (1,03) et atteint 6 de
portée dès le T2.

**Un résultat de fond** : `bestRatio` plafonne à **1,50** sur tout le corpus, la plupart des
decks tenant à 1,00. Le Might est donc tarifé autour d'**une rune par point**, et aucun deck
n'échappe à ce prix. Que la métrique retrouve une constante de design sans qu'on la lui
souffle est le meilleur signe qu'elle mesure quelque chose de réel.

### Ce que le KPI ne dit pas

Le combat somme le Might de **toutes** les unités présentes (465.2.a) : un vrai plateau est un
sous-ensemble choisi sous contrainte de budget, c'est-à-dire une décision, que cette couche ne
prend jamais. Tous les nombres ici portent sur des cartes seules. Il ne dit rien non plus de
savoir si un battlefield vaut la peine d'être disputé — c'est de l'état de jeu, pas de la
composition.

<a id="kpi-19"></a>
## KPI 19 — le battlefield est une loterie à un tiers

La règle 485.5 en fait un vrai tirage : **un joueur apporte trois battlefields et un seul est
sélectionné au hasard** au setup, les deux autres étant retirés pour la partie (485.4.a). Deux
se retrouvent dans la Battlefield Zone en Duel (485.4), un de chaque joueur.

L'ability d'un battlefield n'est donc pas une propriété du deck, c'est une propriété **à un
tiers**. Or plusieurs du corpus sont des moteurs récurrents :

| Battlefield | Ability |
|---|---|
| `Grove of the God-Willow` | « When you hold here, draw 1 » |
| `The Papertree` | « When you hold here, each player channels 1 rune exhausted » |
| `Aspirant's Climb` | « Increase the points needed to win the game by 1 » |
| `The Grand Plaza` | « When you hold here, if you have 7+ units here, you win the game » |

Lire l'une d'elles comme toujours présente surestimerait le deck **d'un facteur trois**. Ce
KPI est ce qui rend le poids explicite au lieu de le supposer.

Il rapporte les poids et rien d'autre : ce qu'un battlefield *fait* vit dans son texte, et
savoir s'il est tenu est de l'état de jeu, pas de la composition. C'est la même ligne que
trace `extraDrawsByTurn`.

La sélection est uniforme sur les **trois cartes physiques**, pas sur les noms distincts : un
deck jouant 2 exemplaires d'un battlefield et 1 d'un autre est à 2/3 contre 1/3. `certain`
passe à vrai quand la section ne tient qu'un seul nom — le deck a supprimé la variance
lui-même, et son ability peut être raisonnée comme acquise.

**Sur le corpus, les 18 listes apportent 3 battlefields distincts.** Aucun n'a fait ce choix :
tous subissent la loterie complète.

### Le main deck peut ajouter un battlefield, et `inPlay` ne le disait pas

`inPlay` valait le paramètre `battlefieldsInPlay` — 2 en Duel (485.4) — comme si le nombre de
surfaces était fixé au setup. Il ne l'est pas : **`Baron Nashor` ajoute le token battlefield
`Baron Pit` au plateau** en étant joué, s'il n'y est pas déjà. Or les points se marquent **un
par battlefield tenu et par tour** (469.2) : une surface de plus est un point de plus par tour,
sur une table que le setup n'a jamais distribuée. Aucun KPI ne le voyait.

Six cartes du corpus touchent aux battlefields eux-mêmes, et la ligne entre les deux formes
compte :

| Forme | Cartes | Effet sur le compte | Champ |
|---|---|---|---|
| **Ajout** | `Baron Nashor` (×3 impressions) | +1 surface — `create_token` de type `battlefield` vers `board` | `tokenBattlefields`, `maxInPlay` |
| **Remplacement** | `Green Father` (×3 impressions) | aucun — le battlefield qu'on vient de scorer devient un token `Brush` | `replacementBattlefields`, `certain` |

Les copies sont de la **redondance, pas des surfaces** : le token est ajouté « if it's not
there already », donc `maxInPlay` monte de 1 quel que soit le nombre de copies. Une carte qui
en ajouterait un inconditionnellement demanderait de relire ce calcul.

Le remplacement ne bouge aucun compte et c'est précisément pourquoi il lui faut son propre
champ : un deck qui n'apporte qu'un seul nom de battlefield n'est plus pour autant en train de
jouer une ability **connue**, puisqu'il peut l'échanger en cours de partie. `certain` répond
désormais de ça — sinon il promettait quelque chose que le deck peut défaire.

### Ce que ça donne sur le corpus

Le correctif a d'abord été écrit **sans** deck pour le déclencher — les 16 decks d'alors
sortaient à zéro partout, et le chemin n'était vérifié que sur fixture. Un 17ᵉ deck construit
autour de la carte (`Baron Do Mf Things`, 2 `Baron Nashor`) a été importé juste après, et c'est
lui qui le mesure :

<!-- remeasure: battlefieldSelection | deck=0 | maxInPlay=1 | tokenBattlefields=2 | replacementBattlefields=3 -->
| Deck | `maxInPlay` | `tokenBattlefields` | `replacementBattlefields` | `guaranteedMaker` |
|---|---|---|---|---|
| `Baron Do Mf Things` | **3** | 2 | 0 | `false` |
| `Best Of Ivern Rqutrecht` | 2 | 0 | **1** | **`true`** |

Le Baron ajoute une surface que le setup n'a pas distribuée ; ses deux copies sont de la
redondance, pas une 4ᵉ surface. Ivern n'en ajoute aucune mais peut échanger celle qu'il vient
de scorer, et il le peut **à chaque partie** — d'où `guaranteedMaker`.

Les 17 autres listes restent à `maxInPlay: 2` sans faiseur d'aucune sorte.

### Le faiseur se cherche dans toutes les sections, pas dans la pioche

`Green Father` est un **Champion Legend** : il ne quitte jamais sa zone (174.2), n'est jamais
pioché, et agit toute la partie. La première version de ce KPI ne balayait que le main deck et
répondait donc **0** sur un deck construit autour de lui — la même erreur de population que
`tokenPressure` avec le Baron Pit, un étage plus haut, et trouvée de la même façon : en
important le deck qui l'exerce.

`guaranteedMaker` distingue les deux situations, parce que « une copie sur quarante » et
« toujours sur la table » ne sont pas la même affirmation.

<a id="kpi-21"></a>
## KPI 21 — le Might imprimé n'est pas le Might qui se bat

Le [KPI 18](#kpi-18) somme `card_riftbound.might` et affirme que le combat se résout dessus.
C'est la lecture **neutre**, et deux mots-clés la rendent fausse dans les deux sens :

| Mot-clé | Règle | Effet |
|---|---|---|
| `Assault X` | 807.1.c | « While I am an attacker, I have +X [M] » |
| `Shield X` | 814.1.c | « While I am a defender, I have +X [M] » |

Le même deck a donc **trois totaux** selon le rôle, et le KPI 18 n'en rapporte qu'un.
`attackMight` et `defenceMight` sont les deux autres ; `attackUplift` et `defenceUplift` sont
l'écart en part du total imprimé — un deck à 0,00 sur les deux est un deck que le KPI 18
décrivait déjà exactement.

Les deux ne s'additionnent jamais : on attaque **ou** on défend, jamais les deux dans le même
combat. Les rapporter séparément est ce qui empêche de croire à un total qui n'existe pas.

Un `X` omis vaut **1** (807.1.b.3, 814.1.b.3) — l'artefact stocke l'omission en `null`, et
`RiftboundCardProfile::keywordValue()` est le seul endroit qui la traduit.

### Les franchissements de Mighty sont la vraie raison d'être du KPI

Une unité **est** Mighty à 5 de Might ou plus (708) et **le devient** au moment où elle passe
la ligne par en dessous (709). Ce n'est pas une étiquette : des cartes du corpus se
déclenchent sur le franchissement — le Legend de Fiora channel une rune dessus. Donc une unité
imprimée à 4 avec Assault 1 **est une unité Mighty les tours où elle attaque**, et aucune
valeur imprimée ne le dit.

`becomesMightyAttacking` compte exactement ces copies : sous le seuil à l'impression, au-dessus
une fois le mot-clé appliqué. Une unité déjà Mighty en est exclue, parce que 709 l'exclut.

### Les mots-clés qui ne touchent pas au Might

Comptés dans `byKeyword`, **jamais** repliés dedans : Tank (815.1.b) et Backline (826.3)
réordonnent l'assignation des dégâts, Deflect (809.1.c) taxe l'adversaire qui cible. Ils
changent qui meurt, pas combien de Might est sur la table — les sommer dans un chiffre de
Might inventerait une monnaie.

`Ganking` (810) est délibérément absent : il modifie le **déplacement**, pas la résolution du
combat. `Mighty` aussi, mais pour l'autre raison — ce n'est pas un mot-clé, c'est une
description de toute unité à 5+ (707), donc il est **dérivé** du Might et non cherché dans un
dictionnaire.

### Ce que ça donne sur le corpus

Copies portant chaque mot-clé, tous decks confondus : `assault` 23, `shield` 20, `tank` 19,
`deflect` 6, `backline` 2. Et `astCoverage` sort à **156/156** — aucune unité du corpus n'est
sans AST, donc rien n'est sous-compté ici.

<!-- remeasure: combatModifiers | deck=0 | printedMight=1 | attackMight=2 | defenceMight=3 | attackUplift=4 | defenceUplift=5 -->
| Deck | Imprimé | Attaque | Défense | `attackUplift` | `defenceUplift` | Deviennent Mighty |
|---|---|---|---|---|---|---|
| **Vi Champion Deck** | 86 | **104** | 86 | **0,209** | 0,000 | **3** en attaque |
| **Vex Champion Deck** | 79 | 79 | **87** | 0,000 | **0,101** | 0 |
| **Orn Power Nexus 9 Seals** | 40 | 40 | **46** | 0,000 | **0,150** | **3** en défense |
| **Best Of Ivern Rqutrecht** | 75 | 78 | 84 | 0,040 | **0,120** | 0 |
| Garen Proving Grounds | 101 | 110 | 105 | 0,089 | 0,040 | 0 |
| Yi Proving Grounds | 97 | 97 | 103 | 0,000 | 0,062 | 0 |
| Fiora Champion Deck | 59 | 63 | 59 | 0,068 | 0,000 | 2 en attaque |
| Jinx Champion Deck Origin | 91 | 97 | 91 | 0,066 | 0,000 | 0 |
| Lux Proving Grounds | 79 | 82 | 79 | 0,038 | 0,000 | 0 |
| Viktor Champion Deck | 63 | 63 | 65 | 0,000 | 0,032 | 0 |
| Lee Sin Champion Deck | 104 | 104 | 107 | 0,000 | 0,029 | 0 |
| Shen Champion Deck | 84 | 84 | 86 | 0,000 | 0,024 | 1 en défense |
| Annie Proving Grounds, Baron Do Mf Things, Endless Jinx, Jayce Aurora Blue 1, Lux Infinite 1, Lux Infinite Combo, Rumble Champion Deck, Zed Champion Deck | — | = imprimé | = imprimé | 0,000 | 0,000 | 0 |

**Vi est le cas qui rend le KPI 18 faux d'un cinquième** : 86 de Might imprimé, 104 en attaque,
et 3 copies qui deviennent Mighty en attaquant. Vex est le symétrique côté défense (+0,101),
et Orn le dépasse depuis (+0,150, dont 3 copies qui deviennent Mighty en défendant).

**Les decks choisissent un côté, mais moins nettement qu'on l'a d'abord écrit.** Sur 20
listes, deux ont les deux uplifts non nuls — Garen et `Best Of Ivern Rqutrecht` —, huit sont
à 0 sur les deux, et les dix autres sont engagées d'un seul côté. Que le corpus se sépare
sans qu'on le lui demande reste le signe que la métrique mesure une intention de
construction, mais « une seule liste sur seize a les deux » était une affirmation de corpus,
pas une propriété du KPI, et quatre listes de plus l'ont défaite.

> **Ce tableau était faux, et c'est [la remesure](verification.md#remesure) qui l'a dit
> (2026-08-04).** Il datait des 16 premières listes, et `Lux Proving Grounds` y figurait dans
> la ligne « tout à zéro » alors qu'il sort à `attackUplift` 0,038 — une valeur que rien ne
> contredisait, puisque aucun test ne lit le corpus réel. Les quatre listes importées depuis
> n'y avaient jamais été ajoutées. Le premier écart est une erreur, le second un retard : la
> commande voit le premier et ne voit pas le second, ce que
> [la roadmap](roadmap.md#etape-0) note comme la limite connue de ce garde.

<a id="kpi-21-equipment"></a>
### `equipment` — le Might Bonus, la quatrième famille et la seule **imprimée** (2026-08-17)

Tout ce qui précède lit du **texte** : deux mots-clés, des octrois, des nœuds de l'artefact. Cette
facette-ci lit un nombre sur le carton, comme le [KPI 18](#kpi-18) lit `might`. La règle **137** le
met « *in their lower right corner, expressed as an operator plus an integer* » (137.1) et dit ce
qu'il fait : il « *modulates the Might of the card to which the card that has the Might Bonus is
Attached* » (137.3). La **150.2** le rattache aux Equipment — « *Equipment have effect text and a
Might bonus.* »

Elle n'existait pas avant la task-20 parce que **la donnée n'existait pas** : `mightBonus` n'était
lu nulle part dans la source, donc les 40 Equipment du corpus étaient invisibles à ce KPI. Le
défaut a été tarifé par la [seconde confrontation dérivation contre
guide](limits.md#derivation-contre-guide-azir-equipment).

| Champ | Ce qu'il compte |
|---|---|
| `copies` | les exemplaires d'Equipment au main deck |
| `cards` | les lignes distinctes |
| `bonusTotal` | la somme des bonus, exemplaire par exemplaire |
| `byBonus` | la distribution, clefée par la valeur du bonus |

**Elle ne s'additionne JAMAIS au Might imprimé du KPI 18, et c'est tout le point.** La **434.1.d**
module le **Top-Most Card** : un bonus se *porte*, il ne se *pose* pas — il lui faut un corps.
`Azir Emperor Of The Sands Germany Rocklho` est le cas extrême du corpus et il rend la règle
visible : `unitCopies` **1** pour **16 exemplaires** d'Equipment totalisant **+19**. Sommer les
deux aurait annoncé un Might que ce deck ne peut atteindre qu'en fabriquant des tokens — ce que le
[KPI 24](#kpi-24) compte ailleurs et à sa façon. **Le KPI compte, il n'estime pas**, même doctrine
que [`grantingCopies`](#grantingcopies) juste en dessous.

**`+0` est une valeur, jamais une absence** : la 137.2 écrit que le bonus « *can be +0* », et six
cartes du corpus l'impriment. `Eye of the Herald` compte donc trois exemplaires dans `copies` et
rien dans `bonusTotal`, avec sa ligne sous la clef `0` de `byBonus`. Une facette qui aurait replié
zéro sur « pas d'Equipment » aurait perdu trois cartes de ce deck sans qu'aucun total ne bouge.

**Ce qu'elle ne dit pas** : rien de la **condition** d'attachement. La 136.2.b et la 718.2 rendent
inactif ce qui n'est pas attaché, et le moteur de partie ne sait pas encore attacher — donc ce
sont des exemplaires *dans une liste*, pas des bonus *sur un plateau*. C'est la même ligne que
`payable` au KPI 20 et que `maxUses` : un plafond de liste, nommé comme tel.

<!-- remeasure: combatModifiers | deck=0 | equipment.copies=1 | equipment.cards=2 | equipment.bonusTotal=3 -->
| Deck | `copies` | `cards` | `bonusTotal` |
|---|---|---|---|
| **Azir Emperor Of The Sands Germany Rocklho** | **16** | **6** | **19** |
| **Ornn Poro Attack Force** | **12** | **8** | **21** |
| Fiora Champion Deck | 10 | 4 | 19 |
| Orn Power Nexus 9 Seals | 7 | 3 | 10 |
| Zed Look At The Moves | 4 | 2 | 12 |
| Rumble Mecha Zero Battering Ram | 3 | 1 | 6 |
| Endless Riches Jinx | 3 | 2 | 4 |
| Vi Champion Deck | 3 | 2 | 3 |
| Baron Do Mf Things | 2 | 1 | 4 |
| Endless Jinx | 2 | 1 | 4 |
| Kennen Miracle Yt | 2 | 1 | 4 |
| Zed Lex 1 | 2 | 1 | 4 |
| Shen Champion Deck | 2 | 1 | 2 |
| Vex Champion Deck | 2 | 1 | 2 |
| Rumble Champion Deck | 1 | 1 | 2 |

Les **21 autres listes n'ont aucun Equipment au main deck** et sortent à zéro sur les trois
champs — la médiane du corpus est donc 0 partout, et Q3 vaut 2 exemplaires pour 4 de bonus. La
queue est courte et le haut est net.

**Les deux colonnes ne classent pas pareil, et c'est pourquoi elles sont publiées côte à côte
plutôt que résumées** : Azir est **premier en exemplaires** (16, rang 36/36) et **second en
bonus**, `Ornn Poro Attack Force` le dépassant à 21 avec 12 exemplaires sur 8 cartes. Les deux
decks jouent la même famille de cartes de deux façons opposées — beaucoup de petits bonus contre
moins de gros —, et un chiffre unique aurait effacé la différence. `Fiora Champion Deck` le dit
encore autrement : **19 de bonus sur 4 cartes seulement**, exactement le total d'Azir pour six
exemplaires de moins.

<a id="grantingcopies"></a>
### `grantingCopies` — les copies qui **accordent** au lieu de porter

Tout le reste de ce KPI lit des caractéristiques **imprimées**. Ça a laissé un trou, et il a
fallu qu'un deck tombe dedans pour qu'on le chiffre : le Kennen Draft du corpus sort à
`assaultCopies: 0`, `mightyCopies: 0`, `byKeyword: []` — et son plan de combat entier consiste
à distribuer `[Assault 2]`, par son Legend à chaque tour et par ses Gust Monk. Les trois
chiffres sont vrais de ses caractéristiques imprimées et faux du deck.

La mesure, prise le 2026-08-05 sur les 1 180 cartes du corpus : **89 accordent un mot-clé**.

| Mot-clé | Imprimé sur | Accordé par | dont à une **autre** cible |
|---|---|---|---|
| `assault` | 29 | **25** | 13 |
| `ganking` | 26 | **28** | 8 |
| `deflect` | 43 | 18 | 4 |
| `shield` | 23 | 11 | 6 |
| `tank` | 23 | **6** | **6** |

Pour l'Assault, presque autant de cartes l'accordent qu'il n'y en a à le porter ; aucune des
six qui accordent Tank ne se l'accorde à elle-même. La lecture imprimée voyait un peu plus de
la moitié de la mécanique.

**Pourquoi c'est un champ à part et pas une correction des totaux.** Le Might qui *résulte*
d'un octroi dépend d'un plateau et d'un choix — c'est de l'état de jeu, exactement la ligne
que trace le KPI 18, et rien d'octroyé n'entre dans `attackMight` ni `defenceMight`. Mais
*combien de copies d'un octroyeur un deck contient* est une propriété de composition, au même
titre que combien en impriment le mot-clé : l'argument de l'état de jeu exclut l'effet, jamais
le comptage. D'où un champ séparé, jamais sommé — la forme que
[`limits.md`](limits.md#empower) avait déjà tranchée pour `Empower`.

**`toOthers` est porté séparément** parce que les deux faits ne se valent pas : 59 des 109
octrois du corpus visent `self`, et une unité qui se donne Assault à elle-même est presque un
mot-clé imprimé avec une clause, là où celle qui le donne à une voisine est un service que le
reste du deck peut utiliser. Les confondre laisserait un mur d'auto-buffs passer pour un
moteur de soutien.

**Sa population est plus large que le reste de ce KPI, exprès**, et il porte son propre
`astCoverage` pour le dire : tout le reste ici parle d'unités, alors qu'un octroyeur est aussi
souvent un sort. Ce qu'il ne lit pas, c'est le Legend — son octroi n'a **aucune variance de
pioche**, et il est rapporté par le [KPI 22](kpi-permission.md#kpi-22), à côté du reste de ce
que le Legend garantit.

<a id="modifiercopies"></a>
### `modifierCopies` — le Might qui n'est pas imprimé du tout

Le jumeau de `grantingCopies`, pour l'autre moitié de ce qui échappait : non plus un mot-clé
octroyé, mais le Might lui-même, déplacé par l'opération `increase` / `decrease` de l'AST.
**198 cartes du corpus sur 1 180**, et **32 decks sur 33** en portent — seul
`Annie Proving Grounds` n'en a aucun ([étape 8](roadmap.md#etape-8)).

Le cas qui a rendu le trou visible est `Vex Spiderlings` : `meanMight` 1,0, `totalMight` 23,
`attackUplift` 0,000 — le plus petit plateau du corpus — pour un deck de 23 `Spiderling` qui se
grandissent mutuellement sur un `Trifarian War Camp` qui donne +1 à tout le monde. Quatre
Spiderlings en jeu sont des 4/4.

**Trois portées, comptées à part parce qu'elles ne se lisent pas pareil :**

| `byScope` | Ce que c'est | Exemple |
|---|---|---|
| `self` | la carte se grandit elle-même, proche d'un mot-clé imprimé avec une clause | `Spiderling` |
| `board` | un anthem — mais « units **here** », donc la portée est **un battlefield** | `Trifarian War Camp` |
| `target` | un corps choisi, le tour de combat | `Punch First` |

<a id="determiner-self"></a>
**⚠️ LA PREMIÈRE COLONNE ÉTAIT FAUSSE SUR QUINZE CARTES, et la ligne de base suivie l'avait dit
avant qu'on la lise (corrigé le 2026-08-26, task-34).** Le profileur lisait `target.determiner ===
'self'` comme « *la carte se grandit elle-même* » ; or `determiner: 'self'` est la forme que
`TargetNodeFactory::forReference()` écrit sur **toute** référence — « *give **it** +1* » et « *I get
+1* » produisent le même champ, et seul `reference.role` les sépare. **Le discriminant est le rôle**,
un vocabulaire fermé de 23 valeurs dont une seule désigne la source de la capacité.

Les trois exemples du tableau ci-dessus sont **inchangés**, et c'est le contrôle qui borne le
correctif : `Spiderling` porte `role: self` (elle se grandit bien elle-même), `Trifarian War Camp`
un `determiner: each`, `Punch First` un `determiner: a`. Aucun des trois ne passait par la branche
fautive.

**Les quinze qui y passaient sont toutes des anaphores** — « *give **it*** », « *give **that
unit*** » — et se répartissent en deux rôles :

| Rôle | Cartes | Ce qu'elles impriment |
|---|---|---|
| `target_binding` (14) | `En Garde`, `Mask of Foresight`, `Nine-Tailed Fox` ×3, `Back-Alley Bar`, `Wuju Bladesman`, `Combat Experience`, `Friendship`, `Forbidding Waste`, `Resonating Strike`, `Decree of Focus`, `Guttural Roar`, `Shadow Dash` | « *choose a unit. Give **it** +1* » |
| `event_param` (1) | `Pirate's Haven` | « *when you ready a friendly unit, give **it** +1* » |

**MESURÉ sur le corpus** — la moitié qui ne bouge pas compte autant que celle qui bouge : les
**97** modificateurs à `role: self` restent en `self`, les 33 `determiner: each` restent en `board`,
et **deux** distributions de `resources/deck-baseline/riftbound.json` se déplacent sur les 708
comparées :

| Distribution | avant | après |
|---|---|---|
| `modifierCopies.byScope.self` | médiane **3**, q3 **6**, somme 129 | médiane **2**, q3 **5**, somme **115** |
| `modifierCopies.byScope.target` | médiane 2, q3 **3**, somme 92 | médiane 2, q3 **4**, somme **98** |
| `modifierCopies.byScope.board` | — | **inchangée**, au chiffre près |

**Les deux sommes ne se compensent pas, et l'écart est la structure du KPI** : `byScope` compte les
exemplaires d'un deck **une fois par portée présente**, jamais une fois par nœud. Une carte dont
l'unique modificateur passe de `self` à `target` ne fait donc grandir `target` que si son deck n'y
comptait pas déjà. Six decks sur 33 bougent, et les trois qui ne gagnent rien à droite avaient déjà
une cible :

| Deck | `self` | `target` |
|---|---|---|
| `Azir Emperor Of The Sands Germany Rocklho` | 3 → **0** | 9 → 9 |
| `Best Of Ivern Rqutrecht` | 6 → **3** | 3 → **6** |
| `Lee Sin Champion Deck` | 7 → **6** | 3 → **4** |
| `Shen Champion Deck` | 9 → **7** | 5 → **7** |
| `Vex Champion Deck` | 4 → **2** | 2 → 2 |
| `Yi Proving Grounds` | 6 → **3** | 6 → 6 |

−14 d'un côté, +6 de l'autre, et l'arithmétique se referme.

**Le correctif ne déplace RIEN d'autre**, et les quatre gardes le disent : `deck-remeasure` rend
**429 valeurs / 0 écart** (aucun tableau publié ne chiffrait `byScope` — voir
[`verification.md`](verification.md#ce-que-la-remesure-ne-voit-pas)), `riftbound:playbook:derive`
rend **0 écrit / 26 inchangés** (les chaînes ne lisent pas ce KPI),
`riftbound:effects:coverage` est inchangée au chiffre près (18 / 89 / 1 073 — le moteur n'est pas
touché), et les 706 autres chemins de la ligne de base sont identiques.

`decreaseCopies` est séparé d'`increaseCopies` parce qu'ils pointent en sens inverse : 12 des
30 baisses du corpus visent explicitement une cible `enemy`, ce qui est plus proche d'un
removal que d'un buff. `scaledCards` marque un montant qui n'est pas une constante — même aveu
que `scaledTokens` : compté, jamais estimé.

**Aucun montant, nulle part, et ici c'est plus qu'une convention.** `condition` est `null` sur
perdue sur **trois** cartes du corpus — `Crimson Pigeons` lit « +2 Might **while I'm attacking
with another unit** » et l'artefact écrit un +2 permanent inconditionnel, donc la carte est à
+0 la plupart du temps. Un **décompte** survit à ce défaut : la carte modifie le Might quelle que soit
la façon dont la condition est écrite. Une **somme** en hériterait entièrement, et c'est
pourquoi l'[étape 9](roadmap.md#etape-9) ne bloque rien ici et bloque tout ce qui additionnerait
ces nombres.

`championCards` et `battlefieldCards` sont **hors de `copies`**, ce qui est l'interdit de
l'[étape 7](roadmap.md#etape-7-interdits) appliqué : le Chosen Champion n'est pas tiré au sort
et un Battlefield est un sur trois choisi au setup (485.5). Les exclure aurait été l'autre
erreur — 9 decks du corpus mettent un modificateur sur leur Champion, 6 sur un Battlefield, et
c'est précisément là que `Vex Spiderlings` garde son anthem.

### Ce que le KPI ne dit pas

Tous les chiffres de **Might** ici sont des caractéristiques imprimées, et le restent : ce que
`grantingCopies` et `modifierCopies` ajoutent sont des décomptes de cartes, jamais un Might. Combien de Might un octroi
met réellement sur la table dépend d'un plateau et d'un choix, et ça n'est pas de la
composition. Comme pour le KPI 18, tous les nombres portent sur des cartes seules, jamais sur
un plateau choisi.

<a id="kpi-23"></a>
## KPI 23 — les réponses

Le troisième côté d'un triangle dont les deux autres existaient déjà : le
[KPI 18](#kpi-18) dit **ce que le deck pose** devant un battlefield, le
[KPI 20](kpi-permission.md#kpi-20) **quand il peut agir**, et rien ne disait **ce qu'il peut
faire**. Un deck sans réponse concède tout battlefield sur lequel l'adversaire s'engage le
premier, quelle que soit sa propre courbe de Might.

### L'ensemble fait trois effets, et les exclusions ont été mesurées

| Effet | Statut | Pourquoi |
|---|---|---|
| `kill`, `deal_damage`, `stun` | **comptés** | Chacun agit sur une unité posée à un battlefield |
| `banish` | **exclu** | Faux ami : voir ci-dessous |
| `counter` | **exclu** | Répond à un sort, pas à un corps — rapporté en `counterCopies` |

**`banish` a l'air d'être le retrait le plus fort du jeu et ne l'est presque jamais.** Sur les
13 cartes du corpus dont le `banish` ne vise pas explicitement un allié, **une seule** retire
un corps adverse (`Wind and Ghosts`) : les autres se bannissent elles-mêmes (`Time Warp`),
creusent leur propre deck (`Wild Claw`, `Void Burrower`) ou vident leur propre trash
(`Cursed Sarcophagus`). L'inclure aurait été un faux positif sur douze cartes sur treize —
exactement le résultat structurellement valide et sémantiquement faux contre lequel
`src/Plugin/Riftbound/CLAUDE.md` met en garde. C'est la lecture du corpus qui l'a évité, pas
la relecture du code.

Une cible filtrée sur `controller: friendly` est écartée : `Bottled Constellation` tue trois
unités **alliées** comme *coût* pour marquer un point, et payer un coût n'est pas répondre.

### Conditionnel contre inconditionnel

Même discriminant que le [KPI 13](kpi-supply.md#kpi-13) : un effet dans un `spell_effect`
sans condition se résout dès que la carte est jouée ; derrière un déclencheur ou un coût
d'activation, il peut ne jamais partir. `unconditionalCopies` est le nombre à lire.

`byTurn` croise les deux questions qu'aucun payload ne réunissait : la réponse est-elle en
main, et le tour peut-il la payer. Comme au KPI 20, `payable` est la vraie lecture et `inHand`
le plafond ; la couleur est laissée au [KPI 10](kpi-resources.md#kpi-10).

### Ce que ça donne sur le corpus

90 copies de réponse sur les 16 decks, dont 69 inconditionnelles. Par effet :
`deal_damage` 61, `kill` 15, `stun` 15. `astCoverage` sort à **100 % partout**.

<!-- remeasure: removalDensity | deck=0 | removalCopies=1 | unconditionalCopies=2 | removalShare=3 -->
| Deck | Copies | dont incond. | Part | Composition |
|---|---|---|---|---|
| Annie Proving Grounds | 11 | 9 | 0,282 | `deal_damage` |
| **Lux Proving Grounds** | 11 | **11** | 0,282 | `deal_damage` 8 + `kill` 3 |
| **Vex Champion Deck** | 12 | 5 | 0,308 | **`stun` seul**, sur 6 cartes — dont son Chosen Champion |
| Jayce Aurora Blue 1 | 10 | 7 | 0,256 | `deal_damage` |
| **Garen Proving Grounds** | 3 | **0** | 0,077 | `deal_damage`, une seule carte |
| **Lux Infinite 1** | 2 | 2 | 0,051 | `kill` |
| **Lux Infinite Combo** | **1** | 1 | **0,026** | `kill` |

Trois résultats méritent d'être notés :

- **Vex ne joue que du `stun`** — 11 copies sur 6 cartes, pas un seul `kill` ni `deal_damage`.
  Le KPI retrouve une signature d'archétype sans qu'on la lui souffle, et la distinction a du
  sens : une unité stun reste sur le plateau et son Might compte toujours pour le contrôle
  (465.2.a), là où un `kill` le retire.
- **Garen a 3 copies de réponse et aucune inconditionnelle.** Le deck *a l'air* d'avoir des
  réponses ; aucune ne part en jouant la carte. C'est précisément l'écart que la colonne
  `unconditionalCopies` existe pour montrer, et un seul deck du corpus est dans ce cas.
- **Lux Infinite Combo tient une copie de réponse sur 39.** Le deck combo ne prétend pas
  interagir, et le chiffre le dit sans détour. Sa liste sœur, Lux Infinite 1, en a deux.

### Ce que le KPI ne dit pas

Il compte des copies, pas des cibles : `deal_damage 1` et `kill` sont une réponse chacun alors
qu'ils ne répondent pas aux mêmes corps. Croiser le montant avec la distribution de Might du
KPI 18 serait la suite naturelle, et demande de décider ce qu'est une « bonne » cible — donc
un jugement que cette couche ne prend pas.

**Imprécision connue, et sa taille.** Quelques nœuds `kill` désignent la carte elle-même
plutôt qu'un adversaire — `Zhonya's Hourglass` se tue pour sauver une unité alliée — et rien
dans l'artefact ne les sépare de `Solari Chief` qui tue une cible adverse liée par son
déclencheur. Le compte est donc une **borne haute**, de quelques cartes au plus sur le corpus.

<a id="kpi-24"></a>
## KPI 24 — les corps qui ne sont jamais piochés

Le [KPI 18](#kpi-18) somme le Might des **cartes** du main deck : tous les corps du deck, sauf
ceux qu'il fabrique. Un token n'est dans aucune pile, donc **aucune loi hypergéométrique ne
l'atteint** — toute la famille pioche lui est aveugle par construction. 92 cartes du corpus en
créent un.

La lecture qui compte est `guaranteedTokens` : les tokens créés en jouant la carte et rien de
plus. Le reste est `conditionalTokens`, rapporté à côté et jamais additionné — un token
derrière « quand je conquiers » est un token qui peut ne jamais exister, la même ligne que
tracent les [KPI 13](kpi-supply.md#kpi-13) et [23](#kpi-23).

**Un token battlefield n'est pas un corps**, et le comptage l'oubliait : la marche des tokens
prenait tout nœud `create_token`, donc `Baron Nashor` — dont l'unique token est le `Baron Pit`
— se lisait comme une carte posant un corps qu'elle ne pose pas. Un battlefield est un
**endroit où se tenir**, pas quelque chose qui s'y tient ; il est compté par le
[KPI 19](#kpi-19), le KPI qui parle du nombre de surfaces.

**Le défaut attendait le premier deck Baron Nashor, et il est arrivé.** Mesuré sur
`Baron Do Mf Things` : l'ancienne marche donnait `tokenCards: 1, tokenCopies: 2` — deux corps
que le KPI 18 « ne verrait pas » alors que la carte n'en pose aucun. Le deck sort désormais à
`tokenCards: 0`, ce qui est la vérité : ses 75 de Might imprimé n'ont aucun renfort en tokens.

`tokenMight` ne somme que les tokens qui impriment un corps : 39 des 94 du corpus sont du gear
ou n'ont pas de Might, et les compter pour 0 tirerait vers le bas une moyenne où ils n'ont
rien à faire. `entersReadyTokens` est à part parce qu'un token qui entre prêt peut tenir un
battlefield le tour où il apparaît — une différence de tempo qu'aucun chiffre de Might ne
montre.

### Ce que ça donne sur le corpus

<!-- remeasure: tokenPressure | deck=0 | tokenCopies=1 | tokenMight=2 | mightUplift=3 -->
| Deck | Copies token | Might token | `mightUplift` |
|---|---|---|---|
| **Jayce Aurora Blue 1** | 7 | 21 | **+0,500** |
| **Lux Infinite 1** | 7 | 15 | **+0,500** |
| Rumble Champion Deck | 14 | 27 | +0,386 |
| Lux Infinite Combo | 5 | 9 | +0,237 |
| Garen Proving Grounds | 18 | 18 | +0,178 |
| Viktor Champion Deck | 7 | 11 | +0,175 |
| **Zed Champion Deck** | 4 | **0** | 0,000 — que du gear |
| Annie Proving Grounds, Jinx Champion Deck Origin, Lee Sin Champion Deck, Lux Proving Grounds, Yi Proving Grounds | 0 | 0 | 0,000 |

**Jayce est le résultat qui corrige un diagnostic antérieur.** Trois KPI convergeaient pour
dire que ce deck ne dispute pas les battlefields — 5 unités seulement, aucune posable avant le
T4 ([KPI 18](#kpi-18)), courbe déverrouillée au T6 ([KPI 16](kpi-resources.md#kpi-16)),
attrition la plus forte du corpus ([KPI 17](kpi-resources.md#kpi-17)). Il fabrique en réalité
**la moitié de son Might imprimé en plus** sous forme de tokens, dont 5 entrant prêts. Le
diagnostic reste sévère, mais il était surestimé, et c'est le premier KPI à contredire les
autres plutôt qu'à les confirmer.

> **Ces chiffres ont été corrigés à la hausse (2026-08-02), et l'écart vaut d'être noté.** La
> première mesure donnait Jayce à +0,357 et Garen à +0,089 parce que deux défauts se
> cumulaient en amont : « Play **two** … tokens » produit un `create_token` enveloppé dans un
> `repeat`, et le profileur n'en comptait **qu'un** (16 cartes du corpus, Garen a exactement
> doublé) ; et trois cartes exprimaient leur token en `play` faute d'être parsées, donc
> invisibles. Les deux sont corrigés dans le pipeline, pas ici. C'est l'illustration la plus
> nette de pourquoi un KPI dérivé de l'AST ne vaut que ce que vaut l'AST — et pourquoi la
> valeur documentée doit être remesurée après chaque correction de grammaire.

Zed est l'autre cas instructif : 3 copies de token pour **0 Might**, uniquement du gear. La
séparation `bodiedTokens` / `tokenCopies` est ce qui empêche de lire un moteur de gear comme
une présence au sol.

### Ce que le KPI ne dit pas

Il compte ce qu'**une** copie d'**une** carte crée en se résolvant **une** fois. Les moteurs
répétables — le Legend de Viktor fabrique un Recruit à chaque tour où son ability est payée —
sont bornés par des tours et des paiements, c'est-à-dire par une décision, pas par une
composition. Se lit à côté d'`engineFromTurn` du [KPI 22](kpi-permission.md#kpi-22), pas à sa
place.

<a id="kpi-26"></a>
## KPI 26 — les points hors battlefield

La partie se gagne à **8 points de Victory Score** (194.3) et les points viennent normalement
de conquérir ou de tenir (469.2) — ce que mesurent les [KPI 18](#kpi-18) et [19](#kpi-19), et
ce que suppose tout le reste de cette famille. Or **27 cartes du corpus marquent un point
directement** (22 avant l'entrée de Radiance, task-188), et rien ne les lisait : la seule route vers la victoire qui ne passe pas par un
corps posé sur un battlefield était invisible à une analyse de 25 KPI.

### `offBattlefieldCopies` est le chiffre à lire

Un point derrière « quand je conquiers » n'est pas une alternative à la route normale, c'en est
un **bonus** : le battlefield doit toujours être pris. Un point derrière un coût activé, un
début de phase ou un déplacement se marque sur un plateau vide si les ressources sont là. La
coupure est l'ensemble `BATTLEFIELD_BOUND_EVENTS` du profileur — `conquered` et `held`, que le
règlement et `EventDictionary.json` typent tous deux `SCORING`, plus les deux issues de combat,
un combat n'ayant lieu qu'à un battlefield. Une ability **sans déclencheur** — activée,
statique — n'est bornée par rien : personne n'a besoin de disputer quoi que ce soit pour en
payer le coût.

Sur le corpus, 7 sources sur 22 franchissent cette barre :

| Carte | Forme | Pourquoi elle est hors battlefield |
|---|---|---|
| `Renata Glasc, Mastermind` (×2 impressions) | activée | 4 énergie, 4 runes Mind, exhaust — un moteur payé, pas gagné |
| `Yasuo, Windrider` (×4 impressions) | déclenchée | au **troisième déplacement** du tour (`move_completed`) |
| `Bottled Constellation` | déclenchée | au début de **votre** Main Phase, en tuant 3 alliés |

Les 15 autres — Tryndamere, Ahri, Ivern, Nasus, Swain, Shen, Draven, `Power Nexus` — marquent
derrière un conquer, un hold ou un combat gagné.

### Trois populations, trois certitudes différentes

Les additionner serait l'erreur que ce KPI existe pour éviter :

| Source | Certitude | Champ |
|---|---|---|
| Main deck | pioché, donc probabiliste | `byTurn` (`inHand` / `payable`, comme le [KPI 23](#kpi-23)) |
| Chosen Champion, Champion Legend | jamais pioché (103.2.a.1, 174.2) | `guaranteedPoints` |
| Battlefield | **un tiers** (485.5) | `battlefieldPoints`, une espérance et non un compte |

Lire l'ability d'un battlefield comme toujours présente surestime le deck d'un facteur trois,
ce qui est exactement la raison d'être du [KPI 19](#kpi-19).

### Les deux faux amis, et ils auraient été comptés

`source` porte **qui** marque, et c'est toute la difficulté :

- `Draven, Audacious` marque un point pour son contrôleur quand il gagne un combat, **et**
  laisse un adversaire choisi en marquer un quand il meurt. Compter le second serait une
  erreur de signe — le même piège que `banish` pour le [KPI 23](#kpi-23) ;
- `The Arena's Greatest` donne un point à **chaque** joueur. Ni un avantage ni rien :
  `symmetricCards` le compte à part, hors de tous les totaux, parce qu'un deck qui raccourcit
  la partie pour les deux camps dit quelque chose.

`winConditionCards` est tenu strictement à l'écart : `The Grand Plaza` et `Gutter Palace`
gagnent **sur une condition de plateau**, pas sur le Victory Score, et additionner une victoire
sèche à un total de points inventerait une monnaie — la même ligne que trace le
[KPI 21](#kpi-21) autour de Tank et Backline.

### `paidCards` — la différence que le type de capacité ne dit pas

`Power Nexus` marque « when you hold here », dans les mêmes mots qu'`Ahri, Alluring` — et exige
d'abord **4 Power, à chaque fois**. Le type de capacité ne les sépare pas : les deux sont
`triggered`. C'est le nœud `cost_gated` de l'AST qui le dit, et sans lui les deux cartes se
lisaient comme la même.

**4 des 24 sources du corpus sont derrière un paiement** : `Power Nexus` (4 Power),
`Bottled Constellation` (tuer 3 alliés), et les 2 impressions de `Renata Glasc` (4 Energy,
4 runes Mind, exhaust). Ce que ça coûte reste sur la carte : une Power, trois unités tuées et
un exhaust ne s'additionnent pas, et inventer une monnaie pour les comparer serait précisément
l'erreur que le [KPI 21](#kpi-21) évite autour de Tank.

### Ce que ça donne sur le corpus

Six decks sur vingt ont une source de points, et **chaque champ de la charge utile est
exercé par au moins un** — un KPI uniformément nul n'aurait vérifié que lui-même :

| Deck | Source | Ce qu'il allume |
|---|---|---|
| **Lux Infinite Combo** | `Renata Glasc` en main | `offBattlefieldCopies: 1`, `paidCards: 1` |
| **Orn Power Nexus 9 Seals** | `Power Nexus` + 3 `Ahri, Alluring` | `battlefieldPoints: 0,333`, `scoringCopies: 3`, `paidCards: 1` |
| **Shen Champion Deck** | Shen en Champion Zone | `guaranteedPoints: 1`, mais lié au hold |
| **Annie Proving Grounds** | `The Arena's Greatest` | `symmetricCards: 1`, aucun total touché |
| **Garen Proving Grounds**, **Viktor Champion Deck** | `The Grand Plaza` | `winConditionCards: 1`, zéro point |

`battlefieldPoints` a été le dernier champ à rester nul sur tout le corpus, et il l'est resté
jusqu'au deck Orn : c'est le seul qui joue un battlefield marquant pour son **seul**
contrôleur. Les quatorze autres listes sortent à zéro partout, et c'est une information — elles
n'ont aucune route alternative vers les 8 points.

### Ce que le KPI ne dit pas

**La route qu'il ne mesure pas, et qui est réelle : ajouter un battlefield.** Les points se
marquent un par battlefield tenu et par tour (469.2), donc `Baron Nashor`, qui pose une surface
de plus, est un moteur de points sans porter le moindre `gain_point`. Ce n'est pas un oubli
mais un partage : combien de surfaces le deck peut mettre en jeu est la réponse du
[KPI 19](#kpi-19) (`maxInPlay`), et tenir l'une d'elles est de l'état de plateau, pas de la
composition. Les deux se lisent ensemble.

Pour le reste, il compte ce qu'**une** résolution marque, jamais combien de fois le déclencheur part : Renata
marque 1 point **par activation**, et le nombre d'activations qu'une partie autorise est une
décision de jeu que cette couche ne prend pas. Il ne dit rien non plus des tours
supplémentaires de `Time Warp` — un tour de plus est une chance de plus de tenir, ce qui ne se
convertit en points qu'à travers un état de plateau. Et un point **refusé** est hors de portée :
une carte du corpus (`ven-053-166`) remplace les premiers scores adverses par une pioche, ce
que l'AST modélise comme un remplacement d'**événement** et non comme un `gain_point` — aucun
compte ici ne le voit.
