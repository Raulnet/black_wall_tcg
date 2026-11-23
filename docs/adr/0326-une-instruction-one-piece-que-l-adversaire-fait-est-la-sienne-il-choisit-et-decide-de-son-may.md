# ADR 0326 — Une instruction One Piece que l'adversaire fait est la sienne : il choisit ce qu'elle désigne et décide de son « may »

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (le cadrage tranche d'avance qu'une capacité se lit par sa règle, et la
FAQ officielle avant une question) ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.19-le-corpus-entier-deuxieme-lot.md`

## Contexte

Cinquante-sept cartes du corpus impriment une instruction dont l'`actor` est l'adversaire du joueur de l'effet : « Your
opponent trashes 1 card from their hand », « your opponent returns 1 of their active Characters to the owner's hand »,
« Your opponent places 2 cards from their hand at the bottom of their deck in any order », « Your opponent may trash 3
cards from their hand ». Le moteur en Draft les sautait (« acteur d'une instruction »). `8.4.4.3` désigne le joueur de
l'effet « quand il n'y a aucune instruction spécifique dans le texte concernant le choix » ; le texte, ici, en nomme un
autre. La FAQ officielle répond pour le « may » : « The opponent of the player who activated this [Trigger] chooses
whether to trash 3 cards from their own hand or do nothing » (`qa_op17`, `OP17-117`), et pour le choix fait dans la main
de l'autre joueur : « Your opponent is to choose a card without seeing the faces of the cards in your hand » (`qa_op01`,
`OP01-038`).

## Décision

- **L'instruction est celle de l'adversaire** : elle se lit et s'applique comme la même instruction faite par lui,
  chaque propriétaire de son sélecteur et de ses zones lu de son côté (« their » est le sien, « your » celui du joueur
  de l'effet).
- **C'est lui qui répond** : à la demande `target` de ce qu'elle désigne (les cartes de sa main, ses Personnages,
  l'ordre des cartes qu'il range, `3.1.7`) et à la demande `choice` de son « may ».
- **Son « si » reste celui de l'effet** : la condition se lit pour le joueur de l'effet (`4.10.1`), comme avant, et ce
  qu'elle désigne reste dans la résolution de l'effet pour l'anaphore qui suit.

## Conséquences

- Le vérificateur d'état n'exige plus qu'une question d'effet aille au joueur de l'effet : l'état seul ne dit pas qui
  fait l'instruction en cours.
- La politique par défaut répond à ces demandes comme à toute autre : elle reçoit l'offre du siège interrogé.
- « Your opponent adds 1 card from the top of their Life cards to their hand » garde sa forme sans choix (la carte du
  dessus, `3.10.2`).
- Un autre `actor` — un pronom, une carte qui « can also attack », le joueur de l'effet lui-même — reste un manque,
  nommé par sa catégorie.

## Corps

Quand une instruction nomme l'adversaire pour la faire, c'est lui qui la fait : il choisit ce qu'elle désigne et décide
d'un « peut » qu'elle porte, comme le dit la FAQ officielle, et ses demandes lui sont posées. La condition de
l'instruction se lit toujours pour le joueur de l'effet.

## Origine

Rédigé pour la fiche 3.6.19, sur `8.4.4.3` et la FAQ officielle (`qa_op17`, `qa_op01`) ; la doctrine courante est dans
`src/Plugin/OnePieceCardGame/document/engine/README.md` (`#acteur`).
