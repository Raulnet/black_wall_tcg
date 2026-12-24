# Les graines en plus — le PHP et le Rust, partie par partie

Généré par `make cyberpunk-rust-seeds ARGS=--write` — **ne pas éditer à la main**. Chaque partie est jouée en entier par le moteur PHP, puis par le service Rust depuis les deux listes, la graine et le comportement ; l'origine, les faits, la fin et l'empreinte sont comparés à l'octet. C'est le deuxième critère de l'[ADR 0814](../../../../../docs/adr/0814-le-moteur-rust-est-valide-par-quatre-criteres-cumules.md). Les parties ne sont pas suivies : l'empreinte du lot les nomme.

**Les graines** : à la paire `(i, j)` des listes de `Resources/Decks/`, triées par nom, les dix graines `81·k + 9·i + j`, `k` de 1 à 10. Elles vont de 81 à 890 ; celles des 81 parties de référence vont de 0 à 80.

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
| Fin | overtime : 325, seven_gigs : 485 | overtime : 252, seven_gigs : 558 |
| Vainqueur | siège 0 : 435, siège 1 : 375 | siège 0 : 401, siège 1 : 409 |
| Rangs d'une partie | 190 à 832, 450 en moyenne | 159 à 785, 316 en moyenne |
| Dernier tour | 9 à 16, 13 en moyenne | 9 à 23, 13 en moyenne |
| Rangs du plus long tour | 126 | 99 |
| Empreinte du lot | `19cd6b1496621092399755b7ad72531f80d9e3599ebaf413a722cdd8b8b16861` | `bdaf7ee0be53433e987c159ff93b2aaf2100c66940c6a4ea229f8fb103f79b3c` |

L'empreinte du lot est le SHA-256 des empreintes de ses parties, dans l'ordre.

<a id="trouvailles"></a>
## Les trouvailles

Aucune.

<a id="gestes"></a>
## Les gestes joués, par demande

| Demande, puis ses gestes | `baseline` | `random` |
|---|---:|---:|
| **`first_or_second`** | **810** | **810** |
| `go_first` | 810 | 411 |
| `go_second` | 0 | 399 |
| **`mulligan`** | **1 620** | **1 620** |
| `keep_hand` | 1 620 | 810 |
| `use_mulligan` | 0 | 810 |
| **`roll_in`** | **9 198** | **9 364** |
| `roll_gig` | 9 198 | 9 364 |
| **`main_phase`** | **55 333** | **37 743** |
| `sell_for_turn` | 9 556 | 6 524 |
| `call_legend` | 4 860 | 4 115 |
| `play_unit` | 6 759 | 3 855 |
| `play_gear` | 1 729 | 3 678 |
| `play_program` | 3 393 | 3 716 |
| `play_legend` | 1 209 | 139 |
| `attack` | 13 795 | 3 133 |
| `pass_turn` | 9 932 | 10 232 |
| `activate` | 4 100 | 2 073 |
| `go_solo` | 0 | 278 |
| **`react`** | **13 795** | **4 247** |
| `react_call_legend` | 0 | 456 |
| `end_react_step` | 13 795 | 3 133 |
| `block` | 0 | 432 |
| `react_play_program` | 0 | 81 |
| `react_activate` | 0 | 145 |
| **`steal`** | **12 291** | **2 036** |
| `steal_gig` | 12 291 | 2 036 |
| **`optional_effect`** | **4 517** | **3 342** |
| `apply_effect` | 4 517 | 1 686 |
| `decline_effect` | 0 | 1 656 |
| **`choose_targets`** | **15 610** | **8 617** |
| `choose_targets` | 15 610 | 8 378 |
| `choose_no_target` | 0 | 239 |
| **`choose_option`** | **664** | **648** |
| `choose_option` | 664 | 648 |
| **`choose_number`** | **4 178** | **2 757** |
| `choose_number` | 4 178 | 2 757 |
| **`order_effects`** | **2 158** | **1 235** |
| `resolve_effect` | 2 158 | 1 235 |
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
