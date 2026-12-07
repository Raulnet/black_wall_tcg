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
| [2.1](2.1-la-vue-de-la-matrice-cartes-clefs.md) | La vue de la matrice cartes × clefs | V2 |
| [2.2](2.2-les-noeuds-et-les-liens-du-sankey.md) | Les nœuds et les liens du Sankey | V2 |
| [3.1](3.1-le-gabarit-et-la-feuille-de-la-matrice.md) | Le gabarit et la feuille de la matrice | V3 |
| [4.1](4.1-le-dessin-sert-la-matrice-et-le-sankey.md) | Le dessin sert la matrice et le Sankey | V4 |
| [5.1](5.1-le-bouton-et-la-fenetre-de-la-matrice.md) | Le bouton et la fenêtre de la matrice | V5 |
| [5.2](5.2-le-sankey-au-navigateur.md) | Le Sankey au navigateur | V5 |
| [5.3](5.3-le-retrait-du-graphe-en-svg.md) | Le retrait du graphe en SVG | V5 |

**Ordre de lancement** : 0.1 ; puis 2.1 ‖ 2.2 ; puis 3.1 ; puis 4.1 ; puis 5.1 ; puis 5.2 ; la 5.3 après que Raulnet a vu les deux vues.

## Vagues

- **V0** questions ouvertes et décisions — 0.1
- **V1** contrats — rien de cadré
- **V2** logique — 2.1, 2.2
- **V3** métier — 3.1
- **V4** exposants — 4.1
- **V5** consommateurs — 5.1, 5.2, 5.3

## ⚖️ à trancher au cadrage de l'étape

Tranchés le 2026-12-07 : le graphe en SVG est remplacé par la matrice puis le Sankey (ADR 0644) ; `d3-sankey` est servi en local, le Sankey dessiné au navigateur (ADR 0646). Tranchées le 2026-12-08, les dix questions du relevé de la 0.1 (ADR 0648 à 0657) : un bouton par vue ; la matrice liste les cartes reliées, les clefs à la suite ; la case dit le sens, le détail au survol ; les liens du Sankey ont la même épaisseur ; la règle et les caractéristiques imprimées se dessinent ; les clefs sans fournisseur sont dans le Sankey ; la matrice défile à l'horizontale ; le serveur envoie le Sankey prêt ; pas de tableau sous le Sankey ; le graphe quitte l'écran dès la matrice livrée.

## Hors périmètre

- One Piece et Riftbound : leurs graphes ne bougent pas ici.
- Les clefs d'interaction elles-mêmes : aucune clef ne s'ajoute, l'index ne change pas.
- Les autres familles de l'analyse.
