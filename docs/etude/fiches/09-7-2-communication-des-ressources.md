# Communication des ressources : le coût d'une ligne, lu largement — fiche d'étude

| | |
|---|---|
| **Concept** | Coût élargi d'une ligne `C(L)` ; « message » de ressources ; revue en deux temps (résultat visible / message de ressources) |
| **Source** | Unité `09`, scénario p. 70 — [`09-chapter-7-building-better-models.md`](../../books/mathematics-of-winning-positions/document/sections/09-chapter-7-building-better-models.md) ; reprise en `11` §9.11 |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : étendre le vecteur de coût avec les dimensions « ressources adverses induites / préservées », « information révélée » et « force du retour » ; revue en deux temps** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

Juger un combat à « ai-je gagné le face-à-face ? » est trop court. Un bon coup ne se juge pas seulement à ce qu'il gagne maintenant mais à **la ressource que l'adversaire a dû dépenser, au moment où on voulait qu'il la dépense**. Un truc de combat ne change pas que les totaux de puissance : il **communique des plages**, **induit des réponses** et décide **quelle séquence reste disponible ensuite**. Exemple du livre : jouer un tour de provocation qui fait croire à l'adversaire qu'il gagne et le force à utiliser sa carte de réponse peut être meilleur que de jouer tout de suite la carte offensive, parce que, ce tour-là, on veut que la carte de réponse quitte sa main et recycle une de ses runes avant le retour. Dans un autre état, c'est l'inverse : on garde la provocation et on évite d'induire la réponse, pour préserver une meilleure texture future.

Le coût d'une ligne se lit donc **largement** : cartes dépensées maintenant, cartes laissées en main, **ressources adverses induites**, **ressources adverses préservées**, **information révélée**, **force du retour** (*swing-back*). Une ligne plus chère à court terme peut être juste si elle retire la meilleure ressource adverse suivante ; une ligne moins chère peut être fausse si elle laisse l'échange suivant trop fort.

## 2. La question qu'il pose pour le moteur

Notre vecteur de coût (`06-4-7`) couvre cartes, tempo, information. Faut-il lui ajouter ces dimensions, et comment les calculer sans tout voir ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | partiellement : ce que l'adversaire a joué ou recyclé est public ; ce qu'il a préservé est inféré (plage) |
| Portée | universel pour l'idée ; plugin pour les dimensions (cartes de réponse, recyclage) |
| Nature | calcul (comparaison de lignes) et interprétation (revue) |
| Moment | partie (qualitatif) et revue (deux colonnes) |
| Échelle | classes par dimension |
| Coach | niveau 2 : « tu lui as fait dépenser X avant ton retour » ; niveau 3 : la comparaison par dimension |
| Dépendances | `06-4-7` (vecteur), `08-6-2` (dominance), `06-4-3` (plage), Q27 (recyclage de rune) |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Le vecteur de coût gagne trois dimensions** : (a) **ressources adverses induites** (public : ce qu'il a dépensé en réponse), (b) **ressources adverses préservées** (inféré : ce qu'il garde dans sa plage), (c) **force du retour** (la pire ligne adverse qui reste après notre ligne, déjà calculable par `07-5-4`). L'**information révélée** (déjà dans `06-4-7`) y reste. Toujours un vecteur comparé par dominance, jamais une somme (`08-6-2`).
2. **Le recyclage adverse est une ressource induite** : une réponse qui fait quitter une carte de sa main et recycler une rune se lit avec le modèle de runes de Q27 (le revenu et le retard de l'adversaire changent).
3. **Revue en deux colonnes** pour chaque combat marquant : **résultat visible** (qui a gagné le face-à-face) et **message de ressources** (quelle carte lui ai-je fait utiliser, laquelle ai-je révélée, laquelle ai-je préservée, que croit chacun pour l'échange suivant). Le message de ressources se calcule à partir de l'historique du Snapshot.
4. **La meilleure ligne n'est pas la plus rapide.** Le moteur ne favorise donc pas « gagner maintenant » : une ligne qui induit une réponse utile peut dominer, une ligne économe qui laisse un retour fort peut être dominée.

**Pourquoi :** c'est exactement la décision du vecteur étendue à ce que le livre appelle la communication ; la plupart des données sont déjà publiques.

**Alternatives considérées :** *coût en cartes seulement* : refusé (ne voit pas l'effet sur l'adversaire) ; *somme pondérée* : refusée (pas de calibration, `06-4-7`).

**Ce qui ferait changer la décision :** si la dimension « préservées » (inférée) se révèle trop incertaine pour séparer des lignes ; on la laisserait alors à la revue seulement.

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| ressources adverses induites | public (réponses jouées) | dimension de coût |
| ressources adverses préservées | inféré (plage) | dimension de coût |
| force du retour (*swing-back*) | dérivée (`07-5-4`) | dimension de coût |
| message de ressources d'un combat | dérivée de l'historique | donnée de revue |

## 6. Ce que ça change au modèle

- **Confirme :** vecteur de coût sans somme ; dominance ; plage de lignes.
- **Précise :** trois dimensions de plus et la revue en deux colonnes.
- **Contact avec le bluff :** l'information révélée et la plage « préservée » touchent Q35.
- **Questions ouvertes touchées :** Q27, Q34, Q35.

## 7. Suites

- Dictionnaire : « Commitment cost of a chain » (colonne moteur) ; nouveau : « message de ressources ».
- Variables reportées dans `../variables.md` : oui.
- À tester sur : la famille « jouer la provocation pour induire la réponse » contre « jouer l'offensive tout de suite ».
