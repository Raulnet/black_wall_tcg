# ADR 0513 — Le règlement Cyberpunk reçoit son parseur et revient en base

**Date** : 2026-12-03
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E0-reglement/2.1-cyberpunkrulebookparser.md`

## Contexte

Le règlement de Cyberpunk TCG est dans le dépôt, indexé et découpé par chapitre, mais pas en base : `cyberpunk:rules:import` est débranché de `make db` depuis l'[ADR 0086](0086-cyberpunk-tcg-n-est-plus-importe.md), parce que `CyberpunkRulebookParser` n'est pas écrit (0 règle, les 1 005 lignes non classées). `/rules` et `GET /api/rules/{jeu}/{numéro}` ne servent donc pas ce jeu, à la différence de Riftbound et de One Piece. Raulnet a demandé le 2026-12-03 : « es ce qu'on dispose des regle pour Cyberpunk comme pour riftbound et onePiece ? » ; Fable a répondu que seul l'import en base manque, et qu'il demande un parseur propre au format du document.

## Décision

Raulnet, le 2026-12-03 : « Oui cadre une task pour le parseur Cyberpunk ».

## Conséquences

- Amende l'[ADR 0086](0086-cyberpunk-tcg-n-est-plus-importe.md) : le règlement de Cyberpunk TCG sera importé en base, par un parseur écrit dans son plugin ([ADR 0064](0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).
- Une étape `cyberpunk/E0` est ouverte, cadrée en trois tasks : le parseur, les renvois par nom, le rebranchement de l'import.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-03, sans texte antérieur à recopier.
