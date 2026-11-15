# ADR 0197 — Le constructeur de deck d'un jeu est un contrat optionnel

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Raulnet (palier B de E2 One Piece, [ADR 0196](0196-le-palier-b-de-e2-one-piece-est-ouvert-un-constructeur-de-deck-propre-au-jeu.md)) — rédigé par l'agent de la task
**Task** : [`docs/tasks/one-piece/E2-construction-de-deck/1.4-deckbuilderinterface-le-constructeur-de-deck-d-un-jeu.md`](../tasks/one-piece/E2-construction-de-deck/1.4-deckbuilderinterface-le-constructeur-de-deck-d-un-jeu.md)

## Contexte

`DeckController` ne connaissait qu'un constructeur : `create()` créait toujours un deck Riftbound, `build()` rendait
`deck/build.html.twig` et répondait 404 pour tout autre jeu, et la liste masquait « New deck » hors de Riftbound
(E2/5.1). L'ADR 0196 donne à One Piece son propre écran, derrière un contrat optionnel du Core, sans modifier celui de
Riftbound.

## Décision

`DeckBuilderInterface` (`src/Core/Contract/`) prend la forme des contrats optionnels de `.agent/plugin.md` :
`supports(Game)`, `template()` et `context(Deck)`, taggé `app.deck_builder`. `DeckBuilderService` rend le fournisseur
d'un jeu, ou `null` ; le premier fournisseur qui le supporte répond.

- **Riftbound n'implémente pas le contrat** et reste le chemin par défaut de `build()`, code inchangé — la forme de
  `CardCatalogInterface` sur `/cards`.
- `build()` rend le gabarit du fournisseur avec `deck`, `game` et le contexte du fournisseur ; sans fournisseur, le
  chemin par défaut ; hors des deux, 404 comme avant.
- `create()` crée le brouillon dans le jeu courant quand ce jeu a son propre constructeur ; sans jeu courant ou sous
  Riftbound, dans Riftbound comme avant ; sous un jeu sans constructeur, 404.
- « New deck » s'affiche quand le jeu courant a un constructeur (ou sans jeu courant), et le lien « Build » d'une ligne
  quand le jeu du deck en a un.
- Un deck importé s'ouvre sur son écran, marqué en lecture seule, comme sous le chemin par défaut : c'est l'écriture
  qui est refusée, pas l'écran.

## Conséquences

- One Piece fournit `OnePieceDeckBuilder` et un gabarit provisoire, `deck/one_piece/build.html.twig` ; l'écran réel
  est la fiche 5.2, son API la 4.2.
- Un `POST /decks/new` sous un jeu sans constructeur, qui créait un deck Riftbound, répond désormais 404 ; un deck
  possédé d'un tel jeu n'a plus de lien « Build » vers un 404.

## Origine

Fiche E2/1.4, cadrée le 2026-11-15.
