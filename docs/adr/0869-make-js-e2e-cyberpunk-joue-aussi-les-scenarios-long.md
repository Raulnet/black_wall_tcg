# ADR 0869 — `make js-e2e-cyberpunk` joue aussi les scénarios `@long`

**Date** : 2026-12-16
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-16, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.41-la-partie-d-effets-jouee-en-entier-et-la-cloture-du-palier-c.md`

## Contexte

Le scénario de la partie d'effets jouée en entier (fiche E9/5.41) est marqué `@long`. `make js-e2e` l'exclut et
`make js-e2e-full` le joue. `make js-e2e-cyberpunk`, la suite rejouée par une task qui touche un fichier partagé du
plateau ([ADR 0726](0726-une-task-ne-teste-et-ne-valide-que-son-action.md)), prend ses fichiers par motif et n'exclut
pas `@long` : le scénario y occupe un des quatre workers pendant environ cinq minutes.

## Décision

`make js-e2e-cyberpunk` continue de jouer les scénarios `@long`. Le `Makefile` ne change pas.

## Conséquences

- La suite Cyberpunk d'une task joue aussi la partie d'effets entière.
- La même règle vaut pour le scénario de la fiche 5.18 quand il existera, la question ayant été posée pour les deux.

## Corps

Question posée à Raulnet le 2026-12-16 :

> « Fiche 5.41. Le scénario de la partie d'effets jouée en entier est marqué @long (4,5 min seul, rejoué par moi). make
> js-e2e l'exclut et make js-e2e-full le joue, comme les autres plateaux. Mais make js-e2e-cyberpunk, la suite rejouée à
> chaque task qui touche un fichier partagé du plateau Cyberpunk (ADR 0726), prend ses fichiers par motif et n'exclut
> pas @long : le scénario y est donc joué à chaque fois, et occupe un des quatre workers pendant environ cinq minutes
> (la suite passe d'environ 5 min à 6,6 min d'après l'agent). La 5.18, la partie entière du palier B, posera la même
> question. Que fait make js-e2e-cyberpunk des scénarios @long ? »

Réponses proposées, sans recommandation : il les joue (en place) ; il les exclut ; exclus, avec une cible à part.

Réponse de Raulnet, mot pour mot :

> Il les joue (en place)

## Origine

Constat rapporté par l'agent de la fiche 5.41.
