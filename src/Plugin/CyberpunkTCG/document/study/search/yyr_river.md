# `yyr_river` — ce que la recherche choisit

<!-- Généré par `make cyberpunk-search-study-tables` depuis les campagnes en base ; ne pas éditer. -->

Comment le lire : [l'étude](README.md#choix). Les taux de victoire : [les tables](tables.md). Parties jouées : `mcts` contre `mcts`, 1 ; `baseline` contre `mcts`, 1 ; `mcts` contre `baseline`, 1.

<a id="genres"></a>
## Par genre d'action

| Genre | `mcts` contre `mcts` : pris / offert | `baseline` contre `mcts` : pris / offert | `mcts` contre `baseline` : pris / offert | `mcts` contre `mcts` : estimations | `mcts` contre `baseline` : estimations |
| --- | ---: | ---: | ---: | ---: | ---: |
| `activate` | 25,0 % (3 / 12) | 0,0 % (0 / 19) | 42,9 % (3 / 7) | 94,6 % / 93,5 % (3) | 95,6 % / 95,6 % (3) |
| `apply_effect` | 57,1 % (4 / 7) | 100,0 % (5 / 5) | 50,0 % (2 / 4) | 60,6 % / 53,6 % (4) | 85,5 % / 80,6 % (2) |
| `attack` | 53,3 % (8 / 15) | 38,5 % (10 / 26) | 41,2 % (7 / 17) | 78,6 % / 73,3 % (8) | 95,4 % / 93,1 % (7) |
| `block` | 100,0 % (2 / 2) | 0,0 % (0 / 2) | 100,0 % (1 / 1) | 76,4 % / 70,6 % (2) | 95,9 % / 87,2 % (1) |
| `call_legend` | 12,5 % (3 / 24) | 50,0 % (3 / 6) | 13,3 % (2 / 15) | 80,1 % / 79,8 % (3) | 88,7 % / 86,6 % (2) |
| `choose_no_target` | 33,3 % (2 / 6) | 0,0 % (0 / 4) | 40,0 % (2 / 5) | 53,2 % / 44,4 % (2) | 94,0 % / 92,1 % (2) |
| `choose_number` | 100,0 % (5 / 5) | 100,0 % (5 / 5) | 100,0 % (8 / 8) | 68,5 % / 64,7 % (5) | 92,4 % / 89,4 % (8) |
| `choose_targets` | 85,7 % (12 / 14) | 100,0 % (12 / 12) | 87,5 % (14 / 16) | 78,3 % / 76,8 % (12) | 92,1 % / 90,1 % (14) |
| `decline_effect` | 42,9 % (3 / 7) | 0,0 % (0 / 5) | 50,0 % (2 / 4) | 85,6 % / 81,5 % (3) | 96,4 % / 92,6 % (2) |
| `end_react_step` | 80,0 % (8 / 10) | 100,0 % (8 / 8) | 80,0 % (8 / 10) | 60,3 % / 58,8 % (4) | 84,7 % / 80,9 % (2) |
| `go_solo` | 0,0 % (0 / 2) | 0,0 % (0 / 3) | jamais offert | — | — |
| `pass_turn` | 18,9 % (7 / 37) | 17,9 % (7 / 39) | 20,7 % (6 / 29) | 79,4 % / 74,4 % (3) | 93,3 % / 93,0 % (3) |
| `play_gear` | 23,5 % (4 / 17) | 22,2 % (4 / 18) | 20,0 % (3 / 15) | 67,5 % / 60,2 % (4) | 84,5 % / 84,5 % (3) |
| `play_legend` | jamais offert | 100,0 % (1 / 1) | jamais offert | — | — |
| `play_program` | 0,0 % (0 / 18) | 5,6 % (1 / 18) | 0,0 % (0 / 17) | — | — |
| `play_unit` | 31,6 % (6 / 19) | 37,5 % (6 / 16) | 20,0 % (3 / 15) | 81,6 % / 75,4 % (6) | 85,1 % / 77,6 % (3) |
| `react_call_legend` | 0,0 % (0 / 4) | jamais offert | 33,3 % (1 / 3) | — | 92,4 % / 86,4 % (1) |
| `react_play_program` | 0,0 % (0 / 1) | jamais offert | jamais offert | — | — |
| `resolve_effect` | 100,0 % (5 / 5) | 100,0 % (2 / 2) | 100,0 % (3 / 3) | 65,9 % / 62,1 % (5) | 87,7 % / 83,7 % (3) |
| `roll_gig` | 100,0 % (6 / 6) | 100,0 % (6 / 6) | 100,0 % (6 / 6) | 47,4 % / 43,1 % (4) | 63,7 % / 56,7 % (4) |
| `sell_for_turn` | 27,3 % (6 / 22) | 100,0 % (7 / 7) | 27,8 % (5 / 18) | 74,3 % / 70,6 % (6) | 88,1 % / 83,6 % (5) |
| `steal_gig` | 100,0 % (9 / 9) | 100,0 % (5 / 5) | 100,0 % (9 / 9) | 86,6 % / 85,2 % (9) | 93,4 % / 91,2 % (7) |

<a id="cartes"></a>
## Par genre et par carte

| Genre | Carte | `mcts` contre `mcts` : pris / offert | `baseline` contre `mcts` : pris / offert | `mcts` contre `baseline` : pris / offert | `mcts` contre `mcts` : estimations | `mcts` contre `baseline` : estimations |
| --- | --- | ---: | ---: | ---: | ---: | ---: |
| `activate` | `river-ward-detective-on-the-hunt` | 25,0 % (3 / 12) | 0,0 % (0 / 19) | 42,9 % (3 / 7) | 94,6 % / 93,5 % (3) | 95,6 % / 95,6 % (3) |
| `apply_effect` | `heywood-ripperdoc` | 0,0 % (0 / 1) | 100,0 % (1 / 1) | jamais offert | — | — |
| `apply_effect` | `sketchy-ripper` | 60,0 % (3 / 5) | 100,0 % (3 / 3) | 33,3 % (1 / 3) | 48,5 % / 39,2 % (3) | 80,2 % / 73,4 % (1) |
| `apply_effect` | `viktor-vektor-sit-down-and-relax` | 100,0 % (1 / 1) | 100,0 % (1 / 1) | 100,0 % (1 / 1) | 97,0 % / 97,0 % (1) | 90,9 % / 87,8 % (1) |
| `attack` | `6th-street-recruits` | jamais offert | jamais offert | 36,4 % (4 / 11) | — | 97,3 % / 94,0 % (4) |
| `attack` | `dexter-deshawn-one-last-chance` | jamais offert | 20,0 % (2 / 10) | jamais offert | — | — |
| `attack` | `heywood-ripperdoc` | 40,0 % (2 / 5) | 14,3 % (2 / 14) | jamais offert | 84,4 % / 78,6 % (2) | — |
| `attack` | `offduty-malfini` | jamais offert | 20,0 % (1 / 5) | jamais offert | — | — |
| `attack` | `royce-don-t-call-me-simon` | 33,3 % (1 / 3) | jamais offert | jamais offert | 100,0 % / 100,0 % (1) | — |
| `attack` | `secondhand-bombus` | jamais offert | 25,0 % (2 / 8) | jamais offert | — | — |
| `attack` | `sketchy-ripper` | 41,7 % (5 / 12) | 25,0 % (3 / 12) | 30,0 % (3 / 10) | 71,9 % / 65,9 % (5) | 92,9 % / 92,0 % (3) |
| `block` | `meredith-stout-stone-cold-corpo` | 100,0 % (1 / 1) | jamais offert | jamais offert | 54,3 % / 55,1 % (1) | — |
| `block` | `secondhand-bombus` | 100,0 % (1 / 1) | 0,0 % (0 / 2) | 100,0 % (1 / 1) | 98,5 % / 86,2 % (1) | 95,9 % / 87,2 % (1) |
| `call_legend` | `adam-smasher-ender-of-legends` | 25,0 % (1 / 4) | 16,7 % (1 / 6) | 25,0 % (1 / 4) | 72,6 % / 72,3 % (1) | 82,7 % / 78,6 % (1) |
| `call_legend` | `river-ward-detective-on-the-hunt` | 11,1 % (1 / 9) | 50,0 % (1 / 2) | 10,0 % (1 / 10) | 71,7 % / 71,1 % (1) | 94,7 % / 94,6 % (1) |
| `call_legend` | `viktor-vektor-sit-down-and-relax` | 4,2 % (1 / 24) | 25,0 % (1 / 4) | 0,0 % (0 / 15) | 96,0 % / 96,0 % (1) | — |
| `choose_no_target` | `river-ward-detective-on-the-hunt` | 0,0 % (0 / 2) | jamais offert | 33,3 % (1 / 3) | — | 96,2 % / 94,8 % (1) |
| `choose_no_target` | `sketchy-ripper` | 66,7 % (2 / 3) | 0,0 % (0 / 3) | 0,0 % (0 / 1) | 53,2 % / 44,4 % (2) | — |
| `choose_no_target` | `viktor-vektor-sit-down-and-relax` | 0,0 % (0 / 1) | 0,0 % (0 / 1) | 100,0 % (1 / 1) | — | 91,9 % / 89,5 % (1) |
| `choose_number` | `6th-street-recruits` | jamais offert | jamais offert | 100,0 % (1 / 1) | — | 95,8 % / 93,0 % (1) |
| `choose_number` | `dexter-deshawn-one-last-chance` | jamais offert | 100,0 % (3 / 3) | jamais offert | — | — |
| `choose_number` | `zetatech-faceplate` | 100,0 % (5 / 5) | 100,0 % (2 / 2) | 100,0 % (7 / 7) | 68,5 % / 64,7 % (5) | 91,9 % / 88,9 % (7) |
| `choose_targets` | `6th-street-recruits` | jamais offert | jamais offert | 100,0 % (2 / 2) | — | 96,1 % / 94,6 % (2) |
| `choose_targets` | `adam-smasher-ender-of-legends` | jamais offert | 100,0 % (1 / 1) | jamais offert | — | — |
| `choose_targets` | `dexter-deshawn-one-last-chance` | jamais offert | 100,0 % (3 / 3) | jamais offert | — | — |
| `choose_targets` | `heywood-ripperdoc` | jamais offert | 100,0 % (1 / 1) | jamais offert | — | — |
| `choose_targets` | `offduty-malfini` | jamais offert | 100,0 % (1 / 1) | jamais offert | — | — |
| `choose_targets` | `river-ward-detective-on-the-hunt` | 100,0 % (4 / 4) | jamais offert | 80,0 % (4 / 5) | 85,8 % / 84,4 % (4) | 90,0 % / 88,5 % (4) |
| `choose_targets` | `royce-don-t-call-me-simon` | 100,0 % (1 / 1) | jamais offert | jamais offert | 97,1 % / 94,8 % (1) | — |
| `choose_targets` | `sketchy-ripper` | 33,3 % (1 / 3) | 100,0 % (3 / 3) | 100,0 % (1 / 1) | 42,7 % / 41,2 % (1) | 73,2 % / 64,9 % (1) |
| `choose_targets` | `viktor-vektor-sit-down-and-relax` | 100,0 % (1 / 1) | 100,0 % (1 / 1) | 0,0 % (0 / 1) | 100,0 % / 95,9 % (1) | — |
| `choose_targets` | `zetatech-faceplate` | 100,0 % (5 / 5) | 100,0 % (2 / 2) | 100,0 % (7 / 7) | 71,4 % / 70,4 % (5) | 94,9 % / 93,4 % (7) |
| `decline_effect` | `heywood-ripperdoc` | 100,0 % (1 / 1) | 0,0 % (0 / 1) | jamais offert | 67,0 % / 59,8 % (1) | — |
| `decline_effect` | `sketchy-ripper` | 40,0 % (2 / 5) | 0,0 % (0 / 3) | 66,7 % (2 / 3) | 95,0 % / 92,3 % (2) | 96,4 % / 92,6 % (2) |
| `decline_effect` | `viktor-vektor-sit-down-and-relax` | 0,0 % (0 / 1) | 0,0 % (0 / 1) | 0,0 % (0 / 1) | — | — |
| `go_solo` | `adam-smasher-ender-of-legends` | 0,0 % (0 / 2) | 0,0 % (0 / 3) | jamais offert | — | — |
| `play_gear` | `adrenaline-converter` | 8,3 % (1 / 12) | 33,3 % (1 / 3) | 0,0 % (0 / 5) | 86,4 % / 77,8 % (1) | — |
| `play_gear` | `arasaka-emergency-radioport` | jamais offert | 0,0 % (0 / 1) | jamais offert | — | — |
| `play_gear` | `mandibular-upgrade` | 0,0 % (0 / 2) | jamais offert | 100,0 % (1 / 1) | — | 100,0 % / 100,0 % (1) |
| `play_gear` | `mantis-blades` | 16,7 % (1 / 6) | 50,0 % (1 / 2) | 0,0 % (0 / 6) | 78,9 % / 73,2 % (1) | — |
| `play_gear` | `satori-sword-of-saburo` | 100,0 % (1 / 1) | 8,3 % (1 / 12) | 0,0 % (0 / 1) | 61,9 % / 60,0 % (1) | — |
| `play_gear` | `zetatech-faceplate` | 50,0 % (1 / 2) | 5,9 % (1 / 17) | 28,6 % (2 / 7) | 42,9 % / 30,0 % (1) | 76,8 % / 76,8 % (2) |
| `play_legend` | `adam-smasher-ender-of-legends` | jamais offert | 100,0 % (1 / 1) | jamais offert | — | — |
| `play_program` | `bootleg-black-sapphire-show` | 0,0 % (0 / 10) | 0,0 % (0 / 14) | 0,0 % (0 / 14) | — | — |
| `play_program` | `cyberpsychosis` | 0,0 % (0 / 11) | 6,3 % (1 / 16) | 0,0 % (0 / 1) | — | — |
| `play_program` | `live-with-the-aftermath` | 0,0 % (0 / 3) | jamais offert | 0,0 % (0 / 6) | — | — |
| `play_unit` | `6th-street-recruits` | 100,0 % (1 / 1) | 16,7 % (1 / 6) | 100,0 % (1 / 1) | 72,7 % / 70,0 % (1) | 78,1 % / 70,8 % (1) |
| `play_unit` | `dexter-deshawn-one-last-chance` | jamais offert | 33,3 % (1 / 3) | jamais offert | — | — |
| `play_unit` | `heywood-ripperdoc` | 50,0 % (1 / 2) | 33,3 % (1 / 3) | 0,0 % (0 / 12) | 68,2 % / 52,9 % (1) | — |
| `play_unit` | `johnny-silverhand-never-stop-fighting` | 0,0 % (0 / 9) | jamais offert | 0,0 % (0 / 7) | — | — |
| `play_unit` | `meredith-stout-stone-cold-corpo` | 33,3 % (1 / 3) | jamais offert | jamais offert | 76,0 % / 71,4 % (1) | — |
| `play_unit` | `offduty-malfini` | jamais offert | 50,0 % (1 / 2) | 0,0 % (0 / 4) | — | — |
| `play_unit` | `royce-don-t-call-me-simon` | 50,0 % (1 / 2) | 0,0 % (0 / 2) | jamais offert | 97,2 % / 94,4 % (1) | — |
| `play_unit` | `secondhand-bombus` | 9,1 % (1 / 11) | 50,0 % (1 / 2) | 16,7 % (1 / 6) | 98,1 % / 98,1 % (1) | 100,0 % / 96,2 % (1) |
| `play_unit` | `sketchy-ripper` | 100,0 % (1 / 1) | 25,0 % (1 / 4) | 100,0 % (1 / 1) | 77,3 % / 65,8 % (1) | 77,3 % / 65,8 % (1) |
| `react_call_legend` | `viktor-vektor-sit-down-and-relax` | 0,0 % (0 / 4) | jamais offert | 33,3 % (1 / 3) | — | 92,4 % / 86,4 % (1) |
| `react_play_program` | `cyberpsychosis` | 0,0 % (0 / 1) | jamais offert | jamais offert | — | — |
| `resolve_effect` | `adam-smasher-ender-of-legends` | jamais offert | 100,0 % (1 / 1) | jamais offert | — | — |
| `resolve_effect` | `cyberpsychosis` | jamais offert | 100,0 % (1 / 1) | jamais offert | — | — |
| `resolve_effect` | `sketchy-ripper` | 40,0 % (2 / 5) | jamais offert | 66,7 % (2 / 3) | 72,7 % / 68,0 % (2) | 83,8 % / 79,5 % (2) |
| `resolve_effect` | `zetatech-faceplate` | 60,0 % (3 / 5) | 0,0 % (0 / 2) | 33,3 % (1 / 3) | 61,4 % / 58,1 % (3) | 95,5 % / 92,2 % (1) |
| `sell_for_turn` | `adrenaline-converter` | 0,0 % (0 / 10) | 100,0 % (1 / 1) | 0,0 % (0 / 2) | — | — |
| `sell_for_turn` | `arasaka-emergency-radioport` | jamais offert | 100,0 % (1 / 1) | jamais offert | — | — |
| `sell_for_turn` | `bootleg-black-sapphire-show` | 12,5 % (2 / 16) | 0,0 % (0 / 6) | 5,9 % (1 / 17) | 80,0 % / 73,4 % (2) | 92,4 % / 90,5 % (1) |
| `sell_for_turn` | `cyberpsychosis` | 6,7 % (1 / 15) | 0,0 % (0 / 6) | 33,3 % (1 / 3) | 66,7 % / 63,6 % (1) | 79,3 % / 78,0 % (1) |
| `sell_for_turn` | `live-with-the-aftermath` | 25,0 % (1 / 4) | jamais offert | 14,3 % (1 / 7) | 68,4 % / 67,6 % (1) | 100,0 % / 92,3 % (1) |
| `sell_for_turn` | `mandibular-upgrade` | 33,3 % (1 / 3) | 100,0 % (1 / 1) | 50,0 % (1 / 2) | 73,3 % / 69,4 % (1) | 73,3 % / 69,4 % (1) |
| `sell_for_turn` | `mantis-blades` | 0,0 % (0 / 3) | 100,0 % (1 / 1) | 0,0 % (0 / 3) | — | — |
| `sell_for_turn` | `satori-sword-of-saburo` | 0,0 % (0 / 1) | 25,0 % (1 / 4) | 50,0 % (1 / 2) | — | 95,4 % / 87,5 % (1) |
| `sell_for_turn` | `zetatech-faceplate` | 25,0 % (1 / 4) | 28,6 % (2 / 7) | 0,0 % (0 / 9) | 77,6 % / 76,1 % (1) | — |

<a id="facultatifs"></a>
## Les effets optionnels

| Carte | Scénario | Appliqué : estimations | Refusé : estimations |
| --- | --- | ---: | ---: |
| `heywood-ripperdoc` | `mcts` contre `mcts` | — | 67,0 % / 59,8 % (1) |
| `sketchy-ripper` | `mcts` contre `baseline` | 80,2 % / 73,4 % (1) | 96,4 % / 92,6 % (2) |
| `sketchy-ripper` | `mcts` contre `mcts` | 48,5 % / 39,2 % (3) | 95,0 % / 92,3 % (2) |
| `viktor-vektor-sit-down-and-relax` | `mcts` contre `baseline` | 90,9 % / 87,8 % (1) | — |
| `viktor-vektor-sit-down-and-relax` | `mcts` contre `mcts` | 97,0 % / 97,0 % (1) | — |

<a id="combos"></a>
## Les combos

| Adversaire | Position | Combo | `mcts` contre `mcts` | `baseline` contre `mcts` | `mcts` contre `baseline` |
| --- | --- | --- | ---: | ---: | ---: |
| `bbg` | premier | adrenaline-converter → river-ward-detective-on-the-hunt | 1 / 1 · +83,0 | 0 / 1 | 1 / 1 · +32,0 |
| `bbg` | premier | adrenaline-converter → river-ward-detective-on-the-hunt → mandibular-upgrade | 1 / 1 · +83,0 | 0 / 1 | 1 / 1 · +7,0 |
| `bbg` | premier | adrenaline-converter → river-ward-detective-on-the-hunt → mantis-blades → mandibular-upgrade | 1 / 1 · +83,0 | 0 / 1 | 1 / 1 · +7,0 |
| `bbg` | premier | river-ward-detective-on-the-hunt → adrenaline-converter → mandibular-upgrade → river-ward-detective-on-the-hunt | 0 / 1 | 0 / 1 | 1 / 1 · +61,0 |
| `bbg` | premier | river-ward-detective-on-the-hunt → adrenaline-converter → mantis-blades → river-ward-detective-on-the-hunt | 1 / 1 · +43,0 | 0 / 1 | 1 / 1 · +61,0 |
| `bbg` | premier | river-ward-detective-on-the-hunt → adrenaline-converter → river-ward-detective-on-the-hunt | 1 / 1 · +43,0 | 0 / 1 | 1 / 1 · +61,0 |
