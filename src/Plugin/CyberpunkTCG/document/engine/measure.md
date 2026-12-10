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
| état d'origine (octets) | 10 620 | 11 701 | 706 662 |
| état d'arrivée (octets) | 10 615 | 11 696 | 706 342 |
| suite des faits (octets) | 273 | 273 | 17 472 |
| tous les états (octets) | 85 011 | 102 462 | 5 712 087 |

**Rejeu à l'octet : 64 sur 64.** Empreinte : `1cc17038741ecf7eaa223fba4d4ebec997ecb804bdff55dd036cb18e20db96a6`.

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
| état d'origine (octets) | 10 620 | 11 701 | 5 653 296 |
| état d'arrivée (octets) | 10 615 | 11 696 | 5 650 746 |
| suite des faits (octets) | 273 | 287 | 143 360 |
| tous les états (octets) | 85 011 | 125 215 | 51 347 974 |

**Rejeu à l'octet : 512 sur 512.** Empreinte : `b7167da3171cd2d46c7836438adb85ce0f4c2206c06231b64622cf439d89962d`.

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
| `gig_control` | `gig_control` | 0 | 4 | 1 | 3 | 3 | 6 | 8 | 10 620 | 10 615 | 273 | 85 011 | `f8bd4c61cb43` | oui |
| `gig_control` | `hanako_control` | 1 | 4 | 1 | 3 | 3 | 6 | 8 | 10 671 | 10 666 | 273 | 85 419 | `ad047034127d` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 4 | 1 | 3 | 3 | 6 | 8 | 11 160 | 11 155 | 273 | 89 331 | `c8bfb96c67bc` | oui |
| `gig_control` | `ola_rrg` | 3 | 4 | 1 | 3 | 3 | 6 | 8 | 10 749 | 10 744 | 273 | 86 043 | `73133cc7157d` | oui |
| `gig_control` | `ola_rry` | 4 | 4 | 1 | 3 | 3 | 6 | 8 | 10 743 | 10 738 | 273 | 85 995 | `8dcab6690218` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 4 | 1 | 3 | 3 | 6 | 8 | 10 838 | 10 833 | 273 | 86 755 | `c064a907b927` | oui |
| `gig_control` | `relic_smasher` | 6 | 4 | 1 | 3 | 3 | 6 | 8 | 11 021 | 11 016 | 273 | 88 219 | `1158ff03c905` | oui |
| `gig_control` | `yyr` | 7 | 4 | 1 | 3 | 3 | 6 | 8 | 10 841 | 10 836 | 273 | 86 779 | `b433eb2d77c0` | oui |
| `hanako_control` | `gig_control` | 8 | 4 | 1 | 3 | 3 | 6 | 8 | 10 671 | 10 666 | 273 | 85 419 | `b8eaa3391c77` | oui |
| `hanako_control` | `hanako_control` | 9 | 4 | 1 | 3 | 3 | 6 | 8 | 10 722 | 10 717 | 273 | 85 827 | `45e9684ca759` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 4 | 1 | 3 | 3 | 6 | 8 | 11 212 | 11 207 | 273 | 89 747 | `c12a7681074b` | oui |
| `hanako_control` | `ola_rrg` | 11 | 4 | 1 | 3 | 3 | 6 | 8 | 10 801 | 10 796 | 273 | 86 459 | `e87bb44d7b48` | oui |
| `hanako_control` | `ola_rry` | 12 | 4 | 1 | 3 | 3 | 6 | 8 | 10 795 | 10 790 | 273 | 86 411 | `083a7fef0ee7` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 4 | 1 | 3 | 3 | 6 | 8 | 10 890 | 10 885 | 273 | 87 171 | `b7d697ba9589` | oui |
| `hanako_control` | `relic_smasher` | 14 | 4 | 1 | 3 | 3 | 6 | 8 | 11 073 | 11 068 | 273 | 88 635 | `1246d6d3a55b` | oui |
| `hanako_control` | `yyr` | 15 | 4 | 1 | 3 | 3 | 6 | 8 | 10 893 | 10 888 | 273 | 87 195 | `bcd3f5a8e0d4` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 4 | 1 | 3 | 3 | 6 | 8 | 11 161 | 11 156 | 273 | 89 339 | `ce2e437fd509` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 4 | 1 | 3 | 3 | 6 | 8 | 11 212 | 11 207 | 273 | 89 747 | `d2095c06097a` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 4 | 1 | 3 | 3 | 6 | 8 | 11 701 | 11 696 | 273 | 93 659 | `471f10bb8690` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 4 | 1 | 3 | 3 | 6 | 8 | 11 290 | 11 285 | 273 | 90 371 | `48a21bf26803` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 4 | 1 | 3 | 3 | 6 | 8 | 11 284 | 11 279 | 273 | 90 323 | `aaeea84f448e` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 4 | 1 | 3 | 3 | 6 | 8 | 11 379 | 11 374 | 273 | 91 083 | `ef2743f23da6` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 4 | 1 | 3 | 3 | 6 | 8 | 11 562 | 11 557 | 273 | 92 547 | `ceb1133b155f` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 4 | 1 | 3 | 3 | 6 | 8 | 11 382 | 11 377 | 273 | 91 107 | `ac78684900ee` | oui |
| `ola_rrg` | `gig_control` | 24 | 4 | 1 | 3 | 3 | 6 | 8 | 10 750 | 10 745 | 273 | 86 051 | `90ea896658d8` | oui |
| `ola_rrg` | `hanako_control` | 25 | 4 | 1 | 3 | 3 | 6 | 8 | 10 801 | 10 796 | 273 | 86 459 | `53c15097f962` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 4 | 1 | 3 | 3 | 6 | 8 | 11 290 | 11 285 | 273 | 90 371 | `9f226363a294` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 4 | 1 | 3 | 3 | 6 | 8 | 10 879 | 10 874 | 273 | 87 083 | `8678c7d0d807` | oui |
| `ola_rrg` | `ola_rry` | 28 | 4 | 1 | 3 | 3 | 6 | 8 | 10 873 | 10 868 | 273 | 87 035 | `b0d00f9e8611` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 4 | 1 | 3 | 3 | 6 | 8 | 10 968 | 10 963 | 273 | 87 795 | `f13805ca46bb` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 4 | 1 | 3 | 3 | 6 | 8 | 11 151 | 11 146 | 273 | 89 259 | `02264a47b315` | oui |
| `ola_rrg` | `yyr` | 31 | 4 | 1 | 3 | 3 | 6 | 8 | 10 971 | 10 966 | 273 | 87 819 | `64074f4e21d5` | oui |
| `ola_rry` | `gig_control` | 32 | 4 | 1 | 3 | 3 | 6 | 8 | 10 744 | 10 739 | 273 | 86 003 | `24c9a0acb50f` | oui |
| `ola_rry` | `hanako_control` | 33 | 5 | 2 | 3 | 3 | 8 | 9 | 10 795 | 10 790 | 273 | 97 206 | `18c5e06ec89f` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 4 | 1 | 3 | 3 | 6 | 8 | 11 284 | 11 279 | 273 | 90 323 | `ee077a9f5451` | oui |
| `ola_rry` | `ola_rrg` | 35 | 4 | 1 | 3 | 3 | 6 | 8 | 10 873 | 10 868 | 273 | 87 035 | `7f7213032aa3` | oui |
| `ola_rry` | `ola_rry` | 36 | 4 | 1 | 3 | 3 | 6 | 8 | 10 867 | 10 862 | 273 | 86 987 | `06f15b8dd8db` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 4 | 1 | 3 | 3 | 6 | 8 | 10 962 | 10 957 | 273 | 87 747 | `61f4878e3105` | oui |
| `ola_rry` | `relic_smasher` | 38 | 4 | 1 | 3 | 3 | 6 | 8 | 11 145 | 11 140 | 273 | 89 211 | `4867741483c2` | oui |
| `ola_rry` | `yyr` | 39 | 4 | 1 | 3 | 3 | 6 | 8 | 10 965 | 10 960 | 273 | 87 771 | `5e74a0ddc3ba` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 4 | 1 | 3 | 3 | 6 | 8 | 10 839 | 10 834 | 273 | 86 763 | `fe3613b98a94` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 4 | 1 | 3 | 3 | 6 | 8 | 10 890 | 10 885 | 273 | 87 171 | `5be8c958eb21` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 5 | 2 | 3 | 3 | 8 | 9 | 11 379 | 11 374 | 273 | 102 462 | `1f728ba55699` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 4 | 1 | 3 | 3 | 6 | 8 | 10 968 | 10 963 | 273 | 87 795 | `de8a4499ebf5` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 5 | 2 | 3 | 3 | 8 | 9 | 10 962 | 10 957 | 273 | 98 709 | `b147a068b622` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 4 | 1 | 3 | 3 | 6 | 8 | 11 057 | 11 052 | 273 | 88 507 | `59eae565e49d` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 5 | 2 | 3 | 3 | 8 | 9 | 11 240 | 11 235 | 273 | 101 211 | `44c52674e2f2` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 4 | 1 | 3 | 3 | 6 | 8 | 11 060 | 11 055 | 273 | 88 531 | `7a6f1bdede65` | oui |
| `relic_smasher` | `gig_control` | 48 | 4 | 1 | 3 | 3 | 6 | 8 | 11 022 | 11 017 | 273 | 88 227 | `061e7c7d5511` | oui |
| `relic_smasher` | `hanako_control` | 49 | 4 | 1 | 3 | 3 | 6 | 8 | 11 073 | 11 068 | 273 | 88 635 | `b76adbbe58bd` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 4 | 1 | 3 | 3 | 6 | 8 | 11 562 | 11 557 | 273 | 92 547 | `cd3b639c4f40` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 5 | 2 | 3 | 3 | 8 | 9 | 11 151 | 11 146 | 273 | 100 410 | `1634297f4efc` | oui |
| `relic_smasher` | `ola_rry` | 52 | 4 | 1 | 3 | 3 | 6 | 8 | 11 145 | 11 140 | 273 | 89 211 | `91f038fb26b2` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 4 | 1 | 3 | 3 | 6 | 8 | 11 240 | 11 235 | 273 | 89 971 | `4ae7d29d3e0d` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 4 | 1 | 3 | 3 | 6 | 8 | 11 423 | 11 418 | 273 | 91 435 | `e74b880e0141` | oui |
| `relic_smasher` | `yyr` | 55 | 4 | 1 | 3 | 3 | 6 | 8 | 11 243 | 11 238 | 273 | 89 995 | `46e353255200` | oui |
| `yyr` | `gig_control` | 56 | 4 | 1 | 3 | 3 | 6 | 8 | 10 842 | 10 837 | 273 | 86 787 | `9beb5204d046` | oui |
| `yyr` | `hanako_control` | 57 | 4 | 1 | 3 | 3 | 6 | 8 | 10 893 | 10 888 | 273 | 87 195 | `4e5c95548998` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 4 | 1 | 3 | 3 | 6 | 8 | 11 382 | 11 377 | 273 | 91 107 | `f44b5c887f1d` | oui |
| `yyr` | `ola_rrg` | 59 | 4 | 1 | 3 | 3 | 6 | 8 | 10 971 | 10 966 | 273 | 87 819 | `764eedc52dd4` | oui |
| `yyr` | `ola_rry` | 60 | 4 | 1 | 3 | 3 | 6 | 8 | 10 965 | 10 960 | 273 | 87 771 | `7eb7accbb2fd` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 4 | 1 | 3 | 3 | 6 | 8 | 11 060 | 11 055 | 273 | 88 531 | `7e123baecfdc` | oui |
| `yyr` | `relic_smasher` | 62 | 4 | 1 | 3 | 3 | 6 | 8 | 11 243 | 11 238 | 273 | 89 995 | `0d108016facb` | oui |
| `yyr` | `yyr` | 63 | 4 | 1 | 3 | 3 | 6 | 8 | 11 063 | 11 058 | 273 | 88 555 | `503625e92f0c` | oui |

<a id="partie-entiere"></a>
# La partie entière mesurée — palier B

Les mêmes paires et les mêmes graines que la mise en place ([`SetupCampaign`](../../Game/Measure/SetupCampaign.php#les-parties)), puis `baseline` contre `baseline` jusqu'à une fin, les effets que le moteur exécute résolus, les autres sautés (ADR 0692). Ce que chaque colonne compte : [`GameRun`](../../Game/Measure/GameRun.php#les-mesures) ; le rejeu à l'octet et la borne de 200 tours : [`GameMeasure`](../../Game/Measure/GameMeasure.php#le-rejeu).

**Parties : 64, toutes finies. Rejeu à l'octet : 64 sur 64.** Empreinte : `d452ec994f2ee2243feb831240e869e50f93b77d7e9579cd965e4ccdff844d66`.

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
| effets sautés | 4 | 10 | 21 | 689 |
| effets exécutés | 0 | 0 | 0 | 0 |
| état final (octets) | 10 698 | 11 064 | 11 765 | 710 950 |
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
| `equip` | 11.9.4 | 57 | 36 | 11 |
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
| `mantis-blades` | 4 | `equip` 4 |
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

Les effets résolus jusqu'au bout (E8/2.12, le pas `finish_effect`) : **0**, contre **689** sautés.

| Carte | Effets exécutés |
|---|---:|

<a id="parties"></a>
## Partie par partie

| Siège 0 | Siège 1 | Graine | Premier | Vainqueur | Cause | Tour | Faits | Pas | Gigs volés | Fights | Effets sautés | État final (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---|---:|---:|---:|---:|---:|---:|---:|---|---|
| `gig_control` | `gig_control` | 0 | 1 | 0 | `overtime` | 14 | 169 | 238 | 36 | 0 | 8 | 10 698 | `5fb37c77ba6e` | oui |
| `gig_control` | `hanako_control` | 1 | 0 | 0 | `seven_gigs` | 11 | 70 | 115 | 6 | 1 | 8 | 10 731 | `5ec9f37514e9` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 1 | 0 | `seven_gigs` | 10 | 67 | 109 | 7 | 1 | 6 | 11 219 | `74f34da85e28` | oui |
| `gig_control` | `ola_rrg` | 3 | 0 | 1 | `overtime` | 14 | 124 | 193 | 21 | 0 | 11 | 10 813 | `3f7664c9d3af` | oui |
| `gig_control` | `ola_rry` | 4 | 1 | 0 | `overtime` | 14 | 155 | 223 | 31 | 0 | 12 | 10 816 | `74beb7dddd6f` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 0 | 0 | `seven_gigs` | 11 | 89 | 133 | 8 | 1 | 19 | 10 903 | `2cc78e32d28e` | oui |
| `gig_control` | `relic_smasher` | 6 | 1 | 0 | `overtime` | 14 | 131 | 203 | 21 | 0 | 10 | 11 086 | `96943b0ac2ea` | oui |
| `gig_control` | `yyr` | 7 | 1 | 1 | `overtime` | 15 | 156 | 229 | 31 | 0 | 9 | 10 913 | `6376ddf7985d` | oui |
| `hanako_control` | `gig_control` | 8 | 0 | 1 | `seven_gigs` | 14 | 140 | 203 | 27 | 0 | 11 | 10 746 | `d786843271c9` | oui |
| `hanako_control` | `hanako_control` | 9 | 1 | 1 | `overtime` | 14 | 151 | 220 | 30 | 0 | 21 | 10 788 | `510b60d209d9` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 0 | 1 | `overtime` | 14 | 141 | 211 | 27 | 0 | 13 | 11 277 | `a714d8f4a8ae` | oui |
| `hanako_control` | `ola_rrg` | 11 | 0 | 1 | `overtime` | 14 | 122 | 192 | 18 | 0 | 16 | 10 863 | `48b3ff578cf9` | oui |
| `hanako_control` | `ola_rry` | 12 | 0 | 0 | `seven_gigs` | 11 | 78 | 126 | 9 | 2 | 6 | 10 848 | `1b6d39946c4d` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 0 | 0 | `seven_gigs` | 11 | 86 | 131 | 6 | 0 | 10 | 10 959 | `399a49405f40` | oui |
| `hanako_control` | `relic_smasher` | 14 | 0 | 0 | `seven_gigs` | 11 | 80 | 127 | 8 | 1 | 6 | 11 137 | `7880ddf8f67f` | oui |
| `hanako_control` | `yyr` | 15 | 0 | 0 | `seven_gigs` | 13 | 114 | 170 | 19 | 0 | 13 | 10 973 | `6f97058d47d4` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 0 | 1 | `overtime` | 14 | 151 | 223 | 31 | 0 | 10 | 11 226 | `2baffa958386` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 0 | 0 | `overtime` | 14 | 148 | 217 | 29 | 0 | 10 | 11 284 | `2bb894bd27cd` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 0 | 1 | `seven_gigs` | 14 | 120 | 185 | 21 | 0 | 8 | 11 765 | `da6c5b43f0b4` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 1 | 0 | `overtime` | 14 | 170 | 238 | 36 | 0 | 17 | 11 370 | `dcea8f696e1c` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 0 | 0 | `seven_gigs` | 9 | 47 | 86 | 3 | 0 | 5 | 11 331 | `4bd13e39ea97` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 0 | 1 | `overtime` | 14 | 143 | 211 | 23 | 0 | 15 | 11 460 | `3aa09706f130` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 1 | 0 | `seven_gigs` | 12 | 96 | 148 | 14 | 1 | 7 | 11 631 | `3f447f3f9586` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 0 | 1 | `seven_gigs` | 14 | 120 | 183 | 17 | 0 | 13 | 11 452 | `4b704846b6c6` | oui |
| `ola_rrg` | `gig_control` | 24 | 0 | 1 | `overtime` | 14 | 158 | 226 | 32 | 0 | 12 | 10 824 | `9700cfc536a7` | oui |
| `ola_rrg` | `hanako_control` | 25 | 0 | 0 | `seven_gigs` | 13 | 108 | 164 | 17 | 0 | 12 | 10 868 | `ea5462471e0d` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 0 | 1 | `overtime` | 14 | 126 | 197 | 19 | 0 | 13 | 11 349 | `505455264db9` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 0 | 0 | `overtime` | 14 | 95 | 163 | 11 | 0 | 13 | 10 932 | `83ae009edce0` | oui |
| `ola_rrg` | `ola_rry` | 28 | 1 | 1 | `overtime` | 14 | 127 | 193 | 23 | 0 | 9 | 10 943 | `13c40e3e9c72` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 1 | 0 | `overtime` | 14 | 130 | 198 | 22 | 0 | 17 | 11 034 | `f0718f7bbabe` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 1 | 0 | `seven_gigs` | 14 | 108 | 171 | 13 | 0 | 13 | 11 215 | `70730b67dc7b` | oui |
| `ola_rrg` | `yyr` | 31 | 1 | 1 | `seven_gigs` | 11 | 69 | 113 | 4 | 0 | 12 | 11 041 | `d826d82c42b4` | oui |
| `ola_rry` | `gig_control` | 32 | 0 | 1 | `overtime` | 14 | 140 | 208 | 28 | 0 | 10 | 10 809 | `403e3194ea95` | oui |
| `ola_rry` | `hanako_control` | 33 | 1 | 1 | `seven_gigs` | 9 | 49 | 87 | 3 | 0 | 9 | 10 844 | `5c42d6729b6a` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 0 | 0 | `seven_gigs` | 11 | 81 | 125 | 10 | 0 | 8 | 11 348 | `403c9bbfb051` | oui |
| `ola_rry` | `ola_rrg` | 35 | 0 | 1 | `overtime` | 14 | 110 | 179 | 16 | 0 | 14 | 10 932 | `9b5ff5d60545` | oui |
| `ola_rry` | `ola_rry` | 36 | 1 | 0 | `seven_gigs` | 14 | 119 | 182 | 21 | 0 | 7 | 10 936 | `9de1ce11d0b4` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 1 | 1 | `seven_gigs` | 11 | 77 | 123 | 8 | 1 | 11 | 11 024 | `74187ce2450e` | oui |
| `ola_rry` | `relic_smasher` | 38 | 1 | 1 | `seven_gigs` | 11 | 71 | 118 | 7 | 1 | 5 | 11 202 | `357f9b7f9a3b` | oui |
| `ola_rry` | `yyr` | 39 | 0 | 0 | `seven_gigs` | 13 | 115 | 170 | 20 | 0 | 13 | 11 042 | `c4af0ae94075` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 1 | 0 | `overtime` | 14 | 142 | 211 | 23 | 0 | 19 | 10 906 | `1d0f91d89b21` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 1 | 1 | `seven_gigs` | 9 | 61 | 94 | 5 | 1 | 7 | 10 955 | `46f16287a31b` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 1 | 1 | `overtime` | 15 | 167 | 242 | 31 | 0 | 17 | 11 453 | `372119ea8ca0` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 0 | 0 | `seven_gigs` | 9 | 48 | 86 | 3 | 0 | 5 | 11 019 | `2c4d7a62b838` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 0 | 1 | `seven_gigs` | 14 | 116 | 179 | 12 | 0 | 11 | 11 038 | `788a00ceb984` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 1 | 0 | `overtime` | 14 | 151 | 220 | 30 | 0 | 9 | 11 134 | `44c3c8efea66` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 0 | 1 | `overtime` | 14 | 146 | 216 | 25 | 0 | 7 | 11 316 | `69ce4dc414eb` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 1 | 0 | `overtime` | 14 | 145 | 213 | 19 | 0 | 17 | 11 139 | `70571485f6c8` | oui |
| `relic_smasher` | `gig_control` | 48 | 0 | 1 | `seven_gigs` | 12 | 100 | 154 | 14 | 0 | 7 | 11 086 | `eee31d1ed685` | oui |
| `relic_smasher` | `hanako_control` | 49 | 1 | 1 | `seven_gigs` | 11 | 79 | 127 | 8 | 0 | 9 | 11 139 | `3354a55086f5` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 0 | 0 | `seven_gigs` | 9 | 50 | 86 | 3 | 0 | 5 | 11 615 | `990442acf4a6` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 0 | 1 | `seven_gigs` | 14 | 96 | 161 | 12 | 0 | 10 | 11 220 | `14058dc6b79b` | oui |
| `relic_smasher` | `ola_rry` | 52 | 0 | 1 | `seven_gigs` | 12 | 82 | 133 | 9 | 0 | 9 | 11 203 | `f23bded272f7` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 0 | 1 | `overtime` | 14 | 155 | 223 | 23 | 0 | 10 | 11 316 | `4fefd793621b` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 0 | 0 | `overtime` | 14 | 143 | 213 | 19 | 0 | 9 | 11 491 | `afb505b17ce0` | oui |
| `relic_smasher` | `yyr` | 55 | 0 | 1 | `overtime` | 14 | 149 | 217 | 25 | 0 | 20 | 11 322 | `eb59776c01a7` | oui |
| `yyr` | `gig_control` | 56 | 0 | 1 | `seven_gigs` | 12 | 101 | 151 | 13 | 2 | 5 | 10 913 | `1d9da990d6d8` | oui |
| `yyr` | `hanako_control` | 57 | 1 | 1 | `seven_gigs` | 11 | 88 | 133 | 8 | 0 | 10 | 10 958 | `83830482b0c8` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 0 | 1 | `seven_gigs` | 12 | 103 | 154 | 14 | 2 | 4 | 11 454 | `f2453ca595b9` | oui |
| `yyr` | `ola_rrg` | 59 | 0 | 0 | `seven_gigs` | 11 | 65 | 113 | 4 | 0 | 10 | 11 034 | `1472021b1737` | oui |
| `yyr` | `ola_rry` | 60 | 0 | 0 | `seven_gigs` | 11 | 77 | 123 | 4 | 0 | 13 | 11 025 | `b02f07172556` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 0 | 1 | `seven_gigs` | 10 | 74 | 113 | 3 | 0 | 12 | 11 128 | `46eca496450a` | oui |
| `yyr` | `relic_smasher` | 62 | 1 | 0 | `overtime` | 14 | 142 | 210 | 22 | 0 | 7 | 11 322 | `9a78833b076b` | oui |
| `yyr` | `yyr` | 63 | 0 | 0 | `seven_gigs` | 11 | 75 | 119 | 4 | 0 | 15 | 11 132 | `82626e98db12` | oui |
