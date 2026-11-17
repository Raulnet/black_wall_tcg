# ADR 0261 — Une carte One Piece qui « ne peut pas être épuisée » ne peut ni attaquer ni bloquer

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *En gros la carte est stun jusqu'as la fin du tour adverse. Mon tour, je joue une luffy je cible une carte
adverse qui est stun, au tour de mon adversaire il ne peu activer cette carte, à la fin de sont tours la carte est libérer* ») —
rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.12-le-compte-de-noms-et-la-clause-en-deux-parties.md`

## Contexte

`OP16-032` imprime « [On Play] Up to 1 of your opponent's Characters other than [Monkey.D.Luffy] cannot be rested until
the end of your opponent's next End Phase. ». Attaquer épuise l'attaquant (`7.1.1.1`), bloquer épuise le bloqueur
(`10.1.4.1`). Deux lectures étaient possibles : seuls les effets qui épuisent sont interdits, ou tout épuisement l'est.
Le moteur en Draft laissait l'effet sauté avec la question (fiche E5/3.6.10, `#question-cannot-be-rested`).

## Décision

La carte visée est **immobilisée** (« stun ») : pendant le tour de son propriétaire, il ne peut pas l'activer. Tout ce
qui demande de l'épuiser lui est interdit — attaquer, bloquer, un coût ou un effet qui l'épuise. À la fin du tour de
l'adversaire, la carte est libérée.

## Conséquences

- L'interdiction porte sur l'état : elle prime sur l'action qui épuiserait la carte (`1.3.3`).
- Sa durée court du moment où l'effet se résout jusqu'à la fin du prochain tour de l'adversaire de celui qui l'a joué.
- La carte n'est pas épuisée par l'effet : elle garde l'état qu'elle avait.
