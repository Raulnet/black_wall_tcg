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
