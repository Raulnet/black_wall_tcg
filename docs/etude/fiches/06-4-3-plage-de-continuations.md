# Lire des plans : plage de continuations — fiche d'étude

| | |
|---|---|
| **Concept** | Lire des plans plutôt que des cartes ; mise à jour bayésienne ; plage de continuations `R(S\|O)` |
| **Source** | Unité `06`, §4.2 p. 33-34 et §4.3 p. 35-36 — [`06-chapter-4-information.md`](../../books/mathematics-of-winning-positions/document/sections/06-chapter-4-information.md) |
| **Date / auteur** | 2026-10-21 — brouillon Claude, à valider par Raulnet ; **validée le 2026-10-22** |
| **Décision** | **validée (2026-10-22) : plage = ensemble de lignes (Plays adverses) avec une plausibilité relative** |

## 1. L'idée

Les joueurs expérimentés se demandent quel **objectif** suggère la suite de décisions de l'adversaire, pas quelle carte il tient. Chaque observation change la plausibilité relative des explications sans donner de certitude (mise à jour de Bayes). La **plage de continuations** est l'ensemble des lignes futures qu'un joueur peut encore représenter, compte tenu de sa decklist, de son mulligan, des unités jouées, des runes laissées ouvertes, des champs de bataille refusés et des occasions manquées. Une ligne reste dans la plage si sa plausibilité dépasse un minimum `ε`. Une petite unité sur un champ de bataille peut être une sonde, pas l'investissement réel.

## 2. La question qu'il pose pour le moteur

Quelle est la forme de la plage (liste, distribution, autre) ? D'où viennent les « lignes » ? Que vaut `ε` et sur quelle échelle ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | non : inférée |
| Portée | contrat de croyance dans le plugin ; candidat Core plus tard |
| Nature | décision (la plage sert à choisir le coup qui rend inefficace la partie forte de la plage) |
| Moment | partie (incrémentale) et revue (recalcul) |
| Échelle | plausibilité **relative** par ligne, classes qualitatives en première version |
| Coach | niveau 2 : « il représente surtout ces lignes-là » |
| Dépendances | 4.1, 4.4, 4.5, 4.6 ; Playbook et magasin des Plays (§3.10) ; Q14, Q22 |

## 4. Décision et pourquoi

**Décision validée (2026-10-22) :**
1. Une **ligne** est une référence à un **Play ou plan du catalogue adverse** (même entité que nos Plays, §3.10). La plage est un ensemble de lignes avec une plausibilité relative.
2. **Niveau 1** (pas de decklist adverse) : a priori tiré du catalogue de la **légende** (si elle est publique, à confirmer). **Niveau 2** : affiné par la decklist adverse (les lignes qui exigent des cartes absentes de la liste sont retirées).
3. La plausibilité est **relative et normalisée à l'intérieur de la plage** : normaliser est naturel pour une croyance (alternatives qui se partagent la plausibilité), contrairement à la valeur d'une option (§3.8). En première version, **classes qualitatives** (peu plausible / plausible / dominante) plutôt que probabilités calculées.
4. `ε` est un **seuil d'inclusion sur l'échelle de plausibilité**, **distinct de `θ`** (seuil de valeur d'une option, échelle 0-10). Il ne se lit donc pas sur l'échelle des valeurs d'options. Sa forme (absolue ou relative à la ligne dominante) reste à fixer.
5. **Une observation faible n'élimine jamais une ligne** ; seule une impossibilité dure (carte déjà épuisée, règle) le fait.
6. Le suivi des **cartes** reste une couche secondaire (cases « comptage », « probabilités de pioche »), pas la forme principale de la croyance.

**Pourquoi :**
- Le livre déplace l'inférence des cartes vers les plans ; c'est aussi cohérent avec 3.3 (l'IA ne voit pas la main).
- Réutiliser les Plays comme « lignes » évite un second vocabulaire et profite de la découverte de jeux.
- Les probabilités calculées demandent des vraisemblances non calibrées ; des classes suffisent pour un coach.

**Alternatives considérées :**
- *Distribution complète sur les mains possibles* : refusée comme forme principale (état énorme, hors sujet pour le livre) ; gardée en couche secondaire.
- *Familles génériques de lignes* (pression sur les champs de bataille, qualité de ressources à long terme, combo différé) : **repli** si les catalogues par légende sont trop coûteux à écrire (voir Q23).

**Ce qui ferait changer la décision :** des catalogues adverses impossibles à tenir à jour, ou des relecteurs qui n'arrivent pas à classer les lignes de la même façon.

## 5. Variables isolées

| Variable | Notes |
|---|---|
| plage de continuations | ensemble de lignes avec plausibilité relative ; inféré ; case : decklist adverse (niveau 2) |
| ligne (référence de Play adverse) | donnée du catalogue |
| seuil d'inclusion `ε` | paramètre de connaissance, sur l'échelle de plausibilité |

## 6. Ce que ça change au modèle

- **Confirme :** 3.3 ; service de croyance ; légende publique comme a priori (piste).
- **Précise :** le contenu de la section Connaissance du Snapshot de l'IA : une plage de lignes, pas une distribution de mains.
- **Répond en partie à Q14 :** `ε` vit sur l'échelle de plausibilité, pas sur l'échelle des valeurs.
- **Nouveau :** Q23 (source des lignes adverses sans catalogue) ; Q24 (les lignes sont-elles exclusives ?).
- **Symétrie :** la même structure, vue par l'adversaire, est ce que nous **représentons** (croyance de second ordre ; voir 4.7).

## 7. Suites

- Dictionnaire : « Plage de continuations », « Observation », « Plausibilité d'une ligne ».
- Catalogue : plage de continuations, ligne, `ε`.
- À tester sur : scénarios scriptés (même observation, plage qui se réduit sans s'effondrer).

## 8. Réponse à Q23 (2026-11-01, Raulnet)

**Tranché : trois familles génériques de lignes en repli, remplacées par le catalogue de la légende dès qu'il existe.**

1. Quand la légende adverse n'a aucun catalogue de Plays, la plage de continuations porte **trois lignes toujours disponibles** : *pression sur les champs de bataille*, *qualité de ressources à long terme*, *combo différé*. Ce sont les familles nommées comme repli au point « alternatives » ; elles deviennent la **règle de départ**, pas une exception.
2. **La croyance ne reste jamais vide.** Une plage vide ferait tourner l'arbitrage sans adversaire représenté ; trois familles donnent au moins une référence contre laquelle lire les écarts (`06-4-5`) et les non-événements.
3. Dès qu'un **catalogue de Plays** existe pour la légende (magasin des Plays, Q22), il **remplace** les familles : on ne mélange pas des lignes d'un catalogue avec des familles génériques dans une même plage, la plausibilité relative ne serait pas comparable.
4. Les trois familles sont des **Plays génériques du magasin**, écrits en données comme les autres, avec une ligne normale et des tours clés grossiers : c'est ce qui permet au coach de les nommer (« il joue une ligne de pression de champ ») sans vocabulaire à part.

**Alternatives écartées :** *dériver les lignes du deck adverse observé* (sans carte vue, aucune ligne : la croyance resterait vide au premier tour, là où elle sert le plus) ; *familles d'abord puis dérivation* (non refusé sur le fond, mais c'est une seconde source de lignes qui demande sa propre fiche ; à rouvrir quand l'index d'interactions saura produire un Play depuis des cartes vues) ; *plage vide assumée*.

**Ce qui la renverserait :** si les trois familles ne séparent jamais deux adversaires en confrontation (tout le monde lu « pression de champ »), le jeu de familles s'affine (par domaine de runes, par exemple) avant de passer à la dérivation.

## 9. Réponse à Q24 (2026-11-01, Raulnet)

**Tranché : les lignes d'une plage sont compatibles.** L'adversaire peut en représenter plusieurs à la fois (menacer le champ de bataille et préparer un combo).

1. **Chaque ligne porte sa propre plausibilité**, mise à jour indépendamment par les classes signées de `06-4-6` : une observation qui renforce une ligne **n'affaiblit pas mécaniquement** les autres. Les plausibilités ne forment pas une distribution qui somme à un.
2. **La largeur de plage** (`06-4-6`) garde tout son sens : elle compte les lignes au-dessus de `ε`, et une partie où l'adversaire représente trois lignes est bien plus incertaine qu'une où il n'en représente qu'une.
3. **La ligne normale** (`06-4-4`) se lit **par ligne** : chaque Play adverse a la sienne, et un écart s'interprète contre la ligne qu'il concerne. Aucune ligne « dominante » n'est désignée par la croyance ; si l'arbitrage a besoin d'un pire cas, il le prend sur l'ensemble des lignes au-dessus de `ε` (`07-5-4`).

**Pourquoi :** c'est la forme compatible avec le portefeuille de plans de notre propre côté (plusieurs Plays viables en même temps) ; des lignes exclusives décriraient l'adversaire autrement que nous-mêmes. Et la plausibilité reste qualitative : une somme à un demanderait des vraisemblances calibrées que le dépôt refuse.

**Alternatives écartées :** *exclusives* (faux pour un deck à deux plans, et une mise à jour qui déplacerait de la masse d'une ligne à l'autre réintroduirait le calcul bayésien calibré) ; *compatibles avec un plan dominant* (la désignation d'une dominante est une décision de l'arbitrage, pas un état de la croyance ; la croyance expose les plausibilités, l'évaluateur en tire ce qu'il veut).

**Ce qui la renverserait :** si, en revue, les relecteurs lisent presque toujours l'adversaire sur une seule ligne et que la plage reste large sans raison, un mécanisme d'affaiblissement des lignes non confirmées (décroissance par non-événement, `06-4-5`) se règle **par ligne**, sans les rendre exclusives.

## 10. Réponse à Q25 (2026-11-01, Raulnet)

**Tranché : `ε` est un seuil absolu, une frontière de bande sur l'échelle de plausibilité.**

1. L'échelle de plausibilité est en **classes** (`06-4-6`) ; `ε` est la frontière entre deux d'entre elles (par exemple entre « écartée » et « possible »). Une ligne est dans la plage si sa classe est au-dessus de cette frontière, **seule**, sans regarder les autres lignes.
2. C'est la **même forme que `θ`** sur l'échelle de valeur des options (`07-5-1`) : deux seuils, deux échelles, une seule manière de les écrire. Comme `θ`, `ε` est une **donnée du deck** (Playbook), versionnée, constante en première version.
3. Cohérent avec Q24 : des lignes compatibles passent ou non le seuil chacune pour elle-même ; un seuil relatif aurait besoin d'une ligne dominante que la croyance ne désigne pas.

**Alternatives écartées :** *relatif à la ligne la plus plausible* (demande une distance entre classes et un point d'appui retiré par Q24) ; *pas de seuil* (toutes les lignes restent avec leur classe : non refusé comme représentation, « écartée » est bien une classe, mais la **largeur de plage** de `06-4-6` a besoin d'une frontière pour compter ; `ε` est cette frontière, et l'évaluateur peut toujours lire les lignes écartées s'il le veut).

**Ce qui la renverserait :** si la frontière constante laisse la plage vide (toutes les lignes écartées) sur des positions où un relecteur voit encore un adversaire, le repli est de **ne jamais vider la plage** (les familles génériques de Q23 restent au-dessus de `ε` par construction), pas de rendre `ε` relatif.
