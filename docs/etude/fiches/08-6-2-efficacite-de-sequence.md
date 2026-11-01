# Efficacité d'une séquence et matchup comme systèmes — fiche d'étude

| | |
|---|---|
| **Concept** | Efficacité d'une ligne `η_D(L)` ; le matchup comme systèmes concurrents ; historique de jeu en forme extensive |
| **Source** | Unité `08`, §6.2 p. 61-62 et perspective mathématique p. 64 — [`08-chapter-6-matchups.md`](../../books/mathematics-of-winning-positions/document/sections/08-chapter-6-matchups.md) |
| **Date / auteur** | 2026-10-22 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : comparer des séquences par gain d'état et vecteur de coût, sans normalisation en un seul nombre** — questions ouvertes tranchées en §8 |

## 1. L'idée

Un matchup n'est pas défini par les cartes de chaque deck mais par **l'interaction entre les problèmes que chaque deck cherche à résoudre**. Deux decks de contrôle avec peu de cartes en commun peuvent jouer de façon très proche. Le résultat dépend de **quel système d'optimisation fonctionne plus efficacement**. L'unité d'évaluation est la **ligne entière** (une séquence d'actions), pas le coup isolé : l'efficacité de la ligne est le gain de valeur d'état de la ligne divisé par le coût total normalisé de ses actions, mesuré sur la même échelle de valeur. Une séquence moins chère que celle de l'adversaire fait gagner le matchup. Le livre ajoute que **le matchup n'est pas un pourcentage statique mais une suite** : chaque action change le problème de l'adversaire, et sa réponse change le nôtre (diagramme : `S_départ → notre action → S → réponse adverse → S → notre action suivante`). Les cartes de sideboard ne valent pas seulement par ce qu'elles répondent mais par la **suite d'états qu'elles font traverser** aux deux joueurs ; un coup juste en isolation peut être faux si la réponse adverse crée une position que notre deck gère mal.

## 2. La question qu'il pose pour le moteur

La formule divise un gain par un **coût total normalisé** (somme de runes, cartes, tempo ramenés à la même échelle). Nous avons décidé en `06-4-7` que le coût est un **vecteur par dimension, jamais une somme**. Comment comparer deux séquences sans le contredire ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | non : dérivée |
| Portée | plugin (coûts, états) ; idée générique |
| Nature | décision (comparer des lignes) et interprétation (revue) |
| Moment | partie (comparaison qualitative) et revue (contrefactuel) |
| Échelle | gain d'état en bande de pertinence ; coût en vecteur ; comparaison par dominance |
| Coach | niveau 2 : « ta séquence coûtait moins que la sienne pour un gain voisin » ; niveau 3 : la comparaison par dimension |
| Dépendances | `06-4-7` (coût en vecteur), `07-5-3` (tempo en tours), `06-4-4` (réponses clean / awkward / punish), Q26 (options), Q30 (composition) |

## 4. Décision et pourquoi

**Décision proposée :**
1. **L'unité de comparaison est la ligne** (suite d'étapes d'un ou plusieurs Plays, Q30), pas l'action seule : cela rejoint l'option de Q26.
2. **Le gain** d'une ligne est la variation de valeur d'état sur l'échelle de pertinence ancrée (`V(S_fin) − V(S_début)` en bandes), jamais un pourcentage.
3. **Le coût reste un vecteur** (`06-4-7`) : on **ne divise pas** par une somme. On compare deux lignes **dimension par dimension** : la ligne L1 **domine** L2 si son gain est au moins égal et son coût n'est supérieur sur aucune dimension. Sinon elles sont **non comparables** et le coach le dit au lieu de forcer un classement. Efficacité : *plus efficace / comparable / moins efficace / non comparable*.
4. **Le matchup est une suite de lignes alternées**, pas une valeur : l'historique de jeu en forme extensive est déjà porté par le Snapshot de l'IA (un état par événement) et par la plage de lignes adverses (`06-4-3`). Aucune structure nouvelle.
5. **Une carte de sideboard ou de deck se juge par la suite qu'elle change** : l'index par deck liste les **usages** d'une carte (Charm), et un usage se juge par la ligne qu'il ouvre. En Bo1 (Q10), cela vaut pour l'analyse de deck avant la partie.
6. **Pas de double comptage des points.** Le livre le précise : les points comptent **par la valeur d'état**, pas en plus. Le gain d'une ligne n'ajoute pas les points marqués à la valeur de l'état d'arrivée.

**Pourquoi :** la dominance respecte la décision du vecteur et reste lisible pour un débutant (« moins cher et au moins aussi bon ») ; elle évite une fausse précision qu'aucune calibration ne soutient. Elle dit aussi honnêtement quand deux séquences ne se comparent pas.

**Alternatives considérées :** *ratio gain / coût normalisé* (formule du livre) : refusé tant que les dimensions ne sont pas ramenées à une échelle mesurée ; *coût en tours seulement* : repoussé (le tour est une dimension parmi d'autres).

**Ce qui ferait changer la décision :** si la dominance laisse presque toujours « non comparable » dans les scénarios ; il faudra alors une règle de pondération par deck (poids du Playbook).

## 5. Variables isolées

| Variable | Notes |
|---|---|
| ligne (séquence d'étapes) | unité de comparaison |
| gain d'une ligne | variation d'état en bandes ; dérivée |
| vecteur de coût d'une ligne | somme **par dimension** des coûts des étapes |
| relation d'efficacité entre deux lignes | plus / comparable / moins / non comparable |

## 6. Ce que ça change au modèle

- **Confirme :** vecteur de coût (`06-4-7`), pas de somme (`02-9`), Snapshot de l'IA.
- **Précise :** comparaison par dominance ; règle des points non comptés deux fois.
- **Touche :** Q26, Q30. **Nouvelle :** Q34 (pondération si la dominance ne suffit pas).

## 7. Suites

- Dictionnaire : « Sequence efficiency » (colonne moteur ; nouveau terme si absent).
- À tester sur : deux séquences à gain voisin et coûts croisés (cartes contre tempo) → « non comparable ».

## 8. Réponse à Q34 (2026-11-01, Raulnet) — quand la dominance ne tranche pas

**Tranché : cinq étages, puis un tirage à graine.** Chaque étage ne parle que si le précédent est muet :

| Étage | Qui tranche | Ce qu'il compare |
|---|---|---|
| 1 | **dominance** (point 3) | gain au moins égal, coût supérieur sur aucune dimension |
| 2 | **alignement** (§3.8, étape 3 de Q13) | la ligne qui sert l'étape suivante du Play actif ou un plan viable du portefeuille ; une ligne qui sert aussi un second plan viable vaut davantage (*Flexibilité*) |
| 3 | **priorité des dimensions de coût du deck**, en **filet** | un rang des dimensions du vecteur (runes, cartes, tempo, flexibilité, engagement, développement perdu), donné par l'archétype (agro protège son tempo, contrôle protège ses cartes) ; jamais des poids ; ne s'active que si les scénarios montrent qu'il est nécessaire |
| 4 | **profil de l'IA** | départage entre options que le deck juge équivalentes (Q41, Q28) |
| 5 | **mémoire du deck** | parmi des options à égalité, celle qui a le mieux marché dans des situations semblables |
| recours | **tirage à graine** | calculé depuis (graine de la partie, numéro de décision / index du Snapshot), jamais pris dans un flux aléatoire partagé ; « première option » d'un ordre d'énumération stable **seulement** si aucune graine n'est disponible |

**Pourquoi cet ordre :** les étages 1 à 3 sont le **deck** (sa règle de valeur), le 4 le **profil**, c'est la composition tranchée en Q41 ; l'alignement passe avant toute opinion de coût parce que deux lignes égales se départagent d'abord par ce qu'elles servent (Raulnet, 2026-10-23). Le tirage à graine est préféré à la première option parce qu'il **diversifie** ce qu'une mémoire apprise par simulation explorerait (la première option ferait explorer toujours le même choix à 10 000 parties) tout en restant **rejouable** ; la graine est enregistrée avec la partie et le Snapshot.

**La mémoire du deck, cadrée en bloc :**
- (a) une **donnée de l'index par deck** (Q31), produite hors partie par un simulateur, **figée et versionnée** avec la version du deck et celle de la classification des cartes ;
- (b) indexée par une **signature de situation** (objectif de position, étape du Play, famille d'option), jamais par l'état complet, sinon aucun cas ne se répète ;
- (c) **départage seul** : une taille d'échantillon minimale est exigée, sous laquelle elle reste muette ; elle n'entre jamais dans une évaluation ;
- (d) le **coach le dit** : « à égalité, ce deck a mieux réussi avec… », un historique et non un raisonnement ;
- (e) **v1 : mémoire vide**, la chaîne s'arrête au tirage à graine ; la mémoire demande un simulateur et l'index par deck, elle vient après ;
- l'**étiquette du jeu d'adversaires** utilisé pour la simulation est enregistrée avec la mémoire, parce qu'une mémoire apprise contre des adversaires qui ne ressemblent pas aux vrais apprend un biais.

**Alternatives écartées :** *retirer l'étage 3* (gardé en filet précisément parce qu'il est une opinion : il ne s'active que si mesuré nécessaire) ; *profil avant alignement* (contredit Q41) ; *première option en dernier recours* (biais d'énumération) ; *mémoire par état complet haché* (muette) ; *pas de mémoire du tout* (c'est un départage et non un seuil : elle ne change aucune évaluation, seulement le choix entre égaux).

**Ce qui la renverserait :** si l'étage 3 s'active souvent dans les scénarios, c'est que l'alignement ne départage pas assez, et la définition d'un plan viable est à revoir avant d'ajouter des rangs.
