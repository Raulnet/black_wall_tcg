# ADR 0664 — Le moteur Cyberpunk joue une manche à deux joueurs, sans side deck

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ `CP-5` de la feuille de route, réponse « *Une manche, sans side deck* » à la question de cadrage de E8) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/README.md`

## Contexte

Un deck de Cyberpunk TCG a trois sections dans ce dépôt (`legends`, `main`, `sideboard`), et le règlement nomme un
side deck parmi les pièces d'un joueur (`1.7.1`).

## Décision

Le moteur joue une partie à deux joueurs en une seule manche, au format `standard`. Il lit les sections `legends` et
`main` d'un deck et ignore `sideboard`.

## Conséquences

- **L'état ne porte ni score de match ni side deck** : les ajouter plus tard est une montée de version du contrat
  d'état, par ADR.
- **C'est le périmètre des moteurs de Riftbound et de One Piece**, redit ici pour ce plugin.

## Corps

Voir `docs/tasks/cyberpunk/ROADMAP.md`, ⚖️ `CP-5`.

## Origine

Réponse de Raulnet à la question de cadrage du 2026-12-08, sans texte antérieur à recopier.
