# ADR 0672 — La mise en place Cyberpunk s'arrête au tour 1, phase de début, le joueur désigné actif

**Date** : 2026-12-09
**Statut** : acceptée
**Décideur** : Raulnet (question 1 sur 16 du palier A, 2026-12-09, réponse « *Il y a une étape intermédiaire entre le T0 mise en place et T1 start, tirage au sort quel joueur choisit de commencer ou pas et ensuite le mulligan, une fois ces 2 étapes on peut commencer au T1 avec le joueur désigné* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/5.1-la-mesure-du-palier-a.md`, doute ouvert n°1

## Contexte

La fiche 2.3 arrête le moteur au tour 1, phase `start`, aucune action de la Start Phase prise (`8.2.1`, `8.6`). L'autre lecture laissait l'état au tour 0.

## Décision

Entre le tour 0 de la mise en place et le tour 1 viennent le tirage du joueur qui choisit, son choix de commencer ou non, puis les mulligans ; ces étapes faites, la partie commence au tour 1 avec le joueur désigné. Le moteur s'arrête là, en phase de début.

## Conséquences

- **Rien ne change dans le moteur** : c'est ce que la 2.3 a écrit.
- **Le palier B part de cet état** pour jouer la Start Phase.

## Corps

Voir la fiche E8/5.1, section « Doutes de règle du palier A », n°1.

## Origine

Réponse de Raulnet du 2026-12-09, sans texte antérieur à recopier.
