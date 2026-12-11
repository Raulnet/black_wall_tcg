# Bibliographie IA & TCG — sources externes qui servent le moteur

*2026-12-11 — document de veille issue de la discussion Raulnet/Vibe. Chaque entrée dit **quel axe du plan elle sert** (références : `.agent/roadmap.md` Phase 3-5 et la roadmap IA du 2026-12-10) et **quelle question elle éclaire**. Aucune de ces sources ne tranche à notre place : elles donnent des recettes de mesure et des précédents, la mesure reste au dépôt. Les liens sont ceux du jour de rédaction ; une entrée morte se corrige à la relecture, pas en silence.*

## Règles de lecture

1. **Priorité par axe ouvert** : on ne lit une source que quand l'axe qu'elle sert s'ouvre. Une bibliographie lue d'avance est une opinion sans mesure.
2. **Une source se cite comme une règle** : ce qu'on en retient entre dans la task qui l'a consommée, avec sa référence — la même discipline que les citations du règlement (`docs/rules-citations.md`).
3. **Le livre de Ferreira reste la source primaire** pour le vocabulaire (dictionnaire de `docs/etude/`) ; les sources ci-dessous complètent, jamais ne remplacent.

---

## 1. La carte du problème

| Source | Axe servi | Question qu'elle éclaire |
|---|---|---|
| [Hoover, Togelius et al., *The Many AI Challenges of Hearthstone* (2019)](https://arxiv.org/pdf/1907.06562) | tous | Le panorama académique des défis IA propres aux TCG : information cachée, branching factor variable, stochasticité, séparation deckbuilding/jeu. À lire en premier ; confirme le découpage en axes et cite la littérature utile. |

## 2. Recherche de coup (Axe C)

| Source | Axe servi | Question qu'elle éclaire |
|---|---|---|
| Browne et al., *A Survey of Monte Carlo Tree Search* (IEEE TCIAIG, 2012) | C1, C2 | La référence unique sur MCTS, ses variantes (UCT) et ses pièges. À lire **avant** d'ouvrir C1 ; contient les recettes de budget et de backpropagation. |
| [Purkiss et al., *Symbolic Reasoning in Hearthstone* (Glasgow)](https://radar.gsa.ac.uk/5286/1/Symbolic%20Reasoning%20in%20Hearthstone-PrePrint.pdf) | C, doctrine | **Précédé qui va dans notre sens** : un système expert symbolique bat leur implémentation MCTS sur Hearthstone. Soutient l'approche « connaissance compilée d'abord, recherche ensuite » ; à citer quand la question « pourquoi pas du RL/MCTS pur ? » revient. |

## 3. Archétypes et matchups (Axes A2, G)

| Source | Axe servi | Question qu'elle éclaire |
|---|---|---|
| [García-Sánchez et al., *Data mining of deck archetypes in Hearthstone*](https://www.semanticscholar.org/paper/Data-mining-of-deck-archetypes-in-Hearthstone-Garc%C3%ADa-S%C3%A1nchez-Fern%C3%A1ndez-Ares/656a1a19efc2516ebfa84480891e48dedd2faf98) | G2 | Détection d'archétypes par clustering K-Means, clusters nommés par un expert après coup — littéralement la task G2, déjà exécutée ailleurs. Recettes : choix des features de deck, du K. |
| [García-Sánchez et al., *Looking for archetypes: applying game data mining to Hearthstone decks* (Entertainment Computing, 2022)](https://www.sciencedirect.com/science/article/abs/pii/S1875952122000222) | G2, F | 600 000 decks réels, clusters nommés par un joueur expert, **relations cachées entre cartes découvertes par co-occurrence** — les combos de l'axe F, avec leur protocole d'analyse experte. |
| [Świechowski et al., *Deck Archetype Prediction in Hearthstone* (FDG 2021)](https://dl.acm.org/doi/fullHtml/10.1145/3402942.3402959) | G4.3 | Prédire l'archétype adverse **pendant** la partie à partir d'observations minimales ; comparatif méthodes statistiques vs séquentielles (RNN) et leurs compromis. Exactement G4.3, avec les mesures d'entrée. |
| [Mueller et al., *Predicting Cards Using a Fuzzy Multiset Clustering of Decks*](https://www.tnt.uni-hannover.de/papers/data/1599/Predicting%20Cards%20Using%20a%20Fuzzy%20Multiset%20Clustering%20of%20Decks.pdf) | G1, G4.3 | Représentation multiset (fuzzy) d'un deck pour prédire les cartes adverses : le lien entre classification et croyance — utile pour le couplage `BeliefService` ↔ archétype. |
| Mike Flores, *Who's the Beatdown?* (StarCityGames, 1999) | A2.8, G4 | Le texte fondateur non académique de la théorie des matchups : **le rôle (aggro/contrôle) appartient au matchup, pas au deck** — la version verbale de l'inversion contextuelle, à citer dans la doctrine du coach. Chercher l'article sur starcitygames.com à la relecture. |

## 4. Croyances et information imparfaite (E5, Q12, bluff)

| Source | Axe servi | Question qu'elle éclaire |
|---|---|---|
| [Brown et al., *ReBeL* (NeurIPS 2020)](https://proceedings.neurips.cc/paper/2020/file/c61f571dbd2fb949d3fe5ae1608dd48b-Paper.pdf) | E5, C1 | Recherche + apprentissage sur des **croyances récursives** dans les jeux à information imparfaite : le formalisme derrière `BeliefService` et la « profondeur épistémique 2 » (nommée hors v1 par la roadmap ; cette source est ce qui la débloquera). |
| [Moravčík et al., *Student of Games* (Science Advances)](https://www.science.org/doi/10.1126/sciadv.adg3256) | doctrine multi-jeux | Un seul algorithme pour jeux à information parfaite et imparfaite — le précédent académique de l'ambition multi-jeux du dépôt. À citer pour situer l'outillage générique. |
| [Brown, thèse CMU (2020)](http://reports-archive.adm.cs.cmu.edu/anon/2020/CMU-CS-20-132.pdf) | E5 (bluff) | Libratus et Pluribus réunis : théorie de l'équilibre appliquée au poker. Le vocabulaire du bluff en deux formes et des strategies d'équilibre ; les maths sont lourdes, la lecture se fait par chapitres utiles. |
| Chen & Ankenman, *The Mathematics of Poker* (2006) | E1 (étage information) | Ranges, équité, croyances sur la main adverse : le vocabulaire des « cases d'information » vient de là. Livre à acheter ; complement du Ferreira côté poker. |

## 5. Explicabilité (Axe D, coach E5)

| Source | Axe servi | Question qu'elle éclaire |
|---|---|---|
| Miller, *Explanation in Artificial Intelligence: Insights from the Social Sciences* (Artificial Intelligence Journal, 2019) | D1-D3 | La synthèse de référence sur ce qui fait une **bonne explication** (contraste, sélection, transfert de responsabilité). À lire au moment du gabarit de sortie du coach : elle justifie le niveau contrefactuel « si tu avais joué X » par des résultats de sciences sociales. |

---

## Ce que la littérature ne couvre pas (et qui reste au dépôt)

Nommé pour ne pas le chercher ailleurs : le pipeline de compilation (règles/cartes → connaissance), la traçabilité règle ↔ test (Axe H), la provenance des poids (`design`/`measured`), le versionnage des plans par `rules_version`. Aucune source ci-dessus ne traite de ces sujets ; ils sont plus avancés ici que dans la littérature, et c'est une raison de les documenter, pas de les présumer.

## Journal de relecture

- *2026-12-11 — création (discussion Raulnet/Vibe). Aucune source lue en entier à cette date ; les priorités se prendront à l'ouverture de chaque axe.*
