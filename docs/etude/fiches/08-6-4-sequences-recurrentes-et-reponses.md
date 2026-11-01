# Familles de séquences récurrentes et types de réponse — fiche d'étude

| | |
|---|---|
| **Concept** | Familles de séquences récurrentes ; ligne normale avec trois réponses (propre, gênée, punitive) ; progression d'apprentissage |
| **Source** | Unité `08`, §6.4 p. 65 — [`08-chapter-6-matchups.md`](../../books/mathematics-of-winning-positions/document/sections/08-chapter-6-matchups.md) ; types de réponse déjà vus en `06` §4.4 et §4.7 |
| **Date / auteur** | 2026-10-22 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : les trois familles du livre sont les premières graines du catalogue de Plays ; chaque famille se teste par un triplet de scénarios** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

Le cadre peut s'appliquer à n'importe quelle position, mais on l'apprend plus vite sur des situations qui **reviennent**. Le livre propose, pour un matchup important, de cartographier **trois familles de séquences** à haute fréquence :
1. **pression précoce sur un champ de bataille contre développement propre** : que se passe-t-il si je conteste maintenant, si je laisse le point, ou si je force l'adversaire à remplacer son développement naturel ;
2. **engagement en premier contre branche punitive** : qui gagne à entrer le premier, et qui obtient la réponse la plus propre ;
3. **avance au score, maintien forcé et reprise** : quand l'horloge de score rend le maintien obligatoire, et dont le moteur convertit ce maintien forcé en meilleur combat suivant.

Méthode d'entraînement : pour chaque famille, noter la **ligne normale** et **trois continuations adverses** (la réponse **propre**, la **gênée**, la **punitive**), puis comparer les **états obtenus** plutôt que mémoriser une réponse. Le but n'est pas de scripter le jeu mais de **réduire la charge cognitive** : une fois les structures reconnues vite, le même raisonnement se transfère aux positions nouvelles. Progression en quatre étapes : (1) résoudre un spot avec information complète ; (2) ajouter les plages cachées et les réponses alternatives ; (3) reconnaître la même structure dans un second matchup ; (4) l'appliquer en temps réel sans nommer chaque composante.

## 2. La question qu'il pose pour le moteur

Le livre décrit un **format** de catalogue (ligne normale + trois réponses) et un **chemin d'apprentissage**. Comment les retrouver dans le Playbook, les scénarios scriptés et le coach ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | non : structure de connaissance |
| Portée | plugin (les familles sont celles de Riftbound) ; format générique |
| Nature | décision (catalogue) et interprétation (apprentissage) |
| Moment | avant la partie (catalogue), revue (apprentissage) |
| Échelle | trois classes de réponse (propre, gênée, punitive) |
| Coach | niveau 2-3 : « voici la famille de ce spot et la réponse que tu as obtenue » |
| Dépendances | `06-4-4` (types de réponse), `06-4-3` (plage), `07-5-4` (premier entrant), `07-5-2` (maintien forcé), §3.10 (magasin des Plays), Q11 (modèle d'apprenant) |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Un Play (et un Play adverse) a la forme du livre** : une **ligne normale** (avec ses tours clés, `06-4-4`) et un **jeu de réponses classées** *propre / gênée / punitive*. Cette forme est ajoutée à la liste de Q16.
2. **Les trois familles sont les premières graines du catalogue** de Plays de Riftbound (communs, §3.10) : pression précoce contre développement, premier entrant contre branche punitive, avance au score avec maintien forcé et reprise. Elles ouvrent le travail manuel de la première version.
3. **Chaque famille se teste par un triplet de scénarios scriptés** (§3.9) : la même position avec la réponse propre, la gênée, la punitive, et un verdict attendu sur l'état obtenu. C'est le bon format de **scénario de référence** (Q21).
4. **La progression du livre en quatre étapes correspond aux niveaux d'information** : étape 1 = niveau 3 (état complet, analyse) ; étape 2 = niveau 2 (plages cachées) ; étapes 3-4 = transfert entre matchups et usage en temps réel. Le coach peut présenter les familles dans cet ordre (lien avec Q11, « termes déjà vus »).
5. **Le Playbook ne scripte pas le jeu.** Les familles servent à reconnaître vite une structure et à comparer des états, pas à imposer une suite de coups (cohérent avec « un plan est une intention à branches conditionnelles », §3.1).
6. **Les trois classes de réponse** sont la même échelle qu'à la 4.4 : une réponse propre ne nous coûte rien de plus, une réponse gênée règle le problème en déformant son plan, une réponse punitive exploite au mieux notre ligne.

**Pourquoi :** le livre donne un point de départ concret pour le catalogue, alors que les autres chapitres restent abstraits ; le triplet de scénarios est directement scriptable et vérifiable.

**Alternatives considérées :** *attendre la découverte automatique* : repoussée, les premières lignes viennent du travail manuel (§3.10) ; *plus de trois classes de réponse* : refusée, le livre n'en utilise pas.

**Ce qui ferait changer la décision :** une famille où la distinction propre / gênée / punitive ne sépare pas des états que deux relecteurs jugent différents.

## 5. Variables isolées

| Variable | Notes |
|---|---|
| famille de séquence | catégorie d'un Play (pression précoce, premier entrant, avance et reprise…) |
| classe de réponse | propre / gênée / punitive ; dérivée de l'état obtenu |
| triplet de scénarios | donnée de test, une par famille |

## 6. Ce que ça change au modèle

- **Confirme :** magasin des Plays, scénarios scriptés, modèle d'apprenant minimal.
- **Précise :** forme d'un Play (ligne normale + trois réponses) ; premières familles du catalogue.
- **Touche :** Q16, Q21, Q22, Q11.

## 7. Suites

- Dictionnaire : « Response types » (colonne moteur).
- À tester sur : le triplet de scénarios de la famille « premier entrant contre punition » (fiche `07-5-4`).
