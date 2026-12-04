# ADR 0562 — Cyberpunk : la FAQ officielle fait foi pour le compilateur

**Date** : 2026-12-05
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/2.6-le-compilateur-suit-la-faq-officielle.md`

## Contexte

La FAQ officielle de Cyberpunk TCG (« Rules FAQ », révision du 9 novembre 2026, 310 questions) est dans le dépôt depuis la cyberpunk E0/1.2. Confrontée aux cartes compilées, elle montre six cartes dont elle précise l'effet autrement que le CardAst (Sketchy Ripper, Riot Shield, Field Operator, Goro Takemura — Losing His Way, Appetite for Destruction, Safety Override) et trois règles générales qu'il ne porte pas (le moment où un compte se fige, « the first time… each turn », la condition « named V » de Dying Night). Raulnet l'a déjà suivie deux fois contre ses propres décisions (ADR 0560, 0561). Fable a proposé deux lectures : A, la FAQ fait foi — quand elle précise une carte ou une règle, le compilateur la suit ; B, chaque écart est regardé un par un.

## Décision

Raulnet, le 2026-12-05 : « A ».

## Conséquences

- Quand la FAQ officielle précise une carte ou une règle, le compilateur la suit, sans question à Raulnet ; l'entrée de la FAQ est citée comme source.
- Une question de lecture se cherche d'abord dans la FAQ ; elle ne revient à Raulnet que si la FAQ se tait ou se contredit.
- Les six cartes et les trois règles relevées par la E0/1.2 sont à porter dans le compilateur.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-05, sans texte antérieur à recopier.
