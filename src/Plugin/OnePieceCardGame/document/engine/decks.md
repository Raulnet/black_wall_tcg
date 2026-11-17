# Ce que les decks en place demandent à un moteur

La mesure de la fiche [E5/0.1](../../../../../docs/tasks/one-piece/E5-moteur/0.1-ce-que-les-quatre-decks-demandent.md) :
pour chaque carte des listes de `Resources/Decks/`, ce qu'elle demande à un moteur, et ce que l'artefact `CardAst` en
dit ou n'en dit pas. Elle fonde le Draft du moteur ([ADR 0250](../../../../../docs/adr/0250-e5-one-piece-s-ouvre-en-draft-un-moteur-en-memoire-sur-les-quatre-decks-en-place.md)) ;
**ce fichier n'est importé par aucun `CLAUDE.md`**, et ses comptes sont à leur place ici, datés par la commande qui les
rejoue.

## Rejouer la mesure

<a id="rejouer"></a>

```bash
make onepiece-ast-generate                                 # les artefacts sont ignorés par git : d'abord eux
python3 tools/onepiece/engine/decks-measure.py --check     # vert quand ce fichier est ce que les entrées donnent
python3 tools/onepiece/engine/decks-measure.py --write     # réécrit le bloc mesuré, rien d'autre ; puis git diff
```

L'outil tourne sur l'hôte (Python 3 standard), sans base ni réseau ni horloge. Il lit les listes (les deux formes du
[`CLAUDE.md` des listes](../../Resources/Decks/CLAUDE.md)), le corpus suivi `Cards/cards.normalized.json`, les
artefacts `Resources/Knowledge/CardAst/` et le registre suivi `resources/ast-coverage/one_piece.cards.json`. Il ne
réécrit que ce qui est entre ses deux marqueurs ; les sections écrites à la main — celle-ci et la
[§ 6](#ce-que-l-artefact-ne-dit-pas) — ne bougent pas.

**Mesuré sur `d30daf00`** (2 941 artefacts, 0 refus, schéma `CardAst` 1.5). Une fiche du compilateur en cours ailleurs
(E4/2.4.3) fera bouger quelques artefacts — l'instruction `attack` : le jour où elle est mergée, `--check` rougit et
`--write` publie l'écart, qui est un résultat, pas un défaut.

**Les deux listes de démonstration se lisent** : elles sont dans la forme à lignes (`4xOP16-002 Izo`), où le numéro est
collé à la quantité ; un comptage qui cherche un numéro entre guillemets ou en début de mot ne les voit pas. Le parseur
du plugin les lit telles quelles (`onepiece:decks:import --dry-run` : six listes lues à blanc, 17, 16, 15, 16, 15 et 17
numéros), et l'outil les lit par la même grammaire. Elles sont mesurées **à part** : le périmètre du Draft est celui
des quatre listes réelles ([ADR 0223](../../../../../docs/adr/0223-le-moteur-one-piece-commence-en-draft-sur-les-decks-en-place-pendant-que-l-ast-se-termine.md)).

<!-- decks-measure:start — généré par tools/onepiece/engine/decks-measure.py, ne pas éditer -->

## 1. Les decks

<a id="decks"></a>

| liste | forme | nom | Leader | Vie | couleurs | cartes du deck | distincts (Leader compris) |
|---|---|---|---|---|---|---|---|
| `black_teach_sabotee_yp_11_08_2026` | JSON | black_teach_sabotee_yp_11_08_2026 | `OP09-081` Marshall.D.Teach | 5 | noir | 50 | 17 |
| `demonstration-ace-rouge` | lignes (démonstration) | Démonstration — Portgas D. Ace, rouge | `OP16-001` Portgas.D.Ace | 5 | rouge | 50 | 16 |
| `demonstration-luffy-vert-bleu` | lignes (démonstration) | Démonstration — Monkey D. Luffy, vert et bleu | `OP16-022` Monkey.D.Luffy | 4 | vert, bleu | 50 | 15 |
| `koala_hand_cream_11_10_2026` | JSON | koala_hand_cream_11_10_2026 | `OP12-081` Koala | 4 | noir, jaune | 50 | 16 |
| `purple_kaido_shimomon_11_12_2026` | JSON | purple_kaido_shimomon_11_12_2026 | `OP17-058` Kaido | 5 | violet | 50 | 15 |
| `robin_dalen_11_12_2026` | JSON | robin_dalen_11_12_2026 | `EB05-010` Nico Robin | 4 | vert, jaune | 50 | 17 |

### Cartes du deck par catégorie, Leader exclu

| liste | evenement | lieu | personnage |
|---|---|---|---|
| `black_teach_sabotee_yp_11_08_2026` | 7 | 4 | 39 |
| `demonstration-ace-rouge` | 6 | 2 | 42 |
| `demonstration-luffy-vert-bleu` | 6 | 0 | 44 |
| `koala_hand_cream_11_10_2026` | 2 | 0 | 48 |
| `purple_kaido_shimomon_11_12_2026` | 8 | 3 | 39 |
| `robin_dalen_11_12_2026` | 5 | 0 | 45 |

### Courbe de coût, Leader exclu (exemplaires)

| liste | 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 | 9 | 10 | — |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `black_teach_sabotee_yp_11_08_2026` | 23 | 6 | 0 | 6 | 8 | 2 | 1 | 0 | 0 | 4 | 0 |
| `demonstration-ace-rouge` | 16 | 4 | 8 | 8 | 7 | 3 | 2 | 2 | 0 | 0 | 0 |
| `demonstration-luffy-vert-bleu` | 14 | 16 | 4 | 8 | 6 | 0 | 2 | 0 | 0 | 0 | 0 |
| `koala_hand_cream_11_10_2026` | 9 | 21 | 0 | 8 | 5 | 4 | 0 | 3 | 0 | 0 | 0 |
| `purple_kaido_shimomon_11_12_2026` | 8 | 4 | 14 | 0 | 0 | 4 | 4 | 0 | 8 | 4 | 4 |
| `robin_dalen_11_12_2026` | 12 | 4 | 4 | 7 | 6 | 10 | 0 | 0 | 0 | 5 | 2 |

La colonne `—` compte les cartes **dont le corpus suivi ne porte pas de coût** : `OP06-115` (evenement), `OP15-078` (evenement).

## 2. Les cartes, une par une

<a id="cartes"></a>

**64 numéros distincts dans les quatre listes réelles**, dont 4 Leaders (un par deck) — 60 sans eux ; **31 dans les deux listes de démonstration** (dont 2 Leaders) ; **95 en tout**, aucun commun aux deux groupes : vrai.

Chaque nœud est résumé, jamais recopié : `up to 1 opponents character [cost≤3]` est un sélecteur, `→t0.i1.target` une anaphore, `if{…}` une condition, `⚠«…»` un texte que l'artefact n'a pas lu. L'artefact entier reste la source.

### `EB04-018` — Megalo

personnage · coût 4 · puissance 4000 · Contre 2000 · attribut sagesse · couleurs vert · mots-clefs imprimés on_play, ko · registre **treated** · robin_dalen_11_12_2026 ×3

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  | may: **rest** this character |  | **ko** up to 1 opponents character [state=rested, power≤8000] | oui |

### `EB04-030` — Kaido

personnage · coût 7 · puissance 9000 · Contre — · attribut frappe · couleurs violet · mots-clefs imprimés ko, on_play, rush · registre **treated** · purple_kaido_shimomon_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | replacement |  |  |  |  |  | remplace{**would ko** this character} → may **return** 1 don_card from field/your to don_deck_zone/your | oui |
| t1 | text | automatic | on_play |  |  | don_minus_x 2 |  | if{your leader has type={Animal Kingdom Pirates}} **gains** this character grants rush /this_turn ; then **rest** up to 1 opponents character [cost≤7] | oui |

### `EB04-031` — King

personnage · coût 6 · puissance 7000 · Contre — · attribut special · couleurs violet · mots-clefs imprimés ko, activate_main, once_per_turn · registre **partial** · purple_kaido_shimomon_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | replacement |  |  |  |  |  | remplace{**would ko** this character} → may **return** 1 don_card from field/your to don_deck_zone/your | oui |
| t1 | text | activated | activate_main | once_per_turn |  |  |  | if{(your leader has type={Animal Kingdom Pirates}) and (self_player has 0 character [other_than(∅), name=[King]])} **add** up to 1 don_card from don_deck_zone/your ; and **set_active** pronoun →t1.i0.target ; and **add** up to 1 don_card ⚠«additional» ; and **rest** pronoun →t1.i2.target | **non** |

### `EB04-032` — Queen

personnage · coût 1 · puissance 1000 · Contre 1000 · attribut frappe · couleurs violet · mots-clefs imprimés on_play, activate_main, once_per_turn · registre **treated** · purple_kaido_shimomon_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  | may: **trash** 1 card [type={Animal Kingdom Pirates}] from hand_zone/your |  | **draw** 2 card | oui |
| t1 | text | activated | activate_main | once_per_turn |  | may: **rest** 2 your don_card |  | if{your leader has type={Animal Kingdom Pirates}} **add** up to 1 don_card from don_deck_zone/your ; and **rest** pronoun →t1.i0.target | oui |

### `EB04-058` — Borsalino

personnage · coût 5 · puissance 6000 · Contre 1000 · attribut special · couleurs jaune · mots-clefs imprimés blocker, on_play · registre **treated** · koala_hand_cream_11_10_2026 ×4, robin_dalen_11_12_2026 ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  | blocker |  |  |  | oui |
| t1 | text | automatic | on_play |  |  |  |  | if{self_player has 2 or less life_card} **add** up to 1 card from deck_zone/your/top to life_zone/your/top | oui |

### `EB05-010` — Nico Robin

leader · coût — · puissance 5000 · Contre — · attribut sagesse · couleurs vert, jaune · mots-clefs imprimés once_per_turn, blocker, ko, activate_main · registre **treated** · robin_dalen_11_12_2026 ×1

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | when{1 your character [attribute=sagesse, ¬has_keyword=blocker] is ko} | once_per_turn |  |  |  | **add** up to 1 card from deck_zone/your/top to life_zone/your/top | oui |
| t1 | text | activated | activate_main | once_per_turn |  |  |  | **set_active** up to 1 your character [attribute=sagesse, power≤6000] | oui |

### `EB05-016` — Nico Robin

personnage · coût 6 · puissance 6000 · Contre 1000 · attribut sagesse · couleurs vert · mots-clefs imprimés your_turn, on_play, trigger · registre **treated** · robin_dalen_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play | your_turn |  |  |  | **play** up to 1 character_card [cost≤5, attribute=sagesse] from hand_zone/your | oui |
| g0 | trigger | automatic |  |  | trigger |  |  | **rest** up to 1 opponents character [cost≤6] | oui |

### `EB05-033` — Nico Robin

personnage · coût 1 · puissance 2000 · Contre 2000 · attribut frappe · couleurs violet · mots-clefs imprimés on_play · registre **unread** · purple_kaido_shimomon_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  |  |  | if{(your leader has type={Straw Hat Crew}) and (definite don_card @field/your ⚠«number of» is ⚠«at least 6 less than the number on your opponent's field»)} **draw** 3 card ; and **trash** 2 card from hand_zone/your ; then **add** up to 4 don_card from don_deck_zone/your as rested | **non** |

### `EB05-046` — Yamato

personnage · coût 4 · puissance 5000 · Contre 1000 · attribut frappe · couleurs noir · mots-clefs imprimés blocker, on_opponents_attack · registre **partial** · black_teach_sabotee_yp_11_08_2026 ×1

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  | opponent_player has indefinite character [base_power≥8000] | **gains** this character power_increase 3000 grants blocker | oui |
| t1 | text | automatic | on_opponents_attack |  |  | may: **trash** 1 card from hand_zone/your |  | if{self_player has 10 or more card @trash_zone/your} **∅** ⚠«your Leader's base power becomes 7000 during this turn» | **non** |

### `EB05-047` — Ripley

personnage · coût 4 · puissance 4000 · Contre 2000 · attribut sagesse · couleurs noir · mots-clefs imprimés on_play · registre **treated** · koala_hand_cream_11_10_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  |  | **gains** this character cost_increase 12 | oui |
| t1 | text | automatic | on_play |  |  | may: **trash** 1 card from hand_zone/your |  | **play** up to 1 character_card [cost≤2] from trash_zone/your | oui |

### `EB05-050` — Atlas

personnage · coût 1 · puissance 2000 · Contre 1000 · attribut sagesse · couleurs jaune · mots-clefs imprimés on_play, trigger · registre **treated** · robin_dalen_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  |  |  | **look_at** 4 card from deck_zone/your/top ; and **reveal** up to 1 card [attribute=sagesse] ; and **add** pronoun →t0.i1.target to hand_zone/your ; then **place** definite rest_of_cards →t0.i0.target to deck_zone/your/bottom/any_order | oui |
| g0 | trigger | automatic |  |  | trigger |  |  | **activate** effect[on_play] of this card | oui |

### `EB05-052` — Gloriosa

personnage · coût 4 · puissance 6000 · Contre — · attribut sagesse · couleurs jaune · mots-clefs imprimés trigger · registre **partial** · robin_dalen_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | replacement |  |  |  |  |  | remplace{**would ∅** self_player ⚠«take damage»} → may **trash** this character | **non** |
| g0 | trigger | automatic |  |  | trigger |  |  | **draw** 2 card ; and **trash** 1 card from hand_zone/your | oui |

### `EB05-055` — Nami

personnage · coût 5 · puissance 6000 · Contre — · attribut sagesse · couleurs jaune · mots-clefs imprimés your_turn, on_play, trigger · registre **treated** · robin_dalen_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play | your_turn |  |  |  | if{your leader has attribute=sagesse} **add** up to 1 card from deck_zone/your/top to life_zone/your/top | oui |
| g0 | trigger | automatic |  |  | trigger | may: **trash** 1 card from hand_zone/your |  | if{self_player has 2 or less life_card} **play** this card | oui |

### `EB05-056` — Nico Olvia

personnage · coût 1 · puissance — · Contre 2000 · attribut sagesse · couleurs jaune · mots-clefs imprimés on_play, trigger · registre **treated** · robin_dalen_11_12_2026 ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  | may: **trash** 1 card [has_keyword=trigger] from hand_zone/your |  | if{your leader is  [name=[Nico Robin]]} **draw** 2 card | oui |
| g0 | trigger | automatic |  |  | trigger |  |  | **play** this card | oui |

### `EB05-057` — Nojiko

personnage · coût 2 · puissance — · Contre 2000 · attribut sagesse · couleurs jaune · mots-clefs imprimés activate_main, once_per_turn, trigger · registre **treated** · robin_dalen_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | activate_main | once_per_turn |  |  |  | **give_don** up to 1 don_card [state=rested] to{1 your leader_or_character [(attribute=special or attribute=sagesse)]} | oui |
| g0 | trigger | automatic |  |  | trigger |  |  | if{self_player has 2 or less life_card} **play** up to 1 character_card [power≤6000, has_keyword=trigger] from hand_zone/your | oui |

### `OP01-094` — Kaido

personnage · coût 10 · puissance 12000 · Contre — · attribut frappe · couleurs violet · mots-clefs imprimés on_play, don_minus_x, ko · registre **treated** · purple_kaido_shimomon_11_12_2026 ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  | don_minus_x 6 |  | if{your leader has type={Animal Kingdom Pirates}} **ko** all character [other_than(∅)] | oui |

### `OP06-115` — You're the One Who Should Disappear.

evenement · coût — · puissance — · Contre — · attribut — · couleurs jaune · mots-clefs imprimés counter, trigger · registre **treated** · robin_dalen_11_12_2026 ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | counter |  |  | may: **trash** 1 card from hand_zone/your |  | **gains** up to 1 your leader_or_character power_increase 3000 /this_battle | oui |
| g0 | trigger | automatic |  |  | trigger |  |  | if{self_player has 0 life_card} may **add** up to 1 card from deck_zone/your/top to life_zone/your/top ; then **trash** 1 card from hand_zone/your | oui |

### `OP07-076` — Slow-Slow Beam Sword

evenement · coût 2 · puissance — · Contre — · attribut — · couleurs violet · mots-clefs imprimés counter, trigger · registre **treated** · purple_kaido_shimomon_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | counter |  |  | don_minus_x 1 |  | **gains** up to 1 your leader_or_character power_increase 2000 /this_battle ; then **rest** up to 1 opponents character | oui |
| g0 | trigger | automatic |  |  | trigger |  |  | **add** up to 1 don_card from don_deck_zone/your ; and **set_active** pronoun →g0.i0.target | oui |

### `OP07-096` — Tempest Kick

evenement · coût 1 · puissance — · Contre — · attribut — · couleurs noir · mots-clefs imprimés main, trigger, ko · registre **treated** · black_teach_sabotee_yp_11_08_2026 ×3

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | main |  |  |  |  | **draw** 1 card ; then if{self_player has 10 or more card @trash_zone/your} **give_modifier** up to 1 opponents character cost_decrease -3 /this_turn | oui |
| g0 | trigger | automatic |  |  | trigger |  |  | **ko** up to 1 opponents character [cost≤3] | oui |

### `OP08-074` — Black Maria

personnage · coût 3 · puissance 2000 · Contre 2000 · attribut special · couleurs violet · mots-clefs imprimés activate_main, once_per_turn · registre **unread** · purple_kaido_shimomon_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | activate_main | once_per_turn |  |  |  | if{self_player has 0 character [other_than(∅), name=[Black Maria]]} **add** up to 5 don_card from don_deck_zone/your ; and **rest** pronoun →t0.i0.target ; then **∅** ⚠«at the end of this turn, return DON!! cards from your field to your DON!! deck until you have the same number of DON!! cards on your field as your opponent» | **non** |

### `OP09-081` — Marshall.D.Teach

leader · coût — · puissance 5000 · Contre — · attribut special · couleurs noir · mots-clefs imprimés on_play, activate_main · registre **treated** · black_teach_sabotee_yp_11_08_2026 ×1

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  |  | **is negate** all (implicit) your effect [has_keyword=on_play] | oui |
| t1 | text | activated | activate_main |  |  | may: **trash** 1 card from hand_zone/your |  | **is negate** all (implicit) opponents effect [has_keyword=on_play] /until_end_of_opponents_next_turn | oui |

### `OP09-083` — Van Augur

personnage · coût 5 · puissance 6000 · Contre 1000 · attribut distance · couleurs noir · mots-clefs imprimés activate_main, on_ko · registre **treated** · black_teach_sabotee_yp_11_08_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | activate_main |  |  | may: **rest** this character |  | if{your leader has type={Blackbeard Pirates}} **give_modifier** up to 1 opponents character cost_decrease -3 /this_turn | oui |
| t1 | text | automatic | on_ko |  |  |  |  | **draw** 1 card | oui |

### `OP09-086` — Jesus Burgess

personnage · coût 4 · puissance 5000 · Contre 1000 · attribut frappe · couleurs noir · mots-clefs imprimés ko · registre **treated** · black_teach_sabotee_yp_11_08_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  |  | **cannot ko** this character by card_effect:opponents | oui |
| t1 | text | permanent |  |  |  |  | your leader has type={Blackbeard Pirates} | **gains** this character power_increase count(card @trash_zone/your)/4×1000 | oui |

### `OP09-089` — Stronger

personnage · coût 1 · puissance — · Contre 2000 · attribut sagesse · couleurs noir · mots-clefs imprimés activate_main · registre **treated** · black_teach_sabotee_yp_11_08_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | activate_main |  |  | may: **trash** 1 card from hand_zone/your ; and **trash** this character |  | if{your leader has type={Blackbeard Pirates}} **draw** 1 card ; then **give_modifier** up to 1 opponents character cost_decrease -2 /this_turn | oui |

### `OP09-090` — Doc Q

personnage · coût 2 · puissance — · Contre 1000 · attribut special · couleurs noir · mots-clefs imprimés activate_main, ko, on_ko · registre **treated** · black_teach_sabotee_yp_11_08_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | activate_main |  |  | may: **rest** this character |  | if{your leader has type={Blackbeard Pirates}} **ko** up to 1 opponents character [cost≤1] | oui |
| t1 | text | automatic | on_ko |  |  |  |  | **draw** 1 card | oui |

### `OP09-091` — Vasco Shot

personnage · coût 2 · puissance 2000 · Contre 1000 · attribut special · couleurs noir · mots-clefs imprimés blocker · registre **treated** · black_teach_sabotee_yp_11_08_2026 ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  | blocker |  |  |  | oui |

### `OP09-093` — Marshall.D.Teach

personnage · coût 10 · puissance 12000 · Contre — · attribut special · couleurs noir · mots-clefs imprimés blocker, activate_main, once_per_turn · registre **partial** · black_teach_sabotee_yp_11_08_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  | blocker |  |  |  | oui |
| t1 | text | activated | activate_main | once_per_turn |  |  |  | if{(your leader has type={Blackbeard Pirates}) and (this character is past_event=past:play/this_turn)} **negate** definite effect ⚠«of up to 1 of your opponent's Leader during this turn» ; then **negate** definite effect ⚠«of up to 1 of your opponent's Characters and that Character cannot attack until the end of your opponent's next turn» | **non** |

### `OP09-095` — Laffitte

personnage · coût 1 · puissance 1000 · Contre 1000 · attribut frappe · couleurs noir · mots-clefs imprimés activate_main · registre **treated** · black_teach_sabotee_yp_11_08_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | activate_main |  |  | may: **rest** 1 your don_card ; and **rest** this character |  | **look_at** 5 card from deck_zone/your/top ; and **reveal** up to 1 card [type={Blackbeard Pirates}] ; and **add** pronoun →t0.i1.target to hand_zone/your ; then **place** definite rest_of_cards →t0.i0.target to deck_zone/your/bottom/any_order | oui |

### `OP09-096` — My Era...Begins!!

evenement · coût 1 · puissance — · Contre — · attribut — · couleurs noir · mots-clefs imprimés main, trigger · registre **treated** · black_teach_sabotee_yp_11_08_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | main |  |  |  |  | **look_at** 3 card from deck_zone/your/top ; and **reveal** up to 1 card [type={Blackbeard Pirates}, other_than=[My Era...Begins!!]] ; and **add** pronoun →t0.i1.target to hand_zone/your ; then **trash** definite rest_of_cards →t0.i0.target | oui |
| g0 | trigger | automatic |  |  | trigger |  |  | **activate** effect[main] of this card | oui |

### `OP09-099` — Fullalead

lieu · coût 1 · puissance — · Contre — · attribut — · couleurs noir · mots-clefs imprimés activate_main · registre **treated** · black_teach_sabotee_yp_11_08_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | activate_main |  |  | may: **trash** 1 card from hand_zone/your ; and **rest** this stage |  | **look_at** 3 card from deck_zone/your/top ; and **reveal** up to 1 card [type={Blackbeard Pirates}] ; and **add** pronoun →t0.i1.target to hand_zone/your ; then **place** definite rest_of_cards →t0.i0.target to deck_zone/your/bottom/any_order | oui |

### `OP09-106` — Nico Olvia

personnage · coût 1 · puissance — · Contre 2000 · attribut sagesse · couleurs jaune · mots-clefs imprimés on_play, trigger · registre **treated** · robin_dalen_11_12_2026 ×3

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  |  |  | **gains** up to 1 your leader [name=[Nico Robin]] power_increase 3000 /this_turn | oui |
| g0 | trigger | automatic |  |  | trigger |  |  | if{your leader is  [name=[Nico Robin]]} **draw** 3 card ; and **trash** 2 card from hand_zone/your | oui |

### `OP10-082` — Kuzan

personnage · coût 5 · puissance 5000 · Contre — · attribut special · couleurs noir · mots-clefs imprimés activate_main · registre **treated** · black_teach_sabotee_yp_11_08_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  |  | **cannot leave** this character from field/None by card_effect:opponents | oui |
| t1 | text | activated | activate_main |  |  | may: **trash** this character |  | **draw** 1 card ; then **play** up to 1 character_card [type={Blackbeard Pirates}, cost≤5, other_than=[Kuzan]] from trash_zone/your | oui |

### `OP11-083` — Caribou

personnage · coût 1 · puissance 2000 · Contre 2000 · attribut special · couleurs noir · mots-clefs imprimés blocker, on_play · registre **treated** · black_teach_sabotee_yp_11_08_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  | blocker |  |  |  | oui |
| t1 | text | automatic | on_play |  |  |  |  | **trash** 2 card from hand_zone/your | oui |

### `OP12-081` — Koala

leader · coût — · puissance 5000 · Contre — · attribut frappe · couleurs noir, jaune · mots-clefs imprimés once_per_turn · registre **partial** · koala_hand_cream_11_10_2026 ×1

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | when{this leader attacks opponents leader} |  |  |  |  | if{self_player has 2 or more character [cost≥8]} **draw** 1 card | oui |
| t1 | text | — |  | once_per_turn |  |  |  | **can activate** this effect ⚠«when your opponent plays a Character with a base cost of 8 or more, or when your opponent plays a Character using a Character's effect» ; actor{opponent_player} **add** 1 card from life_zone/their/top to hand_zone/their | **non** |

### `OP14-108` — Silvers Rayleigh

personnage · coût 6 · puissance 6000 · Contre 1000 · attribut tranche · couleurs jaune · mots-clefs imprimés on_play, ko, trigger · registre **partial** · robin_dalen_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  |  |  | if{your leader is ⚠«multicolored and your opponent has 3 or less Life cards»} **ko** up to 1 opponents character [base_power≤7000] | **non** |
| g0 | trigger | automatic |  |  | trigger |  |  | **activate** effect[on_play] of this card | oui |

### `OP14-118` — You'll Frighten Me... ♡

evenement · coût 1 · puissance — · Contre — · attribut — · couleurs jaune · mots-clefs imprimés counter, trigger · registre **treated** · robin_dalen_11_12_2026 ×3

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | counter |  |  |  |  | if{self_player has 2 or less life_card} actor{up to 1 opponents character [state=active]} **cannot attack** /this_turn | oui |
| g0 | trigger | automatic |  |  | trigger |  |  | **play** up to 1 character_card [power≤6000, has_keyword=trigger] from hand_zone/your | oui |

### `OP15-078` — Mamaragan

evenement · coût — · puissance — · Contre — · attribut — · couleurs violet · mots-clefs imprimés main, counter · registre **treated** · purple_kaido_shimomon_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | main |  |  | don_minus_x 2 |  | **draw** 1 card ; then **rest** up to 1 opponents character [power≤5000] | oui |
| t1 | text | activated | counter |  |  |  |  | **gains** up to 1 your leader_or_character power_increase 1000 /this_battle ; then if{self_player has 6 or less don_card @field/your} **draw** 1 card | oui |

### `OP15-088` — Pirates Docking Six

personnage · coût 5 · puissance 7000 · Contre — · attribut frappe · couleurs noir · mots-clefs imprimés on_play · registre **treated** · koala_hand_cream_11_10_2026 ×1

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  |  | **gains** this character cost_increase 6 | oui |
| t1 | text | automatic | on_play |  |  | may: **trash** 3 card from deck_zone/your/top |  | **play** up to 1 character_card [type={Straw Hat Crew}, cost≤2] from trash_zone/your | oui |

### `OP16-001` — Portgas.D.Ace

leader · coût — · puissance 5000 · Contre — · attribut special · couleurs rouge · mots-clefs imprimés activate_main, once_per_turn, rush · registre **unread** · demonstration-ace-rouge ×1

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | activate_main | once_per_turn |  |  |  | **∅** ⚠«Up to 1 of your [Monkey.D.Luffy] Characters or up to 1 of your Characters with a type including "Whitebeard Pirates", with 8000 power or more, gains [Rush] during this turn» | **non** |

### `OP16-002` — Izo

personnage · coût 1 · puissance 2000 · Contre 1000 · attribut distance · couleurs rouge · mots-clefs imprimés on_play · registre **treated** · demonstration-ace-rouge ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  | may: **reveal** 1 character_card [power=8000] from hand_zone/your |  | **draw** 1 card | oui |

### `OP16-003` — Edward.Newgate

personnage · coût 8 · puissance 10000 · Contre — · attribut special · couleurs rouge · mots-clefs imprimés your_turn, double_attack, on_play · registre **treated** · demonstration-ace-rouge ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  | your_turn |  |  |  | **gains** your leader power_increase 2000 grants double_attack | oui |
| t1 | text | automatic | on_play |  |  | may: **reveal** 2 character_card [power=8000] from hand_zone/your |  | **give_modifier** up to 1 opponents character power_decrease -6000 /this_turn | oui |

### `OP16-004` — Curiel

personnage · coût 7 · puissance 8000 · Contre 2000 · attribut distance · couleurs rouge · mots-clefs imprimés — · registre **no_text** · demonstration-ace-rouge ×2

Aucun effet imprimé.

### `OP16-009` — Speed Jil

personnage · coût 4 · puissance 5000 · Contre 1000 · attribut tranche · couleurs rouge · mots-clefs imprimés on_play, rush · registre **treated** · demonstration-ace-rouge ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  | may: **trash** 1 character_card [power=8000] from hand_zone/your |  | **gains** this character power_increase 2000 grants rush /until_end_of_opponents_next_end_phase | oui |

### `OP16-010` — Namule

personnage · coût 1 · puissance 2000 · Contre 2000 · attribut frappe · couleurs rouge · mots-clefs imprimés on_play, ko · registre **treated** · demonstration-ace-rouge ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  | may: **reveal** 1 character_card [power=8000] from hand_zone/your |  | **ko** up to 1 opponents character [base_power≤2000] | oui |

### `OP16-021` — Moby Dick

lieu · coût 1 · puissance — · Contre — · attribut — · couleurs rouge · mots-clefs imprimés on_play, activate_main · registre **partial** · demonstration-ace-rouge ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  |  |  | if{your leader has type={Whitebeard Pirates}} **look_at** 3 card from deck_zone/your/top ; and **add** up to 1 card to hand_zone/your ; then **place** definite rest_of_cards →t0.i0.target to deck_zone/your/bottom/any_order | oui |
| t1 | text | activated | activate_main |  |  | may: **trash** this stage |  | **give_don** up to 1 don_card [state=rested] to{your leader} ⚠«or 1 of your Characters» | **non** |

### `OP16-022` — Monkey.D.Luffy

leader · coût — · puissance 5000 · Contre — · attribut frappe · couleurs vert, bleu · mots-clefs imprimés activate_main, once_per_turn · registre **treated** · demonstration-luffy-vert-bleu ×1

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | activate_main | once_per_turn |  |  |  | if{all character @field/your is character [type={Impel Down}]} **set_active** up to 2 your don_card | oui |

### `OP16-023` — Arlong

personnage · coût 1 · puissance 3000 · Contre 1000 · attribut tranche · couleurs vert · mots-clefs imprimés — · registre **no_text** · demonstration-luffy-vert-bleu ×4

Aucun effet imprimé.

### `OP16-025` — Bunkov

personnage · coût 2 · puissance 3000 · Contre 2000 · attribut frappe · couleurs vert · mots-clefs imprimés when_attacking · registre **treated** · demonstration-luffy-vert-bleu ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | when_attacking |  |  |  |  | if{self_player has  [name=[Antlerkov]]} **play** up to 1 character_card [cost≤2] from hand_zone/your | oui |

### `OP16-026` — Emporio.Ivankov

personnage · coût 4 · puissance 4000 · Contre 1000 · attribut special · couleurs vert · mots-clefs imprimés on_play · registre **unread** · demonstration-luffy-vert-bleu ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  |  |  | **look_at** 3 card from deck_zone/your/top ; and **reveal** up to 1 card [type={Impel Down}] ⚠«, add it to your hand» ; and **place** definite rest_of_cards →t0.i0.target to deck_zone/your/bottom/any_order ; then **play** up to 1 character_card [cost≤2] from hand_zone/your | **non** |

### `OP16-027` — Jinbe

personnage · coût 2 · puissance 2000 · Contre 2000 · attribut frappe · couleurs vert · mots-clefs imprimés don_x · registre **treated** · demonstration-luffy-vert-bleu ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  | don_x×1 |  |  |  | **gains** this character power_increase 2000 | oui |

### `OP16-032` — Boa Hancock

personnage · coût 7 · puissance 9000 · Contre — · attribut special · couleurs vert · mots-clefs imprimés unblockable, on_play · registre **treated** · demonstration-luffy-vert-bleu ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  | unblockable |  |  |  | oui |
| t1 | text | automatic | on_play |  |  |  |  | **cannot (state rested)** up to 1 opponents character [other_than=[Monkey.D.Luffy]] /until_end_of_opponents_next_end_phase | oui |

### `OP16-034` — Monkey.D.Luffy

personnage · coût 1 · puissance — · Contre 1000 · attribut frappe · couleurs vert · mots-clefs imprimés don_x, your_turn, on_play · registre **partial** · demonstration-luffy-vert-bleu ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  | don_x×1, your_turn |  |  |  | **gains** this character power_increase 1000 ⚠«for each of your Characters with a different card name» | **non** |
| t1 | text | automatic | on_play |  |  |  |  | **look_at** 3 card from deck_zone/your/top ; and **reveal** up to 1 card [type={Impel Down}] ; and **add** pronoun →t1.i1.target to hand_zone/your ; then **place** definite rest_of_cards →t1.i0.target to deck_zone/your/bottom/any_order | oui |

### `OP16-039` — Gum-Gum Twin Jet Pistol

evenement · coût 1 · puissance — · Contre — · attribut — · couleurs vert · mots-clefs imprimés main, double_attack, trigger · registre **treated** · demonstration-luffy-vert-bleu ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | main |  |  |  |  | **gains** up to 1 your card [name=[Monkey.D.Luffy]] grants double_attack /this_turn ; then if{your leader has type={Impel Down}} **rest** up to 2 opponents character [cost≤3] | oui |
| g0 | trigger | automatic |  |  | trigger |  |  | **rest** opponents leader | oui |

### `OP16-044` — Emporio.Ivankov

personnage · coût 2 · puissance 2000 · Contre 1000 · attribut special · couleurs bleu · mots-clefs imprimés blocker · registre **treated** · demonstration-luffy-vert-bleu ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  | blocker |  |  |  | oui |

### `OP16-045` — Crocodile

personnage · coût 4 · puissance 6000 · Contre — · attribut special · couleurs bleu · mots-clefs imprimés blocker, on_play · registre **treated** · demonstration-luffy-vert-bleu ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  | blocker |  |  |  | oui |
| t1 | text | automatic | on_play |  |  | may: **return** 1 your character [cost≥2] to hand_zone/owners |  | **play** up to 1 character_card [type={Impel Down}, cost≤2] from hand_zone/your | oui |

### `OP16-046` — Jinbe

personnage · coût 5 · puissance 6000 · Contre 2000 · attribut frappe · couleurs bleu · mots-clefs imprimés — · registre **no_text** · demonstration-luffy-vert-bleu ×3

Aucun effet imprimé.

### `OP16-048` — Buggy

personnage · coût 5 · puissance 6000 · Contre 1000 · attribut tranche · couleurs bleu · mots-clefs imprimés on_play, once_per_turn, blocker · registre **partial** · demonstration-luffy-vert-bleu ×3

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  |  |  | if{your leader has type={Impel Down}} **draw** 1 card ; and **play** up to 1 card [name=[Prisoner of Impel Down]] from hand_zone/your | oui |
| t1 | text | — |  | once_per_turn |  |  |  | **can activate** this effect ⚠«when your opponent attacks» ; **gains** up to 1 your card [name=[Prisoner of Impel Down]] grants blocker /this_turn | **non** |

### `OP16-049` — Portgas.D.Ace

personnage · coût 3 · puissance — · Contre 1000 · attribut special · couleurs bleu · mots-clefs imprimés activate_main · registre **treated** · demonstration-luffy-vert-bleu ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | activate_main |  |  | may: **rest** this character |  | **draw** 1 card | oui |

### `OP16-052` — Monkey.D.Luffy

personnage · coût 2 · puissance 3000 · Contre 1000 · attribut frappe · couleurs bleu · mots-clefs imprimés activate_main, once_per_turn · registre **unread** · demonstration-luffy-vert-bleu ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | activate_main | once_per_turn |  |  |  | **give_don** up to 1 don_card [state=rested] to{your leader} ⚠«or 1 of your Characters» | **non** |

### `OP16-058` — The Prisoners Are Rioting!!

evenement · coût 1 · puissance — · Contre — · attribut — · couleurs bleu · mots-clefs imprimés main, counter · registre **partial** · demonstration-luffy-vert-bleu ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | main |  |  |  |  | if{self_player has 10 don_card @field/your} **∅** ⚠«all of your [Prisoner of Impel Down] cards' base power becomes 7000 during this turn» | **non** |
| t1 | text | activated | counter |  |  |  |  | **gains** up to 1 your [name=[Buggy]] power_increase 4000 /this_battle | oui |

### `OP16-118` — Portgas.D.Ace

personnage · coût 5 · puissance 6000 · Contre 1000 · attribut special · couleurs rouge · mots-clefs imprimés on_play, on_ko · registre **partial** · demonstration-ace-rouge ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  |  | **∅** ⚠«The counter of all of your Character cards with 8000 power in your hand becomes +2000» | **non** |
| t1 | text | automatic | on_play, on_ko |  |  |  |  | **look_at** 5 card from deck_zone/your/top ; and **alternative** choices{ **reveal** up to 1 [name=[Monkey.D.Luffy]] ‖ or **reveal** up to 1 card [type_including={Whitebeard Pirates}] } ; and **add** pronoun →t1.i1 to hand_zone/your ; then **place** definite rest_of_cards →t1.i0.target to deck_zone/your/bottom/any_order | oui |

### `OP17-009` — Haruta

personnage · coût 4 · puissance 5000 · Contre 1000 · attribut tranche · couleurs rouge · mots-clefs imprimés opponents_turn, on_play, ko · registre **treated** · demonstration-ace-rouge ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  | opponents_turn |  |  |  | **gains** this character power_increase 3000 | oui |
| t1 | text | automatic | on_play |  |  |  |  | **ko** up to 1 opponents character [base_power≤2000] | oui |

### `OP17-012` — Blenheim

personnage · coût 2 · puissance 1000 · Contre 1000 · attribut tranche · couleurs rouge · mots-clefs imprimés blocker, on_ko · registre **treated** · demonstration-ace-rouge ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  | blocker |  |  |  | oui |
| t1 | text | automatic | on_ko |  |  |  |  | **play** up to 1 card [cost=1, type_including={Whitebeard Pirates}] from hand_zone/your | oui |

### `OP17-013` — Portgas.D.Ace

personnage · coût 6 · puissance 6000 · Contre 1000 · attribut special · couleurs rouge · mots-clefs imprimés on_play · registre **treated** · demonstration-ace-rouge ×3

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  | opponent_player has indefinite character [power≥10000] | **give_modifier** this card @hand_zone/your cost_decrease -2 | oui |
| t1 | text | automatic | on_play |  |  |  |  | if{your leader is  [name=[Edward.Newgate]]} **give_modifier** up to 1 opponents character [state=rested] power_decrease -6000 /this_turn | oui |

### `OP17-015` — Marco

personnage · coût 5 · puissance 6000 · Contre 1000 · attribut special · couleurs rouge · mots-clefs imprimés ko, on_ko · registre **treated** · demonstration-ace-rouge ×3

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | replacement |  |  |  |  |  | remplace{**would leave** 1 your character from field/None by card_effect:opponents} → may **ko** this character | oui |
| t1 | text | automatic | on_ko |  |  | may: **trash** 1 card [type_including={Whitebeard Pirates}] from hand_zone/your |  | **play** this character_card from trash_zone/your | oui |

### `OP17-016` — Rakuyo

personnage · coût 3 · puissance 2000 · Contre 2000 · attribut frappe · couleurs rouge · mots-clefs imprimés on_play, ko · registre **treated** · demonstration-ace-rouge ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  |  |  | **ko** up to 2 opponents character [base_power≤2000] | oui |

### `OP17-017` — Ga Ha Ha Ha!!

evenement · coût 1 · puissance — · Contre — · attribut — · couleurs rouge · mots-clefs imprimés counter · registre **unread** · demonstration-ace-rouge ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | counter |  |  |  |  | **∅** ⚠«Up to 1 of your Leader with a type including "Whitebeard Pirates" or up to 1 of your Characters with a type including "Whitebeard Pirates" gains +2000 power during this battle» ; then **give_modifier** up to 1 opponents leader\|character power_decrease -2000 /this_turn | **non** |

### `OP17-019` — I Don't Have Time to Chat with Snot-Nosed Brats

evenement · coût 1 · puissance — · Contre — · attribut — · couleurs rouge · mots-clefs imprimés main, trigger · registre **treated** · demonstration-ace-rouge ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | main |  |  |  |  | **look_at** 5 card from deck_zone/your/top ; and **reveal** up to 1 card [type_including={Whitebeard Pirates}] ; and **add** pronoun →t0.i1.target to hand_zone/your ; then **place** definite rest_of_cards →t0.i0.target to deck_zone/your/bottom/any_order | oui |
| g0 | trigger | automatic |  |  | trigger |  |  | **gains** your leader power_increase 1000 /this_turn | oui |

### `OP17-022` — Shanks

personnage · coût 10 · puissance 12000 · Contre — · attribut tranche · couleurs vert · mots-clefs imprimés rush, on_play · registre **treated** · robin_dalen_11_12_2026 ×3

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  | rush |  |  |  | oui |
| t1 | text | automatic | on_play |  |  |  |  | **set_active** up to 2 your don_card ; then **rest** all opponents character | oui |

### `OP17-058` — Kaido

leader · coût — · puissance 5000 · Contre — · attribut special · couleurs violet · mots-clefs imprimés when_attacking, on_opponents_attack, once_per_turn · registre **treated** · purple_kaido_shimomon_11_12_2026 ×1

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | when_attacking, on_opponents_attack | once_per_turn |  | don_minus_x 1 |  | **give_modifier** up to 1 opponents character power_decrease -2000 /this_turn | oui |

### `OP17-061` — Lead Performers

personnage · coût 9 · puissance 11000 · Contre — · attribut frappe, special · couleurs violet · mots-clefs imprimés on_play, activate_main · registre **partial** · purple_kaido_shimomon_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  | don_minus_x 1 |  | if{your leader has type={Animal Kingdom Pirates}} **add** up to 1 card from deck_zone/your/top to life_zone/your/top | oui |
| t1 | text | activated | activate_main |  |  | may: **trash** this character |  | **play** up to 1 [name=[King]] ⚠«, [Queen], or [Jack] from your hand» | **non** |

### `OP17-063` — Kaido

personnage · coût 10 · puissance 12000 · Contre — · attribut frappe · couleurs violet · mots-clefs imprimés activate_main, once_per_turn, ko · registre **unread** · purple_kaido_shimomon_11_12_2026 ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  |  | **∅** ⚠«All Character cards in your hand without a Counter have a +1000 Counter» | **non** |
| t1 | text | activated | activate_main | once_per_turn |  | don_minus_x 1 |  | if{this character is past_event=past:play/this_turn} **negate** definite effect ⚠«of up to 1 of your opponent's Characters with a cost of 6 or less during this turn» ; and **ko** pronoun →t1.i0.target | **non** |

### `OP17-065` — Queen

personnage · coût 9 · puissance 10000 · Contre — · attribut frappe · couleurs violet · mots-clefs imprimés banish, on_play · registre **treated** · purple_kaido_shimomon_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  | banish |  |  |  | oui |
| t1 | text | automatic | on_play |  |  | don_minus_x 1 |  | **draw** 1 card ; and actor{up to 2 opponents character [cost≤5]} **cannot attack** /until_end_of_opponents_next_end_phase | oui |

### `OP17-073` — Basil Hawkins

personnage · coût 3 · puissance 1000 · Contre 2000 · attribut tranche · couleurs violet · mots-clefs imprimés on_play · registre **unread** · purple_kaido_shimomon_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  | may: **trash** 1 card from hand_zone/your |  | if{your leader has type={Animal Kingdom Pirates}} **add** up to 1 don_card ⚠«as active from your DON!! deck» | **non** |

### `OP17-074` — Yamato

personnage · coût 3 · puissance 1000 · Contre 1000 · attribut frappe · couleurs violet · mots-clefs imprimés blocker, on_play · registre **treated** · purple_kaido_shimomon_11_12_2026 ×3

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  | blocker |  |  |  | oui |
| t1 | text | automatic | on_play |  |  |  |  | **add** up to 1 don_card from don_deck_zone/your as rested | oui |

### `OP17-080` — Usopp

personnage · coût 2 · puissance 2000 · Contre 1000 · attribut distance · couleurs noir · mots-clefs imprimés on_play · registre **treated** · koala_hand_cream_11_10_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  | indefinite character [cost≥12] is | **gains** this character power_increase 3000 | oui |
| t1 | text | automatic | on_play |  |  |  |  | **look_at** 3 card from deck_zone/your/top ; and **reveal** up to 1 card [type={Elbaph}] ; and **add** pronoun →t1.i1.target to hand_zone/your ; then **trash** definite rest_of_cards →t1.i0.target | oui |

### `OP17-081` — Gerd

personnage · coût 2 · puissance 3000 · Contre 2000 · attribut tranche · couleurs noir · mots-clefs imprimés on_play · registre **treated** · koala_hand_cream_11_10_2026 ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  | your leader has type={Elbaph} | **gains** this character cost_increase 12 | oui |
| t1 | text | automatic | on_play |  |  | may: **trash** 1 card from hand_zone/your |  | **add** up to 1 character_card [cost≤8, other_than=[Gerd]] from trash_zone/your to hand_zone/your | oui |

### `OP17-082` — Sanji

personnage · coût 2 · puissance 2000 · Contre 1000 · attribut frappe · couleurs noir · mots-clefs imprimés on_play · registre **treated** · koala_hand_cream_11_10_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  | indefinite character [cost≥12] is | **gains** this character power_increase 3000 | oui |
| t1 | text | automatic | on_play |  |  |  |  | **draw** 2 card ; and **trash** 2 card from hand_zone/your | oui |

### `OP17-083` — Jinbe

personnage · coût 2 · puissance 2000 · Contre 1000 · attribut frappe · couleurs noir · mots-clefs imprimés blocker · registre **treated** · koala_hand_cream_11_10_2026 ×3

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  | indefinite character [cost≥12] is | **gains** this character power_increase 3000 grants blocker | oui |

### `OP17-084` — Tony Tony.Chopper

personnage · coût 1 · puissance 2000 · Contre 2000 · attribut frappe · couleurs noir · mots-clefs imprimés on_play, unblockable · registre **treated** · koala_hand_cream_11_10_2026 ×3

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  |  |  | if{indefinite character [cost≥12] is} **gains** up to 1 your character grants unblockable /this_turn | oui |

### `OP17-086` — Nami

personnage · coût 1 · puissance 2000 · Contre 1000 · attribut special · couleurs noir · mots-clefs imprimés on_play · registre **treated** · koala_hand_cream_11_10_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  | may: **trash** 1 card [type={Elbaph}] from hand_zone/your |  | **draw** 2 card | oui |

### `OP17-087` — Nico Robin

personnage · coût 2 · puissance 2000 · Contre 1000 · attribut frappe · couleurs noir · mots-clefs imprimés on_play · registre **treated** · koala_hand_cream_11_10_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  | indefinite character [cost≥12] is | **gains** this character power_increase 3000 | oui |
| t1 | text | automatic | on_play |  |  |  |  | if{indefinite character [cost≥12] is} **give_modifier** up to 1 opponents character power_decrease -3000 /this_turn | oui |

### `OP17-089` — Jaguar.D.Saul

personnage · coût 4 · puissance 6000 · Contre — · attribut frappe · couleurs noir · mots-clefs imprimés on_play · registre **treated** · koala_hand_cream_11_10_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  |  | **gains** this character cost_increase 12 | oui |
| t1 | text | automatic | on_play |  |  |  |  | **look_at** 3 card from deck_zone/your/top ; and **reveal** up to 1 card [type={Elbaph}] ; and **add** pronoun →t1.i1.target to hand_zone/your ; then **trash** definite rest_of_cards →t1.i0.target | oui |

### `OP17-093` — Monkey.D.Luffy

personnage · coût 8 · puissance 8000 · Contre — · attribut frappe · couleurs noir · mots-clefs imprimés rush, on_play · registre **treated** · koala_hand_cream_11_10_2026 ×3

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  | indefinite character [cost≥12] is | **gains** this character grants rush | oui |
| t1 | text | automatic | on_play |  |  |  |  | **draw** 1 card ; and **play** up to 1 character_card [cost≤2] from trash_zone/your | oui |

### `OP17-095` — Roronoa Zoro

personnage · coût 2 · puissance 2000 · Contre 2000 · attribut tranche · couleurs noir · mots-clefs imprimés — · registre **treated** · koala_hand_cream_11_10_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  | indefinite character [cost≥12] is | **gains** this character power_increase 3000 | oui |
| t1 | text | replacement |  |  |  |  |  | remplace{**would leave** 1 your character from field/None by card_effect:opponents} → may **place** 3 card from trash_zone/your to deck_zone/your/bottom/any_order | oui |

### `OP17-098` — Gum-Gum Kong Gun

evenement · coût 1 · puissance — · Contre — · attribut — · couleurs noir · mots-clefs imprimés main, ko, counter · registre **treated** · koala_hand_cream_11_10_2026 ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | main |  |  | may: **rest** 6 your don_card |  | if{indefinite character [cost≥12] is} **ko** up to 2 opponents character [cost≤6] | oui |
| t1 | text | activated | counter |  |  |  |  | **gains** your leader power_increase 3000 /this_battle | oui |

### `OP17-109` — Charlotte Pudding

personnage · coût 3 · puissance 4000 · Contre 1000 · attribut sagesse · couleurs jaune · mots-clefs imprimés on_play, trigger · registre **treated** · robin_dalen_11_12_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play |  |  | may: **trash** 1 card [has_keyword=trigger] from hand_zone/your |  | **draw** 3 card | oui |
| g0 | trigger | automatic |  |  | trigger |  |  | **look_at** 5 card from deck_zone/your/top ; and **reveal** up to 1 card [type={Big Mom Pirates}] ; and **add** pronoun →g0.i1.target to hand_zone/your ; then **place** definite rest_of_cards →g0.i0.target to deck_zone/your/bottom/any_order | oui |

### `OP17-112` — Charlotte Linlin

personnage · coût 10 · puissance 12000 · Contre — · attribut special · couleurs jaune · mots-clefs imprimés your_turn, trigger, on_play · registre **unread** · robin_dalen_11_12_2026 ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  | your_turn |  |  |  | **∅** ⚠«The base power of all of your Characters with a [Trigger] and 4000 base power becomes 8000» | **non** |
| t1 | text | automatic | on_play |  |  |  |  | **draw** 1 card ; then **choose** 1 choices{ **add** up to 1 card from deck_zone/your/top to life_zone/your/top ‖ **add** up to 1 card from life_zone/opponents/top to hand_zone/owners } | **non** |

### `OP17-114` — Sweet 3 Generals

personnage · coût 6 · puissance 4000 · Contre 1000 · attribut tranche, frappe · couleurs jaune · mots-clefs imprimés your_turn, on_play, trigger · registre **treated** · robin_dalen_11_12_2026 ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | on_play | your_turn |  | may: **rest** 2 your don_card |  | **draw** 1 card ; and **add** up to 1 card from deck_zone/your/top to life_zone/your/top ; then **give_modifier** up to 2 opponents character power_decrease -3000 /this_turn | oui |
| g0 | trigger | automatic |  |  | trigger |  |  | **play** this card | oui |

### `OP17-119` — Loki

personnage · coût 6 · puissance 8000 · Contre — · attribut frappe · couleurs noir · mots-clefs imprimés on_play, ko · registre **unread** · koala_hand_cream_11_10_2026 ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  |  | **gains** this character cost_increase 12 ; and if{pronoun →t0.i0.target is ⚠«your opponent's turn»} **gains** this character power_increase 3000 | **non** |
| t1 | text | automatic | on_play |  |  |  |  | **ko** opponents character ⚠«with a total cost of 4 or less» | **non** |

### `OP18-014` — Portgas.D.Ace

personnage · coût 3 · puissance 5000 · Contre — · attribut special · couleurs rouge · mots-clefs imprimés when_attacking, rush · registre **treated** · demonstration-ace-rouge ×4

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | automatic | when_attacking |  |  |  |  | **gains** up to 1 your character [type={Alabasta}] grants rush /this_turn | oui |

### `PRB02-015` — Shiryu

personnage · coût 4 · puissance 5000 · Contre 1000 · attribut tranche · couleurs noir · mots-clefs imprimés blocker, on_ko, ko · registre **treated** · black_teach_sabotee_yp_11_08_2026 ×1

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  |  |  | your leader has type={Blackbeard Pirates} | **gains** this character cost_increase 4 grants blocker | oui |
| t1 | text | automatic | on_ko |  |  |  |  | if{your leader has type={Blackbeard Pirates}} **ko** up to 1 opponents character [base_cost≤4] | oui |

### `ST04-017` — Onigashima Island

lieu · coût 3 · puissance — · Contre — · attribut — · couleurs violet · mots-clefs imprimés activate_main · registre **treated** · purple_kaido_shimomon_11_12_2026 ×3

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | activate_main |  |  | may: **rest** this stage |  | if{your leader has type={Animal Kingdom Pirates}} **add** up to 1 don_card from don_deck_zone/your ; and **rest** pronoun →t0.i0.target | oui |

### `ST27-003` — Kuzan

personnage · coût 6 · puissance 6000 · Contre 1000 · attribut special · couleurs noir · mots-clefs imprimés blocker, on_ko · registre **treated** · black_teach_sabotee_yp_11_08_2026 ×2

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | permanent |  |  | blocker |  |  |  | oui |
| t1 | text | automatic | on_ko |  |  |  |  | **play** up to 1 character_card [type={Blackbeard Pirates}, cost≤5] from trash_zone/your as rested | oui |

### `ST27-005` — Marshall.D.Teach

personnage · coût 7 · puissance 8000 · Contre — · attribut special · couleurs noir · mots-clefs imprimés activate_main, ko, on_ko · registre **treated** · black_teach_sabotee_yp_11_08_2026 ×1

| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | instructions | lu |
|---|---|---|---|---|---|---|---|---|---|
| t0 | text | activated | activate_main |  |  | may: **rest** this character |  | **ko** up to 1 character [cost≤3] | oui |
| t1 | text | automatic | on_ko |  |  |  |  | **add** up to 1 card [color=noir] from trash_zone/your to hand_zone/your | oui |

## 3. Les comptes

<a id="comptes"></a>

Un compte est un nombre d'**occurrences** (d'effets, de fenêtres, d'instructions) sur les cartes distinctes, puis le même multiplié par les exemplaires que les quatre listes réelles jouent ; les démonstrations sont à part. Les options d'un `choose` et d'une alternative sont comptées comme des instructions ; l'événement qu'un remplacement remplace ne l'est pas (il est compté sous « remplacement » au [§ 5](#executable)).

### Effets par catégorie

<a id="par-categorie"></a>

| | 4 decks, cartes distinctes | 4 decks, pondéré par les exemplaires | démonstrations, distinctes |
|---|---|---|---|
| `automatic` | 56 | 178 | 20 |
| `permanent` | 27 | 84 | 10 |
| `activated` | 26 | 84 | 10 |
| `replacement` | 4 | 16 | 1 |
| `—` | 1 | 1 | 1 |

### Par fenêtre

<a id="par-fenetre"></a>

Un effet à deux fenêtres (`[On Play]/[On K.O.]`) compte une fois par fenêtre.

| | 4 decks, cartes distinctes | 4 decks, pondéré par les exemplaires | démonstrations, distinctes |
|---|---|---|---|
| `on_play` | 32 | 111 | 14 |
| `(aucune — permanent)` | 27 | 84 | 10 |
| `activate_main` | 17 | 56 | 5 |
| `[Trigger] (10.1.5)` | 15 | 51 | 2 |
| `(aucune — replacement)` | 4 | 16 | 1 |
| `counter` | 5 | 15 | 2 |
| `main` | 4 | 13 | 3 |
| `on_ko` | 5 | 12 | 3 |
| `on_opponents_attack` | 2 | 2 | 0 |
| `when_attacking` | 1 | 1 | 2 |
| `(aucune — —)` | 1 | 1 | 1 |
| `when:attacks` | 1 | 1 | 0 |
| `when:ko` | 1 | 1 | 0 |

### Par mot-clef d'effet

<a id="par-mot-clef"></a>

| | 4 decks, cartes distinctes | 4 decks, pondéré par les exemplaires | démonstrations, distinctes |
|---|---|---|---|
| `imprimé seul : trigger` | 15 | 51 | 2 |
| `imprimé seul : blocker` | 6 | 21 | 3 |
| `donné (gains) : rush` | 2 | 7 | 2 |
| `donné (gains) : blocker` | 3 | 5 | 1 |
| `imprimé seul : banish` | 1 | 4 | 0 |
| `donné (gains) : unblockable` | 1 | 3 | 0 |
| `imprimé seul : rush` | 1 | 3 | 0 |
| `donné (gains) : double_attack` | 0 | 0 | 2 |
| `imprimé seul : unblockable` | 0 | 0 | 1 |

### Par restriction

<a id="par-restriction"></a>

| | 4 decks, cartes distinctes | 4 decks, pondéré par les exemplaires | démonstrations, distinctes |
|---|---|---|---|
| `once_per_turn` | 10 | 26 | 4 |
| `your_turn` | 4 | 12 | 2 |
| `don_x` | 0 | 0 | 2 |
| `opponents_turn` | 0 | 0 | 1 |

### Par forme de coût

<a id="par-cout"></a>

Une ligne par action de coût, plus une ligne par coût qui dit s'il est imprimé « You may ».

| | 4 decks, cartes distinctes | 4 decks, pondéré par les exemplaires | démonstrations, distinctes |
|---|---|---|---|
| `— dont « You may » (optional)` | 25 | 76 | 8 |
| `trash card from hand_zone` | 13 | 40 | 1 |
| `don_minus_x` | 8 | 25 | 0 |
| `— sans « You may »` | 8 | 25 | 0 |
| `rest this` | 7 | 23 | 1 |
| `rest don_card` | 4 | 12 | 0 |
| `trash this` | 3 | 12 | 1 |
| `trash card from deck_zone` | 1 | 1 | 0 |
| `reveal character_card from hand_zone` | 0 | 0 | 3 |
| `return character` | 0 | 0 | 1 |
| `trash character_card from hand_zone` | 0 | 0 | 1 |

### Par verbe, avec ou sans prédicat

<a id="par-verbe"></a>

`cannot attack`, `would ko` : le prédicat puis le verbe ; `gains` : un prédicat seul ; `is negate` : le passif « are negated » ; `alternative` : une instruction faite de deux options.

| | 4 decks, cartes distinctes | 4 decks, pondéré par les exemplaires | démonstrations, distinctes |
|---|---|---|---|
| `add` | 27 | 89 | 4 |
| `gains` | 22 | 69 | 10 |
| `draw` | 20 | 68 | 3 |
| `play` | 12 | 37 | 6 |
| `trash` | 10 | 37 | 0 |
| `rest` | 9 | 34 | 2 |
| `look_at` | 7 | 28 | 5 |
| `reveal` | 7 | 28 | 5 |
| `ko` | 10 | 26 | 4 |
| `place` | 5 | 20 | 5 |
| `give_modifier` | 6 | 18 | 4 |
| `set_active` | 4 | 12 | 1 |
| `activate` | 3 | 12 | 0 |
| `negate` | 3 | 10 | 0 |
| `∅` | 4 | 9 | 4 |
| `return` | 2 | 8 | 0 |
| `cannot attack` | 2 | 7 | 0 |
| `give_don` | 1 | 4 | 2 |
| `cannot ko` | 1 | 4 | 0 |
| `cannot leave` | 1 | 4 | 0 |
| `is negate` | 2 | 2 | 0 |
| `choose` | 1 | 2 | 0 |
| `can activate` | 1 | 1 | 1 |
| `alternative` | 0 | 0 | 1 |
| `cannot (state rested)` | 0 | 0 | 1 |

### Par durée

<a id="par-duree"></a>

« (aucune) » compte les `gains`, `cannot` et `give_modifier` qui n'en portent pas.

| | 4 decks, cartes distinctes | 4 decks, pondéré par les exemplaires | démonstrations, distinctes |
|---|---|---|---|
| `(aucune) sur gains, effet permanent` | 15 | 47 | 4 |
| `this_turn` | 10 | 31 | 7 |
| `this_battle` | 4 | 12 | 1 |
| `until_end_of_opponents_next_end_phase` | 1 | 4 | 2 |
| `(aucune) sur cannot ko, effet permanent` | 1 | 4 | 0 |
| `(aucune) sur cannot leave, effet permanent` | 1 | 4 | 0 |
| `until_end_of_opponents_next_turn` | 1 | 1 | 0 |
| `(aucune) sur give_modifier, effet permanent` | 0 | 0 | 1 |

### Par genre de cible

<a id="par-cible"></a>

Le rôle (`target` subit, `actor` accomplit, `recipient` reçoit), le côté (le propriétaire du sélecteur) et la quantité (`up_to_n` = « jusqu'à n »).

| | 4 decks, cartes distinctes | 4 decks, pondéré par les exemplaires | démonstrations, distinctes |
|---|---|---|---|
| `target · sans propriétaire (au choix des deux côtés) · exactly_n` | 38 | 132 | 8 |
| `target · sans propriétaire (au choix des deux côtés) · jusqu'à n` | 37 | 122 | 13 |
| `target · une anaphore (refersTo) · sans quantité` | 21 | 81 | 8 |
| `target · cette carte · sans quantité` | 23 | 72 | 8 |
| `target · celles de l'adversaire · jusqu'à n` | 16 | 51 | 8 |
| `target · ses propres cartes · jusqu'à n` | 7 | 20 | 5 |
| `target · déterminé (anaphore) · sans quantité` | 3 | 10 | 0 |
| `actor · celles de l'adversaire · jusqu'à n` | 2 | 7 | 0 |
| `target · celles de l'adversaire · all` | 2 | 4 | 0 |
| `target · celles de l'adversaire · sans quantité` | 1 | 4 | 1 |
| `recipient · ses propres cartes · exactly_n` | 1 | 4 | 0 |
| `target · ses propres cartes · sans quantité` | 1 | 2 | 2 |
| `target · sans propriétaire (au choix des deux côtés) · all` | 1 | 2 | 0 |
| `actor · un joueur · sans quantité` | 1 | 1 | 0 |
| `target · ses propres cartes · all` | 1 | 1 | 0 |
| `recipient · ses propres cartes · sans quantité` | 0 | 0 | 2 |

## 4. Les cartes à reste, par poids

<a id="restes"></a>

Les cartes dont l'état au registre n'est ni `treated` ni `no_text`, rangées par exemplaires joués dans les quatre listes réelles, puis par numéro. **C'est la liste de travail de la session qui termine l'AST.** Le texte est celui que le registre nomme (`kind` : `fragment` = un `_unparsed`, `cause` = un nœud non résolu qui porte son diagnostic).

### Les quatre listes réelles — 13 cartes sur 64, 42 exemplaires sur 204, Leader compris

| poids | numéro | nom | decks | état | nœud | genre | texte non lu | famille |
|---|---|---|---|---|---|---|---|---|
| 4 | `EB04-031` | King | purple_kaido_shimomon_11_12_2026 ×4 | partial | `t1.i2.target` | fragment | additional | unnamed |
| 4 | `EB05-033` | Nico Robin | purple_kaido_shimomon_11_12_2026 ×4 | unread | `t0.i0.c.c1.subject` | fragment | number of | unnamed |
|  | | | |  | `t0.i0.c.c1` | fragment | at least 6 less than the number on your opponent's field | unnamed |
| 4 | `EB05-052` | Gloriosa | robin_dalen_11_12_2026 ×4 | partial | `t0.r` | fragment | take damage | unnamed |
| 4 | `OP08-074` | Black Maria | purple_kaido_shimomon_11_12_2026 ×4 | unread | `t0.i2` | fragment | at the end of this turn, return DON!! cards from your field to your DON!! deck until you have the same number of DON!! cards on your field as your opponent | unnamed |
| 4 | `OP09-093` | Marshall.D.Teach | black_teach_sabotee_yp_11_08_2026 ×4 | partial | `t1.i0` | fragment | of up to 1 of your opponent's Leader during this turn | unnamed |
|  | | | |  | `t1.i1` | fragment | of up to 1 of your opponent's Characters and that Character cannot attack until the end of your opponent's next turn | unnamed |
| 4 | `OP14-108` | Silvers Rayleigh | robin_dalen_11_12_2026 ×4 | partial | `t0.i0.c` | fragment | multicolored and your opponent has 3 or less Life cards | unnamed |
| 4 | `OP17-061` | Lead Performers | purple_kaido_shimomon_11_12_2026 ×4 | partial | `t1.i0` | fragment | , [Queen], or [Jack] from your hand | unnamed |
| 4 | `OP17-073` | Basil Hawkins | purple_kaido_shimomon_11_12_2026 ×4 | unread | `t0.i0` | fragment | as active from your DON!! deck | unnamed |
| 4 | `OP17-119` | Loki | koala_hand_cream_11_10_2026 ×4 | unread | `t0.i1.c` | fragment | your opponent's turn | unnamed |
|  | | | |  | `t1.i0` | fragment | with a total cost of 4 or less | unnamed |
| 2 | `OP17-063` | Kaido | purple_kaido_shimomon_11_12_2026 ×2 | unread | `t0.i0` | fragment | All Character cards in your hand without a Counter have a +1000 Counter | unnamed |
|  | | | |  | `t1.i0` | fragment | of up to 1 of your opponent's Characters with a cost of 6 or less during this turn | unnamed |
| 2 | `OP17-112` | Charlotte Linlin | robin_dalen_11_12_2026 ×2 | unread | `t0.i0` | fragment | The base power of all of your Characters with a [Trigger] and 4000 base power becomes 8000 | unnamed |
|  | | | |  | `t1.i1.target` | cause | one | unnamed |
| 1 | `EB05-046` | Yamato | black_teach_sabotee_yp_11_08_2026 ×1 | partial | `t1.i0` | fragment | your Leader's base power becomes 7000 during this turn | unnamed |
| 1 | `OP12-081` | Koala | koala_hand_cream_11_10_2026 ×1 | partial | `t1` | cause | [Once Per Turn] This effect can be activated when your opponent plays a Character with a base cost of 8 or more, or when your opponent plays a Character using a Character's effect. Your opponent adds 1 card from the top of their Life cards to their hand. | unnamed |
|  | | | |  | `t1.i0` | fragment | when your opponent plays a Character with a base cost of 8 or more, or when your opponent plays a Character using a Character's effect | unnamed |

### Les deux listes de démonstration — 9 cartes sur 31, 28 exemplaires sur 102, Leader compris

| poids | numéro | nom | decks | état | nœud | genre | texte non lu | famille |
|---|---|---|---|---|---|---|---|---|
| 4 | `OP16-026` | Emporio.Ivankov | demonstration-luffy-vert-bleu ×4 | unread | `t0.i1` | fragment | , add it to your hand | unnamed |
| 4 | `OP16-034` | Monkey.D.Luffy | demonstration-luffy-vert-bleu ×4 | partial | `t0.i0` | fragment | for each of your Characters with a different card name | unnamed |
| 4 | `OP16-052` | Monkey.D.Luffy | demonstration-luffy-vert-bleu ×4 | unread | `t0.i0` | fragment | or 1 of your Characters | unnamed |
| 4 | `OP16-118` | Portgas.D.Ace | demonstration-ace-rouge ×4 | partial | `t0.i0` | fragment | The counter of all of your Character cards with 8000 power in your hand becomes +2000 | unnamed |
| 4 | `OP17-017` | Ga Ha Ha Ha!! | demonstration-ace-rouge ×4 | unread | `t0.i0` | fragment | Up to 1 of your Leader with a type including "Whitebeard Pirates" or up to 1 of your Characters with a type including "Whitebeard Pirates" gains +2000 power during this battle | unnamed |
| 3 | `OP16-048` | Buggy | demonstration-luffy-vert-bleu ×3 | partial | `t1` | cause | [Once Per Turn] This effect can be activated when your opponent attacks. Up to 1 of your [Prisoner of Impel Down] cards gains [Blocker] during this turn. | unnamed |
|  | | | |  | `t1.i0` | fragment | when your opponent attacks | unnamed |
| 2 | `OP16-021` | Moby Dick | demonstration-ace-rouge ×2 | partial | `t1.i0` | fragment | or 1 of your Characters | unnamed |
| 2 | `OP16-058` | The Prisoners Are Rioting!! | demonstration-luffy-vert-bleu ×2 | partial | `t0.i0` | fragment | all of your [Prisoner of Impel Down] cards' base power becomes 7000 during this turn | unnamed |
| 1 | `OP16-001` | Portgas.D.Ace | demonstration-ace-rouge ×1 | unread | `t0.i0` | fragment | Up to 1 of your [Monkey.D.Luffy] Characters or up to 1 of your Characters with a type including "Whitebeard Pirates", with 8000 power or more, gains [Rush] during this turn | unnamed |

## 5. L'ordre d'apprentissage proposé

<a id="executable"></a>

**L'hypothèse.** Un effet est *exécutable* quand l'artefact l'a lu en entier (aucun nœud `resolved: false`, aucun `_unparsed`) et que le moteur sait chacune des **capacités** qu'il nomme : sa fenêtre (`fenêtre:on_play`, `fenêtre:when:ko`), son mot-clef d'effet imprimé seul ou donné (`mot-clef:blocker`, `mot-clef:trigger` pour la section `[Trigger]`), chaque action de son coût (`coût:don_minus_x`, `coût:trash`), chaque restriction (`restriction:once_per_turn`), le fait d'avoir une condition (`condition`, une seule capacité : évaluer une condition), chaque verbe ou prédicat avec le prédicat qui le modalise (`verbe:draw`, `verbe:cannot attack`), chaque modificateur, chaque durée, l'application continue d'un effet permanent (`effet permanent`) et l'événement remplacé (`remplacement:would ko`). Une **carte** est exécutable quand tous ses effets le sont ; une carte sans texte l'est d'emblée. Le socle de la vague 2 (jouer une carte, donner des DON!!, combattre, le symbole Contre, qui est une caractéristique et non un effet) est supposé acquis. Une carte à reste au registre n'est **jamais** exécutable, quoi que le moteur apprenne : elle attend l'AST.

**Le calcul.** Glouton et déterministe : à chaque pas, parmi les cartes pas encore exécutables, on prend l'ensemble des capacités qui manque à l'une d'elles, et on garde celui qui débloque le plus d'exemplaires (des quatre listes réelles) **par capacité ajoutée** ; à égalité, le plus petit, puis l'ordre alphabétique. Ce n'est pas un optimum, c'est un ordre qui se rejoue.

| pas | capacités ajoutées | capacités sues | cartes exécutables (/64) | exemplaires (/204, Leaders compris) |
|---|---|---|---|---|
| 0 | (le socle) | 0 | 0 | 0 |
| 1 | `condition`, `fenêtre:on_play`, `mot-clef:blocker`, `verbe:add` | 4 | 3 | 11 |
| 2 | `verbe:trash` | 5 | 4 | 15 |
| 3 | `coût:trash`, `verbe:draw` | 7 | 5 | 19 |
| 4 | `effet permanent`, `modificateur:power_increase`, `verbe:cannot ko`, `verbe:gains` | 11 | 8 | 30 |
| 5 | `modificateur:cost_increase`, `verbe:play` | 13 | 11 | 37 |
| 6 | `verbe:look_at`, `verbe:reveal` | 15 | 13 | 45 |
| 7 | `mot-clef:trigger`, `restriction:your_turn`, `verbe:rest` | 18 | 16 | 55 |
| 8 | `coût:rest`, `fenêtre:activate_main`, `verbe:place` | 21 | 20 | 70 |
| 9 | `fenêtre:on_ko`, `verbe:ko` | 23 | 25 | 81 |
| 10 | `remplacement:would leave` | 24 | 26 | 85 |
| 11 | `restriction:once_per_turn` | 25 | 27 | 89 |
| 12 | `verbe:activate` | 26 | 28 | 93 |
| 13 | `durée:this_turn`, `fenêtre:main`, `modificateur:cost_decrease`, `verbe:give_modifier` | 30 | 33 | 111 |
| 14 | `modificateur:power_decrease` | 31 | 35 | 117 |
| 15 | `verbe:cannot leave` | 32 | 36 | 121 |
| 16 | `verbe:give_don` | 33 | 37 | 125 |
| 17 | `coût:don_minus_x`, `durée:this_battle`, `fenêtre:counter`, `verbe:set_active` | 37 | 42 | 139 |
| 18 | `mot-clef:rush` | 38 | 44 | 145 |
| 19 | `mot-clef:unblockable` | 39 | 45 | 148 |
| 20 | `verbe:cannot attack` | 40 | 46 | 151 |
| 21 | `durée:until_end_of_opponents_next_end_phase`, `mot-clef:banish` | 42 | 47 | 155 |
| 22 | `remplacement:would ko`, `verbe:return` | 44 | 48 | 159 |
| 23 | `fenêtre:when:ko` | 45 | 49 | 160 |
| 24 | `durée:until_end_of_opponents_next_turn`, `verbe:is negate` | 47 | 50 | 161 |
| 25 | `fenêtre:on_opponents_attack`, `fenêtre:when_attacking` | 49 | 51 | 162 |

Au dernier pas, **51 cartes sur 64** (162 exemplaires sur 204) ont tous leurs effets exécutables ; les 13 autres sont les cartes à reste du [§ 4](#restes), qu'aucune capacité du moteur ne débloque.

### Ce que chaque carte demande

Les capacités de chaque carte des quatre listes, et le pas à partir duquel elle est exécutable.

| numéro | exemplaires | pas | capacités |
|---|---|---|---|
| `EB04-058` | 6 | 1 | `condition`, `fenêtre:on_play`, `mot-clef:blocker`, `verbe:add` |
| `OP17-074` | 3 | 1 | `fenêtre:on_play`, `mot-clef:blocker`, `verbe:add` |
| `OP09-091` | 2 | 1 | `mot-clef:blocker` |
| `OP11-083` | 4 | 2 | `fenêtre:on_play`, `mot-clef:blocker`, `verbe:trash` |
| `OP17-086` | 4 | 3 | `coût:trash`, `fenêtre:on_play`, `verbe:draw` |
| `OP09-086` | 4 | 4 | `condition`, `effet permanent`, `modificateur:power_increase`, `verbe:cannot ko`, `verbe:gains` |
| `OP17-082` | 4 | 4 | `condition`, `effet permanent`, `fenêtre:on_play`, `modificateur:power_increase`, `verbe:draw`, `verbe:gains`, `verbe:trash` |
| `OP17-083` | 3 | 4 | `condition`, `effet permanent`, `modificateur:power_increase`, `mot-clef:blocker`, `verbe:gains` |
| `EB05-047` | 4 | 5 | `coût:trash`, `effet permanent`, `fenêtre:on_play`, `modificateur:cost_increase`, `verbe:gains`, `verbe:play` |
| `OP17-081` | 2 | 5 | `condition`, `coût:trash`, `effet permanent`, `fenêtre:on_play`, `modificateur:cost_increase`, `verbe:add`, `verbe:gains` |
| `OP15-088` | 1 | 5 | `coût:trash`, `effet permanent`, `fenêtre:on_play`, `modificateur:cost_increase`, `verbe:gains`, `verbe:play` |
| `OP17-080` | 4 | 6 | `condition`, `effet permanent`, `fenêtre:on_play`, `modificateur:power_increase`, `verbe:add`, `verbe:gains`, `verbe:look_at`, `verbe:reveal`, `verbe:trash` |
| `OP17-089` | 4 | 6 | `effet permanent`, `fenêtre:on_play`, `modificateur:cost_increase`, `verbe:add`, `verbe:gains`, `verbe:look_at`, `verbe:reveal`, `verbe:trash` |
| `EB05-016` | 4 | 7 | `fenêtre:on_play`, `mot-clef:trigger`, `restriction:your_turn`, `verbe:play`, `verbe:rest` |
| `EB05-055` | 4 | 7 | `condition`, `coût:trash`, `fenêtre:on_play`, `mot-clef:trigger`, `restriction:your_turn`, `verbe:add`, `verbe:play` |
| `EB05-056` | 2 | 7 | `condition`, `coût:trash`, `fenêtre:on_play`, `mot-clef:trigger`, `verbe:draw`, `verbe:play` |
| `OP09-095` | 4 | 8 | `coût:rest`, `fenêtre:activate_main`, `verbe:add`, `verbe:look_at`, `verbe:place`, `verbe:reveal` |
| `OP09-099` | 4 | 8 | `coût:rest`, `coût:trash`, `fenêtre:activate_main`, `verbe:add`, `verbe:look_at`, `verbe:place`, `verbe:reveal` |
| `OP17-109` | 4 | 8 | `coût:trash`, `fenêtre:on_play`, `mot-clef:trigger`, `verbe:add`, `verbe:draw`, `verbe:look_at`, `verbe:place`, `verbe:reveal` |
| `ST04-017` | 3 | 8 | `condition`, `coût:rest`, `fenêtre:activate_main`, `verbe:add`, `verbe:rest` |
| `OP09-090` | 4 | 9 | `condition`, `coût:rest`, `fenêtre:activate_main`, `fenêtre:on_ko`, `verbe:draw`, `verbe:ko` |
| `EB04-018` | 3 | 9 | `coût:rest`, `fenêtre:on_play`, `verbe:ko` |
| `ST27-003` | 2 | 9 | `fenêtre:on_ko`, `mot-clef:blocker`, `verbe:play` |
| `PRB02-015` | 1 | 9 | `condition`, `effet permanent`, `fenêtre:on_ko`, `modificateur:cost_increase`, `mot-clef:blocker`, `verbe:gains`, `verbe:ko` |
| `ST27-005` | 1 | 9 | `coût:rest`, `fenêtre:activate_main`, `fenêtre:on_ko`, `verbe:add`, `verbe:ko` |
| `OP17-095` | 4 | 10 | `condition`, `effet permanent`, `modificateur:power_increase`, `remplacement:would leave`, `verbe:gains`, `verbe:place` |
| `EB04-032` | 4 | 11 | `condition`, `coût:rest`, `coût:trash`, `fenêtre:activate_main`, `fenêtre:on_play`, `restriction:once_per_turn`, `verbe:add`, `verbe:draw`, `verbe:rest` |
| `EB05-050` | 4 | 12 | `fenêtre:on_play`, `mot-clef:trigger`, `verbe:activate`, `verbe:add`, `verbe:look_at`, `verbe:place`, `verbe:reveal` |
| `OP09-083` | 4 | 13 | `condition`, `coût:rest`, `durée:this_turn`, `fenêtre:activate_main`, `fenêtre:on_ko`, `modificateur:cost_decrease`, `verbe:draw`, `verbe:give_modifier` |
| `OP09-089` | 4 | 13 | `condition`, `coût:trash`, `durée:this_turn`, `fenêtre:activate_main`, `modificateur:cost_decrease`, `verbe:draw`, `verbe:give_modifier` |
| `OP09-096` | 4 | 13 | `fenêtre:main`, `mot-clef:trigger`, `verbe:activate`, `verbe:add`, `verbe:look_at`, `verbe:reveal`, `verbe:trash` |
| `OP07-096` | 3 | 13 | `condition`, `durée:this_turn`, `fenêtre:main`, `modificateur:cost_decrease`, `mot-clef:trigger`, `verbe:draw`, `verbe:give_modifier`, `verbe:ko` |
| `OP09-106` | 3 | 13 | `condition`, `durée:this_turn`, `fenêtre:on_play`, `modificateur:power_increase`, `mot-clef:trigger`, `verbe:draw`, `verbe:gains`, `verbe:trash` |
| `OP17-087` | 4 | 14 | `condition`, `durée:this_turn`, `effet permanent`, `fenêtre:on_play`, `modificateur:power_decrease`, `modificateur:power_increase`, `verbe:gains`, `verbe:give_modifier` |
| `OP17-114` | 2 | 14 | `coût:rest`, `durée:this_turn`, `fenêtre:on_play`, `modificateur:power_decrease`, `mot-clef:trigger`, `restriction:your_turn`, `verbe:add`, `verbe:draw`, `verbe:give_modifier`, `verbe:play` |
| `OP10-082` | 4 | 15 | `coût:trash`, `effet permanent`, `fenêtre:activate_main`, `verbe:cannot leave`, `verbe:draw`, `verbe:play` |
| `EB05-057` | 4 | 16 | `condition`, `fenêtre:activate_main`, `mot-clef:trigger`, `restriction:once_per_turn`, `verbe:give_don`, `verbe:play` |
| `OP07-076` | 4 | 17 | `coût:don_minus_x`, `durée:this_battle`, `fenêtre:counter`, `modificateur:power_increase`, `mot-clef:trigger`, `verbe:add`, `verbe:gains`, `verbe:rest`, `verbe:set_active` |
| `OP15-078` | 4 | 17 | `condition`, `coût:don_minus_x`, `durée:this_battle`, `fenêtre:counter`, `fenêtre:main`, `modificateur:power_increase`, `verbe:draw`, `verbe:gains`, `verbe:rest` |
| `OP01-094` | 2 | 17 | `condition`, `coût:don_minus_x`, `fenêtre:on_play`, `verbe:ko` |
| `OP06-115` | 2 | 17 | `condition`, `coût:trash`, `durée:this_battle`, `fenêtre:counter`, `modificateur:power_increase`, `mot-clef:trigger`, `verbe:add`, `verbe:gains`, `verbe:trash` |
| `OP17-098` | 2 | 17 | `condition`, `coût:rest`, `durée:this_battle`, `fenêtre:counter`, `fenêtre:main`, `modificateur:power_increase`, `verbe:gains`, `verbe:ko` |
| `OP17-022` | 3 | 18 | `fenêtre:on_play`, `mot-clef:rush`, `verbe:rest`, `verbe:set_active` |
| `OP17-093` | 3 | 18 | `condition`, `effet permanent`, `fenêtre:on_play`, `mot-clef:rush`, `verbe:draw`, `verbe:gains`, `verbe:play` |
| `OP17-084` | 3 | 19 | `condition`, `durée:this_turn`, `fenêtre:on_play`, `mot-clef:unblockable`, `verbe:gains` |
| `OP14-118` | 3 | 20 | `condition`, `durée:this_turn`, `fenêtre:counter`, `mot-clef:trigger`, `verbe:cannot attack`, `verbe:play` |
| `OP17-065` | 4 | 21 | `coût:don_minus_x`, `durée:until_end_of_opponents_next_end_phase`, `fenêtre:on_play`, `mot-clef:banish`, `verbe:cannot attack`, `verbe:draw` |
| `EB04-030` | 4 | 22 | `condition`, `coût:don_minus_x`, `durée:this_turn`, `fenêtre:on_play`, `mot-clef:rush`, `remplacement:would ko`, `verbe:gains`, `verbe:rest`, `verbe:return` |
| `EB05-010` | 1 | 23 | `fenêtre:activate_main`, `fenêtre:when:ko`, `restriction:once_per_turn`, `verbe:add`, `verbe:set_active` |
| `OP09-081` | 1 | 24 | `coût:trash`, `durée:until_end_of_opponents_next_turn`, `effet permanent`, `fenêtre:activate_main`, `verbe:is negate` |
| `OP17-058` | 1 | 25 | `coût:don_minus_x`, `durée:this_turn`, `fenêtre:on_opponents_attack`, `fenêtre:when_attacking`, `modificateur:power_decrease`, `restriction:once_per_turn`, `verbe:give_modifier` |
| `EB04-031` | 4 | jamais (reste AST) | `condition`, `fenêtre:activate_main`, `remplacement:would ko`, `restriction:once_per_turn`, `verbe:add`, `verbe:rest`, `verbe:return`, `verbe:set_active` |
| `EB05-033` | 4 | jamais (reste AST) | `condition`, `fenêtre:on_play`, `verbe:add`, `verbe:draw`, `verbe:trash` |
| `EB05-052` | 4 | jamais (reste AST) | `mot-clef:trigger`, `remplacement:would ∅`, `verbe:draw`, `verbe:trash` |
| `OP08-074` | 4 | jamais (reste AST) | `condition`, `fenêtre:activate_main`, `restriction:once_per_turn`, `verbe:add`, `verbe:rest`, `verbe:∅` |
| `OP09-093` | 4 | jamais (reste AST) | `condition`, `fenêtre:activate_main`, `mot-clef:blocker`, `restriction:once_per_turn`, `verbe:negate` |
| `OP14-108` | 4 | jamais (reste AST) | `condition`, `fenêtre:on_play`, `mot-clef:trigger`, `verbe:activate`, `verbe:ko` |
| `OP17-061` | 4 | jamais (reste AST) | `condition`, `coût:don_minus_x`, `coût:trash`, `fenêtre:activate_main`, `fenêtre:on_play`, `verbe:add`, `verbe:play` |
| `OP17-073` | 4 | jamais (reste AST) | `condition`, `coût:trash`, `fenêtre:on_play`, `verbe:add` |
| `OP17-119` | 4 | jamais (reste AST) | `condition`, `effet permanent`, `fenêtre:on_play`, `modificateur:cost_increase`, `modificateur:power_increase`, `verbe:gains`, `verbe:ko` |
| `OP17-063` | 2 | jamais (reste AST) | `condition`, `coût:don_minus_x`, `effet permanent`, `fenêtre:activate_main`, `restriction:once_per_turn`, `verbe:ko`, `verbe:negate`, `verbe:∅` |
| `OP17-112` | 2 | jamais (reste AST) | `effet permanent`, `fenêtre:on_play`, `restriction:your_turn`, `verbe:add`, `verbe:choose`, `verbe:draw`, `verbe:∅` |
| `EB05-046` | 1 | jamais (reste AST) | `condition`, `coût:trash`, `effet permanent`, `fenêtre:on_opponents_attack`, `modificateur:power_increase`, `mot-clef:blocker`, `verbe:gains`, `verbe:∅` |
| `OP12-081` | 1 | jamais (reste AST) | `condition`, `fenêtre:when:attacks`, `restriction:once_per_turn`, `verbe:add`, `verbe:can activate`, `verbe:draw` |

### Le poids de chaque capacité

Exemplaires des quatre listes dont une carte au moins demande la capacité (cartes à reste comprises).

| capacité | exemplaires | cartes |
|---|---|---|
| `condition` | 126 | 38 |
| `fenêtre:on_play` | 111 | 32 |
| `verbe:add` | 83 | 25 |
| `verbe:gains` | 65 | 21 |
| `verbe:draw` | 64 | 19 |
| `fenêtre:activate_main` | 56 | 17 |
| `effet permanent` | 52 | 18 |
| `mot-clef:trigger` | 51 | 15 |
| `coût:trash` | 49 | 16 |
| `modificateur:power_increase` | 43 | 13 |
| `verbe:play` | 37 | 12 |
| `verbe:rest` | 34 | 9 |
| `verbe:trash` | 33 | 9 |
| `coût:rest` | 31 | 10 |
| `durée:this_turn` | 31 | 10 |
| `verbe:look_at` | 28 | 7 |
| `verbe:reveal` | 28 | 7 |
| `mot-clef:blocker` | 26 | 9 |
| `verbe:ko` | 26 | 10 |
| `coût:don_minus_x` | 25 | 8 |
| `restriction:once_per_turn` | 25 | 9 |
| `verbe:place` | 20 | 5 |
| `verbe:give_modifier` | 18 | 6 |
| `modificateur:cost_increase` | 16 | 6 |
| `fenêtre:counter` | 15 | 5 |
| `fenêtre:main` | 13 | 4 |
| `durée:this_battle` | 12 | 4 |
| `fenêtre:on_ko` | 12 | 5 |
| `restriction:your_turn` | 12 | 4 |
| `verbe:activate` | 12 | 3 |
| `verbe:set_active` | 12 | 4 |
| `modificateur:cost_decrease` | 11 | 3 |
| `mot-clef:rush` | 10 | 3 |
| `verbe:∅` | 9 | 4 |
| `remplacement:would ko` | 8 | 2 |
| `verbe:return` | 8 | 2 |
| `modificateur:power_decrease` | 7 | 3 |
| `verbe:cannot attack` | 7 | 2 |
| `verbe:negate` | 6 | 2 |
| `durée:until_end_of_opponents_next_end_phase` | 4 | 1 |
| `mot-clef:banish` | 4 | 1 |
| `remplacement:would leave` | 4 | 1 |
| `remplacement:would ∅` | 4 | 1 |
| `verbe:cannot ko` | 4 | 1 |
| `verbe:cannot leave` | 4 | 1 |
| `verbe:give_don` | 4 | 1 |
| `mot-clef:unblockable` | 3 | 1 |
| `fenêtre:on_opponents_attack` | 2 | 2 |
| `verbe:choose` | 2 | 1 |
| `durée:until_end_of_opponents_next_turn` | 1 | 1 |
| `fenêtre:when:attacks` | 1 | 1 |
| `fenêtre:when:ko` | 1 | 1 |
| `fenêtre:when_attacking` | 1 | 1 |
| `verbe:can activate` | 1 | 1 |
| `verbe:is negate` | 1 | 1 |

<!-- decks-measure:end -->

## 6. Ce que l'artefact ne dit pas, et qu'un moteur devra savoir

<a id="ce-que-l-artefact-ne-dit-pas"></a>

Lu comme le ferait un exécuteur, carte par carte, sur les 64 cartes des quatre listes (les démonstrations quand elles
ajoutent un cas). Chaque point nomme la carte et le nœud, ce qui manque, et **à qui il revient** : une **question pour
l'AST** (la session qui termine le compilateur), une **règle que le moteur applique** (son numéro dans les Règles
complètes 1.2.1, cherché par `grep`), ou une **question de règle pour Fable**, que cette fiche ne tranche pas. Les
cartes à reste du [§ 4](#restes) n'y sont pas répétées : leur texte non lu est déjà le manque.

Rappel du vocabulaire ([ADR 0224](../../../../../docs/adr/0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)) : payer un coût en DON!! — épuiser des DON!! de la zone de
Coût (`coût:rest don_card`, le symbole ①) ou en renvoyer (`DON!! −X`) — n'est pas une action enregistrée, il passe par
le tampon du serveur que les deux joueurs voient, et le fait enregistré est le jeu ou l'activation avec son paiement ;
**donner** une DON!! (6.5.5) est une action enregistrée ; une instruction `attack` de l'artefact n'est jamais une
attaque, c'est une condition posée sur l'attaque que la règle définit (7.1).

### Questions pour l'AST

<a id="questions-ast"></a>

1. **La portée d'une condition sur une chaîne `and`.** La condition est posée sur la **première** instruction
   seulement ; la suivante, liée par `and`, n'en porte pas. `OP09-106` `g0` : `if{your leader is [Nico Robin]} draw 3`
   ; `and trash 2` — le texte imprimé conditionne les deux ; même forme sur `EB05-033` `t0.i0` / `t0.i1` et sur
   `OP16-048` (démonstration) `t0.i0` / `t0.i1`. À l'inverse, sur `EB04-030` `t1`, la condition de `t1.i0` ne couvre
   pas `then rest` (`t1.i1`). L'exécuteur doit savoir, **par l'artefact**, jusqu'où va une condition : aujourd'hui il
   devine (« jusqu'au prochain `then` »). Voir aussi la [question de règle 1](#questions-fable) sur 4.10.2.
2. **La source d'une révélation qui suit un regard.** `reveal` n'a ni `from` ni `refersTo` vers les cartes regardées :
   `EB05-050` `t0.i1`, `OP09-095` `t0.i1`, `OP09-096` `t0.i1`, `OP09-099` `t0.i1`, `OP17-080` `t1.i1`, `OP17-089`
   `t1.i1`, `OP17-109` `g0.i1` (28 exemplaires). Lu littéralement, `up to 1 card [type={Blackbeard Pirates}]` désigne
   n'importe quelle carte du jeu. Le schéma le reconnaît ([`schema.md`](../ast/schema.md), « le schéma ne porte pas la
   source d'une révélation qui suit un regarder ») ; un exécuteur a besoin d'un `refersTo` vers la cible du `look_at`.
3. **Le même manque sans révélation** : `OP16-021` (démonstration) `t0.i1` « look at 3 cards … and add up to 1 card to
   your hand » — l'`add` n'a ni `from` ni `refersTo` : rien ne dit que la carte ajoutée est l'une des trois.
4. **« Le reste » est une soustraction que l'artefact n'écrit pas.** `place`/`trash` `definite rest_of_cards →t0.i0.target`
   pointe vers les cartes **regardées**, pas vers « regardées moins celles qui ont rejoint la main ». L'exécuteur doit
   calculer la différence avec les instructions précédentes du même effet ; à confirmer comme convention de
   `rest_of_cards` (douze cartes, démonstrations comprises : celles du point 2, `OP16-021`, `OP16-034`, `OP16-118`,
   `OP16-026`, `OP17-019`).
5. **`other_than` sans valeur.** `OP01-094` `t0.i0` « K.O. all Characters other than this Character » : filtre
   `other_than(∅)` ; `EB04-031` `t1.i0.c` et `OP08-074` `t0.i0.c` « no other [King] / [Black Maria] Characters » :
   `other_than(∅)` puis `name=[…]`. Un exécuteur lit « autre que **cette carte** » ; l'artefact ne le dit pas
   (`refersTo` absent, valeur nulle). À écrire, ou à poser comme convention du schéma.
6. **La condition d'existence.** « If there is a Character with a cost of 12 or more » (`OP17-080`, `OP17-082`,
   `OP17-083`, `OP17-084`, `OP17-087`, `OP17-093`, `OP17-095`, `OP17-098` — **le moteur du deck Koala**, 27
   exemplaires) s'écrit `indefinite character [cost≥12] is`, sans objet. [`schema.md`](../ast/schema.md#dehors) range
   « there is / there are » dans ce que la 1.2 laisse dehors (« une condition d'existence n'a pas de sujet ») ; or
   l'artefact la porte, résolue, sous une forme que le schéma ne documente pas. L'exécuteur doit savoir que `is` sans
   objet sur un sélecteur `indefinite` veut dire « il existe, sur l'un ou l'autre terrain ».
7. **Un `cannot` sans verbe.** `OP16-032` (démonstration) `t1.i0` « cannot be rested » : prédicat `cannot`, `state:
   rested`, **`verb` nul**. L'interdiction porte sur le verbe `rest` ; l'artefact ne nomme qu'un état d'arrivée.
8. **Le « You may » d'un `DON!! −X`.** `Cost.optional` ne reflète que « You may » imprimé **avant** le coût ; la note
   de `DON!! −X` (« You may return the specified number of DON!! cards… ») est écartée comme rappel. Résultat : les
   huit coûts `DON!! −X` des decks (`EB04-030`, `OP01-094`, `OP07-076`, `OP15-078`, `OP17-058`, `OP17-061`,
   `OP17-063`, `OP17-065`, 25 exemplaires) sont `optional: false`, alors que les coûts « You may rest this Character »
   sont `true`. Avec 8.1.2 (« quand un tel mot n'est pas inclus, l'effet doit toujours être activé »), un exécuteur
   fidèle à l'artefact **forcerait** le paiement d'un `[On Play] DON!! −6`. Voir la question de règle 10.2.10 plus bas.
9. **D'où vient une DON!! donnée ou ajoutée.** `EB05-057` `t0.i0` `give_don up to 1 don_card [state=rested]` : la
   cible n'a pas de zone (la zone de Coût, par la règle) ; `add up to 1 don_card from don_deck_zone/your` (`EB04-031`,
   `EB04-032`, `OP07-076` `g0`, `OP08-074`, `ST04-017`, `EB05-033`) n'a **pas de `to`** : la zone de Coût est
   implicite. Le moteur peut l'appliquer par règle (point « règle » 6 plus bas) ; l'artefact pourrait le dire.
10. **Un `play` de « cette carte » sans origine.** `EB05-055` `g0`, `EB05-056` `g0`, `OP17-114` `g0` « [Trigger] Play
    this card » : `play this card`, `from` nul. La carte est alors dans **aucune zone** (10.1.5.3) : l'artefact a
    raison de ne rien écrire, mais la cible `this` désigne une carte qui n'est nulle part ; à noter pour qui résout
    `this` par une zone.
11. **L'événement d'une fenêtre `when` et celui d'un remplacement n'ont pas de cause** quand le texte n'en imprime pas
    (`EB05-010` `t0` « is K.O.'d », `EB04-030` / `EB04-031` `t0` « would be K.O.'d ») : l'exécuteur lit « toute cause »,
    ce qui est juste (10.2.1.3) ; aucune action, mais c'est une lecture par absence.
12. **Les familles des restes ne sont pas nommées.** Les dix-neuf restes des treize cartes du [§ 4](#restes) sortent
    tous `unnamed` au registre : aucune attribution ne couvre encore ces Sets. Pour le moteur, la cause d'un effet
    sauté sera donc « reste AST » sans famille.

### Règles que le moteur doit appliquer

<a id="regles-moteur"></a>

1. **Qui choisit quand `actor` est nul** : le joueur de l'effet, et la carte d'où vient l'effet quand rien n'est dit
   (8.4.4.3). Tous les `ko` / `rest` / `give_modifier` « up to 1 of your opponent's Characters » sont choisis par
   celui qui résout l'effet, pas par l'adversaire.
2. **« Jusqu'à n »** (`up_to_n`, 37 cibles sans propriétaire, 16 chez l'adversaire) : entre 0 et n, choisi juste avant
   l'application (4.8.1, 8.4.4.1) ; **une quantité exacte** (`exactly_n`) se fait « autant que possible » (8.1.2,
   8.4.4.1) — `OP11-083` « Trash 2 cards from your hand » avec une seule carte en main en défausse une.
3. **Une cible sans propriétaire** (`ST27-005` « K.O. up to 1 Character with a cost of 3 or less », `OP01-094` « all
   Characters ») se choisit **sur les deux terrains** ; « your » et « opponents » sont les seules restrictions de côté.
4. **L'ordre des instructions** est l'ordre imprimé (2.8.3 au schéma), celui d'un coût aussi (8.3.1.1) ; `then` ne lie
   pas (4.10.2), `and` coordonne, un « si » non satisfait empêche ce qui suit (4.10.1, 8.3.3).
5. **Piocher** (`draw`, 20 instructions, sans `from`) : la carte du dessus du deck, sans la révéler (4.5.1, 4.5.2) ; un
   deck vide est une défaite au traitement des règles (9.2.1.2).
6. **Ajouter une DON!! depuis le deck DON!!** sans `to` : la zone de Coût (par analogie avec 6.4.1, qui y place les
   DON!! de la phase DON!!) ; voir la question de son **état** plus bas.
7. **`trash` est trois choses** : le mot-clef « défausser » (10.2.14 : depuis la main, `from hand_zone`), « trash this
   Character » (un coût : `OP09-089`, `OP10-082`, `OP17-061`), « trash the rest » (des cartes regardées : `OP09-096`,
   `OP17-080`, `OP17-089`). L'exécuteur les distingue par `from` et la cible, pas par le verbe ; « trash this
   Character » n'est **pas** un K.O. (10.2.1.3) et ne déclenche donc ni `[On K.O.]` ni la protection « cannot be
   K.O.'d ».
8. **Mettre K.O.** (`ko`, 10 instructions) : de la zone de Personnage à la Défausse du propriétaire (10.2.1.2) ;
   `[On K.O.]` (5 cartes) s'active sur le terrain puis la carte est défaussée (10.2.17.1, 10.2.17.2).
9. **Quitter le terrain** (`cannot leave` de `OP10-082`, `would leave` de `OP17-095` et `OP17-015`) : tout déplacement
   hors du terrain (4.11.2), K.O. compris ; le terrain est zones du Leader, de Personnage, de Lieu et de Coût (3.1.2).
10. **Un remplacement** (`EB04-030`, `EB04-031`, `OP17-095`, 16 exemplaires) : « you may … instead » se refuse
    (8.1.3.4.1) ; impossible à appliquer, il ne s'applique pas (8.1.3.4.5 — `OP17-095` sans 3 cartes en Défausse,
    `EB04-030` sans DON!! sur le terrain) ; une situation remplacée ne l'est plus (8.1.3.4.3) ; plusieurs remplacements
    se rangent par 8.1.3.4.2. « Return 1 DON!! card from your field » choisit parmi les DON!! **du terrain** (3.1.2),
    données comprises (4.4.2 : ni redressées ni épuisées).
11. **Payer `DON!! −X`** : renvoyer au deck DON!! des DON!! choisies dans les zones du Leader, de Personnage et de
    Coût (8.3.1.6, 10.2.10.1) — données comprises ; un coût impayable en tout ou partie empêche l'effet (8.3.1.3,
    8.3.1.3.1) ; payé par le tampon, jamais comme une action (ADR 0224).
12. **Payer « rest N of your DON!! cards »** (`EB04-032`, `OP09-095`, `OP17-098`, `OP17-114`) : la cible n'a ni zone ni
    filtre d'état ; seules des DON!! **redressées de la zone de Coût** peuvent être épuisées (8.3.1.5 par analogie,
    4.4.2 pour les données).
13. **`[Once Per Turn]`** (10 cartes) : une fois par tour **par effet et par carte** (10.2.13.1, 10.2.13.2), remis à
    zéro quand la carte change de zone (10.2.13.4), consommé par un coût impayé en cours de route (10.2.13.5). Un effet
    à deux fenêtres (`OP17-058` `[When Attacking]/[On Your Opponent's Attack] [Once Per Turn]`) est **un** effet : une
    fois en tout.
14. **`[Your Turn]` sur un effet automatique** (`EB05-016`, `EB05-055`, `OP17-114`) : une condition de l'effet (8.3.2,
    10.2.11) ; jouée par `[Trigger] Play this card` pendant le tour adverse, la carte n'active pas son `[On Play]`.
15. **`[Trigger]`** (15 cartes, 51 exemplaires) : se refuse (10.1.5.2) ; activé, la carte n'est dans aucune zone puis
    va à la Défausse sauf indication contraire (10.1.5.3) — `Play this card` est cette indication ; une carte de Vie
    consultée pendant les dégâts suspend leur application (8.6.2.1). « Activate this card's [On Play] / [Main]
    effect » (`EB05-050`, `OP09-096`, `OP14-108`) résout l'effet nommé de la carte depuis là.
16. **La puissance et le coût sont dérivés.** `cost_increase` permanent (`EB05-047`, `OP17-081`, `OP17-089`,
    `OP17-119`, `OP15-088`, `PRB02-015`) et `cost_decrease` « during this turn » (`OP07-096`, `OP09-083`, `OP09-089`)
    font du **coût** sur le terrain une valeur calculée comme la puissance — et la condition « a Character with a cost
    of 12 or more » du deck Koala ne lit que ce coût-là. Le coût **de base** (`base_cost`, `PRB02-015` `t1`) et la
    puissance de base (`base_power`, 4 filtres) se lisent sur la carte imprimée (4.9.2). `Count` (`OP09-086`, +1000
    par 4 cartes en Défausse) se recalcule à chaque lecture.
17. **Les effets permanents** (27, dont 15 `gains` sans durée) valent tant que leur condition est remplie
    (8.1.3.3.2, 8.1.3.3.4), dans l'ordre de 8.1.3.3.5 quand ils s'influencent ; `[DON!! xN]` (démonstrations) est une
    condition de l'effet (10.2.9).
18. **Les durées** : `this_turn` expire en phase de Fin, celles du joueur actif puis celles de l'autre (6.6.1.2,
    6.6.1.3) ; `this_battle` à la fin du combat (7.1.3.1.1 pour le symbole Contre) ;
    `until_end_of_opponents_next_turn` (`OP09-081`) et `until_end_of_opponents_next_end_phase` (`OP17-065`,
    `OP16-009`, `OP16-032`) sont deux échéances différentes, que le moteur doit ranger par rapport à 6.6.1.
19. **Invalider un effet** (`OP09-081` « Your [On Play] effects are negated », le Leader du deck Barbe Noire) : un
    effet invalide n'est pas appliqué, son choix n'est pas fait (8.2.1.1) ; déjà résolu, il ne l'est pas (8.2.3) ;
    l'invalidation adverse « until the end of your opponent's next turn » vise des `[On Play]` de cartes **qui ne sont
    pas encore jouées**.
20. **`cannot attack`** (`OP14-118`, `OP17-065`) : une condition posée sur la **déclaration** d'une attaque (7.1.1.1) ;
    jouée à l'étape de Contre (`OP14-118` est un `[Counter]`), elle n'arrête pas l'attaque en cours, déjà déclarée.
21. **Une fenêtre `when` sur une attaque** (`OP12-081` `t0` « When this Leader attacks your opponent's Leader ») est
    l'attaque de la règle, à l'étape d'Attaque (7.1.1.3), comme `[When Attacking]` (10.2.5) et `[On Your Opponent's
    Attack]` (10.2.16).
22. **Jouer un Personnage par un effet** (`play`, 12 instructions, `from` main ou Défausse) : la limite de cinq
    Personnages et sa défausse imposée valent (3.7.6, 3.7.6.1) ; la carte arrive redressée sauf « rested »
    (`ST27-003`, 3.7.5) et n'attaque pas ce tour (3.7.4).
23. **Regarder et révéler** : un regard ne vaut que pour le joueur de l'effet et les cartes regardées retournent à leur
    place si rien n'en est dit (11.3.1, 11.3.3) ; une carte révélée redevient cachée après l'effet (11.2.2) ; « place
    the rest at the bottom of your deck in any order » : l'ordre est choisi par le propriétaire et caché à l'adversaire
    (3.1.7, 3.1.8).
24. **Les mots-clefs donnés comptent comme imprimés** : `[Blocker]` (10.1.4), `[Rush]` (10.1.1), `[Banish]` (10.1.3),
    et **`[Unblockable]`** (10.1.7, donné par `OP17-084`, 3 exemplaires) — que le découpage de la vague 3 ne nomme pas
    à côté des quatre premiers ; `[Double Attack]` (10.1.2) n'est que dans les démonstrations.
25. **Donner une DON!! par un effet** (`EB05-057` `give_don`, une DON!! **épuisée**) est une instruction de l'effet,
    consignée avec l'activation qui la porte ; ce n'est pas l'action « donner » de la phase Principale (6.5.5.1, une
    DON!! redressée), qui est un fait à elle seule (ADR 0224). La puissance gagnée suit 6.5.5.2, le retour 6.5.5.4.

### Questions de règle pour Fable

<a id="questions-fable"></a>

Cette fiche n'en tranche aucune ; chacune touche une carte des decks.

1. **4.10.2, seconde phrase** : « si 4.10.1 n'est pas résolu, la clause suivante ne peut pas être appliquée ». Lue à la
   lettre, un « si » non satisfait bloquerait aussi la clause « puis » qui suit (`EB04-030` : « If your Leader has the
   {Animal Kingdom Pirates} type, this Character gains [Rush]… Then, rest up to 1… » ; `OP07-096`, `OP15-078`). Le moteur
   doit savoir si `then` après un `if` échoué s'applique.
2. **Jouer une carte par un effet paie-t-il son coût ?** 4.7.1 définit « jouer » par l'acquittement du coût depuis la
   main ; aucune règle trouvée par `grep` ne dit qu'un `play` d'effet (`EB05-047` depuis la Défausse, `EB05-057`
   depuis la main) s'en dispense. Le moteur en a besoin pour douze instructions.
3. **L'état d'une DON!! ajoutée par un effet sans état imprimé** (`EB04-031` « add up to 1 DON!! card … and set it as
   active », `EB04-032` « … and rest it », `ST04-017`) : le texte fixe l'état après coup, donc l'état d'arrivée par
   défaut compte (redressée ? 6.4.1 ne le dit pas).
4. **`DON!! −X` est-il facultatif sur un effet automatique ?** 10.2.10.1 en fait « une condition nécessitant que vous
   choisissiez » ; le rappel imprimé dit « You may » ; 8.1.2 force un effet sans « peut ». Voir la question AST 8.
5. **Une carte ajoutée du deck à la Vie** (« add up to 1 card from the top of your deck to the top of your Life cards
   », `EB04-058`, `EB05-010`, `EB05-055`, `OP17-061`, `OP17-114`, `OP06-115` — 19 exemplaires) passe d'une zone secrète
   à une autre : 11.2.1 l'oblige-t-il à être révélée quand la carte n'est pas désignée par son nom ?
6. **Deux coûts du corpus manquent** : `OP06-115` et `OP15-078` (Événements) n'ont pas de coût dans
   `Cards/cards.normalized.json` (`cost: null`). Sans lui, le moteur ne sait pas les jouer : une question pour le
   corpus (E1), pas pour l'AST.
