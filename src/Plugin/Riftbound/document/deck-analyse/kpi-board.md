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
| 19 | `battlefieldSelection` | **Avec quel battlefield on va jouer**, et à quelle probabilité |
| 21 | `combatModifiers` | **Le Might imprimé n'est pas celui qui se bat** — de combien le 18 se trompe |
| 23 | `removalDensity` | **Ce que le deck retire du plateau d'en face** |
| 24 | `tokenPressure` | **Les corps qui ne sont jamais piochés** — ce que le 18 ne voit pas |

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

| Deck | Unités | Might | moy | M/rune | portée T1 | T2 | T3 |
|---|---|---|---|---|---|---|---|
| Viktor | 19 | 63 | 3,32 | **1,03** | 2 | 6 | 6 |
| Zed | 30 | 103 | 3,43 | 0,99 | 2 | 4 | 5 |
| Shen | 27 | 84 | 3,11 | 0,97 | 2 | 6 | 6 |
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

**Sur le corpus, les 16 decks apportent 3 battlefields distincts.** Aucun n'a fait ce choix :
tous subissent la loterie complète.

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

| Deck | Imprimé | Attaque | Défense | `attackUplift` | `defenceUplift` | Deviennent Mighty |
|---|---|---|---|---|---|---|
| **Vi Champion Deck** | 86 | **104** | 86 | **0,209** | 0,000 | **3** en attaque |
| **Vex Champion Deck** | 79 | 79 | **87** | 0,000 | **0,101** | 0 |
| Garen Proving Grounds | 101 | 110 | 105 | 0,089 | 0,040 | 0 |
| Fiora Champion Deck | 59 | 63 | 59 | 0,068 | 0,000 | 2 en attaque |
| Jinx Champion Deck | 91 | 97 | 91 | 0,066 | 0,000 | 0 |
| Shen Champion Deck | 84 | 84 | 86 | 0,000 | 0,024 | 1 en défense |
| Annie, Jayce, Lux ×3, Rumble, Zed | — | = imprimé | = imprimé | 0,000 | 0,000 | 0 |

**Vi est le cas qui rend le KPI 18 faux d'un cinquième** : 86 de Might imprimé, 104 en attaque,
et 3 copies qui deviennent Mighty en attaquant. Vex est le symétrique côté défense (+0,101).

**Les decks choisissent un côté.** Sur 16 listes, une seule — Garen — a les deux uplifts non
nuls, et encore, faiblement. Les autres sont soit à 0 sur les deux (6 decks, dont les 3 Lux et
Zed : le KPI 18 les décrivait déjà exactement), soit clairement engagées d'un seul côté. Que
le corpus se sépare aussi nettement sans qu'on le lui demande est le signe que la métrique
mesure une intention de construction.

### Ce que le KPI ne dit pas

Tout ici est une caractéristique **imprimée**. Assault et Shield sont aussi distribués par des
sorts à vitesse instantanée — 807.2 et 814.2 décrivent tous deux la somme des instances
accordées —, et c'est de l'état de jeu, pas de la composition : la même ligne que trace le
KPI 18. Et comme lui, tous les nombres portent sur des cartes seules, jamais sur un plateau
choisi.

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

Même discriminant que le [KPI 13](kpi-resources.md#kpi-13) : un effet dans un `spell_effect`
sans condition se résout dès que la carte est jouée ; derrière un déclencheur ou un coût
d'activation, il peut ne jamais partir. `unconditionalCopies` est le nombre à lire.

`byTurn` croise les deux questions qu'aucun payload ne réunissait : la réponse est-elle en
main, et le tour peut-il la payer. Comme au KPI 20, `payable` est la vraie lecture et `inHand`
le plafond ; la couleur est laissée au [KPI 10](kpi-resources.md#kpi-10).

### Ce que ça donne sur le corpus

90 copies de réponse sur les 16 decks, dont 69 inconditionnelles. Par effet :
`deal_damage` 61, `kill` 15, `stun` 15. `astCoverage` sort à **100 % partout**.

| Deck | Copies | dont incond. | Part | Composition |
|---|---|---|---|---|
| Annie Proving Grounds | 11 | 9 | 0,282 | `deal_damage` |
| **Lux Proving Grounds** | 11 | **11** | 0,282 | `deal_damage` 8 + `kill` 3 |
| **Vex Champion Deck** | 11 | 5 | 0,282 | **`stun` seul**, sur 6 cartes |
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
tracent les [KPI 13](kpi-resources.md#kpi-13) et [23](#kpi-23).

`tokenMight` ne somme que les tokens qui impriment un corps : 39 des 94 du corpus sont du gear
ou n'ont pas de Might, et les compter pour 0 tirerait vers le bas une moyenne où ils n'ont
rien à faire. `entersReadyTokens` est à part parce qu'un token qui entre prêt peut tenir un
battlefield le tour où il apparaît — une différence de tempo qu'aucun chiffre de Might ne
montre.

### Ce que ça donne sur le corpus

| Deck | Copies token | Might token | `mightUplift` |
|---|---|---|---|
| **Jayce Aurora Blue 1** | 7 | 21 | **+0,500** |
| **Lux Infinite 1** | 7 | 15 | **+0,500** |
| Rumble Champion Deck | 14 | 27 | +0,386 |
| Lux Infinite Combo | 5 | 9 | +0,237 |
| Garen Proving Grounds | 18 | 18 | +0,178 |
| Viktor Champion Deck | 5 | 9 | +0,143 |
| **Zed Champion Deck** | 3 | **0** | 0,000 — que du gear |
| Annie, Jinx, Lee Sin, Lux PG, Yi | 0 | 0 | 0,000 |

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
