# Bilan du chapitre 6 (unité 08) — matchups

*Établi le 2026-10-22. Quatre fiches. Toutes les décisions sont **proposées, en attente de validation**.*

## Ce que le chapitre apporte

Un matchup n'est pas défini par les cartes mais par **l'interaction entre les problèmes que chaque deck cherche à résoudre**. Les **rôles sont des propriétés des positions** (pousser ou tenir), pas des decks. L'**inévitabilité** dit qui profite du temps qui passe. L'unité d'évaluation est la **séquence entière**, et une conquête se juge sur la **continuation qu'elle ouvre**. Le chapitre donne trois **familles de séquences récurrentes**, chacune avec une ligne normale et trois réponses (propre, gênée, punitive).

## Fiches

| Fiche | Décision proposée |
|---|---|
| `08-6-1-postures-et-inevitabilite` | « objectif » (pousser / tenir) = résultat d'une évaluation d'état ; inévitabilité en classes, contrefactuel en revue ; tableau d'indices d'état dans le Playbook |
| `08-6-2-efficacite-de-sequence` | comparer des lignes par gain d'état et vecteur de coût, par dominance, sans somme normalisée |
| `08-6-3-moteurs-de-conquete-et-puissance-remplacable` | conquête jugée sur la continuation (une étape) ; puissance remplaçable et coût d'interaction dérivés des cartes (index général, graphe d'interactions) |
| `08-6-4-sequences-recurrentes-et-reponses` | les trois familles du livre = premières graines du catalogue de Plays ; triplet de scénarios scriptés par famille |

## Questions ouvertes touchées

- **Q6** (phase) : le livre dit de commencer par la fin de partie ; la phase par la position (distance à la victoire, règle du dernier point, horloge) devient plausible.
- **Q13** : les portes terminales et l'objectif se combinent dans la séquence d'arbitrage.
- **Q16 / Q22** : un Play a une ligne normale et un jeu de réponses classées.
- **Q18** : le frein s'applique aussi à l'objectif.
- **Q21** : le triplet propre / gênée / punitive est un format de scénario de référence.

## Nouvelles questions

- **Q32 — tranchée (2026-10-23, Raulnet)** — Vocabulaire : le « rôle » du livre (pousser / tenir) devient **objectif** (de position) ; le deck garde **archétype** ; **fonction objectif** reste toujours écrite en entier ; **rôle** reste le rôle d'un plan dans le portefeuille. *Vocabulaire retenu par Raulnet (2026-10-23) :* archétype (deck), objectif (position), rôle (plan du portefeuille), profil (IA), fonction objectif (valeur du deck).
- **Q33 — tranchée (« neutre » le 2026-10-23, lecture confirmée le 2026-11-01, Raulnet)** : l'état calme est l'état neutre où **chacun continue sans forcer** (runes, pioche, poses en base, aucune pression ni échange) ; seule la différence de trajectoire fait le contrefactuel. Voir `08-6-1` §8.
  **Réponse de Raulnet (2026-10-23) : « neutre ».** L'état calme est l'état **neutre** : aucun des deux joueurs ne force d'échange majeur. *Lecture retenue, à confirmer :* chacun continue sans forcer (ressources et pioches qui continuent d'arriver, aucune action de pression), de sorte que seule la différence de trajectoire entre les deux decks fait le contrefactuel.
- **Q34 — tranchée (2026-11-01, Raulnet)** : cinq étages (dominance → alignement → priorité des dimensions de coût en filet → profil d'IA → mémoire du deck) puis **tirage à graine** depuis (graine de la partie, numéro de décision) ; les cinq cadrages de la mémoire du deck validés en bloc, v1 vide. Voir `08-6-2` §8. *Historique de la question et de sa construction (2026-10-23) :*
  **Réponse proposée (2026-10-23) : une priorité des dimensions de coût par deck (un rang, pas des poids).** Quand deux lignes ont des coûts qui se croisent (l'une coûte des cartes, l'autre un tour), la dominance ne tranche pas. Le Playbook du deck porte alors un **ordre de priorité des dimensions du vecteur de coût** (runes, cartes, tempo, flexibilité, engagement, développement perdu) ; une ligne qui épargne la dimension la plus précieuse du deck est préférée. Un archétype donne l'ordre par défaut (un deck agro protège son tempo, un deck de contrôle protège ses cartes). Si l'ordre ne départage pas (égalité de rang), la comparaison reste **non comparable** et le profil de l'IA départage. Les **poids numériques** ne viennent qu'en dernier recours, si les rangs ne suffisent pas dans les scénarios. *Exemple illustratif (non spécification) :* ligne 1 = 2 cartes, aucun tour ; ligne 2 = aucune carte, 1 tour ; un deck agro choisit la ligne 1, un deck de contrôle la ligne 2.
  **Précision de Raulnet (2026-10-23, 08:54) : des lignes peuvent être égales ; ce qui compte alors est laquelle sert le Play ou le plan de jeu.** C'est l'**alignement** (§3.8), déjà une composante séparée et l'étape 3 de la séquence d'arbitrage (Q13) : il passe **avant** le profil de l'IA. *Ordre de comparaison révisé :* (1) la dominance tranche si elle le peut ; (2) sinon, **la ligne qui sert le Play actif (étape suivante) ou le plan viable du portefeuille l'emporte** (une ligne qui sert aussi un second plan viable vaut davantage, composante *Flexibilité*) ; (3) si l'alignement ne départage pas, la **priorité des dimensions de coût du deck** (proposition ci-dessus, **à garder en filet** seulement si les scénarios montrent qu'elle est nécessaire) ; (4) enfin le profil de l'IA. La priorité des dimensions n'est donc plus le premier recours.

  **Égalité parfaite et mémoire du deck (Raulnet, 2026-10-23, 08:59).** Il reste possible, rare mais réel, que tout soit égal : dominance, alignement, priorité des dimensions, profil de l'IA. Proposition de Raulnet : donner au **deck une mémoire** issue de simulations (par ex. 10 000 parties simulées + *what-if*) : parmi les options à égalité, **choisir celle qui a le mieux marché** dans des situations semblables. *Ordre final :* (1) dominance ; (2) alignement Play / plan ; (3) priorité des dimensions de coût (filet) ; (4) profil de l'IA ; (5) **mémoire du deck**, dernier recours avant un choix stable et reproductible (ordre fixe ou graine du Snapshot), jamais un tirage libre. *Points à cadrer (propositions, non décidés) :* (a) la mémoire est une **donnée de l'index par deck** (Q31), produite hors partie par un simulateur, **figée et versionnée** avec la version du deck et celle de la classification des cartes (sinon une mémoire périmée décide avec de vieilles données) ; (b) elle est **indexée par une signature de situation** (objectif, étape du Play, famille d'option), pas par l'état complet, sinon aucun cas ne se répète ; (c) elle ne sert **que** de départage : une taille d'échantillon minimale est exigée, sinon elle reste muette ; (d) le coach doit dire que le choix vient de l'historique (« à égalité, ce deck a mieux réussi avec… »), pas d'un raisonnement ; (e) **v1 : mémoire vide**, la chaîne s'arrête au choix stable ; la mémoire demande un simulateur, donc elle vient après. **Dernier recours retenu par Raulnet (2026-10-23, 09:01) : si l'égalité persiste (mémoire vide, première partie), on prend la première option.** Condition : l'ordre des options doit être **déterministe et défini** (ordre d'énumération stable de A(S), indépendant de l'ordre en mémoire ou du hasard), pour que la même position redonne toujours le même choix et que la revue puisse le rejouer. Le coach signale « égalité parfaite, première option retenue ». **Variante de Raulnet (2026-10-23, 09:01) : un tirage au hasard est acceptable s'il utilise la graine (*seed*) de la partie, pour rester reproductible.** *Comparaison :* « première option » est simple mais biaise toujours vers l'option énumérée en premier (et fausserait une mémoire apprise par simulation : les 10 000 parties exploreraient toujours le même choix) ; le tirage à graine diversifie tout en restant rejouable. *Condition :* le tirage doit être calculé à partir de **(graine de la partie, numéro de décision / index du Snapshot)**, et non pris dans un flux aléatoire partagé, sinon un tirage consommé ailleurs décalerait tous les suivants et la revue ne retomberait plus sur le même choix. *Recommandation (à valider) :* dernier recours = tirage à graine ; « première option » seulement si aucune graine n'est disponible. La graine est enregistrée avec la partie et le Snapshot. *Risque noté :* si les adversaires simulés ne ressemblent pas aux vrais, la mémoire apprend un biais ; d'où l'étiquette du jeu d'adversaires utilisé pour la simulation.

## Vérifications

**Au règlement :** rien de nouveau à vérifier pour ce chapitre.

**Dans le code et les données :** les effets « créer de la puissance à faible coût de façon répétable » (puissance remplaçable) et les déclencheurs de mort (*deathknell*) sont-ils exprimés dans l'AST de façon exploitable ? La table « effet → événement émis » existe-t-elle ?

## Suite

Chapitre 7 (unité 09, construire de meilleurs modèles : grammaire stratégique, modèle `M = (O, R, Γ)`, retard d'interprétation, règle d'arrêt par profondeur épistémique) ou chapitre 9 (profil de qualité, alignement, Utrecht).
