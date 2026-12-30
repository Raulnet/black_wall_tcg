# ADR 0956 — Les huit lectures des campagnes d'E17 sont validées ; leurs volumes servent aux tests

**Date** : 2026-12-30
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/4.3-les-campagnes-d-e17.md`](../tasks/cyberpunk/E17-playbook/4.3-les-campagnes-d-e17.md)

## Contexte

La fiche E17/4.3 a écrit la série de campagnes dont le livre est tiré. Son agent a posé huit lectures. Fable a mergé la fiche et joué une série (une graine par matchup, dix campagnes, 800 parties) pendant l'absence de Raulnet, sans qu'aucune soit tranchée. Raulnet les a gardées toutes à son retour, en précisant ce que valent ces volumes.

## Décision

Les huit lectures sont gardées :

1. Le volume est d'une graine par matchup, une passe, les 100 chaînes les plus fortes gardées ; trois graines de plus peuvent suivre à partir de la graine 32.
2. Le volume se donne à la commande, par `--seeds=`, sans valeur par défaut.
3. Une campagne joue une liste contre les dix.
4. `values` reste hors de la demande.
5. Les deux passes sont sous le même scénario, `playbook-10-lists`.
6. Une graine déjà jouée est refusée sous un autre volume ou une autre limite.
7. La bibliothèque porte les liens de chaque play, sous le nom `links`.
8. Un play écarté n'est plus pesé.

**Ces volumes servent aux tests.** Les vraies mesures viendront de simulations jouées à volume.

## Conséquences

- **Le livre tiré de cette série est un livre d'essai** : il montre que la chaîne passe de bout en bout, il ne mesure pas les plays. Ses poids ne fondent aucune décision de jeu.
- **La lecture 1 ne fixe donc pas le volume d'une mesure** : celui-ci reste à choisir le jour où une série à volume est jouée.
- **Les courbes de values de ces parties ne sont pas gardées** (lecture 4) : il faudrait les rejouer.
- **Non vérifié** : la seconde passe sur une vraie bibliothèque.

## Corps

Raulnet, 2026-12-30 :

> « oui aux huit lectures, pour le moment les volume serve pour les test, les vrai mesure viendrons quand on fera de vrai simulation à volum,  présente la 3.1 »

## Origine

Rédigé le 2026-12-30 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable, « livre d'essai » compris.
