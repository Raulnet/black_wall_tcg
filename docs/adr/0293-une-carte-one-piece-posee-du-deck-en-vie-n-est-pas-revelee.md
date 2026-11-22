# ADR 0293 — Une carte One Piece posée du dessus du deck en Vie n'est pas révélée

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *A, non révélée* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.1-la-mesure-du-draft.md` (question 5 du bilan)

## Contexte

`EB04-058` imprime « [On Play] If you have 2 or less Life cards, add up to 1 card from the top of your deck to the top of
your Life cards. » ; `EB05-010`, `EB05-055`, `OP17-061`, `OP17-114` et `OP06-115` déplacent de même une carte du deck à la
Vie. `11.2.1` dit qu'une carte déplacée d'une zone secrète vers une autre zone secrète « doit toujours être révélée »,
avec pour exemple une carte nommée ajoutée à la main depuis le deck. Le moteur en Draft pose la carte face cachée sans la
nommer.

## Décision

Lecture **A** : la carte posée du dessus du deck en Vie **n'est pas révélée**. Elle est posée face cachée ; aucun joueur
ne la voit.

## Conséquences

- Le moteur ne change pas : aucun fait ne nomme la carte, et la projection d'un siège ne la montre pas.
- La ligne correspondante de la table des questions de règle ouvertes du moteur est close.
- Lecture de Fable : `11.2.1` vaut pour une carte désignée par une caractéristique, que la révélation prouve.
