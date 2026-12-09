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
| tous les états (octets) | 62 261 | 75 788 | 4 218 587 |

**Rejeu à l'octet : 64 sur 64.** Empreinte : `c56223e8111a2a1d8cd553b3ef96cb97506d70752af53c430a583db9b369bfb3`.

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
| tous les états (octets) | 62 261 | 92 612 | 37 920 796 |

**Rejeu à l'octet : 512 sur 512.** Empreinte : `89801e7b3ee046863ea60d7108629fcdd1416a562dc65640590b65974bebec8f`.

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
| `gig_control` | `gig_control` | 0 | 4 | 1 | 3 | 3 | 6 | 8 | 7 776 | 7 771 | 273 | 62 261 | `d46cfacbc6ae` | oui |
| `gig_control` | `hanako_control` | 1 | 4 | 1 | 3 | 3 | 6 | 8 | 7 827 | 7 822 | 273 | 62 669 | `19d06608c449` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 4 | 1 | 3 | 3 | 6 | 8 | 8 196 | 8 191 | 273 | 65 621 | `07bdcf632529` | oui |
| `gig_control` | `ola_rrg` | 3 | 4 | 1 | 3 | 3 | 6 | 8 | 7 905 | 7 900 | 273 | 63 293 | `342459cf3cc6` | oui |
| `gig_control` | `ola_rry` | 4 | 4 | 1 | 3 | 3 | 6 | 8 | 7 899 | 7 894 | 273 | 63 245 | `7830b45003b6` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 4 | 1 | 3 | 3 | 6 | 8 | 7 994 | 7 989 | 273 | 64 005 | `bba5db21c41d` | oui |
| `gig_control` | `relic_smasher` | 6 | 4 | 1 | 3 | 3 | 6 | 8 | 8 117 | 8 112 | 273 | 64 989 | `75561caa0ed5` | oui |
| `gig_control` | `yyr` | 7 | 4 | 1 | 3 | 3 | 6 | 8 | 7 997 | 7 992 | 273 | 64 029 | `28fbc5fe05dd` | oui |
| `hanako_control` | `gig_control` | 8 | 4 | 1 | 3 | 3 | 6 | 8 | 7 827 | 7 822 | 273 | 62 669 | `74fcfa889692` | oui |
| `hanako_control` | `hanako_control` | 9 | 4 | 1 | 3 | 3 | 6 | 8 | 7 878 | 7 873 | 273 | 63 077 | `f47ad98eee3c` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 4 | 1 | 3 | 3 | 6 | 8 | 8 248 | 8 243 | 273 | 66 037 | `17d4a5529638` | oui |
| `hanako_control` | `ola_rrg` | 11 | 4 | 1 | 3 | 3 | 6 | 8 | 7 957 | 7 952 | 273 | 63 709 | `c45f5aed5c3c` | oui |
| `hanako_control` | `ola_rry` | 12 | 4 | 1 | 3 | 3 | 6 | 8 | 7 951 | 7 946 | 273 | 63 661 | `043dbfe037a7` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 4 | 1 | 3 | 3 | 6 | 8 | 8 046 | 8 041 | 273 | 64 421 | `c09f7cb7aad9` | oui |
| `hanako_control` | `relic_smasher` | 14 | 4 | 1 | 3 | 3 | 6 | 8 | 8 169 | 8 164 | 273 | 65 405 | `d0ee7aae8609` | oui |
| `hanako_control` | `yyr` | 15 | 4 | 1 | 3 | 3 | 6 | 8 | 8 049 | 8 044 | 273 | 64 445 | `48dfbce0d1b0` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 4 | 1 | 3 | 3 | 6 | 8 | 8 197 | 8 192 | 273 | 65 629 | `3f63b10bcefd` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 4 | 1 | 3 | 3 | 6 | 8 | 8 248 | 8 243 | 273 | 66 037 | `c3ba317a024b` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 4 | 1 | 3 | 3 | 6 | 8 | 8 617 | 8 612 | 273 | 68 989 | `ef2058e95aae` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 4 | 1 | 3 | 3 | 6 | 8 | 8 326 | 8 321 | 273 | 66 661 | `f6f89e886ca8` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 4 | 1 | 3 | 3 | 6 | 8 | 8 320 | 8 315 | 273 | 66 613 | `c4876a5bd1be` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 4 | 1 | 3 | 3 | 6 | 8 | 8 415 | 8 410 | 273 | 67 373 | `2d1c5eb2f979` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 4 | 1 | 3 | 3 | 6 | 8 | 8 538 | 8 533 | 273 | 68 357 | `6571770bf182` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 4 | 1 | 3 | 3 | 6 | 8 | 8 418 | 8 413 | 273 | 67 397 | `4442c19beb83` | oui |
| `ola_rrg` | `gig_control` | 24 | 4 | 1 | 3 | 3 | 6 | 8 | 7 906 | 7 901 | 273 | 63 301 | `98981867bb26` | oui |
| `ola_rrg` | `hanako_control` | 25 | 4 | 1 | 3 | 3 | 6 | 8 | 7 957 | 7 952 | 273 | 63 709 | `770070420fd4` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 4 | 1 | 3 | 3 | 6 | 8 | 8 326 | 8 321 | 273 | 66 661 | `a478b1e83802` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 4 | 1 | 3 | 3 | 6 | 8 | 8 035 | 8 030 | 273 | 64 333 | `02acd8d20712` | oui |
| `ola_rrg` | `ola_rry` | 28 | 4 | 1 | 3 | 3 | 6 | 8 | 8 029 | 8 024 | 273 | 64 285 | `841abff9c645` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 4 | 1 | 3 | 3 | 6 | 8 | 8 124 | 8 119 | 273 | 65 045 | `332949b5e9ae` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 4 | 1 | 3 | 3 | 6 | 8 | 8 247 | 8 242 | 273 | 66 029 | `b31e479b8fd9` | oui |
| `ola_rrg` | `yyr` | 31 | 4 | 1 | 3 | 3 | 6 | 8 | 8 127 | 8 122 | 273 | 65 069 | `e68638546d9d` | oui |
| `ola_rry` | `gig_control` | 32 | 4 | 1 | 3 | 3 | 6 | 8 | 7 900 | 7 895 | 273 | 63 253 | `6cb6392e169c` | oui |
| `ola_rry` | `hanako_control` | 33 | 5 | 2 | 3 | 3 | 8 | 9 | 7 951 | 7 946 | 273 | 71 612 | `ec25e1e9f503` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 4 | 1 | 3 | 3 | 6 | 8 | 8 320 | 8 315 | 273 | 66 613 | `22be705f234f` | oui |
| `ola_rry` | `ola_rrg` | 35 | 4 | 1 | 3 | 3 | 6 | 8 | 8 029 | 8 024 | 273 | 64 285 | `cde51e909124` | oui |
| `ola_rry` | `ola_rry` | 36 | 4 | 1 | 3 | 3 | 6 | 8 | 8 023 | 8 018 | 273 | 64 237 | `84f14f43f029` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 4 | 1 | 3 | 3 | 6 | 8 | 8 118 | 8 113 | 273 | 64 997 | `b093f5de79a8` | oui |
| `ola_rry` | `relic_smasher` | 38 | 4 | 1 | 3 | 3 | 6 | 8 | 8 241 | 8 236 | 273 | 65 981 | `93c67701628a` | oui |
| `ola_rry` | `yyr` | 39 | 4 | 1 | 3 | 3 | 6 | 8 | 8 121 | 8 116 | 273 | 65 021 | `2914c404abc2` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 4 | 1 | 3 | 3 | 6 | 8 | 7 995 | 7 990 | 273 | 64 013 | `50b9ce351fcf` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 4 | 1 | 3 | 3 | 6 | 8 | 8 046 | 8 041 | 273 | 64 421 | `7d728aac8c72` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 5 | 2 | 3 | 3 | 8 | 9 | 8 415 | 8 410 | 273 | 75 788 | `9caee07b9882` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 4 | 1 | 3 | 3 | 6 | 8 | 8 124 | 8 119 | 273 | 65 045 | `b822b5b2f651` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 5 | 2 | 3 | 3 | 8 | 9 | 8 118 | 8 113 | 273 | 73 115 | `994e3fa08c49` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 4 | 1 | 3 | 3 | 6 | 8 | 8 213 | 8 208 | 273 | 65 757 | `d0d6df1ee175` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 5 | 2 | 3 | 3 | 8 | 9 | 8 336 | 8 331 | 273 | 75 077 | `2cff77b72d43` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 4 | 1 | 3 | 3 | 6 | 8 | 8 216 | 8 211 | 273 | 65 781 | `0108b326de26` | oui |
| `relic_smasher` | `gig_control` | 48 | 4 | 1 | 3 | 3 | 6 | 8 | 8 118 | 8 113 | 273 | 64 997 | `bcd3556db942` | oui |
| `relic_smasher` | `hanako_control` | 49 | 4 | 1 | 3 | 3 | 6 | 8 | 8 169 | 8 164 | 273 | 65 405 | `f3f63e2916bd` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 4 | 1 | 3 | 3 | 6 | 8 | 8 538 | 8 533 | 273 | 68 357 | `13a04c050ff1` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 5 | 2 | 3 | 3 | 8 | 9 | 8 247 | 8 242 | 273 | 74 276 | `007c360f52dc` | oui |
| `relic_smasher` | `ola_rry` | 52 | 4 | 1 | 3 | 3 | 6 | 8 | 8 241 | 8 236 | 273 | 65 981 | `4a726940c5f9` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 4 | 1 | 3 | 3 | 6 | 8 | 8 336 | 8 331 | 273 | 66 741 | `58a789805f1e` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 4 | 1 | 3 | 3 | 6 | 8 | 8 459 | 8 454 | 273 | 67 725 | `ac16f6183323` | oui |
| `relic_smasher` | `yyr` | 55 | 4 | 1 | 3 | 3 | 6 | 8 | 8 339 | 8 334 | 273 | 66 765 | `e96d3ddf6300` | oui |
| `yyr` | `gig_control` | 56 | 4 | 1 | 3 | 3 | 6 | 8 | 7 998 | 7 993 | 273 | 64 037 | `484d475d86cf` | oui |
| `yyr` | `hanako_control` | 57 | 4 | 1 | 3 | 3 | 6 | 8 | 8 049 | 8 044 | 273 | 64 445 | `ad46a48502ff` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 4 | 1 | 3 | 3 | 6 | 8 | 8 418 | 8 413 | 273 | 67 397 | `aecc97607491` | oui |
| `yyr` | `ola_rrg` | 59 | 4 | 1 | 3 | 3 | 6 | 8 | 8 127 | 8 122 | 273 | 65 069 | `d7e8c2c30b2a` | oui |
| `yyr` | `ola_rry` | 60 | 4 | 1 | 3 | 3 | 6 | 8 | 8 121 | 8 116 | 273 | 65 021 | `702681450701` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 4 | 1 | 3 | 3 | 6 | 8 | 8 216 | 8 211 | 273 | 65 781 | `467ecb1c7d17` | oui |
| `yyr` | `relic_smasher` | 62 | 4 | 1 | 3 | 3 | 6 | 8 | 8 339 | 8 334 | 273 | 66 765 | `f3867c242132` | oui |
| `yyr` | `yyr` | 63 | 4 | 1 | 3 | 3 | 6 | 8 | 8 219 | 8 214 | 273 | 65 805 | `3aa41b067e4b` | oui |
