# ADR 0215 — Chaque carte One Piece a une ligne dans un registre suivi : traitée, partielle ou non

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : Raulnet (en validant la montée du schéma, [ADR 0214](0214-le-schema-cardast-one-piece-monte-en-1-2-une-seule-montee-dix-familles.md))
**Task** : `docs/tasks/one-piece/E4-compilateur/4.3.1-le-registre-par-carte.md`

## Contexte

Le fichier de couverture de la fiche 4.3 compte **par Set** : il dit combien de cartes ont un reste, pas lesquelles, ni
si ce reste a été regardé. Riftbound a payé ce trou : des cartes à fonction unique sont restées non traitées sans que
rien ne les nomme, et chacune portait une mécanique de jeu entière.

## Décision

Il faut un suivi complet de quelle carte est traitée, ou pas, ou partiellement, de manière à ne rien rater.

## Conséquences

- Un **registre suivi dans git**, une ligne par numéro de carte du corpus, sans exception : une carte ne peut ni
  manquer ni figurer deux fois, et un garde le tient.
- Chaque ligne porte un **état** d'un vocabulaire fermé (sans texte, traitée, partielle, non lue, refusée) et, pour
  toute carte qui n'est pas traitée, **chaque reste avec sa raison nommée** — ou l'aveu qu'il n'a pas encore été nommé.
  Le compte des restes non nommés est le travail qui reste à regarder ; il ne se confond jamais avec zéro.
- Les formes portées par **une seule carte** sont listées à part : c'est là que vivent les mécaniques uniques.
- « Traitée » ne veut pas dire « vérifiée » : le registre dit aussi si la carte a un test d'or relu contre le texte,
  seul garde contre une lecture résolue et fausse.
- Une task de Set ne se livre pas sans que chaque carte de son Set ait sa ligne à jour.
- Lecture de Fable : le registre se dérive des artefacts et d'un fichier d'attributions tenu à la main ; il ne décide
  rien et ne porte aucun seuil.

## Corps

Raulnet, 2026-11-16 :

> Ok, très bien, on peut commencer l'AST de OnePiece.
> Important il faut un suivis complet de quelle carte sont traité ou pas ou partielement, de manière a ne rien raté.
> Sinon on va avoir les même problème qu'avec Riftbound CAD des Cartes avec fonction unique pas traité. Et c'est des
> mecanique de jeux complète qui blowue tout

## Origine

Dit en conversation ; consigné en ADR seul.
