# ADR 0315 — Une carte One Piece dont la seule impression française est illisible entre au corpus par sa base anglaise

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui pour 1 et 3* », en réponse à « je recommande de les faire entrer par leur base anglaise, comme les 26 autres ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E1-corpus-et-mots-clefs/`

## Contexte

`OP03-009` (Haruta) et le Leader `ST13-001` (Sabo) restent hors du corpus. La liste française n'en sert qu'une parallèle
(`OP03-009_p1`, `ST13-001_p1`), et cette impression imprime une valeur que le normaliseur refuse : une puissance `3 000`
pour l'une, des valeurs décalées (puissance `4`, Vie `-`) pour l'autre. L'[ADR 0203](0203-le-corpus-one-piece-fusionne-les-deux-listes-le-francais-gagne-brut-1-3-normalise-1-5.md)
dit de ce refus qu'il est « publié, jamais contourné par le texte anglais ». La liste anglaise sert la base des deux
cartes. La fiche E1/4.1.2 a fait entrer par leur base anglaise 26 numéros dont le français ne sert aucune base.

## Décision

Une carte dont la seule impression française est illisible **entre au corpus par sa base anglaise**, comme les 26
autres. `OP03-009` et `ST13-001` entrent.

Cet ADR amende l'ADR 0203 sur ce seul point.

## Conséquences

- La carte lit ses caractéristiques sur sa base anglaise ; sa langue est `en`.
- L'impression française refusée reste publiée comme refus, avec sa valeur illisible : elle n'est ni corrigée ni devinée.
- Lecture de Fable : la règle vaut pour toute carte dans ce cas, pas pour ces deux numéros seuls.
