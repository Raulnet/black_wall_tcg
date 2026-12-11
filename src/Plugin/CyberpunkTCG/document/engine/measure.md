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

**Parties : 64, toutes finies. Rejeu à l'octet : 64 sur 64.** Empreinte : `3b046f237b9c97c72c707585a23f657052580fac15d211892aa05397982f5f9f`.

<a id="issues"></a>
## Les issues

| Cause | Règle | Siège 0 | Siège 1 | Égalité | Total |
|---|---|---:|---:|---:|---:|
| `seven_gigs` | 1.10 | 24 | 16 | 0 | 40 |
| `overtime` | 1.11 | 12 | 12 | 0 | 24 |
| `empty_deck` | 1.14 | 0 | 0 | 0 | 0 |
| `concession` | 1.16 | 0 | 0 | 0 | 0 |

Le premier joueur (7.5.2) gagne **36 parties sur 64** ; le siège 0 joue premier dans 40.

<a id="durees"></a>
## Les durées

| Mesure | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| tour de fin | 9 | 13 | 15 | 831 |
| faits (réponses acceptées) | 67 | 135,5 | 236 | 8 786 |
| pas imposés | 122 | 252 | 446 | 16 477 |
| Gigs volés au combat | 4 | 14 | 35 | 1 005 |
| Gigs volés par un effet | 0 | 0 | 0 | 0 |
| dés touchés par un effet | 0 | 6 | 26 | 434 |
| effets sautés | 0 | 4 | 11 | 272 |
| effets exécutés | 2 | 15,5 | 43 | 1 073 |
| état final (octets) | 10 715 | 11 089 | 11 780 | 712 197 |
| suite des faits (octets) | 7 067 | 14 446,5 | 25 234 | 929 184 |

<a id="actions"></a>
## Les actions et les pas de l'attaque

| Action ou pas | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| `go_first` | 1 | 1 | 1 | 64 |
| `go_second` | 0 | 0 | 0 | 0 |
| `keep_hand` | 2 | 2 | 2 | 128 |
| `use_mulligan` | 0 | 0 | 0 | 0 |
| `roll_gig` | 8 | 12 | 12 | 729 |
| `sell_for_turn` | 8 | 11 | 15 | 740 |
| `call_legend` | 6 | 6 | 6 | 384 |
| `play_unit` | 3 | 8 | 13 | 538 |
| `play_gear` | 0 | 1 | 10 | 135 |
| `play_program` | 0 | 3 | 9 | 233 |
| `play_legend` | 0 | 1 | 3 | 78 |
| `attack` | 4 | 19 | 37 | 1 203 |
| `pass_turn` | 8 | 12 | 14 | 784 |
| `activate` | 0 | 1 | 10 | 121 |
| `react_call_legend` | 0 | 0 | 0 | 0 |
| `end_react_step` | 4 | 19 | 37 | 1 203 |
| `steal_gig` | 4 | 14 | 35 | 1 005 |
| `apply_effect` | 0 | 2 | 9 | 174 |
| `decline_effect` | 0 | 0 | 0 | 0 |
| `choose_targets` | 0 | 12,5 | 39 | 923 |
| `choose_no_target` | 0 | 0 | 0 | 0 |
| `choose_option` | 0 | 0 | 2 | 24 |
| `choose_number` | 0 | 2 | 23 | 261 |
| `resolve_effect` | 0 | 0 | 9 | 59 |
| pas `open_react_step` | 4 | 19 | 37 | 1 203 |
| pas `fight` | 0 | 0 | 2 | 17 |
| pas `open_steal_step` | 4 | 14 | 35 | 993 |
| pas `steal` | 4 | 19 | 37 | 1 186 |
| pas `begin_overtime` | 0 | 0 | 1 | 24 |

<a id="effets-sautes"></a>
## Les effets sautés, par genre

| Genre | Règle | Effets sautés | Parties | Cartes |
|---|---|---:|---:|---:|
| `call` | 11.14.1.4 | 16 | 15 | 1 |
| `play` | 11.24.1 | 53 | 37 | 5 |
| `program` | 4.14 | 135 | 54 | 15 |
| `equip` | 11.9.4 | 19 | 15 | 2 |
| `attack` | 11.25.2 | 0 | 0 | 0 |
| `fight` | 11.4.2.2.1 | 0 | 0 | 0 |
| `defeated` | 11.23.2 | 0 | 0 | 0 |
| `steal` | 11.5.1.7 | 17 | 9 | 2 |
| `spend` | 3.6 | 32 | 11 | 1 |
| `adjust` | 6.4 | 0 | 0 | 0 |
| `start_of_turn` | 8.6.2.2 | 0 | 0 | 0 |
| `end_of_turn` | 8.16.1 | 0 | 0 | 0 |

<a id="effets-sautes-par-carte"></a>
## Les effets sautés, par carte

Toutes les cartes dont un effet a été sauté, de la plus sautée à la moins sautée : le backlog du palier C.

| Carte | Effets sautés | Par genre |
|---|---:|---|
| `arasaka-emergency-radioport` | 32 | `spend` 32 |
| `live-with-the-aftermath` | 28 | `program` 28 |
| `lizzy-wizzy-delicate-weapon` | 21 | `play` 21 |
| `synapse-burnout` | 20 | `program` 20 |
| `muamar-reyes-el-capita-n` | 16 | `call` 16 |
| `bootleg-black-sapphire-show` | 15 | `program` 15 |
| `adrenaline-converter` | 14 | `equip` 14 |
| `memory-relapse` | 13 | `program` 13 |
| `rogue-amendiares-preem-solo` | 13 | `steal` 13 |
| `mox-inciters` | 11 | `play` 11 |
| `the-heist` | 10 | `program` 10 |
| `take-control` | 9 | `program` 9 |
| `three-mouths-one-desire` | 8 | `program` 8 |
| `heywood-ripperdoc` | 7 | `play` 7 |
| `over-the-edge` | 7 | `program` 7 |
| `sandayu-oda-hanako-s-guardian` | 7 | `play` 7 |
| `yorinobu-arasaka-steel-dragon` | 7 | `play` 7 |
| `cyberpsychosis` | 6 | `program` 6 |
| `reboot-optics` | 6 | `program` 6 |
| `riot-shield` | 5 | `equip` 5 |
| `nocturne-op55-n1` | 4 | `program` 4 |
| `rogue-amendiares-queen-of-the-afterlife` | 4 | `steal` 4 |
| `floor-it` | 3 | `program` 3 |
| `safety-override` | 3 | `program` 3 |
| `carnage-at-the-colosseum` | 2 | `program` 2 |
| `chrome-reverie` | 1 | `program` 1 |

<a id="effets-executes"></a>
## Les effets exécutés, par carte

Les effets résolus jusqu'au bout (E8/2.12, le pas `finish_effect`) : **1073**, contre **272** sautés.

| Carte | Effets exécutés |
|---|---:|
| `6th-street-recruits` | 64 |
| `adam-smasher-ender-of-legends` | 15 |
| `afterparty-at-lizzie-s` | 10 |
| `all-is-lost` | 5 |
| `bonnie-and-clyde` | 12 |
| `bootleg-black-sapphire-show` | 15 |
| `caliber-totentanz-s-top-dog` | 7 |
| `dexter-deshawn-one-last-chance` | 91 |
| `dum-dum-maelstrom-triggerman` | 16 |
| `hanako-arasaka-daughter-of-the-emperor` | 236 |
| `hanako-arasaka-in-a-gilded-cage` | 11 |
| `industrial-assembly` | 24 |
| `jackie-welles-ride-or-die-choom` | 3 |
| `les-e-le-mens` | 3 |
| `maman-brigitte-spirit-of-death` | 27 |
| `maxtac-av` | 28 |
| `maxtac-squadron` | 43 |
| `meredith-stout-stone-cold-corpo` | 27 |
| `minotaur` | 2 |
| `modded-kusanagi` | 3 |
| `muamar-reyes-el-capita-n` | 34 |
| `offduty-malfini` | 5 |
| `padre-man-of-the-cross` | 16 |
| `peace-offering` | 28 |
| `pepe-najarro-working-doubles` | 82 |
| `placide-voodoo-sentinel` | 2 |
| `pyramid-song` | 10 |
| `rita-wheeler-no-stupid-questions` | 26 |
| `royce-don-t-call-me-simon` | 4 |
| `sandevistan` | 4 |
| `sketchy-ripper` | 56 |
| `tetratronic-rippler` | 3 |
| `towerfall` | 1 |
| `trust-no-one` | 3 |
| `unlikely-bond` | 2 |
| `v-streetkid` | 32 |
| `viktor-vektor-sit-down-and-relax` | 32 |
| `zetatech-faceplate` | 91 |

<a id="parties"></a>
## Partie par partie

| Siège 0 | Siège 1 | Graine | Premier | Vainqueur | Cause | Tour | Faits | Pas | Gigs volés | Fights | Effets sautés | État final (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---|---:|---:|---:|---:|---:|---:|---:|---|---|
| `gig_control` | `gig_control` | 0 | 1 | 0 | `seven_gigs` | 14 | 166 | 324 | 19 | 1 | 2 | 10 715 | `59ea79a6091a` | oui |
| `gig_control` | `hanako_control` | 1 | 0 | 0 | `seven_gigs` | 13 | 135 | 303 | 9 | 0 | 3 | 10 751 | `61dd198477c6` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 1 | 0 | `seven_gigs` | 10 | 78 | 160 | 7 | 1 | 2 | 11 234 | `4260578235f0` | oui |
| `gig_control` | `ola_rrg` | 3 | 0 | 1 | `seven_gigs` | 14 | 120 | 241 | 11 | 1 | 7 | 10 826 | `f9e3e5411c7f` | oui |
| `gig_control` | `ola_rry` | 4 | 1 | 1 | `seven_gigs` | 13 | 131 | 244 | 17 | 1 | 2 | 10 824 | `30391c38661b` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 0 | 0 | `seven_gigs` | 13 | 147 | 282 | 11 | 1 | 8 | 10 938 | `f2620ca7da9d` | oui |
| `gig_control` | `relic_smasher` | 6 | 1 | 0 | `overtime` | 14 | 163 | 313 | 22 | 1 | 6 | 11 103 | `b4431ab1abca` | oui |
| `gig_control` | `yyr` | 7 | 1 | 1 | `seven_gigs` | 11 | 93 | 207 | 7 | 1 | 0 | 10 920 | `3cff8fc26dcd` | oui |
| `hanako_control` | `gig_control` | 8 | 0 | 1 | `overtime` | 14 | 188 | 358 | 24 | 1 | 4 | 10 755 | `60b8567f987b` | oui |
| `hanako_control` | `hanako_control` | 9 | 1 | 0 | `overtime` | 14 | 199 | 363 | 33 | 0 | 6 | 10 811 | `16c0948af11d` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 0 | 0 | `seven_gigs` | 13 | 136 | 256 | 18 | 0 | 4 | 11 292 | `9049798a9370` | oui |
| `hanako_control` | `ola_rrg` | 11 | 0 | 1 | `overtime` | 14 | 109 | 232 | 9 | 0 | 4 | 10 872 | `7cef9c5133b0` | oui |
| `hanako_control` | `ola_rry` | 12 | 0 | 0 | `seven_gigs` | 11 | 100 | 193 | 9 | 2 | 2 | 10 871 | `b238b1eff57f` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 0 | 0 | `seven_gigs` | 13 | 137 | 248 | 14 | 0 | 5 | 10 983 | `a4da63d77b18` | oui |
| `hanako_control` | `relic_smasher` | 14 | 0 | 0 | `seven_gigs` | 13 | 127 | 230 | 16 | 2 | 4 | 11 152 | `135a45686ea5` | oui |
| `hanako_control` | `yyr` | 15 | 0 | 0 | `seven_gigs` | 11 | 92 | 169 | 9 | 0 | 3 | 10 983 | `2574aef3713f` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 0 | 0 | `seven_gigs` | 11 | 106 | 220 | 8 | 1 | 2 | 11 229 | `0f2dd1c8c99e` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 0 | 1 | `overtime` | 14 | 133 | 255 | 19 | 0 | 5 | 11 285 | `cc9200155eff` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 0 | 1 | `seven_gigs` | 14 | 126 | 222 | 21 | 0 | 10 | 11 780 | `1cf0d06c6c86` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 1 | 0 | `overtime` | 14 | 179 | 295 | 35 | 0 | 2 | 11 473 | `c1fd040f43ef` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 0 | 0 | `seven_gigs` | 13 | 103 | 196 | 13 | 0 | 2 | 11 367 | `925c00bf767e` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 0 | 1 | `overtime` | 14 | 169 | 310 | 25 | 0 | 5 | 11 470 | `0a702a74b561` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 1 | 0 | `seven_gigs` | 12 | 102 | 173 | 14 | 1 | 5 | 11 651 | `13ae0b06532d` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 0 | 1 | `seven_gigs` | 14 | 127 | 234 | 12 | 0 | 4 | 11 469 | `bbc9e5453960` | oui |
| `ola_rrg` | `gig_control` | 24 | 0 | 0 | `seven_gigs` | 13 | 145 | 264 | 19 | 0 | 3 | 10 846 | `3ccd688732f7` | oui |
| `ola_rrg` | `hanako_control` | 25 | 0 | 0 | `overtime` | 15 | 144 | 282 | 19 | 0 | 4 | 10 871 | `4237f4e4a598` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 0 | 0 | `overtime` | 15 | 145 | 249 | 21 | 0 | 5 | 11 360 | `f441e00a7b9b` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 0 | 0 | `seven_gigs` | 11 | 81 | 178 | 4 | 0 | 2 | 10 941 | `b940a6fa1331` | oui |
| `ola_rrg` | `ola_rry` | 28 | 1 | 1 | `overtime` | 14 | 139 | 242 | 24 | 0 | 4 | 10 950 | `721f7c8b6c9b` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 1 | 0 | `overtime` | 14 | 185 | 332 | 26 | 0 | 3 | 11 064 | `1a89d93c6f95` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 1 | 0 | `overtime` | 14 | 148 | 258 | 15 | 0 | 8 | 11 229 | `3aacddf9d2d3` | oui |
| `ola_rrg` | `yyr` | 31 | 1 | 0 | `seven_gigs` | 14 | 137 | 255 | 10 | 0 | 11 | 11 073 | `e826ab52fd1e` | oui |
| `ola_rry` | `gig_control` | 32 | 0 | 1 | `overtime` | 14 | 147 | 268 | 21 | 1 | 5 | 10 825 | `ce2e7cd67537` | oui |
| `ola_rry` | `hanako_control` | 33 | 1 | 1 | `overtime` | 15 | 188 | 346 | 31 | 0 | 3 | 10 878 | `7cc7d691562a` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 0 | 0 | `seven_gigs` | 11 | 91 | 189 | 10 | 0 | 1 | 11 355 | `0d5c747f2b10` | oui |
| `ola_rry` | `ola_rrg` | 35 | 0 | 0 | `overtime` | 15 | 146 | 267 | 23 | 0 | 4 | 10 947 | `ce0226c2fe41` | oui |
| `ola_rry` | `ola_rry` | 36 | 1 | 0 | `seven_gigs` | 14 | 125 | 224 | 21 | 0 | 0 | 10 951 | `dea13a3dcadf` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 1 | 1 | `overtime` | 15 | 150 | 282 | 21 | 0 | 3 | 11 040 | `9e8a857b2d80` | oui |
| `ola_rry` | `relic_smasher` | 38 | 1 | 1 | `seven_gigs` | 11 | 71 | 129 | 7 | 1 | 1 | 11 218 | `12bd04cca72f` | oui |
| `ola_rry` | `yyr` | 39 | 0 | 0 | `seven_gigs` | 13 | 150 | 263 | 19 | 0 | 5 | 11 066 | `27c6f1ca04c9` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 1 | 1 | `overtime` | 14 | 236 | 443 | 30 | 0 | 4 | 10 933 | `776e6287b642` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 1 | 1 | `seven_gigs` | 9 | 67 | 122 | 5 | 0 | 4 | 10 966 | `ea0fece5a19e` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 1 | 1 | `seven_gigs` | 11 | 109 | 217 | 10 | 0 | 6 | 11 459 | `07bc1946ab17` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 0 | 0 | `seven_gigs` | 11 | 82 | 161 | 5 | 0 | 1 | 11 053 | `8e5fe1afb0cd` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 0 | 1 | `seven_gigs` | 14 | 150 | 270 | 13 | 0 | 5 | 11 058 | `2ce3c488681f` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 1 | 1 | `overtime` | 15 | 201 | 381 | 29 | 0 | 5 | 11 141 | `39ce5b95d7ba` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 0 | 1 | `seven_gigs` | 12 | 109 | 203 | 8 | 0 | 2 | 11 336 | `0be9d39406de` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 1 | 0 | `overtime` | 14 | 231 | 446 | 22 | 0 | 4 | 11 163 | `93ad3f17de5a` | oui |
| `relic_smasher` | `gig_control` | 48 | 0 | 0 | `seven_gigs` | 13 | 130 | 262 | 11 | 0 | 3 | 11 111 | `77ca57d22a5c` | oui |
| `relic_smasher` | `hanako_control` | 49 | 1 | 1 | `seven_gigs` | 11 | 110 | 221 | 8 | 0 | 3 | 11 153 | `79fc1c2f4270` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 0 | 0 | `seven_gigs` | 11 | 71 | 137 | 4 | 0 | 2 | 11 636 | `2894389de763` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 0 | 1 | `seven_gigs` | 12 | 98 | 197 | 6 | 0 | 7 | 11 225 | `11f2be84fe1a` | oui |
| `relic_smasher` | `ola_rry` | 52 | 0 | 1 | `seven_gigs` | 12 | 91 | 170 | 9 | 0 | 5 | 11 217 | `1bbb0c9084bf` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 0 | 0 | `overtime` | 15 | 204 | 340 | 31 | 0 | 5 | 11 339 | `3294fa577e3b` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 0 | 0 | `seven_gigs` | 13 | 133 | 215 | 11 | 0 | 7 | 11 514 | `7293d2932767` | oui |
| `relic_smasher` | `yyr` | 55 | 0 | 1 | `overtime` | 14 | 204 | 360 | 24 | 0 | 5 | 11 341 | `dddc9c21a34a` | oui |
| `yyr` | `gig_control` | 56 | 0 | 1 | `overtime` | 14 | 186 | 391 | 16 | 0 | 3 | 10 941 | `628b5b9fc93a` | oui |
| `yyr` | `hanako_control` | 57 | 1 | 1 | `seven_gigs` | 11 | 104 | 182 | 8 | 0 | 8 | 10 982 | `968aec79977c` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 0 | 1 | `seven_gigs` | 12 | 105 | 171 | 14 | 1 | 2 | 11 466 | `511baba7baea` | oui |
| `yyr` | `ola_rrg` | 59 | 0 | 0 | `seven_gigs` | 13 | 141 | 264 | 13 | 0 | 5 | 11 075 | `7e37004f8208` | oui |
| `yyr` | `ola_rry` | 60 | 0 | 0 | `seven_gigs` | 11 | 99 | 202 | 4 | 0 | 4 | 11 041 | `31f946887c11` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 0 | 1 | `seven_gigs` | 12 | 142 | 269 | 9 | 0 | 5 | 11 162 | `fa720253d9c5` | oui |
| `yyr` | `relic_smasher` | 62 | 1 | 0 | `overtime` | 14 | 212 | 388 | 23 | 0 | 8 | 11 343 | `e17d8501ff16` | oui |
| `yyr` | `yyr` | 63 | 0 | 0 | `overtime` | 14 | 213 | 409 | 19 | 0 | 10 | 11 174 | `702164eb4486` | oui |
