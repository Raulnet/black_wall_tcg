# ADR 0915 — Une combo appartient à ses cartes : tout deck qui les a y a accès, et son identité est ses cartes liées

**Date** : 2026-12-26
**Statut** : acceptée ; amende le point 1 de l'[ADR 0914](0914-une-suite-de-combo-ecrit-le-tour-entier-et-les-suites-du-graphe-ont-la-meme-limite-que-les-autres.md)
**Décideur** : Raulnet (un message et une réponse du 2026-12-26, après la livraison de la fiche E15/1.2) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E15-siege-mcts/1.2-le-contrat-des-combos.md`](../tasks/cyberpunk/E15-siege-mcts/1.2-le-contrat-des-combos.md)

## Contexte

Le contrat de la fiche 1.2 donnait pour identité à une combo la suite de ses tours entiers (ADR 0914, point 1) et la comptait dans la campagne d'un deck. Avec le tour entier, une combo s'écrit avec tout ce qui a été joué à côté : deux listes différentes ne la partagent presque jamais.

## Décision

Une combo est une suite de cartes, et n'importe quel deck qui a ces cartes a accès à la combo. Son identité est ses cartes liées, tour après tour, et non tout ce qui a été joué pendant ces tours.

## Conséquences

1. **L'identité d'une combo est son noyau** : les cartes reliées par le graphe d'interaction, tour après tour. Les autres cartes jouées ces tours-là n'en font pas partie.
2. **Les tours entiers restent comptés**, comme les façons dont une combo a été jouée ; ils ne sont plus son identité. Le point 1 de l'ADR 0914 est amendé en ce sens.
3. **Une combo ne porte pas de deck dans sa clef** : la même, jouée par deux decks, a la même clef, et ses lignes s'additionnent ou se comparent d'une campagne à l'autre.
4. **« Avoir accès » se lit des listes** *(lecture de Fable)* : un deck a accès à une combo quand sa liste contient toutes ses cartes, en assez d'exemplaires. Rien n'est stocké pour le dire.
5. **Les deux sièges sont comptés** *(lecture de Fable, annoncée à Raulnet)* : une combo étant à ses cartes, celles que l'adversaire joue comptent autant que celles du deck étudié.
6. **Le contrat des combos est repris avant la fiche 3.3.**

## Corps

Raulnet, le 2026-12-26, après la livraison de la fiche 1.2 :

> « Une logique importante. Un combo est une suite de cartes CAD que n'importe quelle deck qui a ces cartes à accé au combo »

Puis, à la question « Si une combo appartient à ses cartes et que tout deck qui les a y a accès, qu'est-ce qui fait l'identité d'une combo : tout ce qui a été joué pendant ces tours, ou seulement les cartes qui se servent entre elles ? », l'option choisie :

> « Les cartes liées seulement » — La combo est le noyau : les cartes reliées par le graphe d'interaction, tour après tour (« 6th Street → Royce »). Les autres cartes jouées ces tours-là n'en font pas partie. Tout deck qui a ces cartes y a accès, elle se retrouve d'un deck à l'autre et a beaucoup plus de parties derrière elle. Les tours entiers restent comptés comme ses façons d'être jouée. Le contrat des combos est à reprendre avant la fiche 3.3.

## Origine

Rédigé le 2026-12-26 depuis la conversation, sans texte antérieur à recopier.
