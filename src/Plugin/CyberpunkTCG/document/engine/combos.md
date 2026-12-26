# Les combos d'une campagne — le contrat de la partie `combos`

<a id="combos"></a>

Une combo est une **suite** : les cartes qu'un deck joue sur 2, 3 ou 4 de ses propres tours. Une [campagne](campaign.md) les compte et ne les
juge pas : aucun seuil n'en fait une
([ADR 0897](../../../../../docs/adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md),
[ADR 0913](../../../../../docs/adr/0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md),
points 9 à 12, [ADR 0914](../../../../../docs/adr/0914-une-suite-de-combo-ecrit-le-tour-entier-et-les-suites-du-graphe-ont-la-meme-limite-que-les-autres.md)). Ce document dit ce qui se compte, avec [un exemple entier](#exemple).

**Le moteur n'écrit pas encore cette partie** : c'est la fiche [E15/3.3](../../../../../docs/tasks/cyberpunk/E15-siege-mcts/3.3-les-combos-comptees.md),
qui part d'[ici](#a-ecrire).

- **Le schéma** : [`CampaignCombos.schema.json`](../../Resources/Schema/CampaignCombos.schema.json).
- **L'exemple** : [`combos-example.json`](combos-example.json), deux parties qui se rejouent.

<a id="suite"></a>
## Ce qu'est une suite

<a id="action"></a>
### Une action est une carte jouée, par son nom

| Entre dans la suite | Règle |
|---|---|
| une carte jouée : Unit, Gear, Program, Legend du Legends area, {Go Solo} | 8.13, 11.7.1, 11.29.1 |
| une carte qu'un effet du deck fait jouer, payée ou « for free » | 11.7.2, 11.7.3 |
| une Legend appelée, par l'action ou par un effet | 8.12, 11.14.1 |
| une capacité activée, sous la carte dont la ligne est activée | 8.14, 10.18 |

- **Le nom seul** : jouer *River Ward* et l'activer s'écrivent pareil. Un Gear s'écrit sans son porteur, un choix fait pendant un effet ne
  s'écrit pas.
- **N'y entrent pas** : vendre (8.11), attaquer (8.15), passer (8.9), et un effet déclenché, que personne ne joue.
- Exemple : *River Ward* activé pour jouer *Mantis Blades* gratuitement donne deux entrées, `river-ward-detective-on-the-hunt` et `mantis-blades`.

<a id="tour"></a>
### Un tour est un ensemble trié, avec ses doublons

Un tour s'écrit comme la liste de ses cartes, **une entrée par action, dans l'ordre de leurs clefs** (celui des octets), comme
[une main de départ](synthesis.md#main).

- **L'ordre de jeu est perdu** : *Zetatech Faceplate* puis *Mantis Blades*, ou l'inverse, sont le même tour. L'ordre des **tours**, lui, compte.
- **Une carte jouée deux fois y est deux fois** : `["live-with-the-aftermath", "live-with-the-aftermath"]` n'est pas le tour qui n'en joue qu'une.
- **Le tour est entier** : une carte de plus fait une autre suite. C'est ce qui rend [une longue suite rare](#mesure).
- **Seuls les propres tours du siège comptent** (8.1), [numérotés](synthesis.md#le-tour) 1, 2, 3… Ce qu'il joue pendant le tour adverse, en
  réaction (9.7 : une Legend appelée, un Program {Quick}, un {Blocker}), n'y est pas.
- **Un tour existe si sa Main Phase s'est ouverte** (8.8). Une partie finie avant, au compte des sept Gigs (1.10.1) ou à la pioche (1.14), n'a
  pas joué ce tour. Une partie finie pendant la Main Phase, si.

<a id="fenetre"></a>
### Une suite est une fenêtre de tours qui se suivent

Pour chaque tour où le siège joue au moins une carte, trois suites en partent : ce tour et le suivant, les deux suivants, les trois suivants, tant
que la partie a ces tours.

- **Un tour sans carte ne coupe pas la suite : il y entre vide**, `[]`. Il ne la commence jamais. `[["a"], [], ["b"]]` est une suite de trois
  tours, et n'est pas `[["a"], ["b"]]`.
- **Une partie compte une suite une fois**, à son premier départ : `a, a, a` sur les tours 1 à 3 contient deux fois `[["a"], ["a"]]`, comptée une
  fois, départ au tour 1. Tous ses comptes sont ceux de ce premier départ.
- Une partie de `t` tours sans tour vide ni répétition donne `(t−1) + (t−2) + (t−3)` suites : 9 pour cinq tours, 12 pour six.

<a id="graphe"></a>
## Les suites du graphe d'interaction

[Le graphe d'un deck](../deck-analyse/interactions.md#graphe) ne relie pas deux cartes : il va d'un fournisseur à une clef, puis de la clef à un
demandeur. Il propose donc des **liens**, et une suite se reconnaît à eux.

- **Deux cartes sont liées** quand l'une fournit une clef que l'autre demande. *6th Street Recruits* fournit `gig:street_cred`, que
  *Royce: Don't Call Me Simon* demande : elles sont liées.
- **Le lien n'a pas de sens** : le graphe ne dit pas laquelle se joue d'abord, et une demande « When a friendly Unit… » veut souvent sa carte
  en place avant ce qui la nourrit.
- **Une carte est liée à elle-même** si elle fournit et demande la même clef (*Zetatech Faceplate*, `gig:different_values`) ; il faut alors la
  jouer à deux tours.
- **N'y sont pas** : une clef de la famille `rival`, que rien ne fournit, et ce que le règlement seul nourrit, qui ne relie aucune carte.

**Une suite est du graphe** (`graph: true`) quand elle a au moins deux tours non vides et que **chacun, après le premier, porte une carte
liée à une carte d'un tour précédent de la suite**. Un lien entre deux cartes du même tour ne compte pas.

| Suite de *yyr_river* | `graph` | Pourquoi |
|---|---|---|
| `[6th Street, Viktor]`, `[Adam Smasher, Royce]` | `true` | *6th Street* et *Royce*, par `gig:street_cred` |
| la même, puis `[Meredith, Zetatech]` | `true` | *Zetatech* et *Royce*, par `gig:street_cred` |
| la même, puis `[Johnny, Secondhand Bombus]` | `false` | ni l'une ni l'autre n'est liée à ce qui précède |

Le graphe est celui du deck étudié, ses trois Legends et son main deck. Il est large : 43 liens orientés pour *yyr_river*, 62 pour
*hanako_control_bbg*. `graph: true` dit que les cartes peuvent se servir, pas qu'elles l'ont fait.

<a id="limite"></a>
## Les suites écrites, et leur limite

Les suites d'une position se rangent en deux familles, celles [du graphe](#graphe) et celles hors du graphe. **La limite est la même pour les deux**
([ADR 0914](../../../../../docs/adr/0914-une-suite-de-combo-ecrit-le-tour-entier-et-les-suites-du-graphe-ont-la-meme-limite-que-les-autres.md)). Par signature
adverse, par position et par longueur, la synthèse écrit :

1. **les 100 suites du graphe les plus jouées** ;
2. **les 100 suites hors du graphe les plus jouées** ;
3. le [début](#derives) de toute suite écrite, même au-delà des 100 de sa famille.

« Les plus jouées » se lit par `games` décroissant, puis dans [l'ordre des lignes](#ligne). Chaque famille a ses 100 places : l'une n'en prend pas à l'autre, et
celles qu'une famille n'emplit pas restent vides. Un début écrit par le point 3 n'en prend pas non plus, et peut être de l'autre famille que sa dérive.

**`limit` publie la limite de chaque famille**, `graph` et `outside` : `{"graph": 100, "outside": 100}`.

**`others` publie ce qui n'est pas écrit**, une ligne par longueur, 2, 3 puis 4, chaque famille à part et même à zéro : `distinct`, le nombre de suites
différentes écartées, et `plays`, la somme de leurs `games`. Un début écrit n'y est pas. Si 40 suites de deux tours hors du graphe sont écartées, dont une
jouée dans 3 parties et les autres dans une seule, et aucune du graphe :

```json
{"length": 2, "graph": {"distinct": 0, "plays": 0}, "outside": {"distinct": 40, "plays": 42}}
```

**La coupe se fait une seule fois, sur le compte entier de la campagne**, après l'addition des fils. Un fil qui couperait le sien rendrait une
synthèse qui dépend du partage des parties. À parties égales, l'ordre des lignes départage : la même graine rend la même synthèse à l'octet.

<a id="mesure"></a>
**Ce qu'elle laisse dehors**, mesuré sur 2 000 parties par deck contre *hanako_control_bbg*, `baseline` des deux côtés, le deck étudié premier. Une
« part gardée » est la part des `plays` de la famille que tiennent ses 100, sans les débuts ajoutés ; « la 100ᵉ » est le nombre de parties où elle a été
jouée :

| Deck | Longueur | Du graphe | Part gardée | La 100ᵉ | Hors du graphe | Part gardée | La 100ᵉ |
|---|---:|---:|---:|---:|---:|---:|---:|
| *yyr_river* | 2 | 3 103 | 30 % | 8 | 1 689 | 44 % | 8 |
| | 3 | 3 398 | 12 % | 3 | 3 749 | 15 % | 3 |
| | 4 | 2 576 | 6 % | 1 | 3 974 | 6 % | 2 |
| *ola_rrg* | 2 | 1 024 | 72 % | 8 | 610 | 83 % | 5 |
| | 3 | 1 740 | 45 % | 8 | 1 344 | 53 % | 7 |
| | 4 | 2 018 | 29 % | 4 | 1 861 | 31 % | 5 |
| *hanako_control_bbg* | 2 | 4 525 | 35 % | 13 | 167 | 64 % | 1 |
| | 3 | 6 023 | 15 % | 5 | 130 | 77 % | 1 |
| | 4 | 5 714 | 5 % | 2 | 63 | 100 % | — |

- **Une suite écartée a été jouée au plus autant de fois que la 100ᵉ de sa famille** : 13 fois sur 2 000 parties au plus haut. 200 au lieu de 100 porterait
  *yyr_river* à 40 %, 17 % et 10 % du graphe, et à 56 %, 20 % et 9 % hors du graphe.
- **Une longue suite est rare, du graphe ou non** : chez *yyr_river*, 59 des 2 576 suites de quatre tours du graphe ont été jouées plus d'une fois, et
  la première l'a été 4 fois. Les 41 dernières des 100 n'ont donc été jouées qu'une fois : l'ordre des lignes les choisit.
- **La taille** : 712 lignes pour *yyr_river*, 618 pour *ola_rrg*, 655 pour *hanako_control_bbg*, débuts compris (112, 18 et 92). À environ 450 octets la
  ligne, c'est environ 0,3 Mo pour une signature et une position. Écrites toutes, les seules suites du
  graphe pesaient environ 4 Mo chez *yyr_river* et 7 Mo chez *hanako_control_bbg*.

Ces nombres viennent des réponses du deck étudié, sans les cartes qu'un effet a jouées ni les Legends qu'un effet a appelées ; ils situent
la limite et ne sont pas une référence.

<a id="ligne"></a>
## Ce qu'une ligne porte

`combos` est sous chaque position, `opponents[].first` et `.second` : une ligne vaut donc pour une signature adverse et une position. Seul **le deck
étudié** y est compté ; l'adversaire a les siennes dans la campagne qui l'étudie.

| Clef | Ce qu'elle compte | Se divise par |
|---|---|---|
| `turns` | la suite, un tableau de cartes par tour : elle nomme la ligne | — |
| `graph` | si [le graphe](#graphe) la propose | — |
| `games` | les parties où elle a été jouée | `games` de la position |
| `wins` | celles que le deck étudié a gagnées | `games` de la ligne |
| `startTurn` | le tour propre où elle commence | `games` : **le tour moyen de départ** |
| `powerPlayed`, `eddiesSpent`, `rivalPowerDefeated`, `gigsStolen` | [les quatre mesures](#mesures) | `games` |
| `opponentLists` | contre combien de listes de cette signature elle a été jouée | la longueur de `lists` |
| `examples` | [quelques rangs](#exemples) | — |

`startTurn` et les mesures portent `total` et `inWins`, comme [`measures`](synthesis.md#mesures) : `inWins` se divise par `wins`.

- **Les lignes sont dans l'ordre de `turns`**, tour par tour puis carte par carte, par octets, le plus court d'abord quand l'un commence l'autre.
- **Un taux de victoire se compare entre suites de même longueur** : une suite de quatre tours n'existe que dans une partie qui en a quatre.
- **Rien ne s'additionne d'une ligne à l'autre** : une partie est dans une dizaine de lignes.

<a id="mesures"></a>
### Les quatre mesures d'une suite

Ce sont celles de [`measures`](synthesis.md#mesures), prises **pendant les tours de la suite et eux seuls** : du début de chacun de ces tours au début du
tour adverse qui suit, effets de fin de tour compris. Le tour adverse entre deux tours de la suite n'y est pas.

- **Tout le tour est attribué à la suite**, pas à ses cartes : un Gig volé au tour 4 par une Unit posée au tour 2 compte pour une suite des tours 3 et 4.
  C'est ce que le deck a fait pendant qu'il la jouait, pas ce qu'elle a causé.
- **Deux suites qui partagent un tour ont chacune ce tour en entier.**
- Pour une même partie et un même départ, une mesure est la somme de ses tours : une dérive a celle de son début, plus son dernier tour.

<a id="derives"></a>
### Les dérives

**Le début d'une suite est cette suite sans son dernier tour ; elle en est une dérive.** Une suite de deux tours n'a pas de début : un seul tour n'est pas
une suite.

**Le lien est le préfixe, et aucun identifiant ne le répète** : le début de `[A, B, C]` est la ligne dont `turns` est `[A, B]`. Il est
[toujours écrit](#limite), et l'ordre des lignes range les dérives juste après lui. `games` d'un début est au moins celui de chacune de ses dérives,
mais leur somme ne le fait pas : une partie peut finir là, une dérive être écartée, et une même partie en porter deux.

<a id="exemples"></a>
### Les parties en exemple

`examples` porte **les trois plus petits [rangs](campaign.md#le-rang)** où la suite a été jouée, croissants, ou moins s'il n'y en a pas trois. Deux fils
gardent chacun leurs trois plus petits, et les trois plus petits des deux sont les bons. Chaque rang se rejoue par `make cyberpunk-campaign-game`.
Ils ne sont pas choisis pour leur résultat : une suite peut n'y montrer que des défaites.

<a id="demander"></a>
## La demander

**`combos` est un nom de plus dans `synthesis`** de [la configuration](campaign.md#synthese), qui reste en `1.0` comme pour `values`. Elle se demande sous
tout comportement ; sous `baseline`, elle décrit `baseline`. Non demandée, la clef `combos` n'est pas écrite.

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

**Les suites** : 4 + 3 + 2 pour le rang 0, 5 + 4 + 3 pour le rang 1, soit 21, dont une jouée dans les deux parties. Il y a donc 20 lignes. Celle qui est
partagée va du tour 2 au tour 3, et s'additionne ainsi :

| | Rang 0 | Rang 1 | `total` | `inWins` |
|---|---:|---:|---:|---:|
| `startTurn` | 2 | 2 | 4 | 2 |
| `powerPlayed` | 6 + 4 | 6 + 4 | 20 | 10 |
| `eddiesSpent` | 5 + 6 | 5 + 6 | 22 | 11 |
| `rivalPowerDefeated` | 0 + 2 | 0 + 0 | 2 | 2 |
| `gigsStolen` | 0 + 0 | 0 + 1 | 1 | 0 |

```json
{"turns": [["6th-street-recruits", "viktor-vektor-sit-down-and-relax"], ["adam-smasher-ender-of-legends", "royce-don-t-call-me-simon"]],
 "graph": true, "games": 2, "wins": 1, "startTurn": {"total": 4, "inWins": 2},
 "powerPlayed": {"total": 20, "inWins": 10}, "eddiesSpent": {"total": 22, "inWins": 11},
 "rivalPowerDefeated": {"total": 2, "inWins": 2}, "gigsStolen": {"total": 1, "inWins": 0}, "opponentLists": 1, "examples": [0, 1]}
```

**Ses dérives**, une par partie, et les leurs :

```text
[6th Street, Viktor] [Adam Smasher, Royce]                       2 parties, 1 victoire   graphe
├── … [Mantis, Sketchy, Zetatech, Zetatech]                      rang 1                  graphe
│   └── … [Dexter, Live with the Aftermath, Mantis]              rang 1                  graphe
└── … [Meredith, Zetatech]                                       rang 0                  graphe
    └── … [Johnny, Secondhand Bombus]                            rang 0                  hors du graphe
```

La dernière mesure la somme des tours 2 à 5 du rang 0 : 25 de Power, 25 €$, 2 de Power vaincue, 4 Gigs. [`combos-example.json`](combos-example.json) porte les
vingt lignes, 11 du graphe et 9 hors du graphe ; la limite n'écarte rien, `others` est à zéro pour les deux familles. Aucune des deux parties n'a de tour vide, de carte
jouée par un effet, de réaction ni de suite répétée.

<a id="a-ecrire"></a>
## Ce que le comptage devra écrire

- **Les liens viennent de PHP** : le service n'a pas le graphe. Comme [la signature](campaign.md#signature), ils se calculent là où le graphe existe
  (`Deck/Interaction/CyberpunkDeckInteractions`) et s'envoient dans la requête de `campaign`, en paires de cartes. Une demande de `combos` sans eux est refusée.
  Le graphe entre alors dans ce qui peut faire [qu'une campagne se rejoue autrement](campaign.md#lancer).
- **Le schéma** : les définitions de `CampaignCombos.schema.json` se versent dans `CampaignSynthesis.schema.json`, `combos` facultative sous `Position`, et
  le fichier disparaît.
- **Les gardes** : `SynthesisRows` ne sait pas nommer une ligne par un tableau de tableaux ; `SynthesisSums` tient que chaque début est écrit, avec au moins
  les parties de chacune de ses dérives, que le premier tour n'est jamais vide, que `wins` ne dépasse pas `games`, que par longueur et par famille, au plus
  `limit` suites ne sont le début d'aucune autre ; la comparaison met `combos` dans `notCompared` si l'une seule l'a comptée.
- **La mémoire** : tout se compte avant de couper. C'est au plus trois suites par tour, 8 600 à 18 500 suites différentes pour 2 000 parties dans la mesure
  ci-dessus, et leur nombre grandit avec les parties. La 3.3 dit jusqu'à combien de parties cela tient.
