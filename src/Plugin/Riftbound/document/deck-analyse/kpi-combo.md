# Le KPI de combos — `RiftboundComboKpi`

> Famille de KPI de l'analyse de deck Riftbound. Voir
> [`README.md`](README.md) pour le modèle de jeu et les paramètres,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.

Un seul KPI, mais sa propre classe et son propre document : c'est le seul qui raisonne sur
des **ensembles de cartes** plutôt que sur une carte à la fois. Résoudre les groupes, les
rendre disjoints et les combiner par inclusion-exclusion est un travail d'une autre nature
que « probabilité de piocher cette carte ».

<a id="kpi-6"></a>
## KPI 6 — probabilité de réunir tous les groupes d'une combo

Inclusion-exclusion générale sur les complémentaires, sommée sur les sous-ensembles de
groupes :

```
P(tous présents) = Σ sur S ⊆ groupes de (−1)^|S| × P(aucune carte de S)
```

`P(aucune carte de S)` est la loi hypergéométrique `none(N, k, d)` avec `k` = somme des
copies des groupes de `S`. **Cette somme n'est valide que si les groupes sont disjoints** :
une carte présente dans deux groupes verrait ses copies comptées deux fois, et le résultat
serait faux *silencieusement* — il reste dans `[0, 1]`. `disjointGroups()` retire donc de
chaque groupe les cartes qu'un groupe précédent a déjà revendiquées : **l'ordre de
déclaration décide qui garde une carte partagée**. Un groupe qui se retrouve vide fait
tomber la combo entière plutôt que de répondre sur les groupes survivants.

Un groupe contenant le Chosen Champion est marqué `guaranteed` : cette copie est en
Champion Zone dès le début et jouable de là (108.3.d, 419.1.a), donc jamais tirée au sort.
Ces groupes sortent de l'inclusion-exclusion (toujours satisfaits) au lieu de recevoir une
probabilité de 1 — les fondre dans la somme gonflerait le nombre de copies de chaque
sous-ensemble où ils apparaissent.

Sans paramètre `combos`, la combo par défaut reste la paire champion × gear (l'association
décrite en 103.2.a), le champion de zone inclus même sans copie supplémentaire en main
deck. La paire est le cas `|groupes| = 2` : rien n'a été remplacé en passant au cas
général, et les mesures ci-dessous sont inchangées.

<a id="chaines-de-trois"></a>
## Une chaîne de 3 n'est pas une paire un peu moins probable

`docs/PROJECT_GUIDELINES.md` §5.5 parle de chaînes de 2 à 3 cartes, que la forme en paire
ne savait pas exprimer du tout. Mesuré sur la boucle Lux — Forge of the Future × Ekko,
Recurrent × Soaring Scout, 3 copies chacun, identique dans les deux decks Lux :

| Lecture | T1 | T3 | T4 | T5 | T6 |
|---|---|---|---|---|---|
| Les 3 pièces | 0,025 | 0,073 | 0,106 | 0,146 | 0,190 |
| La paire Forge × Ekko seule | 0,103 | 0,192 | 0,242 | 0,293 | 0,346 |

Aux tours 4-5 — le moment où la boucle doit démarrer, avant que l'adversaire n'occupe les
champs de bataille et ne marque à chaque tour — la troisième pièce divise la probabilité
par plus de 2. Lire la boucle comme une paire la surestimait donc massivement là où ça
comptait ; ce n'est pas une correction marginale, c'est une autre réponse.

À noter : `Cull the Weak`, la pièce que la boucle infinie complète utilise pour déclencher
le Deathknell d'Ekko, est en **sideboard** dans les deux decks Lux. La configuration
complète est donc un build post-sideboard (adaptation entre manches, 486), que l'analyse
ne modélise pas encore — voir [`limits.md`](limits.md).

Le coût est en `2^n` termes, `n` étant le nombre de groupes qu'un humain a déclarés pour
une combo : une poignée de termes, pas un coût.

<a id="paire-par-defaut"></a>
## La combo par défaut n'existe pas partout

5 decks du corpus sur 15 n'ont aucun gear en main deck ⇒ `combos` vide : les 4 « Proving
Grounds », et désormais **Zed Champion Deck**. Comportement correct, mais le KPI reste
muet sur ces decks. Une combo par défaut plus universelle reste à trouver (ou à assumer
comme relevant du paramètre `combos`).

Le deck Shen, lui, produit bien la paire (4 copies champion `guaranteed` × 2 copies gear) :
0,2429 au T1 → 0,4521 au T6. Que le second deck Vendetta soit muet et le premier non
montre que la fréquence du cas ne baisse pas avec les nouveaux sets.
