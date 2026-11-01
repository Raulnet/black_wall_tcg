# Revue d'une partie : le premier tour où l'avenir se rétrécit — fiche d'étude

| | |
|---|---|
| **Concept** | Revue avec le cadre ; premier tour où l'avenir devient plus étroit que celui de l'adversaire ; six classes d'erreur ; boucle « objectif → action → réponse → mise à jour » |
| **Source** | Unité `10`, §8.5 p. 82-83 — [`10-chapter-8-using-the-framework.md`](../../books/mathematics-of-winning-positions/document/sections/10-chapter-8-using-the-framework.md) ; reprise en `11` |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : le coach propose en premier le « tour de rétrécissement » ; chaque erreur reçoit une classe parmi six, reliée à un terme du moteur** — questions ouvertes tranchées en §8 |

## 1. L'idée

Une défaite se décide souvent **avant** le tour où elle devient évidente : l'erreur finale n'est que le moment où un dégât structurel plus ancien devient visible. Le livre propose de revoir **le premier tour où notre avenir est devenu plus étroit que celui de l'adversaire**, puis de classer les erreurs : **erreur d'état** (on a évalué le plateau visible, pas l'état stratégique) ; **d'objectif** (on a résolu le mauvais problème pour le deck ou le matchup) ; **de conversion** (des ressources dépensées pour trop peu de futur) ; **d'information** (on n'a pas mis à jour le modèle après les actions adverses) ; **de pression** (on a laissé disparaître nos bonnes options, ou on n'a pas vu les siennes se rétrécir) ; **de rôle** (on a joué l'attaquant ou le défenseur alors que l'état avait déjà changé les rôles). Classer transforme l'expérience en progrès : au lieu de « je n'aurais pas dû jouer ça », on dit « je jouais pour les points alors que la partie portait sur la souplesse ». La boucle pratique : identifier l'objectif, choisir l'action qui crée le meilleur futur, observer la réponse, mettre à jour le modèle.

## 2. La question qu'il pose pour le moteur

Comment trouver ce tour dans le Snapshot, et comment classer l'erreur sans jugement de résultat ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | historique complet de la partie (revue : état complet autorisé pour le joueur après coup) |
| Portée | universel pour la forme ; reconnaissance propre au jeu |
| Nature | interprétation (revue) |
| Moment | revue |
| Échelle | classes (six) |
| Coach | niveaux 2-3 |
| Dépendances | `07-5-1`, `07-5-2` (rétrécissement), `09-7-5` (`Ω`), `08-6-1`, `06-4-6`, Q13 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Tour de rétrécissement = premier état du Snapshot où le nombre de lignes viables `Ω` (ou la taille de `D(S)`) du joueur est durablement inférieur à celui de l'adversaire** (classes : « plus étroit » tenu **au moins deux états de suite**, pour ne pas se déclencher sur un creux passager ; même idée que l'hystérésis de Q18). Le coach propose ce moment **en premier** dans la revue, avant le tour de la défaite. Le seuil exact reste à calibrer sur des parties (Q37).
2. **Six classes d'erreur, chacune adossée à un terme moteur** :

| Classe | Terme moteur qui la détecte |
|---|---|
| état | écart entre l'évaluation du plateau visible et celle de l'état stratégique |
| objectif | plan principal du portefeuille ≠ celui qu'indique l'état (`08-6-1`, `09-7-4`) |
| conversion | gain d'état faible pour le vecteur de coût payé (`08-6-2`) |
| information | évidence signée non intégrée dans la plage (`06-4-6`) |
| pression | `D(S)` propre réduit sans contrepartie, ou celui de l'adversaire non exploité (`07-5-2`) |
| rôle | objectif joué (pousser/tenir) ≠ objectif de l'état (`08-6-1`) |

3. **On juge la décision, pas le résultat.** Chaque erreur se rapporte à l'information disponible à ce moment-là (case d'information du Snapshot), pas à ce qui est arrivé après. Le résultat est affiché à côté, étiqueté « chance / malchance » quand la plage donnait cette issue comme peu plausible. (Cela répond à la question du plan : le coach juge la décision.)
4. **Une erreur peut avoir plusieurs classes** ; on affiche d'abord celle dont la correction aurait changé le plus tôt le tour de rétrécissement.
5. **Boucle de la partie** (objectif → action → réponse → mise à jour) = le cycle déjà implémenté du Snapshot et de la plage ; la revue ne fait que le relire. Pas de structure nouvelle.
6. **Ce qui demande le simulateur** : savoir qu'une autre ligne aurait évité le rétrécissement est un contrefactuel ; en v1 le coach l'indique comme *hypothèse*, avec les prémisses écrites (`09-7-5`).

**Pourquoi :** cela donne un point d'entrée simple pour un débutant (un seul moment à regarder) et une classification qui s'appuie sur des termes déjà définis.

**Alternatives considérées :** *revoir seulement le tour de la défaite* : refusé (le livre) ; *classes d'erreur libres* : refusées (pas comparables d'une partie à l'autre).

**Ce qui ferait changer la décision :** si le « tour de rétrécissement » tombe trop souvent sur le tour de la défaite (le seuil est mal réglé).

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| tour de rétrécissement | dérivée du Snapshot | marqueur de revue |
| classe d'erreur (état / objectif / conversion / information / pression / rôle) | dérivée | étiquette de revue |
| étiquette chance / malchance | dérivée (plage) | donnée d'affichage |

## 6. Ce que ça change au modèle

- **Confirme :** pression = rétrécissement ; objectif ≠ archétype ; revue sur le Snapshot.
- **Précise :** le moment proposé dans la frise ; la règle « décision, pas résultat ».
- **Nouvelle :** Q37 (calibrer le tour de rétrécissement).
- **Questions ouvertes touchées :** Q11, Q18, Q22.

## 7. Suites

- Dictionnaire : « Mistake classes » à créer si absent.
- À tester sur : une partie figée avec un rétrécissement qui précède la défaite de deux tours.

## 8. Réponse à Q37 (2026-11-01, Raulnet)

**Tranché : classes et deux décisions, puis mesure ; aucun seuil chiffré.**

1. **L'écart se lit en classes**, jamais en nombre : `|D(S)|` du joueur contre celui de l'adversaire donne *plus étroit / comparable / plus large* (les classes de `07-5-2`). Aucune différence de `|D|` n'est choisie.
2. **« Durable » = tenu sur deux décisions consécutives du joueur**, pas deux événements : c'est le **minimum** qui distingue une tendance d'un creux, une propriété de la définition et non une calibration (un seul état est un instant ; deux sont la première tendance lisible). Même raison que l'hystérésis de Q18 : on ne se déclenche pas sur un passage.
3. **Puis on mesure**, en revue : si le tour trouvé tombe trop souvent sur le tour de la défaite, c'est la **lecture de `|D|`** (le regroupement des options, Q26, ou `θ`, Q14) qu'on corrige, pas le « deux ». Le coach note à chaque revue la distance entre le tour de rétrécissement et le tour de la défaite ; cette distance est une **mesure publiée**, jamais un réglage.

**Alternatives écartées :** *plusieurs candidats au choix du joueur* (plus honnête mais moins guidé ; gardé comme affichage de niveau 3 : le premier état plus étroit reste visible sous le tour retenu) ; *calibrer par simulation avant publication* (une valeur mesurée serait figée avec sa provenance, c'est admis ailleurs ; mais ici la variable à régler n'est pas un nombre, c'est une lecture en classes, et la simulation servira à corriger cette lecture).

**Ce qui la renverserait :** si deux decks relus par des joueurs donnent des tournants que la règle ne retrouve jamais, la définition du rétrécissement (par `|D|`) est à revoir, pas sa durée.
