# ADR 0251 — Un effet automatique de One Piece à coût `DON!! −X` est facultatif ; son coût ne l'est pas

**Date** : 2026-11-17
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui cette effect et facultatif, Important il peut être jouer à son tour ou au tour adverse* » ; puis, corrigeant
la première rédaction : « *le cout n'est pas facultatif, c'est l'axtion qui est facultatifs et si tu veux faire cette Action tu dois
payer ce Cout de DOn -1* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/3.4-les-couts-d-effet.md` (le doute y est nommé), à écrire dans une tranche à venir

## Contexte

Quatre cartes des listes en place impriment un coût `DON!! −X` devant un effet automatique, sans « You may » :
le Leader `OP17-058` (« [When Attacking]/[On Your Opponent's Attack] [Once Per Turn] DON!! −1: Give up to 1 of your
opponent's Characters −2000 power during this turn. »), `EB04-030`, `OP17-061` et `OP17-065` sur un `[On Play]`.

Le règlement ne tranche pas d'une seule voix : `8.3.1.4` ne rend facultatif qu'un coût écrit avec « peut », `8.1.3.1`
dit qu'un effet automatique « s'active toujours », et le texte de rappel imprimé sur les cartes dit « *You may* return
the specified number of DON!! cards… » alors que `2.8.4.1` dit qu'une note explicative n'influence pas la manière de
jouer. Le moteur en Draft sautait donc ces effets, avec la question pour manque — le premier manque des parties
mesurées.

## Décision

C'est l'**action** qui est facultative, pas le coût : quand la fenêtre s'ouvre, le joueur de la carte choisit de faire
l'action ou non ; **s'il la fait, il doit régler le coût `DON!! −X` en entier**. Il n'existe pas d'effet obtenu sans son
coût, ni de coût réglé en partie.

Un effet qui porte deux fenêtres — `[When Attacking]` et `[On Your Opponent's Attack]` — s'offre **à son tour comme au
tour adverse** ; `[Once Per Turn]` se compte par tour, quel qu'en soit le joueur actif.

Rendre une DON!! est un recyclage : elle retourne au deck DON!! et en ressort par la phase DON!! (`6.4.1`). Le deck
DON!! n'a pas d'ordre qui compte.

## Conséquences

- Le moteur demande au joueur de l'effet, à chaque ouverture, s'il fait l'action ; il ne l'active jamais d'office, et
  une action choisie règle toujours son coût.
- Un coût qui ne peut pas être réglé en entier ne pose aucune demande : l'action ne peut pas être faite (`8.3.1.3`).
- Le symbole ① sans « You may » devant un effet automatique n'est **pas** couvert par cette décision : il reste une
  question ouverte.
