# ADR 0918 — Une combo se classe par la value qu'elle creuse, et deux cartes du même tour en font une

**Date** : 2026-12-26
**Statut** : acceptée ; amende le point 10 de l'[ADR 0913](0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md) et le point 2 de l'[ADR 0914](0914-une-suite-de-combo-ecrit-le-tour-entier-et-les-suites-du-graphe-ont-la-meme-limite-que-les-autres.md)
**Décideur** : Raulnet (sept réponses du 2026-12-26, une question à la fois) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E15-siege-mcts/1.2-le-contrat-des-combos.md`](../tasks/cyberpunk/E15-siege-mcts/1.2-le-contrat-des-combos.md)

## Contexte

Le contrat des combos, corrigé sur l'ADR 0916, gardait les 100 combos les plus JOUÉES par siège, famille et longueur, retenait dans une partie la première fois où une combo est jouée, et refusait deux cartes liées jouées au même tour. Raulnet a relu une par une les cinq lectures que l'écart avait amenées.

## Décision

Les 100 combos gardées sont celles qui ont le plus de value : la value d'une combo est l'écart qu'elle creuse entre celui qui la joue et son adversaire, additionné sur la campagne ; dans une partie, on retient la fois où elle en génère le plus. Deux cartes liées jouées au même tour font une combo.

## Conséquences

1. **Deux cartes liées jouées au même tour font la même combo** qu'à un, deux ou trois tours d'écart : l'écart vaut alors 0, et la clef les écrit dans l'ordre où elles ont été jouées.
2. **Dans une partie, la fois retenue est celle où la combo génère le plus de value**, et non la première.
3. **La value d'une combo est un seul nombre, l'écart creusé** : ce que gagne celui qui la joue, moins ce que gagne son adversaire, sur les tours de la combo, lu dans les values d'E16 des deux joueurs.
4. **Les 100 gardées sont celles dont le total sur la campagne est le plus grand**, et non les plus jouées : une combo monte si elle est à la fois forte et jouée souvent. Chaque ligne publie sa moyenne par partie et son nombre de parties. Aucun seuil.
5. **Les quatre mesures couvrent toute la fenêtre**, de la première carte à la dernière, tours sautés compris : la même fenêtre que la value.
6. **Les candidates hors du graphe suivent les mêmes règles** : écart libre, même tour compris, classées par la value qu'elles creusent, 100 par siège. Une candidate qui creuse autant qu'une combo du graphe est un lien que le graphe ignore.
7. **Chaque ligne publie un seul écart**, de la première carte à la dernière.
8. **Le tour moyen de départ** (ADR 0909) est celui de la fois retenue *(lecture de Fable)*.
9. **Ce que le moteur peut chiffrer au moment de couper reste à écrire** *(remarque de Fable)* : les pourcentages d'E16 se calculent à la lecture, et celui de la Power demande la moyenne du pool d'un scénario, que le moteur ne connaît pas quand une campagne finit. Le contrat dit comment l'écart se chiffre sans elle, ou le demande à Raulnet.

## Corps

Le 2026-12-26, Raulnet : « donne moi ces cinq lectures une par une ». La réponse à chacune est le libellé de l'option choisie, ou son texte quand il a écrit le sien.

| # | Question | Réponse de Raulnet |
|---|---|---|
| 6 | Deux cartes liées jouées au même tour font-elles une combo ? | « Oui, le même tour compte aussi » |
| 7 | Une partie compte une combo une seule fois : laquelle de ses fois donne son tour de départ, son écart et ses mesures ? | « On compte la fois ou le combos génère le plus de value et les 100 combo seront forcement les 100 combo qui on eu le plus de value (sois gagner le plus de value sois retirer le plus de value à l'adversaire) » |
| 7 bis | Comment la value d'une combo se chiffre-t-elle ? | « Un seul nombre : l'écart creusé » |
| 7 ter | Les 100 combos qui ont le plus de value : classées sur quoi ? | « Le total sur la campagne » |
| 8 | Quand un tour est sauté entre deux cartes, ce qui s'y passe compte-t-il dans les quatre mesures ? | « Oui, toute la fenêtre » |
| 9 | Les candidates suivent-elles les mêmes règles que les combos ? | « Oui, les mêmes règles » |
| 10 | Un seul écart, de la première carte à la dernière, ou un par paire ? | « Un seul, début à fin » |

## Origine

Rédigé le 2026-12-26 depuis la conversation, sans texte antérieur à recopier.
