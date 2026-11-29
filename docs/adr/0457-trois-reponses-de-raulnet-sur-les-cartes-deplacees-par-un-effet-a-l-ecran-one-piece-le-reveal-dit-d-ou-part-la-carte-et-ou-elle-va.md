# ADR 0457 — Trois réponses de Raulnet sur les cartes déplacées par un effet à l'écran One Piece : le `reveal` dit d'où part la carte et où elle va

**Date** : 2026-11-29
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, question par question — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.13-les-cartes-deplacees-par-un-effet-a-l-ecran.md`

## Contexte

La E6/4.13 a enregistré trois questions, l'option A de chacune écrite dans le code.

## Décision

Raulnet retient l'option A de la première et l'option B des deux autres.

1. **Une carte posée sous ou sur le deck le dit sur la pile** : « Bottom of deck » ou « Top of deck », le temps de la
   tenue.
2. **Le `reveal` sert la zone de départ de sa carte** : une carte révélée que le plateau ne dessine pas part de sa
   vraie zone, et non du deck de son siège. L'écrit est à reprendre.
3. **Le serveur relie un `reveal` au déplacement qui le suit** : la carte révélée par une recherche va du panneau
   « En jeu » à la main, sans repasser par le deck. L'écrit est à reprendre.

## Conséquences

- Les points 2 et 3 demandent au moteur deux liens de plus dans `reveal` : ils entrent dans la E5/4.20.1, qui sert
  déjà le `reveal` d'une recherche aux deux sièges
  ([ADR 0454](0454-quatre-reponses-de-raulnet-sur-les-cartes-deplacees-par-un-effet-one-piece-la-carte-revelee-par-une-recherche-se-montre.md)).
- L'écran les suit par une fiche insérée, E6/4.13.1, après la E5/4.20.1.
- Rien à reprendre pour le point 1.
