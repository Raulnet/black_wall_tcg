# ADR 0696 — La concession Cyberpunk est refusée pendant la mise en place

**Date** : 2026-12-10
**Statut** : acceptée
**Décideur** : Raulnet (question posée au retour de la fiche E8/4.6, 2026-12-10, réponse « *Refusée pendant la mise en place* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/4.6-avancer-repondre-et-projeter-un-tour.md` (ses écarts)

## Contexte

La règle `1.16` permet de concéder « à tout moment ». La fiche 4.6 a branché la concession de Cyberpunk sur le contrat du Core (`GameSessionConcedeInterface`, ADR 0425), et elle marche à tout moment d'une partie commencée. Pendant la mise en place, elle est refusée (`game_not_started`) : le workflow de session du Core n'a pas de transition de la mise en place vers une partie finie, et l'ajouter demande de modifier `src/Core/`.

## Décision

La concession reste refusée tant que le premier tour n'a pas commencé. Rien ne bouge dans le Core.

## Conséquences

- **L'écart à `1.16` est connu et consigné** : il ne se rouvre que par une décision qui ajoute la transition au workflow du Core.
- **Le doute 19 de la fiche E8/5.2** (la concession pendant la mise en place) est tranché par cet ADR.
- L'acte du moteur pur (`Engine\Concession`) n'est pas concerné : c'est la route qui refuse.

## Corps

Voir la fiche E8/4.6, section « Livrée », écarts.

## Origine

Réponse de Raulnet du 2026-12-10, sans texte antérieur à recopier.
