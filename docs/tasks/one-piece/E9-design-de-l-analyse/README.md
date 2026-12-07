# One Piece — E9 : Design de l'analyse

**Chantier :** one-piece · **Étape :** E9 · **Source :** demande de Raulnet du 2026-12-08, en conversation ([ADR 0659](../../../adr/0659-le-releve-du-design-de-l-analyse-one-piece-part-sans-attendre.md)) ; le design déposé dans `.local/design/onepiece/deck/` et le brief dans `.local/design/deck-analysis/` (hors dépôt)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> l'analyse d'un deck One Piece se lit, d'après le design déposé, sur la fiche du deck et dans le tiroir de son constructeur.

*Écrit par Fable sur la demande de Raulnet : la roadmap du chantier ne décrit pas cette étape.*

## Critère de sortie

> la fiche d'un deck One Piece et le tiroir d'analyse de son constructeur rendent le design déposé avec les chiffres de l'analyse stockée ; Raulnet les a vus.

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-ce-que-le-design-de-l-analyse-one-piece-demande.md) | Ce que le design de l'analyse One Piece demande | V0 |

**Ordre de lancement** : 0.1 ; les autres fiches s'écrivent après les réponses de Raulnet à son relevé, et leur code part après la fermeture de la cyberpunk E7 (ADR 0647).

## Vagues

- **V0** questions ouvertes et décisions — 0.1
- **V1** contrats — rien de cadré
- **V2** logique — rien de cadré
- **V3** métier — rien de cadré
- **V4** exposants — rien de cadré
- **V5** consommateurs — rien de cadré

## ⚖️ à trancher au cadrage de l'étape

Déjà tranché pour les deux jeux ou par l'étape Cyberpunk, à relire pour One Piece dans le relevé : ce qui est le même dans les deux feuilles de style fusionne dans une feuille du socle `core_*.css` ([ADR 0645](../../../adr/0645-les-composants-d-ecran-communs-a-deux-jeux-vivent-dans-une-feuille-du-socle.md)) ; un jeu fournit des morceaux de la fiche commune par `DeckSheetInterface` (ADR 0632, 0634, 0643). Les questions propres à One Piece viennent du relevé de la 0.1.

## Hors périmètre

- Les KPI eux-mêmes : aucune valeur ne change, sauf décision de Raulnet.
- Le moteur, le plateau et l'IA de One Piece.
- Cyberpunk et Riftbound, hors la scission de la feuille commune.
