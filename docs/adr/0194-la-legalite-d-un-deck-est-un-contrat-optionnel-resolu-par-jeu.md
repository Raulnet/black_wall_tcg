# ADR 0194 — La légalité d'un deck est un contrat optionnel, résolu par jeu

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Raulnet (cadrage d'E2 de One Piece, [ADR 0193](0193-e2-one-piece-s-ouvre-sur-le-palier-a-importer-un-deck-et-le-dire-legal.md)) — rédigé par l'agent de la task
**Task** : [`docs/tasks/one-piece/E2-construction-de-deck/1.1-la-legalite-d-un-deck-se-resout-par-jeu.md`](../tasks/one-piece/E2-construction-de-deck/1.1-la-legalite-d-un-deck-se-resout-par-jeu.md)

## Contexte

`DeckLegalityInterface` n'avait qu'une implémentation, `RiftboundDeckLegality`, autowirée seule :
`DeckController::show()` et `RiftboundDeckSerializer` la recevaient par l'interface. Une seconde
implémentation (One Piece, E2/3.1) aurait cassé le conteneur, et la page d'un deck de n'importe quel jeu
affichait la checklist de Riftbound.

## Décision

`DeckLegalityInterface` prend la forme des contrats optionnels de `.agent/plugin.md` : une méthode
`supports(Game): bool` et un `AutoconfigureTag('app.deck_legality')`. Le service Core
`DeckLegalityService` rend le fournisseur du jeu d'un deck, ou `null` quand aucun ne le supporte — le
premier fournisseur qui le supporte répond.

- `null` dit « ce jeu ne sait pas juger un deck » ; une checklist vide serait une réponse du jeu, et se
  lirait « ce deck est légal ».
- `DeckController::show()` passe par le service ; un jeu sans fournisseur rend la page sans checklist,
  avec un état vide qui le dit.
- `RiftboundDeckLegality` gagne `supports()` et rien d'autre.
- `RiftboundDeckSerializer` (le constructeur, propre à Riftbound) reçoit `RiftboundDeckLegality` par sa
  classe : il n'a la légalité d'aucun autre jeu à demander.

## Conséquences

- Un plugin ajoute sa légalité en implémentant l'interface, sans toucher au Core ni au contrôleur.
- Le Core ne nomme aucun jeu ; le slug comparé est celui que chaque plugin déclare.
- Deux fournisseurs pour un même jeu ne lèvent rien : le premier répond, comme pour les autres contrats
  optionnels.

## Origine

Le livrable de la task 1.1 d'E2 de One Piece, cadrée le 2026-11-15 sans ⚖️.
