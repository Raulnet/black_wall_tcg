# La mise en place mesurée — palier A

Généré par `cyberpunk:game:measure --write` — **ne pas éditer à la main** : `make cyberpunk-game-measure-check` rougit quand il ne correspond plus au moteur. Ce que chaque colonne compte : [`NativeSetupRun`](../../Native/Measure/NativeSetupRun.php#les-mesures) ; les paires et leurs graines : [`MeasuredPairs`](../../Native/Measure/MeasuredPairs.php#la-campagne) ; le rejeu à l'octet : [`NativeSetupMeasure`](../../Native/Measure/NativeSetupMeasure.php#le-rejeu) ; les plans : [`NativeSetupPlan`](../../Native/Measure/NativeSetupPlan.php#deux-sortes).

Listes (10) : `bbg_meta_2026`, `gig_control_ggy`, `hanako_control_bbg`, `ideal_blue_mono_bbb`, `ola_rrg`, `ola_rrg_jackie`, `ola_rry`, `relic_smasher_yyy`, `yyr`, `yyr_river`. Paires ordonnées : 100, une liste contre elle-même comprise ; graine de la paire `(i, j)` : `10·i + j`. Tailles en octets de `json_encode()`.

<a id="baseline"></a>
## `baseline` contre `baseline`

| Mesure | Min | Max | Total |
|---|---:|---:|---:|
| pas imposés | 4 | 5 | 404 |
| lancers des deux d20 | 1 | 2 | 104 |
| demandes servies | 3 | 3 | 300 |
| faits | 3 | 3 | 300 |
| tirages | 6 | 8 | 608 |
| états écrits (snapshots) | 8 | 9 | 804 |
| état d'origine (octets) | 10 703 | 11 783 | 1 107 850 |
| état d'arrivée (octets) | 10 698 | 11 778 | 1 107 350 |
| suite des faits (octets) | 273 | 273 | 27 300 |
| tous les états (octets) | 85 675 | 102 345 | 8 912 606 |

**Rejeu à l'octet : 100 sur 100.** Empreinte : `97235324cf6f8bb95b267a987ffd6582a41fd6da4d938c885111abfd68fee269`.

<a id="plans"></a>
## Les huit plans écrits

Les réponses écrites d'avance, pour traverser le mulligan et le second joueur que `baseline` n'atteint jamais : premier ou second, puis le mulligan du premier joueur, puis celui du second.

| Mesure | Min | Max | Total |
|---|---:|---:|---:|
| pas imposés | 4 | 7 | 4 032 |
| lancers des deux d20 | 1 | 2 | 832 |
| demandes servies | 3 | 3 | 2 400 |
| faits | 3 | 3 | 2 400 |
| tirages | 6 | 10 | 5 664 |
| états écrits (snapshots) | 8 | 11 | 7 232 |
| état d'origine (octets) | 10 703 | 11 783 | 8 862 800 |
| état d'arrivée (octets) | 10 698 | 11 778 | 8 858 800 |
| suite des faits (octets) | 273 | 287 | 224 000 |
| tous les états (octets) | 85 675 | 125 069 | 80 160 448 |

**Rejeu à l'octet : 800 sur 800.** Empreinte : `83dd466c11af33a533c878f25acb4cc0471446b41af30c2be66d7cbb0cf319a8`.

| Plan | Mises en place | Pas | Tirages | Faits | Rejeu à l'octet |
|---|---:|---|---|---:|---:|
| `go_first/keep/keep` | 100 | 4 → 5 | 6 → 8 | 300 | 100 |
| `go_first/keep/mulligan` | 100 | 5 → 6 | 7 → 9 | 300 | 100 |
| `go_first/mulligan/keep` | 100 | 5 → 6 | 7 → 9 | 300 | 100 |
| `go_first/mulligan/mulligan` | 100 | 6 → 7 | 8 → 10 | 300 | 100 |
| `go_second/keep/keep` | 100 | 4 → 5 | 6 → 8 | 300 | 100 |
| `go_second/keep/mulligan` | 100 | 5 → 6 | 7 → 9 | 300 | 100 |
| `go_second/mulligan/keep` | 100 | 5 → 6 | 7 → 9 | 300 | 100 |
| `go_second/mulligan/mulligan` | 100 | 6 → 7 | 8 → 10 | 300 | 100 |

<a id="paires"></a>
## Paire par paire, `baseline`

| Siège 0 | Siège 1 | Graine | Pas | Lancers | Demandes | Faits | Tirages | États | Origine | Arrivée | Faits (o) | États (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---|---|
| `bbg_meta_2026` | `bbg_meta_2026` | 0 | 4 | 1 | 3 | 3 | 6 | 8 | 10 874 | 10 869 | 273 | 87 043 | `0d292ba92a45` | oui |
| `bbg_meta_2026` | `gig_control_ggy` | 1 | 4 | 1 | 3 | 3 | 6 | 8 | 10 788 | 10 783 | 273 | 86 355 | `43384655a71d` | oui |
| `bbg_meta_2026` | `hanako_control_bbg` | 2 | 4 | 1 | 3 | 3 | 6 | 8 | 10 839 | 10 834 | 273 | 86 763 | `a6d06a5f265a` | oui |
| `bbg_meta_2026` | `ideal_blue_mono_bbb` | 3 | 4 | 1 | 3 | 3 | 6 | 8 | 11 328 | 11 323 | 273 | 90 675 | `a25d588496e9` | oui |
| `bbg_meta_2026` | `ola_rrg` | 4 | 4 | 1 | 3 | 3 | 6 | 8 | 10 917 | 10 912 | 273 | 87 387 | `43d84983c775` | oui |
| `bbg_meta_2026` | `ola_rrg_jackie` | 5 | 4 | 1 | 3 | 3 | 6 | 8 | 10 897 | 10 892 | 273 | 87 227 | `f8a743b3a5a1` | oui |
| `bbg_meta_2026` | `ola_rry` | 6 | 4 | 1 | 3 | 3 | 6 | 8 | 10 911 | 10 906 | 273 | 87 339 | `933763b031ea` | oui |
| `bbg_meta_2026` | `relic_smasher_yyy` | 7 | 4 | 1 | 3 | 3 | 6 | 8 | 11 189 | 11 184 | 273 | 89 563 | `45324e19b6dc` | oui |
| `bbg_meta_2026` | `yyr` | 8 | 4 | 1 | 3 | 3 | 6 | 8 | 11 009 | 11 004 | 273 | 88 123 | `dde6d89345a2` | oui |
| `bbg_meta_2026` | `yyr_river` | 9 | 4 | 1 | 3 | 3 | 6 | 8 | 11 006 | 11 001 | 273 | 88 099 | `68c448263793` | oui |
| `gig_control_ggy` | `bbg_meta_2026` | 10 | 4 | 1 | 3 | 3 | 6 | 8 | 10 789 | 10 784 | 273 | 86 363 | `481341535feb` | oui |
| `gig_control_ggy` | `gig_control_ggy` | 11 | 4 | 1 | 3 | 3 | 6 | 8 | 10 703 | 10 698 | 273 | 85 675 | `9eca076a6fea` | oui |
| `gig_control_ggy` | `hanako_control_bbg` | 12 | 4 | 1 | 3 | 3 | 6 | 8 | 10 754 | 10 749 | 273 | 86 083 | `7fa89cb95d15` | oui |
| `gig_control_ggy` | `ideal_blue_mono_bbb` | 13 | 4 | 1 | 3 | 3 | 6 | 8 | 11 243 | 11 238 | 273 | 89 995 | `edc638593c47` | oui |
| `gig_control_ggy` | `ola_rrg` | 14 | 4 | 1 | 3 | 3 | 6 | 8 | 10 832 | 10 827 | 273 | 86 707 | `0e81f76d5814` | oui |
| `gig_control_ggy` | `ola_rrg_jackie` | 15 | 4 | 1 | 3 | 3 | 6 | 8 | 10 812 | 10 807 | 273 | 86 547 | `c06a0c1beb7a` | oui |
| `gig_control_ggy` | `ola_rry` | 16 | 4 | 1 | 3 | 3 | 6 | 8 | 10 826 | 10 821 | 273 | 86 659 | `99d62c19ac1c` | oui |
| `gig_control_ggy` | `relic_smasher_yyy` | 17 | 4 | 1 | 3 | 3 | 6 | 8 | 11 104 | 11 099 | 273 | 88 883 | `3934b503e03a` | oui |
| `gig_control_ggy` | `yyr` | 18 | 4 | 1 | 3 | 3 | 6 | 8 | 10 924 | 10 919 | 273 | 87 443 | `6e5c3329bcef` | oui |
| `gig_control_ggy` | `yyr_river` | 19 | 4 | 1 | 3 | 3 | 6 | 8 | 10 921 | 10 916 | 273 | 87 419 | `aa5824384add` | oui |
| `hanako_control_bbg` | `bbg_meta_2026` | 20 | 4 | 1 | 3 | 3 | 6 | 8 | 10 840 | 10 835 | 273 | 86 771 | `3adb7de35cde` | oui |
| `hanako_control_bbg` | `gig_control_ggy` | 21 | 4 | 1 | 3 | 3 | 6 | 8 | 10 754 | 10 749 | 273 | 86 083 | `96333664067a` | oui |
| `hanako_control_bbg` | `hanako_control_bbg` | 22 | 4 | 1 | 3 | 3 | 6 | 8 | 10 805 | 10 800 | 273 | 86 491 | `eb06615b7cbe` | oui |
| `hanako_control_bbg` | `ideal_blue_mono_bbb` | 23 | 4 | 1 | 3 | 3 | 6 | 8 | 11 294 | 11 289 | 273 | 90 403 | `42b7ff81292f` | oui |
| `hanako_control_bbg` | `ola_rrg` | 24 | 4 | 1 | 3 | 3 | 6 | 8 | 10 883 | 10 878 | 273 | 87 115 | `6d2befe82c19` | oui |
| `hanako_control_bbg` | `ola_rrg_jackie` | 25 | 4 | 1 | 3 | 3 | 6 | 8 | 10 863 | 10 858 | 273 | 86 955 | `a9b7ef23f409` | oui |
| `hanako_control_bbg` | `ola_rry` | 26 | 4 | 1 | 3 | 3 | 6 | 8 | 10 877 | 10 872 | 273 | 87 067 | `83a7342c503a` | oui |
| `hanako_control_bbg` | `relic_smasher_yyy` | 27 | 4 | 1 | 3 | 3 | 6 | 8 | 11 155 | 11 150 | 273 | 89 291 | `8f382d7cb14a` | oui |
| `hanako_control_bbg` | `yyr` | 28 | 4 | 1 | 3 | 3 | 6 | 8 | 10 975 | 10 970 | 273 | 87 851 | `c5bc892b57b9` | oui |
| `hanako_control_bbg` | `yyr_river` | 29 | 4 | 1 | 3 | 3 | 6 | 8 | 10 972 | 10 967 | 273 | 87 827 | `a395eaa7f5d7` | oui |
| `ideal_blue_mono_bbb` | `bbg_meta_2026` | 30 | 4 | 1 | 3 | 3 | 6 | 8 | 11 329 | 11 324 | 273 | 90 683 | `cc7349735a0f` | oui |
| `ideal_blue_mono_bbb` | `gig_control_ggy` | 31 | 4 | 1 | 3 | 3 | 6 | 8 | 11 243 | 11 238 | 273 | 89 995 | `283c406e9bb4` | oui |
| `ideal_blue_mono_bbb` | `hanako_control_bbg` | 32 | 4 | 1 | 3 | 3 | 6 | 8 | 11 294 | 11 289 | 273 | 90 403 | `aead1a05a0b7` | oui |
| `ideal_blue_mono_bbb` | `ideal_blue_mono_bbb` | 33 | 4 | 1 | 3 | 3 | 6 | 8 | 11 783 | 11 778 | 273 | 94 315 | `eeff5cf38255` | oui |
| `ideal_blue_mono_bbb` | `ola_rrg` | 34 | 4 | 1 | 3 | 3 | 6 | 8 | 11 372 | 11 367 | 273 | 91 027 | `90ec65ee9181` | oui |
| `ideal_blue_mono_bbb` | `ola_rrg_jackie` | 35 | 5 | 2 | 3 | 3 | 8 | 9 | 11 352 | 11 347 | 273 | 102 219 | `cb353ca5969b` | oui |
| `ideal_blue_mono_bbb` | `ola_rry` | 36 | 5 | 2 | 3 | 3 | 8 | 9 | 11 366 | 11 361 | 273 | 102 345 | `11566241ab76` | oui |
| `ideal_blue_mono_bbb` | `relic_smasher_yyy` | 37 | 4 | 1 | 3 | 3 | 6 | 8 | 11 644 | 11 639 | 273 | 93 203 | `32b919bfc8f5` | oui |
| `ideal_blue_mono_bbb` | `yyr` | 38 | 4 | 1 | 3 | 3 | 6 | 8 | 11 464 | 11 459 | 273 | 91 763 | `c346636d9bb3` | oui |
| `ideal_blue_mono_bbb` | `yyr_river` | 39 | 4 | 1 | 3 | 3 | 6 | 8 | 11 461 | 11 456 | 273 | 91 739 | `e9877aa7ec4f` | oui |
| `ola_rrg` | `bbg_meta_2026` | 40 | 4 | 1 | 3 | 3 | 6 | 8 | 10 918 | 10 913 | 273 | 87 395 | `bc8d91dbbb79` | oui |
| `ola_rrg` | `gig_control_ggy` | 41 | 4 | 1 | 3 | 3 | 6 | 8 | 10 832 | 10 827 | 273 | 86 707 | `88637712ff20` | oui |
| `ola_rrg` | `hanako_control_bbg` | 42 | 4 | 1 | 3 | 3 | 6 | 8 | 10 883 | 10 878 | 273 | 87 115 | `fd1b18f7525c` | oui |
| `ola_rrg` | `ideal_blue_mono_bbb` | 43 | 4 | 1 | 3 | 3 | 6 | 8 | 11 372 | 11 367 | 273 | 91 027 | `05801194ca13` | oui |
| `ola_rrg` | `ola_rrg` | 44 | 4 | 1 | 3 | 3 | 6 | 8 | 10 961 | 10 956 | 273 | 87 739 | `41af7b1c739a` | oui |
| `ola_rrg` | `ola_rrg_jackie` | 45 | 4 | 1 | 3 | 3 | 6 | 8 | 10 941 | 10 936 | 273 | 87 579 | `c5808ad605c9` | oui |
| `ola_rrg` | `ola_rry` | 46 | 5 | 2 | 3 | 3 | 8 | 9 | 10 955 | 10 950 | 273 | 98 646 | `92f35c9f9cb6` | oui |
| `ola_rrg` | `relic_smasher_yyy` | 47 | 4 | 1 | 3 | 3 | 6 | 8 | 11 233 | 11 228 | 273 | 89 915 | `d7f1f02a4b0a` | oui |
| `ola_rrg` | `yyr` | 48 | 4 | 1 | 3 | 3 | 6 | 8 | 11 053 | 11 048 | 273 | 88 475 | `b37fe02dcd47` | oui |
| `ola_rrg` | `yyr_river` | 49 | 4 | 1 | 3 | 3 | 6 | 8 | 11 050 | 11 045 | 273 | 88 451 | `73309705a9cf` | oui |
| `ola_rrg_jackie` | `bbg_meta_2026` | 50 | 4 | 1 | 3 | 3 | 6 | 8 | 10 898 | 10 893 | 273 | 87 235 | `c74de07be792` | oui |
| `ola_rrg_jackie` | `gig_control_ggy` | 51 | 4 | 1 | 3 | 3 | 6 | 8 | 10 812 | 10 807 | 273 | 86 547 | `c6b674622c9d` | oui |
| `ola_rrg_jackie` | `hanako_control_bbg` | 52 | 4 | 1 | 3 | 3 | 6 | 8 | 10 863 | 10 858 | 273 | 86 955 | `e425dfaee9cd` | oui |
| `ola_rrg_jackie` | `ideal_blue_mono_bbb` | 53 | 4 | 1 | 3 | 3 | 6 | 8 | 11 352 | 11 347 | 273 | 90 867 | `d5b10aa67fc5` | oui |
| `ola_rrg_jackie` | `ola_rrg` | 54 | 4 | 1 | 3 | 3 | 6 | 8 | 10 941 | 10 936 | 273 | 87 579 | `4fbbb6c11cec` | oui |
| `ola_rrg_jackie` | `ola_rrg_jackie` | 55 | 4 | 1 | 3 | 3 | 6 | 8 | 10 921 | 10 916 | 273 | 87 419 | `51abdfc2fceb` | oui |
| `ola_rrg_jackie` | `ola_rry` | 56 | 4 | 1 | 3 | 3 | 6 | 8 | 10 935 | 10 930 | 273 | 87 531 | `fc768798d799` | oui |
| `ola_rrg_jackie` | `relic_smasher_yyy` | 57 | 4 | 1 | 3 | 3 | 6 | 8 | 11 213 | 11 208 | 273 | 89 755 | `6f47a470a720` | oui |
| `ola_rrg_jackie` | `yyr` | 58 | 5 | 2 | 3 | 3 | 8 | 9 | 11 033 | 11 028 | 273 | 99 348 | `d5721e67aa3f` | oui |
| `ola_rrg_jackie` | `yyr_river` | 59 | 4 | 1 | 3 | 3 | 6 | 8 | 11 030 | 11 025 | 273 | 88 291 | `2f89d1dc9a73` | oui |
| `ola_rry` | `bbg_meta_2026` | 60 | 4 | 1 | 3 | 3 | 6 | 8 | 10 912 | 10 907 | 273 | 87 347 | `7a04bb2123a7` | oui |
| `ola_rry` | `gig_control_ggy` | 61 | 4 | 1 | 3 | 3 | 6 | 8 | 10 826 | 10 821 | 273 | 86 659 | `403aac0809b8` | oui |
| `ola_rry` | `hanako_control_bbg` | 62 | 4 | 1 | 3 | 3 | 6 | 8 | 10 877 | 10 872 | 273 | 87 067 | `244d21d00358` | oui |
| `ola_rry` | `ideal_blue_mono_bbb` | 63 | 4 | 1 | 3 | 3 | 6 | 8 | 11 366 | 11 361 | 273 | 90 979 | `4ed5c11df4f1` | oui |
| `ola_rry` | `ola_rrg` | 64 | 4 | 1 | 3 | 3 | 6 | 8 | 10 955 | 10 950 | 273 | 87 691 | `dc66e25918ad` | oui |
| `ola_rry` | `ola_rrg_jackie` | 65 | 4 | 1 | 3 | 3 | 6 | 8 | 10 935 | 10 930 | 273 | 87 531 | `0bdc26f4dd94` | oui |
| `ola_rry` | `ola_rry` | 66 | 4 | 1 | 3 | 3 | 6 | 8 | 10 949 | 10 944 | 273 | 87 643 | `dc8efdcd894f` | oui |
| `ola_rry` | `relic_smasher_yyy` | 67 | 4 | 1 | 3 | 3 | 6 | 8 | 11 227 | 11 222 | 273 | 89 867 | `e5ee4f718d7a` | oui |
| `ola_rry` | `yyr` | 68 | 4 | 1 | 3 | 3 | 6 | 8 | 11 047 | 11 042 | 273 | 88 427 | `8fd0c5170bf1` | oui |
| `ola_rry` | `yyr_river` | 69 | 4 | 1 | 3 | 3 | 6 | 8 | 11 044 | 11 039 | 273 | 88 403 | `e33ecbfb6c08` | oui |
| `relic_smasher_yyy` | `bbg_meta_2026` | 70 | 4 | 1 | 3 | 3 | 6 | 8 | 11 190 | 11 185 | 273 | 89 571 | `1f21f15d68a5` | oui |
| `relic_smasher_yyy` | `gig_control_ggy` | 71 | 4 | 1 | 3 | 3 | 6 | 8 | 11 104 | 11 099 | 273 | 88 883 | `2abb2d50a185` | oui |
| `relic_smasher_yyy` | `hanako_control_bbg` | 72 | 4 | 1 | 3 | 3 | 6 | 8 | 11 155 | 11 150 | 273 | 89 291 | `9a2796efd750` | oui |
| `relic_smasher_yyy` | `ideal_blue_mono_bbb` | 73 | 4 | 1 | 3 | 3 | 6 | 8 | 11 644 | 11 639 | 273 | 93 203 | `c9b853766c4c` | oui |
| `relic_smasher_yyy` | `ola_rrg` | 74 | 4 | 1 | 3 | 3 | 6 | 8 | 11 233 | 11 228 | 273 | 89 915 | `381565357cb5` | oui |
| `relic_smasher_yyy` | `ola_rrg_jackie` | 75 | 4 | 1 | 3 | 3 | 6 | 8 | 11 213 | 11 208 | 273 | 89 755 | `5c42f5dafb67` | oui |
| `relic_smasher_yyy` | `ola_rry` | 76 | 4 | 1 | 3 | 3 | 6 | 8 | 11 227 | 11 222 | 273 | 89 867 | `23c6c4e6d8f1` | oui |
| `relic_smasher_yyy` | `relic_smasher_yyy` | 77 | 4 | 1 | 3 | 3 | 6 | 8 | 11 505 | 11 500 | 273 | 92 091 | `2f82c4f5d9b6` | oui |
| `relic_smasher_yyy` | `yyr` | 78 | 4 | 1 | 3 | 3 | 6 | 8 | 11 325 | 11 320 | 273 | 90 651 | `743f2229c514` | oui |
| `relic_smasher_yyy` | `yyr_river` | 79 | 4 | 1 | 3 | 3 | 6 | 8 | 11 322 | 11 317 | 273 | 90 627 | `9769ca1ced07` | oui |
| `yyr` | `bbg_meta_2026` | 80 | 4 | 1 | 3 | 3 | 6 | 8 | 11 010 | 11 005 | 273 | 88 131 | `d72b022db37b` | oui |
| `yyr` | `gig_control_ggy` | 81 | 4 | 1 | 3 | 3 | 6 | 8 | 10 924 | 10 919 | 273 | 87 443 | `016af22f103b` | oui |
| `yyr` | `hanako_control_bbg` | 82 | 4 | 1 | 3 | 3 | 6 | 8 | 10 975 | 10 970 | 273 | 87 851 | `5ab49c9a531d` | oui |
| `yyr` | `ideal_blue_mono_bbb` | 83 | 4 | 1 | 3 | 3 | 6 | 8 | 11 464 | 11 459 | 273 | 91 763 | `8b4220320070` | oui |
| `yyr` | `ola_rrg` | 84 | 4 | 1 | 3 | 3 | 6 | 8 | 11 053 | 11 048 | 273 | 88 475 | `0340958d3834` | oui |
| `yyr` | `ola_rrg_jackie` | 85 | 4 | 1 | 3 | 3 | 6 | 8 | 11 033 | 11 028 | 273 | 88 315 | `36534e746f47` | oui |
| `yyr` | `ola_rry` | 86 | 4 | 1 | 3 | 3 | 6 | 8 | 11 047 | 11 042 | 273 | 88 427 | `b6a1fed6fdc5` | oui |
| `yyr` | `relic_smasher_yyy` | 87 | 4 | 1 | 3 | 3 | 6 | 8 | 11 325 | 11 320 | 273 | 90 651 | `84ac36537c93` | oui |
| `yyr` | `yyr` | 88 | 4 | 1 | 3 | 3 | 6 | 8 | 11 145 | 11 140 | 273 | 89 211 | `038d7002980b` | oui |
| `yyr` | `yyr_river` | 89 | 4 | 1 | 3 | 3 | 6 | 8 | 11 142 | 11 137 | 273 | 89 187 | `2d009e448458` | oui |
| `yyr_river` | `bbg_meta_2026` | 90 | 4 | 1 | 3 | 3 | 6 | 8 | 11 007 | 11 002 | 273 | 88 107 | `595d4cfadbd8` | oui |
| `yyr_river` | `gig_control_ggy` | 91 | 4 | 1 | 3 | 3 | 6 | 8 | 10 921 | 10 916 | 273 | 87 419 | `b68638d2158c` | oui |
| `yyr_river` | `hanako_control_bbg` | 92 | 4 | 1 | 3 | 3 | 6 | 8 | 10 972 | 10 967 | 273 | 87 827 | `cd55e2c1ee39` | oui |
| `yyr_river` | `ideal_blue_mono_bbb` | 93 | 4 | 1 | 3 | 3 | 6 | 8 | 11 461 | 11 456 | 273 | 91 739 | `455d577333c8` | oui |
| `yyr_river` | `ola_rrg` | 94 | 4 | 1 | 3 | 3 | 6 | 8 | 11 050 | 11 045 | 273 | 88 451 | `ff1de15feb4f` | oui |
| `yyr_river` | `ola_rrg_jackie` | 95 | 4 | 1 | 3 | 3 | 6 | 8 | 11 030 | 11 025 | 273 | 88 291 | `7d8ff97417de` | oui |
| `yyr_river` | `ola_rry` | 96 | 4 | 1 | 3 | 3 | 6 | 8 | 11 044 | 11 039 | 273 | 88 403 | `8661be95a6b0` | oui |
| `yyr_river` | `relic_smasher_yyy` | 97 | 4 | 1 | 3 | 3 | 6 | 8 | 11 322 | 11 317 | 273 | 90 627 | `285133e90c75` | oui |
| `yyr_river` | `yyr` | 98 | 4 | 1 | 3 | 3 | 6 | 8 | 11 142 | 11 137 | 273 | 89 187 | `94918a71332d` | oui |
| `yyr_river` | `yyr_river` | 99 | 4 | 1 | 3 | 3 | 6 | 8 | 11 139 | 11 134 | 273 | 89 163 | `e075e7f52f90` | oui |

<a id="partie-entiere"></a>
# La partie entière mesurée — palier B

Les mêmes paires et les mêmes graines que la mise en place ([`MeasuredPairs`](../../Native/Measure/MeasuredPairs.php#la-campagne)), puis `baseline` contre `baseline` jusqu'à une fin, les effets que le moteur exécute résolus, les autres sautés (ADR 0692). Ce que chaque colonne compte : [`NativeGameRun`](../../Native/Measure/NativeGameRun.php#les-mesures) ; le rejeu à l'octet et la borne de 200 tours : [`NativeGameMeasure`](../../Native/Measure/NativeGameMeasure.php#le-rejeu).

**Parties : 100, toutes finies. Rejeu à l'octet : 100 sur 100.** Empreinte : `6119df7221a0f5a6db5951aa0bb643e9da8d3995aaedcf843f5e61a115fecc51`.

<a id="issues"></a>
## Les issues

| Cause | Règle | Siège 0 | Siège 1 | Égalité | Total |
|---|---|---:|---:|---:|---:|
| `seven_gigs` | 1.10 | 32 | 33 | 0 | 65 |
| `overtime` | 1.11 | 16 | 19 | 0 | 35 |
| `empty_deck` | 1.14 | 0 | 0 | 0 | 0 |
| `concession` | 1.16 | 0 | 0 | 0 | 0 |

Le premier joueur (7.5.2) gagne **50 parties sur 100** ; le siège 0 joue premier dans 52.

<a id="durees"></a>
## Les durées

| Mesure | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| tour de fin | 9 | 13 | 22 | 1 275 |
| faits (réponses acceptées) | 67 | 140 | 243 | 14 614 |
| pas imposés | 142 | 288,5 | 501 | 30 204 |
| Gigs volés au combat | 3 | 13,5 | 33 | 1 451 |
| Gigs volés par un effet | 0 | 0 | 0 | 0 |
| dés touchés par un effet | 1 | 7 | 30 | 814 |
| effets sautés | 0 | 0 | 0 | 0 |
| effets exécutés | 8 | 26,5 | 57 | 2 789 |
| remplacements appliqués | 0 | 0 | 1 | 9 |
| attaques en Lag (Adrenaline, Go Solo) | 0 | 0 | 4 | 36 |
| état final (octets) | 10 775 | 11 119,5 | 11 845 | 1 117 721 |
| suite des faits (octets) | 7 115 | 14 983,5 | 26 014 | 1 555 655 |

<a id="actions"></a>
## Les actions et les pas de l'attaque

| Action ou pas | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| `go_first` | 1 | 1 | 1 | 100 |
| `go_second` | 0 | 0 | 0 | 0 |
| `keep_hand` | 2 | 2 | 2 | 200 |
| `use_mulligan` | 0 | 0 | 0 | 0 |
| `roll_gig` | 8 | 12 | 12 | 1 116 |
| `sell_for_turn` | 7 | 12 | 18 | 1 154 |
| `call_legend` | 6 | 6 | 6 | 600 |
| `play_unit` | 3 | 8 | 17 | 873 |
| `play_gear` | 0 | 1 | 8 | 163 |
| `play_program` | 0 | 4 | 13 | 435 |
| `play_legend` | 0 | 1 | 4 | 129 |
| `attack` | 3 | 15 | 36 | 1 609 |
| `pass_turn` | 8 | 12 | 21 | 1 202 |
| `activate` | 0 | 5 | 14 | 527 |
| `go_solo` | 0 | 0 | 0 | 0 |
| `react_call_legend` | 0 | 0 | 0 | 0 |
| `end_react_step` | 3 | 15 | 36 | 1 609 |
| `block` | 0 | 0 | 0 | 0 |
| `react_play_program` | 0 | 0 | 0 | 0 |
| `react_activate` | 0 | 0 | 0 | 0 |
| `steal_gig` | 3 | 13,5 | 33 | 1 451 |
| `apply_effect` | 0 | 6 | 15 | 617 |
| `decline_effect` | 0 | 0 | 0 | 0 |
| `choose_targets` | 5 | 19 | 45 | 1 965 |
| `choose_no_target` | 0 | 0 | 0 | 0 |
| `choose_option` | 0 | 1 | 4 | 82 |
| `choose_number` | 0 | 4 | 17 | 502 |
| `resolve_effect` | 0 | 2 | 11 | 280 |
| `apply_replacement` | 0 | 0 | 0 | 0 |
| pas `open_react_step` | 3 | 15 | 36 | 1 609 |
| pas `fight` | 0 | 0 | 3 | 43 |
| pas `open_steal_step` | 3 | 13 | 33 | 1 424 |
| pas `steal` | 3 | 14,5 | 36 | 1 572 |
| pas `begin_overtime` | 0 | 0 | 1 | 35 |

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

Les effets résolus jusqu'au bout (E8/2.12, le pas `finish_effect`) : **2789**, contre **0** sautés.

| Carte | Effets exécutés |
|---|---:|
| `6th-street-recruits` | 57 |
| `adam-smasher-ender-of-legends` | 15 |
| `adam-smasher-metal-over-meat` | 3 |
| `afterparty-at-lizzie-s` | 11 |
| `all-is-lost` | 13 |
| `alt-cunningham-soulkiller-architect` | 183 |
| `arasaka-emergency-radioport` | 47 |
| `bonnie-and-clyde` | 18 |
| `bootleg-black-sapphire-show` | 24 |
| `caliber-totentanz-s-top-dog` | 11 |
| `carnage-at-the-colosseum` | 5 |
| `chrome-reverie` | 22 |
| `cyberpsychosis` | 15 |
| `dexter-deshawn-one-last-chance` | 96 |
| `dum-dum-maelstrom-triggerman` | 47 |
| `floor-it` | 19 |
| `hanako-arasaka-daughter-of-the-emperor` | 352 |
| `hanako-arasaka-in-a-gilded-cage` | 10 |
| `heywood-ripperdoc` | 4 |
| `industrial-assembly` | 37 |
| `jackie-welles-mama-s-favorite` | 10 |
| `jackie-welles-pour-one-out-for-me` | 206 |
| `jackie-welles-ride-or-die-choom` | 4 |
| `judy-a-lvarez-nothing-to-doubt` | 1 |
| `kerry-eurodyne-axe-attitude-audience` | 82 |
| `les-e-le-mens` | 10 |
| `live-with-the-aftermath` | 26 |
| `lizzy-wizzy-delicate-weapon` | 46 |
| `maelstrom-zealots` | 4 |
| `maman-brigitte-spirit-of-death` | 53 |
| `maxtac-av` | 40 |
| `maxtac-squadron` | 34 |
| `memory-relapse` | 19 |
| `meredith-stout-stone-cold-corpo` | 45 |
| `minotaur` | 4 |
| `modded-kusanagi` | 22 |
| `mox-inciters` | 14 |
| `muamar-reyes-el-capita-n` | 57 |
| `netwatch-netdriver` | 18 |
| `nocturne-op55-n1` | 22 |
| `offduty-malfini` | 4 |
| `over-the-edge` | 6 |
| `padre-man-of-the-cross` | 54 |
| `peace-offering` | 61 |
| `pepe-najarro-working-doubles` | 182 |
| `placide-voodoo-sentinel` | 4 |
| `pyramid-song` | 31 |
| `reboot-optics` | 8 |
| `rita-wheeler-no-stupid-questions` | 32 |
| `river-ward-detective-on-the-hunt` | 141 |
| `rogue-amendiares-preem-solo` | 15 |
| `rogue-amendiares-queen-of-the-afterlife` | 34 |
| `royce-don-t-call-me-simon` | 6 |
| `safety-override` | 6 |
| `sandayu-oda-hanako-s-guardian` | 10 |
| `sandevistan` | 19 |
| `sketchy-ripper` | 39 |
| `synapse-burnout` | 36 |
| `take-control` | 16 |
| `the-heist` | 8 |
| `three-mouths-one-desire` | 32 |
| `towerfall` | 3 |
| `trust-no-one` | 45 |
| `unlikely-bond` | 3 |
| `v-streetkid` | 60 |
| `valentino-street-racer` | 12 |
| `viktor-vektor-sit-down-and-relax` | 40 |
| `yorinobu-arasaka-steel-dragon` | 14 |
| `zetatech-faceplate` | 162 |

<a id="parties"></a>
## Partie par partie

| Siège 0 | Siège 1 | Graine | Premier | Vainqueur | Cause | Tour | Faits | Pas | Gigs volés | Fights | Effets sautés | État final (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---|---:|---:|---:|---:|---:|---:|---:|---|---|
| `bbg_meta_2026` | `bbg_meta_2026` | 0 | 1 | 0 | `seven_gigs` | 14 | 172 | 408 | 16 | 0 | 0 | 10 946 | `74cdc89c0779` | oui |
| `bbg_meta_2026` | `gig_control_ggy` | 1 | 1 | 0 | `seven_gigs` | 14 | 178 | 372 | 19 | 1 | 0 | 10 857 | `ef6b4676e7a2` | oui |
| `bbg_meta_2026` | `hanako_control_bbg` | 2 | 1 | 1 | `seven_gigs` | 11 | 128 | 280 | 9 | 0 | 0 | 10 900 | `653f2807da35` | oui |
| `bbg_meta_2026` | `ideal_blue_mono_bbb` | 3 | 0 | 0 | `seven_gigs` | 11 | 118 | 269 | 7 | 0 | 0 | 11 388 | `fac3b6834b9a` | oui |
| `bbg_meta_2026` | `ola_rrg` | 4 | 0 | 1 | `overtime` | 14 | 216 | 425 | 26 | 0 | 0 | 10 984 | `fc1360839ed1` | oui |
| `bbg_meta_2026` | `ola_rrg_jackie` | 5 | 1 | 0 | `overtime` | 14 | 205 | 399 | 30 | 0 | 0 | 11 051 | `55982f6c385a` | oui |
| `bbg_meta_2026` | `ola_rry` | 6 | 0 | 1 | `overtime` | 14 | 186 | 393 | 26 | 0 | 0 | 10 978 | `131577c0d00c` | oui |
| `bbg_meta_2026` | `relic_smasher_yyy` | 7 | 1 | 0 | `seven_gigs` | 14 | 163 | 330 | 16 | 0 | 0 | 11 237 | `5d2a16016db6` | oui |
| `bbg_meta_2026` | `yyr` | 8 | 0 | 0 | `seven_gigs` | 9 | 67 | 142 | 3 | 0 | 0 | 11 072 | `8ffd285972ea` | oui |
| `bbg_meta_2026` | `yyr_river` | 9 | 0 | 0 | `seven_gigs` | 13 | 164 | 326 | 18 | 1 | 0 | 11 087 | `6941b7fc2fc1` | oui |
| `gig_control_ggy` | `bbg_meta_2026` | 10 | 1 | 0 | `seven_gigs` | 10 | 100 | 221 | 9 | 1 | 0 | 10 845 | `c8c9d6d7a5a4` | oui |
| `gig_control_ggy` | `gig_control_ggy` | 11 | 1 | 1 | `overtime` | 14 | 182 | 408 | 19 | 2 | 0 | 10 775 | `f05e82a63c0c` | oui |
| `gig_control_ggy` | `hanako_control_bbg` | 12 | 1 | 0 | `seven_gigs` | 10 | 98 | 222 | 7 | 1 | 0 | 10 816 | `f37ad7de785a` | oui |
| `gig_control_ggy` | `ideal_blue_mono_bbb` | 13 | 0 | 1 | `overtime` | 14 | 214 | 455 | 26 | 0 | 0 | 11 496 | `1adca5d2e36f` | oui |
| `gig_control_ggy` | `ola_rrg` | 14 | 1 | 1 | `seven_gigs` | 13 | 174 | 363 | 19 | 1 | 0 | 10 900 | `1ccb985bbbf3` | oui |
| `gig_control_ggy` | `ola_rrg_jackie` | 15 | 0 | 1 | `overtime` | 14 | 217 | 401 | 33 | 0 | 0 | 10 896 | `0ef360511a8c` | oui |
| `gig_control_ggy` | `ola_rry` | 16 | 0 | 0 | `seven_gigs` | 13 | 146 | 319 | 11 | 0 | 0 | 10 895 | `a5075e2b025b` | oui |
| `gig_control_ggy` | `relic_smasher_yyy` | 17 | 0 | 1 | `seven_gigs` | 10 | 103 | 245 | 3 | 0 | 0 | 11 164 | `52114bc8bf0e` | oui |
| `gig_control_ggy` | `yyr` | 18 | 0 | 1 | `seven_gigs` | 10 | 113 | 263 | 7 | 1 | 0 | 11 005 | `0bd8ece80c47` | oui |
| `gig_control_ggy` | `yyr_river` | 19 | 1 | 1 | `seven_gigs` | 11 | 124 | 289 | 8 | 2 | 0 | 10 993 | `2ceeee56ca31` | oui |
| `hanako_control_bbg` | `bbg_meta_2026` | 20 | 0 | 0 | `overtime` | 15 | 170 | 424 | 9 | 0 | 0 | 11 528 | `ae488825b6eb` | oui |
| `hanako_control_bbg` | `gig_control_ggy` | 21 | 0 | 0 | `seven_gigs` | 13 | 170 | 387 | 11 | 0 | 0 | 11 057 | `cab6e21481f4` | oui |
| `hanako_control_bbg` | `hanako_control_bbg` | 22 | 1 | 0 | `seven_gigs` | 12 | 139 | 316 | 8 | 0 | 0 | 10 868 | `bd0770443edc` | oui |
| `hanako_control_bbg` | `ideal_blue_mono_bbb` | 23 | 1 | 0 | `seven_gigs` | 12 | 123 | 283 | 9 | 0 | 0 | 11 593 | `1aaeb0dbd30a` | oui |
| `hanako_control_bbg` | `ola_rrg` | 24 | 1 | 0 | `overtime` | 14 | 161 | 353 | 17 | 1 | 0 | 10 939 | `992db946d14b` | oui |
| `hanako_control_bbg` | `ola_rrg_jackie` | 25 | 1 | 0 | `overtime` | 14 | 193 | 388 | 24 | 0 | 0 | 11 003 | `804d539e94b9` | oui |
| `hanako_control_bbg` | `ola_rry` | 26 | 0 | 0 | `seven_gigs` | 13 | 142 | 308 | 12 | 0 | 0 | 11 192 | `dc70842dbea0` | oui |
| `hanako_control_bbg` | `relic_smasher_yyy` | 27 | 0 | 1 | `overtime` | 14 | 162 | 327 | 24 | 0 | 0 | 11 230 | `debde6808b7f` | oui |
| `hanako_control_bbg` | `yyr` | 28 | 1 | 0 | `seven_gigs` | 14 | 141 | 289 | 14 | 0 | 0 | 11 042 | `027bacf23b84` | oui |
| `hanako_control_bbg` | `yyr_river` | 29 | 0 | 0 | `seven_gigs` | 9 | 80 | 181 | 3 | 1 | 0 | 11 268 | `05f476aa3080` | oui |
| `ideal_blue_mono_bbb` | `bbg_meta_2026` | 30 | 0 | 1 | `overtime` | 14 | 241 | 501 | 31 | 0 | 0 | 11 477 | `092f223bb966` | oui |
| `ideal_blue_mono_bbb` | `gig_control_ggy` | 31 | 0 | 1 | `overtime` | 14 | 221 | 483 | 18 | 0 | 0 | 11 323 | `13be966377e9` | oui |
| `ideal_blue_mono_bbb` | `hanako_control_bbg` | 32 | 0 | 1 | `seven_gigs` | 12 | 118 | 261 | 7 | 0 | 0 | 11 352 | `eaada0c4f687` | oui |
| `ideal_blue_mono_bbb` | `ideal_blue_mono_bbb` | 33 | 0 | 1 | `seven_gigs` | 12 | 142 | 291 | 14 | 1 | 0 | 11 845 | `bf2f08b6c6ab` | oui |
| `ideal_blue_mono_bbb` | `ola_rrg` | 34 | 1 | 1 | `seven_gigs` | 11 | 88 | 190 | 6 | 0 | 0 | 11 428 | `0ed7250d5fe4` | oui |
| `ideal_blue_mono_bbb` | `ola_rrg_jackie` | 35 | 0 | 0 | `seven_gigs` | 11 | 84 | 186 | 5 | 0 | 0 | 11 401 | `048005cce914` | oui |
| `ideal_blue_mono_bbb` | `ola_rry` | 36 | 0 | 1 | `overtime` | 14 | 198 | 412 | 24 | 0 | 0 | 11 435 | `59adc0897739` | oui |
| `ideal_blue_mono_bbb` | `relic_smasher_yyy` | 37 | 1 | 0 | `seven_gigs` | 14 | 148 | 301 | 17 | 0 | 0 | 11 689 | `4ed8a3ed7a39` | oui |
| `ideal_blue_mono_bbb` | `yyr` | 38 | 1 | 0 | `overtime` | 14 | 208 | 435 | 23 | 0 | 0 | 11 712 | `4681605ab39f` | oui |
| `ideal_blue_mono_bbb` | `yyr_river` | 39 | 1 | 1 | `seven_gigs` | 13 | 163 | 329 | 15 | 0 | 0 | 11 538 | `dd281259aef1` | oui |
| `ola_rrg` | `bbg_meta_2026` | 40 | 0 | 1 | `seven_gigs` | 10 | 93 | 193 | 7 | 0 | 0 | 10 975 | `1aa382dcd06c` | oui |
| `ola_rrg` | `gig_control_ggy` | 41 | 1 | 1 | `seven_gigs` | 11 | 98 | 234 | 4 | 1 | 0 | 10 892 | `9a19892a403f` | oui |
| `ola_rrg` | `hanako_control_bbg` | 42 | 1 | 1 | `seven_gigs` | 13 | 101 | 244 | 3 | 0 | 0 | 10 935 | `ef7a797c199f` | oui |
| `ola_rrg` | `ideal_blue_mono_bbb` | 43 | 1 | 1 | `seven_gigs` | 11 | 102 | 201 | 8 | 0 | 0 | 11 430 | `068a227ace35` | oui |
| `ola_rrg` | `ola_rrg` | 44 | 1 | 1 | `seven_gigs` | 13 | 103 | 220 | 8 | 0 | 0 | 11 022 | `e3439e7e2c0c` | oui |
| `ola_rrg` | `ola_rrg_jackie` | 45 | 1 | 1 | `seven_gigs` | 13 | 116 | 207 | 14 | 0 | 0 | 11 007 | `e01163cf112b` | oui |
| `ola_rrg` | `ola_rry` | 46 | 0 | 1 | `seven_gigs` | 14 | 135 | 253 | 16 | 0 | 0 | 11 026 | `123b1a90c13c` | oui |
| `ola_rrg` | `relic_smasher_yyy` | 47 | 0 | 0 | `seven_gigs` | 11 | 89 | 164 | 7 | 1 | 0 | 11 291 | `e9e466b60ca7` | oui |
| `ola_rrg` | `yyr` | 48 | 1 | 1 | `overtime` | 14 | 176 | 325 | 23 | 0 | 0 | 11 137 | `2d5a0e6a1ed4` | oui |
| `ola_rrg` | `yyr_river` | 49 | 0 | 0 | `seven_gigs` | 13 | 122 | 258 | 10 | 1 | 0 | 11 119 | `4b2bd7a6d9a6` | oui |
| `ola_rrg_jackie` | `bbg_meta_2026` | 50 | 0 | 0 | `overtime` | 14 | 177 | 364 | 19 | 0 | 0 | 11 049 | `b3c90cd132f8` | oui |
| `ola_rrg_jackie` | `gig_control_ggy` | 51 | 1 | 0 | `seven_gigs` | 12 | 117 | 262 | 8 | 1 | 0 | 10 872 | `c439082bae52` | oui |
| `ola_rrg_jackie` | `hanako_control_bbg` | 52 | 1 | 1 | `overtime` | 14 | 166 | 328 | 20 | 0 | 0 | 11 167 | `5efe06a7e604` | oui |
| `ola_rrg_jackie` | `ideal_blue_mono_bbb` | 53 | 0 | 1 | `overtime` | 14 | 179 | 350 | 24 | 2 | 0 | 11 676 | `fbdc467a2297` | oui |
| `ola_rrg_jackie` | `ola_rrg` | 54 | 0 | 0 | `overtime` | 15 | 177 | 311 | 31 | 3 | 0 | 11 006 | `00dbab19f025` | oui |
| `ola_rrg_jackie` | `ola_rrg_jackie` | 55 | 0 | 0 | `overtime` | 15 | 177 | 331 | 23 | 2 | 0 | 10 973 | `46d7abb231bb` | oui |
| `ola_rrg_jackie` | `ola_rry` | 56 | 1 | 0 | `overtime` | 14 | 157 | 285 | 25 | 3 | 0 | 10 996 | `f9ecd3762a17` | oui |
| `ola_rrg_jackie` | `relic_smasher_yyy` | 57 | 0 | 1 | `overtime` | 14 | 192 | 312 | 33 | 0 | 0 | 11 282 | `7ab1d281ac14` | oui |
| `ola_rrg_jackie` | `yyr` | 58 | 0 | 0 | `overtime` | 15 | 201 | 389 | 29 | 0 | 0 | 11 096 | `efd444cacba6` | oui |
| `ola_rrg_jackie` | `yyr_river` | 59 | 1 | 0 | `overtime` | 14 | 110 | 236 | 9 | 1 | 0 | 11 091 | `ace74add8633` | oui |
| `ola_rry` | `bbg_meta_2026` | 60 | 1 | 1 | `seven_gigs` | 11 | 113 | 252 | 7 | 0 | 0 | 10 970 | `9670db7c5ded` | oui |
| `ola_rry` | `gig_control_ggy` | 61 | 0 | 0 | `seven_gigs` | 9 | 84 | 196 | 3 | 0 | 0 | 10 875 | `7a0b17c30a64` | oui |
| `ola_rry` | `hanako_control_bbg` | 62 | 1 | 1 | `seven_gigs` | 13 | 139 | 288 | 13 | 0 | 0 | 10 946 | `7764ed5e03ba` | oui |
| `ola_rry` | `ideal_blue_mono_bbb` | 63 | 0 | 0 | `seven_gigs` | 13 | 152 | 287 | 21 | 0 | 0 | 11 438 | `ec645940734e` | oui |
| `ola_rry` | `ola_rrg` | 64 | 0 | 0 | `overtime` | 14 | 180 | 331 | 28 | 0 | 0 | 11 018 | `b2f10ed51e61` | oui |
| `ola_rry` | `ola_rrg_jackie` | 65 | 1 | 1 | `seven_gigs` | 11 | 89 | 185 | 8 | 2 | 0 | 10 983 | `e2b214edbd9b` | oui |
| `ola_rry` | `ola_rry` | 66 | 0 | 1 | `seven_gigs` | 12 | 92 | 191 | 10 | 0 | 0 | 11 007 | `9839d2d790a4` | oui |
| `ola_rry` | `relic_smasher_yyy` | 67 | 0 | 0 | `seven_gigs` | 13 | 128 | 264 | 13 | 0 | 0 | 11 283 | `767bfa6c8ecc` | oui |
| `ola_rry` | `yyr` | 68 | 1 | 1 | `seven_gigs` | 11 | 110 | 230 | 8 | 1 | 0 | 11 111 | `ff564c74c62f` | oui |
| `ola_rry` | `yyr_river` | 69 | 1 | 0 | `seven_gigs` | 14 | 192 | 375 | 20 | 0 | 0 | 11 132 | `298d9978604b` | oui |
| `relic_smasher_yyy` | `bbg_meta_2026` | 70 | 0 | 1 | `overtime` | 14 | 207 | 434 | 20 | 0 | 0 | 11 342 | `011c79eba90d` | oui |
| `relic_smasher_yyy` | `gig_control_ggy` | 71 | 1 | 0 | `seven_gigs` | 10 | 107 | 235 | 7 | 1 | 0 | 11 154 | `2c31adda2bea` | oui |
| `relic_smasher_yyy` | `hanako_control_bbg` | 72 | 0 | 0 | `overtime` | 15 | 202 | 429 | 19 | 0 | 0 | 11 228 | `5f04ef228aa2` | oui |
| `relic_smasher_yyy` | `ideal_blue_mono_bbb` | 73 | 0 | 0 | `seven_gigs` | 11 | 72 | 154 | 4 | 0 | 0 | 11 697 | `1a5fd5b53ac7` | oui |
| `relic_smasher_yyy` | `ola_rrg` | 74 | 1 | 0 | `seven_gigs` | 12 | 118 | 215 | 14 | 2 | 0 | 11 292 | `2c92facad1d2` | oui |
| `relic_smasher_yyy` | `ola_rrg_jackie` | 75 | 1 | 1 | `seven_gigs` | 13 | 121 | 257 | 13 | 0 | 0 | 11 259 | `05d443614960` | oui |
| `relic_smasher_yyy` | `ola_rry` | 76 | 0 | 0 | `overtime` | 15 | 174 | 326 | 25 | 0 | 0 | 11 295 | `b32a6477076e` | oui |
| `relic_smasher_yyy` | `relic_smasher_yyy` | 77 | 0 | 1 | `seven_gigs` | 12 | 117 | 225 | 10 | 0 | 0 | 11 573 | `3e8743898247` | oui |
| `relic_smasher_yyy` | `yyr` | 78 | 0 | 1 | `overtime` | 22 | 185 | 449 | 15 | 0 | 0 | 11 368 | `2d529bd457f1` | oui |
| `relic_smasher_yyy` | `yyr_river` | 79 | 1 | 1 | `seven_gigs` | 13 | 173 | 334 | 19 | 0 | 0 | 11 405 | `66f3666166de` | oui |
| `yyr` | `bbg_meta_2026` | 80 | 1 | 1 | `seven_gigs` | 13 | 183 | 382 | 16 | 1 | 0 | 11 091 | `af3cafa6976d` | oui |
| `yyr` | `gig_control_ggy` | 81 | 1 | 1 | `seven_gigs` | 11 | 92 | 199 | 4 | 0 | 0 | 10 985 | `9fb5b0a8cc36` | oui |
| `yyr` | `hanako_control_bbg` | 82 | 1 | 0 | `seven_gigs` | 10 | 101 | 227 | 5 | 0 | 0 | 11 029 | `31e021ec291f` | oui |
| `yyr` | `ideal_blue_mono_bbb` | 83 | 1 | 0 | `overtime` | 14 | 213 | 426 | 21 | 0 | 0 | 11 538 | `3a7627369374` | oui |
| `yyr` | `ola_rrg` | 84 | 1 | 1 | `seven_gigs` | 9 | 85 | 180 | 3 | 0 | 0 | 11 114 | `0320add3f00d` | oui |
| `yyr` | `ola_rrg_jackie` | 85 | 0 | 1 | `overtime` | 14 | 213 | 401 | 24 | 0 | 0 | 11 120 | `2d422389be04` | oui |
| `yyr` | `ola_rry` | 86 | 1 | 0 | `seven_gigs` | 14 | 138 | 264 | 16 | 1 | 0 | 11 120 | `36aadda4310d` | oui |
| `yyr` | `relic_smasher_yyy` | 87 | 0 | 1 | `seven_gigs` | 10 | 87 | 171 | 4 | 2 | 0 | 11 387 | `67ab0e133ec0` | oui |
| `yyr` | `yyr` | 88 | 1 | 1 | `seven_gigs` | 11 | 136 | 266 | 8 | 1 | 0 | 11 226 | `e71177626ebf` | oui |
| `yyr` | `yyr_river` | 89 | 0 | 1 | `overtime` | 14 | 218 | 420 | 20 | 0 | 0 | 11 228 | `444a3d3096e3` | oui |
| `yyr_river` | `bbg_meta_2026` | 90 | 0 | 0 | `seven_gigs` | 11 | 117 | 261 | 4 | 0 | 0 | 11 073 | `b28c8b07a093` | oui |
| `yyr_river` | `gig_control_ggy` | 91 | 0 | 1 | `seven_gigs` | 12 | 117 | 253 | 9 | 1 | 0 | 10 990 | `2c988fe4583c` | oui |
| `yyr_river` | `hanako_control_bbg` | 92 | 0 | 1 | `overtime` | 14 | 243 | 487 | 33 | 0 | 0 | 11 127 | `81a7036673f1` | oui |
| `yyr_river` | `ideal_blue_mono_bbb` | 93 | 0 | 0 | `overtime` | 15 | 197 | 388 | 21 | 0 | 0 | 11 715 | `856a230e1a7b` | oui |
| `yyr_river` | `ola_rrg` | 94 | 0 | 1 | `seven_gigs` | 14 | 117 | 244 | 10 | 1 | 0 | 11 353 | `ab5aa4e148f9` | oui |
| `yyr_river` | `ola_rrg_jackie` | 95 | 1 | 1 | `seven_gigs` | 13 | 126 | 254 | 13 | 0 | 0 | 11 102 | `ab3cfe9638a0` | oui |
| `yyr_river` | `ola_rry` | 96 | 0 | 1 | `overtime` | 14 | 185 | 365 | 21 | 0 | 0 | 11 114 | `601e1a35593b` | oui |
| `yyr_river` | `relic_smasher_yyy` | 97 | 1 | 1 | `seven_gigs` | 11 | 95 | 189 | 4 | 0 | 0 | 11 388 | `9b164acc586c` | oui |
| `yyr_river` | `yyr` | 98 | 1 | 0 | `seven_gigs` | 10 | 112 | 241 | 5 | 2 | 0 | 11 199 | `eba9b1d488da` | oui |
| `yyr_river` | `yyr_river` | 99 | 0 | 0 | `seven_gigs` | 13 | 136 | 287 | 9 | 0 | 0 | 11 199 | `bacb5b85d7c5` | oui |
