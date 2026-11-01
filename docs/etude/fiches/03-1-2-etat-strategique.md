# L'état stratégique : ce que l'on évalue, et où il vit — fiche d'étude

| | |
|---|---|
| **Concept** | État stratégique (*Strategic State*) : composantes visibles, cachées et de système ; « un état est plus fort s'il ouvre un meilleur ensemble de positions futures » ; valeur = immédiat + continuation pondérée |
| **Source** | Unité `03`, §1.2 p. 12-13 — [`03-chapter-1-strategic-states.md`](../../books/mathematics-of-winning-positions/document/sections/03-chapter-1-strategic-states.md) ; notation complète p. 9 (`02-9-notation-v-d`). **Formules dégradées dans l'extraction : le PDF fait foi.** |
| **Date / auteur** | 2026-10-31 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : l'état stratégique est un composite jamais stocké comme tel (vue du jeu + Snapshot de l'IA + termes dérivés à la demande) ; la politique actuelle est la formule du livre tronquée au premier pas** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

L'état stratégique est la description **complète** d'une position à un instant : ce qui se voit (score, unités, lieux, runes disponibles), ce qui est caché (qualité de la main, composition du deck, asymétries d'information) et ce qui tient du **système** (conversion de ressources, souplesse des décisions, pression). Un état est plus fort qu'un autre s'il donne accès à un **meilleur ensemble de positions futures** : l'objet de la stratégie se déplace des actions isolées vers les mondes futurs qu'elles créent. La formule en fait une récurrence : la valeur d'un état pour un deck est sa valeur immédiate plus, pondérée par un facteur de temps et de risque, la meilleure continuation espérée. Personne ne la calcule à la table ; l'intuition d'un bon joueur **se comporte comme si** elle comparait des continuations. Beaucoup de désaccords disparaissent quand on s'aperçoit que l'un jugeait le champ de bataille et l'autre l'état stratégique.

## 2. La question qu'il pose pour le moteur

Où vit l'état stratégique : dans l'état de jeu, dans la vue d'un siège, dans l'état de croyance de l'IA ? Qu'est-ce qui est stocké, qu'est-ce qui est dérivé ? Que vaut le facteur de continuation chez nous ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | composite : visible (public + sa propre main), caché (**croyance**, jamais la vraie main en partie, décision 3.3), système (**dérivé**) |
| Portée | **Core** pour la forme (un contexte d'évaluation, `02-9`) ; **plugin** pour chaque composante |
| Nature | calcul ; la décomposition sert aussi l'explication (classe d'erreur « état », `10-8-4`) |
| Moment | partie et revue |
| Échelle | celle de chaque composante (`02-9` : échelle native) ; la force d'un état se lit à son espace de décision et à sa distribution de futurs |
| Coach | niveau 2 : « le plateau te disait X, l'état disait Y » ; niveau 3 : la décomposition |
| Dépendances | `02-9-notation-v-d` (signature), `02-9-valeur-comparative`, note du 2026-10-21 (Snapshot de l'IA), `07-5-1` (`D(S)`), `11-9-2` (distribution de futurs) |

## 4. Décision et pourquoi

**Décision proposée :**
1. **L'état stratégique est un composite, jamais un objet stocké.** (a) Le **visible** est l'état de jeu lu à travers la **vue** du siège (zones publiques et sa propre main). (b) Le **caché** est la section **Connaissance** du Snapshot de l'IA : plage de continuations, hypothèses, croyance de second ordre ; en partie, jamais la main réelle de l'adversaire (3.3) ; en analyse niveau 3, la vérité. (c) Les **composantes de système** (conversion, souplesse, pression, inévitabilité) sont des **termes dérivés de l'évaluateur**, calculés à la demande depuis (a), (b) et le Playbook, et jamais stockés : c'est la règle du dépôt « on ne stocke que ce que rien ne redérive » (`.agent/database.md`). La **Projection** (portefeuille, jeu actif) fait aussi partie de ce que l'IA évalue, par la composante *alignement*.
2. **« Plus fort = meilleur ensemble de futurs » donne le contenu formel de la couche des options.** La force d'un état se lit à la **taille de son espace de décision** `D(S)` (`02-9`, `07-5-1` : un état critique n'a presque aucune option au-dessus du seuil) et à la **distribution de ses futurs** (`11-9-2` : propre / gênée / punitive, espérance et pire cas). Rien de nouveau, mais le chapitre 1 est la source des deux.
3. **La récurrence fixe la signature déjà validée** (`02-9-notation-v-d` : gain immédiat + γ · continuation). Le facteur γ et l'horizon sont **un paramètre du contexte d'évaluation**, réglé par le Core, jamais par le deck.
4. **Diagnostic de l'existant.** La politique `best_after:{profil}` joue chaque candidat sur une copie de la partie et lit l'état qui en résulte (quatre lectures en différence : points, main, Might, plateau). C'est **la formule du livre tronquée** : valeur immédiate de l'état d'arrivée, poids uniformes, γ nul au-delà du pas simulé. Le docblock de `StateReading` l'admet : une réponse dont le gain ne se voit qu'au-delà du pas simulé n'a rien à gagner. L'étude ajoute ce que la troncature ne voit pas : la continuation (plage adverse, `N(s)`, inévitabilité, flux du chapitre 3) **en classes**, jamais en probabilités.
5. **Vocabulaire.** *État de jeu* : ce que les règles définissent. *Vue* : ce qu'un siège a le droit de lire. *État stratégique* : le composite ci-dessus. *Contexte d'évaluation* (`02-9`) : ce qui accompagne toute valeur. Le coach emploie « position » pour l'état stratégique et « plateau » pour le visible.

**Pourquoi :**
- Stocker l'état stratégique dupliquerait des données dérivables et figerait des termes qui changent de version ; le Snapshot de l'IA ne conserve que la projection (note du 2026-10-21).
- Nommer la troncature de la politique actuelle dit précisément ce que l'étude doit livrer, et montre que le premier étage (évaluer l'état d'arrivée) existe déjà.
- La décomposition visible / caché / système est celle que la revue réutilise pour la classe d'erreur « état » (`10-8-4`).

**Alternatives considérées :**
- *Un snapshot « état stratégique » persisté par événement* : refusé (dérivable ; la Connaissance est régénérable).
- *Évaluer le seul visible* : refusé, c'est l'erreur que le chapitre décrit ; acceptable comme implémentation provisoire derrière le contrat complet (`02-9-notation-v-d`).
- *γ chiffré et réglé par l'optimiseur* : reporté ; l'horizon reste un réglage du Core tant qu'aucune mesure ne demande autre chose.

**Ce qui ferait changer la décision :** si dériver les composantes de système à chaque événement est trop lent en partie, on les mettrait en cache dans la Connaissance (toujours régénérable, jamais source de vérité).

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| horizon / facteur de continuation γ | contexte (réglage Core) | paramètre (jamais condition) |
| composantes de système (conversion, souplesse, pression, inévitabilité) | dérivées, en classes | conditions (déjà cataloguées une à une aux chapitres 4-6) |

Aucune variable stockée nouvelle : la fiche nomme ce qui compose l'état, pas une donnée de plus.

## 6. Ce que ça change au modèle

- **Confirme :** `02-9-notation-v-d` (signature), `02-9-valeur-comparative` (contexte d'évaluation), décision 3.3 (croyance en partie), note du Snapshot de l'IA (Connaissance régénérable, Projection conservée), `11-9-2`.
- **Précise :** la politique `best_after` est le premier étage de la formule ; ce qui manque est la continuation en classes.
- **Contredit :** rien.
- **Questions ouvertes touchées :** Q2 (les termes de système sont dérivés, jamais lus), Q4, Q13, Q15 (confirme la lecture `A(S)` possibles / `D(S)` au-dessus du seuil).

## 7. Suites

- Dictionnaire : « Strategic State » : colonne *Moteur* renseignée (composite vue + Connaissance + termes dérivés ; signature `02-9`).
- Variables : deux lignes reportées.
- À tester sur : une position où le visible et l'état divergent (exemple du livre : deux champs tenus, base vide, main chère) ; le verdict doit changer quand la Connaissance et les termes dérivés entrent.
- Vérification faite (2026-10-31) : `BestAfterStatePolicy` et `StateReading` (un pas sur copie, quatre lectures, poids `uniform`).
- Fiches liées : `03-1-1`, `03-1-3`, `02-9-notation-v-d`.
