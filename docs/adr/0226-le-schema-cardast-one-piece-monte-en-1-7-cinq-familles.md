# ADR 0226 — Le schéma `CardAst` de One Piece monte en 1.7 : cinq familles

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Ok pour la montée 1.7* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.3-la-montee-1-7-et-les-dernieres-cartes-des-decks.md`

## Contexte

La passe du compilateur sur les cartes des quatre decks ([fiche 5.1.2](../tasks/one-piece/E4-compilateur/5.1.2-les-cartes-des-quatre-decks.md))
a laissé cinq formes que le schéma 1.6 ne sait pas porter. Chacune a été présentée à Raulnet avec une carte d'exemple,
le champ proposé, sa règle et le nombre de cartes du corpus.

## Décision

Le schéma monte en **1.7**, en une seule montée, pour cinq familles :

1. **l'événement remplacé** — « If you would take damage, … instead » : `Effect.replaces` porte le prédicat remplacé
   (`replacedPredicate`, ici `takes_damage`) ; règles `8.1.3.4`, `4.6` ;
2. **un compte de noms distincts** — « for each of your Characters with a different card name » : `Count.distinct`, à
   valeurs fermées (`card_name`) ; règles `2.1`, `1.3.6` ;
3. **fixer une valeur** — « … becomes N », « Set … to N » : `Instruction.value` (`characteristic`, `value`), porté par
   `set_value` ou le prédicat `becomes` ; règle `4.12.1` ;
4. **« multicolored »** : un filtre sans valeur, la carte a au moins deux couleurs ; règle `2.3.6` ;
5. **la carte dont l'effet est la cause** — « using a Character's effect » : `Cause.of`, un sélecteur ; règle `10.2.1.3`.

## Conséquences

- Le schéma de One Piece est séparé de celui de Riftbound : la montée ne touche aucun autre jeu.
- Trois formes restent hors de cette montée, nommées dans le registre : comparer deux comptes, une répétition « until »
  avec fenêtre différée, une somme sur la sélection.
- Le moteur lit les nouveaux champs dans une tranche à lui ; tant qu'il ne les lit pas, ces effets restent sautés avec
  un manque de cause `moteur`.
