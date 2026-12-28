# ADR 0932 — Les huit lectures du contrat d'un play sont validées

**Date** : 2026-12-28
**Statut** : acceptée
**Décideur** : Raulnet (une réponse du 2026-12-28, pour les huit) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/1.2-le-contrat-d-un-play.md`](../tasks/cyberpunk/E17-playbook/1.2-le-contrat-d-un-play.md)

## Contexte

Le contrat d'un play (E17/1.2) reposait sur huit lectures que son agent avait prises seul. Six engagent les fiches 1.3, 3.1, 3.3 ou 4.3 ; Fable les a présentées à Raulnet avant de lancer la 1.3.

## Décision

Les huit lectures sont gardées :

1. La ligne reste hors du play : elle s'écrit dans le playbook, avec les poids.
2. Une carte qui a suivi un début compte comme dérive même si la suite qu'elle forme n'est pas au livre.
3. Un play n'écrit que les dérives de son dernier embranchement ; les précédentes se lisent sur son début.
4. Une campagne est nommée par ce qu'elle joue, un identifiant calculé, et non par son numéro en base.
5. La campagne qui fait entrer un play est la première, dans l'ordre où elles ont été stockées, à l'avoir gardé.
6. L'état « écarté » vaut pour tous les decks ; un écart limité à une liste s'écrit dans le playbook de cette liste.
7. Écarter un play n'écarte que lui : ses suites et ses voisins restent au livre.
8. Ce qui fait abandonner un play est à E19 ; ses conditions et le retour après un BREAK sont à E18.

## Conséquences

- **La bibliothèque ne porte ni ligne, ni value, ni contre** (lecture 1) : la fiche 3.1 rend les plays, leurs dérives, leur cycle de vie et leur provenance ; la ligne, le DRIFT et le BREAK nommés, leur value et leur contre passent à la dérivation du playbook (3.2).
- **Les dérives se lisent dans les suites et dans les issues** (lecture 2) : ni l'un ni l'autre ne suffit.
- **Une seconde passe à la même graine ne pèse rien de nouveau** (lecture 4) : elle rejoue les mêmes parties, porte le même identifiant et ne s'additionne pas. La seconde passe de la fiche 4.3 prend d'autres graines.
- **Un écart a deux portées** (lecture 6) : la bibliothèque pour tous les decks, le playbook d'une liste pour elle seule ; les fiches 1.3 et 3.3 les écrivent.

## Corps

Raulnet, 2026-12-28, aux huit lectures présentées ensemble :

> « oui aux huit lectures, lance la 1.3 »

## Origine

Rédigé le 2026-12-28 depuis la conversation ; les huit lectures sont celles de la section « Livrée » de la fiche.
