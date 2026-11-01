# Le profil de qualité stratégique (SQP) — fiche d'étude

| | |
|---|---|
| **Concept** | Profil de qualité stratégique `SQP_D(S|M)` : sept composantes, verdict comparatif, vérification d'hypothèse, confiance ; pas de score agrégé ; formes de profil |
| **Source** | Unité `11`, p. 87 et §9.3-9.5 p. 89-91 — [`11-chapter-9-practical-review-framework.md`](../../books/mathematics-of-winning-positions/document/sections/11-chapter-9-practical-review-framework.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : le profil est la forme de sortie du coach (candidat (c) de Q13) ; sept composantes en classes, quatre sorties obligatoires, aucune somme** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

Le profil est une description **relative au deck** d'un état futur : il n'écrase pas la position en un nombre « objectif », il enregistre les **composantes** qui rendent une ligne préférable et l'**hypothèse** dont dépend cette préférence. Sept composantes : **état** (valeur de l'état actuel et proche), **conversion** (cartes, runes, unités, tempo devenus valeur future), **information** (qualité de décision gagnée ou information donnée en trop), **souplesse** (combien de continuations fortes restent après la réponse), **restriction** (quelles branches adverses significatives disparaissent), **alignement** (la ligne sert-elle l'objectif du deck dans la phase) et **risque** (gravité des branches punitives réalistes). Trois couches en revue : le profil des composantes, le **verdict comparatif** (quelle ligne est préférée, sans fausse précision), la **vérification d'hypothèse** (l'estimation qui changerait la conclusion), et la **confiance** (force de l'évidence). Le livre note qu'un score unique 0-100 a été retiré : il faisait paraître indépendantes des composantes qui se recouvrent, demandait des coefficients non établis et suggérait une calibration qui n'existe pas. Règle pratique : noter chaque composante qualitativement ou sur une échelle grossière 0-5, **ne pas additionner** sans grille validée par un groupe de test. Quatre sorties par comparaison : la ligne préférée, **les deux composantes qui portent le verdict**, **l'hypothèse décisive**, **l'observation qui inverserait le verdict**. Le livre donne aussi des **formes de profil** (mené par la restriction, par la conversion, par l'information, par la souplesse, par l'alignement, léger en risque) avec leur force et leur fragilité : un profil large et équilibré est plus facile à jouer ; un profil inégal est puissant mais conditionnel.

## 2. La question qu'il pose pour le moteur

C'est la forme de sortie du coach (candidat (c) de Q13). Comment calculer chaque composante avec nos termes et produire les quatre sorties ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | état + plage inférée |
| Portée | universel (Core) pour la forme ; valeurs propres au deck et au plugin |
| Nature | interprétation (revue) ; peut aussi expliquer un choix en partie |
| Moment | revue surtout ; version courte en partie |
| Échelle | classes par composante (échelle grossière), pas de somme |
| Coach | niveau 2-3 |
| Dépendances | tous les chapitres précédents ; Q13, Q22, Q34 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Correspondance composante → terme du moteur :**

| Composante | Terme moteur |
|---|---|
| État | valeur d'état en bande (`02-9`) pour l'état d'arrivée |
| Conversion | gain d'état contre vecteur de coût (`08-6-2`, `06-4-7`) |
| Information | valeur d'information de l'observation (`06-4-1`) et information révélée (`09-7-2`) |
| Souplesse | nombre de lignes viables restantes `|Ω|` après la réponse (`09-7-5`) |
| Restriction | pression : rétrécissement de `D(S)` adverse (`07-5-2`) |
| Alignement | alignement avec le Play actif / l'objectif (`08-6-1`, Q34) |
| Risque | pire cas : branche punitive plausible (`07-5-4`, `10-8-2`) |

2. **Échelle de chaque composante : trois ou cinq classes, jamais de somme.** L'échelle 0-5 du livre devient « cinq classes » si les scénarios la demandent ; sinon trois (faible / moyen / fort). Le choix est une donnée de version, pas du code.
3. **Les quatre sorties obligatoires** : (a) ligne préférée = résultat de la chaîne d'arbitrage (portes terminales, dominance, alignement, profil de l'IA, Q34) ; (b) **les deux composantes porteuses** = celles sur lesquelles les deux lignes comparées diffèrent le plus (écart de classes) ; (c) **hypothèse décisive** = la branche de la plage dont la plausibilité, si elle change d'une classe, inverse l'ordre ; (d) **condition de renversement** = l'observation (au sens de `06-4-1`) qui ferait changer cette plausibilité. Les deux dernières se calculent en rejouant la comparaison avec la plausibilité décalée d'une classe : c'est le même mécanisme que la valeur d'information.
4. **Confiance** = fonction de la **largeur de la plage** (`06-4-3`) et de la part d'information inférée (`11-9-2`). Classes : haute / moyenne / basse.
5. **Les formes de profil** (restriction-led, etc.) sont des **étiquettes de revue** déduites du profil (la ou les composantes les plus fortes) ; elles servent à expliquer, pas à décider.
6. **Le profil ne décide pas.** C'est la chaîne d'arbitrage qui décide ; le profil explique. Cela évite de recréer un score caché.
7. **Un profil par deck.** « Alignement » et « état » dépendent de la fonction objectif du deck (`11-9-4`) ; deux decks sur le même plateau reçoivent deux profils.

**Pourquoi :** cela rend le candidat (c) de Q13 concret sans score, avec des sorties vérifiables par test (hypothèse décisive et condition de renversement).

**Alternatives considérées :** *score agrégé* : refusé (le livre et notre décision du vecteur) ; *profil comme règle de décision* : refusé (doublon avec la chaîne).

**Ce qui ferait changer la décision :** si l'écart de classes ne suffit pas à désigner les deux composantes porteuses (alors afficher le profil complet).

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| composante de profil (7) | dérivée | donnée de trace |
| échelle des composantes (3 ou 5 classes) | version | paramètre |
| composantes porteuses | dérivée (écart de classes) | donnée d'affichage |
| hypothèse décisive / condition de renversement | dérivée (décalage de plausibilité) | donnée de trace |
| confiance du verdict | dérivée (largeur de plage) | classe |
| forme de profil | dérivée | étiquette de revue |

## 6. Ce que ça change au modèle

- **Confirme :** pas de score agrégé (`02-9`, `06-4-7`) ; Q13 candidat (c) ; plage de lignes.
- **Précise :** les quatre sorties et leur calcul ; le profil explique, la chaîne décide.
- **Questions ouvertes touchées :** Q13, Q22, Q34.

## 7. Suites

- Dictionnaire : « SQP », « Decisive assumption », « Reversal condition », « Confidence » (colonne moteur / création).
- À tester sur : le cas Conquérir / Tenir du livre (§9.4) : deux profils, composantes porteuses, hypothèse décisive.
