# Décision travaillée et matchup travaillé — cas de démonstration — fiche d'étude

| | |
|---|---|
| **Concept** | « Le score évident » ; « même coup, sens différent » ; « la séquence qui compte » dans un matchup |
| **Source** | Unité `10`, §8.3-8.4 p. 80-82 — [`10-chapter-8-using-the-framework.md`](../../books/mathematics-of-winning-positions/document/sections/10-chapter-8-using-the-framework.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : les trois cas du livre deviennent des scénarios de test scriptés ; l'objet évalué est le futur créé, pas le point** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

**Décision travaillée.** On peut engager des unités sur un champ de bataille et marquer tout de suite. Avant le cadre, la question est « puis-je conquérir ? » ; si oui, beaucoup prennent le point. Après, la question est : *quel est mon prochain tour ?* Ai-je encore de l'interaction souple, assez de runes pour développer et répondre ? Ai-je forcé une réponse gênante ou donné une cible claire en rétrécissant ma ligne ? Prendre le point peut rester correct, mais l'objet évalué est **le futur créé par le point**. Le même engagement est juste si l'adversaire doit dépenser tout son tour à répondre alors que notre main et notre base gardent des suites souples ; il est faux si on ne fait que conquérir une petite occupation pendant que la vraie puissance adverse attend en base : l'action est identique, la signification de plateau non.

**Matchup travaillé.** Se préparer par listes de cartes est incomplet ; la bonne question est *quelle séquence décide le matchup*. Si notre deck est un peu plus lent mais convertit mieux, développer des deux côtés nous favorise ; le meilleur plan adverse est de nous forcer à de mauvaises décisions précoces avant que notre moteur de conversion tourne. Dans le cas inverse (son moteur est plus fort et chaque tour calme l'améliore plus que nous), une passe est une concession stratégique même si elle ne coûte rien tout de suite : on doit créer de la pression parce que le matchup rend l'attente pire, pas parce qu'on est agressif. Un matchup se décide par la séquence que les deux decks sont forcés de jouer ; on cherche à faire dépenser plus de ressources à l'adversaire pour un futur pire, en restant efficace.

## 2. La question qu'il pose pour le moteur

Ce sont des cas de démonstration : comment les transformer en tests de non-régression et en exemples de coach ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | position figée (état complet pour le test, public pour l'IA) |
| Portée | scénarios universels dans la forme ; cartes propres à Riftbound |
| Nature | test et pédagogie |
| Moment | test, coach |
| Échelle | verdict conditionnel |
| Coach | niveau 2 : « même coup, sens différent » |
| Dépendances | `10-8-1`, `10-8-2`, `08-6-1`, `08-6-4`, Q21 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Trois scénarios scriptés** (format du triplet propre / gênée / punitive, `08-6-4`) : (a) *score évident* : prendre le point ou non selon l'état du prochain tour ; (b) *même coup, deux positions* : verdict **opposé** sur la même action selon la puissance adverse en base et la souplesse de la main ; (c) *séquence qui décide* : deux miroirs (nous favorisés si on développe / lui favorisé), avec l'**objectif** attendu inversé (`08-6-1`).
2. **L'objet évalué est le futur créé** : le test vérifie que l'état d'arrivée (valeur, `Ω`, prochain tour) est ce qui sépare les verdicts, pas le point marqué. Un test réussit si le moteur sépare (b) en deux verdicts.
3. **Le matchup travaillé est un test d'inévitabilité** : même paire de decks, état calme, deux sens du temps selon qui a le moteur le plus fort. Il valide aussi que l'**objectif n'est pas lié à l'archétype** (`08-6-1`).
4. **Coût en ressources du matchup** : « faire dépenser plus de ressources à l'adversaire pour un futur pire » est la comparaison de vecteurs de coût de `08-6-2`, appliquée à deux lignes alternées (la nôtre, la sienne).
5. **Les cartes réelles sont à choisir au moment de l'écriture** (notre catalogue ; pas dans le livre) : cela demande un travail de Playbook (Q16), noté sans décision.

**Pourquoi :** le livre donne trois cas où la réponse simple est fausse ; ce sont exactement les cas que le moteur doit corriger.

**Alternatives considérées :** *aucun scénario avant le moteur* : refusé (ils définissent le comportement attendu avant le code) ; *cas tirés de parties réelles* : repoussé (dépend de la collecte).

**Ce qui ferait changer la décision :** si deux relecteurs jugent différemment le verdict attendu d'un scénario (le scénario est mal écrit).

## 5. Variables isolées

*Aucune nouvelle.* Les scénarios réutilisent des variables du catalogue.

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| scénario de référence (état, verdict, condition de renversement) | donnée de test | jeu de non-régression |

## 6. Ce que ça change au modèle

- **Confirme :** objectif lié à l'état ; scénarios scriptés ; verdicts conditionnels.
- **Questions ouvertes touchées :** Q16, Q21, Q22.

## 7. Suites

- Dictionnaire : pas de nouveau terme.
- À tester sur : les trois scénarios, une fois les cartes choisies.
