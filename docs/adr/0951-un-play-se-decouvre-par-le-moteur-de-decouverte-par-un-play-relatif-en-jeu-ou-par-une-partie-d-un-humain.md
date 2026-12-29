# ADR 0951 — Un play se découvre par le moteur de découverte, par un play relatif en jeu, ou par une partie d'un humain

**Date** : 2026-12-29
**Statut** : acceptée ; complète l'[ADR 0945](0945-un-counter-stoppe-ou-reduit-un-kpi-de-l-adversaire-il-defend-attaque-ou-controle-et-un-play-relatif-reste-hors-du-livre.md)
**Décideur** : Raulnet (conversation du 2026-12-29) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/README.md`](../tasks/cyberpunk/E17-playbook/README.md)

## Contexte

La fiche E17/2.4 laissait écrire à la main les plays qu'une campagne nomme, faute de bibliothèque. Raulnet a répondu qu'un play ne s'écrit pas à la main, et dit d'où il vient.

## Décision

- **Un play n'est pas écrit à la main : il est découvert.**
- **Trois sources de découverte** :
  - le moteur de découverte, par ses campagnes ;
  - le jeu lui-même : en partie, le moteur peut découvrir un play par un play relatif ;
  - une partie jouée par un humain, dont certains plays peuvent être découverts.

## Conséquences

- **Un play relatif peut entrer au livre.** L'ADR 0945 le laisse hors du livre au moment où il est joué ; il n'y est pas tenu à jamais, s'il se révèle être une chaîne qui vaut.
- **La provenance d'un play devra dire sa source.** Le contrat d'un play (fiche 1.2) ne connaît aujourd'hui que la campagne.
- **Le relevé des liens devra tourner hors campagne**, sur une partie de session, pour les deux dernières sources. Il est écrit dans le moteur et n'est branché que sur les campagnes.
- **Reste à cadrer, dans la boucle de découverte (E20)** : à quel moment une chaîne vue en jeu devient un play, et quel poids elle a tant qu'aucune campagne ne l'a pesée.
- **Rien de livré ne change par cet ADR**, ni dans E17.

## Corps

Raulnet, 2026-12-29 :

> « pour la lecture une, je n'ai pas de raison d'ecrire un play à la main, Le moteur de decouverte "decouvre" des "PLAY", en jeux le moteur peu decouvrir des "PLAY" via des "PLAY RELATIF", ou aussi pourquoi pas si un humain joue, certain play peuvent être decouvert »

## Origine

Rédigé le 2026-12-29 depuis la conversation. La décision est la phrase de Raulnet ; les conséquences (la provenance, le relevé hors campagne, le renvoi à E20) sont une lecture de Fable, qu'il a entendue sans la corriger avant de demander l'ADR.
