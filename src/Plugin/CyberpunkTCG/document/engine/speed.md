# Le débit des simulations de Cyberpunk TCG

Combien de parties `baseline` contre `baseline` le moteur Rust joue par seconde, ce qui l'a rendu plus rapide, et ce
qui le limite. Mesuré le 2026-12-23 par la fiche
[E13/4.1](../../../../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/4.1-le-debit-des-simulations-publie.md).

**Une partie prend 1,96 ms au moteur seul, contre 22,3 ms avant E13 et 83 ms en PHP.** Sur seize fils, il en joue environ
3 300 par seconde ; un processus PHP qui les demande au service en reçoit environ 1 540. Ces débits valent pour
quelques secondes : au-delà d'une à deux minutes à pleine charge, le processeur chauffe et
[le moteur descend vers 2 000 à 2 400](#chaleur). **Le plafond des simulations est de douze fils**
([la mesure](#plafond)), et se change dans [`native_config.json`](native-config.md).

Ce document s'écrit à la main : une durée dépend de la machine, donc aucune commande ne le régénère, aucun garde ne le
compare, et aucun de ses nombres n'est un seuil. Les règles de lecture :

- **deux nombres de la même session se comparent** ; d'une session à l'autre, la même machine varie de quelques pour cent ;
- le nombre du PHP, moteur retiré depuis ([E12/5.3](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/5.3-le-retrait-du-moteur-php.md#livree)), est celui de la fermeture d'E11, le même jour, sur la même machine et les mêmes 81 parties. Il ne se
  remesure plus : les rapports au PHP comparent donc deux sessions.

<a id="debit"></a>
## Le débit d'aujourd'hui

Médiane de chaque lancement, puis entre parenthèses le plus lent et le plus rapide de tous les passages. Un lancement compte
dix passages ; un passage joue les 81 parties de référence d'alors,
seize fois au banc à seize fils. [`measure.md`](measure.md#partie-entiere) en compte 100 depuis la dixième liste, `bbg_meta_2026` : un passage d'aujourd'hui n'est plus
le même travail, et seul un temps par partie s'en approche.

| Ce qui est mesuré | ms/partie, quatre lancements | Parties/s, quatre lancements | Contre le PHP |
|---|---|---|---:|
| **le moteur seul, un fil** | 1,97 · 1,97 · 1,96 · 1,96 | 508 · 509 · 510 · 512 (403 à 516) | 42 |
| **le moteur seul, seize fils** | 0,31 · 0,31 · 0,31 · 0,30 | 3 294 · 3 224 · 3 293 · 3 322 (3 158 à 3 579) | 273 |
| **vu de PHP, une partie à la fois**, service à un fil | 3,10 · 3,14 · 3,04 · 3,07 | 322 · 319 · 330 · 326 (301 à 346) | 27 |
| **vu de PHP, seize à la fois**, service à seize fils | 0,70 · 0,60 · 0,65 · 0,66 | 1 434 · 1 673 · 1 549 · 1 511 (526 à 2 052) | 128 |
| le PHP, la partie entière, un processus (E11/4.4, cinq passages) | 83,23 | 12,02 (11,95 à 12,32) | 1 |

- « Vu de PHP » est sans empreinte, comme une simulation le demande
  ([ADR 0894](../../../../../docs/adr/0894-une-simulation-refuse-l-empreinte-d-une-partie-par-un-champ-de-la-requete.md)), requête et réponse décodée comprises.
- Les rapports à seize fils opposent toute la machine à **un** processus PHP. Plusieurs processus PHP n'ont pas été mesurés.
- Le passage à 526 parties par seconde est le premier d'un service qui vient de démarrer. Vu de PHP à seize, les passages
  sont courts (81 parties, 50 ms) et leur dispersion est grande.

<a id="conditions"></a>
**Les conditions** : Intel Core i7-1260P (4 cœurs rapides à deux fils, 8 cœurs lents), sur secteur, gouverneur
`powersave`, Linux 6.8.0-124, Rust 1.100.1 (`lto = "fat"`, mimalloc), PHP 8.4.26 sans JIT ni Xdebug. Une mesure à la fois, 25 s de repos avant chacune ; charge moyenne sur une minute de 1,2 à 2,6 avant chaque lancement, le bureau et la
pile principale restant ouverts.

<a id="rejouer"></a>
### Le rejouer

```bash
make engine-bench GAME=cyberpunk_tcg PASSES=10
make engine-bench GAME=cyberpunk_tcg PASSES=10 THREADS=16
make engine-bench GAME=cyberpunk_tcg PASSES=10 COUNT=1   # les comptes d'une simulation tenus
docker compose up -d engine                       # un fil, le défaut
make cyberpunk-game-measure ARGS="--speed=10 --no-fingerprint"
# seize fils : mettre d'abord "maxThreads": 16 dans native/config/native_config.json, sinon le service en prend douze
ENGINE_THREADS=16 docker compose up -d engine     # pour une simulation seulement
docker compose logs engine | tail -1              # doit dire « 16 fil(s) »
make cyberpunk-game-measure ARGS="--speed=10 --no-fingerprint --parallel=16"
docker compose up -d engine                       # retour à un fil
```

<a id="avant-apres"></a>
## Avant et après E13, ligne à ligne

Les trois durées de la fiche [E11/4.4](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/4.4-la-vitesse-mesuree.md#mesures), par la même
commande, deux séries de cinq passages, en ms par partie ; la dernière colonne est la nouveauté d'E13, quatre séries de dix.

| Durée | Fermeture d'E11 | Aujourd'hui, avec empreinte | Aujourd'hui, sans empreinte |
|---|---:|---:|---:|
| le moteur seul | 22,57 · 23,56 | 2,18 · 2,19 | 1,99 · 2,07 · 2,01 · 1,97 |
| le service seul | 32,67 · 34,10 | 10,99 · 11,06 | 2,14 · 2,24 · 2,19 · 2,13 |
| vu de PHP | 33,68 · 35,27 | 12,03 · 12,13 | 3,10 · 3,14 · 3,04 · 3,07 |

Le moteur seul va dix fois plus vite, et une simulation vue de PHP onze fois.

<a id="chemin"></a>
## Le chemin, fiche par fiche

Le banc, un fil, en ms par partie. **Chaque ligne se lit seule** : son avant et son après viennent de la même session,
tandis que l'après d'une ligne et l'avant de la suivante peuvent différer. Quand la fiche publie plusieurs
lancements, c'est leur moyenne.

| Fiche | Ce qui a changé | Avant | Après |
|---|---|---:|---:|
| [1.1](../../../../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/1.1-le-banc-de-vitesse-du-core.md#mesures) | rien : le banc, point de départ | | 22,3 |
| [2.1](../../../../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.1-le-profil-de-compilation-release.md#mesures) | `lto = "fat"` à la compilation | 22,00 | 20,48 |
| [2.2](../../../../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.2-les-cartes-preparees-au-chargement.md#mesures) | les cartes préparées une fois, au chargement | 20,5 | 11,8 |
| [2.3](../../../../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.3-l-etat-modifie-en-place.md#mesures) | l'état modifié en place au lieu d'être copié | 11,6 | 4,96 |
| [2.4](../../../../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.4-les-auditeurs-filtres-avant-d-etre-batis.md#mesures) | un auditeur bâti seulement s'il peut entendre l'événement | 4,90 | 3,98 |
| [2.6](../../../../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.6-les-effets-persistants-lus-une-fois-par-offre.md#mesures) | les effets persistants lus une fois par question | 3,75 | 2,93 |
| [2.5](../../../../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.5-une-carte-designee-par-son-numero.md#mesures) | une carte désignée par son numéro | 2,99 | 2,41 |
| [2.7](../../../../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.7-l-allocateur-du-service.md#mesures) | l'allocateur mimalloc | 2,46 | 1,84 |
| [4.1](../../../../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/4.1-le-debit-des-simulations-publie.md#mesures) | rien : la mesure d'aujourd'hui | | 1,96 |

Les fiches sont dans l'ordre où elles ont été livrées. L'écart entre 1,84 et 1,96 est celui de deux sessions : la
[3.1](../../../../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/3.1-les-parties-jouees-en-parallele.md#mesures) mesurait 1,93.

Deux fiches ne se voient pas à ce banc :

| Fiche | Ce qui a changé | Avant | Après |
|---|---|---:|---:|
| [1.2](../../../../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/1.2-la-partie-jouee-sans-empreinte.md#mesures) | une simulation refuse l'empreinte : la partie vue de PHP | 12,07 ms | 2,87 ms |
| [3.1](../../../../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/3.1-les-parties-jouees-en-parallele.md#mesures) | plusieurs parties à la fois : le banc, un puis seize fils | 517 parties/s | 3 411 parties/s |

<a id="postes"></a>
### Poste par poste

Où va le temps d'une partie, par échantillonnage (`make cyberpunk-rust-profile MODE=sample PASSES=20`, deux passages de
chaque côté) ; les ms sont la part de chaque poste dans le temps d'une partie.

| Poste | [Avant (0.1)](../../../../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/0.1-le-profil-d-une-partie-jouee-en-rust.md#postes) | Aujourd'hui, part | Aujourd'hui |
|---|---:|---:|---:|
| copies de l'état | 6,9 ms | 2,5 % | 0,05 ms |
| états jetés | 1,5 ms | 0,9 % | 0,02 ms |
| lecture des effets persistants | 6,7 ms | 1,2 % | 0,02 ms |
| audition des événements | 4,1 ms | 13,2 % | 0,26 ms |
| le reste, sans poste nommé | 3,8 ms | 82,3 % | 1,61 ms |
| **la partie** | **23,1 ms** | **100 %** | **1,96 ms** |

Par partie, les allocations passent de 633 276 à 56 471, et les copies de l'état de 1 187,7 à 36,8. Bâtir les offres et
les verdicts prend maintenant la moitié du temps (50 et 51 %), les effets 28 et 29 %.

<a id="compter"></a>
### Ce que coûte de compter

`make engine-bench GAME=cyberpunk_tcg PASSES=10 COUNT=1` joue les mêmes parties en tenant [les comptes](README.md#les-comptes-d-une-partie)
d'une simulation. Mesuré le 2026-12-25 ([E14/2.2](../../../../../docs/tasks/cyberpunk/E14-simulations/2.2-les-comptes-d-une-partie-en-rust.md#mesures)),
un fil, quatre lancements à tour de rôle : **2,21 ms par partie contre 2,09 sans compter**, environ 6 % du débit. Cette session était plus lente que celle du
tableau d'en haut : seul l'écart se compare. La main de départ, comptée depuis la
[2.4](../../../../../docs/tasks/cyberpunk/E14-simulations/2.4-la-main-de-depart-dans-les-comptes.md#mesures), n'y ajoute rien de mesurable.

<a id="limites"></a>
## Ce qui limite encore

1. **Les cœurs.** Seize fils jouent 6,4 fois plus qu'un, pas seize : la machine a douze cœurs, dont huit lents
   ([la 3.1](../../../../../docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/3.1-les-parties-jouees-en-parallele.md#plafond)).
2. <a id="chaleur"></a>**La chaleur, dès que la simulation dure.** Un million de parties jouées d'affilée au banc sur seize fils, deux fois :
   le débit part de 3 500 parties par seconde, puis tient entre 1 850 et 2 250 après environ deux minutes. Pendant le
   second lancement, le processeur est monté à 100 °C, et ses cœurs rapides sont descendus de 3,2 à 2,0 GHz. Un navigateur
   prenait aussi un à deux fils par moments ; sa part dans la baisse n'est pas séparée. À moins de fils aussi, le débit
   baisse et le processeur chauffe ([le plafond de fils](#plafond)).
3. **Le client PHP.** Un seul processus envoie, reçoit et décode : il plafonne sous le moteur, à environ 1 600 parties par
   seconde sur 10 000 parties. Une partie à la fois, l'aller-retour et le décodage coûtent 0,9 ms, contre 2,0 ms de moteur.
4. **Les 38 Ko d'une réponse** : l'origine, les faits et la fin de chaque partie. Dix mille parties font traverser environ
   380 Mo, un million 38 Go, même quand l'étude ne lit que le vainqueur.

<a id="plafond"></a>
## Le plafond de fils d'une simulation

Mesuré le 2026-12-25 par la fiche
[E14/0.2](../../../../../docs/tasks/cyberpunk/E14-simulations/0.2-le-plafond-de-fils-mesure.md#mesures) : le moteur seul, cinq minutes
d'affilée à chaque nombre de fils, même [machine](#conditions), même session.

| Fils | Durée | Parties | Débit des 20 premières secondes | **Débit de la dernière minute** | Contre seize fils | Température, dernière minute | Cœurs rapides, début → fin | Cœurs lents, début → fin |
|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| 4 | 297 s | 401 760 | 1 509 | **1 331** | 56 % | 100 °C | 3,0 → 2,6 GHz | presque inutilisés |
| 8 | 290 s | 570 240 | 2 267 | **1 884** | 79 % | 96 °C (92 à 98) | 2,8 → 2,2 GHz | 2,5 → 2,0 GHz |
| **12** | 293 s | 690 120 | 2 792 | **2 239** | 94 % | 93 °C (92 à 94) | 2,7 → 2,3 GHz | 2,4 → 1,9 GHz |
| 16 | 287 s | 712 800 | 2 857 | **2 381** | 100 % | 96 °C (94 à 97) | 2,7 → 2,3 GHz | 2,3 → 1,8 GHz |

- **Moins de fils ne refroidit pas cette machine.** Les quatre lancements atteignent 100 °C en moins de vingt secondes ;
  quatre fils y restent jusqu'au bout. Un plafond, quel qu'il soit entre quatre et seize, n'empêche donc pas la chauffe.
- **Le débit baisse en deux temps** à huit, douze et seize fils : dans les trente premières secondes, puis vers deux minutes
  et demie. Il est stable ensuite. Une mesure de moins de trois minutes surestime ce qu'une campagne tient.

**Le plafond retenu : douze fils**, un par cœur. Il garde 94 % du débit de seize fils, c'est le lancement le moins chaud
des quatre à la fin, et il laisse quatre des seize fils du processeur au bureau et à la pile. En dessous, une campagne
dure plus longtemps sans que le processeur soit moins chaud : au débit de la dernière minute, un million de parties prend
7 min à seize fils, 7 min 30 s à douze, 9 min à huit et 12 min 30 s à quatre *(calculé)*. Raulnet l'a retenu
([ADR 0904](../../../../../docs/adr/0904-un-gig-interdit-de-vol-n-est-pas-offert-douze-fils-au-plafond-la-forme-d-une-main-par-types.md)) ; c'est le défaut de `maxThreads` dans [`native_config.json`](native-config.md).

<a id="remesurer"></a>
### Le remesurer sur une autre machine

Commencer par un fil par cœur physique (`lscpu`), puis essayer en dessous et tous les fils. Rien d'autre ne tourne, et la
machine revient à sa température de repos entre deux lancements. Dans un terminal, le relevé toutes les cinq secondes,
sous Linux et un processeur Intel :

```bash
zone=$(dirname "$(grep -l x86_pkg_temp /sys/class/thermal/thermal_zone*/type)")
while sleep 5; do
  echo "$(date +%T) $(($(cat "$zone/temp") / 1000)) °C, MHz par fil : $(awk '{printf "%d ", $1 / 1000}' \
    /sys/devices/system/cpu/cpu[0-9]*/cpufreq/scaling_cur_freq)"
done
```

Dans un autre, `PASSES` valant environ 300 s × le débit tenu attendu ÷ (le nombre de parties de référence × le nombre de fils), 81 parties
pour les passages ci-dessous, 100 aujourd'hui :

```bash
make engine-bench GAME=cyberpunk_tcg PASSES=1240 THREADS=4
make engine-bench GAME=cyberpunk_tcg PASSES=880 THREADS=8
make engine-bench GAME=cyberpunk_tcg PASSES=710 THREADS=12
make engine-bench GAME=cyberpunk_tcg PASSES=550 THREADS=16
```

Le banc écrit une ligne par passage, dans l'ordre joué : **le débit tenu se lit sur la dernière minute**, jamais sur la
médiane, qui mélange le début et la fin. Le plafond est le plus petit nombre de fils au-delà duquel ce débit ne monte
presque plus.

<a id="campagne"></a>
## Ce que cela donne pour une campagne

**Des calculs, pas des mesures** : le nombre de parties divisé par la moyenne des quatre débits du [tableau](#debit). La colonne « joué » est ce qui
a été chronométré pour les vérifier.

| Voie | 10 000 parties, calculé | Joué | 1 000 000 de parties, calculé | Joué |
|---|---:|---:|---:|---:|
| le moteur seul, un fil | 20 s | 21 s (10 044 parties) | 33 min | non joué |
| le moteur seul, seize fils | 3,0 s | 3,1 s (10 368 parties) | 5 min | **7 min 30 s et 7 min 51 s** |
| vu de PHP, un fil | 31 s | 31 s | 51 min | non joué |
| vu de PHP, seize fils | 6,5 s | 6,2 s, deux fois | 11 min | non joué ; 13 min au débit de 100 000 parties (76 s) |
| le PHP | 14 min | non joué | 23 h | non joué |

<a id="campagne-jouee"></a>
**Par sa route**, [`campaign`](http.md#campaign), une campagne ne paie plus l'aller-retour de chaque partie. Mesuré le 2026-12-25
([E14/3.1](../../../../../docs/tasks/cyberpunk/E14-simulations/3.1-la-campagne-jouee-par-le-service.md#mesures)), `yyr_river` contre `hanako_control_bbg` et `gig_control_ggy` en huit
variantes, toute la synthèse demandée, **une seule passe courte par ligne** :

| Fils | Parties | Durée | Parties/s |
|---:|---:|---:|---:|
| 1 | 2 000 | 4,4 s | 450 |
| 4 | 8 000 | 5,5 s | 1 463 |
| 12 | 16 000 | 5,6 s | 2 832 |

Ce sont des débits de départ, processeur froid : à douze fils, [le plafond](#plafond) dit ce qu'il en reste après quelques minutes.

<a id="taille"></a>
**La synthèse de ces 16 000 parties pèse 2,2 Mo**, 94 Ko compressée (gzip). Les mains exactes en font 88 % : 1 928 lignes par signature et par
position pour 1 000 graines. Elle grandit avec les graines et les signatures, pas avec les listes d'une même signature ni, sauf les
mulligans, avec les variantes : 0,25 Mo par signature à 125 graines, 0,63 à 500, 1,1 à 1 000.

<a id="taille-recherche"></a>
**Un siège qui cherche ajoute [`search`](synthesis.md#recherche)** : 91 Ko pour 16 parties à 200 tirages, 138 Ko pour 32, 216 Ko pour 12 288 (à 3 tirages), par
signature. Une ligne pèse environ 225 octets et il y en a une par tour, genre et carte choisis au moins une fois : quatre fois plus de parties en ajoutent un cinquième
([la mesure](../../../../../docs/tasks/cyberpunk/E15-siege-mcts/3.2-les-comptes-de-la-recherche.md#mesures)). Rien n'y est donc mis à part.

<a id="taille-combos"></a>
**Au format `2.0`, [`combos`](combos.md) ajoutait environ 0,3 Mo par signature et par position** ; les chaînes, moins nombreuses, ne sont pas mesurées ([les commandes](../../../../../docs/tasks/cyberpunk/E17-playbook/2.8-le-releve-des-liens-reels.md#mesurer)). Soit 0,24 à 0,31 : la limite, 100 ici, la borne, pas les parties ; à 200, [deux fois plus](combos.md#plafond). Une campagne de 5 600 parties contre sept listes de sept signatures,
aux deux positions, pèse 5,8 Mo dont 3,8 de combos ; décodée, elle prend 54 Mo à PHP, qui en a 512. L'API la sert donc [sans leurs lignes](campaign.md#api-combos), et chaque position à la demande.

**Au-delà d'une à deux minutes sur seize fils, compter une fois et demie le temps calculé.** Ces temps sont ceux de parties
`baseline` : une politique qui réfléchit plus longtemps en prendra davantage, et rien n'y compte l'écriture des résultats.

Les parties jouées « vu de PHP » de cette table viennent d'une sonde jetable, sur le client du plugin ; les autres se rejouent
par `make engine-bench GAME=cyberpunk_tcg PASSES=772 THREADS=16` (1 000 512 parties).
