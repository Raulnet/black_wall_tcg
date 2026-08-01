# Le KPI de combos — `RiftboundComboKpi`

> Famille de KPI de l'analyse de deck Riftbound. Voir
> [`README.md`](README.md) pour le modèle de jeu et les paramètres,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.

Un seul KPI, mais sa propre classe et son propre document : c'est le seul qui raisonne sur
des **ensembles de cartes** plutôt que sur une carte à la fois. Résoudre la paire,
dédoublonner les groupes et les combiner par inclusion-exclusion est un travail d'une autre
nature que « probabilité de piocher cette carte ».

<a id="kpi-6"></a>
## KPI 6 — probabilité de réunir une paire

`P(A∩B) = 1 − P(¬A) − P(¬B) + P(¬A∩¬B)`.
Un groupe contenant le Chosen Champion est marqué `guaranteed` : cette copie est en
Champion Zone dès le début et jouable de là (108.3.d, 419.1.a), donc jamais tirée au sort.
La paire se réduit alors à `P(≥1 de l'autre groupe)`. Sans paramètre `combos`, la paire par
défaut est champion × gear (l'association décrite en 103.2.a), le champion de zone inclus
même sans copie supplémentaire en main deck.

<a id="paire-par-defaut"></a>
## La paire par défaut n'existe pas partout

5 decks du corpus sur 15 n'ont aucun gear en main deck ⇒ `combos` vide : les 4 « Proving
Grounds », et désormais **Zed Champion Deck**. Comportement correct, mais le KPI reste
muet sur ces decks. Une paire par défaut plus universelle reste à trouver (ou à assumer
comme relevant du paramètre `combos`).

Le deck Shen, lui, produit bien la paire (4 copies champion `guaranteed` × 2 copies gear) :
0,2429 au T1 → 0,4521 au T6. Que le second deck Vendetta soit muet et le premier non
montre que la fréquence du cas ne baisse pas avec les nouveaux sets.

