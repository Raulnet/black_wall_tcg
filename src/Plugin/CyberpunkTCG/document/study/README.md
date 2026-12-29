# La première étude des neuf listes, jouées par `baseline`

<a id="etude"></a>

**Elle porte sur les neuf listes suivies ce jour-là** : `gig_control_ggy`, `hanako_control_bbg`, `ideal_blue_mono_bbb`, `ola_rrg`, `ola_rrg_jackie`, `ola_rry`, `relic_smasher_yyy`, `yyr` et `yyr_river`. Une liste venue
après, comme `bbg_meta_2026`, n'y est ni étudiée ni adversaire : [les configurations](campaigns/) nomment les leurs.

Ces neuf listes de [`Resources/Decks/`](../../Resources/Decks/), chacune étudiée contre les neuf, la sienne comprise, en huit variantes. Née
avec la fiche [cyberpunk E14/5.2](../../../../../docs/tasks/cyberpunk/E14-simulations/5.2-la-premiere-etude.md), jouée le 2026-12-25 sur le
contenu `1.4` du moteur. Toutes les tables, avec leurs échantillons, sont dans **[`tables.md`](tables.md)**, générées depuis les campagnes ; cette
page dit comment les lire et ce qui en ressort. La recherche a [la sienne](search/README.md), sur les dix listes, prête et pas encore jouée, comme [les campagnes du playbook](playbook/README.md). Les values de ces listes ont [leur étude](values/README.md), sur ses propres campagnes ; ses parties de la graine 11 sont
[les mêmes que celles d'ici](values/README.md#premiere-etude).

<a id="lire"></a>
## Avant de lire un chiffre

- **C'est `baseline` qui joue, des deux côtés.** Il ne bloque pas, ne réagit pas, ne refuse aucun effet et garde toujours sa main ([ce qu'il
  fait](../engine/README.md)). Un taux dit ce que valent deux listes jouées ainsi, pas ce que valent les decks.
- **L'échantillon est la main, pas la partie.** Une main de départ donne 72 parties (neuf listes × huit variantes), qui ne sont pas indépendantes : huit listes
  ont **1 500 mains**, `yyr_river` **300**.
- **`yyr_river` n'a qu'une campagne sur cinq** : l'étude a été arrêtée avant ses quatre autres, le volume étant déjà jugé trop grand. Ses chiffres sont ceux de la
  seule graine 11, sans rien pour dire ce qu'une autre graine ferait bouger. Comme adversaire, elle est complète.
- **Un adversaire est une signature.** `rrg` et `yyr` additionnent deux listes ; la synthèse ne les sépare pas.
- **Rien ici n'est un plan de jeu**, et aucun seuil n'écarte une ligne : celles qui reposent sur dix mains ou moins portent un **†**.

<a id="campagnes"></a>
## Les campagnes

**41 campagnes, 885 600 parties, aucune égalité.** Une [configuration](campaigns/) par liste : 9 adversaires × 300 graines × 8 variantes = 21 600 parties.
La même configuration est jouée avec les graines de campagne **11, 12, 13, 14 et 15** ; `yyr_river` avec la **11** seule. L'empreinte de chaque synthèse est
[à la fin des tables](tables.md#empreintes).

```bash
make cyberpunk-study-play                      # les 41 campagnes, dans la base de la pile : 47 minutes
make cyberpunk-study-play ARGS="--seed=11"     # neuf seulement, une par liste : 11 minutes (calculé)
make cyberpunk-study-replay                    # une par liste, rejouée et comparée à l'octet
make cyberpunk-study-tables ARGS=--check       # les 41 en base rendent-elles tables.md ?

# une seule, sans la cible
php bin/console cyberpunk:campaign:launch src/Plugin/CyberpunkTCG/document/study/campaigns/ola_rry.json --seed=11
```

Il faut la pile démarrée et le jeu en base (`cyberpunk:game:create --no-images` suffit). Presque tout ce temps est du repos : les 41 passes font 5 min 21 s, de
6,6 à 11,9 s chacune sur douze fils, puis soixante secondes de pause pour que la machine refroidisse.

<a id="victoires"></a>
## Le taux de victoire

[Par adversaire et par position](tables.md#victoires), 6 000 parties par liste adverse et par position. Contre les neuf listes, 54 000 parties
et 1 500 mains par case (10 800 et 300 pour `yyr_river`) :

| Deck étudié | Premier | Second | Commencer, en points | D'une graine à l'autre |
|---|---:|---:|---:|---:|
| `hanako_control_bbg` | 71,1 % | 58,8 % | +12,3 | +10,6 à +14,3 |
| `ola_rry` | 61,7 % | 51,3 % | +10,5 | +10,0 à +11,6 |
| `ideal_blue_mono_bbb` | 60,2 % | 54,9 % | +5,3 | +4,9 à +5,9 |
| `ola_rrg` | 55,1 % | 41,3 % | +13,8 | +13,3 à +14,7 |
| `ola_rrg_jackie` | 52,5 % | 44,3 % | +8,3 | +7,2 à +9,6 |
| `gig_control_ggy` | 47,5 % | 49,8 % | −2,3 | −3,4 à −1,1 |
| `yyr_river` | 47,3 % | 44,3 % | +3,0 | une seule |
| `relic_smasher_yyy` | 45,1 % | 45,0 % | 0,0 | −1,4 à +0,9 |
| `yyr` | 39,3 % | 36,9 % | +2,3 | +1,0 à +4,6 |

Ces taux mêlent les mains gardées et les mains changées que la campagne impose. [Les deux mains gardées](tables.md#gardees), ce que `baseline` ferait seul, donnent
des taux à moins de trois points de ceux-ci contre les neuf listes, sur un quart des parties.

<a id="commencer"></a>
## La valeur de commencer

[Par paire](tables.md#commencer), sur 6 000 départs par liste adverse, chacun joué premier puis second avec les mêmes mains. Sur les 56 paires des huit listes à cinq
campagnes, **45 gardent le même signe dans les cinq** ; les onze autres changent de côté ou touchent zéro.

- **Les plus grands écarts pour commencer** : `ola_rrg` contre `bbg`, +24,6 points ; `ola_rry` contre `bbg`, +24,2 ; `hanako_control_bbg` contre `rry`, +23,5.
- **Les plus grands pour jouer second** : `gig_control_ggy` contre `ggy`, −10,3 ; contre `yyy`, −8,4.

<a id="mains"></a>
## Les mains de départ

Une forme est Units · Gears · Programs. Chaque main distribuée est jouée gardée et changée, 18 fois de chaque façon à chaque position.

**[Celles qui gagnent le plus](tables.md#gagnent)**, la première de chaque liste, gardées et reçues ensemble, contre les neuf listes et aux deux positions :

| Deck étudié | Forme | Mains jouées | Parties | Victoires |
|---|---|---:|---:|---:|
| `gig_control_ggy` | 3 · 0 · 3 | 99 | 3 564 | 60,8 % |
| `hanako_control_bbg` | 3 · 0 · 3 | 430 | 15 480 | 75,7 % |
| `ideal_blue_mono_bbb` | 4 · 0 · 2 | 326 | 11 736 | 64,9 % |
| `ola_rrg` | 3 · 0 · 3 | 163 | 5 868 | 58,9 % |
| `ola_rrg_jackie` | 2 · 4 · 0 | **15, très peu** | 540 | 61,9 % |
| `ola_rry` | 5 · 1 · 0 | 34 | 1 224 | 70,6 % |
| `relic_smasher_yyy` | 4 · 2 · 0 | 137 | 4 932 | 52,5 % |
| `yyr` | 5 · 1 · 0 | 63 | 2 268 | 50,6 % |
| `yyr_river` | 5 · 1 · 0 | **11, très peu** | 396 | 69,2 % |

**[Celles qui gagnent plus une fois changées](tables.md#mieux-changer)**, dans les cinq campagnes et aux deux positions : douze formes. Les plus distribuées :

| Deck étudié | Forme | Mains | Parties par case | Premier, gardée → changée | Second, gardée → changée |
|---|---|---:|---:|---:|---:|
| `hanako_control_bbg` | 0 · 0 · 6 | 190 | 3 420 | 54,6 → 70,5 % | 36,4 → 57,4 % |
| `yyr` | 1 · 4 · 1 | 129 | 2 322 | 27,4 → 37,6 % | 18,8 → 36,4 % |
| `gig_control_ggy` | 1 · 3 · 2 | 104 | 1 872 | 41,7 → 49,1 % | 36,9 → 50,1 % |
| `relic_smasher_yyy` | 1 · 3 · 2 | 94 | 1 692 | 36,3 → 42,6 % | 24,9 → 46,2 % |

Les douze ont deux Units ou moins, onze d'entre elles une ou aucune ; les onze formes qui [gagnent plus gardées](tables.md#mieux-garder) en ont deux ou plus. **Une part de ces lignes
vient du hasard** : sur 140 formes examinées, un écart sans cause garderait cinq fois le même signe à une position une fois sur seize, soit jusqu'à neuf formes, les deux
sens réunis, si les deux positions allaient toujours ensemble. On en compte 23. Rien ici ne dit lesquelles.

Les mêmes tables existent [par carte présente](tables.md#mieux-changer), et [pour toutes les formes et toutes les cartes](tables.md#par-deck). Les mains exactes ne se lisent pas : 1 354 des
1 500 mains de `gig_control_ggy` ne sont venues qu'une fois, et [aucune plus de trois](tables.md#exactes).

<a id="graines"></a>
## Ce que la graine de campagne fait bouger

- **Un taux par adversaire bouge de 4,6 points en moyenne** entre la graine la plus basse et la plus haute (300 mains chacune), de 8,4 au plus : `ola_rry` premier contre
  `bbg`, de 44,8 à 53,2 % ([la table](tables.md#graines)). La valeur de commencer d'une paire bouge de 4,3 en moyenne, de 10,0 au plus.
- **Les graines ne sont pas indépendantes d'une liste à l'autre** : la 12 et la 14 sont sous la 11 pour presque toutes. `ola_rrg` et `ola_rrg_jackie`, dont les listes ne
  diffèrent que par un Gear et une Legend, reçoivent les mêmes formes le même nombre de fois. Qu'un même effet se voie dans deux listes ne le confirme donc pas deux fois.
- **La même paire vue de ses deux decks** devrait donner le même nombre ; elle s'en écarte de 3,1 points au plus.
- **Le signe de l'écart garder-changer, toutes mains ensemble, tient dans les cinq graines pour deux listes seulement**, `ola_rrg` et `ola_rrg_jackie`, qui perdent environ trois points à
  changer ([la table](tables.md#changer), 27 000 parties par ligne).

<a id="volume"></a>
## Le volume qui aurait suffi

Le nombre joué ici ne vient d'aucun calcul préalable : cinq graines de campagne pour voir ce qu'elles font bouger, et 300 graines pour remplir une passe d'une dizaine de secondes. Mesuré après coup, sur les
huit listes complètes, l'écart-type d'un taux par adversaire entre deux graines de campagne est de **2,0 points à 300 mains**. Il baisse comme la racine du nombre de mains *(calculé)* :

| Mains par liste | Parties, neuf listes | Écart-type d'un taux par adversaire | Ce que cela porte |
|---:|---:|---:|---|
| 100 | 64 800 | 3,5 points | l'ordre de grandeur des taux et les grands écarts entre positions |
| **300** | **194 400** | **2,0 points** | **les taux et la valeur de commencer** : la graine 11 seule donne le même signe que les cinq pour 52 paires sur 56, et un taux premier à 1,7 point près en moyenne, 4,6 au pire |
| 1 500 | 972 000 | 0,9 point | en plus, les formes de main peu fréquentes |

**300 mains par liste suffisent aux taux et à la valeur de commencer**, soit moins du quart de ce qui a été joué ; en trois graines de campagne de 100, on voit encore ce qu'elles font bouger.
Les mains de départ sont ce qui coûte : à 300, une forme distribuée 100 fois ici ne l'est plus que 20.
