# Index du règlement Riftbound

> Généré depuis `RiftboundCoreRules_en_EN.md` (2 484 lignes). **Le règlement n'est pas
> auto-chargé** — seuls les 9 `.agent/*.md` le sont. Cet index existe pour transformer une
> recherche exploratoire en un saut direct, pas pour économiser du contexte.
>
> Les numéros de ligne se périment dès que le règlement change : **régénérer** avec le script
> en fin de fichier plutôt que corriger à la main.

## Comment chercher

- **Numéro de règle connu** — `grep -nE "^431\.2" RiftboundCoreRules_en_EN.md`.
  L'ancrage `^` compte : sans lui, `431\.` remonte 23 lignes dont les renvois « _See_ rule 431 ».
- **Concept nommé** — les quatre tables ci-dessous, sans tri ni curation.
- **Sujet large** — la table des sections, puis `sed -n 'DÉBUT,FINp'`.

## Trois conventions de nommage, pas une

Le règlement vient d'un PDF de 120 pages produit hors de ce projet. Il nomme ses concepts de
**trois façons** que rien ne signale, et n'en connaître qu'une fait rater le reste en silence :

| Convention | Exemple | Table |
|---|---|---|
| Titre Markdown | `#### 467. Scoring` | Sections |
| Nom en gras | `431. **Burn Out**` | Actions, Mots-clés, Concepts |
| **Titre nu, sans gras ni `#`** | `363. Passive Abilities` | Sous-titres |

Deux pièges vérifiés sur ce document :

- **La troisième convention est invisible aux motifs habituels.** `363. Passive Abilities` —
  la cinquième forme de capacité qu'implémente `Ast/Grammar/AbilityShapeClassifier` — n'est
  ni un titre ni en gras. Idem `165. Rune Pools`, où vit la règle 167 (le Rune Pool se vide au
  *début* de la Main Phase, ce qui autorise le flottement d'énergie).
- **Un nom peut contenir autre chose que des lettres.** Un motif `[A-Za-z ]+` rate
  `819. **Quick-Draw**` à cause du trait d'union — un mot-clé réel, utilisé par 6 cartes du
  corpus. Les motifs ci-dessous utilisent `[^*]+`.

## Complétude — ce que cet index garantit

Recensement de la totalité des 2 484 lignes, par forme :

| Forme | Lignes | Couverture |
|---|---|---|
| Titres `#` | 51 | 45 en « Sections », 6 en « Les quatre parties » (titre + date inclus) |
| Règles `NNN.` | 360 | **161 en gras + 21 titres nus → toutes indexées** |
| Sous-règles `NNN.N.` | 797 | atteintes par `grep -nE "^NNN\."` |
| Sous-règles `NNN.N.x` | 1 175 | idem |
| Lignes vides | 101 | — |
| **Autre forme** | **0** | le document est parfaitement régulier |

**Aucune curation.** Une version antérieure ne gardait que les actions et mots-clés en jugeant
le reste « du bruit » : ce tri écartait `164. Basic Runes` (l'ancrage du KPI 10 de l'analyse de
deck) et toute la taxonomie des capacités. Le critère est désormais mécanique — si une règle
porte un nom, elle est ici. Quelques entrées sont donc des phrases commençant par un terme en
gras (`143. **Units** have multiple…`) : coût d'une ligne, contre le silence de l'inverse.

## Les quatre parties

| Plage | Partie | Lignes |
|---|---|---|
| 000 | Golden and Silver Rules | 5–28 |
| 100 | Game Concepts | 29–649 |
| 300 | Playing the Game | 650–1967 |
| 700 | Additional Rules (mots-clés inclus) | 1968–2484 |

## Actions de jeu (rules 408–444)

Le vocabulaire que le pipeline CardAst manipule (`effectId: play`, `recycle`, `burn`, `kill`…).
`Resources/Knowledge/EffectDictionary.json` doit s'aligner sur cette liste, pas l'inverse.

| Règle | Action | Ligne |
|---|---|---|
| 408 | Game Actions | 1253 |
| 411 | Responsibility | 1265 |
| 413 | Draw | 1275 |
| 414 | Exhaust | 1286 |
| 415 | Ready | 1296 |
| 416 | Recycle | 1305 |
| 417 | Deal | 1317 |
| 418 | Heal | 1341 |
| 419 | Play | 1347 |
| 420 | Move | 1360 |
| 421 | Hide | 1368 |
| 422 | Discard | 1374 |
| 423 | Stun | 1383 |
| 424 | Reveal | 1392 |
| 425 | Counter | 1407 |
| 426 | Buff | 1417 |
| 427 | Banish | 1427 |
| 428 | Kill | 1437 |
| 429 | Add | 1458 |
| 430 | Channel | 1468 |
| 431 | Burn Out | 1477 |
| 432 | Double | 1496 |
| 433 | Swap | 1501 |
| 434 | Attach | 1508 |
| 435 | Detach | 1526 |
| 436 | Predict | 1542 |
| 437 | Prevent | 1551 |
| 438 | Replace | 1573 |
| 439 | Create | 1592 |
| 440 | Burn | 1611 |
| 441 | Empower | 1619 |
| 442 | Disempower | 1630 |
| 443 | Skip | 1636 |
| 444 | Pay | 1647 |

## Mots-clés (rules 805–829)

Ce que `Resources/Knowledge/KeywordDictionary.json` doit refléter. Le dictionnaire porte
**26 entrées pour 25 mots-clés** : `mighty` s'y ajoute légitimement (règle 707, une
*description* et non un mot-clé du glossaire), et c'est le contrôle croisé dictionnaire ↔
règlement qui a révélé l'absence de `Quick-Draw` dans une version antérieure de cette table.

| Règle | Mot-clé | Ligne |
|---|---|---|
| 805 | Accelerate | 2179 |
| 806 | Action | 2192 |
| 807 | Assault | 2209 |
| 808 | Deathknell | 2221 |
| 809 | Deflect | 2235 |
| 810 | Ganking | 2247 |
| 811 | Hidden | 2257 |
| 812 | Legion | 2278 |
| 813 | Reaction | 2287 |
| 814 | Shield | 2305 |
| 815 | Tank | 2317 |
| 816 | Temporary | 2326 |
| 817 | Vision | 2334 |
| 818 | Equip | 2343 |
| 819 | Quick-Draw | 2365 |
| 820 | Repeat | 2373 |
| 821 | Weaponmaster | 2389 |
| 822 | Ambush | 2404 |
| 823 | Hunt | 2414 |
| 824 | Level | 2424 |
| 825 | Unique | 2434 |
| 826 | Backline | 2442 |
| 827 | Empower | 2451 |
| 828 | Empowered | 2465 |
| 829 | Flow | 2474 |

## Sous-titres sans gras

La convention invisible. Plusieurs de ces règles n'existent **que** sous cette forme.

| Règle | Sous-titre | Section | Ligne |
|---|---|---|---|
| 105 | Spaces | Setup | 68 |
| 110 | Setup Process | Setup | 139 |
| 165 | Rune Pools | Runes | 446 |
| 307 | States of the Turn | The Turn | 662 |
| 311 | Priority and Focus | The Turn | 677 |
| 314 | Phases of the Turn | The Turn | 696 |
| 332 | Handling Tasks and Resolving Chain Items | Chains and Showdowns | 819 |
| 363 | Passive Abilities | Abilities | 1048 |
| 367 | Replacement Effects | Abilities | 1060 |
| 376 | Activated Abilities | Abilities | 1094 |
| 382 | Triggered Abilities | Abilities | 1111 |
| 386 | Reflexive Triggers | Abilities | 1183 |
| 389 | Delayed Abilities | Abilities | 1193 |
| 393 | Linked Abilities | Abilities | 1208 |
| 398 | Playing or Activating Abilities | Abilities | 1214 |
| 412 | Types of Actions | Game Actions | 1274 |
| 454 | Recalls | Movement | 1680 |
| 484 | Sanctioned Modes | Modes of Play | 1862 |
| 487 | FFA3 (Skirmish) | Modes of Play | 1885 |
| 488 | FFA4 (War) | Modes of Play | 1894 |
| 804 | Keyword Glossary | Keywords | 2178 |

## Concepts nommés (toutes les autres règles en gras)

| Règle | Concept | Section | Ligne |
|---|---|---|---|
| 052 | Card | Silver Rule | 14 |
| 107 | The Board | Setup | 70 |
| 108 | Non-Board Zones | Setup | 97 |
| 123 | Game Objects | Game Objects | 166 |
| 127 | Ownership | Cards | 174 |
| 128 | Privacy | Cards | 176 |
| 129 | Back Side | Cards | 185 |
| 130 | Front Side | Cards | 190 |
| 131 | Cost | Cards | 197 |
| 132 | Name | Cards | 204 |
| 133 | Category | Cards | 209 |
| 134 | Domain | Cards | 233 |
| 135 | Rules Text | Cards | 242 |
| 136 | Effect Text | Cards | 282 |
| 137 | Might Bonus | Cards | 289 |
| 138 | Flavor Text | Cards | 295 |
| 139 | Illustration | Cards | 298 |
| 141 | Unit is | Units | 303 |
| 142 | Damage | Units | 317 |
| 143 | Units | Units | 328 |
| 144 | Units | Units | 343 |
| 145 | Units | Units | 359 |
| 146 | Units | Units | 364 |
| 148 | Gear | Gear | 369 |
| 149 | Gear | Gear | 383 |
| 150 | Gear | Gear | 387 |
| 151 | Gear | Gear | 393 |
| 152 | Gear | Gear | 398 |
| 161 | Rune | Runes | 425 |
| 162 | Runes | Runes | 431 |
| 163 | Runes | Runes | 432 |
| 164 | Basic Runes | Runes | 440 |
| 170 | Battlefields | Battlefields | 457 |
| 171 | Battlefields | Battlefields | 476 |
| 174 | Legends | Legends | 481 |
| 175 | Legends | Legends | 492 |
| 176 | Legends | Legends | 493 |
| 178 | Game Objects | Legends | 496 |
| 180 | Tokens | Tokens | 509 |
| 189 | Control | Control | 550 |
| 190 | Battlefields | Control | 551 |
| 191 | Everything Else | Control | 573 |
| 198 | Locations | Control | 616 |
| 200 | Locations | Control | 622 |
| 203 | Costs | Control | 628 |
| 204 | Costs | Control | 632 |
| 315 | Start of Turn | The Turn | 697 |
| 316 | Main Phase | The Turn | 717 |
| 317 | Ending Phase | The Turn | 744 |
| 324 | Special Cleanups | Cleanups | 795 |
| 327 | Chains | Chains and Showdowns | 804 |
| 337 | Step 1: Finalize | Chains and Showdowns | 830 |
| 338 | Step 2: Execute | Chains and Showdowns | 837 |
| 339 | Step 3: Pass | Chains and Showdowns | 849 |
| 340 | Step 4: Resolve | Chains and Showdowns | 852 |
| 341 | Showdowns | Chains and Showdowns | 858 |
| 353 | The Process of Play | Playing Cards | 897 |
| 369 | Replacement Effects | Abilities | 1063 |
| 377 | Activated Abilities | Abilities | 1095 |
| 383 | Triggered Abilities | Abilities | 1112 |
| 387 | Reflexive Triggers | Abilities | 1184 |
| 388 | Reflexive Triggers | Abilities | 1190 |
| 390 | Delayed Abilities | Abilities | 1194 |
| 391 | Delayed Abilities | Abilities | 1206 |
| 392 | Delayed Abilities | Abilities | 1207 |
| 394 | Linked Abilities | Abilities | 1209 |
| 396 | Linked Abilities | Abilities | 1212 |
| 400 | Abilities | Abilities | 1216 |
| 446 | Moving | Movement | 1659 |
| 447 | Moving | Movement | 1666 |
| 449 | Spells | Movement | 1673 |
| 451 | Units | Movement | 1677 |
| 452 | Units | Movement | 1678 |
| 456 | Recalls | Movement | 1682 |
| 461 | Combat | Combat | 1695 |
| 462 | Combat | Combat | 1699 |
| 464 | Step 1: The Combat Showdown Step | The Steps of Combat | 1708 |
| 465 | Step 2: The Combat Damage Step | The Steps of Combat | 1726 |
| 466 | Step 3: The Resolution Step | The Steps of Combat | 1746 |
| 468 | Scoring | Scoring | 1773 |
| 702 | Buffs | Buffs | 1972 |
| 704 | Buffs | Buffs | 1982 |
| 707 | Mighty | Mighty | 1989 |
| 713 | Bonus Damage | Bonus Damage | 1997 |
| 717 | Attaching | Attachment | 2010 |
| 718 | Attached | Attachment | 2011 |
| 722 | Inactive | Inactive | 2039 |
| 723 | Rules Text | Inactive | 2042 |
| 724 | Effect Text | Inactive | 2043 |
| 725 | Inactive | Inactive | 2044 |
| 727 | Keywords | Dependent Keywords | 2052 |
| 729 | XP | XP | 2069 |
| 730 | XP | XP | 2073 |
| 731 | XP | XP | 2076 |
| 732 | XP | XP | 2078 |
| 742 | Counters | Special Terms | 2108 |
| 743 | Counters | Special Terms | 2109 |
| 744 | Counters | Special Terms | 2110 |
| 745 | Counters | Special Terms | 2111 |
| 747 | Counters | Special Terms | 2117 |
| 748 | Game Objects | Special Terms | 2118 |
| 749 | Counters | Special Terms | 2119 |

## Sections

| Règle | Section | Ligne |
|---|---|---|
| 001 | Golden Rule | 7 |
| 050 | Silver Rule | 11 |
| 101 | Deck Construction | 31 |
| 104 | Setup | 66 |
| 119 | Game Objects | 161 |
| 125 | Cards | 171 |
| 140 | Units | 301 |
| 147 | Gear | 367 |
| 153 | Spells | 402 |
| 160 | Runes | 423 |
| 169 | Battlefields | 455 |
| 173 | Legends | 479 |
| 179 | Tokens | 507 |
| 188 | Control | 548 |
| 193 | Winning | 594 |
| 197 | Locations | 614 |
| 201 | Costs | 624 |
| 301 | The Turn | 652 |
| 318 | Cleanups | 757 |
| 325 | Chains and Showdowns | 799 |
| 349 | Playing Cards | 886 |
| 360 | Abilities | 1043 |
| 407 | Game Actions | 1251 |
| 445 | Movement | 1657 |
| 459 | Combat | 1691 |
| 463 | The Steps of Combat | 1706 |
| 467 | Scoring | 1771 |
| 473 | Layers | 1793 |
| 481 | Modes of Play | 1844 |
| 649 | Conceding | 1942 |
| 701 | Buffs | 1970 |
| 706 | Mighty | 1987 |
| 712 | Bonus Damage | 1995 |
| 716 | Attachment | 2008 |
| 720 | Inactive | 2034 |
| 726 | Dependent Keywords | 2050 |
| 728 | XP | 2067 |
| 734 | Additional Turns | 2081 |
| 739 | Special Terms | 2088 |
| 741 | Counters | 2106 |
| 750 | Making New Choices | 2121 |
| 756 | Untargetability | 2135 |
| 759 | Naming Cards, Types, and Tags | 2144 |
| 764 | Ignoring Effects | 2156 |
| 800 | Keywords | 2162 |

## Régénération

Dérivé mécaniquement — ne pas éditer à la main.

```bash
F=src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md
sect() { awk -v h="$1" 'index($0,h)==1{f=1;next} /^#### /{if(f)exit} f{print NR": "$0}' "$F"; }

sect "#### 407. Game Actions" | grep -E "^[0-9]+: [0-9]{3}\. \*\*[^*]+\*\*"   # actions
sect "#### 800. Keywords"     | grep -E "^[0-9]+: [0-9]{3}\. \*\*[^*]+\*\*"   # mots-clés
grep -nE "^[0-9]{3}\. \*\*[A-Z]" $F                                            # concepts
awk '/^[0-9]{3}\. [A-Z]/ && !/\*\*/ && !/\.$/ && !/:$/ && length($0)<62' $F     # sous-titres nus
grep -nE "^#{3,4} [0-9]+\. " $F                                                # sections

# Contrôle 1 — forme inattendue : doit afficher 0.
awk '/^$/||/^#/||/^[0-9]+\.[0-9]+\./||/^[0-9]+\. /{next}{c++}END{print c+0}' $F
```

**Contrôle 2 — croiser avec les dictionnaires.** `Resources/Knowledge/*.json` sont les
vocabulaires fermés du pipeline : tout mot-clé du règlement doit s'y retrouver, et toute
entrée du dictionnaire doit s'ancrer dans une règle. Un écart signale soit un trou d'index,
soit un vocabulaire inventé — les deux méritent d'être vus. C'est ce contrôle qui a rattrapé
`Quick-Draw`.

**Borner les blocs par section, pas par plage de numéros.** Un filtre `^4[0-9][0-9]\.`
ramassait `449. **Spells**`, `461. **Combat**`, `464. **Step 1:…**` — des phrases, pas des
actions.
