# ADR 0916 — L'écart entre deux cartes ne change pas une combo

**Date** : 2026-12-26
**Statut** : acceptée
**Décideur** : Raulnet (une réponse du 2026-12-26, à la reprise de la fiche E15/1.2) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E15-siege-mcts/1.2-le-contrat-des-combos.md`](../tasks/cyberpunk/E15-siege-mcts/1.2-le-contrat-des-combos.md)

## Contexte

Le contrat repris sur l'ADR 0915 écrit une combo comme une carte par tour, sur des tours qui se suivent. Mesuré sur 2 000 parties par deck : 38 à 48 % des paires de cartes liées jouées dans une fenêtre de quatre tours ne le sont qu'avec un ou deux tours d'écart, et 2 à 27 % de ces paires, selon le deck, n'entraient alors dans aucune combo.

## Décision

Deux cartes liées jouées à un, deux ou trois tours d'écart font la même combo que si elles se suivaient, tant que tout tient dans quatre tours.

## Conséquences

- **La clef d'une combo reste ses cartes, dans l'ordre où elles sont jouées**, sans les tours qui les séparent.
- **Chaque ligne publie l'écart moyen entre ses cartes** *(proposé par Fable dans la question, accepté avec elle)*.
- **La fenêtre de quatre tours tient** (ADR 0897) : de la première carte à la dernière.
- Le contrat de la fiche 1.2 est corrigé avant la fiche 3.3.

## Corps

Le 2026-12-26, à la question « 6th Street joué au tour 2 et Royce au tour 4, avec un tour entre les deux, est-ce la même combo que s'ils se suivaient ? Aujourd'hui le contrat dit non : une combo prend une carte par tour, sur des tours qui se suivent. Mesuré : 38 à 48 % des paires de cartes liées jouées dans une fenêtre de quatre tours ne le sont qu'avec un ou deux tours d'écart. », l'option choisie par Raulnet :

> « Oui, l'écart ne change pas la combo » — « 6th Street → Royce » est la même combo à un, deux ou trois tours d'écart, tant que tout tient dans quatre tours. Cohérent avec ta règle : la combo est ses cartes. Les combos de deux et trois cartes ont à peu près deux fois plus de parties derrière elles ; chaque ligne publie alors aussi l'écart moyen entre ses cartes.

## Origine

Rédigé le 2026-12-26 depuis la conversation, sans texte antérieur à recopier.
