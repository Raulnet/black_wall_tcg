# ADR 0959 — Les sept lectures d'un play écarté sont validées

**Date** : 2026-12-30
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/3.3-un-play-ecarte.md`](../tasks/cyberpunk/E17-playbook/3.3-un-play-ecarte.md)

## Contexte

La fiche E17/3.3 a écrit le fichier des plays écartés du livre et ce que la dérivation en fait. Son agent a posé sept lectures. Fable a mergé la fiche pendant l'absence de Raulnet, sans qu'aucune soit tranchée. Raulnet les a gardées toutes à son retour.

## Décision

Les sept lectures sont gardées :

1. Un écart s'écrit en recopiant `cards` et `links` de la bibliothèque.
2. `lists` est obligatoire, `"all"` compris.
3. Un écart qui ne nomme aucun play connu arrête la dérivation.
4. Un écart pour une liste qui n'a pas les cartes du play est refusé.
5. Un play écarté pour tous et pour une liste à la fois est refusé.
6. Un play écarté pour une liste reste nommé à la seconde passe de cette liste.
7. Écarter pour tous après une seconde passe change ses tranches, donc demande une autre graine.

## Conséquences

- **Un play écarté a deux régimes** : écarté pour tous, il n'est plus pesé (lecture 8 de la 4.3, [ADR 0956](0956-les-huit-lectures-des-campagnes-d-e17-sont-validees-leurs-volumes-servent-aux-tests.md)) ; écarté pour une liste, il reste pesé (lecture 6).
- **Le fichier des écarts s'écrit à la main**, alors qu'un play, lui, se découvre ([ADR 0951](0951-un-play-se-decouvre-par-le-moteur-de-decouverte-par-un-play-relatif-en-jeu-ou-par-une-partie-d-un-humain.md)). Qu'un écart vienne aussi du moteur de découverte n'est pas décidé.
- **Dériver d'un autre scénario demande de vider les écarts qu'il ne connaît pas** (lecture 3).
- **Une liste qui change de cartes peut faire refuser le fichier** (lecture 4).

## Corps

Raulnet, 2026-12-30 :

> « oui aux sept lectures, présente la 4.1 »

## Origine

Rédigé le 2026-12-30 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable.
