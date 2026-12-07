# Cyberpunk — E7 : Vues des interactions

**Chantier :** cyberpunk · **Étape :** E7 · **Source :** demande de Raulnet du 2026-12-07, en conversation ([ADR 0644](../../../adr/0644-le-graphe-d-interaction-en-svg-est-remplace-par-la-matrice-puis-le-sankey.md), [ADR 0647](../../../adr/0647-les-nouvelles-vues-des-interactions-commencent-par-cyberpunk.md)) ; le brief déposé dans `.local/design/deck-analysis/` (hors dépôt)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> les interactions d'un deck Cyberpunk se lisent en trois vues : la liste offre / demande, une matrice cartes × clefs, un Sankey cartes → clef → cartes.

*Écrit par Fable sur la demande de Raulnet.*

## Critère de sortie

> la fiche d'un deck Cyberpunk et le tiroir de son constructeur montrent la matrice et le Sankey de ses interactions, et le graphe en SVG est retiré ; Raulnet les a vus.

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-ce-que-la-matrice-et-le-sankey-demandent.md) | Ce que la matrice et le Sankey des interactions demandent | V0 |

**Ordre de lancement** : 0.1 ; les autres fiches s'écrivent après les réponses de Raulnet à son relevé.

## Vagues

- **V0** questions ouvertes et décisions — 0.1
- **V1** contrats — rien de cadré
- **V2** logique — rien de cadré
- **V3** métier — rien de cadré
- **V4** exposants — rien de cadré
- **V5** consommateurs — rien de cadré

## ⚖️ à trancher au cadrage de l'étape

Tranchés le 2026-12-07 : le graphe en SVG est remplacé par la matrice puis le Sankey (ADR 0644) ; `d3-sankey` est servi en local, le Sankey dessiné au navigateur (ADR 0646). Les questions de forme viennent du relevé de la 0.1.

## Hors périmètre

- One Piece et Riftbound : leurs graphes ne bougent pas ici.
- Les clefs d'interaction elles-mêmes : aucune clef ne s'ajoute, l'index ne change pas.
- Les autres familles de l'analyse.
