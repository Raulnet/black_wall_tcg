# ADR 0296 — Un joueur One Piece résout ses effets ouverts ensemble dans l'ordre qu'il veut, le joueur actif d'abord

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui, c'est toujours le joueur Actif qui résous ses effect en premier dasn l'ordre qu'il veut, ensuite au joueur adverse* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.1-la-mesure-du-draft.md` (question 7 du bilan), à cadrer dans `docs/tasks/one-piece/E5-moteur/`

## Contexte

`8.6.1` dit que le joueur au tour actif résout ses effets en premier quand les fenêtres des deux joueurs sont satisfaites
en même temps. `8.6.1.1` parle de deux effets A et B du même joueur dont « l'effet A est résolu en premier », sans dire
qui choisit A. Le moteur en Draft n'écrit pas la demande `order` : les effets d'un même joueur ouverts ensemble sont
sautés.

## Décision

Le joueur actif résout ses effets en premier, **dans l'ordre qu'il veut** ; ensuite le joueur adverse résout les siens.

## Conséquences

- Le moteur écrit la demande `order` : un joueur qui a plusieurs effets ouverts ensemble choisit lequel se résout
  d'abord. Ces effets ne sont plus sautés.
- Lecture de Fable : le joueur adverse choisit de même l'ordre des siens.
- La ligne correspondante de la table des questions de règle ouvertes du moteur est close.
