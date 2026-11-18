# ADR 0265 — « Battles and K.O.'s » One Piece est un seul événement : le K.O. par ce combat

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui* », à la question « Isuka doit-elle mettre K.O. le Personnage qu'elle combat (A), ou suffit-il qu'un
Personnage adverse soit mis K.O. pendant son combat (B) ? », la lecture A étant celle que Fable recommandait) — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/`

## Contexte

`OP02-094` imprime « [DON!! x1] [Once Per Turn] When this Character battles and K.O.'s your opponent's Character, set this
Character as active. » ; `OP04-086` porte la même forme. On pouvait lire un seul événement — le K.O. causé par ce combat —
ou deux événements coordonnés, auquel cas un K.O. par effet pendant le combat suffirait. La forme restait nommée
`battle_ko_event` au registre du compilateur (fiche E4/5.1.1).

## Décision

C'est **un seul événement** : la carte met K.O., par le combat qu'elle livre, le Personnage adverse qu'elle combat.

Fable lit le « Oui » de Raulnet comme la confirmation de la lecture A, qu'il recommandait ; si Raulnet voulait dire B,
cet ADR se corrige.

## Conséquences

- Un K.O. par effet survenu pendant le combat n'ouvre pas la fenêtre.
- La fenêtre porte l'événement `ko`, de cause `battle`, dont l'auteur est la carte elle-même.
