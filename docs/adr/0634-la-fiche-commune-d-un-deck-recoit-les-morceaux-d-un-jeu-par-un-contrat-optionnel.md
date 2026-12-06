# ADR 0634 — La fiche commune d'un deck reçoit les morceaux d'un jeu par un contrat optionnel

**Date** : 2026-12-07
**Statut** : acceptée
**Décideur** : Fable, sur les ADR 0632 et 0633 de Raulnet — rédigé par l'agent de la task
**Task** : [`docs/tasks/cyberpunk/E6-design-de-l-analyse/1.1-le-contrat-de-fiche-de-deck-au-core.md`](../tasks/cyberpunk/E6-design-de-l-analyse/1.1-le-contrat-de-fiche-de-deck-au-core.md)

## Contexte

L'ADR 0632 garde la fiche `/decks/{id}` commune et laisse un jeu y fournir des morceaux ; l'ADR 0633 les fait rendre
au serveur. Le relevé de la cyberpunk E6/0.1 (chemin A) en mesurait le coût au Core : un contrat optionnel, son
service, `DeckController::show()` et `deck/show.html.twig`.

## Décision

`DeckSheetInterface` (`src/Core/Contract/`) prend la forme de `DeckBuilderInterface` (ADR 0197) : `supports(Game)`,
`templates()` — un gabarit Twig du plugin par emplacement — et `context(Deck)`, commun aux morceaux, taggé
`app.deck_sheet`. `DeckSheetService` rend le fournisseur d'un jeu ou `null`, le premier qui le supporte répond, et
`pieces(Deck)` rend `null` (le jeu ne dépose rien) ou les gabarits et le contexte (même vides).

- **Cinq emplacements, fermés** (`DeckSheetSlot`) : `above_list` (au-dessus de la liste, avant la bascule de vue),
  `below_list` (sous la liste), `aside` (la colonne, sous la checklist de légalité, à la place du cadre d'analyse
  commun), `stylesheets` et `javascripts` (à la fin des blocs de même nom). Un fournisseur qui en nomme un autre est
  une erreur de programmation : `pieces()` lève.
- **Le Core transporte, il ne lit pas** : chaque morceau est inclus isolé, avec `deck`, `game` et le contexte du
  fournisseur, `deck` et `game` n'étant pas remplacés par une clef de même nom.
- **Sans fournisseur, la fiche rend exactement ce qu'elle rendait**, à l'octet ; un emplacement non rempli aussi.
- L'en-tête, la bascule de vue, la liste des cartes, la checklist de légalité et l'aperçu de carte restent ceux de la
  fiche commune ; la colonne de Riftbound (`DeckAnalysisSummary`, `_analysis.html.twig`) reste le chemin par défaut.

## Conséquences

- Aucun plugin n'implémente le contrat à sa livraison : Cyberpunk le remplira (cyberpunk E6), One Piece attend son
  design (ADR 0631).
- Replier la checklist de légalité, comme le design de Cyberpunk le montre, n'est pas un emplacement : la checklist
  reste commune.
- Le contexte est calculé une fois par page et partagé par les morceaux ; un morceau ne voit ni `sections`, ni
  `legality`, ni `view`.

## Corps

*(conséquence technique de décisions prises : la section « Décision » est le corps.)*

## Origine

Fiche cyberpunk E6/1.1, cadrée le 2026-12-06.
