# Qualité de menace et risque du premier entrant — fiche d'étude

| | |
|---|---|
| **Concept** | Qualité de menace `Q_D(x)` ; risque du premier entrant `FI_D(a\|S)` |
| **Source** | Unité `07`, §5.4 p. 55-56 et scénario Viktor p. 57 — [`07-chapter-5-pressure.md`](../../books/mathematics-of-winning-positions/document/sections/07-chapter-5-pressure.md) |
| **Date / auteur** | 2026-10-22 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : menace = pire cas sur la plage adverse comparé au coût par un test ; premier entrant = classe sur l'option, liée au coût d'information** — questions ouvertes tranchées en §8 et suivants |

## 1. L'idée

**Menace.** Une grosse unité n'est pas automatiquement une menace, une petite n'est pas automatiquement sans intérêt : une menace est réelle **relativement au plan de chaque deck**. Elle vaut quand l'ignorer coûte cher **et** que la contrer abîme le plan adverse. La formule du livre prend le **minimum** de deux valeurs : ce qu'on gagne si l'adversaire **ignore** la menace, et ce qu'on gagne s'il la **contre en abîmant son plan**. Le minimum modélise un adversaire qui choisit la branche la moins mauvaise pour lui (approximation de meilleure réponse à somme nulle). La menace est réelle si, même dans cette branche, il reste plus de valeur que ce que la menace a coûté.

**Premier entrant.** S'engager le premier sur un champ de bataille donne parfois à l'adversaire la réponse la plus propre : le conquérant voit l'allocation à battre, le défenseur doit passer sans savoir quels tours, menaces accélérées ou mouvements adverses vont tomber. Le livre le mesure par `FI = V(S_a) − E[V(S_{a,b})]` : valeur apparente de l'engagement, moins la valeur attendue **après** la réponse adverse, qui a vu notre allocation. `FI > 0` signifie que l'avantage apparent d'entrer le premier se réduit.

## 2. La question qu'il pose pour le moteur

Comment évaluer une menace sans la mesurer à sa taille ? Que faire du « minimum moins un coût » alors que le coût est un vecteur ? Comment relier « premier entrant » à l'information que l'on révèle (`06-4-7`) ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | non : dérivées |
| Portée | plugin (modèle adverse, règles de combat) ; idée générique |
| Nature | décision (valeur d'une option) et interprétation (revue) |
| Moment | partie (classes) et revue (contrefactuels) |
| Échelle | classes qualitatives ; le minimum se prend sur l'échelle de pertinence |
| Coach | niveau 2 : « cette unité est une vraie menace pour ce deck » / « entrer le premier te coûtait ici » ; niveau 3 : la branche la moins mauvaise |
| Dépendances | `06-4-3` (plage), `06-4-4` (dégât au plan), `06-4-7` (coût d'information, plage représentée), `06-4-5` (passivité attendue), Q13 (comportement) |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Branches adverses = lignes de la plage** (`06-4-3`) restreintes aux réponses possibles à la menace. L'adversaire « choisit la moins mauvaise » : c'est une hypothèse de modèle adverse, donc du contexte d'évaluation. Sans modèle de l'adversaire, on part de l'a priori de sa légende.
2. **Le minimum est conservé.** C'est une opération d'ordre, compatible avec l'échelle absolue ancrée (pas de somme ni de moyenne de grandeurs hétérogènes).
3. **La comparaison au coût est un test, pas une soustraction.** Le coût de présenter la menace est un vecteur (`06-4-7`) ; on ne le soustrait pas à une valeur. On demande : « la valeur du pire cas dépasse-t-elle ce que la menace a coûté ? ». Résultat : classe **réelle / douteuse / illusoire**.
4. **Le dégât au plan est le lien avec le chapitre 4** : « contrer abîme le plan adverse » = dégât au plan (`06-4-4`). Une menace dont la meilleure réponse n'abîme rien est illusoire, quelle que soit sa taille.
5. **Premier entrant = classe sur une option** : sûr / risqué / piège, selon que la valeur apparente avant la réponse est nettement supérieure à la valeur après la meilleure réponse vue l'allocation. Son contenu est le **coût d'information** de l'option : ce que l'adversaire apprend en voyant notre engagement (`06-4-7`).
6. **Passivité mutuelle** : quand chaque engagement a un risque de premier entrant élevé, les deux joueurs peuvent attendre. L'attente de l'adversaire est alors **conforme à sa ligne normale** dans ce matchup (`06-4-5`) : une absence d'action pèse peu (`06-4-6`). Le service de croyance ne doit pas y lire un plan caché.
7. **Deux attitudes face à l'adversaire dans le livre** : le **pire cas** (minimum) pour la menace, l'**attente** (espérance sur sa distribution de réponses) pour le premier entrant. On les conserve telles quelles et on les note comme un réglage possible du comportement de l'IA (prudent / optimiste) : Q28.

**Pourquoi :**
- Une menace jugée au pire cas évite de surestimer une pression qui s'effondre si l'adversaire répond bien.
- Ne pas soustraire le coût garde la cohérence avec le vecteur de coût du chapitre 4.
- Relier premier entrant et information révélée réutilise ce qui est déjà posé (coût d'information, plage représentée).

**Alternatives considérées :**
- *Menace mesurée à la taille ou à la puissance* : refusée, le livre l'écarte.
- *Valeur moins coût en nombre* : refusée (vecteur).
- *Espérance partout* : écartée en première version ; la différence min / espérance appartient au comportement (Q28).

**Ce qui ferait changer la décision :** si la classe « réelle / douteuse / illusoire » ne départage pas des menaces que des relecteurs jugent différentes ; ou si le pire cas est presque toujours dominé par une seule ligne adverse (plage trop étroite).

## 5. Variables isolées

| Variable | Notes |
|---|---|
| qualité d'une menace | classe dérivée (réelle / douteuse / illusoire) |
| pire cas adverse | valeur la plus basse sur les branches de la plage ; dérivée |
| coût de présentation d'une menace | vecteur ; dérivé (`06-4-7`) |
| risque du premier entrant | classe sur une option ; dérivée |
| réponse adverse modélisée | ligne de la plage choisie par l'hypothèse du modèle |

## 6. Ce que ça change au modèle

- **Confirme :** vecteur de coût, plage de continuations, dégât au plan, coût d'information.
- **Précise :** les opérations d'ordre (minimum) sont compatibles avec l'échelle absolue ; les soustractions ne le sont pas.
- **Nouveau :** Q28 (attitude face à l'adversaire comme réglage de comportement).

## 7. Suites

- Dictionnaire : « Threat quality », « First-in » (colonne moteur).
- À tester sur : un scénario scripté où la même unité est menace réelle contre un deck et illusoire contre un autre ; une position de passivité mutuelle (matchup combat).

## 8. Réponse à Q28 (2026-10-31, Raulnet)

**Tranché : l'attitude face au risque est d'abord une classe de l'archétype du deck ; le profil d'IA ne fait que départager.**

1. Le livre fixe deux attitudes : la **menace au pire cas**, le **premier entrant à l'espérance** (point 7). Elles restent les lectures par défaut.
2. Ce qui peut les déplacer (un combo qui refuse tout risque, un agro qui joue à l'espérance partout) est une **classe d'importance de l'archétype** (fonction objectif du deck, `04-2-1`, `11-9-4`), dérivée puis confrontée comme le reste du Playbook ; pas un réglage de personnalité.
3. Le **profil d'IA** (`heuristic_weights`) n'a pas le droit de changer l'attitude : il départage entre les options que le deck juge équivalentes. C'est la composition tranchée en Q41 (`04-2-1` §8), appliquée au risque.

**Pourquoi :** un réglage « prudent / optimiste » posé sur le profil ferait jouer un combo à l'espérance quand la personnalité est optimiste, c'est-à-dire contre son propre plan ; la règle « le deck définit le plan, le profil départage » l'interdit.

**Alternatives écartées :** *le profil seul* (proposition initiale de cette fiche, point 7) ; *fixé par le livre sans réglage* (le cas Lux du chapitre 2 montre qu'un deck change légitimement l'attitude) ; *reporter*.

**Ce qui la renverserait :** si, en confrontation, deux decks du même archétype demandent des attitudes opposées, l'attitude descend de l'archétype au Play (déclarée par chaque Play), toujours pas au profil.
