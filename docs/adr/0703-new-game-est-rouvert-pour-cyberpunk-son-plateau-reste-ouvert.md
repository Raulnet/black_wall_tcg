# ADR 0703 — New game est rouvert pour Cyberpunk, son plateau reste ouvert

**Date** : 2026-12-12
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-12, réponse « *Le plateau Cyberpunk reste ouvert, écris l'ADR qui remplace le 0686* ») — rédigé par Fable
**Task** : aucune — remplace l'ADR 0686

## Contexte

Le chantier `cyberpunk-bo` a monté un plateau Cyberpunk (`templates/session/cyberpunk_tcg/`) et supprimé `CyberpunkSessionScreenless` sans ADR, ce qui a défait l'ADR 0686 et laissé quatre tests rouges qui attendaient encore « New game » masqué.

## Décision

Le plateau Cyberpunk reste ouvert : « New game » est offert pour Cyberpunk et `GET /games/{id}/sessions/new` y répond, comme pour Riftbound et One Piece.

## Conséquences

- **L'ADR 0686 est remplacé.**
- **`GameSessionScreenlessInterface` reste au Core**, contrat optionnel qu'aucun jeu n'implémente aujourd'hui.
- **Les tests qui attendaient le masquage disent le nouvel état** : le bouton offert et l'écran de création servi pour les trois jeux.
- **L'état du plateau lui-même n'est pas jugé ici** : il n'a été ni audité ni cadré en étape E9.

## Corps

Raulnet, 2026-12-12, à la question « garder le plateau ouvert, ou revenir au 0686 » :

> « Le plateau Cyberpunk reste ouvert, écris l'ADR qui remplace le 0686 »

## Origine

Conversation du 2026-12-12, sans texte antérieur à recopier.
