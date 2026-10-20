# Dictionnaire des termes — construit au fil de l'étude

*Établi le 2026-10-20. Phase de **réflexion**. **Ce dictionnaire se construit au fur et à mesure de l'étude** (`README.md` §7) : chaque fiche concept crée ou met à jour la ligne de son terme. Le contenu actuel n'est qu'un **squelette** : les termes du glossaire du livre (pp. 106-107) avec leur source repérée, et des définitions **provisoires** écrites avec nos mots, à valider ou corriger à l'étude. Aucune ligne n'est validée tant que sa fiche n'est pas faite.*

## 1. À quoi sert ce dictionnaire

- Donner pour chaque terme : **une définition courte**, **où la lire** dans le livre (lien vers l'unité + page, quand le livre en parle), et **comment il est évalué** — d'abord *selon le livre*, ensuite *dans notre moteur* (à décider ; vide tant que l'étude n'a pas tranché).
- Servir de **source unique du vocabulaire** pour la guideline, le coach (introduction progressive des termes pour un débutant) et la lecture des traces de calcul.
- **Accueillir nos propres termes** (Bluff, Émulation de comportement…) au même titre que ceux du livre.
- Un terme rencontré qu'un débutant ne connaît pas s'ajoute ici (c'est la raison d'être du livre : on ne connaît pas encore toutes les variables de décision).

**Règles.**
1. Définition **en nos mots**, jamais recopiée (le livre est protégé). Les liens renvoient au texte, ils ne le reproduisent pas.
2. « Évaluation selon le livre » dit seulement **ce que le livre donne** : formule stylisée, critère qualitatif, ou rien. Les formules sont **comparatives et non calibrées** ; pour toute formule, **le PDF fait foi** (extraction dégradée sur certaines pages).
3. « Dans notre moteur » reste vide tant qu'aucune décision n'est prise : calcul ou revue ; ordinal ou calibré ; Core ou plugin ; case d'information requise.
4. Un terme propre à Riftbound est marqué *plugin* ; un terme du projet que le livre ne définit pas n'a pas de source livre (c'est une information, pas un manque).
5. Un terme n'est jamais supprimé : s'il est écarté, statut `X` et la raison.

**Colonnes (termes du livre).** Terme · FR · Définition provisoire · Évaluation selon le livre · Où le lire · Dans notre moteur *(à décider)* · Statut.
**Statuts.** `P` provisoire (à valider à l'étude) · `E` à étudier (définition à compléter) · `V` validé · `X` écarté.

---

## 2. Termes du livre (squelette)

### 2.1 États et objectifs

| Terme | FR | Définition provisoire | Évaluation selon le livre | Où le lire | Moteur | St. |
|---|---|---|---|---|---|---|
| Strategic State | état stratégique | La position **complète** : plateau et score, mais aussi information cachée, qualité des ressources, flexibilité, objectifs et décisions futures des deux joueurs. | Valeur d'état `V_D(S)` : gain immédiat + γ · meilleure continuation espérée. Comparative, non calibrée. | [§1.2 p. 12][U03] · notation [p. 9][U02] | | P |
| Objective function | fonction objectif | La règle propre à un deck pour valoir un état : un même état n'a pas la même valeur pour deux decks. | `U_D(S) = w_D · φ(S)` : somme pondérée de caractéristiques de l'état ; le deck est un vecteur de poids. | [§2.1 p. 19][U04] · [§9.6 p. 92][U11] | | P |
| Resource potential | potentiel de ressource | Valeur d'une carte, rune, unité, point ou option **par les états futurs qu'elle rend atteignables**. | Valeur marginale `MV(r\|S) = V(S+r) − V(S)`. | [§3.1 p. 25][U05] · [§9.7 p. 92][U11] | | P |
| Resource conversion | conversion de ressources | Le processus qui transforme les ressources en pression, points, information ou déni. | Qualitatif ; efficacité ci-dessous. | [§3.2 p. 26][U05] | | P |
| Efficiency | efficacité de conversion | Combien de valeur future est créée pour le coût payé. | Rapport entre gain de valeur de l'état et coût (η). | [§3.3 p. 27][U05] · [§9.7 p. 92][U11] | | P |
| Realized / Unrealized advantage | avantage réalisé / non réalisé | Réalisé : déjà actif dans la partie (point marqué, échange rentable, pression qui change les choix adverses). Non réalisé : demande encore du temps, des runes, une séquence vulnérable. | Distinction qualitative. | [§3.4 p. 29][U05] | | P |
| Texture | texture (d'une main) | La **composition et le timing** d'un ensemble de ressources, pas leur nombre. | Qualitatif (entre dans φ). | [§3.4 p. 30][U05] · [§9.6 p. 92][U11] | | E |

### 2.2 Information et plans

| Terme | FR | Définition provisoire | Évaluation selon le livre | Où le lire | Moteur | St. |
|---|---|---|---|---|---|---|
| Continuation range | plage de continuations | L'ensemble des lignes futures plausibles qu'un joueur peut encore représenter (decklist, ressources visibles, actions passées, occasions manquées). | `R(S\|O) = {L_j : P(L_j\|O) > ε}` ; mise à jour bayésienne. | [§4.3 p. 35][U06] · [§9.8 p. 93][U11] | | P |
| Normal line | ligne normale | La séquence « propre » qu'un deck préfère s'il n'est pas forcé de répondre. | Qualitative ; sert de référence à `PD(a)`. | [§4.4 p. 37][U06] · [§4.5 p. 39][U06] | | P |
| Forced deviation | déviation forcée | La réponse créée par la pression : elle règle le problème immédiat mais éloigne l'adversaire de sa ligne normale. | Qualitative. | [§4.4 p. 37][U06] | | P |
| Plan damage | dégât au plan | La perte de valeur quand la pression remplace la ligne normale cohérente de l'adversaire par une séquence forcée moins cohérente. | `PD(a) = E[V_adv(S_normal)] − E[V_adv(S_forcé)]`. | [§4.4 p. 37-38][U06] · [§9.10 p. 94][U11] | | P |
| Baseline problem | problème de la référence | Une action qui est « ce que le deck devait faire de toute façon » apporte peu d'information. | Qualitatif. | [§4.5 p. 39][U06] | | P |
| Asymmetry of inference | asymétrie de l'inférence | Ne pas utiliser une interaction pendant un développement naturel est un faible indice ; l'utiliser **à la place** du développement en est un fort. | Qualitatif (poids d'indice différent). | [§4.6 p. 42][U06] | | P |
| Branch | branche | Une séquence de continuation plausible après un choix ou une réponse. | Qualitatif. | [§4.7 p. 47][U06] · [§5.2 p. 51][U07] | | E |
| Response types | types de réponse | *Clean* : la réponse efficace déjà voulue. *Awkward* : règle le problème mais déforme le plan. *Punish* : exploite au mieux la ligne proposée. | Qualitatif. | [§4.4 p. 37][U06] · [§4.7 p. 46-47][U06] | | E |
| Resource communication | communication des ressources | Ce qu'un jeu de ressources (tricks, etc.) **dit** à l'adversaire et ce qu'il l'induit à faire. | `C(L) = Σ c(a)` (à relever au PDF). | [§9.11 p. 94-95][U11] | | E |

### 2.3 Pression, tempo, menace

| Terme | FR | Définition provisoire | Évaluation selon le livre | Où le lire | Moteur | St. |
|---|---|---|---|---|---|---|
| Decision Space | espace de décision | L'ensemble des actions **significatives** (valeur espérée assez haute), pas des actions légales. | `D(S) = {a ∈ A(S) : E[V(S_a)] ≥ θ(S)}`. | [§5.1 p. 49][U07] · [§9.9 p. 93][U11] | | P |
| Pressure | pression | La **réduction des choix significatifs** de l'adversaire (points, hold, interaction ouverte, finisher…) ; ce n'est pas l'agressivité. | `P = 1 − \|D_après\| / \|D_avant\|`. | [§5.1-5.2 p. 49-51][U07] · [§9.9 p. 93][U11] | | P |
| Initiative | initiative | Le contrôle de la prochaine question stratégique : celui qui force les réponses plutôt que de seulement en faire. | Qualitatif. | [§5.2 p. 50][U07] | | P |
| Tempo | tempo | Un avantage présent qui oblige l'adversaire à dépenser ses tours ou ressources futurs pour le rattraper. | `T(a) = C_adv − C_toi` (écart de coûts). | [§5.3 p. 52][U07] | | P |
| Point tempo | tempo de points | L'avantage d'horloge de score qui détermine qui doit agir, rattraper ou accepter une séquence de champs de bataille forcée. **Propre à Riftbound** (points par paliers de 2). | `N(s) = ⌈(s_win − s)/2⌉` ; `PT = N(s_adv) − N(s_toi)`. | [§5.3 p. 52-54][U07] | | P |
| Leverage | levier | La capacité de faire compter ses ressources tout en empêchant celles de l'adversaire de servir à leur meilleur moment. | Qualitatif. | [§2.2 p. 23][U04] · [§5.3 p. 54][U07] | | E |
| Threat quality | qualité de menace | La valeur d'une menace après coût, réponse requise, timing, suites et dégât au plan causé par la réponse. | Pire cas (minimum) sur les branches adverses. | [§5.4 p. 55][U07] | | P |
| First-in | premier entrant | S'engager sur un champ de bataille avant l'adversaire et donc **révéler son allocation en premier** ; le risque associé. | Qualitatif. | [§5.4 p. 56][U07] | | P |
| Inevitability | inévitabilité | L'avantage gagné quand le temps qui passe sans action décisive améliore plus vite **vos** futurs que ceux de l'adversaire. | `I(S) = E[V(S_calme)] − V(S)` (définition du livre ; diffère de l'usage courant). | [§6.1 p. 59-60][U08] | | P |

### 2.4 Rôles, victoires, états terminaux

| Terme | FR | Définition provisoire | Évaluation selon le livre | Où le lire | Moteur | St. |
|---|---|---|---|---|---|---|
| Role (dynamic) | rôle (dynamique) | Qui est le joueur de pression ou de déni **dans cet état** ; l'identité change avec score, main, initiative, inévitabilité. | `Rôle(S) = signe(E[V(pousser)] − E[V(tenir)])`. | [§6.1 p. 59][U08] · [§9.5 p. 91][U11] · [§9.12 p. 95][U11] | | P |
| Bad win | mauvaise victoire | Un combat, une conquête ou un échange qui réussit localement mais crée une continuation **pire** qu'une alternative réaliste. | Test de continuation (qualitatif). | [§8.2 p. 79][U10] · [§9.10 p. 94][U11] | | P |
| Terminal state | état terminal | Un état où le résultat est fixé : score gagnant atteint, ou plus aucune continuation légale ne change l'issue. | Vérification (portes). | [p. 101][U12] | | P |
| Terminal-State Priority | priorité à l'état terminal | Les victoires forcées et les défaites forcées évitables se vérifient **avant** de comparer la qualité des futurs ordinaires. | 5 portes de vérification ; cas d'Utrecht. | [9.17 p. 97-103][U12] | | P |

### 2.5 Profil, verdict, revue

| Terme | FR | Définition provisoire | Évaluation selon le livre | Où le lire | Moteur | St. |
|---|---|---|---|---|---|---|
| Strategic Quality Profile (SQP) | profil de qualité stratégique | Description par composantes d'un état futur, relative au deck : conversion, information, flexibilité, restriction, alignement, risque, valeur d'état. **Pas un score unique.** | 7 composantes qui se recouvrent, notes grossières 0-5, aucun agrégat ; outil de **revue**, pas de calcul en partie. | [p. 86-87][U11] · [§9.3-9.5 p. 89-91][U11] | | P |
| Conditional verdict | verdict conditionnel | Une ligne préférée énoncée **avec l'hypothèse dont elle dépend**. | Qualitatif. | [p. 100, 103][U12] · [§9.4 p. 90][U11] | | P |
| Confidence | confiance | La force du soutien d'une comparaison : information connue, qualité du modèle, tests répétés, accord entre relecteurs indépendants. | Qualitatif. | [§9.4 p. 90][U11] · [§7.3 p. 75][U09] | | P |
| Reversal condition | condition de renversement | L'observation, la fréquence de réponse, le fait de règle ou le résultat de test qui ferait changer le verdict. | Qualitatif (obligatoire dans la revue). | [p. 87][U11] · [§9.4 p. 90][U11] | | P |

### 2.6 Modèle et interprétation (7.3)

| Terme | FR | Définition provisoire | Évaluation selon le livre | Où le lire | Moteur | St. |
|---|---|---|---|---|---|---|
| Strategic grammar | grammaire stratégique | Les attentes contextuelles qui rendent des séquences normales ou intelligibles dans une phase de matchup ; ce ne sont pas des règles de légalité. | Qualitatif (par phase *preboard / postboard*). | [§7.3 p. 71][U09] | | P |
| Strategic fluency | aisance stratégique | Savoir choisir la représentation qui préserve la relation qui détermine la décision. | Qualitatif. | [§7.3 p. 72][U09] | | P |
| Strategic model | modèle stratégique | Les hypothèses organisées sur les objectifs, les relations pertinentes et les continuations désirables ou cohérentes. | `M = (O, R, Γ)`. | [§7.3 p. 72][U09] | | P |
| Silent proposition | proposition tacite | L'affirmation stratégique implicite qu'on peut lire dans le fait de payer un vrai coût (« le rythme vaut plus que la flexibilité »). | Qualitatif. | [§7.3 p. 73][U09] | | P |
| Strategic commitment | engagement stratégique | Une conséquence **prédictive** d'un modèle : si l'interprétation est juste, certains choix ultérieurs deviennent plus naturels. | Qualitatif. | [§7.3 p. 73-74][U09] | | P |
| Shared matchup grammar | grammaire de matchup partagée | Une base de consensus construite par les tests et le matériel stratégique public : un point de référence, pas la vérité. | Qualitatif. | [§7.3 p. 73][U09] | | P |
| Model error | erreur de modèle | Un écart entre le modèle qui guide réellement un joueur et celui qu'un autre lui attribue. | Qualitatif. | [§7.3 p. 74][U09] | | P |
| Interpretive asymmetry | asymétrie d'interprétation | La même action publique reçoit un sens stratégique différent parce que les modèles des joueurs diffèrent. | Qualitatif. | [§7.3 p. 74][U09] | | P |
| Epistemic depth | profondeur épistémique | Le nombre de couches de croyance imbriquées prises en compte (ce que je crois, ce que je crois que tu crois…). | Règle d'arrêt (qualitatif). | [§7.3 p. 75][U09] | | P |
| Interpretive leverage | levier d'interprétation | La valeur supplémentaire qu'une action techniquement saine gagne parce que le modèle actuel de l'adversaire change sa réponse. | Qualitatif. | [§7.3 p. 75][U09] | | P |

*Le glossaire du livre ([pp. 106-107][U14]) contient 40 termes ; ils figurent tous ci-dessus. « Resource communication », « Baseline problem », « Asymmetry of inference » et « Efficiency » ne sont **pas** dans le glossaire mais sont étudiés dans les sections indiquées.*

---

## 3. Termes du projet (les nôtres)

Termes issus de nos décisions et de notre réflexion, y compris ceux que le livre ne définit pas. Colonne « Livre » : concept(s) voisin(s) à confronter, **pas** une équivalence. « Origine » renvoie au document de réflexion `ia-coach-reflexion.md` (Project « TCG-engine »).

| Terme | Définition (provisoire si `P`/`E`) | Livre (voisins) | Origine | St. |
|---|---|---|---|---|
| **Bluff** | Choix d'une action ou d'une ligne dont l'**effet recherché porte sur ce que l'adversaire croit** (de notre plan, de notre main), et non seulement sur sa valeur directe. Un des quatre usages du calcul visés. **Définition à construire pendant l'étude** : le livre ne le nomme pas ainsi. | asymétrie d'inférence (4.6), proposition tacite et levier d'interprétation (7.3), communication des ressources (9.11), profondeur épistémique (7.3) | réflexion §1, §3.2 (séparation Strategy / Behavior / Deception) | E |
| **Émulation de comportement** | Reproduire le style d'un profil de joueur (ex. contrôle, agressif) dans les choix de l'IA, pour s'entraîner contre lui ou le comprendre. | rôles dynamiques (6.1, 9.12), erreur de modèle (7.3) — à confronter | réflexion §1, §3.2 | E |
| **Échelle de calcul** | Le niveau auquel on calcule : meilleur coup à l'instant T, meilleur coup pour dérouler un plan, bluff, émulation de comportement. | distribution de futurs (9.2), profondeur épistémique (7.3) | réflexion §1 | P |
| Plan de jeu | La façon générale de jouer d'un deck (intention). Un deck en a plusieurs. | décisions locales, plans globaux (2.2) | réflexion §3.1 | V |
| Playbook | Les actions préférées selon le contexte (main, board, phase, adversaire) pour dérouler le plan. | séquences récurrentes (6.4) | réflexion §3.1 | V |
| Early / Mid / Late | Contexte de phase qui modifie l'exécution d'un plan. **Pas un découpage du livre** (sa phase est *preboard / postboard*). Définition à trancher. | grammaire stratégique par phase (7.3) | réflexion §3.1, Q6 | P |
| Trait adverse | Information sur l'adversaire (ex. très agressif) qui corrige l'évaluation, avant le calcul de confiance. | modèle de l'adversaire, erreur de modèle (7.3) | réflexion §3.2 | V |
| Comportement (de l'IA) | Préférence de style qui départage des options proches, après le calcul. | — | réflexion §3.2 | V |
| Case d'information | Droit de lire une donnée précise (decklist adverse, comptage, N dernières cartes du trash…). Les niveaux sont des préréglages. | information (ch. 4) | réflexion §3.3 | V |
| Niveau de lecture | Préréglage de cases : 1 main + public ; 2 + decklist, comptage, probabilités ; 3 état complet (analyse seulement). | — | réflexion §3.3 | V |
| PlayGame / AnalyseGame | Contexte de partie (vue étroite) / contexte d'analyse (état complet) ; un seul service de calcul pour les niveaux 1-2. | — | réflexion §3.4 | V |
| Résultat Core / jeu | Résultat de calcul en deux parties : Core (nom, valeur, statut, raison) et jeu (détail lu par le plugin). | — | réflexion §3.4 | V |
| Snapshot | État figé d'une partie, rejouable avec le même code. | revue de partie (8.5, 9.1) | réflexion §3.4-3.5 | V |
| Cas d'étude | Désaccord entre calcul et joueur qui a pourtant réussi ; matière pour l'évaluateur et jeu de non-régression. | mauvaise victoire (8.2), protocole de test (9.14) | réflexion §3.5 | V |
| Mécanisme d'arbitrage | Comment la décision est tranchée parmi les options. **Ouvert** (portes étagées, choix parmi les coups significatifs, verdict qualitatif). | priorité à l'état terminal, espace de décision, profil de qualité | réflexion Q13 | E |

*Pour ajouter un terme du projet : une ligne ici avec son origine ; le champ « Livre » reste vide si le livre ne dit rien — c'est aussi une information.*

---

## 4. Procédure de remplissage (au fil de l'étude)

1. À la fin de la fiche d'un concept, **créer ou mettre à jour sa ligne** : définition (nos mots), évaluation selon le livre (vérifiée au PDF si formule), colonne *Moteur* (calcul ou revue ; ordinal ou calibré ; Core ou plugin ; case d'information), statut.
2. Quand un terme apparaît pendant l'étude (nouveau, du livre ou de nous), **l'ajouter** ; s'il est jugé inutile, le marquer `X` avec la raison.
3. À la fin d'une unité, relire les lignes touchées et passer en `V` celles que la fiche a tranchées.
4. À la sortie de l'étude, les entrées `V` forment le **vocabulaire de la guideline** ; chaque terme y a une définition, une source (ou « hors livre ») et un mode d'évaluation.
5. Le coach n'introduit à l'apprenant que les termes dont la ligne a une **formulation simple et un exemple** (colonne à ajouter au moment de la guideline).

*Les liens renvoient à la copie de travail du livre (`../books/mathematics-of-winning-positions/document/sections/`). Le texte intégral y est ignoré par git : les liens fonctionnent en local ; une copie fraîche se régénère avec les scripts du dossier.*

[U02]: ../books/mathematics-of-winning-positions/document/sections/02-model-assumptions-and-scope.md
[U03]: ../books/mathematics-of-winning-positions/document/sections/03-chapter-1-strategic-states.md
[U04]: ../books/mathematics-of-winning-positions/document/sections/04-chapter-2-optimization.md
[U05]: ../books/mathematics-of-winning-positions/document/sections/05-chapter-3-resource-conversion.md
[U06]: ../books/mathematics-of-winning-positions/document/sections/06-chapter-4-information.md
[U07]: ../books/mathematics-of-winning-positions/document/sections/07-chapter-5-pressure.md
[U08]: ../books/mathematics-of-winning-positions/document/sections/08-chapter-6-matchups.md
[U09]: ../books/mathematics-of-winning-positions/document/sections/09-chapter-7-building-better-models.md
[U10]: ../books/mathematics-of-winning-positions/document/sections/10-chapter-8-using-the-framework.md
[U11]: ../books/mathematics-of-winning-positions/document/sections/11-chapter-9-practical-review-framework.md
[U12]: ../books/mathematics-of-winning-positions/document/sections/12-section-9-17-terminal-state-priority-utrecht-case-study.md
[U14]: ../books/mathematics-of-winning-positions/document/sections/14-glossary-of-core-terms.md
