# ADR 0668 — Trois lectures de l'état Cyberpunk confirmées : le Fixer, le trash, la pile retirée

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet (« *1 un des au fixer affiche sa valeur max 4,6,8,10,12,20, Oui le fixer ne tient que les dès de sont joueur, Oui pour la trash et la pile, 4: lorsque la carte est vendu elle affiche çà face pour que le joueur se souvienne qu'il à vendu une carte ce tour si et à la fin de sont tour la carte se retourne, Oui la trash et la pile sont face visible* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/1.1-le-vocabulaire-et-l-etat.md` (ses cinq doutes de règle)

## Contexte

La task E8/1.1 a écrit trois invariants à la lecture la plus littérale du règlement et les a nommés comme doutes
(n°2, n°3 et n°5).

## Décision

Les trois lectures sont confirmées telles qu'elles sont écrites.

## Conséquences

- **Le Fixer d'un joueur ne tient que ses propres dés** (`5.10.1`).
- **Le trash et la pile retirée ne tiennent que les cartes de leur propriétaire** (`5.9.4.1`, `5.13.2.1`) ; la main et
  le deck ne sont pas contraints.
- **Le trash et la pile retirée sont face visible** (`5.9.3`, `5.13.2.1`). Le « *unless specified otherwise* » de
  `5.9.4.2` reste sans producteur : une carte qui le demanderait serait une montée de version du contrat d'état.
- **Aucun code ne change.**

## Corps

Voir la fiche de la task, doutes n°2, n°3 et n°5.

## Origine

Réponse de Raulnet du 2026-12-08, en conversation, sans texte antérieur à recopier.
