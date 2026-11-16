# ADR 0224 — Le moteur One Piece n'enregistre pas un mouvement de DON!! : le fait enregistré est le jeu avec son paiement

**Date** : 2026-11-17
**Statut** : acceptée
**Décideur** : Raulnet (à l'ouverture de E5 en Draft, [ADR 0223](0223-le-moteur-one-piece-commence-en-draft-sur-les-decks-en-place-pendant-que-l-ast-se-termine.md), avant tout snapshot)
**Task** : `docs/tasks/one-piece/ROADMAP.md` (E5, à cadrer)

## Contexte

Le moteur de Riftbound a d'abord enregistré chaque geste de rune comme une décision et un état : sur une partie mesurée,
80 décisions sur 92 étaient des gestes de runes. La correction est venue après coup
([ADR 0175](0175-le-fait-enregistre-est-le-jeu-avec-son-paiement-un-geste-de-rune-n-est-une-decision-pour-personne.md)),
sur un moteur et un plateau déjà écrits. Le moteur de One Piece n'a encore ni état ni snapshot : la règle se pose avant.

## Décision

Les mouvements de DON!! vivent dans un tampon non sauvegardé, transmis à chaque appel HTTP ; on ne sauvegarde qu'au
moment du paiement pour jouer une carte.

## Conséquences

- **Aucun snapshot, aucune ligne du journal pour un geste de DON!!** : l'état enregistré change quand une carte est
  jouée, et ce fait porte son paiement.
- **Le tampon appartient à l'appelant**, pas à la base : il voyage avec chaque appel, et le perdre ne perd rien de la
  partie.
- **Lecture de Fable, à confirmer au cadrage de E5** :
  - le serveur ne croit jamais le tampon — il le vérifie contre l'état enregistré au moment où le fait s'écrit, et un
    tampon que l'état ne permet pas est refusé comme toute action illégale ;
  - les cartes DON!! sont interchangeables : payer un coût, c'est épuiser un **nombre** de DON!! redressées de la zone
    de Coût (règlement, chapitre « Coût »), si bien que le paiement enregistré peut être ce nombre ;
  - le même principe vaut pour les autres paiements — le coût d'activation d'un effet, un Événement joué à l'étape de
    Contre — : le fait enregistré est l'activation avec son coût ;
  - **donner** une DON!! à un Leader ou à un Personnage n'est pas un paiement mais une action de phase Principale du
    règlement, qui change la puissance : dire si elle passe par le tampon et s'écrit avec le fait suivant (une attaque,
    un jeu, la fin de la phase), ou si elle est un fait à elle, est le premier ⚖️ du cadrage ;
  - un siège CPU ne « décide » jamais un geste de DON!! : il décide un jeu, avec son paiement.

## Corps

Raulnet, 2026-11-17 :

> On a dejà le design du boardgame pour jouer les partie. Important avant de créer le snapshot, ne pas faire la même
> erreur que Riftbound, sauvegarder tout les movement des rune / Don! Le plus simple je pense c'est de garder les move
> des Don: dans un tampon non sauvegarder transmis à chaque call Http, Et on ne sauvegarde que au moment du paiement
> pour jouer une carte

## Origine

Dit en conversation ; consigné en ADR seul.
