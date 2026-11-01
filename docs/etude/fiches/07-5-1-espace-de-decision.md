# Espace de décision et seuil θ — fiche d'étude

| | |
|---|---|
| **Concept** | Espace de décision `D(S)` ; seuil de pertinence `θ` ; ensemble des actions possibles `A(S)` |
| **Source** | Unité `07`, §5.1 p. 49-50 — [`07-chapter-5-pressure.md`](../../books/mathematics-of-winning-positions/document/sections/07-chapter-5-pressure.md) ; seuil rappelé en `11` §9.9 p. 93 ; notation en `02` p. 9 |
| **Date / auteur** | 2026-10-22 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : `A(S)` = actions possibles ; `D(S)` = options au-dessus d'un seuil absolu ; `θ` constant par deck en première version** — questions ouvertes tranchées en §8 et suivants |

## 1. L'idée

À chaque tour, un joueur a de nombreuses actions légales, mais peu sont **significatives**. Ces dernières forment son espace de décision. Un état fort a un grand espace (attaquer, défendre, développer, changer de plan selon la suite). Un état faible a un espace qui rétrécit : le bon coup devient obligé, **non pas parce qu'il y a moins d'actions légales, mais parce que presque toutes mènent à une position inférieure**. Le livre le dit sous la forme « il ne me reste plus d'options ». La définition parle de futurs **stratégiquement distincts** : deux actions qui mènent au même futur comptent pour une.

## 2. La question qu'il pose pour le moteur

Qui produit `A(S)` et qui produit `D(S)` ? Que compte-t-on exactement : des actions ou des options ? Le seuil `θ` varie-t-il avec l'état (Q14) ? Et la circularité de `A(S)` (Q15) ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | `A(S)` : oui, dérivable des règles ; `D(S)` : non, dérivé de l'évaluation |
| Portée | `A(S)` : **plugin** (règles du jeu) ; `θ` : **donnée du deck** (Playbook) ; le filtre : mécanisme générique |
| Nature | décision (filtre des options) et interprétation (« aucune option n'atteignait le seuil ») |
| Moment | partie (filtre à chaque point de décision lourd) et revue (calculé à chaque état) |
| Échelle | `θ` est une **frontière de bande** sur l'échelle de pertinence (0-10 provisoire) ; `\|D\|` est un nombre d'**options** |
| Coach | niveau 2 : « il te restait N options pertinentes » / « aucune option n'atteignait le seuil » ; niveau 3 : la liste avec les valeurs |
| Dépendances | Q13 (étape 2 de la séquence d'arbitrage), Q14, Q15, `02-9-valeur-comparative`, `02-9-notation-v-d` |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Q15 tranchée (proposition)** : `A(S)` = **toutes** les actions possibles, générées par le plugin à partir du règlement ; `D(S)` = le sous-ensemble dont la valeur atteint `θ`. C'est la lecture du §5.1 (texte et formule), qui lève l'incohérence de la p. 9 (où `A(S)` était dit « significatif »). La correction déjà faite dans `02-9-notation-v-d` est confirmée.
2. **`D(S)` compte des options, pas des actions brutes.** Les options sont les **lignes de jeu** présentées au coach (niveau 1 : « d'abord X, puis Y »). Deux actions qui mènent au même futur stratégique forment une seule option. La façon de regrouper reste à décider (Q26).
3. **`θ` est un seuil absolu** : la frontière entre deux bandes de l'échelle de pertinence (par exemple entre « marginal » et « pertinent »). C'est une **donnée du deck**, écrite dans le Playbook et versionnée. **En première version il est constant** pour un deck : la dépendance à l'état (le livre écrit `θ_D(S)`) est permise par la notation, mais le livre ne donne aucune règle de variation, et nous n'en inventons pas.
4. **Deux lectures qui ne se mélangent pas** : un seuil **absolu** dit le *niveau* de la position (D vide = situation critique) ; l'**écart au meilleur** dit la *clarté* du choix (« coup serré / coup clair », §3.5).
5. **Cas limites nommés** : `D` vide = **situation critique** (le plan de repli prend la main, §3.8) ; `|D| = 1` = **tour forcé** (cas du livre « tour de développement forcé ») ; `|D|` grand = position riche.
6. **`|D|` est un indicateur dérivé** : jamais stocké dans l'état de jeu. En revue, il se calcule à chaque état du Snapshot de l'IA (voir `07-5-2`).

**Pourquoi :**
- Un seuil qui suivrait l'état (par exemple « meilleure option moins une marge ») ne pourrait **jamais** dire « aucune option n'atteint le seuil » : il y aurait toujours une meilleure option. On perdrait la lecture du niveau, qui est la raison du choix « niveau absolu » (`02-9`).
- Compter les actions légales n'apprend rien : le livre le dit explicitement. Les options (lignes) sont l'unité que le coach montre déjà.
- `A(S)` généré par le plugin n'a pas besoin du jugement de valeur : plus de circularité.

**Alternatives considérées :**
- *`θ` relatif à la meilleure option* : refusée (voir ci-dessus) ; reste utile comme indicateur « coup serré ».
- *`θ` dépendant de la phase ou de la position* : repoussée, aucune règle dans le livre ; à tester avec les scénarios.
- *`D` en nombre d'actions légales* : refusée.

**Ce qui ferait changer la décision :** des scénarios de référence où un `θ` constant donne un `D` vide trop souvent (ou jamais) ; ou des positions que deux relecteurs classent différemment parce que le seuil devrait bouger avec l'état.

## 5. Variables isolées

| Variable | Notes |
|---|---|
| ensemble des actions possibles `A(S)` | généré par le plugin ; dérivé des règles |
| seuil de pertinence `θ` | donnée du deck (Playbook), constante en première version |
| espace de décision `D(S)` | ensemble d'options ; dérivé de l'évaluation |
| taille de l'espace `\|D\|` | indicateur dérivé |
| tour forcé / situation critique | classes dérivées de `\|D\|` (1 / vide) |

## 6. Ce que ça change au modèle

- **Confirme :** §3.8 (niveau absolu, « aucune option n'atteint le seuil »), étape 2 de la séquence candidate de la Q13.
- **Précise :** `θ` = frontière de bande, donnée du deck ; unité de comptage = option.
- **Tranche (proposition) :** Q15. **Répond en partie :** Q14 (reste à tester si `θ` doit varier).
- **Nouveau :** Q26 (regroupement des actions en options).

## 7. Suites

- Dictionnaire : « Decision Space », « Pressure » (colonne moteur).
- À tester sur : un scénario scripté où le même plateau a deux decks aux `θ` différents ; Utrecht (D réduit à l'option forcée).
- Code : le plugin sait-il énumérer `A(S)` à coût raisonnable (nécessaire pour calculer `D` à chaque état en revue) ?

## 8. Réponses à Q15 et Q14 (2026-11-01, Raulnet)

**Q15 — validé :** `A(S)` = **toutes** les actions légales, générées par le plugin depuis le règlement, sans aucun jugement ; `D(S)` = le sous-ensemble dont la valeur atteint `θ`. Un seul filtre, au seul endroit où un seuil intervient. La lecture de la page 9 (un `A(S)` déjà « significatif ») est écartée : deux filtres rendraient `|D|` dépendant d'un tri que personne n'a écrit.

**Q14 — validé, `θ` constant en première version :** `θ` est une **frontière de bande** sur l'échelle de pertinence, la même forme que `ε` sur l'échelle de plausibilité (`06-4-3` §10) ; c'est une **donnée du deck**, écrite dans le Playbook et versionnée ; **constante** pour un deck en v1. Le livre dit que le seuil varie avec l'état mais n'en donne pas la règle : on mesure d'abord, sur les scénarios scriptés, si un `θ` constant laisse `D(S)` vide ou plein là où un relecteur voit autre chose, avant d'écrire une variation.

**Alternatives écartées :** *`θ` par phase dès la v1* (l'overtime, Q6, réduit déjà l'horizon des Plays viables, ce qui vide `D(S)` sans toucher au seuil : la variation par phase serait un double effet) ; *`θ` dans le profil d'IA* (ce qu'on daigne considérer dépend de ce que le deck sait faire, pas d'une personnalité ; et le profil ne départage qu'entre options déjà dans `D(S)`, Q41).

**Ce qui la renverserait :** si, sur les scénarios mesurés, `D(S)` reste plein en fin de partie alors qu'un seul coup compte, `θ` devient une donnée **par phase** du Playbook, toujours constante dans une phase.
