# ADR 0372 — Un enchaînement de phases One Piece écrit un seul snapshot ; le compteur de hasard du siège CPU vit dans l'état

**Date** : 2026-11-24
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, sur deux questions enregistrées par la fiche E5/4.4 — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.4-jouer-une-action-et-avancer.md`

## Contexte

La fiche E5/4.4 fait jouer une partie One Piece par les routes du Core. Elle a posé deux questions de fond : le grain
d'un pas imposé après la mise en place (les règles enchaînent Recharge, Pioche et phase DON!! jusqu'à la demande de phase
Principale), et l'endroit où vit le compteur de tirages de la politique du siège CPU (`PolicyChance`), que l'état ne porte
pas et que la 4.4 note dans `session_decisions.detail.chance`.

## Décision

1. **Un enchaînement de pas imposés écrit un seul snapshot**, jusqu'à la demande suivante. L'écran anime chaque phase
   d'après la liste des mouvements servie (ADR 0365).
2. **Le compteur de hasard du siège CPU vit dans le snapshot** : une clef de plus dans l'état, pour que chaque snapshot
   suffise seul à reprendre la partie, retour arrière compris.

## Conséquences

- La mise en place garde ses trois snapshots, un par procédure (ADR 0369) : les demandes aux sièges les séparent.
- La clef du compteur entre dans le contrat 1.0 sans changer de numéro (ADR 0366 : aucune partie réelle n'est encore
  stockée) ; `detail.chance` cesse d'être la source, et les 70 parties du Draft changent d'octets une fois.
- À écrire dans la task suivante du moteur de session.

## Corps

Un enchaînement de phases imposées écrit un seul snapshot ; le compteur de hasard du siège CPU est une clef de l'état.

## Origine

Réponses de Raulnet du 2026-11-24 aux questions 1 et 2 de la fiche E5/4.4.
