# La boucle de revue en deux passes — fiche d'étude

| | |
|---|---|
| **Concept** | Méthode en deux passes (cinq questions, puis outils techniques seulement en cas de désaccord) ; usage solo et en équipe ; boucle `État → Objectif → Ligne → Conversion → Information → Restriction → Verdict` |
| **Source** | Unité `11`, ouverture, « How to Read Chapter 9 » et §9.1 p. 85-88 — [`11-chapter-9-practical-review-framework.md`](../../books/mathematics-of-winning-positions/document/sections/11-chapter-9-practical-review-framework.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : le coach sort d'abord le résumé « cinq questions » (niveau 1-2) ; le détail de calcul (niveau 3) n'apparaît que sur demande ou en cas de désaccord entre deux lignes** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

Le chapitre veut un seul usage : prendre une position réelle, comparer deux lignes candidates et dire pourquoi l'une crée le meilleur futur. **Première passe, cinq questions** : (1) quel est l'état stratégique complet (score, plateau, texture de main, runes, souplesse, continuations plausibles de l'adversaire) ; (2) que cherche à maximiser chaque deck *maintenant* (l'objectif qui compte, pas l'étiquette d'archétype) ; (3) quels futurs crée chaque ligne (réponse propre, gênée, punitive) ; (4) quelle ressource ou restriction porte le verdict ; (5) qu'est-ce qui rendrait la conclusion fausse (l'hypothèse cachée et l'observation qui l'inverserait). **Seconde passe** : revenir à la formule ou au graphe seulement quand deux personnes ne s'accordent pas sur l'objet comparé ; la notation ne remplace jamais la phrase finale en langage de jeu. En solo, la version compressée : « je préfère la ligne A parce qu'elle améliore X, préserve Y et évite Z ; je changerais d'avis si l'hypothèse Q est fausse ». La boucle de revue est la forme pratique de la récurrence principale : l'erreur la plus fréquente est de surévaluer l'état visible (facile à voir) et de sous-évaluer l'état futur (hypothétique).

## 2. La question qu'il pose pour le moteur

Quelle est la forme de la sortie du coach, et comment éviter que le détail technique cache la phrase utile ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | état (public + main) et plage inférée |
| Portée | universel (Core) pour la forme ; contenu propre au jeu |
| Nature | interprétation (revue) |
| Moment | revue de Snapshot ; version courte possible en partie |
| Échelle | qualitatif |
| Coach | niveau 1-2 : cinq questions ; niveau 3 : le détail |
| Dépendances | `10-8-1` (huit questions), `11-9-3` (profil), `06-4-6`, Snapshot de l'IA |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Gabarit de sortie en cinq lignes** : état, objectif, futurs de chaque ligne (propre / gênée / punitive), ressource ou restriction qui porte le verdict, hypothèse qui l'inverserait. Il reprend la checklist de `10-8-1` en version compressée.
2. **Deux passes = deux niveaux d'affichage.** Passe 1 = niveau 1-2 (par défaut). Passe 2 = niveau 3, ouvert sur demande ou quand l'utilisateur compare deux lignes qu'il juge proches ; il montre le terme précis (valeur, plage, conversion, pression, risque) qui explique le désaccord.
3. **La dernière phrase est toujours en langage de jeu.** Une trace chiffrée ou technique ne peut pas être la sortie finale : la phrase conditionnelle (`11-9-3`) est obligatoire.
4. **Usage solo = version compressée par défaut** (la phrase « je préfère… parce que… sauf si… »). L'usage en équipe (profils complets comparés) correspond au mode analyse/test, pas au mode partie.
5. **La récurrence `V = U + γ·max E[V]`** du livre est celle de notre évaluateur (cadrage `02-9`) ; la boucle de revue n'ajoute pas de calcul, elle fixe l'ordre de lecture : état et objectif d'abord, puis ligne, puis effets.

**Pourquoi :** cela garde le coach lisible pour un débutant et réserve la technique aux désaccords réels.

**Alternatives considérées :** *afficher toujours le profil complet* : refusé (surcharge) ; *seulement la phrase* : refusé (non vérifiable).

**Ce qui ferait changer la décision :** si les joueurs testeurs ne s'y retrouvent pas avec cinq lignes (alors réduire à trois).

## 5. Variables isolées

*Aucune nouvelle.* Le gabarit réutilise les termes déjà au catalogue.

## 6. Ce que ça change au modèle

- **Confirme :** niveaux d'affichage 1-3 ; récurrence de valeur.
- **Précise :** gabarit en cinq lignes et phrase finale obligatoire.
- **Questions ouvertes touchées :** Q22.

## 7. Suites

- Dictionnaire : « Review loop », « Two-pass method » à créer si absents.
- À tester sur : le cas d'Utrecht (`12-9-17`) rendu en cinq lignes.
