# ADR 0835 — Le journal Cyberpunk sert les pas imposés, comme One Piece

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-14, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.24.2-le-journal-suit-one-piece-refus-pas-imposes-nom-du-joueur.md`

## Contexte

Le journal du plateau Cyberpunk prend les spécifications de celui de One Piece (ADR 0832). La fiche E9/5.24.1 a relevé trois points où One Piece contredit une décision prise pour Cyberpunk et a gardé le comportement Cyberpunk en attendant.

## Décision

Comme One Piece : le serveur sert les pas imposés dans le journal de Cyberpunk, masqués par siège ; ils restent au rechargement.

## Conséquences

- Remplace l'ADR 0823 (les pas imposés tirés de la projection).
- La manière dont One Piece les sert sans en faire des décisions consignées se relève d'abord ; le Core ne reçoit pas de pas imposé dans `session_decisions` sans décision.

## Corps

La question posée par Fable :

> « Journal (5.24.1), question 2 sur 3 — les pas imposés (pioche, mélange). Dans One Piece, le serveur les écrit dans le journal : ils restent quand on recharge la page. Pour Cyberpunk tu as décidé aujourd'hui qu'ils viennent de la projection : la ligne « Pioche 1 » n'existe que dans la page qui a vu passer le pas, et disparaît au rechargement. Tu as ensuite demandé les mêmes spécifications que One Piece. Que fait-on ? »

Les réponses proposées : « Comme One Piece : servis par le journal », « Garder la projection (en place) ».

La réponse de Raulnet :

> « Comme One Piece : servis par le journal »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.
