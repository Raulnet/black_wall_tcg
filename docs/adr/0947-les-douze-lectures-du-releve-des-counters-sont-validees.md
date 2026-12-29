# ADR 0947 — Les douze lectures du relevé des counters sont validées

**Date** : 2026-12-29
**Statut** : acceptée ; précise l'[ADR 0946](0946-les-seize-lectures-du-contrat-d-un-counter-sont-validees.md)
**Décideur** : Raulnet (conversation du 2026-12-29) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/2.9-le-releve-des-counters.md`](../tasks/cyberpunk/E17-playbook/2.9-le-releve-des-counters.md)

## Contexte

La fiche E17/2.9 a écrit le relevé des counters dans le moteur et retrouvé un par un les onze counters que la fiche 1.5 avait relevés à la main. Son agent a posé douze lectures, sur ce que ni le contrat ni les ADR ne disaient. Raulnet les a gardées toutes.

## Décision

Les douze lectures sont gardées :

1. Une Unit adverse qui attaque une Unit du siège, sans être bloquée, et perd le combat : c'est un combat ordinaire, compté seulement s'il casse une chaîne.
2. Un combat ordinaire qui casse une chaîne compte aussi la Power qu'il a vaincue.
3. Un Gear adverse vaincu ou déplacé seul, sans son Unit, ne prend aucune Power ; il compte s'il casse une chaîne.
4. La Power retirée pendant une attaque adverse ne compte que comme Power, même si l'attaque vole alors un Gig de moins.
5. Une Unit retenue par deux interdictions compte une fois, pour la première.
6. « Can't steal » est toujours un contrôle, même pendant une attaque ; « steals 1 fewer » et un vol empêché sont une défense.
7. Une activation ouvre sa propre fenêtre.
8. Un acte dont la carte n'a jamais été jouée est laissé dehors.
9. Une carte qui n'a fait que casser une chaîne va dans `others`, son nombre et ses parties, sans son nom.
10. La trace note tout acte qui a retiré une carte, même s'il ne comptera pas.
11. `counters` est refusée sans `combos`.
12. La limite s'appelle `combos.countersLimit`, 200 au plus, sans table ni écran des counters pour l'instant.

## Conséquences

- **Deux attaques pareilles ne pèsent pas pareil** (lectures 1 et 2) : celle qui casse une chaîne vaut sa Power, l'autre n'est pas comptée. C'est la suite de la lecture 1 de l'ADR 0946 ; le classement de la fiche 3.2 en hérite.
- **Une Legend qui agit sans avoir été appelée n'est dans aucune liste de counters** (lecture 8) ; la fiche 3.1 n'aura rien à écrire d'elle au livre.
- **Un Gig gardé a deux formes** selon le texte qui le garde (lecture 6) : la fiche 3.1 écrit la forme telle que le relevé la donne.
- **Les counters ne se lisent que dans la synthèse** (lecture 12) : la fiche 3.2 les y lira, sans index.
- **Le contrat tient face au moteur** : les onze actes de l'exemple sont retrouvés au même pas, avec la même forme et le même montant ; aucun des trente-huit gestes à ne pas compter n'est compté.
- **Non vérifié à la livraison** : les deux formulaires dans un navigateur, les tests JS, l'e2e, une campagne `mcts` avec les counters. `baseline` ne réagit jamais pendant le tour adverse : ses campagnes ne montrent aucun « défendre », que seuls des tests prouvent.

## Corps

Raulnet, 2026-12-29 :

> « oui aux douze lectures, merge la 2.9 »

## Origine

Rédigé le 2026-12-29 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable.
