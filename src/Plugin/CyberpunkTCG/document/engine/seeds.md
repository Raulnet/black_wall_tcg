# Les graines en plus — le PHP et le Rust, partie par partie

**Un résultat daté, que plus rien ne réécrit** : écrit le 2026-12-24 par la commande qui comparait les deux moteurs, partie avec le moteur PHP ([E12/5.3](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/5.3-le-retrait-du-moteur-php.md#livree)). Chaque partie a été jouée en entier par le moteur PHP, puis par le service Rust depuis les deux listes, la graine et le comportement ; l'origine, les faits, la fin et l'empreinte ont été comparés à l'octet. C'est le deuxième critère de l'[ADR 0814](../../../../../docs/adr/0814-le-moteur-rust-est-valide-par-quatre-criteres-cumules.md). Les parties ne sont pas suivies : l'empreinte du lot les nomme.

**Les graines** : à la paire `(i, j)` des neuf listes que `Resources/Decks/` comptait alors, sans `bbg_meta_2026`, triées par nom, les dix graines `81·k + 9·i + j`, `k` de 1 à 10. Elles vont de 81 à 890 ; celles des 81 parties de référence vont de 0 à 80.

<a id="resultat"></a>
## Le résultat

|  | `baseline` | `random` |
|---|---:|---:|
| Parties | 810 | 810 |
| Identiques à l'octet | 810 | 810 |
| Écart | 0 | 0 |
| Non servi | 0 | 0 |
| Lève en Rust seul | 0 | 0 |
| Lève en PHP seul | 0 | 0 |
| Sans fin des deux côtés | 0 | 0 |
| Fin | overtime : 320, seven_gigs : 490 | overtime : 246, seven_gigs : 564 |
| Vainqueur | siège 0 : 417, siège 1 : 393 | siège 0 : 410, siège 1 : 400 |
| Rangs d'une partie | 188 à 870, 449 en moyenne | 172 à 785, 313 en moyenne |
| Dernier tour | 9 à 17, 13 en moyenne | 9 à 23, 13 en moyenne |
| Rangs du plus long tour | 126 | 99 |
| Empreinte du lot | `393bffa209704ac5bd06d82b71691cb841cafb699b479ba6631cdaa2a49b4949` | `9d67b1da83fb060e659fd413af702e057f65033947c93bc5205196e34c8e54db` |

L'empreinte du lot est le SHA-256 des empreintes de ses parties, dans l'ordre.

<a id="trouvailles"></a>
## Les trouvailles

Aucune.

<a id="gestes"></a>
## Les gestes joués, par demande

| Demande, puis ses gestes | `baseline` | `random` |
|---|---:|---:|
| **`first_or_second`** | **810** | **810** |
| `go_first` | 810 | 409 |
| `go_second` | 0 | 401 |
| **`mulligan`** | **1 620** | **1 620** |
| `keep_hand` | 1 620 | 805 |
| `use_mulligan` | 0 | 815 |
| **`roll_in`** | **9 184** | **9 374** |
| `roll_gig` | 9 184 | 9 374 |
| **`main_phase`** | **55 278** | **37 403** |
| `sell_for_turn` | 9 529 | 6 495 |
| `call_legend` | 4 860 | 4 102 |
| `play_unit` | 6 812 | 3 787 |
| `play_gear` | 1 702 | 3 647 |
| `play_program` | 3 315 | 3 675 |
| `play_legend` | 1 196 | 137 |
| `attack` | 13 838 | 3 071 |
| `pass_turn` | 9 906 | 10 195 |
| `activate` | 4 120 | 2 029 |
| `go_solo` | 0 | 265 |
| **`react`** | **13 838** | **4 204** |
| `react_call_legend` | 0 | 443 |
| `end_react_step` | 13 838 | 3 071 |
| `block` | 0 | 441 |
| `react_play_program` | 0 | 92 |
| `react_activate` | 0 | 157 |
| **`steal`** | **12 333** | **2 042** |
| `steal_gig` | 12 333 | 2 042 |
| **`optional_effect`** | **4 512** | **3 294** |
| `apply_effect` | 4 512 | 1 619 |
| `decline_effect` | 0 | 1 675 |
| **`choose_targets`** | **15 490** | **8 491** |
| `choose_targets` | 15 490 | 8 264 |
| `choose_no_target` | 0 | 227 |
| **`choose_option`** | **656** | **640** |
| `choose_option` | 656 | 640 |
| **`choose_number`** | **4 181** | **2 774** |
| `choose_number` | 4 181 | 2 774 |
| **`order_effects`** | **2 130** | **1 217** |
| `resolve_effect` | 2 130 | 1 217 |
| **`order_replacements`** | **0** | **0** |
| `apply_replacement` | 0 | 0 |

<a id="jamais"></a>
## Ce que le lot n'exerce jamais

Aucune partie du lot ne prouve rien de ce qui suit.

- **Gestes** : `apply_replacement`, sur 29.
- **Demandes** : `order_replacements`, sur 12.
- **Pas imposés** : `ask_replacement_order`, sur 29.
- **Fins de partie** : `empty_deck`, `concession`, sur 4.
- **Verbes d'effet** : `choose`, `cost`, `equip`, `gain_power`, `move`, sur 34.

- **Cartes** : les listes jouées portent 90 des 156 cartes du corpus ; un effet de 76 d'entre elles a été mené à son terme. Les autres cartes ne sont jamais en jeu.
