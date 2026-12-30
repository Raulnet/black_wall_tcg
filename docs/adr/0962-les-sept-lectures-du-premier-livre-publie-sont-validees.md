# ADR 0962 — Les sept lectures du premier livre publié sont validées

**Date** : 2026-12-30
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/5.1-le-premier-livre-publie.md`](../tasks/cyberpunk/E17-playbook/5.1-le-premier-livre-publie.md)

## Contexte

La fiche E17/5.1 publie le premier livre : la bibliothèque et dix playbooks dérivés des campagnes n° 21 à 30 (graine 31, 800 parties), et une page de tables tirée de ces fichiers. Son agent a posé sept lectures. Raulnet les a gardées toutes. Ce livre sort d'une série dont les volumes servent aux tests ([ADR 0956](0956-les-huit-lectures-des-campagnes-d-e17-sont-validees-leurs-volumes-servent-aux-tests.md)).

## Décision

Les sept lectures sont gardées :

1. Les tables se tirent des seuls fichiers du livre, sans la base.
2. La garde des tables est aussi un test.
3. Une issue se compte en « fois », un début joué dans une partie, et non en parties.
4. Deux listes se comparent contre le même adversaire, à la même position, par la value moyenne par partie.
5. Une comparaison demande deux parties au moins de chaque côté.
6. Les Legends de l'adversaire sont à part dans la table des contres.
7. Un counter s'additionne à travers les listes, avec le premier de chaque liste à côté.

## Conséquences

- **Après chaque dérivation, `make cyberpunk-playbook-tables` est à relancer** (lecture 2) : un test reste rouge tant que la page n'est pas réécrite.
- **Le seuil de deux parties est celui de ce volume** (lecture 5) : il garde 10 comparaisons sur 111, et se relève sur un livre à volume.
- **Les listes de 152 parties passent devant celles de 80 dans le classement des counters** (lecture 7).
- **Deux constats du premier livre touchent des décisions prises et ne sont pas tranchés ici** : une ligne désignée par la value totale tient souvent à une seule partie (447 positions sur 641, [ADR 0928](0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md)) ; 132 contres sur 3 230 sont perdus quand le playbook n'écrit pas le DRIFT que la ligne suit toujours. À reprendre avant une série à volume.
- **Non vérifié à la validation** : les scénarios de `VALIDATION.md` joués, les deux routes de l'API sur la pile de développement, `make test` en entier.

## Corps

Raulnet, 2026-12-30 :

> « oui aux sept lectures, merge la 5.1, écris l'ADR et commit »

## Origine

Rédigé le 2026-12-30 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable ; les comptes sont ceux du rapport de l'agent, que Fable n'a pas recomptés.
