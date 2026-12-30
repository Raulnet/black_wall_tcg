# ADR 0965 — Les quatre lectures de l'index des plays dérivé sont validées

**Date** : 2026-12-30
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.4-l-index-des-plays-derive.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.4-l-index-des-plays-derive.md)

## Contexte

La fiche E18/2.4 dérive l'index des plays de la bibliothèque, selon le contrat de la 1.5 ([ADR 0964](0964-les-sept-lectures-du-contrat-de-l-index-des-plays-sont-validees-ce-qu-une-chaine-rapporte-se-releve-a-part.md)) : 85 cartes, 667 pools, 996 plays, 395 693 octets sur le premier livre. Elle livre aussi la lecture d'un ensemble de cartes vers ses pools complets et approchés. Son agent a posé quatre lectures. Raulnet les a gardées toutes.

## Décision

Les quatre lectures sont gardées :

1. La commande peut écrire l'index seul, sans campagne, par `--index`.
2. Les pools approchés restent dans l'ordre de l'index, sans mettre d'abord ceux à qui il manque le moins de cartes.
3. Une carte qui n'est dans aucun play reste sans réponse, sans être signalée.
4. La taille du fichier est dans la page du livre, réécrite à chaque dérivation.

## Conséquences

- **Le livre s'écrit de deux façons** (lecture 1) : entier depuis les campagnes en base, ou l'index seul depuis la bibliothèque écrite.
- **La 4.1 range ce qu'elle montre** (lecture 2) et **vérifie les noms de cartes qu'on lui donne** (lecture 3) : une faute de frappe se lit comme une carte sans play.
- **`make cyberpunk-playbook-tables` exige l'index** : absent, ou tiré d'une autre bibliothèque, la commande s'arrête.
- **Après la série rejouée (4.3)**, l'exemple de la 1.5 et les comptes du document sont à refaire ; un test le dira.
- **Vérifié après le merge par Fable** : `make cyberpunk-playbook-derive-check` contre les campagnes n° 21 à 30 et `make cyberpunk-playbook-tables-check`, vertes. **Non vérifié** : les suites hors du plugin.

## Corps

Raulnet, 2026-12-30 :

> « oui aux quatre lectures, merge la 2.4, écris l'ADR et commit »

## Origine

Rédigé le 2026-12-30 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable ; les comptes sont ceux du rapport de l'agent, que Fable n'a pas recomptés.
