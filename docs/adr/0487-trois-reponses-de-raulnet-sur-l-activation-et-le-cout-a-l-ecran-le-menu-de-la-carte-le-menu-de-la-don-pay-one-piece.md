# ADR 0487 — Trois réponses de Raulnet sur l'activation et le coût à l'écran : le menu de la carte, le menu de la DON!!, « Pay ①? » (One Piece)

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : fiche `4.18` de `docs/tasks/one-piece/E6-plateau/`

## Contexte

La E6/4.18 fait activer un effet et payer son coût à l'écran. Sa livraison a enregistré trois questions, le code portant l'option A de chacune.

## Décision

Les trois questions, posées une par une le 2026-11-30, et les réponses de Raulnet :

1. **Activer une carte qui peut aussi attaquer.** A — son clic reste l'attaque, son activation passe par le bouton « Activate X » de la Demande ; B — un autre geste sur la carte, le double clic ou une entrée « Activate » au menu contextuel. Réponse : « B menu ».
2. **Une DON!! offerte à la fois à l'épuisement et au renvoi.** A — son clic l'engage à l'épuisement, le renvoi par une autre DON!! ; B — le clic renvoie d'abord, ou la Demande demande ; ou le menu contextuel de la DON!! propose les deux gestes, le clic simple gardant l'épuisement. Réponse : « menu ».
3. **Le libellé du ① facultatif.** A — « Apply this effect? » avec le texte de l'effet, puis le tampon ; B — « Pay ①? » / « Pay ① » / « Don't pay », comme B14 de l'épreuve, la demande servant qu'un coût précède l'effet et lequel (une task E5). Réponse : « B ».

## Conséquences

- L'activation d'une carte passe par une entrée « Activate » de son menu contextuel (clic droit), le clic simple restant l'attaque. Lecture de Fable, dite à Raulnet le même jour et non contredite : le bouton « Activate X » de la Demande disparaît.
- Une DON!! qui peut être épuisée ou renvoyée pour un même coût : le clic simple l'épuise, son menu contextuel propose les deux gestes.
- Le coût facultatif d'une DON!! se demande par « Pay ①? », « Pay ① », « Don't pay ». Une task E5 fait dire à la demande qu'un coût précède l'effet et lequel ; elle rejoint le point 4 de l'ADR 0484 (`decline_cost` vaut « Non »).
- Une task E6 applique les points 1 et 2 ; une autre, après la task E5, le point 3. Les scénarios e2e qui comptent les boutons d'activation de la Demande suivent.

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
