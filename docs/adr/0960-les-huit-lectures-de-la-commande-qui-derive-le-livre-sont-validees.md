# ADR 0960 — Les huit lectures de la commande qui dérive le livre sont validées

**Date** : 2026-12-30
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/4.1-la-commande-qui-derive-le-livre.md`](../tasks/cyberpunk/E17-playbook/4.1-la-commande-qui-derive-le-livre.md)

## Contexte

La fiche E17/4.1 a écrit la commande qui dérive le livre des campagnes d'un scénario et celle qui montre un playbook en tables. Son agent a posé huit lectures. Fable a mergé la fiche pendant l'absence de Raulnet, sans qu'aucune soit tranchée. Raulnet les a gardées toutes à son retour.

## Décision

Les huit lectures sont gardées :

1. Sans `--scenario=`, le scénario est celui de la série, `playbook-10-lists`.
2. `--check` sort non nul tant qu'aucun livre n'est au dépôt.
3. Un playbook que plus aucune campagne n'étudie est supprimé.
4. `--deck=` laisse les autres playbooks tels quels, en les nommant.
5. Une liste qui n'est qu'adversaire dans le scénario reste sans playbook.
6. La table se lit à la demande, sans pages suivies par git.
7. La table suit l'arbre, sans classer les plays ni les counters.
8. Une campagne de trop se supprime en base, à la main, pour l'instant.

## Conséquences

- **`make cyberpunk-playbook-derive-check` est rouge jusqu'à la fiche 5.1** (lecture 2), par construction.
- **Le nom du scénario par défaut suit le nombre de listes** (lecture 1) : une onzième liste demande sa série avant de dériver.
- **La table ne classe pas les counters** (lecture 7), alors que leur classement est tranché depuis ([ADR 0958](0958-les-quatorze-lectures-du-playbook-d-un-deck-derive-sont-validees-un-counter-ne-se-limite-pas-a-un-vol-de-gig.md)) ; le faire serait une autre fiche.
- **Retirer une campagne d'un scénario est un geste en SQL, sans confirmation** (lecture 8).

## Corps

Raulnet, 2026-12-30 :

> « oui aux huit lectures, présente la 4.2 »

## Origine

Rédigé le 2026-12-30 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable.
