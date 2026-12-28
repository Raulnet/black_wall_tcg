# ADR 0937 — Les quatre lectures de la mémoire d'une campagne affichée sont validées

**Date** : 2026-12-28
**Statut** : acceptée ; précise l'[ADR 0934](0934-la-commande-qui-lance-une-campagne-affiche-la-memoire-qu-elle-a-prise-rien-n-en-est-stocke.md) (« rien au Core »)
**Décideur** : Raulnet (conversation du 2026-12-28) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/2.7-la-memoire-d-une-campagne-affichee.md`](../tasks/cyberpunk/E17-playbook/2.7-la-memoire-d-une-campagne-affichee.md)

## Contexte

La fiche E17/2.7 a été livrée avec quatre lectures que son agent a dû faire seul, chacune posée à Raulnet avec une recommandation.

## Décision

Les quatre lectures sont gardées :

1. Le chiffre du moteur est celui de tout le service, et non ce que la campagne y ajoute.
2. La forme commune du core natif monte aussi, en `1.5`, avec le contenu Cyberpunk en `2.1`.
3. Deux objets de `src/Core/Simulation`, `NativeGameAnswer` et `PlayedCampaign`, portent la valeur.
4. Le service rend au système sa mémoire libre avant chaque campagne.

## Conséquences

- **« Rien au Core » de l'ADR 0934 se lit « rien n'y est stocké ni lu »** (lecture 3) : le Core transporte la valeur, parce que la commande n'atteint le moteur que par lui.
- **La clef `peakMemory` est à tout moteur que le core natif sert** (lecture 2), pas à Cyberpunk seul.
- **Le chiffre se compare à `docker stats`** (lecture 1) ; ce que la campagne ajoute s'en déduit par la mémoire du service au repos.

## Corps

Raulnet, 2026-12-28, aux quatre lectures présentées ensemble :

> « oui commit, oui aux quatre lectures, lance la 1.4 demain une fois la simulation terminer »

## Origine

Rédigé le 2026-12-28 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche.
