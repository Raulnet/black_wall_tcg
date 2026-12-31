# La synthèse d'une campagne de simulations — format `3.8`

<a id="synthese"></a>

Une synthèse est tout ce qu'une [campagne](campaign.md) garde de ses parties : des comptes, et rien de brut. Ce document dit
ce que chaque compte veut dire et par quoi il se divise. Le moteur compte [une partie](README.md#les-comptes-d-une-partie),
puis additionne [toutes celles d'une campagne](README.md#une-campagne). Né avec la fiche
[cyberpunk E14/1.2](../../../../../docs/tasks/cyberpunk/E14-simulations/1.2-la-synthese-et-ses-comptes.md), sur
l'[ADR 0897](../../../../../docs/adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)
et l'[ADR 0900](../../../../../docs/adr/0900-les-simulations-ont-un-hasard-par-source-des-variantes-imposees-et-une-synthese-par-adversaire-position-et-main.md).

<a id="versions"></a>
**La version courante est `3.8`**, et le moteur écrit la plus petite qui porte ce qu'il a compté : `3.8` quand la configuration demande `gains`, sinon `3.7` quand elle demande `after`, sinon `3.6` quand elle demande `journeys`, sinon `3.5` quand elle demande `units`, sinon `3.4` quand elle nomme des `plays`, sinon `3.3` quand elle demande `rival_plays`, sinon `3.2` quand elle demande `counters`, sinon `3.1` quand elle demande `starts`, sinon `3.0` quand elle demande `combos`, sinon
`1.2` quand un siège cherche, sinon `1.1`, à l'octet ce qu'elle était avant. De `1.0` à `1.3`, chacune est la précédente plus une clef facultative : ce qu'une synthèse plus
ancienne portait s'y lit aux mêmes clefs, au même sens. **La `2.0` et la `3.0` sont majeures**, pour `combos` seulement ; toutes les autres clefs y gardent le leur
([ADR 0911](../../../../../docs/adr/0911-une-structure-versionnee-est-compatible-ou-change-de-version-majeure.md)). **Ce numéro n'est pas
[celui du contenu HTTP](http.md#contrat)**, qui monte pour lui-même : un contenu `3.8` rend une synthèse `1.1` à qui ne demande ni recherche ni `combos`.

<a id="une-seule-part"></a>
**Une version n'est pas la liste de ce qu'une synthèse porte.** `3.6`, `3.7` et `3.8` ajoutent chacune une clef facultative, et chacune se demande seule : une campagne qui demande `gains` sans `journeys` est au `3.8`, sans parcours. Le numéro dit la plus haute part demandée, les clefs présentes disent lesquelles. La `3.7` fait exception : elle se demande [avec `journeys`](../playbook/README.md#suite-break).

| Version | Ce qu'elle ajoute | Écrite |
|---|---|---|
| `3.8` | sur une chaîne de [`combos`](combos.md), [ce qu'elle rapporte](combos.md#gains) : huit sommes, le gain du siège et celui de l'autre pour les €$, les cartes reçues, les Gigs et la Power | quand la configuration demande `gains`, et `combos` avec elle, quoi qu'elle demande d'autre ([E18/2.5](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.5-le-releve-de-ce-qu-une-chaine-rapporte.md#livree)) |
| `3.7` | `after` sur `interrupted`, dans `starts` et dans `journeys` : [la suite d'un BREAK](../playbook/README.md#suite-break), le nouveau plan ouvert et l'ancien rejoint | sinon, quand la configuration demande `after`, et `journeys` avec elle ([E18/2.2](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.2-le-releve-de-la-suite-d-un-break.md#livree)) |
| `3.6` | dans [`combos`](combos.md), à côté de `chains`, `journeys` : [le parcours](../playbook/README.md#parcours) de chaque siège, la suite des plays nommés qu'il a joués dans une partie | sinon, quand la configuration demande `journeys`, et `combos` avec elle ([E18/2.1](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.1-le-releve-du-parcours.md#livree)) |
| `3.5` | le nombre d'Units qui peuvent attaquer et les vols possibles : `attackUnits` et `possibleSteals` à chaque tour de [`values`](#values), [quatre gains](combos.md#units) sur une chaîne, [deux retraits](counters.md#units) sur un counter | sinon, quand la configuration demande `units`, avec `values` ou `combos` ([E17/2.10](../../../../../docs/tasks/cyberpunk/E17-playbook/2.10-le-releve-des-units-et-des-vols-possibles.md#livree)) |
| `3.4` | dans les `chains` du deck étudié, [les plays nommés](combos.md#nommer) : leur ligne marquée `named`, écrite quelle que soit sa value, qui peut avoir zéro partie, comme ses débuts | sinon, quand la configuration porte `plays`, et `combos` avec elle ([E17/2.4](../../../../../docs/tasks/cyberpunk/E17-playbook/2.4-les-plays-nommes-a-une-campagne.md#livree)) |
| `3.3` | `counter` sur chaque issue de [`starts`](combos.md#ligne-issue), [le contre](combos.md#contre) : ce que l'adversaire a joué pendant ce temps, et celles de ses cartes qui ont fait un counter | sinon, quand la configuration demande `rival_plays`, et `combos`, `starts` et `counters` avec elle ([E17/2.2](../../../../../docs/tasks/cyberpunk/E17-playbook/2.2-le-releve-du-contre.md#livree)) |
| `3.2` | dans [`combos`](combos.md), [les counters](counters.md#ligne) : `countersLimit`, une liste `counters` à côté de `chains`, et `counters` sur une chaîne ([E17/1.5](../../../../../docs/tasks/cyberpunk/E17-playbook/1.5-le-contrat-d-un-counter.md#livree)) | sinon, quand la configuration demande `counters`, et `combos` avec elle ([E17/2.9](../../../../../docs/tasks/cyberpunk/E17-playbook/2.9-le-releve-des-counters.md#livree)) |
| `3.1` | [`starts`](combos.md#issues), les issues des débuts, dans `chains` ([E17/2.1](../../../../../docs/tasks/cyberpunk/E17-playbook/2.1-le-releve-des-issues-d-un-debut.md#livree)) | sinon, quand la configuration demande `starts`, et `combos` avec elle |
| `3.0` | dans [`combos`](combos.md), les [chaînes](combos.md#chaine) à la place des combos : `chains`, dont chaque ligne porte ses `links` et ses `opens`, remplace `graph` et `outside` ([E17/2.8](../../../../../docs/tasks/cyberpunk/E17-playbook/2.8-le-releve-des-liens-reels.md#livree)) ; `search` y est aussi si un siège cherche | sinon, quand la configuration demande `combos` |
| `2.1` | [`starts`](combos.md#issues), les issues des débuts, dans `combos` ; le schéma la garde pour [leur exemple](starts-example.json) | jamais : elles sont comptées sur les chaînes, en `3.1` |
| `2.0` | dans [`combos`](combos.md), `limit` compte [toutes les longueurs ensemble](combos.md#limite), aucune combo sans value n'est écrite que comme début, et `outside` n'est là que demandée | plus jamais ; l'API, l'écran et [l'index](combos.md#definitions) lisent celles qu'une base porte encore |
| `1.3` | [`combos`](combos.md), les suites de cartes des deux sièges, `limit` de chaque famille et de chaque longueur | plus jamais ; de même |
| `1.2` | [`search`](#recherche), les comptes de la recherche | sinon, quand un siège cherche |
| `1.1` | [`values`](#values), que la [configuration](campaign.md#synthese) les demande ou non | sinon |
| `1.0` | — | plus jamais ; la garde relit celles qu'une base porte encore |

- **Le schéma** : [`CampaignSynthesis.schema.json`](../../Resources/Schema/CampaignSynthesis.schema.json).
- **La garde** : [`Simulation/CyberpunkCampaignSynthesis`](../../Simulation/CyberpunkCampaignSynthesis.php), qui tient la forme,
  [l'ordre des lignes](#comparer), [les sommes](#sommes) et l'accord avec la configuration.
- **L'exemple** : [`synthesis-example.json`](synthesis-example.json), écrit à la main. Ses nombres sont inventés et ses parties
  s'arrêtent au tour 2 ; il répond à la configuration ci-dessous, 1 liste × 2 graines × 4 variantes, soit 8 parties.

```json
{
  "format": "1.0",
  "deck": "yyr_river",
  "opponents": {"lists": ["hanako_control_bbg"]},
  "behaviours": {"deck": "baseline", "opponent": "baseline"},
  "seeds": 2,
  "variants": [
    {"deckHand": "keep", "opponentHand": "keep", "first": "deck"},
    {"deckHand": "mulligan", "opponentHand": "keep", "first": "deck"},
    {"deckHand": "keep", "opponentHand": "keep", "first": "opponent"},
    {"deckHand": "mulligan", "opponentHand": "keep", "first": "opponent"}
  ],
  "synthesis": ["actions", "measures", "opening_hand", "variants", "values"],
  "threads": 1
}
```

<a id="regles"></a>
## Quatre règles de lecture

- **Tout se lit du deck étudié** : ses victoires, ses choix, ses mesures, sa main. L'adversaire est le contexte. **Sauf
  [`values`](#values), [`search`](#recherche) et [`combos`](combos.md)**, qui comptent les deux sièges et les nomment.
- **Des comptes, jamais un pourcentage** : chaque compte est écrit à côté de ce qui le divise, et aucun échantillon n'est
  écarté parce qu'il est petit.
- **`wins` compte les victoires, et une égalité n'en est pas une** : les défaites sont `games − wins − draws`.
- **Une ligne absente compte zéro**, et une partie de la synthèse que la configuration ne demande pas vaut `null` — `values`, `combos`, et
  `search` quand aucun siège ne cherche, n'ont alors pas de clef. Une suite de `combos` absente n'est pas zéro : [la limite](combos.md#limite) a pu l'écarter. Aucun objet vide (`{}`) n'est écrit : la base le relirait comme une liste.

<a id="forme"></a>
## Par signature, puis par position

| Clef | Ce qu'elle compte |
|---|---|
| `games` | les parties de la campagne |
| `opponents[]` | une ligne par signature adverse, avec les listes (`lists`) qui l'ont représentée : leur nombre dit contre combien de listes elle est mesurée |
| `opponents[].first`, `.second` | les parties où le deck étudié a joué premier, ou second (règle 7.5), toujours écrites toutes les deux |
| `opponents[].variants` | [les variantes d'une même graine](#variantes), qui croisent les deux positions |
| `opponents[].values` | quand la configuration la demande : [les values des deux sièges](#values), par variante et par position |

Une position porte :

| Compte | Ce qu'il compte | Se divise par |
|---|---|---|
| `games` | les parties jouées à cette position contre cette signature | `games` de la campagne |
| `wins` | celles que le deck étudié a gagnées | `games` de la position |
| `draws` | celles qui ont fini à égalité (règles 1.13.1, 1.17.1) | `games` de la position |

Et, quand un siège cherche, [`search`](#recherche) ; quand la configuration la demande, [`combos`](combos.md), qui a son document.

**Une position additionne toutes les variantes de la campagne** : son taux de victoire mêle les mains gardées et les mains
changées que la configuration impose. Le taux d'une variante seule est dans [`variants`](#variantes).

<a id="actions"></a>
## `actions` — les choix, par tour, par genre et par carte

**Un choix** est une réponse du deck étudié à une demande du moteur. Une réponse que la variante impose — un mulligan, le premier
joueur — n'est pas un choix : elle n'est ni offerte ni choisie. Une demande qui n'offrait qu'une réponse compte comme une autre :
un taux de sélection de 100 % peut dire qu'il n'y avait rien d'autre à faire.

| Compte | Ce qu'il compte | Se divise par |
|---|---|---|
| `actions[].turn` | le tour de la partie, compté pour les deux joueurs comme `turn` de [l'état](state.md#racine) ; `0` est la mise en place | — |
| `actions[].games` | les parties qui ont atteint ce tour ; celles du tour 0 sont toutes celles de la position | `games` de la position |
| `actions[].wins` | celles que le deck étudié a gagnées | `games` du tour |
| `kinds[].offered` | les choix de ce tour où ce genre était offert, une fois par choix quel que soit le nombre d'actions de ce genre | — |
| `kinds[].chosen` | les choix où ce genre a été pris | **le taux de sélection** : `offered` ; **la fréquence** : `games` du tour |
| `kinds[].games` | les parties où il a été pris au moins une fois pendant ce tour | `games` du tour |
| `kinds[].wins` | celles que le deck étudié a gagnées | `games` du genre |
| `cards[].offered`, `.chosen`, `.games`, `.wins` | les mêmes, pour ce genre avec cette carte | les mêmes, sur la ligne de la carte ; la fréquence par `games` du tour |

Tous les tours atteints par une partie au moins sont écrits, de 0 au dernier ; un genre ou une carte ne l'est que s'il a été
offert. `offered` et `chosen` s'additionnent d'un tour à l'autre ; `games` et `wins` non, la même partie pouvant y être plusieurs
fois. Entre les cartes d'un genre, seul `chosen` s'additionne : un même choix peut offrir deux cartes.

**La carte d'un genre** :

| Genres | La carte |
|---|---|
| `sell_for_turn`, `call_legend`, `react_call_legend`, `play_unit`, `play_gear`, `play_program`, `react_play_program`, `play_legend`, `go_solo`, `block` | celle que l'action désigne ; pour `play_gear`, le Gear et non son porteur |
| `attack` | l'attaquant, jamais la cible |
| `activate`, `react_activate` | celle dont la ligne est activée |
| `apply_effect`, `decline_effect`, `choose_targets`, `choose_no_target`, `choose_option`, `choose_number`, `resolve_effect`, `apply_replacement` | la source de l'effet, jamais ce qu'il vise |
| `go_first`, `go_second`, `keep_hand`, `use_mulligan`, `roll_gig`, `steal_gig`, `pass_turn`, `end_react_step` | aucune : `cards` est vide |

<a id="mesures"></a>
## `measures` — les quatre mesures

Chacune est une somme sur les parties de la position. `total` se divise par `games` de la position, `inWins` — la part faite dans
les parties gagnées — par ses `wins` : les deux moyennes se comparent.

| Mesure | Ce qu'elle additionne |
|---|---|
| `powerPlayed` | la Power imprimée (règle 3.17.4) de chaque Unit, Legend et Gear que le deck étudié **joue**, par une action, {Go Solo} ou un effet ; un Gear compte parce que son porteur en hérite (3.17.3.1), un Program n'en a pas |
| `eddiesSpent` | les €$ que le deck étudié paie (règle 11.11), pour jouer, appeler, activer, ou pendant un effet (« you may pay N €$ »), avec un Eddie ou une Legend ; une carte jouée « for free » n'en paie aucun |
| `rivalPowerDefeated` | la Power imprimée de chaque Unit adverse vaincue (règle 11.6), une Legend du field comprise (4.2.1), et celle des Gears qui partent au trash avec elle (11.6.3), quelle que soit la cause ; un Gear vaincu seul, ou une Unit partie autrement, ne compte pas |
| `gigsStolen` | les Gigs que le deck étudié vole (règle 11.5), par une attaque ou par un effet ; un échange n'est pas un vol (6.7.2) |

La Power est l'imprimée des deux côtés : ce que l'un pose et ce que l'autre élimine se comparent, sans les bonus d'un instant.

<a id="main"></a>
## `openingHand` — la main de départ, à trois grains

Les mêmes parties rangées de trois façons :

| Grain | Une ligne par |
|---|---|
| `hands` | main exacte : ses six cartes, un exemplaire par entrée, dans l'ordre de leurs clefs |
| `presence` | carte présente, en un exemplaire ou plus |
| `shapes` | forme : combien d'Units, de Gears et de Programs (règle 4.1), les trois faisant six |

Une Legend n'y est jamais : le deck d'où la main est piochée (7.9.1) n'en contient aucune (7.3).

Chaque ligne porte trois sorts, chacun avec ses parties et ses victoires, `wins` se divisant par `games` du même sort :

| Sort | Les parties où cette main |
|---|---|
| `kept` | a été distribuée et gardée |
| `mulliganed` | a été distribuée et changée (règle 7.9.3) : ses victoires sont celles d'une **autre** main |
| `received` | est arrivée par le mulligan |

- **La main avec laquelle on gagne** : `kept` et `received` ensemble, les mains jouées.
- **Garder ou changer cette main** : `kept` contre `mulliganed`, la même main de départ. Les deux échantillons viennent des mêmes
  départs quand la campagne impose les deux cas ; sinon, c'est le comportement qui les a séparés.
- **`presence` ne s'additionne pas** : une main y est autant de fois qu'elle a de cartes différentes.

**Une main exacte est rare**, et la synthèse grandit avec elles : tirées au hasard dans neuf listes de référence, 1 000
graines gardées et changées donnent environ 1 900 mains différentes par signature et par position, et 10 000 graines de 10 000 à
19 000. Elles font l'essentiel d'une synthèse ([sa taille](speed.md#taille)).

<a id="garder-changer"></a>
### L'écart entre garder et changer une main

Il se lit d'une ligne de `shapes`, de `hands` ou de `presence`, donc par signature adverse et par position :

```text
opponents[S].first.openingHand.shapes[units, gears, programs]     # .second pour l'autre position
  échantillon = kept.games, égal à mulliganed.games
  écart       = mulliganed.wins − kept.wins                       # positif : la main changée a gagné plus souvent
```

- **Ce qu'il faut à la campagne** : `opening_hand` dans `synthesis`, et des variantes qui vont par deux, l'une avec `deckHand: keep`, l'autre avec
  `mulligan`, tout le reste pareil et rien à `null`. Les huit variantes le font. Chaque départ est alors joué des deux façons, et les deux
  positions ont autant de parties.
- **`received` n'y entre pas** : ses parties sont déjà dans `mulliganed`, rangées sous la main distribuée et non sous la main reçue.
- **`kept.games` compte des parties, pas des mains distribuées.** La même main sert contre chaque liste et dans chaque cas de mulligan
  adverse : avec les huit variantes, une forme distribuée par `m` graines a `m × lists × 2` parties gardées à une position. C'est `m` qui dit combien de
  mains sont derrière l'écart ; il se publie avec lui.
- **Ce qu'il ne dit pas** : combien de départs ont basculé dans chaque sens. [`gaps`](#variantes) le dit, toutes mains ensemble ; par main,
  la synthèse n'en porte que le solde.

[Une lecture sur neuf listes](../../../../../docs/tasks/cyberpunk/E14-simulations/3.2-les-huit-variantes-d-une-graine.md#mesures).

<a id="variantes"></a>
## `variants` — l'écart entre les variantes d'une même graine

**Un départ** est une graine contre une liste ; chaque variante le rejoue. Une variante s'écrit avec ses trois clefs de
[la configuration](campaign.md#variantes) et la `position` que le deck étudié y a eue, que `first: null` laisse à la partie.

| Compte | Ce qu'il compte | Se divise par |
|---|---|---|
| `results[].games` | les parties de cette variante à cette position | les départs : `lists` × `seeds` |
| `results[].wins`, `.draws` | celles gagnées, celles à égalité | `games` de la ligne |
| `gaps[].pairs` | les départs joués dans `from` et dans `to` à ces positions | les départs |
| `gaps[].bothWon`, `.neitherWon` | ceux dont le résultat est le même : gagnés dans les deux, dans aucune | `pairs` |
| `gaps[].fromOnly`, `.toOnly` | ceux que la variante change : gagnés dans l'une et pas dans l'autre | `pairs` |

`toOnly − fromOnly`, divisé par `pairs`, est ce que `to` gagne sur `from`. Chaque paire de variantes est écrite une fois, `from`
étant la première dans [l'ordre des lignes](#comparer) ; huit variantes imposées en font vingt-huit. Deux variantes qui ne diffèrent que
par `first` disent ce que vaut de commencer : c'est pourquoi `variants` est à côté des positions et non dedans.

<a id="recherche"></a>
## `search` — ce que les recherches ont estimé

Écrite quand un siège au moins se comporte en [`mcts`](README.md#mcts), sans que la configuration la demande. Dans chaque position, un objet par siège, `null`
pour celui qui ne cherche pas ; la position reste celle du **deck étudié**, l'adversaire ayant l'autre. Chaque siège se lit de son propre point de
vue : un tirage gagné l'est par le siège qui cherche.

```json
"search": {
  "deck": {
    "requests": [{"request": "optional_effect", "decisions": 3, "playouts": 600, "unfinished": 0}, …],
    "choices": [{"turn": 4, "kind": "attack", "card": "secondhand-bombus",
                 "chosen": {"decisions": 2, "playouts": 260, "won": 143, "drawn": 0, "estimates": 11010},
                 "rejected": {"decisions": 2, "playouts": 90, "won": 41, "drawn": 0, "estimates": 9100}}, …],
    "optionalEffects": [{"card": "viktor-vektor-sit-down-and-relax",
                         "applied": {"chosen": {…}, "rejected": {…}}, "declined": {"chosen": {…}, "rejected": {…}}}]
  },
  "opponent": null
}
```

**Une décision cherchée** est une réponse que la recherche a choisie. Une réponse imposée par la variante, ou la seule offerte, n'est pas cherchée :
elle est dans [`actions`](#actions) et pas ici.

| Compte | Ce qu'il compte | Se divise par |
|---|---|---|
| `requests[].decisions` | les décisions cherchées pour ce genre de demande | — |
| `requests[].playouts` | leurs tirages, toutes actions réunies | `decisions` : le budget |
| `requests[].unfinished` | ceux que le moteur a arrêtés sans vainqueur, comptés en nulles | `playouts` |
| `choices[]` | une ligne par tour, genre et carte de l'action **choisie**, le grain d'`actions` | — |
| `optionalEffects[]` | par carte, tous tours réunis : l'effet appliqué (`applied`, une action `apply_effect`) ou refusé (`declined`, `decline_effect`) | — |
| `.chosen` | l'action choisie | — |
| `.rejected` | [la meilleure écartée](#ecartee) des mêmes décisions | — |

<a id="estimation"></a>
**Une estimation** est la part de tirages gagnés par une action au moment de décider, une nulle valant une demi-victoire. C'est une lecture de la
recherche à ce budget, **jamais un taux de victoire** : `wins` et `games` le donnent.

| Compte | Ce qu'il compte | Se divise par |
|---|---|---|
| `decisions` | les décisions où cette action a eu un tirage au moins | — |
| `playouts` | ses tirages | — |
| `won`, `drawn` | ceux gagnés, ceux à égalité ou arrêtés | `playouts` |
| `estimates` | l'estimation de chaque décision en dix-millièmes, arrondie au plus proche, additionnées | `decisions` : **l'estimation moyenne** |

La moyenne se lit sur `estimates`, pas sur `won` : la recherche donne plus de tirages à une action qui gagne, et `won ÷ playouts` laisserait
quelques décisions faciles peser plus que toutes les autres. Aucune moyenne n'est stockée : tout s'additionne d'une partie et d'une campagne à l'autre.

<a id="ecartee"></a>
**La meilleure écartée est la plus essayée des autres**, la règle par laquelle l'action jouée a été choisie. Une action sans tirage n'en est jamais une :
les exemplaires d'une même carte ne font qu'une action ([ADR 0921](../../../../../docs/adr/0921-mcts-cherche-a-1-000-tirages-au-plateau-et-200-en-campagne-reunit-les-exemplaires-en-main-et-une-legend-face-cachee-n-a-pas-de-classification.md)), et une décision
qui n'offrait qu'eux n'a pas d'écartée. `rejected.decisions` est alors plus petit que `chosen.decisions` ; à zéro, il n'y a pas d'estimation.

<a id="grain"></a>
**Ce que ce grain ne dit pas** : la cible d'une attaque ou d'un effet, le porteur d'un Gear, l'option, le nombre ou le Gig choisi, et la ligne de la
carte dont l'effet vient quand elle en a plusieurs. L'action écartée n'est pas nommée, et peut avoir le même genre et la même carte que la choisie : deux cibles
d'une même attaque ; pour `choose_targets`, c'est la règle.

**Sa taille est bornée** par les tours, les genres et les cartes des deux decks, pas par le nombre de parties : [la mesure](speed.md#taille-recherche).

<a id="values"></a>
## `values` — les values des deux sièges, tour par tour

Ce que chaque siège possède à la fin de chaque tour de la partie, en comptes bruts. Ce qu'une value veut dire, sa référence et les règles
derrière elle sont dans [le dossier des values](../values/README.md#values) ; cette partie-ci n'en porte que les relevés
([ADR 0909](../../../../../docs/adr/0909-les-values-se-situent-contre-leur-reference-la-courbe-fait-foi-et-un-combo-a-les-siennes.md),
[ADR 0910](../../../../../docs/adr/0910-les-values-de-cyberpunk-se-relevent-a-la-fin-du-tour-quatre-entrent-dans-la-courbe-agregee.md)).

```json
{
  "variant": {"deckHand": "keep", "opponentHand": "keep", "first": "deck", "position": "first"},
  "games": 2,
  "deck": {"ownTurnEnd": [{"turn": 1, "games": 2, "eddies": {"sum": 3, "squares": 5}, …}], "rivalTurnEnd": […]},
  "opponent": {"ownTurnEnd": […], "rivalTurnEnd": [{"turn": 0, "games": 2, …}]}
}
```

| Clef | Ce qu'elle dit |
|---|---|
| `values[].variant` | la variante, et la `position` du **deck étudié**, comme dans [`variants`](#variantes) : l'adversaire a l'autre |
| `values[].games` | les parties de cette variante à cette position |
| `.deck`, `.opponent` | le siège relevé, toujours écrits tous les deux |
| `.ownTurnEnd[]` | les relevés pris à la fin de **son propre** tour ; ce sont eux que la courbe d'un joueur suit |
| `.rivalTurnEnd[]` | ceux pris à la fin du tour **adverse** qui suit : ce que l'adversaire a défait |
| `[].turn` | [le tour du joueur relevé](#le-tour), jamais celui de la partie |
| `[].games` | les parties où ce moment est arrivé : l'échantillon des relevés de la ligne |

**Un relevé** est un entier par partie. La ligne en porte `sum`, la somme, et `squares`, la somme des carrés, chaque partie étant élevée au
carré **avant** d'être additionnée : une partie seule vaut `{"sum": x, "squares": x²}`, et une campagne additionne. Avec `games`, c'est tout ce
qu'il faut pour la moyenne, l'écart entre les parties et la marge d'erreur, que la synthèse n'écrit pas :
[la lecture des values](../values/README.md#lecture) les calcule.

| Relevé | Ce qu'il compte, pour le siège | Il sert à |
|---|---|---|
| `eddies` | les €$ qui ont pu payer pendant le tour qui finit : payés, plus ceux qui peuvent encore payer | [`value_resource`](../values/README.md#value-resource) |
| `cardsReceived` | les cartes arrivées en main depuis le début de la partie | [`value_card`](../values/README.md#value-card) |
| `handSize` | les cartes en main | la courbe du détail |
| `attackPower` | la Power des Units que rien n'empêchait d'attaquer pendant le tour qui finit, celle avec laquelle elles attaquent ou attaqueraient | [`value_power`](../values/README.md#value-power) |
| `attackUnits`, `possibleSteals` | demandés par `units` : combien d'Units font cette Power, et [les Gigs qu'elles peuvent voler](../values/README.md#units), un plafond ; absents sinon | aucune value |
| `gigs` | les Gigs du joueur | les trois values des Gigs |
| `gigsInPlay` | les Gigs des deux joueurs | [`value_gig_share`](../values/README.md#value-gig-share) |

- **Quand** : les effets de fin de tour résolus (règle 8.16.1), avant le tour suivant (8.18). Les €$ qu'une carte redresse en fin de tour
  comptent donc.
- **`attackPower` compte une Unit qu'elle attaque ou non, et qu'elle ait une cible ou non**, une fois. Un bonus « while attacking » y est donc
  toujours ; un bonus « while fighting », qui tient à l'Unit combattue, n'y est jamais.
- **Un bonus que l'{Attack} d'une Unit lui donne à elle-même suit sa condition du moment**, qu'elle ait attaqué ou non : il s'ajoute quand elle est
  remplie et se retire quand elle ne l'est plus, même si le jeu, lui, garde « this turn » le bonus reçu. Il compte une fois. Un bonus {Attack}
  qui demande un choix, un coût ou une carte révélée ne compte qu'une fois reçu.
- **`attackPower` n'est pas une photo** : elle se note pendant le tour. À `rivalTurnEnd`, le tour qui finit est celui de l'adversaire, et on
  n'attaque que pendant sa propre phase principale (9.2) : elle y vaut **0**, ce qui ne veut pas dire que le field est vide.
- **Un tour que la partie n'a pas fini n'a pas de relevé.** Une victoire en cours de tour ne laisse rien pour ce tour-là ; `games` descend
  donc d'une ligne à l'autre, et les derniers tours ne décrivent que les parties longues.
- **« Tous les matchs »** et « cette position, toutes variantes » n'y sont pas : ce sont des sommes de lignes, `games`, `sum` et `squares`
  s'additionnant chacun de son côté.
- **La courbe d'un deck** se lit sur la variante où rien n'est imposé, quand la campagne la joue ; « main gardée » et « main changée » se
  comparent d'une ligne à l'autre.

<a id="le-tour"></a>
### Du tour d'un joueur au tour de la partie

[`actions`](#actions) compte les tours des deux joueurs ensemble ; `values` compte ceux du joueur relevé, son 1er, son 2e. Pour son tour `t`, le
tour de la partie est :

| Le joueur relevé | `ownTurnEnd` | `rivalTurnEnd` |
|---|---|---|
| joue premier | `2t − 1` | `2t` |
| joue second | `2t` | `2t + 1` |

**Un tour `0` n'existe que dans un cas** : `rivalTurnEnd` de celui qui joue second, à la fin du premier tour de la partie, avant qu'il ait
joué. Les deux sièges sont relevés à la même fin de tour : `deck.ownTurnEnd[1]` fait face à `opponent.rivalTurnEnd[0]` quand le deck étudié
joue premier. [`SynthesisValues::gameTurn()`](../../Simulation/SynthesisValues.php) fait la conversion.

<a id="comparer"></a>
## Comparer deux synthèses

**Une ligne se nomme par son contenu, jamais par son rang**, et chaque compte a donc un chemin à lui :
`opponents[bbg].first.actions[1].kinds[roll_gig].chosen`. Deux synthèses se comparent chemin par chemin, un chemin absent
valant zéro ; [`SynthesisRows::counts()`](../../Simulation/SynthesisRows.php) les rend.

| Liste | Ce qui nomme une ligne |
|---|---|
| `opponents` | `signature` |
| `actions` | `turn` |
| `kinds` | `kind` |
| `cards`, `presence` | `card` |
| `hands` | `hand` |
| `shapes` | `units`, `gears`, `programs` |
| `results` | `variant` : `deckHand`, `opponentHand`, `first`, `position` |
| `gaps` | `from`, puis `to` |
| `values` | `variant`, comme `results` |
| `ownTurnEnd`, `rivalTurnEnd` | `turn` |
| `requests` | `request` |
| `choices` | `turn`, puis `kind`, puis `card` |
| `optionalEffects` | `card` |
| `suites` | `cards`, dans l'ordre où elles ont été jouées |
| `others` | `length` |

<a id="cote-a-cote"></a>
**Côte à côte** ([`SynthesisComparison`](../../Simulation/SynthesisComparison.php), `GET …/simulation-campaigns/comparison?one=1&other=2`) : `counts`, chaque chemin de l'une ou
de l'autre et ses deux comptes, `"games": [3000, 200]`.

- **Ni écart, ni pourcentage** : deux campagnes n'ont pas forcément autant de parties, et ce qui divise un compte est sous un autre chemin de la même
  réponse. Aucune des deux n'est la référence.
- **`notCompared` nomme ce qui n'y est pas** : une partie que l'une seule a comptée — `actions`, `measures`, `openingHand`, `variants`, `values`, `search.deck`, `search.opponent` —, qu'un zéro ferait
  mentir ; et toujours `openingHand.hands`, les mains exactes, neuf dixièmes d'une synthèse et presque toutes dans une seule. Elles se lisent dans chaque
  campagne.
<a id="cote-a-cote-combos"></a>
- **Les combos ne sont jamais dans `counts`** : une position en porte des centaines de lignes, et une suite que l'une n'a pas écrite n'est pas à zéro. `notCompared` nomme `combos` si l'une seule les a comptées, ou
  si leurs `points` diffèrent, ou si l'une a compté des chaînes et l'autre des [combos](combos.md#graphe) ; sinon, elles se lisent [une position à la fois](campaign.md#api-combos) dans chaque campagne, et l'écran met côte à côte celles que les deux écrivent.
- Les configurations peuvent différer en tout : la réponse les porte, à qui lit de juger. Une campagne sans synthèse, ou d'un autre jeu, est refusée.

**Les lignes sont dans l'ordre de leurs noms**, partie par partie : `null` d'abord, un entier par sa valeur, une chaîne par ses
octets. La même configuration et la même graine rendent ainsi la même synthèse à l'octet, quel que soit l'ordre dans lequel les
parties ont fini.

<a id="sommes"></a>
## Les sommes que la garde tient

- Les positions font `games` de la campagne ; chaque signature a une partie par liste, par graine et par variante.
- Le tour 0 compte toutes les parties de la position ; aucun tour n'en compte plus que le précédent.
- `chosen` ne dépasse pas `offered` ; les cartes d'un genre sont choisies autant de fois que lui.
- Dans `hands` comme dans `shapes`, `kept` + `mulliganed` fait les parties et les victoires de la position, et `kept` + `received`
  aussi ; chaque ligne de `presence` est la somme des mains qui portent la carte.
- `results` fait les parties, les victoires et les égalités de chaque position ; les quatre issues d'un écart font ses `pairs`.
- Dans `values`, les variantes font les parties de chaque position, et chaque variante a une partie par départ. Les fins de tour se suivent
  depuis le tour 1 de la partie, jamais avec plus de parties que la précédente. À une même fin de tour, les deux sièges ont autant de
  parties et les mêmes `gigsInPlay`, et leurs `gigs` les font. `sum` et `squares` sont ceux d'un entier par partie.
- Dans `search`, chaque siège qui cherche a ses comptes et l'autre `null`. `choices` a un choix par décision de `requests`, chaque décision le même budget ;
  `optionalEffects` est la somme des choix `apply_effect` et `decline_effect` de la carte ; un siège n'a pas plus de choix cherchés que de choix dans `actions`,
  pour le deck étudié. Les tirages gagnés et nuls ne dépassent pas les tirages, ni une estimation 100 %.
- Dans `combos`, [les siennes](combos.md#gardes), [celles des plays nommés](combos.md#gardes-nommes), [celles du parcours](combos.md#gardes-parcours) et [celles de la suite d'un BREAK](combos.md#gardes-suite) ; dans ses `starts`, [celles des issues](combos.md#gardes-issues) et [du contre](combos.md#gardes-contre) ; dans ses `counters`, [celles des counters](counters.md#gardes). Partout où `units` écrit une clef, [celles des Units](combos.md#gardes-units).
- Le format est `3.8` si la configuration demande `gains` ; sinon `3.7` si elle demande `after` ; sinon `3.6` si elle demande `journeys` ; sinon `3.5` si elle demande `units` ; sinon `3.4` si elle nomme des `plays` ; sinon `3.3` si elle demande `rival_plays` ; sinon `3.2` si elle demande `counters` ; sinon `3.1` si elle demande `starts` ; sinon `3.0` si elle demande `combos` ; sinon `1.2` si un siège cherche ; sinon `1.1`, ou `1.0` si la configuration ne demande pas `values`.
- Une partie de la synthèse est écrite si la configuration la demande, et seulement alors.

Elle ne relit ni le type d'une carte ni la signature d'une liste : cela demande le corpus.

<a id="hors-du-schema"></a>
## Ce que la synthèse ne porte pas

Ni la configuration, ni la graine, ni les réglages de la machine : ils sont à côté d'elle, sur la ligne `simulation_campaigns`.
