# ADR 0010 — Le test de scénario rejouable

**Date** : 2026-08-12
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `docs/tasks/task-08-historique-replay-whatif.md`

## Contexte

Aucun test unitaire position par position ne voit une position de tour sautée.

## Décision

Une famille de scénarios — graine + decks + intents ordonnés → suite des identifiants de pas et état final — sur le chemin dry-run du simulateur.

## Conséquences

- Vérifié en supprimant la Draw Phase : quatre scénarios sur cinq tombent.
- `Boardgame::randomizerFor()` est ce qui l'a rendu écrivable — le déterminisme est par opération nommée.
- Chaque tranche ajoute son scénario dans le commit qui ajoute ses pas.

## Corps

- [x] **Le test de scénario rejouable — écrit (`docs/tasks/task-08`, tranche 1)** : graine + decks
      + liste ordonnée d'intents → suite des identifiants de pas et état final, sur le chemin
      dry-run du simulateur (`tests/Plugin/Riftbound/Scenario/`). C'est le test qui attrape une
      position sautée, ce qu'aucun test unitaire position par position ne voit — vérifié en
      supprimant la Draw Phase de `TurnPosition::sequence()` : quatre scénarios sur cinq tombent.
      `Boardgame::randomizerFor()` est ce qui l'a rendu écrivable : le déterminisme est par
      opération nommée, donc un scénario ne dépend pas de combien de hasard une étape a consommé.
      **C'est une famille, et elle se nourrit** : chaque tranche de 02→06 ajoute son scénario dans
      le commit qui ajoute ses pas — une méthode statique et une ligne du provider, rien d'autre.

## Origine

`.agent/moteur.md` (lignes 2167–2175), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
