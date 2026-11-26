# ADR 0429 — Le sixième Personnage One Piece est montré dans le panneau aux deux joueurs pendant qu'on demande la défausse

**Date** : 2026-11-26
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.11-jouer-un-lieu-et-le-sixieme-personnage-a-l-ecran.md`

## Contexte

Un sixième Personnage s'écrit en deux rangs (E5/4.18) : le paiement, la carte restant dans la main sous la demande
`discard_character`, puis la défausse et la pose. Entre les deux, la E6/4.11 garde la carte levée dans la main du
joueur ; l'adversaire la voit encore de dos, alors que son journal la nomme déjà.

## Décision

Mot pour mot : « La carte est dans le panel et le panel demande à trash une carte avant de la poser, l'adversaire voit
la carte jouée dans le panel. »

## Conséquences

- Entre le paiement et la défausse, la carte jouée est montrée dans le panneau « En jeu », de face, **aux deux
  joueurs** ; la Demande du panneau dit de défausser un Personnage avant de la poser
  ([ADR 0420](0420-une-carte-one-piece-qui-demande-une-action-quand-elle-est-jouee-se-traite-dans-le-panneau.md)).
- Côté moteur : la projection de l'adversaire doit servir cette carte par son identité dès le rang du paiement
  (`OnePieceHiddenCards` la cache aujourd'hui) — une fiche moteur, puis la reprise de l'écran de la 4.11.
- Le journal, qui la nomme dès le paiement, ne change pas.
