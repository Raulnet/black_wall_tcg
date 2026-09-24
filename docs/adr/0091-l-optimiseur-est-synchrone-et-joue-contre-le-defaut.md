# ADR 0091 — L'optimiseur est synchrone, joue contre le défaut du plugin, trie au taux de victoire seul

**Date** : 2026-08-26
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1, n°2 et n°3 de la task-36)
**Task** : `docs/tasks/task-36-poids-mesures-optimiseur.md`

## Contexte

L'algorithme de `.agent/ai.md` prévoyait Messenger, un tournoi entre individus et une aptitude non précisée.

## Décision

Trois écarts nommés : pas de Messenger (option A), chaque individu joue contre le profil par défaut du plugin, taux de victoire seul (option A) ; un simulateur SANS BASE à côté de `game:measure` (option A).

## Conséquences

- Messenger se débloque le jour où un run dépasse une session de travail.
- Un round-robin entre individus serait une seconde aptitude, pas un remplacement.
- La longueur des parties est publiée à côté et ne pèse dans aucun tri.
- Le simulateur renonce aux snapshots et au journal, donc ne remplace pas la mesure.
- `--mutation` décide de ce que la recherche peut atteindre : un pas trop court ne franchit jamais zéro.

## Corps

**ÉTAT — il EXISTE et il est SYNCHRONE** (`docs/tasks/task-36-poids-mesures-optimiseur.md`).
`riftbound:ai:optimize` écrit un `OptimizerRun`, sa courbe (`heuristic_snapshots`) et un `AiProfile`
dont chaque poids porte `provenance: measured` — le premier du dépôt. Les sept points de
l'algorithme ci-dessous sont écrits, à **trois écarts près**, tous nommés :

- **Messenger n'est PAS là** (⚖️ n°2 de la task-36, option A) : un run par défaut coûte 576 parties,
  soit ~3,5 min, c'est-à-dire une commande qu'on lance et qu'on regarde. **Ce qui le débloque est un
  chiffre** — le jour où un run dépassera une session de travail. Une infrastructure sans mesure de
  son besoin est ce que ce dossier refuse partout ailleurs ;
- **le point 2 dit « chaque individu contre les autres » et ce n'est PAS ce qui est écrit** : chaque
  individu joue contre le **profil par défaut du plugin**, jamais contre ses pairs. Un tournoi entre
  individus aurait répondu par un classement relatif dont rien ne dirait s'il vaut mieux que l'aveu ;
  le jour où un round-robin arrivera, ce sera une seconde aptitude et non un remplacement ;
- **le point 3 est le taux de victoire SEUL** (⚖️ n°3, option A). La longueur est mesurée et publiée
  à côté (`heuristic_snapshots.average_turns`), et elle ne pèse dans **aucun** tri : « une victoire
  plus courte vaut mieux » est une opinion que rien n'a mesurée.

**Ce qui fait jouer les individus est un simulateur SANS BASE**, écrit à côté de `{jeu}:game:measure`
et non à sa place (⚖️ n°1, option A) : il traverse le **même** `advance()`, avec deux collaborateurs
d'écriture remplacés par configuration. Ce qu'il **renonce** à savoir est ce qui l'empêche de
remplacer la mesure — aucun snapshot, aucun journal, donc aucune des colonnes que `game:measure` en
tire.

**⚠️ `--mutation` DÉCIDE DE CE QUE LA RECHERCHE PEUT ATTEINDRE.** La population part d'`uniform`
(poids à +1), donc un pas trop court ne franchit jamais zéro et la région où un poids **négatif**
exprime « poser avant bouger » reste hors d'atteinte : une courbe plate n'y est pas un manque de
générations mais un **pas trop court**. C'est le réglage à regarder avant de conclure qu'un run n'a
rien trouvé.

## Origine

`.agent/ai.md` (lignes 151–178), au commit `d008d422` — recopié mot pour mot par la task-152 (2026-09-24), seul le
préfixe d'indentation commun a été retiré.
