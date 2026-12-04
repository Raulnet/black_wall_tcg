# ADR 0547 — Le total d'un catalogue de cartes suit ce que le filtre regarde

**Date** : 2026-12-04
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/5.3-les-reponses-de-raulnet-sur-les-filtres.md`

## Contexte

Le catalogue de cartes de Cyberpunk (cyberpunk E2/5.1) montre par défaut une carte une fois (154) et, sur demande, toutes les impressions (867). Le compteur « N of TOTAL » de `/cards` affiche alors « 867 of 154 » : `CardCatalogInterface::total(Game)` ne reçoit pas le filtre et compte toujours les cartes (question 3 de la 5.1). Fable a proposé deux lectures : A, laisser ; B, le total suit ce qu'on regarde (« 867 of 867 » pour les impressions), ce qui demande de passer le filtre à `total()`, un contrat du Core que One Piece implémente aussi. Fable a recommandé B.

## Décision

Raulnet, le 2026-12-04 : « B ».

## Conséquences

- `CardCatalogInterface::total()` reçoit le filtre ; le total compte la même chose que la liste (des cartes, ou des impressions).
- C'est une modification du contrat du Core ; le catalogue de One Piece s'y conforme sans changer sa réponse.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-04, sans texte antérieur à recopier.
