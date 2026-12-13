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

**Parties : 64, toutes finies. Rejeu à l'octet : 64 sur 64.** Empreinte : `ff74b1bd3d23f42b4ff9a4f3c8596ed2e11e77e0fabb0f6768b6e1528e58aa85`.

<a id="issues"></a>
## Les issues

| Cause | Règle | Siège 0 | Siège 1 | Égalité | Total |
|---|---|---:|---:|---:|---:|
| `seven_gigs` | 1.10 | 23 | 12 | 0 | 35 |
| `overtime` | 1.11 | 14 | 15 | 0 | 29 |
| `empty_deck` | 1.14 | 0 | 0 | 0 | 0 |
| `concession` | 1.16 | 0 | 0 | 0 | 0 |

Le premier joueur (7.5.2) gagne **37 parties sur 64** ; le siège 0 joue premier dans 40.

<a id="durees"></a>
## Les durées

| Mesure | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| tour de fin | 9 | 14 | 15 | 839 |
| faits (réponses acceptées) | 72 | 157,5 | 229 | 9 782 |
| pas imposés | 135 | 308 | 468 | 19 842 |
| Gigs volés au combat | 3 | 15,5 | 29 | 990 |
| Gigs volés par un effet | 0 | 0 | 0 | 0 |
| dés touchés par un effet | 0 | 7 | 30 | 551 |
| effets sautés | 0 | 0 | 0 | 0 |
| effets exécutés | 3 | 24,5 | 56 | 1 742 |
| remplacements appliqués | 0 | 0 | 0 | 0 |
| attaques en Lag (Adrenaline, Go Solo) | 0 | 0 | 2 | 13 |
| état final (octets) | 10 747 | 11 162 | 12 302 | 717 520 |
| suite des faits (octets) | 7 453 | 16 671,5 | 24 632 | 1 041 721 |

<a id="actions"></a>
## Les actions et les pas de l'attaque

| Action ou pas | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| `go_first` | 1 | 1 | 1 | 64 |
| `go_second` | 0 | 0 | 0 | 0 |
| `keep_hand` | 2 | 2 | 2 | 128 |
| `use_mulligan` | 0 | 0 | 0 | 0 |
| `roll_gig` | 8 | 12 | 12 | 730 |
| `sell_for_turn` | 8 | 12 | 15 | 773 |
| `call_legend` | 6 | 6 | 6 | 384 |
| `play_unit` | 3 | 9,5 | 14 | 588 |
| `play_gear` | 0 | 2 | 10 | 133 |
| `play_program` | 0 | 4 | 12 | 264 |
| `play_legend` | 0 | 1 | 2 | 77 |
| `attack` | 4 | 18 | 36 | 1 133 |
| `pass_turn` | 8 | 13 | 14 | 794 |
| `activate` | 0 | 4 | 16 | 306 |
| `go_solo` | 0 | 0 | 0 | 0 |
| `react_call_legend` | 0 | 0 | 0 | 0 |
| `end_react_step` | 4 | 18 | 36 | 1 133 |
| `block` | 0 | 0 | 0 | 0 |
| `react_play_program` | 0 | 0 | 0 | 0 |
| `react_activate` | 0 | 0 | 0 | 0 |
| `steal_gig` | 3 | 15,5 | 29 | 990 |
| `apply_effect` | 0 | 6 | 13 | 379 |
| `decline_effect` | 0 | 0 | 0 | 0 |
| `choose_targets` | 0 | 18 | 44 | 1 333 |
| `choose_no_target` | 0 | 0 | 0 | 0 |
| `choose_option` | 0 | 1 | 5 | 58 |
| `choose_number` | 0 | 4 | 21 | 334 |
| `resolve_effect` | 0 | 2 | 10 | 181 |
| `apply_replacement` | 0 | 0 | 0 | 0 |
| pas `open_react_step` | 4 | 18 | 36 | 1 133 |
| pas `fight` | 0 | 0 | 2 | 20 |
| pas `open_steal_step` | 3 | 15,5 | 29 | 974 |
| pas `steal` | 4 | 18 | 36 | 1 113 |
| pas `begin_overtime` | 0 | 0 | 1 | 29 |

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

Les effets résolus jusqu'au bout (E8/2.12, le pas `finish_effect`) : **1742**, contre **0** sautés.

| Carte | Effets exécutés |
|---|---:|
| `6th-street-recruits` | 52 |
| `adam-smasher-ender-of-legends` | 15 |
| `adam-smasher-metal-over-meat` | 1 |
| `afterparty-at-lizzie-s` | 13 |
| `all-is-lost` | 5 |
| `alt-cunningham-soulkiller-architect` | 114 |
| `arasaka-emergency-radioport` | 28 |
| `bonnie-and-clyde` | 12 |
| `bootleg-black-sapphire-show` | 24 |
| `caliber-totentanz-s-top-dog` | 7 |
| `carnage-at-the-colosseum` | 3 |
| `chrome-reverie` | 7 |
| `cyberpsychosis` | 9 |
| `dexter-deshawn-one-last-chance` | 88 |
| `dum-dum-maelstrom-triggerman` | 48 |
| `floor-it` | 8 |
| `hanako-arasaka-daughter-of-the-emperor` | 215 |
| `hanako-arasaka-in-a-gilded-cage` | 14 |
| `heywood-ripperdoc` | 6 |
| `industrial-assembly` | 24 |
| `jackie-welles-pour-one-out-for-me` | 91 |
| `jackie-welles-ride-or-die-choom` | 6 |
| `judy-a-lvarez-nothing-to-doubt` | 1 |
| `kerry-eurodyne-axe-attitude-audience` | 73 |
| `les-e-le-mens` | 1 |
| `live-with-the-aftermath` | 24 |
| `lizzy-wizzy-delicate-weapon` | 23 |
| `maelstrom-zealots` | 1 |
| `maman-brigitte-spirit-of-death` | 26 |
| `maxtac-av` | 29 |
| `maxtac-squadron` | 42 |
| `memory-relapse` | 15 |
| `meredith-stout-stone-cold-corpo` | 25 |
| `modded-kusanagi` | 1 |
| `mox-inciters` | 12 |
| `muamar-reyes-el-capita-n` | 51 |
| `nocturne-op55-n1` | 12 |
| `offduty-malfini` | 5 |
| `over-the-edge` | 7 |
| `padre-man-of-the-cross` | 49 |
| `peace-offering` | 34 |
| `pepe-najarro-working-doubles` | 89 |
| `placide-voodoo-sentinel` | 4 |
| `pyramid-song` | 23 |
| `reboot-optics` | 7 |
| `rita-wheeler-no-stupid-questions` | 20 |
| `river-ward-detective-on-the-hunt` | 24 |
| `rogue-amendiares-preem-solo` | 19 |
| `rogue-amendiares-queen-of-the-afterlife` | 15 |
| `royce-don-t-call-me-simon` | 4 |
| `safety-override` | 7 |
| `sandayu-oda-hanako-s-guardian` | 13 |
| `sandevistan` | 8 |
| `sketchy-ripper` | 42 |
| `synapse-burnout` | 25 |
| `take-control` | 14 |
| `tetratronic-rippler` | 5 |
| `the-heist` | 9 |
| `three-mouths-one-desire` | 9 |
| `trust-no-one` | 6 |
| `unlikely-bond` | 2 |
| `v-streetkid` | 32 |
| `viktor-vektor-sit-down-and-relax` | 32 |
| `yorinobu-arasaka-steel-dragon` | 7 |
| `zetatech-faceplate` | 105 |

<a id="parties"></a>
## Partie par partie

| Siège 0 | Siège 1 | Graine | Premier | Vainqueur | Cause | Tour | Faits | Pas | Gigs volés | Fights | Effets sautés | État final (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---|---:|---:|---:|---:|---:|---:|---:|---|---|
| `gig_control` | `gig_control` | 0 | 1 | 0 | `seven_gigs` | 14 | 187 | 411 | 19 | 1 | 0 | 10 747 | `4ec0281bd269` | oui |
| `gig_control` | `hanako_control` | 1 | 0 | 0 | `seven_gigs` | 11 | 135 | 314 | 8 | 0 | 0 | 10 777 | `b20277b8b6bc` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 1 | 0 | `seven_gigs` | 10 | 100 | 219 | 7 | 1 | 0 | 11 270 | `df8006d57980` | oui |
| `gig_control` | `ola_rrg` | 3 | 0 | 0 | `overtime` | 15 | 176 | 373 | 15 | 1 | 0 | 10 858 | `c9e18ca189a4` | oui |
| `gig_control` | `ola_rry` | 4 | 1 | 0 | `overtime` | 14 | 177 | 346 | 24 | 2 | 0 | 10 862 | `7742efd6003a` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 0 | 0 | `seven_gigs` | 13 | 142 | 299 | 9 | 1 | 0 | 10 957 | `354023042f34` | oui |
| `gig_control` | `relic_smasher` | 6 | 1 | 0 | `overtime` | 14 | 196 | 404 | 23 | 1 | 0 | 11 141 | `adf4e1c5de6b` | oui |
| `gig_control` | `yyr` | 7 | 1 | 1 | `seven_gigs` | 11 | 105 | 237 | 7 | 1 | 0 | 10 954 | `5bd35e7b8207` | oui |
| `hanako_control` | `gig_control` | 8 | 0 | 1 | `overtime` | 14 | 213 | 449 | 25 | 1 | 0 | 11 272 | `552bbccde58c` | oui |
| `hanako_control` | `hanako_control` | 9 | 1 | 0 | `seven_gigs` | 14 | 222 | 463 | 24 | 0 | 0 | 11 097 | `0f9d6b630f0c` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 0 | 0 | `seven_gigs` | 13 | 174 | 373 | 16 | 0 | 0 | 11 567 | `97a6a43bf840` | oui |
| `hanako_control` | `ola_rrg` | 11 | 0 | 1 | `seven_gigs` | 14 | 123 | 289 | 8 | 0 | 0 | 10 908 | `f2f4c98c0b7d` | oui |
| `hanako_control` | `ola_rry` | 12 | 0 | 0 | `seven_gigs` | 13 | 161 | 333 | 15 | 0 | 0 | 10 909 | `c17c2d3d9159` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 0 | 1 | `overtime` | 14 | 177 | 364 | 16 | 0 | 0 | 11 009 | `8f4ad15d9863` | oui |
| `hanako_control` | `relic_smasher` | 14 | 0 | 1 | `overtime` | 14 | 168 | 369 | 22 | 0 | 0 | 11 427 | `2e4bf50889a9` | oui |
| `hanako_control` | `yyr` | 15 | 0 | 0 | `seven_gigs` | 11 | 122 | 255 | 9 | 0 | 0 | 11 248 | `5a1c8035be27` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 0 | 0 | `seven_gigs` | 11 | 122 | 275 | 8 | 1 | 0 | 11 260 | `89427fe7f789` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 0 | 1 | `seven_gigs` | 12 | 120 | 253 | 8 | 0 | 0 | 11 323 | `6e28b68c070d` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 0 | 0 | `overtime` | 15 | 178 | 385 | 19 | 0 | 0 | 12 302 | `08a3547ffa53` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 1 | 0 | `seven_gigs` | 14 | 171 | 307 | 28 | 1 | 0 | 11 411 | `43461156bc8c` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 0 | 0 | `seven_gigs` | 13 | 126 | 258 | 13 | 0 | 0 | 11 398 | `eaf3d99c87ff` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 0 | 1 | `overtime` | 14 | 195 | 371 | 25 | 0 | 0 | 11 504 | `77b51773aaa8` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 1 | 0 | `seven_gigs` | 12 | 113 | 216 | 14 | 1 | 0 | 11 682 | `a2b028ad8917` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 0 | 0 | `overtime` | 15 | 159 | 325 | 13 | 0 | 0 | 12 158 | `2a2d59606697` | oui |
| `ola_rrg` | `gig_control` | 24 | 0 | 0 | `seven_gigs` | 13 | 157 | 309 | 19 | 0 | 0 | 10 874 | `6ee3b66f081e` | oui |
| `ola_rrg` | `hanako_control` | 25 | 0 | 1 | `seven_gigs` | 12 | 109 | 236 | 7 | 0 | 0 | 11 147 | `c62e7e9f4c5d` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 0 | 0 | `overtime` | 15 | 176 | 333 | 21 | 0 | 0 | 11 628 | `8bc0ac9e7ea5` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 0 | 0 | `seven_gigs` | 11 | 79 | 184 | 4 | 0 | 0 | 10 972 | `109bf13b42cd` | oui |
| `ola_rrg` | `ola_rry` | 28 | 1 | 1 | `overtime` | 14 | 151 | 274 | 24 | 0 | 0 | 10 978 | `f475994a9d7b` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 1 | 0 | `overtime` | 14 | 184 | 344 | 25 | 0 | 0 | 11 091 | `85d0f71ea4c8` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 1 | 1 | `overtime` | 14 | 158 | 294 | 17 | 0 | 0 | 11 256 | `decda6773b6d` | oui |
| `ola_rrg` | `yyr` | 31 | 1 | 0 | `seven_gigs` | 14 | 125 | 244 | 11 | 0 | 0 | 11 094 | `e017e0b887d1` | oui |
| `ola_rry` | `gig_control` | 32 | 0 | 1 | `overtime` | 14 | 175 | 357 | 21 | 1 | 0 | 10 861 | `523be14fc4ec` | oui |
| `ola_rry` | `hanako_control` | 33 | 1 | 0 | `overtime` | 14 | 213 | 420 | 27 | 1 | 0 | 10 918 | `186e0e1563c1` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 0 | 0 | `seven_gigs` | 11 | 97 | 216 | 8 | 0 | 0 | 11 377 | `79e3ccac4f58` | oui |
| `ola_rry` | `ola_rrg` | 35 | 0 | 1 | `overtime` | 14 | 148 | 284 | 21 | 1 | 0 | 10 980 | `44ae2d48765e` | oui |
| `ola_rry` | `ola_rry` | 36 | 1 | 0 | `seven_gigs` | 14 | 133 | 240 | 21 | 0 | 0 | 10 983 | `98308a7998b8` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 1 | 1 | `overtime` | 15 | 144 | 282 | 17 | 0 | 0 | 11 063 | `86aacb6b2a6c` | oui |
| `ola_rry` | `relic_smasher` | 38 | 1 | 1 | `seven_gigs` | 11 | 72 | 135 | 7 | 1 | 0 | 11 249 | `6bcb8f1ce1bc` | oui |
| `ola_rry` | `yyr` | 39 | 0 | 0 | `seven_gigs` | 13 | 142 | 269 | 14 | 0 | 0 | 11 091 | `f023dd7410b8` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 1 | 1 | `overtime` | 15 | 229 | 468 | 25 | 0 | 0 | 10 956 | `15b782c31a2d` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 1 | 1 | `seven_gigs` | 11 | 92 | 201 | 4 | 0 | 0 | 11 001 | `f79eb15095f3` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 1 | 1 | `overtime` | 14 | 190 | 381 | 24 | 0 | 0 | 11 491 | `b0ea12258bb9` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 0 | 0 | `seven_gigs` | 11 | 82 | 161 | 5 | 0 | 0 | 11 084 | `8efdf3f3dc0c` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 0 | 1 | `overtime` | 14 | 164 | 317 | 14 | 0 | 0 | 11 074 | `3b62e6197f5f` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 1 | 1 | `overtime` | 15 | 206 | 403 | 29 | 0 | 0 | 11 376 | `f6330eae573c` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 0 | 0 | `overtime` | 15 | 182 | 351 | 23 | 0 | 0 | 11 374 | `d08e4dd68a15` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 1 | 1 | `overtime` | 14 | 222 | 446 | 19 | 0 | 0 | 11 190 | `175f09bebf96` | oui |
| `relic_smasher` | `gig_control` | 48 | 0 | 0 | `overtime` | 15 | 221 | 453 | 23 | 1 | 0 | 11 138 | `55c0707dbff6` | oui |
| `relic_smasher` | `hanako_control` | 49 | 1 | 1 | `seven_gigs` | 9 | 90 | 199 | 3 | 0 | 0 | 11 177 | `b101c4476c19` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 0 | 0 | `seven_gigs` | 11 | 80 | 170 | 4 | 0 | 0 | 11 668 | `ae05863546c5` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 0 | 1 | `seven_gigs` | 12 | 107 | 242 | 5 | 0 | 0 | 11 494 | `34e74cccdb03` | oui |
| `relic_smasher` | `ola_rry` | 52 | 0 | 1 | `seven_gigs` | 12 | 105 | 223 | 10 | 0 | 0 | 11 251 | `8fe757a5ddac` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 0 | 0 | `overtime` | 14 | 201 | 362 | 29 | 0 | 0 | 11 373 | `3c2cdd2944fa` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 0 | 0 | `overtime` | 14 | 199 | 378 | 22 | 0 | 0 | 11 517 | `b7c6196d1a6e` | oui |
| `relic_smasher` | `yyr` | 55 | 0 | 0 | `overtime` | 15 | 192 | 372 | 19 | 0 | 0 | 11 343 | `c7e71e768454` | oui |
| `yyr` | `gig_control` | 56 | 0 | 1 | `overtime` | 14 | 200 | 427 | 16 | 1 | 0 | 10 964 | `fe3ab5697841` | oui |
| `yyr` | `hanako_control` | 57 | 1 | 1 | `seven_gigs` | 11 | 127 | 261 | 8 | 1 | 0 | 11 017 | `e4e44e88ba24` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 0 | 1 | `seven_gigs` | 12 | 127 | 233 | 15 | 1 | 0 | 11 498 | `2ff82108dd7e` | oui |
| `yyr` | `ola_rrg` | 59 | 0 | 0 | `seven_gigs` | 13 | 143 | 269 | 13 | 0 | 0 | 11 106 | `0bbce4e731b6` | oui |
| `yyr` | `ola_rry` | 60 | 0 | 0 | `seven_gigs` | 11 | 90 | 204 | 3 | 0 | 0 | 11 060 | `200e5106f345` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 0 | 1 | `seven_gigs` | 12 | 139 | 277 | 8 | 0 | 0 | 11 184 | `24b47e755f2f` | oui |
| `yyr` | `relic_smasher` | 62 | 1 | 0 | `overtime` | 14 | 204 | 406 | 20 | 0 | 0 | 11 374 | `9d4c88923bea` | oui |
| `yyr` | `yyr` | 63 | 0 | 0 | `seven_gigs` | 13 | 165 | 329 | 10 | 0 | 0 | 11 207 | `03072bbf08db` | oui |
