# ADR 0174 — Le balayage terminal a un budget de copies par décision, dit dans la trace

**Date** : 2026-11-11
**Statut** : acceptée
**Décideur** : Raulnet (« *On prend tes recommandations et le budget copies. Important on doit noter dans les logs si le
budget copies est atteint, pour pouvoir améliorer le modèle* ») — rédigé par Fable
**Task** : `docs/tasks/phase-3/E3-evaluateur/3.5.1-le-balayage-deduplique-ses-etats-et-porte-un-budget-de-copies.md`

## Contexte

La 3.7 a fait jouer la chaîne sur une partie entière pour la première fois (`chain:uniform` contre `deck_plan`,
Azir / Viktor). La première partie a tourné **14 h 30** sans finir : au rang 449, tour 18, le siège chaîne à 0 point
contre 7, **un seul pas a duré 8 h 54**, et le suivant tournait encore 5 h 30 plus tard. L'adversaire étant à un point de
la victoire, la porte 2 était active à chaque décision, et le balayage adverse de `TerminalSweep` (3.5) explorait toutes
les suites d'actions qui touchent un champ tant que son budget de runes, de cartes et d'unités prêtes n'était pas
épuisé. Ce balayage est **fini** (le budget décroît strictement) mais **combinatoire** : deux ordres des mêmes actions
sont deux branches, et dix actions indépendantes font des millions de suites.

Le cadrage (guideline §7.1, RFT-IA-007, ⚖️ E3-8) posait que « N(s) ≤ 1 » voulait dire « la fin est proche, donc l'arbre
est petit », et interdisait toute borne en nœuds : « *borné par le but et par le budget du tour, jamais par un nombre
de nœuds, et répond trouvé ou non trouvé, jamais « interrompu »* ». C'est faux dès qu'un adversaire campe à un point de
la victoire avec un plateau fourni pendant plusieurs tours.

Ce que le jeu réel impose : une partie se joue en **Bo1 sur 30 minutes ou Bo3 sur 50 minutes** dans la plupart des
cas, et le règlement de tournoi sanctionne le jeu lent (règlement de tournoi 604.2.a, 703.2 ; 703.2.c : *intentionally
stalling to gain an advantage is cheating*). Un joueur qui marque un point et attend la fin du chrono a gagné : un pas
de plusieurs heures n'a aucun sens, ni pour le coach, ni pour le CPU.

Raulnet a proposé un **temps de réflexion borné par pas** (« *une minute, puis tu décides avec ce que tu as vu* »).
Fable a objecté que le temps mural casse le déterminisme — la même graine jouerait deux coups différents selon la charge
du processeur, et le test par source de la 3.3 interdit déjà à l'arbitre de lire l'heure — et a proposé l'équivalent
déterministe : un budget compté en **copies jouées**.

## Décision

1. **Le balayage déduplique les états atteints.** Deux suites d'actions qui mènent au même plateau sont une seule
   branche : un état déjà visité dans le même balayage ferme la branche qui y arrive. Ce n'est pas une borne, c'est une
   égalité.
2. **Le but de la porte 2 est restreint au lieu qui peut scorer** : n'entrent dans l'arbre adverse que les actions qui
   touchent un champ de bataille où l'adversaire peut prendre son point, jamais les gestes qui n'y mènent pas.
3. **Chaque décision de la chaîne a un budget de copies**, compté par l'arbitre sur toute la construction de la vue
   (balayages des portes 1 et 2, parade, rejeu de la porte 3), **jamais en temps mural** : l'arbitre ne lit toujours
   pas l'heure. Quand le budget est atteint, le balayage rend `not_found` avec la raison `search_budget_exhausted`, et
   la chaîne **décide avec ce qu'elle a vu**. C'est la troisième réponse que RFT-IA-007 interdisait : cet ADR
   l'amende. Un `not_found` par budget n'est jamais un `found`, et il ne bloque rien.
4. **Le budget atteint se NOTE, partout où on peut l'améliorer** : dans la trace de la décision
   (`detail.chain`, le résultat de la porte avec la raison et le compte de copies jouées), dans le journal du serveur
   (une ligne par décision qui l'atteint : session, rang, siège, porte, copies), et dans la sortie de
   `riftbound:game:measure` (le nombre de décisions qui l'ont atteint et la distribution des copies par décision). Un
   budget atteint en silence serait une décision prise sur une lecture tronquée sans que personne ne le sache ; noté,
   c'est la mesure qui dit où le modèle doit s'améliorer.
5. **La valeur du budget est une mesure, pas un choix** : elle se pose au-dessus de ce que les parties normales
   atteignent (la 3.6 a compté 6 à 18 copies par décision), elle est publiée avec sa provenance, et la 4.1 la remesure
   sur la distribution réelle. Elle vit côté arbitre, hors de `Game/Decision/Chain/` qui ne porte aucun littéral.

## Conséquences

- RFT-IA-007 se lit désormais : *le balayage terminal n'a pas de borne en temps ; il est borné par le but, par le budget
  du tour et par un budget de copies par décision ; il répond trouvé, non trouvé, ou non trouvé par budget épuisé, et
  ce dernier cas est toujours tracé.* La ligne de la guideline (`docs/guideline-ia-coach.md` §7.1 et la table des
  RFT) est à relire par Raulnet.
- ⚖️ E3-8 (ADR 0169) garde ses autres termes : copies, adversaire qui passe, porte 2 sur le plateau public, incertain,
  porte 3 qui rejoue.
- La task d'insertion **3.5.1** livre les trois mécanismes et leurs traces, avant la 4.1 qui mesure la chaîne en
  partie ; la 3.7 est livrée sans y toucher, sa ligne ⚖️ E3-1 publiant le fait tel quel.
- `game:measure` sans `--behaviour` ne change pas : le défaut `deck_plan` ne construit aucune vue.

## Corps

Voir le dossier de la task 3.5.1, section `## Mesures` (`#mesures-3-5-1`), et le dossier de la 3.7 pour la mesure
qui a révélé le défaut (`#mesures-3-7`).

## Origine

Conversation du 2026-11-11, pendant la 3.7 ; le diagnostic est lu dans la base de l'agent (session 92 : 450 snapshots,
rangs 0 à 300 en ~10 s par 50 pas, 300 à 400 en ~2 min 20 par 50 pas, 448 → 449 en 8 h 54).
