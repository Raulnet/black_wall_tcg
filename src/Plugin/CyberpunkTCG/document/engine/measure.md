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

Les mêmes paires et les mêmes graines que la mise en place ([`SetupCampaign`](../../Game/Measure/SetupCampaign.php#les-parties)), puis `baseline` contre `baseline` jusqu'à une fin, sans effet de carte (ADR 0692). Ce que chaque colonne compte : [`GameRun`](../../Game/Measure/GameRun.php#les-mesures) ; le rejeu à l'octet et la borne de 200 tours : [`GameMeasure`](../../Game/Measure/GameMeasure.php#le-rejeu).

**Parties : 64, toutes finies. Rejeu à l'octet : 64 sur 64.** Empreinte : `9e3f0b55ed5221e81dbdab5e95be0b1be8c69749cf4efe34b083b11605ea5dea`.

<a id="issues"></a>
## Les issues

| Cause | Règle | Siège 0 | Siège 1 | Égalité | Total |
|---|---|---:|---:|---:|---:|
| `seven_gigs` | 1.10 | 25 | 14 | 0 | 39 |
| `overtime` | 1.11 | 10 | 15 | 0 | 25 |
| `empty_deck` | 1.14 | 0 | 0 | 0 | 0 |
| `concession` | 1.16 | 0 | 0 | 0 | 0 |

Le premier joueur (7.5.2) gagne **31 parties sur 64** ; le siège 0 joue premier dans 40.

<a id="durees"></a>
## Les durées

| Mesure | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| tour de fin | 9 | 13 | 15 | 820 |
| faits (réponses acceptées) | 47 | 118,5 | 177 | 7 614 |
| pas imposés | 88 | 187 | 252 | 11 699 |
| Gigs volés | 3 | 21,5 | 40 | 1 414 |
| effets sautés | 4 | 9,5 | 23 | 673 |
| état final (octets) | 10 703 | 11 071,5 | 11 790 | 711 510 |
| suite des faits (octets) | 4 864 | 12 224,5 | 18 283 | 785 893 |

<a id="actions"></a>
## Les actions et les pas de l'attaque

| Action ou pas | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| `go_first` | 1 | 1 | 1 | 64 |
| `go_second` | 0 | 0 | 0 | 0 |
| `keep_hand` | 2 | 2 | 2 | 128 |
| `use_mulligan` | 0 | 0 | 0 | 0 |
| `roll_gig` | 8 | 12 | 12 | 722 |
| `sell_for_turn` | 7 | 10 | 14 | 676 |
| `call_legend` | 0 | 0 | 0 | 0 |
| `play_unit` | 3 | 9 | 14 | 566 |
| `play_gear` | 0 | 1 | 3 | 51 |
| `play_program` | 0 | 3 | 10 | 204 |
| `play_legend` | 0 | 0 | 0 | 0 |
| `attack` | 4 | 24 | 42 | 1 506 |
| `pass_turn` | 8 | 12 | 14 | 777 |
| `activate` | 0 | 0 | 0 | 0 |
| `react_call_legend` | 0 | 0 | 0 | 0 |
| `end_react_step` | 4 | 24 | 42 | 1 506 |
| `steal_gig` | 3 | 21,5 | 40 | 1 414 |
| `apply_effect` | 0 | 0 | 0 | 0 |
| `decline_effect` | 0 | 0 | 0 | 0 |
| `choose_targets` | 0 | 0 | 0 | 0 |
| `choose_no_target` | 0 | 0 | 0 | 0 |
| `choose_option` | 0 | 0 | 0 | 0 |
| `choose_number` | 0 | 0 | 0 | 0 |
| `resolve_effect` | 0 | 0 | 0 | 0 |
| pas `open_react_step` | 4 | 24 | 42 | 1 506 |
| pas `fight` | 0 | 0 | 3 | 17 |
| pas `open_steal_step` | 3 | 20 | 40 | 1 370 |
| pas `steal` | 4 | 24 | 42 | 1 489 |
| pas `begin_overtime` | 0 | 0 | 1 | 25 |

<a id="effets-sautes"></a>
## Les effets sautés, par genre

| Genre | Règle | Effets sautés | Parties | Cartes |
|---|---|---:|---:|---:|
| `call` | 11.14.1.4 | 0 | 0 | 0 |
| `play` | 11.24.1 | 176 | 60 | 15 |
| `program` | 4.14 | 204 | 62 | 25 |
| `equip` | 11.9.4 | 51 | 35 | 12 |
| `attack` | 11.25.2 | 226 | 42 | 6 |
| `fight` | 11.4.2.2.1 | 1 | 1 | 1 |
| `defeated` | 11.23.2 | 0 | 0 | 0 |
| `steal` | 11.5.1.7 | 15 | 5 | 1 |

<a id="effets-sautes-par-carte"></a>
## Les effets sautés, par carte

Toutes les cartes dont un effet a été sauté, de la plus sautée à la moins sautée : le backlog du palier C.

| Carte | Effets sautés | Par genre |
|---|---:|---|
| `pepe-najarro-working-doubles` | 87 | `attack` 87 |
| `dexter-deshawn-one-last-chance` | 80 | `attack` 59, `play` 21 |
| `sketchy-ripper` | 54 | `attack` 54 |
| `maman-brigitte-spirit-of-death` | 27 | `play` 27 |
| `synapse-burnout` | 24 | `program` 24 |
| `lizzy-wizzy-delicate-weapon` | 21 | `play` 21 |
| `maxtac-av` | 21 | `play` 21 |
| `gorilla-arms` | 20 | `equip` 5, `steal` 15 |
| `yorinobu-arasaka-steel-dragon` | 20 | `play` 20 |
| `industrial-assembly` | 18 | `program` 18 |
| `memory-relapse` | 18 | `program` 18 |
| `placide-voodoo-sentinel` | 18 | `attack` 8, `play` 10 |
| `bonnie-and-clyde` | 15 | `program` 15 |
| `bootleg-black-sapphire-show` | 15 | `program` 15 |
| `live-with-the-aftermath` | 14 | `program` 14 |
| `peace-offering` | 14 | `program` 14 |
| `zetatech-faceplate` | 14 | `equip` 14 |
| `jackie-welles-ride-or-die-choom` | 13 | `attack` 13 |
| `mox-inciters` | 11 | `play` 11 |
| `satori-sword-of-saburo` | 11 | `equip` 10, `fight` 1 |
| `sandayu-oda-hanako-s-guardian` | 10 | `play` 10 |
| `hanako-arasaka-in-a-gilded-cage` | 9 | `play` 9 |
| `the-heist` | 9 | `program` 9 |
| `pyramid-song` | 8 | `program` 8 |
| `trust-no-one` | 8 | `program` 8 |
| `adrenaline-converter` | 7 | `equip` 7 |
| `afterparty-at-lizzie-s` | 7 | `program` 7 |
| `offduty-malfini` | 7 | `play` 7 |
| `take-control` | 7 | `program` 7 |
| `three-mouths-one-desire` | 7 | `program` 7 |
| `caliber-totentanz-s-top-dog` | 6 | `play` 6 |
| `carnage-at-the-colosseum` | 6 | `program` 6 |
| `dying-night-v-s-pistol` | 6 | `attack` 5, `equip` 1 |
| `heywood-ripperdoc` | 6 | `play` 6 |
| `les-e-le-mens` | 5 | `program` 5 |
| `over-the-edge` | 5 | `program` 5 |
| `all-is-lost` | 4 | `program` 4 |
| `nocturne-op55-n1` | 4 | `program` 4 |
| `reboot-optics` | 4 | `program` 4 |
| `royce-don-t-call-me-simon` | 4 | `play` 4 |
| `sandevistan` | 4 | `equip` 4 |
| `arasaka-emergency-radioport` | 3 | `equip` 3 |
| `floor-it` | 3 | `program` 3 |
| `towerfall` | 3 | `program` 3 |
| `mantis-blades` | 2 | `equip` 2 |
| `minotaur` | 2 | `play` 2 |
| `riot-shield` | 2 | `equip` 2 |
| `safety-override` | 2 | `program` 2 |
| `unlikely-bond` | 2 | `program` 2 |
| `adam-smasher-metal-over-meat` | 1 | `play` 1 |
| `chrome-reverie` | 1 | `program` 1 |
| `cyberpsychosis` | 1 | `program` 1 |
| `mandibular-upgrade` | 1 | `equip` 1 |
| `netwatch-netdriver` | 1 | `equip` 1 |
| `the-relic-experimental-biochip` | 1 | `equip` 1 |

<a id="parties"></a>
## Partie par partie

| Siège 0 | Siège 1 | Graine | Premier | Vainqueur | Cause | Tour | Faits | Pas | Gigs volés | Fights | Effets sautés | État final (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---|---:|---:|---:|---:|---:|---:|---:|---|---|
| `gig_control` | `gig_control` | 0 | 1 | 0 | `overtime` | 14 | 175 | 250 | 40 | 0 | 7 | 10 703 | `18d7b30bbb52` | oui |
| `gig_control` | `hanako_control` | 1 | 0 | 0 | `seven_gigs` | 11 | 72 | 122 | 9 | 0 | 9 | 10 741 | `36129f15cc3f` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 1 | 0 | `overtime` | 14 | 163 | 238 | 36 | 0 | 6 | 11 248 | `be2e5436d39a` | oui |
| `gig_control` | `ola_rrg` | 3 | 0 | 0 | `seven_gigs` | 11 | 79 | 131 | 12 | 0 | 8 | 10 810 | `2d2ec4c1365e` | oui |
| `gig_control` | `ola_rry` | 4 | 1 | 0 | `overtime` | 14 | 145 | 220 | 30 | 0 | 9 | 10 823 | `cc4d2d207d13` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 0 | 0 | `seven_gigs` | 13 | 132 | 194 | 25 | 1 | 23 | 10 912 | `e25c9c177182` | oui |
| `gig_control` | `relic_smasher` | 6 | 1 | 1 | `seven_gigs` | 13 | 115 | 180 | 19 | 0 | 8 | 11 094 | `f8c2e8f60b8d` | oui |
| `gig_control` | `yyr` | 7 | 1 | 0 | `overtime` | 14 | 154 | 229 | 33 | 0 | 4 | 10 930 | `c561fac2b0d7` | oui |
| `hanako_control` | `gig_control` | 8 | 0 | 1 | `seven_gigs` | 14 | 137 | 206 | 28 | 0 | 10 | 10 757 | `dbc0123b1134` | oui |
| `hanako_control` | `hanako_control` | 9 | 1 | 1 | `overtime` | 14 | 145 | 220 | 30 | 0 | 21 | 10 794 | `0c9417b8a4ee` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 0 | 1 | `overtime` | 14 | 163 | 238 | 36 | 0 | 15 | 11 294 | `52c346d6b725` | oui |
| `hanako_control` | `ola_rrg` | 11 | 0 | 1 | `overtime` | 14 | 122 | 198 | 20 | 0 | 19 | 10 867 | `19136253289e` | oui |
| `hanako_control` | `ola_rry` | 12 | 0 | 0 | `seven_gigs` | 13 | 112 | 173 | 21 | 3 | 7 | 10 864 | `f753c49bd143` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 0 | 0 | `seven_gigs` | 13 | 137 | 199 | 20 | 1 | 13 | 10 970 | `67f303d1a08f` | oui |
| `hanako_control` | `relic_smasher` | 14 | 0 | 0 | `seven_gigs` | 11 | 74 | 127 | 8 | 3 | 6 | 11 138 | `312b6fdea43e` | oui |
| `hanako_control` | `yyr` | 15 | 0 | 0 | `overtime` | 15 | 135 | 215 | 25 | 1 | 19 | 10 971 | `e54dfba8cd58` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 0 | 1 | `overtime` | 14 | 151 | 229 | 33 | 0 | 10 | 11 234 | `c74d5518b702` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 0 | 1 | `overtime` | 14 | 145 | 220 | 30 | 0 | 12 | 11 285 | `864a6348acce` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 0 | 1 | `seven_gigs` | 14 | 136 | 203 | 29 | 0 | 12 | 11 790 | `0811edb637f4` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 1 | 0 | `seven_gigs` | 14 | 144 | 212 | 31 | 0 | 21 | 11 373 | `34025a7fe64c` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 0 | 1 | `overtime` | 14 | 149 | 220 | 36 | 0 | 6 | 11 361 | `f24d65148fff` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 0 | 1 | `overtime` | 14 | 156 | 229 | 35 | 0 | 17 | 11 462 | `e6566a57ed61` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 1 | 0 | `overtime` | 14 | 163 | 238 | 36 | 0 | 6 | 11 651 | `de3062abed60` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 0 | 1 | `overtime` | 14 | 129 | 202 | 22 | 0 | 16 | 11 456 | `e8ac587e3bcd` | oui |
| `ola_rrg` | `gig_control` | 24 | 0 | 1 | `seven_gigs` | 14 | 131 | 200 | 26 | 0 | 11 | 10 834 | `596fffde8135` | oui |
| `ola_rrg` | `hanako_control` | 25 | 0 | 0 | `seven_gigs` | 13 | 102 | 164 | 17 | 0 | 13 | 10 873 | `3c9063d41229` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 0 | 0 | `seven_gigs` | 11 | 65 | 119 | 8 | 0 | 9 | 11 351 | `b9b98f449478` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 0 | 0 | `seven_gigs` | 11 | 57 | 107 | 4 | 0 | 10 | 10 933 | `b31db5db12d0` | oui |
| `ola_rrg` | `ola_rry` | 28 | 1 | 1 | `seven_gigs` | 11 | 83 | 131 | 14 | 0 | 7 | 10 940 | `95024fe7c1e0` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 1 | 1 | `seven_gigs` | 13 | 102 | 161 | 19 | 0 | 17 | 11 046 | `a404593ddd0a` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 1 | 0 | `seven_gigs` | 12 | 91 | 147 | 11 | 0 | 12 | 11 219 | `853272c30232` | oui |
| `ola_rrg` | `yyr` | 31 | 1 | 1 | `seven_gigs` | 9 | 47 | 88 | 3 | 0 | 9 | 11 034 | `28e95550ddac` | oui |
| `ola_rry` | `gig_control` | 32 | 0 | 0 | `seven_gigs` | 13 | 113 | 173 | 23 | 0 | 7 | 10 816 | `be8f326e5ef5` | oui |
| `ola_rry` | `hanako_control` | 33 | 1 | 1 | `seven_gigs` | 13 | 101 | 162 | 19 | 0 | 14 | 10 865 | `a3680ee904eb` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 0 | 0 | `seven_gigs` | 13 | 102 | 164 | 17 | 0 | 14 | 11 361 | `aebba8238ae8` | oui |
| `ola_rry` | `ola_rrg` | 35 | 0 | 0 | `seven_gigs` | 13 | 99 | 159 | 17 | 0 | 10 | 10 953 | `d0a711ac498b` | oui |
| `ola_rry` | `ola_rry` | 36 | 1 | 0 | `seven_gigs` | 12 | 105 | 160 | 20 | 1 | 4 | 10 943 | `4806fe2ab9ec` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 1 | 1 | `overtime` | 15 | 159 | 239 | 31 | 0 | 17 | 11 040 | `422e06dcb500` | oui |
| `ola_rry` | `relic_smasher` | 38 | 1 | 1 | `overtime` | 15 | 149 | 229 | 31 | 0 | 6 | 11 219 | `4372cb8a1039` | oui |
| `ola_rry` | `yyr` | 39 | 0 | 0 | `seven_gigs` | 13 | 113 | 173 | 22 | 0 | 11 | 11 049 | `5c4613c52a1e` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 1 | 0 | `seven_gigs` | 10 | 63 | 109 | 7 | 1 | 9 | 10 901 | `37bc81ef1984` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 1 | 1 | `seven_gigs` | 11 | 95 | 141 | 18 | 1 | 12 | 10 969 | `7bc0dcffe9c8` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 1 | 0 | `overtime` | 14 | 162 | 239 | 36 | 0 | 17 | 11 466 | `61f3f56283e8` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 0 | 0 | `seven_gigs` | 11 | 65 | 118 | 7 | 1 | 5 | 11 029 | `1a32f4f97447` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 0 | 0 | `seven_gigs` | 11 | 86 | 138 | 12 | 0 | 7 | 11 036 | `8d5e5e1b825f` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 1 | 0 | `seven_gigs` | 14 | 140 | 209 | 29 | 0 | 6 | 11 144 | `12285d50a817` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 0 | 1 | `overtime` | 14 | 175 | 251 | 36 | 0 | 4 | 11 332 | `ceaf93dc7507` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 1 | 1 | `seven_gigs` | 11 | 103 | 153 | 16 | 0 | 11 | 11 141 | `027303b6bf83` | oui |
| `relic_smasher` | `gig_control` | 48 | 0 | 1 | `overtime` | 14 | 174 | 250 | 36 | 0 | 8 | 11 107 | `abeeda2efb57` | oui |
| `relic_smasher` | `hanako_control` | 49 | 1 | 0 | `seven_gigs` | 12 | 100 | 158 | 18 | 0 | 10 | 11 151 | `d876fddb593e` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 0 | 0 | `seven_gigs` | 11 | 68 | 120 | 7 | 1 | 5 | 11 625 | `1d231a03a3bf` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 0 | 0 | `seven_gigs` | 11 | 73 | 126 | 10 | 0 | 7 | 11 216 | `b83f4c30a4f0` | oui |
| `relic_smasher` | `ola_rry` | 52 | 0 | 1 | `seven_gigs` | 10 | 66 | 113 | 9 | 0 | 5 | 11 208 | `5d8bb60e79fd` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 0 | 1 | `seven_gigs` | 12 | 101 | 158 | 16 | 1 | 5 | 11 321 | `18fe1f71b907` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 0 | 0 | `overtime` | 15 | 164 | 245 | 31 | 0 | 9 | 11 502 | `ed886dc2ae0c` | oui |
| `relic_smasher` | `yyr` | 55 | 0 | 1 | `seven_gigs` | 12 | 101 | 158 | 18 | 0 | 15 | 11 325 | `86f694ca6000` | oui |
| `yyr` | `gig_control` | 56 | 0 | 1 | `overtime` | 14 | 168 | 243 | 33 | 0 | 5 | 10 923 | `6480b2eb095d` | oui |
| `yyr` | `hanako_control` | 57 | 1 | 0 | `overtime` | 14 | 146 | 221 | 25 | 1 | 13 | 10 969 | `f78f7e08b9c1` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 0 | 1 | `overtime` | 14 | 177 | 252 | 40 | 0 | 4 | 11 472 | `b47631687b46` | oui |
| `yyr` | `ola_rrg` | 59 | 0 | 0 | `seven_gigs` | 9 | 48 | 90 | 3 | 0 | 9 | 11 028 | `8e70ec254855` | oui |
| `yyr` | `ola_rry` | 60 | 0 | 1 | `overtime` | 14 | 155 | 226 | 26 | 0 | 16 | 11 039 | `6572f79708ec` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 0 | 1 | `seven_gigs` | 12 | 100 | 156 | 14 | 1 | 12 | 11 138 | `6d4e7a50d5e7` | oui |
| `yyr` | `relic_smasher` | 62 | 1 | 0 | `overtime` | 14 | 152 | 227 | 31 | 0 | 9 | 11 326 | `48d6bf41e312` | oui |
| `yyr` | `yyr` | 63 | 0 | 0 | `seven_gigs` | 11 | 80 | 129 | 10 | 0 | 15 | 11 138 | `8c76e9b2edec` | oui |
