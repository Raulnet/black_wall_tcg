# Le livre publié — les tables

<!-- Généré par `make cyberpunk-playbook-tables` depuis les fichiers du livre ; ne pas éditer. -->

> **Un livre d'essai.** Il montre que la chaîne passe de bout en bout ; ses poids ne fondent aucune décision de jeu. Ce que ces nombres ne disent pas : [ses limites](README.md#limites-du-livre).

<a id="campagnes"></a>
## Les campagnes dont il sort

10 campagnes, 800 parties, `mcts` des deux côtés, scénario `playbook-10-lists`.

| Campagne | Deck étudié | Graine | Graines par liste adverse | Parties | Tirages par décision |
| --- | --- | ---: | ---: | ---: | ---: |
| `760f8173872d` | `bbg_meta_2026` | 31 | 1 | 80 | 200 |
| `6ea41065825f` | `gig_control_ggy` | 31 | 1 | 80 | 200 |
| `ca2a86f6ed84` | `hanako_control_bbg` | 31 | 1 | 80 | 200 |
| `92e366c0c972` | `ideal_blue_mono_bbb` | 31 | 1 | 80 | 200 |
| `e22ef75514a4` | `ola_rrg` | 31 | 1 | 80 | 200 |
| `5fdb1eb31c2c` | `ola_rrg_jackie` | 31 | 1 | 80 | 200 |
| `7fa0efdad697` | `ola_rry` | 31 | 1 | 80 | 200 |
| `9d154a5253ab` | `relic_smasher_yyy` | 31 | 1 | 80 | 200 |
| `7cb0da508637` | `yyr` | 31 | 1 | 80 | 200 |
| `e68016ca67ca` | `yyr_river` | 31 | 1 | 80 | 200 |

<a id="listes"></a>
## Les plays et les débuts de chaque liste

La bibliothèque porte **996 plays**. Une liste a dans son playbook ceux dont elle a toutes les cartes. **Pesé** : une campagne au moins a écrit sa ligne pour cette liste, contre un adversaire et à une position. 282 plays ne sont pesés pour aucune liste.

| Liste | Parties | Chaînes | pesées | Counters d'une carte | pesés | Débuts | pesés |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `bbg_meta_2026` | 80 | 44 | 29 | 11 | 11 | 15 | 8 |
| `gig_control_ggy` | 152 | 126 | 126 | 11 | 11 | 62 | 62 |
| `hanako_control_bbg` | 80 | 38 | 21 | 11 | 11 | 10 | 6 |
| `ideal_blue_mono_bbb` | 152 | 82 | 70 | 16 | 15 | 34 | 33 |
| `ola_rrg` | 80 | 127 | 31 | 12 | 8 | 59 | 17 |
| `ola_rrg_jackie` | 80 | 125 | 37 | 13 | 10 | 59 | 19 |
| `ola_rry` | 152 | 172 | 142 | 10 | 9 | 73 | 66 |
| `relic_smasher_yyy` | 152 | 132 | 105 | 12 | 12 | 58 | 46 |
| `yyr` | 80 | 330 | 125 | 11 | 8 | 126 | 54 |
| `yyr_river` | 80 | 369 | 96 | 14 | 10 | 145 | 34 |

**Les listes n'ont pas toutes le même nombre de parties** : une liste seule sous sa signature est aussi pesée quand elle est l'adversaire, [les autres non](README.md#playbook-derive). Une partie peut donc compter pour deux listes. Contre un adversaire et à une position, une liste a 16 parties au plus.

**Un poids repose souvent sur une seule partie.** Un poids est une chaîne, pour une liste, contre un adversaire et à une position. Sur les 1590 poids où elle a été jouée, 1262 (79 %) le sont d'une seule partie ; le plus fourni en a 7.

<a id="index"></a>
## Les plays rangés par leurs cartes

[L'index](README.md#index-des-plays) mène d'une carte à ses pools de cartes, et d'un pool à ses plays. Un play est sous un pool et un seul ; ceux qui sont écartés pour tous les decks n'y sont pas.

| L'index |  |
| --- | ---: |
| Cartes | 85 |
| Pools | 667 |
| — d'une carte | 56 |
| — de deux cartes | 275 |
| — de trois cartes | 266 |
| — de quatre cartes | 70 |
| Plays | 996 |
| Pools d'un seul play | 481 |
| Pools de plusieurs plays | 186 |
| — leurs plays | 515 |
| Plays du plus grand pool | 12 |
| Pools de la carte qui en a le plus | 123 |
| Taille du fichier, en octets | 395693 |

Le plus grand pool : `river-ward-detective-on-the-hunt`, `zetatech-faceplate`. La carte qui a le plus de pools : `zetatech-faceplate`.

<a id="issues"></a>
## La ligne tenue, le DRIFT et le BREAK

**Une fois est un début joué dans une partie.** Une partie joue plusieurs débuts : elle est dans plusieurs fois, et les fois ne sont pas des parties. [Ce que veulent dire les quatre issues](README.md#debut). Le pourcentage est la part des fois de la ligne.

| Liste | Parties | Fois | Ligne tenue | DRIFT | BREAK | Fin de la partie |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| `bbg_meta_2026` | 80 | 173 | 44 (25 %) | 35 (20 %) | 52 (30 %) | 42 (24 %) |
| `gig_control_ggy` | 152 | 557 | 183 (33 %) | 72 (13 %) | 162 (29 %) | 140 (25 %) |
| `hanako_control_bbg` | 80 | 138 | 38 (28 %) | 33 (24 %) | 28 (20 %) | 39 (28 %) |
| `ideal_blue_mono_bbb` | 152 | 331 | 106 (32 %) | 62 (19 %) | 101 (31 %) | 62 (19 %) |
| `ola_rrg` | 80 | 179 | 46 (26 %) | 17 (9 %) | 73 (41 %) | 43 (24 %) |
| `ola_rrg_jackie` | 80 | 163 | 48 (29 %) | 16 (10 %) | 64 (39 %) | 35 (21 %) |
| `ola_rry` | 152 | 450 | 205 (46 %) | 63 (14 %) | 98 (22 %) | 84 (19 %) |
| `relic_smasher_yyy` | 152 | 493 | 162 (33 %) | 112 (23 %) | 117 (24 %) | 102 (21 %) |
| `yyr` | 80 | 395 | 138 (35 %) | 95 (24 %) | 87 (22 %) | 75 (19 %) |
| `yyr_river` | 80 | 351 | 117 (33 %) | 65 (19 %) | 85 (24 %) | 84 (24 %) |
| **Les 10 listes** | — | 3230 | 1087 (34 %) | 570 (18 %) | 867 (27 %) | 706 (22 %) |

Les mêmes fois, par longueur du début :

| Début | Fois | Ligne tenue | DRIFT | BREAK | Fin de la partie |
| --- | ---: | ---: | ---: | ---: | ---: |
| une carte | 2942 | 878 (30 %) | 548 (19 %) | 834 (28 %) | 682 (23 %) |
| deux cartes | 249 | 173 (69 %) | 22 (9 %) | 30 (12 %) | 24 (10 %) |
| trois cartes | 39 | 36 (92 %) | 0 (0 %) | 3 (8 %) | 0 (0 %) |

**La part des lignes tenues est trop haute, par construction.** Un début n'est ici que si une campagne a écrit une chaîne qui part de lui, et sa ligne est désignée après coup, sur les mêmes parties. **Et une ligne tient souvent à une seule partie**, parce qu'elle est la suite dont la value totale est la plus grande : une partie très forte suffit. Une position est ici un début contre un adversaire, en premier ou en second. Sur les 803 positions qui ont des issues, 162 n'ont qu'une partie ; sur les 641 autres, 447 ont une ligne tenue une seule fois.

<a id="contres"></a>
## Les contres les plus joués

Un [contre](../engine/combos.md#contre) est tout ce que l'adversaire a joué entre un début et la carte qui le suit, ou la fin de l'attente. Le nombre est celui des fois où la carte y est, sa part celle des fois contre cet adversaire ; les 5 premières. **Il ne dit pas que la carte a gêné le début**, seulement qu'elle a été jouée pendant ce temps. Ses Legends sont à part : elles sont là dès le premier tour, les autres cartes se piochent.

| Adversaire | Fois | Rien joué | Ses Legends | Ses autres cartes |
| --- | --- | --- | --- | --- |
| `bbb` | 217 | 38 (18 %) | `alt-cunningham-soulkiller-architect` 131 (60 %)<br>`v-corporate-exile` 85 (39 %)<br>`jackie-welles-pour-one-out-for-me` 62 (29 %) | `lizzy-wizzy-delicate-weapon` 45 (21 %)<br>`psycho-squad` 39 (18 %)<br>`mox-inciters` 38 (18 %)<br>`floor-it` 37 (17 %)<br>`netwatch-netdriver` 30 (14 %) |
| `bbg` | 647 | 108 (17 %) | `alt-cunningham-soulkiller-architect` 393 (61 %)<br>`hanako-arasaka-daughter-of-the-emperor` 337 (52 %)<br>`jackie-welles-pour-one-out-for-me` 183 (28 %) | `pepe-najarro-working-doubles` 185 (29 %)<br>`maman-brigitte-spirit-of-death` 152 (23 %)<br>`les-e-le-mens` 118 (18 %)<br>`lizzy-wizzy-delicate-weapon` 118 (18 %)<br>`floor-it` 107 (17 %) |
| `ggy` | 246 | 38 (15 %) | `hanako-arasaka-daughter-of-the-emperor` 128 (52 %)<br>`padre-man-of-the-cross` 116 (47 %)<br>`kerry-eurodyne-axe-attitude-audience` 89 (36 %) | `augmented-negotiators` 80 (33 %)<br>`maxtac-suppression-team` 72 (29 %)<br>`maxtac-av` 70 (28 %)<br>`zetatech-faceplate` 59 (24 %)<br>`synapse-burnout` 50 (20 %) |
| `rrg` | 805 | 153 (19 %) | `v-streetkid` 358 (44 %)<br>`adam-smasher-ender-of-legends` 225 (28 %)<br>`jackie-welles-mama-s-favorite` 164 (20 %)<br>`saburo-arasaka-stubborn-patriarch` 127 (16 %) | `pepe-najarro-working-doubles` 193 (24 %)<br>`mantis-blades` 171 (21 %)<br>`satori-sword-of-saburo` 169 (21 %)<br>`riot-shield` 123 (15 %)<br>`johnny-silverhand-never-stop-fighting` 98 (12 %) |
| `rry` | 203 | 35 (17 %) | `dum-dum-maelstrom-triggerman` 99 (49 %)<br>`v-streetkid` 67 (33 %)<br>`adam-smasher-ender-of-legends` 53 (26 %) | `rockn-rockerboy` 43 (21 %)<br>`satori-sword-of-saburo` 36 (18 %)<br>`animals-wrecker` 35 (17 %)<br>`industrial-assembly` 30 (15 %)<br>`johnny-silverhand-never-stop-fighting` 29 (14 %) |
| `yyr` | 731 | 134 (18 %) | `river-ward-detective-on-the-hunt` 438 (60 %)<br>`adam-smasher-ender-of-legends` 199 (27 %)<br>`viktor-vektor-sit-down-and-relax` 185 (25 %) | `mantis-blades` 169 (23 %)<br>`adrenaline-converter` 168 (23 %)<br>`zetatech-faceplate` 161 (22 %)<br>`johnny-silverhand-never-stop-fighting` 149 (20 %)<br>`mandibular-upgrade` 136 (19 %) |
| `yyy` | 249 | 51 (20 %) | `muamar-reyes-el-capita-n` 124 (50 %)<br>`river-ward-detective-on-the-hunt` 118 (47 %)<br>`rogue-amendiares-preem-solo` 91 (37 %) | `rockn-rockerboy` 63 (25 %)<br>`augmented-negotiators` 58 (23 %)<br>`adrenaline-converter` 45 (18 %)<br>`the-relic-experimental-biochip` 43 (17 %)<br>`mandibular-upgrade` 35 (14 %) |

132 fois de la table des issues n'ont pas de contre dans le livre : celles d'un DRIFT que la ligne a toujours fini par rejoindre. Le playbook ne l'écrit pas, et son contre part avec lui.

<a id="counters"></a>
## Les counters d'une seule carte

Classés par [ce qu'ils ont pris](../engine/counters.md#pris), en points : 5 par Gig, par €$ et par carte, 1 par Power. Une ligne est une carte, une forme et ce qu'elle réduit ; les 15 premières sur 95. **Parties** : celles où la carte l'a fait. Elles ne s'additionnent pas d'une ligne à l'autre, une même partie pouvant être dans deux. **[Vols retirés](../engine/counters.md#units)** : les Gigs que les Units retirées ou retenues pouvaient voler. Ils ne classent rien, et un vol bloqué n'y est pas : il est dans `gigs`.

| Counter | Forme | Réduit | Listes | Parties | Pris | Pris par partie | Vols retirés |
| --- | --- | --- | ---: | ---: | ---: | ---: | ---: |
| `augmented-negotiators` | `defend` | `gigs, cards` | 2 | 125 | 1445 | 11,6 | 0 |
| `memory-relapse` | `control` | `tempo` | 4 | 101 | 810 | 8,0 | 143 |
| `les-e-le-mens` | `attack` | `power` | 3 | 109 | 757 | 6,9 | 119 |
| `gorilla-arms` | `attack` | `gigs` | 3 | 85 | 730 | 8,6 | 0 |
| `maman-brigitte-spirit-of-death` | `attack` | `power` | 3 | 93 | 538 | 5,8 | 94 |
| `lizzy-wizzy-delicate-weapon` | `defend` | `gigs` | 3 | 88 | 535 | 6,1 | 0 |
| `secondhand-bombus` | `defend` | `gigs` | 3 | 75 | 510 | 6,8 | 0 |
| `live-with-the-aftermath` | `attack` | `power` | 3 | 80 | 438 | 5,5 | 82 |
| `les-e-le-mens` | `attack` | `chain, power` | 3 | 51 | 403 | 7,9 | 68 |
| `rogue-amendiares-preem-solo` | `attack` | `cards` | 1 | 53 | 400 | 7,5 | 0 |
| `maxtac-suppression-team` | `control` | `tempo` | 2 | 36 | 282 | 7,8 | 41 |
| `chrome-reverie` | `control` | `tempo` | 3 | 38 | 260 | 6,8 | 43 |
| `meredith-stout-stone-cold-corpo` | `defend` | `gigs` | 5 | 34 | 245 | 7,2 | 0 |
| `live-with-the-aftermath` | `attack` | `chain, power` | 3 | 30 | 244 | 8,1 | 44 |
| `nocturne-op55-n1` | `control` | `tempo` | 3 | 26 | 213 | 8,2 | 36 |

Ce classement favorise les cartes des listes qui ont le plus de parties. Le premier counter de chaque liste :

| Liste | Counter | Forme | Réduit | Parties | Pris | Pris par partie | Vols retirés |
| --- | --- | --- | --- | ---: | ---: | ---: | ---: |
| `bbg_meta_2026` | `maman-brigitte-spirit-of-death` | `attack` | `power` | 40 | 231 | 5,8 | 40 |
| `gig_control_ggy` | `augmented-negotiators` | `defend` | `gigs, cards` | 77 | 895 | 11,6 | 0 |
| `hanako_control_bbg` | `les-e-le-mens` | `attack` | `power` | 51 | 346 | 6,8 | 52 |
| `ideal_blue_mono_bbb` | `les-e-le-mens` | `attack` | `power` | 43 | 315 | 7,3 | 50 |
| `ola_rrg` | `memory-relapse` | `control` | `tempo` | 29 | 255 | 8,8 | 45 |
| `ola_rrg_jackie` | `memory-relapse` | `control` | `tempo` | 32 | 263 | 8,2 | 47 |
| `ola_rry` | `meredith-stout-stone-cold-corpo` | `defend` | `gigs` | 14 | 100 | 7,1 | 0 |
| `relic_smasher_yyy` | `augmented-negotiators` | `defend` | `gigs, cards` | 48 | 550 | 11,5 | 0 |
| `yyr` | `gorilla-arms` | `attack` | `gigs` | 28 | 265 | 9,5 | 0 |
| `yyr_river` | `secondhand-bombus` | `defend` | `gigs` | 25 | 160 | 6,4 | 0 |

**Casser une chaîne ne vaut aucun point**, et le tempo n'est compté que par la Power empêchée d'attaquer : un counter qui fait surtout cela est classé trop bas. Les chaînes qui sont aussi des counters ne sont pas ici.

<a id="ecarts"></a>
## Les plays que deux listes pèsent le plus différemment

La même chaîne, contre le même adversaire, à la même position, par sa [value](../engine/combos.md#chiffrer) moyenne par partie, en points. Deux listes se comparent ainsi 111 fois. **Seules les 10 où chacune l'a jouée dans 2 parties au moins sont lues** : une seule partie n'est pas une moyenne.

| Play | Liens | Adversaire | Position | Le pèse le plus | Le pèse le moins | Écart |
| --- | --- | --- | --- | --- | --- | ---: |
| `rockn-rockerboy` → `mantis-blades` | `1>0:equipped` | `rrg` | second | `ola_rry` : 20,5 (2 parties) | `yyr` : −7,5 (2 parties) | 28,0 |
| `rockn-rockerboy` → `satori-sword-of-saburo` | `1>0:equipped` | `yyr` | premier | `yyr` : 2,7 (3 parties) | `ola_rry` : −15,5 (2 parties) | 18,2 |
| `maxtac-av` → `synapse-burnout` | `1>0:targeted` | `yyr` | premier | `ola_rrg_jackie` : 6,0 (2 parties) | `gig_control_ggy` : −4,5 (2 parties) | 10,5 |
| `lizzy-wizzy-delicate-weapon` → `chrome-reverie` | `0>1:played` | `yyr` | second | `hanako_control_bbg` : 10,0 (2 parties) | `bbg_meta_2026` : 0,0 (2 parties) | 10,0 |
| `meredith-stout-stone-cold-corpo` → `zetatech-faceplate` | `1>0:equipped` | `rrg` | second | `ola_rry` : 17,0 (2 parties) | `yyr` : 7,0 (2 parties) | 10,0 |
| `rockn-rockerboy` → `satori-sword-of-saburo` | `1>0:equipped` | `yyr` | second | `ola_rry` : 18,3 (3 parties) | `yyr` : 8,6 (5 parties) | 9,7 |
| `rockn-rockerboy` → `zetatech-faceplate` | `1>0:equipped` | `yyr` | premier | `ola_rry` : 5,7 (3 parties) | `yyr` : −3,5 (2 parties) | 9,2 |
| `6th-street-recruits` → `adrenaline-converter` | `1>0:equipped` | `yyr` | premier | `yyr_river` : 8,5 (2 parties) | `yyr` : 0,5 (2 parties) | 8,0 |
| `yorinobu-arasaka-steel-dragon` → `pepe-najarro-working-doubles` | `0>1:played 0>1:targeted` | `rrg` | premier | `ola_rrg_jackie` : 7,0 (2 parties) | `ola_rrg` : 2,5 (2 parties) | 4,5 |
| `river-ward-detective-on-the-hunt` → `adrenaline-converter` | `0>1:played` | `yyr` | second | `relic_smasher_yyy` : 12,3 (3 parties) | `yyr` : 9,5 (2 parties) | 2,8 |
