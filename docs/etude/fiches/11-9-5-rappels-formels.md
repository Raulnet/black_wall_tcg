# Rappels formels : conversion, information, pression, mauvaise victoire, communication — fiche d'étude

| | |
|---|---|
| **Concept** | Valeur marginale d'une ressource `MV(r|S)` et efficacité de conversion `η` ; mouvement de la plage (exemple d'une inférence paresseuse contre une sur-inférence) ; pression comme réduction des choix significatifs ; dégât au plan `PD` ; mauvaise victoire ; communication des ressources |
| **Source** | Unité `11`, §9.7-9.11 p. 92-94 — [`11-chapter-9-practical-review-framework.md`](../../books/mathematics-of-winning-positions/document/sections/11-chapter-9-practical-review-framework.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : rien de nouveau à trancher ; trois précisions de vocabulaire et de test** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

Cette partie rappelle, sous forme de formules, les chapitres 2 à 5 : une ressource n'a de valeur que par son effet marginal sur les états futurs ; l'**efficacité de conversion** compare la valeur créée au coût payé, ce coût incluant le tempo, l'information révélée, la souplesse perdue, les unités engagées, l'exposition d'un champ de bataille et la valeur future de la main laissée derrière. L'**information** est utile quand elle change l'action préférée : il ne faut pas qu'elle révèle une carte, il faut qu'elle déplace de la masse de probabilité entre des lignes. L'exemple d'une unité adverse qu'on ne développe pas : l'inférence paresseuse est « il ne l'a pas jouée, donc il ne l'a pas » ; la meilleure est « elle peut être là, mais pas défendable face à l'état que mes runes ouvertes représentent » : on réduit les branches où il a l'unité *et* assez de soutien pour battre les deux effets représentés, sans supprimer toutes les branches avec l'unité. La variable clé est `P(O|L)` : avec quelle probabilité l'adversaire refuse-t-il de la jouer *s'il a la main qui bat notre séquence représentée ?* La **pression** n'est pas l'agression : c'est la réduction des branches adverses significatives (`D` sous le seuil, `P=1−|D_après|/|D_avant|`) ; un deck de points peut, une fois en avance, pousser l'adversaire vers un grand maintien qui devient l'état que le deck avait préparé à reprendre. Le **dégât au plan** compare la valeur de la ligne normale adverse et celle de la déviation forcée. La **mauvaise victoire** combine un succès local et une continuation pire ; un tableau relie succès local, coût caché et diagnostic. La **communication des ressources** est la `C(L)` élargie de `09-7-2`.

## 2. La question qu'il pose pour le moteur

Ces rappels contiennent-ils quelque chose qui contredit ou complète nos décisions des chapitres 2 à 6 ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | public + plage |
| Portée | universel ; exemples propres au jeu (plugin) |
| Nature | calcul et interprétation |
| Moment | partie et revue |
| Échelle | classes |
| Coach | niveau 2-3 |
| Dépendances | `06-4-1`, `06-4-6`, `07-5-2`, `08-6-3`, `09-7-2`, `10-8-2` |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Rien ne contredit nos décisions.** Conversion = gain contre vecteur de coût, sans division par une somme (`08-6-2`) ; information = changement d'action préférée (`06-4-1`), pas révélation de carte ; pression = réduction de `D(S)` (`07-5-2`) ; dégât au plan et mauvaise victoire = comparaisons de classes (`06-4-4`, `10-8-2`).
2. **L'écart entre inférence paresseuse et sur-inférence devient un cas de test** de l'évidence signée (`06-4-6`) : après une non-action de l'adversaire, la mise à jour **réduit** les branches de la plage qui contredisent la non-action *compte tenu de la ligne représentée* ; elle ne les **supprime pas**. Un scénario scripté vérifie qu'une branche n'est jamais éliminée par une seule non-action.
3. **La pression a une conséquence d'ordre.** Quand le deck prépare le maintien que l'adversaire sera forcé de faire (réponse qui entre dans la punition préparée), la qualité de la menace (`07-5-4`) intègre **la punition de la réponse nécessaire**. On l'ajoute au coût d'interaction (`08-6-3`).
4. **Les exemples nommés (cartes et decks du livre)** sont des idées de scénarios pour le Playbook (Q16, Q21), pas du contenu moteur.

**Pourquoi :** vérifier la cohérence d'un chapitre de rappels est utile : ici elle est complète, avec un cas de test d'inférence et une précision sur la pression.

**Alternatives considérées :** *ne rien ajouter* : refusé (le test d'inférence est une vraie protection contre la sur-inférence).

**Ce qui ferait changer la décision :** si une des formules de rappel contredit un chapitre précédent à la lecture du PDF original (les formules du texte extrait sont dégradées).

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| vraisemblance d'une non-action selon la ligne représentée (`P(O|L)`) | inféré, en classes | paramètre de mise à jour |
| punition préparée de la réponse nécessaire | dérivée (graphe d'interactions) | élément du coût d'interaction |

## 6. Ce que ça change au modèle

- **Confirme :** chapitres 2 à 6.
- **Précise :** test « une non-action ne supprime jamais une branche » ; punition préparée dans la pression.
- **Questions ouvertes touchées :** Q16, Q21.

## 7. Suites

- Dictionnaire : pas de nouveau terme.
- À tester sur : le scénario de l'unité non jouée face aux runes ouvertes.
