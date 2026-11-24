# ADR 0373 — La carte en cours de paiement One Piece reste cachée à l'adversaire jusqu'au paiement

**Date** : 2026-11-25
**Statut** : acceptée
**Décideur** : Raulnet, en conversation (« lecture B pour le tampon ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.11-le-tampon-de-paiement-d-un-humain.md`

## Contexte

Le tampon de paiement d'un humain est servi dans la projection aux deux sièges et au spectateur (ADR 0224, ADR 0363),
sous la clef `payment`. La règle fait révéler la carte, puis payer ; mais un paiement abandonné ne laisse aucun fait.
Deux lectures étaient posées dans la fiche E5/4.11 :

- **Lecture A** : `payment.for.card` nomme la carte en clair aux deux sièges dès l'ouverture ; un joueur qui abandonne
  a montré sa carte.
- **Lecture B** : l'adversaire la voit par son nom de place jusqu'au paiement ; il ne voit que les DON!! engagées et le
  montant dû.

## Décision

**Lecture B.** Pendant un paiement, la carte que le joueur paie reste cachée à l'adversaire et au spectateur : ils la
lisent par son nom de place dans la main, comme toute carte cachée. Ils voient les DON!! engagées et le montant dû.
La carte devient publique au rang du fait payé.

## Conséquences

- `payment.for.card` est masqué comme une carte de la main : son identité pour le siège qui paie, son nom de place pour
  les autres lecteurs.
- Un paiement abandonné ne révèle rien.
- Le montant dû reste public : l'adversaire connaît le coût de la carte tentée, pas son nom.

## Corps

Lecture B pour le tampon.

## Origine

Décision de Raulnet du 2026-11-25, en conversation, sur la question posée dans la fiche E5/4.11 (« la carte en cours de
paiement, vue par l'adversaire »), en validant « jouer un Personnage ».
