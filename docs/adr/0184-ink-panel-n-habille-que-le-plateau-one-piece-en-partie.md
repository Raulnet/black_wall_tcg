# ADR 0184 — Ink Panel n'habille que le plateau One Piece, en partie

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Raulnet (« *évidemment c'est un design uniquement pour OnePiece, il ne doit pas interférer avec le design de la plateforme* », puis « *Et le design n'est utilisé que pour le board en partie* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/ROADMAP.md` (section « Le design »)

## Contexte

La couche de design *Ink Panel* (`.local/design/onepiece/`, spec `getdesign-onepiece.md`) se donnait pour périmètre
« cartes + plateau » : sa §6.4 habillait aussi la grille `/cards?game=one_piece`, la fiche de carte et la modale
d'aperçu, et sa migration (§13) commençait par ces écrans. Fable avait rangé ces pas dans E1 (fiches 1.5, 5.1,
5.1.1, 5.1.2), le 2026-11-15.

## Décision

Ink Panel est le design **du plateau de One Piece pendant une partie**, et de rien d'autre. Le navigateur de cartes,
la fiche de carte, la modale d'aperçu, les decks, les règles et le reste de la plateforme restent en Neon Rift pour
One Piece comme pour tout jeu.

## Conséquences

- Les fiches E1/1.5, 5.1.1 et 5.1.2 sont **abandonnées** ; la 5.1 livre `/cards` pour One Piece dans le design de la
  plateforme, mots-clefs liés à leur règle compris.
- La couche n'entre dans le dépôt qu'**avec le plateau** (E6, non ouverte) : rien n'est copié avant.
- Une carte dessinée **sur le plateau** (porte-carte, états, marques — §8 de la spec) fait partie du plateau ; la
  même carte dans `/cards` ou dans un deck est une carte de la plateforme.
- La §6.4 et les pas 1 à 4 de la §13 de la spec ne sont plus le plan ; la spec n'est pas réécrite ici (source hors
  dépôt), l'écart est dit dans la roadmap.
- Les trois règles de non-interférence restent : feuille chargée par le seul gabarit de partie du plugin, aucune
  classe `.op-*` hors d'un `.op-ink`, aucune feuille de la plateforme modifiée pour elle.

## Corps

Voir `docs/tasks/one-piece/ROADMAP.md#design`.

## Origine

Conversation du 2026-11-15.
