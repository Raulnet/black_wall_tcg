# ADR 0824 — L'état brut de `/state` est un outil de débogage, son accès n'est pas une priorité

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (dit en conversation le 2026-12-14) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/4.3-le-journal-masque-par-siege.md`

## Contexte

En livrant le journal masqué par siège (ADR 0730, 0819), l'agent de la fiche E9/4.3 a relevé que la route `/state` sert l'état brut de la partie à côté de la projection masquée (ADR 0012) : un siège peut y lire la main adverse. Fable l'a rapporté à Raulnet.

## Décision

L'état brut servi par `/state` est là pour le débogage : il reste tel quel et n'est pas un souci à traiter. S'il doit être fermé un jour, ce sera derrière un pare-feu limité au rôle `ROLE_ADMIN` ; ce n'est pas prioritaire.

## Conséquences

- Aucune fiche n'est cadrée. Le masquage par siège reste tenu par la projection et par le journal.
- Le projet est local et personnel (`CLAUDE.md`) : la fuite ne vaut que pour qui lit la réponse HTTP à la main.

## Corps

> « la route "/state" est là pour le debugage, on à pas besoin de sens soucies, sinon la mettre derrière un firwall limiter au role ROLE_ADMIN, mais ce n'est pas prio »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.
