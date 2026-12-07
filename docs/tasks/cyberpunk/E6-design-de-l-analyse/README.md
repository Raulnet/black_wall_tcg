# Cyberpunk — E6 : Design de l'analyse

**Chantier :** cyberpunk · **Étape :** E6 · **Source :** demande de Raulnet du 2026-12-06, en conversation ([ADR 0628](../../../adr/0628-l-analyse-d-un-deck-cyberpunk-suit-le-design-depose-fiche-du-deck-et-tiroir-du-constructeur.md)) ; le design déposé dans `.local/design/cyberpunk/deck/` (hors dépôt)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> l'analyse d'un deck Cyberpunk se lit, d'après le design déposé, sur la fiche du deck et dans le tiroir de son constructeur.

*Écrit par Fable sur la demande de Raulnet.*

## Critère de sortie

> la fiche d'un deck Cyberpunk et le tiroir d'analyse de son constructeur rendent le design déposé avec les chiffres de l'analyse stockée ; Raulnet les a vus.

**Étape fermée le 2026-12-08** : 12 tasks livrées sur 12. `make js-e2e-full` rejoué sur `main` à `e3fbd89b6`, après `make db-e2e` : 279 verts, 1 rouge en 1,4 h — `session-drag.spec.js:272` (Riftbound, « taper puis poser sur sa Base joue la carte »), le rouge connu, qui précède l'étape. Rejoués sur `main` au même commit : le plugin Cyberpunk (872), `tests/Controller` (177), `tests/Core/Deck` (81), `tests/Support`, `stan`, `cs-check`, `js-check`, `js-test` (835) ; `tests/Api` en entier (519) à la 4.1. Non rejouée : la suite engine. Restent à Raulnet, à l'écran : les lectures des agents listées dans les fiches (« ＝ all N », les faits lus à T3, la fenêtre du graphe, le rechargement après « Analyse again », `is-cited` dans la seule vue Liste). Le graphe en SVG que le bouton ouvre est remplacé à l'étape [E7](../E7-vues-des-interactions/README.md) ([ADR 0644](../../../adr/0644-le-graphe-d-interaction-en-svg-est-remplace-par-la-matrice-puis-le-sankey.md)).

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-ce-que-le-design-de-l-analyse-demande.md) | Ce que le design de l'analyse demande | V0 |
| [1.1](1.1-le-contrat-de-fiche-de-deck-au-core.md) | Le contrat de fiche de deck au Core | V1 |
| [1.2](1.2-la-fiche-commune-laisse-un-jeu-fournir-sa-legalite.md) | La fiche commune laisse un jeu fournir sa légalité | V1 |
| [2.1](2.1-la-selection-what-stands-out.md) | La sélection « What stands out » | V2 |
| [2.2](2.2-la-checklist-de-legalite-en-anglais.md) | La checklist de légalité en anglais | V2 |
| [3.1](3.1-la-couche-deck-analysis-cp-css-entre-dans-le-depot.md) | La couche `deck-analysis-cp.css` entre dans le dépôt | V3 |
| [3.2](3.2-les-blocs-de-l-analyse-et-ses-sept-familles.md) | Les blocs de l'analyse et ses sept familles, dessinés au serveur | V3 |
| [3.3](3.3-la-table-offre-demande-et-la-place-du-graphe.md) | La table offre / demande et la place du graphe | V3 |
| [3.4](3.4-la-colonne-de-synthese-et-le-resume-de-legalite.md) | La colonne de synthèse et le résumé de légalité | V3 |
| [4.1](4.1-la-route-du-dessin-de-l-analyse.md) | La route du dessin de l'analyse | V4 |
| [5.1](5.1-le-tiroir-du-constructeur-au-design.md) | Le tiroir du constructeur au design | V5 |
| [5.2](5.2-la-fiche-d-un-deck-cyberpunk-au-design.md) | La fiche d'un deck Cyberpunk au design | V5 |

**Ordre de lancement** : 0.1 ; puis 1.1 ‖ 3.1 ; puis 2.1 ; puis 2.2 ‖ 3.2 ; puis 3.3 ‖ 1.2 ; puis 3.4 ; puis 4.1 ; puis 5.1 ; puis 5.2.

## Vagues

- **V0** questions ouvertes et décisions — 0.1
- **V1** contrats — 1.1, 1.2
- **V2** logique — 2.1, 2.2
- **V3** métier — 3.1, 3.2, 3.3, 3.4
- **V4** exposants — 4.1
- **V5** consommateurs — 5.1, 5.2

## ⚖️ à trancher au cadrage de l'étape

Tranchées le 2026-12-06, les cinq premières questions du relevé de la 0.1 (ADR 0629 à 0633) : l'analyse dans la page de la fiche, la colonne de synthèse avec ses chiffres, One Piece qui attend son design, des morceaux de la fiche commune, le dessin au serveur. Tranchée le 2026-12-06 et le 2026-12-07, la question 6 (ADR 0635, 0636) : « What stands out » est une liste courte de faits, la liste arrêtée. Tranchées le 2026-12-07, les questions 7 à 11 (ADR 0637 à 0641) : la table offre / demande et un bouton qui ouvre le graphe, « Interactions » septième famille, le bloc « composition » retiré, « ＝ all 8 », la checklist en anglais. Tranchée le même jour, la question 12 (ADR 0642) : les chiffres servis font foi ; et la remontée de la 1.1 (ADR 0643) : la légalité se replie sur la fiche Cyberpunk, le contrat gagne un emplacement.

## Hors périmètre

- Les KPI eux-mêmes : aucune valeur ne change, sauf décision de Raulnet sur un chiffre que le design montre et que l'analyse ne calcule pas.
- One Piece et Riftbound.
- Le catalogue et les filtres du constructeur, que le design dit inchangés.
