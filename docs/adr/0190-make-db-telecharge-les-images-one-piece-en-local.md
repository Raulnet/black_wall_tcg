# ADR 0190 — `make db` télécharge les images One Piece en local

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Raulnet (« *je n'ai pas les images des cartes dans /cards* », puis : « *Oui, comme pour riftbound il faut les télécharger en local dans un folder en gitignore* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/4.2-onepiece-game-create.md` (amendée par cette décision)

## Contexte

⚖️ E1-7 laissait `make db` importer les cartes sans télécharger d'image : une carte sans fichier local gardait
l'adresse du site officiel, supposée affichable. Elle ne l'est pas : le site répond `cross-origin-resource-policy:
same-site`, et un navigateur refuse alors l'image sur une page d'un autre site. La vérification avait été faite par
`curl`, qui ignore cet en-tête ; sur une base recréée, la grille `/cards` de One Piece n'affichait aucune image.

## Décision

Les images de One Piece se téléchargent en local, comme celles de Riftbound, dans
`public/images/game/one_piece/cards/` (ignoré par git). `make db` appelle `onepiece-game-create` avec
`--with-images` : seules les images absentes du disque sont demandées.

## Conséquences

- Le premier `make db` d'un poste paie le téléchargement du corpus (environ 39 minutes, une requête par seconde) ;
  les suivants ne font aucune requête.
- `onepiece:game:create` sans option ne demande toujours rien : `db-test` et `db-e2e` ne changent pas.
- Une adresse du site officiel dans `card.img_url` désigne une image que l'écran ne peut pas montrer.

## Origine

Conversation du 2026-11-15, après la fermeture de E1.
