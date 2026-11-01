# Penser en états plutôt qu'en coups : l'unité évaluée et l'espérance sur les futurs — fiche d'étude

| | |
|---|---|
| **Concept** | Premier principe : un coup n'a pas de valeur hors de l'état qu'il crée ; espace d'états et transitions ; espérance sur les futurs (moyenne pondérée, pas meilleur futur) ; « quels problèmes chacun devra-t-il résoudre ? » ; cas « gagner le présent, perdre le futur » ; scénario Diana / Irelia |
| **Source** | Unité `03`, §1.3 p. 14-17 — [`03-chapter-1-strategic-states.md`](../../books/mathematics-of-winning-positions/document/sections/03-chapter-1-strategic-states.md). **Formules dégradées : le PDF fait foi.** |
| **Date / auteur** | 2026-10-31 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : l'unité évaluée est l'état d'arrivée, puis la distribution de ses futurs en classes ; le principe du chapitre est la cinquième porte de l'arbitrage, jamais une porte antérieure ; les « deux questions » deviennent une lecture double de `D(S)`** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

Le même coup peut être excellent dans un état et catastrophique dans un autre : « dois-je contester ce champ ? » ne se répond pas isolément. On cherche donc des **positions fortes**, pas des coups forts ; un tour sert à créer un état d'où les décisions suivantes deviennent plus faciles, plus fortes et plus souples, et le « coup brillant » est souvent le résultat de trois tours passés à le rendre inévitable. En langage d'espace d'états, un coup est une **transition** ; l'objet important est l'état créé. Sous incertitude, chaque action crée une **distribution** de futurs (selon la réponse adverse) et l'on compare ces distributions par leur valeur espérée, ajustée à l'objectif et au profil de risque du deck. Avertissement du livre : un coup ne se juge pas au meilleur futur qu'il permet mais à la **moyenne pondérée** des futurs qu'il rend probables. La question pratique : après ce coup, quels problèmes devrai-je résoudre, et lesquels mon adversaire devra-t-il résoudre ? Si mes décisions se resserrent et les siennes s'élargissent, le coup vaut moins qu'il n'y paraît. Le cas « une Might de plus pour conquérir en équipant et en recyclant » et le scénario Diana / Irelia montrent un score qui monte pendant que l'état décline : famille de la **mauvaise victoire**.

## 2. La question qu'il pose pour le moteur

L'unité évaluée est-elle le coup ou l'état d'arrivée ? Comment former une espérance sur les réponses adverses sans probabilités calibrées ? Où ce principe se place-t-il dans la chaîne d'arbitrage ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | l'état d'arrivée est **simulé** (copie de la partie) ; ses futurs viennent de la **plage** (inféré) |
| Portée | **Core** : le contrat évalue des états d'arrivée et des distributions ; **plugin** : la simulation et les lectures |
| Nature | calcul |
| Moment | partie (horizon court) et revue (horizon long, contrefactuels) |
| Échelle | bandes de pertinence pour la valeur ; classes de plausibilité pour les futurs |
| Coach | niveau 2 : « après ce coup, tu avais deux options qui comptaient, lui en avait cinq » ; niveau 3 : les futurs par classe |
| Dépendances | `03-1-2`, `06-4-3` (plage), `07-5-1` et `07-5-2` (`D(S)`, pression), `08-6-2` (lignes), `11-9-2` (distribution), `12-9-17` (portes), `10-8-2` (mauvaise victoire), Q16 (étapes) |

## 4. Décision et pourquoi

**Décision proposée :**
1. **L'unité évaluée est l'état d'arrivée ; le coup n'est que son étiquette.** C'est déjà ce que fait la politique `best_after` (un pas joué sur une copie, l'état lu) et ce que `08-6-2` étend à la ligne. On formalise : une option est notée par (gain immédiat `r`, état d'arrivée `S_a`), puis par la **distribution des futurs** après les réponses plausibles de l'adversaire, tirées de la plage (`06-4-3`) et résumées en classes (`11-9-2` : propre / gênée / punitive, espérance en classe et pire cas).
2. **L'espérance se fait en classes, jamais en probabilités.** La « moyenne pondérée des futurs » du livre devient : plausibilité relative de chaque ligne adverse × valeur de l'état qu'elle laisse, lue en bandes ; le pire cas alimente le test de la menace (`07-5-4`). L'« ajustement au profil de risque du deck » appartient à la **fonction objectif** du deck (`11-9-4`, chapitre 2) ; le profil de l'IA ne fait que départager (décision du 23:34). Q28 (prudent / optimiste) reste ouverte mais change de place : c'est une classe d'archétype avant d'être un réglage d'IA.
3. **Les « deux questions » deviennent une lecture double.** Après une option, on lit `|D(S')|` pour soi et pour l'adversaire (`07-5-1`, `07-5-2` : la pression est la réduction de son espace). Une option qui resserre le nôtre et élargit le sien est marquée « coûte plus qu'elle ne paraît ». La seule nouveauté est de lire **les deux côtés systématiquement**, pas seulement la pression exercée.
4. **Le principe du chapitre est la cinquième porte** de la séquence de `12-9-17` (comparaison de futurs). Il ne s'applique qu'après les portes terminales : une position qui contient déjà la victoire ne se compare pas sur ses futurs. Le livre dit lui-même en 9.17 que c'est le mode de défaillance de son cadre.
5. **« Construire la position sur trois tours » = les étapes d'un Play** (Q16). Une action dont la valeur tient à ce qu'elle **habilite** l'étape suivante a un gain immédiat faible et un alignement fort ; l'alignement reste une **composante séparée** (`02-9`), jamais un coefficient.
6. **Le cas « gagner le présent, perdre le futur » est couvert** par la mauvaise victoire (`10-8-2`) et le surengagement (`08-6-3`) ; la revue en deux colonnes (gain visible / coût futur) du scénario Diana / Irelia est celle de `09-7-2` et `10-8-4`. Rien à ajouter ; la fiche en note l'origine.

**Pourquoi :**
- Le dépôt évalue déjà l'état d'arrivée ; formaliser le principe coûte peu et dit ce que la continuation doit ajouter.
- Les classes gardent la décision de non-calibration (`02-9`) tout en respectant l'avertissement du livre : jamais le seul meilleur futur.
- Placer le principe en porte 5 évite de l'appliquer là où le livre lui-même dit qu'il échoue.

**Alternatives considérées :**
- *Noter le coup par ses propres lectures* (`ActionFeature`) : gardé comme **filtre et départage** pour les décisions bon marché (réactions, choix triviaux), refusé comme évaluateur stratégique : c'est le contraire du principe.
- *Expectimax probabiliste complet* : reporté (coût, aucune calibration).
- *Appliquer le principe à toute position* : refusé (porte 5 seulement).

**Ce qui ferait changer la décision :** des scénarios où les lectures de l'état d'arrivée à un pas ne séparent pas des options que des relecteurs séparent nettement ; il faudrait alors un horizon de deux pas en partie, et la mesure du coût.

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| état d'arrivée d'une option | dérivé (simulation sur copie) | — |
| `\|D\|` propre et adverse après l'option | dérivé (déjà catalogué, `07-5-1`) ; lecture **des deux côtés** | condition |
| distribution de futurs en classes | dérivé (déjà catalogué, `11-9-2`) | — |

## 6. Ce que ça change au modèle

- **Confirme :** `best_after` comme premier étage ; `08-6-2` (ligne) ; `11-9-2` ; `12-9-17` (portes) ; `10-8-2` ; alignement séparé.
- **Précise :** lecture double de `D(S)` ; le profil de risque appartient au deck avant l'IA (Q28 déplacée).
- **Contredit :** rien.
- **Questions ouvertes touchées :** Q13 (le chapitre 1 est la porte 5), Q15, Q16, Q28.

## 7. Suites

- Dictionnaire : pas de terme nouveau ; « Strategic State » complété par `03-1-2`.
- Variables : une ligne reportée (lecture double).
- À tester sur : le scénario Diana / Irelia reconstruit comme scénario scripté (Q21) : conquête du second champ avec base vide ; le verdict doit basculer quand la réponse adverse plausible entre dans la distribution.
- Fiches liées : `03-1-1`, `03-1-2`, `08-6-2`, `12-9-17-priorite-a-l-etat-terminal`.
