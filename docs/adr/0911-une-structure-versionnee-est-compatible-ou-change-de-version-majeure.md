# ADR 0911 — Une structure versionnée est compatible, ou elle change de version majeure

**Date** : 2026-12-26
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-26) — rédigé par Fable
**Task** : [cyberpunk E16](../tasks/cyberpunk/E16-values/README.md)

## Contexte

La fiche E16/1.1 a ajouté une partie à la synthèse d'une campagne. Pour que les synthèses d'E14 restent identiques à l'octet, son agent a gardé deux formats en parallèle : `1.0` sans la partie nouvelle, `1.1` avec. Raulnet a d'abord levé cette contrainte (ADR 0910, point 13), puis posé la règle générale.

## Décision

1. **« Identique à l'octet » et « compatible » sont deux choses.** Une structure `1.0` qui contient `{a: 1, b: 2}` et une structure `1.12` qui contient `{a: 1, b: 2, data: {z: 123}}` sont différentes, et la seconde est compatible avec la première : tout est bon.
2. **Quand une structure n'est plus compatible, elle passe en `2.0`.**

## Conséquences

- **Ajouter est une version mineure ; retirer, renommer ou changer le sens est une version majeure** *(mise en forme de Fable)*. Ce qui lisait `{a, b}` les trouve toujours, au même sens.
- **L'identité à l'octet reste la garde d'une chose qui ne doit pas bouger du tout** *(lecture de Fable)* : une partie rejouée par sa graine, une migration d'un moteur à un autre. Elle n'est pas le critère d'une structure qui évolue.
- **La synthèse d'une campagne n'a qu'une version courante** : la fiche E16/3.1 retire le double format de la 1.1 *(déjà écrit dans cette fiche)*.
- **À relire, non tranché** *(remarque de Fable)* : le contrat d'état d'un moteur lève aujourd'hui sur ce qu'il ne connaît pas — un état d'une version ancienne qui porte une clef d'une version plus récente est refusé. Ce n'est pas contraire à la règle : c'est le lecteur ancien qui refuse le neuf, pas le neuf qui casse l'ancien. Mais « compatible » demande de dire, structure par structure, si un lecteur ancien doit ignorer une clef inconnue ou la refuser.
- Les versions déjà publiées ne sont pas renumérotées.
- **Une exception, tranchée par Raulnet le 2026-12-26** : la fiche E16/2.3 a changé le sens du relevé `attackPower` sans changer sa forme, et le contenu servi est passé de `1.6` à `1.7`, une version mineure. Elle reste : aucune campagne avec values n'avait encore été stockée, personne ne lisait l'ancien sens *(raison donnée par Fable, acceptée)*. La règle s'applique dès qu'une étude a stocké des campagnes.

## Corps

Raulnet, 2026-12-26, mot pour mot :

> « Autre point, il est important de faire la distinction entre "être ISO à l'octet" et "compatible", si ma strucutre 1.0 contient {a: 1, b:2} et que ma structure 1.12 contient {a:1, b:2, data:{z:123}}, les 2 structure sont différente, et 1.12 est compatible avec 1.0, donc tout est "OK". si ce n'est plus coompatible alors la strucutre doit passer en 2.0 »

Puis, à la question « est-ce qu'on garde le contenu servi en `1.7` pour cette correction (option A) ? » :

> « A »
