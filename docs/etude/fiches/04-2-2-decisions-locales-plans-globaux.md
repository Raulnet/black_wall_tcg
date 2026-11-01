# Décisions locales, plans globaux : la contrainte de budget — fiche d'étude

| | |
|---|---|
| **Concept** | La valeur d'un tour vient de la séquence ; optimisation = objectif + contraintes ; forme contrainte « coût stratégique normalisé `C(a\|S)` ≤ budget `B(S)` » ; « quel problème suis-je en train de résoudre ? » |
| **Source** | Unité `04`, §2.2 p. 21-22 — [`04-chapter-2-optimization.md`](../../books/mathematics-of-winning-positions/document/sections/04-chapter-2-optimization.md). **Formules dégradées : le PDF fait foi.** |
| **Date / auteur** | 2026-10-31 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : le budget est le vecteur des réservations des étapes à venir du jeu actif (et des plans viables), comparé dimension par dimension au vecteur de coût ; une action qui consomme une ressource réservée est « inabordable » sauf changement de plan ; la phase se définit par la position, jamais par le numéro de tour** — questions ouvertes tranchées en §8 et suivants |

## 1. L'idée

Juger les tours un par un est un piège : un tour gagné sur un champ n'est pas forcément réussi, un tour passé à piocher n'est pas forcément en retard ; la valeur d'un tour vient de la **séquence** à laquelle il appartient. Équiper et recycler des runes pour assurer un point est excellent en isolation et peut, sur trois tours, imposer un développement de runes maladroit et laisser l'adversaire dicter le rythme. Un problème d'optimisation a un **objectif** et des **contraintes** (runes limitées, pression sur les champs, main faible, incertitude, manque de tempo). La forme contrainte : la meilleure valeur future espérée, **sous réserve** que le coût stratégique de l'action (runes, cartes, tempo, information, souplesse, mesurés par leur effet sur la valeur future) ne dépasse pas ce que la position peut se permettre sans abîmer les tours suivants. Un coup de grande valeur peut être faux parce qu'il **casse le plan plus large**. Chaque tour commence donc par « quel problème est-ce que je résous ? », et seulement ensuite par la recherche du meilleur coup.

## 2. La question qu'il pose pour le moteur

Comment exprimer le budget `B(S)` avec un coût en vecteur et sans calibration ? Quel lien avec le plan de jeu et avec « Early / Mid / Late » (Q6) ? Où se place « quel problème ? » dans la chaîne d'arbitrage ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | le coût d'une option est dérivé (`06-4-7`) ; les réservations viennent du Playbook (deck) et de l'état du portefeuille (Projection) |
| Portée | **plugin** (dimensions du coût propres au jeu) ; l'idée « coût contre réservation » est générique |
| Nature | calcul (filtre d'abordabilité) ; interprétation (« ce coup te coûtait l'étape suivante ») |
| Moment | partie et revue |
| Échelle | vecteur par dimension, échelles natives ; verdict en trois classes : abordable / coûteux / inabordable |
| Coach | niveau 2 : « ce coup garde tes deux runes pour l'étape suivante » ; niveau 3 : le vecteur contre les réservations |
| Dépendances | `06-4-7` (vecteur de coût), `08-6-2` (ligne), `07-5-3` (tempo), Q27 (revenu de runes), Q16 (étapes), Q18 (frein), `08-6-1` (objectif de position), `12-9-17` (portes), Q6, Q36 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Le budget est un vecteur de réservations, pas un nombre.** Pour chaque dimension du coût (`06-4-7` : runes, cartes, tempo, souplesse, Might en base, information), `B(S)` est ce que les **étapes à venir du jeu actif** et les **plans viables du portefeuille** ont besoin de voir préservé : runes à laisser ouvertes, cartes à garder, Might à garder en base. Le vecteur de coût d'une option se compare **dimension par dimension** au vecteur de réservations ; aucune somme, aucune normalisation. Une option est **inabordable** si elle consomme une ressource réservée par une précondition de l'étape suivante, **sauf** si le portefeuille change de plan (promotion, temporisation : note du 2026-10-21 §4). Ceci précise Q16 : une étape déclare ce qu'elle **réserve**, pas seulement ce qu'elle exige.
2. **La valeur d'un tour est celle de sa séquence** : confirmé (`08-6-2`, la ligne est l'unité ; les Plays ont des étapes). L'exemple « équiper et recycler » se lit avec le modèle de runes de Q27 : recycler une rune est un coût sur la dimension **revenu futur**, pas seulement une dépense immédiate.
3. **Le livre n'a pas de découpage Early / Mid / Late** (piège nommé dans le plan d'étude). Il parle de « la forme de la partie plusieurs tours en avant » et du problème à résoudre. Réponse proposée à **Q6** : la **phase se définit par la position**, jamais par le numéro de tour : classe de `N(s)` (distance à la victoire, `07-5-3`), revenu de runes atteint par rapport aux **tours clés** des Plays, état du portefeuille (jeu actif, étape). « Early / Mid / Late » peuvent rester des **étiquettes du coach** posées sur ces conditions. Cela rejoint `08-6-1` §5 (« commencer par la fin de partie ») et Q36 (la phase en Bo1).
4. **« Quel problème suis-je en train de résoudre ? » est le premier pas après les portes terminales.** Dans la séquence de Q13 : portes 1 à 4 (`12-9-17`), puis **objectif de position et jeu actif** (`08-6-1`, portefeuille), puis seulement l'espace de décision `D(S)` et le départage par le profil. L'alignement d'une option se mesure contre ce problème choisi.
5. **Les coups « conservateurs » s'expliquent.** Le coach formule au niveau 2 : « ce coup garde X pour l'étape suivante », ce qui dit pourquoi une option de moindre gain immédiat est préférée.

**Pourquoi :**
- Un budget scalaire normalisé contredirait la décision du vecteur (`06-4-7`) et exigerait une calibration que rien ne fournit.
- Les réservations donnent un contenu précis et lisible à « sans abîmer les tours suivants » : c'est ce que l'étape suivante a besoin de trouver.
- Définir la phase par la position évite de coder des numéros de tour qui varient d'un deck et d'un mode à l'autre.

**Alternatives considérées :**
- *Budget scalaire normalisé* (formule du livre) : refusé (calibration).
- *Phases par numéro de tour* : refusées.
- *Seuils de réserve fixes par archétype* (« toujours garder deux runes ») : refusés, ce sont des seuils choisis ; une réservation vient d'une étape nommée.

**Ce qui ferait changer la décision :** si les réservations rendent l'IA passive dans les parties mesurées (elle ne dépense jamais), les réservations deviennent **souples** (classe « coûteux » plutôt que « inabordable »), le changement de plan restant la voie normale.

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| réservations d'une étape (vecteur par dimension) | deck (Playbook : donnée d'étape) | paramètre |
| abordabilité d'une option (abordable / coûteux / inabordable) | dérivée (coût contre réservations) | condition |
| phase par la position (`N(s)`, revenu contre tours clés, état du portefeuille) | dérivée, classes | condition |
| problème courant (objectif de position + jeu actif) | contexte (Projection) | condition (déjà cataloguée : jeu actif, étape courante) |

## 6. Ce que ça change au modèle

- **Confirme :** `06-4-7`, `08-6-2`, `08-6-1`, la séquence de Q13.
- **Précise :** le budget comme réservations ; une étape déclare ce qu'elle réserve (Q16) ; réponse proposée à Q6.
- **Contredit :** rien ; écarte explicitement un découpage de phases que le livre n'a pas.
- **Questions ouvertes touchées :** Q6 (réponse proposée), Q13, Q16, Q18 (le changement de plan est ce qui rend abordable une option inabordable ; le frein s'applique), Q27, Q36.

## 7. Suites

- Dictionnaire : « Réservation d'une étape », « Abordabilité » (termes du projet) ; « Early / Mid / Late » : colonne définition mise à jour (étiquettes posées sur la phase par la position).
- Variables : quatre lignes reportées.
- À tester sur : le scénario « équiper et recycler pour un point » : l'option est abordable pour un deck de points et inabordable pour un deck dont l'étape suivante réserve ces runes.
- Fiches liées : `04-2-1`, `06-4-7`, `08-6-1`, `07-5-3`.

## 8. Réponse à Q6 (2026-10-31, Raulnet)

**Tranché : la phase se dérive de la position ET de l'horloge du mode ; l'overtime est une phase à part entière.**

1. **Trois conditions de position**, telles que proposées au point 3 : classe de `N(s)`, revenu de runes atteint par rapport aux tours clés des Plays, état du portefeuille. Early / Mid / Late restent des étiquettes du coach posées dessus.
2. **Une quatrième condition, l'horloge du mode**, que la position ne voit jamais. Remarque de Raulnet : si le temps imparti est atteint sans que les points soient marqués, il faut un plan de jeu sur **deux tours au plus**. Dérivée de la position seule, la phase dirait « Mid » à un joueur qui n'a plus que deux tours, et le plan continuerait à viser le Victory Score alors que seul l'**écart de 2 points** compte encore (`07-5-3` §8).
3. **L'overtime l'emporte sur les trois conditions de position** : horizon forcé à deux tours ; objectif de position = l'écart de 2 points et non le Victory Score ; seuls les Plays **atteignables en deux tours** restent viables dans le portefeuille. C'est une phase de la grammaire du coach, pas une simple troncature d'horizon : un débutant doit l'entendre nommée.
4. **L'application porte une horloge de mode.** Le mode déclare un temps imparti et le nombre de tours d'overtime ; l'état porte le temps restant ou le drapeau overtime, lu par l'IA et le coach comme toute condition publique. Cela répond à la question laissée ouverte en `07-5-3` §8 (l'IA doit connaître le temps restant, et la décision change quand il est court).

**Conséquence pour le Playbook :** chaque Play déclare l'**horizon** dont il a besoin (nombre de tours entre sa condition d'entrée et son gain) : c'est ce qui permet de filtrer le portefeuille à l'overtime sans rien recalculer. À ajouter au schéma d'un Play (Q16), à côté des réservations d'étapes.

**Alternatives écartées :** *une contrainte d'horizon sans phase nommée* (même effet mécanique, mais le coach ne pourrait pas la dire) ; *reporter faute de règle écrite* (la règle de fin de temps est dans le règlement de **tournoi** du plugin (408.2, trouvé le 2026-11-01, `07-5-3` §9) : trois tours supplémentaires après le tour en cours, victoire à 2 points d'écart, sinon nulle ; ces valeurs restent des **paramètres du mode**, lues et jamais codées).

**Ce qui la renverserait :** si le mode joué par l'application n'est jamais chronométré, l'horloge reste déclarée mais inerte, et l'overtime n'existe qu'en revue de parties réelles.
