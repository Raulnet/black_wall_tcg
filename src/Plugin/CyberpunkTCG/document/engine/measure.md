# La mise en place mesurée — palier A

Généré par `cyberpunk:game:measure --write` — **ne pas éditer à la main** : `make cyberpunk-game-measure-check` rougit quand il ne correspond plus au moteur. Ce que chaque colonne compte : [`NativeSetupRun`](../../Native/Measure/NativeSetupRun.php#les-mesures) ; les paires et leurs graines : [`MeasuredPairs`](../../Native/Measure/MeasuredPairs.php#la-campagne) ; le rejeu à l'octet : [`NativeSetupMeasure`](../../Native/Measure/NativeSetupMeasure.php#le-rejeu) ; les plans : [`NativeSetupPlan`](../../Native/Measure/NativeSetupPlan.php#deux-sortes).

Listes (9) : `gig_control_ggy`, `hanako_control_bbg`, `ideal_blue_mono_bbb`, `ola_rrg`, `ola_rrg_jackie`, `ola_rry`, `relic_smasher_yyy`, `yyr`, `yyr_river`. Paires ordonnées : 81, une liste contre elle-même comprise ; graine de la paire `(i, j)` : `9·i + j`. Tailles en octets de `json_encode()`.

<a id="baseline"></a>
## `baseline` contre `baseline`

| Mesure | Min | Max | Total |
|---|---:|---:|---:|
| pas imposés | 4 | 5 | 329 |
| lancers des deux d20 | 1 | 2 | 86 |
| demandes servies | 3 | 3 | 243 |
| faits | 3 | 3 | 243 |
| tirages | 6 | 8 | 496 |
| états écrits (snapshots) | 8 | 9 | 653 |
| état d'origine (octets) | 10 667 | 11 748 | 896 354 |
| état d'arrivée (octets) | 10 662 | 11 743 | 895 949 |
| suite des faits (octets) | 273 | 273 | 22 113 |
| tous les états (octets) | 85 387 | 100 833 | 7 230 368 |

**Rejeu à l'octet : 81 sur 81.** Empreinte : `3f87ec418af627ae65acdb728597b24f9884bcc4aa772aa688c8fb0454298dc3`.

<a id="plans"></a>
## Les huit plans écrits

Les réponses écrites d'avance, pour traverser le mulligan et le second joueur que `baseline` n'atteint jamais : premier ou second, puis le mulligan du premier joueur, puis celui du second.

| Mesure | Min | Max | Total |
|---|---:|---:|---:|
| pas imposés | 4 | 7 | 3 280 |
| lancers des deux d20 | 1 | 2 | 688 |
| demandes servies | 3 | 3 | 1 944 |
| faits | 3 | 3 | 1 944 |
| tirages | 6 | 10 | 4 616 |
| états écrits (snapshots) | 8 | 11 | 5 872 |
| état d'origine (octets) | 10 667 | 11 748 | 7 170 832 |
| état d'arrivée (octets) | 10 662 | 11 743 | 7 167 602 |
| suite des faits (octets) | 273 | 287 | 181 440 |
| tous les états (octets) | 85 387 | 123 224 | 65 011 214 |

**Rejeu à l'octet : 648 sur 648.** Empreinte : `1318d63d372f740edb37cbe20f0d0a4060fb8910383ea6d94ccd3c0a1d2c82a2`.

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
| `gig_control_ggy` | `gig_control_ggy` | 0 | 4 | 1 | 3 | 3 | 6 | 8 | 10 667 | 10 662 | 273 | 85 387 | `5f76fead929d` | oui |
| `gig_control_ggy` | `hanako_control_bbg` | 1 | 4 | 1 | 3 | 3 | 6 | 8 | 10 718 | 10 713 | 273 | 85 795 | `0f6661dfaa76` | oui |
| `gig_control_ggy` | `ideal_blue_mono_bbb` | 2 | 4 | 1 | 3 | 3 | 6 | 8 | 11 207 | 11 202 | 273 | 89 707 | `321f7d041b5f` | oui |
| `gig_control_ggy` | `ola_rrg` | 3 | 4 | 1 | 3 | 3 | 6 | 8 | 10 796 | 10 791 | 273 | 86 419 | `ef93ae644787` | oui |
| `gig_control_ggy` | `ola_rrg_jackie` | 4 | 4 | 1 | 3 | 3 | 6 | 8 | 10 776 | 10 771 | 273 | 86 259 | `94c9e0c019bc` | oui |
| `gig_control_ggy` | `ola_rry` | 5 | 4 | 1 | 3 | 3 | 6 | 8 | 10 790 | 10 785 | 273 | 86 371 | `5effff3cfee5` | oui |
| `gig_control_ggy` | `relic_smasher_yyy` | 6 | 4 | 1 | 3 | 3 | 6 | 8 | 11 068 | 11 063 | 273 | 88 595 | `a4ff728db244` | oui |
| `gig_control_ggy` | `yyr` | 7 | 4 | 1 | 3 | 3 | 6 | 8 | 10 888 | 10 883 | 273 | 87 155 | `b513f44761c1` | oui |
| `gig_control_ggy` | `yyr_river` | 8 | 4 | 1 | 3 | 3 | 6 | 8 | 10 885 | 10 880 | 273 | 87 131 | `2707aad6ee34` | oui |
| `hanako_control_bbg` | `gig_control_ggy` | 9 | 4 | 1 | 3 | 3 | 6 | 8 | 10 718 | 10 713 | 273 | 85 795 | `10fd34c21a4d` | oui |
| `hanako_control_bbg` | `hanako_control_bbg` | 10 | 4 | 1 | 3 | 3 | 6 | 8 | 10 770 | 10 765 | 273 | 86 211 | `6ff08428cff0` | oui |
| `hanako_control_bbg` | `ideal_blue_mono_bbb` | 11 | 4 | 1 | 3 | 3 | 6 | 8 | 11 259 | 11 254 | 273 | 90 123 | `d91775067f27` | oui |
| `hanako_control_bbg` | `ola_rrg` | 12 | 4 | 1 | 3 | 3 | 6 | 8 | 10 848 | 10 843 | 273 | 86 835 | `468071d64125` | oui |
| `hanako_control_bbg` | `ola_rrg_jackie` | 13 | 4 | 1 | 3 | 3 | 6 | 8 | 10 828 | 10 823 | 273 | 86 675 | `3b9d0c56bf83` | oui |
| `hanako_control_bbg` | `ola_rry` | 14 | 4 | 1 | 3 | 3 | 6 | 8 | 10 842 | 10 837 | 273 | 86 787 | `c28bd9122e92` | oui |
| `hanako_control_bbg` | `relic_smasher_yyy` | 15 | 4 | 1 | 3 | 3 | 6 | 8 | 11 120 | 11 115 | 273 | 89 011 | `e59f802c93ec` | oui |
| `hanako_control_bbg` | `yyr` | 16 | 4 | 1 | 3 | 3 | 6 | 8 | 10 940 | 10 935 | 273 | 87 571 | `495b5d6f382a` | oui |
| `hanako_control_bbg` | `yyr_river` | 17 | 4 | 1 | 3 | 3 | 6 | 8 | 10 937 | 10 932 | 273 | 87 547 | `e96efb46d040` | oui |
| `ideal_blue_mono_bbb` | `gig_control_ggy` | 18 | 4 | 1 | 3 | 3 | 6 | 8 | 11 208 | 11 203 | 273 | 89 715 | `28aa1a2f6fde` | oui |
| `ideal_blue_mono_bbb` | `hanako_control_bbg` | 19 | 4 | 1 | 3 | 3 | 6 | 8 | 11 259 | 11 254 | 273 | 90 123 | `f38f606187de` | oui |
| `ideal_blue_mono_bbb` | `ideal_blue_mono_bbb` | 20 | 4 | 1 | 3 | 3 | 6 | 8 | 11 748 | 11 743 | 273 | 94 035 | `41660891676d` | oui |
| `ideal_blue_mono_bbb` | `ola_rrg` | 21 | 4 | 1 | 3 | 3 | 6 | 8 | 11 337 | 11 332 | 273 | 90 747 | `8b5cb54b70c0` | oui |
| `ideal_blue_mono_bbb` | `ola_rrg_jackie` | 22 | 4 | 1 | 3 | 3 | 6 | 8 | 11 317 | 11 312 | 273 | 90 587 | `acc7b223f39d` | oui |
| `ideal_blue_mono_bbb` | `ola_rry` | 23 | 4 | 1 | 3 | 3 | 6 | 8 | 11 331 | 11 326 | 273 | 90 699 | `9fd80dbd3eb0` | oui |
| `ideal_blue_mono_bbb` | `relic_smasher_yyy` | 24 | 4 | 1 | 3 | 3 | 6 | 8 | 11 609 | 11 604 | 273 | 92 923 | `ed59ecbd3a83` | oui |
| `ideal_blue_mono_bbb` | `yyr` | 25 | 4 | 1 | 3 | 3 | 6 | 8 | 11 429 | 11 424 | 273 | 91 483 | `cdb13e0ade71` | oui |
| `ideal_blue_mono_bbb` | `yyr_river` | 26 | 4 | 1 | 3 | 3 | 6 | 8 | 11 426 | 11 421 | 273 | 91 459 | `f5d8a225b5f0` | oui |
| `ola_rrg` | `gig_control_ggy` | 27 | 4 | 1 | 3 | 3 | 6 | 8 | 10 797 | 10 792 | 273 | 86 427 | `0562023f3ed3` | oui |
| `ola_rrg` | `hanako_control_bbg` | 28 | 4 | 1 | 3 | 3 | 6 | 8 | 10 848 | 10 843 | 273 | 86 835 | `fa14f02757e1` | oui |
| `ola_rrg` | `ideal_blue_mono_bbb` | 29 | 4 | 1 | 3 | 3 | 6 | 8 | 11 337 | 11 332 | 273 | 90 747 | `6338d1e810d7` | oui |
| `ola_rrg` | `ola_rrg` | 30 | 4 | 1 | 3 | 3 | 6 | 8 | 10 926 | 10 921 | 273 | 87 459 | `107654d1ab80` | oui |
| `ola_rrg` | `ola_rrg_jackie` | 31 | 4 | 1 | 3 | 3 | 6 | 8 | 10 906 | 10 901 | 273 | 87 299 | `214569ffccfb` | oui |
| `ola_rrg` | `ola_rry` | 32 | 4 | 1 | 3 | 3 | 6 | 8 | 10 920 | 10 915 | 273 | 87 411 | `a6ab9e653301` | oui |
| `ola_rrg` | `relic_smasher_yyy` | 33 | 5 | 2 | 3 | 3 | 8 | 9 | 11 198 | 11 193 | 273 | 100 833 | `e560f65d8225` | oui |
| `ola_rrg` | `yyr` | 34 | 4 | 1 | 3 | 3 | 6 | 8 | 11 018 | 11 013 | 273 | 88 195 | `7f17b173b471` | oui |
| `ola_rrg` | `yyr_river` | 35 | 4 | 1 | 3 | 3 | 6 | 8 | 11 015 | 11 010 | 273 | 88 171 | `45117b182c91` | oui |
| `ola_rrg_jackie` | `gig_control_ggy` | 36 | 4 | 1 | 3 | 3 | 6 | 8 | 10 777 | 10 772 | 273 | 86 267 | `b7028c867f6d` | oui |
| `ola_rrg_jackie` | `hanako_control_bbg` | 37 | 4 | 1 | 3 | 3 | 6 | 8 | 10 828 | 10 823 | 273 | 86 675 | `689f8db6d981` | oui |
| `ola_rrg_jackie` | `ideal_blue_mono_bbb` | 38 | 4 | 1 | 3 | 3 | 6 | 8 | 11 317 | 11 312 | 273 | 90 587 | `4b77e04edb43` | oui |
| `ola_rrg_jackie` | `ola_rrg` | 39 | 4 | 1 | 3 | 3 | 6 | 8 | 10 906 | 10 901 | 273 | 87 299 | `4216b36cb2e7` | oui |
| `ola_rrg_jackie` | `ola_rrg_jackie` | 40 | 4 | 1 | 3 | 3 | 6 | 8 | 10 886 | 10 881 | 273 | 87 139 | `3107610a4161` | oui |
| `ola_rrg_jackie` | `ola_rry` | 41 | 4 | 1 | 3 | 3 | 6 | 8 | 10 900 | 10 895 | 273 | 87 251 | `d67287cb540d` | oui |
| `ola_rrg_jackie` | `relic_smasher_yyy` | 42 | 5 | 2 | 3 | 3 | 8 | 9 | 11 178 | 11 173 | 273 | 100 653 | `704249fbfb6e` | oui |
| `ola_rrg_jackie` | `yyr` | 43 | 4 | 1 | 3 | 3 | 6 | 8 | 10 998 | 10 993 | 273 | 88 035 | `851f7300c6f4` | oui |
| `ola_rrg_jackie` | `yyr_river` | 44 | 5 | 2 | 3 | 3 | 8 | 9 | 10 995 | 10 990 | 273 | 99 006 | `687880e6d0a7` | oui |
| `ola_rry` | `gig_control_ggy` | 45 | 4 | 1 | 3 | 3 | 6 | 8 | 10 791 | 10 786 | 273 | 86 379 | `fa41a283cd22` | oui |
| `ola_rry` | `hanako_control_bbg` | 46 | 5 | 2 | 3 | 3 | 8 | 9 | 10 842 | 10 837 | 273 | 97 629 | `36451ee8ae26` | oui |
| `ola_rry` | `ideal_blue_mono_bbb` | 47 | 4 | 1 | 3 | 3 | 6 | 8 | 11 331 | 11 326 | 273 | 90 699 | `8adf6805b56f` | oui |
| `ola_rry` | `ola_rrg` | 48 | 4 | 1 | 3 | 3 | 6 | 8 | 10 920 | 10 915 | 273 | 87 411 | `e43f9470e64c` | oui |
| `ola_rry` | `ola_rrg_jackie` | 49 | 4 | 1 | 3 | 3 | 6 | 8 | 10 900 | 10 895 | 273 | 87 251 | `c11b264aac42` | oui |
| `ola_rry` | `ola_rry` | 50 | 4 | 1 | 3 | 3 | 6 | 8 | 10 914 | 10 909 | 273 | 87 363 | `9d3c5c905ceb` | oui |
| `ola_rry` | `relic_smasher_yyy` | 51 | 5 | 2 | 3 | 3 | 8 | 9 | 11 192 | 11 187 | 273 | 100 779 | `37e55e794cfa` | oui |
| `ola_rry` | `yyr` | 52 | 4 | 1 | 3 | 3 | 6 | 8 | 11 012 | 11 007 | 273 | 88 147 | `4020b1feb5be` | oui |
| `ola_rry` | `yyr_river` | 53 | 4 | 1 | 3 | 3 | 6 | 8 | 11 009 | 11 004 | 273 | 88 123 | `2552748a68ff` | oui |
| `relic_smasher_yyy` | `gig_control_ggy` | 54 | 4 | 1 | 3 | 3 | 6 | 8 | 11 069 | 11 064 | 273 | 88 603 | `e7bee08ddb04` | oui |
| `relic_smasher_yyy` | `hanako_control_bbg` | 55 | 4 | 1 | 3 | 3 | 6 | 8 | 11 120 | 11 115 | 273 | 89 011 | `ac024b9d41f8` | oui |
| `relic_smasher_yyy` | `ideal_blue_mono_bbb` | 56 | 4 | 1 | 3 | 3 | 6 | 8 | 11 609 | 11 604 | 273 | 92 923 | `074541157d25` | oui |
| `relic_smasher_yyy` | `ola_rrg` | 57 | 4 | 1 | 3 | 3 | 6 | 8 | 11 198 | 11 193 | 273 | 89 635 | `6518d768a752` | oui |
| `relic_smasher_yyy` | `ola_rrg_jackie` | 58 | 4 | 1 | 3 | 3 | 6 | 8 | 11 178 | 11 173 | 273 | 89 475 | `f1e05abbccff` | oui |
| `relic_smasher_yyy` | `ola_rry` | 59 | 4 | 1 | 3 | 3 | 6 | 8 | 11 192 | 11 187 | 273 | 89 587 | `532b7b476565` | oui |
| `relic_smasher_yyy` | `relic_smasher_yyy` | 60 | 4 | 1 | 3 | 3 | 6 | 8 | 11 470 | 11 465 | 273 | 91 811 | `7aafba80d2ce` | oui |
| `relic_smasher_yyy` | `yyr` | 61 | 4 | 1 | 3 | 3 | 6 | 8 | 11 290 | 11 285 | 273 | 90 371 | `0c9dd515971a` | oui |
| `relic_smasher_yyy` | `yyr_river` | 62 | 4 | 1 | 3 | 3 | 6 | 8 | 11 287 | 11 282 | 273 | 90 347 | `b19dcf00919c` | oui |
| `yyr` | `gig_control_ggy` | 63 | 4 | 1 | 3 | 3 | 6 | 8 | 10 889 | 10 884 | 273 | 87 163 | `6df205d9c91a` | oui |
| `yyr` | `hanako_control_bbg` | 64 | 4 | 1 | 3 | 3 | 6 | 8 | 10 940 | 10 935 | 273 | 87 571 | `39a86cf450b2` | oui |
| `yyr` | `ideal_blue_mono_bbb` | 65 | 4 | 1 | 3 | 3 | 6 | 8 | 11 429 | 11 424 | 273 | 91 483 | `e53ac7a72638` | oui |
| `yyr` | `ola_rrg` | 66 | 4 | 1 | 3 | 3 | 6 | 8 | 11 018 | 11 013 | 273 | 88 195 | `964b436a69ae` | oui |
| `yyr` | `ola_rrg_jackie` | 67 | 4 | 1 | 3 | 3 | 6 | 8 | 10 998 | 10 993 | 273 | 88 035 | `fd56b3311adb` | oui |
| `yyr` | `ola_rry` | 68 | 4 | 1 | 3 | 3 | 6 | 8 | 11 012 | 11 007 | 273 | 88 147 | `711c9dc9fb8f` | oui |
| `yyr` | `relic_smasher_yyy` | 69 | 4 | 1 | 3 | 3 | 6 | 8 | 11 290 | 11 285 | 273 | 90 371 | `be94419858d6` | oui |
| `yyr` | `yyr` | 70 | 4 | 1 | 3 | 3 | 6 | 8 | 11 110 | 11 105 | 273 | 88 931 | `bcab7541b058` | oui |
| `yyr` | `yyr_river` | 71 | 4 | 1 | 3 | 3 | 6 | 8 | 11 107 | 11 102 | 273 | 88 907 | `8d8408fceead` | oui |
| `yyr_river` | `gig_control_ggy` | 72 | 4 | 1 | 3 | 3 | 6 | 8 | 10 886 | 10 881 | 273 | 87 139 | `3ce32c4f9922` | oui |
| `yyr_river` | `hanako_control_bbg` | 73 | 4 | 1 | 3 | 3 | 6 | 8 | 10 937 | 10 932 | 273 | 87 547 | `0587bb59663f` | oui |
| `yyr_river` | `ideal_blue_mono_bbb` | 74 | 4 | 1 | 3 | 3 | 6 | 8 | 11 426 | 11 421 | 273 | 91 459 | `469e65be2e34` | oui |
| `yyr_river` | `ola_rrg` | 75 | 4 | 1 | 3 | 3 | 6 | 8 | 11 015 | 11 010 | 273 | 88 171 | `7fb7f7b2adb3` | oui |
| `yyr_river` | `ola_rrg_jackie` | 76 | 4 | 1 | 3 | 3 | 6 | 8 | 10 995 | 10 990 | 273 | 88 011 | `231d3528accf` | oui |
| `yyr_river` | `ola_rry` | 77 | 4 | 1 | 3 | 3 | 6 | 8 | 11 009 | 11 004 | 273 | 88 123 | `68aeb8ff8669` | oui |
| `yyr_river` | `relic_smasher_yyy` | 78 | 4 | 1 | 3 | 3 | 6 | 8 | 11 287 | 11 282 | 273 | 90 347 | `e4e79297343b` | oui |
| `yyr_river` | `yyr` | 79 | 4 | 1 | 3 | 3 | 6 | 8 | 11 107 | 11 102 | 273 | 88 907 | `6570636b0cdd` | oui |
| `yyr_river` | `yyr_river` | 80 | 4 | 1 | 3 | 3 | 6 | 8 | 11 104 | 11 099 | 273 | 88 883 | `d48c068913e1` | oui |

<a id="partie-entiere"></a>
# La partie entière mesurée — palier B

Les mêmes paires et les mêmes graines que la mise en place ([`MeasuredPairs`](../../Native/Measure/MeasuredPairs.php#la-campagne)), puis `baseline` contre `baseline` jusqu'à une fin, les effets que le moteur exécute résolus, les autres sautés (ADR 0692). Ce que chaque colonne compte : [`NativeGameRun`](../../Native/Measure/NativeGameRun.php#les-mesures) ; le rejeu à l'octet et la borne de 200 tours : [`NativeGameMeasure`](../../Native/Measure/NativeGameMeasure.php#le-rejeu).

**Parties : 81, toutes finies. Rejeu à l'octet : 81 sur 81.** Empreinte : `7e894b6bed88c2b10aa73add5f18062491ab949779be19c6604f28ba105dc8ed`.

<a id="issues"></a>
## Les issues

| Cause | Règle | Siège 0 | Siège 1 | Égalité | Total |
|---|---|---:|---:|---:|---:|
| `seven_gigs` | 1.10 | 22 | 24 | 0 | 46 |
| `overtime` | 1.11 | 16 | 19 | 0 | 35 |
| `empty_deck` | 1.14 | 0 | 0 | 0 | 0 |
| `concession` | 1.16 | 0 | 0 | 0 | 0 |

Le premier joueur (7.5.2) gagne **40 parties sur 81** ; le siège 0 joue premier dans 51.

<a id="durees"></a>
## Les durées

| Mesure | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| tour de fin | 9 | 13 | 15 | 1 042 |
| faits (réponses acceptées) | 60 | 151 | 251 | 12 102 |
| pas imposés | 117 | 306 | 485 | 24 424 |
| Gigs volés au combat | 3 | 15 | 33 | 1 240 |
| Gigs volés par un effet | 0 | 0 | 0 | 0 |
| dés touchés par un effet | 0 | 7 | 30 | 675 |
| effets sautés | 0 | 0 | 0 | 0 |
| effets exécutés | 4 | 25 | 57 | 2 137 |
| remplacements appliqués | 0 | 0 | 1 | 7 |
| attaques en Lag (Adrenaline, Go Solo) | 0 | 0 | 3 | 14 |
| état final (octets) | 10 747 | 11 092 | 11 820 | 902 916 |
| suite des faits (octets) | 6 290 | 16 039 | 26 810 | 1 287 174 |

<a id="actions"></a>
## Les actions et les pas de l'attaque

| Action ou pas | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| `go_first` | 1 | 1 | 1 | 81 |
| `go_second` | 0 | 0 | 0 | 0 |
| `keep_hand` | 2 | 2 | 2 | 162 |
| `use_mulligan` | 0 | 0 | 0 | 0 |
| `roll_gig` | 8 | 12 | 12 | 914 |
| `sell_for_turn` | 8 | 12 | 15 | 954 |
| `call_legend` | 6 | 6 | 6 | 486 |
| `play_unit` | 4 | 8 | 14 | 684 |
| `play_gear` | 0 | 1 | 10 | 172 |
| `play_program` | 0 | 4 | 11 | 320 |
| `play_legend` | 0 | 1 | 4 | 124 |
| `attack` | 3 | 17 | 40 | 1 431 |
| `pass_turn` | 8 | 12 | 14 | 989 |
| `activate` | 0 | 5 | 18 | 390 |
| `go_solo` | 0 | 0 | 0 | 0 |
| `react_call_legend` | 0 | 0 | 0 | 0 |
| `end_react_step` | 3 | 17 | 40 | 1 431 |
| `block` | 0 | 0 | 0 | 0 |
| `react_play_program` | 0 | 0 | 0 | 0 |
| `react_activate` | 0 | 0 | 0 | 0 |
| `steal_gig` | 3 | 15 | 33 | 1 240 |
| `apply_effect` | 0 | 6 | 14 | 465 |
| `decline_effect` | 0 | 0 | 0 | 0 |
| `choose_targets` | 2 | 18 | 44 | 1 537 |
| `choose_no_target` | 0 | 0 | 0 | 0 |
| `choose_option` | 0 | 1 | 5 | 70 |
| `choose_number` | 0 | 4 | 20 | 410 |
| `resolve_effect` | 0 | 2 | 12 | 242 |
| `apply_replacement` | 0 | 0 | 0 | 0 |
| pas `open_react_step` | 3 | 17 | 40 | 1 431 |
| pas `fight` | 0 | 0 | 4 | 31 |
| pas `open_steal_step` | 3 | 15 | 31 | 1 222 |
| pas `steal` | 3 | 17 | 40 | 1 405 |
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

Les effets résolus jusqu'au bout (E8/2.12, le pas `finish_effect`) : **2137**, contre **0** sautés.

| Carte | Effets exécutés |
|---|---:|
| `6th-street-recruits` | 65 |
| `adam-smasher-ender-of-legends` | 17 |
| `adam-smasher-metal-over-meat` | 1 |
| `afterparty-at-lizzie-s` | 11 |
| `all-is-lost` | 5 |
| `alt-cunningham-soulkiller-architect` | 118 |
| `arasaka-emergency-radioport` | 47 |
| `bonnie-and-clyde` | 13 |
| `bootleg-black-sapphire-show` | 26 |
| `caliber-totentanz-s-top-dog` | 7 |
| `carnage-at-the-colosseum` | 4 |
| `chrome-reverie` | 15 |
| `cyberpsychosis` | 4 |
| `dexter-deshawn-one-last-chance` | 103 |
| `dum-dum-maelstrom-triggerman` | 39 |
| `dying-night-v-s-pistol` | 4 |
| `floor-it` | 9 |
| `hanako-arasaka-daughter-of-the-emperor` | 228 |
| `hanako-arasaka-in-a-gilded-cage` | 10 |
| `heywood-ripperdoc` | 8 |
| `industrial-assembly` | 35 |
| `jackie-welles-mama-s-favorite` | 11 |
| `jackie-welles-pour-one-out-for-me` | 129 |
| `jackie-welles-ride-or-die-choom` | 1 |
| `judy-a-lvarez-nothing-to-doubt` | 2 |
| `kerry-eurodyne-axe-attitude-audience` | 83 |
| `les-e-le-mens` | 2 |
| `live-with-the-aftermath` | 19 |
| `lizzy-wizzy-delicate-weapon` | 30 |
| `maelstrom-zealots` | 1 |
| `maman-brigitte-spirit-of-death` | 31 |
| `maxtac-av` | 49 |
| `maxtac-squadron` | 41 |
| `memory-relapse` | 18 |
| `meredith-stout-stone-cold-corpo` | 30 |
| `minotaur` | 2 |
| `modded-kusanagi` | 1 |
| `mox-inciters` | 15 |
| `muamar-reyes-el-capita-n` | 58 |
| `netwatch-netdriver` | 2 |
| `nocturne-op55-n1` | 21 |
| `offduty-malfini` | 6 |
| `over-the-edge` | 8 |
| `padre-man-of-the-cross` | 58 |
| `peace-offering` | 44 |
| `pepe-najarro-working-doubles` | 118 |
| `pyramid-song` | 18 |
| `reboot-optics` | 5 |
| `rita-wheeler-no-stupid-questions` | 22 |
| `river-ward-detective-on-the-hunt` | 94 |
| `rogue-amendiares-preem-solo` | 23 |
| `rogue-amendiares-queen-of-the-afterlife` | 22 |
| `royce-don-t-call-me-simon` | 2 |
| `safety-override` | 6 |
| `sandayu-oda-hanako-s-guardian` | 14 |
| `sandevistan` | 15 |
| `sketchy-ripper` | 37 |
| `synapse-burnout` | 45 |
| `take-control` | 17 |
| `tetratronic-rippler` | 1 |
| `the-heist` | 7 |
| `three-mouths-one-desire` | 12 |
| `towerfall` | 3 |
| `trust-no-one` | 11 |
| `unlikely-bond` | 4 |
| `v-streetkid` | 54 |
| `viktor-vektor-sit-down-and-relax` | 36 |
| `yorinobu-arasaka-steel-dragon` | 11 |
| `zetatech-faceplate` | 129 |

<a id="parties"></a>
## Partie par partie

| Siège 0 | Siège 1 | Graine | Premier | Vainqueur | Cause | Tour | Faits | Pas | Gigs volés | Fights | Effets sautés | État final (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---|---:|---:|---:|---:|---:|---:|---:|---|---|
| `gig_control_ggy` | `gig_control_ggy` | 0 | 1 | 0 | `seven_gigs` | 14 | 187 | 411 | 19 | 1 | 0 | 10 747 | `4ec0281bd269` | oui |
| `gig_control_ggy` | `hanako_control_bbg` | 1 | 0 | 0 | `seven_gigs` | 11 | 135 | 314 | 8 | 0 | 0 | 10 777 | `b20277b8b6bc` | oui |
| `gig_control_ggy` | `ideal_blue_mono_bbb` | 2 | 1 | 0 | `seven_gigs` | 10 | 103 | 227 | 7 | 1 | 0 | 11 270 | `fa44c7ecd4ad` | oui |
| `gig_control_ggy` | `ola_rrg` | 3 | 0 | 0 | `overtime` | 15 | 176 | 373 | 15 | 1 | 0 | 10 858 | `c9e18ca189a4` | oui |
| `gig_control_ggy` | `ola_rrg_jackie` | 4 | 1 | 0 | `overtime` | 14 | 193 | 403 | 22 | 4 | 0 | 10 848 | `eda208d7c9ad` | oui |
| `gig_control_ggy` | `ola_rry` | 5 | 0 | 1 | `overtime` | 14 | 178 | 358 | 21 | 1 | 0 | 10 857 | `27b24bd2cf9c` | oui |
| `gig_control_ggy` | `relic_smasher_yyy` | 6 | 1 | 0 | `overtime` | 14 | 196 | 404 | 23 | 1 | 0 | 11 141 | `adf4e1c5de6b` | oui |
| `gig_control_ggy` | `yyr` | 7 | 1 | 1 | `seven_gigs` | 11 | 107 | 243 | 7 | 1 | 0 | 10 954 | `d9ae1fb034ad` | oui |
| `gig_control_ggy` | `yyr_river` | 8 | 0 | 1 | `overtime` | 14 | 216 | 426 | 22 | 1 | 0 | 10 959 | `1c0aa9de17cb` | oui |
| `hanako_control_bbg` | `gig_control_ggy` | 9 | 1 | 0 | `seven_gigs` | 12 | 162 | 353 | 13 | 1 | 0 | 10 781 | `ea0b9b609091` | oui |
| `hanako_control_bbg` | `hanako_control_bbg` | 10 | 0 | 0 | `seven_gigs` | 11 | 118 | 286 | 3 | 0 | 0 | 10 819 | `3b2c7acbf318` | oui |
| `hanako_control_bbg` | `ideal_blue_mono_bbb` | 11 | 0 | 0 | `seven_gigs` | 13 | 139 | 328 | 7 | 0 | 0 | 11 319 | `805677de50bb` | oui |
| `hanako_control_bbg` | `ola_rrg` | 12 | 0 | 0 | `seven_gigs` | 13 | 151 | 312 | 15 | 0 | 0 | 10 913 | `6f45c26f11fc` | oui |
| `hanako_control_bbg` | `ola_rrg_jackie` | 13 | 0 | 0 | `seven_gigs` | 13 | 149 | 309 | 14 | 0 | 0 | 10 895 | `3a075f04ade6` | oui |
| `hanako_control_bbg` | `ola_rry` | 14 | 0 | 1 | `overtime` | 14 | 188 | 379 | 25 | 0 | 0 | 10 926 | `75287285d9a3` | oui |
| `hanako_control_bbg` | `relic_smasher_yyy` | 15 | 0 | 0 | `overtime` | 14 | 214 | 399 | 28 | 0 | 0 | 11 197 | `dd50feb35f43` | oui |
| `hanako_control_bbg` | `yyr` | 16 | 0 | 0 | `seven_gigs` | 11 | 122 | 249 | 8 | 0 | 0 | 11 000 | `c5b0d87c2cbb` | oui |
| `hanako_control_bbg` | `yyr_river` | 17 | 0 | 1 | `seven_gigs` | 12 | 130 | 274 | 9 | 0 | 0 | 11 247 | `b27c48e92c23` | oui |
| `ideal_blue_mono_bbb` | `gig_control_ggy` | 18 | 0 | 1 | `overtime` | 14 | 223 | 458 | 28 | 0 | 0 | 11 272 | `343ff23e19b0` | oui |
| `ideal_blue_mono_bbb` | `hanako_control_bbg` | 19 | 1 | 0 | `overtime` | 14 | 231 | 481 | 30 | 0 | 0 | 11 508 | `9a48a963e35a` | oui |
| `ideal_blue_mono_bbb` | `ideal_blue_mono_bbb` | 20 | 0 | 0 | `seven_gigs` | 13 | 166 | 315 | 21 | 0 | 0 | 11 820 | `5cdf18d45591` | oui |
| `ideal_blue_mono_bbb` | `ola_rrg` | 21 | 0 | 1 | `overtime` | 14 | 161 | 304 | 19 | 0 | 0 | 11 411 | `1486444c3c66` | oui |
| `ideal_blue_mono_bbb` | `ola_rrg_jackie` | 22 | 1 | 0 | `seven_gigs` | 10 | 73 | 161 | 5 | 2 | 0 | 11 362 | `064a69b013f2` | oui |
| `ideal_blue_mono_bbb` | `ola_rry` | 23 | 0 | 1 | `seven_gigs` | 14 | 151 | 310 | 17 | 0 | 0 | 11 398 | `ba357a0dc32e` | oui |
| `ideal_blue_mono_bbb` | `relic_smasher_yyy` | 24 | 0 | 1 | `overtime` | 14 | 203 | 407 | 21 | 0 | 0 | 11 684 | `2bb662fde668` | oui |
| `ideal_blue_mono_bbb` | `yyr` | 25 | 0 | 0 | `seven_gigs` | 13 | 148 | 307 | 10 | 0 | 0 | 11 516 | `39bafab2a696` | oui |
| `ideal_blue_mono_bbb` | `yyr_river` | 26 | 0 | 0 | `seven_gigs` | 9 | 77 | 149 | 3 | 0 | 0 | 11 484 | `2ad85a3715b9` | oui |
| `ola_rrg` | `gig_control_ggy` | 27 | 0 | 1 | `overtime` | 14 | 157 | 382 | 14 | 2 | 0 | 10 847 | `fec0c278b08d` | oui |
| `ola_rrg` | `hanako_control_bbg` | 28 | 1 | 1 | `seven_gigs` | 11 | 109 | 244 | 4 | 0 | 0 | 10 896 | `a3e0e351b741` | oui |
| `ola_rrg` | `ideal_blue_mono_bbb` | 29 | 1 | 1 | `seven_gigs` | 13 | 141 | 261 | 19 | 0 | 0 | 11 652 | `c4cc0b551b04` | oui |
| `ola_rrg` | `ola_rrg` | 30 | 1 | 0 | `overtime` | 14 | 132 | 272 | 16 | 0 | 0 | 10 983 | `94929d88c4a4` | oui |
| `ola_rrg` | `ola_rrg_jackie` | 31 | 1 | 0 | `overtime` | 14 | 140 | 265 | 22 | 0 | 0 | 10 972 | `a4615c645b4a` | oui |
| `ola_rrg` | `ola_rry` | 32 | 0 | 1 | `seven_gigs` | 12 | 92 | 180 | 9 | 0 | 0 | 11 219 | `5e70f9e53c3c` | oui |
| `ola_rrg` | `relic_smasher_yyy` | 33 | 1 | 1 | `seven_gigs` | 13 | 106 | 216 | 7 | 0 | 0 | 11 257 | `fccc94d2d86a` | oui |
| `ola_rrg` | `yyr` | 34 | 0 | 0 | `seven_gigs` | 11 | 102 | 183 | 8 | 1 | 0 | 11 083 | `9929a3120773` | oui |
| `ola_rrg` | `yyr_river` | 35 | 0 | 1 | `seven_gigs` | 10 | 74 | 161 | 5 | 0 | 0 | 11 079 | `d08edf1f54c9` | oui |
| `ola_rrg_jackie` | `gig_control_ggy` | 36 | 1 | 0 | `overtime` | 14 | 207 | 396 | 33 | 1 | 0 | 10 848 | `40b9c2734328` | oui |
| `ola_rrg_jackie` | `hanako_control_bbg` | 37 | 1 | 1 | `seven_gigs` | 11 | 108 | 233 | 10 | 2 | 0 | 10 886 | `231fdccd1dad` | oui |
| `ola_rrg_jackie` | `ideal_blue_mono_bbb` | 38 | 1 | 0 | `overtime` | 14 | 162 | 329 | 19 | 1 | 0 | 11 377 | `1627a86a78a5` | oui |
| `ola_rrg_jackie` | `ola_rrg` | 39 | 0 | 0 | `seven_gigs` | 11 | 90 | 179 | 8 | 2 | 0 | 10 957 | `35c63c10d116` | oui |
| `ola_rrg_jackie` | `ola_rrg_jackie` | 40 | 1 | 1 | `overtime` | 15 | 164 | 303 | 21 | 0 | 0 | 10 942 | `f0273b586b3d` | oui |
| `ola_rrg_jackie` | `ola_rry` | 41 | 1 | 1 | `seven_gigs` | 11 | 90 | 178 | 8 | 1 | 0 | 10 954 | `888088eb75c0` | oui |
| `ola_rrg_jackie` | `relic_smasher_yyy` | 42 | 1 | 0 | `overtime` | 14 | 182 | 317 | 33 | 0 | 0 | 11 251 | `235526eb109d` | oui |
| `ola_rrg_jackie` | `yyr` | 43 | 0 | 1 | `overtime` | 14 | 158 | 290 | 25 | 0 | 0 | 11 070 | `50fd9b6f2be8` | oui |
| `ola_rrg_jackie` | `yyr_river` | 44 | 0 | 1 | `overtime` | 14 | 170 | 307 | 21 | 0 | 0 | 11 073 | `73ddb5bbb65c` | oui |
| `ola_rry` | `gig_control_ggy` | 45 | 1 | 1 | `seven_gigs` | 11 | 97 | 230 | 7 | 1 | 0 | 10 847 | `730b20e6c0d2` | oui |
| `ola_rry` | `hanako_control_bbg` | 46 | 0 | 0 | `seven_gigs` | 11 | 95 | 196 | 8 | 0 | 0 | 10 907 | `c93005caefe4` | oui |
| `ola_rry` | `ideal_blue_mono_bbb` | 47 | 1 | 0 | `overtime` | 14 | 210 | 403 | 29 | 0 | 0 | 11 398 | `9eb052056ed4` | oui |
| `ola_rry` | `ola_rrg` | 48 | 0 | 0 | `overtime` | 15 | 165 | 316 | 21 | 0 | 0 | 10 975 | `de253f055202` | oui |
| `ola_rry` | `ola_rrg_jackie` | 49 | 1 | 1 | `seven_gigs` | 11 | 89 | 189 | 7 | 2 | 0 | 10 950 | `31cc15110c70` | oui |
| `ola_rry` | `ola_rry` | 50 | 0 | 1 | `overtime` | 14 | 165 | 312 | 27 | 0 | 0 | 10 970 | `909a9687148d` | oui |
| `ola_rry` | `relic_smasher_yyy` | 51 | 0 | 0 | `seven_gigs` | 13 | 118 | 220 | 15 | 0 | 0 | 11 260 | `55a28387d9db` | oui |
| `ola_rry` | `yyr` | 52 | 0 | 1 | `seven_gigs` | 14 | 152 | 311 | 9 | 0 | 0 | 11 073 | `ecb76d5e7923` | oui |
| `ola_rry` | `yyr_river` | 53 | 0 | 1 | `overtime` | 14 | 179 | 359 | 21 | 0 | 0 | 11 077 | `5f74ebdb4d41` | oui |
| `relic_smasher_yyy` | `gig_control_ggy` | 54 | 0 | 1 | `overtime` | 14 | 251 | 485 | 31 | 0 | 0 | 11 151 | `9d4e6fe120bb` | oui |
| `relic_smasher_yyy` | `hanako_control_bbg` | 55 | 0 | 1 | `seven_gigs` | 12 | 117 | 257 | 10 | 0 | 0 | 11 176 | `38d1e13a79f2` | oui |
| `relic_smasher_yyy` | `ideal_blue_mono_bbb` | 56 | 0 | 1 | `seven_gigs` | 14 | 144 | 306 | 12 | 0 | 0 | 11 656 | `03613909b957` | oui |
| `relic_smasher_yyy` | `ola_rrg` | 57 | 1 | 1 | `seven_gigs` | 13 | 114 | 215 | 11 | 0 | 0 | 11 262 | `ec4448472080` | oui |
| `relic_smasher_yyy` | `ola_rrg_jackie` | 58 | 0 | 0 | `seven_gigs` | 13 | 111 | 211 | 11 | 0 | 0 | 11 244 | `86302c5928bb` | oui |
| `relic_smasher_yyy` | `ola_rry` | 59 | 0 | 0 | `overtime` | 15 | 176 | 346 | 21 | 0 | 0 | 11 263 | `b7843cf8b1de` | oui |
| `relic_smasher_yyy` | `relic_smasher_yyy` | 60 | 0 | 1 | `seven_gigs` | 10 | 90 | 197 | 3 | 0 | 0 | 11 536 | `1954e5d5eff6` | oui |
| `relic_smasher_yyy` | `yyr` | 61 | 0 | 0 | `overtime` | 14 | 214 | 386 | 19 | 0 | 0 | 11 376 | `1706dfbee3be` | oui |
| `relic_smasher_yyy` | `yyr_river` | 62 | 1 | 1 | `overtime` | 15 | 176 | 342 | 21 | 0 | 0 | 11 354 | `b24269d3f223` | oui |
| `yyr` | `gig_control_ggy` | 63 | 0 | 0 | `seven_gigs` | 11 | 120 | 277 | 3 | 1 | 0 | 11 195 | `77d8331072c8` | oui |
| `yyr` | `hanako_control_bbg` | 64 | 0 | 1 | `seven_gigs` | 12 | 164 | 331 | 12 | 0 | 0 | 11 011 | `bf40cff94d2b` | oui |
| `yyr` | `ideal_blue_mono_bbb` | 65 | 0 | 1 | `seven_gigs` | 12 | 153 | 301 | 13 | 2 | 0 | 11 508 | `407c9bf91b79` | oui |
| `yyr` | `ola_rrg` | 66 | 0 | 1 | `seven_gigs` | 14 | 145 | 275 | 17 | 0 | 0 | 11 101 | `12348fe56051` | oui |
| `yyr` | `ola_rrg_jackie` | 67 | 1 | 1 | `seven_gigs` | 13 | 152 | 293 | 16 | 0 | 0 | 11 070 | `e69cc406f84a` | oui |
| `yyr` | `ola_rry` | 68 | 0 | 1 | `seven_gigs` | 12 | 113 | 207 | 9 | 0 | 0 | 11 089 | `4b30ef605b36` | oui |
| `yyr` | `relic_smasher_yyy` | 69 | 0 | 1 | `overtime` | 14 | 210 | 398 | 26 | 0 | 0 | 11 369 | `e8de9c2cb8c9` | oui |
| `yyr` | `yyr` | 70 | 1 | 1 | `overtime` | 15 | 209 | 444 | 21 | 0 | 0 | 11 188 | `08c2662cf5d1` | oui |
| `yyr` | `yyr_river` | 71 | 0 | 0 | `seven_gigs` | 11 | 110 | 226 | 3 | 0 | 0 | 11 191 | `25d173a8b1f6` | oui |
| `yyr_river` | `gig_control_ggy` | 72 | 0 | 0 | `seven_gigs` | 11 | 113 | 245 | 7 | 0 | 0 | 10 945 | `080fc040c64f` | oui |
| `yyr_river` | `hanako_control_bbg` | 73 | 1 | 1 | `overtime` | 14 | 226 | 453 | 27 | 0 | 0 | 11 021 | `d9edcb95a222` | oui |
| `yyr_river` | `ideal_blue_mono_bbb` | 74 | 0 | 1 | `seven_gigs` | 12 | 122 | 275 | 5 | 0 | 0 | 11 495 | `b2a7d2859478` | oui |
| `yyr_river` | `ola_rrg` | 75 | 1 | 1 | `overtime` | 15 | 209 | 410 | 21 | 0 | 0 | 11 092 | `c7aa2007f4d6` | oui |
| `yyr_river` | `ola_rrg_jackie` | 76 | 0 | 0 | `overtime` | 14 | 143 | 271 | 18 | 1 | 0 | 11 055 | `743940b34978` | oui |
| `yyr_river` | `ola_rry` | 77 | 1 | 1 | `seven_gigs` | 9 | 60 | 117 | 3 | 0 | 0 | 11 068 | `8d9bd8198463` | oui |
| `yyr_river` | `relic_smasher_yyy` | 78 | 0 | 0 | `seven_gigs` | 13 | 127 | 240 | 11 | 0 | 0 | 11 367 | `ad5b53acb0ae` | oui |
| `yyr_river` | `yyr` | 79 | 1 | 0 | `overtime` | 14 | 197 | 397 | 20 | 0 | 0 | 11 191 | `1c95643467ac` | oui |
| `yyr_river` | `yyr_river` | 80 | 0 | 1 | `overtime` | 14 | 185 | 347 | 23 | 0 | 0 | 11 176 | `ea0e0ddd9466` | oui |
