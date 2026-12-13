# Le recensement des formes du texte anglais — Cyberpunk TCG

*Généré par `cyberpunk:ast:census --format=markdown` : ne pas éditer à la main. Une mesure, rien n'y est décidé — aucun schéma, aucun AST, aucun dictionnaire.*

```bash
make cyberpunk-ast-census ARGS="--format=markdown --limit=0 --output=src/Plugin/CyberpunkTCG/document/ast/census.md"
```

**Ce qu'il lit** : le texte anglais de chaque carte du corpus suivi (`Cards/cards.json`), une fois par carte et jamais par impression, ligne par ligne. Chaque famille compte ses formes indépendamment des autres : un mot peut appartenir à deux familles. Une parenthèse, un terme entre accolades et le texte d'ambiance ne sont lus que par leur famille.

**Ce qu'il ne voit pas** : ce qu'une forme VEUT DIRE (le mode d'un verbe se lit des mots qui le précèdent, jamais d'un sens) ; le texte français des impressions ; les formes qu'aucune famille ne cherche, qui restent dans le résidu, publié mot pour mot à la fin.

## Le corpus

| | |
|---|---|
| cartes · avec texte · sans texte | 156 · 153 · 3 |
| lignes · clauses | 233 · 265 |
| mots · couverts par une forme | 3524 · 3500 (99,3 %) |
| lignes hors de toute forme (au moins un mot non lu) | 20 sur 233 (8,6 %) |
| lignes où aucune famille (hors mots-outils) ne lit rien | 0 |

**Les cartes sans texte** : `003 David Martinez`, `055 Guts`, `007 Rebecca`.

## La structure d'une carte

| lignes par carte | cartes |
|---|---|
| 0 | 3 |
| 1 | 81 |
| 2 | 64 |
| 3 | 8 |

| clauses par ligne | lignes |
|---|---|
| 0 | 51 |
| 1 | 113 |
| 2 | 57 |
| 3 | 10 |
| 4 | 2 |

## Les familles

| famille | occurrences | formes | cartes | N premières | part des occurrences | part des cartes |
|---|---|---|---|---|---|---|
| `braces` — Termes entre accolades, et leur place | 117 | 12 | 87 | 10 | 96,6 % | 95,4 % |
| `triggers` — Déclencheurs écrits en clair | 46 | 5 | 42 | 5 | 100,0 % | 100,0 % |
| `verbs` — Verbes, et leur mode | 388 | 73 | 142 | 10 | 51,0 % | 28,9 % |
| `targets` — Cibles : groupes nominaux et pronoms | 527 | 119 | 141 | 10 | 60,9 % | 18,4 % |
| `filters` — Filtres d'une cible (`with …`) | 42 | 16 | 38 | 10 | 85,7 % | 84,2 % |
| `durations` — Durées et fréquences | 60 | 11 | 52 | 10 | 98,3 % | 98,1 % |
| `connectors` — Conditions, connecteurs et comparaisons | 334 | 36 | 119 | 10 | 73,7 % | 45,4 % |
| `costs` — Coûts, symboles et nombres | 296 | 17 | 117 | 10 | 91,2 % | 80,3 % |
| `choices` — Choix | 23 | 7 | 10 | 7 | 100,0 % | 100,0 % |
| `zones` — Zones et positions | 52 | 17 | 31 | 10 | 86,5 % | 77,4 % |
| `parentheses` — Parenthèses, et leur place | 69 | 20 | 58 | 10 | 85,5 % | 82,8 % |
| `flavour` — Texte d'ambiance et noms entre guillemets | 8 | 7 | 8 | 7 | 100,0 % | 100,0 % |
| `glue` — Mots-outils (lus en dernier, sur ce qui reste) | 94 | 13 | 48 | 10 | 95,7 % | 91,7 % |

## `braces` — Termes entre accolades, et leur place

| forme | occ. | cartes |
|---|---|---|
| `{Play} · tête` | 27 | 001 Adam Smasher, 002 Dexter DeShawn, 003 Minotaur, 008 Chrome Fang … (+23) |
| `{Spend} · tête` | 19 | 002 Dexter DeShawn, 003 Johnny Silverhand, 012 Kerry Eurodyne, 036 Dum Dum … (+14) |
| `{Attack} · tête` | 13 | 002 Dexter DeShawn, 009 El Sombrerón, 017 Goro Takemura, 019 Swordwise Huscle … (+9) |
| `{Quick} · tête` | 12 | 031 Detonate, 036 Dum Dum, 039 River Ward, 067 Cyberpsychosis … (+8) |
| `{Blocker} · tête` | 11 | 012 Goro Takemura, 013 La Llorona, 014 Meredith Stout, 043 Augmented Negotiators … (+7) |
| `{Call} · tête` | 8 | 001 Viktor Vektor, 002 Dexter DeShawn, 004a Lucyna Kushinada, 005a V … (+4) |
| `{Go Solo} · tête` | 8 | 001 Adam Smasher, 004 Royce, 005a V, 012 Goro Takemura … (+4) |
| `{Defeated} · tête` | 7 | 002 Dexter DeShawn, 018 Screw, 044 Caliber, 048 Jackie Welles … (+3) |
| `{Blocker} · texte` | 5 | 013 La Llorona, 021 Valentino Guerrera, 043 Augmented Negotiators, 071 Goro Takemura |
| `{Go Solo} · texte` | 3 | 023 Arasaka Emergency Radioport, 094 Riot Shield, 134 Nocturne OP55 N1 |
| `{Adrenaline} · texte` | 2 | 059 Adrenaline Converter, 091 Valentino Street Racer |
| `{Adrenaline} · tête` | 2 | 087 Riding Nomad, 120 Modded Kusanagi |

## `triggers` — Déclencheurs écrits en clair

| forme | occ. | cartes |
|---|---|---|
| `when` | 23 | 006 6th Street Recruits, 013 La Llorona, 014 Meredith Stout, 020 V … (+17) |
| `at the end of your turn` | 10 | 020 V, 075 Panam Palmer, 082 MaxTac Squadron, 089 Saul Bright … (+6) |
| `the first time` | 8 | 001 Yorinobu Arasaka, 011 Jackie Welles, 011 Johnny Silverhand, 022 Yorinobu Arasaka … (+4) |
| `the next time` | 4 | 028 Appetite for Destruction, 032 Gunpoint Diplomacy, 069 Safety Override, 136 Reboot Optics |
| `at the start of your turn` | 1 | 072 Hanako Arasaka |

## `verbs` — Verbes, et leur mode

| forme | occ. | cartes |
|---|---|---|
| `draw · impératif` | 42 | 001 Yorinobu Arasaka, 002 Dexter DeShawn, 004a Lucyna Kushinada, 011 Jackie Welles … (+34) |
| `be · conjugué` | 31 | 003 Johnny Silverhand, 017 Goro Takemura, 022 Yorinobu Arasaka, 023 Arasaka Emergency Radioport … (+23) |
| `defeat · impératif` | 18 | 001 Adam Smasher, 003 Minotaur, 016 Royce, 024 Deadman Transmitter … (+13) |
| `have · conjugué` | 18 | 001 Yorinobu Arasaka, 003 Minotaur, 004 Royce, 013 Saburo Arasaka … (+14) |
| `attack · après modal` | 16 | 003 Johnny Silverhand, 017 Ruthless Lowlife, 021 Valentino Guerrera, 022 Yorinobu Arasaka … (+12) |
| `control · conjugué` | 16 | 004a Lucyna Kushinada, 012 Kerry Eurodyne, 020 V, 029 Bonnie and Clyde … (+12) |
| `give · impératif` | 16 | 002 Dexter DeShawn, 003 Johnny Silverhand, 010 Japantown Jonin, 032 Gunpoint Diplomacy … (+10) |
| `bottom-deck · impératif` | 14 | 001 Viktor Vektor, 046 Hanako Arasaka, 054 Sketchy Ripper, 063 The Relic … (+9) |
| `ready · impératif` | 14 | 011 Johnny Silverhand, 075 Panam Palmer, 082 MaxTac Squadron, 086 Pepe Najarro … (+9) |
| `play · impératif` | 13 | 015 Octant, 030 Carnage at the Colosseum, 039 River Ward, 056 Trauma Team Operatives … (+8) |
| `add · impératif` | 12 | 001 Viktor Vektor, 005a V, 018 Screw, 027 All is Lost … (+8) |
| `steal · conjugué` | 12 | 006 6th Street Recruits, 020 V, 028 Appetite for Destruction, 040 Rogue Amendiares … (+8) |
| `discard · conjugué` | 9 | 035 Shattered Memories, 040 Rogue Amendiares, 043 Augmented Negotiators, 044 Caliber … (+3) |
| `trash · impératif` | 8 | 005a V, 027 All is Lost, 039 River Ward, 070 The Heist … (+4) |
| `reveal · impératif` | 7 | 001 Viktor Vektor, 046 Hanako Arasaka, 054 Sketchy Ripper, 099 Fool on the Hill … (+3) |
| `spend · passif` | 7 | 023 Arasaka Emergency Radioport, 042 Alt Cunningham, 064 Zetatech Faceplate, 082 MaxTac Squadron … (+3) |
| `defeat · après modal` | 6 | 029 Bonnie and Clyde, 036 Dum Dum, 045 Gilded Matón, 047 Heywood Ripperdoc … (+2) |
| `play · conjugué` | 6 | 011 Jackie Welles, 028 Zhuo, 106 Alt Cunningham, 108 Judy Álvarez … (+1) |
| `search · impératif` | 6 | 001 Viktor Vektor, 039 River Ward, 046 Hanako Arasaka, 054 Sketchy Ripper … (+2) |
| `spend · impératif` | 6 | 051 Offduty Malfini, 074 Padre, 088 Sandayu Oda, 097 Corporate Surveillance … (+2) |
| `call · après modal` | 5 | 023 Arasaka Emergency Radioport, 055 T-Bug, 085 Panam Palmer, 090 Tyger's Whisper … (+1) |
| `defeat · passif` | 5 | 022 Yorinobu Arasaka, 024 Deadman Transmitter, 038 Muamar Reyes, 039 River Ward … (+1) |
| `discard · impératif` | 5 | 001 Yorinobu Arasaka, 085 Panam Palmer, 093 Overwatch, 113 Evelyn Parker … (+1) |
| `equal · conjugué` | 5 | 035 Shattered Memories, 044 Caliber, 047 Heywood Ripperdoc, 057 Wired Reaver … (+1) |
| `increase · impératif` | 5 | 002 Dexter DeShawn, 006 6th Street Recruits, 013 La Llorona, 020 V … (+1) |
| `adjust · impératif` | 4 | 002 Dexter DeShawn, 038 Muamar Reyes, 064 Zetatech Faceplate, 065 Afterparty at Lizzie's |
| `be · après modal` | 4 | 015 MT0D12 Flathead, 024 Deadman Transmitter, 038 Muamar Reyes, 073 Jackie Welles |
| `discard · après modal` | 4 | 042 Alt Cunningham, 071 Goro Takemura, 118 Maman Brigitte, 123 Placide |
| `play · après modal` | 4 | 022 Yorinobu Arasaka, 070 The Heist, 116 Judy Álvarez, 117 Lizzy Wizzy |
| `play · passif` | 4 | 003 Johnny Silverhand, 050 MaxTac Suppression Team, 083 Nadia, 088 Sandayu Oda |
| `win a fight · conjugué` | 4 | 011 Johnny Silverhand, 026 Satori, 028 Appetite for Destruction |
| `add · après modal` | 3 | 014 Meredith Stout, 108 Judy Álvarez, 137 Three Mouths, One Desire |
| `attack · conjugué` | 3 | 001 Yorinobu Arasaka, 028 Zhuo, 032 Gunpoint Diplomacy |
| `decrease · impératif` | 3 | 110 Wakako Okada, 128 Dying Night, 139 Trust No One |
| `pay · après modal` | 3 | 009 El Sombrerón, 073 Jackie Welles, 094 Riot Shield |
| `steal · après modal` | 3 | 008 Chrome Fang, 042 Alt Cunningham, 127 Westbrook Netrunner |
| `use · conjugué` | 3 | 013 La Llorona, 043 Augmented Negotiators, 071 Goro Takemura |
| `discard · participe` | 2 | 035 Shattered Memories, 093 Overwatch |
| `fight · conjugué` | 2 | 067 Cyberpsychosis, 136 Reboot Optics |
| `gain · conjugué` | 2 | 009 El Sombrerón, 109 Sasha Yakovleva |
| `look at · impératif` | 2 | 055 T-Bug, 061 Kiroshi Optics |
| `lose a fight · conjugué` | 2 | 069 Safety Override, 079 Maelstrom Zealots |
| `ready · après modal` | 2 | 084 Pacifica Netrunner, 100 Memory Relapse |
| `roll · conjugué` | 2 | 037 Kerry Eurodyne |
| `use · après modal` | 2 | 094 Riot Shield, 134 Nocturne OP55 N1 |
| `add · conjugué` | 1 | 099 Fool on the Hill |
| `adjust · conjugué` | 1 | 014 Meredith Stout |
| `become · conjugué` | 1 | 011 Jackie Welles |
| `cost · conjugué` | 1 | 003 Johnny Silverhand |
| `decrease · après modal` | 1 | 011 Jackie Welles |
| `defeat · conjugué` | 1 | 068 Live with the Aftermath |
| `differ · conjugué` | 1 | 002 Dexter DeShawn |
| `draw · après modal` | 1 | 035 Shattered Memories |
| `equip · impératif` | 1 | 058 Viktor Vektor |
| `ignore · après modal` | 1 | 037 Kerry Eurodyne |
| `look at · après modal` | 1 | 023 Arasaka Emergency Radioport |
| `lose power · conjugué` | 1 | 126 Rogue Amendiares |
| `move · impératif` | 1 | 075 Panam Palmer |
| `name · passif` | 1 | 128 Dying Night |
| `play · participe` | 1 | 115 Jacked-In Voodoo Boy |
| `reroll · impératif` | 1 | 037 Kerry Eurodyne |
| `return · impératif` | 1 | 120 Modded Kusanagi |
| `sell · impératif` | 1 | 066 Bootleg Black Sapphire Show |
| `set · après modal` | 1 | 101 Peace Offering |
| `set · impératif` | 1 | 074 Padre |
| `share · participe` | 1 | 060 Gorilla Arms |
| `steal · impératif` | 1 | 060 Gorilla Arms |
| `steal · passif` | 1 | 042 Alt Cunningham |
| `swap · après modal` | 1 | 080 MaxTac AV |
| `swap · conjugué` | 1 | 014 Meredith Stout |
| `swap · impératif` | 1 | 072 Hanako Arasaka |
| `trash · après modal` | 1 | 130 Tetratronic Rippler |
| `trash · conjugué` | 1 | 099 Fool on the Hill |

## `targets` — Cibles : groupes nominaux et pronoms

| forme | occ. | cartes |
|---|---|---|
| `pronom : you` | 75 | 001 Yorinobu Arasaka, 003 Minotaur, 004a Lucyna Kushinada, 009 El Sombrerón … (+51) |
| `possessif : your` | 63 | 001 Viktor Vektor, 002 Dexter DeShawn, 004 Royce, 005a V … (+42) |
| `this unit` | 40 | 009 El Sombrerón, 011 Johnny Silverhand, 013 La Llorona, 014 Meredith Stout … (+34) |
| `pronom : it` | 38 | 003 Johnny Silverhand, 011 Jackie Welles, 011 Johnny Silverhand, 020 V … (+25) |
| `a rival unit` | 27 | 001 Adam Smasher, 003 Minotaur, 016 Royce, 026 Satori … (+21) |
| `a gig` | 25 | 002 Dexter DeShawn, 006 6th Street Recruits, 012 Kerry Eurodyne, 013 La Llorona … (+17) |
| `a rival` | 20 | 003 Minotaur, 014 Meredith Stout, 015 MT0D12 Flathead, 016 Royce … (+16) |
| `a friendly unit` | 15 | 002 Dexter DeShawn, 003 Johnny Silverhand, 006 6th Street Recruits, 010 Japantown Jonin … (+10) |
| `a friendly gig` | 9 | 011 Jackie Welles, 035 Shattered Memories, 044 Caliber, 047 Heywood Ripperdoc … (+5) |
| `pronom : them` | 9 | 001 Viktor Vektor, 027 All is Lost, 046 Hanako Arasaka, 070 The Heist … (+3) |
| `gigs` | 7 | 059 Adrenaline Converter, 071 Goro Takemura, 072 Hanako Arasaka, 083 Nadia … (+3) |
| `N cards` | 6 | 001 Viktor Vektor, 039 River Ward, 046 Hanako Arasaka, 054 Sketchy Ripper … (+2) |
| `card` | 6 | 066 Bootleg Black Sapphire Show, 108 Judy Álvarez, 109 Sasha Yakovleva, 116 Judy Álvarez … (+2) |
| `possessif : its` | 6 | 024 Deadman Transmitter, 040 Rogue Amendiares, 047 Heywood Ripperdoc, 120 Modded Kusanagi … (+1) |
| `rival units` | 6 | 008 Chrome Fang, 017 Ruthless Lowlife, 022 Yorinobu Arasaka, 050 MaxTac Suppression Team … (+2) |
| `this unit or legend` | 6 | 023 Arasaka Emergency Radioport, 028 Zhuo, 064 Zetatech Faceplate, 095 Sandevistan … (+2) |
| `N or more gigs` | 5 | 020 V, 060 Gorilla Arms, 064 Zetatech Faceplate, 065 Afterparty at Lizzie's … (+1) |
| `a gear` | 5 | 039 River Ward, 047 Heywood Ripperdoc, 054 Sketchy Ripper, 070 The Heist … (+1) |
| `a legend` | 5 | 014 Meredith Stout, 055 T-Bug, 085 Panam Palmer, 090 Tyger's Whisper … (+1) |
| `a program` | 5 | 106 Alt Cunningham, 108 Judy Álvarez, 114 Hacked Corpo, 115 Jacked-In Voodoo Boy … (+1) |
| `each friendly gig` | 5 | 003 Johnny Silverhand, 015 Octant, 030 Carnage at the Colosseum, 048 Jackie Welles |
| `a min gig` | 4 | 011 Jackie Welles, 131 Chrome Reverie, 135 Pyramid Song, 139 Trust No One |
| `a unit` | 4 | 022 Yorinobu Arasaka, 027 All is Lost, 034 Over the Edge, 134 Nocturne OP55 N1 |
| `N eddie` | 3 | 107 Evelyn Parker, 112 Delamain Cab, 119 Misty Olszewski |
| `a rival gig` | 3 | 060 Gorilla Arms, 072 Hanako Arasaka, 080 MaxTac AV |
| `a value-pair` | 3 | 071 Goro Takemura, 086 Pepe Najarro, 101 Peace Offering |
| `all rival units` | 3 | 098 (Don't Fear) The Reaper, 138 Towerfall |
| `another friendly unit` | 3 | 058 Viktor Vektor, 091 Valentino Street Racer, 126 Rogue Amendiares |
| `each friendly face-up legend` | 3 | 085 Panam Palmer, 096 Zetatech Berserk, 102 Synapse Burnout |
| `possessif : their` | 3 | 008 Chrome Fang, 035 Shattered Memories, 127 Westbrook Netrunner |
| `ready units` | 3 | 021 Valentino Guerrera, 028 Zhuo, 032 Gunpoint Diplomacy |
| `that unit` | 3 | 067 Cyberpsychosis, 075 Panam Palmer, 103 Take Control |
| `this legend` | 3 | 004 Royce, 073 Jackie Welles, 075 Panam Palmer |
| `this program` | 3 | 030 Carnage at the Colosseum, 104 We Gotta Live Together, 134 Nocturne OP55 N1 |
| `N eddies` | 2 | 126 Rogue Amendiares, 128 Dying Night |
| `a card` | 2 | 014 Meredith Stout, 119 Misty Olszewski |
| `a friendly face-down legend` | 2 | 023 Arasaka Emergency Radioport, 061 Kiroshi Optics |
| `a friendly gear` | 2 | 036 Dum Dum, 045 Gilded Matón |
| `a friendly legend` | 2 | 040 Rogue Amendiares, 134 Nocturne OP55 N1 |
| `a spent rival unit` | 2 | 093 Overwatch, 140 Unlikely Bond |
| `a spent unit` | 2 | 098 (Don't Fear) The Reaper, 105 Wild in the Streets |
| `another unit` | 2 | 018 Screw, 063 The Relic |
| `cards` | 2 | 035 Shattered Memories, 046 Hanako Arasaka |
| `each friendly min gig` | 2 | 106 Alt Cunningham, 137 Three Mouths, One Desire |
| `each friendly value-pair` | 2 | 072 Hanako Arasaka, 088 Sandayu Oda |
| `each of its equipped gear` | 2 | 004 Royce, 036 Dum Dum |
| `each player` | 2 | 035 Shattered Memories, 068 Live with the Aftermath |
| `friendly gigs` | 2 | 008 Chrome Fang, 127 Westbrook Netrunner |
| `pronom : they` | 2 | 032 Gunpoint Diplomacy, 050 MaxTac Suppression Team |
| `that rival` | 2 | 044 Caliber, 057 Wired Reaver |
| `the card's` | 2 | 044 Caliber, 057 Wired Reaver |
| `the opposing rival unit` | 2 | 069 Safety Override, 079 Maelstrom Zealots |
| `N TAG program` | 1 | 005a V |
| `N gigs` | 1 | 029 Bonnie and Clyde |
| `N or more friendly gigs` | 1 | 014 Meredith Stout |
| `N or more friendly units and/or legends` | 1 | 075 Panam Palmer |
| `N or more min gigs` | 1 | 004a Lucyna Kushinada |
| `N program` | 1 | 123 Placide |
| `N programs` | 1 | 118 Maman Brigitte |
| `TAG units` | 1 | 011 Johnny Silverhand |
| `a TAG gear` | 1 | 058 Viktor Vektor |
| `a TAG program` | 1 | 108 Judy Álvarez |
| `a TAG unit` | 1 | 003 Johnny Silverhand |
| `a blue unit or blue gear` | 1 | 011 Jackie Welles |
| `a d2N` | 1 | 037 Kerry Eurodyne |
| `a d6` | 1 | 006 6th Street Recruits |
| `a friendly TAG or TAG unit` | 1 | 107 Evelyn Parker |
| `a friendly TAG unit` | 1 | 001 Yorinobu Arasaka |
| `a friendly d2N` | 1 | 034 Over the Edge |
| `a friendly d4` | 1 | 135 Pyramid Song |
| `a friendly equipped unit` | 1 | 039 River Ward |
| `a friendly equipped unit or legend` | 1 | 042 Alt Cunningham |
| `a friendly face-up legend` | 1 | 082 MaxTac Squadron |
| `a friendly max gig` | 1 | 009 El Sombrerón |
| `a gig's` | 1 | 101 Peace Offering |
| `a player's gig` | 1 | 074 Padre |
| `a ready friendly unit` | 1 | 140 Unlikely Bond |
| `a rival gear` | 1 | 031 Detonate |
| `a rival unequipped unit` | 1 | 118 Maman Brigitte |
| `a rival's` | 1 | 002 Dexter DeShawn |
| `a rival's lowest-power unit` | 1 | 133 Les Élémens |
| `all friendly face-down legends` | 1 | 055 T-Bug |
| `all friendly legends` | 1 | 017 Goro Takemura |
| `all other units` | 1 | 041 Adam Smasher |
| `an TAG unit` | 1 | 022 Yorinobu Arasaka |
| `an equipped unit` | 1 | 067 Cyberpsychosis |
| `an unequipped friendly unit` | 1 | 075 Panam Palmer |
| `another gig` | 1 | 101 Peace Offering |
| `another player's gig` | 1 | 074 Padre |
| `any friendly gig` | 1 | 046 Hanako Arasaka |
| `card's` | 1 | 093 Overwatch |
| `each of a rival's units` | 1 | 081 MaxTac Heavy |
| `each of its equipped gears` | 1 | 067 Cyberpsychosis |
| `each unit` | 1 | 056 Trauma Team Operatives |
| `friendly TAG units` | 1 | 013 Saburo Arasaka |
| `gig` | 1 | 103 Take Control |
| `one of their units` | 1 | 068 Live with the Aftermath |
| `other friendly units` | 1 | 089 Saul Bright |
| `ready another friendly unit` | 1 | 092 Wraith Marauders |
| `rival legends` | 1 | 127 Westbrook Netrunner |
| `rivals` | 1 | 094 Riot Shield |
| `spent rival units` | 1 | 003 Johnny Silverhand |
| `that card's` | 1 | 109 Sasha Yakovleva |
| `that gear's` | 1 | 070 The Heist |
| `that gig's` | 1 | 042 Alt Cunningham |
| `that legend` | 1 | 023 Arasaka Emergency Radioport |
| `the gig` | 1 | 042 Alt Cunningham |
| `the gig's` | 1 | 092 Wraith Marauders |
| `the opposing friendly unit` | 1 | 136 Reboot Optics |
| `their gig` | 1 | 083 Nadia |
| `this gear` | 1 | 096 Zetatech Berserk |
| `this unit's` | 1 | 126 Rogue Amendiares |
| `up to N TAG legends` | 1 | 086 Pepe Najarro |
| `up to N friendly units` | 1 | 089 Saul Bright |
| `up to N gears` | 1 | 001 Viktor Vektor |
| `up to N units` | 1 | 104 We Gotta Live Together |
| `your first TAG gear` | 1 | 057 Viktor Vektor |
| `your legends` | 1 | 086 Pepe Najarro |
| `your next program` | 1 | 106 Alt Cunningham |

## `filters` — Filtres d'une cible (`with …`)

| forme | occ. | cartes |
|---|---|---|
| `with cost N or less` | 12 | 001 Viktor Vektor, 022 Yorinobu Arasaka, 039 River Ward, 044 Caliber … (+8) |
| `with N+ value` | 6 | 003 Johnny Silverhand, 012 Kerry Eurodyne, 015 Octant, 020 V … (+2) |
| `with power N or less` | 5 | 003 Minotaur, 016 Royce, 029 Bonnie and Clyde, 031 Detonate |
| `with an even value` | 2 | 048 Jackie Welles, 066 Bootleg Black Sapphire Show |
| `with an odd value` | 2 | 048 Jackie Welles, 066 Bootleg Black Sapphire Show |
| `with cost equal to` | 2 | 042 Alt Cunningham, 046 Hanako Arasaka |
| `with different values` | 2 | 064 Zetatech Faceplate, 065 Afterparty at Lizzie's |
| `with power N` | 2 | 135 Pyramid Song, 138 Towerfall |
| `with value less than` | 2 | 126 Rogue Amendiares, 127 Westbrook Netrunner |
| `with a value not shared by` | 1 | 060 Gorilla Arms |
| `with cost equal to or less than` | 1 | 093 Overwatch |
| `with less power than` | 1 | 030 Carnage at the Colosseum |
| `with power equal to` | 1 | 092 Wraith Marauders |
| `with power equal to or less than` | 1 | 034 Over the Edge |
| `with value higher than` | 1 | 008 Chrome Fang |
| `with {Blocker}` | 1 | 021 Valentino Guerrera |

## `durations` — Durées et fréquences

| forme | occ. | cartes |
|---|---|---|
| `this turn` | 32 | 002 Dexter DeShawn, 003 Johnny Silverhand, 009 El Sombrerón, 010 Japantown Jonin … (+26) |
| `each turn` | 8 | 001 Yorinobu Arasaka, 011 Jackie Welles, 011 Johnny Silverhand, 022 Yorinobu Arasaka … (+4) |
| `until your next turn` | 6 | 008 Chrome Fang, 084 Pacifica Netrunner, 100 Memory Relapse, 127 Westbrook Netrunner … (+2) |
| `the turn it's played` | 3 | 003 Johnny Silverhand, 083 Nadia, 088 Sandayu Oda |
| `during your turn` | 2 | 004 Royce, 085 Panam Palmer |
| `next turn` | 2 | 107 Evelyn Parker, 122 Mox Inciters |
| `while attacking` | 2 | 013 Saburo Arasaka, 089 Saul Bright |
| `while fighting` | 2 | 014 Meredith Stout, 102 Synapse Burnout |
| `at the end of this turn` | 1 | 067 Cyberpsychosis |
| `once` | 1 | 037 Kerry Eurodyne |
| `the turn they're played` | 1 | 050 MaxTac Suppression Team |

## `connectors` — Conditions, connecteurs et comparaisons

| forme | occ. | cartes |
|---|---|---|
| `if` | 58 | 001 Yorinobu Arasaka, 002 Dexter DeShawn, 003 Johnny Silverhand, 003 Minotaur … (+53) |
| `or` | 44 | 001 Viktor Vektor, 003 Minotaur, 004a Lucyna Kushinada, 011 Jackie Welles … (+33) |
| `you may` | 28 | 009 El Sombrerón, 011 Jackie Welles, 014 Meredith Stout, 022 Yorinobu Arasaka … (+23) |
| `less` | 27 | 001 Viktor Vektor, 001 Yorinobu Arasaka, 003 Minotaur, 015 MT0D12 Flathead … (+22) |
| `more` | 19 | 003 Minotaur, 004a Lucyna Kushinada, 014 Meredith Stout, 016 Royce … (+15) |
| `than` | 19 | 001 Yorinobu Arasaka, 003 Minotaur, 008 Chrome Fang, 015 MT0D12 Flathead … (+15) |
| `for each` | 17 | 003 Johnny Silverhand, 004 Royce, 015 Octant, 030 Carnage at the Colosseum … (+12) |
| `can't` | 12 | 008 Chrome Fang, 015 MT0D12 Flathead, 038 Muamar Reyes, 050 MaxTac Suppression Team … (+8) |
| `if you do` | 11 | 009 El Sombrerón, 036 Dum Dum, 042 Alt Cunningham, 045 Gilded Matón … (+7) |
| `then` | 11 | 001 Yorinobu Arasaka, 005a V, 055 T-Bug, 063 The Relic … (+7) |
| `and` | 10 | 001 Viktor Vektor, 035 Shattered Memories, 037 Kerry Eurodyne, 039 River Ward … (+6) |
| `instead` | 10 | 004a Lucyna Kushinada, 016 Royce, 024 Deadman Transmitter, 029 Bonnie and Clyde … (+6) |
| `can` | 8 | 003 Johnny Silverhand, 017 Ruthless Lowlife, 021 Valentino Guerrera, 022 Yorinobu Arasaka … (+4) |
| `equal to` | 8 | 009 El Sombrerón, 034 Over the Edge, 042 Alt Cunningham, 046 Hanako Arasaka … (+4) |
| `to a minimum of` | 8 | 015 Octant, 030 Carnage at the Colosseum, 056 Trauma Team Operatives, 057 Viktor Vektor … (+4) |
| `even` | 6 | 040 Rogue Amendiares, 048 Jackie Welles, 066 Bootleg Black Sapphire Show, 078 Field Operator … (+2) |
| `may` | 4 | 028 Zhuo, 032 Gunpoint Diplomacy, 035 Shattered Memories, 134 Nocturne OP55 N1 |
| `also` | 3 | 003 Johnny Silverhand, 028 Appetite for Destruction, 071 Goro Takemura |
| `at least` | 3 | 029 Bonnie and Clyde, 059 Adrenaline Converter, 104 We Gotta Live Together |
| `must` | 3 | 094 Riot Shield, 107 Evelyn Parker, 122 Mox Inciters |
| `odd` | 3 | 040 Rogue Amendiares, 048 Jackie Welles, 066 Bootleg Black Sapphire Show |
| `otherwise` | 3 | 036 Dum Dum, 116 Judy Álvarez, 119 Misty Olszewski |
| `would` | 3 | 024 Deadman Transmitter, 042 Alt Cunningham, 073 Jackie Welles |
| `both` | 2 | 135 Pyramid Song, 138 Towerfall |
| `different` | 2 | 064 Zetatech Faceplate, 065 Afterparty at Lizzie's |
| `only` | 2 | 017 Ruthless Lowlife, 058 Viktor Vektor |
| `and/or` | 1 | 075 Panam Palmer |
| `any number of` | 1 | 046 Hanako Arasaka |
| `doesn't` | 1 | 136 Reboot Optics |
| `fewer` | 1 | 103 Take Control |
| `higher` | 1 | 008 Chrome Fang |
| `isn't` | 1 | 042 Alt Cunningham |
| `not` | 1 | 060 Gorilla Arms |
| `the same` | 1 | 074 Padre |
| `unless` | 1 | 115 Jacked-In Voodoo Boy |
| `whether` | 1 | 099 Fool on the Hill |

## `costs` — Coûts, symboles et nombres

| forme | occ. | cartes |
|---|---|---|
| `N` | 130 | 001 Viktor Vektor, 001 Yorinobu Arasaka, 002 Dexter DeShawn, 003 Minotaur … (+78) |
| `value` | 33 | 003 Johnny Silverhand, 008 Chrome Fang, 012 Kerry Eurodyne, 015 Octant … (+24) |
| `cost` | 21 | 001 Viktor Vektor, 022 Yorinobu Arasaka, 039 River Ward, 042 Alt Cunningham … (+15) |
| `+N power` | 15 | 002 Dexter DeShawn, 003 Johnny Silverhand, 004 Royce, 010 Japantown Jonin … (+11) |
| `power` | 15 | 003 Minotaur, 008 Chrome Fang, 016 Royce, 019 Swordwise Huscle … (+9) |
| `for free` | 13 | 022 Yorinobu Arasaka, 023 Arasaka Emergency Radioport, 039 River Ward, 055 T-Bug … (+9) |
| `☆` | 13 | 001 Yorinobu Arasaka, 002 Dexter DeShawn, 003 Minotaur, 015 MT0D12 Flathead … (+9) |
| `N €$` | 12 | 009 El Sombrerón, 015 Octant, 030 Carnage at the Colosseum, 056 Trauma Team Operatives … (+7) |
| `-N €$` | 9 | 003 Johnny Silverhand, 015 Octant, 030 Carnage at the Colosseum, 056 Trauma Team Operatives … (+5) |
| `N €$, {…} (coût d'activation en tête de ligne)` | 9 | 003 Johnny Silverhand, 036 Dum Dum, 071 Goro Takemura, 075 Panam Palmer … (+5) |
| `N+` | 9 | 002 Dexter DeShawn, 003 Johnny Silverhand, 012 Kerry Eurodyne, 015 Octant … (+5) |
| `power equal to` | 5 | 009 El Sombrerón, 034 Over the Edge, 092 Wraith Marauders, 109 Sasha Yakovleva … (+1) |
| `-N power` | 4 | 110 Wakako Okada, 132 Floor It, 135 Pyramid Song, 138 Towerfall |
| `values` | 3 | 046 Hanako Arasaka, 064 Zetatech Faceplate, 065 Afterparty at Lizzie's |
| `{…}: (deux-points après les accolades)` | 3 | 002 Dexter DeShawn, 004a Lucyna Kushinada, 110 Wakako Okada |
| `+N €$` | 1 | 094 Riot Shield |
| `this effect` | 1 | 003 Johnny Silverhand |

## `choices` — Choix

| forme | occ. | cartes |
|---|---|---|
| `// (séparateur d'options)` | 9 | 002 Dexter DeShawn, 032 Gunpoint Diplomacy, 038 Muamar Reyes, 074 Padre … (+4) |
| `choose one effect` | 8 | 002 Dexter DeShawn, 032 Gunpoint Diplomacy, 038 Muamar Reyes, 074 Padre … (+4) |
| `choose both` | 2 | 135 Pyramid Song, 138 Towerfall |
| `choose a card type` | 1 | 119 Misty Olszewski |
| `chooses whether` | 1 | 099 Fool on the Hill |
| `the chosen type` | 1 | 119 Misty Olszewski |
| `these effects` | 1 | 032 Gunpoint Diplomacy |

## `zones` — Zones et positions

| forme | occ. | cartes |
|---|---|---|
| `to your hand` | 14 | 001 Viktor Vektor, 005a V, 014 Meredith Stout, 018 Screw … (+10) |
| `from your trash` | 7 | 005a V, 014 Meredith Stout, 018 Screw, 058 Viktor Vektor … (+3) |
| `the top N cards of your deck` | 6 | 001 Viktor Vektor, 039 River Ward, 046 Hanako Arasaka, 054 Sketchy Ripper … (+2) |
| `the top card of your deck` | 6 | 066 Bootleg Black Sapphire Show, 108 Judy Álvarez, 109 Sasha Yakovleva, 116 Judy Álvarez … (+2) |
| `the rest` | 4 | 001 Viktor Vektor, 046 Hanako Arasaka, 054 Sketchy Ripper, 137 Three Mouths, One Desire |
| `from among them` | 3 | 027 All is Lost, 070 The Heist, 114 Hacked Corpo |
| `from your hand or trash` | 2 | 022 Yorinobu Arasaka, 117 Lizzy Wizzy |
| `from your fixer area` | 1 | 037 Kerry Eurodyne |
| `from your hand` | 1 | 039 River Ward |
| `in a random order` | 1 | 001 Viktor Vektor |
| `in your legends area` | 1 | 086 Pepe Najarro |
| `in your trash` | 1 | 056 Trauma Team Operatives |
| `their gig area` | 1 | 083 Nadia |
| `their hand` | 1 | 035 Shattered Memories |
| `to its owner's hand` | 1 | 120 Modded Kusanagi |
| `to your hand or trash` | 1 | 099 Fool on the Hill |
| `your fixer area` | 1 | 134 Nocturne OP55 N1 |

## `parentheses` — Parenthèses, et leur place

| forme | occ. | cartes |
|---|---|---|
| `ligne entière — (Equip to a friendly Unit or face-up Legend.)` | 16 | 023 Arasaka Emergency Radioport, 024 Deadman Transmitter, 025 Mantis Blades, 026 Satori … (+12) |
| `glose de ☆ — (Street Cred)` | 13 | 001 Yorinobu Arasaka, 002 Dexter DeShawn, 003 Minotaur, 015 MT0D12 Flathead … (+9) |
| `rappel de {Blocker} — (You may spend this Unit to redirect a rival Unit's attack to it instead.)` | 9 | 012 Goro Takemura, 013 La Llorona, 043 Augmented Negotiators, 053 Secondhand Bombus … (+5) |
| `ligne entière — (Units with power 0 don't steal Gigs.)` | 7 | 010 Japantown Jonin, 053 Secondhand Bombus, 054 Sketchy Ripper, 079 Maelstrom Zealots … (+3) |
| `rappel de {Go Solo} — (Pay this Legend's cost to play it as a ready Unit. It can attack this turn. If it leaves the field, remove it from the game.)` | 6 | 001 Adam Smasher, 004 Royce, 005a V, 012 Goro Takemura … (+2) |
| `dans une ligne — (You can only Call a Legend once per turn.)` | 3 | 055 T-Bug, 090 Tyger's Whisper, 131 Chrome Reverie |
| `rappel de {Adrenaline} — (This Unit can attack the turn it's played.)` | 2 | 087 Riding Nomad, 120 Modded Kusanagi |
| `dans une ligne — (A Unit with Adrenaline can attack the turn it's played.)` | 1 | 091 Valentino Street Racer |
| `dans une ligne — (Don't reveal it.)` | 1 | 061 Kiroshi Optics |
| `dans une ligne — (If there are multiple, choose 1.)` | 1 | 133 Les Élémens |
| `dans une ligne — (It can't attack Gig areas.)` | 1 | 017 Ruthless Lowlife |
| `dans une ligne — (Otherwise, keep it on the top of your deck.)` | 1 | 130 Tetratronic Rippler |
| `dans une ligne — (Remove it from the game.)` | 1 | 073 Jackie Welles |
| `dans une ligne — (This Unit can attack the turn it's played.)` | 1 | 059 Adrenaline Converter |
| `dans une ligne — (This Unit steals a Gig with value equal to its power.)` | 1 | 057 Wired Reaver |
| `dans une ligne — (You may only Call a Legend once per turn.)` | 1 | 023 Arasaka Emergency Radioport |
| `dans une ligne — (You still pay its cost.)` | 1 | 106 Alt Cunningham |
| `ligne entière — (Unit, Gear, and Program are card types.)` | 1 | 119 Misty Olszewski |
| `ligne entière — (Units steal an extra Gig for every 10 power.)` | 1 | 013 Saburo Arasaka |
| `rappel de {Go Solo} — (Pay this Legend's cost to play it as a ready Unit. It can attack this turn. When it leaves the field, remove it from the game.)` | 1 | 012 V |

## `flavour` — Texte d'ambiance et noms entre guillemets

| forme | occ. | cartes |
|---|---|---|
| `ligne entière entre guillemets` | 2 | 025 Mantis Blades, 077 Emergency Atlus |
| `[Flavor] … (ligne d'ambiance)` | 1 | 052 Rockn' Rockerboy |
| `[Flavour Text] … (ligne d'ambiance)` | 1 | 007 Animals Wrecker |
| `[Flavour] … (ligne d'ambiance)` | 1 | 124 Psycho Squad |
| `nom entre guillemets : "DEADMAN TRANSMITTER"` | 1 | 024 Deadman Transmitter |
| `nom entre guillemets : "V"` | 1 | 128 Dying Night |
| `nom entre guillemets : "ZHUO: MAINE'S ANSWER"` | 1 | 028 Zhuo |

## `glue` — Mots-outils (lus en dernier, sur ce qui reste)

| forme | occ. | cartes |
|---|---|---|
| `to` | 19 | 002 Dexter DeShawn, 006 6th Street Recruits, 011 Jackie Welles, 013 La Llorona … (+14) |
| `by` | 15 | 002 Dexter DeShawn, 006 6th Street Recruits, 011 Jackie Welles, 013 La Llorona … (+9) |
| `up` | 13 | 002 Dexter DeShawn, 006 6th Street Recruits, 011 Jackie Welles, 013 La Llorona … (+8) |
| `of` | 12 | 034 Over the Edge, 035 Shattered Memories, 044 Caliber, 047 Heywood Ripperdoc … (+7) |
| `for` | 11 | 015 Octant, 030 Carnage at the Colosseum, 032 Gunpoint Diplomacy, 056 Trauma Team Operatives … (+6) |
| `the` | 10 | 034 Over the Edge, 035 Shattered Memories, 037 Kerry Eurodyne, 044 Caliber … (+5) |
| `an` | 4 | 078 Field Operator, 084 Pacifica Netrunner, 100 Memory Relapse, 103 Take Control |
| `a` | 2 | 037 Kerry Eurodyne, 038 Muamar Reyes |
| `from` | 2 | 002 Dexter DeShawn, 075 Panam Palmer |
| `in` | 2 | 037 Kerry Eurodyne, 038 Muamar Reyes |
| `with` | 2 | 072 Hanako Arasaka, 080 MaxTac AV |
| `as` | 1 | 074 Padre |
| `on` | 1 | 037 Kerry Eurodyne |

## Le rapprochement au règlement

Lu dans `document/RULE_Cyberpunk_TCG_EN_2026.md` par trois formes imprimées (`titre`, `guillemets`, `ouverture`) ; « aucune » quand aucune ne trouve le terme, avec le nombre de règles numérotées qui emploient seulement le mot.

### Termes entre accolades

| terme | occ. | impératif | règles | emplois |
|---|---|---|---|---|
| `Adrenaline` | 4 | — | 11.27 (titre) « ADRENALINE » | 2 |
| `Attack` | 13 | — | 8.15 (titre) « ATTACK »<br>11.25 (titre) « ATTACK » | 57 |
| `Blocker` | 16 | — | 11.28 (titre) « BLOCKER » | 5 |
| `Call` | 8 | — | 11.22 (titre) « CALL » | 14 |
| `Defeated` | 7 | — | 11.23 (titre) « DEFEATED » | 11 |
| `Go Solo` | 11 | — | 11.29 (titre) « GO SOLO » | 2 |
| `Play` | 27 | — | 11.7 (titre) « PLAY »<br>11.24 (titre) « PLAY » | 45 |
| `Quick` | 12 | — | 11.30 (titre) « QUICK » | 6 |
| `Spend` | 19 | — | 11.19 (titre) « (SPEND ICON) » | 19 |

### Verbes

| terme | occ. | impératif | règles | emplois |
|---|---|---|---|---|
| `add` | 16 | 12 | aucune | 6 |
| `adjust` | 5 | 4 | 6.4 (ouverture) « Adjust a Gig by incrementing or decrementing its value. » | 1 |
| `attack` | 19 | 0 | 8.15 (titre) « ATTACK »<br>11.25 (titre) « ATTACK »<br>9.1 (guillemets) « “Attack” is a game action in which you spend a friendly ready Unit to attack a valid target, which results in… »<br>9.3 (ouverture) « To attack, you must declare the attack by completing these steps in order. » | 57 |
| `be` | 35 | 0 | aucune | 38 |
| `become` | 1 | 0 | aucune | 14 |
| `bottom-deck` | 14 | 14 | 11.15 (titre) « BOTTOM-DECK »<br>11.15.1 (guillemets) « “Bottom-deck” is a game action in which you place a card (or cards) on the bottom of your deck in a random or… » | 6 |
| `call` | 5 | 0 | 8.12 (titre) « CALL A LEGEND »<br>11.14 (titre) « CALL A LEGEND »<br>11.22 (titre) « CALL » | 14 |
| `control` | 16 | 0 | 1.7.2 (guillemets) « You “control” the pieces currently in your friendly Gig area, field, Legends area, and Eddies area. You’re th… » | 17 |
| `cost` | 1 | 0 | 3.11 (titre) « COST VALUE »<br>11.1 (titre) « COST »<br>3.11.1 (guillemets) « A card’s “cost value” (also referred to as just “cost”) denotes the number of (€$) you must pay to play it. S… »<br>11.1.1 (guillemets) « A “cost” details what you must pay to play a card, activate an effect, or perform a game action. See 11.11 Pa… » | 40 |
| `decrease` | 4 | 3 | 6.4.2 (guillemets) « “Decrease” a Gig by adjusting to a lower number. » | 1 |
| `defeat` | 30 | 18 | 11.6 (titre) « DEFEAT »<br>11.6.1 (guillemets) « “Defeat” is a game process in which you move a Unit, Legend, or Gear from the field or Legends area to your t… » | 6 |
| `differ` | 1 | 0 | aucune | 0 |
| `discard` | 20 | 5 | aucune | 0 |
| `draw` | 43 | 42 | 7.9 (titre) « DRAW 6 CARDS. »<br>11.8 (titre) « DRAW »<br>11.8.1 (guillemets) « “Draw” is a game action in which you move the top card of your deck to your hand. »<br>11.8.2 (guillemets) « When an effect says “Draw X” (where X is a number), take the draw action X number of times. Literally, it mea… »<br>11.8.2.1 (guillemets) « When you “Draw X,” draw each card individually. Do not take multiple cards from the top of your deck at once. »<br>7.9.1 (ouverture) « Draw 6 cards from the top of your deck and add them to your hand. This is your “opening hand.” »<br>7.9.3.3 (ouverture) « Draw 6 cards from the top of your deck and add them to your hand. This is your new opening hand. »<br>8.6.4 (ouverture) « Draw 1. (Add one card from the top of your deck to your hand.) » | 12 |
| `equal` | 5 | 0 | aucune | 7 |
| `equip` | 1 | 1 | 11.9 (titre) « EQUIP »<br>11.9.1 (guillemets) « “Equip” is a game action in which you attach a Gear to a Unit or Legend by placing the card beneath it. When … » | 4 |
| `fight` | 2 | 0 | 11.4 (titre) « FIGHT »<br>11.4.1 (guillemets) « A “fight” is a game process in which two opposing Units compare power to determine at least one loser and pot… » | 27 |
| `gain` | 2 | 0 | aucune | 1 |
| `give` | 16 | 16 | aucune | 0 |
| `have` | 18 | 0 | aucune | 30 |
| `ignore` | 1 | 0 | aucune | 6 |
| `increase` | 5 | 5 | 6.4.1 (guillemets) « “Increase” a Gig by adjusting to a higher number. » | 5 |
| `look at` | 3 | 2 | aucune | 11 |
| `lose a fight` | 2 | 0 | aucune | 10 |
| `lose power` | 1 | 0 | aucune | 10 |
| `move` | 1 | 1 | 11.9.6 (guillemets) « "Move" is a game action in which you unequip a Gear from the Unit or Legend it’s equipped to and equip it to … »<br>11.5.1.6.1 (ouverture) « Move all chosen Gigs from the rival Gig area to the friendly Gig area at the same time. » | 13 |
| `name` | 1 | 0 | 3.9 (titre) « NAME » | 13 |
| `pay` | 3 | 0 | 11.11 (titre) « PAY »<br>11.11.1 (guillemets) « “Pay” is a game action in which you spend a number of Eddies and/or Legends in the Legends area equal to a co… »<br>10.20.4 (ouverture) « Pay all activation costs in the order they appear. When you do, any effects triggered by the activation becom… » | 32 |
| `play` | 28 | 13 | 8.13 (titre) « PLAY A CARD »<br>11.7 (titre) « PLAY »<br>11.24 (titre) « PLAY »<br>4.6 (ouverture) « To play a Unit, reveal the card to your Rival, pay its cost, and place it ready in the field area. »<br>4.10 (ouverture) « To play a Gear, reveal the card to your Rival, pay its cost, and equip it to a friendly Unit or friendly face… »<br>4.14 (ouverture) « To play a Program, reveal the card to your Rival, pay its cost, resolve its effect(s), and immediately move i… »<br>5.6.2 (ouverture) « Play a card by paying its cost and placing it ready on the field. »<br>7.1 (ouverture) « To play a game of Cyberpunk TCG, you must bring these items to the table: a 6-set of polyhedral dice, a legal… »<br>11.1.1.1 (ouverture) « To play a card, you must pay its cost value in the top left corner of the card. See 3.11 Cost Value. »<br>11.7.1 (ouverture) « To play a card, reveal it, pay its cost, and then follow the rules for playing that specific card type detail… » | 45 |
| `ready` | 16 | 14 | 3.5 (guillemets) « “Ready” refers to cards oriented in the vertical position, upright relative to you. »<br>3.8 (ouverture) « To ready a spent card, turn it 90° until it is fully vertical and upright. »<br>8.6.3 (ouverture) « Ready all spent cards in your Legends area, Field, and Eddies area. » | 14 |
| `reroll` | 1 | 1 | aucune | 0 |
| `return` | 1 | 1 | 7.9.3.2 (ouverture) « Return your full opening hand to your deck, then shuffle the deck via the same method you used in {7.6}. » | 5 |
| `reveal` | 7 | 7 | 11.18 (titre) « REVEAL »<br>11.18.1 (guillemets) « "Reveal" is a game action in which you show designated cards to your Rival. » | 15 |
| `roll` | 2 | 0 | 8.6.5.2 (ouverture) « Roll the chosen Gig. The top face when it stops rolling is its value. » | 7 |
| `search` | 6 | 6 | 11.17 (titre) « SEARCH »<br>11.17.1 (guillemets) « “Search” is a game action in which you look at a designated amount of cards. »<br>11.17.1.1 (guillemets) « When an effect says “Search X” (where X is a number), look at X number of cards from the top of your deck. »<br>11.17.2 (guillemets) « Once you fulfill any “Search” requirements, if the card does not tell you where to place the cards afterward,… » | 7 |
| `sell` | 1 | 1 | 3.12 (titre) « SELL TAG »<br>8.11 (titre) « SELL FOR TURN »<br>11.12 (titre) « SELL »<br>11.12.1 (guillemets) « “Sell” is a game action in which you turn a card into an Eddie by placing it face-down in the Eddies area. »<br>11.12.2.2 (guillemets) « An effect that says to “Sell” does not count as a player’s “Sell A Card” Main phase action. »<br>5.8.2 (ouverture) « Sell a card to add it to your Eddies area. See 11.12 Sell. » | 13 |
| `set` | 2 | 1 | 3.14 (titre) « SET INFORMATION »<br>6.5 (guillemets) « “Set” a Gig by changing its face a specific value. » | 5 |
| `share` | 1 | 0 | aucune | 0 |
| `spend` | 13 | 6 | 11.19 (titre) « (SPEND ICON) »<br>3.7 (ouverture) « To spend a ready card, turn it 90° until it is fully horizontal. »<br>5.8.1.3 (ouverture) « Spend one (1) Eddie to pay 1 €$ toward a cost. »<br>9.3.3 (ouverture) « Spend the friendly Unit. » | 19 |
| `steal` | 17 | 1 | 11.5 (titre) « STEAL »<br>11.5.1 (guillemets) « “Steal” is a game process in which you take control of one or more rival Gigs, such that they become friendly… »<br>6.8 (ouverture) « To steal a Gig is to take control of a rival Gig, such that it becomes a friendly Gig. See 11.5 Steal. » | 21 |
| `swap` | 3 | 1 | 6.7 (ouverture) « To swap a Gig is to choose a friendly Gig die and a rival Gig die, then move the friendly Gig die to the riva… » | 3 |
| `trash` | 10 | 8 | 5.9 (titre) « TRASH AREA »<br>11.10 (titre) « TRASH »<br>11.10.1 (guillemets) « When used as a location, “trash” refers to the “Trash area” of the game board. See 5.9 Trash Area. »<br>11.10.2 (guillemets) « When used as an instruction, “trash” refers to the game action in which you reveal the top card of your deck … »<br>11.10.2.1 (guillemets) « When an effect says “trash X” (where X is a number), take the Trash action X number of times. Literally, mean… »<br>11.10.2.1.1 (guillemets) « When you “trash X,” trash each card individually. Do not place multiple cards into your trash at once. » | 20 |
| `use` | 5 | 0 | aucune | 11 |
| `win a fight` | 4 | 0 | aucune | 10 |

## Les lignes hors de toute forme

Mot pour mot, avec leur carte et les mots qu'aucune famille n'a lus.

| carte | ligne | mots non lus |
|---|---|---|
| 106 Alt Cunningham | 1 €$, {Spend} Play a Program from your trash. Bottom-deck it after you play it. (You still pay its cost.) | after |
| 023 Arasaka Emergency Radioport | When this Unit or Legend is spent, you may look at a friendly face-down Legend. If that Legend is ARASAKA or has {Go Solo}, you may Call it for free. (You may only Call a Legend once per turn.) | ARASAKA |
| 078 Field Operator | {Play} If your ☆ (Street Cred) is an even number, draw 1. | number |
| 017 Goro Takemura | {Attack} If all friendly Legends are face-up, this Unit has +5 power this turn. | face-up |
| 011 Johnny Silverhand | This Unit wins all fights against CORPO Units. | against |
| 037 Kerry Eurodyne | When you roll in a Gig from your fixer area, you may ignore the result and reroll it once. | result |
| 037 Kerry Eurodyne | When you roll a min or max value on a Gig, draw 1. If it's a d20, draw 3 instead. | min max |
| 117 Lizzy Wizzy | {Play} You may play a Program with cost 3 or less from your hand or trash for free. Bottom-deck it after you play it. | after |
| 049 Maelstrom Goons | When this Unit steals a Gig, if it's equipped, a Rival discards 1. | equipped |
| 100 Memory Relapse | Spend a rival Unit. It can't ready until your next turn. If your ☆ (Street Cred) is an even number, draw 1. | number |
| 015 MT0D12 Flathead | If you have less ☆ (Street Cred) than a Rival, this Unit can't be blocked. | blocked |
| 038 Muamar Reyes | A friendly Unit can't be defeated in a fight this turn. // Draw 1. | fight |
| 134 Nocturne OP55 N1 | If your fixer area is empty, play this Program for 1 €$. Choose one effect. | empty |
| 084 Pacifica Netrunner | {Play} If your ☆ (Street Cred) is an even number, a rival Unit can't ready until your next turn. | number |
| 075 Panam Palmer | At the end of your turn, if 5 or more friendly Units and/or Legends are equipped, ready them. | equipped |
| 026 Satori | When this Unit wins a fight against a rival Unit, draw 1. | against |
| 035 Shattered Memories | If the total number of discarded cards equals the value of a friendly Gig, draw 2. | total number |
| 103 Take Control | {Quick} A rival Unit steals 1 fewer Gig this turn. If that Unit is an AI, DRONE, or VEHICLE, draw 1. | AI DRONE VEHICLE |
| 057 Wired Reaver | {Spend} [BREACH] If you do, a Rival discards 1. If the card's cost equals the value of a friendly Gig, that Rival discards 1 more. (This Unit steals a Gig with value equal to its power.) | BREACH |
| 028 Zhuo | [CHROME 2] When you play "ZHUO: MAINE'S ANSWER" to this Unit or Legend, this Unit may attack ready Units the first time it attacks this turn. | CHROME |

### Les lignes où aucune famille ne lit rien

Aucune.
