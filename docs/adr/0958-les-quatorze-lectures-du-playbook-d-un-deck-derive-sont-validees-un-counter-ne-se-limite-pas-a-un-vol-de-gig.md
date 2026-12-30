# ADR 0958 — Les quatorze lectures du playbook d'un deck dérivé sont validées ; un counter ne se limite pas à un vol de Gig

**Date** : 2026-12-30
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/3.2-le-playbook-d-un-deck-derive.md`](../tasks/cyberpunk/E17-playbook/3.2-le-playbook-d-un-deck-derive.md)

## Contexte

La fiche E17/3.2 a écrit la dérivation du playbook d'une liste. Son agent a posé quatorze lectures, dont la première restait ouverte : classer un counter par ce qu'il a pris (`taken`) ou par les vols qu'il a retirés. Fable a mergé la fiche pendant l'absence de Raulnet, sans qu'aucune soit tranchée. Raulnet les a gardées toutes à son retour, avec une précision sur le counter.

## Décision

Les quatorze lectures sont gardées :

1. Un counter se classe par ce qu'il a pris, `taken` ; les vols retirés restent écrits à côté.
2. Le contrat d'un playbook passe en `2.0`.
3. Deux DRIFT de même carte, liés autrement, restent séparés ; la carte de la ligne, liée autrement, est un DRIFT.
4. Un counter d'une seule carte se pèse forme par forme, sans nombre de parties à lui.
5. Le contre d'un DRIFT est celui de toute sa branche.
6. La value d'une ligne tenue porte ses propres parties.
7. La ligne se choisit au total, même quand deux plays n'ont pas été écrits par les mêmes campagnes.
8. Une liste n'est pesée comme adversaire que seule sous sa signature.
9. Une campagne sans `rival_plays` est refusée.
10. Deux campagnes qui ne s'additionnent pas arrêtent tout le playbook.
11. De deux campagnes aux mêmes parties, la plus longue compte seule dans tout le matchup.
12. Les Units manquent dès qu'une campagne de la somme ne les a pas comptées.
13. Les issues restent sans table en base.
14. `starts-example.json` reste.

**Un counter ne se limite pas à un vol de Gig** : c'est aussi un counter de chaîne, un counter de tempo, et d'autres.

## Conséquences

- **Ni `taken` ni les vols retirés ne classent tous les counters.** Les deux pèsent des Gigs et de la Power ; un counter qui casse une chaîne ou qui prend du tempo n'y est pas pesé à ce qu'il vaut. Le classement de la lecture 1 vaut pour ce que le relevé voit aujourd'hui.
- **Le tempo se mesure en E20** ([ADR 0954](0954-une-unit-de-power-0-posee-en-leurre-est-un-counter-qui-prend-du-tempo-le-tempo-est-un-kpi-mesure-contre-le-plan-de-jeu-par-le-moteur-de-decouverte.md)) ; le classement d'un counter est à reprendre quand cette mesure existe.
- **Les deux exemples de la fiche 1.3 sont supprimés** (lecture 2) : aucune dérivation ne pouvait les rendre.
- **La phrase de l'ADR 0931, « la carte de la ligne est jouée », se lit « jouée avec ces liens »** (lecture 3).
- **La moitié des parties des six listes en `bbg`, `rrg` et `yyr` n'est pas pesée par adversaire** (lecture 8).

## Corps

Raulnet, 2026-12-30 :

> « oui aux quatorze lectures, par contre un counter ne se limite pas a un vol de gig, c'est aussi un counter de chaine, ou un counter de tempo, etc... »

## Origine

Rédigé le 2026-12-30 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable, dont le renvoi du classement à E20.
