# ADR 0257 — Un effet One Piece qui « peut être activé quand … » est une action facultative

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *oui le joueur choisit* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.10-l-effet-qui-peut-etre-active-et-les-permanents-hors-du-terrain.md`

## Contexte

`OP16-048` imprime « [Once Per Turn] This effect can be activated when your opponent attacks. Up to 1 of your [Prisoner
of Impel Down] cards gains [Blocker] during this turn. ». Le règlement range une clause « quand … » parmi les effets
automatiques (`8.1.3.1.1`), qui s'activent toujours ; le texte dit « can be activated ». Avec `[Once Per Turn]`, les
deux lectures changent la partie : automatique, l'effet part à la première attaque adverse ; facultatif, le joueur
choisit à quelle attaque l'utiliser. Le moteur en Draft sautait l'effet avec la question pour manque.

## Décision

Le joueur **choisit**. Quand l'événement se produit, il lui est demandé s'il active l'effet ; un refus ne consomme pas
`[Once Per Turn]`, et la demande revient à l'événement suivant du même tour.

## Conséquences

- La règle vaut pour toute fenêtre déclarée par « This effect can be activated when … », pas pour une carte.
- C'est la conduite déjà écrite pour l'action facultative à coût `DON!! −X`
  ([ADR 0251](0251-l-effet-automatique-one-piece-a-cout-don-x-est-facultatif-son-cout-ne-l-est-pas.md)).
