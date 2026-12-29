# ADR 0954 — Une Unit de Power 0 posée en leurre est un counter qui prend du tempo ; le tempo est un KPI mesuré contre le plan de jeu, par le moteur de découverte

**Date** : 2026-12-30
**Statut** : acceptée ; complète l'[ADR 0945](0945-un-counter-stoppe-ou-reduit-un-kpi-de-l-adversaire-il-defend-attaque-ou-controle-et-un-play-relatif-reste-hors-du-livre.md) et précise la lecture 5 de l'[ADR 0946](0946-les-seize-lectures-du-contrat-d-un-counter-sont-validees.md)
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/README.md`](../tasks/cyberpunk/E17-playbook/README.md)

## Contexte

La fiche E17/2.10 laisse sans counter le retrait d'une Unit de Power 0. Raulnet y a répondu par un exemple où une telle Unit est un counter, puis a dit ce qu'elle prend, et comment cela se mesure. Le tempo n'avait jusque-là qu'une lecture : la Power qu'une interdiction a empêchée d'attaquer.

## Décision

- **Une Unit de Power 0 posée devant une grosse Unit est un counter.** Face à une carte comme *Les Élémens* (« Bottom-deck a Rival's lowest-power Unit »), c'est elle qui part, et la grosse Unit est préservée.
- **Ce qu'elle prend à l'adversaire est du tempo** : il est obligé d'utiliser des ressources pour éliminer la petite Unit avant la grosse, et il ne les a plus pour poursuivre son plan de jeu.
- **Le tempo est un KPI qui se mesure contre le plan de jeu** : il faut simuler les plays du plan ; plus un siège est rapide sur ce plan, plus il a de tempo, plus il est ralenti, plus il en perd.
- **Il se mesurera dans le moteur de découverte (E20).**

## Conséquences

- **Le tempo relevé par la fiche 2.9 est une lecture partielle** : la Power qu'une interdiction a empêchée d'attaquer. Le nombre reste juste pour ce qu'il compte ; il ne dit pas le ralentissement sur un plan, et ne voit pas le leurre.
- **Rien ne change dans E17.** Le leurre n'est pas relevé ; aucune fiche n'est ouverte.
- **E18 fournit le plan de jeu et le relevé de son parcours ; E20 en tire la cadence de référence et l'écart d'une partie à cette cadence.** Le cadrage d'E20 reprend la mesure du tempo, et ce que devient le nombre de la 2.9.
- **Pour le livre de croyance (E19)** : qu'un adversaire bleu puisse avoir *Les Élémens* en main est une croyance qui rend le leurre pertinent.

## Corps

Raulnet, 2026-12-30 :

> « Example de counter avec une Unit 0, Mon adversaire joue Bleu il a des Cartes "les élémens", j'ai une grosse unit sur le board, je joue une unit à 0 de power pour Counter çà carte "Les élémens" ainsi ma Grosse unit est préservé »

> « Ce que fait perdre l'unit 0, c'est du tempo à l'adversaire. CAD qu'il est obliger d'utiliser des resource pour eliminer une petite unité avant la grosse. Et ce csont des ressource qu'il n'as plus pour poursuivre sont plan de jeux "TEMPO" »

> « Pour mesurer le "TEMPO" (c'est kpi) il faut simuler le coup du plan de jeux, et plus on est rapide sur ce plan de jeux plus on a du tempo, plus on est ralenti plus on perd du tempo »

> « Je pense que le tempo, va se mesurer dans le moteur de decouverte E20 »

## Origine

Rédigé le 2026-12-30 depuis la conversation. La décision est celle des quatre phrases de Raulnet. Fable avait proposé de mesurer le leurre par la Power préservée, puis par ce que l'adversaire a payé : Raulnet a écarté les deux. Le partage entre E18 et E20 dans les conséquences est une lecture de Fable.
