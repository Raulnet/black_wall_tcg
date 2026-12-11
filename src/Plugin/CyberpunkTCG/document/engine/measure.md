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
| état d'origine (octets) | 10 667 | 11 748 | 709 670 |
| état d'arrivée (octets) | 10 662 | 11 743 | 709 350 |
| suite des faits (octets) | 273 | 273 | 17 472 |
| tous les états (octets) | 85 387 | 102 885 | 5 736 386 |

**Rejeu à l'octet : 64 sur 64.** Empreinte : `deb58b3c70f84416db9c0324cba8196f5048f0f3188566d855c7c476a27ed779`.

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
| état d'origine (octets) | 10 667 | 11 748 | 5 677 360 |
| état d'arrivée (octets) | 10 662 | 11 743 | 5 674 810 |
| suite des faits (octets) | 273 | 287 | 143 360 |
| tous les états (octets) | 85 387 | 125 732 | 51 566 430 |

**Rejeu à l'octet : 512 sur 512.** Empreinte : `d2e96963207634c8c71a0a017bf3f58b66faced598bc9207a99d0bdb93c9d4f6`.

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
| `gig_control` | `gig_control` | 0 | 4 | 1 | 3 | 3 | 6 | 8 | 10 667 | 10 662 | 273 | 85 387 | `5f76fead929d` | oui |
| `gig_control` | `hanako_control` | 1 | 4 | 1 | 3 | 3 | 6 | 8 | 10 718 | 10 713 | 273 | 85 795 | `0f6661dfaa76` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 4 | 1 | 3 | 3 | 6 | 8 | 11 207 | 11 202 | 273 | 89 707 | `321f7d041b5f` | oui |
| `gig_control` | `ola_rrg` | 3 | 4 | 1 | 3 | 3 | 6 | 8 | 10 796 | 10 791 | 273 | 86 419 | `ef93ae644787` | oui |
| `gig_control` | `ola_rry` | 4 | 4 | 1 | 3 | 3 | 6 | 8 | 10 790 | 10 785 | 273 | 86 371 | `5eb17a685335` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 4 | 1 | 3 | 3 | 6 | 8 | 10 885 | 10 880 | 273 | 87 131 | `e78c902a1a6d` | oui |
| `gig_control` | `relic_smasher` | 6 | 4 | 1 | 3 | 3 | 6 | 8 | 11 068 | 11 063 | 273 | 88 595 | `a4ff728db244` | oui |
| `gig_control` | `yyr` | 7 | 4 | 1 | 3 | 3 | 6 | 8 | 10 888 | 10 883 | 273 | 87 155 | `b513f44761c1` | oui |
| `hanako_control` | `gig_control` | 8 | 4 | 1 | 3 | 3 | 6 | 8 | 10 718 | 10 713 | 273 | 85 795 | `844ce4785b95` | oui |
| `hanako_control` | `hanako_control` | 9 | 4 | 1 | 3 | 3 | 6 | 8 | 10 769 | 10 764 | 273 | 86 203 | `a6137b8fd8a1` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 4 | 1 | 3 | 3 | 6 | 8 | 11 259 | 11 254 | 273 | 90 123 | `ca18bca49f93` | oui |
| `hanako_control` | `ola_rrg` | 11 | 4 | 1 | 3 | 3 | 6 | 8 | 10 848 | 10 843 | 273 | 86 835 | `0a87ddfca6cc` | oui |
| `hanako_control` | `ola_rry` | 12 | 4 | 1 | 3 | 3 | 6 | 8 | 10 842 | 10 837 | 273 | 86 787 | `24871774f23a` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 4 | 1 | 3 | 3 | 6 | 8 | 10 937 | 10 932 | 273 | 87 547 | `85aeaa2c1449` | oui |
| `hanako_control` | `relic_smasher` | 14 | 4 | 1 | 3 | 3 | 6 | 8 | 11 120 | 11 115 | 273 | 89 011 | `fe445f2e3712` | oui |
| `hanako_control` | `yyr` | 15 | 4 | 1 | 3 | 3 | 6 | 8 | 10 940 | 10 935 | 273 | 87 571 | `10db63ca15a7` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 4 | 1 | 3 | 3 | 6 | 8 | 11 208 | 11 203 | 273 | 89 715 | `1df652846c70` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 4 | 1 | 3 | 3 | 6 | 8 | 11 259 | 11 254 | 273 | 90 123 | `1616c800fde1` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 4 | 1 | 3 | 3 | 6 | 8 | 11 748 | 11 743 | 273 | 94 035 | `7a1ad4cb1551` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 4 | 1 | 3 | 3 | 6 | 8 | 11 337 | 11 332 | 273 | 90 747 | `34bad5517286` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 4 | 1 | 3 | 3 | 6 | 8 | 11 331 | 11 326 | 273 | 90 699 | `cb8620a82304` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 4 | 1 | 3 | 3 | 6 | 8 | 11 426 | 11 421 | 273 | 91 459 | `03055181b2c7` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 4 | 1 | 3 | 3 | 6 | 8 | 11 609 | 11 604 | 273 | 92 923 | `4453a2e7b2e4` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 4 | 1 | 3 | 3 | 6 | 8 | 11 429 | 11 424 | 273 | 91 483 | `b21c9be34976` | oui |
| `ola_rrg` | `gig_control` | 24 | 4 | 1 | 3 | 3 | 6 | 8 | 10 797 | 10 792 | 273 | 86 427 | `2a29ecf273c5` | oui |
| `ola_rrg` | `hanako_control` | 25 | 4 | 1 | 3 | 3 | 6 | 8 | 10 848 | 10 843 | 273 | 86 835 | `0900f96ffa8c` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 4 | 1 | 3 | 3 | 6 | 8 | 11 337 | 11 332 | 273 | 90 747 | `df771c893c5b` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 4 | 1 | 3 | 3 | 6 | 8 | 10 926 | 10 921 | 273 | 87 459 | `3f2a2431a7ec` | oui |
| `ola_rrg` | `ola_rry` | 28 | 4 | 1 | 3 | 3 | 6 | 8 | 10 920 | 10 915 | 273 | 87 411 | `830b81ad1652` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 4 | 1 | 3 | 3 | 6 | 8 | 11 015 | 11 010 | 273 | 88 171 | `83d6cf0ce234` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 4 | 1 | 3 | 3 | 6 | 8 | 11 198 | 11 193 | 273 | 89 635 | `9c06c7811660` | oui |
| `ola_rrg` | `yyr` | 31 | 4 | 1 | 3 | 3 | 6 | 8 | 11 018 | 11 013 | 273 | 88 195 | `f6bd3f8ecde3` | oui |
| `ola_rry` | `gig_control` | 32 | 4 | 1 | 3 | 3 | 6 | 8 | 10 791 | 10 786 | 273 | 86 379 | `b746c747f2a3` | oui |
| `ola_rry` | `hanako_control` | 33 | 5 | 2 | 3 | 3 | 8 | 9 | 10 842 | 10 837 | 273 | 97 629 | `3ccba5a048f9` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 4 | 1 | 3 | 3 | 6 | 8 | 11 331 | 11 326 | 273 | 90 699 | `1967fa1c6954` | oui |
| `ola_rry` | `ola_rrg` | 35 | 4 | 1 | 3 | 3 | 6 | 8 | 10 920 | 10 915 | 273 | 87 411 | `a6eadc182d37` | oui |
| `ola_rry` | `ola_rry` | 36 | 4 | 1 | 3 | 3 | 6 | 8 | 10 914 | 10 909 | 273 | 87 363 | `a9f0a148e789` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 4 | 1 | 3 | 3 | 6 | 8 | 11 009 | 11 004 | 273 | 88 123 | `ba7b70339598` | oui |
| `ola_rry` | `relic_smasher` | 38 | 4 | 1 | 3 | 3 | 6 | 8 | 11 192 | 11 187 | 273 | 89 587 | `7ae96d274a66` | oui |
| `ola_rry` | `yyr` | 39 | 4 | 1 | 3 | 3 | 6 | 8 | 11 012 | 11 007 | 273 | 88 147 | `11967335416d` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 4 | 1 | 3 | 3 | 6 | 8 | 10 886 | 10 881 | 273 | 87 139 | `d54042e17588` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 4 | 1 | 3 | 3 | 6 | 8 | 10 937 | 10 932 | 273 | 87 547 | `a53300a425b3` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 5 | 2 | 3 | 3 | 8 | 9 | 11 426 | 11 421 | 273 | 102 885 | `680245ce411a` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 4 | 1 | 3 | 3 | 6 | 8 | 11 015 | 11 010 | 273 | 88 171 | `b45c4954b550` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 5 | 2 | 3 | 3 | 8 | 9 | 11 009 | 11 004 | 273 | 99 132 | `50f4b03ce1f1` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 4 | 1 | 3 | 3 | 6 | 8 | 11 104 | 11 099 | 273 | 88 883 | `fd227f327de0` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 5 | 2 | 3 | 3 | 8 | 9 | 11 287 | 11 282 | 273 | 101 634 | `fb03ae1be169` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 4 | 1 | 3 | 3 | 6 | 8 | 11 107 | 11 102 | 273 | 88 907 | `fa9a861a1298` | oui |
| `relic_smasher` | `gig_control` | 48 | 4 | 1 | 3 | 3 | 6 | 8 | 11 069 | 11 064 | 273 | 88 603 | `2d02657bbc23` | oui |
| `relic_smasher` | `hanako_control` | 49 | 4 | 1 | 3 | 3 | 6 | 8 | 11 120 | 11 115 | 273 | 89 011 | `61e07e46ac8d` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 4 | 1 | 3 | 3 | 6 | 8 | 11 609 | 11 604 | 273 | 92 923 | `b131fb4eb327` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 5 | 2 | 3 | 3 | 8 | 9 | 11 198 | 11 193 | 273 | 100 833 | `9e8ee8513d9c` | oui |
| `relic_smasher` | `ola_rry` | 52 | 4 | 1 | 3 | 3 | 6 | 8 | 11 192 | 11 187 | 273 | 89 587 | `67184945edad` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 4 | 1 | 3 | 3 | 6 | 8 | 11 287 | 11 282 | 273 | 90 347 | `d748494bd911` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 4 | 1 | 3 | 3 | 6 | 8 | 11 470 | 11 465 | 273 | 91 811 | `dd6795ca3418` | oui |
| `relic_smasher` | `yyr` | 55 | 4 | 1 | 3 | 3 | 6 | 8 | 11 290 | 11 285 | 273 | 90 371 | `04eb418eca38` | oui |
| `yyr` | `gig_control` | 56 | 4 | 1 | 3 | 3 | 6 | 8 | 10 889 | 10 884 | 273 | 87 163 | `6da786310a5d` | oui |
| `yyr` | `hanako_control` | 57 | 4 | 1 | 3 | 3 | 6 | 8 | 10 940 | 10 935 | 273 | 87 571 | `f971daf8dee9` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 4 | 1 | 3 | 3 | 6 | 8 | 11 429 | 11 424 | 273 | 91 483 | `96bb148dac91` | oui |
| `yyr` | `ola_rrg` | 59 | 4 | 1 | 3 | 3 | 6 | 8 | 11 018 | 11 013 | 273 | 88 195 | `400d48f551ca` | oui |
| `yyr` | `ola_rry` | 60 | 4 | 1 | 3 | 3 | 6 | 8 | 11 012 | 11 007 | 273 | 88 147 | `9b62ddd811d2` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 4 | 1 | 3 | 3 | 6 | 8 | 11 107 | 11 102 | 273 | 88 907 | `1b83532ea39e` | oui |
| `yyr` | `relic_smasher` | 62 | 4 | 1 | 3 | 3 | 6 | 8 | 11 290 | 11 285 | 273 | 90 371 | `76adef2ed827` | oui |
| `yyr` | `yyr` | 63 | 4 | 1 | 3 | 3 | 6 | 8 | 11 110 | 11 105 | 273 | 88 931 | `651e8182fca2` | oui |

<a id="partie-entiere"></a>
# La partie entière mesurée — palier B

Les mêmes paires et les mêmes graines que la mise en place ([`SetupCampaign`](../../Game/Measure/SetupCampaign.php#les-parties)), puis `baseline` contre `baseline` jusqu'à une fin, les effets que le moteur exécute résolus, les autres sautés (ADR 0692). Ce que chaque colonne compte : [`GameRun`](../../Game/Measure/GameRun.php#les-mesures) ; le rejeu à l'octet et la borne de 200 tours : [`GameMeasure`](../../Game/Measure/GameMeasure.php#le-rejeu).

**Parties : 64, toutes finies. Rejeu à l'octet : 64 sur 64.** Empreinte : `d1d892985618889a44e4261aa2e7ccb5f7f4219970e543c8e1ce55ca09716eb6`.

<a id="issues"></a>
## Les issues

| Cause | Règle | Siège 0 | Siège 1 | Égalité | Total |
|---|---|---:|---:|---:|---:|
| `seven_gigs` | 1.10 | 22 | 15 | 0 | 37 |
| `overtime` | 1.11 | 10 | 17 | 0 | 27 |
| `empty_deck` | 1.14 | 0 | 0 | 0 | 0 |
| `concession` | 1.16 | 0 | 0 | 0 | 0 |

Le premier joueur (7.5.2) gagne **36 parties sur 64** ; le siège 0 joue premier dans 40.

<a id="durees"></a>
## Les durées

| Mesure | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| tour de fin | 9 | 13 | 15 | 829 |
| faits (réponses acceptées) | 64 | 134 | 220 | 8 705 |
| pas imposés | 125 | 256,5 | 440 | 16 787 |
| Gigs volés au combat | 3 | 14 | 36 | 974 |
| Gigs volés par un effet | 0 | 0 | 0 | 0 |
| dés touchés par un effet | 0 | 5 | 29 | 411 |
| effets sautés | 0 | 2 | 7 | 157 |
| effets exécutés | 2 | 18,5 | 38 | 1 183 |
| remplacements appliqués | 0 | 0 | 0 | 0 |
| attaques en Lag (Adrenaline, Go Solo) | 0 | 0 | 2 | 10 |
| état final (octets) | 10 740 | 11 120 | 11 900 | 714 112 |
| suite des faits (octets) | 6 796 | 14 193 | 23 653 | 921 741 |

<a id="actions"></a>
## Les actions et les pas de l'attaque

| Action ou pas | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| `go_first` | 1 | 1 | 1 | 64 |
| `go_second` | 0 | 0 | 0 | 0 |
| `keep_hand` | 2 | 2 | 2 | 128 |
| `use_mulligan` | 0 | 0 | 0 | 0 |
| `roll_gig` | 8 | 12 | 12 | 729 |
| `sell_for_turn` | 8 | 12 | 15 | 744 |
| `call_legend` | 6 | 6 | 6 | 384 |
| `play_unit` | 3 | 9 | 14 | 547 |
| `play_gear` | 0 | 1 | 10 | 122 |
| `play_program` | 0 | 3 | 9 | 230 |
| `play_legend` | 0 | 1 | 3 | 78 |
| `attack` | 3 | 17 | 36 | 1 118 |
| `pass_turn` | 8 | 12 | 14 | 786 |
| `activate` | 0 | 2 | 11 | 171 |
| `go_solo` | 0 | 0 | 0 | 0 |
| `react_call_legend` | 0 | 0 | 0 | 0 |
| `end_react_step` | 3 | 17 | 36 | 1 118 |
| `block` | 0 | 0 | 0 | 0 |
| `react_play_program` | 0 | 0 | 0 | 0 |
| `react_activate` | 0 | 0 | 0 | 0 |
| `steal_gig` | 3 | 14 | 36 | 974 |
| `apply_effect` | 0 | 3 | 8 | 176 |
| `decline_effect` | 0 | 0 | 0 | 0 |
| `choose_targets` | 0 | 14 | 40 | 1 002 |
| `choose_no_target` | 0 | 0 | 0 | 0 |
| `choose_option` | 0 | 0 | 2 | 27 |
| `choose_number` | 0 | 2 | 23 | 251 |
| `resolve_effect` | 0 | 0 | 9 | 56 |
| pas `open_react_step` | 3 | 17 | 36 | 1 118 |
| pas `fight` | 0 | 0 | 2 | 15 |
| pas `open_steal_step` | 3 | 14 | 36 | 961 |
| pas `steal` | 3 | 17 | 36 | 1 103 |
| pas `begin_overtime` | 0 | 0 | 1 | 27 |

<a id="effets-sautes"></a>
## Les effets sautés, par genre

| Genre | Règle | Effets sautés | Parties | Cartes |
|---|---|---:|---:|---:|
| `call` | 11.14.1.4 | 16 | 15 | 1 |
| `play` | 11.24.1 | 40 | 25 | 3 |
| `program` | 4.14 | 74 | 40 | 9 |
| `equip` | 11.9.4 | 0 | 0 | 0 |
| `attack` | 11.25.2 | 0 | 0 | 0 |
| `fight` | 11.4.2.2.1 | 0 | 0 | 0 |
| `defeated` | 11.23.2 | 0 | 0 | 0 |
| `steal` | 11.5.1.7 | 0 | 0 | 0 |
| `spend` | 3.6 | 27 | 11 | 1 |
| `adjust` | 6.4 | 0 | 0 | 0 |
| `use` | 11.28.3 | 0 | 0 | 0 |
| `start_of_turn` | 8.6.2.2 | 0 | 0 | 0 |
| `end_of_turn` | 8.16.1 | 0 | 0 | 0 |

<a id="effets-sautes-par-carte"></a>
## Les effets sautés, par carte

Toutes les cartes dont un effet a été sauté, de la plus sautée à la moins sautée : le backlog du palier C.

| Carte | Effets sautés | Par genre |
|---|---:|---|
| `arasaka-emergency-radioport` | 27 | `spend` 27 |
| `lizzy-wizzy-delicate-weapon` | 22 | `play` 22 |
| `synapse-burnout` | 22 | `program` 22 |
| `muamar-reyes-el-capita-n` | 16 | `call` 16 |
| `memory-relapse` | 13 | `program` 13 |
| `bootleg-black-sapphire-show` | 11 | `program` 11 |
| `mox-inciters` | 11 | `play` 11 |
| `the-heist` | 10 | `program` 10 |
| `yorinobu-arasaka-steel-dragon` | 7 | `play` 7 |
| `nocturne-op55-n1` | 5 | `program` 5 |
| `reboot-optics` | 5 | `program` 5 |
| `cyberpsychosis` | 4 | `program` 4 |
| `safety-override` | 3 | `program` 3 |
| `chrome-reverie` | 1 | `program` 1 |

<a id="effets-executes"></a>
## Les effets exécutés, par carte

Les effets résolus jusqu'au bout (E8/2.12, le pas `finish_effect`) : **1183**, contre **157** sautés.

| Carte | Effets exécutés |
|---|---:|
| `6th-street-recruits` | 53 |
| `adam-smasher-ender-of-legends` | 15 |
| `afterparty-at-lizzie-s` | 10 |
| `all-is-lost` | 5 |
| `bonnie-and-clyde` | 12 |
| `bootleg-black-sapphire-show` | 11 |
| `caliber-totentanz-s-top-dog` | 8 |
| `carnage-at-the-colosseum` | 2 |
| `dexter-deshawn-one-last-chance` | 89 |
| `dum-dum-maelstrom-triggerman` | 46 |
| `floor-it` | 4 |
| `hanako-arasaka-daughter-of-the-emperor` | 232 |
| `hanako-arasaka-in-a-gilded-cage` | 12 |
| `heywood-ripperdoc` | 6 |
| `industrial-assembly` | 24 |
| `jackie-welles-ride-or-die-choom` | 4 |
| `judy-a-lvarez-nothing-to-doubt` | 2 |
| `les-e-le-mens` | 1 |
| `live-with-the-aftermath` | 27 |
| `maman-brigitte-spirit-of-death` | 28 |
| `maxtac-av` | 27 |
| `maxtac-squadron` | 39 |
| `meredith-stout-stone-cold-corpo` | 27 |
| `minotaur` | 1 |
| `modded-kusanagi` | 3 |
| `muamar-reyes-el-capita-n` | 36 |
| `offduty-malfini` | 5 |
| `over-the-edge` | 7 |
| `padre-man-of-the-cross` | 16 |
| `peace-offering` | 30 |
| `pepe-najarro-working-doubles` | 83 |
| `placide-voodoo-sentinel` | 2 |
| `pyramid-song` | 13 |
| `rita-wheeler-no-stupid-questions` | 19 |
| `river-ward-detective-on-the-hunt` | 21 |
| `rogue-amendiares-preem-solo` | 15 |
| `rogue-amendiares-queen-of-the-afterlife` | 10 |
| `royce-don-t-call-me-simon` | 4 |
| `sandayu-oda-hanako-s-guardian` | 8 |
| `sandevistan` | 5 |
| `sketchy-ripper` | 42 |
| `take-control` | 9 |
| `tetratronic-rippler` | 3 |
| `three-mouths-one-desire` | 6 |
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
| `gig_control` | `gig_control` | 0 | 1 | 0 | `overtime` | 14 | 201 | 389 | 25 | 1 | 1 | 10 740 | `cfbab83241c5` | oui |
| `gig_control` | `hanako_control` | 1 | 0 | 0 | `seven_gigs` | 13 | 136 | 314 | 9 | 0 | 1 | 10 782 | `e7ce78d14fa7` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 1 | 0 | `seven_gigs` | 10 | 78 | 160 | 7 | 1 | 2 | 11 265 | `e759f12865ff` | oui |
| `gig_control` | `ola_rrg` | 3 | 0 | 1 | `seven_gigs` | 14 | 120 | 245 | 11 | 1 | 5 | 10 857 | `8b733d5cc921` | oui |
| `gig_control` | `ola_rry` | 4 | 1 | 1 | `seven_gigs` | 13 | 135 | 256 | 17 | 1 | 1 | 10 855 | `9e89d9131700` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 0 | 0 | `seven_gigs` | 13 | 124 | 257 | 9 | 1 | 2 | 10 948 | `5aa476cbcff8` | oui |
| `gig_control` | `relic_smasher` | 6 | 1 | 0 | `overtime` | 14 | 163 | 317 | 22 | 1 | 3 | 11 134 | `0a138f64958f` | oui |
| `gig_control` | `yyr` | 7 | 1 | 1 | `seven_gigs` | 11 | 96 | 212 | 7 | 1 | 0 | 10 953 | `07a4e3d9676c` | oui |
| `hanako_control` | `gig_control` | 8 | 0 | 1 | `overtime` | 14 | 185 | 364 | 24 | 1 | 2 | 10 786 | `09d264c1411f` | oui |
| `hanako_control` | `hanako_control` | 9 | 1 | 0 | `overtime` | 14 | 209 | 379 | 35 | 0 | 6 | 10 844 | `29c37ecd7e60` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 0 | 0 | `seven_gigs` | 13 | 132 | 253 | 17 | 0 | 4 | 11 316 | `96a9522b2a07` | oui |
| `hanako_control` | `ola_rrg` | 11 | 0 | 1 | `seven_gigs` | 12 | 88 | 203 | 6 | 0 | 2 | 10 903 | `d272ef2dd345` | oui |
| `hanako_control` | `ola_rry` | 12 | 0 | 0 | `seven_gigs` | 11 | 103 | 204 | 9 | 2 | 1 | 10 902 | `bca46eba656a` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 0 | 1 | `overtime` | 14 | 154 | 306 | 15 | 0 | 1 | 11 005 | `7bb0495bc887` | oui |
| `hanako_control` | `relic_smasher` | 14 | 0 | 1 | `overtime` | 14 | 143 | 304 | 23 | 0 | 1 | 11 188 | `b212de77a0b4` | oui |
| `hanako_control` | `yyr` | 15 | 0 | 0 | `seven_gigs` | 11 | 97 | 180 | 9 | 0 | 6 | 11 015 | `1da73e9c948d` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 0 | 0 | `seven_gigs` | 11 | 108 | 231 | 8 | 1 | 1 | 11 259 | `885790626b9c` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 0 | 1 | `overtime` | 14 | 149 | 289 | 23 | 0 | 3 | 11 326 | `c905394ebaee` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 0 | 1 | `overtime` | 14 | 126 | 256 | 16 | 0 | 2 | 11 900 | `6a5d2c43eb1a` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 1 | 0 | `overtime` | 14 | 181 | 305 | 36 | 0 | 3 | 11 509 | `9462696ff2e9` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 0 | 0 | `seven_gigs` | 13 | 107 | 204 | 13 | 0 | 2 | 11 399 | `9a41c4e91d55` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 0 | 1 | `overtime` | 14 | 171 | 317 | 25 | 0 | 3 | 11 498 | `86b846499eac` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 1 | 0 | `seven_gigs` | 12 | 103 | 179 | 14 | 1 | 3 | 11 681 | `67269b7e0289` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 0 | 1 | `seven_gigs` | 12 | 88 | 170 | 4 | 0 | 2 | 11 482 | `83b8d10ede3f` | oui |
| `ola_rrg` | `gig_control` | 24 | 0 | 0 | `seven_gigs` | 13 | 145 | 264 | 19 | 0 | 3 | 10 877 | `b1fa52e49dc1` | oui |
| `ola_rrg` | `hanako_control` | 25 | 0 | 1 | `seven_gigs` | 12 | 95 | 182 | 9 | 0 | 4 | 10 904 | `9b5edc04984e` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 0 | 0 | `overtime` | 15 | 145 | 247 | 21 | 0 | 5 | 11 396 | `950819e5e62b` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 0 | 0 | `seven_gigs` | 11 | 79 | 176 | 4 | 0 | 2 | 10 972 | `7a7c494613f5` | oui |
| `ola_rrg` | `ola_rry` | 28 | 1 | 1 | `overtime` | 14 | 144 | 259 | 24 | 0 | 2 | 10 978 | `75d625797e58` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 1 | 0 | `overtime` | 14 | 186 | 336 | 26 | 0 | 2 | 11 091 | `6e2316a6cb21` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 1 | 1 | `seven_gigs` | 13 | 105 | 200 | 7 | 0 | 5 | 11 250 | `d73205fe046c` | oui |
| `ola_rrg` | `yyr` | 31 | 1 | 0 | `seven_gigs` | 14 | 120 | 223 | 11 | 0 | 4 | 11 094 | `561b655c17ce` | oui |
| `ola_rry` | `gig_control` | 32 | 0 | 1 | `overtime` | 14 | 160 | 313 | 21 | 1 | 2 | 10 858 | `1cc49d250713` | oui |
| `ola_rry` | `hanako_control` | 33 | 1 | 1 | `overtime` | 14 | 180 | 335 | 29 | 0 | 2 | 10 914 | `4dffd3939f8c` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 0 | 0 | `seven_gigs` | 11 | 93 | 193 | 10 | 0 | 1 | 11 386 | `b03c00311c2b` | oui |
| `ola_rry` | `ola_rrg` | 35 | 0 | 0 | `overtime` | 15 | 153 | 288 | 23 | 0 | 1 | 10 975 | `112a59d29e95` | oui |
| `ola_rry` | `ola_rry` | 36 | 1 | 0 | `seven_gigs` | 14 | 133 | 240 | 21 | 0 | 0 | 10 983 | `98308a7998b8` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 1 | 1 | `overtime` | 15 | 144 | 282 | 17 | 0 | 0 | 11 063 | `86aacb6b2a6c` | oui |
| `ola_rry` | `relic_smasher` | 38 | 1 | 1 | `seven_gigs` | 11 | 71 | 129 | 7 | 1 | 1 | 11 249 | `a7277dd27182` | oui |
| `ola_rry` | `yyr` | 39 | 0 | 0 | `seven_gigs` | 13 | 137 | 248 | 14 | 0 | 4 | 11 091 | `a40880484730` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 1 | 1 | `overtime` | 15 | 206 | 401 | 25 | 0 | 4 | 10 955 | `3729e526a99b` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 1 | 1 | `seven_gigs` | 9 | 64 | 125 | 3 | 0 | 1 | 10 990 | `d84242c50545` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 1 | 1 | `overtime` | 14 | 169 | 324 | 24 | 0 | 1 | 11 488 | `2855490f39c3` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 0 | 0 | `seven_gigs` | 11 | 82 | 161 | 5 | 0 | 0 | 11 084 | `8efdf3f3dc0c` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 0 | 1 | `overtime` | 14 | 164 | 309 | 14 | 0 | 1 | 11 074 | `f65c3b50e9e1` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 1 | 1 | `overtime` | 15 | 203 | 387 | 29 | 0 | 3 | 11 163 | `0658d538ffaf` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 0 | 0 | `overtime` | 15 | 180 | 337 | 23 | 0 | 3 | 11 374 | `730fd971b327` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 1 | 1 | `overtime` | 14 | 220 | 440 | 19 | 0 | 2 | 11 187 | `b20ef340a306` | oui |
| `relic_smasher` | `gig_control` | 48 | 0 | 0 | `seven_gigs` | 13 | 131 | 267 | 11 | 0 | 2 | 11 144 | `d899a0d4919d` | oui |
| `relic_smasher` | `hanako_control` | 49 | 1 | 1 | `seven_gigs` | 11 | 109 | 220 | 8 | 0 | 3 | 11 184 | `0e26dbf8d8a6` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 0 | 0 | `seven_gigs` | 11 | 71 | 137 | 4 | 0 | 2 | 11 667 | `4a00ef3fd6cc` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 0 | 1 | `seven_gigs` | 12 | 98 | 197 | 6 | 0 | 7 | 11 256 | `79fb210eb505` | oui |
| `relic_smasher` | `ola_rry` | 52 | 0 | 1 | `seven_gigs` | 12 | 79 | 164 | 4 | 0 | 4 | 11 241 | `98dabaf82973` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 0 | 0 | `overtime` | 14 | 194 | 334 | 29 | 0 | 2 | 11 371 | `2597c8f579eb` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 0 | 0 | `seven_gigs` | 13 | 133 | 225 | 11 | 0 | 5 | 11 546 | `419cb4f21cc7` | oui |
| `relic_smasher` | `yyr` | 55 | 0 | 1 | `overtime` | 14 | 176 | 334 | 17 | 0 | 2 | 11 348 | `24748705b042` | oui |
| `yyr` | `gig_control` | 56 | 0 | 1 | `overtime` | 14 | 179 | 378 | 15 | 0 | 1 | 10 969 | `583a49e3c975` | oui |
| `yyr` | `hanako_control` | 57 | 1 | 1 | `seven_gigs` | 11 | 105 | 190 | 8 | 0 | 6 | 11 018 | `6b15e982348d` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 0 | 1 | `seven_gigs` | 12 | 117 | 202 | 15 | 1 | 1 | 11 497 | `e1af2ce05ad9` | oui |
| `yyr` | `ola_rrg` | 59 | 0 | 0 | `seven_gigs` | 13 | 143 | 269 | 13 | 0 | 0 | 11 106 | `0bbce4e731b6` | oui |
| `yyr` | `ola_rry` | 60 | 0 | 0 | `seven_gigs` | 11 | 90 | 204 | 3 | 0 | 0 | 11 060 | `200e5106f345` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 0 | 1 | `seven_gigs` | 12 | 132 | 260 | 8 | 0 | 3 | 11 181 | `18563290c767` | oui |
| `yyr` | `relic_smasher` | 62 | 1 | 0 | `overtime` | 14 | 215 | 402 | 23 | 0 | 5 | 11 377 | `1290504903ba` | oui |
| `yyr` | `yyr` | 63 | 0 | 0 | `seven_gigs` | 13 | 158 | 311 | 10 | 0 | 4 | 11 204 | `0f6ff0e0121b` | oui |
