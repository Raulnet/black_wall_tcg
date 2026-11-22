# ADR 0310 — Une réponse One Piece qui range des cartes est décrite par l'offre et vérifiée par le moteur, jamais énumérée

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet ([ADR 0301](0301-l-ordre-de-plusieurs-cartes-one-piece-se-donne-dans-un-seul-panneau-valide-une-fois.md)) ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.17-les-demandes-d-ordre-et-le-combat-de-zoro.md`

## Contexte

L'ADR 0301 a tranché qu'un ordre de plusieurs cartes se donne dans un seul panneau validé une fois, et qu'en lecture de
Fable le moteur vérifie la réponse au lieu d'énumérer chaque permutation. Le moteur en Draft offrait jusque-là une action
par permutation (`place_in_order`, 120 réponses pour cinq cartes) et, depuis l'ADR 0302, une action `choose_target` par
ordre de sélection (182 réponses mesurées pour une défausse de deux cartes parmi quatorze). Toute la boucle — l'offre, le
jugement, le fait, le rejeu, la politique d'un siège CPU — supposait une liste complète d'identifiants.

## Décision

Une réponse dont l'ordre fait partie du choix est une **réponse vérifiée** (`Game/Request/Arrangement`) : l'offre la
**décrit** une fois — son genre, les cartes candidates, les tailles permises (au moins une carte), et si chaque carte va
au-dessus ou au-dessous d'un deck —, le siège **compose** l'identifiant de sa réponse dans la grammaire ordinaire des
actions, et le moteur le **juge** sans énumérer.

## Conséquences

- **L'offre** porte, à côté de ses actions énumérées, la liste `arrangements` (`Offer::toArray()`, toujours présente) ;
  un genre n'est jamais offert à la fois énuméré et vérifié ; « Ne rien choisir » reste une action énumérée.
- **La réponse** a la forme de tout identifiant : `{genre}:{carte},{carte},…` dans l'ordre choisi, et, quand chaque
  carte va au-dessus ou au-dessous, `={k}` — les k premières vont au-dessus, la première étant la carte du dessus, les
  autres au-dessous, la dernière étant la carte du dessous.
- **Le jugement** (`Arrangement::judge()`) : le genre, des cartes parmi les candidates, chacune une fois, une taille
  permise, `k` de 0 à la taille exactement quand la réponse place dessus ou dessous ; acceptée, elle devient une action
  légale comme une autre.
- **Le fait** est inchangé : `respond_to_effect`, ses cartes dans l'ordre final, l'identifiant dans `answers` ; le `k`
  est son option `top{k}`. **Le rejeu** rejuge l'identifiant contre la réponse vérifiée de l'état où il a été
  enregistré : mêmes octets.
- **Une politique** qui tire au hasard compose sa réponse sans énumérer (`Game/Policy/ArrangedAnswer`) : une taille
  tirée, puis les cartes une à une parmi celles qui restent, puis `k` ; tout vient de sa chance propre, donc la même
  graine rend la même réponse. Une réponse vérifiée pèse une entrée de l'offre pour `random_legal:action`.
- **La règle et le sélecteur jugent la même chose** : `Resolve/Pick::allows()` vérifie une désignation sans l'énumérer,
  si bien que l'applicateur et l'offre ne peuvent pas diverger.
- **La mesure** compte une réponse vérifiée comme une entrée de son offre et dit, par genre, combien d'offres en ont
  décrit une.
- L'écran (E6) rend le panneau de l'ADR 0301 depuis cette description ; rien de l'écran n'est écrit ici.

## Corps

Une réponse dont l'ordre fait partie du choix — placer des cartes dans un ordre choisi (`place_in_order`, `3.1.7`),
défausser plusieurs cartes dans l'ordre de leur sélection (ADR 0302), placer chaque carte au-dessus ou au-dessous du deck
dans l'ordre de son choix (ADR 0277, 0280, 0308) — est décrite par l'offre et vérifiée par le moteur, jamais énumérée.
L'offre dit les cartes candidates, les tailles permises et si chaque carte va au-dessus ou au-dessous ; le siège compose
l'identifiant de sa réponse ; le moteur vérifie le genre, les cartes, chacune une fois, la taille et le nombre de cartes
placées au-dessus. Le fait enregistré reste l'ordre final, et le rejeu juge de nouveau la réponse contre l'état où elle a
été donnée.

## Origine

Rédigé pour la fiche 3.6.17 (`docs/tasks/one-piece/E5-moteur/3.6.17-les-demandes-d-ordre-et-le-combat-de-zoro.md`),
sans texte antérieur à recopier ; la doctrine courante est dans `src/Plugin/OnePieceCardGame/document/engine/README.md`
(`#reponse-verifiee`).
