# Connaissance, croyance, profondeur épistémique et levier d'interprétation — fiche d'étude

| | |
|---|---|
| **Concept** | `K_i` / `B_i` / `B_i[B_j]` ; erreur de modèle et asymétrie d'interprétation ; profondeur épistémique et règle d'arrêt ; transition `(S,B,Ω)` ; levier d'interprétation ; ordre « technique → comparaison → levier » |
| **Source** | Unité `09`, §7.3.5-7.3.6 p. 74-75 — [`09-chapter-7-building-better-models.md`](../../books/mathematics-of-winning-positions/document/sections/09-chapter-7-building-better-models.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : profondeur 1 par défaut, profondeur 2 seulement quand elle change l'option préférée ; le levier d'interprétation est la dernière composante, jamais un sauvetage** — questions ouvertes tranchées en §8 |

## 1. L'idée

La conversation devient profonde parce que **les deux joueurs interprètent**. Je sais que tu as une rune ouverte, je crois que tu l'as gardée pour interagir, et je crois que tu crois que je vais le croire : ce troisième niveau peut changer mon action même si la carte représentée est absente. La logique épistémique sépare ces couches : `K_i(φ)` (je peux l'établir par l'information disponible), `B_i(φ)` (je le crois sans certitude), `B_i[B_j(φ)]` (une croyance sur la croyance de l'autre). Si `M_B` est le modèle réel de B et `M̂_A→B` le modèle que A lui attribue, leur écart est une **erreur de modèle** ; si B lit correctement l'action de A mais se trompe sur le rôle qu'elle joue dans le modèle de A, il y a **asymétrie d'interprétation**.

La **profondeur épistémique** est le nombre de couches considérées. **Règle d'arrêt :** si l'action préférée à la profondeur `k+1` est la même qu'à la profondeur `k`, la couche en plus n'a pas de valeur de décision. « Confiance élevée n'est pas connaissance » : on sépare les faits des croyances.

Toute action significative transforme trois objets : l'état `S`, les croyances `B` et l'ensemble `Ω` des futurs précieux encore vivants : `a_t : (S_t,B_t,Ω_t) → (S_{t+1},B_{t+1},Ω_{t+1})`. Si les futurs précieux de B diminuent (`Ω⁺_B(S_{t+1}) ⊂ Ω⁺_B(S_t)`), B a moins de bons futurs, sans compter simplement les branches : la qualité des futurs restants et la préservation des nôtres comptent. Le **levier d'interprétation** est la valeur en plus qu'une action techniquement saine gagne parce que le modèle de l'adversaire change sa réponse. **Il ne sauve jamais une ligne qui échoue sur la légalité, l'arithmétique de combat, la séquence, la conversion de ressources ou le balayage de l'état terminal.** Ordre : technique → comparaison stratégique → levier. Et « cette ligne applique de la pression » ne devient utile que si ses prémisses sont écrites : la ligne normale adverse est `L` ; `a` la retire, la retarde ou en élève le coût ; la continuation restante `L'` vaut moins. Si une prémisse tombe, le verdict s'inverse.

## 2. La question qu'il pose pour le moteur

Jusqu'où l'IA raisonne-t-elle sur ce que l'adversaire croit, et où vit le bluff ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | faits publics (K) ; croyances inférées (B) ; croyances sur les croyances (hypothèses) |
| Portée | idée universelle (Core) |
| Nature | calcul (règle d'arrêt) et interprétation (levier en revue) |
| Moment | partie (profondeur 1, parfois 2) et revue |
| Échelle | profondeur 0, 1, 2 ; levier en classes (nul / faible / net) |
| Coach | niveau 2 : « cette ligne marche surtout si il croit que… » |
| Dépendances | `06-4-3`, `06-4-5`, `07-5-1` (D(S) et `Ω`), `07-5-2` (pression), Q13 (arbitrage), Q28 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Trois profondeurs au plus.** Profondeur 0 : faits (`K`) ; profondeur 1 : ce que je crois de sa main et de ses lignes (la plage, `06-4-3`) ; profondeur 2 : ce que **lui** croit de **ma** main ou de mes lignes. **v1 : profondeur 1**, profondeur 2 seulement quand la règle d'arrêt la justifie.
2. **Règle d'arrêt calculable.** Le moteur calcule l'option préférée à la profondeur `k`, puis à `k+1` **seulement si l'option dépend d'une croyance de l'adversaire** (rune ouverte, carte représentée) ; il s'arrête dès que les deux coïncident. Cela borne le coût (comme pour `A(S)`, Q14).
3. **Faits et croyances séparés** dans le Snapshot : les cases d'information (public / main / inféré) sont déjà cette séparation ; la profondeur 2 ajoute une case « croyance attribuée à l'adversaire sur nous », enregistrée uniquement quand elle a servi.
4. **Les futurs précieux `Ω` sont les lignes viables de la plage** (les nôtres : portefeuille de plans ; les siennes : plage de lignes). Leur rétrécissement est **la pression** de `07-5-2` (|D| avant/après) : même idée, deux notations. On ne crée pas de structure.
5. **Le levier d'interprétation est une composante finale**, évaluée **après** les portes techniques et la comparaison par dominance/alignement (Q13, Q34). Il n'entre jamais dans la valeur d'une ligne qui échoue à un test technique. En revue, il s'exprime en classes : nul / faible / net.
6. **Format de justification du coach pour « pression »** : trois prémisses écrites (ligne normale adverse `L` ; effet de l'action sur `L` ; valeur de la continuation `L'`). Chaque prémisse a un test ; si une tombe, le verdict s'inverse. C'est aussi le **format de scénario** pour les tests.
7. **Bluff : proposé non décidé (Q35).** Jouer une ligne dont la valeur vient surtout de la croyance adverse (la passe d'une rune qui *représente* l'interaction) exige la profondeur 2. Proposition : en v1 l'IA ne choisit une telle ligne que si elle est déjà la meilleure à la profondeur 1 (« représenter » comme effet de bord, jamais comme but) ; le bluff délibéré vient plus tard.

**Pourquoi :** la règle d'arrêt est exactement une règle de calcul bornée ; elle évite l'explosion des « il croit que je crois… ». Le levier en dernier protège contre le jeu « malin » qui perd sur la technique.

**Alternatives considérées :** *profondeur fixe 2 partout* : refusée (coût, aucune valeur quand l'option ne change pas) ; *ignorer les croyances* : refusée (le livre ; perd les lignes de représentation) ; *levier chiffré* : refusé (pas de calibration).

**Ce qui ferait changer la décision :** des scénarios où la profondeur 1 choisit systématiquement une ligne que l'adversaire exploite parce qu'il lit notre représentation.

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| profondeur épistémique utilisée | calcul | paramètre (plafond par version) |
| croyance attribuée à l'adversaire sur nous | inféré | donnée de Snapshot (si utilisée) |
| futurs précieux `Ω` | dérivée (plage et portefeuille) | donnée de Snapshot |
| levier d'interprétation | dérivée | classe (nul / faible / net) |
| prémisses d'une ligne de pression | scénario | donnée de test |

## 6. Ce que ça change au modèle

- **Confirme :** pression = rétrécissement de `D(S)` ; Snapshot de l'IA ; arbitrage étagé (Q13).
- **Précise :** règle d'arrêt calculable ; levier en dernier ; contenu du Snapshot = état, croyances, futurs vivants.
- **Questions ouvertes touchées :** Q13, Q14, Q28 ; nouvelle Q35 (bluff, profondeur 2).

## 7. Suites

- Dictionnaire : « Epistemic depth », « Interpretive asymmetry », « Interpretive leverage » (colonne moteur).
- Variables reportées dans `../variables.md` : oui.
- À tester sur : la passe d'une rune comme protection / patience / invitation, avec profondeur 1 puis 2 et vérification de la règle d'arrêt.

## 8. Réponse à Q35 (2026-11-01, Raulnet)

**Tranché : en première version, l'IA ne choisit une ligne de bluff que si elle est déjà la meilleure à la profondeur 1.**

1. La **valeur de croyance** (ce que l'adversaire croira que je représente, profondeur 2) n'est **jamais la raison du choix** en v1 : la ligne est retenue par la chaîne de comparaison ordinaire (`08-6-2` §8), à profondeur 1.
2. Le bluff est alors une **couche attachée** à la ligne retenue (Q20 : statut, confiance), un **gain gratuit** et non un pari : si l'adversaire y croit, tant mieux ; s'il n'y croit pas, la ligne valait déjà d'être jouée.
3. Le **coach le nomme** : « cette ligne représente aussi X », en jeu comme en revue ; et en revue il reconnaît les bluffs du joueur et de l'adversaire, y compris ceux qui n'étaient pas la meilleure ligne à profondeur 1 (classe d'erreur ou coup délibéré, `09-7-4`).
4. Le **pari de profondeur 2** (choisir une ligne moins bonne à profondeur 1 pour sa valeur de croyance) attend la confrontation : il demande que la plage adverse et la plage représentée (`06-4-7`) existent dans le code et qu'on mesure si la règle d'arrêt justifie jamais la profondeur 2 sur des positions réelles.

**Alternatives écartées :** *profondeur 2 autorisée sous règle d'arrêt dès la v1* (un pari sur une croyance non calibrée, avant toute mesure) ; *jamais en jeu* (priverait la v1 d'un gain gratuit que la couche Q20 sait déjà porter) ; *reporter* (la règle v1 ne dépend de rien qui n'existe pas).

**Ce qui la renverserait :** si, en confrontation, des positions réelles montrent des bluffs gagnants que la règle v1 interdit, et que la plage représentée les lit de façon stable, la profondeur 2 s'ouvre sous la règle d'arrêt de la section 4, avec son aveu dans le journal des décisions.
