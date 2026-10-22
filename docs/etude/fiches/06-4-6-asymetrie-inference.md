# Asymétrie de l'inférence — fiche d'étude

| | |
|---|---|
| **Concept** | Asymétrie de l'inférence ; rapport de vraisemblance ; réduction d'entropie ; transparence des archétypes |
| **Source** | Unité `06`, §4.6 p. 42-44 — [`06-chapter-4-information.md`](../../books/mathematics-of-winning-positions/document/sections/06-chapter-4-information.md) |
| **Date / auteur** | 2026-10-21 — brouillon Claude, à valider par Raulnet ; **validée le 2026-10-22** |
| **Décision** | **validée (2026-10-22) : règle de mise à jour par classes ; largeur de plage comme indicateur** |

## 1. L'idée

Ne pas utiliser une interaction pendant un tour de développement naturel est un **indice faible** : le joueur peut la tenir et préférer sa ligne normale. Utiliser une interaction **à la place** du développement est un **indice fort** : l'action doit être justifiée (pièce clé absente, main gênée, pression trop dangereuse, interaction exceptionnellement efficace). Le livre l'exprime par un rapport de vraisemblance (une action est informative si elle est beaucoup plus probable sous une explication que sous l'autre) et par une réduction d'entropie (l'action resserre la plage). La **transparence** dépend de l'archétype : un deck linéaire à paquet caché étroit se lit vite ; un deck dont la ligne normale couvre plusieurs catégories de cartes reste difficile à lire, et chaque observation vaut moins. Les formules sont dégradées à l'extraction ; le PDF fait foi.

## 2. La question qu'il pose pour le moteur

Quelle règle de mise à jour applique-t-on à une action et à une absence d'action ? Comment la teste-t-on ? Qu'est-ce qu'un bluff peut exploiter ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | l'événement : oui ; sa force d'évidence : dérivée |
| Portée | règle de mise à jour dans le plugin ; idée générique |
| Nature | décision (croyance) |
| Moment | partie (incrémental) et revue |
| Échelle | classes d'évidence : nulle / faible / forte, signées |
| Coach | niveau 2 : « il n'a rien montré en passant » / « en interagissant à la place de se développer, il a montré beaucoup » |
| Dépendances | 4.3, 4.5 ; non-événements ; bluff (Q20) |

## 4. Décision et pourquoi

**Décision validée (2026-10-22) :**
1. **Règle du service de croyance** : une action **conforme** à la ligne normale pèse très peu ; une action qui **remplace** la ligne, ou le **refus** d'une ligne profitable, pèse beaucoup. Une absence d'action pèse peu si l'action absente n'était pas la ligne normale du tour. Même règle pour les non-événements du snapshot de l'IA.
2. L'évidence est exprimée en **classes signées** (renforce / affaiblit, faible / forte), pas en logarithmes.
3. La **largeur de la plage** (analogue de l'entropie) est un **indicateur dérivé** (étroite / large). Elle modère le poids d'une observation unique et sert au coach (« ce deck est difficile à lire »).
4. La **transparence d'un archétype** est une propriété du **catalogue de lignes de la légende**, dérivée de la diversité de ses lignes, à confirmer.
5. **Pour le bluff** (hypothèse à travailler) : un bluff **par inaction** est bon marché mais convainc peu, un bluff **par déviation** coûte un développement mais convainc beaucoup. Notre propre jeu est lu par l'adversaire avec la même asymétrie.

**Pourquoi :**
- Directement testable : deux scénarios, même action sur un tour conforme puis sur un tour qui la remplace, avec une mise à jour faible puis forte.
- Évite les deux erreurs que le livre signale : sur-mettre-à-jour sur un choix étrange, ou rejeter l'information.

**Alternatives considérées :**
- *Logarithmes de vraisemblance calculés* : refusés tant qu'aucune estimation n'existe.
- *Traiter pareil action et inaction* : refusée, le livre montre qu'elles ne pèsent pas pareil.

**Ce qui ferait changer la décision :** des données de parties qui permettraient d'estimer les vraisemblances.

## 5. Variables isolées

| Variable | Notes |
|---|---|
| force d'évidence d'un événement | classe signée ; dérivée |
| largeur de la plage | étroite / large ; dérivée |
| transparence d'archétype | propriété d'un catalogue de légende ; dérivée à confirmer |

## 6. Ce que ça change au modèle

- **Confirme :** non-événements (§3.7).
- **Précise :** la règle de mise à jour d'un passage dépend de la ligne normale du tour.
- **Touche Q20 (bluff) :** coût et force d'un bluff par inaction ou par déviation.

## 7. Suites

- Dictionnaire : « Asymétrie de l'inférence », « Transparence d'archétype », « Largeur de plage ».
- À tester sur : paire de scénarios scriptés (conforme / remplace).
