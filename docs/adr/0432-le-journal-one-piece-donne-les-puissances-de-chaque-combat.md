# ADR 0432 — Le journal One Piece donne les puissances de chaque combat

**Date** : 2026-11-26
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.16-le-degat-et-la-fin-du-combat-leurs-mouvements-et-leurs-lignes.md`

## Contexte

Depuis la E5/4.16, seule l'attaque ratée écrit les deux puissances (`battle.failed`, « L'attaque échoue (5000 contre
6000) ») ; une attaque réussie n'écrit que son résultat. Trois formes étaient possibles : rester ainsi, une ligne de
comparaison à chaque combat, ou les puissances dans la ligne du résultat.

## Décision

Raulnet retient que **chaque combat donne les puissances** : une ligne de comparaison à chaque combat, puis la ligne
du résultat.

## Conséquences

- Une clef de journal neuve porte la comparaison (`attack`, `defense`), écrite au rang du `clash` pour tout combat.
- `battle.failed` garde-t-elle ses puissances, alors redites : la fiche le pose.
- Répond à la question 1 de la E5/4.16.
