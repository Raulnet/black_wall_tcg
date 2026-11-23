# Les Sets hors de la suite principale — extensions, decks de démarrage, promotions

Les Sets qui ne sont pas un Set principal — les extensions `EB-01`, `EB-02`, `EB-03`, `EB-05`, les decks de démarrage
`ST-01` à `ST-36`, les packs `PRB-01` et `PRB-02`, et les promotions rangées sous les codes `622901` et `622801` — sont
menés ensemble, sur le modèle des Sets principaux ([`op-01.md`](op-01.md) à [`op-18.md`](op-18.md),
[fiche E4/5.1.22](../../../../../docs/tasks/one-piece/E4-compilateur/5.1.22-les-extensions-les-decks-de-demarrage-et-les-promos.md)).
Ce document dit ce que ces Sets ont appris au compilateur, ce qui en reste et pourquoi, ce que chaque carte des listes
de deck et des tests d'or dit et porte. Ses comptes ne sont pas recopiés ici : ils se demandent aux rapports, et la
fiche publie l'avant / après.

```bash
make onepiece-ast-generate
make onepiece-ast-ledger ARGS="--set=ST-13 --unnamed"      # un Set ; --unnamed sans --set : le corpus
make onepiece-ast-report LIMIT=0 ARGS="--set=EB-03"
make test ARGS=tests/Plugin/OnePieceCardGame/Ast/Golden/OtherSetsGoldenTest.php
```

**Les trois rapports** : chaque nœud non résolu et chaque fragment non lu est un reste nommé ci-dessous ; aucun écart.

## Ce que ces Sets ont appris au compilateur

<a id="appris"></a>

Deux formes, écrites pour la forme et non pour la carte ; le registre monte en 1.20
([ADR 0248](../../../../../docs/adr/0248-le-registre-du-compilateur-one-piece-1-20-battles-and-ko-s-lu-et-trois-familles-hors-des-sets-principaux.md)) ;
ni le lexique ni le schéma ne bougent (1.8).

- **« … or is [X] » après un prédicat** ([`instruction.md`](instruction.md#condition)) : un `is` d'un seul mot, imprimé
  après `or` sans sujet, est le prédicat élidé du sujet d'avant — jamais une existence, qui s'imprime `there is`. « If
  your Leader has the {Land of Wano} type or is [Portgas.D.Ace] » est une composée `or` de deux feuilles sur « your
  Leader ». La garde : « and there are no other [Oars] cards » (`OP15-080`) est une existence, lue par la E4/5.1.27 (ADR 0275).
- **« X battles and K.O.'s Y »** ([`instruction.md`](instruction.md#combat-et-ko),
  [ADR 0265](../../../../../docs/adr/0265-battles-and-ko-s-one-piece-est-un-seul-evenement-le-ko-par-ce-combat.md)) :
  un seul événement, le K.O. de Y, de cause `battle`, dont l'auteur est X. Les deux cartes qui l'impriment sont dans
  des Sets principaux (`OP02-094`, `OP04-086`).

| carte | le texte anglais dit → l'artefact porte |
|---|---|
| `EB02-006` Yamato | « [Activate: Main] [Once Per Turn] If your Leader has the {Land of Wano} type or is [Portgas.D.Ace], give up to 1 rested DON!! card to 1 of your Leader. Then, this Character gains [Rush] during this turn. » → `activate_main`, `once_per_turn` : sous la composée `or` (`your` `leader` `has` {Land of Wano} ; `your` `leader` `is` [Portgas.D.Ace]), `give_don` `up_to_n` 1 `don_card` `rested` à `exactly_n` 1 `your` `leader`, `then` `gains` `rush` `this` `this_turn` |
| `ST23-002` Shanks | « If your opponent has a Character with 8000 base power or more, give this card in your hand −3 cost. [On Play] If your Leader has the {Red-Haired Pirates} type or is [Uta], your Leader gains +2000 power until the end of your opponent's next End Phase. » → permanent, sous `opponent_player` `has` un `character` `base_power` `or_more` 8000 : `give_modifier` −3 coût `this` de `hand_zone` ; `on_play`, sous la composée `or` (`has` {Red-Haired Pirates} ; `is` [Uta]), `gains` +2000 `your` `leader` `until_end_of_opponents_next_end_phase` |
| `OP02-094` Isuka | « When this Character battles and K.O.'s your opponent's Character, set this Character as active. » → la fenêtre `when` : `opponents` `character` `is` `ko`, cause `battle`, auteur `this` `character` ; `set_active` `this` |
| `OP04-086` Chinjao | « When this Character battles and K.O.'s your opponent's Character, draw 2 cards and trash 2 cards from your hand. » → la même fenêtre ; `draw` 2, `and` `trash` 2 de `hand_zone` |

## Les cartes des listes de deck

<a id="cartes-des-listes"></a>

Quatorze numéros de ces Sets sont dans `Resources/Decks/*.txt`, joués en entier par le moteur. Aucun ne change
d'artefact ; aucune lecture fausse ni incomplète.

| carte | le texte anglais dit → l'artefact porte |
|---|---|
| `EB05-010` Nico Robin | quand un de tes Personnages <Sagesse> sans [Bloqueur] est mis K.O. (une fois par tour), ajoute jusqu'à 1 carte du dessus du deck au-dessus de la Vie ; [Activation : Principale] redresse jusqu'à 1 Personnage <Sagesse> de 6000 ou moins → la fenêtre `when` `exactly_n` 1 `your` `character` `attribute` sagesse, `has_keyword` `blocker` nié, `is` `ko` : `add` `up_to_n` 1 de `deck_zone` `top` à `life_zone` `top` ; `activate_main` `once_per_turn` `set_active` `up_to_n` 1 `your` `character` sagesse `power` `or_less` 6000 |
| `EB05-016` Nico Robin | [Votre tour] [Jouer] joue jusqu'à 1 Personnage de coût 5 ou moins <Sagesse> de la main ; [Déclenchement] épuise jusqu'à 1 Personnage adverse de coût 6 ou moins → `your_turn` `on_play` `play` `up_to_n` 1 `character_card` `cost` `or_less` 5 sagesse de `hand_zone` ; `trigger` `rest` `up_to_n` 1 `opponents` `character` `cost` `or_less` 6 |
| `EB05-033` Nico Robin | sous {Straw Hat Crew} et « at least 6 less » DON!! que l'adversaire, pioche 3 et défausse 2, puis ajoute jusqu'à 4 DON!! épuisées → la composée `and` (le compte `offset` −6 `or_less`) sur `draw` 3, `and` `trash` 2, `then` `add` `up_to_n` 4 `don_card` de `don_deck_zone` `rested` (carte d'or de la 5.1.5) |
| `EB05-046` Yamato | si l'adversaire a un Personnage de 8000 de base ou plus, gagne [Bloqueur] et +3000 ; [Attaque adverse] coût facultatif défausser 1 : si 10 cartes ou plus en Défausse, la puissance de base du Leader devient 7000 ce tour → permanent `gains` +3000 `blocker` `this` ; `on_opponents_attack`, coût `optional` `trash` 1 de `hand_zone`, sous `has` 10 `or_more` `card` de `trash_zone`, `becomes` `base_power` 7000 `your` `leader` `this_turn` |
| `EB05-047` Ripley | +12 coût ; [Jouer] coût facultatif défausser 1 : joue jusqu'à 1 Personnage de coût 2 ou moins de la Défausse → `gains` `cost_increase` 12 `this` ; `on_play`, coût `optional` `trash` 1 : `play` `up_to_n` 1 `character_card` `cost` `or_less` 2 de `trash_zone` |
| `EB05-050` Atlas | regarde 4 cartes, révèle jusqu'à 1 carte <Sagesse> et ajoute-la, puis le reste sous le deck ; [Déclenchement] active le [Jouer] de cette carte → `look_at` 4 de `deck_zone` `top`, `reveal` `up_to_n` 1 sagesse `refersTo` les cartes regardées, `add` le pronom à `hand_zone`, `then` `place` `rest_of_cards` en `bottom` `any_order` ; `trigger` `activate` l'effet `on_play` de `this` |
| `EB05-052` Gloriosa | si tu devais subir un dégât, tu peux mettre ce Personnage à la Défausse à la place ; [Déclenchement] pioche 2 et défausse 1 → `replacement` `would` `takes_damage` `self_player` : `optional` `trash` `this` ; `trigger` `draw` 2, `and` `trash` 1 (carte d'or de la 5.1.5) |
| `EB05-055` Nami | [Votre tour] [Jouer] sous un Leader <Sagesse>, ajoute jusqu'à 1 carte du dessus du deck à la Vie ; [Déclenchement] coût facultatif défausser 1 : avec 2 Vies ou moins, joue cette carte → `your_turn` `on_play`, sous `your` `leader` `has` sagesse, `add` `up_to_n` 1 de `deck_zone` `top` à `life_zone` `top` ; `trigger`, coût `optional` `trash` 1, sous 2 `or_less` `life_card`, `play` `this` |
| `EB05-056` Nico Olvia | [Jouer] coût facultatif défausser 1 carte à [Déclenchement] : si ton Leader est [Nico Robin], pioche 2 ; [Déclenchement] joue cette carte → `on_play`, coût `optional` `trash` 1 `card` `has_keyword` `trigger` de `hand_zone` : sous `your` `leader` `is` [Nico Robin], `draw` 2 ; `trigger` `play` `this` |
| `EB05-057` Nojiko | donne jusqu'à 1 DON!! épuisée à 1 Leader ou Personnage <Spécial> ou <Sagesse> ; [Déclenchement] avec 2 Vies ou moins, joue jusqu'à 1 Personnage de 6000 ou moins à [Déclenchement] de la main → `activate_main` `once_per_turn` `give_don` `up_to_n` 1 `don_card` `rested` à `exactly_n` 1 `your` `leader_or_character` `FilterAny` (spécial, sagesse) ; `trigger` sous 2 `or_less` `life_card`, `play` `up_to_n` 1 `character_card` `power` `or_less` 6000 `has_keyword` `trigger` de `hand_zone` |
| `PRB02-015` Shiryu | sous {Blackbeard Pirates}, gagne [Bloqueur] et +4 coût ; [K.O.] sous {Blackbeard Pirates}, met K.O. jusqu'à 1 Personnage adverse de coût de base 4 ou moins → permanent `gains` `cost_increase` 4 `blocker` `this` ; `on_ko` sous la même condition, `ko` `up_to_n` 1 `opponents` `character` `base_cost` `or_less` 4 |
| `ST04-017` Onigashima Island | [Activation : Principale] coût facultatif épuiser ce Lieu : sous {Animal Kingdom Pirates}, ajoute jusqu'à 1 DON!! du deck DON!! et épuise-la → `activate_main`, coût `optional` `rest` `this` `stage` : sous `your` `leader` `has` {Animal Kingdom Pirates}, `add` `up_to_n` 1 `don_card` de `don_deck_zone`, `and` `rest` le pronom `refersTo` la DON!! ajoutée |
| `ST27-003` Kuzan | [Bloqueur] (rappel écarté) ; [K.O.] joue jusqu'à 1 Personnage {Blackbeard Pirates} de coût 5 ou moins de la Défausse, épuisé → `blocker` ; `on_ko` `play` `up_to_n` 1 `character_card` {Blackbeard Pirates} `cost` `or_less` 5 de `trash_zone` `rested` |
| `ST27-005` Marshall.D.Teach | [Activation : Principale] coût facultatif épuiser ce Personnage : met K.O. jusqu'à 1 Personnage de coût 3 ou moins ; [K.O.] ajoute jusqu'à 1 carte noire de la Défausse à la main → `activate_main`, coût `optional` `rest` `this` : `ko` `up_to_n` 1 `character` `cost` `or_less` 3, sans propriétaire comme imprimé ; `on_ko` `add` `up_to_n` 1 `card` noir de `trash_zone` à `hand_zone` |

## Les restes, nommés

<a id="restes"></a>

Chaque reste de ces Sets tient à un champ que le schéma 1.8 n'a pas (la montée 1.9 proposée), à une lecture que le
compilateur ne fait pas encore, à une question de sens posée à Raulnet, ou à une icône perdue de la face anglaise. La
famille est celle de `Resources/Dictionary/card-ledger.json`, l'attribution dans `Resources/Coverage/attributions.json` ;
`make onepiece-ast-ledger ARGS="--family=…"` liste les cartes d'une famille.

| famille | cartes de ces Sets | la forme |
|---|---|---|
| `alternative_zone`, lu par la E4/5.1.31 (schéma 1.10) sauf `EB03-042` (`alternative`) | `EB01-033`, `EB01-060`, `EB03-049`, `PRB02-018`, `ST13-003`, `ST35-004`, `ST35-005` ; `EB03-042` | « from your hand or trash » |
| `total_quantity` | `EB05-007` | « a total of 3 Event or {Punk Hazard} type cards from your hand » : « a total of N » comme quantité d'une sélection, hors du lexique |
| `alternative` | `EB03-042`, `PRB02-017`, `ST32-001` | deux groupes, chacun avec sa quantité : « … other than [Koala] or up to 1 [Nico Robin] », « Your opponent's rested Leader or up to 1 of your opponent's Characters … cannot attack », « your … Leader or 1 of your DON!! cards » (coût) |
| `alternative_verb` | `EB05-043` | « K.O. or rest up to 1 … » |
| `alternative_recipient`, lu par la E4/5.1.31 (schéma 1.10) | `ST01-001` | « Give this Leader or 1 of your Characters up to 1 rested DON!! card » |
| `coordinated_object` | `ST30-016` | « if you have [Portgas.D.Ace] and [Monkey.D.Luffy] Characters with 6000 base power » : deux feuilles, le complément valant pour les deux (ADR 0268, E4/5.1.23) |
| `each_of_groups` | `ST13-006` | « up to 1 each of [Sabo], [Portgas.D.Ace], and [Monkey.D.Luffy] » |
| `number_of` | `P-002`, `P-046` | « equal to the number you returned to your deck » |
| `lost_attribute_icon` | `ST32-001`, `ST32-003`, `ST32-004`, `ST32-005` | l'attribut imprimé en icône, absent de la face anglaise suivie (« your  attribute Leader ») — une correction en amont |
| `player_cause`, lue par la E4/5.1.26 (la cause `player`, ADR 0273) | `EB05-061` | « removed from the field by your opponent » (Q13) |
| `deferred_window` | `PRB02-005` | « your opponent rests 1 of their active DON!! cards at the start of their next Main Phase » (⚖️ E4-19) |
| `deck_construction_rule`, `game_result_replacement` | `P-117` | « Under the rules of this game, you can only include {East Blue} type cards in your deck and when your deck is reduced to 0, you win the game instead of losing » |
| `participle_anaphora`, lue par la E4/5.1.27 | `EB02-021` | « the **selected** Character » après une instruction qui ne sélectionne pas (« Up to 1 of your … gains ») |
| `card_relation` | `EB02-039` | « with … the same card name as the trashed card » |
| `cause` | `PRB02-009` | « when this Character is rested **by your opponent's effect** » : la cause après `is` n'est lue que derrière `becomes` |
| `restated_replaced_event` | `ST13-003` | « Your face-up Life cards are placed at the bottom of your deck **instead of being added to your hand**, according to the rules » |
| `split_selection` | `ST13-016` | « Look at all your Life cards; place **1** at the top of your deck and place the rest back » |
| `for_every` | `ST31-004` | « For every {Straw Hat Crew} type card on your field, give … » imprimé avant son instruction |
| `none_of_prohibition`, lue par la E4/5.1.26.1 | `ST06-016` | « and none of your Characters can be K.O.'d during this turn » |
| `battle_partner`, lu par la E4/5.1.31 (schéma 1.10) | `ST08-013` | « At the end of a battle in which this Character battles your opponent's Character … the Character you battled with » |
| `granted_replacement`, lue par la E4/5.1.26.1 (`Instruction.granted`) | `EB02-030` | « [Counter] If any of your Characters would be K.O.'d in battle during this turn, you may trash 1 card from your hand instead. » : un remplacement que l'Événement installe pour le tour (montée 1.9) |
| `alternative_value`, lue par la E4/5.1.27 | `P-084` | « all Characters with a cost of **3 or 4** cannot attack » : lisible en 1.8 par un `FilterAny` |
| `for_every`, `participle_anaphora` | `P-059` | « +2000 power during this battle **for every returned Character** » : un compte dont le groupe est une anaphore par participe sans article, que le lecteur de comptes ne lit pas (E4/5.1.29) |
| `coordinated_subject` | `P-088` | « and you and your opponent have a total of 5 or less Life cards » (la forme d'`EB04-055`, E4/5.1.29) |
| `alternative_recipient`, lu par la E4/5.1.31 (schéma 1.10) | `P-136` | « to your {Straw Hat Crew} type Leader **or 1 of your Characters** » : le type ne borne que le Leader, `leader_or_character` le donnerait aux deux (la forme d'`OP13-044`, E4/5.1.29) |
| `given_don_count`, lu par la E4/5.1.31 (schéma 1.10) | `P-159` | « If you have any DON!! cards given **to your Leader** » : la carte à laquelle les DON!! sont données, qu'aucun champ d'un sélecteur ne porte (E4/5.1.29) |
| `coordinated_object`, lue par la E4/5.1.27 | `ST14-006` | « If you have 6 or less cards in your hand **and a Character with a cost of 8 or more** » : lisible en 1.8 par une composée `and` |

**Lus par la E4/5.1.24** (schéma 1.9, [ADR 0281](../../../../../docs/adr/0281-le-schema-cardast-one-piece-monte-en-1-9.md)) :
`no_base_effect` — `EB02-022`, `EB03-003`, `EB03-007`, `EB03-009`, `EB03-039`, `P-011` ; `keyword_effect` — `EB03-001`,
`EB03-031`, `EB05-048`, `P-097`, `PRB01-001`, `ST01-012`, `ST01-016`, `ST10-006`, `ST21-003`, `ST21-016` ;
`alternative_in_group` — `EB02-059`, `EB03-012` ; `combined_total` — `EB01-059`, `EB05-051`, `ST29-013` ;
`each_recipient` — `EB03-026`, `ST30-014` ; `copied_value` — `EB01-061`.

**Lus par la E4/5.1.25** (schéma 1.9, [ADR 0283](../../../../../docs/adr/0283-le-registre-et-les-dictionnaires-du-compilateur-one-piece-apres-la-seconde-part-de-la-montee-1-9.md)) :
`damage_event` — `P-117` (ses autres restes demeurent) ; `past_event_object` — `ST33-004`.

**Lu par la E4/5.1.29** : `P-118` — « play up to 1 {Egghead} type Character card or Character card with a [Trigger]**,
with a cost of 5 or less** from your hand » : le complément imprimé après la virgule borne les deux descriptions de
l'alternative ([`instruction.md#precision-partagee`](instruction.md#precision-partagee)). Les cartes des deux Sets
asia-en (`556901`, `556801`) entrent dans ce document avec les promotions.

## Les tests d'or

<a id="tests-dor"></a>

Quatorze cartes, relues nœud par nœud contre le texte anglais imprimé, rangées dans le dossier de leur Set
(`tests/Plugin/OnePieceCardGame/Fixtures/CardAst/golden/{Set}/`, `OtherSetsGoldenTest`, `producedBy` 5.1.22) : la forme
écrite, les quatre cartes des listes de deck qui n'avaient pas de carte d'or, une carte au moins par famille nouvelle
ou rattachée. **L'artefact est comparé en entier** ; un reste qu'il garde est celui de la table ci-dessus. Les cartes
d'or d'Isuka (`OP02-094`) et de Chinjao (`OP04-086`) changent d'artefact avec l'ADR 0265 : leur fenêtre est lue. La
E4/5.1.25 ajoute `ST33-004` (`SchemaOneNineEventsTest`, `producedBy` 5.1.25) : la condition « During the turn in which a
card in your hand is trashed by an effect » est le fait passé `indefinite` `card` de `hand_zone` `is` `trash`, cause
`card_effect`, `this_turn`, `past` ; `give_modifier` `cost_decrease` −3 sur `this` `card` de la main.

| carte | catégories | le texte dit → l'artefact porte |
|---|---|---|
| `EB02-006`, `ST23-002` | forme écrite | voir plus haut |
| `PRB02-015`, `ST04-017`, `ST27-003`, `ST27-005` | cartes des listes | voir plus haut |
| `EB05-043` Perona | reste | `on_ko` `ko`, « or rest up to 1 … » non lu (`alternative_verb`) |
| `ST01-001` Monkey.D.Luffy | Leader, reste | `activate_main` `once_per_turn` : la cible `this` `leader`, « or 1 of your Characters up to 1 rested DON!! card » non lu (`alternative_recipient`, lu par la E4/5.1.31 (schéma 1.10)) |
| `EB03-009` Makino | coût | `activate_main`, coût `optional` `rest` `this` : l'instruction entière lue par la E4/5.1.24 (`no_base_effect`) |
| `ST13-003` Monkey.D.Luffy | règle, `[DON!! x2]`, restes | « according to the rules » `accordingToRules`, `place` `all` `your` `life_card` `face_up` à `deck_zone` `bottom`, « instead of being added to your hand » non lu (`restated_replaced_event`) ; `don_x` 2 `activate_main` `once_per_turn`, coût `optional` `trash` 1 : sous 0 `life_card`, `add` `up_to_n` 2 `character_card` `cost` `equal` 5 de `hand_zone`, « or trash to the top of your Life cards face-up » non lu (`alternative_zone`, lu par la E4/5.1.31 (schéma 1.10)) |
| `P-084` Buggy | acteur, reste | `cannot` `attack` l'acteur `this` ; sous `your` `leader` `is` [Buggy], `cannot` `attack` l'acteur `all` `character` `cost` 3 ou 4 (un `FilterAny`, lu par la E4/5.1.27) ; `on_play` `play` `up_to_n` 1 {Cross Guild} `cost` `or_less` 6 de `hand_zone` |
| `ST14-006` Nami | [Bloqueur], reste | `blocker` ; `on_play`, sous `self_player` `has` 6 `or_less` `card` de `hand_zone`, `and` `self_player` `has` un `character` `cost` `or_more` 8 (lu par la E4/5.1.27), `draw` 1 |
| `EB02-030` | [Contre], [Déclenchement], reste | `counter`, l'effet sans catégorie (`granted_replacement`) : `optional` `trash` 1 de `hand_zone` sous `your` `character` `would` `ko` `battle` `this_turn` ; `trigger` `draw` 1 |
| `ST30-001` Luffy & Ace | Leader | sous `self_player` `has` un `character` `base_power` `or_more` 7000, `give_modifier` −2000 `this` `leader` ; `opponents_turn` `gains` +3000 `all` `your` `card` d'un nom ou de l'autre — la conjonction sous `all` (ADR 0268, E4/5.1.23) |

### Les lectures résolues que la relecture juge douteuses

<a id="doutes"></a>

Aucune lecture n'est corrigée ; aucune n'est retirée. Des représentations en place, **notées sans être changées** :

- « rest up to 1 of your opponent's **DON!! cards or Characters with a cost of 4 or less** » (`EB03-061`, `ST26-002`,
  et `OP06-020`, `OP09-036` des Sets principaux) : une cible aux catégories `don_card` et `character` et le filtre `cost`
  sur le groupe entier, alors qu'une carte DON!! n'a pas de coût ; le complément ne borne que les Personnages. Aucune
  écriture 1.8 ne pose un filtre sur une seule des catégories d'un groupe (`alternative_in_group`, lue par la E4/5.1.24) ; la
  question est dans la fiche (Q18). Aucune de ces cartes n'est dans les listes de deck.
- « Look at up to 1 card from the top of **your or your opponent's** Life cards » (`EB02-053`, `ST07-003`, `ST07-008`,
  `ST07-016`, `ST20-003`, et des Sets principaux) : une zone de Vie sans propriétaire, comme déjà noté dans `op-07.md`.
- « [DON!! x1] [Once Per Turn] [Your Turn] **If** this Character battles your opponent's Character, set this card as
  active. » (`ST02-010`) : un effet `permanent` sous la condition `battles` et une action ; la formulation ancienne
  dit un déclenchement (« When … battles », `ST05-010`). Tranché par l'ADR 0279 et lu par la E4/5.1.27 : un effet
  `automatic`, sa fenêtre `when` sur le combat ([`assembler.md`](assembler.md#combat-declenche)).
- « you may trash this Character **and** draw 1 card instead » (`ST30-009`) : `optional` sur la première action seule
  (`optional_scope`, lue par la E4/5.1.26 (`Instruction.optionalScope`), montée 1.9).
- « If your Leader is [Shirahoshi], you may turn 1 card from the top of your Life cards face-down: Rest … »
  (`EB05-011`) : la condition imprimée AVANT le coût est portée par l'instruction ; ce que le moteur en fait relève
  des ADR 0263 et 0264.
- « You may deal 1 damage to your opponent » (`EB03-055`) : le nombre de dégâts n'est pas représenté
  (`damage_amount`, lue par la E4/5.1.26 (`Instruction.amount`), montée 1.9).
- « Change the attack target to the selected Character » sous « If your Leader's type includes "Baroque Works" »
  (`EB01-038`) : la condition sur `choose`, la seconde phrase sans condition ni lien.
- « other than this card » (`ST01-005`, `ST22-005`) : `other_than` sans valeur, la carte qui porte l'effet
  ([`selector.md`](selector.md)).

## Pour la suite

<a id="set-suivant"></a>

Avec ces Sets, le corpus entier est à zéro reste `unnamed`. Un Set nouveau se mène par la boucle
d'[`op-01.md`](op-01.md#set-suivant). Le récapitulatif de la montée 1.9 et des questions de sens ouvertes est dans la
[fiche E4/5.1.22](../../../../../docs/tasks/one-piece/E4-compilateur/5.1.22-les-extensions-les-decks-de-demarrage-et-les-promos.md#montee-1-9).
