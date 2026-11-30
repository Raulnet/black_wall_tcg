# ADR 0479 — Défausser N cartes de sa main par un effet se désigne dans la fenêtre de défausse (One Piece)

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.16-les-demandes-d-effet-a-l-ecran-cibler-ne-rien-choisir-oui-ou-non-choisir-une-option.md`

## Contexte

Quand un effet fait défausser N cartes de sa main (Sanji), la E6/4.16 pose la demande dans la main elle-même : les candidates encadrées, « Confirm » dans la Demande. C'est la forme de « choisir une carte dans sa main », parce que le serveur sert la même demande `target` dans les deux cas et que l'écran ne lit pas le verbe de l'effet. L'épreuve `op-anim-kit` montre pour ce cas une fenêtre, « Défaussez N cartes » (`discardFromHand`).

La question posée (question 1 de la fiche) : A — dans la main, comme écrit ; B — la fenêtre de l'épreuve, ce qui demande que la demande servie dise qu'elle défausse.

## Décision

Raulnet, le 2026-11-30 : « B ».

## Conséquences

- Une demande d'effet qui fait défausser des cartes de la main du joueur se joue dans la fenêtre de défausse de l'épreuve, pas dans la main.
- Le serveur dit, avec la demande, qu'elle défausse : une task E5 sert le verbe de l'instruction avec `awaiting`. L'écran ne le déduit pas (le JS rend et envoie, il ne décide rien).
- Une task E6 pose ensuite la fenêtre sur cette demande ; d'ici là, la forme écrite par la 4.16 (dans la main) reste celle que le joueur voit.
- « Choisir une carte dans sa main » sans défausse garde sa forme dans la main.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
