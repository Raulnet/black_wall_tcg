# Les combos d'une campagne — le contrat de la partie `combos`

<a id="combos"></a>

Une combo est une **suite de cartes liées**, jouées dans une fenêtre de quatre tours : *6th Street Recruits*, puis *Royce* le même tour, ou un, deux ou trois
tours plus tard. Elle appartient à ses cartes, pas à un deck : **tout deck qui les a y a accès**
([ADR 0915](../../../../../docs/adr/0915-une-combo-appartient-a-ses-cartes-tout-deck-qui-les-a-y-a-acces-son-identite-est-ses-cartes-liees.md)).
Une [campagne](campaign.md) garde celles qui creusent le plus de [value](#value), sans qu'aucun seuil n'en fasse une
([ADR 0918](../../../../../docs/adr/0918-une-combo-se-classe-par-la-value-qu-elle-creuse-et-deux-cartes-du-meme-tour-en-font-une.md) ; avant lui,
[0897](../../../../../docs/adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md),
[0913](../../../../../docs/adr/0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md) points 9, 11 et 12,
[0916](../../../../../docs/adr/0916-l-ecart-entre-deux-cartes-ne-change-pas-une-combo.md) et
[0917](../../../../../docs/adr/0917-les-cinq-lectures-du-contrat-des-combos-sont-validees.md)). Ce document dit ce qui se compte, avec [un exemple entier](#exemple).

> **[Comment la value se chiffre](#chiffrer) est tranché** ([ADR 0919](../../../../../docs/adr/0919-la-value-d-une-combo-se-compte-en-points-d-avance-l-adversaire-releve-apres-sa-reponse.md)) : 5 points par €$, par carte et par Gig d'avance, 1 par Power, l'adversaire relevé après sa réponse.

Une campagne la compte quand [sa configuration la demande](#demander) ([E15/3.3](../../../../../docs/tasks/cyberpunk/E15-siege-mcts/3.3-les-combos-comptees.md#livree)) ; [comment](#a-ecrire). Elle se lit
[par l'API](campaign.md#api-combos), une signature et une position à la fois, et sur la page de la campagne.

- **Le schéma** : [`CampaignSynthesis.schema.json`](../../Resources/Schema/CampaignSynthesis.schema.json), sa définition `Combos`.
- **L'exemple** : [`combos-example.json`](combos-example.json), deux parties qui se rejouent, et [`starts-example.json`](starts-example.json), [ce que leurs débuts sont devenus](#exemple-issues).

**Le contrat a une part que rien ne compte encore** : [les issues d'un début](#issues) ([E17/1.1](../../../../../docs/tasks/cyberpunk/E17-playbook/1.1-le-contrat-des-issues-d-un-debut.md#livree)).

<a id="suite"></a>
## Ce qu'est une combo

**Une combo est une liste de 2, 3 ou 4 cartes, dans l'ordre où elles ont été jouées, la dernière au plus trois tours après la première, où chaque carte après la
première est [liée](#graphe) à au moins une carte d'avant.** Cette liste est toute son identité : ni deck, ni siège, ni tours, ni ce qui a été joué à côté.

| Joué, tour après tour | Combo | Pourquoi |
|---|---|---|
| *6th Street* + Viktor, puis *Royce* + Adam Smasher | `6th Street → Royce` | liées par `gig:street_cred` ; ni Viktor ni Adam Smasher n'est lié à une autre de ces cartes |
| *6th Street*, un tour d'autres cartes, puis *Royce* | `6th Street → Royce` | la même : [l'écart](#ecart) n'y change rien |
| *6th Street* puis *Royce*, le même tour | `6th Street → Royce` | la même, écart 0 |
| *Royce* puis *6th Street*, le même tour | `Royce → 6th Street` | une autre : c'est l'ordre de jeu qui nomme |
| *Zetatech*, puis *Dexter*, puis *River Ward* | `Zetatech → Dexter → River Ward` | *River Ward* n'est pas liée à *Dexter*, mais elle l'est à *Zetatech* : une carte d'avant suffit |

<a id="ordre"></a>
- **L'ordre est celui des coups**, d'un tour à l'autre comme dans un même tour. Le moteur le connaît en jouant : une carte prend sa place quand son siège la joue, l'appelle ou
  l'active ; une carte qu'un effet fait jouer vient après celle dont l'effet la joue. La partie [`actions`](synthesis.md#actions) de la synthèse, elle, ne garde aucun ordre dans le tour.
- **Plusieurs cartes d'un même tour peuvent être dans la même combo**, jusqu'aux quatre.
- **Une carte compte autant de fois qu'elle a été jouée.** `Zetatech → Zetatech` demande deux coups, au même tour ou non ; une seule *Zetatech* jouée n'est pas une combo avec elle-même.
- **Une combo en contient d'autres** : toute partie de ses cartes, prise dans l'ordre et qui est elle-même une combo, est comptée aussi. `6th Street → Zetatech` l'est dans toute partie qui
  joue `6th Street → Royce → Zetatech`.

<a id="ecart"></a>
### L'écart, et la fenêtre de quatre tours

**L'écart est le nombre de tours entre la première carte et la dernière** : 0 quand elles sont du même tour, 3 au plus. *6th Street* au tour 2 et *Royce* au tour 5 font
`6th Street → Royce`, écart 3 ; *Royce* au tour 6 n'en fait rien. Entre les deux, **un tour peut être sauté** : aucune carte de la combo n'y est, le siège y a joué autre chose, ou rien.

**La fenêtre d'une combo est faite de ses tours**, du tour de la première carte à celui de la dernière, tours sautés compris. Sa [value](#value), ses [mesures](#mesures) et sa
[façon](#facons) se lisent toutes sur cette même fenêtre.

<a id="depart"></a>
### La fois retenue

**Une partie compte une combo une fois par siège, là où elle a creusé le plus de value.** Quand ses cartes ont été jouées dans plusieurs fenêtres, on garde :

1. la fenêtre dont la [value](#value) est la plus grande ;
2. à value égale, celle qui commence le plus tôt, puis la plus courte.

`startTurn`, `gap`, la value, les mesures et la façon sont tous ceux de cette fenêtre. Seuls comptent son premier et son dernier tour : la place des cartes du milieu ne change aucun de ces nombres.

| Joué dans [l'exemple](#exemple), rang 1 | Combo | Ses fenêtres, et leur value | Retenue |
|---|---|---|---|
| *Live with the Aftermath* au tour 5, deux fois au tour 6, puis *River Ward* | `Live with the Aftermath → River Ward` | tours 5 à 6 : −32 ; tour 6 seul : −9 | tour 6, écart 0 : **la seconde fois** |
| *River Ward* puis *Mantis Blades* au tour 1, *Mantis Blades* au tour 4 | `River Ward → Mantis Blades` | tour 1 seul : −10 ; tours 1 à 4 : +23 | tours 1 à 4, écart 3 : la plus longue |
| *Royce* au tour 3, *Dexter* au tour 5, *Live with the Aftermath* aux tours 5 et 6 | `Royce → Dexter → Live with…` | tours 3 à 5 : 0 ; tours 3 à 6 : −9 | tours 3 à 5 |

- **Une combo qui coûte est comptée aussi**, par sa fois la moins mauvaise ; [elle ne s'écrit pas](#limite).
- Dans [la mesure](#mesure), la fois retenue n'est pas la première dans 12 à 26 % des cas pour une combo de deux cartes, et 2 à 14 % pour quatre. Deux fenêtres à égalité : 0 à 3 %.

<a id="hors-definition"></a>
**Ce que la définition laisse dehors** : deux cartes liées jouées à plus de trois tours l'une de l'autre, [et rien d'autre](#liees).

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
- **Un tour sans carte compte dans l'écart** comme un autre : il peut être sauté, jamais être le premier ni le dernier d'une fenêtre.

<a id="value"></a>
## La value d'une combo

**Un seul nombre : l'écart qu'elle creuse.** C'est ce que gagne celui qui la joue, moins ce que gagne son adversaire, sur les tours de la combo
([ADR 0918](../../../../../docs/adr/0918-une-combo-se-classe-par-la-value-qu-elle-creuse-et-deux-cartes-du-meme-tour-en-font-une.md), point 3).
Retirer à l'adversaire et gagner pour soi montent donc le même nombre. Une value négative dit que l'adversaire a gagné plus.

<a id="chiffrer"></a>
### Comment elle se chiffre

Elle se lit dans les quatre relevés qui font [la value agrégée](../values/README.md#agregee), pris [à la fin du tour de chaque joueur](synthesis.md#values), et se compte en **points** :

| Relevé | [Ce que la règle donne](../values/README.md#values) à la fin du tour `t` | Points |
|---|---|---:|
| `eddies`, les €$ | 3 + t ; 2 au tour 1 du premier joueur | 5 par €$ |
| `cardsReceived`, les cartes reçues | 6 + t | 5 par carte |
| `gigs`, les Gigs | t, 6 au plus | 5 par Gig |
| `attackPower`, la Power | rien | 1 par Power |

```text
avance d'un joueur à un moment = 5 × (€$ + cartes + Gigs, chacun moins ce que la règle donne) + Power
gain d'un joueur               = son avance après la fenêtre − son avance avant
value de la combo              = gain de celui qui la joue − gain de son adversaire
```

**Pourquoi ces points.** À chaque tour, la règle donne 1 €$, 1 carte et 1 Gig de plus : en avoir un de plus que prévu, c'est **un tour d'avance**. Elle ne donne aucune Power ; un deck
moyen en gagne 4,4 à 4,7 par tour du tour 3 au tour 7 ([la table des neuf listes](../study/values/tables.md#power)), donc 5 de Power valent aussi un tour. **5 points sont un tour d'avance**
sur une ressource. Une value de +15 : trois tours d'avance pris, toutes ressources mêlées. Le 5 est un nombre écrit une fois, il ne suit aucun pool.

<a id="moments"></a>
**Les deux moments, pour une fenêtre du tour `a` au tour `b` de celui qui joue la combo** :

| Le joueur relevé | Avant la fenêtre | Après la fenêtre |
|---|---|---|
| celui qui la joue | fin de son tour `a − 1` | fin de son tour `b` |
| l'adversaire | fin de son dernier tour avant `a` | fin de son premier tour après `b` |

Chacun est relevé à la fin de **ses propres** tours, là où sa courbe se trace, et autant de tours sont lus chez l'un et chez l'autre. En numéros, pour l'adversaire : de `a − 1` à `b` si celui qui joue la combo
joue premier, de `a` à `b + 1` s'il joue second. L'adversaire est donc relevé **après sa réponse** : une Unit vaincue pendant le tour `b` ne manque à sa Power qu'à son tour
suivant, le seul où elle aurait attaqué. En contrepartie, ce qu'il reprend à ce tour-là est retiré à la combo.

| Cas | Ce qui se lit |
|---|---|
| **écart 0** | `a = b` : le même calcul, sur un seul tour |
| **la combo part au tour 1** | avant la partie, chacun est à ce que la règle donne : une avance de 0, sans Power |
| **la partie finit pendant un tour** dont la Main Phase était ouverte | ce tour existe : on le relève à la fin de la partie. C'est en overtime (1.11), 26 à 41 % des parties de [la mesure](#mesure) |
| **la partie finit avant le tour adverse suivant**, ou à son ouverture (1.10.1) | ce tour n'existe pas : la dernière avance connue de l'adversaire est répétée, il n'a rien gagné ni perdu. 7 à 17 % des fenêtres |
| **une référence nulle** | la question ne se pose pas : rien n'est divisé. La Power entre telle quelle |

- **Entière, déterministe, additionnable** : que des entiers, aucune moyenne, aucun arrondi. Elle ne dépend ni du pool d'un scénario, ni des autres parties, ni du partage des fils.
- **Deux fenêtres qui se suivent s'additionnent** : la value des tours 2 à 5 est celle de 2 à 3 plus celle de 4 à 5.
- **Ce que la règle donne s'annule presque toujours** entre les deux joueurs ; le retirer ne sert qu'au premier tour du premier joueur, au plafond des six Gigs et aux tours répétés.
- **C'est la value des tours, pas des cartes**, comme les [mesures](#mesures) : ce que Viktor fait pendant `6th Street → Royce` y est. Seule la moyenne sur beaucoup de parties en dit plus.

**À la main**, `River Ward → Zetatech`, tours 1 à 4 du premier joueur ([les avances](#exemple)) : au rang 0, de 0 à 25 pour lui, de 0 à 10 pour l'adversaire, donc **+15** ; au rang 1, de 0 à 40 et de 0 à
17, donc **+23**. Total sur la campagne : 38.

<a id="echelles"></a>
### Les autres échelles, mesurées

La limite se coupe dans le moteur, à la fin d'une campagne ; les pourcentages d'E16 se calculent [à la lecture](../values/README.md#lecture), et celui de la Power demande la moyenne du pool d'un
scénario. « En commun » : combien des 100 suites gardées sont les mêmes que celles de la proposition, sur 2 000 parties par deck, quand la limite se comptait par famille et par longueur.

| Échelle | En commun | Ce qui la porte, ou l'écarte |
|---|---:|---|
| **5 points, 1 par Power** — retenue | — | le moteur la calcule seul ; on la lit en tours d'avance |
| 10 points, 1 par Power | 89 à 100 | 10 de Power est le pas de la règle du vol (9.20.1.2) : 1 Gig de plus par attaque. La Power y pèse moitié moins ; presque les mêmes combos |
| tout en brut, 1 point chacun | 47 à 100 | une Power vaut alors un Gig : on classe surtout la Power |
| **les pourcentages d'E16**, la Power contre [la table des neuf listes](../study/values/tables.md#power), figée | 33 à 99 | la plus proche de l'écran des values. Mais à une fin de tour, un point de Power y vaut de 5 à 340 % selon le tour, et la Power fait 51 à 58 % des écarts. La table est à envoyer au moteur, et son pool n'est pas celui du scénario |
| les mêmes, la Power contre la moyenne de la campagne | 33 à 99 | connue seulement à la fin, et deux campagnes ne s'additionnent plus |
| trois values en pourcentage et la Power en brut | — | ce sont deux unités : aucune somme n'en sort |
| **le moteur garde plus large, la lecture reclasse** | — | il faudrait presque tout garder : les 100 premières en pourcentage vont jusqu'au rang 13 392 de la proposition sur 13 447. Un pourcentage changeant de tour en tour, chaque ligne devrait aussi porter ses sommes par tour |

**Changer d'échelle change donc une bonne part des 100**, 65 en commun en moyenne avec les pourcentages. C'est à peu près ce que change le hasard : d'une moitié des parties à l'autre, 69 des 100 restent avec
la proposition, 75 avec les pourcentages. L'adversaire relevé **avant** sa réponse en garderait 49 à 99.

**`points` publie l'échelle** dans la synthèse : `{"eddies": 5, "cards": 5, "power": 1, "gigs": 5}`. Une autre s'écrirait au même endroit.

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
refuserait à *yyr_river* 609 des 6 144 combos qu'il a jouées [dans la mesure](#mesure), presque toutes par *River Ward*, qu'il a en un exemplaire. En contrepartie, une liste
qui n'a qu'un *Zetatech* a accès à `Zetatech → Zetatech`, qu'elle jouera rarement.

`6th Street → Royce` est accessible à une seule des dix listes, *yyr_river* ; `Peace Offering → Pepe Najarro` à quatre, *bbg_meta_2026*, *hanako_control_bbg*,
*ola_rrg* et *ola_rrg_jackie*.

<a id="hors-graphe"></a>
## Les suites hors du graphe

Une campagne peut compter aussi les suites **que le graphe ne relie pas** : c'est là qu'une combo imprévue se découvre. **Elle ne le fait que si sa configuration demande [`outside`](#demander)** ; sinon la clef est absente, ce qui
n'est pas une liste vide. Elles suivent les mêmes règles : l'ordre de jeu, la même
[fenêtre](#ecart), le même tour compris, [la fois](#depart) qui creuse le plus, le même classement ; mais **aucune de leurs cartes n'est liée à une autre**.

- **Ce sont des candidates, pas des combos.** Une candidate qui creuse autant qu'une combo est peut-être un lien que le graphe ignore. [Combien](#decouverte).
- **Ou peut-être rien** : sa value est celle de ses tours. `River Ward → Adam Smasher` est deuxième chez *yyr_river* parce que `baseline` appelle ses Legends dans cet ordre, dans 1 999 parties
  sur 2 000.
- **Une carte sans lien avec elle-même, jouée deux fois, en est une** : `River Ward → River Ward`, l'activer de nouveau, est la première de *yyr_river*.
- **Une suite qui mêle les deux n'est comptée nulle part** : `6th Street → Royce → Johnny Silverhand`, où *Johnny* n'est lié à rien, est la combo `6th Street → Royce` et
  une carte jouée à côté. `6th Street → Royce` est chez les combos, `Royce → Johnny` hors du graphe ; seul l'ensemble des trois se perd.

<a id="limite"></a>
## Les suites écrites, et leur limite

Par signature adverse et par position, pour chaque siège, la synthèse écrit ([ADR 0933](../../../../../docs/adr/0933-une-campagne-garde-ses-cent-combos-les-plus-fortes-par-siege-et-par-position-aucune-sans-value-et-leurs-resultats-s-indexent-par-combo.md)) :

1. **les combos dont la value totale est la plus grande, toutes longueurs confondues**, au nombre de [`combos.limit`](native-config.md#clefs), un réglage de la machine que la campagne recopie en se lançant ;
2. le [début](#derives) de toute combo écrite, même au-delà de cette limite.

- **Une combo sans value ne s'écrit pas** : nulle ou négative, elle ne prend aucune place, même s'il en reste. Seul le point 2 peut l'écrire, comme début d'une combo qui en a une.
- **La value totale** est la somme, sur les parties de la campagne, de celle de [la fois retenue](#depart). Une combo monte si elle est forte et jouée souvent ; `value.total / games` est sa moyenne.
- **Le classement est décroissant, sans valeur absolue** : ce qu'une combo retire à l'adversaire est déjà dans l'écart creusé, en positif.
- **À value égale**, [l'ordre des lignes](#ligne) départage : la même graine rend la même synthèse à l'octet.
- **Aucun plancher de parties** : une combo jouée une fois peut entrer. Elle porte son nombre de parties.
- **`limit` publie la limite que la campagne a eue** : le réglage, ou 100 si ses réglages n'en portent pas.
- **Une limite plus haute ajoute des lignes et n'en change aucune** : chacune est comptée sur toute la campagne, quelle que soit la coupe. Seul `others` diminue de ce qui est écrit en plus.
- **[Les suites hors du graphe](#hors-graphe)**, quand la campagne les demande, ont la même règle et **autant de places, à elles** : elles n'en prennent aucune aux combos.

**`others` publie ce qui a été joué et n'est pas écrit**, que la limite l'écarte ou que rien n'y soit gagné, une ligne par longueur, même à zéro : `distinct`, le nombre de suites différentes, `plays`, la somme de
leurs `games`, et `value`, la somme de leurs values totales. Un début écrit n'y est pas. Dans [l'exemple](#exemple), dont la limite est 20, l'adversaire joue 442 combos de quatre cartes ; 8 sont écrites :

```json
{"length": 4, "distinct": 434, "plays": 447, "value": -2768}
```

**La coupe se fait une seule fois, sur le compte entier de la campagne**, après l'addition des fils. Un fil qui couperait le sien rendrait une
synthèse qui dépend du partage des parties.

<a id="plafond"></a>
**Le réglage va de 1 à 200**, et le service refuse de démarrer au-delà, en le disant. Ce n'est pas le moteur qui borne, c'est PHP, qui relit une synthèse entière avec 512 Mo. Mesuré le 2026-12-28
([la fiche](../../../../../docs/tasks/cyberpunk/E17-playbook/2.5-la-coupe-des-combos-reprise.md#mesures)) sur 5 600 parties de *yyr_river* en `baseline` contre sept listes de sept signatures, le nombre de signatures des dix listes suivies, toute la synthèse demandée :

| Limite | La synthèse | Décodée par PHP | PHP, au plus haut |
|---:|---:|---:|---:|
| 100 | 5,8 Mo | 54 Mo | 72 Mo |
| 100, suites hors du graphe demandées | 7,1 Mo | 68 Mo | 90 Mo |
| **200** | 9,7 Mo | 86 Mo | **108 Mo** |
| 200, suites hors du graphe demandées | 12,4 Mo | 116 Mo | 138 Mo |
| 400, au-delà du réglage | 16,6 Mo | 144 Mo | 182 Mo |

**200 laisse les trois quarts de la mémoire libres** ; 400 tiendrait aussi. Le plafond ne monte pas pour autant : ce qui reste est pour [les issues d'un début](#taille-issues), qui ne sont pas encore comptées.

<a id="mesure"></a>
**Ce qu'elle garde à 100, son défaut, mesuré** sur 2 000 parties par deck contre *hanako_control_bbg*, `baseline` des deux côtés, graine 17, le deck étudié premier, pour le deck étudié. « Part de la value » : ce
que les 100 tiennent de la somme des values totales positives. « Aussi fréquentes » : combien des 100 seraient dans les 100 plus jouées. « La 100ᵉ » : sa value totale en points, et ses parties.

| Deck | Combos jouées | À value positive | Gardées, de 2, 3 et 4 cartes | Débuts ajoutés, dont sans value | Part de la value | Aussi fréquentes | La 100ᵉ |
|---|---:|---:|---|---:|---:|---:|---:|
| *yyr_river* | 6 289 | 3 482 | 27, 44, 29 | 12, dont 2 | 26 % | 52 | 568, 83 parties |
| *ola_rrg* | 2 392 | 1 389 | 20, 44, 36 | 20, dont 18 | 47 % | 71 | 742, 25 parties |
| *hanako_control_bbg* | 14 562 | 12 983 | 33, 44, 23 | 11, dont 1 | 12 % | 47 | 11 304, 658 parties |

Les suites hors du graphe, quand elles sont demandées :

| Deck | Jouées | À value positive | Gardées, de 2, 3 et 4 cartes | Débuts ajoutés, dont sans value | Part de la value | Aussi fréquentes | La 100ᵉ |
|---|---:|---:|---|---:|---:|---:|---:|
| *yyr_river* | 43 619 | 21 983 | 45, 37, 18 | 11, dont 6 | 11 % | 47 | 1 167, 75 parties |
| *ola_rrg* | 8 945 | 4 309 | 47, 38, 15 | 17, dont 16 | 33 % | 69 | 754, 21 parties |
| *hanako_control_bbg* | 19 639 | 18 310 | 54, 37, 9 | 1, dont 0 | 13 % | 65 | 9 364, 417 parties |

- **Classer par la value change les 100** : la moitié environ seulement seraient aussi parmi les plus jouées.
- <a id="longueurs"></a>**Les longueurs se mêlent, et les longues prennent plus de place dans une campagne courte.** En 2 000 parties, 23 à 36 des 100 ont quatre cartes, et aucune n'a été jouée une seule fois. En 104 parties de `mcts`,
  34 à 57 ont quatre cartes et 10 à 24 en ont deux ; 88 lignes sur 400 n'ont qu'une partie. Une combo longue y vaut souvent autant que celle qu'elle contient, parce qu'elle a [la même fenêtre](#mesures) : 38 des 400 ont exactement les
  mêmes nombres qu'une plus courte, gardée aussi. En 2 000 parties, 0 à 2 sur 100.
- **Un deck qui gagne creuse partout** : *hanako_control_bbg*, qui gagne le plus des trois, n'a que 11 % de combos sans value ; *yyr_river*, qui perd deux parties sur trois, 45 %.
- **Les suites mêlées**, comptées nulle part, sont plus nombreuses que les deux familles ensemble : 59 984 sur 109 495 chez *yyr_river* *(mesuré par une copie jetable du moteur, d'avant le comptage)*.
- **La taille** : 111 à 120 lignes par siège, 0,11 à 0,13 Mo avec [les façons](#facons) ; environ 0,25 Mo par signature et par position pour les deux sièges. Les suites hors du graphe y ajoutent 0,1 Mo.

<a id="decouverte"></a>
**Ce qui se découvre hors du graphe**, dans les mêmes parties : combien de candidates creusent plus que la 100ᵉ combo, et ce que donnerait une liste unique des 100 meilleures, combos et candidates mêlées :

| Deck | Au-dessus de la 100ᵉ combo | Au-dessus de la première | Dans une liste unique de 100 |
|---|---:|---:|---:|
| *yyr_river* | 336 | 11 | 84 |
| *ola_rrg* | 102 | 1 | 47 |
| *hanako_control_bbg* | 58 | 0 | 44 |

*yyr_river* est donc celui où le graphe en ignore le plus. Ses premières candidates de deux cartes contiennent presque toutes une Legend appelée à chaque partie : elles disent d'abord quand ce deck va bien. Les
départager demande de les comparer à ce que creuse n'importe quelle fenêtre du même deck, ce que cette partie ne compte pas.

<a id="liees"></a>
**Les cartes liées qui ne font aucune combo** : dans la fenêtre, aucune, puisque le même tour compte. Restent les paires jouées seulement à plus de trois tours l'une de l'autre, une par
partie : 2 613 chez *yyr_river*, 2 529 chez *ola_rrg* et 3 182 chez *hanako_control_bbg*, contre 21 595, 19 146 et 56 896 dans la fenêtre. Parmi celles-ci, 10 à 12 % ne le sont qu'au même tour. Ces nombres viennent
de la même copie jetable ; ils situent la définition et ne sont pas une référence.

<a id="ligne"></a>
## Ce qu'une ligne porte

`combos` est sous chaque position, `opponents[].first` et `.second`. **Les deux sièges y sont comptés, chacun dans sa part**, `deck` pour le deck étudié et `opponent` pour
l'adversaire, comme dans [`values`](synthesis.md#values) :

```text
{"limit": 100, "points": {"eddies": 5, "cards": 5, "power": 1, "gigs": 5},
 "deck":     {"graph": {"suites": […], "others": […]}},
 "opponent": {"graph": {"suites": […], "others": […]}}}
```

Chaque siège porte en plus `outside`, de la même forme que `graph`, quand la campagne demande [les suites hors du graphe](#hors-graphe).

La position est celle du **deck étudié** : sous `first`, l'adversaire joue second.

| Clef | Ce qu'elle compte | Se divise par |
|---|---|---|
| `cards` | la suite, dans l'ordre joué : elle nomme la ligne | — |
| `games` | les parties où ce siège l'a jouée | `games` de la position |
| `wins` | celles que **ce siège** a gagnées | `games` de la ligne |
| `value` | [la value](#value) de la fois retenue, en points ; `total` n'est négatif ou nul que pour un [début](#limite) | `games` : **la value moyenne par partie** |
| `startTurn` | le tour propre du siège où cette fois commence | `games` : **le tour moyen de départ** |
| `gap` | [l'écart](#ecart) : les tours entre sa première carte et sa dernière | `games` : **l'écart moyen** |
| `powerPlayed`, `eddiesSpent`, `rivalPowerDefeated`, `gigsStolen` | [les quatre mesures](#mesures) du siège | `games` |
| `opponentLists` | dans les parties de combien de listes de cette signature adverse elle a été jouée | la longueur de `lists` |
| `examples` | [quelques rangs](#exemples) | — |
| `ways` | dans `graph` seulement : [les façons dont elle a été jouée](#facons) | — |

`value`, `startTurn`, `gap` et les mesures portent `total` et `inWins`, comme [`measures`](synthesis.md#mesures) : `inWins` se divise par `wins`. `value.inWins` peut dépasser `value.total`,
quand les défaites coûtent.

- **Les lignes sont dans l'ordre de `cards`**, carte par carte, par octets, la plus courte d'abord quand l'une commence l'autre. Le classement par value se refait en lisant `value.total`.
- **Un taux de victoire se compare entre suites de même longueur et d'écart moyen voisin** : une suite qui prend quatre tours n'existe que dans une partie qui en a quatre.
- **Rien ne s'additionne d'une ligne à l'autre** : une même partie est dans des dizaines de lignes.

<a id="ecart-publie"></a>
### L'écart publié

**`gap` est une somme, comme les autres comptes**, jamais une moyenne déjà divisée : elle s'additionne d'un fil et d'une campagne à l'autre. Un seul écart par ligne, de la première carte à la
dernière. Deux lectures en sortent :

| À calculer | Ce que c'est |
|---|---|
| `gap.total / games` | l'écart moyen, de 0 à 3 |
| `gap.total + games` | les tours des fenêtres retenues : `powerPlayed.total` divisé par eux est la Power jouée **par tour** |

Il est de 1,5 en moyenne pour deux cartes, 2,2 pour trois et 2,5 pour quatre dans [la mesure](#mesure), à peu près pareil dans les trois decks. À deux cartes, 13 à 17 % des fois retenues ont un écart de 0.

<a id="mesures"></a>
### Les quatre mesures

Ce sont celles de [`measures`](synthesis.md#mesures), prises pour le siège sur [la fenêtre retenue](#depart), **tours sautés compris** : pour chacun de ses
propres tours, de son début au début du tour adverse qui suit, effets de fin de tour compris. Les tours adverses n'y sont pas, alors que [la value](#moments) relève l'adversaire à la fin des siens.

- **Ce sont les mesures des tours entiers, pas des cartes** : ce que Viktor fait pendant `6th Street → Royce` y est. Elles disent ce que le siège a fait pendant qu'il
  jouait la combo, pas ce qu'elle a causé.
- **Plus l'écart est grand, plus les mesures le sont** : deux combos d'écarts différents se comparent [par tour](#ecart-publie), pas par partie. La value n'a pas ce défaut : elle retire ce que
  l'adversaire a gagné pendant les mêmes tours.
- **Deux combos qui ont la même fenêtre ont la même value et les mêmes mesures** pour cette partie, quel que soit leur nombre de cartes. Seules les parties où l'une est jouée sans l'autre les séparent.

<a id="derives"></a>
### Les dérives

**Le début d'une suite est cette suite sans sa dernière carte ; elle en est une dérive.** Une suite de deux cartes n'a pas de début : une seule carte n'est pas
une suite. Le début d'une combo est toujours une combo.

**Le lien est le préfixe, et aucun identifiant ne le répète** : le début de `[A, B, C]` est la ligne dont `cards` est `[A, B]`. Il est
[toujours écrit](#limite), et l'ordre des lignes range les dérives juste après lui.

**Il en ajoute peu** : 94 lignes à côté de 400 dans une campagne de 96 parties, 114 dans une de 104, dont la moitié sans value ; 11 à 20 par siège en 2 000 parties.

**Il tient, quelle que soit la fois retenue** : dans une partie qui joue la dérive, ses premières cartes sont jouées dans la même fenêtre, donc le début l'est aussi. `games` d'un début est au moins celui de
chacune de ses dérives. **C'est tout ce qui se compare** :

- **la fois retenue peut différer** : le début ne part pas du même tour que sa dérive dans 7 à 9 % des cas chez les combos de trois cartes, 3 à 5 % chez celles de quatre. Les mesures d'une dérive ne sont donc pas toujours
  celles de son début plus quelques tours ;
- **un début peut valoir plus que sa dérive**, dans 25 à 48 % des cas : jouer la carte de plus a pris un tour où l'adversaire a gagné davantage ;
- **la somme des dérives ne fait pas le début** : une partie peut finir là, une dérive être écartée, et une même partie en porter plusieurs.

<a id="issues"></a>
### Les issues d'un début

**Ce qu'un début est devenu dans une partie** : quelle carte l'a suivi, ou pourquoi aucune, et ce que l'adversaire a joué avant. C'est là que se liront un DRIFT et un BREAK
([ADR 0927](../../../../../docs/adr/0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md),
[0928](../../../../../docs/adr/0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md),
[0929](../../../../../docs/adr/0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md)).
**Ce contrat est écrit, le compte ne l'est pas** : il vient avec [E17/2.1](../../../../../docs/tasks/cyberpunk/E17-playbook/2.1-le-releve-des-issues-d-un-debut.md) et [2.2](../../../../../docs/tasks/cyberpunk/E17-playbook/2.2-le-releve-du-contre.md).

**Ici, un début a une, deux ou trois cartes.** `A → B` et `A → N` ont `A` pour début commun. Rien d'autre ne change : une carte seule n'est toujours [pas une combo](#suite), et n'a pas de ligne
dans `suites`. Une suite [hors du graphe](#hors-graphe) n'a pas d'issues : elle n'est qu'une candidate, et un play est fait de cartes liées.

**Une partie donne à chaque début joué par un siège une issue, et une seule** :

| Issue | Clef | Quand |
|---|---|---|
| **suivi**, vers telle dérive | `followed` | une carte liée à une des siennes a été jouée après lui, dans la fenêtre ; **la première** nomme la dérive |
| **interrompu** | `interrupted` | la fenêtre s'est fermée sans elle, la partie continuant |
| **fini avec la partie** | `gameOver` | la partie s'est terminée avant que la fenêtre se ferme |

<a id="fermeture"></a>
**La fenêtre se ferme à la fin du troisième tour propre du siège après celui de la première carte**, quelle que soit la longueur du début : parti au tour 2, il a jusqu'à la fin du tour 5. C'est
[la fenêtre d'une combo](#ecart), vue d'avance : une carte jouée plus tard ne ferait pas une dérive. Le temps qui reste dépend donc du début : une carte du tour 2 a trois tours devant elle, `6th Street → Zetatech`,
des tours 2 à 4, n'en a qu'un. Si ce troisième tour n'a pas lieu, ou si la partie se termine pendant lui, le début est fini avec la partie.

<a id="fois-suivie"></a>
**La fois lue est la première qui a une suite ; s'il n'y en a aucune, la première tout court.** Une partie peut jouer un début plusieurs fois ; ses fois se rangent par la place de sa première carte dans l'ordre de jeu,
puis de la deuxième, puis de la troisième. *Interrompu* et *fini avec la partie* disent donc qu'**aucune dérive de ce début n'a été jouée dans cette partie**.

Ce n'est pas [la fois retenue](#depart), celle qui creuse le plus, parce qu'elle contredirait `suites`. Au rang 1 de [l'exemple](#exemple), `River Ward → Mantis Blades` a été joué au tour 1, puis fini de nouveau
par les *Mantis Blades* du tour 4 ; la fois retenue va jusqu'au tour 4, où plus rien ne suit. Le début se lirait *interrompu*, alors que sa dérive `River Ward → Mantis Blades → Zetatech` a une ligne pour cette même
partie.

<a id="value-issue"></a>
**Un suivi porte la value de sa dérive**, [chiffrée](#chiffrer) du tour de la première carte à celui de la carte qui suit, pour la fois lue. Elle se compare d'une dérive à l'autre du même début. Elle ne dépasse jamais, dans une
partie, celle de la ligne de la dérive dans `suites`, qui est prise à la meilleure fois. Les deux autres issues n'en portent pas : aucune dérive n'a été jouée.

<a id="contre"></a>
#### Le contre

**Le contre est ce que l'adversaire a [joué, appelé ou activé](#action) après la dernière carte du début**, jusqu'à la carte qui suit, la fermeture de la fenêtre ou la fin de la partie.

- **Ses réactions pendant le tour du siège y entrent** (9.7 à 9.10) : une Legend appelée, une Unit qui active son {Blocker} (11.28.2), un Program ou un effet {Quick}. C'est la différence avec
  [les tours qui comptent](#tour) d'une combo.
- **Par son nom, une fois par partie** : *Alt Cunningham* appelée puis activée dans l'intervalle compte une partie.
- **L'ordre de jeu fait foi** : ce qu'il joue en réponse à la dernière carte du début est dans le contre ; ce qu'il joue en réponse à la carte qui suit n'y est pas, mais dans celui du début d'une carte de plus.
- **`none` compte les parties où il n'a rien joué** dans l'intervalle : c'est une réponse, pas un relevé absent.
- **Il ne dit pas la cause.** Le même contre peut être là quand la ligne tient ; c'est en comparant `games` d'une carte d'une issue à l'autre qu'on verra si elle pèse.

**Toutes ses cartes sont gardées**, pas seulement les plus jouées comme [les façons](#facons). Trois cartes ne diraient que ce qu'il joue à chaque partie, ses Legends d'abord ; et une carte absente d'une issue
serait inconnue, pas à zéro, donc rien ne se comparerait ni ne s'additionnerait d'une campagne à l'autre. Leur nombre est borné par les noms de ses listes, jamais par les parties : 18 pour *hanako_control_bbg*, 22 pour *yyr_river*.
[Ce que cela pèse](#taille-issues).

<a id="ligne-issue"></a>
#### Ce qu'une ligne porte

`starts` est à côté de `suites` et de `others`, dans `graph` et pour chacun des deux sièges : **une ligne par début d'une combo écrite**, dans l'ordre de `cards`.

```json
{"cards": ["6th-street-recruits", "zetatech-faceplate"], "games": 2, "wins": 1,
 "followed": [{"card": "zetatech-faceplate", "games": 1, "wins": 0, "value": {"total": 33, "inWins": 0}, "counter": {"none": 1, "cards": []}}],
 "interrupted": {"games": 1, "wins": 1, "counter": {"none": 0, "cards": [{"card": "alt-cunningham-soulkiller-architect", "games": 1},
                                                                     {"card": "maman-brigitte-spirit-of-death", "games": 1}]}},
 "gameOver": {"games": 0, "wins": 0, "counter": {"none": 0, "cards": []}}}
```

| Clef | Ce qu'elle compte |
|---|---|
| `cards` | le début, d'une à trois cartes : il nomme la ligne |
| `games`, `wins` | les parties où ce siège l'a joué, et celles qu'il a gagnées ; pour deux ou trois cartes, ce sont ceux de sa ligne dans `suites` |
| `followed[]` | une ligne par dérive, nommée par `card`, la carte qui suit, dans l'ordre de `card`, **que la dérive soit écrite dans `suites` ou non** |
| `interrupted`, `gameOver` | toujours écrites, même à zéro |
| `value` | la value de la dérive, `total` et `inWins` |
| `counter` | le contre : `none`, et `cards`, dans l'ordre de `card`, chacune avec ses parties |

- **Les issues s'additionnent aux parties** : `games` est la somme de ceux de `followed`, d'`interrupted` et de `gameOver` ; `wins` aussi.
- **Tout est compté [avant la coupe](#memoire)** : une dérive que la limite écarte de `suites` reste dans `followed`. Une carte qui n'y est pas compte zéro.
- **Une dérive a dans `suites` au moins autant de parties que dans `followed`** : elle peut avoir été jouée sans que sa dernière carte soit la première à suivre.
- **[D'une campagne à l'autre](#additionner)**, dans les mêmes conditions, tout s'additionne pour un début écrit des deux côtés.

<a id="drift-break"></a>
#### Où se lisent un DRIFT et un BREAK

**La synthèse compte des issues, elle ne nomme ni l'un ni l'autre** : il faut une ligne pour dire qu'on en est sorti, et elle n'en connaît pas. La dérivation du playbook la connaît, et c'est elle qui les nomme
([E17/3.2](../../../../../docs/tasks/cyberpunk/E17-playbook/3.2-le-playbook-d-un-deck-derive.md)) : un *suivi* hors de la ligne est un DRIFT, un *interrompu* un BREAK, un *fini avec la partie* ni l'un ni l'autre. **Un
DRIFT n'est pas un échec** : il peut être subi ou choisi, et valoir plus que la ligne ; sa value et son contre se lisent à côté, sans dire lequel des deux il a été.

Deux précautions, que l'exemple montre :

- **Être suivi d'abord par une autre carte n'empêche pas de tenir la ligne.** `River Ward → Zetatech` est la combo de *River Ward* qui creuse le plus, et les deux parties l'ont jouée ; mais *Mantis Blades* ou *Meredith* a suivi
  *River Ward* avant *Zetatech*. Lu sur la seule première carte, ce sont deux DRIFT ; lu sur toute la fenêtre, la ligne est tenue deux fois. **Les deux comptes sont dans la synthèse** : les parties où la ligne est tenue
  sont `games` de la suite début + carte de la ligne, et les suivis qui ne la tiennent pas, le reste de `followed`, au total et [non dérive par dérive](../playbook/README.md#manque). Sur les débuts du deck étudié dont la ligne continue, 10 parties : la carte de la ligne suit la première dans 5, et est jouée dans la fenêtre dans 9.
  Chez l'adversaire, 2 et 6 sur 8.
- **Un début qui est toute la ligne n'a ni DRIFT ni BREAK** : si `A → B` creuse plus que `A → B → C`, le play finit à `B`, et rien n'est interrompu après lui.

<a id="exemple-issues"></a>
#### L'exemple, à la main

[`starts-example.json`](starts-example.json) porte les débuts des combos écrites dans [`combos-example.json`](combos-example.json), sur [les deux mêmes parties](#exemple) : 14 pour le deck étudié, dont 4 d'une carte, et 11 pour
l'adversaire, dont 2. Ce que *hanako_control_bbg* joue, à chacun de ses tours, qui suit le tour de même numéro de *yyr_river* :

| Tour | Rang 0 | Rang 1 |
|---|---|---|
| 1 | *Alt Cunningham* appelée, *Jacked-In Voodoo Boy*, *Alt* activée | *Alt* appelée, *Three Mouths*, *Trust No One* |
| 2 | *Hanako Arasaka* appelée, *Chrome Reverie*, *Alt* activée | *Hanako* appelée, *Pepe Najarro* |
| 3 | *Jackie Welles* appelé, *Jacked-In Voodoo Boy*, *Peace Offering*, *Alt* activée | *Jackie* appelé, *Pepe Najarro*, *Hanako* activée |
| 4 | *Maman Brigitte*, *Alt* activée | *Maman Brigitte*, *Alt* et *Hanako* activées |
| 5 | *Maman Brigitte*, *Alt* et *Hanako* activées | *Pyramid Song*, *Memory Relapse*, *Hanako* et *Alt* activées |

| Début | Partie | Issue | Value | Contre |
|---|---|---|---:|---|
| `River Ward`, une seule carte | rang 0, tour 1 | suivi, *Meredith* au tour 4 | (25 − 0) − (10 − 0) = +15 | six cartes, celles de ses tours 1 à 3 |
| | rang 1, tour 1 | suivi, *Mantis Blades* le même tour | (0 − 0) − (10 − 0) = −10 | aucune |
| `6th Street → Zetatech` | rang 0, tours 2 à 4 | **interrompu** : fermée à la fin du tour 5, où *Johnny* et *Bombus* ne sont liés à aucune des deux | — | *Alt*, *Maman Brigitte* |
| | rang 1, tours 2 à 4 | suivi, la seconde *Zetatech* | (40 − 0) − (17 − 10) = +33 | aucune |
| `Zetatech`, une seule carte | rang 0, tour 4 | **fini avec la partie** : fermée à la fin du tour 7, elle s'arrête à l'ouverture du sixième | — | *Alt*, *Hanako*, *Maman Brigitte* |
| | rang 1, tour 4 | suivi, la seconde *Zetatech* | (40 − 21) − (17 − 11) = +13 | aucune |

*River Ward* est donc suivi vers deux dérives, DRIFT mutuels, 25 points d'écart entre elles. Les 23 issues du deck étudié : 18 suivis, 3 interrompus, 2 finis avec la partie ; les 15 de l'adversaire : 14, 1 et 0.

**Ce que changeraient les autres lectures**, sur les 69 issues que ces deux parties donnaient quand quinze suites de chaque longueur étaient écrites :

| Au lieu de | Lire | Changent |
|---|---|---|
| la fenêtre depuis la première carte | trois tours après la **dernière** carte du début | 5 : tous les interrompus deviennent finis avec la partie. Et une carte de plus y ferait une suite de plus de quatre tours, qui n'est pas une combo |
| la première fois suivie | la fois retenue | 12 : 2 du deck étudié, dont `River Ward → Mantis Blades` ci-dessus, et 10 de l'adversaire, dont les Legends s'activent à chaque tour |
| | la toute première fois | 1 : `Mantis Blades` au rang 1, du tour 1, interrompu ; la seconde, du tour 4, est suivie de *River Ward* |

Aucune des deux parties n'a de réaction : ce cas du [contre](#contre) demandera son propre test.

<a id="taille-issues"></a>
#### Ce que cela pèse, estimé

**Rien n'est mesuré : le compte n'existe pas.** L'estimation part de la campagne n° 12 de la base de développement, *yyr_river* contre *hanako_control_bbg*, `mcts` des deux côtés, 104 parties, limite 100, [sa coupe refaite hors ligne](../../../../../docs/tasks/cyberpunk/E17-playbook/2.5-la-coupe-des-combos-reprise.md#mesures) : ses combos disent
combien de débuts seraient écrits. Le poids d'une ligne est celui de [l'exemple](#exemple-issues) : 237 octets par début, 121 par dérive, 49 par carte d'un contre.

| Par signature, par position | *yyr_river* | *hanako_control_bbg* |
|---|---:|---:|
| Débuts écrits | 65 à 73 | 57 à 67 |
| — dont d'une seule carte | 11 ou 12 | 9 à 13 |
| Lignes de `followed`, au plus environ | 200 | 380 |
| Sans aucun contre | 0,04 Mo | 0,06 Mo |
| Trois cartes par contre | 0,09 Mo | 0,14 Mo |
| **Toutes les cartes**, chaque contre plein | 0,3 Mo | 0,6 Mo |

- **Les débuts d'une seule carte sont environ un sur six** : 9 à 13 lignes par siège, au plus une par nom de la liste, quel que soit le nombre de parties.
- **Le contre fait presque tout le poids.** Garder toutes les cartes ajouterait au plus 0,9 Mo par signature et par position, trois fois [ce que pèsent les combos](speed.md#taille-combos). C'est un plafond : il suppose que chaque issue a vu
  toutes les cartes de l'adversaire, ce qu'une campagne courte n'approche pas. Dans l'exemple, un contre a moins de deux cartes en moyenne.
- **À mesurer par la 2.1 et la 2.2.** Contre une ou deux signatures, le plafond tient. Contre sept, aux deux positions, il ajouterait jusqu'à 13 Mo à une synthèse de 6, que PHP relit [avec 72 Mo](#plafond) sur 512 : si la
  mesure l'approche, le contre devra recevoir une limite, publiée comme celle des suites.

<a id="demander-issues"></a>
#### Les demander

**`starts` est un nom de plus dans `synthesis`**, à côté de [`combos`](#demander), sans laquelle elle n'a pas de sens : ses lignes sont les débuts des combos écrites. La configuration l'acceptera quand le moteur la comptera ; d'ici là elle la refuse.
La synthèse sera alors au [format `2.1`](synthesis.md#versions), une version mineure : `starts` est une clef facultative de plus, tout le reste garde son sens, et une campagne qui ne la demande pas rend la même synthèse qu'avant, à l'octet.

<a id="facons"></a>
### Les façons dont une combo a été jouée

Une façon est **tout ce que le siège a joué pendant [la fenêtre retenue](#depart)**, tours sautés compris, les cartes liées
et les autres. Un tour s'y écrit comme la liste de ses cartes, une entrée par action, dans l'ordre de leurs clefs, comme [une main de départ](synthesis.md#main) :
l'ordre de jeu est perdu, une carte jouée deux fois y est deux fois.

**Une façon a donc `écart + 1` tours, d'un à quatre** ; un tour sauté où rien n'a été joué s'y écrit `[]`. La même combo jouée
à deux écarts différents a deux façons. Sa première carte est au premier tour, sa dernière au dernier.

`ways` porte `distinct`, le nombre de façons différentes, et `most`, **les trois plus jouées**, chacune avec ses parties et ses victoires, par `games` décroissant puis dans l'ordre
de `turns`. Une partie donne à une combo une façon. Les parties que `most` ne montre pas sont `games` moins la somme des siennes.

- **Une façon se répète peu** : parmi les 100 premières de chaque longueur, les trois premières tiennent 13 à 29 % des parties d'une combo de deux cartes selon le deck, et 3 à 40 % de
  quatre cartes. C'est un aperçu de la combo, pas son résumé.
- **Une suite hors du graphe n'en a pas** : elle n'est qu'une candidate.

<a id="exemples"></a>
### Les parties en exemple

`examples` porte **les trois plus petits [rangs](campaign.md#le-rang)** où la suite a été jouée par ce siège, croissants, ou moins s'il n'y en a pas trois. Deux fils
gardent chacun leurs trois plus petits, et les trois plus petits des deux sont les bons. Chaque rang se rejoue par `make cyberpunk-campaign-game`.
Ils ne sont choisis ni pour leur résultat ni pour leur value : une suite peut n'y montrer que des défaites.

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
| l'échelle de la value | `points` |

Exemple : une combo de *hanako_control_bbg* comptée dans `opponent` sous `first`, quand *yyr_river* est étudié, s'ajoute à la même combo comptée dans `deck` sous `second`, quand
*hanako_control_bbg* est étudié contre la signature `yyr`. Ne comparer que des clefs, sans ces conditions, reste permis ; l'addition, elle, mélangerait des situations.

- **S'additionnent** : `games`, `wins`, `value`, `startTurn`, `gap` et les quatre mesures ; et tout ce que porte [une issue](#ligne-issue), contre compris.
- **Ne s'additionnent pas** : `opponentLists`, une même liste pouvant être dans les deux ; `examples`, un rang n'ayant de sens que dans sa campagne ; `ways`, dont seules
  trois façons sont gardées.
- **Une ligne absente n'est pas un zéro** quand `others` compte des suites de sa longueur : sa value totale est au plus celle de la dernière gardée, ou elle est sans value, et son nombre de parties est inconnu, peut-être
  grand. Une combo gardée d'un côté et absente de l'autre ne s'additionne pas : la somme pencherait vers le haut.
- **Deux campagnes qui ont la même graine, le même deck et la même liste adverse ont joué les mêmes parties** : elles ne s'additionnent pas.

<a id="index"></a>
## L'index : une combo, ses résultats par matchup

**Une combo a plusieurs performances, selon le matchup** ([ADR 0933](../../../../../docs/adr/0933-une-campagne-garde-ses-cent-combos-les-plus-fortes-par-siege-et-par-position-aucune-sans-value-et-leurs-resultats-s-indexent-par-combo.md)). La synthèse les range par campagne ; la table
[`cyberpunk_combo_performances`](../../.agent/database.md#combos) les range par combo : une ligne par campagne, siège, signature adverse et position.

- **Tout est dit du côté de qui joue la combo.** Une ligne de la part `opponent`, écrite sous `first`, porte la signature de l'adversaire, celle du deck étudié en face, et la position `second`. Deux lignes de la même situation ont donc
  les mêmes colonnes, quel que soit le deck étudié.
- **Elle recopie [ce qui s'additionne](#additionner)**, dont la value qui classe. `opponentLists`, `examples`, `ways` et `others` se relisent dans la synthèse.
- **Y entrent les combos écrites, débuts compris** : un début sans value y est, parce qu'une dérive a besoin de lui. **Les [suites hors du graphe](#hors-graphe) n'y entrent pas** : elles ne peuvent pas devenir un play.
- **Une ligne absente n'est pas un zéro**, ici non plus : la campagne ne l'a pas écrite, ou n'a pas compté ses combos.
- **La signature du deck étudié est lue de sa liste**, la seule chose que la synthèse ne dit pas.

<a id="clef"></a>
**La clef est la suite des cartes en un seul texte, une espace entre deux** : `6th-street-recruits zetatech-faceplate`. Une empreinte serait plus courte, mais ne se lirait pas et ne rendrait qu'une combo à la fois. L'espace n'est dans aucun nom de carte et se range avant tous leurs
caractères ; comparées par octets, les clefs sont donc dans [l'ordre des lignes](#ligne), et les dérives d'un début, ou toutes les combos d'une première carte, se suivent dans l'index : de la clef suivie d'une espace à la clef suivie de `!`.

<a id="format-1-3"></a>
**Une synthèse au format `1.3` est indexée, recoupée comme une `2.0`.** Elle gardait [`limit` suites de chaque longueur](synthesis.md#versions) : tout ce que la coupe d'aujourd'hui garde y est, avec les mêmes nombres. L'index porte donc les lignes que le moteur
écrirait aujourd'hui, et deux campagnes des deux formats se lisent ensemble.

<a id="lire-l-index"></a>
### Lire une combo

`Simulation/Combos/ComboPerformances` rend les performances d'une combo, une par situation. **Une situation est une signature d'en face, une position et des conditions** : les comportements des deux sièges, les variantes imposées, le budget de recherche si l'un cherche, et
l'échelle de la value. Les conditions sont dites de qui joue (`own`, `rival`), et `conditions` en est l'empreinte, douze caractères.

- **Dans une situation, les lignes s'additionnent ; deux situations restent côte à côte.** `campaigns` nomme celles qui font la somme, et elles seules.
- **Les mêmes parties ne comptent qu'une fois.** Deux lignes en partagent quand elles ont le même siège, la même graine, le même deck étudié et une liste adverse en commun. La campagne qui a le plus de graines entre dans la somme, la première stockée à égalité ; l'autre est rendue
  dans `apart`, avec ses nombres et les campagnes qui ont les mêmes parties.
- **Ce que l'index ne voit pas** : une campagne ne dit pas [avec quelles cartes ni quel moteur](#additionner) elle a été jouée. Après un changement de l'un ou de l'autre, il additionne des mesures différentes ; il faut supprimer les campagnes d'avant.

<a id="reconstruire"></a>
### Le remplir, le reconstruire

**Une campagne remplit l'index dès qu'elle est stockée**, par la commande comme par l'API. Si cela échoue, la campagne reste, et le journal d'erreurs le dit.

```bash
make cyberpunk-combos-index                   # écrit les campagnes dont les lignes manquent ou diffèrent
make cyberpunk-combos-index ARGS=--dry-run    # dit lesquelles, n'écrit rien
make cyberpunk-combos-index ARGS=--check      # n'écrit rien, sort non nul s'il y en a
```

Une campagne dont la liste étudiée n'existe plus ne se dérive plus : la commande la nomme, laisse ses lignes et sort non nul.

<a id="index-des-issues"></a>
**Les [issues d'un début](#issues) auront leur table**, quand [E17/2.1](../../../../../docs/tasks/cyberpunk/E17-playbook/2.1-le-releve-des-issues-d-un-debut.md) et [2.2](../../../../../docs/tasks/cyberpunk/E17-playbook/2.2-le-releve-du-contre.md) les compteront. Proposé : les mêmes colonnes de
situation, le début sous la même clef, et une ligne par issue, `followed` avec sa carte, `interrupted` ou `gameOver`, avec ses parties, ses victoires, sa value et son contre en JSON. Pas ici : un début d'une seule carte n'est pas une combo, et un début a plusieurs issues.

<a id="demander"></a>
## La demander

**`combos` est un nom de plus dans `synthesis`** de [la configuration](campaign.md#synthese), qui reste en `1.0` comme pour `values`. Elle se demande sous
tout comportement ; sous `baseline`, elle décrit `baseline`. Non demandée, la clef `combos` n'est pas écrite. Demandée, les deux sièges y sont toujours.

**`outside` demande en plus [les suites hors du graphe](#hors-graphe)**. C'est une famille de `combos` : seule, elle est refusée.

**La synthèse est alors au format `2.0`**, avec ou sans `outside` ([les versions](synthesis.md#versions)). C'est une version majeure, parce que `limit` a changé de sens et qu'`outside` n'est plus toujours là
([ADR 0911](../../../../../docs/adr/0911-une-structure-versionnee-est-compatible-ou-change-de-version-majeure.md)) : au format `1.3`, `limit` comptait les suites de chaque famille et de chaque longueur, sans value comprises. Une
synthèse stockée en `1.3` se lit toujours ; [la rejouer](campaign.md#lancer) en rend une en `2.0`, et la commande le dit. Une campagne qui ne la demande pas rend la même synthèse qu'avant, à l'octet.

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

<a id="avances"></a>
**Leurs avances**, en [points](#chiffrer), à la fin de chaque propre tour. Entre parenthèses, l'écart à la règle : €$, cartes, Gigs, puis la Power :

| Tour | Rang 0, *yyr_river* | Rang 0, adversaire | Rang 1, *yyr_river* | Rang 1, adversaire |
|---:|---|---|---|---|
| 1 | 0 (0, 0, 0, 0) | −5 (−1, 0, 0, 0) | 0 (0, 0, 0, 0) | 10 (0, 2, 0, 0) |
| 2 | 10 (0, 2, 0, 0) | 2 (−1, 0, 1, 2) | 10 (0, 2, 0, 0) | 10 (0, 2, 0, 0) |
| 3 | 5 (0, 2, −1, 0) | 15 (−1, 3, 1, 0) | 21 (0, 2, 1, 6) | 11 (−1, 2, 0, 6) |
| 4 | 25 (0, 2, 1, 10) | 10 (−1, 4, −1, 0) | 40 (0, 4, 2, 10) | 17 (−2, 3, 0, 12) |
| 5 | 39 (0, 3, 3, 9) | 3 (−2, 4, −2, 3) | 39 (0, 7, 0, 4) | 39 (0, 4, 2, 9) |
| 6 | — | — | 30 (−1, 9, −2, 0) | — : 39 répété |

**La vérification** : les deux parties font 49 de Power jouée, 59 €$, 17 de Power vaincue et 7 Gigs, ce que `measures` de cette campagne rend.

**Ses combos** : 7 dans le rang 0, 52 dans le rang 1, dont 5 dans les deux, soit 54 lignes : 14 de deux cartes, 20 de trois et 20 de quatre. Les 14 de deux cartes, dans l'ordre de leur value totale :

| Combo | Rang 0 : fenêtre, value | Rang 1 : fenêtre, value | Total | Un lien |
|---|---|---|---:|---|
| `6th Street → Zetatech` | tours 2 à 4, +10 | tours 2 à 4, +33 | 43 | `gig:different_values` |
| `River Ward → Zetatech` | tours 1 à 4, +15 | tours 1 à 4, +23 | 38 | `type:gear_equipped` |
| `Royce → Zetatech` | tours 3 à 4, +7 | tours 3 à 4, +23 | 30 | `gig:street_cred` |
| `River Ward → Mantis Blades` | — | tours 1 à 4, +23 | 23 | `type:gear_equipped` |
| `River Ward → Meredith` | tours 1 à 4, +15 | — | 15 | `zone:trash` |
| `Zetatech → Zetatech` | — | tour 4, +13 | 13 | `gig:different_values` |
| `6th Street → Dexter` | — | tours 2 à 5, +10 | 10 | `gig:street_cred` |
| `6th Street → Royce` | tours 2 à 3, −15 | tours 2 à 3, +20 | 5 | `gig:street_cred` |
| `Royce → Dexter` | — | tours 3 à 5, 0 | 0 | `gig:street_cred` |
| `Live with the Aftermath → River Ward` | — | tour 6, −9 | −9 | `event:defeated` |
| `Zetatech → Dexter` | — | tours 4 à 5, −10 | −10 | `gig:street_cred` |
| `Mantis Blades → River Ward` | — | tours 4 à 6, −19 | −19 | `type:gear_equipped` |
| `Zetatech → River Ward` | — | tours 4 à 6, −19 | −19 | `type:gear_equipped` |
| `Dexter → Live with the Aftermath` | — | tour 5, −23 | −23 | `event:defeated` |

- **`Zetatech → Zetatech` et `Dexter → Live with the Aftermath` tiennent en un tour**, écart 0. `Mantis Blades → Zetatech` n'est pas une combo : ces deux Gears ne sont pas liés.
- **`6th Street → Royce`** coûte dans la partie gagnée et rapporte dans la partie perdue : au rang 0, l'adversaire a gagné trois cartes et un Gig de plus que la règle pendant ses tours 2 et 3. Une value n'est pas une victoire.
- *Johnny Silverhand* et *Secondhand Bombus*, au tour 5 du rang 0, ne sont liés à rien de ce qui précède : ils ne sont dans aucune combo.

**`River Ward → Zetatech`** s'additionne ainsi :

| | Rang 0 | Rang 1 | `total` | `inWins` |
|---|---:|---:|---:|---:|
| `value` | (25 − 0) − (10 − 0) | (40 − 0) − (17 − 0) | 38 | 15 |
| `startTurn` | 1 | 1 | 2 | 1 |
| `gap` | 4 − 1 | 4 − 1 | 6 | 3 |
| `powerPlayed` | 0 + 6 + 4 + 7 | 2 + 6 + 4 + 6 | 35 | 17 |
| `eddiesSpent` | 1 + 5 + 6 + 6 | 2 + 5 + 6 + 7 | 38 | 18 |
| `rivalPowerDefeated` | 0 + 0 + 2 + 0 | 0 + 0 + 0 + 0 | 2 | 2 |
| `gigsStolen` | 0 + 0 + 0 + 2 | 0 + 0 + 1 + 2 | 5 | 2 |

```json
{"cards": ["river-ward-detective-on-the-hunt", "zetatech-faceplate"], "games": 2, "wins": 1, "value": {"total": 38, "inWins": 15},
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

Value moyenne : 38 / 2 = +19, presque quatre tours d'avance. Écart moyen : 6 / 2 = 3 tours. Power jouée par tour : 35 / (6 + 2) = 4,4.

[`combos-example.json`](combos-example.json) porte la partie entière, pour les deux sièges, **avec une limite de 20 et non [celle d'une campagne](#limite)**, et les suites hors du graphe demandées :
le fichier reste lisible, à 56 Ko, et montre ce que la limite écarte et les débuts qu'elle fait ajouter. Les suites jouées, et celles qui sont écrites, débuts compris :

| | Combos jouées | Écrites | Hors du graphe, jouées | Écrites |
|---|---:|---:|---:|---:|
| `deck` | 54 | 21, dont 1 début | 372 | 25, dont 5 débuts |
| `opponent` | 649 | 22, dont 2 débuts | 86 | 21, dont 1 début |

Le début ajouté chez les combos du deck étudié est `6th Street → Royce`, à +5 : 27 combos ont une value positive, il n'est pas dans les vingt premières, et il est là pour `6th Street → Royce → Zetatech`. Hors du graphe, le début
ajouté chez l'adversaire est sans value : il ne serait pas écrit pour lui-même. L'adversaire gagne le rang 1, donc ses `wins` y sont. Aucune des deux
parties n'a de tour vide, de carte jouée par un effet, de réaction, ni de fin pendant un tour.

<a id="a-ecrire"></a>
<a id="gardes"></a>
## Comment elle se compte, et ce qui la tient

- **Le moteur** : `native/cyberpunk/src/count/plays.rs` garde de chaque partie, pour chaque propre tour des deux sièges, ses cartes dans [l'ordre des coups](#ordre), ses quatre relevés et ses quatre mesures,
  [le tour coupé par la fin](#moments) compris ; `campaign/combos/` en fait les suites. La partie [`values`](synthesis.md#values) n'y gagne rien : le tour coupé n'y est pas.
- **PHP envoie ce que le service n'a pas** ([la requête](http.md#combos), `Simulation/Combos/CombosAsked`) : les liens entre les cartes de toutes les listes de la campagne, lus de
  `Deck/Interaction/CyberpunkInteractionIndex` sur les deux cartes seules, jamais de `CyberpunkDeckInteractions`, dont les liens [dépendent du deck](#graphe) ; et l'échelle, les points et ce que la règle donne à
  chaque tour, qui ne sont écrits que dans [`values.json`](../../Resources/Values/values.json). L'index et ce fichier entrent donc dans ce qui peut faire [qu'une campagne se rejoue autrement](campaign.md#lancer).
- **La limite est un paramètre de la requête** : [`combos.limit`](native-config.md#clefs), telle que la campagne l'a recopiée, 20 dans [l'exemple](#exemple). Le plafond est celui du réglage ; la requête n'en a pas.

**La garde** ([`SynthesisCombos`](../../Simulation/SynthesisCombos.php)) refuse une synthèse où :

- `combos` ou `outside` est écrite sans être demandée, ou demandée et pas écrite ;
- une ligne n'est pas dans l'ordre de `cards`, a plus de victoires que de parties, ou plus de parties que la position ;
- un début manque, ou a moins de parties qu'une de ses dérives ;
- une suite au-delà des `limit` premières, ou sans value, n'est le début d'aucune autre ; ou une value positive est écartée alors qu'il reste des places ;
- `gap.total` dépasse `3 × games`, ou `examples` n'est pas fait des trois premiers rangs, croissants ;
- les façons sont plus nombreuses que les parties, un tour vide en ouvre ou en ferme une, ou une façon ne contient pas les cartes de sa combo dans des tours qui se suivent.

Elle ne relit pas les liens. **L'exemple tient le reste** : `CombosExampleTest` compare ligne à ligne ce que le moteur rend à [`combos-example.json`](combos-example.json), et la requête à celle que PHP envoie.

<a id="memoire"></a>
### La mémoire : tout compter avant de couper

**Classer par value demande de tout compter avant de couper** : une suite peu jouée peut monter, donc rien ne s'écarte en route. Les façons, elles, seraient jusqu'à 719 000 par siège en 2 000 parties. Le moteur
passe donc deux fois sur les parties, une fois qu'elles sont toutes jouées :

1. **un premier passage** ne garde de chaque suite que sa value totale et ses parties, soit 24 octets ;
2. **la coupe**, une seule fois, sur le compte entier : les `limit` premières de la famille, sans trier les autres, puis leurs débuts ;
3. **un second passage** compte tout des seules suites gardées, dont les façons des combos.

**Non demandées, les suites hors du graphe ne sont pas comptées du tout**, ni au premier passage ni au second. Seuls les tours joués s'accumulent avec les parties, et rien ne les borne : **environ 3 Ko par partie**. Mesuré à 8 fils, suites hors du graphe comptées, une signature et une position, *yyr_river* contre *hanako_control_bbg* en `baseline` :

| Parties | Sans `combos` | Avec | Mémoire la plus haute, avec |
|---:|---:|---:|---:|
| 2 000 | 1,8 s | 2,1 s | 29 Mo |
| 20 000 | 20,2 s | 23,0 s | 98 Mo |
| 200 000 | 196 s | 269 s | 638 Mo |

**Un million de parties demanderaient environ 3 Go**, par extrapolation ; le total compte, pas sa répartition en signatures. Dans PHP, c'est [la taille de la synthèse](speed.md#taille-combos) qui borne, et elle suit les signatures.

<a id="a-venir"></a>
## Ce qui reste à cadrer : lire une combo à travers les decks

« Quels decks ont accès à cette combo, lesquels l'ont jouée, avec quel résultat » est une lecture de plusieurs campagnes, pas une part de la synthèse. C'est une fiche à venir. Elle
demandera :

- **les listes suivies**, pour [l'accès](#acces) ;
- **les campagnes choisies**, par exemple celles d'un [scénario](campaign.md#scenario), et [ce qui y est pareil](#additionner) : [l'index](#index) tient le second point ;
- **quel deck a joué** : la part `deck` le nomme par la configuration ; la part `opponent` ne le nomme que si une seule liste porte la signature adverse. Sinon, seuls les rangs en
  exemple le disent ;
- **trois réponses à garder distinctes** pour un deck : n'y a pas accès, y a accès et aucune ligne écrite, l'a jouée tant de fois.
