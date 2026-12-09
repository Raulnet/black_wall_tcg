# La mise en place mesurée — palier A

Généré par `cyberpunk:game:measure --write` — **ne pas éditer à la main** : `make cyberpunk-game-measure-check` rougit quand il ne correspond plus au moteur. Ce que chaque colonne compte : [`SetupRun`](../../Game/Measure/SetupRun.php#les-mesures) ; les paires et leurs graines : [`SetupCampaign`](../../Game/Measure/SetupCampaign.php#la-campagne) ; le rejeu à l'octet : [`SetupMeasure`](../../Game/Measure/SetupMeasure.php#le-rejeu) ; les plans : [`SetupPlan`](../../Game/Measure/SetupPlan.php#deux-sortes).

Listes (8) : `gig_control`, `hanako_control`, `ideal_blue_mono`, `ola_rrg`, `ola_rry`, `rare_totem_s_yyr`, `relic_smasher`, `yyr`. Paires ordonnées : 64, une liste contre elle-même comprise ; graine de la paire `(i, j)` : `8·i + j`. Tailles en octets de `json_encode()`.

<a id="baseline"></a>
## `baseline` contre `baseline`

| Mesure | Min | Max | Total |
|---|---:|---:|---:|
| pas imposés | 4 | 5 | 261 |
| lancers des deux d20 | 1 | 2 | 69 |
| demandes servies | 3 | 3 | 192 |
| faits | 3 | 3 | 192 |
| tirages | 6 | 8 | 394 |
| états écrits (snapshots) | 8 | 9 | 517 |
| état d'origine (octets) | 10 505 | 11 586 | 699 302 |
| état d'arrivée (octets) | 10 500 | 11 581 | 698 982 |
| suite des faits (octets) | 273 | 273 | 17 472 |
| tous les états (octets) | 84 091 | 101 427 | 5 652 632 |

**Rejeu à l'octet : 64 sur 64.** Empreinte : `a98a615ea906bbb65767de5194f5c479508c69445e0fe64eaba4250969a02a52`.

<a id="plans"></a>
## Les huit plans écrits

Les réponses écrites d'avance, pour traverser le mulligan et le second joueur que `baseline` n'atteint jamais : premier ou second, puis le mulligan du premier joueur, puis celui du second.

| Mesure | Min | Max | Total |
|---|---:|---:|---:|
| pas imposés | 4 | 7 | 2 600 |
| lancers des deux d20 | 1 | 2 | 552 |
| demandes servies | 3 | 3 | 1 536 |
| faits | 3 | 3 | 1 536 |
| tirages | 6 | 10 | 3 664 |
| états écrits (snapshots) | 8 | 11 | 4 648 |
| état d'origine (octets) | 10 505 | 11 586 | 5 594 416 |
| état d'arrivée (octets) | 10 500 | 11 581 | 5 591 866 |
| suite des faits (octets) | 273 | 287 | 143 360 |
| tous les états (octets) | 84 091 | 123 950 | 50 813 454 |

**Rejeu à l'octet : 512 sur 512.** Empreinte : `95deffc592d99d41af22bfd8e79e2e0300b68f690f539b427b5e8229fd164ba2`.

| Plan | Mises en place | Pas | Tirages | Faits | Rejeu à l'octet |
|---|---:|---|---|---:|---:|
| `go_first/keep/keep` | 64 | 4 → 5 | 6 → 8 | 192 | 64 |
| `go_first/keep/mulligan` | 64 | 5 → 6 | 7 → 9 | 192 | 64 |
| `go_first/mulligan/keep` | 64 | 5 → 6 | 7 → 9 | 192 | 64 |
| `go_first/mulligan/mulligan` | 64 | 6 → 7 | 8 → 10 | 192 | 64 |
| `go_second/keep/keep` | 64 | 4 → 5 | 6 → 8 | 192 | 64 |
| `go_second/keep/mulligan` | 64 | 5 → 6 | 7 → 9 | 192 | 64 |
| `go_second/mulligan/keep` | 64 | 5 → 6 | 7 → 9 | 192 | 64 |
| `go_second/mulligan/mulligan` | 64 | 6 → 7 | 8 → 10 | 192 | 64 |

<a id="paires"></a>
## Paire par paire, `baseline`

| Siège 0 | Siège 1 | Graine | Pas | Lancers | Demandes | Faits | Tirages | États | Origine | Arrivée | Faits (o) | États (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---|---|
| `gig_control` | `gig_control` | 0 | 4 | 1 | 3 | 3 | 6 | 8 | 10 505 | 10 500 | 273 | 84 091 | `3fa055aeb43a` | oui |
| `gig_control` | `hanako_control` | 1 | 4 | 1 | 3 | 3 | 6 | 8 | 10 556 | 10 551 | 273 | 84 499 | `f9f940fc0653` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 4 | 1 | 3 | 3 | 6 | 8 | 11 045 | 11 040 | 273 | 88 411 | `9f1210626da7` | oui |
| `gig_control` | `ola_rrg` | 3 | 4 | 1 | 3 | 3 | 6 | 8 | 10 634 | 10 629 | 273 | 85 123 | `264ad913f3db` | oui |
| `gig_control` | `ola_rry` | 4 | 4 | 1 | 3 | 3 | 6 | 8 | 10 628 | 10 623 | 273 | 85 075 | `21cb965ebc7b` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 4 | 1 | 3 | 3 | 6 | 8 | 10 723 | 10 718 | 273 | 85 835 | `6ba07ad39213` | oui |
| `gig_control` | `relic_smasher` | 6 | 4 | 1 | 3 | 3 | 6 | 8 | 10 906 | 10 901 | 273 | 87 299 | `335bcb634339` | oui |
| `gig_control` | `yyr` | 7 | 4 | 1 | 3 | 3 | 6 | 8 | 10 726 | 10 721 | 273 | 85 859 | `ec880c2d839a` | oui |
| `hanako_control` | `gig_control` | 8 | 4 | 1 | 3 | 3 | 6 | 8 | 10 556 | 10 551 | 273 | 84 499 | `91bbc43b5d9f` | oui |
| `hanako_control` | `hanako_control` | 9 | 4 | 1 | 3 | 3 | 6 | 8 | 10 607 | 10 602 | 273 | 84 907 | `160132e29fd1` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 4 | 1 | 3 | 3 | 6 | 8 | 11 097 | 11 092 | 273 | 88 827 | `709c76e9631d` | oui |
| `hanako_control` | `ola_rrg` | 11 | 4 | 1 | 3 | 3 | 6 | 8 | 10 686 | 10 681 | 273 | 85 539 | `2680c4149763` | oui |
| `hanako_control` | `ola_rry` | 12 | 4 | 1 | 3 | 3 | 6 | 8 | 10 680 | 10 675 | 273 | 85 491 | `bad687f59a4d` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 4 | 1 | 3 | 3 | 6 | 8 | 10 775 | 10 770 | 273 | 86 251 | `858f221dd575` | oui |
| `hanako_control` | `relic_smasher` | 14 | 4 | 1 | 3 | 3 | 6 | 8 | 10 958 | 10 953 | 273 | 87 715 | `681c2ed44329` | oui |
| `hanako_control` | `yyr` | 15 | 4 | 1 | 3 | 3 | 6 | 8 | 10 778 | 10 773 | 273 | 86 275 | `da74a22d8eb9` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 4 | 1 | 3 | 3 | 6 | 8 | 11 046 | 11 041 | 273 | 88 419 | `f20ef44b77fd` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 4 | 1 | 3 | 3 | 6 | 8 | 11 097 | 11 092 | 273 | 88 827 | `9f82e1063f80` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 4 | 1 | 3 | 3 | 6 | 8 | 11 586 | 11 581 | 273 | 92 739 | `af7b610a80fe` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 4 | 1 | 3 | 3 | 6 | 8 | 11 175 | 11 170 | 273 | 89 451 | `c1df3130017f` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 4 | 1 | 3 | 3 | 6 | 8 | 11 169 | 11 164 | 273 | 89 403 | `7534dc86d414` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 4 | 1 | 3 | 3 | 6 | 8 | 11 264 | 11 259 | 273 | 90 163 | `7628982b9fc4` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 4 | 1 | 3 | 3 | 6 | 8 | 11 447 | 11 442 | 273 | 91 627 | `e351bcdd8343` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 4 | 1 | 3 | 3 | 6 | 8 | 11 267 | 11 262 | 273 | 90 187 | `7fef807272be` | oui |
| `ola_rrg` | `gig_control` | 24 | 4 | 1 | 3 | 3 | 6 | 8 | 10 635 | 10 630 | 273 | 85 131 | `905954fc4e2c` | oui |
| `ola_rrg` | `hanako_control` | 25 | 4 | 1 | 3 | 3 | 6 | 8 | 10 686 | 10 681 | 273 | 85 539 | `a65631b19a1b` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 4 | 1 | 3 | 3 | 6 | 8 | 11 175 | 11 170 | 273 | 89 451 | `df8ba2e238a1` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 4 | 1 | 3 | 3 | 6 | 8 | 10 764 | 10 759 | 273 | 86 163 | `80f80f8dd036` | oui |
| `ola_rrg` | `ola_rry` | 28 | 4 | 1 | 3 | 3 | 6 | 8 | 10 758 | 10 753 | 273 | 86 115 | `f6eea42523b9` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 4 | 1 | 3 | 3 | 6 | 8 | 10 853 | 10 848 | 273 | 86 875 | `b76a45cd4a19` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 4 | 1 | 3 | 3 | 6 | 8 | 11 036 | 11 031 | 273 | 88 339 | `76c8009c29a5` | oui |
| `ola_rrg` | `yyr` | 31 | 4 | 1 | 3 | 3 | 6 | 8 | 10 856 | 10 851 | 273 | 86 899 | `81080d678812` | oui |
| `ola_rry` | `gig_control` | 32 | 4 | 1 | 3 | 3 | 6 | 8 | 10 629 | 10 624 | 273 | 85 083 | `b71e38ca9f79` | oui |
| `ola_rry` | `hanako_control` | 33 | 5 | 2 | 3 | 3 | 8 | 9 | 10 680 | 10 675 | 273 | 96 171 | `fe0c0609c135` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 4 | 1 | 3 | 3 | 6 | 8 | 11 169 | 11 164 | 273 | 89 403 | `fc417754b8f8` | oui |
| `ola_rry` | `ola_rrg` | 35 | 4 | 1 | 3 | 3 | 6 | 8 | 10 758 | 10 753 | 273 | 86 115 | `842035e87be0` | oui |
| `ola_rry` | `ola_rry` | 36 | 4 | 1 | 3 | 3 | 6 | 8 | 10 752 | 10 747 | 273 | 86 067 | `9e3e107a372e` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 4 | 1 | 3 | 3 | 6 | 8 | 10 847 | 10 842 | 273 | 86 827 | `b04f97ca3a41` | oui |
| `ola_rry` | `relic_smasher` | 38 | 4 | 1 | 3 | 3 | 6 | 8 | 11 030 | 11 025 | 273 | 88 291 | `467c8de96435` | oui |
| `ola_rry` | `yyr` | 39 | 4 | 1 | 3 | 3 | 6 | 8 | 10 850 | 10 845 | 273 | 86 851 | `91db1d949bcf` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 4 | 1 | 3 | 3 | 6 | 8 | 10 724 | 10 719 | 273 | 85 843 | `480f8e7521e6` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 4 | 1 | 3 | 3 | 6 | 8 | 10 775 | 10 770 | 273 | 86 251 | `4ef8b51e1fb4` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 5 | 2 | 3 | 3 | 8 | 9 | 11 264 | 11 259 | 273 | 101 427 | `48954d4299aa` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 4 | 1 | 3 | 3 | 6 | 8 | 10 853 | 10 848 | 273 | 86 875 | `849760718582` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 5 | 2 | 3 | 3 | 8 | 9 | 10 847 | 10 842 | 273 | 97 674 | `b5ddb783622a` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 4 | 1 | 3 | 3 | 6 | 8 | 10 942 | 10 937 | 273 | 87 587 | `884d43116e3d` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 5 | 2 | 3 | 3 | 8 | 9 | 11 125 | 11 120 | 273 | 100 176 | `0e45bd8d5831` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 4 | 1 | 3 | 3 | 6 | 8 | 10 945 | 10 940 | 273 | 87 611 | `10cb5068c3b8` | oui |
| `relic_smasher` | `gig_control` | 48 | 4 | 1 | 3 | 3 | 6 | 8 | 10 907 | 10 902 | 273 | 87 307 | `47be990daf3b` | oui |
| `relic_smasher` | `hanako_control` | 49 | 4 | 1 | 3 | 3 | 6 | 8 | 10 958 | 10 953 | 273 | 87 715 | `fbe7ba7c9eee` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 4 | 1 | 3 | 3 | 6 | 8 | 11 447 | 11 442 | 273 | 91 627 | `ff311f5f13e3` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 5 | 2 | 3 | 3 | 8 | 9 | 11 036 | 11 031 | 273 | 99 375 | `c1e74896e434` | oui |
| `relic_smasher` | `ola_rry` | 52 | 4 | 1 | 3 | 3 | 6 | 8 | 11 030 | 11 025 | 273 | 88 291 | `216e17b91d78` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 4 | 1 | 3 | 3 | 6 | 8 | 11 125 | 11 120 | 273 | 89 051 | `cdf204e796bf` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 4 | 1 | 3 | 3 | 6 | 8 | 11 308 | 11 303 | 273 | 90 515 | `e3c67239e44e` | oui |
| `relic_smasher` | `yyr` | 55 | 4 | 1 | 3 | 3 | 6 | 8 | 11 128 | 11 123 | 273 | 89 075 | `e4af6793db4e` | oui |
| `yyr` | `gig_control` | 56 | 4 | 1 | 3 | 3 | 6 | 8 | 10 727 | 10 722 | 273 | 85 867 | `59fd9f96ec35` | oui |
| `yyr` | `hanako_control` | 57 | 4 | 1 | 3 | 3 | 6 | 8 | 10 778 | 10 773 | 273 | 86 275 | `536cb2012984` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 4 | 1 | 3 | 3 | 6 | 8 | 11 267 | 11 262 | 273 | 90 187 | `7fe11e57e18e` | oui |
| `yyr` | `ola_rrg` | 59 | 4 | 1 | 3 | 3 | 6 | 8 | 10 856 | 10 851 | 273 | 86 899 | `295d7052f2c4` | oui |
| `yyr` | `ola_rry` | 60 | 4 | 1 | 3 | 3 | 6 | 8 | 10 850 | 10 845 | 273 | 86 851 | `c87eaf80603b` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 4 | 1 | 3 | 3 | 6 | 8 | 10 945 | 10 940 | 273 | 87 611 | `270c50b8d196` | oui |
| `yyr` | `relic_smasher` | 62 | 4 | 1 | 3 | 3 | 6 | 8 | 11 128 | 11 123 | 273 | 89 075 | `308bfe89a578` | oui |
| `yyr` | `yyr` | 63 | 4 | 1 | 3 | 3 | 6 | 8 | 10 948 | 10 943 | 273 | 87 635 | `b15b3be6db50` | oui |
