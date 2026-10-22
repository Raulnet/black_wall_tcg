# Bilan du chapitre 6 (unité 08) — matchups

*Établi le 2026-10-22. Quatre fiches. Toutes les décisions sont **proposées, en attente de validation**.*

## Ce que le chapitre apporte

Un matchup n'est pas défini par les cartes mais par **l'interaction entre les problèmes que chaque deck cherche à résoudre**. Les **rôles sont des propriétés des positions** (pousser ou tenir), pas des decks. L'**inévitabilité** dit qui profite du temps qui passe. L'unité d'évaluation est la **séquence entière**, et une conquête se juge sur la **continuation qu'elle ouvre**. Le chapitre donne trois **familles de séquences récurrentes**, chacune avec une ligne normale et trois réponses (propre, gênée, punitive).

## Fiches

| Fiche | Décision proposée |
|---|---|
| `08-6-1-postures-et-inevitabilite` | « posture » (pousser / tenir) = résultat d'une évaluation d'état ; inévitabilité en classes, contrefactuel en revue ; tableau d'indices d'état dans le Playbook |
| `08-6-2-efficacite-de-sequence` | comparer des lignes par gain d'état et vecteur de coût, par dominance, sans somme normalisée |
| `08-6-3-moteurs-de-conquete-et-puissance-remplacable` | conquête jugée sur la continuation (une étape) ; puissance remplaçable et coût d'interaction dérivés des cartes (index général, graphe d'interactions) |
| `08-6-4-sequences-recurrentes-et-reponses` | les trois familles du livre = premières graines du catalogue de Plays ; triplet de scénarios scriptés par famille |

## Questions ouvertes touchées

- **Q6** (phase) : le livre dit de commencer par la fin de partie ; la phase par la position (distance à la victoire, règle du dernier point, horloge) devient plausible.
- **Q13** : les portes terminales et la posture se combinent dans la séquence d'arbitrage.
- **Q16 / Q22** : un Play a une ligne normale et un jeu de réponses classées.
- **Q18** : le frein s'applique aussi à la posture.
- **Q21** : le triplet propre / gênée / punitive est un format de scénario de référence.

## Nouvelles questions

- **Q32** — Vocabulaire : le « rôle » du livre (pousser / tenir) devient **posture** ; **rôle** reste le rôle d'un plan dans le portefeuille. À confirmer.
- **Q33** — Définition de l'**état calme** (où personne ne force d'échange majeur) pour le contrefactuel d'inévitabilité : les deux joueurs passent, ou se développent minimalement ?
- **Q34** — Si la comparaison par dominance laisse presque toujours « non comparable », quelle pondération (poids du deck, Playbook) pour ordonner des séquences ?

## Vérifications

**Au règlement :** rien de nouveau à vérifier pour ce chapitre.

**Dans le code et les données :** les effets « créer de la puissance à faible coût de façon répétable » (puissance remplaçable) et les déclencheurs de mort (*deathknell*) sont-ils exprimés dans l'AST de façon exploitable ? La table « effet → événement émis » existe-t-elle ?

## Suite

Chapitre 7 (unité 09, construire de meilleurs modèles : grammaire stratégique, modèle `M = (O, R, Γ)`, retard d'interprétation, règle d'arrêt par profondeur épistémique) ou chapitre 9 (profil de qualité, alignement, Utrecht).
