# ADR 0295 — Deux joueurs One Piece qui perdent au même traitement perdent tous les deux, ce n'est pas un match nul

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *Non, ce n'est pas un match null. Example en Tournois, si tu gagne 2pts, Si tu perds 0, si null/draw 1pts chacun. Ici comme les 2 joueurs perde en même temps ils ont tout les 2 0pts* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.1-la-mesure-du-draft.md` (question 6 du bilan), à cadrer dans `docs/tasks/one-piece/E5-moteur/`

## Contexte

`9.2.1` dit que si un ou plusieurs joueurs remplissent une condition de défaite au traitement des règles, « ces joueurs
perdent la partie ». Le règlement ne nomme « match nul » que pour une boucle infinie (`11.1.1.1`). Le moteur en Draft
écrit une fin sans vainqueur (`GameOutcome::$winner` à `null`), et lève quand les deux défaites ont deux causes
différentes.

## Décision

Deux joueurs qui remplissent une condition de défaite au même traitement **perdent tous les deux**. Ce n'est **pas un
match nul** : en tournoi une victoire vaut 2 points, une défaite 0, un nul 1 point chacun ; ici chacun a 0 point.

## Conséquences

- L'issue d'une partie distingue trois fins sans vainqueur unique : une victoire, une double défaite, un match nul
  (`11.1.1.1`). La double défaite ne s'écrit pas comme un nul.
- Lecture de Fable : deux causes différentes au même traitement (l'un par le deck, l'autre par le Leader) sont aussi une
  double défaite ; le moteur ne lève plus, chaque siège porte sa cause.
- La ligne correspondante de la table des questions de règle ouvertes du moteur est close.
