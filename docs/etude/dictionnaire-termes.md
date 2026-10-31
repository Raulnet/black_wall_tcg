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
| Objective function | fonction objectif | La règle propre à un deck pour valoir un état : un même état n'a pas la même valeur pour deux decks. | `U_D(S) = w_D · φ(S)` : somme pondérée de caractéristiques de l'état ; le deck est un vecteur de poids. | [§2.1 p. 19][U04] · [§9.6 p. 92][U11] | Classes d'importance de caractéristiques par (archétype, objectif) ; jamais abrégée en « objectif ». Fiche `11-9-4`. | P |
| Resource potential | potentiel de ressource | Valeur d'une carte, rune, unité, point ou option **par les états futurs qu'elle rend atteignables**. | Valeur marginale `MV(r\|S) = V(S+r) − V(S)`. | [§3.1 p. 25][U05] · [§9.7 p. 92][U11] | | P |
| Resource conversion | conversion de ressources | Le processus qui transforme les ressources en pression, points, information ou déni. | Qualitatif ; efficacité ci-dessous. | [§3.2 p. 26][U05] | | P |
| Efficiency | efficacité de conversion | Combien de valeur future est créée pour le coût payé. | Rapport entre gain de valeur de l'état et coût (η). | [§3.3 p. 27][U05] · [§9.7 p. 92][U11] | Gain d'état contre vecteur de coût, comparé par dominance. Fiche `11-9-5` (voir `08-6-2`). | P |
| Realized / Unrealized advantage | avantage réalisé / non réalisé | Réalisé : déjà actif dans la partie (point marqué, échange rentable, pression qui change les choix adverses). Non réalisé : demande encore du temps, des runes, une séquence vulnérable. | Distinction qualitative. | [§3.4 p. 29][U05] | | P |
| Texture | texture (d'une main) | La **composition et le timing** d'un ensemble de ressources, pas leur nombre. | Qualitatif (entre dans φ). | [§3.4 p. 30][U05] · [§9.6 p. 92][U11] | | E |

### 2.2 Information et plans

| Terme | FR | Définition provisoire | Évaluation selon le livre | Où le lire | Moteur | St. |
|---|---|---|---|---|---|---|
| Continuation range | plage de continuations | L'ensemble des lignes futures plausibles qu'un joueur peut encore représenter (decklist, ressources visibles, actions passées, occasions manquées). | `R(S\|O) = {L_j : P(L_j\|O) > ε}` ; mise à jour bayésienne. | [§4.3 p. 35][U06] · [§9.8 p. 93][U11] | Ensemble de lignes (Plays adverses) avec plausibilité relative qualitative ; `ε` sur l'échelle de plausibilité, distinct de `θ`. Fiche `06-4-3`. | P |
| Normal line | ligne normale | La séquence « propre » qu'un deck préfère s'il n'est pas forcé de répondre. | Qualitative ; sert de référence à `PD(a)`. | [§4.4 p. 37][U06] · [§4.5 p. 39][U06] | Champ d'un plan ou d'un Play, avec ses tours clés. Fiche `06-4-4`. | P |
| Forced deviation | déviation forcée | La réponse créée par la pression : elle règle le problème immédiat mais éloigne l'adversaire de sa ligne normale. | Qualitative. | [§4.4 p. 37][U06] | Réponse hors ligne normale causée par une action ; signal de dégât au plan pour nos plans. Fiche `06-4-4`. | P |
| Plan damage | dégât au plan | La perte de valeur quand la pression remplace la ligne normale cohérente de l'adversaire par une séquence forcée moins cohérente. | `PD(a) = E[V_adv(S_normal)] − E[V_adv(S_forcé)]`. | [§4.4 p. 37-38][U06] · [§9.10 p. 94][U11] | Classe nul / léger / fort en partie ; contrefactuel (deux simulations) en analyse. Fiche `06-4-4`. | P |
| Baseline problem | problème de la référence | Une action qui est « ce que le deck devait faire de toute façon » apporte peu d'information. | Qualitatif. | [§4.5 p. 39][U06] | Classer chaque événement par rapport à la ligne normale (conforme / remplace / refuse / évitée). Fiche `06-4-5`. | P |
| Low-information action | action peu informative | Une action que l'adversaire ferait dans beaucoup d'états de main parce qu'elle avance son plan par défaut. | Qualitatif. | [§4.5 p. 39][U06] | Classe « conforme » : pèse très peu dans la mise à jour. Fiche `06-4-5`. | P |
| High-information deviation | déviation très informative | Un coup, un passage, un combat refusé ou un développement manqué qui change les lignes encore plausibles. | Qualitatif ; mesure `I(a)` (distance en variation totale entre croyance avant et après). | [§4.5 p. 39-41][U06] | Classes « remplace » ou « refuse » : pèsent beaucoup ; `I(a)` en classes. Fiche `06-4-5`. | P |
| Model conflict | conflit de modèle | Quand l'adversaire ne prend pas la ligne que notre modèle prédit : trois explications (branche indisponible, autre modèle, référence fausse). | Diagnostic en quatre questions. | [§4.5 p. 40][U06] | Trois hypothèses concurrentes provisoires dans la Connaissance. Fiche `06-4-5`. | P |
| Commitment cost of a chain | coût d'engagement d'une séquence (« chaîne » dans le livre) | Le coût cumulé des actions d'une séquence de combat (à ne pas confondre avec la Chain du règlement) ; en sortir peut coûter plus que continuer. | `C(L)` = somme des `c(a)`. | [§4.7 p. 45-46][U06] | Vecteur par dimension, pas une somme unique. Fiche `06-4-7`. Étendu aux ressources adverses induites/préservées, information révélée, force du retour (`09-7-2`). | P |
| Asymmetry of inference | asymétrie de l'inférence | Ne pas utiliser une interaction pendant un développement naturel est un faible indice ; l'utiliser **à la place** du développement en est un fort. | Qualitatif (poids d'indice différent). | [§4.6 p. 42][U06] | Mise à jour par classes signées ; largeur de plage. Fiche `06-4-6`. | P |
| Branch | branche | Une séquence de continuation plausible après un choix ou une réponse. | Qualitatif. | [§4.7 p. 47][U06] · [§5.2 p. 51][U07] | | E |
| Response types | types de réponse | *Clean* : la réponse efficace déjà voulue. *Awkward* : règle le problème mais déforme le plan. *Punish* : exploite au mieux la ligne proposée. | Qualitatif. | [§4.4 p. 37][U06] · [§4.7 p. 46-47][U06] | Trois classes de réponse d'un jeu de réponses attaché à la ligne normale d'un Play. Fiche `08-6-4`. | E |
| Resource communication | communication des ressources | Ce qu'un jeu de ressources (tricks, etc.) **dit** à l'adversaire et ce qu'il l'induit à faire. | `C(L) = Σ c(a)` (à relever au PDF). | [§9.11 p. 94-95][U11] | Coût élargi : ressources adverses induites / préservées, information révélée, force du retour ; revue en deux colonnes. Fiche `09-7-2`. | E |

### 2.3 Pression, tempo, menace

| Terme | FR | Définition provisoire | Évaluation selon le livre | Où le lire | Moteur | St. |
|---|---|---|---|---|---|---|
| Decision Space | espace de décision | L'ensemble des actions **significatives** (valeur espérée assez haute), pas des actions légales. | `D(S) = {a ∈ A(S) : E[V(S_a)] ≥ θ(S)}`. | [§5.1 p. 49][U07] · [§9.9 p. 93][U11] | Options (lignes) au-dessus d'un seuil absolu `θ` ; `A(S)` = actions possibles (plugin). Fiche `07-5-1`. | P |
| Pressure | pression | La **réduction des choix significatifs** de l'adversaire (points, hold, interaction ouverte, finisher…) ; ce n'est pas l'agressivité. | `P = 1 − \|D_après\| / \|D_avant\|`. | [§5.1-5.2 p. 49-51][U07] · [§9.9 p. 93][U11] | Indicateur dérivé, classe qualitative, calculé sur la plage de lignes adverses. Fiche `07-5-2`. | P |
| Initiative | initiative | Le contrôle de la prochaine question stratégique : celui qui force les réponses plutôt que de seulement en faire. | Qualitatif. | [§5.2 p. 50][U07] | Dérivée de la comparaison des deux espaces de décision ; qualitative. Fiche `07-5-2`. | P |
| Tempo | tempo | Un avantage présent qui oblige l'adversaire à dépenser ses tours ou ressources futurs pour le rattraper. | `T(a) = C_adv − C_toi` (écart de coûts). | [§5.3 p. 52][U07] | Mesuré en tours (dimension « tempo » du vecteur de coût). Fiche `07-5-3`. | P |
| Point tempo | tempo de points | L'avantage d'horloge de score qui détermine qui doit agir, rattraper ou accepter une séquence de champs de bataille forcée. **Propre à Riftbound** (points par paliers de 2). | `N(s) = ⌈(s_win − s)/2⌉` ; `PT = N(s_adv) − N(s_toi)`. | [§5.3 p. 52-54][U07] | `N(s)` paramétré par le Victory Score et le nombre de champs de bataille du mode ; horloge exacte candidate. Fiche `07-5-3`. | P |
| Leverage | levier | La capacité de faire compter ses ressources tout en empêchant celles de l'adversaire de servir à leur meilleur moment. | Qualitatif. | [§2.2 p. 23][U04] · [§5.3 p. 54][U07] | Exposition d'une option à la réponse attendue ; « ne pas jouer » est une option. Fiche `07-5-3`. | E |
| Threat quality | qualité de menace | La valeur d'une menace après coût, réponse requise, timing, suites et dégât au plan causé par la réponse. | Pire cas (minimum) sur les branches adverses. | [§5.4 p. 55][U07] | Pire cas sur la plage adverse, comparé au coût par un test ; classe réelle / douteuse / illusoire. Fiche `07-5-4`. | P |
| First-in | premier entrant | S'engager sur un champ de bataille avant l'adversaire et donc **révéler son allocation en premier** ; le risque associé. | Qualitatif. | [§5.4 p. 56][U07] | Classe sur une option (sûr / risqué / piège), liée au coût d'information. Fiche `07-5-4`. | P |
| Inevitability | inévitabilité | L'avantage gagné quand le temps qui passe sans action décisive améliore plus vite **vos** futurs que ceux de l'adversaire. | `I(S) = E[V(S_calme)] − V(S)` (définition du livre ; diffère de l'usage courant). | [§6.1 p. 59-60][U08] | Classe qualitative (le temps me favorise / neutre / le favorise) en partie ; contrefactuel de l'état calme en revue. Fiche `08-6-1`. | P |

### 2.4 Rôles, victoires, états terminaux

| Terme | FR | Définition provisoire | Évaluation selon le livre | Où le lire | Moteur | St. |
|---|---|---|---|---|---|---|
| Role (dynamic) | rôle (dynamique) | Qui est le joueur de pression ou de déni **dans cet état** ; l'identité change avec score, main, initiative, inévitabilité. | `Rôle(S) = signe(E[V(pousser)] − E[V(tenir)])`. | [§6.1 p. 59][U08] · [§9.5 p. 91][U11] · [§9.12 p. 95][U11] | Nommé **objectif** (pousser / tenir), résultat d'une évaluation d'état ; ne pas confondre avec le rôle d'un plan du portefeuille. Fiche `08-6-1`. | P |
| Bad win | mauvaise victoire | Un combat, une conquête ou un échange qui réussit localement mais crée une continuation **pire** qu'une alternative réaliste. | Test de continuation (qualitatif). | [§8.2 p. 79][U10] · [§9.10 p. 94][U11] | Conquête jugée sur la continuation à une étape. Fiche `08-6-3`. Test par classes (plausibilité de la punition contre gain) ; valeur d'un point par `N(s)`. Fiche `10-8-2`. | P |
| Terminal state | état terminal | Un état où le résultat est fixé : score gagnant atteint, ou plus aucune continuation légale ne change l'issue. | Vérification (portes). | [p. 101][U12] | Balayage borné de séquences du tour, déclenché par `N(s)≤1`. Fiche `12-9-17-priorite-a-l-etat-terminal`. | P |
| Terminal-State Priority | priorité à l'état terminal | Les victoires forcées et les défaites forcées évitables se vérifient **avant** de comparer la qualité des futurs ordinaires. | 5 portes de vérification ; cas d'Utrecht. | [9.17 p. 97-103][U12] | Cinq portes ordonnées avant la comparaison de futurs ; la souplesse n'est pas évaluée si la porte 1 est ouverte. Fiche `12-9-17-priorite-a-l-etat-terminal`. | P |

### 2.5 Profil, verdict, revue

| Terme | FR | Définition provisoire | Évaluation selon le livre | Où le lire | Moteur | St. |
|---|---|---|---|---|---|---|
| Strategic Quality Profile (SQP) | profil de qualité stratégique | Description par composantes d'un état futur, relative au deck : conversion, information, flexibilité, restriction, alignement, risque, valeur d'état. **Pas un score unique.** | 7 composantes qui se recouvrent, notes grossières 0-5, aucun agrégat ; outil de **revue**, pas de calcul en partie. | [p. 86-87][U11] · [§9.3-9.5 p. 89-91][U11] | Sept composantes en classes, quatre sorties, aucune somme ; le profil explique, la chaîne d'arbitrage décide. Fiche `11-9-3`. | P |
| Conditional verdict | verdict conditionnel | Une ligne préférée énoncée **avec l'hypothèse dont elle dépend**. | Qualitatif. | [p. 100, 103][U12] · [§9.4 p. 90][U11] | Verdict « préférer A parce que… ; confiance… ; renverser si… » : gabarit de sortie du coach. Fiches `11-9-3`, `11-9-6`. | P |
| Confidence | confiance | La force du soutien d'une comparaison : information connue, qualité du modèle, tests répétés, accord entre relecteurs indépendants. | Qualitatif. | [§9.4 p. 90][U11] · [§7.3 p. 75][U09] | Classe haute / moyenne / basse selon la largeur de la plage et la part d'information inférée. Fiche `11-9-3`. | P |
| Reversal condition | condition de renversement | L'observation, la fréquence de réponse, le fait de règle ou le résultat de test qui ferait changer le verdict. | Qualitatif (obligatoire dans la revue). | [p. 87][U11] · [§9.4 p. 90][U11] | Observation qui décalerait d'une classe la plausibilité de l'hypothèse décisive ; calculée par rejeu. Fiche `11-9-3`. | P |

### 2.6 Modèle et interprétation (7.3)

| Terme | FR | Définition provisoire | Évaluation selon le livre | Où le lire | Moteur | St. |
|---|---|---|---|---|---|---|
| Strategic grammar | grammaire stratégique | Les attentes contextuelles qui rendent des séquences normales ou intelligibles dans une phase de matchup ; ce ne sont pas des règles de légalité. | Qualitatif (par phase *preboard / postboard*). | [§7.3 p. 71][U09] | Le catalogue de Plays par phase (lignes normales + plausibilité) ; légalité ≠ normalité. Fiche `09-7-3`. | P |
| Strategic fluency | aisance stratégique | Savoir choisir la représentation qui préserve la relation qui détermine la décision. | Qualitatif. | [§7.3 p. 72][U09] | Choix d'une lentille d'affichage ; test : la lentille préserve l'ordre des options. Fiche `09-7-3`. | P |
| Strategic model | modèle stratégique | Les hypothèses organisées sur les objectifs, les relations pertinentes et les continuations désirables ou cohérentes. | `M = (O, R, Γ)`. | [§7.3 p. 72][U09] | Notre `M` = objectif + relations + portefeuille (Snapshot) ; modèle adverse = hypothèses avec engagements. Fiche `09-7-4`. | P |
| Silent proposition | proposition tacite | L'affirmation stratégique implicite qu'on peut lire dans le fait de payer un vrai coût (« le rythme vaut plus que la flexibilité »). | Qualitatif. | [§7.3 p. 73][U09] | Ce qu'un coût payé suppose ; devient une hypothèse adverse avec engagements. Fiche `09-7-4`. | P |
| Strategic commitment | engagement stratégique | Une conséquence **prédictive** d'un modèle : si l'interprétation est juste, certains choix ultérieurs deviennent plus naturels. | Qualitatif. | [§7.3 p. 73-74][U09] | Observations attendues si l'hypothèse est juste ; alimentent la valeur d'information. Fiche `09-7-4`. | P |
| Shared matchup grammar | grammaire de matchup partagée | Une base de consensus construite par les tests et le matériel stratégique public : un point de référence, pas la vérité. | Qualitatif. | [§7.3 p. 73][U09] | Catalogue de Plays par défaut du matchup, référence d'écart, pas un verdict. Fiche `09-7-4`. | P |
| Model error | erreur de modèle | Un écart entre le modèle qui guide réellement un joueur et celui qu'un autre lui attribue. | Qualitatif. | [§7.3 p. 74][U09] | Écart entre le modèle réel de l'adversaire et celui qu'on lui prête ; revue. Fiche `09-7-4`. | P |
| Interpretive asymmetry | asymétrie d'interprétation | La même action publique reçoit un sens stratégique différent parce que les modèles des joueurs diffèrent. | Qualitatif. | [§7.3 p. 74][U09] | Même action, sens différent selon les modèles ; revue (profondeur 2). Fiche `09-7-5`. | P |
| Epistemic depth | profondeur épistémique | Le nombre de couches de croyance imbriquées prises en compte (ce que je crois, ce que je crois que tu crois…). | Règle d'arrêt (qualitatif). | [§7.3 p. 75][U09] | Profondeur 0/1/2 ; règle d'arrêt : on s'arrête quand l'option préférée ne change plus. v1 : profondeur 1. Fiche `09-7-5`. | P |
| Interpretive leverage | levier d'interprétation | La valeur supplémentaire qu'une action techniquement saine gagne parce que le modèle actuel de l'adversaire change sa réponse. | Qualitatif. | [§7.3 p. 75][U09] | Composante finale, jamais un sauvetage d'une ligne techniquement fausse ; classes nul/faible/net. Fiche `09-7-5`. | P |
| Interpretive lag | retard d'interprétation | Le délai entre voir une déviation et mettre à jour correctement le modèle de l'adversaire. | Qualitatif ; en revue, nombre de tours. | [§7.3 p. 73][U09] | Mesure de revue ; la déviation délibérée de l'IA est hors v1. Fiche `09-7-4`. | P |
| Path dependence | dépendance au chemin | Les choix d'ouverture faits sous l'ancienne grammaire contraignent ce qui reste possible après la mise à jour. | Qualitatif. | [§7.3 p. 73][U09] | Choix d'ouverture gelés dans le Snapshot. Fiche `09-7-4`. | P |
| Message de ressources | resource message | Notre terme : ce qu'un combat a fait dépenser, révélé ou préservé, séparé du résultat visible. | Qualitatif ; deux colonnes en revue. | [scénario p. 70][U09] | Donnée de revue tirée de l'historique. Fiche `09-7-2`. | P |
| Strategic checklist | checklist stratégique | Notre terme pour les huit questions du chapitre 8 (quel futur, quel problème, qui profite du calme, qu'est-ce que ça force…). | Qualitatif. | [§8.1 p. 77-78][U10] | Gabarit de la trace de décision ; chaque question = un terme moteur. Fiche `10-8-1`. | P |
| Score threshold | seuil de score | Un point vaut plus s'il change le nombre de tours nécessaires pour gagner. | Via `N(s)`. | [§8.2 p. 80][U10] | Pondère le gain d'une conquête. Fiche `10-8-2`. | P |
| Narrowing turn | tour de rétrécissement | Notre terme : le premier tour où l'avenir du joueur devient durablement plus étroit que celui de l'adversaire. | Classes (tenu ≥ 2 états). | [§8.5 p. 82][U10] | Premier moment proposé en revue. Fiche `10-8-4`. | P |
| Mistake classes | classes d'erreur | État, objectif, conversion, information, pression, rôle. | Six classes. | [§8.5 p. 82][U10] | Étiquettes de revue adossées à un terme moteur. Fiche `10-8-4`. | P |
| Hierarchy error | erreur de hiérarchie | Résoudre un problème de futur avant de vérifier que la position ne contient pas déjà un résultat terminal. | Septième classe d'erreur de revue. | [§9.17 p. 102][U12] | Détectée quand la porte 1 était ouverte. Fiche `12-9-17-priorite-a-l-etat-terminal`. | P |
| Terminal scan | balayage terminal | Les cinq questions à vérifier avant tout profil : ligne légale à deux points, coûts payables, réponse possible, modificateurs visibles, valeur restante de la souplesse. | Binaire (portes 1-3), classes (porte 4). | [§9.17 p. 101][U12] | Recherche bornée dans le tour. Fiche `12-9-17-priorite-a-l-etat-terminal`. | P |

*Le glossaire du livre ([pp. 106-107][U14]) contient 40 termes ; ils figurent tous ci-dessus. « Resource communication », « Baseline problem », « Asymmetry of inference » et « Efficiency » ne sont **pas** dans le glossaire mais sont étudiés dans les sections indiquées.*

---

## 3. Termes du projet (les nôtres)

Termes issus de nos décisions et de notre réflexion, y compris ceux que le livre ne définit pas. Colonne « Livre » : concept(s) voisin(s) à confronter, **pas** une équivalence. « Origine » renvoie au document de réflexion `ia-coach-reflexion.md` (Project « TCG-engine »).

| Terme | Définition (provisoire si `P`/`E`) | Livre (voisins) | Origine | St. |
|---|---|---|---|---|
| **Bluff** | Choix d'une action ou d'une ligne dont l'**effet recherché porte sur ce que l'adversaire croit** (de notre plan, de notre main), et non seulement sur sa valeur directe. Un des quatre usages du calcul visés. **Définition à construire pendant l'étude** : le livre ne le nomme pas ainsi. | asymétrie d'inférence (4.6), proposition tacite et levier d'interprétation (7.3), communication des ressources (9.11), profondeur épistémique (7.3) | réflexion §1, §3.2 (séparation Strategy / Behavior / Deception) | E | *(2026-10-21 : proposé comme **couche attachée** à un jeu ou à un événement, avec statut et confiance, pas comme un plan du portefeuille — Q20.)*
| **Émulation de comportement** | Reproduire le style d'un profil de joueur (ex. contrôle, agressif) dans les choix de l'IA, pour s'entraîner contre lui ou le comprendre. | rôles dynamiques (6.1, 9.12), erreur de modèle (7.3) — à confronter | réflexion §1, §3.2 | E |
| **Échelle de calcul** | Le niveau auquel on calcule : meilleur coup à l'instant T, meilleur coup pour dérouler un plan, bluff, émulation de comportement. | distribution de futurs (9.2), profondeur épistémique (7.3) | réflexion §1 | P |
| **Bande de pertinence** | Niveau sémantique d'une option (très pertinent / pertinent / marginal / non pertinent), ancré par des positions de référence ; sert à l'affichage et à la comparaison au seuil. *Proposé le 2026-10-21, en attente de validation.* | espace de décision, seuil `θ(S)` (5.1, 9.9) | fiche `02-9-valeur-comparative` | P |
| **Échelle native** | Plage propre à un indicateur (min, max, sens des bornes) ; déclarée par le plugin, portée par l'enveloppe du résultat. | notation et seuils (9, 5.1) | fiche `02-9-valeur-comparative` | P |
| **Coefficient de lecture** | Facteur d'affichage qui ramène des indicateurs à des valeurs proches ; **jamais utilisé dans un calcul**. Toute pondération qui influence la décision est un *poids du deck*. | profil sans score agrégé (9.3) | fiche `02-9-valeur-comparative` | P |
| **Alignement** | Composante séparée : l'option fait-elle avancer (ou rend-elle possible) l'étape courante du jeu actif ? Jamais multipliée dans la valeur. | composante *alignment* du profil (9.3) ; décisions locales, plans globaux (2.2) | discussion 2026-10-21 | P |
| **Jeu (Play) / étape / précondition / habilitation** | Un Play est une **unité réutilisable** : séquence d'étapes ; chaque étape a des préconditions ; une action peut en **habiliter** une autre (consolider rend l'attaque possible) ; des conditions d'abandon le ferment. Il a une **portée** (commun à plusieurs decks, ou dédié à une légende ou à un deck), un statut et une version. Un Playbook de deck **référence** des Plays. Forme à confirmer (questions 16 et 22). | séquences récurrentes (6.4), décisions locales / plans globaux (2.2) | discussion 2026-10-21 | E |
| Plan de jeu | La façon générale de jouer d'un deck (intention). Un deck en a plusieurs ; en partie, l'IA tient un **portefeuille** de plans. | décisions locales, plans globaux (2.2) | réflexion §3.1 | V |
| **Portefeuille de plans** | Ensemble des plans retenus pour la partie, chacun avec un rôle (A principal, B variante, C défense, repli…), une viabilité et une progression ; vit dans la section Projection du snapshot de l'IA. Rôles réattribuables en partie. *Proposé.* | — | note 2026-10-21 | E |
| **Rôle d'un plan / viabilité / promotion** | Rôle : place du plan dans le portefeuille. Viabilité : viable, menacé, endommagé, caduc. Promotion : un plan prend un rôle supérieur (B devient A) ; événement daté du journal. À ne pas confondre avec les *rôles dynamiques* du livre (pousser / tenir). | rôle dynamique (6), dégât au plan (4) | note 2026-10-21 | E |
| **Temporisation** | Un autre plan mène un moment pendant que le plan initial est préservé (jeu suspendu, avec condition de reprise revalidée). *Proposé.* | tempo (5) — rapprochement à vérifier | note 2026-10-21 | E |
| **Non-événement** | Passage sans réaction, ou fenêtre fermée sans réponse : une information. Son effet est dans l'état suivant du snapshot de l'IA, non consigné à part ; son poids dépend de la **capacité de réaction** prêtée à l'adversaire (indice faible si incertaine, nul s'il ne pouvait pas réagir). | asymétrie de l'inférence (4.6) | discussion 2026-10-21 | E |
| **Croyance de second ordre** | Ce que l'IA croit que l'adversaire croit (par exemple qu'il a cru à un bluff). Section Connaissance du snapshot de l'IA. | profondeur épistémique (7.3) | discussion 2026-10-21 | E |
| **Scénario scripté** | Partie de test sans graine : decks, pioches et actions adverses définis à l'avance, ou chargement d'une position. Voie réservée aux tests. Voir `notes/2026-10-21-scenarios-de-test-scriptes.md`. *Proposé (Q21).* | — | discussion 2026-10-21 | P |
| **Magasin des Plays** | Stock, côté plugin et en données, de tous les Plays avec statut (découvert, candidat, validé, intégré, écarté) et contexte de découverte. Seuls les Plays validés et référencés par un Playbook servent en partie. *Proposé (Q22).* | — | note 2026-10-21 (découverte) | E |
| **Jeu candidat** | Play découvert (partie, renforcement, simulation, travail manuel), gardé avec son contexte de découverte et sa preuve (séquence + snapshot), en attente de validation par le concepteur. | — | note 2026-10-21 (découverte) | E |
| **Marqueur de contexte non anticipé** | Indicateur sans calcul posé sur l'état de l'IA quand aucun plan ni Play ne convient ; désigne les snapshots à explorer. | — | note 2026-10-21 (découverte) | E |
| Playbook | Les actions préférées selon le contexte (main, board, phase, adversaire) pour dérouler le plan. | séquences récurrentes (6.4) | réflexion §3.1 | V |
| Early / Mid / Late | Contexte de phase qui modifie l'exécution d'un plan. **Pas un découpage du livre** (sa phase est *preboard / postboard*). Définition à trancher. | grammaire stratégique par phase (7.3) | réflexion §3.1, Q6 | P |
| Trait adverse | Information sur l'adversaire (ex. très agressif) qui corrige l'évaluation, avant le calcul de confiance. | modèle de l'adversaire, erreur de modèle (7.3) | réflexion §3.2 | V |
| Comportement (de l'IA) | Préférence de style qui départage des options proches, après le calcul. | — | réflexion §3.2 | V |
| Case d'information | Droit de lire une donnée précise (decklist adverse, comptage, N dernières cartes du trash…). Les niveaux sont des préréglages. | information (ch. 4) | réflexion §3.3 | V |
| Niveau de lecture | Préréglage de cases : 1 sa decklist + sa main + public (ni decklist adverse, ni comptage) ; 2 + decklist adverse, comptage, probabilités de pioche ; 3 état complet (analyse seulement). | — | réflexion §3.3 | V |
| **Service de croyance** | Service dédié (plugin) qui produit la croyance de l'IA à partir de l'historique public, des decklists connues et des cases d'information. Incrémental en partie, recalcul depuis l'historique en analyse. L'évaluateur la lit sans la produire. | information (ch. 4), plage de continuations (4.3) | réflexion §3.7 | V |
| **Snapshot de l'IA** *(ex-snapshot de croyance, nom de travail)* | Enregistrement dérivé lié à l'historique du jeu, à deux sections : **Connaissance** (ce que l'IA croit du contexte, y compris la croyance de second ordre ; régénérable) et **Projection** (portefeuille de plans, jeu en cours, ligne prévue, couches de bluff ; **suite d'états à conserver**). **Un état conservé entre chaque événement public** (carte, réaction, passage) ; pas de journal d'événements propre. Jamais une entrée des règles du jeu ; entrée de la décision de l'IA. Voir `notes/2026-10-21-snapshot-ia-portefeuille-de-plans.md`. *Proposé.* | — | réflexion §3.7 | E |
| **Contexte d'évaluation** | L'ensemble (deck, modèle adverse, cases d'information, version de l'évaluateur) sans lequel une valeur n'est pas comparable. *Proposé au cadrage, en attente de validation des fiches.* | valeur comparative (p. 9) | fiches `02-9-*` | P |
| PlayGame / AnalyseGame | Contexte de partie (vue étroite : sa decklist, la croyance produite par le service de croyance) / contexte d'analyse (état complet) ; un seul service de calcul pour les niveaux 1-2. | — | réflexion §3.4 | V |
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
