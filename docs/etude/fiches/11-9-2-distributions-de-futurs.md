# Des distributions de futurs, pas le meilleur futur — fiche d'étude

| | |
|---|---|
| **Concept** | Évaluer une ligne par la distribution des futurs qu'elle rend probables (propre / gênée / punitive), pas par sa meilleure branche ; `E[V(S_a)]=Σ P(S'|S,a)·V(S')` |
| **Source** | Unité `11`, §9.2 p. 88 — [`11-chapter-9-practical-review-framework.md`](../../books/mathematics-of-winning-positions/document/sections/11-chapter-9-practical-review-framework.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : la sortie du calcul d'une option est une petite distribution de classes avec plausibilité, résumée par une valeur attendue et un pire cas ; jamais la meilleure branche** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

Une ligne ne se juge pas par le meilleur futur qu'elle peut créer mais par **la distribution des futurs qu'elle rend probables** : certains propres, certains gênants, certains punitifs. Le piège classique est de comparer la meilleure branche d'une ligne à la branche moyenne d'une autre. C'est le pont entre la théorie (espérance) et la revue pratique : on compare des distributions, honnêtement.

## 2. La question qu'il pose pour le moteur

Le plan listait cette question : la sortie du calcul est-elle **une valeur** ou **une distribution** ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | plage inférée (probabilités relatives) |
| Portée | universel (Core) |
| Nature | calcul |
| Moment | partie et revue |
| Échelle | trois classes de futur par option, plausibilité en classes |
| Coach | niveau 2 : « si… alors… sinon… » ; niveau 3 : la distribution |
| Dépendances | `06-4-3` (plage), `08-6-4` (trois classes de réponse), `07-5-1` (`D(S)` par espérance), Q14, Q28 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **La sortie d'une option est un triplet (propre, gênée, punitive)**, chacun avec : (a) l'état d'arrivée (valeur en bande), (b) la plausibilité relative de la branche (classes, pas de pourcentage), (c) le vecteur de coût. C'est la même structure que les « trois réponses » d'un Play (`08-6-4`).
2. **Deux résumés calculés** : **valeur attendue** (pondérée par les classes de plausibilité, utilisée pour le filtre `D(S)`, décision Q28) et **pire cas** (la branche punitive plausible, utilisée par le test de menace `07-5-4` et par le profil de l'IA prudent). C'est exactement la décision déjà prise : l'évaluateur renvoie les deux par option.
3. **Interdit : comparer la meilleure branche d'une option à la moyenne d'une autre.** Le moteur compare toujours les mêmes résumés. Un test de non-régression vérifie qu'aucune comparaison n'utilise un résumé différent des deux côtés.
4. **Quand la plage est large**, la distribution l'est aussi : le coach le dit (confiance faible, `11-9-3`) plutôt que de forcer un chiffre.
5. **Pas de probabilités chiffrées** en v1 (cohérent avec `06-4-3`) ; si une calibration existe un jour, elle remplace les classes sans changer la structure.

**Pourquoi :** cela répond à la question du plan et reprend des décisions déjà prises (valeur attendue + pire cas), donc sans nouveauté.

**Alternatives considérées :** *valeur unique* : refusée (cache le risque) ; *distribution complète chiffrée* : repoussée (pas de calibration).

**Ce qui ferait changer la décision :** des positions où les trois classes ne suffisent pas à séparer deux options visiblement différentes.

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| distribution de futurs d'une option (3 branches + plausibilité) | dérivée | donnée de trace |
| valeur attendue / pire cas d'une option | dérivée | filtre `D(S)` / test de menace |

## 6. Ce que ça change au modèle

- **Confirme :** Q28 (valeur attendue + pire cas) ; trois classes de réponse.
- **Répond à :** « valeur seule ou distribution ? » → distribution résumée.
- **Questions ouvertes touchées :** Q14, Q22.

## 7. Suites

- Dictionnaire : « Future distribution » à créer si absent.
- À tester sur : deux options dont la meilleure branche est opposée à la moyenne.
