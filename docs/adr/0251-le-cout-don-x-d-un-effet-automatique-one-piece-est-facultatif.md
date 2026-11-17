# ADR 0251 — Le coût `DON!! −X` d'un effet automatique de One Piece est facultatif

**Date** : 2026-11-17
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui cette effect et facultatif, Important il peut être jouer à son tour ou au tour adverse* ») — rédigé par Fable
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

Le coût `DON!! −X` d'un effet automatique est **facultatif** : quand la fenêtre s'ouvre et que le coût peut être
réglé, le joueur de la carte choisit de le régler ou non ; s'il ne le règle pas, l'effet n'est pas activé (`8.3.1.4`).

Un effet qui porte deux fenêtres — `[When Attacking]` et `[On Your Opponent's Attack]` — s'offre **à son tour comme au
tour adverse** ; `[Once Per Turn]` se compte par tour, quel qu'en soit le joueur actif.

Rendre une DON!! est un recyclage : elle retourne au deck DON!! et en ressort par la phase DON!! (`6.4.1`). Le deck
DON!! n'a pas d'ordre qui compte.

## Conséquences

- Le moteur pose une demande au joueur de l'effet à chaque ouverture réglable ; il ne prélève jamais ce coût d'office.
- Un coût qui ne peut pas être réglé ne pose aucune demande : l'effet n'est pas activé (`8.3.1.3`).
- Le symbole ① sans « You may » devant un effet automatique n'est **pas** couvert par cette décision : il reste une
  question ouverte.
