# Les combos d'une campagne — le contrat de la partie `combos`

<a id="combos"></a>

Une combo est une **suite de cartes liées**, jouées tour après tour : *6th Street Recruits*, puis *Royce* au tour suivant. Elle appartient à ses cartes, pas à un
deck : **tout deck qui les a y a accès**
([ADR 0915](../../../../../docs/adr/0915-une-combo-appartient-a-ses-cartes-tout-deck-qui-les-a-y-a-acces-son-identite-est-ses-cartes-liees.md)). Une
[campagne](campaign.md) les compte et ne les juge pas : aucun seuil n'en fait une
([ADR 0897](../../../../../docs/adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md),
[ADR 0913](../../../../../docs/adr/0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md),
points 9 à 12, [ADR 0914](../../../../../docs/adr/0914-une-suite-de-combo-ecrit-le-tour-entier-et-les-suites-du-graphe-ont-la-meme-limite-que-les-autres.md)). Ce document
dit ce qui se compte, avec [un exemple entier](#exemple).

**Le moteur n'écrit pas encore cette partie** : c'est la fiche [E15/3.3](../../../../../docs/tasks/cyberpunk/E15-siege-mcts/3.3-les-combos-comptees.md),
qui part d'[ici](#a-ecrire).

- **Le schéma** : [`CampaignCombos.schema.json`](../../Resources/Schema/CampaignCombos.schema.json).
- **L'exemple** : [`combos-example.json`](combos-example.json), deux parties qui se rejouent.

<a id="suite"></a>
## Ce qu'est une combo

**Une combo est une liste de 2, 3 ou 4 cartes, une par tour, sur des tours qui se suivent, où chaque carte après la première est
[liée](#graphe) à au moins une carte d'avant.** Cette liste est toute son identité : ni deck, ni siège, ni ce qui a été joué à côté.

| Joué, tour après tour | Combo | Pourquoi |
|---|---|---|
| *6th Street* + Viktor, puis *Royce* + Adam Smasher | `6th Street → Royce` | liées par `gig:street_cred` ; ni Viktor ni Adam Smasher n'est lié à une carte de l'autre tour |
| la même, puis *Zetatech Faceplate* + Meredith | `6th Street → Royce → Zetatech` | *Zetatech* est liée à *Royce* ; c'est une [dérive](#derives) de la première |
| *Zetatech*, puis *Dexter*, puis *River Ward* | `Zetatech → Dexter → River Ward` | *River Ward* n'est pas liée à *Dexter*, mais elle l'est à *Zetatech* : une carte d'avant suffit |

- **Une carte par tour.** Si deux cartes d'un même tour sont liées à la suite, ce sont **deux combos**, comptées chacune : *Zetatech*, puis *Dexter*, puis un
  tour avec *Live with the Aftermath* et *River Ward* donne `Zetatech → Dexter → Live with the Aftermath` et `Zetatech → Dexter → River Ward`.
- **L'ordre des tours compte** : `Royce → 6th Street` est une autre combo.
- **Aucun tour sauté** : *6th Street* au tour 2 et *Royce* au tour 4 ne font pas `6th Street → Royce`. C'est [une question ouverte](#saut).
- **Une partie compte une combo une fois par siège**, à son premier départ : `A, A, A` sur les tours 1 à 3 contient deux fois `A → A`, comptée une fois,
  départ au tour 1. Une carte jouée deux fois le même tour n'y change rien.

<a id="hors-definition"></a>
**Ce que cette définition laisse dehors** : deux cartes liées jouées le même tour et jamais à deux tours qui se suivent ; deux cartes liées à plus d'un tour
d'écart ; une combo qui a besoin de deux cartes au même tour, comptée comme deux combos qui ne disent pas qu'elles vont ensemble.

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
- **Un tour sans carte interrompt toute suite** : il n'a rien à y mettre.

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
refuserait à *yyr_river* 503 des 3 140 combos qu'il a jouées [dans la mesure](#mesure), presque toutes par *River Ward*, qu'il a en un exemplaire. En contrepartie, une liste
qui n'a qu'un *Zetatech* a accès à `Zetatech → Zetatech`, qu'elle jouera rarement.

`6th Street → Royce` est accessible à une seule des neuf listes, *yyr_river* ; `Peace Offering → Pepe Najarro` à trois, *hanako_control_bbg*, *ola_rrg* et
*ola_rrg_jackie*.

<a id="hors-graphe"></a>
## Les suites hors du graphe

Une campagne garde aussi les suites les plus jouées **que le graphe ne relie pas** : c'est là qu'une combo imprévue se découvre. Elles ont la même forme, une carte
par tour sur 2, 3 ou 4 tours qui se suivent, et le même nom, leurs cartes ; mais **aucune de leurs cartes n'est liée à une autre**.

- **Ce sont des candidates, pas des combos** : `River Ward → Viktor` y est jouée dans toutes les parties de *yyr_river*, parce que `baseline` appelle ses Legends dans cet
  ordre.
- **Une suite qui mêle les deux n'est comptée nulle part** : `6th Street → Royce → Johnny Silverhand`, où *Johnny* n'est lié à rien, est la combo `6th Street → Royce` et
  une carte jouée à côté. `6th Street → Royce` est chez les combos, `Royce → Johnny` hors du graphe ; seul l'ensemble des trois se perd.

<a id="limite"></a>
## Les suites écrites, et leur limite

Par signature adverse et par position, pour chaque siège, chaque famille — [`graph`](#suite), les combos, et [`outside`](#hors-graphe) — et chaque longueur, 2, 3 et 4,
la synthèse écrit :

1. **les 100 suites les plus jouées** ;
2. le [début](#derives) de toute suite écrite, même au-delà des 100.

« Les plus jouées » se lit par `games` décroissant, puis dans [l'ordre des lignes](#ligne). Les places qu'une famille ou une longueur n'emplit pas restent vides. Un début
ajouté par le point 2 n'en prend pas, et il est toujours de la famille de sa dérive. **`limit` publie la limite**, un seul nombre pour toutes : `100`.

**`others` publie ce qui n'est pas écrit**, dans chaque famille de chaque siège, une ligne par longueur, même à zéro : `distinct`, le nombre de suites différentes
écartées, et `plays`, la somme de leurs `games`. Un début écrit n'y est pas. Dans [l'exemple](#exemple), l'adversaire joue 126 combos de quatre cartes ; 100 sont écrites :

```json
{"length": 4, "distinct": 26, "plays": 26}
```

**La coupe se fait une seule fois, sur le compte entier de la campagne**, après l'addition des fils. Un fil qui couperait le sien rendrait une
synthèse qui dépend du partage des parties. À parties égales, l'ordre des lignes départage : la même graine rend la même synthèse à l'octet.

<a id="mesure"></a>
**Ce qu'elle laisse dehors**, mesuré sur 2 000 parties par deck contre *hanako_control_bbg*, `baseline` des deux côtés, le deck étudié premier, pour le deck étudié.
« Répétées » : jouées dans plus d'une partie. « Part gardée » : la part des `plays` que tiennent les 100, sans les débuts ajoutés. « La 100ᵉ » : les parties où elle a
été jouée.

| Deck | Cartes | Combos | Répétées | Part gardée | La 100ᵉ | Hors du graphe | Répétées | Part gardée | La 100ᵉ |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| *yyr_river* | 2 | 77 | 76 | 100 % | — | 377 | 373 | 73 % | 110 |
| | 3 | 626 | 528 | 62 % | 22 | 4 226 | 3 341 | 39 % | 83 |
| | 4 | 2 437 | 1 196 | 33 % | 11 | 15 622 | 7 004 | 21 % | 58 |
| *ola_rrg* | 2 | 56 | 56 | 100 % | — | 280 | 257 | 92 % | 30 |
| | 3 | 296 | 228 | 92 % | 14 | 1 194 | 680 | 74 % | 28 |
| | 4 | 935 | 514 | 68 % | 14 | 1 036 | 452 | 66 % | 9 |
| *hanako_control_bbg* | 2 | 102 | 102 | 100 % | 9 | 217 | 216 | 87 % | 94 |
| | 3 | 1 104 | 999 | 61 % | 137 | 1 940 | 1 624 | 42 % | 62 |
| | 4 | 8 254 | 6 053 | 27 % | 179 | 7 477 | 3 673 | 24 % | 25 |

- **Une suite écartée a été jouée au plus autant de fois que la 100ᵉ** de sa famille et de sa longueur : 179 fois sur 2 000 parties au plus haut, chez
  *hanako_control_bbg*, dont les Legends s'activent à chaque tour.
- **Une combo de quatre cartes se répète** : 1 196 sur 2 437 chez *yyr_river*. Nommée par ses tours entiers, une suite de quatre tours du graphe ne le faisait que
  59 fois sur 2 576.
- **D'un deck à l'autre** : 18 combos ont été jouées par au moins deux des trois decks, 6 de deux cartes, 9 de trois et 3 de quatre, sur 13 869 ; aucune par les
  trois. C'est peu parce que ces listes partagent peu de cartes : *yyr_river* et *hanako_control_bbg* aucune, *ola_rrg* six avec l'une et trois avec l'autre. Des 7 combos
  de deux cartes jouées et accessibles à deux d'entre elles, 6 ont été jouées par les deux. Sur les neuf listes suivies, 124 des 229 combos de deux cartes jouées sont accessibles
  à deux au moins. Hors du graphe, 63 suites sont partagées.
- **Les suites mêlées**, comptées nulle part, sont plus nombreuses que les deux familles ensemble : 29 876 sur 53 241 chez *yyr_river*.
- **La taille** : 576 à 610 lignes par siège, 3 à 20 débuts ajoutés compris, et 0,35 à 0,55 Mo avec [les façons](#facons). Pour les deux sièges, c'est
  environ 1 Mo par signature et par position.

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
| `cards` | la suite, une carte par tour : elle nomme la ligne | — |
| `games` | les parties où ce siège l'a jouée | `games` de la position |
| `wins` | celles que **ce siège** a gagnées | `games` de la ligne |
| `startTurn` | le tour propre du siège où elle commence | `games` : **le tour moyen de départ** |
| `powerPlayed`, `eddiesSpent`, `rivalPowerDefeated`, `gigsStolen` | [les quatre mesures](#mesures) du siège | `games` |
| `opponentLists` | dans les parties de combien de listes de cette signature adverse elle a été jouée | la longueur de `lists` |
| `examples` | [quelques rangs](#exemples) | — |
| `ways` | dans `graph` seulement : [les façons dont elle a été jouée](#facons) | — |

`startTurn` et les mesures portent `total` et `inWins`, comme [`measures`](synthesis.md#mesures) : `inWins` se divise par `wins`.

- **Les lignes sont dans l'ordre de `cards`**, carte par carte, par octets, la plus courte d'abord quand l'une commence l'autre.
- **Un taux de victoire se compare entre suites de même longueur** : une suite de quatre tours n'existe que dans une partie qui en a quatre.
- **Rien ne s'additionne d'une ligne à l'autre** : une même partie est dans des dizaines de lignes.

<a id="mesures"></a>
### Les quatre mesures

Ce sont celles de [`measures`](synthesis.md#mesures), prises pour le siège **pendant les tours de la suite et eux seuls** : du début de chacun de ces tours au début du
tour adverse qui suit, effets de fin de tour compris. Le tour adverse entre deux tours de la suite n'y est pas.

- **Ce sont les mesures des tours entiers, pas des cartes** : ce que Viktor fait pendant `6th Street → Royce` y est. Elles disent ce que le siège a fait pendant qu'il
  jouait la combo, pas ce qu'elle a causé.
- **Deux combos qui passent par les mêmes tours ont donc les mêmes mesures** pour cette partie : `Zetatech → Dexter → Live with the Aftermath` et `Zetatech → Dexter → River Ward`,
  dans l'exemple. Seules les parties où l'une est jouée sans l'autre les séparent.
- Pour une même partie et un même départ, une mesure est la somme de ses tours : une dérive a celle de son début, plus son dernier tour.

<a id="derives"></a>
### Les dérives

**Le début d'une suite est cette suite sans sa dernière carte ; elle en est une dérive.** Une suite de deux cartes n'a pas de début : une seule carte n'est pas
une suite. Le début d'une combo est toujours une combo.

**Le lien est le préfixe, et aucun identifiant ne le répète** : le début de `[A, B, C]` est la ligne dont `cards` est `[A, B]`. Il est
[toujours écrit](#limite), et l'ordre des lignes range les dérives juste après lui. `games` d'un début est au moins celui de chacune de ses dérives,
mais leur somme ne le fait pas : une partie peut finir là, une dérive être écartée, et une même partie en porter plusieurs.

<a id="facons"></a>
### Les façons dont une combo a été jouée

Une façon est **tout ce que le siège a joué pendant les tours de la combo**, les cartes liées et les autres. Un tour s'y écrit comme la liste de ses cartes, une entrée
par action, dans l'ordre de leurs clefs, comme [une main de départ](synthesis.md#main) : l'ordre de jeu est perdu, une carte jouée deux fois y est deux fois.

`ways` porte `distinct`, le nombre de façons différentes, et `most`, **les trois plus jouées**, chacune avec ses parties et ses victoires, par `games` décroissant puis dans l'ordre
de `turns`. Une partie donne à une combo une façon, celle de son premier départ. Les parties que `most` ne montre pas sont `games` moins la somme des siennes.

- **Une façon se répète peu** : parmi les combos écrites, les trois premières tiennent 17 à 52 % des parties d'une combo de deux cartes selon le deck, et 3 à 34 % de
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

- **S'additionnent** : `games`, `wins`, `startTurn` et les quatre mesures.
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

**Ses combos** : 3 dans le rang 0, 13 dans le rang 1, dont 3 dans les deux, soit 13 lignes. Les voici, chaque dérive sous son début :

```text
6th Street → Royce                                          2 parties, 1 victoire   gig:street_cred
└── … → Zetatech                                            2 parties, 1 victoire   Zetatech–Royce, gig:street_cred
    └── … → Dexter                                          rang 1                  Dexter–6th Street, gig:street_cred
Royce → Zetatech                                            2 parties, 1 victoire   gig:street_cred
└── … → Dexter                                              rang 1                  Dexter–Royce, gig:street_cred
    ├── … → Live with the Aftermath                         rang 1                  Live–Dexter, event:defeated
    └── … → River Ward                                      rang 1                  River Ward–Zetatech, type:gear_equipped
Zetatech → Dexter                                           rang 1                  gig:street_cred
├── … → Live with the Aftermath                             rang 1                  Live–Dexter, event:defeated
└── … → River Ward                                          rang 1                  River Ward–Zetatech, type:gear_equipped
Dexter → Live with the Aftermath                            rang 1                  event:defeated
Live with the Aftermath → River Ward                        rang 1                  event:defeated
Mantis Blades → River Ward                                  rang 1                  type:gear_equipped
```

Un seul des liens est nommé par ligne. *Johnny Silverhand* et *Secondhand Bombus*, au tour 5 du rang 0, ne sont liés à rien de ce qui précède : ils ne sont dans aucune
combo.

**`6th Street → Royce → Zetatech`** va du tour 2 au tour 4 dans les deux parties, et s'additionne ainsi :

| | Rang 0 | Rang 1 | `total` | `inWins` |
|---|---:|---:|---:|---:|
| `startTurn` | 2 | 2 | 4 | 2 |
| `powerPlayed` | 6 + 4 + 7 | 6 + 4 + 6 | 33 | 17 |
| `eddiesSpent` | 5 + 6 + 6 | 5 + 6 + 7 | 35 | 17 |
| `rivalPowerDefeated` | 0 + 2 + 0 | 0 + 0 + 0 | 2 | 2 |
| `gigsStolen` | 0 + 0 + 2 | 0 + 1 + 2 | 5 | 2 |

```json
{"cards": ["6th-street-recruits", "royce-don-t-call-me-simon", "zetatech-faceplate"], "games": 2, "wins": 1,
 "startTurn": {"total": 4, "inWins": 2}, "powerPlayed": {"total": 33, "inWins": 17}, "eddiesSpent": {"total": 35, "inWins": 17},
 "rivalPowerDefeated": {"total": 2, "inWins": 2}, "gigsStolen": {"total": 5, "inWins": 2}, "opponentLists": 1, "examples": [0, 1],
 "ways": {"distinct": 2, "most": [
   {"turns": [["6th-street-recruits", "viktor-vektor-sit-down-and-relax"], ["adam-smasher-ender-of-legends", "royce-don-t-call-me-simon"],
              ["mantis-blades", "sketchy-ripper", "zetatech-faceplate", "zetatech-faceplate"]], "games": 1, "wins": 0},
   {"turns": [["6th-street-recruits", "viktor-vektor-sit-down-and-relax"], ["adam-smasher-ender-of-legends", "royce-don-t-call-me-simon"],
              ["meredith-stout-stone-cold-corpo", "zetatech-faceplate"]], "games": 1, "wins": 1}]}}
```

[`combos-example.json`](combos-example.json) porte la partie entière :

| | Combos | Hors du graphe |
|---|---|---|
| `deck` | 13 | 114 |
| `opponent` | 224, dont 198 écrites : 26 des 126 de quatre cartes sont au-delà de la limite | 47 |

L'adversaire gagne le rang 1, donc ses `wins` y sont. Il a vaincu 8 de Power pendant un tour de *yyr_river* : cela n'entre dans aucune de ses lignes. Aucune des deux
parties n'a de tour vide, de carte jouée par un effet ni de réaction.

<a id="saut"></a>
## Question ouverte : un tour peut-il être sauté ?

**À Raulnet, avant la 3.3.** *6th Street* au tour 2 et *Royce* au tour 4, sans carte liée au tour 3 : est-ce la combo `6th Street → Royce` ? Aujourd'hui, non.

| Deck | Deux cartes liées à deux tours qui se suivent | Seulement à 2 ou 3 tours d'écart | dont dans aucune combo |
|---|---:|---:|---:|
| *yyr_river* | 9 265 | 8 141 | 4 779 |
| *ola_rrg* | 8 677 | 8 073 | 2 850 |
| *hanako_control_bbg* | 29 521 | 18 425 | 779 |

Une unité est une paire de cartes, dans cet ordre, dans une partie ; « dans aucune combo » : pas même une combo plus longue qui passe par les deux. Accepter l'écart, dans la même
fenêtre de quatre tours, ne ferait presque pas de lignes en plus : chez *yyr_river*, 626 combos de trois cartes deviennent 692, celles de deux et de quatre restent
77 et 2 437. Mais celles de deux et trois cartes auraient à peu près deux fois plus de parties. En contrepartie, une même combo mêlerait des fenêtres
de deux, trois et quatre tours, donc des mesures et des taux de victoire qui ne se comparent plus à longueur égale, et plus l'écart est grand, moins le lien dit que l'une a servi l'autre.

*Recommandation* : ne pas sauter de tour, et y revenir sur la première campagne MCTS.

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
  `limit` suites ne sont le début d'aucune autre, que `most` ne dépasse ni `distinct` ni `games` et que chaque façon contient les cartes de sa combo ; la comparaison met
  `combos` dans `notCompared` si l'une seule l'a comptée.
- **La mémoire** : tout se compte avant de couper. En 2 000 parties, un siège a 3 800 à 23 400 suites à tenir, et ce nombre croît de 30 à 40 % quand les parties
  doublent. Ses façons sont 26 000 à 262 000 et doublent presque avec elles : c'est elles qui débordent. Garder en mémoire les cartes et les mesures de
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
