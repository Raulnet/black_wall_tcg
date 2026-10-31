# Priorité à l'état terminal — fiche d'étude

| | |
|---|---|
| **Concept** | Priorité à l'état terminal (*Terminal-State Priority*) ; balayage terminal ; erreur de hiérarchie ; ordre des portes avant la comparaison des futurs |
| **Source** | Unité `12`, §9.17 p. 98 et p. 101-103 — [`12-section-9-17-terminal-state-priority-utrecht-case-study.md`](../../books/mathematics-of-winning-positions/document/sections/12-section-9-17-terminal-state-priority-utrecht-case-study.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **proposée : cinq portes ordonnées avant toute comparaison de futurs ; balayage terminal déclenché par la distance au score ; l'audit de réponse s'appuie sur les ressources publiques de l'adversaire** — *en attente de validation* |

## 1. L'idée

Avant de comparer des futurs, il faut vérifier si la position contient déjà un **résultat terminal forcé**. La valeur d'un état futur n'a de sens que tant que la partie a un futur. Le cas d'étude montre un joueur sophistiqué qui prépare un maintien contre la prochaine phase d'engine adverse alors qu'une ligne gagnait immédiatement : il a résolu le problème défensif futur avant de se demander si l'adversaire devait recevoir un autre tour. Le livre le qualifie d'**erreur de hiérarchie**, pas d'erreur de calcul. L'ordre à suivre dès qu'une position approche du seuil de score : (1) **victoire forcée maintenant** ; (2) **prévention d'une défaite forcée** (une ligne terminale adverse à arrêter) ; (3) **légalité et arithmétique** (runes, timing, mouvement, étourdissement ou retrait, modificateurs de champ de bataille) ; (4) **audit de réponse** (l'adversaire garde-t-il une interruption significative ?) ; (5) seulement alors, **comparaison des futurs** (souplesse, conversion, information, pression). Le balayage tient en cinq questions : une ligne légale marque-t-elle les points nécessaires ? les coûts sont-ils payables ? l'adversaire a-t-il une réponse ? la ligne survit-elle aux modificateurs visibles ? si tout est oui, quelle valeur reste-t-il à préserver la souplesse ? (aucune : la souplesse n'a de valeur d'option que s'il reste plusieurs branches pertinentes). Contre-avertissement : ne pas laisser l'accent mis sur la valeur future apprendre à se méfier de la valeur immédiate quand elle est terminale. Entraînement : un balayage terminal de dix secondes, fait par les deux joueurs avant d'écrire un profil ; un désaccord sur l'existence d'une ligne terminale est tactique et se règle avant toute note stratégique.

## 2. La question qu'il pose pour le moteur

C'est le candidat (a) de Q13 (arbitrage étagé). Comment calculer le balayage terminal, quand le déclencher et que faire de l'incertitude sur la main adverse ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | score, plateau, runes (publics) ; main du joueur ; ressources adverses prêtes (publiques) |
| Portée | universel (Core) pour l'ordre des portes ; la recherche de séquences est propre au jeu (plugin) |
| Nature | calcul (porte) et interprétation (revue) |
| Moment | partie (chaque décision proche du seuil) et revue |
| Échelle | binaire pour les portes 1-2 ; classes pour la porte 4 |
| Coach | niveau 1 : « tu avais une ligne gagnante » ; niveau 3 : la séquence |
| Dépendances | `07-5-3` (`N(s)`), `07-5-1` (`A(S)`), Q13, Q29 (règle du dernier point, horloge), Q14 (coût de l'énumération) |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Les cinq portes du livre sont la liste des portes de Q13**, dans cet ordre : *victoire forcée* → *défaite à empêcher* → *légalité et arithmétique* → *audit de réponse* → *comparaison de futurs*. Aucune comparaison de futurs n'est faite tant qu'une porte 1 ou 2 est ouverte.
2. **Déclenchement par la distance au score.** Le balayage de la porte 1 s'active quand le joueur peut **terminer ce tour-ci** : `N(s)≤1` pour lui, en partant du nombre de points possibles ce tour (battlefields, `07-5-3`) ; celui de la porte 2 quand l'adversaire peut terminer à son prochain tour (`N(adv)≤1`). Hors de ces cas il est inactif (coût nul). Le critère exact est une donnée de plugin.
3. **Porte 1 = recherche bornée de séquences à l'intérieur d'un tour.** Elle énumère des **séquences d'actions du tour** (pas des tours) à état de l'adversaire **inchangé tant qu'il n'a pas de réponse** ; elle utilise les actions de `A(S)` mais élague par un but unique (atteindre le score de victoire). Elle ne s'exécute que sur **notre information complète** (notre main, plateau public). Le coût d'énumération est borné par un plafond de profondeur et de noeuds (Q38).
4. **Porte 3 inclut la règle du dernier point** : conquérir le dernier point exige d'avoir marqué **chaque champ de bataille ce tour-là**, sinon on pioche à la place (règle 473.1.b ; variante équipe : 491.8.g). Le balayage doit donc évaluer **les deux** conquêtes dans le même tour (c'est ce que fait la ligne gagnante du cas). À vérifier : cette règle est-elle appliquée par le moteur dans la simulation de séquences ?
5. **Porte 4 = audit de réponse sur les ressources publiques.** L'incertitude sur la main adverse **s'effondre** quand l'adversaire n'a **aucune rune prête** : il ne reste que les effets gratuits de sa zone de jeu et les cartes à coût nul de sa plage (lisibles dans l'index général, `Q31`). Le moteur classe : *aucune réponse possible* / *réponse possible mais limitée* / *réponse ouverte*. Seul le premier cas rend la ligne terminale **forcée** ; dans les autres, la ligne devient un candidat de comparaison de futurs avec sa branche punitive.
6. **Erreur de hiérarchie = classe d'erreur de revue.** Elle s'ajoute aux six classes de `10-8-4` comme septième : *hiérarchie* (le joueur a résolu un problème de futur avant de vérifier qu'il en restait un). Elle est détectée quand la porte 1 était ouverte au tour de la décision.
7. **Contre-avertissement implémenté.** Le moteur ne pénalise jamais une ligne terminale pour manque de souplesse : la souplesse n'est pas évaluée si la porte 1 est ouverte.
8. **Désaccord tactique.** Si la porte 1 ou la porte 3 est contestée, le coach affiche **la séquence exacte** (niveau 3) avant toute note stratégique, comme le demande le livre.

**Pourquoi :** c'est le seul cas où le livre dit explicitement que son propre cadre a un mode de défaillance (valoriser le futur quand le présent est terminal) ; le placer en première porte le corrige.

**Alternatives considérées :** *traiter la victoire comme une forte valeur d'état* : refusée (aucune valeur ne bat un état terminal) ; *balayage à chaque tour* : refusé (coût inutile loin du seuil).

**Ce qui ferait changer la décision :** des positions où l'audit de réponse est incertain même sans rune prête (cartes gratuites, effets déclenchés par notre séquence) ; il faudra alors une troisième classe « incertain » dans la porte 4.

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| porte terminale ouverte (1 ou 2) | dérivée (balayage) | condition d'arbitrage |
| séquence terminale trouvée | dérivée | donnée de trace (niveau 3) |
| réponses possibles de l'adversaire (aucune / limitée / ouverte) | public (ressources prêtes) + index | classe |
| plafond de recherche du balayage (profondeur, noeuds) | version | paramètre |
| critère de déclenchement du balayage | plugin | paramètre (`N(s)`) |

## 6. Ce que ça change au modèle

- **Confirme :** Q13 candidat (a) ; `N(s)` comme déclencheur ; règle du dernier point (Q29).
- **Précise :** liste ordonnée de cinq portes ; septième classe d'erreur ; recherche bornée dans le tour.
- **Questions ouvertes touchées :** Q13, Q14, Q29 ; nouvelle Q38.

## 7. Suites

- Dictionnaire : « Terminal-State Priority », « Terminal scan », « Hierarchy error » (créer / colonne moteur).
- Variables reportées dans `../variables.md` : oui.
- À tester sur : le cas d'Utrecht (`12-9-17-cas-utrecht`).
