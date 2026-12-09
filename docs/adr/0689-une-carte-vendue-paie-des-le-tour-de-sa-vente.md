# ADR 0689 — Une carte vendue paie dès le tour de sa vente

**Date** : 2026-12-09
**Statut** : acceptée
**Décideur** : Raulnet (question 2 sur 6 du palier B, 2026-12-09, réponse « *Oui, dès sa vente* ») — rédigé par Fable
**Task** : cadrage du palier B de `docs/tasks/cyberpunk/E8-moteur/README.md`

## Contexte

L'[ADR 0667](0667-une-carte-vendue-reste-face-visible-jusqu-a-la-fin-du-tour-de-son-joueur.md) laisse une carte vendue face visible jusqu'à la fin du tour de son joueur et posait la question : `5.8.1.1` fait de toute carte de l'Eddies area un Eddie, `5.8.1.2` dit que c'est chaque carte **face cachée** qui en vaut un.

## Décision

Une carte vendue, encore face visible, se dépense pour 1 €$ le tour même de sa vente. Sa face visible n'est qu'un aide-mémoire ; elle entre ready (`11.12.1.1`).

## Conséquences

- **Un Eddie se compte par carte ready de l'Eddies area**, quelle que soit sa face.
- **L'écart à `5.8.1.2` est nommé** ; la FAQ du dépôt n'en dit rien.

## Corps

Voir le README de l'étape E8, section « ⚖️ à trancher au cadrage de l'étape », palier B.

## Origine

Réponse de Raulnet du 2026-12-09, sans texte antérieur à recopier.
