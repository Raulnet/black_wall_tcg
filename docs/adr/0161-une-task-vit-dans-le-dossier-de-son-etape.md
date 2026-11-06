# ADR 0161 — Une task qui porte un en-tête vit dans le dossier de son étape

**Date** : 2026-11-01
**Statut** : acceptée — la numérotation `task-NNN` des tasks cadrées après le 2026-11-07 est remplacée par [ADR 0167](0167-une-task-est-un-service-numerote-dans-sa-vague.md) (`{vague}.{position}` dans l'étape)
**Décideur** : Raulnet (« *il faut mettre les tasks dans leur folder, exemple les tasks de la phase 3 dans chacun de leur répertoire `phase-3/E*-*`, de manière à retrouver plus facilement à quelle étape correspond la task* », le soir même de la livraison de la 235)
**Task** : `docs/tasks/phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md` (le déplacement et l'outillage ; sa propre T2 la déplace dans `phase-3/E0-prealables/`)

## Contexte

La task-235 ([ADR 0160](0160-le-decoupage-d-une-feature-suit-etape-task-tranche.md)) a posé quatre niveaux — phase, étape,
task, tranche — et décidé que **les tasks restaient plates** sous `docs/tasks/`, l'appartenance d'une task à une étape
n'étant que sa ligne d'en-tête, lue par l'index. La raison donnée était le coût : déplacer 234 fichiers casserait des
centaines de liens par ancre.

Ce raisonnement confondait deux populations. Les 234 tasks d'avant la forme n'ont pas d'étape, et personne ne demande de
les déplacer. Les tasks **nouvelles**, qui portent un en-tête, sont trois le jour de la décision (235, 236, 237), et leur
place dans l'arborescence est la façon la plus directe de dire à quelle étape elles appartiennent — plus directe qu'un
index qu'il faut ouvrir.

## Décision

Une task qui porte un en-tête vit dans le dossier de son étape : `docs/tasks/{chantier}/E{n}-{slug}/task-NNN-*.md`. Une
task sans en-tête (les 234 d'avant la forme) reste à plat sous `docs/tasks/`, et une task d'avant la forme qui reprend
reçoit son en-tête et son dossier le même jour.

## Conséquences

- **L'en-tête reste la source de l'index, et le chemin doit concorder** : `make tasks-index` refuse une task dont la ligne
  `**Étape :**` nomme une autre étape que celle du dossier qui la contient, ou une task à en-tête restée à plat. Deux façons
  de dire l'étape qui divergeraient seraient deux vérités sur une même task.
- **La numérotation ne change pas** : `task-NNN` reste unique sur tout `docs/tasks/`, quel que soit le dossier, et un
  numéro ne se réattribue jamais (règle 7 de `.claude/DECOUPAGE.md`).
- **Le README de l'étape et ses tasks sont voisins** : les liens de la table `## Tasks` deviennent relatifs au dossier
  (`task-236-….md`), et un lien externe vers une task porte son chemin complet.
- **Les trois tasks existantes se déplacent** par `git mv`, les liens sont réécrits, `make check-anchors` le prouve. La
  236 se déplace **après** son merge, pour ne pas croiser la branche de l'agent qui l'écrit.
- L'ADR 0160 reste acceptée pour tout le reste ; seul son point « les tasks restent plates et numérotées » est remplacé
  par celui-ci.

## Corps

Raulnet, 2026-11-01, mot pour mot :

« *Par contre, je pense qu'il faut mettre les tasks dans leur folder, exemple les tasks de la phase 3 dans chacun de leur
répertoire `phase-3/E*-*`, de manière à retrouver plus facilement à quelle étape correspond la task.* »
