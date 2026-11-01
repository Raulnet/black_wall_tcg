# Moteurs de conquête, puissance remplaçable et coût d'interaction — fiche d'étude

| | |
|---|---|
| **Concept** | Moteur de conquête ; puissance remplaçable (*replaceable might*) ; surengagement ; coût d'interaction d'un champ de bataille ; efficacité de conquête `η_conquête(L)` |
| **Source** | Unité `08`, §6.3 p. 62-63 — [`08-chapter-6-matchups.md`](../../books/mathematics-of-winning-positions/document/sections/08-chapter-6-matchups.md) ; reprise en `11` §8.2 / §9.10 (mauvaise victoire) |
| **Date / auteur** | 2026-10-22 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : juger une conquête sur la continuation qu'elle ouvre ; puissance remplaçable et coût d'interaction comme propriétés dérivées des cartes** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

Certains decks proactifs sont des **moteurs de conquête** : au lieu de mettre toute leur puissance sur un seul champ de bataille, ils font des tentatives répétées et peu chères, et demandent si l'adversaire peut répondre sans abîmer son propre plateau. Le livre prend l'exemple de Viktor, qui crée à répétition des recrues à 1 coût : une partie de la puissance engagée est **remplaçable**, la base reste prête pour la conquête suivante.

Principe : **surengager sur un champ de bataille peut être une perte de tempo même si on le gagne.** Si trop de puissance est mise dans un maintien, l'adversaire le reconquiert plus facilement que le joueur ne reconstruit le plateau derrière, et celui-ci perd à la fois le lieu et la flexibilité qui rendait le plan répétable. Autre cas : *Ferrous Forerunner* peut être conquis, mais son *deathknell* produit assez de plateau pour punir la séquence suivante ; la conquête reste possible, la ligne qui commence après est perdante. La carte **augmente le coût d'interagir** avec le champ de bataille.

La question à poser n'est pas « puis-je conquérir ? » mais « **quelle continuation commence si je conquiers par là ?** ». La formule compare le gain d'état à la somme des coûts de puissance, de tempo et de cartes, et rappelle que les points ne sont pas comptés deux fois.

## 2. La question qu'il pose pour le moteur

Comment l'IA évalue-t-elle une conquête sur sa continuation, sans une recherche profonde ? Comment reconnaître une puissance remplaçable et un déclencheur de mort qui punit ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | partiellement : puissance engagée, base, cartes en jeu sont publiques |
| Portée | plugin |
| Nature | décision (valeur d'une conquête) et interprétation (mauvaise victoire) |
| Moment | partie (continuation à une étape) et revue (plus profond) |
| Échelle | classes : conquête saine / chère / piège ; surengagement : léger / net |
| Coach | niveau 2 : « tu as gagné le lieu mais perdu ta base » / « la conquête ouvrait sa meilleure ligne » |
| Dépendances | `07-5-2` (pression), `07-5-3` (tempo, ramp coupé), `07-5-4` (menace, premier entrant), `06-4-4` (punish), Q30, Q31 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Une conquête se juge sur la continuation qu'elle ouvre**, à **une étape** en partie : après la conquête, quelles sont les lignes de la plage adverse qui s'ouvrent et quelle est la pire pour nous ? C'est la mauvaise victoire (*bad win*) du livre : une réussite locale avec une continuation pire qu'une alternative réaliste. En revue, la profondeur peut augmenter.
2. **Puissance remplaçable = propriété de l'index général des cartes** (décision Q31, index hors AST) : une carte ou un deck qui **crée de la puissance peu chère de façon répétée** (effet `create` à faible coût, répétable). Elle se lit dans l'AST (type d'effet, coût, cadence) et se fige au build.
3. **Coût d'interaction d'un champ de bataille** = ce que l'adversaire paie pour le prendre, y compris la **conséquence déclenchée** (un *deathknell* qui produit du plateau). C'est une relation de l'**analyse d'interactions** (note `chaine-de-construction`, §6) : notre unité sur le champ de bataille → événement « meurt » → déclencheur adverse. Elle demande la table « effet → événement émis ».
4. **Surengagement = ratio entre la puissance engagée sur un champ de bataille et la puissance conservée en base**, en classes (léger / net). Un seuil de classe est une donnée du deck (une stratégie à puissance remplaçable tolère plus d'engagement).
5. **Les points ne sont pas comptés deux fois** (livre) : la valeur de l'état d'arrivée contient déjà le point gagné.
6. **Cohérence avec la décision du vecteur** (`06-4-7`) : le coût de la conquête reste un vecteur (puissance, tempo, cartes) ; on le compare par dominance (`08-6-2`), sans somme normalisée.
7. **Un moteur de conquête est un Play, pas une étiquette de deck** : « tenter à répétition à faible coût » est une famille de lignes, et le tour clé (garder une base prête) est son critère d'arrêt.

**Pourquoi :** une évaluation immédiate de la conquête (« je gagne le lieu ») fait précisément l'erreur que le livre décrit ; une continuation à une étape reste calculable en partie. La puissance remplaçable est lisible dans l'AST, donc figeable sans logique propre à un deck.

**Alternatives considérées :** *valeur immédiate du lieu* : refusée ; *recherche profonde en partie* : repoussée (coût) ; *étiquette « deck de conquête »* : refusée (rôles créés, `08-6-1`).

**Ce qui ferait changer la décision :** des positions où une seule étape de continuation ne détecte pas le piège (déclencheur en deux temps).

## 5. Variables isolées

| Variable | Notes |
|---|---|
| puissance remplaçable (carte) | propriété de l'index général, dérivée de l'AST |
| puissance engagée sur un champ de bataille | public |
| puissance conservée en base | public |
| surengagement | classe dérivée |
| continuation de conquête | lignes de la plage ouvertes par la conquête ; dérivée |
| coût d'interaction d'un champ de bataille | dérivée ; dépend du graphe d'interactions |

## 6. Ce que ça change au modèle

- **Confirme :** index général (Q31), graphe d'interactions, mauvaise victoire, plage de lignes.
- **Précise :** la conquête se juge à une étape de continuation.
- **Touche :** Q30, Q31. **Pas de nouvelle question** (déjà couvert par Q26, Q30, Q31).

## 7. Suites

- Dictionnaire : « Bad win » (colonne moteur) ; nouveaux : « Puissance remplaçable », « Surengagement », « Coût d'interaction ».
- À tester sur : un scénario scripté de type Viktor (conquêtes répétées, base conservée) contre un surengagement ; un scénario *Ferrous Forerunner* (conquête punie).
