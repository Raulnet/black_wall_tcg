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
| état d'origine (octets) | 10 636 | 11 717 | 707 686 |
| état d'arrivée (octets) | 10 631 | 11 712 | 707 366 |
| suite des faits (octets) | 273 | 273 | 17 472 |
| tous les états (octets) | 85 139 | 102 606 | 5 720 359 |

**Rejeu à l'octet : 64 sur 64.** Empreinte : `83307f07ac66df1bdc8b9679ddb36bec98f4ae2102f6283efb4a1a184182d8df`.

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
| état d'origine (octets) | 10 636 | 11 717 | 5 661 488 |
| état d'arrivée (octets) | 10 631 | 11 712 | 5 658 938 |
| suite des faits (octets) | 273 | 287 | 143 360 |
| tous les états (octets) | 85 139 | 125 391 | 51 422 342 |

**Rejeu à l'octet : 512 sur 512.** Empreinte : `44d89ec784bd716a48ef61327b36b56cb76f749fad9f3e440023d8dc0055054b`.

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
| `gig_control` | `gig_control` | 0 | 4 | 1 | 3 | 3 | 6 | 8 | 10 636 | 10 631 | 273 | 85 139 | `98ffff475e75` | oui |
| `gig_control` | `hanako_control` | 1 | 4 | 1 | 3 | 3 | 6 | 8 | 10 687 | 10 682 | 273 | 85 547 | `a0f762be4c8d` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 4 | 1 | 3 | 3 | 6 | 8 | 11 176 | 11 171 | 273 | 89 459 | `1f50b9610fb1` | oui |
| `gig_control` | `ola_rrg` | 3 | 4 | 1 | 3 | 3 | 6 | 8 | 10 765 | 10 760 | 273 | 86 171 | `67c60a55c5fe` | oui |
| `gig_control` | `ola_rry` | 4 | 4 | 1 | 3 | 3 | 6 | 8 | 10 759 | 10 754 | 273 | 86 123 | `30e0056fec30` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 4 | 1 | 3 | 3 | 6 | 8 | 10 854 | 10 849 | 273 | 86 883 | `4781edb9a1b8` | oui |
| `gig_control` | `relic_smasher` | 6 | 4 | 1 | 3 | 3 | 6 | 8 | 11 037 | 11 032 | 273 | 88 347 | `11bd4399a3c8` | oui |
| `gig_control` | `yyr` | 7 | 4 | 1 | 3 | 3 | 6 | 8 | 10 857 | 10 852 | 273 | 86 907 | `a2c62ea48847` | oui |
| `hanako_control` | `gig_control` | 8 | 4 | 1 | 3 | 3 | 6 | 8 | 10 687 | 10 682 | 273 | 85 547 | `f86ee15c01f5` | oui |
| `hanako_control` | `hanako_control` | 9 | 4 | 1 | 3 | 3 | 6 | 8 | 10 738 | 10 733 | 273 | 85 955 | `71e200bb979a` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 4 | 1 | 3 | 3 | 6 | 8 | 11 228 | 11 223 | 273 | 89 875 | `b9d45a08a8a9` | oui |
| `hanako_control` | `ola_rrg` | 11 | 4 | 1 | 3 | 3 | 6 | 8 | 10 817 | 10 812 | 273 | 86 587 | `c1c91f8622a7` | oui |
| `hanako_control` | `ola_rry` | 12 | 4 | 1 | 3 | 3 | 6 | 8 | 10 811 | 10 806 | 273 | 86 539 | `d793ef4f300f` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 4 | 1 | 3 | 3 | 6 | 8 | 10 906 | 10 901 | 273 | 87 299 | `ec20d0d453db` | oui |
| `hanako_control` | `relic_smasher` | 14 | 4 | 1 | 3 | 3 | 6 | 8 | 11 089 | 11 084 | 273 | 88 763 | `924314b14456` | oui |
| `hanako_control` | `yyr` | 15 | 4 | 1 | 3 | 3 | 6 | 8 | 10 909 | 10 904 | 273 | 87 323 | `bcb8510ef060` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 4 | 1 | 3 | 3 | 6 | 8 | 11 177 | 11 172 | 273 | 89 467 | `aeb45f59df8c` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 4 | 1 | 3 | 3 | 6 | 8 | 11 228 | 11 223 | 273 | 89 875 | `ea9fdbed4fe5` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 4 | 1 | 3 | 3 | 6 | 8 | 11 717 | 11 712 | 273 | 93 787 | `6f721589ef6c` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 4 | 1 | 3 | 3 | 6 | 8 | 11 306 | 11 301 | 273 | 90 499 | `bf4dba8ad47e` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 4 | 1 | 3 | 3 | 6 | 8 | 11 300 | 11 295 | 273 | 90 451 | `4f608d61de38` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 4 | 1 | 3 | 3 | 6 | 8 | 11 395 | 11 390 | 273 | 91 211 | `228570cdb544` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 4 | 1 | 3 | 3 | 6 | 8 | 11 578 | 11 573 | 273 | 92 675 | `a559e7bd67dc` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 4 | 1 | 3 | 3 | 6 | 8 | 11 398 | 11 393 | 273 | 91 235 | `4a1397afee01` | oui |
| `ola_rrg` | `gig_control` | 24 | 4 | 1 | 3 | 3 | 6 | 8 | 10 766 | 10 761 | 273 | 86 179 | `698462006ee9` | oui |
| `ola_rrg` | `hanako_control` | 25 | 4 | 1 | 3 | 3 | 6 | 8 | 10 817 | 10 812 | 273 | 86 587 | `d09029fd873d` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 4 | 1 | 3 | 3 | 6 | 8 | 11 306 | 11 301 | 273 | 90 499 | `0818e1b47fd1` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 4 | 1 | 3 | 3 | 6 | 8 | 10 895 | 10 890 | 273 | 87 211 | `e8a53eced36d` | oui |
| `ola_rrg` | `ola_rry` | 28 | 4 | 1 | 3 | 3 | 6 | 8 | 10 889 | 10 884 | 273 | 87 163 | `ce6e00199a38` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 4 | 1 | 3 | 3 | 6 | 8 | 10 984 | 10 979 | 273 | 87 923 | `0f527585c210` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 4 | 1 | 3 | 3 | 6 | 8 | 11 167 | 11 162 | 273 | 89 387 | `97188e026d4b` | oui |
| `ola_rrg` | `yyr` | 31 | 4 | 1 | 3 | 3 | 6 | 8 | 10 987 | 10 982 | 273 | 87 947 | `e18e4b225b68` | oui |
| `ola_rry` | `gig_control` | 32 | 4 | 1 | 3 | 3 | 6 | 8 | 10 760 | 10 755 | 273 | 86 131 | `44cad85defee` | oui |
| `ola_rry` | `hanako_control` | 33 | 5 | 2 | 3 | 3 | 8 | 9 | 10 811 | 10 806 | 273 | 97 350 | `83806359fd4f` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 4 | 1 | 3 | 3 | 6 | 8 | 11 300 | 11 295 | 273 | 90 451 | `1389cf106f64` | oui |
| `ola_rry` | `ola_rrg` | 35 | 4 | 1 | 3 | 3 | 6 | 8 | 10 889 | 10 884 | 273 | 87 163 | `20422a992861` | oui |
| `ola_rry` | `ola_rry` | 36 | 4 | 1 | 3 | 3 | 6 | 8 | 10 883 | 10 878 | 273 | 87 115 | `b3a17bde1ccc` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 4 | 1 | 3 | 3 | 6 | 8 | 10 978 | 10 973 | 273 | 87 875 | `8c5595ee642f` | oui |
| `ola_rry` | `relic_smasher` | 38 | 4 | 1 | 3 | 3 | 6 | 8 | 11 161 | 11 156 | 273 | 89 339 | `5b16053b990c` | oui |
| `ola_rry` | `yyr` | 39 | 4 | 1 | 3 | 3 | 6 | 8 | 10 981 | 10 976 | 273 | 87 899 | `a671d04578ad` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 4 | 1 | 3 | 3 | 6 | 8 | 10 855 | 10 850 | 273 | 86 891 | `fb5a6321db02` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 4 | 1 | 3 | 3 | 6 | 8 | 10 906 | 10 901 | 273 | 87 299 | `211d554c378f` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 5 | 2 | 3 | 3 | 8 | 9 | 11 395 | 11 390 | 273 | 102 606 | `cf99bc8fdc7d` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 4 | 1 | 3 | 3 | 6 | 8 | 10 984 | 10 979 | 273 | 87 923 | `9870b7e9b7b8` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 5 | 2 | 3 | 3 | 8 | 9 | 10 978 | 10 973 | 273 | 98 853 | `d97a6e044a64` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 4 | 1 | 3 | 3 | 6 | 8 | 11 073 | 11 068 | 273 | 88 635 | `26e795d7fb85` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 5 | 2 | 3 | 3 | 8 | 9 | 11 256 | 11 251 | 273 | 101 355 | `7705ac018317` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 4 | 1 | 3 | 3 | 6 | 8 | 11 076 | 11 071 | 273 | 88 659 | `03e0c28e640a` | oui |
| `relic_smasher` | `gig_control` | 48 | 4 | 1 | 3 | 3 | 6 | 8 | 11 038 | 11 033 | 273 | 88 355 | `9836e4b4b22a` | oui |
| `relic_smasher` | `hanako_control` | 49 | 4 | 1 | 3 | 3 | 6 | 8 | 11 089 | 11 084 | 273 | 88 763 | `2441bbf49099` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 4 | 1 | 3 | 3 | 6 | 8 | 11 578 | 11 573 | 273 | 92 675 | `1e52019b5308` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 5 | 2 | 3 | 3 | 8 | 9 | 11 167 | 11 162 | 273 | 100 554 | `3c8898e3f6a6` | oui |
| `relic_smasher` | `ola_rry` | 52 | 4 | 1 | 3 | 3 | 6 | 8 | 11 161 | 11 156 | 273 | 89 339 | `dffd435ea7f9` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 4 | 1 | 3 | 3 | 6 | 8 | 11 256 | 11 251 | 273 | 90 099 | `bb7637975327` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 4 | 1 | 3 | 3 | 6 | 8 | 11 439 | 11 434 | 273 | 91 563 | `78df0087727b` | oui |
| `relic_smasher` | `yyr` | 55 | 4 | 1 | 3 | 3 | 6 | 8 | 11 259 | 11 254 | 273 | 90 123 | `2f76eebe00e4` | oui |
| `yyr` | `gig_control` | 56 | 4 | 1 | 3 | 3 | 6 | 8 | 10 858 | 10 853 | 273 | 86 915 | `65f444a403a0` | oui |
| `yyr` | `hanako_control` | 57 | 4 | 1 | 3 | 3 | 6 | 8 | 10 909 | 10 904 | 273 | 87 323 | `6480e2715d7d` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 4 | 1 | 3 | 3 | 6 | 8 | 11 398 | 11 393 | 273 | 91 235 | `f468b1f7465f` | oui |
| `yyr` | `ola_rrg` | 59 | 4 | 1 | 3 | 3 | 6 | 8 | 10 987 | 10 982 | 273 | 87 947 | `4e2625cf6115` | oui |
| `yyr` | `ola_rry` | 60 | 4 | 1 | 3 | 3 | 6 | 8 | 10 981 | 10 976 | 273 | 87 899 | `1868f90c472b` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 4 | 1 | 3 | 3 | 6 | 8 | 11 076 | 11 071 | 273 | 88 659 | `de45a3c5d431` | oui |
| `yyr` | `relic_smasher` | 62 | 4 | 1 | 3 | 3 | 6 | 8 | 11 259 | 11 254 | 273 | 90 123 | `e6adb6879ebe` | oui |
| `yyr` | `yyr` | 63 | 4 | 1 | 3 | 3 | 6 | 8 | 11 079 | 11 074 | 273 | 88 683 | `26e9c6cdd3d6` | oui |

<a id="partie-entiere"></a>
# La partie entière mesurée — palier B

Les mêmes paires et les mêmes graines que la mise en place ([`SetupCampaign`](../../Game/Measure/SetupCampaign.php#les-parties)), puis `baseline` contre `baseline` jusqu'à une fin, les effets que le moteur exécute résolus, les autres sautés (ADR 0692). Ce que chaque colonne compte : [`GameRun`](../../Game/Measure/GameRun.php#les-mesures) ; le rejeu à l'octet et la borne de 200 tours : [`GameMeasure`](../../Game/Measure/GameMeasure.php#le-rejeu).

**Parties : 64, toutes finies. Rejeu à l'octet : 64 sur 64.** Empreinte : `00cf48ca88ef02cb5544b34988a9a151ccc0a1c69f0bbebce63208662295f9fe`.

<a id="issues"></a>
## Les issues

| Cause | Règle | Siège 0 | Siège 1 | Égalité | Total |
|---|---|---:|---:|---:|---:|
| `seven_gigs` | 1.10 | 19 | 17 | 0 | 36 |
| `overtime` | 1.11 | 12 | 16 | 0 | 28 |
| `empty_deck` | 1.14 | 0 | 0 | 0 | 0 |
| `concession` | 1.16 | 0 | 0 | 0 | 0 |

Le premier joueur (7.5.2) gagne **29 parties sur 64** ; le siège 0 joue premier dans 40.

<a id="durees"></a>
## Les durées

| Mesure | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| tour de fin | 9 | 14 | 15 | 810 |
| faits (réponses acceptées) | 47 | 114,5 | 170 | 7 106 |
| pas imposés | 86 | 175 | 242 | 10 822 |
| Gigs volés | 3 | 17 | 36 | 1 066 |
| effets sautés | 4 | 10 | 21 | 685 |
| effets exécutés | 0 | 0 | 0 | 0 |
| état final (octets) | 10 714 | 11 080 | 11 781 | 711 974 |
| suite des faits (octets) | 4 828 | 11 853,5 | 17 561 | 735 159 |

<a id="actions"></a>
## Les actions et les pas de l'attaque

| Action ou pas | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| `go_first` | 1 | 1 | 1 | 64 |
| `go_second` | 0 | 0 | 0 | 0 |
| `keep_hand` | 2 | 2 | 2 | 128 |
| `use_mulligan` | 0 | 0 | 0 | 0 |
| `roll_gig` | 8 | 12 | 12 | 709 |
| `sell_for_turn` | 7 | 10,5 | 14 | 683 |
| `call_legend` | 6 | 6 | 6 | 384 |
| `play_unit` | 2 | 7,5 | 13 | 489 |
| `play_gear` | 0 | 1 | 4 | 57 |
| `play_program` | 0 | 2,5 | 9 | 182 |
| `play_legend` | 0 | 1 | 2 | 66 |
| `attack` | 3 | 19 | 37 | 1 253 |
| `pass_turn` | 8 | 13 | 14 | 772 |
| `activate` | 0 | 0 | 0 | 0 |
| `react_call_legend` | 0 | 0 | 0 | 0 |
| `end_react_step` | 3 | 19 | 37 | 1 253 |
| `steal_gig` | 3 | 17 | 36 | 1 066 |
| `apply_effect` | 0 | 0 | 0 | 0 |
| `decline_effect` | 0 | 0 | 0 | 0 |
| `choose_targets` | 0 | 0 | 0 | 0 |
| `choose_no_target` | 0 | 0 | 0 | 0 |
| `choose_option` | 0 | 0 | 0 | 0 |
| `choose_number` | 0 | 0 | 0 | 0 |
| `resolve_effect` | 0 | 0 | 0 | 0 |
| pas `open_react_step` | 3 | 19 | 37 | 1 253 |
| pas `fight` | 0 | 0 | 2 | 14 |
| pas `open_steal_step` | 3 | 17 | 36 | 1 059 |
| pas `steal` | 3 | 19 | 37 | 1 239 |
| pas `begin_overtime` | 0 | 0 | 1 | 28 |

<a id="effets-sautes"></a>
## Les effets sautés, par genre

| Genre | Règle | Effets sautés | Parties | Cartes |
|---|---|---:|---:|---:|
| `call` | 11.14.1.4 | 112 | 60 | 5 |
| `play` | 11.24.1 | 158 | 56 | 15 |
| `program` | 4.14 | 182 | 61 | 25 |
| `equip` | 11.9.4 | 53 | 35 | 10 |
| `attack` | 11.25.2 | 180 | 40 | 4 |
| `fight` | 11.4.2.2.1 | 0 | 0 | 0 |
| `defeated` | 11.23.2 | 0 | 0 | 0 |
| `steal` | 11.5.1.7 | 0 | 0 | 0 |

<a id="effets-sautes-par-carte"></a>
## Les effets sautés, par carte

Toutes les cartes dont un effet a été sauté, de la plus sautée à la moins sautée : le backlog du palier C.

| Carte | Effets sautés | Par genre |
|---|---:|---|
| `pepe-najarro-working-doubles` | 77 | `attack` 77 |
| `dexter-deshawn-one-last-chance` | 70 | `attack` 51, `play` 19 |
| `sketchy-ripper` | 47 | `attack` 47 |
| `v-streetkid` | 32 | `call` 32 |
| `viktor-vektor-sit-down-and-relax` | 32 | `call` 32 |
| `lizzy-wizzy-delicate-weapon` | 22 | `play` 22 |
| `maman-brigitte-spirit-of-death` | 22 | `play` 22 |
| `maxtac-av` | 22 | `play` 22 |
| `peace-offering` | 22 | `program` 22 |
| `synapse-burnout` | 18 | `program` 18 |
| `dum-dum-maelstrom-triggerman` | 16 | `call` 16 |
| `muamar-reyes-el-capita-n` | 16 | `call` 16 |
| `padre-man-of-the-cross` | 16 | `call` 16 |
| `zetatech-faceplate` | 16 | `equip` 16 |
| `industrial-assembly` | 15 | `program` 15 |
| `live-with-the-aftermath` | 13 | `program` 13 |
| `memory-relapse` | 13 | `program` 13 |
| `satori-sword-of-saburo` | 13 | `equip` 13 |
| `bootleg-black-sapphire-show` | 12 | `program` 12 |
| `over-the-edge` | 12 | `program` 12 |
| `sandayu-oda-hanako-s-guardian` | 11 | `play` 11 |
| `pyramid-song` | 10 | `program` 10 |
| `yorinobu-arasaka-steel-dragon` | 10 | `play` 10 |
| `bonnie-and-clyde` | 9 | `program` 9 |
| `hanako-arasaka-in-a-gilded-cage` | 9 | `play` 9 |
| `mox-inciters` | 9 | `play` 9 |
| `afterparty-at-lizzie-s` | 8 | `program` 8 |
| `gorilla-arms` | 7 | `equip` 7 |
| `heywood-ripperdoc` | 7 | `play` 7 |
| `the-heist` | 7 | `program` 7 |
| `three-mouths-one-desire` | 7 | `program` 7 |
| `adam-smasher-ender-of-legends` | 6 | `play` 6 |
| `arasaka-emergency-radioport` | 6 | `equip` 6 |
| `caliber-totentanz-s-top-dog` | 6 | `play` 6 |
| `take-control` | 6 | `program` 6 |
| `jackie-welles-ride-or-die-choom` | 5 | `attack` 5 |
| `mandibular-upgrade` | 5 | `equip` 5 |
| `offduty-malfini` | 5 | `play` 5 |
| `royce-don-t-call-me-simon` | 5 | `play` 5 |
| `all-is-lost` | 4 | `program` 4 |
| `reboot-optics` | 4 | `program` 4 |
| `floor-it` | 3 | `program` 3 |
| `les-e-le-mens` | 3 | `program` 3 |
| `nocturne-op55-n1` | 3 | `program` 3 |
| `placide-voodoo-sentinel` | 3 | `play` 3 |
| `safety-override` | 3 | `program` 3 |
| `trust-no-one` | 3 | `program` 3 |
| `minotaur` | 2 | `play` 2 |
| `riot-shield` | 2 | `equip` 2 |
| `towerfall` | 2 | `program` 2 |
| `unlikely-bond` | 2 | `program` 2 |
| `adrenaline-converter` | 1 | `equip` 1 |
| `carnage-at-the-colosseum` | 1 | `program` 1 |
| `chrome-reverie` | 1 | `program` 1 |
| `cyberpsychosis` | 1 | `program` 1 |
| `dying-night-v-s-pistol` | 1 | `equip` 1 |
| `sandevistan` | 1 | `equip` 1 |
| `tetratronic-rippler` | 1 | `equip` 1 |

<a id="effets-executes"></a>
## Les effets exécutés, par carte

Les effets résolus jusqu'au bout (E8/2.12, le pas `finish_effect`) : **0**, contre **685** sautés.

| Carte | Effets exécutés |
|---|---:|

<a id="parties"></a>
## Partie par partie

| Siège 0 | Siège 1 | Graine | Premier | Vainqueur | Cause | Tour | Faits | Pas | Gigs volés | Fights | Effets sautés | État final (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---|---:|---:|---:|---:|---:|---:|---:|---|---|
| `gig_control` | `gig_control` | 0 | 1 | 0 | `overtime` | 14 | 169 | 238 | 36 | 0 | 8 | 10 714 | `115f288f89ec` | oui |
| `gig_control` | `hanako_control` | 1 | 0 | 0 | `seven_gigs` | 11 | 70 | 115 | 6 | 1 | 8 | 10 747 | `b99401c943ea` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 1 | 0 | `seven_gigs` | 10 | 67 | 109 | 7 | 1 | 6 | 11 235 | `ff663af11a7a` | oui |
| `gig_control` | `ola_rrg` | 3 | 0 | 1 | `overtime` | 14 | 124 | 193 | 21 | 0 | 11 | 10 829 | `7cb06c19fdc9` | oui |
| `gig_control` | `ola_rry` | 4 | 1 | 0 | `overtime` | 14 | 155 | 223 | 31 | 0 | 12 | 10 832 | `97647b642efe` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 0 | 0 | `seven_gigs` | 11 | 89 | 133 | 8 | 1 | 19 | 10 919 | `e5fabcad043f` | oui |
| `gig_control` | `relic_smasher` | 6 | 1 | 0 | `overtime` | 14 | 131 | 203 | 21 | 0 | 10 | 11 102 | `8e77bbb810a2` | oui |
| `gig_control` | `yyr` | 7 | 1 | 1 | `overtime` | 15 | 156 | 229 | 31 | 0 | 9 | 10 929 | `57be5162a510` | oui |
| `hanako_control` | `gig_control` | 8 | 0 | 1 | `seven_gigs` | 14 | 140 | 203 | 27 | 0 | 11 | 10 762 | `2967eaa4dece` | oui |
| `hanako_control` | `hanako_control` | 9 | 1 | 1 | `overtime` | 14 | 151 | 220 | 30 | 0 | 21 | 10 804 | `e3cb5429abd2` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 0 | 1 | `overtime` | 14 | 141 | 211 | 27 | 0 | 13 | 11 293 | `3ad77b4228b3` | oui |
| `hanako_control` | `ola_rrg` | 11 | 0 | 1 | `overtime` | 14 | 122 | 192 | 18 | 0 | 16 | 10 879 | `091fce33b389` | oui |
| `hanako_control` | `ola_rry` | 12 | 0 | 0 | `seven_gigs` | 11 | 78 | 126 | 9 | 2 | 6 | 10 864 | `b2b866a6676c` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 0 | 0 | `seven_gigs` | 11 | 86 | 131 | 6 | 0 | 10 | 10 975 | `fa3c0c0a1ce2` | oui |
| `hanako_control` | `relic_smasher` | 14 | 0 | 0 | `seven_gigs` | 11 | 80 | 127 | 8 | 1 | 6 | 11 153 | `a98c6146daaf` | oui |
| `hanako_control` | `yyr` | 15 | 0 | 0 | `seven_gigs` | 13 | 114 | 170 | 19 | 0 | 13 | 10 989 | `cb2abeffd1c2` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 0 | 1 | `overtime` | 14 | 151 | 223 | 31 | 0 | 10 | 11 242 | `991892b5d1c7` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 0 | 0 | `overtime` | 14 | 148 | 217 | 29 | 0 | 10 | 11 300 | `0251fb5b5c36` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 0 | 1 | `seven_gigs` | 14 | 120 | 185 | 21 | 0 | 8 | 11 781 | `0550c781e705` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 1 | 0 | `overtime` | 14 | 170 | 238 | 36 | 0 | 17 | 11 386 | `7d2b3a6eb0c6` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 0 | 0 | `seven_gigs` | 9 | 47 | 86 | 3 | 0 | 5 | 11 347 | `7089eaed4c14` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 0 | 1 | `overtime` | 14 | 143 | 211 | 23 | 0 | 15 | 11 476 | `d060d1f42829` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 1 | 0 | `seven_gigs` | 12 | 96 | 148 | 14 | 1 | 7 | 11 647 | `9212c7fef904` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 0 | 1 | `seven_gigs` | 14 | 120 | 183 | 17 | 0 | 13 | 11 468 | `1a0c5fd49aa6` | oui |
| `ola_rrg` | `gig_control` | 24 | 0 | 1 | `overtime` | 14 | 158 | 226 | 32 | 0 | 12 | 10 840 | `0fb4df5a0812` | oui |
| `ola_rrg` | `hanako_control` | 25 | 0 | 0 | `seven_gigs` | 13 | 108 | 164 | 17 | 0 | 12 | 10 884 | `2a6b232b02a4` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 0 | 1 | `overtime` | 14 | 126 | 197 | 19 | 0 | 13 | 11 365 | `c02ed0d2a736` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 0 | 0 | `overtime` | 14 | 95 | 163 | 11 | 0 | 12 | 10 948 | `cd886424cfc8` | oui |
| `ola_rrg` | `ola_rry` | 28 | 1 | 1 | `overtime` | 14 | 127 | 193 | 23 | 0 | 9 | 10 959 | `fe17a936ef1e` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 1 | 0 | `overtime` | 14 | 130 | 198 | 22 | 0 | 16 | 11 050 | `393e22771d20` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 1 | 0 | `seven_gigs` | 14 | 108 | 171 | 13 | 0 | 13 | 11 231 | `74981e5708c4` | oui |
| `ola_rrg` | `yyr` | 31 | 1 | 1 | `seven_gigs` | 11 | 69 | 113 | 4 | 0 | 12 | 11 057 | `e64261e3b62f` | oui |
| `ola_rry` | `gig_control` | 32 | 0 | 1 | `overtime` | 14 | 140 | 208 | 28 | 0 | 10 | 10 825 | `3a3d9c94f531` | oui |
| `ola_rry` | `hanako_control` | 33 | 1 | 1 | `seven_gigs` | 9 | 49 | 87 | 3 | 0 | 9 | 10 860 | `ad26fd3dd4c5` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 0 | 0 | `seven_gigs` | 11 | 81 | 125 | 10 | 0 | 8 | 11 364 | `d76c500302c0` | oui |
| `ola_rry` | `ola_rrg` | 35 | 0 | 1 | `overtime` | 14 | 110 | 179 | 16 | 0 | 14 | 10 948 | `4bb767838a84` | oui |
| `ola_rry` | `ola_rry` | 36 | 1 | 0 | `seven_gigs` | 14 | 119 | 182 | 21 | 0 | 7 | 10 952 | `574083a0dc85` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 1 | 1 | `seven_gigs` | 11 | 77 | 123 | 8 | 1 | 11 | 11 040 | `cb4e68c3448f` | oui |
| `ola_rry` | `relic_smasher` | 38 | 1 | 1 | `seven_gigs` | 11 | 71 | 118 | 7 | 1 | 5 | 11 218 | `538736c282be` | oui |
| `ola_rry` | `yyr` | 39 | 0 | 0 | `seven_gigs` | 13 | 115 | 170 | 20 | 0 | 13 | 11 058 | `865168bc9d41` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 1 | 0 | `overtime` | 14 | 142 | 211 | 23 | 0 | 19 | 10 922 | `33e4e499c48a` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 1 | 1 | `seven_gigs` | 9 | 61 | 94 | 5 | 1 | 6 | 10 971 | `bd21ab5498be` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 1 | 1 | `overtime` | 15 | 167 | 242 | 31 | 0 | 17 | 11 469 | `f90b5f706470` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 0 | 0 | `seven_gigs` | 9 | 48 | 86 | 3 | 0 | 5 | 11 035 | `26477f0f283d` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 0 | 1 | `seven_gigs` | 14 | 116 | 179 | 12 | 0 | 11 | 11 054 | `c4d01b4aad91` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 1 | 0 | `overtime` | 14 | 151 | 220 | 30 | 0 | 9 | 11 150 | `d38f362b0f90` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 0 | 1 | `overtime` | 14 | 146 | 216 | 25 | 0 | 7 | 11 332 | `07bd52605bd1` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 1 | 0 | `overtime` | 14 | 145 | 213 | 19 | 0 | 17 | 11 155 | `a83a6fcecb88` | oui |
| `relic_smasher` | `gig_control` | 48 | 0 | 1 | `seven_gigs` | 12 | 100 | 154 | 14 | 0 | 7 | 11 102 | `53a30222d4b0` | oui |
| `relic_smasher` | `hanako_control` | 49 | 1 | 1 | `seven_gigs` | 11 | 79 | 127 | 8 | 0 | 9 | 11 155 | `a3a088b73440` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 0 | 0 | `seven_gigs` | 9 | 50 | 86 | 3 | 0 | 5 | 11 631 | `7b3a453d4636` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 0 | 1 | `seven_gigs` | 14 | 96 | 161 | 12 | 0 | 10 | 11 236 | `564868a1d5b4` | oui |
| `relic_smasher` | `ola_rry` | 52 | 0 | 1 | `seven_gigs` | 12 | 82 | 133 | 9 | 0 | 9 | 11 219 | `d209b71d88b3` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 0 | 1 | `overtime` | 14 | 155 | 223 | 23 | 0 | 10 | 11 332 | `98a5d74519e1` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 0 | 0 | `overtime` | 14 | 143 | 213 | 19 | 0 | 9 | 11 507 | `82a6910fe4b0` | oui |
| `relic_smasher` | `yyr` | 55 | 0 | 1 | `overtime` | 14 | 149 | 217 | 25 | 0 | 20 | 11 338 | `d265359e369b` | oui |
| `yyr` | `gig_control` | 56 | 0 | 1 | `seven_gigs` | 12 | 101 | 151 | 13 | 2 | 5 | 10 929 | `21cf8bc2f7b7` | oui |
| `yyr` | `hanako_control` | 57 | 1 | 1 | `seven_gigs` | 11 | 88 | 133 | 8 | 0 | 10 | 10 974 | `9b7df310b004` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 0 | 1 | `seven_gigs` | 12 | 103 | 154 | 14 | 2 | 4 | 11 470 | `f117d961537b` | oui |
| `yyr` | `ola_rrg` | 59 | 0 | 0 | `seven_gigs` | 11 | 65 | 113 | 4 | 0 | 10 | 11 050 | `b47f8cb9af24` | oui |
| `yyr` | `ola_rry` | 60 | 0 | 0 | `seven_gigs` | 11 | 77 | 123 | 4 | 0 | 13 | 11 041 | `dff63ebe0304` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 0 | 1 | `seven_gigs` | 10 | 74 | 113 | 3 | 0 | 12 | 11 144 | `21341d1c0957` | oui |
| `yyr` | `relic_smasher` | 62 | 1 | 0 | `overtime` | 14 | 142 | 210 | 22 | 0 | 6 | 11 338 | `cecff1bca5c8` | oui |
| `yyr` | `yyr` | 63 | 0 | 0 | `seven_gigs` | 11 | 75 | 119 | 4 | 0 | 15 | 11 148 | `c28b7464db4a` | oui |
