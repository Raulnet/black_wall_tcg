# ADR 0874 — Fable corrige au fil de l'eau les phrases de `CLAUDE.md` et des `.agent/` qu'une livraison rend fausses

**Date** : 2026-12-17
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-17) — rédigé par Fable
**Task** : —

## Contexte

`CLAUDE.md` (racine et plugins) et les `.agent/*.md` ne se touchaient pas sans une demande de Raulnet. Des livraisons
y ont rendu des phrases fausses : « eight lists » (il y en a neuf depuis E9/5.39), la liste des points nommés du
plugin Cyberpunk sans les remplacements, et les phrases sur `native/` en C++ que la fiche E11/0.2 retire.

## Décision

Quand une fusion rend fausse une phrase de ces fichiers, Fable la remplace par l'état courant, dans un commit à part
qu'il rapporte.

## Conséquences

- La règle de `.agent/conventions.md` s'applique : on remplace, on ne superpose pas ; l'ancien état va dans la task ou
  un ADR.
- L'accord ne couvre que la mise à jour d'une phrase devenue fausse. Une doctrine nouvelle, une règle de travail ou
  un réglage de permission restent demandés. Un agent n'édite toujours pas ces fichiers : il propose le texte.

## Corps

Raulnet a demandé le 2026-12-17 les questions ouvertes d'avance, pour que le travail continue sans interruption
(« dans moi les OQ pour que tu puisse continuer sans interuption »). Question posée :

> « Fichiers hors périmètre : des livraisons rendent fausses des phrases de CLAUDE.md (racine et plugin Cyberpunk) et
> de .agent/plugin.md — « eight lists » (il y en a neuf), la liste des points nommés sans les remplacements, et
> bientôt les phrases sur native/ en C++ que la 0.2 retire. Je n'y touche pas sans vous. Que fais-je de ces phrases ?
> »

Réponses proposées, sans recommandation : Fable corrige au fil de l'eau ; je valide chaque remplacement ; je les corrige moi-même.

Réponse de Raulnet, mot pour mot :

> Fable corrige au fil de l'eau

## Origine

Message de Raulnet du 2026-12-17, après « Ok tu peux enchainner les Task pour la migration du Core moteur et du
Moteur Cyberpunk en rust ».
