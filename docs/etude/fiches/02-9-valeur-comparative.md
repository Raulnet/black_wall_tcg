# Valeur comparative, non calibrée — fiche d'étude

| | |
|---|---|
| **Concept** | Valeur comparative et non calibrée (*comparative, not calibrated*) |
| **Source** | Unité `02`, p. 9 — [`02-model-assumptions-and-scope.md`](../../books/mathematics-of-winning-positions/document/sections/02-model-assumptions-and-scope.md) ; rappelé en `16`, p. 109 (« No empirical calibration is claimed ») — [`16-limitations-and-validation-boundaries.md`](../../books/mathematics-of-winning-positions/document/sections/16-limitations-and-validation-boundaries.md) ; seuil de pertinence : unité `07` §5.1 p. 49 et unité `11` §9.9 p. 93 ; composante *alignement* et suppression de l'indice 0-100 : unité `11` §9.3 p. 89 ; coût et budget : unité `04` §2.2 p. 21-22 |
| **Date / auteur** | 2026-10-21 — brouillon Claude, révisé après discussion avec Raulnet ; **validée le 2026-10-21** |
| **Décision** | **validée (2026-10-21) : niveau absolu par option, ancré par bandes, non probabiliste** ; l'échelle 0-10 de la couche des options reste **provisoire** (test d'accord, Q17) (remplace la proposition initiale « ordinal ») |

## 1. L'idée

Les valeurs, coûts et gains du livre sont des **estimations propres à un deck** ; l'**ordre** compte plus que la grandeur. Une valeur n'est jamais un pourcentage mesuré. Le livre répète que le profil de qualité n'est pas calibré et que ses notes ne sont pas des probabilités.

Mais le livre n'utilise pas un simple rang : l'espace de décision est l'ensemble des actions dont la **valeur propre** atteint un **minimum** de pertinence (`θ(S)`), pas une part d'un total. Un état faible est un état où presque aucune action n'atteint ce minimum.

## 2. La question qu'il pose pour le moteur

Que représente un nombre produit par l'évaluateur : un **rang**, un **niveau absolu par option**, un écart relatif, ou une **probabilité calibrée** ? (Question 4 du document de réflexion.)

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | sans objet : propriété des valeurs produites |
| Portée | **Core** pour l'enveloppe du résultat ; **plugin** pour les échelles, bandes et ancrages |
| Nature | les deux : même nature en partie (choisir) et en revue (expliquer) |
| Moment | les deux |
| Échelle | **niveau absolu par option**, valable **dans un contexte d'évaluation** (deck, modèle adverse, cases d'information, version) ; échelle **propre à chaque indicateur** ; échelle commune **grossière** uniquement pour la pertinence des options |
| Coach | niveau 2 : **bande** (très pertinent / pertinent / marginal / non pertinent) ; niveau 3 : nombres et décomposition ; jamais une probabilité de gagner |
| Dépendances | seuil de pertinence (Q14), filtrage `A(S)` (Q15), arbitrage (Q13), forme d'une entrée de Playbook (Q16), ancrage (Q17) |

## 4. Décision et pourquoi

**Décision proposée :**
1. La valeur d'une **option** est un **niveau absolu et indépendant** (pas une part d'un total de 100 %), ancré par des **bandes sémantiques** ; elle n'est ni normalisée ni une probabilité.
2. Chaque **indicateur** déclare son **échelle native** (plage et sens des bornes) ; l'enveloppe de résultat du Core porte donc (nom, valeur, **échelle**, statut, raison).
3. Un **coefficient de lecture** (ramener des indicateurs à des valeurs proches) est de **l'affichage seul** ; toute pondération qui influence la décision est un **poids du deck**, écrit dans le Playbook et versionné.
4. L'échelle commune n'existe qu'à la **couche des options**, où chaque option est comparée au seuil ; sa résolution est **grossière** : **0-10 retenue à titre provisoire** (entiers à l'affichage, bandes ancrées ; bascule possible vers 0-5, l'échelle des composantes du profil du livre), les grandeurs exactes (score, tempo de points, comptes, états terminaux) gardant leurs unités.
5. Une valeur n'a de sens qu'**avec son contexte d'évaluation** ; deux contextes ne se comparent pas.

**Pourquoi :**
- Des parts qui font 100 % **effacent le niveau de la situation** : 33 / 32 / 31 se lit pareil dans une excellente et dans une très mauvaise position. Le livre, lui, compare chaque action à un minimum, ce qui conserve le niveau.
- Le niveau de l'état se lit alors au nombre d'options qui franchissent le seuil (état fort : grand espace de décision ; état critique : espace quasi vide). Le coach peut dire « aucune option n'atteignait le seuil ».
- Un livre qui note ses composantes de 0 à 5 et **a supprimé un indice agrégé 0-100** (indépendance apparente de composantes qui se recouvrent, coefficients non mesurés, calibration suggérée à tort) justifie une résolution grossière et une valeur traçable jusqu'aux termes nommés qui la composent.
- C'est cohérent avec 3.5 (scores ≠ probabilités) et avec l'enregistrement de la version et des cases d'information (3.4).

**Alternatives considérées :**
- *Ordinal strict (rang seul)* : proposition initiale, **abandonnée** : elle perd le niveau de la situation et ne permet pas de dire « aucune option n'est pertinente ».
- *Calibrer par auto-jeu* (probabilité de gain) : **reportée**, pas refusée. Coûteuse, valable pour un niveau d'IA et pas pour un humain, à refaire à chaque pool de cartes.
- *Part d'un total (100 %)* : refusée comme mesure d'une option, pour la perte du niveau.
- *Échelle 0-100 commune à tous les indicateurs* : refusée ; fausse précision, et c'est l'indice que le livre a supprimé.

**Ce qui ferait changer la décision :**
- une infrastructure d'auto-jeu fiable et un usage précis qui exige une grandeur absolue (probabilité) ;
- un échec de l'ancrage par bandes : si des relecteurs indépendants n'arrivent pas à classer les mêmes positions de référence dans les mêmes bandes, l'échelle n'a pas de sens commun et il faut retomber sur un simple rang.

**Échelle de la couche des options (2026-10-21, provisoire) : 0-10.** Conditions : (1) des **bandes ancrées** sur l'échelle (ex. non pertinent / marginal / pertinent / très pertinent, bornes à fixer avec les positions de référence) ; (2) un **test d'accord** : si deux relecteurs placent la même position à plus d'un point d'écart, l'échelle est trop fine et on retombe sur 0-5 ; (3) entiers à l'affichage, calcul continu ou entier à décider. Ce n'est pas une probabilité (10 points ≠ 10 % par point). Vigilance : ne pas confondre avec les composantes du profil (0-5).

**Ancrage (Q17) :** le cas d'Utrecht est la **première position de référence** (extrémité « résultat forcé ») et un scénario de test, mais **un seul repère ne suffit pas** : il faut d'autres positions sur toute l'étendue de l'échelle (tes propres parties et snapshots, classées à la main, puis revues par une seconde personne).

## 5. Variables isolées

Aucune variable observée. L'étude fait apparaître des **notions d'échelle** à ajouter au catalogue (`../variables.md`) : *échelle native* et *ancrage* (colonnes) ; et, côté Playbook, le *jeu actif*, l'*étape courante* et l'*alignement* (voir `02-9-notation-v-d.md` et `../variables.md`).

## 6. Ce que ça change au modèle

- **Confirme :** décision 3.5 (scores ≠ probabilités) ; enregistrement de la version et des cases d'information (3.4) ; composante *alignement* du livre comme critère de comparaison au plan.
- **Précise :** l'enveloppe de résultat du Core porte une **échelle** ; le coefficient de lecture est séparé du poids.
- **Contredit :** rien dans les décisions posées ; corrige notre exemple initial « parts sur 100 % ».
- **Nouveau :** le **contexte d'évaluation** et la **bande de pertinence** (termes du projet).
- **Questions ouvertes touchées :** Q4 (réponse proposée), Q13, Q14, Q15, nouvelles Q16 (forme d'une entrée de Playbook) et Q17 (ancrage).

## 7. Suites

- Dictionnaire : « Contexte d'évaluation », « Bande de pertinence », « Échelle native », « Coefficient de lecture », « Alignement » (créés ou à valider).
- Catalogue de variables : colonnes *échelle native* et *ancrage*.
- À tester sur : chapitre 5 (comment le livre définit `θ(S)`, et s'il varie avec l'état) ; chapitre 9 (composante alignement ; rubrique de notation 0-5) ; cas d'Utrecht (positions de référence pour l'ancrage).
- Fiches liées : `02-9-notation-v-d.md`, `16-109-limites.md`, `02-16-bilan-cadrage.md`.
