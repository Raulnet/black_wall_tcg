# ADR 0259 — Deux actions liées par « and » sous un « si » One Piece forment une seule clause

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Non il y à un problème d'interprtation, il y à en réalité une seule clause Mais une clause en 2 partie Si
condition fait A et B sinon rien* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E5-moteur/`

## Contexte

`EB04-031` imprime « [Activate: Main] [Once Per Turn] If your Leader has the {Animal Kingdom Pirates} type and you have
no other [King] Characters, add up to 1 DON!! card from your DON!! deck and set it as active, and add up to 1
additional DON!! card and rest it. ». La règle `4.10.1` dit qu'une clause suivie de « si » qui ne peut pas être
appliquée bloque « la clause suivante ». Fable avait posé la question comme un doute sur la portée du « si » au-delà de
cette clause suivante, avec deux lectures. Raulnet corrige la question elle-même.

## Décision

Il n'y a pas deux clauses après le « si » : il y en a **une seule, en deux parties**. « Si la condition tient, fais A
et B ; sinon rien. » Deux actions liées par « and » dans la même phrase sont une clause, que le « si » gouverne en
entier.

## Conséquences

- Quand la condition échoue, aucune des deux actions n'a lieu.
- Le moteur ne lit plus cette forme comme une question de portée (`4.10.2`) : la portée d'un « si » se compte en
  clauses, et une suite d'actions liées par « and » n'en est qu'une.
- Une action introduite par « Then, » dans une nouvelle phrase reste une autre clause, que `4.10.2` traite.
