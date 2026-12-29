# ADR 0950 — Les dix lectures des plays nommés à une campagne sont validées

**Date** : 2026-12-29
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-29) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/2.4-les-plays-nommes-a-une-campagne.md`](../tasks/cyberpunk/E17-playbook/2.4-les-plays-nommes-a-une-campagne.md)

## Contexte

La fiche E17/2.4 a écrit la clef `plays` de la configuration d'une campagne : des chaînes du deck étudié, dont la ligne est écrite quelle que soit leur value. Son agent a posé dix lectures. Raulnet les a gardées toutes, en précisant la première.

## Décision

Les dix lectures sont gardées :

1. Un play se nomme avec tous ses liens, et pas par ses seules cartes.
2. On ne nomme que des plays du deck étudié, jamais de l'adversaire.
3. Un play auquel la liste n'a pas accès fait refuser la campagne, au lieu d'être ignoré.
4. Un play nommé reçoit ses issues, sa marque de counter et son contre comme toute chaîne écrite, et seulement si la campagne les demande.
5. Un counter d'une seule carte ne peut pas être nommé.
6. La ligne porte une marque `named`, même quand sa value suffisait.
7. Un play jamais joué entre dans l'index à zéro partie, sans dire qu'il était nommé.
8. Une position sans aucune partie n'entre pas dans l'index.
9. La limite est 200 plays, comme celle des chaînes gardées.
10. L'écran reste sans champ pour nommer des plays.

## Conséquences

- **Un play n'est pas écrit à la main** (lecture 1) : il sort d'un relevé, avec ses cartes et ses liens. Le lien oublié qui rend zéro partie sans erreur n'est un risque que tant que la bibliothèque n'écrit pas la clef elle-même ([ADR 0951](0951-un-play-se-decouvre-par-le-moteur-de-decouverte-par-un-play-relatif-en-jeu-ou-par-une-partie-d-un-humain.md)).
- **L'envoi des plays depuis la bibliothèque n'est pas livré** : elle vient avec les fiches 3.1 et 4.1. Le tri par accès est prêt pour la fiche 4.3, qui doit trier avant d'envoyer (lecture 3) et partager un livre de plus de 200 plays en deux campagnes (lecture 9).
- **Toute campagne qui nomme un play est en synthèse `3.4`** (lecture 6).
- **La limite de 200 est mesurée sur des plays presque tous à zéro partie** : 100 Mo côté PHP sur 512. Tous joués, le calcul donne environ 180 Mo de plus, non mesurés.
- **Non vérifié à la livraison** : l'écran dans un navigateur, l'e2e, la suite complète, un grand volume, des plays nommés sous `mcts`.

## Corps

Raulnet, 2026-12-29, sur la première lecture :

> « pour la lecture une, je n'ai pas de raison d'ecrire un play à la main, Le moteur de decouverte "decouvre" des "PLAY", en jeux le moteur peu decouvrir des "PLAY" via des "PLAY RELATIF", ou aussi pourquoi pas si un humain joue, certain play peuvent être decouvert »

Puis :

> « oui aux dix lectures, merge la 2.4, écris l'ADR et commit »

## Origine

Rédigé le 2026-12-29 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable.
