# ADR 0299 — Un [Déclenchement] One Piece révélé dont le coût est refusé va à la Défausse

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *A* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.1-la-mesure-du-draft.md` (question 10 du bilan)

## Contexte

Des cartes impriment un `[Trigger]` à coût, par exemple « [Trigger] DON!! −1: Play this card. » ou « [Trigger] You may
rest 1 of your cards: Rest up to 1 of your opponent's Characters with 7000 base power or less. » `10.1.5.2` envoie en main
la carte dont le Déclenchement n'est pas activé, `10.1.5.3` envoie à la Défausse celle dont il l'est, et `8.3.1.4` dit
qu'un coût refusé laisse l'effet non activé. Le règlement ne dit pas où va la carte révélée dont le coût est ensuite
refusé : la Défausse (lecture A, celle que le moteur écrit) ou la main (lecture B).

## Décision

Lecture **A** : la carte révélée pour son `[Déclenchement]` va à la **Défausse** même si son coût est refusé. Révéler
la carte, c'est avoir choisi de l'activer.

## Conséquences

- Le moteur ne change pas (`Resolve/TriggerAftermath`).
- La troisième voie proposée (demander la révélation et le coût dans une seule question) n'est pas retenue.
- La ligne correspondante de la table des questions de règle ouvertes du moteur est close.
