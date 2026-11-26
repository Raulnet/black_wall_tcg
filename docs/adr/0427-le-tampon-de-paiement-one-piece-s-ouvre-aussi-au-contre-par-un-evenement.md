# ADR 0427 — Le tampon de paiement One Piece s'ouvre aussi au contre par un Événement

**Date** : 2026-11-26
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.25-jouer-un-evenement-contrer-par-un-evenement-leurs-mouvements-et-leurs-lignes.md`

## Contexte

Le tampon de paiement d'un humain (E5/4.11) ne s'ouvre que pour le geste `play_card`. Un contre par un Événement à
coût est refusé `payment_not_served` : un humain ne peut pas contrer ainsi, alors que le CPU le fait. L'autre choix
était d'attendre les fiches du second temps qui traitent les coûts d'effet.

## Décision

Raulnet retient que **le tampon s'ouvre aussi au contre** par un Événement.

## Conséquences

- Une fiche moteur ouvre le paiement au fait `counter` d'un Événement, par les deux chemins de l'
  [ADR 0424](0424-une-carte-one-piece-se-paie-par-deux-chemins-incliner-ses-don-puis-jouer-ou-jouer-puis-payer-dans-le-panneau.md).
- L'écran allume alors l'Événement `[Contre]` offert pendant la demande `counter` ; d'ici là il reste éteint (E6/4.19).
- Les coûts d'effet autres (`[Principale]` à coût propre, `[Activation]`) restent aux fiches du second temps.
