# ADR 0426 — Le journal One Piece sert ses six dernières lignes et le reste à la demande, quand le joueur remonte

**Date** : 2026-11-26
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.6.2-le-journal-qui-defile.md`

## Contexte

Le journal du plateau défile depuis la E6/4.6.2, mais le serveur ne sert que les six dernières lignes
(`OnePieceJournal::LIMIT`) : une page rechargée perd tout ce qui précède. Servir tout le journal à chaque lecture de
l'état ferait relire tous les snapshots de la partie.

## Décision

Mot pour mot : « Le serveur sert les 6 dernières lignes mais renvoie le reste en lazy loading si le joueur scroll en
remontant le journal. »

## Conséquences

- L'état continue de servir six lignes ; les lignes plus anciennes se demandent par page, quand le joueur atteint le
  haut de la liste.
- À cadrer : une fiche moteur (la lecture paginée du journal, sa route ou son paramètre) et une fiche d'écran (le
  chargement au défilement, la position gardée quand des lignes s'ajoutent en haut).
- Le plafond de 500 lignes de l'épreuve et le bouton « ↓ N nouveaux » ne changent pas.
