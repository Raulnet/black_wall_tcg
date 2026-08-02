# Les KPI de plateau — `RiftboundBoardKpi`

> Famille de KPI de l'analyse de deck Riftbound. Voir
> [`README.md`](README.md) pour le modèle de jeu et les paramètres,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.

Les deux KPI qui lisent le **plateau** plutôt que la main. Toutes les autres familles
répondent à une question de ressources — ce qui est pioché, ce qui est payable, à quelle
vitesse. Aucune ne touchait ce avec quoi la partie se gagne.

Or les points viennent de **conquérir ou tenir des battlefields** (468–471), le Victory Score
est de 8 (485.3), et le contrôle d'un battlefield se règle sur la somme des **Might**
(465.2.a–b). Deux angles morts en découlaient :

| Angle mort | Ce que c'était |
|---|---|
| `CardRiftbound::$might` | Imprimé sur **630 cartes** du corpus, lu par **aucun** KPI — exactement la position de `getConvertedCost()` avant la courbe de coûts |
| La section `battlefield` | La **dernière section** d'une deck list que rien ne lisait, le sideboard ayant cessé de l'être une migration plus tôt |

| # | Méthode | Ce qu'elle répond |
|---|---|---|
| 18 | `boardPressure` | **Quel corps le deck peut poser**, et ce qu'il coûte en runes |
| 19 | `battlefieldSelection` | **Avec quel battlefield on va jouer**, et à quelle probabilité |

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
