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

**Parties : 64, toutes finies. Rejeu à l'octet : 64 sur 64.** Empreinte : `5c2d98a8516be4698f4d9e7c4b8bc1e313c55de16288aec4089af3b96dda64bd`.

<a id="issues"></a>
## Les issues

| Cause | Règle | Siège 0 | Siège 1 | Égalité | Total |
|---|---|---:|---:|---:|---:|
| `seven_gigs` | 1.10 | 22 | 16 | 0 | 38 |
| `overtime` | 1.11 | 9 | 17 | 0 | 26 |
| `empty_deck` | 1.14 | 0 | 0 | 0 | 0 |
| `concession` | 1.16 | 0 | 0 | 0 | 0 |

Le premier joueur (7.5.2) gagne **33 parties sur 64** ; le siège 0 joue premier dans 40.

<a id="durees"></a>
## Les durées

| Mesure | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| tour de fin | 9 | 13,5 | 15 | 834 |
| faits (réponses acceptées) | 72 | 136 | 220 | 8 698 |
| pas imposés | 135 | 266 | 440 | 17 177 |
| Gigs volés au combat | 3 | 14 | 36 | 945 |
| Gigs volés par un effet | 0 | 0 | 0 | 0 |
| dés touchés par un effet | 0 | 5 | 29 | 425 |
| effets sautés | 0 | 1 | 7 | 90 |
| effets exécutés | 3 | 19 | 39 | 1 273 |
| remplacements appliqués | 0 | 0 | 0 | 0 |
| attaques en Lag (Adrenaline, Go Solo) | 0 | 0 | 2 | 11 |
| état final (octets) | 10 740 | 11 154,5 | 11 900 | 715 688 |
| suite des faits (octets) | 7 453 | 14 481,5 | 23 653 | 921 735 |

<a id="actions"></a>
## Les actions et les pas de l'attaque

| Action ou pas | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| `go_first` | 1 | 1 | 1 | 64 |
| `go_second` | 0 | 0 | 0 | 0 |
| `keep_hand` | 2 | 2 | 2 | 128 |
| `use_mulligan` | 0 | 0 | 0 | 0 |
| `roll_gig` | 8 | 12 | 12 | 734 |
| `sell_for_turn` | 8 | 12 | 15 | 747 |
| `call_legend` | 6 | 6 | 6 | 384 |
| `play_unit` | 3 | 9 | 12 | 552 |
| `play_gear` | 0 | 1 | 10 | 121 |
| `play_program` | 0 | 3 | 9 | 233 |
| `play_legend` | 0 | 1 | 2 | 75 |
| `attack` | 3 | 16,5 | 36 | 1 087 |
| `pass_turn` | 8 | 12,5 | 14 | 792 |
| `activate` | 0 | 2 | 11 | 176 |
| `go_solo` | 0 | 0 | 0 | 0 |
| `react_call_legend` | 0 | 0 | 0 | 0 |
| `end_react_step` | 3 | 16,5 | 36 | 1 087 |
| `block` | 0 | 0 | 0 | 0 |
| `react_play_program` | 0 | 0 | 0 | 0 |
| `react_activate` | 0 | 0 | 0 | 0 |
| `steal_gig` | 3 | 14 | 36 | 945 |
| `apply_effect` | 0 | 2,5 | 8 | 178 |
| `decline_effect` | 0 | 0 | 0 | 0 |
| `choose_targets` | 0 | 16 | 41 | 1 047 |
| `choose_no_target` | 0 | 0 | 0 | 0 |
| `choose_option` | 0 | 1 | 2 | 41 |
| `choose_number` | 0 | 2 | 23 | 251 |
| `resolve_effect` | 0 | 0 | 9 | 56 |
| pas `open_react_step` | 3 | 16,5 | 36 | 1 087 |
| pas `fight` | 0 | 0 | 1 | 14 |
| pas `open_steal_step` | 3 | 14 | 36 | 933 |
| pas `steal` | 3 | 16 | 36 | 1 073 |
| pas `begin_overtime` | 0 | 0 | 1 | 26 |

<a id="effets-sautes"></a>
## Les effets sautés, par genre

| Genre | Règle | Effets sautés | Parties | Cartes |
|---|---|---:|---:|---:|
| `call` | 11.14.1.4 | 0 | 0 | 0 |
| `play` | 11.24.1 | 23 | 17 | 1 |
| `program` | 4.14 | 39 | 22 | 6 |
| `equip` | 11.9.4 | 0 | 0 | 0 |
| `attack` | 11.25.2 | 0 | 0 | 0 |
| `fight` | 11.4.2.2.1 | 0 | 0 | 0 |
| `defeated` | 11.23.2 | 0 | 0 | 0 |
| `steal` | 11.5.1.7 | 0 | 0 | 0 |
| `spend` | 3.6 | 28 | 11 | 1 |
| `adjust` | 6.4 | 0 | 0 | 0 |
| `use` | 11.28.3 | 0 | 0 | 0 |
| `start_of_turn` | 8.6.2.2 | 0 | 0 | 0 |
| `end_of_turn` | 8.16.1 | 0 | 0 | 0 |

<a id="effets-sautes-par-carte"></a>
## Les effets sautés, par carte

Toutes les cartes dont un effet a été sauté, de la plus sautée à la moins sautée : le backlog du palier C.

| Carte | Effets sautés | Par genre |
|---|---:|---|
| `arasaka-emergency-radioport` | 28 | `spend` 28 |
| `lizzy-wizzy-delicate-weapon` | 23 | `play` 23 |
| `bootleg-black-sapphire-show` | 11 | `program` 11 |
| `the-heist` | 10 | `program` 10 |
| `nocturne-op55-n1` | 6 | `program` 6 |
| `reboot-optics` | 5 | `program` 5 |
| `cyberpsychosis` | 4 | `program` 4 |
| `safety-override` | 3 | `program` 3 |

<a id="effets-executes"></a>
## Les effets exécutés, par carte

Les effets résolus jusqu'au bout (E8/2.12, le pas `finish_effect`) : **1273**, contre **90** sautés.

| Carte | Effets exécutés |
|---|---:|
| `6th-street-recruits` | 55 |
| `adam-smasher-ender-of-legends` | 13 |
| `afterparty-at-lizzie-s` | 10 |
| `all-is-lost` | 5 |
| `bonnie-and-clyde` | 12 |
| `bootleg-black-sapphire-show` | 11 |
| `caliber-totentanz-s-top-dog` | 8 |
| `carnage-at-the-colosseum` | 4 |
| `chrome-reverie` | 3 |
| `dexter-deshawn-one-last-chance` | 89 |
| `dum-dum-maelstrom-triggerman` | 45 |
| `floor-it` | 3 |
| `hanako-arasaka-daughter-of-the-emperor` | 241 |
| `hanako-arasaka-in-a-gilded-cage` | 12 |
| `heywood-ripperdoc` | 6 |
| `industrial-assembly` | 24 |
| `jackie-welles-ride-or-die-choom` | 4 |
| `judy-a-lvarez-nothing-to-doubt` | 2 |
| `les-e-le-mens` | 2 |
| `live-with-the-aftermath` | 27 |
| `maelstrom-zealots` | 1 |
| `maman-brigitte-spirit-of-death` | 28 |
| `maxtac-av` | 28 |
| `maxtac-squadron` | 39 |
| `memory-relapse` | 13 |
| `meredith-stout-stone-cold-corpo` | 33 |
| `minotaur` | 1 |
| `modded-kusanagi` | 3 |
| `mox-inciters` | 11 |
| `muamar-reyes-el-capita-n` | 52 |
| `offduty-malfini` | 5 |
| `over-the-edge` | 8 |
| `padre-man-of-the-cross` | 16 |
| `peace-offering` | 30 |
| `pepe-najarro-working-doubles` | 88 |
| `placide-voodoo-sentinel` | 2 |
| `pyramid-song` | 12 |
| `rita-wheeler-no-stupid-questions` | 20 |
| `river-ward-detective-on-the-hunt` | 21 |
| `rogue-amendiares-preem-solo` | 15 |
| `rogue-amendiares-queen-of-the-afterlife` | 10 |
| `royce-don-t-call-me-simon` | 4 |
| `sandayu-oda-hanako-s-guardian` | 7 |
| `sandevistan` | 5 |
| `sketchy-ripper` | 42 |
| `synapse-burnout` | 21 |
| `take-control` | 9 |
| `tetratronic-rippler` | 3 |
| `three-mouths-one-desire` | 5 |
| `towerfall` | 1 |
| `trust-no-one` | 3 |
| `unlikely-bond` | 2 |
| `v-streetkid` | 32 |
| `viktor-vektor-sit-down-and-relax` | 32 |
| `yorinobu-arasaka-steel-dragon` | 6 |
| `zetatech-faceplate` | 89 |

<a id="parties"></a>
## Partie par partie

| Siège 0 | Siège 1 | Graine | Premier | Vainqueur | Cause | Tour | Faits | Pas | Gigs volés | Fights | Effets sautés | État final (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---|---:|---:|---:|---:|---:|---:|---:|---|---|
| `gig_control` | `gig_control` | 0 | 1 | 0 | `overtime` | 14 | 202 | 394 | 25 | 1 | 0 | 10 740 | `07fbcc4d95cb` | oui |
| `gig_control` | `hanako_control` | 1 | 0 | 0 | `seven_gigs` | 13 | 136 | 314 | 9 | 0 | 1 | 10 782 | `2fe31c1be731` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 1 | 0 | `seven_gigs` | 10 | 79 | 167 | 7 | 1 | 1 | 11 261 | `6553f1993e58` | oui |
| `gig_control` | `ola_rrg` | 3 | 0 | 1 | `seven_gigs` | 14 | 123 | 270 | 11 | 1 | 0 | 10 857 | `bb65a37d3e6e` | oui |
| `gig_control` | `ola_rry` | 4 | 1 | 1 | `seven_gigs` | 13 | 137 | 265 | 16 | 1 | 0 | 10 858 | `d9c26fcf7f0d` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 0 | 0 | `seven_gigs` | 13 | 126 | 267 | 9 | 1 | 0 | 10 948 | `f564a5f3d1b7` | oui |
| `gig_control` | `relic_smasher` | 6 | 1 | 0 | `overtime` | 14 | 166 | 333 | 22 | 1 | 0 | 11 134 | `e47fbf249d45` | oui |
| `gig_control` | `yyr` | 7 | 1 | 1 | `seven_gigs` | 11 | 96 | 212 | 7 | 1 | 0 | 10 953 | `07a4e3d9676c` | oui |
| `hanako_control` | `gig_control` | 8 | 0 | 1 | `overtime` | 14 | 178 | 364 | 22 | 1 | 0 | 11 027 | `6aaf9bb5382c` | oui |
| `hanako_control` | `hanako_control` | 9 | 1 | 0 | `overtime` | 14 | 175 | 349 | 23 | 0 | 5 | 10 844 | `117d5de6cf23` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 0 | 0 | `seven_gigs` | 13 | 125 | 252 | 15 | 0 | 3 | 11 564 | `d2f8633f0d02` | oui |
| `hanako_control` | `ola_rrg` | 11 | 0 | 1 | `seven_gigs` | 14 | 109 | 257 | 8 | 0 | 1 | 10 908 | `babbd6b68896` | oui |
| `hanako_control` | `ola_rry` | 12 | 0 | 1 | `overtime` | 14 | 156 | 319 | 18 | 0 | 1 | 11 161 | `2313bbe6a2ca` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 0 | 1 | `seven_gigs` | 14 | 136 | 278 | 11 | 0 | 1 | 11 013 | `85698ba5a692` | oui |
| `hanako_control` | `relic_smasher` | 14 | 0 | 1 | `overtime` | 14 | 144 | 310 | 23 | 0 | 0 | 11 188 | `8f70f3287731` | oui |
| `hanako_control` | `yyr` | 15 | 0 | 0 | `seven_gigs` | 13 | 120 | 225 | 12 | 0 | 7 | 11 020 | `7b1e1e880ce6` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 0 | 0 | `seven_gigs` | 11 | 109 | 236 | 8 | 1 | 0 | 11 259 | `5de2b272aa1b` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 0 | 1 | `overtime` | 14 | 143 | 286 | 21 | 0 | 2 | 11 392 | `5d5565f139d0` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 0 | 1 | `overtime` | 14 | 126 | 260 | 16 | 0 | 1 | 11 900 | `87dc158fa873` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 1 | 0 | `overtime` | 14 | 181 | 309 | 36 | 0 | 2 | 11 509 | `f2a1ab5ae14b` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 0 | 0 | `seven_gigs` | 13 | 108 | 213 | 13 | 0 | 0 | 11 399 | `514e61887cc1` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 0 | 1 | `overtime` | 14 | 171 | 317 | 25 | 0 | 3 | 11 498 | `86b846499eac` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 1 | 0 | `seven_gigs` | 12 | 104 | 189 | 14 | 1 | 1 | 11 681 | `57e4630aae95` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 0 | 1 | `seven_gigs` | 12 | 88 | 170 | 4 | 0 | 2 | 11 482 | `83b8d10ede3f` | oui |
| `ola_rrg` | `gig_control` | 24 | 0 | 0 | `seven_gigs` | 13 | 146 | 279 | 19 | 0 | 0 | 10 877 | `b2ba0e9336e8` | oui |
| `ola_rrg` | `hanako_control` | 25 | 0 | 1 | `seven_gigs` | 12 | 92 | 198 | 8 | 0 | 0 | 11 148 | `6d25abe009e8` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 0 | 0 | `overtime` | 15 | 146 | 261 | 21 | 0 | 2 | 11 397 | `4b5ce8d09ab7` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 0 | 0 | `seven_gigs` | 11 | 79 | 184 | 4 | 0 | 0 | 10 972 | `109bf13b42cd` | oui |
| `ola_rrg` | `ola_rry` | 28 | 1 | 1 | `overtime` | 14 | 144 | 259 | 24 | 0 | 2 | 10 978 | `75d625797e58` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 1 | 0 | `overtime` | 14 | 185 | 345 | 26 | 0 | 0 | 11 091 | `3022f312385a` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 1 | 1 | `seven_gigs` | 13 | 106 | 210 | 7 | 0 | 3 | 11 250 | `9c99987e38af` | oui |
| `ola_rrg` | `yyr` | 31 | 1 | 0 | `seven_gigs` | 14 | 120 | 228 | 11 | 0 | 3 | 11 094 | `eb6dbb3b1154` | oui |
| `ola_rry` | `gig_control` | 32 | 0 | 1 | `overtime` | 14 | 161 | 323 | 21 | 1 | 0 | 10 858 | `c19d9f013269` | oui |
| `ola_rry` | `hanako_control` | 33 | 1 | 0 | `seven_gigs` | 14 | 150 | 301 | 21 | 0 | 1 | 10 921 | `83bb570bb49a` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 0 | 0 | `seven_gigs` | 11 | 93 | 193 | 10 | 0 | 1 | 11 386 | `b03c00311c2b` | oui |
| `ola_rry` | `ola_rrg` | 35 | 0 | 1 | `overtime` | 14 | 148 | 284 | 21 | 1 | 0 | 10 980 | `44ae2d48765e` | oui |
| `ola_rry` | `ola_rry` | 36 | 1 | 0 | `seven_gigs` | 14 | 133 | 240 | 21 | 0 | 0 | 10 983 | `98308a7998b8` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 1 | 1 | `overtime` | 15 | 144 | 282 | 17 | 0 | 0 | 11 063 | `86aacb6b2a6c` | oui |
| `ola_rry` | `relic_smasher` | 38 | 1 | 1 | `seven_gigs` | 11 | 72 | 135 | 7 | 1 | 0 | 11 249 | `6bcb8f1ce1bc` | oui |
| `ola_rry` | `yyr` | 39 | 0 | 0 | `seven_gigs` | 13 | 137 | 248 | 14 | 0 | 4 | 11 091 | `a40880484730` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 1 | 1 | `overtime` | 14 | 199 | 392 | 23 | 0 | 2 | 10 957 | `2c5ea1b01297` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 1 | 1 | `seven_gigs` | 11 | 76 | 158 | 3 | 0 | 2 | 11 001 | `acb4fa3f7d9e` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 1 | 1 | `overtime` | 14 | 170 | 329 | 24 | 0 | 0 | 11 488 | `2d6b7049c337` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 0 | 0 | `seven_gigs` | 11 | 82 | 161 | 5 | 0 | 0 | 11 084 | `8efdf3f3dc0c` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 0 | 1 | `overtime` | 14 | 164 | 309 | 14 | 0 | 1 | 11 074 | `f65c3b50e9e1` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 1 | 1 | `overtime` | 15 | 203 | 387 | 29 | 0 | 3 | 11 163 | `0658d538ffaf` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 0 | 0 | `overtime` | 15 | 181 | 343 | 23 | 0 | 2 | 11 374 | `2effbc34db3e` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 1 | 1 | `overtime` | 14 | 220 | 440 | 19 | 0 | 2 | 11 187 | `b20ef340a306` | oui |
| `relic_smasher` | `gig_control` | 48 | 0 | 0 | `seven_gigs` | 13 | 133 | 278 | 11 | 0 | 0 | 11 144 | `0317fde643ec` | oui |
| `relic_smasher` | `hanako_control` | 49 | 1 | 1 | `seven_gigs` | 9 | 80 | 174 | 3 | 0 | 1 | 11 421 | `3ef2ab691055` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 0 | 0 | `seven_gigs` | 11 | 72 | 143 | 4 | 0 | 1 | 11 667 | `ef50316a138b` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 0 | 1 | `seven_gigs` | 12 | 101 | 218 | 6 | 0 | 5 | 11 252 | `3912d2bacd3a` | oui |
| `relic_smasher` | `ola_rry` | 52 | 0 | 1 | `seven_gigs` | 12 | 80 | 170 | 4 | 0 | 3 | 11 242 | `12cd5bb34ff9` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 0 | 0 | `overtime` | 14 | 195 | 340 | 29 | 0 | 1 | 11 371 | `d51eca116283` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 0 | 0 | `seven_gigs` | 13 | 135 | 237 | 11 | 0 | 3 | 11 546 | `2cc98732a51e` | oui |
| `relic_smasher` | `yyr` | 55 | 0 | 1 | `overtime` | 14 | 177 | 340 | 17 | 0 | 1 | 11 348 | `0e8df4ace353` | oui |
| `yyr` | `gig_control` | 56 | 0 | 1 | `overtime` | 14 | 180 | 383 | 15 | 0 | 0 | 10 969 | `704d67792987` | oui |
| `yyr` | `hanako_control` | 57 | 1 | 1 | `seven_gigs` | 11 | 100 | 191 | 6 | 0 | 5 | 11 259 | `ff3517f1765e` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 0 | 1 | `seven_gigs` | 12 | 117 | 206 | 15 | 1 | 0 | 11 497 | `d84088ee5412` | oui |
| `yyr` | `ola_rrg` | 59 | 0 | 0 | `seven_gigs` | 13 | 143 | 269 | 13 | 0 | 0 | 11 106 | `0bbce4e731b6` | oui |
| `yyr` | `ola_rry` | 60 | 0 | 0 | `seven_gigs` | 11 | 90 | 204 | 3 | 0 | 0 | 11 060 | `200e5106f345` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 0 | 1 | `seven_gigs` | 12 | 132 | 260 | 8 | 0 | 3 | 11 181 | `18563290c767` | oui |
| `yyr` | `relic_smasher` | 62 | 1 | 0 | `overtime` | 14 | 216 | 408 | 23 | 0 | 4 | 11 377 | `e1ad212fbfaf` | oui |
| `yyr` | `yyr` | 63 | 0 | 0 | `seven_gigs` | 13 | 158 | 311 | 10 | 0 | 4 | 11 204 | `0f6ff0e0121b` | oui |
