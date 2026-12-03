# ADR 0516 — Cyberpunk E2 s'ouvre : le compilateur du texte anglais commence par son recensement

**Date** : 2026-12-03
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/0.1-le-recensement-des-formes-du-texte-anglais.md`

## Contexte

Le corpus Cyberpunk TCG suivi porte le texte de règle anglais de ses cartes (154 cartes, 151 avec texte, 230 lignes, 9 termes entre accolades). Raulnet a demandé le 2026-12-03 : « On devrait aussi pouvoir commencer l'AST de cyberpunk ? ». Fable a proposé une étape `cyberpunk/E2 — Compilateur` sur le modèle de celle de One Piece, commençant par deux tasks qui ne décident rien — le recensement des formes du texte anglais, puis le dictionnaire fermé des mots-clefs —, le schéma de l'AST se cadrant ensuite avec Raulnet sur ces deux relevés.

## Décision

Raulnet, le 2026-12-03 : « Ok cadre l'étape E2 et lance le recensement ».

## Conséquences

- L'étape `cyberpunk/E2` est ouverte avec deux fiches : 0.1 (le recensement, lancé) et 1.1 (le dictionnaire des mots-clefs, cadrée).
- Aucun schéma d'AST n'est écrit avant que Raulnet ait lu le recensement.
- Le compilateur est écrit dans le plugin et ne partage rien avec ceux de Riftbound et de One Piece ([ADR 0064](0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-03, sans texte antérieur à recopier.
