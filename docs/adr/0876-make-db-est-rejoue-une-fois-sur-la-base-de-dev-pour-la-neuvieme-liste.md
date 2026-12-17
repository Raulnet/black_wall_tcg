# ADR 0876 — `make db` est rejoué une fois sur la base de dev pour la neuvième liste

**Date** : 2026-12-17
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-17) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.39-les-remplacements.md`

## Contexte

La neuvième liste Cyberpunk (`ola_rrg_jackie`, E9/5.39) n'est pas dans la base de dev tant que `make db` n'est pas
rejoué. `make db` reconstruit toute la base de dev et télécharge les images One Piece manquantes depuis le site
officiel.

## Décision

Fable lance `make db` une fois sur la pile principale, quand aucun test n'y tourne.

## Conséquences

- La base de dev est reconstruite, les parties de dev en cours sont perdues, les images One Piece manquantes sont
  téléchargées.
- L'accord vaut pour ce passage : un prochain `make db` se redemande.

## Corps

Raulnet a demandé le 2026-12-17 les questions ouvertes d'avance, pour que le travail continue sans interruption
(« dans moi les OQ pour que tu puisse continuer sans interuption »). Question posée :

> « Base de développement : la neuvième liste Cyberpunk (ola_rrg_jackie, fiche 5.39) n'est pas dans votre base de dev
> tant que make db n'est pas rejoué. make db télécharge aussi les images One Piece manquantes depuis le site officiel
> (une requête par carte, espacées) et reconstruit toute la base de dev. Est-ce que je le lance ? »

Réponses proposées, sans recommandation : oui, lance make db ; non, je le ferai moi-même ; les decks seuls, sans réseau.

Réponse de Raulnet, mot pour mot :

> Oui, lance make db

## Origine

Message de Raulnet du 2026-12-17, après « Ok tu peux enchainner les Task pour la migration du Core moteur et du
Moteur Cyberpunk en rust ».
