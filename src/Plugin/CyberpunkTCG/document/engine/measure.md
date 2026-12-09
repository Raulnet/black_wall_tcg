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
| état d'origine (octets) | 7 776 | 8 617 | 521 766 |
| état d'arrivée (octets) | 7 771 | 8 612 | 521 446 |
| suite des faits (octets) | 273 | 273 | 17 472 |
| tous les états (octets) | 62 259 | 75 786 | 4 218 459 |

**Rejeu à l'octet : 64 sur 64.** Empreinte : `76d487ca465e15044cd7df54409c550af985354220ee764e2026cf6c8a665cf1`.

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
| état d'origine (octets) | 7 776 | 8 617 | 4 174 128 |
| état d'arrivée (octets) | 7 771 | 8 612 | 4 171 578 |
| suite des faits (octets) | 273 | 287 | 143 360 |
| tous les états (octets) | 62 259 | 92 611 | 37 919 782 |

**Rejeu à l'octet : 512 sur 512.** Empreinte : `5ec9ab32f444ebbe50286ce478a990ddba813916d183584a086a626c3155e6e7`.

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
| `gig_control` | `gig_control` | 0 | 4 | 1 | 3 | 3 | 6 | 8 | 7 776 | 7 771 | 273 | 62 259 | `9917e44dd4dd` | oui |
| `gig_control` | `hanako_control` | 1 | 4 | 1 | 3 | 3 | 6 | 8 | 7 827 | 7 822 | 273 | 62 667 | `30ed2a2861b3` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 4 | 1 | 3 | 3 | 6 | 8 | 8 196 | 8 191 | 273 | 65 619 | `bfb44ecc3003` | oui |
| `gig_control` | `ola_rrg` | 3 | 4 | 1 | 3 | 3 | 6 | 8 | 7 905 | 7 900 | 273 | 63 291 | `52785f0e74f1` | oui |
| `gig_control` | `ola_rry` | 4 | 4 | 1 | 3 | 3 | 6 | 8 | 7 899 | 7 894 | 273 | 63 243 | `2e787f42d8fc` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 4 | 1 | 3 | 3 | 6 | 8 | 7 994 | 7 989 | 273 | 64 003 | `624072ce9574` | oui |
| `gig_control` | `relic_smasher` | 6 | 4 | 1 | 3 | 3 | 6 | 8 | 8 117 | 8 112 | 273 | 64 987 | `be74172cc6fc` | oui |
| `gig_control` | `yyr` | 7 | 4 | 1 | 3 | 3 | 6 | 8 | 7 997 | 7 992 | 273 | 64 027 | `c5dfba93921a` | oui |
| `hanako_control` | `gig_control` | 8 | 4 | 1 | 3 | 3 | 6 | 8 | 7 827 | 7 822 | 273 | 62 667 | `40cbb10c5bfc` | oui |
| `hanako_control` | `hanako_control` | 9 | 4 | 1 | 3 | 3 | 6 | 8 | 7 878 | 7 873 | 273 | 63 075 | `f9fd6b674110` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 4 | 1 | 3 | 3 | 6 | 8 | 8 248 | 8 243 | 273 | 66 035 | `2513c24e11c1` | oui |
| `hanako_control` | `ola_rrg` | 11 | 4 | 1 | 3 | 3 | 6 | 8 | 7 957 | 7 952 | 273 | 63 707 | `4deff1fc0905` | oui |
| `hanako_control` | `ola_rry` | 12 | 4 | 1 | 3 | 3 | 6 | 8 | 7 951 | 7 946 | 273 | 63 659 | `bfe049708eca` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 4 | 1 | 3 | 3 | 6 | 8 | 8 046 | 8 041 | 273 | 64 419 | `15617e9fabea` | oui |
| `hanako_control` | `relic_smasher` | 14 | 4 | 1 | 3 | 3 | 6 | 8 | 8 169 | 8 164 | 273 | 65 403 | `878798674474` | oui |
| `hanako_control` | `yyr` | 15 | 4 | 1 | 3 | 3 | 6 | 8 | 8 049 | 8 044 | 273 | 64 443 | `3370f6a42883` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 4 | 1 | 3 | 3 | 6 | 8 | 8 197 | 8 192 | 273 | 65 627 | `4a1a11dd7447` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 4 | 1 | 3 | 3 | 6 | 8 | 8 248 | 8 243 | 273 | 66 035 | `02458c9c1dd1` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 4 | 1 | 3 | 3 | 6 | 8 | 8 617 | 8 612 | 273 | 68 987 | `315564feec40` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 4 | 1 | 3 | 3 | 6 | 8 | 8 326 | 8 321 | 273 | 66 659 | `75c2b876586d` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 4 | 1 | 3 | 3 | 6 | 8 | 8 320 | 8 315 | 273 | 66 611 | `a38ce3927db9` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 4 | 1 | 3 | 3 | 6 | 8 | 8 415 | 8 410 | 273 | 67 371 | `cd026bcefa25` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 4 | 1 | 3 | 3 | 6 | 8 | 8 538 | 8 533 | 273 | 68 355 | `fe6d98bf57ba` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 4 | 1 | 3 | 3 | 6 | 8 | 8 418 | 8 413 | 273 | 67 395 | `10e388872e0c` | oui |
| `ola_rrg` | `gig_control` | 24 | 4 | 1 | 3 | 3 | 6 | 8 | 7 906 | 7 901 | 273 | 63 299 | `bbd261bce4c2` | oui |
| `ola_rrg` | `hanako_control` | 25 | 4 | 1 | 3 | 3 | 6 | 8 | 7 957 | 7 952 | 273 | 63 707 | `a6c66da68b53` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 4 | 1 | 3 | 3 | 6 | 8 | 8 326 | 8 321 | 273 | 66 659 | `2ad01693ae75` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 4 | 1 | 3 | 3 | 6 | 8 | 8 035 | 8 030 | 273 | 64 331 | `8371cde3acf5` | oui |
| `ola_rrg` | `ola_rry` | 28 | 4 | 1 | 3 | 3 | 6 | 8 | 8 029 | 8 024 | 273 | 64 283 | `325a6ba3668e` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 4 | 1 | 3 | 3 | 6 | 8 | 8 124 | 8 119 | 273 | 65 043 | `91f11e7e4b0d` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 4 | 1 | 3 | 3 | 6 | 8 | 8 247 | 8 242 | 273 | 66 027 | `0a728de55f7c` | oui |
| `ola_rrg` | `yyr` | 31 | 4 | 1 | 3 | 3 | 6 | 8 | 8 127 | 8 122 | 273 | 65 067 | `2b3804198324` | oui |
| `ola_rry` | `gig_control` | 32 | 4 | 1 | 3 | 3 | 6 | 8 | 7 900 | 7 895 | 273 | 63 251 | `f40aa7d3ebbc` | oui |
| `ola_rry` | `hanako_control` | 33 | 5 | 2 | 3 | 3 | 8 | 9 | 7 951 | 7 946 | 273 | 71 610 | `f2300623a7fb` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 4 | 1 | 3 | 3 | 6 | 8 | 8 320 | 8 315 | 273 | 66 611 | `30675025b1db` | oui |
| `ola_rry` | `ola_rrg` | 35 | 4 | 1 | 3 | 3 | 6 | 8 | 8 029 | 8 024 | 273 | 64 283 | `22afb1f9a14d` | oui |
| `ola_rry` | `ola_rry` | 36 | 4 | 1 | 3 | 3 | 6 | 8 | 8 023 | 8 018 | 273 | 64 235 | `3977a75f19c2` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 4 | 1 | 3 | 3 | 6 | 8 | 8 118 | 8 113 | 273 | 64 995 | `0758f9371a45` | oui |
| `ola_rry` | `relic_smasher` | 38 | 4 | 1 | 3 | 3 | 6 | 8 | 8 241 | 8 236 | 273 | 65 979 | `2ded6ccbf137` | oui |
| `ola_rry` | `yyr` | 39 | 4 | 1 | 3 | 3 | 6 | 8 | 8 121 | 8 116 | 273 | 65 019 | `7cb6bea094c8` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 4 | 1 | 3 | 3 | 6 | 8 | 7 995 | 7 990 | 273 | 64 011 | `2d4839d3a0b2` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 4 | 1 | 3 | 3 | 6 | 8 | 8 046 | 8 041 | 273 | 64 419 | `4f1e82b2dec2` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 5 | 2 | 3 | 3 | 8 | 9 | 8 415 | 8 410 | 273 | 75 786 | `d03acba64461` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 4 | 1 | 3 | 3 | 6 | 8 | 8 124 | 8 119 | 273 | 65 043 | `439b2ceb30e6` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 5 | 2 | 3 | 3 | 8 | 9 | 8 118 | 8 113 | 273 | 73 113 | `c542bd4c9d43` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 4 | 1 | 3 | 3 | 6 | 8 | 8 213 | 8 208 | 273 | 65 755 | `cde4d0ccbd27` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 5 | 2 | 3 | 3 | 8 | 9 | 8 336 | 8 331 | 273 | 75 075 | `982842ae1389` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 4 | 1 | 3 | 3 | 6 | 8 | 8 216 | 8 211 | 273 | 65 779 | `be19c3a64b1a` | oui |
| `relic_smasher` | `gig_control` | 48 | 4 | 1 | 3 | 3 | 6 | 8 | 8 118 | 8 113 | 273 | 64 995 | `3309b11492e6` | oui |
| `relic_smasher` | `hanako_control` | 49 | 4 | 1 | 3 | 3 | 6 | 8 | 8 169 | 8 164 | 273 | 65 403 | `03880e944123` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 4 | 1 | 3 | 3 | 6 | 8 | 8 538 | 8 533 | 273 | 68 355 | `e0004c8185b8` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 5 | 2 | 3 | 3 | 8 | 9 | 8 247 | 8 242 | 273 | 74 274 | `e3db2ce26635` | oui |
| `relic_smasher` | `ola_rry` | 52 | 4 | 1 | 3 | 3 | 6 | 8 | 8 241 | 8 236 | 273 | 65 979 | `0c3e450947d5` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 4 | 1 | 3 | 3 | 6 | 8 | 8 336 | 8 331 | 273 | 66 739 | `a1927282a9b9` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 4 | 1 | 3 | 3 | 6 | 8 | 8 459 | 8 454 | 273 | 67 723 | `b653bf2cb90a` | oui |
| `relic_smasher` | `yyr` | 55 | 4 | 1 | 3 | 3 | 6 | 8 | 8 339 | 8 334 | 273 | 66 763 | `249609baf7ea` | oui |
| `yyr` | `gig_control` | 56 | 4 | 1 | 3 | 3 | 6 | 8 | 7 998 | 7 993 | 273 | 64 035 | `269f21b9a890` | oui |
| `yyr` | `hanako_control` | 57 | 4 | 1 | 3 | 3 | 6 | 8 | 8 049 | 8 044 | 273 | 64 443 | `dd8974d0faad` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 4 | 1 | 3 | 3 | 6 | 8 | 8 418 | 8 413 | 273 | 67 395 | `4872df676615` | oui |
| `yyr` | `ola_rrg` | 59 | 4 | 1 | 3 | 3 | 6 | 8 | 8 127 | 8 122 | 273 | 65 067 | `6b83798f7871` | oui |
| `yyr` | `ola_rry` | 60 | 4 | 1 | 3 | 3 | 6 | 8 | 8 121 | 8 116 | 273 | 65 019 | `8cee3a473c68` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 4 | 1 | 3 | 3 | 6 | 8 | 8 216 | 8 211 | 273 | 65 779 | `4780f0d4865d` | oui |
| `yyr` | `relic_smasher` | 62 | 4 | 1 | 3 | 3 | 6 | 8 | 8 339 | 8 334 | 273 | 66 763 | `02aad8cc8ad4` | oui |
| `yyr` | `yyr` | 63 | 4 | 1 | 3 | 3 | 6 | 8 | 8 219 | 8 214 | 273 | 65 803 | `c3927f1f7499` | oui |
