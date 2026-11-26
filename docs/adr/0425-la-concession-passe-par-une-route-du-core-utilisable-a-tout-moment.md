# ADR 0425 — La concession passe par une route du Core, utilisable à tout moment

**Date** : 2026-11-26
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.28-la-fin-de-partie-et-la-concession-leurs-mouvements-et-leurs-lignes.md`

## Contexte

La E5/4.28 a servi le fait `concede` de One Piece, mais aucune route ne l'offre : `POST /api/sessions/{id}/action`
ne juge que les actions de l'offre, aucune source n'offre `concede`, un humain reçoit `422 not_offered`. La règle du jeu
permet de concéder à tout moment. Deux portes étaient possibles : une action offerte par le plugin au seul siège
interrogé, ou une route du Core.

## Décision

Raulnet retient **une route de concession dans le Core**, utilisable à tout moment, y compris hors de son tour.

## Conséquences

- Le Core gagne une route (`POST /api/sessions/{id}/concede`) et un contrat de siège que le plugin implémente ; un jeu
  qui ne l'implémente pas répond qu'il ne sait pas concéder.
- C'est une modification du Core : elle se cadre en fiche à part, avec son contrat, avant la fiche d'écran
  [E6/4.22](../tasks/one-piece/E6-plateau/4.22-la-fin-de-partie-et-conceder-a-l-ecran.md), dont le bouton « Concéder »
  en dépend.
- Riftbound n'est pas concerné tant qu'il n'implémente pas le contrat.
