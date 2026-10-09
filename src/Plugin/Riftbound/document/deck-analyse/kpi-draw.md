# Les KPI de pioche — `RiftboundDrawKpi`

> Famille de KPI de l'analyse de deck Riftbound. Voir
> [`README.md`](README.md) pour le modèle de jeu et les paramètres,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.

Les huit KPI qui tirent dans le **main deck seul**. Aucun ne regarde une rune : ce sont tous
un `atLeastOne`/`atLeast` sur `mainDeckSize` et `cardsSeen()`. Ceux qui croisent le rune deck
sont dans [`kpi-resources.md`](kpi-resources.md).

| # | Méthode | Ce qu'elle répond |
|---|---|---|
| 1 | `openingHand` | P(≥1 copie dans la main d'ouverture) |
| 2 | `cumulativeDraw` | Cumulée du T1 au T6, plus **P(≥k copies)** et le **tour** où la carte franchit un seuil |
| 3 | `mulliganGain` | Ce que rapporte un mulligan de 0, 1 ou 2 cartes, **vers une carte donnée** |
| 5 | `redundancyThresholds` | Calcul inverse : combien de copies pour atteindre un seuil |
| 7 | `floodRisk` | P(plus de copies utiles que nécessaire → cartes mortes) |
| 9 | `roleDensity` | P(≥1 carte de chaque rôle fonctionnel) par tour |
| 12 | `deckExhaustion` | Ce qu'il reste du deck, et **le tour où tous les autres cessent de dire vrai** |
| 14 | `costCurve` | **La courbe de coûts**, et la composition attendue de la main |

<a id="kpi-1"></a>
## KPI 1 — main d'ouverture

P(≥1 copie parmi les 4 cartes de la règle 116). Le seul qui ne passe pas par `cardsSeen()` :
rien ne se pioche avant le tour 1.

<a id="kpi-2"></a>
## KPI 2 — pioche cumulée, en trois lectures

une seule question :

- `byTurn` — P(≥1 copie), le cas courant, inchangé ;
- `atLeastByTurn` — P(≥k copies) pour k de 2 jusqu'aux copies réellement jouées. Une combo
  qui demande **deux exemplaires du même nom** est invisible à la lecture `≥1`, et la
  primitive `Hypergeometric::atLeast()` existait depuis le début sans qu'aucun KPI carte ne
  s'en serve. La queue s'arrête aux copies du deck, pas à `maxCopies` : un deck ne distribue
  pas ce qu'il ne contient pas. Vide pour un singleton — `P(≥2)` d'un 1-of vaut zéro, et
  publier une table de zéros laisserait croire que la question a été posée ;
- `medianTurn` / `thresholdTurn` — la même courbe lue **en tours** au lieu d'en
  probabilités. Le KPI 5 inverse déjà sur les *copies* (« combien m'en faut-il »), jamais
  sur le temps, et « tour 4 » est actionnable là où « 0,41 » ne l'est pas.

Le 0,5 de `medianTurn` est la **définition d'une médiane**, pas un réglage : le tour où la
carte est plus probable qu'improbable. Le seuil configurable est `thresholdTurn`, qui
réutilise `consistencyThreshold` plutôt que d'inventer un second paramètre. Depuis que ce
défaut est lui aussi à 0,5 ([le seuil de consistance](limits.md#seuil-de-consistance)), les deux **coïncident au défaut** — ils restent distincts
parce que l'un suit le paramètre et l'autre non, et un test asserte leur égalité pour les
épingler sur le même parcours.

**Mesuré sur les 13 decks : la lecture en tours est correcte mais dégénérée dans la fenêtre
T1–T6.** Sur 237 cartes, 85 ont une médiane et elle vaut **T4 pour toutes**, 152 n'en ont
pas. Ce n'est pas un défaut de calcul, c'est la population de 39 cartes qui l'impose :

| Copies | T1 | T4 | T6 |
|---|---|---|---|
| 1 | 0,1282 | 0,2051 | 0,2564 |
| 2 | 0,2429 | 0,3725 | 0,4521 |
| 3 | 0,3452 | **0,5082** | 0,6002 |

Seul un 3-of franchit les 50 %, et il les franchit au T4. `medianTurn` se réduit donc
aujourd'hui à « T4 si 3 copies, jamais sinon » — la même stérilité que le seuil de [le seuil de consistance](limits.md#seuil-de-consistance), et
la même issue : elle ne devient discriminante qu'en élargissant la fenêtre ou en
renseignant `extraDrawsByTurn`, où chaque pioche supplémentaire déplace réellement le tour.

<a id="kpi-3"></a>
## KPI 3 — mulligan

repiochées)`. Il suppose que les cartes mises de côté **ne sont pas** celle qu'on cherche —
sans quoi ce ne serait pas un mulligan. Les cartes écartées partent en fond de deck (117.3),
donc hors de portée de la repioche : la population de la repioche est `39 − 4`.

<a id="kpi-5"></a>
## KPI 5 — redondance

des cartes vues — il est donc calculé une fois par tour, et chaque carte reçoit son
`missingCopies`. `null` signifie « inatteignable dans la limite des 3 copies ».

<a id="kpi-7"></a>
## KPI 7 — flood risk

P(tenir strictement plus de copies d'une carte qu'elle n'en sert), le surplus étant des
cartes mortes. Le seuil est par carte, `floodThreshold` par défaut, `floodThresholds`
permettant de le surcharger carte par carte.

<a id="kpi-9"></a>
## KPI 9 — densité de rôles

(`unit`, `spell`, `gear`, `champion`, `signature`), pas une nomenclature
starter/extender/finisher inventée : ce sont les seuls labels de rôle que le projet stocke.
Le paramètre `roles` (rôle ⇒ liste d'`originId`) remplace intégralement cette dérivation.

<a id="kpi-12"></a>
## KPI 12 — épuisement du deck

autres**. Il ne contient aucune probabilité.

Les 11 autres tirent dans une population de `mainDeckSize` supposée exister encore. Dès que
`cardsSeen` l'atteint, la pile est vide, la règle 432.2 y recycle le trash — population
*différente et randomisée* — en donnant au passage un point à l'adversaire (432.2.c). Au-delà,
les autres KPI ne sont pas approximatifs : ils répondent sur une pile qui n'existe plus.

**Et rien ne casse quand ça arrive, c'est bien le problème.** `Hypergeometric::clampDrawn()`
plafonne silencieusement le tirage à la taille de la population : toutes les probabilités
saturent à 1,0 et la ligne se lit comme un deck extraordinairement consistant.
`validThroughTurn` est la borne honnête — le dernier tour analysé pour lequel le reste de
l'analyse est vrai.

`exhaustionTurn` vaut `null` quand la fenêtre n'y arrive jamais, ce qui est le cas ordinaire :
sur les 34 listes aux paramètres par défaut, **aucune** ne s'épuise (29 cartes restantes au T6
sur 39). Le KPI est neutre quand il doit l'être. Il ne bouge que par `extraDrawsByTurn` — et
c'est le sujet de [les boucles de ressources](limits.md#boucles-de-ressources) : sur un deck construit pour se vider, ce paramètre cesse d'être une
hypothèse d'appelant.

<a id="kpi-12-horizons"></a>
### Deux horizons, pas un — et le plus proche est celui des runes

Le main deck n'est pas la seule pile qui se vide. Le **Rune Deck** en compte 12 (103.4.a) et le
channelling en sort 2 par tour (315.3.b) : il est donc épuisé au **tour 6**, quand le main deck en
demanderait 35. `runeHorizonTurn` porte ce second horizon, et `validThroughTurn` est le **minimum
des deux**.

**Les deux ne sont pas de même nature, et c'est ce qui décide de la borne :**

| Horizon | Ce qui se passe au-delà | Borne |
|---|---|---|
| main deck épuisé | les réponses sont **fausses** — 432.2 recycle le trash, la pile est une autre | `exhaustionTurn − 1` |
| **rune deck épuisé** | les réponses sont **vraies mais figées** — `runesChannelled` ne bouge plus | `runeHorizonTurn`, le tour même |

L'horizon des runes borne **au tour même** parce qu'au tour 6 le channelling finit : les réponses
de ressources y sont encore exactes. C'est à partir du tour 7 qu'elles gèlent.

**Une ressource ajoutée ne repousse pas cet horizon.** Une carte qui dit « [Add] a Power » ne
touche pas au Rune Deck (166.1, 168) : elle remplit le Rune Pool. L'horizon se lit donc sur
`RiftboundAnalysisWindow::channelledFromDeck()`, le channelling seul, et non sur
`runesChannelled()` qui additionne les deux.

`runeHorizonTurn` vaut **6 sur les 34 listes du corpus**, et cette platitude est correcte : c'est
une propriété du jeu — 12 runes, 2 par tour — pas une propriété d'un deck. Elle rejoint les
[chemins plats](corpus-baseline.md) pour la même raison que le KPI 5.

<a id="kpi-12-gel"></a>
### Ce que ça change quand on élargit la fenêtre

`app:deck:analyse --turns=1-12` existe pour rendre visible ce qui se passe après l'horizon. Ce
n'est pas une extension de validité : **62 champs indexés par tour gèlent** entre le tour 6 et le
tour 12, contre 52 qui continuent de bouger.

Les gelés le sont pour deux raisons seulement, et un test de corpus l'exige :

- **ils sont fonction du nombre de runes** — `affordableCopies`, `bestRatio`, `reachableCost`,
  `playableCopies` ne portent pas le mot « rune » et répondent pourtant tous à « ce que je peux
  payer » ;
- **ils sont saturés** à 0 ou 1 : une probabilité qui a atteint sa borne ne peut plus bouger, et
  ça n'a rien à voir avec la fenêtre.

Un champ qui gèlerait pour une troisième raison fait échouer le garde, avec son chemin. Sans lui,
un lecteur d'une analyse T1–T12 verrait une suite de nombres parfaitement stables et pourrait y
lire « ce deck est très consistant en fin de partie ».

<a id="kpi-14"></a>
## KPI 14 — la courbe de coûts

`.agent/ai.md` et `.agent/roadmap.md` promettent une « courbe de mana » dans le profil de deck
depuis le début du projet, et `.agent/plugin.md` précise que `getConvertedCost(): int` existe
sur chaque entité carte **précisément pour qu'un analyseur puisse la tracer sans connaître le
format de coût du jeu**. Le crochet était là, la courbe non.

Deux lectures, parce qu'un histogramme n'est pas une probabilité et que c'est le métier de
cette couche :

- **`byCost` + `mean`** — descriptif, et c'est ce que les docs de conception demandaient : ce
  qui dit « deck rapide » ou « deck lourd » d'un coup d'œil ;
- **`expectedInHandByTurn`** — la lecture hypergéométrique, et la seule qui n'existait nulle
  part. Le [KPI 8](kpi-resources.md#kpi-8) répond « ma main est-elle bloquée » et « combien de
  copies payables le deck contient » ; aucun ne disait **quelle main** on tient.

Pour un seuil de `k` copies dans `N` cartes avec `d` cartes vues, l'espérance en main vaut
`k × d / N` — linéaire, exacte, sans combinatoire. Elle somme exactement à `d` sur l'ensemble
des seuils, et **c'est cet invariant qu'un test épingle** : si les espérances dérivent, c'est
que la distribution ne décrit plus la même main.

Les seuils sont les **coûts imprimés**, jamais un regroupement pas-cher/moyen/cher :
`getConvertedCost()` est un entier et le bander serait un jugement que les règles ne portent
pas. Un coût absent du deck est absent de la courbe, pas présent à zéro.

### Ce que ça donne sur le corpus

> Les coûts sont en **runes exigées**, `max(énergie, power)` — voir
> [le coût en runes](kpi-resources.md#cout-en-runes).

<!-- remeasure: costCurve | deck=0 | mean=1 -->
| Deck | Coût moyen | Cartes ≤ 2 attendues en main au T1 (sur 5) |
|---|---|---|
| Lux Infinite Combo | **2,90** | **3,08** (62 %) |
| Shen Champion Deck | 2,79 | 2,56 (51 %) |
| **Jayce Aurora Blue 1** | **4,10** | **2,44** (49 %) |
| Vex Champion Deck | 2,90 | 2,18 (44 %) |
| Vi Champion Deck, Rumble Champion Deck | 3,26 | 1,92 (38 %) |
| Zed Champion Deck | 3,28 | 1,92 (38 %) |
| Lux Proving Grounds | 4,26 | 1,15 (23 %) |
| Garen Proving Grounds | 3,92 | **0,77** (15 %) |

Les deux colonnes **ne classent pas dans le même ordre**, et c'est l'intérêt d'avoir gardé les
deux. Jayce a le coût moyen le plus élevé du corpus et une main de départ dans la moyenne
haute : il est bimodal — beaucoup de petites cartes, et un `Elder Dragon` à 12 runes tout en
haut. Vex a le même coût moyen que Lux Infinite Combo (2,90) pour deux tiers seulement de ses
cartes bon marché en main. La moyenne seule aurait rangé ces decks à l'envers.

Garen est le cas franc : **0,77 carte jouable tôt attendue en main**, ce qui recoupe son
[`keepable` de 0,50](kpi-resources.md#kpi-11), le plus mauvais du corpus.
