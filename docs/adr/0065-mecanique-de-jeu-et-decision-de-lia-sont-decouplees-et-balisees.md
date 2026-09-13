# ADR 0065 — La mécanique de jeu et la prise de décision de l'IA sont deux choses, découplées et balisées

**Date** : 2026-09-14
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `docs/tasks/task-115-un-siege-cpu-qui-joue-dans-un-showdown.md` (le recadrage qui l'a fait dire)

## Contexte

Le cadrage de la 115 mêlait, dans une même task, le MÉCANISME (un siège CPU peut jouer une `[Action]` ou une `[Reaction]` dans un Showdown) et la DÉCISION (`best_score`, le défaut sur une mesure) ; Raulnet a d'abord retiré la seconde (« la décision viendra du plan de jeu et des simulations »), puis a posé la règle générale.

## Décision

Dans le code, la mécanique de jeu et la prise de décision de l'IA sont DEUX choses : elles doivent être découplées et balisées.

## Conséquences

- La mécanique (`src/Plugin/Riftbound/Game/` hors `Decision/`) ne connaît aucune politique : elle reçoit des DÉCISIONS (des valeurs — `MulliganDecision`, un identifiant d'action de l'offre) et les applique en les vérifiant, jamais en les prenant.
- La décision (`src/Plugin/Riftbound/Game/Decision/`) ne connaît pas le plateau : une politique lit une VUE (`MulliganView`, `ReactionView`, `MainPhaseView`…) construite pour elle, et le masquage est structurel.
- Le point de rencontre est UN lieu, `Service/GameSetup/` (l'avance d'une partie, l'offre, les fabriques de vues, le résolveur de profil) : il pose la question à la politique du siège et transmet sa réponse à la mécanique — c'est l'arbitre, et il ne décide rien non plus.
- Une task de politique CPU livre le MÉCANISME (le contrat, un aveu qui joue, nommable par `behaviour`) ; la DÉCISION (`best_score`, un défaut) est un produit du plan de jeu et des simulations, pas une politique écrite à la main.
- La frontière se TIENT PAR UN TEST, comme celle du Core (`CoreKnowsNoPluginTest`) : la mécanique n'importe de `Game\Decision\` que des valeurs de décision, et `Game\Decision\` n'importe ni `Boardgame`, ni `Player`, ni `Zone`, ni `Battlefield`, ni `CardInstance` — à écrire dans la task suivante (112), avec la liste blanche mesurée le jour de la décision (`PerformMulligan` → `MulliganDecision`, une valeur).

## Corps

Raulnet, 2026-09-14, à la suite du recadrage de la task-115 :

> Pour le moment mécaniquement un CPU doit pouvoir réagir en [Reaction] ou [Action], ensuite
> quelle décision il prend ce fera avec le plan de jeu et les différentes simulations.

puis :

> Il est important de distinguer 2 choses dans le code. Les mécaniques de jeu, la prise de
> décision de l'IA : ces 2 choses doivent être découplées et balisées.

**Ce que la mesure du jour dit de la frontière** (2026-09-14, `main` `ff091e7a`) :

- `Game/Decision/` porte quatorze dossiers (`Choice`, `Location`, `MainPhase`, `Mode`, `Mulligan`,
  `OptionalCost`, `OrderTriggers`, `Payment`, `Playbook`, `Predict`, `Reaction`, `Scoring`,
  `Showdown`, `Target`) et **aucun** de ses fichiers n'importe `Boardgame`, `Player`, `Zone`,
  `Battlefield` ni `CardInstance` ;
- dans `Game/` hors `Decision/`, **un seul** fichier importe `Game\Decision\` :
  `Game/Action/PerformMulligan.php`, pour `MulliganDecision` — une VALEUR (les positions écartées),
  que l'action vérifie et refuse plutôt que d'ajuster (`MulliganPolicyViolationException`) ;
- `Service/GameSetup/` est le point de rencontre : dix-neuf fichiers y importent `Game\Decision\`
  (`RiftboundAdvanceSession`, `RiftboundSeatPolicyResolver`, `ResolvedSeatProfile`, les fabriques
  `MulliganViewFactory` / `ReactionViewFactory` / `MainPhaseViewFactory`, les actions de siège).

La frontière existe donc par la structure ; ce qui manquait est qu'elle soit DITE et TENUE.

## Origine

Messages de Raulnet dans la session du 2026-09-14 ; ADR rédigé le jour même, doctrine posée au
présent dans `.agent/ai.md` et `.agent/moteur.md` par le commit qui porte cet ADR.
