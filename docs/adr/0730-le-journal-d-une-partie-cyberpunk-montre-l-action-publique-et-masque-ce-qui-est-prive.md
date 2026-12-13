# ADR 0730 — Le journal d'une partie Cyberpunk montre l'action publique et masque ce qui est privé

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-13, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/README.md`

## Contexte

Raulnet a demandé que les questions ouvertes du chantier Cyberpunk lui soient posées une par une ; celle-ci en est une.

## Décision

Le journal servi à un siège dit l'action publique (« Player 1 a pioché 2 cartes ») et rien de ce qui est caché à ce siège.

## Conséquences

- `GET /journal` est à masquer par siège côté serveur : une fiche à cadrer.
- L'écran n'affiche le journal qu'une fois ce masque servi.

## Corps

La question posée par Fable :

> « Question 4 — le journal d'une partie Cyberpunk (GET /journal) n'est pas masqué : un joueur qui le lit y voit ce que l'adversaire a pioché ou tient caché, alors que l'état servi à son siège est masqué. La page n'affiche pas encore ce journal. Que fait-on ? »

La réponse de Raulnet :

> « Il faut afficher l'action public mais masquer ce qui est privé example: Player 1 a pioché 2 cartes. (rien de plus) »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
