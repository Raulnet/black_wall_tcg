# Les campagnes dont sort le playbook

<a id="serie"></a>

> **Une première série est jouée**, le 2026-12-30 : la première passe, une graine par matchup, dix campagnes à la graine 31, 800 parties, en une heure. **C'est un essai** : le volume d'une vraie mesure reste à choisir. Deux listes, *yyr_river* et *hanako_control_bbg*, ont été rejouées : la première passe encore, huit graines par matchup à la graine 32, puis la seconde, 32 graines par matchup à la graine 1001. [Le livre publié](../../playbook/README.md#livre) en est redérivé le 2026-12-31 : ces deux listes sortent de leur seconde passe seule, les huit autres de la série du 2026-12-30. Cette page dit ce qu'elle joue, [ce qu'elle coûte](#cout) et [ce qu'une série courte ne permet pas de lire](#courte).

Dix listes contre les dix, `mcts` des deux côtés : les [plays](../../playbook/README.md) sortent des [chaînes](../../engine/combos.md#chaine) que ces campagnes gardent. Née avec la fiche
[cyberpunk E17/4.3](../../../../../../docs/tasks/cyberpunk/E17-playbook/4.3-les-campagnes-d-e17.md), sur
l'[ADR 0928](../../../../../../docs/adr/0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md).

<a id="joue"></a>
## Ce qu'elle joue

**Une campagne par liste**, contre les dix listes suivies de `Resources/Decks/`, la sienne comprise. La synthèse range les adversaires par [signature](../../engine/campaign.md#signature) : sept, dont `bbg`, `rrg` et `yyr` ont deux listes.

| | |
|---|---|
| Qui joue | `mcts` des deux côtés, au budget d'une campagne, [`search.campaignPlayouts`](../../engine/native-config.md#clefs), 200 tirages par défaut |
| Les variantes | [les huit](../../engine/campaign.md#variantes) : main du deck étudié gardée ou changée, celle de l'adversaire de même, l'un ou l'autre premier |
| Les parties | graines par matchup × 10 listes × 8 variantes, soit **80 par graine et par campagne**, 800 pour les dix |
| Les chaînes et les counters gardés | [`combos.limit` et `combos.countersLimit`](../../engine/native-config.md#clefs), 100 par défaut |
| Le [scénario](../../engine/campaign.md#scenario) | `playbook-10-lists`, pour les deux passes ; une onzième liste ferait un autre pool de decks, donc un autre nom |

<a id="demande"></a>
**Ce qu'elle demande à la synthèse** : `combos`, `starts`, `counters`, `rival_plays` et `units`, au [format `3.5`](../../engine/synthesis.md#versions). Les victoires se comptent toujours. **`values` n'est pas demandée** : le livre ne la lit pas, `units` se contente
de `combos`, et elle ajouterait 60 % à la synthèse (2,7 Mo au lieu de 1,7, mesuré sur `yyr`). La seconde passe demande en plus `journeys`, [le parcours](../../playbook/README.md#parcours), `after`, [la suite de chaque BREAK](../../playbook/README.md#suite-break), et `gains`, [ce que chaque chaîne rapporte](../../engine/combos.md#gains), et `opening_hand`, [la main de départ](../../engine/synthesis.md#main) gardée ou changée, au format `3.8`.

<a id="demande-gains"></a>
**La première passe ne demande ni `gains` ni `opening_hand`** : ses campagnes déjà jouées, aux graines 31 et 32, se reconnaissent à leur configuration, et une part de plus les ferait refuser. **Seule une liste rejouée par la seconde passe a donc ces sommes dans son playbook**, et elle les a partout : [il ne sort que de cette passe](../../playbook/README.md#choix-campagnes).

<a id="passes"></a>
## Deux passes

| | `--pass=discovery`, par défaut | `--pass=weighing` |
|---|---|---|
| Ce qu'elle fait | découvre les plays | [nomme](../../engine/combos.md#nommer) à chaque campagne ceux du livre, pour que leur ligne soit écrite dans chaque matchup, et relève [le parcours](../../playbook/README.md#parcours) de chaque partie, la suite de ses BREAK, ce que rapporte chaque chaîne et la main de départ |
| Sa première graine | 31 | 1001 |
| Ses campagnes | une par liste | une par liste, à la même graine pour toutes |
| Ce qu'elle attend | rien | [la bibliothèque](#a-brancher), dérivée de la première |

- **Deux graines différentes jouent d'autres parties, qui s'additionnent.** À la même graine, ce seraient les mêmes, et [elles ne s'additionnent pas](../../engine/combos.md#additionner).
- **La commande refuse donc une graine déjà jouée** sous une autre configuration ou d'autres limites, avant de jouer quoi que ce soit : un autre volume prend une autre `--seed=`.
- **Une liste ne reçoit que les plays auxquels elle a [accès](../../engine/combos.md#acces)**, par [pools entiers, les plus joués d'abord](../../playbook/README.md#nommer-parcours) dans son playbook. Une liste qui n'en a aucun n'a pas de campagne.
- **Tous ses plays sont nommés dans la même campagne** ([E18/2.1](../../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.1-le-releve-du-parcours.md#livree)). Les premiers pools, jusqu'à 200 chaînes, ont leur ligne écrite dans chaque matchup ; les suivants ne servent que le parcours, et leur ligne n'est là que si elle est parmi les `limit` premières. Avec le livre publié, ce serait le cas de huit listes, de 241 chaînes pour *ideal_blue_mono_bbb* à 1 302 pour *yyr_river* ; *bbg_meta_2026* et *hanako_control_bbg* en ont 126 et 102.
- **Le livre a grandi depuis une seconde passe, ou [un play y a été écarté pour tous](../../playbook/README.md#ecarter)** : les noms ne sont plus les mêmes, et la suivante prend une autre graine, `--seed=2001`. Écarter pendant une seconde passe empêche de la reprendre.

<a id="a-brancher"></a>
### Entre les deux, dériver

La seconde passe lit `Resources/Plays/library.json`, que [`make cyberpunk-playbook-derive`](../../playbook/README.md#deriver) écrit depuis la première ; sans lui, elle le dit et sort non nul. Puis le livre se redérive : [une liste rejouée sort de sa seconde passe seule](../../playbook/README.md#choix-campagnes), les autres de la première, et la bibliothèque des deux. Un play écarté pour tous les decks n'est pas nommé, un counter d'une seule carte l'est
([`BookPlays`](../../../Simulation/PlaybookSeries/BookPlays.php)).

**La chaîne entière est essayée à 5 tirages par décision** : dix campagnes, un livre de 622 plays, les douze de la seconde passe, alors coupée en tranches de 200 plays, un livre de 1 018. Le livre et les campagnes ont été supprimés.

<a id="jouer"></a>
## La jouer, la reprendre

```bash
make cyberpunk-playbook-series ARGS="--seeds=1 --dry-run"      # ce qui reste à jouer, sans rien jouer
make cyberpunk-playbook-series ARGS="--seeds=1 -v"             # le joue ; Ctrl-C l'arrête, la relancer la reprend
make cyberpunk-playbook-series ARGS="--seeds=1 --limit=2 -v"   # deux campagnes seulement
make cyberpunk-playbook-series ARGS="--seeds=3 --seed=32 -v"   # une autre série, qui s'ajoute à la première
make cyberpunk-campaign-launch ARGS="--replay=12 --timeout=14400"   # en rejoue une, comparée à l'octet
```

`--seeds=` est obligatoire : le volume n'a pas de défaut. `--deck=` restreint à une liste, `--pause=` change la minute de repos entre deux campagnes. Il faut la pile démarrée et le jeu en base.

- **Elle se reprend à la campagne interrompue**, dont les parties sont perdues : dix minutes au plus, à une graine. Une campagne finie est reconnue à sa graine, sa configuration, son scénario, son budget et ses deux limites. L'interrompue
  laisse une ligne `running`, que rien ne lit.
- **Après un `Ctrl-C`, le moteur finit la campagne pour personne** : `make engine-restart` l'arrête. À un fil, il ne répond à aucun plateau pendant une campagne ([la règle](../../engine/campaign.md#lancer)).
- **Un moteur ou une carte changés en route ne sont pas vus** par la reprise ; `--replay` les voit.

<a id="cout"></a>
## Ce qu'elle coûte

**Première passe**, dix campagnes, à 200 tirages :

| Graines par matchup | Parties | Une campagne *(extrapolé)* | La série, repos compris *(extrapolé)* | Synthèse de `yyr`, la plus lourde *(mesuré à 5 tirages)* | Les dix synthèses |
|---:|---:|---:|---:|---:|---:|
| 1 | 800 | 6 à 9 min | **1 h 10 à 1 h 40** | 1,7 Mo | 13 Mo *(mesuré à 5 tirages)* |
| 2 | 1 600 | 12 à 17 min | **2 h 05 à 2 h 55** | 3,0 Mo | 30 Mo au plus *(extrapolé)* |
| 4 | 3 200 | 23 à 33 min | **4 h à 5 h 40** | 4,2 Mo | 42 Mo au plus *(extrapolé)* |
| 8 | 6 400 | 46 à 66 min | **7 h 50 à 11 h 10** | 6,8 Mo | 68 Mo au plus *(extrapolé)* |

- **Une seule durée est mesurée à 200 tirages** : la série du 2026-12-30, une graine, a pris une heure, de 3 min 52 à 9 min 07 par campagne. Elle est un peu sous la fourchette de la table, qui reste celle d'avant. La borne basse vient de [la mesure du budget](../../engine/search-budget.md#conditions) : 17,3 s par partie à huit à la fois quand un siège cherche, compté double. La haute est la plus grande de deux : la
  seule campagne connue où les deux cherchaient, 6,2 s par partie ([E15/3.3](../../../../../../docs/tasks/cyberpunk/E15-siege-mcts/3.3-les-combos-comptees.md#mesures)), et les tours de huit fils, chacun prenant une liste adverse et ses huit variantes d'un bloc.
- **La limite, 100 ou 200, ne coûte rien à ces volumes, et ne change presque rien** : à quatre graines, sur les mêmes parties de `yyr`, 100 garde 291 chaînes différentes et 200 en garde 294, pour 12 Ko de plus. À une graine, aucune case n'a plus de 69
  lignes. *Mesuré à 5 tirages* : à 200, les chaînes peuvent être plus nombreuses.
- **La mémoire** : PHP 172 Mio et le moteur 75 pour `yyr` à huit graines, limite 200 ; PHP 126 pour une campagne à qui 200 plays sont nommés, à une graine. La cible en donne 1 Go à PHP.

<a id="cout-seconde"></a>
**Seconde passe**, au même nombre de graines : **autant de campagnes et de parties que la première**, une par liste. À une graine, dix campagnes et 800 parties.

- **Une synthèse y pèse** 2,8 Mo avec 76 plays nommés et 4,0 avec 200, à une graine, mesuré sur `yyr`.

<a id="cout-mains"></a>
**À 32 graines par matchup, 2 560 parties**, le volume qu'il faut pour que [presque chaque carte ait un poids en main](../../playbook/README.md#main-volume) :

| | *yyr_river* | *hanako_control_bbg* |
|---|---:|---:|
| Plays nommés | 383 | 49 |
| Durée *(extrapolé)* | 1 h 20 à 2 h 15 | 2 h 15 à 3 h 35 |
| Synthèse *(extrapolé)* | 13 à 17 Mo | 9 à 12 Mo |

- **Jouées dans la nuit du 2026-12-30**, ces deux campagnes ont pris 1 h 59 et 2 h 18, pour des synthèses de 19,7 et 11,4 Mo : la première dépasse le calcul.
- **Une autre seconde passe nommerait plus de plays** : le livre publié en donne 1 366 à *yyr_river* et 114 à *hanako_control_bbg*. Sa durée et son poids ne sont pas mesurés.
- **`--timeout=28800` est à donner** : une campagne plus longue que l'attente, quatre heures par défaut, est perdue, et *hanako_control_bbg* en est trop près.
- **Une campagne arrêtée recommence à zéro** : à ce volume, un arrêt peut coûter trois heures.
- **La mesure et ce qui croît** : [E18/4.3](../../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/4.3-la-serie-d-e17-rejouee.md#pese).

<a id="courte"></a>
## Ce qu'une série courte ne permet pas de lire

- **L'échantillon est la graine, pas la partie.** À une graine, une liste ne voit qu'**un seul mélange de son deck**, le même contre les dix adversaires. Ses plays sortent donc des cartes de ce mélange-là : un play absent n'a peut-être jamais été pioché.
- **Le poids d'un play dans un matchup** : à une graine, une signature a 4 parties par position, 8 quand elle a deux listes. Un taux de victoire n'y a que cinq valeurs possibles, ou neuf.
- **Fort contre l'un, faible contre l'autre** : un écart entre deux matchups y est du bruit tant que peu de graines le portent.
- **La ligne d'un début, et ses DRIFT** : un début joué deux ou trois fois a une ligne désignée par une ou deux parties. Un BREAK jamais vu n'est pas un BREAK impossible.
- **Un counter ou un contre rare** : ce qui n'est pas écrit n'a pas été vu, rien de plus.

**Ce qu'elle permet** : vérifier que le livre se dérive, regarder les plays les plus évidents, et mesurer la vraie durée avant de choisir un volume.

**Ajouter des séries courtes ou en jouer une longue** : les parties sont aussi bonnes, et la courte s'arrête quand on veut. Mais une campagne n'écrit pas une chaîne sans value chez elle, et son poids s'additionne sans ces parties-là : la somme de plusieurs courtes
penche vers le haut. La seconde passe est faite pour cela, un play nommé ayant toujours sa ligne.
