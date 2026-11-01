# Pression et initiative — fiche d'étude

| | |
|---|---|
| **Concept** | Pression `P(a\|S)` ; initiative ; avantage d'espace de décision |
| **Source** | Unité `07`, §5.2 p. 50-52 et scénario Viktor p. 57 — [`07-chapter-5-pressure.md`](../../books/mathematics-of-winning-positions/document/sections/07-chapter-5-pressure.md) ; reprise en `11` §9.9 p. 93 |
| **Date / auteur** | 2026-10-22 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : pression et initiative = indicateurs dérivés qualitatifs, calculés sur la plage de lignes adverses** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

La **pression n'est pas l'agressivité** : un deck de contrôle ou de combo en crée aussi, et une position où il se passe peu de choses peut en contenir beaucoup. Elle naît du sentiment que **les bonnes options disparaissent**. Une action crée de la pression si l'adversaire a **moins de bonnes continuations après elle qu'avant**. Le livre la mesure par la part d'espace de décision adverse retirée : `P = 1 − |D_après| / |D_avant|`, entre 0 (rien n'a changé) et 1 (tout est retiré). Les branches sont comptées à égalité dans cette version accessible. Ce n'est pas une probabilité de gagner. La pression n'est pas une ressource : elle **émerge de l'état stratégique**.

L'**initiative** n'est pas « être devant ». Le joueur qui l'a est celui qui **pose les questions stratégiques** : il décide où engager les ressources et force les réponses. Elle ne se mesure pas à ce qu'on contrôle, mais à **qui dicte le problème d'optimisation**. On peut être derrière aux points et devant en espace de décision.

Trois remarques du livre pèsent sur le moteur : (1) compter exactement les branches n'est pas réaliste, l'important est de voir quand le graphe de bons futurs adverses est coupé ; (2) une **passe qui garde une interaction disponible** peut créer de la pression ; (3) la pression d'un tour peut avoir été créée **plusieurs tours plus tôt** (tour de développement forcé).

## 2. La question qu'il pose pour le moteur

Comment calculer l'espace de décision de l'adversaire alors que sa main est cachée ? Quelle forme donner à la pression et à l'initiative ? Comment les relier à nos snapshots ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | non : dérivées |
| Portée | plugin (le calcul dépend du jeu et du modèle adverse) ; idée générique |
| Nature | décision (valeur d'une option de pression) et interprétation (revue) |
| Moment | partie (approximation qualitative) et revue (calcul à chaque état) |
| Échelle | classes qualitatives en partie ; ratio possible en analyse |
| Coach | niveau 2 : « ce coup a coupé ses bonnes options » / « tu avais l'initiative malgré le retard aux points » ; niveau 3 : les lignes retirées |
| Dépendances | `07-5-1` (`D`, `θ`), `06-4-3` (plage), `06-4-7` (plage représentée), `06-4-4` (dégât au plan), Q20 (bluff), chapitre 6 (rôles) |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Pression et initiative sont des indicateurs dérivés**, jamais des états stockés ni des ressources.
2. **`D_adv` se calcule sur la plage de continuations**, pas sur ses actions réelles. L'IA ne voit pas la main adverse : son « espace de décision » est l'ensemble des **lignes adverses plausibles** (`06-4-3`) qui restent au-dessus de `θ`. En niveau 3 (mains connues), la **pression réelle** se calcule aussi ; l'écart entre pression crue et pression réelle est un matériau de coaching sur l'information cachée.
3. **En partie : une classe qualitative** (nulle / légère / forte / contraignante) selon la part de lignes adverses retirées, branches à égalité comme dans le livre. Aucun ratio exact n'est calculé : le livre dit lui-même que le comptage exact n'est pas réaliste. En analyse : le ratio est permis, sans pondération par la plausibilité (qui est ordinale).
4. **Pression par représentation** : une option comme « passer en gardant l'interaction ouverte » restreint l'adversaire par ce qu'il croit de nous. Elle s'évalue dans la **plage représentée** (`06-4-7`, second ordre). C'est la même mécanique que le bluff (Q20) : pression sans coût de ressources, qui dépend du modèle adverse.
5. **Initiative = comparaison des deux espaces** : « avantage d'espace de décision » en trois classes (moi / égal / adversaire). Elle ne sert pas à décider un coup en première version : elle sert au coach et nourrira les rôles du chapitre 6 (pousser ou tenir).
6. **Rétrécissement daté (revue)** : comme le Snapshot de l'IA conserve un état par événement, `\|D_moi\|` et `\|D_adv\|` peuvent être calculés **à chaque état**. Le coach peut situer le moment où l'espace s'est réduit (« c'est ce coup, deux tours plus tôt, qui t'a laissé une seule option »). Calcul de revue, pas de partie.
7. **Réponse nécessaire = réponse voulue** (scénario Viktor) : quand l'adversaire n'a qu'une bonne option et que cette option entre dans une punition préparée, la pression est maximale. C'est le type de réponse « punish » de `06-4-4`. Le coach doit pouvoir le dire.

**Pourquoi :**
- Calculer sur la plage évite de tricher avec la main cachée (décision 3.3) et réutilise les lignes déjà posées au chapitre 4.
- Des classes suffisent pour décider et pour expliquer ; la précision d'un ratio ne serait pas justifiée (ni calibration, ni plausibilité chiffrée).
- Le Snapshot de l'IA donne gratuitement la série d'états nécessaire au « rétrécissement daté ».

**Alternatives considérées :**
- *Pression = agressivité ou écart de points* : refusée, le livre l'écarte.
- *Ratio exact en partie* : refusé (coût, fausse précision).
- *Initiative mesurée aux points ou au plateau* : refusée.

**Ce qui ferait changer la décision :** si les classes ne distinguent pas deux positions que des relecteurs jugent très différentes ; ou si les lignes adverses sont trop peu nombreuses pour que « part retirée » ait un sens (Q23).

## 5. Variables isolées

| Variable | Notes |
|---|---|
| pression exercée par une option | classe dérivée ; sur la plage adverse |
| pression subie | idem pour nos options adverses |
| part de lignes adverses retirées | analyse seulement |
| avantage d'espace de décision | moi / égal / adversaire ; dérivé |
| initiative | dérivée de l'avantage d'espace ; qualitative |
| pression par représentation | dépend de la plage représentée |
| rétrécissement daté | série de `\|D\|` sur les états du Snapshot ; revue |

## 6. Ce que ça change au modèle

- **Confirme :** décision 3.3 (pas de main adverse), plage de continuations, Snapshot de l'IA à un état par événement.
- **Précise :** la pression se calcule sur les lignes, pas sur les actions réelles ; le bluff partage sa mécanique avec la pression par représentation.
- **Touche :** Q20 (bluff), Q23 (source des lignes adverses), chapitre 6 (rôles).

## 7. Suites

- Dictionnaire : « Pressure », « Initiative » (colonne moteur) ; nouveau : « Avantage d'espace de décision », « Rétrécissement daté ».
- À tester sur : un scénario scripté qui rejoue le cas du tour forcé (D passe de plusieurs options à une) ; paire « passer avec interaction ouverte / sans ».
