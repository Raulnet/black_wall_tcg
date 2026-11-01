# L'expérience ne suffit pas : reconnaître des motifs — fiche d'étude

| | |
|---|---|
| **Concept** | Expérience contre raffinement ; compression de modèle ; reconnaître le *problème* plutôt que le plateau |
| **Source** | Unité `09`, §7.1-7.2 p. 67-69 — [`09-chapter-7-building-better-models.md`](../../books/mathematics-of-winning-positions/document/sections/09-chapter-7-building-better-models.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : le coach explique en « problèmes récurrents » (conversion, information, pression, objectif) et guide l'attention en revue ; l'apprentissage ne se mesure pas au nombre de parties** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

Jouer plus ne rend pas meilleur : l'expérience ne vaut que si elle change la façon d'interpréter les positions suivantes. Cent parties sans changer de compréhension, c'est une partie jouée cent fois. Le livre montre deux spectateurs devant la même partie rejouée : le débutant voit des combats, des cartes, des points ; l'expert voit qui a l'initiative, qui améliore discrètement son moteur de ressources, quel recyclage de rune « inoffensif » engage les deux tours suivants, quel passe change l'information. **Aucun ne voit plus d'information, ils l'organisent autrement.** Progresser, c'est **compresser** : remplacer des centaines de règles isolées par quelques problèmes qui les expliquent, et reconnaître « ce problème d'optimisation, je l'ai déjà vu » plutôt que « ce plateau, je l'ai déjà vu ». Les cartes changent à chaque extension, les problèmes rarement.

## 2. La question qu'il pose pour le moteur

Comment le coach fait-il passer un débutant de « je vois des cartes » à « je vois des problèmes », sans le noyer, et comment sait-il qu'il progresse ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | sans objet : concerne l'apprenant et le coach |
| Portée | universel (Core) ; les problèmes nommés sont ceux du livre, génériques |
| Nature | interprétation (pédagogie) |
| Moment | revue |
| Échelle | qualitatif |
| Coach | niveaux 2-3 ; c'est le fil conducteur de la revue |
| Dépendances | Q11 (modèle d'apprenant), `08-6-4` (familles récurrentes), `06-4-1` (moments où l'observation compte) |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Le coach nomme le problème avant la carte.** Chaque commentaire de revue relie le moment à un des quatre problèmes déjà définis (conversion de ressources, information, pression, objectif) et, quand elle existe, à une **famille de séquence** (`08-6-4`). Le débutant retient « c'est le problème du tempo », pas « c'est cette carte-là ».
2. **Guide d'attention en revue.** La revue signale d'abord les moments où un expert regarderait : **changement d'initiative**, **amélioration discrète du moteur de ressources** (ramp, gear), **recyclage de rune qui engage les tours suivants**, **passe qui change l'information des deux joueurs**. Ces quatre repères se calculent déjà (`07-5-2`, Q27, `06-4-1`) ; il suffit de les marquer sur la frise du Snapshot.
3. **Pas de mesure du progrès par le nombre de parties.** Le progrès est une **évolution des décisions sur une même structure** (même famille, même problème). Pour la v1, on enregistre seulement quels problèmes et quelles familles le joueur a déjà vus (le « termes déjà vus » de Q11) ; on ne note pas de niveau.
4. **Compression comme critère de qualité du Playbook.** Un contenu de Playbook qui ne s'applique qu'à une carte précise est suspect ; celui qui s'applique à une famille de positions est préféré (cohérent avec la règle « pas de logique propre à un deck », `08-6-3`).

**Pourquoi :** cela donne au coach une ligne directrice testable (« le commentaire cite-t-il un problème ? ») et réutilise des indicateurs déjà définis.

**Alternatives considérées :** *score de niveau du joueur* : repoussé (aucune calibration, Q11 ouverte) ; *commentaire centré sur les cartes* : refusé (il ne se transfère pas aux extensions).

**Ce qui ferait changer la décision :** si des joueurs testeurs ne retiennent pas mieux avec les problèmes qu'avec les cartes.

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| problème associé à un moment (conversion / information / pression / objectif) | dérivée | donnée d'affichage |
| repères d'attention (changement d'initiative, moteur, recyclage engageant, passe informative) | dérivée du Snapshot | paramètre d'affichage |
| problèmes et familles déjà vus | état du joueur | condition d'affichage (Q11) |

## 6. Ce que ça change au modèle

- **Confirme :** le coach explique par des termes décomposables ; Q11 (termes déjà vus).
- **Précise :** la revue s'ouvre par des repères d'attention marqués sur la frise.
- **Questions ouvertes touchées :** Q11, Q22.

## 7. Suites

- Dictionnaire : pas de nouveau terme (l'expérience contre le raffinement reste une idée de pédagogie).
- Variables reportées dans `../variables.md` : oui.
- À tester sur : une partie rejouée avec les quatre repères marqués, relue par un débutant.
