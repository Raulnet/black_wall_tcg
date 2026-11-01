# Mauvaise victoire et seuils de score — fiche d'étude

| | |
|---|---|
| **Concept** | Mauvaise victoire (*bad win*) `BW_p(L)=P(P|O,L)·C_p(P,L)−G_p(L)` ; seuils de score ; valeur d'un point par le nombre de tours qu'il change |
| **Source** | Unité `10`, §8.2 p. 79-80 — [`10-chapter-8-using-the-framework.md`](../../books/mathematics-of-winning-positions/document/sections/10-chapter-8-using-the-framework.md) ; déjà croisée avec `08-6-3` (conquête) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : test de mauvaise victoire par classes (plausibilité de la punition × coût, contre gain), pas par formule chiffrée ; la valeur d'un point suit `N(s)`** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

Une **mauvaise victoire** est une victoire immédiate qui perd contre la continuation qu'elle crée. Beaucoup de parties se perdent après avoir gagné le combat visible, parce que la plage raisonnable de l'adversaire contenait les deux cartes ou actions suivantes qui punissent le maintien. Le livre le met en formule : le risque est la probabilité conditionnelle d'une punition réaliste (étant données les observations `O` et la ligne `L`) fois son coût pour notre deck, moins le gain immédiat de la ligne (points, occupation, tempo, unité retirée). Positif : la victoire est mauvaise malgré les apparences. Un point : exiger que l'adversaire ait **deux cartes précises** est rarement une hypothèse gagnante quand sa main est grande et que son deck sert à les trouver.

Les **seuils de score** changent la valeur : un point qui change le nombre de tours nécessaires pour gagner vaut plus qu'un point qui change seulement l'affichage. Très en avance : développer peut valoir mieux que forcer un point de plus ; proche de la parité : la même conquête peut devenir obligatoire (elle force un maintien ou nie une mise en place de victoire en deux tours).

## 2. La question qu'il pose pour le moteur

Comment appliquer ce test sans probabilités calibrées, et comment lier la valeur d'un point à la distance à la victoire ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | public (score, plateau) + plage inférée |
| Portée | idée universelle ; punitions et gains propres au jeu (plugin) |
| Nature | calcul (test) et interprétation (revue) |
| Moment | partie (une étape) et revue (plus profond) |
| Échelle | classes : saine / chère / piège (`08-6-3`) |
| Coach | niveau 2 : « tu as gagné le lieu ; la punition plausible coûtait plus » |
| Dépendances | `08-6-3`, `07-5-3` (`N(s)`), `07-5-4` (menace comme test), `06-4-3` (plage), `06-4-4` |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Test par classes, pas par formule.** On remplace `P(P|O,L)` par la **plausibilité relative** de la ligne de punition dans la plage adverse (haute / moyenne / basse, `06-4-3`), le coût `C_p` par le **vecteur de coût** de la punition (`06-4-7`), et le gain `G_p` par le gain d'état en bandes. **La victoire est mauvaise** si une ligne de plausibilité au moins moyenne a un coût qui dépasse le gain, selon le même **test que la menace** (`07-5-4`), pas une soustraction. La formule du livre reste la **spécification de l'idée** ; en revue, avec un simulateur, on peut chiffrer.
2. **Conjonction de cartes = plausibilité qui chute.** Si la punition exige que l'adversaire ait **deux cartes précises** (ou une carte et une séquence de runes), sa plausibilité est abaissée d'une classe par carte exigée, sauf si les sources de recherche de son deck rendent la conjonction courante (donnée du deck adverse supposé). Cela applique « forcer l'adversaire à avoir deux cartes n'est souvent pas une hypothèse gagnante ».
3. **La valeur d'un point suit `N(s)`** (`07-5-3`) : un point qui fait baisser `N` vaut plus qu'un point qui ne le fait pas. Les **seuils** (palier de deux points, règle du dernier point, fin de temps) déjà notés au chapitre 5 sont les valeurs où `N` change. Quand l'écart au score est grand, l'objectif (`08-6-1`) bascule vers « tenir/développer » ; près de la parité, la conquête qui empêche une mise en place en deux tours devient **obligatoire** (porte terminale, Q13).
4. **Les deux tests se combinent** avec la continuation d'une étape de `08-6-3` : la conquête est jugée sur ce qu'elle ouvre, puis son gain est pondéré par l'effet sur `N`.
5. **Deux classes de mauvaise victoire en revue** : *piège local* (la punition était plausible et coûteuse) et *surengagement* (`08-6-3`, ratio engagée / conservée), pour distinguer deux causes d'une même erreur.

**Pourquoi :** cela garde la méthode du livre et reste cohérent avec toutes nos décisions de non-chiffrage ; le lien avec `N(s)` ne crée rien de nouveau.

**Alternatives considérées :** *probabilité chiffrée de la punition* : refusée tant qu'aucune calibration n'existe ; *valeur de point fixe* : refusée (le livre : les seuils changent la valeur).

**Ce qui ferait changer la décision :** des positions où la classe de plausibilité est trop grossière pour séparer une mauvaise victoire d'une bonne (alors l'échelle à cinq classes plutôt que trois).

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| plausibilité d'une ligne de punition | inféré (plage) | condition |
| nombre de cartes exigées par la punition | dérivée (AST/index) | modificateur de plausibilité |
| risque de mauvaise victoire (classe) | dérivée | condition / revue |
| effet du point sur `N` | dérivée | pondération de gain |

## 6. Ce que ça change au modèle

- **Confirme :** menace comme test (`07-5-4`), continuation d'une étape (`08-6-3`), `N(s)`.
- **Précise :** la règle des « deux cartes » comme chute de plausibilité ; deux causes de mauvaise victoire.
- **Questions ouvertes touchées :** Q13 (portes terminales), Q29 (horloge).

## 7. Suites

- Dictionnaire : « Bad win » (colonne moteur, déjà reliée) ; « Score threshold » si absent.
- À tester sur : un scénario avec conquête et punition à une carte contre punition à deux cartes.
