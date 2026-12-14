# ADR 0839 — Une Legend s'appelle au clic droit, par la fenêtre d'action, avec son bouton et son prix

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (dit en conversation le 2026-12-14, trois questions posées une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.6.1-call-a-legend-au-clic-droit-avec-son-bouton-et-son-prix.md`

## Contexte

L'ADR 0838 posait une mini-modale au clic gauche sur une Legend. Raulnet a aussitôt demandé « click gauche ou click droit comme pour la fenêtre d'action ? » ; la fenêtre d'action d'une carte s'ouvre au clic droit et contient déjà « Call a Legend » (fiche E9/5.6).

## Décision

Le clic droit seulement, comme la fenêtre d'action des autres cartes. Le menu d'une Legend face cachée du joueur porte toujours le bouton « Call a Legend » avec son prix ; quand l'appel n'est pas offert, le bouton est grisé avec la raison servie.

## Conséquences

- Remplace l'ADR 0838 : aucun geste au clic gauche.
- La fiche 5.6.1 est recadrée sur le bouton du menu, toujours présent.
- Le serveur sert la raison pour laquelle l'appel n'est pas offert.

## Corps

Le message de Raulnet :

> « click gauche ou click droit comme pour la fenêtre d'action ? »

La première question posée par Fable :

> « Aujourd'hui, la fenêtre d'action d'une carte s'ouvre au clic DROIT, et sur le dos d'une de tes Legends elle contient déjà l'entrée « Call a Legend », sans prix affiché (fiche 5.6). Le clic GAUCHE sur une carte ne fait rien. La fiche 5.6.1 que je viens de lancer ajoute une mini-modale au clic gauche, comme tu l'as écrit. Quel clic veux-tu pour appeler une Legend ? »

Les réponses proposées : « Clic gauche, en plus du clic droit », « Clic droit seulement », « Clic gauche seulement ».

La réponse de Raulnet :

> « Clic droit seulement »

La seconde question :

> « J'arrête la fiche du clic gauche. Pour savoir ce qu'il reste à corriger : dans ta partie, quand tu as fait un clic droit sur le dos d'une de tes Legends, qu'as-tu vu ? (La fiche 5.6 dit que le menu s'ouvre avec une entrée « Call a Legend », mais seulement quand le serveur offre l'appel : à ton tour, en Main Phase, une fois par tour.) »

Les réponses proposées : « Rien ne s'est ouvert », « Le menu s'ouvre, sans « Call » », « Je n'avais pas essayé le clic droit », « Le menu marche, il manque la forme ».

La réponse de Raulnet :

> « Le menu marche, il manque la forme »
Raulnet a ensuite précisé, sur sa partie `sessions/3` :

> « lorsque je fais clique droit sur une legend une fenêtre souvre avec "Votre Legend face cachée, emplacement 1" (pour la premier legend »

> « le titre seul, sans aucun bouton, il faudrais rajouter un bouton "call the legend" »

> « la partie que je test est la sessions/3 »

Relevé par Fable : la partie 3 attendait une réponse `choose_targets` (l'effet de l'Unit jouée, palier C) ; tant que cette demande est ouverte, le serveur n'offre pas l'appel.

La troisième question :

> « C'est donc confirmé : ta partie 3 attend que tu choisisses la cible de l'effet de l'Unit que tu viens de jouer (`choose_targets`), et l'écran ne sait pas encore y répondre (palier C). Tant que cette demande est ouverte, le serveur n'offre pas l'appel d'une Legend, d'où le menu réduit à son titre. Pour le menu d'une de tes Legends face cachée, quand l'appel n'est pas possible, que veux-tu voir ? »

Les réponses proposées : « Bouton grisé avec sa raison », « Pas de bouton (en place) », « Bouton grisé, sans raison ».

La réponse de Raulnet :

> « Bouton grisé avec sa raison »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.
