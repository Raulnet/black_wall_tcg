# Les combos d'une campagne — le contrat de la partie `combos`

<a id="combos"></a>

Une combo est une **suite de cartes liées**, jouées tour après tour : *6th Street Recruits*, puis *Royce* un tour plus tard, ou deux, ou trois. Elle appartient à ses cartes, pas à un
deck : **tout deck qui les a y a accès**
([ADR 0915](../../../../../docs/adr/0915-une-combo-appartient-a-ses-cartes-tout-deck-qui-les-a-y-a-acces-son-identite-est-ses-cartes-liees.md)). Une
[campagne](campaign.md) les compte et ne les juge pas : aucun seuil n'en fait une
([ADR 0897](../../../../../docs/adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md),
[ADR 0913](../../../../../docs/adr/0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md),
points 9 à 12, [ADR 0914](../../../../../docs/adr/0914-une-suite-de-combo-ecrit-le-tour-entier-et-les-suites-du-graphe-ont-la-meme-limite-que-les-autres.md),
[ADR 0916](../../../../../docs/adr/0916-l-ecart-entre-deux-cartes-ne-change-pas-une-combo.md)). Ce document
dit ce qui se compte, avec [un exemple entier](#exemple).

**Le moteur n'écrit pas encore cette partie** : c'est la fiche [E15/3.3](../../../../../docs/tasks/cyberpunk/E15-siege-mcts/3.3-les-combos-comptees.md),
qui part d'[ici](#a-ecrire).

- **Le schéma** : [`CampaignCombos.schema.json`](../../Resources/Schema/CampaignCombos.schema.json).
- **L'exemple** : [`combos-example.json`](combos-example.json), deux parties qui se rejouent.

<a id="suite"></a>
## Ce qu'est une combo

**Une combo est une liste de 2, 3 ou 4 cartes, chacune jouée à un tour postérieur à la précédente, la dernière au plus trois tours après la première, où
chaque carte après la première est [liée](#graphe) à au moins une carte d'avant.** Cette liste, dans l'ordre joué, est toute son identité : ni deck, ni siège, ni tours, ni ce
qui a été joué à côté.

| Joué, tour après tour | Combo | Pourquoi |
|---|---|---|
| *6th Street* + Viktor, puis *Royce* + Adam Smasher | `6th Street → Royce` | liées par `gig:street_cred` ; ni Viktor ni Adam Smasher n'est lié à une carte de l'autre tour |
| *6th Street*, un tour d'autres cartes, puis *Royce* | `6th Street → Royce` | la même : [l'écart](#ecart) n'y change rien |
| la première, puis *Zetatech Faceplate* + Meredith | aussi `6th Street → Royce → Zetatech`, `6th Street → Zetatech` et `Royce → Zetatech` | *Zetatech* est liée aux deux ; la suite de trois est une [dérive](#derives) de `6th Street → Royce` |
| *Zetatech*, puis *Dexter*, puis *River Ward* | `Zetatech → Dexter → River Ward` | *River Ward* n'est pas liée à *Dexter*, mais elle l'est à *Zetatech* : une carte d'avant suffit |

- **Une carte par tour.** Si deux cartes d'un même tour sont liées à la suite, ce sont **deux combos**, comptées chacune : *Zetatech*, puis *Dexter*, puis un
  tour avec *Live with the Aftermath* et *River Ward* donne `Zetatech → Dexter → Live with the Aftermath` et `Zetatech → Dexter → River Ward`.
- **L'ordre des tours compte** : `Royce → 6th Street` est une autre combo.
- **Une combo en contient d'autres** : toute partie de ses cartes, prise dans l'ordre et qui est elle-même une combo, est comptée aussi. `6th Street → Zetatech` l'est dans toute partie qui joue
  `6th Street → Royce → Zetatech`.

<a id="ecart"></a>
### L'écart, et la fenêtre de quatre tours

**L'écart est le nombre de tours entre la première carte et la dernière** : 1 quand deux cartes se suivent, 3 au plus. *6th Street* au tour 2 et *Royce* au tour 5 font
`6th Street → Royce`, écart 3 ; *Royce* au tour 6 n'en fait rien. **Quatre cartes ont donc toujours un écart de 3**, une par tour, sans tour sauté ; seules les
combos de deux et de trois cartes peuvent en sauter.

**Un tour sauté** est un tour de la fenêtre où aucune carte de la combo n'est placée. Le siège y a joué autre chose, ou rien.

<a id="depart"></a>
**Une partie compte une combo une fois par siège, à une seule place** :

1. **le premier départ** : le plus petit tour où sa première carte est jouée et d'où toute la combo tient dans la fenêtre ;
2. **de là, chaque carte suivante au premier tour possible.**

Départ, écart, mesures et façon sont ceux de cette place. Elle est unique : la même partie rend la même ligne.

| Joué | Combo | Place comptée |
|---|---|---|
| A au tour 1, A au tour 2, A au tour 3 | `A → A` | tours 1 et 2 |
| A au tour 1, B aux tours 3 et 4 | `A → B` | tours 1 et 3, écart 2 |
| A au tour 1, B au tour 3, A au tour 4, B au tour 5 | `A → B` | tours 1 et 3, écart 2 : le départ prime sur l'écart plus court des tours 4 et 5 |
| *Mantis Blades* aux tours 1, 4 et 5, *River Ward* au tour 6 ([l'exemple](#exemple), rang 1) | `Mantis Blades → River Ward` | tours 4 et 6 : le tour 1 est trop loin |

Une carte jouée deux fois le même tour n'y change rien. **L'écart publié n'est donc pas toujours le plus court de la partie** : dans [la mesure](#mesure), 9 à 14 % des combos
de deux cartes, et 2 à 8 % de celles de trois, sont aussi jouées plus tard dans la même partie avec un écart plus court.

<a id="hors-definition"></a>
**Ce que cette définition laisse dehors** : deux cartes liées jouées le même tour, et jamais à un, deux ou trois tours l'une de l'autre ; deux cartes liées à plus de trois tours l'une de l'autre ; une
combo qui a besoin de deux cartes au même tour, comptée comme deux combos qui ne disent pas qu'elles vont ensemble. [Combien](#liees).

<a id="action"></a>
### Une action est une carte jouée, par son nom

| Compte comme jouée | Règle |
|---|---|
| une carte jouée : Unit, Gear, Program, Legend du Legends area, {Go Solo} | 8.13, 11.7.1, 11.29.1 |
| une carte qu'un effet de son propre siège fait jouer, payée ou « for free » | 11.7.2, 11.7.3 |
| une Legend appelée, par l'action ou par un effet | 8.12, 11.14.1 |
| une capacité activée, sous la carte dont la ligne est activée | 8.14, 10.18 |

- **Le nom seul** : jouer *River Ward* et l'activer s'écrivent pareil. Un Gear s'écrit sans son porteur, un choix fait pendant un effet ne
  s'écrit pas.
- **N'y entrent pas** : vendre (8.11), attaquer (8.15), passer (8.9), et un effet déclenché, que personne ne joue.

<a id="tour"></a>
### Les tours qui comptent

- **Les propres tours du siège** (8.1), [numérotés](synthesis.md#le-tour) 1, 2, 3… Ce qu'il joue pendant le tour adverse, en réaction (9.7 : une Legend
  appelée, un Program {Quick}, un {Blocker}), n'y est pas.
- **Un tour existe si sa Main Phase s'est ouverte** (8.8). Une partie finie avant, au compte des sept Gigs (1.10.1) ou à la pioche (1.14), n'a
  pas joué ce tour. Une partie finie pendant la Main Phase, si.
- **Un tour sans carte compte dans l'écart** comme un autre : il peut être sauté, jamais être le premier ni le dernier d'une suite.

<a id="graphe"></a>
## Le lien entre deux cartes

**Deux cartes sont liées quand l'une fournit une clef que l'autre demande**, au sens de [l'index des interactions](../deck-analyse/interactions.md#lecture).
*6th Street Recruits* fournit `gig:street_cred`, que *Royce: Don't Call Me Simon* demande.

**Le lien se lit sur les deux cartes seules, jamais dans [le graphe d'un deck](../deck-analyse/interactions.md#graphe).** Le graphe d'un deck passe par une clef
commune, et une troisième carte peut y élargir ce que la clef accepte : *Radioport* demande une **Legend** ARASAKA et *Saburo* une **Unit** ARASAKA. Dans
*ola_rrg*, qui a les deux, *Minotaur* (Unit ARASAKA) rejoint donc *Radioport*, qui ne le prend pas. Six liens de cette liste sont dans ce cas, aucun des huit
autres. Une combo qui en dépendrait changerait d'un deck à l'autre.

- **Une caractéristique imprimée ne nourrit que les types que cette demande-là nomme** ; un texte qui agit sur le rival ne nourrit rien ; une demande sur soi
  qu'aucune règle ne nourrit ne lie rien. Pour le reste, ce sont les règles du graphe.
- **Le lien n'a pas de sens** : rien ne dit laquelle se joue d'abord, et une demande « When a friendly Unit… » veut souvent sa carte
  en place avant ce qui la nourrit.
- **Une carte est liée à elle-même** si elle fournit et demande la même clef (*Zetatech Faceplate*, `gig:different_values`) : `Zetatech → Zetatech` est une combo.
- **N'en font pas** : une clef de la famille `rival`, que rien ne fournit, et ce que le règlement seul nourrit, qui ne relie aucune carte.

Sur les 156 cartes du corpus, 1 646 paires sont liées, dont 17 d'une carte avec elle-même, soit 13 % des paires possibles. Un lien dit que les cartes **peuvent**
se servir, pas qu'elles l'ont fait.

<a id="acces"></a>
## Quels decks y ont accès

**Un deck a accès à une combo quand sa liste, Legends et main deck, contient chacune de ses cartes. Un exemplaire de chaque suffit**, même pour une carte qui y est
deux fois. Le sideboard ne compte pas. Rien n'est stocké : la question se pose aux listes le jour où on la lit.

Un exemplaire suffit parce qu'il peut servir à plusieurs tours : une Legend s'active à chacun, un Program peut revenir. Demander autant d'exemplaires que d'apparitions
refuserait à *yyr_river* 505 des 3 206 combos qu'il a jouées [dans la mesure](#mesure), presque toutes par *River Ward*, qu'il a en un exemplaire. En contrepartie, une liste
qui n'a qu'un *Zetatech* a accès à `Zetatech → Zetatech`, qu'elle jouera rarement.

`6th Street → Royce` est accessible à une seule des neuf listes, *yyr_river* ; `Peace Offering → Pepe Najarro` à trois, *hanako_control_bbg*, *ola_rrg* et
*ola_rrg_jackie*.

<a id="hors-graphe"></a>
## Les suites hors du graphe

Une campagne garde aussi les suites les plus jouées **que le graphe ne relie pas** : c'est là qu'une combo imprévue se découvre. Elles ont la même forme, une carte
par tour dans une fenêtre de quatre, la même règle d'[écart](#ecart) et le même nom, leurs cartes ; mais **aucune de leurs cartes n'est liée à une autre**.

- **Ce sont des candidates, pas des combos** : `River Ward → Viktor` y est jouée dans toutes les parties de *yyr_river*, parce que `baseline` appelle ses Legends dans cet
  ordre.
- **Le même écart, pour qu'une candidate et une combo se comparent** : leurs `games` se comptent alors pareil. Il n'y a pas d'explosion, la fenêtre reste
  de quatre tours : de 217 à 377 suites de deux cartes par deck sans écart, 217 à 383 avec ; de 1 194 à 4 226 de trois, 1 910 à 4 960 avec. Les lignes écrites
  restent sous la même limite. En échange, une candidate dit encore plus souvent « deux cartes que ce deck joue beaucoup » : ensemble, elles ont 1,6 à 2,1 fois plus de
  parties, et 79 à 91 des 100 premières paires sont les mêmes avec ou sans.
- **Une suite qui mêle les deux n'est comptée nulle part** : `6th Street → Royce → Johnny Silverhand`, où *Johnny* n'est lié à rien, est la combo `6th Street → Royce` et
  une carte jouée à côté. `6th Street → Royce` est chez les combos, `Royce → Johnny` hors du graphe ; seul l'ensemble des trois se perd.

<a id="limite"></a>
## Les suites écrites, et leur limite

Par signature adverse et par position, pour chaque siège, chaque famille — [`graph`](#suite), les combos, et [`outside`](#hors-graphe) — et chaque longueur,
2, 3 et 4 cartes, la synthèse écrit :

1. **les 100 suites les plus jouées** ;
2. le [début](#derives) de toute suite écrite, même au-delà des 100.

« Les plus jouées » se lit par `games` décroissant, puis dans [l'ordre des lignes](#ligne). Les places qu'une famille ou une longueur n'emplit pas restent vides. Un début
ajouté par le point 2 n'en prend pas, et il est toujours de la famille de sa dérive. **`limit` publie la limite**, un seul nombre pour toutes : `100`.

**`others` publie ce qui n'est pas écrit**, dans chaque famille de chaque siège, une ligne par longueur, même à zéro : `distinct`, le nombre de suites différentes
écartées, et `plays`, la somme de leurs `games`. Un début écrit n'y est pas. Dans [l'exemple](#exemple), dont la limite est 15,
l'adversaire joue 126 combos de quatre cartes ; 15 sont écrites :

```json
{"length": 4, "distinct": 111, "plays": 111}
```

**La coupe se fait une seule fois, sur le compte entier de la campagne**, après l'addition des fils. Un fil qui couperait le sien rendrait une
synthèse qui dépend du partage des parties. À parties égales, l'ordre des lignes départage : la même graine rend la même synthèse à l'octet.

<a id="mesure"></a>
**Ce qu'elle laisse dehors**, mesuré sur 2 000 parties par deck contre *hanako_control_bbg*, `baseline` des deux côtés, le deck étudié premier, pour le deck étudié.
« Répétées » : jouées dans plus d'une partie. « Part gardée » : la part des `plays` que tiennent les 100, sans les débuts ajoutés. « La 100ᵉ » : les parties où elle a
été jouée.

| Deck | Cartes | Combos | Répétées | Part gardée | La 100ᵉ | Hors du graphe | Répétées | Part gardée | La 100ᵉ |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| *yyr_river* | 2 | 77 | 77 | 100 % | — | 383 | 382 | 67 % | 244 |
| | 3 | 692 | 620 | 59 % | 46 | 4 960 | 4 362 | 30 % | 166 |
| | 4 | 2 437 | 1 196 | 33 % | 11 | 15 622 | 7 004 | 21 % | 58 |
| *ola_rrg* | 2 | 58 | 58 | 100 % | — | 299 | 287 | 87 % | 98 |
| | 3 | 369 | 334 | 84 % | 44 | 1 910 | 1 331 | 61 % | 63 |
| | 4 | 935 | 514 | 68 % | 14 | 1 036 | 452 | 66 % | 9 |
| *hanako_control_bbg* | 2 | 102 | 102 | 100 % | 12 | 217 | 217 | 85 % | 169 |
| | 3 | 1 160 | 1 099 | 54 % | 268 | 2 104 | 1 878 | 40 % | 115 |
| | 4 | 8 254 | 6 053 | 27 % | 179 | 7 477 | 3 673 | 24 % | 25 |

- **Une suite écartée a été jouée au plus autant de fois que la 100ᵉ** de sa famille et de sa longueur : 268 fois sur 2 000 parties au plus haut, chez
  *hanako_control_bbg*, dont les Legends s'activent à chaque tour.
- **D'un deck à l'autre** : 23 combos ont été jouées par au moins deux des trois decks, 7 de deux cartes, 13 de trois et 3 de quatre, sur 14 061 ; aucune par les
  trois. C'est peu parce que ces listes partagent peu de cartes : *yyr_river* et *hanako_control_bbg* aucune, *ola_rrg* six avec l'une et trois avec l'autre. Les 7 combos
  de deux cartes jouées et accessibles à deux d'entre elles ont toutes été jouées par les deux. Sur les neuf listes suivies, 125 des 230 combos de deux cartes jouées sont
  accessibles à deux au moins. Hors du graphe, 94 suites sont partagées.
- **Les suites mêlées**, comptées nulle part, sont plus nombreuses que les deux familles ensemble : 30 118 sur 54 289 chez *yyr_river*.
- **La taille** : 585 à 615 lignes par siège, 4 à 31 débuts ajoutés compris, et 0,38 à 0,56 Mo avec [les façons](#facons). Pour les deux sièges, c'est
  environ 1 Mo par signature et par position.

**Ce que l'écart change** : peu de lignes en plus, un quart au plus, et 1,6 à 2,1 fois plus de parties derrière elles. `6th Street → Royce` est jouée dans 250 parties, dont 111
sur deux tours qui se suivent. Les combos de quatre cartes sont les mêmes, avec ou sans.

| Deck | Combos | Lignes sans écart, avec | Parties additionnées sans écart, avec | Écart moyen | Avec un tour sauté |
|---|---|---:|---:|---:|---:|
| *yyr_river* | de 2 cartes | 77, 77 | 9 265, 17 406 | 1,82 | 56 % |
| | de 3 cartes | 626, 692 | 8 517, 17 101 | 2,56 | 56 % |
| *ola_rrg* | de 2 cartes | 56, 58 | 8 677, 16 750 | 1,72 | 57 % |
| | de 3 cartes | 296, 369 | 8 489, 18 230 | 2,56 | 56 % |
| *hanako_control_bbg* | de 2 cartes | 102, 102 | 29 521, 47 946 | 1,69 | 51 % |
| | de 3 cartes | 1 104, 1 160 | 60 735, 112 962 | 2,54 | 54 % |

<a id="liees"></a>
**Les cartes liées qui ne font aucune combo** : à un, deux ou trois tours d'écart, aucune ; une telle paire est, par définition, une combo de deux cartes. Restent celles
du même tour et celles hors de la fenêtre. Une unité est une paire de cartes dans une partie.

| Deck | Liées dans la fenêtre, à des tours différents | dont dans aucune combo | Liées, mais au même tour seulement | Seulement à plus de trois tours |
|---|---:|---:|---:|---:|
| *yyr_river* | 17 406 | 0 | 1 395 | 2 592 |
| *ola_rrg* | 16 750 | 0 | 582 | 2 499 |
| *hanako_control_bbg* | 47 946 | 0 | 2 899 | 3 551 |

Le même tour seulement est donc ce qui échappe encore : 3 à 7 % des paires liées jouées dans la fenêtre.

Ces nombres viennent des réponses des sièges, sans les cartes qu'un effet a jouées ni les Legends qu'un effet a appelées ; ils situent
la limite et ne sont pas une référence.

<a id="ligne"></a>
## Ce qu'une ligne porte

`combos` est sous chaque position, `opponents[].first` et `.second`. **Les deux sièges y sont comptés, chacun dans sa part**, `deck` pour le deck étudié et `opponent` pour
l'adversaire, comme dans [`values`](synthesis.md#values) :

```text
{"limit": 100,
 "deck":     {"graph": {"suites": […], "others": […]}, "outside": {"suites": […], "others": […]}},
 "opponent": {"graph": …, "outside": …}}
```

La position est celle du **deck étudié** : sous `first`, l'adversaire joue second.

| Clef | Ce qu'elle compte | Se divise par |
|---|---|---|
| `cards` | la suite, dans l'ordre joué : elle nomme la ligne | — |
| `games` | les parties où ce siège l'a jouée | `games` de la position |
| `wins` | celles que **ce siège** a gagnées | `games` de la ligne |
| `startTurn` | le tour propre du siège où elle commence | `games` : **le tour moyen de départ** |
| `gap` | [l'écart](#ecart) : les tours entre sa première carte et sa dernière | `games` : **l'écart moyen** |
| `powerPlayed`, `eddiesSpent`, `rivalPowerDefeated`, `gigsStolen` | [les quatre mesures](#mesures) du siège | `games` |
| `opponentLists` | dans les parties de combien de listes de cette signature adverse elle a été jouée | la longueur de `lists` |
| `examples` | [quelques rangs](#exemples) | — |
| `ways` | dans `graph` seulement : [les façons dont elle a été jouée](#facons) | — |

`startTurn`, `gap` et les mesures portent `total` et `inWins`, comme [`measures`](synthesis.md#mesures) : `inWins` se divise par `wins`.

- **Les lignes sont dans l'ordre de `cards`**, carte par carte, par octets, la plus courte d'abord quand l'une commence l'autre.
- **Un taux de victoire se compare entre suites de même longueur et d'écart moyen voisin** : une suite qui prend quatre tours n'existe que dans une partie qui en a quatre.
- **Rien ne s'additionne d'une ligne à l'autre** : une même partie est dans des dizaines de lignes.

<a id="ecart-publie"></a>
### L'écart publié

**`gap` est une somme, comme les autres comptes**, jamais une moyenne déjà divisée : elle s'additionne d'un fil et d'une campagne à l'autre. Trois lectures en sortent :

| À calculer | Ce que c'est |
|---|---|
| `gap.total / games` | l'écart moyen de la première carte à la dernière, de `cartes − 1` à 3 |
| la même, divisée par `cartes − 1` | l'écart moyen entre deux cartes qui se suivent dans la combo ; 1 quand aucun tour n'est sauté |
| `gap.total + games` | les tours sur lesquels [les mesures](#mesures) ont été prises : `powerPlayed.total` divisé par eux est la Power jouée **par tour** |

**L'écart de chaque paire de cartes n'est pas publié.** Avec deux cartes, c'est `gap` ; avec quatre, il vaut toujours 1. Il ne dirait quelque chose que de trois cartes
avec un tour sauté : avant la deuxième, ou avant la troisième. Les deux arrivent à peu près autant (4 323 et 5 276 fois chez *yyr_river*). Une clef de plus
s'ajouterait sans rien casser.

<a id="mesures"></a>
### Les quatre mesures

Ce sont celles de [`measures`](synthesis.md#mesures), prises pour le siège **du tour de la première carte à celui de la dernière, tours sautés compris** : pour chacun de ses
propres tours, de son début au début du tour adverse qui suit, effets de fin de tour compris. Les tours adverses entre deux n'y sont pas.

- **Ce sont les mesures des tours entiers, pas des cartes** : ce que Viktor fait pendant `6th Street → Royce` y est. Elles disent ce que le siège a fait pendant qu'il
  jouait la combo, pas ce qu'elle a causé.
- **Un tour sauté compte**, parce que ce que la première carte y fait en attendant la suite — attaquer, voler un Gig — est dans la combo. La conséquence : **plus l'écart est
  grand, plus les mesures le sont**. Deux combos d'écarts différents se comparent [par tour](#ecart-publie), pas par partie.
- **Deux combos de même départ et de même dernier tour ont les mêmes mesures** pour cette partie, quel que soit leur nombre de cartes : dans le rang 1 de l'exemple,
  `6th Street → Dexter` et `6th Street → Royce → Zetatech → Dexter`. Seules les parties où l'une est jouée sans l'autre les séparent.
- **À départ égal, une dérive a les mesures de son début, plus celles des tours qui le suivent** jusqu'à sa dernière carte.

<a id="derives"></a>
### Les dérives

**Le début d'une suite est cette suite sans sa dernière carte ; elle en est une dérive.** Une suite de deux cartes n'a pas de début : une seule carte n'est pas
une suite. Le début d'une combo est toujours une combo.

**L'écart n'y change rien** : dans une partie qui joue la dérive, son début tient dans la même fenêtre, donc il est joué aussi. À départ égal, leurs cartes communes sont aux mêmes
tours. Une dérive peut seulement partir **plus tard** que son début, quand la carte de plus est trop loin du premier départ : dans le rang 1 de l'exemple, hors du
graphe et au-delà des lignes écrites, `Mantis Blades → Mantis Blades` est aux tours 1 et 4, et `Mantis Blades → Mantis Blades → Live with the Aftermath` aux tours 4, 5 et 6.

**Le lien est le préfixe, et aucun identifiant ne le répète** : le début de `[A, B, C]` est la ligne dont `cards` est `[A, B]`. Il est
[toujours écrit](#limite), et l'ordre des lignes range les dérives juste après lui. `games` d'un début est au moins celui de chacune de ses dérives,
mais leur somme ne le fait pas : une partie peut finir là, une dérive être écartée, et une même partie en porter plusieurs.

<a id="facons"></a>
### Les façons dont une combo a été jouée

Une façon est **tout ce que le siège a joué du tour de la première carte à celui de la dernière**, tours sautés compris, les cartes liées
et les autres. Un tour s'y écrit comme la liste de ses cartes, une entrée par action, dans l'ordre de leurs clefs, comme [une main de départ](synthesis.md#main) :
l'ordre de jeu est perdu, une carte jouée deux fois y est deux fois.

**Une façon a donc `écart + 1` tours, de deux à quatre, et peut en avoir plus que la combo n'a de cartes** ; un tour sauté où rien n'a été joué s'y écrit `[]`. La même combo jouée
à deux écarts différents a deux façons. Où sont ses cartes s'y relit : la première est au premier tour, chaque suivante au premier tour possible après elle.

`ways` porte `distinct`, le nombre de façons différentes, et `most`, **les trois plus jouées**, chacune avec ses parties et ses victoires, par `games` décroissant puis dans l'ordre
de `turns`. Une partie donne à une combo une façon, celle de [sa place](#depart). Les parties que `most` ne montre pas sont `games` moins la somme des siennes.

- **Une façon se répète peu** : parmi les combos écrites, les trois premières tiennent 10 à 30 % des parties d'une combo de deux cartes selon le deck, et 3 à 34 % de
  quatre cartes. C'est un aperçu de la combo, pas son résumé.
- **Une suite hors du graphe n'en a pas** : elle n'est qu'une candidate, et les écrire ajouterait la moitié de la taille, ou plus.

<a id="exemples"></a>
### Les parties en exemple

`examples` porte **les trois plus petits [rangs](campaign.md#le-rang)** où la suite a été jouée par ce siège, croissants, ou moins s'il n'y en a pas trois. Deux fils
gardent chacun leurs trois plus petits, et les trois plus petits des deux sont les bons. Chaque rang se rejoue par `make cyberpunk-campaign-game`.
Ils ne sont pas choisis pour leur résultat : une suite peut n'y montrer que des défaites.

<a id="additionner"></a>
## Additionner d'une campagne à l'autre

**La clef est `cards`, et elle est la même partout** : pour le deck étudié ou l'adversaire, dans toute campagne. Deux lignes de même clef s'additionnent quand
elles décrivent la même situation :

| Doit être pareil | Où cela se lit |
|---|---|
| la signature d'en face | `signature` pour la part `deck` ; celle du deck étudié pour la part `opponent` |
| la position du siège | celle de la ligne pour `deck`, **l'autre** pour `opponent` |
| les comportements des deux sièges, et les variantes imposées | la configuration de chaque campagne |
| les cartes et le moteur | une campagne rejouée avant et après leur changement n'est pas la même mesure |

Exemple : une combo de *hanako_control_bbg* comptée dans `opponent` sous `first`, quand *yyr_river* est étudié, s'ajoute à la même combo comptée dans `deck` sous `second`, quand
*hanako_control_bbg* est étudié contre la signature `yyr`. Ne comparer que des clefs, sans ces conditions, reste permis ; l'addition, elle, mélangerait des situations.

- **S'additionnent** : `games`, `wins`, `startTurn`, `gap` et les quatre mesures.
- **Ne s'additionnent pas** : `opponentLists`, une même liste pouvant être dans les deux ; `examples`, un rang n'ayant de sens que dans sa campagne ; `ways`, dont seules
  trois façons sont gardées.
- **Une ligne absente n'est pas un zéro** quand `others` a écarté des suites de sa longueur : elle a été jouée au plus autant de fois que la 100ᵉ. Une somme entre
  campagnes est alors un minimum.
- **Deux campagnes qui ont la même graine, le même deck et la même liste adverse ont joué les mêmes parties** : elles ne s'additionnent pas.

<a id="demander"></a>
## La demander

**`combos` est un nom de plus dans `synthesis`** de [la configuration](campaign.md#synthese), qui reste en `1.0` comme pour `values`. Elle se demande sous
tout comportement ; sous `baseline`, elle décrit `baseline`. Non demandée, la clef `combos` n'est pas écrite. Demandée, les deux sièges y sont toujours.

**La synthèse passe en `1.2`**, une version mineure : une clef facultative de plus, tout le reste au même sens
([ADR 0911](../../../../../docs/adr/0911-une-structure-versionnee-est-compatible-ou-change-de-version-majeure.md)). Si la fiche
[3.2](../../../../../docs/tasks/cyberpunk/E15-siege-mcts/3.2-les-comptes-de-la-recherche.md) est livrée avant, c'est la mineure suivante.

<a id="exemple"></a>
## Un exemple entier

*yyr_river* contre *hanako_control_bbg* : deux graines, une variante, `baseline` des deux côtés, donc deux parties, de rangs 0 et
1. Ce sont de vraies parties, qui se rejouent :

```json
{
  "format": "1.0", "deck": "yyr_river", "opponents": {"lists": ["hanako_control_bbg"]},
  "behaviours": {"deck": "baseline", "opponent": "baseline"}, "seeds": 2,
  "variants": [{"deckHand": null, "opponentHand": null, "first": "deck"}],
  "synthesis": ["measures"], "threads": 1
}
```

**La graine de la campagne est 819.** Ce que le deck étudié joue, et ce que mesure chacun de ses tours (P : Power jouée ; € : €$ dépensés ;
D : Power adverse vaincue ; G : Gigs volés) :

| Rang 0, **gagnée** | Cartes, dans l'ordre de jeu | P | € | D | G |
|---|---|---:|---:|---:|---:|
| tour 1 | *River Ward* appelé | 0 | 1 | 0 | 0 |
| tour 2 | *Viktor Vektor* appelé, *6th Street Recruits* | 6 | 5 | 0 | 0 |
| tour 3 | *Adam Smasher* appelé, *Royce* | 4 | 6 | 2 | 0 |
| tour 4 | *Meredith Stout*, *Zetatech Faceplate* | 7 | 6 | 0 | 2 |
| tour 5 | *Johnny Silverhand*, *Secondhand Bombus* | 8 | 8 | 0 | 2 |

Son sixième tour ne compte pas : les sept Gigs y sont constatés avant la Main Phase (1.10.1).

| Rang 1, **perdue** | Cartes, dans l'ordre de jeu | P | € | D | G |
|---|---|---:|---:|---:|---:|
| tour 1 | *River Ward* appelé, *Mantis Blades* | 2 | 2 | 0 | 0 |
| tour 2 | *Viktor Vektor* appelé, *6th Street Recruits* | 6 | 5 | 0 | 0 |
| tour 3 | *Adam Smasher* appelé, *Royce* | 4 | 6 | 0 | 1 |
| tour 4 | *Sketchy Ripper*, *Zetatech Faceplate* deux fois, *Mantis Blades* | 6 | 7 | 0 | 2 |
| tour 5 | *Dexter DeShawn*, *Live with the Aftermath*, *Mantis Blades* | 6 | 7 | 6 | 0 |
| tour 6 | *Live with the Aftermath* deux fois, *River Ward* activé | 0 | 6 | 9 | 0 |

**La vérification** : les deux parties font 49 de Power jouée, 59 €$, 17 de Power vaincue et 7 Gigs, ce que `measures` de cette campagne rend.

**Ses combos** : 6 dans le rang 0, 23 dans le rang 1, dont 5 dans les deux, soit 24 lignes. Les voici, chaque dérive sous son début, avec les tours où ses cartes sont placées :

```text
6th Street → Dexter                       rang 1        tours 2, 5          gig:street_cred
6th Street → Royce                        rangs 0 et 1  tours 2, 3          gig:street_cred
├── … → Dexter                            rang 1        tours 2, 3, 5       Dexter–Royce, gig:street_cred
└── … → Zetatech                          rangs 0 et 1  tours 2, 3, 4       Zetatech–Royce, gig:street_cred
    └── … → Dexter                        rang 1        tours 2, 3, 4, 5    Dexter–6th Street, gig:street_cred
6th Street → Zetatech                     rangs 0 et 1  tours 2, 4          gig:different_values
└── … → Dexter                            rang 1        tours 2, 4, 5       Dexter–Zetatech, gig:street_cred
Dexter → Live with the Aftermath          rang 1        tours 5, 6          event:defeated
Live with the Aftermath → River Ward      rang 1        tours 5, 6          event:defeated
Mantis Blades → River Ward                rang 1        tours 4, 6          type:gear_equipped
River Ward → Mantis Blades                rang 1        tours 1, 4          type:gear_equipped
River Ward → Meredith                     rang 0        tours 1, 4          zone:trash
River Ward → Zetatech                     rangs 0 et 1  tours 1, 4          type:gear_equipped
Royce → Dexter                            rang 1        tours 3, 5          gig:street_cred
└── … → Live with the Aftermath           rang 1        tours 3, 5, 6       Live–Dexter, event:defeated
Royce → Zetatech                          rangs 0 et 1  tours 3, 4          gig:street_cred
├── … → Dexter                            rang 1        tours 3, 4, 5       Dexter–Royce, gig:street_cred
│   ├── … → Live with the Aftermath       rang 1        tours 3, 4, 5, 6    Live–Dexter, event:defeated
│   └── … → River Ward                    rang 1        tours 3, 4, 5, 6    River Ward–Zetatech, type:gear_equipped
└── … → River Ward                        rang 1        tours 3, 4, 6       River Ward–Zetatech, type:gear_equipped
Zetatech → Dexter                         rang 1        tours 4, 5          gig:street_cred
├── … → Live with the Aftermath           rang 1        tours 4, 5, 6       Live–Dexter, event:defeated
└── … → River Ward                        rang 1        tours 4, 5, 6       River Ward–Zetatech, type:gear_equipped
Zetatech → River Ward                     rang 1        tours 4, 6          type:gear_equipped
```

Un seul des liens est nommé par ligne. *Johnny Silverhand* et *Secondhand Bombus*, au tour 5 du rang 0, ne sont liés à rien de ce qui précède : ils ne sont dans aucune
combo.

**`River Ward → Zetatech`** va du tour 1 au tour 4 dans les deux parties, deux tours sautés compris, et s'additionne ainsi :

| | Rang 0 | Rang 1 | `total` | `inWins` |
|---|---:|---:|---:|---:|
| `startTurn` | 1 | 1 | 2 | 1 |
| `gap` | 4 − 1 | 4 − 1 | 6 | 3 |
| `powerPlayed` | 0 + 6 + 4 + 7 | 2 + 6 + 4 + 6 | 35 | 17 |
| `eddiesSpent` | 1 + 5 + 6 + 6 | 2 + 5 + 6 + 7 | 38 | 18 |
| `rivalPowerDefeated` | 0 + 0 + 2 + 0 | 0 + 0 + 0 + 0 | 2 | 2 |
| `gigsStolen` | 0 + 0 + 0 + 2 | 0 + 0 + 1 + 2 | 5 | 2 |

```json
{"cards": ["river-ward-detective-on-the-hunt", "zetatech-faceplate"], "games": 2, "wins": 1,
 "startTurn": {"total": 2, "inWins": 1}, "gap": {"total": 6, "inWins": 3}, "powerPlayed": {"total": 35, "inWins": 17},
 "eddiesSpent": {"total": 38, "inWins": 18}, "rivalPowerDefeated": {"total": 2, "inWins": 2}, "gigsStolen": {"total": 5, "inWins": 2},
 "opponentLists": 1, "examples": [0, 1],
 "ways": {"distinct": 2, "most": [
   {"turns": [["mantis-blades", "river-ward-detective-on-the-hunt"], ["6th-street-recruits", "viktor-vektor-sit-down-and-relax"],
              ["adam-smasher-ender-of-legends", "royce-don-t-call-me-simon"],
              ["mantis-blades", "sketchy-ripper", "zetatech-faceplate", "zetatech-faceplate"]], "games": 1, "wins": 0},
   {"turns": [["river-ward-detective-on-the-hunt"], ["6th-street-recruits", "viktor-vektor-sit-down-and-relax"],
              ["adam-smasher-ender-of-legends", "royce-don-t-call-me-simon"],
              ["meredith-stout-stone-cold-corpo", "zetatech-faceplate"]], "games": 1, "wins": 1}]}}
```

Écart moyen : 6 / 2 = 3 tours. Power jouée par tour : 35 / (6 + 2) = 4,4.

[`combos-example.json`](combos-example.json) porte la partie entière, pour les deux sièges, **avec une limite de 15 et non de 100** : à 100, le fichier pèse 342 Ko et ne se lit plus ;
à 15, il en pèse 114, et montre ce que la limite écarte et les débuts qu'elle fait ajouter. Les suites jouées, et celles qui sont écrites, débuts compris :

| | Combos jouées | Écrites | Hors du graphe, jouées | Écrites |
|---|---:|---:|---:|---:|
| `deck` | 24 | 24 | 192 | 56, dont 11 débuts |
| `opponent` | 260 | 48, dont 3 débuts | 62 | 46, dont 4 débuts |

L'adversaire gagne le rang 1, donc ses `wins` y sont. Il a vaincu 8 de Power pendant un tour de *yyr_river* : cela n'entre dans aucune de ses lignes. Aucune des deux
parties n'a de tour vide, de carte jouée par un effet ni de réaction.

<a id="a-ecrire"></a>
## Ce que le comptage devra écrire

- **Les liens viennent de PHP** : le service n'a pas l'index. Comme [la signature](campaign.md#signature), ils se calculent là où il existe
  (`Deck/Interaction/CyberpunkInteractionIndex`) et s'envoient dans la requête de `campaign`, en paires de cartes, pour les cartes de toutes les listes de la campagne. Une
  demande de `combos` sans eux est refusée. **`CyberpunkDeckInteractions` ne convient pas** : ses liens [dépendent du deck](#graphe). Ils entrent alors dans ce qui
  peut faire [qu'une campagne se rejoue autrement](campaign.md#lancer).
- **Le schéma** : les définitions de `CampaignCombos.schema.json` se versent dans `CampaignSynthesis.schema.json`, `combos` facultative sous `Position`, et
  le fichier disparaît. [« Tout se lit du deck étudié »](synthesis.md#regles) y gagne une seconde exception.
- **Les gardes** : `SynthesisRows` ne sait pas nommer une ligne par un tableau de cartes ; `SynthesisSums` tient que chaque début est écrit, avec au moins
  les parties de chacune de ses dérives, que `wins` ne dépasse pas `games`, que par siège, famille et longueur, au plus
  `limit` suites ne sont le début d'aucune autre, que `gap.total` est entre `(cartes − 1) × games` et `3 × games`, que chaque façon a de `cartes` à quatre tours, sans tour vide au
  premier ni au dernier, que `most` ne dépasse ni `distinct` ni `games` et que chaque façon contient les cartes de sa combo, une par tour et dans l'ordre ; la comparaison met
  `combos` dans `notCompared` si l'une seule l'a comptée.
- **La limite est un paramètre de la coupe** : 100 dans une campagne, 15 dans le test de [l'exemple](#exemple).
- **La mémoire** : tout se compte avant de couper. En 2 000 parties, un siège a 4 600 à 24 200 suites à tenir, et ce nombre croît de 26 à 39 % quand les parties
  doublent. Ses façons sont 59 000 à 383 000 et doublent presque avec elles : c'est elles qui débordent. Garder en mémoire les cartes et les mesures de
  chaque tour de chaque partie, puis ne chercher les façons que des combos gardées, l'éviterait ; ce n'est pas mesuré. La 3.3 dit jusqu'à combien de parties cela tient.

<a id="a-venir"></a>
## Ce qui reste à cadrer : lire une combo à travers les decks

« Quels decks ont accès à cette combo, lesquels l'ont jouée, avec quel résultat » est une lecture de plusieurs campagnes, pas une part de la synthèse. C'est une fiche à venir. Elle
demandera :

- **les listes suivies**, pour [l'accès](#acces) ;
- **les campagnes choisies**, par exemple celles d'un [scénario](campaign.md#scenario), et [ce qui y est pareil](#additionner) ;
- **quel deck a joué** : la part `deck` le nomme par la configuration ; la part `opponent` ne le nomme que si une seule liste porte la signature adverse. Sinon, seuls les rangs en
  exemple le disent ;
- **trois réponses à garder distinctes** pour un deck : n'y a pas accès, y a accès et aucune ligne écrite, l'a jouée tant de fois.
