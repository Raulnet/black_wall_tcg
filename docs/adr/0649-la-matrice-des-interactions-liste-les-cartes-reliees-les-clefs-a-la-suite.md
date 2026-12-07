# ADR 0649 — La matrice des interactions liste les cartes reliées, les clefs à la suite

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E7-vues-des-interactions/0.1-ce-que-la-matrice-et-le-sankey-demandent.md`

## Contexte

Question 2 du relevé de la cyberpunk E7/0.1 : le serveur n'envoie que les cartes reliées à une clef (14 à 22 selon la liste, alors qu'un deck en compte 17 à 26) et chaque clef avec l'identifiant de sa famille, sans le nom de la famille. Fable a proposé : A, les cartes reliées, dans l'ordre servi (Legends d'abord, puis par nom), les clefs à la suite dans l'ordre des familles, sans en-tête de famille — rien ne change au serveur ; B, toutes les cartes du deck groupées comme la liste, les clefs sous le nom de leur famille — le serveur envoie en plus les cartes non reliées et les noms de famille.

## Décision

Raulnet, le 2026-12-08 : « a ».

## Conséquences

- Les lignes de la matrice sont les cartes reliées à une clef, dans l'ordre servi ; une carte qui ne touche aucune clef n'y apparaît pas, aucune ligne n'est vide.
- Les colonnes sont les clefs dans l'ordre des familles, sans bandeau de famille.
- Le graphe servi ne change pas : la task 1.1 du découpage proposé par le relevé n'a pas lieu.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
