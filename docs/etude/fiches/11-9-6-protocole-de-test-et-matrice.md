# Protocole de test, matrice de référence et compression — fiche d'étude

| | |
|---|---|
| **Concept** | Protocole de test en cinq étapes ; prédictions échouées conservées ; norme minimale d'un cas d'étude ; matrice de référence ; compression finale et verdict transparent |
| **Source** | Unité `11`, §9.13-9.16 p. 95-97 — [`11-chapter-9-practical-review-framework.md`](../../books/mathematics-of-winning-positions/document/sections/11-chapter-9-practical-review-framework.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : le protocole devient notre format de scénario de non-régression ; on conserve l'historique des prédictions révisées ; le verdict suit le gabarit « préférer A parce que… ; confiance… ; renverser si… »** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

**Protocole de test.** Pour trois positions d'une session : (1) **figer la position** (score exact, unités, lieux, runes, cartes connues, priorité, information du deck) ; (2) **nommer au moins deux lignes réalistes**, pas une ligne préférée contre une alternative volontairement faible ; (3) **écrire trois futurs** (réponse propre, gênée, punitive) pour chaque ligne ; (4) **profiler les lignes** (notes grossières, deux composantes porteuses) ; (5) **poser les hypothèses** (plage adverse, fréquence de réponse, affirmation de matchup) puis **tester et réviser** : le jeu répété change-t-il la ligne préférée ou seulement la confiance ? Le résultat le plus précieux est une **prédiction corrigée** : un cadre gagne en crédibilité quand il explique pourquoi son premier jugement a échoué (ligne normale sous-estimée, branche punitive surpondérée, rôle mal assigné). **On n'efface pas les prédictions échouées** : elles disent quelle composante ou hypothèse doit être recalibrée. **Norme minimale d'un cas publiable** : listes ou cœurs de deck, position complète, actions candidates, réponses modélisées, résultat réel si connu, conclusion après test ; les exemples hypothétiques illustrent, les cas reproductibles évaluent. La **matrice de référence** relie chaque concept à sa question de revue et à son objet en jeu. La **compression finale** : une ligne est bonne quand elle mène à une distribution d'états futurs que le deck valorise plus que les alternatives, après avoir compté conversion, mouvement d'information, restriction de l'adversaire, alignement de rôle et risque ; le verdict est transparent : « préférer A parce que… ; confiance moyenne parce que… ; renverser si… ». Un bon cadre n'élimine pas le désaccord : il le rend assez précis pour être testé.

## 2. La question qu'il pose pour le moteur

Le plan : « le protocole de test = base de notre jeu de non-régression ». Quelle forme concrète ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | état complet (test) |
| Portée | universel pour la forme ; contenu plugin |
| Nature | test |
| Moment | développement et validation |
| Échelle | verdict conditionnel |
| Coach | niveau 3 (explication de test) |
| Dépendances | `08-6-4` (triplet), `10-8-3`, `11-9-3`, Q21 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Un scénario de référence = une fiche** avec : position figée (état complet sérialisable dans le format de Snapshot) ; deux lignes candidates au moins, **réalistes** ; pour chaque ligne le triplet propre / gênée / punitive ; profil attendu (composantes en classes, deux porteuses) ; hypothèse décisive ; condition de renversement ; verdict attendu ; confiance attendue.
2. **Test automatique à deux niveaux.** (a) *Verdict* : le moteur préfère-t-il la ligne attendue ? (b) *Explication* : les deux composantes porteuses et l'hypothèse décisive sont-elles celles attendues ? Un scénario qui passe (a) sans (b) est signalé : le moteur a la bonne réponse pour une mauvaise raison.
3. **Historique des prédictions** : une révision d'un verdict attendu s'ajoute au scénario avec sa date et la cause (« ligne normale sous-estimée », « punition surpondérée », « rôle mal assigné »), jamais en remplaçant l'ancien verdict. C'est la règle 2 du dossier d'étude (réviser sans effacer) appliquée aux scénarios.
4. **Norme minimale d'un cas reproductible** : decks (ou cœurs), position complète, lignes candidates, réponses modélisées, issue réelle quand elle existe, conclusion. Elle devient le critère d'entrée d'un cas dans le jeu de test (les cas hypothétiques restent des exemples de coach).
5. **La matrice de référence** (concept → question de revue → objet en jeu) est un **index de lecture** du dictionnaire : elle n'ajoute pas de donnée.
6. **Le verdict final suit le gabarit du livre** : « préférer A parce que (composantes) ; confiance (classe) parce que (plage) ; renverser si (observation) ». C'est la sortie du coach en niveau 1-2 (`11-9-1`, `11-9-3`).

**Pourquoi :** le protocole est déjà un format de scénario ; l'ajouter à notre jeu de non-régression est direct et permet de tester l'explication autant que la décision.

**Alternatives considérées :** *tests de verdict seulement* : refusés (ne détectent pas une bonne réponse pour une mauvaise raison) ; *effacer les verdicts révisés* : refusé.

**Ce qui ferait changer la décision :** si les scénarios sont trop longs à écrire pour tenir un jeu de test utile (alors un format plus court pour les scénarios simples).

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| fiche de scénario de référence | donnée de test | jeu de non-régression |
| historique des verdicts révisés | donnée de test | traçabilité |

## 6. Ce que ça change au modèle

- **Confirme :** scénarios scriptés (`08-6-4`, `10-8-3`) ; règle « réviser sans effacer ».
- **Précise :** test à deux niveaux (verdict + explication).
- **Questions ouvertes touchées :** Q21, Q22.

## 7. Suites

- Dictionnaire : pas de nouveau terme.
- À tester sur : les trois scénarios de `10-8-3` et le cas d'Utrecht.
