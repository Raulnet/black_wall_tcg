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
- **Le tampon est au serveur, et les deux joueurs le voient** (précision de Raulnet, ci-dessous, corrigeant une première lecture de Fable qui le plaçait chez l'appelant) : il tient le paiement **en cours** — les DON!! que le joueur est en train d'engager —, il est rendu à chaque appel HTTP dans l'état servi aux deux sièges pour que l'écran l'affiche, et il n'entre ni dans un snapshot ni dans le journal. Quand le paiement est effectué, le tampon est vidé et le paiement est enregistré, avec le jeu de la carte, en un seul fait.
- **Revenir à un état enregistré perd le tampon, et c'est voulu** : les DON!! engagées mais pas encore payées ne sont plus inclinées après un retour arrière ; la partie n'en est pas changée, puisqu'aucun paiement n'avait eu lieu.
- **La demande `pay` de la spec du plateau reste** : régler un coût est bien une demande que le serveur pose ; ce qui disparaît est l'enregistrement de chaque geste, pas la demande.
- **Donner une DON!! n'est pas un paiement, c'est une action : elle est consignée dans le snapshot** (précision de Raulnet le même jour, ci-dessous). C'est une des quatre actions de phase Principale du règlement — placer une DON!! redressée sous son Leader ou un Personnage, qui en gagne de la puissance — : elle change l'état de la partie sans qu'une carte soit jouée, donc elle s'enregistre comme un fait, avec son destinataire. Le tampon ne porte que ce qui est épuisé pour **payer**.
- **Lecture de Fable, à confirmer au cadrage de E5** :
  - le grain du don : le règlement place une DON!! à la fois et en permet autant qu'on veut — un fait par appel « donner *n* DON!! à telle carte », plutôt qu'un par carte DON!!, est le ⚖️ à poser ;
  - le tampon étant un état transitoire du serveur, il lui faut un endroit hors des snapshots — un emplacement volatil de la partie, réécrit à chaque geste et sans historique ; dans le Draft, qui tourne en mémoire, c'est un champ de la partie en cours ;
  - un geste du tampon est vérifié comme toute action (on n'engage pas une DON!! qu'on n'a pas redressée), et il se défait tant que le paiement n'est pas effectué ;
  - les cartes DON!! sont interchangeables : payer un coût, c'est épuiser un **nombre** de DON!! redressées de la zone
    de Coût (règlement, chapitre « Coût »), si bien que le paiement enregistré peut être ce nombre ;
  - le même principe vaut pour les autres paiements — le coût d'activation d'un effet, un Événement joué à l'étape de
    Contre — : le fait enregistré est l'activation avec son coût ;
  - un siège CPU ne « décide » jamais un geste de DON!! : il décide un jeu, avec son paiement.

## Corps

Raulnet, 2026-11-17 :

> On a dejà le design du boardgame pour jouer les partie. Important avant de créer le snapshot, ne pas faire la même
> erreur que Riftbound, sauvegarder tout les movement des rune / Don! Le plus simple je pense c'est de garder les move
> des Don: dans un tampon non sauvegarder transmis à chaque call Http, Et on ne sauvegarde que au moment du paiement
> pour jouer une carte

Puis, à la question de Fable « le don passe par le tampon aussi ? » :

> Important donné un Don! à un charactère n'est pas un "paiement" c'est une action donc il doit être consigné dans le
> snapshot

Puis, au cadrage de E5, où Fable écrivait que le tampon restait local à l'écran et que la demande `pay` disparaissait :

> Attention, il y a un problème de comprehension, la zone tempon serre à enregister les paiement pour les afficher dasn
> le front pour les 2 joueur, une fois un paiement effectuer, ce tampon est vider et le paiement est enregister, si les
> spec prevoist une demande de pay, çà ne devrais paussé aucun soucis

Et, pour dire à quoi sert le tampon :

> Aujourd'hui pour riftbound on enregistre les exaust des rune pour pouvoir les afficher au joueur adverse, mais çà
> polus le snapshot avce des action vide. Avec le tampon, j epeu effectuer une action, la soumettre en http a
> l'adversaire sans que ceci ne soit dans le snapshot (car inutile) Si je souhaite revenir a ce point du snapshot, les
> carte Don! ne seront pas incliner, mais celà n'a aucune impacte sur la partie

## Origine

Dit en conversation ; consigné en ADR seul.
