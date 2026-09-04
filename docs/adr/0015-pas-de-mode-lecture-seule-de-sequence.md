# ADR 0015 — Pas de mode lecture seule de `?sequence=`

**Date** : 2026-08-24
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°3, tranche 8 de la task-19)
**Task** : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`

## Contexte

« Reprendre plus tôt commence par pouvoir voir plus tôt » était la formule ; le retour arrière a été livré sans lecteur de `?sequence=`.

## Décision

Le mode lecture seule reste dehors — le retour arrière n'en a pas besoin.

## Conséquences

- Ses cibles sont des TOURS (des rangs et des numéros, jamais une carte), la modale confirme, et l'état repris s'affiche à la reprise.
- Ce qu'un mode lecture seule coûte réellement est un chantier de rendu entier : tout l'écran doit accepter un état non courant, gestes éteints, attente d'époque.
- Il viendra seul, ou avec le replay (phase 4).

## Corps

**Ce que la tranche a REFUSÉ de rendre, et c'est le ⚖️ n°3 (Raulnet, 2026-08-24)** : le mode
lecture seule de `?sequence=`. Reprendre plus tôt ne demande pas de *voir* plus tôt — les cibles
sont des tours, la modale confirme, et l'état repris s'affiche à la reprise. L'entrée qui le nomme
est la dernière de ce fichier, et elle y reste.

## Origine

`.agent/plateau.md` (lignes 179–183), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
