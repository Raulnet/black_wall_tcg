# ADR 0949 — Les neuf lectures du relevé du contre sont validées

**Date** : 2026-12-29
**Statut** : acceptée ; précise l'[ADR 0945](0945-un-counter-stoppe-ou-reduit-un-kpi-de-l-adversaire-il-defend-attaque-ou-controle-et-un-play-relatif-reste-hors-du-livre.md)
**Décideur** : Raulnet (conversation du 2026-12-29) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/2.2-le-releve-du-contre.md`](../tasks/cyberpunk/E17-playbook/2.2-le-releve-du-contre.md)

## Contexte

La fiche E17/2.2 a écrit le relevé du contre : pour chaque début et chaque issue, les cartes que l'adversaire a jouées, appelées ou activées pendant ce temps, et parmi elles celles qui ont fait un counter. Son agent a posé neuf lectures. Raulnet les a gardées toutes.

## Décision

Les neuf lectures sont gardées :

1. Le contre se demande à part, sous le nom `rival_plays`, au lieu de venir avec `starts`.
2. Il est refusé sans `counters`, et pas seulement sans `starts`.
3. Une carte posée avant l'intervalle, qui fait un counter pendant, reste hors du contre.
4. Un {Blocker} prêté par un Gear est au Gear, et non à l'Unit qui bloque.
5. Un blocage fait plus de quatre tours après la carte est listé sans marque.
6. Une marque ne dit que sa forme, ce qu'elle a réduit et ses parties, sans victoires ni moment.
7. Le contre manque à `then` et à `rivalTurn` : il n'est que sur les issues.
8. L'exemple de la fiche 1.1 reste jusqu'à la fiche 3.2.
9. Le contre n'a ni table, ni écran, ni limite pour l'instant.

## Conséquences

- **Les campagnes de la fiche 4.3 devront demander `rival_plays`** (lecture 1), avec `starts` et `counters` (lecture 2). La synthèse est alors en version `3.3`.
- **La défense déjà au field n'est pas dans le contre d'une chaîne** (lecture 3) : un blocker ou un Gear en place avant le début n'y apparaît que s'il est activé pendant. Son counter est compté chez l'autre siège, sans dire quelle issue il a touchée. La fiche 3.2 en hérite.
- **Le contre d'un DRIFT précis ne se lit pas seul** (lecture 7) : il se lit sur toute la ligne de `followed`.
- **Le contre ne se lit que dans la synthèse** (lecture 9) : la fiche 3.2 l'y lira.
- **Non vérifié à la livraison** : le formulaire dans un navigateur, l'e2e, une campagne `mcts`, un grand volume.

## Corps

Raulnet, 2026-12-29 :

> « oui aux neuf lectures, merge la 2.2 »

## Origine

Rédigé le 2026-12-29 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable.
