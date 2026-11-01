# Grammaire stratégique, normalité et traduction — fiche d'étude

| | |
|---|---|
| **Concept** | Le jeu comme conversation ; contexte `C_t=(S_t,H_t,φ)` ; grammaire `G_φ` ; normalité révisable (`⊢N`) ; langages stratégiques et traduction `τ_ℓ` |
| **Source** | Unité `09`, §7.3 à §7.3.2 p. 71-72 — [`09-chapter-7-building-better-models.md`](../../books/mathematics-of-winning-positions/document/sections/09-chapter-7-building-better-models.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : la ligne normale d'un Play est la grammaire du moteur ; un écart n'est jamais une erreur par défaut ; les « langages » sont des lentilles d'affichage qui doivent préserver l'ordre des options** — questions ouvertes tranchées en §8 |

## 1. L'idée

Une action n'est pas seulement une transition d'état : elle prend un **sens par l'usage**. La même passe d'une rune peut valoir protection, patience, faiblesse ou invitation à surengager ; sa forme physique ne change pas, son sens dépend de la position, de l'histoire, des alternatives refusées et des attentes communes. Le livre traite donc une action significative comme une **proposition coûteuse** : son coût réel dit qu'un futur ou une priorité vaut plus qu'un autre. Les règles disent ce qui est **légal** (`a_t ∈ A(S_t)`) ; la **grammaire** dit ce qui est **normal** (`G_φ, C_t ⊢N a_t`), dans un contexte fait de l'état, de l'historique observé et de la phase. Cette normalité est **révisable** : s'en écarter ne prouve pas l'erreur (information cachée, changement de rôle, ligne délibérément hors modèle, faute ou meilleur modèle).

Le livre ajoute des **langages stratégiques** (ressources, information, pression, matchup) : des représentations d'une même position, chacune montrant une relation. Une bonne **traduction** compresse le détail mais préserve l'ordre qui détermine la décision : si `a` est au moins aussi bon que `b` dans le contexte complet, il l'est aussi dans la représentation. L'aisance consiste à choisir la représentation qui montre la relation dominante, puis à l'abandonner quand elle ne préserve plus la décision.

## 2. La question qu'il pose pour le moteur

Que devient la « grammaire » dans notre architecture, et que fait-on d'une action qui sort de la normale ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | historique et état publics ; la phase est dérivée (Q6) |
| Portée | idée universelle (Core) ; contenu de la grammaire propre au jeu (plugin) |
| Nature | interprétation et calcul (attentes sur la plage adverse) |
| Moment | partie et revue |
| Échelle | qualitatif : normal / écart ; langage : 4 lentilles |
| Coach | niveau 2 : « ce coup sort de ce qu'on attend à ce stade » ; niveau 3 : la lentille |
| Dépendances | `06-4-3` (plage), `06-4-4` (ligne normale), `06-4-5` (conflit de modèle), Q6, Q16 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **La grammaire est ce que le Playbook contient déjà** : les lignes normales des Plays (`06-4-4`) pour le matchup et la phase, avec la plausibilité relative de la plage (`06-4-3`). Pas de nouvel objet : `G_φ` = catalogue de Plays + ligne normale + conditions d'entrée, filtré par phase.
2. **Légalité et normalité séparées.** `A(S)` vient du moteur de règles ; « normal » vient du Playbook. Une action légale hors grammaire est marquée **écart** (classes de `06-4-5`), jamais **erreur** par défaut.
3. **Causes possibles d'un écart, enregistrées comme hypothèses** et non comme verdict : information cachée, changement d'objectif/de rôle (`08-6-1`), ligne délibérément hors modèle (voir `09-7-4`), faute, meilleur modèle. Le choix entre elles se fait par l'évidence (`06-4-6`), pas par décret.
4. **Un coup se juge dans son usage.** Le moteur n'attribue pas un sens fixe à une passe d'une rune ; il l'interprète à travers la plage et l'objectif du moment (déjà prévu : `06-4-1`, `07-5-2`).
5. **Les quatre « langages » du livre sont quatre lentilles** de l'affichage coach sur les mêmes termes de l'évaluateur : *ressources* (Q27, conversion), *information* (plage), *pression* (D(S)), *matchup* (objectif, inévitabilité). Le coach choisit la lentille qui montre la relation dominante du moment.
6. **Test de traduction (automatisable).** Une lentille est acceptable si, sur les options pertinentes, elle **préserve l'ordre** donné par l'évaluateur complet. Un test de non-régression compare l'ordre par lentille à l'ordre complet sur les scénarios figés ; une lentille qui inverse un ordre n'est pas affichée pour ce scénario.
7. **Phase `φ`.** Le livre parle de *preboard / postboard* (avant/après les cartes de réserve). En **Bo1 (Q10)** il n'y a pas de réserve : la phase doit venir de la position (Q6, en lien avec la fin de partie, `08-6-1`). On garde le paramètre `φ` dans le contexte mais on ne fixe pas ses valeurs.

**Pourquoi :** cela évite d'inventer une nouvelle couche ; la grammaire est le Playbook vu par phase. Le test d'ordre transforme une idée philosophique en vérification de code.

**Alternatives considérées :** *grammaire comme nouveau module de règles* : refusée (doublon du Playbook) ; *tout écart = erreur* : refusée (le livre) ; *lentilles sans test* : refusées (risque d'afficher un conseil qui contredit le calcul).

**Ce qui ferait changer la décision :** des scénarios où aucune lentille simple ne préserve l'ordre des options.

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| contexte `C_t` (état, historique, phase) | public | donnée d'entrée du Playbook |
| phase `φ` | dérivée (Q6) | condition |
| écart à la grammaire (classe) | dérivée (`06-4-5`) | condition |
| cause supposée d'un écart | hypothèse | donnée de revue |
| lentille d'affichage | choix du coach | paramètre d'affichage |

## 6. Ce que ça change au modèle

- **Confirme :** ligne normale = donnée de Play ; classes d'écart ; légalité ≠ normalité.
- **Précise :** la grammaire est le Playbook par phase ; test d'ordre pour les lentilles.
- **Contredit :** rien.
- **Questions ouvertes touchées :** Q6, Q16, Q22 ; nouvelle Q36 (la phase en Bo1).

## 7. Suites

- Dictionnaire : « Strategic grammar », « Strategic fluency » (colonne moteur).
- Variables reportées dans `../variables.md` : oui.
- À tester sur : un scénario où la même passe d'une rune est protection dans un état et invitation dans un autre.

## 8. Réponse à Q36 (2026-11-01, Raulnet)

**Tranché : Q36 est absorbée par Q6.** La phase `φ` qui découpe la grammaire (le catalogue de Plays par phase) est la **phase de `04-2-2` §8** : dérivée de la position (classe de `N(s)`, revenu de runes contre tours clés, état du portefeuille) **et** de l'horloge du mode ; l'**overtime** est une phase de grammaire comme les autres, avec son propre catalogue (les Plays dont l'horizon tient en deux tours). Le découpage *preboard / postboard* du livre est un découpage de match avec réserve ; en Bo1 (Q10) il n'a pas d'équivalent et n'en a pas besoin.

**Alternatives écartées :** *une phase d'ouverture* définie par le mulligan et les deux premiers tours (c'est déjà une classe de la position : portefeuille à l'état initial, revenu au plancher ; la nommer à part réintroduirait un numéro de tour) ; *un découpage par matchup* (connaître l'archétype adverse change les **branches** du Playbook, `08-bilan`, pas sa phase : ce sont deux axes, et les confondre ferait croître le catalogue en produit).

**Ce qui la renverserait :** si la relecture des parties montre que les Plays d'ouverture ne se laissent pas décrire par les conditions de position (le même état initial appelle des Plays différents selon qu'on joue en premier ou en second), la phase gagne une condition « ordre de jeu », toujours lue dans l'état et jamais un numéro de tour.
