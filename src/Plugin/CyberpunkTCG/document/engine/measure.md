# La mise en place mesurée — palier A

Généré par `cyberpunk:game:measure --write` — **ne pas éditer à la main** : `make cyberpunk-game-measure-check` rougit quand il ne correspond plus au moteur. Ce que chaque colonne compte : [`NativeSetupRun`](../../Native/Measure/NativeSetupRun.php#les-mesures) ; les paires et leurs graines : [`MeasuredPairs`](../../Native/Measure/MeasuredPairs.php#la-campagne) ; le rejeu à l'octet : [`NativeSetupMeasure`](../../Native/Measure/NativeSetupMeasure.php#le-rejeu) ; les plans : [`NativeSetupPlan`](../../Native/Measure/NativeSetupPlan.php#deux-sortes).

Listes (9) : `gig_control_ggy`, `hanako_control_bbg`, `ideal_blue_mono_bbb`, `ola_rrg`, `ola_rrg_jackie`, `ola_rry`, `relic_smasher_yyy`, `yyr`, `yyr_river`. Paires ordonnées : 81, une liste contre elle-même comprise ; graine de la paire `(i, j)` : `9·i + j`. Tailles en octets de `json_encode()`.

<a id="baseline"></a>
## `baseline` contre `baseline`

| Mesure | Min | Max | Total |
|---|---:|---:|---:|
| pas imposés | 4 | 5 | 328 |
| lancers des deux d20 | 1 | 2 | 85 |
| demandes servies | 3 | 3 | 243 |
| faits | 3 | 3 | 243 |
| tirages | 6 | 8 | 494 |
| états écrits (snapshots) | 8 | 9 | 652 |
| état d'origine (octets) | 10 702 | 11 783 | 899 189 |
| état d'arrivée (octets) | 10 697 | 11 778 | 898 784 |
| suite des faits (octets) | 273 | 273 | 22 113 |
| tous les états (octets) | 85 667 | 100 968 | 7 241 595 |

**Rejeu à l'octet : 81 sur 81.** Empreinte : `fb47f13ac74ef7c5d79ad5ed825604f1d4766e91d957b78e2782ff5ee6496166`.

<a id="plans"></a>
## Les huit plans écrits

Les réponses écrites d'avance, pour traverser le mulligan et le second joueur que `baseline` n'atteint jamais : premier ou second, puis le mulligan du premier joueur, puis celui du second.

| Mesure | Min | Max | Total |
|---|---:|---:|---:|
| pas imposés | 4 | 7 | 3 272 |
| lancers des deux d20 | 1 | 2 | 680 |
| demandes servies | 3 | 3 | 1 944 |
| faits | 3 | 3 | 1 944 |
| tirages | 6 | 10 | 4 600 |
| états écrits (snapshots) | 8 | 11 | 5 864 |
| état d'origine (octets) | 10 702 | 11 783 | 7 193 512 |
| état d'arrivée (octets) | 10 697 | 11 778 | 7 190 272 |
| suite des faits (octets) | 273 | 287 | 181 440 |
| tous les états (octets) | 85 667 | 123 386 | 65 123 680 |

**Rejeu à l'octet : 648 sur 648.** Empreinte : `e8b1dd8ea3f5334bbac5e6d7a1e676678223304dc30d25e088bca3297e0d0582`.

| Plan | Mises en place | Pas | Tirages | Faits | Rejeu à l'octet |
|---|---:|---|---|---:|---:|
| `go_first/keep/keep` | 81 | 4 → 5 | 6 → 8 | 243 | 81 |
| `go_first/keep/mulligan` | 81 | 5 → 6 | 7 → 9 | 243 | 81 |
| `go_first/mulligan/keep` | 81 | 5 → 6 | 7 → 9 | 243 | 81 |
| `go_first/mulligan/mulligan` | 81 | 6 → 7 | 8 → 10 | 243 | 81 |
| `go_second/keep/keep` | 81 | 4 → 5 | 6 → 8 | 243 | 81 |
| `go_second/keep/mulligan` | 81 | 5 → 6 | 7 → 9 | 243 | 81 |
| `go_second/mulligan/keep` | 81 | 5 → 6 | 7 → 9 | 243 | 81 |
| `go_second/mulligan/mulligan` | 81 | 6 → 7 | 8 → 10 | 243 | 81 |

<a id="paires"></a>
## Paire par paire, `baseline`

| Siège 0 | Siège 1 | Graine | Pas | Lancers | Demandes | Faits | Tirages | États | Origine | Arrivée | Faits (o) | États (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---|---|
| `gig_control_ggy` | `gig_control_ggy` | 0 | 4 | 1 | 3 | 3 | 6 | 8 | 10 702 | 10 697 | 273 | 85 667 | `0ecc3112d923` | oui |
| `gig_control_ggy` | `hanako_control_bbg` | 1 | 4 | 1 | 3 | 3 | 6 | 8 | 10 753 | 10 748 | 273 | 86 075 | `bfbf289af666` | oui |
| `gig_control_ggy` | `ideal_blue_mono_bbb` | 2 | 4 | 1 | 3 | 3 | 6 | 8 | 11 242 | 11 237 | 273 | 89 987 | `22fd7b70195f` | oui |
| `gig_control_ggy` | `ola_rrg` | 3 | 4 | 1 | 3 | 3 | 6 | 8 | 10 831 | 10 826 | 273 | 86 699 | `194b9e6b4176` | oui |
| `gig_control_ggy` | `ola_rrg_jackie` | 4 | 4 | 1 | 3 | 3 | 6 | 8 | 10 811 | 10 806 | 273 | 86 539 | `fa81a2f2d100` | oui |
| `gig_control_ggy` | `ola_rry` | 5 | 4 | 1 | 3 | 3 | 6 | 8 | 10 825 | 10 820 | 273 | 86 651 | `b1ebc769c39d` | oui |
| `gig_control_ggy` | `relic_smasher_yyy` | 6 | 4 | 1 | 3 | 3 | 6 | 8 | 11 103 | 11 098 | 273 | 88 875 | `4846fe14e03e` | oui |
| `gig_control_ggy` | `yyr` | 7 | 4 | 1 | 3 | 3 | 6 | 8 | 10 923 | 10 918 | 273 | 87 435 | `29ce606236b9` | oui |
| `gig_control_ggy` | `yyr_river` | 8 | 4 | 1 | 3 | 3 | 6 | 8 | 10 920 | 10 915 | 273 | 87 411 | `b5f968418029` | oui |
| `hanako_control_bbg` | `gig_control_ggy` | 9 | 4 | 1 | 3 | 3 | 6 | 8 | 10 753 | 10 748 | 273 | 86 075 | `bb69d3e8d4a1` | oui |
| `hanako_control_bbg` | `hanako_control_bbg` | 10 | 4 | 1 | 3 | 3 | 6 | 8 | 10 805 | 10 800 | 273 | 86 491 | `d603a035551a` | oui |
| `hanako_control_bbg` | `ideal_blue_mono_bbb` | 11 | 4 | 1 | 3 | 3 | 6 | 8 | 11 294 | 11 289 | 273 | 90 403 | `0435e5cf9ab6` | oui |
| `hanako_control_bbg` | `ola_rrg` | 12 | 4 | 1 | 3 | 3 | 6 | 8 | 10 883 | 10 878 | 273 | 87 115 | `6e0716ea3d5b` | oui |
| `hanako_control_bbg` | `ola_rrg_jackie` | 13 | 4 | 1 | 3 | 3 | 6 | 8 | 10 863 | 10 858 | 273 | 86 955 | `5c05dc805876` | oui |
| `hanako_control_bbg` | `ola_rry` | 14 | 4 | 1 | 3 | 3 | 6 | 8 | 10 877 | 10 872 | 273 | 87 067 | `7197702c4182` | oui |
| `hanako_control_bbg` | `relic_smasher_yyy` | 15 | 4 | 1 | 3 | 3 | 6 | 8 | 11 155 | 11 150 | 273 | 89 291 | `5c2db9776864` | oui |
| `hanako_control_bbg` | `yyr` | 16 | 4 | 1 | 3 | 3 | 6 | 8 | 10 975 | 10 970 | 273 | 87 851 | `b2b0383b3232` | oui |
| `hanako_control_bbg` | `yyr_river` | 17 | 4 | 1 | 3 | 3 | 6 | 8 | 10 972 | 10 967 | 273 | 87 827 | `994ed93dca56` | oui |
| `ideal_blue_mono_bbb` | `gig_control_ggy` | 18 | 4 | 1 | 3 | 3 | 6 | 8 | 11 243 | 11 238 | 273 | 89 995 | `a47503643bfa` | oui |
| `ideal_blue_mono_bbb` | `hanako_control_bbg` | 19 | 4 | 1 | 3 | 3 | 6 | 8 | 11 294 | 11 289 | 273 | 90 403 | `afedfb0b2d96` | oui |
| `ideal_blue_mono_bbb` | `ideal_blue_mono_bbb` | 20 | 4 | 1 | 3 | 3 | 6 | 8 | 11 783 | 11 778 | 273 | 94 315 | `1581edf5ffe1` | oui |
| `ideal_blue_mono_bbb` | `ola_rrg` | 21 | 4 | 1 | 3 | 3 | 6 | 8 | 11 372 | 11 367 | 273 | 91 027 | `92cd25560b00` | oui |
| `ideal_blue_mono_bbb` | `ola_rrg_jackie` | 22 | 4 | 1 | 3 | 3 | 6 | 8 | 11 352 | 11 347 | 273 | 90 867 | `d3e0cf7def79` | oui |
| `ideal_blue_mono_bbb` | `ola_rry` | 23 | 4 | 1 | 3 | 3 | 6 | 8 | 11 366 | 11 361 | 273 | 90 979 | `0f52669b4af5` | oui |
| `ideal_blue_mono_bbb` | `relic_smasher_yyy` | 24 | 4 | 1 | 3 | 3 | 6 | 8 | 11 644 | 11 639 | 273 | 93 203 | `ac15405ea474` | oui |
| `ideal_blue_mono_bbb` | `yyr` | 25 | 4 | 1 | 3 | 3 | 6 | 8 | 11 464 | 11 459 | 273 | 91 763 | `4f8259252967` | oui |
| `ideal_blue_mono_bbb` | `yyr_river` | 26 | 4 | 1 | 3 | 3 | 6 | 8 | 11 461 | 11 456 | 273 | 91 739 | `46b673a554fc` | oui |
| `ola_rrg` | `gig_control_ggy` | 27 | 4 | 1 | 3 | 3 | 6 | 8 | 10 832 | 10 827 | 273 | 86 707 | `361c9496ff67` | oui |
| `ola_rrg` | `hanako_control_bbg` | 28 | 4 | 1 | 3 | 3 | 6 | 8 | 10 883 | 10 878 | 273 | 87 115 | `f4f594bbd9d9` | oui |
| `ola_rrg` | `ideal_blue_mono_bbb` | 29 | 4 | 1 | 3 | 3 | 6 | 8 | 11 372 | 11 367 | 273 | 91 027 | `34378e655201` | oui |
| `ola_rrg` | `ola_rrg` | 30 | 4 | 1 | 3 | 3 | 6 | 8 | 10 961 | 10 956 | 273 | 87 739 | `203ae6077486` | oui |
| `ola_rrg` | `ola_rrg_jackie` | 31 | 4 | 1 | 3 | 3 | 6 | 8 | 10 941 | 10 936 | 273 | 87 579 | `8c351244f7f4` | oui |
| `ola_rrg` | `ola_rry` | 32 | 4 | 1 | 3 | 3 | 6 | 8 | 10 955 | 10 950 | 273 | 87 691 | `e5036db1211b` | oui |
| `ola_rrg` | `relic_smasher_yyy` | 33 | 4 | 1 | 3 | 3 | 6 | 8 | 11 233 | 11 228 | 273 | 89 915 | `ec4dcad7ac95` | oui |
| `ola_rrg` | `yyr` | 34 | 4 | 1 | 3 | 3 | 6 | 8 | 11 053 | 11 048 | 273 | 88 475 | `9dee868298f5` | oui |
| `ola_rrg` | `yyr_river` | 35 | 5 | 2 | 3 | 3 | 8 | 9 | 11 050 | 11 045 | 273 | 99 501 | `9924606ac7b6` | oui |
| `ola_rrg_jackie` | `gig_control_ggy` | 36 | 5 | 2 | 3 | 3 | 8 | 9 | 10 812 | 10 807 | 273 | 97 359 | `fdb6562ed273` | oui |
| `ola_rrg_jackie` | `hanako_control_bbg` | 37 | 4 | 1 | 3 | 3 | 6 | 8 | 10 863 | 10 858 | 273 | 86 955 | `eb908f432757` | oui |
| `ola_rrg_jackie` | `ideal_blue_mono_bbb` | 38 | 4 | 1 | 3 | 3 | 6 | 8 | 11 352 | 11 347 | 273 | 90 867 | `4d885a4c8613` | oui |
| `ola_rrg_jackie` | `ola_rrg` | 39 | 4 | 1 | 3 | 3 | 6 | 8 | 10 941 | 10 936 | 273 | 87 579 | `779c6ffa6221` | oui |
| `ola_rrg_jackie` | `ola_rrg_jackie` | 40 | 4 | 1 | 3 | 3 | 6 | 8 | 10 921 | 10 916 | 273 | 87 419 | `c2562a73fefa` | oui |
| `ola_rrg_jackie` | `ola_rry` | 41 | 4 | 1 | 3 | 3 | 6 | 8 | 10 935 | 10 930 | 273 | 87 531 | `3f8952740cb8` | oui |
| `ola_rrg_jackie` | `relic_smasher_yyy` | 42 | 4 | 1 | 3 | 3 | 6 | 8 | 11 213 | 11 208 | 273 | 89 755 | `07a02a9add4f` | oui |
| `ola_rrg_jackie` | `yyr` | 43 | 4 | 1 | 3 | 3 | 6 | 8 | 11 033 | 11 028 | 273 | 88 315 | `93ccd1868888` | oui |
| `ola_rrg_jackie` | `yyr_river` | 44 | 4 | 1 | 3 | 3 | 6 | 8 | 11 030 | 11 025 | 273 | 88 291 | `70a4ac3dcbf3` | oui |
| `ola_rry` | `gig_control_ggy` | 45 | 4 | 1 | 3 | 3 | 6 | 8 | 10 826 | 10 821 | 273 | 86 659 | `5c684ad9357c` | oui |
| `ola_rry` | `hanako_control_bbg` | 46 | 5 | 2 | 3 | 3 | 8 | 9 | 10 877 | 10 872 | 273 | 97 944 | `a047bdad8bdc` | oui |
| `ola_rry` | `ideal_blue_mono_bbb` | 47 | 4 | 1 | 3 | 3 | 6 | 8 | 11 366 | 11 361 | 273 | 90 979 | `ea8d672b59fe` | oui |
| `ola_rry` | `ola_rrg` | 48 | 4 | 1 | 3 | 3 | 6 | 8 | 10 955 | 10 950 | 273 | 87 691 | `6d278edcf5f9` | oui |
| `ola_rry` | `ola_rrg_jackie` | 49 | 4 | 1 | 3 | 3 | 6 | 8 | 10 935 | 10 930 | 273 | 87 531 | `ca1a940ee70e` | oui |
| `ola_rry` | `ola_rry` | 50 | 4 | 1 | 3 | 3 | 6 | 8 | 10 949 | 10 944 | 273 | 87 643 | `a9a5cc615953` | oui |
| `ola_rry` | `relic_smasher_yyy` | 51 | 4 | 1 | 3 | 3 | 6 | 8 | 11 227 | 11 222 | 273 | 89 867 | `9916480892d9` | oui |
| `ola_rry` | `yyr` | 52 | 4 | 1 | 3 | 3 | 6 | 8 | 11 047 | 11 042 | 273 | 88 427 | `3cf1a47e61df` | oui |
| `ola_rry` | `yyr_river` | 53 | 4 | 1 | 3 | 3 | 6 | 8 | 11 044 | 11 039 | 273 | 88 403 | `1f0998a420a1` | oui |
| `relic_smasher_yyy` | `gig_control_ggy` | 54 | 4 | 1 | 3 | 3 | 6 | 8 | 11 104 | 11 099 | 273 | 88 883 | `896d6b2ab67d` | oui |
| `relic_smasher_yyy` | `hanako_control_bbg` | 55 | 4 | 1 | 3 | 3 | 6 | 8 | 11 155 | 11 150 | 273 | 89 291 | `a61915c39396` | oui |
| `relic_smasher_yyy` | `ideal_blue_mono_bbb` | 56 | 4 | 1 | 3 | 3 | 6 | 8 | 11 644 | 11 639 | 273 | 93 203 | `e321c43e260c` | oui |
| `relic_smasher_yyy` | `ola_rrg` | 57 | 4 | 1 | 3 | 3 | 6 | 8 | 11 233 | 11 228 | 273 | 89 915 | `306a76c068b8` | oui |
| `relic_smasher_yyy` | `ola_rrg_jackie` | 58 | 5 | 2 | 3 | 3 | 8 | 9 | 11 213 | 11 208 | 273 | 100 968 | `6908b6a3ce26` | oui |
| `relic_smasher_yyy` | `ola_rry` | 59 | 4 | 1 | 3 | 3 | 6 | 8 | 11 227 | 11 222 | 273 | 89 867 | `72bda758ecf6` | oui |
| `relic_smasher_yyy` | `relic_smasher_yyy` | 60 | 4 | 1 | 3 | 3 | 6 | 8 | 11 505 | 11 500 | 273 | 92 091 | `ade2011ffa52` | oui |
| `relic_smasher_yyy` | `yyr` | 61 | 4 | 1 | 3 | 3 | 6 | 8 | 11 325 | 11 320 | 273 | 90 651 | `bcf1767d735f` | oui |
| `relic_smasher_yyy` | `yyr_river` | 62 | 4 | 1 | 3 | 3 | 6 | 8 | 11 322 | 11 317 | 273 | 90 627 | `075bfec9f5f2` | oui |
| `yyr` | `gig_control_ggy` | 63 | 4 | 1 | 3 | 3 | 6 | 8 | 10 924 | 10 919 | 273 | 87 443 | `8ae58bf360d5` | oui |
| `yyr` | `hanako_control_bbg` | 64 | 4 | 1 | 3 | 3 | 6 | 8 | 10 975 | 10 970 | 273 | 87 851 | `ce31237a5c28` | oui |
| `yyr` | `ideal_blue_mono_bbb` | 65 | 4 | 1 | 3 | 3 | 6 | 8 | 11 464 | 11 459 | 273 | 91 763 | `2b42cf7aee12` | oui |
| `yyr` | `ola_rrg` | 66 | 4 | 1 | 3 | 3 | 6 | 8 | 11 053 | 11 048 | 273 | 88 475 | `5cbf001a85d9` | oui |
| `yyr` | `ola_rrg_jackie` | 67 | 4 | 1 | 3 | 3 | 6 | 8 | 11 033 | 11 028 | 273 | 88 315 | `e7f33a311ca6` | oui |
| `yyr` | `ola_rry` | 68 | 4 | 1 | 3 | 3 | 6 | 8 | 11 047 | 11 042 | 273 | 88 427 | `50650c8b082f` | oui |
| `yyr` | `relic_smasher_yyy` | 69 | 4 | 1 | 3 | 3 | 6 | 8 | 11 325 | 11 320 | 273 | 90 651 | `f9bb1ecf0e6e` | oui |
| `yyr` | `yyr` | 70 | 4 | 1 | 3 | 3 | 6 | 8 | 11 145 | 11 140 | 273 | 89 211 | `af1174f83b43` | oui |
| `yyr` | `yyr_river` | 71 | 4 | 1 | 3 | 3 | 6 | 8 | 11 142 | 11 137 | 273 | 89 187 | `8234f1ef71d8` | oui |
| `yyr_river` | `gig_control_ggy` | 72 | 4 | 1 | 3 | 3 | 6 | 8 | 10 921 | 10 916 | 273 | 87 419 | `6b1514d50486` | oui |
| `yyr_river` | `hanako_control_bbg` | 73 | 4 | 1 | 3 | 3 | 6 | 8 | 10 972 | 10 967 | 273 | 87 827 | `54c090939ba1` | oui |
| `yyr_river` | `ideal_blue_mono_bbb` | 74 | 4 | 1 | 3 | 3 | 6 | 8 | 11 461 | 11 456 | 273 | 91 739 | `1c81d83912db` | oui |
| `yyr_river` | `ola_rrg` | 75 | 4 | 1 | 3 | 3 | 6 | 8 | 11 050 | 11 045 | 273 | 88 451 | `dcc3b630d4a4` | oui |
| `yyr_river` | `ola_rrg_jackie` | 76 | 4 | 1 | 3 | 3 | 6 | 8 | 11 030 | 11 025 | 273 | 88 291 | `8dd88be825bd` | oui |
| `yyr_river` | `ola_rry` | 77 | 4 | 1 | 3 | 3 | 6 | 8 | 11 044 | 11 039 | 273 | 88 403 | `22938cd32e58` | oui |
| `yyr_river` | `relic_smasher_yyy` | 78 | 4 | 1 | 3 | 3 | 6 | 8 | 11 322 | 11 317 | 273 | 90 627 | `0ccc532ade47` | oui |
| `yyr_river` | `yyr` | 79 | 4 | 1 | 3 | 3 | 6 | 8 | 11 142 | 11 137 | 273 | 89 187 | `60e38b8f2927` | oui |
| `yyr_river` | `yyr_river` | 80 | 4 | 1 | 3 | 3 | 6 | 8 | 11 139 | 11 134 | 273 | 89 163 | `adc82677d1f8` | oui |

<a id="partie-entiere"></a>
# La partie entière mesurée — palier B

Les mêmes paires et les mêmes graines que la mise en place ([`MeasuredPairs`](../../Native/Measure/MeasuredPairs.php#la-campagne)), puis `baseline` contre `baseline` jusqu'à une fin, les effets que le moteur exécute résolus, les autres sautés (ADR 0692). Ce que chaque colonne compte : [`NativeGameRun`](../../Native/Measure/NativeGameRun.php#les-mesures) ; le rejeu à l'octet et la borne de 200 tours : [`NativeGameMeasure`](../../Native/Measure/NativeGameMeasure.php#le-rejeu).

**Parties : 81, toutes finies. Rejeu à l'octet : 81 sur 81.** Empreinte : `f41be89fea10ab3a010f32b0e643202143930d411facafd934dcd6acb5b59b63`.

<a id="issues"></a>
## Les issues

| Cause | Règle | Siège 0 | Siège 1 | Égalité | Total |
|---|---|---:|---:|---:|---:|
| `seven_gigs` | 1.10 | 24 | 20 | 0 | 44 |
| `overtime` | 1.11 | 23 | 14 | 0 | 37 |
| `empty_deck` | 1.14 | 0 | 0 | 0 | 0 |
| `concession` | 1.16 | 0 | 0 | 0 | 0 |

Le premier joueur (7.5.2) gagne **32 parties sur 81** ; le siège 0 joue premier dans 42.

<a id="durees"></a>
## Les durées

| Mesure | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| tour de fin | 9 | 14 | 15 | 1 057 |
| faits (réponses acceptées) | 57 | 160 | 250 | 12 714 |
| pas imposés | 129 | 314 | 507 | 25 762 |
| Gigs volés au combat | 2 | 17 | 36 | 1 346 |
| Gigs volés par un effet | 0 | 0 | 0 | 0 |
| dés touchés par un effet | 1 | 7 | 35 | 722 |
| effets sautés | 0 | 0 | 0 | 0 |
| effets exécutés | 9 | 27 | 68 | 2 328 |
| remplacements appliqués | 0 | 0 | 2 | 5 |
| attaques en Lag (Adrenaline, Go Solo) | 0 | 0 | 2 | 18 |
| état final (octets) | 10 779 | 11 145 | 12 057 | 907 679 |
| suite des faits (octets) | 5 961 | 16 781 | 26 722 | 1 353 556 |

<a id="actions"></a>
## Les actions et les pas de l'attaque

| Action ou pas | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| `go_first` | 1 | 1 | 1 | 81 |
| `go_second` | 0 | 0 | 0 | 0 |
| `keep_hand` | 2 | 2 | 2 | 162 |
| `use_mulligan` | 0 | 0 | 0 | 0 |
| `roll_gig` | 8 | 12 | 12 | 923 |
| `sell_for_turn` | 8 | 12 | 15 | 963 |
| `call_legend` | 6 | 6 | 6 | 486 |
| `play_unit` | 2 | 8 | 14 | 696 |
| `play_gear` | 0 | 2 | 10 | 197 |
| `play_program` | 0 | 4 | 11 | 326 |
| `play_legend` | 0 | 2 | 4 | 125 |
| `attack` | 3 | 18 | 38 | 1 509 |
| `pass_turn` | 8 | 13 | 14 | 1 009 |
| `activate` | 0 | 4 | 24 | 438 |
| `go_solo` | 0 | 0 | 0 | 0 |
| `react_call_legend` | 0 | 0 | 0 | 0 |
| `end_react_step` | 3 | 18 | 38 | 1 509 |
| `block` | 0 | 0 | 0 | 0 |
| `react_play_program` | 0 | 0 | 0 | 0 |
| `react_activate` | 0 | 0 | 0 | 0 |
| `steal_gig` | 2 | 17 | 36 | 1 346 |
| `apply_effect` | 0 | 6 | 16 | 481 |
| `decline_effect` | 0 | 0 | 0 | 0 |
| `choose_targets` | 3 | 20 | 45 | 1 662 |
| `choose_no_target` | 0 | 0 | 0 | 0 |
| `choose_option` | 0 | 1 | 4 | 74 |
| `choose_number` | 0 | 4 | 24 | 475 |
| `resolve_effect` | 0 | 2 | 21 | 252 |
| `apply_replacement` | 0 | 0 | 0 | 0 |
| pas `open_react_step` | 3 | 18 | 38 | 1 509 |
| pas `fight` | 0 | 0 | 2 | 25 |
| pas `open_steal_step` | 2 | 17 | 36 | 1 306 |
| pas `steal` | 3 | 18 | 38 | 1 485 |
| pas `begin_overtime` | 0 | 0 | 1 | 37 |

<a id="effets-sautes"></a>
## Les effets sautés, par genre

| Genre | Règle | Effets sautés | Parties | Cartes |
|---|---|---:|---:|---:|
| `call` | 11.14.1.4 | 0 | 0 | 0 |
| `play` | 11.24.1 | 0 | 0 | 0 |
| `program` | 4.14 | 0 | 0 | 0 |
| `equip` | 11.9.4 | 0 | 0 | 0 |
| `attack` | 11.25.2 | 0 | 0 | 0 |
| `fight` | 11.4.2.2.1 | 0 | 0 | 0 |
| `defeated` | 11.23.2 | 0 | 0 | 0 |
| `steal` | 11.5.1.7 | 0 | 0 | 0 |
| `spend` | 3.6 | 0 | 0 | 0 |
| `adjust` | 6.4 | 0 | 0 | 0 |
| `use` | 11.28.3 | 0 | 0 | 0 |
| `start_of_turn` | 8.6.2.2 | 0 | 0 | 0 |
| `end_of_turn` | 8.16.1 | 0 | 0 | 0 |

<a id="effets-sautes-par-carte"></a>
## Les effets sautés, par carte

Toutes les cartes dont un effet a été sauté, de la plus sautée à la moins sautée : le backlog du palier C.

| Carte | Effets sautés | Par genre |
|---|---:|---|

<a id="effets-executes"></a>
## Les effets exécutés, par carte

Les effets résolus jusqu'au bout (E8/2.12, le pas `finish_effect`) : **2328**, contre **0** sautés.

| Carte | Effets exécutés |
|---|---:|
| `6th-street-recruits` | 82 |
| `adam-smasher-ender-of-legends` | 18 |
| `adam-smasher-metal-over-meat` | 1 |
| `afterparty-at-lizzie-s` | 11 |
| `all-is-lost` | 9 |
| `alt-cunningham-soulkiller-architect` | 137 |
| `arasaka-emergency-radioport` | 50 |
| `bonnie-and-clyde` | 20 |
| `bootleg-black-sapphire-show` | 28 |
| `caliber-totentanz-s-top-dog` | 8 |
| `carnage-at-the-colosseum` | 8 |
| `chrome-reverie` | 15 |
| `cyberpsychosis` | 10 |
| `dexter-deshawn-one-last-chance` | 92 |
| `dum-dum-maelstrom-triggerman` | 49 |
| `floor-it` | 14 |
| `hanako-arasaka-daughter-of-the-emperor` | 240 |
| `hanako-arasaka-in-a-gilded-cage` | 7 |
| `heywood-ripperdoc` | 4 |
| `industrial-assembly` | 21 |
| `jackie-welles-mama-s-favorite` | 7 |
| `jackie-welles-pour-one-out-for-me` | 139 |
| `jackie-welles-ride-or-die-choom` | 12 |
| `judy-a-lvarez-nothing-to-doubt` | 2 |
| `kerry-eurodyne-axe-attitude-audience` | 74 |
| `les-e-le-mens` | 8 |
| `live-with-the-aftermath` | 15 |
| `lizzy-wizzy-delicate-weapon` | 29 |
| `maelstrom-zealots` | 1 |
| `maman-brigitte-spirit-of-death` | 34 |
| `maxtac-av` | 42 |
| `maxtac-squadron` | 34 |
| `memory-relapse` | 16 |
| `meredith-stout-stone-cold-corpo` | 31 |
| `minotaur` | 1 |
| `modded-kusanagi` | 4 |
| `mox-inciters` | 10 |
| `muamar-reyes-el-capita-n` | 64 |
| `nocturne-op55-n1` | 20 |
| `offduty-malfini` | 6 |
| `over-the-edge` | 6 |
| `padre-man-of-the-cross` | 46 |
| `peace-offering` | 44 |
| `pepe-najarro-working-doubles` | 167 |
| `pyramid-song` | 25 |
| `reboot-optics` | 6 |
| `rita-wheeler-no-stupid-questions` | 32 |
| `river-ward-detective-on-the-hunt` | 113 |
| `rogue-amendiares-preem-solo` | 22 |
| `rogue-amendiares-queen-of-the-afterlife` | 19 |
| `royce-don-t-call-me-simon` | 5 |
| `safety-override` | 6 |
| `sandayu-oda-hanako-s-guardian` | 11 |
| `sandevistan` | 17 |
| `satori-sword-of-saburo` | 1 |
| `sketchy-ripper` | 52 |
| `synapse-burnout` | 25 |
| `take-control` | 18 |
| `tetratronic-rippler` | 10 |
| `the-heist` | 8 |
| `three-mouths-one-desire` | 16 |
| `towerfall` | 1 |
| `trust-no-one` | 20 |
| `unlikely-bond` | 1 |
| `v-streetkid` | 54 |
| `viktor-vektor-sit-down-and-relax` | 36 |
| `yorinobu-arasaka-steel-dragon` | 11 |
| `zetatech-faceplate` | 183 |

<a id="parties"></a>
## Partie par partie

| Siège 0 | Siège 1 | Graine | Premier | Vainqueur | Cause | Tour | Faits | Pas | Gigs volés | Fights | Effets sautés | État final (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---|---:|---:|---:|---:|---:|---:|---:|---|---|
| `gig_control_ggy` | `gig_control_ggy` | 0 | 1 | 1 | `seven_gigs` | 13 | 161 | 376 | 10 | 0 | 0 | 10 779 | `0d5207d8f395` | oui |
| `gig_control_ggy` | `hanako_control_bbg` | 1 | 1 | 1 | `seven_gigs` | 11 | 165 | 385 | 8 | 2 | 0 | 10 812 | `78914e7a1735` | oui |
| `gig_control_ggy` | `ideal_blue_mono_bbb` | 2 | 1 | 0 | `overtime` | 14 | 171 | 378 | 14 | 2 | 0 | 11 544 | `da5532c7469a` | oui |
| `gig_control_ggy` | `ola_rrg` | 3 | 0 | 1 | `overtime` | 14 | 180 | 369 | 22 | 1 | 0 | 11 148 | `0305780bb149` | oui |
| `gig_control_ggy` | `ola_rrg_jackie` | 4 | 0 | 1 | `seven_gigs` | 14 | 156 | 327 | 17 | 1 | 0 | 10 885 | `e53fd1655c7b` | oui |
| `gig_control_ggy` | `ola_rry` | 5 | 1 | 1 | `seven_gigs` | 11 | 115 | 248 | 7 | 1 | 0 | 10 888 | `4088e5cc4006` | oui |
| `gig_control_ggy` | `relic_smasher_yyy` | 6 | 0 | 0 | `overtime` | 14 | 158 | 343 | 17 | 1 | 0 | 11 145 | `aa77e1112736` | oui |
| `gig_control_ggy` | `yyr` | 7 | 1 | 0 | `seven_gigs` | 10 | 98 | 201 | 5 | 1 | 0 | 10 992 | `db01ae9f5c1f` | oui |
| `gig_control_ggy` | `yyr_river` | 8 | 0 | 0 | `seven_gigs` | 11 | 127 | 280 | 10 | 0 | 0 | 10 993 | `bf1e60487dda` | oui |
| `hanako_control_bbg` | `gig_control_ggy` | 9 | 0 | 1 | `seven_gigs` | 14 | 179 | 385 | 21 | 2 | 0 | 10 837 | `3139838cdc4e` | oui |
| `hanako_control_bbg` | `hanako_control_bbg` | 10 | 1 | 1 | `overtime` | 14 | 216 | 489 | 23 | 0 | 0 | 11 195 | `51671baaec82` | oui |
| `hanako_control_bbg` | `ideal_blue_mono_bbb` | 11 | 1 | 0 | `seven_gigs` | 14 | 203 | 418 | 19 | 0 | 0 | 11 370 | `a76e3eac62a8` | oui |
| `hanako_control_bbg` | `ola_rrg` | 12 | 1 | 0 | `overtime` | 14 | 191 | 394 | 21 | 0 | 0 | 11 016 | `4f9b98586d33` | oui |
| `hanako_control_bbg` | `ola_rrg_jackie` | 13 | 0 | 0 | `overtime` | 15 | 208 | 440 | 23 | 0 | 0 | 11 323 | `edf1be43f4a0` | oui |
| `hanako_control_bbg` | `ola_rry` | 14 | 1 | 1 | `overtime` | 15 | 197 | 427 | 21 | 0 | 0 | 10 935 | `d47abe7f44b1` | oui |
| `hanako_control_bbg` | `relic_smasher_yyy` | 15 | 0 | 0 | `seven_gigs` | 11 | 129 | 283 | 7 | 0 | 0 | 11 218 | `c525723efc68` | oui |
| `hanako_control_bbg` | `yyr` | 16 | 0 | 1 | `overtime` | 14 | 235 | 507 | 22 | 0 | 0 | 11 065 | `7ccdf4e222e5` | oui |
| `hanako_control_bbg` | `yyr_river` | 17 | 0 | 0 | `seven_gigs` | 13 | 116 | 265 | 3 | 0 | 0 | 11 044 | `79c4458f5065` | oui |
| `ideal_blue_mono_bbb` | `gig_control_ggy` | 18 | 0 | 1 | `overtime` | 14 | 240 | 475 | 29 | 1 | 0 | 11 308 | `80f79d7eab2e` | oui |
| `ideal_blue_mono_bbb` | `hanako_control_bbg` | 19 | 1 | 0 | `seven_gigs` | 14 | 209 | 414 | 29 | 0 | 0 | 11 366 | `b049e0f3e5b9` | oui |
| `ideal_blue_mono_bbb` | `ideal_blue_mono_bbb` | 20 | 0 | 0 | `seven_gigs` | 13 | 170 | 330 | 19 | 0 | 0 | 11 853 | `3427482ee580` | oui |
| `ideal_blue_mono_bbb` | `ola_rrg` | 21 | 0 | 1 | `seven_gigs` | 14 | 135 | 302 | 12 | 0 | 0 | 11 428 | `64aecb927e65` | oui |
| `ideal_blue_mono_bbb` | `ola_rrg_jackie` | 22 | 1 | 0 | `seven_gigs` | 12 | 105 | 215 | 9 | 0 | 0 | 11 403 | `8cb6301261b2` | oui |
| `ideal_blue_mono_bbb` | `ola_rry` | 23 | 1 | 1 | `seven_gigs` | 13 | 129 | 263 | 14 | 0 | 0 | 11 433 | `39ef96234ac4` | oui |
| `ideal_blue_mono_bbb` | `relic_smasher_yyy` | 24 | 1 | 0 | `overtime` | 14 | 193 | 399 | 27 | 0 | 0 | 12 057 | `635930bd559f` | oui |
| `ideal_blue_mono_bbb` | `yyr` | 25 | 1 | 0 | `overtime` | 14 | 238 | 469 | 24 | 0 | 0 | 11 901 | `2091cf2d445d` | oui |
| `ideal_blue_mono_bbb` | `yyr_river` | 26 | 0 | 1 | `overtime` | 14 | 212 | 449 | 22 | 0 | 0 | 11 537 | `c46849694cf2` | oui |
| `ola_rrg` | `gig_control_ggy` | 27 | 0 | 0 | `seven_gigs` | 13 | 146 | 324 | 11 | 0 | 0 | 10 908 | `8cbb4bb60194` | oui |
| `ola_rrg` | `hanako_control_bbg` | 28 | 1 | 1 | `seven_gigs` | 11 | 107 | 234 | 5 | 0 | 0 | 11 420 | `2c1f4bfb7cf2` | oui |
| `ola_rrg` | `ideal_blue_mono_bbb` | 29 | 0 | 1 | `seven_gigs` | 14 | 151 | 293 | 19 | 0 | 0 | 11 431 | `5fe1ea48a949` | oui |
| `ola_rrg` | `ola_rrg` | 30 | 0 | 0 | `seven_gigs` | 11 | 88 | 178 | 8 | 1 | 0 | 11 018 | `b9d8609308fb` | oui |
| `ola_rrg` | `ola_rrg_jackie` | 31 | 0 | 0 | `overtime` | 15 | 160 | 278 | 21 | 0 | 0 | 11 008 | `98d7002ac79b` | oui |
| `ola_rrg` | `ola_rry` | 32 | 0 | 1 | `overtime` | 14 | 140 | 269 | 21 | 1 | 0 | 11 018 | `51a4fbbd1f81` | oui |
| `ola_rrg` | `relic_smasher_yyy` | 33 | 0 | 0 | `seven_gigs` | 13 | 110 | 221 | 11 | 0 | 0 | 11 290 | `a1eef004f1d3` | oui |
| `ola_rrg` | `yyr` | 34 | 1 | 1 | `overtime` | 14 | 140 | 259 | 16 | 0 | 0 | 11 117 | `567d2f355a06` | oui |
| `ola_rrg` | `yyr_river` | 35 | 0 | 0 | `seven_gigs` | 13 | 107 | 217 | 11 | 0 | 0 | 11 113 | `7409dcc7474e` | oui |
| `ola_rrg_jackie` | `gig_control_ggy` | 36 | 0 | 1 | `seven_gigs` | 14 | 161 | 342 | 19 | 0 | 0 | 10 891 | `39043d1c152d` | oui |
| `ola_rrg_jackie` | `hanako_control_bbg` | 37 | 1 | 1 | `seven_gigs` | 11 | 99 | 228 | 4 | 0 | 0 | 11 158 | `eee14b3186b0` | oui |
| `ola_rrg_jackie` | `ideal_blue_mono_bbb` | 38 | 1 | 0 | `seven_gigs` | 14 | 143 | 304 | 13 | 0 | 0 | 11 413 | `f488d9658726` | oui |
| `ola_rrg_jackie` | `ola_rrg` | 39 | 1 | 0 | `overtime` | 14 | 173 | 337 | 29 | 0 | 0 | 11 004 | `fb179ee95635` | oui |
| `ola_rrg_jackie` | `ola_rrg_jackie` | 40 | 0 | 1 | `overtime` | 14 | 153 | 300 | 24 | 2 | 0 | 10 977 | `76981dbe4dc4` | oui |
| `ola_rrg_jackie` | `ola_rry` | 41 | 1 | 0 | `overtime` | 14 | 162 | 293 | 25 | 2 | 0 | 10 995 | `d2946e01282b` | oui |
| `ola_rrg_jackie` | `relic_smasher_yyy` | 42 | 1 | 0 | `seven_gigs` | 14 | 149 | 309 | 17 | 0 | 0 | 11 270 | `2be7f792e6a5` | oui |
| `ola_rrg_jackie` | `yyr` | 43 | 1 | 0 | `overtime` | 14 | 187 | 357 | 21 | 0 | 0 | 11 107 | `8150d1bbe12c` | oui |
| `ola_rrg_jackie` | `yyr_river` | 44 | 1 | 1 | `seven_gigs` | 11 | 85 | 199 | 4 | 0 | 0 | 11 089 | `d54b1286948c` | oui |
| `ola_rry` | `gig_control_ggy` | 45 | 1 | 0 | `overtime` | 14 | 189 | 375 | 25 | 0 | 0 | 10 891 | `2dec21c79a2c` | oui |
| `ola_rry` | `hanako_control_bbg` | 46 | 0 | 1 | `seven_gigs` | 14 | 176 | 358 | 20 | 0 | 0 | 10 947 | `7056d257ef09` | oui |
| `ola_rry` | `ideal_blue_mono_bbb` | 47 | 0 | 0 | `seven_gigs` | 9 | 57 | 129 | 3 | 0 | 0 | 11 414 | `eb085e6c5bcc` | oui |
| `ola_rry` | `ola_rrg` | 48 | 1 | 0 | `seven_gigs` | 12 | 92 | 184 | 9 | 0 | 0 | 11 012 | `5d1888bbe88e` | oui |
| `ola_rry` | `ola_rrg_jackie` | 49 | 0 | 1 | `overtime` | 14 | 162 | 309 | 25 | 0 | 0 | 10 996 | `f023e6d3b18b` | oui |
| `ola_rry` | `ola_rry` | 50 | 0 | 0 | `seven_gigs` | 11 | 89 | 176 | 10 | 0 | 0 | 11 006 | `2171e5813a58` | oui |
| `ola_rry` | `relic_smasher_yyy` | 51 | 1 | 0 | `overtime` | 14 | 184 | 355 | 26 | 0 | 0 | 11 295 | `28e3e423a77c` | oui |
| `ola_rry` | `yyr` | 52 | 1 | 0 | `overtime` | 14 | 181 | 331 | 21 | 0 | 0 | 11 124 | `017e4f63e5df` | oui |
| `ola_rry` | `yyr_river` | 53 | 0 | 1 | `overtime` | 14 | 155 | 313 | 17 | 1 | 0 | 11 126 | `000f10b9d418` | oui |
| `relic_smasher_yyy` | `gig_control_ggy` | 54 | 0 | 1 | `seven_gigs` | 10 | 102 | 201 | 7 | 1 | 0 | 11 170 | `9fa510e02591` | oui |
| `relic_smasher_yyy` | `hanako_control_bbg` | 55 | 0 | 0 | `seven_gigs` | 11 | 104 | 224 | 7 | 0 | 0 | 11 455 | `f65ecd35203d` | oui |
| `relic_smasher_yyy` | `ideal_blue_mono_bbb` | 56 | 1 | 0 | `overtime` | 14 | 220 | 387 | 36 | 0 | 0 | 11 715 | `5ca9dbd3c8a8` | oui |
| `relic_smasher_yyy` | `ola_rrg` | 57 | 0 | 1 | `overtime` | 14 | 196 | 341 | 30 | 0 | 0 | 11 317 | `4b890602bfe4` | oui |
| `relic_smasher_yyy` | `ola_rrg_jackie` | 58 | 0 | 1 | `seven_gigs` | 12 | 111 | 221 | 10 | 0 | 0 | 11 272 | `782243edd74a` | oui |
| `relic_smasher_yyy` | `ola_rry` | 59 | 1 | 0 | `seven_gigs` | 12 | 104 | 202 | 10 | 0 | 0 | 11 289 | `c96d114dee3c` | oui |
| `relic_smasher_yyy` | `relic_smasher_yyy` | 60 | 1 | 0 | `overtime` | 14 | 172 | 314 | 21 | 0 | 0 | 11 569 | `416980f96aa0` | oui |
| `relic_smasher_yyy` | `yyr` | 61 | 0 | 0 | `overtime` | 14 | 156 | 310 | 20 | 0 | 0 | 11 405 | `0d0c1f58ac63` | oui |
| `relic_smasher_yyy` | `yyr_river` | 62 | 1 | 0 | `overtime` | 14 | 176 | 338 | 22 | 0 | 0 | 11 390 | `6c6c595cca08` | oui |
| `yyr` | `gig_control_ggy` | 63 | 0 | 0 | `seven_gigs` | 11 | 114 | 268 | 8 | 2 | 0 | 10 991 | `4de2036cbe0e` | oui |
| `yyr` | `hanako_control_bbg` | 64 | 0 | 1 | `seven_gigs` | 10 | 111 | 227 | 4 | 0 | 0 | 11 054 | `ab18e17a164f` | oui |
| `yyr` | `ideal_blue_mono_bbb` | 65 | 1 | 0 | `overtime` | 14 | 244 | 494 | 26 | 0 | 0 | 11 552 | `b42fc9b4dd3b` | oui |
| `yyr` | `ola_rrg` | 66 | 0 | 1 | `seven_gigs` | 14 | 175 | 331 | 13 | 0 | 0 | 11 145 | `5105baf865d6` | oui |
| `yyr` | `ola_rrg_jackie` | 67 | 0 | 1 | `overtime` | 14 | 181 | 354 | 24 | 0 | 0 | 11 109 | `c97d8da80f60` | oui |
| `yyr` | `ola_rry` | 68 | 1 | 0 | `overtime` | 14 | 215 | 371 | 33 | 0 | 0 | 11 131 | `6b70870ed7b4` | oui |
| `yyr` | `relic_smasher_yyy` | 69 | 1 | 1 | `seven_gigs` | 11 | 126 | 256 | 7 | 1 | 0 | 11 393 | `0da9bb060be4` | oui |
| `yyr` | `yyr` | 70 | 0 | 1 | `overtime` | 14 | 211 | 411 | 20 | 0 | 0 | 11 234 | `e8fb1009418a` | oui |
| `yyr` | `yyr_river` | 71 | 1 | 0 | `overtime` | 14 | 208 | 427 | 12 | 0 | 0 | 11 228 | `60c40e43b45a` | oui |
| `yyr_river` | `gig_control_ggy` | 72 | 0 | 1 | `seven_gigs` | 10 | 103 | 202 | 7 | 0 | 0 | 10 996 | `6cc69ea73fdc` | oui |
| `yyr_river` | `hanako_control_bbg` | 73 | 0 | 0 | `seven_gigs` | 13 | 127 | 265 | 12 | 0 | 0 | 11 053 | `496a37f3ba65` | oui |
| `yyr_river` | `ideal_blue_mono_bbb` | 74 | 1 | 0 | `seven_gigs` | 14 | 183 | 351 | 24 | 0 | 0 | 11 539 | `c1c6ac26da74` | oui |
| `yyr_river` | `ola_rrg` | 75 | 1 | 1 | `seven_gigs` | 11 | 107 | 219 | 8 | 1 | 0 | 11 113 | `0cc69a719def` | oui |
| `yyr_river` | `ola_rrg_jackie` | 76 | 0 | 0 | `seven_gigs` | 11 | 79 | 188 | 2 | 0 | 0 | 11 078 | `c082867aa9de` | oui |
| `yyr_river` | `ola_rry` | 77 | 0 | 0 | `overtime` | 14 | 199 | 380 | 25 | 0 | 0 | 11 118 | `f50cc68277e5` | oui |
| `yyr_river` | `relic_smasher_yyy` | 78 | 0 | 0 | `overtime` | 15 | 226 | 443 | 21 | 0 | 0 | 11 404 | `912bc637e5bb` | oui |
| `yyr_river` | `yyr` | 79 | 1 | 0 | `overtime` | 14 | 250 | 463 | 36 | 0 | 0 | 11 235 | `b03655d1cd1e` | oui |
| `yyr_river` | `yyr_river` | 80 | 1 | 0 | `seven_gigs` | 12 | 132 | 271 | 11 | 1 | 0 | 11 211 | `76b84aec1fd4` | oui |
