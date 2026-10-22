# Limites et bornes de validité — fiche d'étude

| | |
|---|---|
| **Concept** | Limites du cadre (unité « Limitations and validation boundaries ») |
| **Source** | Unité `16`, p. 109 — [`16-limitations-and-validation-boundaries.md`](../../books/mathematics-of-winning-positions/document/sections/16-limitations-and-validation-boundaries.md) ; recoupe l'unité `02`, p. 9 |
| **Date / auteur** | 2026-10-21 — brouillon Claude ; **validée le 2026-10-21** |
| **Décision** | **validée (2026-10-21)** — les limites deviennent des **engagements du coach** |

## 1. L'idée

Le livre énumère ce que le cadre **ne fait pas** : (1) pas de calibration empirique, les notes ne sont pas des probabilités ; (2) les contrefactuels (dégât au plan, ligne normale, mauvaise victoire) dépendent du modèle, et la rétrospective fait paraître la ligne jouée inévitable ; (3) cartes, règles et méta changent les poids et les lignes normales sans invalider le cadre ; (4) les composantes se recouvrent : ce sont des angles sur une même distribution de futurs, pas des variables indépendantes, et on ne les additionne pas pour prouver ; (5) il ne remplace ni la tactique ni le calcul exact (règles, séquençage, combat) ; (6) son meilleur usage est la **revue de partie et le test structuré** : état, lignes réalistes, réponses supposées, verdict conditionnel, révision du modèle.

## 2. La question qu'il pose pour le moteur

Qu'est-ce que le produit **s'interdit de promettre** au joueur, et que doit-il faire systématiquement pour rester honnête ?

## 3. Classement

| Limite du livre | Engagement correspondant côté produit | Portée |
|---|---|---|
| pas de calibration, pas de probabilités | ne jamais afficher une valeur comme une chance de gagner | Core |
| contrefactuels dépendants du modèle | tout « il aurait fallu » est présenté **avec le modèle adverse supposé** et testé : l'alternative était-elle réaliste ? | Core (contrat) / plugin |
| hindsight | en analyse niveau 3 (vérité connue), signaler que le jugement diffère de celui du joueur au moment de jouer | Core |
| cartes, règles, méta changent | la connaissance compilée (poids, lignes normales, Playbook) est **versionnée** avec l'état des règles et du pool de cartes | plugin |
| composantes qui se recouvrent | ne pas sommer les termes affichés pour « prouver » ; indiquer la composante qui porte le verdict | Core (affichage) |
| ne remplace pas la tactique | calcul exact (légalité, combat, séquençage) = moteur de règles ; la couche stratégique ne le double pas | architecture |
| meilleur usage = revue | analyse détaillée sur snapshot, verdict conditionnel + condition de renversement | Core (coach) |

- **Nature :** interprétation (limites de lecture). **Moment :** revue de snapshot surtout.
- **Échelle :** ordinale.

## 4. Décision et pourquoi

**Décision proposée :** adopter ces limites comme **engagements du coach**, à reprendre dans la guideline : (a) pas de probabilité affichée ; (b) verdict **conditionnel** avec condition de renversement ; (c) contrefactuel toujours accompagné de son modèle adverse supposé ; (d) connaissance versionnée avec règles et pool de cartes ; (e) calcul tactique laissé au moteur de règles.

**Pourquoi :**
- Elles recoupent des décisions déjà prises (3.4 : analyse sur snapshot avec le même code ; 3.5 : verdict sans jugement au résultat) : la fiche les confirme par la source et les complète.
- Le point « hindsight » est celui qui concerne le plus directement notre niveau 3 (état complet) : sans garde-fou, le coach jugerait le joueur avec une information qu'il n'avait pas.
- La versionnage de la connaissance est cohérent avec ce que le dépôt fait déjà pour le règlement (révision datée dans chaque fichier).

**Alternatives considérées :**
- *Afficher un score synthétique unique pour simplifier le coach* : **refusée**, le livre déconseille explicitement l'agrégat ; c'est aussi un danger pour un débutant.

**Ce qui ferait changer la décision :**
- (a) : une calibration prouvée par auto-jeu pourrait autoriser des probabilités, avec leur marge d'erreur ;
- (b)/(c) : si les tests montrent que les contrefactuels du coach sont systématiquement jugés irréalistes, renforcer la vérification plutôt que l'abandonner.

## 5. Ce que ça change au modèle

- **Confirme :** 3.4, 3.5.
- **Contredit :** rien.
- **Tension à garder en vue (déjà Q13) :** le livre ne somme pas les composantes en revue, mais le moteur doit **choisir** un coup en partie. La question n'est donc pas « agréger ou non » dans l'affichage, mais **comment arbitrer** dans le calcul sans présenter la somme comme une preuve.
- **Questions ouvertes touchées :** Q4, Q8, Q13.

## 6. Suites

- Dictionnaire : « Verdict conditionnel » et « Condition de renversement » passent de provisoire à retenu **comme forme du verdict coach** (à confirmer au chapitre 9) ; ajouter « Contexte d'évaluation » (terme du projet).
- À tester sur : chapitre 9 (gabarit de revue), cas d'Utrecht (verdict conditionnel).
- Fiches liées : `02-9-valeur-comparative.md`, `02-9-notation-v-d.md`.
