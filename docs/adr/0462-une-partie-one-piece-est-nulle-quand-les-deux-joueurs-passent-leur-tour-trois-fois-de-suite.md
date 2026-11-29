# ADR 0462 — Une partie One Piece est nulle quand les deux joueurs passent leur tour trois fois de suite

**Date** : 2026-11-29
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.36-la-partie-nulle-apres-trois-tours-passes-par-chaque-joueur.md`

## Contexte

Le règlement One Piece ne nomme qu'une fin sans vainqueur : la boucle infinie qu'aucun joueur ne peut arrêter (`11.1`). Deux sièges qui ne font rien jouent jusqu'à l'épuisement d'un deck (`9.2.1.2`), une quarantaine de tours plus tard.

## Décision

Raulnet, le 2026-11-29 : « Il faut rajouter une nouvelle règle. Si les 2 joueurs passent leur tour 3 fois de suite (sans rien faire), la partie se termine par un DRAW. Comme aux échecs. »

1. **Une partie se termine par un match nul quand chacun des deux joueurs a passé son tour sans rien faire trois fois de suite.**
2. **C'est une règle de la plateforme, pas du règlement** : aucun numéro du règlement ne la porte, et le moteur ne lui en prête aucun.

## Conséquences

- Une fiche de moteur, E5/4.36 ; ce que « sans rien faire » compte, et ce qui remet le compte à zéro, y sont posés en questions à Raulnet avant le code.
- L'écran de fin de partie (E6/4.22) reçoit une cause de plus : une fiche d'écran suit la fiche de moteur.
