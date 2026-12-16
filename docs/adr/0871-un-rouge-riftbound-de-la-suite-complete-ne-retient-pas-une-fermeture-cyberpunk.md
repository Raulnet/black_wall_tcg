# ADR 0871 — Un rouge Riftbound de la suite complète ne retient pas une fermeture Cyberpunk

**Date** : 2026-12-16
**Statut** : acceptée
**Décideur** : Raulnet (dit en conversation le 2026-12-16) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.41-la-partie-d-effets-jouee-en-entier-et-la-cloture-du-palier-c.md`

## Contexte

La fermeture d'un palier du plateau Cyberpunk se signe par `make js-e2e-full`, qui joue aussi les scénarios des
plateaux Riftbound et One Piece. À la fermeture du palier C, un scénario Riftbound a rougi
(`e2e/session-drag.spec.js:272`, « taper puis poser sur sa Base joue la carte »), sur un fichier et un écran qu'aucune
task du palier n'a touchés.

## Décision

Un rouge d'un scénario Riftbound dans `make js-e2e-full` s'ignore : il ne retient pas la fermeture d'un palier ou
d'une étape Cyberpunk et ne s'instruit pas. L'écran Riftbound va être refait.

## Conséquences

- Le bilan d'une fermeture nomme les rouges Riftbound qu'il a vus, sans les corriger ni ouvrir de fiche pour eux.
- Un rouge Cyberpunk ou One Piece reste instruit comme avant.

## Corps

Constat rapporté à Raulnet le 2026-12-16, pendant la suite complète de la fermeture du palier C :

> « Le rouge est un scénario Riftbound, session-drag.spec.js:272 (« taper puis poser sur sa Base joue la carte »).
> Aucune des tâches du palier C n'a touché ce fichier ni l'écran Riftbound. À la fin de la suite, je le rejoue seul sur
> main pour savoir s'il rougit de façon stable ou seulement sous charge, avant de conclure sur la fermeture du
> palier C. »

Réponse de Raulnet, mot pour mot :

> On peut ignoré riftbound, celui-ci va être refait

## Origine

Rouge vu par Fable dans `make js-e2e-full` joué sur `main` (`c35144d2e`).
