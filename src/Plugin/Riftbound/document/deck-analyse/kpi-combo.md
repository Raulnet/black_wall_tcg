# Le KPI de combos — `RiftboundComboKpi`

> Famille de KPI de l'analyse de deck Riftbound. Voir
> [`README.md`](README.md) pour le modèle de jeu et les paramètres,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.

Un seul KPI, mais sa propre classe et son propre document : c'est le seul qui raisonne sur
des **ensembles de cartes** plutôt que sur une carte à la fois. Résoudre les groupes, les
rendre disjoints et les combiner par inclusion-exclusion est un travail d'une autre nature
que « probabilité de piocher cette carte ».

<a id="kpi-6"></a>
## KPI 6 — probabilité de réunir tous les groupes d'une combo

Inclusion-exclusion générale sur les complémentaires, sommée sur les sous-ensembles de
groupes :

```
P(tous présents) = Σ sur S ⊆ groupes de (−1)^|S| × P(aucune carte de S)
```

`P(aucune carte de S)` est la loi hypergéométrique `none(N, k, d)` avec `k` = somme des
copies des groupes de `S`. **Cette somme n'est valide que si les groupes sont disjoints** :
une carte présente dans deux groupes verrait ses copies comptées deux fois, et le résultat
serait faux *silencieusement* — il reste dans `[0, 1]`. `disjointGroups()` retire donc de
chaque groupe les cartes qu'un groupe précédent a déjà revendiquées : **l'ordre de
déclaration décide qui garde une carte partagée**. Un groupe qui se retrouve vide fait
tomber la combo entière plutôt que de répondre sur les groupes survivants.

Un groupe contenant le Chosen Champion est marqué `guaranteed` : cette copie est en
Champion Zone dès le début et jouable de là (108.3.d, 419.1.a), donc jamais tirée au sort.
Ces groupes sortent de l'inclusion-exclusion (toujours satisfaits) au lieu de recevoir une
probabilité de 1 — les fondre dans la somme gonflerait le nombre de copies de chaque
sous-ensemble où ils apparaissent.

Sans paramètre `combos`, la combo par défaut reste la paire champion × gear (l'association
décrite en 103.2.a), le champion de zone inclus même sans copie supplémentaire en main
deck. La paire est le cas `|groupes| = 2` : rien n'a été remplacé en passant au cas
général, et les mesures ci-dessous sont inchangées.

<a id="chaines-de-trois"></a>
## Une chaîne de 3 n'est pas une paire un peu moins probable

`docs/PROJECT_GUIDELINES.md` §5.5 parle de chaînes de 2 à 3 cartes, que la forme en paire
ne savait pas exprimer du tout. Mesuré sur la boucle Lux — Forge of the Future × Ekko,
Recurrent × Soaring Scout, 3 copies chacun, identique dans les deux decks Lux :

| Lecture | T1 | T3 | T4 | T5 | T6 |
|---|---|---|---|---|---|
| Les 3 pièces | 0,025 | 0,073 | 0,106 | 0,146 | 0,190 |
| La paire Forge × Ekko seule | 0,103 | 0,192 | 0,242 | 0,293 | 0,346 |

Aux tours 4-5 — le moment où la boucle doit démarrer, avant que l'adversaire n'occupe les
champs de bataille et ne marque à chaque tour — la troisième pièce divise la probabilité
par plus de 2. Lire la boucle comme une paire la surestimait donc massivement là où ça
comptait ; ce n'est pas une correction marginale, c'est une autre réponse.

À noter : `Cull the Weak`, la pièce que la boucle infinie complète utilise pour déclencher
le Deathknell d'Ekko, est en **sideboard** dans les deux decks Lux. La configuration
complète est donc un build post-sideboard (adaptation entre manches, 486), que l'analyse
ne modélise pas encore — voir [`limits.md`](limits.md).

Le coût est en `2^n` termes, `n` étant le nombre de groupes qu'un humain a déclarés pour
une combo : une poignée de termes, pas un coût.

<a id="sources"></a>
## Quatre origines, et le champ qui les empêche d'être lues comme une seule

Depuis l'[étape 3](roadmap.md#etape-3), les groupes ne sont plus seulement déclarés. Chaque
entrée porte un `source`, et ce n'est pas décoratif : moyenner une paire générique de 103.2.a
avec un vrai assemblage de boucle produirait un nombre qui ne répond à rien.

| `source` | D'où viennent les groupes | Corpus (22 listes) |
|---|---|---|
| `declared` | Le paramètre `combos`, écrit par l'appelant | — |
| `default` | La paire champion × gear de 103.2.a, faute de mieux | 18 |
| `recursion` | Une carte **contre celles qui la ramènent du trash** | **50** |
| `tribal` | Un payoff **contre le sous-ensemble qu'il réclame** par tag ou mot-clé | **19** — 18 par tag, **2 par mot-clé** |

Les decks muets passent de **8 à 5 sur 26**, et 7 listes portent une combo tribale.

<a id="recursion"></a>
### `recursion` — le croisement avec la borne d'usage

Le point 2 de [« Ce qui reste »](usage-bound.md#ce-qui-reste), et son piège tenu par la
structure. La borne dit **combien de fois** une carte peut être exécutée, en supposant les
enablers en main ; cette combo dit **quand les pièces sont réunies**. Les deux ne se
rencontrent jamais dans un même nombre :

```
Baron Do Mf Things   Mindsplitter    borne = 5     assemblage T6 = 0,2585
Endless Jinx         Stacked Deck    borne = ∞     assemblage T6 = 0,3459
Rumble               Dangerous Duo   borne = 5     assemblage T6 = 0,6002
```

Une borne de 5 atteinte 26 % du temps **ne fait pas 1,3 exécution**. `maxUses` garde sa
colonne et reste un entier ; la probabilité vit ici avec un champ `target` pour que le lecteur
pose les deux côte à côte lui-même.

**49 cartes sur 5 decks** ont un enabler nommé. Les 14 autres dont la borne monte le doivent à
`Flow`, à un retour `self` ou à une permission générale — aucune seconde pièce à réunir, donc
aucune combo, et le code le refuse explicitement.

<a id="tribal"></a>
### `tribal` — dériver les groupes au lieu de les déclarer

Un filtre de l'AST qui vise **son propre camp** en nommant un tag ou un mot-clé désigne le
sous-ensemble du deck que la carte sert. C'est l'appariement qui type déjà la récursion dans
`maxUses`, appliqué à la synergie : un filtre d'un côté, des classifications de l'autre, et
rien de deviné du texte de règles.

Trois restrictions, chacune retirant ce qui **n'est pas** une synergie : `controller: enemy`
(« tuer une unité Mech adverse » vise l'autre côté de la table), un filtre qui ne narrowe que
sur `cardTypeIds` (« une unité amie » nomme la moitié du deck, donc ne distingue rien), et
tout ce qui n'est pas dans l'AST.

**Le chiffre est le résultat** : **62 cartes sur 1 180** portent un tel filtre, sur les tags
`Equipment` (22), `Mech` (14), `Poro` (9), `Bird`/`Cat`/`Dog` (8 chacun), `Teemo`, `Dragon`,
`Sand Soldier`, `Gold`, `Shadow Clone`, `Ivern`, et les mots-clés `hidden` (10), `temporary`
(7), `tank` (1). Que ce soit 62 et non 600 dit que **l'axe tribal est étroit dans ce jeu** —
quatre decks du corpus en portent un.

**Un compte, jamais un score.** Pondérer l'arête « Mech Buddy → Mech » demanderait un poids
qu'aucune règle ne fournit.

<a id="orphelines"></a>
### Un payoff sans bénéficiaire : deux cas, et confondre les deux accuse à tort

Un groupe vide fait tomber la combo entière dans `disjointGroups()`. Le payoff sortirait donc
en silence, alors que « ce deck tient une carte qui ne sert à rien » est justement ce qu'on
veut savoir. Il sort par l'autre porte : `orphan`, `selfSupplied`, la demande exprimée, et
**aucun `byTurn`** — il n'y a pas de probabilité quand il n'y a rien à réunir, et en inventer
une (0 ? `null` ?) ferait passer un fait de construction pour une mesure.

Mais **il y a deux raisons de n'avoir aucun bénéficiaire dans le deck, et une seule est un
défaut** :

| | `orphan` | `selfSupplied` | Ce que ça dit |
|---|---|---|---|
| Le deck a oublié la tribu | `true` | `false` | Défaut de construction : le payoff attend des cartes que la liste ne porte pas |
| La carte fabrique ses bénéficiaires | `false` | `true` | Rien à signaler : les jetons ne sont pas des cartes |

`Zed, Without a Sound` est le second cas, et il a d'abord été rangé dans le premier. Il
demande des `Shadow Clone`, le corpus n'en contient **aucun** — parce que ce sont des
**jetons** que Zed crée lui-même en conquérant. La règle **180** le dit : « Tokens are Game
Objects created by spells and abilities during play » ; ils ne sont jamais des cartes de deck,
donc leur absence du corpus est normale et non une lacune.

Le CardAst porte le tag du jeton dans son nœud `create_token`, donc la distinction est
**dérivée** et non devinée. Sur le corpus : **1 payoff auto-fourni, 0 orpheline réelle** — le cas orphelin n'est couvert que par la fixture.

<a id="paire-par-defaut"></a>
## La combo par défaut décrit la règle, pas le deck

Elle couvre 14 des 22 listes et la retirer les rendrait muettes — mais sa faiblesse est
mesurable, et la voici : **Shen, Rumble et Lee Sin sortent tous exactement 0,4521 au T6**, et
Vex, Lux Infinite Combo et Vi tous 0,7937. Trois decks qui ne se ressemblent en rien donnent
le même nombre, parce que la paire champion × gear décrit l'association de **103.2.a** et non
la construction.

C'est pourquoi elle porte `source: default` plutôt que de se faire passer pour une synergie du
deck, et pourquoi les combos `tribal` et `recursion` s'ajoutent à côté d'elle sans la
remplacer.

5 decks restent muets sur les 22 : ils n'ont ni gear en main deck, ni payoff tribal, ni
enabler de récursion nommé. Le KPI se tait, et c'est la réponse juste.
