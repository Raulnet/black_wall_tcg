# ADR 0708 — Le plateau Cyberpunk est repris de zéro, en Night City, dans le dossier du jeu

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-13, sur l'audit du plateau rendu par Fable) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/README.md` (cadrage de l'étape)

## Contexte

Un plateau Cyberpunk est sur `main` depuis le 2026-12-12, écrit hors de l'étape E9 par Mistral Vibe (`templates/session/cyberpunk_tcg/`, `public/design/cyberpunk/board*.js`). L'audit de lecture du 2026-12-13 relève qu'il ne peut pas jouer une partie : il poste `{action}` là où `/action` attend `{seq, actionId}`, n'avance pas un pas imposé, lit l'état brut au lieu de la vue du siège, et calcule lui-même ce que le serveur sert. L'ADR 0703 l'avait laissé ouvert sans le juger. Trois questions bloquaient le cadrage de E9 : son sort, le thème, l'emplacement de ses fichiers.

## Décision

Le plateau de Mistral est supprimé et le plateau est repris de zéro, au thème Night City, dans un dossier du jeu ; son contrôleur peut être repris de zéro si besoin.

## Conséquences

- **Rien du plateau de Mistral n'est gardé comme base** : son gabarit, son JS, son test unitaire et ses copies des partiels One Piece sortent du dépôt.
- **Le thème 2077 n'entre pas dans le dépôt** ; il reste dans le design déposé (`.local/design/cyberpunk/`).
- **Les fichiers du plateau vivent sous un dossier du jeu**, à la forme de One Piece : la couche du design recopiée sans retouche sous `public/cyberpunk/`, les modules sous `public/js/session-cyberpunk/`. `public/design/cyberpunk/` est retiré.
- **« New game » reste offert pour Cyberpunk** (ADR 0703) : l'écran y mène pendant sa réécriture.
- **Le plateau se réécrit geste par geste sur les parties de fixture**, le JS rendant et envoyant sans rien décider, comme le plateau Riftbound l'a été (ADR 0014).

## Corps

Raulnet, 2026-12-13 :

> « Supprime le plateau de Mistral, thème Night City, dossier du jeu, tu peu reprendre le plateau et si besoin le controller de zéro »

## Origine

Conversation du 2026-12-13 ; l'audit est résumé dans le README de l'étape E9.
