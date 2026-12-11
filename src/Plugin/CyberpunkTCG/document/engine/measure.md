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

**Parties : 64, toutes finies. Rejeu à l'octet : 64 sur 64.** Empreinte : `277ef71a7fd306bc56deb480a3ea79a4b309c12da1902b0607034c96c441e0db`.

<a id="issues"></a>
## Les issues

| Cause | Règle | Siège 0 | Siège 1 | Égalité | Total |
|---|---|---:|---:|---:|---:|
| `seven_gigs` | 1.10 | 21 | 17 | 0 | 38 |
| `overtime` | 1.11 | 15 | 11 | 0 | 26 |
| `empty_deck` | 1.14 | 0 | 0 | 0 | 0 |
| `concession` | 1.16 | 0 | 0 | 0 | 0 |

Le premier joueur (7.5.2) gagne **32 parties sur 64** ; le siège 0 joue premier dans 40.

<a id="durees"></a>
## Les durées

| Mesure | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| tour de fin | 9 | 13,5 | 15 | 824 |
| faits (réponses acceptées) | 56 | 128,5 | 218 | 8 445 |
| pas imposés | 105 | 225 | 399 | 14 915 |
| Gigs volés au combat | 3 | 15 | 36 | 1 073 |
| Gigs volés par un effet | 0 | 0 | 0 | 0 |
| dés touchés par un effet | 0 | 4 | 28 | 362 |
| effets sautés | 3 | 10 | 24 | 632 |
| effets exécutés | 2 | 11 | 37 | 760 |
| état final (octets) | 10 714 | 11 085 | 11 780 | 712 125 |
| suite des faits (octets) | 5 834 | 13 557 | 23 111 | 888 274 |

<a id="actions"></a>
## Les actions et les pas de l'attaque

| Action ou pas | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| `go_first` | 1 | 1 | 1 | 64 |
| `go_second` | 0 | 0 | 0 | 0 |
| `keep_hand` | 2 | 2 | 2 | 128 |
| `use_mulligan` | 0 | 0 | 0 | 0 |
| `roll_gig` | 8 | 12 | 12 | 722 |
| `sell_for_turn` | 8 | 11 | 15 | 730 |
| `call_legend` | 6 | 6 | 6 | 384 |
| `play_unit` | 3 | 8 | 13 | 516 |
| `play_gear` | 0 | 1 | 9 | 122 |
| `play_program` | 0 | 4 | 9 | 235 |
| `play_legend` | 0 | 1 | 3 | 74 |
| `attack` | 3 | 19 | 37 | 1 253 |
| `pass_turn` | 8 | 12,5 | 14 | 780 |
| `activate` | 0 | 1 | 11 | 129 |
| `react_call_legend` | 0 | 0 | 0 | 0 |
| `end_react_step` | 3 | 19 | 37 | 1 253 |
| `steal_gig` | 3 | 15 | 36 | 1 073 |
| `apply_effect` | 0 | 2 | 9 | 140 |
| `decline_effect` | 0 | 0 | 0 | 0 |
| `choose_targets` | 0 | 9 | 37 | 655 |
| `choose_no_target` | 0 | 0 | 0 | 0 |
| `choose_option` | 0 | 0 | 2 | 16 |
| `choose_number` | 0 | 1 | 13 | 152 |
| `resolve_effect` | 0 | 0 | 7 | 19 |
| pas `open_react_step` | 3 | 19 | 37 | 1 253 |
| pas `fight` | 0 | 0 | 2 | 15 |
| pas `open_steal_step` | 3 | 14,5 | 36 | 1 059 |
| pas `steal` | 3 | 19 | 37 | 1 238 |
| pas `begin_overtime` | 0 | 0 | 1 | 26 |

<a id="effets-sautes"></a>
## Les effets sautés, par genre

| Genre | Règle | Effets sautés | Parties | Cartes |
|---|---|---:|---:|---:|
| `call` | 11.14.1.4 | 16 | 15 | 1 |
| `play` | 11.24.1 | 54 | 35 | 5 |
| `program` | 4.14 | 223 | 60 | 21 |
| `equip` | 11.9.4 | 103 | 42 | 10 |
| `attack` | 11.25.2 | 81 | 20 | 1 |
| `fight` | 11.4.2.2.1 | 0 | 0 | 0 |
| `defeated` | 11.23.2 | 0 | 0 | 0 |
| `steal` | 11.5.1.7 | 18 | 9 | 2 |
| `spend` | 3.6 | 98 | 23 | 2 |
| `adjust` | 6.4 | 0 | 0 | 0 |
| `start_of_turn` | 8.6.2.2 | 0 | 0 | 0 |
| `end_of_turn` | 8.16.1 | 39 | 9 | 1 |

<a id="effets-sautes-par-carte"></a>
## Les effets sautés, par carte

Toutes les cartes dont un effet a été sauté, de la plus sautée à la moins sautée : le backlog du palier C.

| Carte | Effets sautés | Par genre |
|---|---:|---|
| `zetatech-faceplate` | 103 | `equip` 30, `spend` 73 |
| `pepe-najarro-working-doubles` | 81 | `attack` 81 |
| `arasaka-emergency-radioport` | 40 | `equip` 15, `spend` 25 |
| `maxtac-squadron` | 39 | `end_of_turn` 39 |
| `peace-offering` | 28 | `program` 28 |
| `live-with-the-aftermath` | 27 | `program` 27 |
| `industrial-assembly` | 23 | `program` 23 |
| `satori-sword-of-saburo` | 23 | `equip` 23 |
| `lizzy-wizzy-delicate-weapon` | 22 | `play` 22 |
| `synapse-burnout` | 22 | `program` 22 |
| `muamar-reyes-el-capita-n` | 16 | `call` 16 |
| `bootleg-black-sapphire-show` | 15 | `program` 15 |
| `rogue-amendiares-preem-solo` | 14 | `steal` 14 |
| `bonnie-and-clyde` | 13 | `program` 13 |
| `mandibular-upgrade` | 12 | `equip` 12 |
| `afterparty-at-lizzie-s` | 11 | `program` 11 |
| `memory-relapse` | 11 | `program` 11 |
| `mox-inciters` | 11 | `play` 11 |
| `take-control` | 11 | `program` 11 |
| `adrenaline-converter` | 10 | `equip` 10 |
| `over-the-edge` | 8 | `program` 8 |
| `pyramid-song` | 8 | `program` 8 |
| `sandayu-oda-hanako-s-guardian` | 8 | `play` 8 |
| `the-heist` | 8 | `program` 8 |
| `three-mouths-one-desire` | 8 | `program` 8 |
| `cyberpsychosis` | 7 | `program` 7 |
| `yorinobu-arasaka-steel-dragon` | 7 | `play` 7 |
| `gorilla-arms` | 6 | `equip` 6 |
| `heywood-ripperdoc` | 6 | `play` 6 |
| `nocturne-op55-n1` | 6 | `program` 6 |
| `reboot-optics` | 5 | `program` 5 |
| `floor-it` | 4 | `program` 4 |
| `rogue-amendiares-queen-of-the-afterlife` | 4 | `steal` 4 |
| `riot-shield` | 3 | `equip` 3 |
| `safety-override` | 3 | `program` 3 |
| `trust-no-one` | 3 | `program` 3 |
| `sandevistan` | 2 | `equip` 2 |
| `carnage-at-the-colosseum` | 1 | `program` 1 |
| `chrome-reverie` | 1 | `program` 1 |
| `dying-night-v-s-pistol` | 1 | `equip` 1 |
| `tetratronic-rippler` | 1 | `equip` 1 |

<a id="effets-executes"></a>
## Les effets exécutés, par carte

Les effets résolus jusqu'au bout (E8/2.12, le pas `finish_effect`) : **760**, contre **632** sautés.

| Carte | Effets exécutés |
|---|---:|
| `6th-street-recruits` | 70 |
| `adam-smasher-ender-of-legends` | 12 |
| `all-is-lost` | 5 |
| `caliber-totentanz-s-top-dog` | 7 |
| `dexter-deshawn-one-last-chance` | 88 |
| `dum-dum-maelstrom-triggerman` | 16 |
| `hanako-arasaka-daughter-of-the-emperor` | 240 |
| `hanako-arasaka-in-a-gilded-cage` | 11 |
| `jackie-welles-ride-or-die-choom` | 6 |
| `les-e-le-mens` | 4 |
| `maman-brigitte-spirit-of-death` | 25 |
| `maxtac-av` | 29 |
| `meredith-stout-stone-cold-corpo` | 26 |
| `minotaur` | 1 |
| `modded-kusanagi` | 5 |
| `muamar-reyes-el-capita-n` | 36 |
| `offduty-malfini` | 5 |
| `padre-man-of-the-cross` | 16 |
| `placide-voodoo-sentinel` | 2 |
| `rita-wheeler-no-stupid-questions` | 27 |
| `royce-don-t-call-me-simon` | 3 |
| `sandevistan` | 7 |
| `sketchy-ripper` | 49 |
| `tetratronic-rippler` | 3 |
| `towerfall` | 1 |
| `unlikely-bond` | 2 |
| `v-streetkid` | 32 |
| `viktor-vektor-sit-down-and-relax` | 32 |

<a id="parties"></a>
## Partie par partie

| Siège 0 | Siège 1 | Graine | Premier | Vainqueur | Cause | Tour | Faits | Pas | Gigs volés | Fights | Effets sautés | État final (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---|---:|---:|---:|---:|---:|---:|---:|---|---|
| `gig_control` | `gig_control` | 0 | 1 | 0 | `overtime` | 14 | 218 | 372 | 36 | 0 | 10 | 10 714 | `0ba10c1438e6` | oui |
| `gig_control` | `hanako_control` | 1 | 0 | 0 | `seven_gigs` | 13 | 115 | 239 | 9 | 0 | 17 | 10 747 | `be78940c6df5` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 1 | 0 | `seven_gigs` | 10 | 73 | 140 | 7 | 1 | 7 | 11 233 | `02266e560df6` | oui |
| `gig_control` | `ola_rrg` | 3 | 0 | 0 | `seven_gigs` | 13 | 129 | 225 | 15 | 0 | 11 | 10 834 | `30a2cc64ea3c` | oui |
| `gig_control` | `ola_rry` | 4 | 1 | 0 | `overtime` | 14 | 184 | 315 | 34 | 0 | 7 | 10 832 | `334c903a7868` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 0 | 0 | `seven_gigs` | 11 | 119 | 226 | 8 | 1 | 10 | 10 929 | `3039df9a4014` | oui |
| `gig_control` | `relic_smasher` | 6 | 1 | 0 | `overtime` | 14 | 156 | 281 | 22 | 0 | 13 | 11 108 | `b1a91cc393c5` | oui |
| `gig_control` | `yyr` | 7 | 1 | 0 | `overtime` | 14 | 183 | 344 | 30 | 0 | 10 | 10 935 | `f7b53cb6a6a5` | oui |
| `hanako_control` | `gig_control` | 8 | 0 | 1 | `overtime` | 14 | 183 | 313 | 29 | 0 | 11 | 10 762 | `f66492785c79` | oui |
| `hanako_control` | `hanako_control` | 9 | 1 | 0 | `overtime` | 14 | 191 | 324 | 33 | 0 | 17 | 10 811 | `465003c42027` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 0 | 0 | `seven_gigs` | 13 | 117 | 201 | 17 | 0 | 12 | 11 288 | `a97871a18807` | oui |
| `hanako_control` | `ola_rrg` | 11 | 0 | 0 | `seven_gigs` | 13 | 92 | 182 | 7 | 0 | 8 | 10 877 | `24483d698114` | oui |
| `hanako_control` | `ola_rry` | 12 | 0 | 0 | `seven_gigs` | 11 | 97 | 177 | 9 | 2 | 5 | 10 871 | `0a3b86f247af` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 0 | 0 | `seven_gigs` | 13 | 134 | 233 | 14 | 0 | 7 | 10 983 | `b8326e571505` | oui |
| `hanako_control` | `relic_smasher` | 14 | 0 | 0 | `seven_gigs` | 13 | 121 | 206 | 16 | 2 | 10 | 11 152 | `9c2127569c99` | oui |
| `hanako_control` | `yyr` | 15 | 0 | 0 | `seven_gigs` | 11 | 92 | 169 | 9 | 0 | 5 | 10 983 | `2574aef3713f` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 0 | 1 | `overtime` | 14 | 189 | 344 | 30 | 0 | 6 | 11 239 | `2431f32f907d` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 0 | 1 | `overtime` | 14 | 132 | 251 | 19 | 0 | 6 | 11 285 | `01dfd4be7284` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 0 | 1 | `seven_gigs` | 14 | 126 | 215 | 21 | 0 | 11 | 11 780 | `64ef34d22142` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 1 | 0 | `overtime` | 14 | 172 | 256 | 35 | 0 | 14 | 11 472 | `ff41c5dca830` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 0 | 0 | `seven_gigs` | 11 | 78 | 143 | 8 | 1 | 4 | 11 356 | `27e525c2dc6a` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 0 | 1 | `overtime` | 14 | 167 | 301 | 25 | 0 | 6 | 11 473 | `ec7f98c4228b` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 1 | 0 | `seven_gigs` | 12 | 100 | 166 | 14 | 1 | 8 | 11 651 | `65c55d853cb0` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 0 | 1 | `seven_gigs` | 14 | 124 | 222 | 12 | 0 | 6 | 11 467 | `43bd922210f2` | oui |
| `ola_rrg` | `gig_control` | 24 | 0 | 1 | `overtime` | 14 | 189 | 307 | 33 | 0 | 13 | 10 845 | `e90df44b74d2` | oui |
| `ola_rrg` | `hanako_control` | 25 | 0 | 0 | `overtime` | 15 | 138 | 252 | 19 | 0 | 11 | 10 871 | `1c2bece865fe` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 0 | 0 | `overtime` | 15 | 138 | 225 | 21 | 0 | 11 | 11 357 | `b0dc68ef01cb` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 0 | 0 | `seven_gigs` | 11 | 70 | 126 | 4 | 0 | 11 | 10 940 | `cded0919264d` | oui |
| `ola_rrg` | `ola_rry` | 28 | 1 | 1 | `overtime` | 14 | 135 | 223 | 24 | 0 | 8 | 10 950 | `7e663b2d436f` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 1 | 0 | `overtime` | 14 | 153 | 261 | 25 | 0 | 11 | 11 055 | `149c489524d0` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 1 | 0 | `overtime` | 14 | 137 | 222 | 15 | 0 | 15 | 11 223 | `8372bc848a73` | oui |
| `ola_rrg` | `yyr` | 31 | 1 | 0 | `seven_gigs` | 14 | 127 | 233 | 9 | 0 | 16 | 11 070 | `05f03ef7d69f` | oui |
| `ola_rry` | `gig_control` | 32 | 0 | 1 | `overtime` | 14 | 179 | 300 | 30 | 0 | 9 | 10 834 | `b6a2ead8fb15` | oui |
| `ola_rry` | `hanako_control` | 33 | 1 | 1 | `seven_gigs` | 13 | 142 | 251 | 19 | 0 | 12 | 10 883 | `0384804dec1b` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 0 | 0 | `seven_gigs` | 11 | 89 | 181 | 10 | 0 | 4 | 11 355 | `599916c33790` | oui |
| `ola_rry` | `ola_rrg` | 35 | 0 | 0 | `overtime` | 15 | 136 | 225 | 23 | 0 | 12 | 10 946 | `2bb8b4930f35` | oui |
| `ola_rry` | `ola_rry` | 36 | 1 | 0 | `seven_gigs` | 14 | 122 | 206 | 21 | 0 | 3 | 10 951 | `8bf741171040` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 1 | 1 | `seven_gigs` | 11 | 89 | 168 | 8 | 1 | 6 | 11 036 | `c9eb8300188a` | oui |
| `ola_rry` | `relic_smasher` | 38 | 1 | 1 | `seven_gigs` | 11 | 71 | 129 | 7 | 1 | 3 | 11 218 | `12bd04cca72f` | oui |
| `ola_rry` | `yyr` | 39 | 0 | 0 | `seven_gigs` | 13 | 136 | 237 | 18 | 0 | 8 | 11 059 | `846302f3de7c` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 1 | 0 | `overtime` | 14 | 213 | 399 | 24 | 0 | 13 | 10 922 | `ca8444b39f19` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 1 | 1 | `seven_gigs` | 9 | 65 | 115 | 5 | 0 | 6 | 10 966 | `1deeeb6492e4` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 1 | 1 | `seven_gigs` | 11 | 109 | 217 | 10 | 0 | 6 | 11 459 | `07bc1946ab17` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 0 | 0 | `seven_gigs` | 11 | 69 | 125 | 5 | 0 | 11 | 11 044 | `534b443142ba` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 0 | 1 | `seven_gigs` | 14 | 139 | 243 | 13 | 0 | 10 | 11 056 | `e3c8e0c9e94d` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 1 | 1 | `overtime` | 15 | 185 | 333 | 29 | 0 | 11 | 11 142 | `574a06eba9f3` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 0 | 1 | `seven_gigs` | 12 | 109 | 203 | 8 | 0 | 6 | 11 336 | `0be9d39406de` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 1 | 1 | `overtime` | 15 | 202 | 369 | 21 | 0 | 16 | 11 161 | `b89fbfadb26c` | oui |
| `relic_smasher` | `gig_control` | 48 | 0 | 1 | `seven_gigs` | 12 | 117 | 215 | 13 | 2 | 9 | 11 099 | `b8def473527b` | oui |
| `relic_smasher` | `hanako_control` | 49 | 1 | 1 | `seven_gigs` | 11 | 95 | 183 | 7 | 0 | 11 | 11 150 | `02b9802b5612` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 0 | 0 | `seven_gigs` | 9 | 56 | 105 | 3 | 0 | 3 | 11 631 | `0ae898ac3622` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 0 | 1 | `seven_gigs` | 14 | 101 | 174 | 11 | 0 | 19 | 11 230 | `d17d22577a0e` | oui |
| `relic_smasher` | `ola_rry` | 52 | 0 | 1 | `seven_gigs` | 12 | 91 | 165 | 9 | 0 | 6 | 11 217 | `7e088b12e276` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 0 | 0 | `overtime` | 15 | 204 | 340 | 31 | 0 | 6 | 11 339 | `3294fa577e3b` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 0 | 1 | `overtime` | 14 | 173 | 276 | 23 | 0 | 7 | 11 513 | `c3880b96ed80` | oui |
| `relic_smasher` | `yyr` | 55 | 0 | 1 | `overtime` | 14 | 175 | 300 | 23 | 0 | 13 | 11 342 | `9716d6a0e1e3` | oui |
| `yyr` | `gig_control` | 56 | 0 | 1 | `seven_gigs` | 10 | 91 | 172 | 5 | 2 | 8 | 10 919 | `170a4b105a72` | oui |
| `yyr` | `hanako_control` | 57 | 1 | 1 | `seven_gigs` | 11 | 102 | 175 | 8 | 0 | 14 | 10 982 | `e02927af94ba` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 0 | 1 | `seven_gigs` | 12 | 105 | 167 | 14 | 1 | 4 | 11 466 | `fa3fe2d33340` | oui |
| `yyr` | `ola_rrg` | 59 | 0 | 0 | `seven_gigs` | 13 | 128 | 225 | 13 | 0 | 14 | 11 071 | `183a52bb1a25` | oui |
| `yyr` | `ola_rry` | 60 | 0 | 0 | `seven_gigs` | 11 | 96 | 189 | 4 | 0 | 8 | 11 041 | `09d8ec4166cd` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 0 | 1 | `seven_gigs` | 12 | 137 | 244 | 10 | 0 | 12 | 11 164 | `9449d7200216` | oui |
| `yyr` | `relic_smasher` | 62 | 1 | 0 | `overtime` | 14 | 154 | 248 | 21 | 0 | 24 | 11 333 | `d9ffbeba3cc0` | oui |
| `yyr` | `yyr` | 63 | 0 | 0 | `overtime` | 14 | 186 | 342 | 18 | 0 | 21 | 11 167 | `dc98cc13c0c7` | oui |
