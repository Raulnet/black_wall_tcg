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
| état d'origine (octets) | 10 522 | 11 603 | 700 390 |
| état d'arrivée (octets) | 10 517 | 11 598 | 700 070 |
| suite des faits (octets) | 273 | 273 | 17 472 |
| tous les états (octets) | 84 227 | 101 580 | 5 661 421 |

**Rejeu à l'octet : 64 sur 64.** Empreinte : `380fc1b17f908fb6ef1e5076d3394dc775758947e158a2d71d75dee5f22816f3`.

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
| état d'origine (octets) | 10 522 | 11 603 | 5 603 120 |
| état d'arrivée (octets) | 10 517 | 11 598 | 5 600 570 |
| suite des faits (octets) | 273 | 287 | 143 360 |
| tous les états (octets) | 84 227 | 124 137 | 50 892 470 |

**Rejeu à l'octet : 512 sur 512.** Empreinte : `1a30256830812689294e2ba277ac48915cee2bee61db0156fe16586cd8fc5513`.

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
| `gig_control` | `gig_control` | 0 | 4 | 1 | 3 | 3 | 6 | 8 | 10 522 | 10 517 | 273 | 84 227 | `3f41826d07b8` | oui |
| `gig_control` | `hanako_control` | 1 | 4 | 1 | 3 | 3 | 6 | 8 | 10 573 | 10 568 | 273 | 84 635 | `998d4c7f85b1` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 4 | 1 | 3 | 3 | 6 | 8 | 11 062 | 11 057 | 273 | 88 547 | `59f3d604aa5a` | oui |
| `gig_control` | `ola_rrg` | 3 | 4 | 1 | 3 | 3 | 6 | 8 | 10 651 | 10 646 | 273 | 85 259 | `d72bb8a80cb3` | oui |
| `gig_control` | `ola_rry` | 4 | 4 | 1 | 3 | 3 | 6 | 8 | 10 645 | 10 640 | 273 | 85 211 | `f0f0c14f15bd` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 4 | 1 | 3 | 3 | 6 | 8 | 10 740 | 10 735 | 273 | 85 971 | `b3f9b82ef62c` | oui |
| `gig_control` | `relic_smasher` | 6 | 4 | 1 | 3 | 3 | 6 | 8 | 10 923 | 10 918 | 273 | 87 435 | `ed165d932fd5` | oui |
| `gig_control` | `yyr` | 7 | 4 | 1 | 3 | 3 | 6 | 8 | 10 743 | 10 738 | 273 | 85 995 | `7722b0350e80` | oui |
| `hanako_control` | `gig_control` | 8 | 4 | 1 | 3 | 3 | 6 | 8 | 10 573 | 10 568 | 273 | 84 635 | `2b8911937052` | oui |
| `hanako_control` | `hanako_control` | 9 | 4 | 1 | 3 | 3 | 6 | 8 | 10 624 | 10 619 | 273 | 85 043 | `607aa5ba6d2a` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 4 | 1 | 3 | 3 | 6 | 8 | 11 114 | 11 109 | 273 | 88 963 | `2397b02a46f4` | oui |
| `hanako_control` | `ola_rrg` | 11 | 4 | 1 | 3 | 3 | 6 | 8 | 10 703 | 10 698 | 273 | 85 675 | `2b85452a6849` | oui |
| `hanako_control` | `ola_rry` | 12 | 4 | 1 | 3 | 3 | 6 | 8 | 10 697 | 10 692 | 273 | 85 627 | `ffcd43ade4ae` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 4 | 1 | 3 | 3 | 6 | 8 | 10 792 | 10 787 | 273 | 86 387 | `de0a63f63853` | oui |
| `hanako_control` | `relic_smasher` | 14 | 4 | 1 | 3 | 3 | 6 | 8 | 10 975 | 10 970 | 273 | 87 851 | `38cf4c00d169` | oui |
| `hanako_control` | `yyr` | 15 | 4 | 1 | 3 | 3 | 6 | 8 | 10 795 | 10 790 | 273 | 86 411 | `99eefeab5504` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 4 | 1 | 3 | 3 | 6 | 8 | 11 063 | 11 058 | 273 | 88 555 | `6c40aa062bd9` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 4 | 1 | 3 | 3 | 6 | 8 | 11 114 | 11 109 | 273 | 88 963 | `4f08ca37b455` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 4 | 1 | 3 | 3 | 6 | 8 | 11 603 | 11 598 | 273 | 92 875 | `5de7b7757079` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 4 | 1 | 3 | 3 | 6 | 8 | 11 192 | 11 187 | 273 | 89 587 | `def0f6498238` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 4 | 1 | 3 | 3 | 6 | 8 | 11 186 | 11 181 | 273 | 89 539 | `f02f5121f795` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 4 | 1 | 3 | 3 | 6 | 8 | 11 281 | 11 276 | 273 | 90 299 | `9be98ee562cd` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 4 | 1 | 3 | 3 | 6 | 8 | 11 464 | 11 459 | 273 | 91 763 | `2310cdc0de2c` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 4 | 1 | 3 | 3 | 6 | 8 | 11 284 | 11 279 | 273 | 90 323 | `c05ed28b9e3e` | oui |
| `ola_rrg` | `gig_control` | 24 | 4 | 1 | 3 | 3 | 6 | 8 | 10 652 | 10 647 | 273 | 85 267 | `847d9f59ff33` | oui |
| `ola_rrg` | `hanako_control` | 25 | 4 | 1 | 3 | 3 | 6 | 8 | 10 703 | 10 698 | 273 | 85 675 | `a342122aec9b` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 4 | 1 | 3 | 3 | 6 | 8 | 11 192 | 11 187 | 273 | 89 587 | `478c2e140deb` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 4 | 1 | 3 | 3 | 6 | 8 | 10 781 | 10 776 | 273 | 86 299 | `051d50b52059` | oui |
| `ola_rrg` | `ola_rry` | 28 | 4 | 1 | 3 | 3 | 6 | 8 | 10 775 | 10 770 | 273 | 86 251 | `badb295ee65b` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 4 | 1 | 3 | 3 | 6 | 8 | 10 870 | 10 865 | 273 | 87 011 | `3d7a34526d24` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 4 | 1 | 3 | 3 | 6 | 8 | 11 053 | 11 048 | 273 | 88 475 | `8afa2a0fd160` | oui |
| `ola_rrg` | `yyr` | 31 | 4 | 1 | 3 | 3 | 6 | 8 | 10 873 | 10 868 | 273 | 87 035 | `28e623ca4428` | oui |
| `ola_rry` | `gig_control` | 32 | 4 | 1 | 3 | 3 | 6 | 8 | 10 646 | 10 641 | 273 | 85 219 | `27a541d60a57` | oui |
| `ola_rry` | `hanako_control` | 33 | 5 | 2 | 3 | 3 | 8 | 9 | 10 697 | 10 692 | 273 | 96 324 | `473e82e79496` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 4 | 1 | 3 | 3 | 6 | 8 | 11 186 | 11 181 | 273 | 89 539 | `2dc9dfa929bc` | oui |
| `ola_rry` | `ola_rrg` | 35 | 4 | 1 | 3 | 3 | 6 | 8 | 10 775 | 10 770 | 273 | 86 251 | `9af5b4c92512` | oui |
| `ola_rry` | `ola_rry` | 36 | 4 | 1 | 3 | 3 | 6 | 8 | 10 769 | 10 764 | 273 | 86 203 | `ce3fdcb5f8bc` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 4 | 1 | 3 | 3 | 6 | 8 | 10 864 | 10 859 | 273 | 86 963 | `01f6521f8d8f` | oui |
| `ola_rry` | `relic_smasher` | 38 | 4 | 1 | 3 | 3 | 6 | 8 | 11 047 | 11 042 | 273 | 88 427 | `b5ee52525ec9` | oui |
| `ola_rry` | `yyr` | 39 | 4 | 1 | 3 | 3 | 6 | 8 | 10 867 | 10 862 | 273 | 86 987 | `0a2c77c2cbb9` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 4 | 1 | 3 | 3 | 6 | 8 | 10 741 | 10 736 | 273 | 85 979 | `28db6a777a12` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 4 | 1 | 3 | 3 | 6 | 8 | 10 792 | 10 787 | 273 | 86 387 | `346ed35444e5` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 5 | 2 | 3 | 3 | 8 | 9 | 11 281 | 11 276 | 273 | 101 580 | `b6a4647eed65` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 4 | 1 | 3 | 3 | 6 | 8 | 10 870 | 10 865 | 273 | 87 011 | `f2aea1095c9d` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 5 | 2 | 3 | 3 | 8 | 9 | 10 864 | 10 859 | 273 | 97 827 | `8370d57696b3` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 4 | 1 | 3 | 3 | 6 | 8 | 10 959 | 10 954 | 273 | 87 723 | `75e8583cb5de` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 5 | 2 | 3 | 3 | 8 | 9 | 11 142 | 11 137 | 273 | 100 329 | `ea612ed80a5a` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 4 | 1 | 3 | 3 | 6 | 8 | 10 962 | 10 957 | 273 | 87 747 | `b169983cd129` | oui |
| `relic_smasher` | `gig_control` | 48 | 4 | 1 | 3 | 3 | 6 | 8 | 10 924 | 10 919 | 273 | 87 443 | `239e09783f8f` | oui |
| `relic_smasher` | `hanako_control` | 49 | 4 | 1 | 3 | 3 | 6 | 8 | 10 975 | 10 970 | 273 | 87 851 | `2829c9cd456e` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 4 | 1 | 3 | 3 | 6 | 8 | 11 464 | 11 459 | 273 | 91 763 | `42ab0a9e52b5` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 5 | 2 | 3 | 3 | 8 | 9 | 11 053 | 11 048 | 273 | 99 528 | `67db2ea87f2a` | oui |
| `relic_smasher` | `ola_rry` | 52 | 4 | 1 | 3 | 3 | 6 | 8 | 11 047 | 11 042 | 273 | 88 427 | `9ea8ad3bdf0c` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 4 | 1 | 3 | 3 | 6 | 8 | 11 142 | 11 137 | 273 | 89 187 | `5255af5d73e4` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 4 | 1 | 3 | 3 | 6 | 8 | 11 325 | 11 320 | 273 | 90 651 | `4796de97e2eb` | oui |
| `relic_smasher` | `yyr` | 55 | 4 | 1 | 3 | 3 | 6 | 8 | 11 145 | 11 140 | 273 | 89 211 | `f44e3044a08e` | oui |
| `yyr` | `gig_control` | 56 | 4 | 1 | 3 | 3 | 6 | 8 | 10 744 | 10 739 | 273 | 86 003 | `7dba24e79553` | oui |
| `yyr` | `hanako_control` | 57 | 4 | 1 | 3 | 3 | 6 | 8 | 10 795 | 10 790 | 273 | 86 411 | `a436e763fc79` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 4 | 1 | 3 | 3 | 6 | 8 | 11 284 | 11 279 | 273 | 90 323 | `ab36b60039c0` | oui |
| `yyr` | `ola_rrg` | 59 | 4 | 1 | 3 | 3 | 6 | 8 | 10 873 | 10 868 | 273 | 87 035 | `063c5b6c3100` | oui |
| `yyr` | `ola_rry` | 60 | 4 | 1 | 3 | 3 | 6 | 8 | 10 867 | 10 862 | 273 | 86 987 | `9f49587cc37b` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 4 | 1 | 3 | 3 | 6 | 8 | 10 962 | 10 957 | 273 | 87 747 | `6d66369cf290` | oui |
| `yyr` | `relic_smasher` | 62 | 4 | 1 | 3 | 3 | 6 | 8 | 11 145 | 11 140 | 273 | 89 211 | `755a955d22b7` | oui |
| `yyr` | `yyr` | 63 | 4 | 1 | 3 | 3 | 6 | 8 | 10 965 | 10 960 | 273 | 87 771 | `b59365ee239f` | oui |
