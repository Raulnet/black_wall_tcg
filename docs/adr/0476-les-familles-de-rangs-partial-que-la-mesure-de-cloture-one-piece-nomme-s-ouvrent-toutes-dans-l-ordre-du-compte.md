# ADR 0476 — Les familles de rangs `partial` que la mesure de clôture One Piece nomme s'ouvrent toutes, dans l'ordre du compte

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.2-la-mesure-de-cloture-aucun-rang-partial-aucune-ligne-sans-gabarit.md`

## Contexte

Après la E5/5.2.1 (ADR 0475), 1 793 rangs restent `partial` sur les 19 864 des soixante-dix parties du protocole. La E5/5.2 les range en familles et propose une task par famille, sans en cadrer aucune : l'étape du combat franchie (1 491), la fin du combat et le dégât avec l'effet qui s'y résout (125), l'effet d'un Événement appliqué dans le rang de son fait (72), les rangs imposés autour d'un remplacement (55), le rang où s'applique l'effet d'un `[Déclenchement]` (44), le rang final où un effet se clôt (6).

## Décision

La question posée à Raulnet le 2026-11-30 : A, toutes les familles dans l'ordre du compte ; B, l'étape du combat seule pour l'instant ; C, aucune pour l'instant. Réponse : « A ».

## Conséquences

- Six tasks se cadrent en E5, une par famille, numérotées 5.2.2 à 5.2.7 dans l'ordre du compte, et s'enchaînent une par une côté moteur.
- Chacune tient le contrat de la 5.2 : les mouvements restent une fonction pure des deux états et du fait, aucune clef d'état, aucune ligne dans `Game/` ; le garde `make onepiece-step-closure` reçoit le genre le jour où il n'a plus de rang `partial`.
- La première, l'étape du combat franchie, demande un genre de mouvement nouveau : sa forme se décide avant qu'elle parte.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
