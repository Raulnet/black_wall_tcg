# ADR 0419 — Le plateau One Piece se monte par la manipulation des cartes d'abord, les effets en dernier

**Date** : 2026-11-25
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/README.md`

## Contexte

Tout le montage du plateau est cadré : 13 fiches de moteur (E5/4.17 à 4.28, 5.2) et 17 fiches d'écran (E6/4.11 à 4.26,
5.1), en plus de « jouer un Personnage », du combat et de l'attaque. Le gros du chantier est l'effet des cartes
(E5/4.19 à 4.24, 4.27 ; E6/4.12 à 4.18, 4.21). Le moteur exécute déjà ces effets ; l'écran ne les joue pas.

## Décision

1. **La manipulation des cartes d'abord** : le début de partie, jouer une carte (Personnage, Lieu, Événement),
   donner des DON!!, attaquer, bloquer, contrer, le dégât, la fin de partie.
2. **Les effets de chaque carte en dernier**, au fur et à mesure.
3. **Le moteur continue d'exécuter les effets** : rien n'est coupé. En attendant leurs fiches, l'écran pose le résultat
   d'un effet sans le jouer. Une carte à effet, comme un Événement, se manipule d'abord comme une carte : elle se paie,
   se montre, part au Trash.

## Conséquences

- L'ordre des fiches : E5/4.11 à 4.18, 4.25, 4.26 et 4.28 avec E6/4.6.1 à 4.11, 4.19, 4.20 et 4.22 ; puis les fiches
  d'effet.
- Les fiches « jouer un Événement » et « le `[Déclenchement]` » ne dépendent plus des fiches d'effet : elles servent
  et jouent le trajet de la carte, l'effet restant posé sans voyage.
- Tant que les demandes d'effet ne sont pas posées à l'écran (E5/4.23, E6/4.16, 4.17), un effet qui interroge le joueur
  arrête l'écran ; les scénarios y répondent par les routes.
- Un humain ne paie que le coût d'une carte ; un coût d'effet reste refusé jusqu'à la E5/4.24.

## Corps

Les effets de chaque carte peuvent être faits en dernier, en premier il nous faut la manipulation des cartes, jouer une
carte, attaquer, contrer, début de partie et fin de partie, les cartes à effet comme Événement n'auront aucun effet au
début, ceux-ci seront traités à la fin au fur et à mesure.

Si le moteur sait exécuter les cartes, très bien on reste comme ça.

## Origine

Décision de Raulnet du 2026-11-25, en conversation, au rendu du cadrage de tout le montage du plateau.
