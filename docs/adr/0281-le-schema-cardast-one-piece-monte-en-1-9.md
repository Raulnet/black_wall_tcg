# ADR 0281 — Le schéma `CardAst` de One Piece monte en 1.9

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui, je valide la montée 1.9, lance la 5.1.24* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.24-la-montee-1-9-la-selection-les-valeurs-et-les-comptes.md`, puis
5.1.25 et 5.1.26 à cadrer

## Contexte

Le corpus entier est à zéro reste `unnamed` depuis la [fiche 5.1.22](../tasks/one-piece/E4-compilateur/5.1.22-les-extensions-les-decks-de-demarrage-et-les-promos.md).
Les restes nommés `schema 1.9` du registre — 33 familles, 143 cartes distinctes, dont 131 n'ont que ces restes — sont
décrits famille par famille, avec une carte, le champ proposé et sa règle, dans le récapitulatif de la
[fiche 5.1.22](../tasks/one-piece/E4-compilateur/5.1.22-les-extensions-les-decks-de-demarrage-et-les-promos.md#montee-1-9),
mis à jour par la [fiche 5.1.23](../tasks/one-piece/E4-compilateur/5.1.23-une-precision-imprimee-une-fois.md#montee-1-9).
Les onze questions de sens dont des familles dépendaient sont tranchées (ADR 0269 à 0280). Le périmètre et le découpage
ont été présentés à Raulnet le 2026-11-22.

## Décision

Le schéma monte en **1.9**, sur ce périmètre :

1. **la sélection** — `keyword_effect`, `alternative_in_group`, `no_base_effect`, `distinct_selection`, `chosen_value`,
   `order_chooser`, `name_including` ;
2. **les valeurs et les comptes** — `copied_value`, `given_don_count`, `each_recipient`, `combined_total`,
   `swapped_characteristic`, `characteristic_total`, `placed_in_phase` ;
3. **les événements et les conditions** — `damage_event`, `past_event_object`, `recipient_event`, `count_event`,
   `outside_phase_event`, `turn_number`, `both_players_phase`, `game_start_effect` ;
4. **les instructions et les remplacements** — `instead_of_instruction`, `game_result_replacement`,
   `play_cost_reduction`, `don_minus_instruction`, `alternative_event`, `granted_replacement`, `attack_tax`,
   `once_per_turn_protection`, `plural_anaphora`, `coordinated_actor`, `attribute_grant` ;
5. **trois familles sans reste au registre** — `actor_optional`, `optional_scope`, `damage_amount` ;
6. **trois besoins nés des réponses de Raulnet** — une cause qui est un joueur (`player_cause`, ADR 0273) ; un choix
   dessus ou dessous par carte pour « regarder N » (`reorganized_order` et les vingt-quatre cartes de l'autre tournure,
   ADR 0277 et 0280) ; un renvoi d'un effet à l'autre (Krieg `OP15-008`, ADR 0274).

Le découpage : trois tasks à la suite, un agent à la fois — **5.1.24** les points 1 et 2, **5.1.25** le point 3,
**5.1.26** les points 4, 5 et 6 — puis une quatrième, **5.1.27**, sans montée, pour les formes lisibles en 1.8
(dont les ADR 0275, 0276 et 0279).

## Conséquences

- Le sens de chaque famille est celui des ADR qui l'ont tranché : 0266, 0267, 0268, 0269 à 0280.
- La montée dit ce qu'un artefact peut porter. Le moteur ne lit ces champs que par une task de E5 ; d'ici là, un effet
  qui en porte un reste sauté, avec un manque nommé.
- Le schéma de One Piece est séparé de celui de Riftbound : la montée ne touche aucun autre jeu.
- Lecture de Fable : le numéro 1.9 est posé par la 5.1.24 et complété par la 5.1.25 et la 5.1.26 sans changer de
  numéro — les artefacts sont régénérés, aucun payload 1.9 n'est stocké entre deux tasks. Si un garde du dépôt s'y
  oppose, chaque task prend son numéro (1.9, 1.10, 1.11) et le périmètre reste celui-ci.
