# ADR 0866 — La fenêtre de l'ordre des remplacements ne porte ni Entrée ni focus à l'ouverture

**Date** : 2026-12-16
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-16, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.39-les-remplacements.md`

## Contexte

Dans les fenêtres du plateau, la touche Entrée est portée par l'entrée qui ne s'oppose à rien, focalisée à
l'ouverture et posée en dernier ([ADR 0840](0840-ne-pas-reagir-est-une-entree-de-la-modale-de-reaction.md)). La fenêtre `order_replacements` (règle 10.28.1, fiche
E9/5.39) n'a pas de telle entrée : le choix est obligé, toutes les entrées sont des remplacements.

## Décision

Dans cette fenêtre, aucune entrée ne porte Entrée ni le focus à l'ouverture. On y répond au clic, ou en se déplaçant
au clavier jusqu'à une entrée.

## Conséquences

- Aucun changement de code : c'est ce que la fiche 5.39 a livré.

## Corps

Question posée à Raulnet le 2026-12-16 :

> « Fiche 5.39, fenêtre order_replacements (règle 10.28.1 : plusieurs remplacements pour la même action, le joueur
> choisit celui qui s'applique). Dans les fenêtres du plateau, la touche Entrée est portée par l'entrée qui ne s'oppose
> à rien, focalisée à l'ouverture et posée en dernier : « Fin de la React Step », « Ne pas appliquer » (ADR 0840). La
> fenêtre order_replacements n'a pas de telle entrée : le choix est obligé, toutes les entrées sont des remplacements.
> Aujourd'hui aucune entrée n'y porte Entrée ni le focus à l'ouverture ; on y répond au clic ou en se déplaçant au
> clavier jusqu'à une entrée. Que fait Entrée dans cette fenêtre ? »

Réponses proposées, sans recommandation : rien (en place) ; la première entrée ; le focus sans Entrée.

Réponse de Raulnet, mot pour mot :

> Rien (en place)

## Origine

Question de forme rapportée par l'agent de la fiche 5.39, posée après sa fusion sur `main`.
