# La mise en place mesurée — palier A

Généré par `cyberpunk:game:measure --write` — **ne pas éditer à la main** : `make cyberpunk-game-measure-check` rougit quand il ne correspond plus au moteur. Ce que chaque colonne compte : [`SetupRun`](../../Game/Measure/SetupRun.php#les-mesures) ; les paires et leurs graines : [`SetupCampaign`](../../Game/Measure/SetupCampaign.php#la-campagne) ; le rejeu à l'octet : [`SetupMeasure`](../../Game/Measure/SetupMeasure.php#le-rejeu) ; les plans : [`SetupPlan`](../../Game/Measure/SetupPlan.php#deux-sortes).

Listes (9) : `gig_control`, `hanako_control`, `ideal_blue_mono`, `ola_rrg`, `ola_rrg_jackie`, `ola_rry`, `rare_totem_s_yyr`, `relic_smasher`, `yyr`. Paires ordonnées : 81, une liste contre elle-même comprise ; graine de la paire `(i, j)` : `9·i + j`. Tailles en octets de `json_encode()`.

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
| tous les états (octets) | 85 387 | 99 186 | 7 229 822 |

**Rejeu à l'octet : 81 sur 81.** Empreinte : `69013e5d098a8fb7274cf2099d19c78716b689bd94093d508086b064a926992c`.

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
| tous les états (octets) | 85 387 | 121 211 | 65 006 846 |

**Rejeu à l'octet : 648 sur 648.** Empreinte : `6310709ec559701ff857c2e3d4e307f16fcfb0c8179e5654b142a679c1d1bd23`.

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
| `gig_control` | `gig_control` | 0 | 4 | 1 | 3 | 3 | 6 | 8 | 10 667 | 10 662 | 273 | 85 387 | `5f76fead929d` | oui |
| `gig_control` | `hanako_control` | 1 | 4 | 1 | 3 | 3 | 6 | 8 | 10 718 | 10 713 | 273 | 85 795 | `0f6661dfaa76` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 4 | 1 | 3 | 3 | 6 | 8 | 11 207 | 11 202 | 273 | 89 707 | `321f7d041b5f` | oui |
| `gig_control` | `ola_rrg` | 3 | 4 | 1 | 3 | 3 | 6 | 8 | 10 796 | 10 791 | 273 | 86 419 | `ef93ae644787` | oui |
| `gig_control` | `ola_rrg_jackie` | 4 | 4 | 1 | 3 | 3 | 6 | 8 | 10 776 | 10 771 | 273 | 86 259 | `94c9e0c019bc` | oui |
| `gig_control` | `ola_rry` | 5 | 4 | 1 | 3 | 3 | 6 | 8 | 10 790 | 10 785 | 273 | 86 371 | `5effff3cfee5` | oui |
| `gig_control` | `rare_totem_s_yyr` | 6 | 4 | 1 | 3 | 3 | 6 | 8 | 10 885 | 10 880 | 273 | 87 131 | `5f0b99db864a` | oui |
| `gig_control` | `relic_smasher` | 7 | 4 | 1 | 3 | 3 | 6 | 8 | 11 068 | 11 063 | 273 | 88 595 | `b48a51918b60` | oui |
| `gig_control` | `yyr` | 8 | 4 | 1 | 3 | 3 | 6 | 8 | 10 888 | 10 883 | 273 | 87 155 | `61de0b1d1fe8` | oui |
| `hanako_control` | `gig_control` | 9 | 4 | 1 | 3 | 3 | 6 | 8 | 10 718 | 10 713 | 273 | 85 795 | `10fd34c21a4d` | oui |
| `hanako_control` | `hanako_control` | 10 | 4 | 1 | 3 | 3 | 6 | 8 | 10 770 | 10 765 | 273 | 86 211 | `6ff08428cff0` | oui |
| `hanako_control` | `ideal_blue_mono` | 11 | 4 | 1 | 3 | 3 | 6 | 8 | 11 259 | 11 254 | 273 | 90 123 | `d91775067f27` | oui |
| `hanako_control` | `ola_rrg` | 12 | 4 | 1 | 3 | 3 | 6 | 8 | 10 848 | 10 843 | 273 | 86 835 | `468071d64125` | oui |
| `hanako_control` | `ola_rrg_jackie` | 13 | 4 | 1 | 3 | 3 | 6 | 8 | 10 828 | 10 823 | 273 | 86 675 | `3b9d0c56bf83` | oui |
| `hanako_control` | `ola_rry` | 14 | 4 | 1 | 3 | 3 | 6 | 8 | 10 842 | 10 837 | 273 | 86 787 | `c28bd9122e92` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 15 | 4 | 1 | 3 | 3 | 6 | 8 | 10 937 | 10 932 | 273 | 87 547 | `e0695555318e` | oui |
| `hanako_control` | `relic_smasher` | 16 | 4 | 1 | 3 | 3 | 6 | 8 | 11 120 | 11 115 | 273 | 89 011 | `6fdd2b2c1710` | oui |
| `hanako_control` | `yyr` | 17 | 4 | 1 | 3 | 3 | 6 | 8 | 10 940 | 10 935 | 273 | 87 571 | `6c25c89ff97f` | oui |
| `ideal_blue_mono` | `gig_control` | 18 | 4 | 1 | 3 | 3 | 6 | 8 | 11 208 | 11 203 | 273 | 89 715 | `28aa1a2f6fde` | oui |
| `ideal_blue_mono` | `hanako_control` | 19 | 4 | 1 | 3 | 3 | 6 | 8 | 11 259 | 11 254 | 273 | 90 123 | `f38f606187de` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 20 | 4 | 1 | 3 | 3 | 6 | 8 | 11 748 | 11 743 | 273 | 94 035 | `41660891676d` | oui |
| `ideal_blue_mono` | `ola_rrg` | 21 | 4 | 1 | 3 | 3 | 6 | 8 | 11 337 | 11 332 | 273 | 90 747 | `8b5cb54b70c0` | oui |
| `ideal_blue_mono` | `ola_rrg_jackie` | 22 | 4 | 1 | 3 | 3 | 6 | 8 | 11 317 | 11 312 | 273 | 90 587 | `acc7b223f39d` | oui |
| `ideal_blue_mono` | `ola_rry` | 23 | 4 | 1 | 3 | 3 | 6 | 8 | 11 331 | 11 326 | 273 | 90 699 | `9fd80dbd3eb0` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 24 | 4 | 1 | 3 | 3 | 6 | 8 | 11 426 | 11 421 | 273 | 91 459 | `f95437f3e2bb` | oui |
| `ideal_blue_mono` | `relic_smasher` | 25 | 4 | 1 | 3 | 3 | 6 | 8 | 11 609 | 11 604 | 273 | 92 923 | `199a9e7add79` | oui |
| `ideal_blue_mono` | `yyr` | 26 | 4 | 1 | 3 | 3 | 6 | 8 | 11 429 | 11 424 | 273 | 91 483 | `7e41ff12bf6f` | oui |
| `ola_rrg` | `gig_control` | 27 | 4 | 1 | 3 | 3 | 6 | 8 | 10 797 | 10 792 | 273 | 86 427 | `0562023f3ed3` | oui |
| `ola_rrg` | `hanako_control` | 28 | 4 | 1 | 3 | 3 | 6 | 8 | 10 848 | 10 843 | 273 | 86 835 | `fa14f02757e1` | oui |
| `ola_rrg` | `ideal_blue_mono` | 29 | 4 | 1 | 3 | 3 | 6 | 8 | 11 337 | 11 332 | 273 | 90 747 | `6338d1e810d7` | oui |
| `ola_rrg` | `ola_rrg` | 30 | 4 | 1 | 3 | 3 | 6 | 8 | 10 926 | 10 921 | 273 | 87 459 | `107654d1ab80` | oui |
| `ola_rrg` | `ola_rrg_jackie` | 31 | 4 | 1 | 3 | 3 | 6 | 8 | 10 906 | 10 901 | 273 | 87 299 | `214569ffccfb` | oui |
| `ola_rrg` | `ola_rry` | 32 | 4 | 1 | 3 | 3 | 6 | 8 | 10 920 | 10 915 | 273 | 87 411 | `a6ab9e653301` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 33 | 5 | 2 | 3 | 3 | 8 | 9 | 11 015 | 11 010 | 273 | 99 186 | `30b22d9c6edf` | oui |
| `ola_rrg` | `relic_smasher` | 34 | 4 | 1 | 3 | 3 | 6 | 8 | 11 198 | 11 193 | 273 | 89 635 | `07671b78fd51` | oui |
| `ola_rrg` | `yyr` | 35 | 4 | 1 | 3 | 3 | 6 | 8 | 11 018 | 11 013 | 273 | 88 195 | `7a3a71901f9c` | oui |
| `ola_rrg_jackie` | `gig_control` | 36 | 4 | 1 | 3 | 3 | 6 | 8 | 10 777 | 10 772 | 273 | 86 267 | `b7028c867f6d` | oui |
| `ola_rrg_jackie` | `hanako_control` | 37 | 4 | 1 | 3 | 3 | 6 | 8 | 10 828 | 10 823 | 273 | 86 675 | `689f8db6d981` | oui |
| `ola_rrg_jackie` | `ideal_blue_mono` | 38 | 4 | 1 | 3 | 3 | 6 | 8 | 11 317 | 11 312 | 273 | 90 587 | `4b77e04edb43` | oui |
| `ola_rrg_jackie` | `ola_rrg` | 39 | 4 | 1 | 3 | 3 | 6 | 8 | 10 906 | 10 901 | 273 | 87 299 | `4216b36cb2e7` | oui |
| `ola_rrg_jackie` | `ola_rrg_jackie` | 40 | 4 | 1 | 3 | 3 | 6 | 8 | 10 886 | 10 881 | 273 | 87 139 | `3107610a4161` | oui |
| `ola_rrg_jackie` | `ola_rry` | 41 | 4 | 1 | 3 | 3 | 6 | 8 | 10 900 | 10 895 | 273 | 87 251 | `d67287cb540d` | oui |
| `ola_rrg_jackie` | `rare_totem_s_yyr` | 42 | 5 | 2 | 3 | 3 | 8 | 9 | 10 995 | 10 990 | 273 | 99 006 | `aed3e445a8bd` | oui |
| `ola_rrg_jackie` | `relic_smasher` | 43 | 4 | 1 | 3 | 3 | 6 | 8 | 11 178 | 11 173 | 273 | 89 475 | `0657b476303f` | oui |
| `ola_rrg_jackie` | `yyr` | 44 | 5 | 2 | 3 | 3 | 8 | 9 | 10 998 | 10 993 | 273 | 99 033 | `c9887d5b82eb` | oui |
| `ola_rry` | `gig_control` | 45 | 4 | 1 | 3 | 3 | 6 | 8 | 10 791 | 10 786 | 273 | 86 379 | `fa41a283cd22` | oui |
| `ola_rry` | `hanako_control` | 46 | 5 | 2 | 3 | 3 | 8 | 9 | 10 842 | 10 837 | 273 | 97 629 | `36451ee8ae26` | oui |
| `ola_rry` | `ideal_blue_mono` | 47 | 4 | 1 | 3 | 3 | 6 | 8 | 11 331 | 11 326 | 273 | 90 699 | `8adf6805b56f` | oui |
| `ola_rry` | `ola_rrg` | 48 | 4 | 1 | 3 | 3 | 6 | 8 | 10 920 | 10 915 | 273 | 87 411 | `e43f9470e64c` | oui |
| `ola_rry` | `ola_rrg_jackie` | 49 | 4 | 1 | 3 | 3 | 6 | 8 | 10 900 | 10 895 | 273 | 87 251 | `c11b264aac42` | oui |
| `ola_rry` | `ola_rry` | 50 | 4 | 1 | 3 | 3 | 6 | 8 | 10 914 | 10 909 | 273 | 87 363 | `9d3c5c905ceb` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 51 | 5 | 2 | 3 | 3 | 8 | 9 | 11 009 | 11 004 | 273 | 99 132 | `0a8f327e1c44` | oui |
| `ola_rry` | `relic_smasher` | 52 | 4 | 1 | 3 | 3 | 6 | 8 | 11 192 | 11 187 | 273 | 89 587 | `cbcef0e812a0` | oui |
| `ola_rry` | `yyr` | 53 | 4 | 1 | 3 | 3 | 6 | 8 | 11 012 | 11 007 | 273 | 88 147 | `a92d4ad535c4` | oui |
| `rare_totem_s_yyr` | `gig_control` | 54 | 4 | 1 | 3 | 3 | 6 | 8 | 10 886 | 10 881 | 273 | 87 139 | `f631d0e87322` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 55 | 4 | 1 | 3 | 3 | 6 | 8 | 10 937 | 10 932 | 273 | 87 547 | `218b58da18da` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 56 | 4 | 1 | 3 | 3 | 6 | 8 | 11 426 | 11 421 | 273 | 91 459 | `e5a1d19fc22f` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 57 | 4 | 1 | 3 | 3 | 6 | 8 | 11 015 | 11 010 | 273 | 88 171 | `89e4c5ce7319` | oui |
| `rare_totem_s_yyr` | `ola_rrg_jackie` | 58 | 4 | 1 | 3 | 3 | 6 | 8 | 10 995 | 10 990 | 273 | 88 011 | `d4128939c493` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 59 | 4 | 1 | 3 | 3 | 6 | 8 | 11 009 | 11 004 | 273 | 88 123 | `68b297185ab3` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 60 | 4 | 1 | 3 | 3 | 6 | 8 | 11 104 | 11 099 | 273 | 88 883 | `9534026b6414` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 61 | 4 | 1 | 3 | 3 | 6 | 8 | 11 287 | 11 282 | 273 | 90 347 | `3c1622d2f485` | oui |
| `rare_totem_s_yyr` | `yyr` | 62 | 4 | 1 | 3 | 3 | 6 | 8 | 11 107 | 11 102 | 273 | 88 907 | `69fe8c471872` | oui |
| `relic_smasher` | `gig_control` | 63 | 4 | 1 | 3 | 3 | 6 | 8 | 11 069 | 11 064 | 273 | 88 603 | `9b1a21deac5a` | oui |
| `relic_smasher` | `hanako_control` | 64 | 4 | 1 | 3 | 3 | 6 | 8 | 11 120 | 11 115 | 273 | 89 011 | `7f7359cf01fc` | oui |
| `relic_smasher` | `ideal_blue_mono` | 65 | 4 | 1 | 3 | 3 | 6 | 8 | 11 609 | 11 604 | 273 | 92 923 | `3f544ce030fe` | oui |
| `relic_smasher` | `ola_rrg` | 66 | 4 | 1 | 3 | 3 | 6 | 8 | 11 198 | 11 193 | 273 | 89 635 | `9e83376b2074` | oui |
| `relic_smasher` | `ola_rrg_jackie` | 67 | 4 | 1 | 3 | 3 | 6 | 8 | 11 178 | 11 173 | 273 | 89 475 | `26b3f33fabe1` | oui |
| `relic_smasher` | `ola_rry` | 68 | 4 | 1 | 3 | 3 | 6 | 8 | 11 192 | 11 187 | 273 | 89 587 | `07d081463105` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 69 | 4 | 1 | 3 | 3 | 6 | 8 | 11 287 | 11 282 | 273 | 90 347 | `207eece7fcff` | oui |
| `relic_smasher` | `relic_smasher` | 70 | 4 | 1 | 3 | 3 | 6 | 8 | 11 470 | 11 465 | 273 | 91 811 | `cee1bf9f4233` | oui |
| `relic_smasher` | `yyr` | 71 | 4 | 1 | 3 | 3 | 6 | 8 | 11 290 | 11 285 | 273 | 90 371 | `5c3068815d64` | oui |
| `yyr` | `gig_control` | 72 | 4 | 1 | 3 | 3 | 6 | 8 | 10 889 | 10 884 | 273 | 87 163 | `271906ad92f9` | oui |
| `yyr` | `hanako_control` | 73 | 4 | 1 | 3 | 3 | 6 | 8 | 10 940 | 10 935 | 273 | 87 571 | `04c02b37f3ad` | oui |
| `yyr` | `ideal_blue_mono` | 74 | 4 | 1 | 3 | 3 | 6 | 8 | 11 429 | 11 424 | 273 | 91 483 | `3f110fc016e5` | oui |
| `yyr` | `ola_rrg` | 75 | 4 | 1 | 3 | 3 | 6 | 8 | 11 018 | 11 013 | 273 | 88 195 | `81868dbd4001` | oui |
| `yyr` | `ola_rrg_jackie` | 76 | 4 | 1 | 3 | 3 | 6 | 8 | 10 998 | 10 993 | 273 | 88 035 | `727da2ed17e7` | oui |
| `yyr` | `ola_rry` | 77 | 4 | 1 | 3 | 3 | 6 | 8 | 11 012 | 11 007 | 273 | 88 147 | `7e8ab3552298` | oui |
| `yyr` | `rare_totem_s_yyr` | 78 | 4 | 1 | 3 | 3 | 6 | 8 | 11 107 | 11 102 | 273 | 88 907 | `bce2471a00a6` | oui |
| `yyr` | `relic_smasher` | 79 | 4 | 1 | 3 | 3 | 6 | 8 | 11 290 | 11 285 | 273 | 90 371 | `f5f387ecc4c7` | oui |
| `yyr` | `yyr` | 80 | 4 | 1 | 3 | 3 | 6 | 8 | 11 110 | 11 105 | 273 | 88 931 | `1ad571062dc6` | oui |

<a id="partie-entiere"></a>
# La partie entière mesurée — palier B

Les mêmes paires et les mêmes graines que la mise en place ([`SetupCampaign`](../../Game/Measure/SetupCampaign.php#les-parties)), puis `baseline` contre `baseline` jusqu'à une fin, les effets que le moteur exécute résolus, les autres sautés (ADR 0692). Ce que chaque colonne compte : [`GameRun`](../../Game/Measure/GameRun.php#les-mesures) ; le rejeu à l'octet et la borne de 200 tours : [`GameMeasure`](../../Game/Measure/GameMeasure.php#le-rejeu).

**Parties : 81, toutes finies. Rejeu à l'octet : 81 sur 81.** Empreinte : `42adb683fcc934683e78cea1ee80f510fdcb505df73e2fec591691e8977d9887`.

<a id="issues"></a>
## Les issues

| Cause | Règle | Siège 0 | Siège 1 | Égalité | Total |
|---|---|---:|---:|---:|---:|
| `seven_gigs` | 1.10 | 28 | 22 | 0 | 50 |
| `overtime` | 1.11 | 19 | 12 | 0 | 31 |
| `empty_deck` | 1.14 | 0 | 0 | 0 | 0 |
| `concession` | 1.16 | 0 | 0 | 0 | 0 |

Le premier joueur (7.5.2) gagne **47 parties sur 81** ; le siège 0 joue premier dans 51.

<a id="durees"></a>
## Les durées

| Mesure | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| tour de fin | 9 | 13 | 15 | 1 048 |
| faits (réponses acceptées) | 73 | 150 | 231 | 11 961 |
| pas imposés | 161 | 309 | 481 | 24 273 |
| Gigs volés au combat | 3 | 14 | 34 | 1 229 |
| Gigs volés par un effet | 0 | 0 | 1 | 1 |
| dés touchés par un effet | 0 | 6 | 30 | 666 |
| effets sautés | 0 | 0 | 0 | 0 |
| effets exécutés | 7 | 26 | 57 | 2 122 |
| remplacements appliqués | 0 | 0 | 1 | 6 |
| attaques en Lag (Adrenaline, Go Solo) | 0 | 0 | 3 | 19 |
| état final (octets) | 10 747 | 11 082 | 11 912 | 903 670 |
| suite des faits (octets) | 7 621 | 15 938 | 24 586 | 1 272 019 |

<a id="actions"></a>
## Les actions et les pas de l'attaque

| Action ou pas | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| `go_first` | 1 | 1 | 1 | 81 |
| `go_second` | 0 | 0 | 0 | 0 |
| `keep_hand` | 2 | 2 | 2 | 162 |
| `use_mulligan` | 0 | 0 | 0 | 0 |
| `roll_gig` | 8 | 12 | 12 | 922 |
| `sell_for_turn` | 8 | 12 | 15 | 955 |
| `call_legend` | 6 | 6 | 6 | 486 |
| `play_unit` | 4 | 9 | 13 | 676 |
| `play_gear` | 0 | 2 | 7 | 173 |
| `play_program` | 0 | 4 | 11 | 328 |
| `play_legend` | 0 | 1 | 4 | 120 |
| `attack` | 3 | 17 | 36 | 1 382 |
| `pass_turn` | 8 | 12 | 14 | 990 |
| `activate` | 0 | 5 | 18 | 390 |
| `go_solo` | 0 | 0 | 0 | 0 |
| `react_call_legend` | 0 | 0 | 0 | 0 |
| `end_react_step` | 3 | 17 | 36 | 1 382 |
| `block` | 0 | 0 | 0 | 0 |
| `react_play_program` | 0 | 0 | 0 | 0 |
| `react_activate` | 0 | 0 | 0 | 0 |
| `steal_gig` | 3 | 14 | 34 | 1 229 |
| `apply_effect` | 0 | 6 | 14 | 467 |
| `decline_effect` | 0 | 0 | 0 | 0 |
| `choose_targets` | 3 | 18 | 44 | 1 535 |
| `choose_no_target` | 0 | 0 | 0 | 0 |
| `choose_option` | 0 | 1 | 5 | 68 |
| `choose_number` | 0 | 4 | 20 | 398 |
| `resolve_effect` | 0 | 2 | 9 | 217 |
| `apply_replacement` | 0 | 0 | 0 | 0 |
| pas `open_react_step` | 3 | 17 | 36 | 1 382 |
| pas `fight` | 0 | 0 | 4 | 35 |
| pas `open_steal_step` | 3 | 14 | 31 | 1 207 |
| pas `steal` | 3 | 17 | 36 | 1 352 |
| pas `begin_overtime` | 0 | 0 | 1 | 31 |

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

Les effets résolus jusqu'au bout (E8/2.12, le pas `finish_effect`) : **2122**, contre **0** sautés.

| Carte | Effets exécutés |
|---|---:|
| `6th-street-recruits` | 51 |
| `adam-smasher-ender-of-legends` | 15 |
| `afterparty-at-lizzie-s` | 8 |
| `all-is-lost` | 5 |
| `alt-cunningham-soulkiller-architect` | 115 |
| `arasaka-emergency-radioport` | 54 |
| `bonnie-and-clyde` | 13 |
| `bootleg-black-sapphire-show` | 14 |
| `caliber-totentanz-s-top-dog` | 4 |
| `carnage-at-the-colosseum` | 5 |
| `chrome-reverie` | 16 |
| `cyberpsychosis` | 20 |
| `dexter-deshawn-one-last-chance` | 93 |
| `dum-dum-maelstrom-triggerman` | 39 |
| `dying-night-v-s-pistol` | 4 |
| `floor-it` | 11 |
| `gorilla-arms` | 1 |
| `hanako-arasaka-daughter-of-the-emperor` | 225 |
| `hanako-arasaka-in-a-gilded-cage` | 8 |
| `heywood-ripperdoc` | 3 |
| `industrial-assembly` | 35 |
| `jackie-welles-mama-s-favorite` | 10 |
| `jackie-welles-pour-one-out-for-me` | 127 |
| `jackie-welles-ride-or-die-choom` | 7 |
| `judy-a-lvarez-nothing-to-doubt` | 2 |
| `kerry-eurodyne-axe-attitude-audience` | 81 |
| `les-e-le-mens` | 3 |
| `live-with-the-aftermath` | 24 |
| `lizzy-wizzy-delicate-weapon` | 29 |
| `maelstrom-zealots` | 2 |
| `maman-brigitte-spirit-of-death` | 29 |
| `maxtac-av` | 46 |
| `maxtac-squadron` | 37 |
| `memory-relapse` | 17 |
| `meredith-stout-stone-cold-corpo` | 26 |
| `minotaur` | 2 |
| `modded-kusanagi` | 1 |
| `mox-inciters` | 15 |
| `muamar-reyes-el-capita-n` | 52 |
| `netwatch-netdriver` | 2 |
| `nocturne-op55-n1` | 21 |
| `offduty-malfini` | 5 |
| `over-the-edge` | 9 |
| `padre-man-of-the-cross` | 60 |
| `peace-offering` | 42 |
| `pepe-najarro-working-doubles` | 119 |
| `pyramid-song` | 17 |
| `reboot-optics` | 5 |
| `rita-wheeler-no-stupid-questions` | 23 |
| `river-ward-detective-on-the-hunt` | 103 |
| `rogue-amendiares-preem-solo` | 17 |
| `rogue-amendiares-queen-of-the-afterlife` | 22 |
| `royce-don-t-call-me-simon` | 9 |
| `safety-override` | 1 |
| `sandayu-oda-hanako-s-guardian` | 16 |
| `sandevistan` | 15 |
| `sketchy-ripper` | 40 |
| `synapse-burnout` | 46 |
| `take-control` | 16 |
| `the-heist` | 14 |
| `three-mouths-one-desire` | 12 |
| `towerfall` | 2 |
| `trust-no-one` | 11 |
| `unlikely-bond` | 4 |
| `v-streetkid` | 54 |
| `viktor-vektor-sit-down-and-relax` | 36 |
| `yorinobu-arasaka-steel-dragon` | 14 |
| `zetatech-faceplate` | 138 |

<a id="parties"></a>
## Partie par partie

| Siège 0 | Siège 1 | Graine | Premier | Vainqueur | Cause | Tour | Faits | Pas | Gigs volés | Fights | Effets sautés | État final (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---|---:|---:|---:|---:|---:|---:|---:|---|---|
| `gig_control` | `gig_control` | 0 | 1 | 0 | `seven_gigs` | 14 | 187 | 411 | 19 | 1 | 0 | 10 747 | `4ec0281bd269` | oui |
| `gig_control` | `hanako_control` | 1 | 0 | 0 | `seven_gigs` | 11 | 135 | 314 | 8 | 0 | 0 | 10 777 | `b20277b8b6bc` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 1 | 0 | `seven_gigs` | 10 | 103 | 227 | 7 | 1 | 0 | 11 270 | `fa44c7ecd4ad` | oui |
| `gig_control` | `ola_rrg` | 3 | 0 | 0 | `overtime` | 15 | 176 | 373 | 15 | 1 | 0 | 10 858 | `c9e18ca189a4` | oui |
| `gig_control` | `ola_rrg_jackie` | 4 | 1 | 0 | `overtime` | 14 | 193 | 403 | 22 | 4 | 0 | 10 848 | `8e3f2a30cb00` | oui |
| `gig_control` | `ola_rry` | 5 | 0 | 1 | `overtime` | 14 | 178 | 358 | 21 | 1 | 0 | 10 857 | `27b24bd2cf9c` | oui |
| `gig_control` | `rare_totem_s_yyr` | 6 | 1 | 0 | `seven_gigs` | 14 | 149 | 324 | 13 | 2 | 0 | 10 959 | `f6563aceafc7` | oui |
| `gig_control` | `relic_smasher` | 7 | 1 | 1 | `seven_gigs` | 13 | 150 | 314 | 13 | 0 | 0 | 11 147 | `c7c39144a71b` | oui |
| `gig_control` | `yyr` | 8 | 0 | 1 | `seven_gigs` | 14 | 212 | 410 | 21 | 2 | 0 | 10 973 | `c1e79a75234c` | oui |
| `hanako_control` | `gig_control` | 9 | 1 | 0 | `seven_gigs` | 12 | 162 | 353 | 13 | 1 | 0 | 10 781 | `ea0b9b609091` | oui |
| `hanako_control` | `hanako_control` | 10 | 0 | 0 | `seven_gigs` | 11 | 118 | 286 | 3 | 0 | 0 | 10 819 | `3b2c7acbf318` | oui |
| `hanako_control` | `ideal_blue_mono` | 11 | 0 | 0 | `seven_gigs` | 13 | 139 | 328 | 7 | 0 | 0 | 11 319 | `805677de50bb` | oui |
| `hanako_control` | `ola_rrg` | 12 | 0 | 0 | `seven_gigs` | 13 | 151 | 312 | 15 | 0 | 0 | 10 913 | `6f45c26f11fc` | oui |
| `hanako_control` | `ola_rrg_jackie` | 13 | 0 | 0 | `seven_gigs` | 13 | 149 | 309 | 14 | 0 | 0 | 10 895 | `3a075f04ade6` | oui |
| `hanako_control` | `ola_rry` | 14 | 0 | 1 | `overtime` | 14 | 188 | 379 | 25 | 0 | 0 | 10 926 | `75287285d9a3` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 15 | 0 | 0 | `seven_gigs` | 13 | 136 | 276 | 13 | 0 | 0 | 11 011 | `1dd709fa9389` | oui |
| `hanako_control` | `relic_smasher` | 16 | 0 | 0 | `seven_gigs` | 9 | 79 | 187 | 3 | 0 | 0 | 11 410 | `9df000160067` | oui |
| `hanako_control` | `yyr` | 17 | 0 | 1 | `overtime` | 14 | 212 | 419 | 24 | 0 | 0 | 11 020 | `0a8828fddc73` | oui |
| `ideal_blue_mono` | `gig_control` | 18 | 0 | 1 | `overtime` | 14 | 223 | 458 | 28 | 0 | 0 | 11 272 | `343ff23e19b0` | oui |
| `ideal_blue_mono` | `hanako_control` | 19 | 1 | 0 | `overtime` | 14 | 231 | 481 | 30 | 0 | 0 | 11 508 | `9a48a963e35a` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 20 | 0 | 0 | `seven_gigs` | 13 | 166 | 315 | 21 | 0 | 0 | 11 820 | `5cdf18d45591` | oui |
| `ideal_blue_mono` | `ola_rrg` | 21 | 0 | 1 | `overtime` | 14 | 161 | 304 | 19 | 0 | 0 | 11 411 | `1486444c3c66` | oui |
| `ideal_blue_mono` | `ola_rrg_jackie` | 22 | 1 | 0 | `seven_gigs` | 10 | 73 | 161 | 5 | 2 | 0 | 11 362 | `3a349ee90fe4` | oui |
| `ideal_blue_mono` | `ola_rry` | 23 | 0 | 1 | `seven_gigs` | 14 | 151 | 310 | 17 | 0 | 0 | 11 398 | `ba357a0dc32e` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 24 | 0 | 1 | `overtime` | 14 | 228 | 470 | 22 | 0 | 0 | 11 497 | `9b1b57fd5b7d` | oui |
| `ideal_blue_mono` | `relic_smasher` | 25 | 0 | 0 | `overtime` | 15 | 175 | 348 | 19 | 0 | 0 | 11 912 | `9bbdc239601c` | oui |
| `ideal_blue_mono` | `yyr` | 26 | 0 | 0 | `seven_gigs` | 11 | 103 | 179 | 7 | 2 | 0 | 11 491 | `8fdf09bdd5d9` | oui |
| `ola_rrg` | `gig_control` | 27 | 0 | 1 | `overtime` | 14 | 157 | 382 | 14 | 2 | 0 | 10 847 | `fec0c278b08d` | oui |
| `ola_rrg` | `hanako_control` | 28 | 1 | 1 | `seven_gigs` | 11 | 109 | 244 | 4 | 0 | 0 | 10 896 | `a3e0e351b741` | oui |
| `ola_rrg` | `ideal_blue_mono` | 29 | 1 | 1 | `seven_gigs` | 13 | 141 | 261 | 19 | 0 | 0 | 11 652 | `c4cc0b551b04` | oui |
| `ola_rrg` | `ola_rrg` | 30 | 1 | 0 | `overtime` | 14 | 131 | 272 | 15 | 0 | 0 | 10 983 | `ccedf41c577c` | oui |
| `ola_rrg` | `ola_rrg_jackie` | 31 | 1 | 1 | `seven_gigs` | 13 | 107 | 213 | 13 | 0 | 0 | 10 972 | `86c191772e94` | oui |
| `ola_rrg` | `ola_rry` | 32 | 0 | 1 | `seven_gigs` | 12 | 92 | 180 | 9 | 0 | 0 | 11 219 | `5e70f9e53c3c` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 33 | 1 | 1 | `seven_gigs` | 11 | 80 | 180 | 4 | 0 | 0 | 11 067 | `53a1cfffa5ee` | oui |
| `ola_rrg` | `relic_smasher` | 34 | 0 | 0 | `overtime` | 15 | 175 | 350 | 26 | 1 | 0 | 11 235 | `f8cdb22c6b6b` | oui |
| `ola_rrg` | `yyr` | 35 | 0 | 1 | `seven_gigs` | 14 | 132 | 269 | 11 | 0 | 0 | 11 101 | `ee82fc8c0e8b` | oui |
| `ola_rrg_jackie` | `gig_control` | 36 | 1 | 0 | `overtime` | 14 | 207 | 396 | 33 | 1 | 0 | 10 848 | `40b9c2734328` | oui |
| `ola_rrg_jackie` | `hanako_control` | 37 | 1 | 1 | `seven_gigs` | 11 | 108 | 233 | 10 | 2 | 0 | 10 886 | `06c1dbabcd8e` | oui |
| `ola_rrg_jackie` | `ideal_blue_mono` | 38 | 1 | 0 | `overtime` | 14 | 162 | 329 | 19 | 1 | 0 | 11 257 | `b4d6fbe1eac5` | oui |
| `ola_rrg_jackie` | `ola_rrg` | 39 | 0 | 0 | `seven_gigs` | 11 | 90 | 179 | 8 | 2 | 0 | 10 957 | `7b9c4ab18d99` | oui |
| `ola_rrg_jackie` | `ola_rrg_jackie` | 40 | 1 | 1 | `overtime` | 15 | 164 | 303 | 21 | 0 | 0 | 10 942 | `f0273b586b3d` | oui |
| `ola_rrg_jackie` | `ola_rry` | 41 | 1 | 1 | `seven_gigs` | 11 | 90 | 178 | 8 | 1 | 0 | 10 954 | `888088eb75c0` | oui |
| `ola_rrg_jackie` | `rare_totem_s_yyr` | 42 | 1 | 0 | `seven_gigs` | 14 | 190 | 364 | 22 | 0 | 0 | 11 082 | `c7087ecdf88b` | oui |
| `ola_rrg_jackie` | `relic_smasher` | 43 | 0 | 0 | `seven_gigs` | 13 | 89 | 203 | 3 | 0 | 0 | 11 223 | `3c6b3c523c5a` | oui |
| `ola_rrg_jackie` | `yyr` | 44 | 0 | 0 | `overtime` | 15 | 199 | 387 | 21 | 0 | 0 | 11 076 | `fc91dc219122` | oui |
| `ola_rry` | `gig_control` | 45 | 1 | 1 | `seven_gigs` | 11 | 97 | 230 | 7 | 1 | 0 | 10 847 | `730b20e6c0d2` | oui |
| `ola_rry` | `hanako_control` | 46 | 0 | 0 | `seven_gigs` | 11 | 95 | 196 | 8 | 0 | 0 | 10 907 | `c93005caefe4` | oui |
| `ola_rry` | `ideal_blue_mono` | 47 | 1 | 0 | `overtime` | 14 | 210 | 403 | 29 | 0 | 0 | 11 398 | `9eb052056ed4` | oui |
| `ola_rry` | `ola_rrg` | 48 | 0 | 0 | `overtime` | 15 | 165 | 316 | 21 | 0 | 0 | 10 975 | `de253f055202` | oui |
| `ola_rry` | `ola_rrg_jackie` | 49 | 1 | 1 | `seven_gigs` | 11 | 89 | 189 | 7 | 2 | 0 | 10 950 | `b1ef81cb9f43` | oui |
| `ola_rry` | `ola_rry` | 50 | 0 | 1 | `overtime` | 14 | 165 | 312 | 27 | 0 | 0 | 10 970 | `909a9687148d` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 51 | 0 | 0 | `seven_gigs` | 13 | 110 | 231 | 11 | 0 | 0 | 11 072 | `28531a2f71a3` | oui |
| `ola_rry` | `relic_smasher` | 52 | 0 | 0 | `overtime` | 15 | 167 | 358 | 13 | 0 | 0 | 11 244 | `e6c77db69dd3` | oui |
| `ola_rry` | `yyr` | 53 | 0 | 0 | `overtime` | 15 | 194 | 380 | 23 | 0 | 0 | 11 073 | `fa482e67a0b1` | oui |
| `rare_totem_s_yyr` | `gig_control` | 54 | 0 | 0 | `seven_gigs` | 13 | 185 | 398 | 17 | 1 | 0 | 10 972 | `854e43f8eb2f` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 55 | 0 | 1 | `seven_gigs` | 12 | 136 | 308 | 8 | 0 | 0 | 11 015 | `801b5222356c` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 56 | 0 | 1 | `overtime` | 14 | 201 | 384 | 21 | 0 | 0 | 11 912 | `12fb7cef06db` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 57 | 1 | 0 | `overtime` | 14 | 195 | 362 | 23 | 1 | 0 | 11 087 | `45b751791b47` | oui |
| `rare_totem_s_yyr` | `ola_rrg_jackie` | 58 | 0 | 0 | `seven_gigs` | 11 | 95 | 196 | 6 | 0 | 0 | 11 065 | `fb4521aa5704` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 59 | 0 | 0 | `seven_gigs` | 13 | 132 | 256 | 13 | 0 | 0 | 11 092 | `1914c4d58be2` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 60 | 0 | 0 | `seven_gigs` | 13 | 121 | 254 | 6 | 0 | 0 | 11 182 | `fe5096920c87` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 61 | 0 | 0 | `overtime` | 14 | 188 | 361 | 19 | 0 | 0 | 11 370 | `998b76bfc3a8` | oui |
| `rare_totem_s_yyr` | `yyr` | 62 | 1 | 1 | `seven_gigs` | 13 | 152 | 318 | 12 | 0 | 0 | 11 190 | `89f3a308b5f7` | oui |
| `relic_smasher` | `gig_control` | 63 | 0 | 0 | `seven_gigs` | 11 | 97 | 229 | 4 | 0 | 0 | 11 367 | `390ecf27e3f9` | oui |
| `relic_smasher` | `hanako_control` | 64 | 0 | 1 | `seven_gigs` | 12 | 134 | 272 | 10 | 0 | 0 | 11 425 | `53a2c94ad605` | oui |
| `relic_smasher` | `ideal_blue_mono` | 65 | 0 | 1 | `seven_gigs` | 12 | 132 | 240 | 18 | 0 | 0 | 11 683 | `2dea169f13df` | oui |
| `relic_smasher` | `ola_rrg` | 66 | 0 | 1 | `overtime` | 14 | 166 | 294 | 29 | 0 | 0 | 11 261 | `8f574f638a77` | oui |
| `relic_smasher` | `ola_rrg_jackie` | 67 | 1 | 1 | `seven_gigs` | 13 | 137 | 248 | 18 | 1 | 0 | 11 237 | `9ca6abb9fd21` | oui |
| `relic_smasher` | `ola_rry` | 68 | 0 | 1 | `overtime` | 14 | 198 | 338 | 34 | 0 | 0 | 11 273 | `284ea7f3a4ba` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 69 | 0 | 0 | `seven_gigs` | 13 | 136 | 285 | 14 | 0 | 0 | 11 360 | `ea95a701ce25` | oui |
| `relic_smasher` | `relic_smasher` | 70 | 1 | 0 | `overtime` | 14 | 186 | 339 | 25 | 0 | 0 | 11 542 | `c326faf0bf3d` | oui |
| `relic_smasher` | `yyr` | 71 | 0 | 0 | `seven_gigs` | 11 | 80 | 168 | 5 | 0 | 0 | 11 367 | `9430695fcd4f` | oui |
| `yyr` | `gig_control` | 72 | 0 | 0 | `seven_gigs` | 11 | 120 | 261 | 7 | 0 | 0 | 10 953 | `1292bd25d7a2` | oui |
| `yyr` | `hanako_control` | 73 | 1 | 1 | `seven_gigs` | 13 | 163 | 339 | 17 | 0 | 0 | 11 038 | `1afaf98726e9` | oui |
| `yyr` | `ideal_blue_mono` | 74 | 0 | 1 | `seven_gigs` | 12 | 117 | 251 | 8 | 0 | 0 | 11 499 | `78c7af83805a` | oui |
| `yyr` | `ola_rrg` | 75 | 1 | 1 | `seven_gigs` | 13 | 110 | 220 | 7 | 0 | 0 | 11 064 | `0cec620a7db7` | oui |
| `yyr` | `ola_rrg_jackie` | 76 | 0 | 0 | `overtime` | 14 | 169 | 335 | 18 | 1 | 0 | 11 066 | `eaa3f978925f` | oui |
| `yyr` | `ola_rry` | 77 | 1 | 1 | `seven_gigs` | 11 | 87 | 164 | 7 | 1 | 0 | 11 081 | `b99cc8d1bc48` | oui |
| `yyr` | `rare_totem_s_yyr` | 78 | 0 | 0 | `overtime` | 14 | 151 | 274 | 16 | 0 | 0 | 11 168 | `cdce88079dcf` | oui |
| `yyr` | `relic_smasher` | 79 | 1 | 0 | `overtime` | 14 | 192 | 361 | 27 | 0 | 0 | 11 371 | `12e898a94c77` | oui |
| `yyr` | `yyr` | 80 | 0 | 0 | `seven_gigs` | 11 | 138 | 271 | 10 | 0 | 0 | 11 196 | `9c761b0cc45e` | oui |
