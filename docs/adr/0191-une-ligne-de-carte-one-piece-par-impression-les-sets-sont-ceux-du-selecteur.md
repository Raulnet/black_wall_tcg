# ADR 0191 — Une ligne de carte One Piece par impression ; les Sets sont ceux du sélecteur

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Raulnet (« *On a un souci au niveau des SET […] les set sont normalement rangés par OP\* (pour OnePiece n°\*), EB\* (ExtraBooster) et PRB-\* (Premium Booster) le nom des set devrait être repris depuis le sélecteur. Exemple "Booster-AVENTURE SUR L'ÎLE DE DIEU- [OP15-EB04]" devrait contenir 196 cartes* ») — rédigé par Fable, qui choisit le moyen
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/3.1.1-une-ligne-par-impression-et-les-sets-du-selecteur.md`

## Contexte

E1 importait une ligne `card` par **numéro** de carte (1 647), rattachée au Set de son impression de base ; les 2 419
impressions ne vivaient que dans le corpus normalisé. Le Set `OP15-EB04` montrait donc 149 cartes là où la liste
officielle en montre 196. Le nom d'un Set perdait le préfixe du sélecteur (`BOOSTER`, `DECK POUR DÉBUTANT`…), et la
liste sortait dans l'ordre des identifiants de série : les decks de démarrage, nommés par leur couleur, en tête.
Riftbound, lui, porte une ligne par impression (1 409 lignes pour 1 103 noms).

## Décision

- Une ligne `card` par **impression**, dans le Set de cette impression, avec son image et sa rareté ; `cardNumber`
  reste le numéro de la carte, partagé par ses impressions. C'est le moyen retenu par Fable pour que le Set contienne
  ce que la liste officielle y montre, aligné sur Riftbound.
- Le nom d'un Set est le libellé entier du sélecteur de la liste officielle.
- Les Sets se rangent par famille (`OP`, `EB`, `PRB`, `ST`, promo, autres produits) puis par numéro croissant.

## Conséquences

- La base porte 2 419 lignes One Piece pour 1 647 numéros ; le miroir d'images porte une image par impression.
- Tout ce qui raisonne « par carte » (limite d'exemplaires, légalité) raisonne par `cardNumber`, pas par ligne : à
  tenir en E2.
- ⚖️ E1-9 (l'impression de référence d'une carte) ne décide plus du Set d'une ligne, seulement du texte de référence.

## Origine

Conversation du 2026-11-15, après la fermeture de E1.
