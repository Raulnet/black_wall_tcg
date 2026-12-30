# ADR 0957 — Les dix lectures de la bibliothèque des plays dérivée sont validées

**Date** : 2026-12-30
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/3.1-la-bibliotheque-des-plays-derivee.md`](../tasks/cyberpunk/E17-playbook/3.1-la-bibliotheque-des-plays-derivee.md)

## Contexte

La fiche E17/3.1 a écrit la dérivation de la bibliothèque des plays depuis les campagnes stockées. Son agent a posé dix lectures. Fable a mergé la fiche pendant l'absence de Raulnet, sans qu'aucune soit tranchée. Raulnet les a gardées toutes à son retour.

## Décision

Les dix lectures sont gardées :

1. Un play porte ses liens, sous le nom `links`, dans la forme d'une ligne de synthèse.
2. La même carte, liée autrement, s'écrit dans une clef à part, `otherLinks`.
3. Une campagne n'entre que si `mcts` joue des deux côtés.
4. Une campagne sans `starts` est refusée ; une campagne sans `counters` est acceptée.
5. Un play écrit dans une synthèse seulement parce qu'on l'a nommé reste hors de la bibliothèque.
6. Un counter d'une seule carte est un seul play, avec toutes ses formes.
7. La provenance reste sans clef de source : `enteredBy` désigne une campagne.
8. Une campagne non finie est passée sous silence ; toute autre campagne qui ne peut pas entrer arrête la dérivation.
9. Le tour où une chaîne s'ouvre, `opens`, reste hors du play : c'est un poids.
10. Le playbook nomme un play et un début par leurs cartes et leurs liens.

## Conséquences

- **Un play découvert autrement que par une campagne demandera une nouvelle version du schéma** (lecture 7) : des trois sources de l'[ADR 0951](0951-un-play-se-decouvre-par-le-moteur-de-decouverte-par-un-play-relatif-en-jeu-ou-par-une-partie-d-un-humain.md), seule la campagne s'écrit aujourd'hui. À reprendre en E20.
- **Qu'un play se joue pendant le tour adverse ne le distingue pas d'un autre** (lecture 9) : le livre le garde comme un poids.
- **Les formes d'un counter d'une seule carte ne s'écartent pas l'une sans l'autre** (lecture 6).
- **Les campagnes jouées avant le relevé des débuts, et celles où `baseline` joue un côté, n'entrent pas** (lectures 3 et 4).

## Corps

Raulnet, 2026-12-30 :

> « oui aux dix lectures, présente la 3.2 »

## Origine

Rédigé le 2026-12-30 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable.
