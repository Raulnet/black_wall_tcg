# Priorité à l'état terminal — fiche d'étude

| | |
|---|---|
| **Concept** | Priorité à l'état terminal (*Terminal-State Priority*) ; balayage terminal ; erreur de hiérarchie ; ordre des portes avant la comparaison des futurs |
| **Source** | Unité `12`, §9.17 p. 98 et p. 101-103 — [`12-section-9-17-terminal-state-priority-utrecht-case-study.md`](../../books/mathematics-of-winning-positions/document/sections/12-section-9-17-terminal-state-priority-utrecht-case-study.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : cinq portes ordonnées avant toute comparaison de futurs ; balayage terminal déclenché par la distance au score ; l'audit de réponse s'appuie sur les ressources publiques de l'adversaire** — questions ouvertes tranchées en §8 |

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

## 8. Réponse à Q38 (2026-11-01, Raulnet)

**(a) Bornes du balayage terminal : le but et le budget du tour, aucun nombre de nœuds choisi.**
1. La recherche ne regarde que le **tour courant** (porte 1) ou le prochain tour adverse (porte 2) ; jamais au-delà.
2. Elle ne génère que les actions qui **rapprochent du but** : marquer un champ de bataille, retirer ou déplacer ce qui l'empêche, libérer les ressources qui le permettent. Une action qui ne touche ni à un lieu de score ni aux ressources du tour n'entre pas dans l'arbre : c'est l'**élagage par but**.
3. Chaque branche s'arrête quand le **vecteur de réservations du tour** (`04-2-2`) est épuisé : runes, cartes, actions disponibles. Le budget du tour est la borne ; il est fini par règle, donc le balayage termine sans plafond artificiel.
4. La porte répond *trouvé* (avec la séquence) ou *non trouvé* ; elle ne répond jamais « interrompu ».

*Écartées :* un plafond de nœuds mesuré (figé avec sa provenance, admissible ailleurs, mais une porte 1 qui s'arrête avant d'avoir fini contredit « aucune valeur ne bat un état terminal ») ; l'exhaustif sans élagage (temps non borné sur les mains larges, pour des séquences qui ne peuvent pas marquer).

**(b) L'audit de réponse (porte 4) gagne la classe « incertain »**, à côté des trois degrés du point 5 (*aucune réponse possible* / *réponse possible mais limitée* / *réponse ouverte*) : les trois degrés disent **combien** l'adversaire peut répondre, « incertain » dit qu'on **ne sait pas s'il peut** ; ce n'est pas un degré de plus mais un aveu. « Incertain » quand l'adversaire n'a **aucune rune prête** mais que sa plage de lignes (`06-4-3`) contient des cartes à coût nul lisibles dans l'index général (Q31), ou que **notre propre séquence déclenche** un de ses effets publics (unités, gear, légende). La porte **ne bloque pas** sur incertain : la victoire forcée est jouée, et le coach dit « sous réserve d'une réponse gratuite », avec les cartes candidates au niveau 2. *Écartées :* pas de classe incertain (les cartes gratuites comptées en « réponse limitée » bloqueraient des victoires réelles) ; incertain bloquant (on redescendrait à la comparaison de futurs devant une victoire presque sûre, l'erreur de hiérarchie que le cas dénonce).

**Ce qui la renverserait :** si, sur les scénarios, des victoires annoncées « sous réserve » sont contrées souvent par des réponses gratuites, la classe incertain gagne une lecture de plausibilité (par la plage), toujours sans bloquer.
