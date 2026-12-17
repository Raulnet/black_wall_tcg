# ADR 0875 — Un agent peut lancer `make js-install` dans son worktree

**Date** : 2026-12-17
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-17) — rédigé par Fable
**Task** : —

## Contexte

Aucune requête vers un tiers ne part sans l'accord de Raulnet. Un worktree d'agent neuf n'a pas les paquets
JavaScript des tests d'écran ; `make js-install` les télécharge depuis le registre npm (`npm ci`, versions du lock
suivi). L'agent de la fiche E9/5.43 a refusé de le lancer faute d'accord et n'a pas joué la suite d'écran.

## Décision

Un agent qui doit jouer des tests JavaScript ou d'écran peut lancer `make js-install` dans la pile de son worktree.

## Conséquences

- Seules les versions du lock suivi sont téléchargées ; un agent ne modifie pas le lock sans que sa fiche le demande.
- `make db` et `cyberpunk:cards:fetch --refresh` restent interdits aux agents.

## Corps

Raulnet a demandé le 2026-12-17 les questions ouvertes d'avance, pour que le travail continue sans interruption
(« dans moi les OQ pour que tu puisse continuer sans interuption »). Question posée :

> « Réseau, paquets npm : un worktree d'agent neuf n'a pas les paquets JavaScript des tests d'écran. make js-install
> les télécharge depuis le registre npm (npm ci, versions du lock suivi). L'agent de la 5.43 a refusé de le faire
> faute d'accord, et n'a donc pas pu jouer la suite d'écran. Les agents peuvent-ils lancer make js-install dans leur
> worktree ? »

Réponses proposées, sans recommandation : oui, dans tout worktree ; non, Fable joue sur main.

Réponse de Raulnet, mot pour mot :

> Oui, dans tout worktree

## Origine

Message de Raulnet du 2026-12-17, après « Ok tu peux enchainner les Task pour la migration du Core moteur et du
Moteur Cyberpunk en rust ».
