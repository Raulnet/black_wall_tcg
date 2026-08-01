# Les KPI de ressources — `RiftboundResourceKpi`

> Famille de KPI de l'analyse de deck Riftbound. Voir
> [`README.md`](README.md) pour le modèle de jeu et les paramètres,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.

Les quatre KPI qui font intervenir le **rune deck**. Ils sont ensemble parce que la règle
164.2 les lie : une rune de base fait **exactement un des deux métiers** — l'exhauster pour
ajouter 1 Energy (164.2.a, sans domaine) ou la recycler pour ajouter 1 Power de son propre
domaine (164.2.b). Une carte à `E` energy et `P` power demande donc `E + P` runes au total,
dont au moins `P` portant l'un de ses domaines.

Main deck et rune deck sont deux piles séparées (103.3) : un tirage dans l'une est
indépendant d'un tirage dans l'autre, ce qui rend la jointure du KPI 10 **exacte** et non
approchée.

| # | Méthode | Ce qu'elle répond |
|---|---|---|
| 4 | `runeConsistency` | P(assez de runes d'une couleur) par tour |
| 8 | `screwRisk` | P(aucun coup jouable) par tour |
| 10 | `playability` | **P(l'avoir en main ET pouvoir la payer)** par tour |
| 11 | `openingHandKeep` | **P(la main d'ouverture soit gardable)** + ce que le mulligan rapporte |

<a id="kpi-4"></a>
## KPI 4 — consistance des runes

avec le main deck. « Assez » n'est pas un chiffre arbitraire : c'est la plus forte exigence
en power qu'une carte du deck de ce domaine imprime (`CardRiftbound::$power`), jamais moins
de 1.

<a id="kpi-8"></a>
## KPI 8 — screw risk

- `probability` — la main seule est bloquée ;
- `championProbability` + `probabilityWithChampion` — ce qui décide vraiment si le tour est
  blanc.

Écraser le premier avec le second perdrait de l'information ; ne garder que le premier
serait faux.

Depuis l'ajout du KPI 10, il est calculé **sur les répartitions de runes**, pas sur un
plateau supposé : quelles cartes sont payables dépend des domaines réellement channelés,
et ceux-ci sont tirés sans remise dans la même pile de 12 — les domaines se disputent donc
les mêmes emplacements et ne peuvent pas être traités un par un. Chaque répartition
atteignable est énumérée, les copies payables comptées sous cette répartition, puis
pondérées. Conséquence sur la charge utile : `playableCopies` est une **espérance** et non
un compte, et `championPlayable` (booléen) est devenu `championProbability`.

<a id="kpi-10"></a>
## KPI 10 — jouabilité

« est-elle en main », le KPI 4 répond « ai-je cette couleur », et **rien ne les multipliait** :
une carte réclamant 2 power Fury était comptée jouable par le KPI 8 sur un plateau de six
runes Order.

L'ancrage règle est la 164.2 : une rune de base fait **exactement un des deux métiers**,
l'exhauster pour ajouter 1 Energy (164.2.a, sans domaine) ou la recycler pour ajouter
1 Power de son propre domaine (164.2.b). Une carte à `E` energy et `P` power demande donc
`E + P` runes au total — c'est `getConvertedCost()`, que le KPI 8 vérifiait déjà — dont au
moins `P` portant l'un de ses domaines, ce que rien ne vérifiait.

```
P(jouable) = P(≥1 copie parmi les cartes vues) × P(≥P runes de son domaine)
```

**Le produit est exact, pas une approximation** : main deck et rune deck sont deux piles
séparées (103.3), donc les deux tirages sont indépendants par construction — exactement le
découpage autour duquel `RiftboundDeckComposition` est bâti.
Le nombre de runes channelées n'est pas aléatoire (2 par tour, 315.3.b) : la solvabilité est
un fait, pas une probabilité. Sous le coût total la réponse est un 0 franc, et `affordable`
dit derrière lequel des deux murs la carte se trouve.

<a id="kpi-11"></a>
## KPI 11 — la main d'ouverture gardable

*nommée*. La question réellement posée à la règle 117 est autre, et restait sans réponse :
**« cette main-là, je la garde ? »**

Elle se pose sur les 4 cartes de la 116, **avant la première pioche** — c'est pourquoi
aucune lecture du KPI 8 ne la couvre : celui-ci compte déjà `cardsSeen(1) = 5`, une carte
que la décision n'a pas encore. Le calcul tourne dans la même énumération jointe des runes
que le KPI 8 : ce qui est payable dépend des domaines channelés, donc « gardable » est
moyenné sur les répartitions possibles, pas supposé sur un plateau.

Le modèle de mulligan est celui du KPI 3, appliqué au critère au lieu d'une carte : les
cartes mises de côté sont supposées **ne pas être** les jouables — sinon ce ne serait pas un
mulligan — et partent en fond de deck (117.3), donc la repioche creuse dans les
`mainDeckSize − openingHandSize` restantes.

**`criterion` dit ce qui a été mesuré, et c'est volontairement étroit** : `at_least_one_playable_card`.
Ce qu'un joueur pèse aussi — « y a-t-il une menace, ou quatre cartes chères et aucun plan » —
demande une notion de rôle fonctionnel que les classifications imprimées ne portent pas
([la borne d'usage](usage-bound.md) de `PROJECT_GUIDELINES.md` : dériver, pas inventer). Elle n'est donc **pas** repliée en
douce dans le nombre. Une main peut être `keepable` ici et mauvaise en pratique ; le champ
dit à quelle question on a répondu, pour que la valeur ne passe pas pour un verdict.

<a id="couleur-et-reductions"></a>
## Limites connues — la couleur est traitée, les réductions non

**Résolu (2026-08-02).** La version initiale posait « carte jouable si
`getConvertedCost() ≤` runes channelées » et ignorait la distinction énergie / power
coloré. C'était un défaut, pas une simplification : le KPI 4 mesurait la couleur dans son
coin et rien ne joignait les deux. Le KPI 10 ([les KPI](README.md#les-documents)) fait la jointure, ancrée sur la règle
164.2, et le KPI 8 énumère désormais les répartitions de runes au lieu de supposer un
plateau.

Mesuré sur les 13 decks : **53 cartes** ont une exigence de couleur qui mord réellement
(elles sont solvables mais pas certaines d'être payables), et **0 carte** est injouable
faute de couleur — aucun deck préconstruit ne joue hors de ses domaines, ce qui est le
contrôle de vraisemblance du modèle. Les cas les plus francs :

| Deck | Carte | Exigence | Tour | P(couleur) |
|---|---|---|---|---|
| Shen | Charm | 1 power Calm | T1 | 0,7727 |
| Fiora | Punch First | 2 power Body | T2 | 0,7273 |
| Fiora | Vengeance | 2 power Order | T3 | 0,9600 |

Effet sur le screw risk du deck Shen au T1 : `playableCopies` passe de 16 (compte) à 15,55
(espérance), et P(tour blanc) de 0,058443 à 0,066133 — le modèle daltonien sous-estimait le
risque de 13 %.

**Ce qui reste hors modèle** : les réductions de coût (« costs 1 less for each… ») et le
power universel de la règle 163.2.b, qu'aucune rune du corpus ne produit — les 18 runes
sont toutes des runes de base mono-domaine, donc le `colorless` du
`RiftboundDeckCompositionBuilder` est aujourd'hui du code mort. Un power universel
n'arriverait que par effet de carte, ce que ce calcul statique ne voit pas.

<a id="bi-domaines"></a>
## Les cartes bi-domaines ne disent pas comment leur power se répartit

La donnée source ne porte qu'**un seul compteur `power` et une liste de domaines** — aucune
ventilation par domaine. Pour une carte `[mind][body]` à power 1, c'est sans ambiguïté : un
symbole hybride payable par l'un ou l'autre. Pour power ≥ 2, ça devient ambigu : « 2 power
parmi {mind, body} » et « 1 mind ET 1 body » ne se distinguent pas dans les données.

Le modèle retient l'union des domaines — exact pour le coût hybride, **optimiste** pour les
**15 cartes** bi-domaines réclamant 2 power ou plus (14 à power 2, 1 à power 3) si leur coût
réel est un de chaque. Inventer une répartition serait exactement l'heuristique que
`PROJECT_GUIDELINES.md` interdit ; lever l'ambiguïté demande une source qui distingue les
symboles imprimés, pas un choix de modélisation.

