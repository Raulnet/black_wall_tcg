# ADR 0496 — Un effet refusé s'illumine au panneau One Piece ; les rangs `partial` des parties humain contre CPU vont à une task moteur

**Date** : 2026-12-01
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.41-les-rangs-de-remplacement-de-declenchement-et-de-fin-de-partie-a-l-ecran.md`

## Contexte

La fiche E6/4.41, livrée avec l'option A de chacune dans le code, a enregistré deux questions sans les trancher.

## Décision

Raulnet, le 2026-12-01 :

1. **Un effet refusé s'illumine** (« Decline » au remplacement d'EB05-052, `[Attaque adverse]` d'OP17-058 non activée) — « A — il s'illumine » : l'illumination suit toute issue servie, refusée comprise (forme de la E6/4.12).
2. **Des rangs `partial` que la mesure de clôture ne voit pas** — « B — une task moteur » : une task E5 les relève et les instruit sur ces parties.

## Conséquences

- Le code de la E6/4.41 reste tel quel pour l'illumination.
- Une task E5 est à cadrer : les rangs `partial` servis par les parties humain contre CPU et absents des soixante-dix parties de `make onepiece-step-closure` — un coup final après un remplacement réglé avec un dégât restant, un « Play this card » dont le `[Jouée]` n'est pas activé, des pioches et des cartes de Vie à l'étape de Contre.

## Corps

*(décision dite en conversation : les réponses de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-12-01, sans texte antérieur à recopier.
