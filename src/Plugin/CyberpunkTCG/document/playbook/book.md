# Le livre publié — les tables

<!-- Généré par `make cyberpunk-playbook-tables` depuis les fichiers du livre ; ne pas éditer. -->

> **Un livre d'essai.** Il montre que la chaîne passe de bout en bout ; ses poids ne fondent aucune décision de jeu. Ce que ces nombres ne disent pas : [ses limites](README.md#limites-du-livre).

<a id="campagnes"></a>
## Les campagnes dont il sort

15 campagnes, 7280 parties, `mcts` des deux côtés, scénario `playbook-10-lists`.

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
| `79b71f1949ca` | `yyr_river` | 32 | 8 | 640 | 200 |
| `9fe5b7342704` | `hanako_control_bbg` | 32 | 8 | 640 | 200 |
| `9c9f14948d1f` | `yyr_river` | 1001 | 32 | 2560 | 200 |
| `0feb272153a1` | `hanako_control_bbg` | 1001 | 32 | 2560 | 200 |
| `502a9a7bbad1` | `yyr_river` | 1005 | 1 | 80 | 200 |

<a id="listes"></a>
## Les plays et les débuts de chaque liste

La bibliothèque porte **3032 plays**. Une liste a dans son playbook ceux dont elle a toutes les cartes. **Pesé** : une campagne au moins a écrit sa ligne pour cette liste, contre un adversaire et à une position. 1640 plays ne sont pesés pour aucune liste.

| Liste | Parties | Chaînes | pesées | Counters d'une carte | pesés | Débuts | pesés |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `bbg_meta_2026` | 80 | 126 | 29 | 13 | 11 | 52 | 8 |
| `gig_control_ggy` | 152 | 360 | 126 | 11 | 11 | 140 | 62 |
| `hanako_control_bbg` | 2560 | 102 | 86 | 12 | 12 | 37 | 32 |
| `ideal_blue_mono_bbb` | 152 | 245 | 70 | 18 | 15 | 92 | 33 |
| `ola_rrg` | 80 | 319 | 31 | 13 | 8 | 124 | 17 |
| `ola_rrg_jackie` | 80 | 293 | 37 | 14 | 10 | 119 | 19 |
| `ola_rry` | 152 | 381 | 142 | 11 | 9 | 146 | 66 |
| `relic_smasher_yyy` | 152 | 442 | 105 | 13 | 12 | 159 | 46 |
| `yyr` | 80 | 1104 | 125 | 11 | 8 | 338 | 54 |
| `yyr_river` | 2640 | 1352 | 787 | 14 | 14 | 420 | 280 |

**Les listes n'ont pas toutes le même nombre de parties** : une liste seule sous sa signature est aussi pesée quand elle est l'adversaire, [les autres non](README.md#playbook-derive). Une partie peut donc compter pour deux listes. Contre un adversaire et à une position, une liste a 264 parties au plus.

**Un poids repose souvent sur une seule partie.** Un poids est une chaîne, pour une liste, contre un adversaire et à une position. Sur les 4535 poids où elle a été jouée, 2209 (49 %) le sont d'une seule partie ; le plus fourni en a 49.

<a id="index"></a>
## Les plays rangés par leurs cartes

[L'index](README.md#index-des-plays) mène d'une carte à ses pools de cartes, et d'un pool à ses plays. Un play est sous un pool et un seul ; ceux qui sont écartés pour tous les decks n'y sont pas.

| L'index |  |
| --- | ---: |
| Cartes | 87 |
| Pools | 1597 |
| — d'une carte | 61 |
| — de deux cartes | 377 |
| — de trois cartes | 717 |
| — de quatre cartes | 442 |
| Plays | 3032 |
| Pools d'un seul play | 899 |
| Pools de plusieurs plays | 698 |
| — leurs plays | 2133 |
| Plays du plus grand pool | 17 |
| Pools de la carte qui en a le plus | 373 |
| Taille du fichier, en octets | 1313292 |

Le plus grand pool : `river-ward-detective-on-the-hunt`, `zetatech-faceplate`. La carte qui a le plus de pools : `zetatech-faceplate`.

<a id="issues"></a>
## La ligne tenue, le DRIFT et le BREAK

**Une fois est un début joué dans une partie.** Une partie joue plusieurs débuts : elle est dans plusieurs fois, et les fois ne sont pas des parties. [Ce que veulent dire les quatre issues](README.md#debut). Le pourcentage est la part des fois de la ligne.

| Liste | Parties | Fois | Ligne tenue | DRIFT | BREAK | Fin de la partie |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| `bbg_meta_2026` | 80 | 173 | 44 (25 %) | 35 (20 %) | 52 (30 %) | 42 (24 %) |
| `gig_control_ggy` | 152 | 557 | 183 (33 %) | 72 (13 %) | 162 (29 %) | 140 (25 %) |
| `hanako_control_bbg` | 2560 | 10608 | 852 (8 %) | 1753 (17 %) | 4519 (43 %) | 3484 (33 %) |
| `ideal_blue_mono_bbb` | 152 | 331 | 106 (32 %) | 62 (19 %) | 101 (31 %) | 62 (19 %) |
| `ola_rrg` | 80 | 179 | 46 (26 %) | 17 (9 %) | 73 (41 %) | 43 (24 %) |
| `ola_rrg_jackie` | 80 | 163 | 48 (29 %) | 16 (10 %) | 64 (39 %) | 35 (21 %) |
| `ola_rry` | 152 | 450 | 205 (46 %) | 63 (14 %) | 98 (22 %) | 84 (19 %) |
| `relic_smasher_yyy` | 152 | 493 | 162 (33 %) | 112 (23 %) | 117 (24 %) | 102 (21 %) |
| `yyr` | 80 | 395 | 138 (35 %) | 95 (24 %) | 87 (22 %) | 75 (19 %) |
| `yyr_river` | 2640 | 25109 | 2701 (11 %) | 6593 (26 %) | 7669 (31 %) | 8146 (32 %) |
| **Les 10 listes** | — | 38458 | 4485 (12 %) | 8818 (23 %) | 12942 (34 %) | 12213 (32 %) |

Les mêmes fois, par longueur du début :

| Début | Fois | Ligne tenue | DRIFT | BREAK | Fin de la partie |
| --- | ---: | ---: | ---: | ---: | ---: |
| une carte | 34519 | 3498 (10 %) | 7897 (23 %) | 11672 (34 %) | 11452 (33 %) |
| deux cartes | 3457 | 750 (22 %) | 819 (24 %) | 1146 (33 %) | 742 (21 %) |
| trois cartes | 482 | 237 (49 %) | 102 (21 %) | 124 (26 %) | 19 (4 %) |

**La part des lignes tenues est trop haute, par construction.** Un début n'est ici que si une campagne a écrit une chaîne qui part de lui, et sa ligne est désignée après coup, sur les mêmes parties. **Et une ligne tient souvent à une seule partie**, parce qu'elle est la suite dont la value totale est la plus grande : une partie très forte suffit. Une position est ici un début contre un adversaire, en premier ou en second. Sur les 1441 positions qui ont des issues, 222 n'ont qu'une partie ; sur les 1219 autres, 620 ont une ligne tenue une seule fois.

<a id="etiquettes"></a>
## Ce que des chaînes apportent et coûtent

Pour chaque liste, son poids de plus grande [value](../engine/combos.md#chiffrer) parmi ceux dont on sait [ce qu'ils rapportent](README.md#etiquette), en points, victoires et défaites ensemble : 3177 (70 %) des 4535 poids joués. Les points de « Apporte » moins ceux de « Coûte » font la value. **« Coûte » ne dit pas que la chaîne en est la cause** : la value est celle des tours, pas des cartes.

| Liste | Play | Liens | Adversaire | Position | Apporte | Coûte | Parties | Value |
| --- | --- | --- | --- | --- | --- | --- | ---: | ---: |
| `hanako_control_bbg` | `alt-cunningham-soulkiller-architect` → `les-e-le-mens` | `0>1:played` | `rrg` | premier | retire des €$ à l'adversaire (215), gagne des cartes (210), retire des Gigs à l'adversaire (180), gagne des Gigs (155), gagne de la Power (51), retire de la Power à l'adversaire (30) | perd des €$ (220), laisse l'adversaire gagner des cartes (25) | 48 | 596 |
| `yyr_river` | `johnny-silverhand-never-stop-fighting` → `adrenaline-converter` | `1>0:equipped` | `yyr` | premier | gagne de la Power (339), retire des €$ à l'adversaire (215), gagne des Gigs (190), gagne des cartes (145), retire des Gigs à l'adversaire (35) | perd des €$ (240), laisse l'adversaire gagner de la Power (188), laisse l'adversaire gagner des cartes (155) | 25 | 341 |

<a id="plans"></a>
## Les plans de jeu

Le [plan par défaut](README.md#generaliste) de chaque liste qui a des plans : celui de plus grande value, tous adversaires confondus. Sa ligne est le plan plus long, de plus grande value, qui commence par lui. **Un plan joué une seule fois n'est que le parcours d'une partie** : leur part dit combien les parties se dispersent. Les plans contre chaque adversaire sont dans le playbook.

| Liste | Position | Plan par défaut | Sa ligne, ensuite | Parties | Victoires | Value | Plans écrits | joués une seule fois |
| --- | --- | --- | --- | ---: | ---: | ---: | ---: | ---: |
| `hanako_control_bbg` | premier | `les-e-le-mens` | `alt-cunningham-soulkiller-architect + les-e-le-mens` | 292 (23 %) | 207 | 2998 | 311 | 129 (41 %) |
| `hanako_control_bbg` | second | `les-e-le-mens` | `alt-cunningham-soulkiller-architect + les-e-le-mens` | 282 (22 %) | 153 | 2611 | 301 | 125 (42 %) |
| `yyr_river` | premier | `adrenaline-converter + sketchy-ripper` | `secondhand-bombus` | 20 (2 %) | 11 | 305 | 352 | 173 (49 %) |
| `yyr_river` | second | `6th-street-recruits + mantis-blades + satori-sword-of-saburo` | `mantis-blades + river-ward-detective-on-the-hunt` | 13 (1 %) | 5 | 302 | 287 | 112 (39 %) |

<a id="mains"></a>
## La main de départ

Pour chaque liste dont une campagne a relevé [la main de départ](README.md#main), tous adversaires confondus. **Le poids d'une carte** est ce que sa présence change au taux de victoire des mains gardées, en points. **Mains** dit combien de mains différentes le fondent, et c'est le vrai échantillon : la même main est jouée contre chaque liste. [Une main fonctionnelle](README.md#main-fonctionnelle) ouvre le plan par défaut. Une repioche n'a pas de valeur dès qu'une carte est sans poids, et le mulligan n'a alors pas de réponse.

| Liste | Position | Ses cartes de plus grand poids | Main fonctionnelle | Mains | Victoires | Repioche | Sans poids |
| --- | --- | --- | --- | ---: | ---: | ---: | ---: |
| `hanako_control_bbg` | premier | `les-e-le-mens` 14,39 (13 mains), `pyramid-song` 9,11 (4 mains), `maman-brigitte-spirit-of-death` 7,42 (12 mains) | `les-e-le-mens` (39,4 %) | 32 | 413 (65 %) | 5,00 | — |
| `hanako_control_bbg` | second | `pyramid-song` 14,11 (4 mains), `maman-brigitte-spirit-of-death` 13,08 (12 mains), `pepe-najarro-working-doubles` 12,81 (16 mains) | `les-e-le-mens` (39,4 %) | 32 | 337 (53 %) | 8,93 | — |
| `yyr_river` | premier | `zetatech-faceplate` 8,22 (8 mains), `gorilla-arms` 5,78 (1 mains), `satori-sword-of-saburo` 5,50 (17 mains) | `adrenaline-converter + sketchy-ripper` (5,2 %) | 33 | 359 (54 %) | 1,48 | — |
| `yyr_river` | second | `cyberpsychosis` 11,67 (6 mains), `offduty-malfini` 5,56 (6 mains), `sketchy-ripper` 4,96 (5 mains) | `6th-street-recruits + mantis-blades + satori-sword-of-saburo` (2,9 %) | 33 | 322 (49 %) | −1,39 | — |

<a id="contres"></a>
## Les contres les plus joués

Un [contre](../engine/combos.md#contre) est tout ce que l'adversaire a joué entre un début et la carte qui le suit, ou la fin de l'attente. Le nombre est celui des fois où la carte y est, sa part celle des fois contre cet adversaire ; les 5 premières. **Il ne dit pas que la carte a gêné le début**, seulement qu'elle a été jouée pendant ce temps. Ses Legends sont à part : elles sont là dès le premier tour, les autres cartes se piochent.

| Adversaire | Fois | Rien joué | Ses Legends | Ses autres cartes |
| --- | --- | --- | --- | --- |
| `bbb` | 3928 | 729 (19 %) | `alt-cunningham-soulkiller-architect` 2384 (61 %)<br>`v-corporate-exile` 1770 (45 %)<br>`jackie-welles-pour-one-out-for-me` 1036 (26 %) | `lizzy-wizzy-delicate-weapon` 531 (14 %)<br>`maman-brigitte-spirit-of-death` 511 (13 %)<br>`psycho-squad` 477 (12 %)<br>`rogue-amendiares-queen-of-the-afterlife` 468 (12 %)<br>`les-e-le-mens` 464 (12 %) |
| `bbg` | 7974 | 1416 (18 %) | `alt-cunningham-soulkiller-architect` 5163 (65 %)<br>`hanako-arasaka-daughter-of-the-emperor` 4537 (57 %)<br>`jackie-welles-pour-one-out-for-me` 2095 (26 %) | `maman-brigitte-spirit-of-death` 1715 (22 %)<br>`les-e-le-mens` 1683 (21 %)<br>`jacked-in-voodoo-boy` 1566 (20 %)<br>`pepe-najarro-working-doubles` 1469 (18 %)<br>`lizzy-wizzy-delicate-weapon` 1429 (18 %) |
| `ggy` | 3538 | 613 (17 %) | `padre-man-of-the-cross` 2137 (60 %)<br>`hanako-arasaka-daughter-of-the-emperor` 2113 (60 %)<br>`kerry-eurodyne-axe-attitude-audience` 993 (28 %) | `corpo-security` 1017 (29 %)<br>`augmented-negotiators` 924 (26 %)<br>`maxtac-av` 859 (24 %)<br>`mandibular-upgrade` 806 (23 %)<br>`riot-shield` 712 (20 %) |
| `rrg` | 7227 | 1660 (23 %) | `v-streetkid` 3199 (44 %)<br>`adam-smasher-ender-of-legends` 1894 (26 %)<br>`jackie-welles-mama-s-favorite` 1536 (21 %)<br>`saburo-arasaka-stubborn-patriarch` 954 (13 %) | `pepe-najarro-working-doubles` 1257 (17 %)<br>`mantis-blades` 1112 (15 %)<br>`maxtac-av` 921 (13 %)<br>`meredith-stout-stone-cold-corpo` 910 (13 %)<br>`industrial-assembly` 835 (12 %) |
| `rry` | 3642 | 689 (19 %) | `dum-dum-maelstrom-triggerman` 1921 (53 %)<br>`v-streetkid` 1641 (45 %)<br>`adam-smasher-ender-of-legends` 960 (26 %) | `rockn-rockerboy` 685 (19 %)<br>`mantis-blades` 652 (18 %)<br>`meredith-stout-stone-cold-corpo` 611 (17 %)<br>`animals-wrecker` 597 (16 %)<br>`satori-sword-of-saburo` 522 (14 %) |
| `yyr` | 8333 | 1518 (18 %) | `river-ward-detective-on-the-hunt` 5039 (60 %)<br>`adam-smasher-ender-of-legends` 2628 (32 %)<br>`viktor-vektor-sit-down-and-relax` 2300 (28 %) | `mandibular-upgrade` 1815 (22 %)<br>`mantis-blades` 1778 (21 %)<br>`secondhand-bombus` 1740 (21 %)<br>`zetatech-faceplate` 1667 (20 %)<br>`adrenaline-converter` 1610 (19 %) |
| `yyy` | 3709 | 695 (19 %) | `river-ward-detective-on-the-hunt` 2121 (57 %)<br>`muamar-reyes-el-capita-n` 2097 (57 %)<br>`rogue-amendiares-preem-solo` 1516 (41 %) | `secondhand-bombus` 784 (21 %)<br>`augmented-negotiators` 769 (21 %)<br>`rockn-rockerboy` 734 (20 %)<br>`adrenaline-converter` 696 (19 %)<br>`zetatech-faceplate` 608 (16 %) |

107 fois de la table des issues n'ont pas de contre dans le livre : celles d'un DRIFT que la ligne a toujours fini par rejoindre. Seules les listes qui ont [des plans](README.md#drift-tenu) écrivent ce DRIFT et son contre.

<a id="counters"></a>
## Les counters d'une seule carte

Classés par [ce qu'ils ont pris](../engine/counters.md#pris), en points : 5 par Gig, par €$ et par carte, 1 par Power. Une ligne est une carte, une forme et ce qu'elle réduit ; les 15 premières sur 113. **Parties** : celles où la carte l'a fait. Elles ne s'additionnent pas d'une ligne à l'autre, une même partie pouvant être dans deux. **[Vols retirés](../engine/counters.md#units)** : les Gigs que les Units retirées ou retenues pouvaient voler. Ils ne classent rien, et un vol bloqué n'y est pas : il est dans `gigs`.

| Counter | Forme | Réduit | Listes | Parties | Pris | Pris par partie | Vols retirés |
| --- | --- | --- | ---: | ---: | ---: | ---: | ---: |
| `les-e-le-mens` | `attack` | `power` | 3 | 1164 | 7070 | 6,1 | 1227 |
| `maman-brigitte-spirit-of-death` | `attack` | `power` | 3 | 1190 | 7004 | 5,9 | 1206 |
| `chrome-reverie` | `control` | `tempo` | 3 | 913 | 6531 | 7,2 | 1091 |
| `secondhand-bombus` | `defend` | `gigs` | 3 | 741 | 4640 | 6,3 | 0 |
| `gorilla-arms` | `attack` | `gigs` | 3 | 481 | 4210 | 8,8 | 0 |
| `live-with-the-aftermath` | `attack` | `power` | 3 | 646 | 3843 | 5,9 | 676 |
| `memory-relapse` | `control` | `tempo` | 4 | 428 | 3038 | 7,1 | 532 |
| `lizzy-wizzy-delicate-weapon` | `defend` | `gigs` | 3 | 497 | 2925 | 5,9 | 0 |
| `meredith-stout-stone-cold-corpo` | `defend` | `gigs` | 5 | 391 | 2700 | 6,9 | 0 |
| `les-e-le-mens` | `attack` | `chain, power` | 3 | 389 | 2604 | 6,7 | 465 |
| `nocturne-op55-n1` | `control` | `tempo` | 3 | 243 | 1798 | 7,4 | 310 |
| `meredith-stout-stone-cold-corpo` | `defend` | `power, gigs` | 4 | 161 | 1489 | 9,2 | 162 |
| `augmented-negotiators` | `defend` | `gigs, cards` | 2 | 125 | 1445 | 11,6 | 0 |
| `live-with-the-aftermath` | `attack` | `chain, power` | 3 | 182 | 1328 | 7,3 | 242 |
| `take-control` | `defend` | `gigs` | 2 | 255 | 1275 | 5,0 | 0 |

Ce classement favorise les cartes des listes qui ont le plus de parties. Le premier counter de chaque liste :

| Liste | Counter | Forme | Réduit | Parties | Pris | Pris par partie | Vols retirés |
| --- | --- | --- | --- | ---: | ---: | ---: | ---: |
| `bbg_meta_2026` | `maman-brigitte-spirit-of-death` | `attack` | `power` | 40 | 231 | 5,8 | 40 |
| `gig_control_ggy` | `augmented-negotiators` | `defend` | `gigs, cards` | 77 | 895 | 11,6 | 0 |
| `hanako_control_bbg` | `maman-brigitte-spirit-of-death` | `attack` | `power` | 1138 | 6700 | 5,9 | 1154 |
| `ideal_blue_mono_bbb` | `les-e-le-mens` | `attack` | `power` | 43 | 315 | 7,3 | 50 |
| `ola_rrg` | `memory-relapse` | `control` | `tempo` | 29 | 255 | 8,8 | 45 |
| `ola_rrg_jackie` | `memory-relapse` | `control` | `tempo` | 32 | 263 | 8,2 | 47 |
| `ola_rry` | `meredith-stout-stone-cold-corpo` | `defend` | `gigs` | 14 | 100 | 7,1 | 0 |
| `relic_smasher_yyy` | `augmented-negotiators` | `defend` | `gigs, cards` | 48 | 550 | 11,5 | 0 |
| `yyr` | `gorilla-arms` | `attack` | `gigs` | 28 | 265 | 9,5 | 0 |
| `yyr_river` | `secondhand-bombus` | `defend` | `gigs` | 691 | 4290 | 6,2 | 0 |

**Casser une chaîne ne vaut aucun point**, et le tempo n'est compté que par la Power empêchée d'attaquer : un counter qui fait surtout cela est classé trop bas. Les chaînes qui sont aussi des counters ne sont pas ici.

<a id="ecarts"></a>
## Les plays que deux listes pèsent le plus différemment

La même chaîne, contre le même adversaire, à la même position, par sa [value](../engine/combos.md#chiffrer) moyenne par partie, en points. Deux listes se comparent ainsi 345 fois. **Seules les 66 où chacune l'a jouée dans 2 parties au moins sont lues** : une seule partie n'est pas une moyenne.

| Play | Liens | Adversaire | Position | Le pèse le plus | Le pèse le moins | Écart |
| --- | --- | --- | --- | --- | --- | ---: |
| `river-ward-detective-on-the-hunt` → `satori-sword-of-saburo` | `0>1:played` | `bbb` | premier | `yyr` : 38,0 (2 parties) | `yyr_river` : 2,4 (20 parties) | 35,7 |
| `6th-street-recruits` → `satori-sword-of-saburo` | `1>0:equipped` | `bbb` | premier | `yyr` : 51,5 (2 parties) | `yyr_river` : 20,5 (8 parties) | 31,0 |
| `rockn-rockerboy` → `mantis-blades` | `1>0:equipped` | `rrg` | second | `ola_rry` : 20,5 (2 parties) | `yyr` : −7,5 (2 parties) | 28,0 |
| `johnny-silverhand-never-stop-fighting` → `satori-sword-of-saburo` | `1>0:equipped` | `bbg` | premier | `yyr` : 11,5 (2 parties) | `yyr_river` : −10,2 (11 parties) | 21,7 |
| `jackie-welles-pour-one-out-for-me` → `lizzy-wizzy-delicate-weapon` | `1>0:triggered` | `yyy` | premier | `ideal_blue_mono_bbb` : 17,0 (2 parties) | `hanako_control_bbg` : −1,8 (9 parties) | 18,8 |
| `rockn-rockerboy` → `satori-sword-of-saburo` | `1>0:equipped` | `yyr` | premier | `yyr` : 2,7 (3 parties) | `ola_rry` : −15,5 (2 parties) | 18,2 |
| `johnny-silverhand-never-stop-fighting` → `satori-sword-of-saburo` | `1>0:equipped` | `bbb` | second | `yyr_river` : 25,9 (7 parties) | `yyr` : 8,0 (2 parties) | 17,9 |
| `johnny-silverhand-never-stop-fighting` → `mantis-blades` | `1>0:equipped` | `yyy` | second | `ola_rry` : 12,5 (2 parties) | `yyr_river` : −5,0 (9 parties) | 17,5 |
| `johnny-silverhand-never-stop-fighting` → `satori-sword-of-saburo` | `1>0:equipped` | `yyr` | second | `ola_rry` : 9,5 (2 parties) | `yyr_river` : −7,9 (19 parties) | 17,4 |
| `meredith-stout-stone-cold-corpo` → `mantis-blades` | `1>0:equipped` | `bbb` | second | `ola_rry` : 19,5 (2 parties) | `yyr_river` : 2,5 (13 parties) | 17,0 |
| `meredith-stout-stone-cold-corpo` → `gorilla-arms` | `1>0:equipped` | `rry` | second | `yyr_river` : 24,3 (3 parties) | `yyr` : 8,0 (2 parties) | 16,3 |
| `lizzy-wizzy-delicate-weapon` → `three-mouths-one-desire` | `0>1:played` | `rrg` | premier | `bbg_meta_2026` : 11,7 (3 parties) | `hanako_control_bbg` : −4,2 (5 parties) | 15,9 |
| `jackie-welles-pour-one-out-for-me` → `lizzy-wizzy-delicate-weapon` | `1>0:triggered` | `bbg` | premier | `ideal_blue_mono_bbb` : 15,0 (2 parties) | `hanako_control_bbg` : −0,6 (23 parties) | 15,6 |
| `river-ward-detective-on-the-hunt` → `satori-sword-of-saburo` | `1>0:equipped` | `bbb` | second | `yyr` : 23,5 (2 parties) | `yyr_river` : 8,0 (5 parties) | 15,5 |
| `alt-cunningham-soulkiller-architect` → `les-e-le-mens` | `0>1:played` | `yyr` | premier | `ideal_blue_mono_bbb` : 23,0 (4 parties) | `hanako_control_bbg` : 8,3 (36 parties) | 14,7 |
