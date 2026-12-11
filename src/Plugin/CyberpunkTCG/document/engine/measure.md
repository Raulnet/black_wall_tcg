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

**Parties : 64, toutes finies. Rejeu à l'octet : 64 sur 64.** Empreinte : `8246bfbb1edec25b5d370f8ea1f07a17d83cf238910d477f51c06c71b6878c17`.

<a id="issues"></a>
## Les issues

| Cause | Règle | Siège 0 | Siège 1 | Égalité | Total |
|---|---|---:|---:|---:|---:|
| `seven_gigs` | 1.10 | 20 | 17 | 0 | 37 |
| `overtime` | 1.11 | 16 | 11 | 0 | 27 |
| `empty_deck` | 1.14 | 0 | 0 | 0 | 0 |
| `concession` | 1.16 | 0 | 0 | 0 | 0 |

Le premier joueur (7.5.2) gagne **30 parties sur 64** ; le siège 0 joue premier dans 40.

<a id="durees"></a>
## Les durées

| Mesure | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| tour de fin | 9 | 14 | 15 | 815 |
| faits (réponses acceptées) | 50 | 121 | 176 | 7 421 |
| pas imposés | 86 | 194,5 | 299 | 11 952 |
| Gigs volés | 3 | 14 | 36 | 1 048 |
| effets sautés | 4 | 9 | 25 | 635 |
| effets exécutés | 0 | 2 | 10 | 154 |
| état final (octets) | 10 714 | 11 085,5 | 11 781 | 712 028 |
| suite des faits (octets) | 5 158 | 12 555 | 18 512 | 771 844 |

<a id="actions"></a>
## Les actions et les pas de l'attaque

| Action ou pas | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| `go_first` | 1 | 1 | 1 | 64 |
| `go_second` | 0 | 0 | 0 | 0 |
| `keep_hand` | 2 | 2 | 2 | 128 |
| `use_mulligan` | 0 | 0 | 0 | 0 |
| `roll_gig` | 8 | 12 | 12 | 714 |
| `sell_for_turn` | 8 | 11 | 15 | 707 |
| `call_legend` | 6 | 6 | 6 | 384 |
| `play_unit` | 3 | 8 | 13 | 491 |
| `play_gear` | 0 | 1 | 8 | 118 |
| `play_program` | 0 | 3 | 9 | 208 |
| `play_legend` | 0 | 1 | 3 | 75 |
| `attack` | 3 | 20,5 | 37 | 1 247 |
| `pass_turn` | 8 | 13 | 14 | 774 |
| `activate` | 0 | 0 | 0 | 0 |
| `react_call_legend` | 0 | 0 | 0 | 0 |
| `end_react_step` | 3 | 20,5 | 37 | 1 247 |
| `steal_gig` | 3 | 14 | 36 | 1 048 |
| `apply_effect` | 0 | 1 | 9 | 91 |
| `decline_effect` | 0 | 0 | 0 | 0 |
| `choose_targets` | 0 | 1 | 9 | 125 |
| `choose_no_target` | 0 | 0 | 0 | 0 |
| `choose_option` | 0 | 0 | 0 | 0 |
| `choose_number` | 0 | 0 | 0 | 0 |
| `resolve_effect` | 0 | 0 | 0 | 0 |
| pas `open_react_step` | 3 | 20,5 | 37 | 1 247 |
| pas `fight` | 0 | 0 | 2 | 13 |
| pas `open_steal_step` | 3 | 14 | 36 | 1 044 |
| pas `steal` | 3 | 20,5 | 37 | 1 234 |
| pas `begin_overtime` | 0 | 0 | 1 | 27 |

<a id="effets-sautes"></a>
## Les effets sautés, par genre

| Genre | Règle | Effets sautés | Parties | Cartes |
|---|---|---:|---:|---:|
| `call` | 11.14.1.4 | 48 | 39 | 3 |
| `play` | 11.24.1 | 135 | 57 | 12 |
| `program` | 4.14 | 208 | 61 | 25 |
| `equip` | 11.9.4 | 100 | 39 | 10 |
| `attack` | 11.25.2 | 144 | 34 | 3 |
| `fight` | 11.4.2.2.1 | 0 | 0 | 0 |
| `defeated` | 11.23.2 | 0 | 0 | 0 |
| `steal` | 11.5.1.7 | 0 | 0 | 0 |

<a id="effets-sautes-par-carte"></a>
## Les effets sautés, par carte

Toutes les cartes dont un effet a été sauté, de la plus sautée à la moins sautée : le backlog du palier C.

| Carte | Effets sautés | Par genre |
|---|---:|---|
| `dexter-deshawn-one-last-chance` | 89 | `attack` 66, `play` 23 |
| `pepe-najarro-working-doubles` | 73 | `attack` 73 |
| `zetatech-faceplate` | 28 | `equip` 28 |
| `live-with-the-aftermath` | 25 | `program` 25 |
| `maxtac-av` | 25 | `play` 25 |
| `peace-offering` | 25 | `program` 25 |
| `satori-sword-of-saburo` | 23 | `equip` 23 |
| `lizzy-wizzy-delicate-weapon` | 22 | `play` 22 |
| `industrial-assembly` | 21 | `program` 21 |
| `synapse-burnout` | 18 | `program` 18 |
| `arasaka-emergency-radioport` | 16 | `equip` 16 |
| `dum-dum-maelstrom-triggerman` | 16 | `call` 16 |
| `muamar-reyes-el-capita-n` | 16 | `call` 16 |
| `padre-man-of-the-cross` | 16 | `call` 16 |
| `bootleg-black-sapphire-show` | 14 | `program` 14 |
| `adam-smasher-ender-of-legends` | 13 | `play` 13 |
| `mandibular-upgrade` | 13 | `equip` 13 |
| `bonnie-and-clyde` | 12 | `program` 12 |
| `over-the-edge` | 12 | `program` 12 |
| `sandayu-oda-hanako-s-guardian` | 11 | `play` 11 |
| `adrenaline-converter` | 10 | `equip` 10 |
| `yorinobu-arasaka-steel-dragon` | 10 | `play` 10 |
| `memory-relapse` | 9 | `program` 9 |
| `mox-inciters` | 9 | `play` 9 |
| `afterparty-at-lizzie-s` | 8 | `program` 8 |
| `the-heist` | 8 | `program` 8 |
| `cyberpsychosis` | 7 | `program` 7 |
| `three-mouths-one-desire` | 7 | `program` 7 |
| `caliber-totentanz-s-top-dog` | 6 | `play` 6 |
| `heywood-ripperdoc` | 6 | `play` 6 |
| `pyramid-song` | 6 | `program` 6 |
| `take-control` | 6 | `program` 6 |
| `gorilla-arms` | 5 | `equip` 5 |
| `jackie-welles-ride-or-die-choom` | 5 | `attack` 5 |
| `offduty-malfini` | 5 | `play` 5 |
| `all-is-lost` | 4 | `program` 4 |
| `reboot-optics` | 4 | `program` 4 |
| `floor-it` | 3 | `program` 3 |
| `les-e-le-mens` | 3 | `program` 3 |
| `nocturne-op55-n1` | 3 | `program` 3 |
| `royce-don-t-call-me-simon` | 3 | `play` 3 |
| `safety-override` | 3 | `program` 3 |
| `trust-no-one` | 3 | `program` 3 |
| `carnage-at-the-colosseum` | 2 | `program` 2 |
| `minotaur` | 2 | `play` 2 |
| `riot-shield` | 2 | `equip` 2 |
| `towerfall` | 2 | `program` 2 |
| `unlikely-bond` | 2 | `program` 2 |
| `chrome-reverie` | 1 | `program` 1 |
| `dying-night-v-s-pistol` | 1 | `equip` 1 |
| `sandevistan` | 1 | `equip` 1 |
| `tetratronic-rippler` | 1 | `equip` 1 |

<a id="effets-executes"></a>
## Les effets exécutés, par carte

Les effets résolus jusqu'au bout (E8/2.12, le pas `finish_effect`) : **154**, contre **635** sautés.

| Carte | Effets exécutés |
|---|---:|
| `hanako-arasaka-in-a-gilded-cage` | 11 |
| `maman-brigitte-spirit-of-death` | 22 |
| `placide-voodoo-sentinel` | 3 |
| `sketchy-ripper` | 54 |
| `v-streetkid` | 32 |
| `viktor-vektor-sit-down-and-relax` | 32 |

<a id="parties"></a>
## Partie par partie

| Siège 0 | Siège 1 | Graine | Premier | Vainqueur | Cause | Tour | Faits | Pas | Gigs volés | Fights | Effets sautés | État final (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---|---:|---:|---:|---:|---:|---:|---:|---|---|
| `gig_control` | `gig_control` | 0 | 1 | 0 | `overtime` | 14 | 169 | 238 | 36 | 0 | 8 | 10 714 | `115f288f89ec` | oui |
| `gig_control` | `hanako_control` | 1 | 0 | 0 | `seven_gigs` | 11 | 70 | 121 | 6 | 0 | 7 | 10 744 | `132bad5b9400` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 1 | 0 | `seven_gigs` | 10 | 67 | 114 | 7 | 1 | 5 | 11 235 | `5169b4199d08` | oui |
| `gig_control` | `ola_rrg` | 3 | 0 | 1 | `overtime` | 14 | 127 | 199 | 21 | 0 | 11 | 10 826 | `e8fd8d2b6a13` | oui |
| `gig_control` | `ola_rry` | 4 | 1 | 0 | `overtime` | 14 | 154 | 226 | 30 | 0 | 13 | 10 829 | `9fb1b499994c` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 0 | 0 | `seven_gigs` | 11 | 101 | 172 | 8 | 1 | 15 | 10 927 | `8764f66c1431` | oui |
| `gig_control` | `relic_smasher` | 6 | 1 | 0 | `overtime` | 14 | 132 | 210 | 21 | 0 | 9 | 11 104 | `8f7d418fb91b` | oui |
| `gig_control` | `yyr` | 7 | 1 | 0 | `overtime` | 14 | 152 | 226 | 29 | 0 | 8 | 10 928 | `52c861437b08` | oui |
| `hanako_control` | `gig_control` | 8 | 0 | 1 | `overtime` | 14 | 146 | 222 | 28 | 0 | 8 | 10 756 | `0d157bee1e48` | oui |
| `hanako_control` | `hanako_control` | 9 | 1 | 1 | `overtime` | 14 | 151 | 235 | 30 | 0 | 18 | 10 804 | `7a83c52eb47f` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 0 | 1 | `overtime` | 14 | 141 | 211 | 27 | 0 | 13 | 11 293 | `3ad77b4228b3` | oui |
| `hanako_control` | `ola_rrg` | 11 | 0 | 0 | `seven_gigs` | 13 | 79 | 148 | 7 | 0 | 8 | 10 873 | `826fe3d4f271` | oui |
| `hanako_control` | `ola_rry` | 12 | 0 | 0 | `seven_gigs` | 11 | 79 | 132 | 9 | 2 | 5 | 10 862 | `4265b63ef8a9` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 0 | 0 | `seven_gigs` | 13 | 121 | 192 | 14 | 0 | 7 | 10 982 | `6241a1eff4b0` | oui |
| `hanako_control` | `relic_smasher` | 14 | 0 | 0 | `seven_gigs` | 11 | 80 | 127 | 8 | 1 | 6 | 11 153 | `a98c6146daaf` | oui |
| `hanako_control` | `yyr` | 15 | 0 | 0 | `seven_gigs` | 11 | 85 | 141 | 9 | 0 | 5 | 10 984 | `41df546160e1` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 0 | 1 | `overtime` | 14 | 151 | 233 | 31 | 0 | 8 | 11 242 | `9ee485ce5510` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 0 | 0 | `seven_gigs` | 13 | 113 | 180 | 18 | 0 | 6 | 11 296 | `8d4e28599743` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 0 | 1 | `seven_gigs` | 14 | 120 | 195 | 21 | 0 | 6 | 11 781 | `6c1ad3293aaa` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 1 | 0 | `overtime` | 14 | 172 | 249 | 36 | 0 | 15 | 11 387 | `627bd2fb6f49` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 0 | 0 | `seven_gigs` | 11 | 75 | 127 | 8 | 1 | 5 | 11 356 | `03229bf803ae` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 0 | 1 | `overtime` | 14 | 147 | 237 | 25 | 0 | 14 | 11 472 | `a2effbb99ff7` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 1 | 0 | `seven_gigs` | 12 | 100 | 162 | 14 | 1 | 7 | 11 651 | `3ffa2285d8ca` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 0 | 1 | `overtime` | 14 | 139 | 218 | 18 | 0 | 13 | 11 467 | `c0a5ed930327` | oui |
| `ola_rrg` | `gig_control` | 24 | 0 | 1 | `overtime` | 14 | 161 | 234 | 33 | 0 | 11 | 10 840 | `58d485236a8c` | oui |
| `ola_rrg` | `hanako_control` | 25 | 0 | 0 | `overtime` | 15 | 126 | 208 | 19 | 0 | 13 | 10 872 | `b7f84d997790` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 0 | 0 | `overtime` | 15 | 135 | 215 | 21 | 0 | 11 | 11 356 | `03dd3ecd2227` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 0 | 0 | `seven_gigs` | 11 | 67 | 119 | 4 | 0 | 12 | 10 940 | `9f91a13716b0` | oui |
| `ola_rrg` | `ola_rry` | 28 | 1 | 1 | `overtime` | 15 | 135 | 214 | 23 | 0 | 9 | 10 951 | `d2aa3fe0409f` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 1 | 0 | `overtime` | 14 | 155 | 249 | 26 | 0 | 12 | 11 058 | `e5562db5b84f` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 1 | 0 | `overtime` | 14 | 122 | 195 | 15 | 0 | 14 | 11 223 | `df1b65b954bc` | oui |
| `ola_rrg` | `yyr` | 31 | 1 | 0 | `seven_gigs` | 14 | 122 | 220 | 9 | 0 | 15 | 11 070 | `4954827dd6c4` | oui |
| `ola_rry` | `gig_control` | 32 | 0 | 1 | `overtime` | 14 | 140 | 211 | 27 | 0 | 10 | 10 821 | `36fd8a50a56c` | oui |
| `ola_rry` | `hanako_control` | 33 | 1 | 1 | `seven_gigs` | 9 | 51 | 93 | 3 | 0 | 8 | 10 861 | `abfc0da974f3` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 0 | 0 | `seven_gigs` | 11 | 80 | 130 | 10 | 0 | 5 | 11 362 | `8b259550e5e5` | oui |
| `ola_rry` | `ola_rrg` | 35 | 0 | 1 | `seven_gigs` | 14 | 100 | 172 | 13 | 0 | 12 | 10 953 | `aa32ca3bb596` | oui |
| `ola_rry` | `ola_rry` | 36 | 1 | 0 | `seven_gigs` | 14 | 121 | 194 | 21 | 0 | 5 | 10 948 | `5924d83f7b8d` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 1 | 1 | `seven_gigs` | 11 | 80 | 136 | 8 | 1 | 11 | 11 036 | `66e29fd29abe` | oui |
| `ola_rry` | `relic_smasher` | 38 | 1 | 1 | `seven_gigs` | 11 | 70 | 123 | 7 | 1 | 4 | 11 212 | `5487c48133eb` | oui |
| `ola_rry` | `yyr` | 39 | 0 | 0 | `seven_gigs` | 13 | 122 | 194 | 18 | 0 | 11 | 11 058 | `9c9a629f7358` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 1 | 0 | `overtime` | 14 | 150 | 223 | 24 | 0 | 17 | 10 924 | `d016d75a8556` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 1 | 1 | `seven_gigs` | 9 | 64 | 108 | 5 | 1 | 6 | 10 967 | `415c0ae631b9` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 1 | 1 | `seven_gigs` | 11 | 95 | 171 | 10 | 0 | 9 | 11 462 | `e1d87795b89b` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 0 | 0 | `seven_gigs` | 11 | 69 | 125 | 5 | 0 | 9 | 11 044 | `534b443142ba` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 0 | 1 | `seven_gigs` | 14 | 137 | 226 | 13 | 0 | 11 | 11 061 | `e285bb8b29a0` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 1 | 0 | `overtime` | 14 | 154 | 235 | 29 | 0 | 7 | 11 151 | `0fdd82edf74d` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 0 | 1 | `seven_gigs` | 12 | 108 | 195 | 9 | 0 | 7 | 11 339 | `16c1112fc1da` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 1 | 0 | `overtime` | 14 | 176 | 299 | 21 | 0 | 17 | 11 167 | `e623dd70acd8` | oui |
| `relic_smasher` | `gig_control` | 48 | 0 | 1 | `seven_gigs` | 12 | 100 | 168 | 14 | 0 | 5 | 11 101 | `ca58b1c3e675` | oui |
| `relic_smasher` | `hanako_control` | 49 | 1 | 1 | `seven_gigs` | 11 | 83 | 149 | 8 | 0 | 7 | 11 153 | `45d41857af97` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 0 | 0 | `seven_gigs` | 9 | 50 | 86 | 3 | 0 | 5 | 11 631 | `7b3a453d4636` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 0 | 1 | `seven_gigs` | 14 | 95 | 164 | 11 | 0 | 10 | 11 230 | `ed1953289658` | oui |
| `relic_smasher` | `ola_rry` | 52 | 0 | 1 | `seven_gigs` | 12 | 83 | 139 | 9 | 0 | 8 | 11 217 | `6f709a123229` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 0 | 0 | `overtime` | 15 | 174 | 259 | 31 | 0 | 11 | 11 336 | `13268af36aaf` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 0 | 0 | `overtime` | 14 | 153 | 234 | 20 | 0 | 8 | 11 515 | `2e1bca0827d9` | oui |
| `relic_smasher` | `yyr` | 55 | 0 | 1 | `overtime` | 14 | 167 | 271 | 24 | 0 | 20 | 11 351 | `847778f6d638` | oui |
| `yyr` | `gig_control` | 56 | 0 | 1 | `seven_gigs` | 10 | 77 | 128 | 5 | 2 | 6 | 10 918 | `4f798961b261` | oui |
| `yyr` | `hanako_control` | 57 | 1 | 1 | `seven_gigs` | 11 | 101 | 166 | 8 | 0 | 10 | 10 984 | `92cbbb9ffbdf` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 0 | 1 | `seven_gigs` | 12 | 105 | 167 | 14 | 1 | 4 | 11 466 | `1ad9f6e33223` | oui |
| `yyr` | `ola_rrg` | 59 | 0 | 0 | `seven_gigs` | 13 | 110 | 176 | 13 | 0 | 15 | 11 070 | `41b3d939e453` | oui |
| `yyr` | `ola_rry` | 60 | 0 | 0 | `seven_gigs` | 11 | 87 | 158 | 4 | 0 | 11 | 11 044 | `8290c4585e8b` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 0 | 1 | `seven_gigs` | 12 | 124 | 206 | 10 | 0 | 15 | 11 163 | `d4e2a43ab6e1` | oui |
| `yyr` | `relic_smasher` | 62 | 1 | 0 | `overtime` | 14 | 140 | 212 | 21 | 0 | 9 | 11 335 | `7921ddb8f2db` | oui |
| `yyr` | `yyr` | 63 | 0 | 0 | `overtime` | 14 | 161 | 265 | 19 | 0 | 25 | 11 172 | `673d5dfb5d5b` | oui |
