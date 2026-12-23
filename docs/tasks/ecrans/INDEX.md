# Index des tasks — ecrans

Généré par `tasks_index.py` (`make tasks-index`), jamais tenu à la main ; `make tasks-check` le vérifie dans `make docs-check`. L'index de tous les chantiers est [`docs/tasks/INDEX.md`](../INDEX.md).

## Bilan

| Étape | Livrées | En cours |
|---|---|---|
| Écrans — E1 : Les vues collection paginées | 1/1 | 0 |
| Écrans — E2 : Fiche de deck | 2/2 | 0 |
| Écrans — E3 : Chaînes de deck | 1/1 | 0 |
| **Total** | **4/4** | **0** |

## ecrans

| Étape | Objectif | Tasks | README |
|---|---|---|---|
| E1 | Toutes les vues collection du site (`/cards`, `/sessions`, `/decks`) sont paginées de la même façon : pagination classique, pas de défilement infini, `N–M sur T` toujours affiché, les critères rejoués d'une page à l'autre. | 1/1 | [README](E1-listes-paginees/README.md) |
| E2 | depuis la fiche d'un deck, quel que soit son jeu, on lit son analyse, on la rejoue et on ouvre son constructeur. | 2/2 | [README](E2-fiche-de-deck/README.md) |
| E3 | un deck de One Piece Card Game ou de Cyberpunk TCG montre, comme un deck de Riftbound, les cartes de sa liste qui s'enchaînent. | 1/1 | [README](E3-chaines-de-deck/README.md) |

### Écrans — E1 : Les vues collection paginées

- [x] [task-237](E1-listes-paginees/task-237-la-pagination-de-la-liste-des-decks.md) — La pagination de `/decks`, sur le modèle de `/cards` et de `/sessions` · V5

### Écrans — E2 : Fiche de deck

- [x] [0.1](E2-fiche-de-deck/0.1-ce-que-l-analyse-dans-la-vue-du-deck-demande.md) — Ce que l'analyse dans la vue du deck demande · V0
- [x] [5.1](E2-fiche-de-deck/5.1-le-bouton-edit-de-la-fiche-d-un-deck.md) — Le bouton « Edit » de la fiche d'un deck · V5

### Écrans — E3 : Chaînes de deck

- [x] [0.1](E3-chaines-de-deck/0.1-ce-que-les-chaines-de-one-piece-et-de-cyberpunk-demandent.md) — Ce que les chaînes de One Piece et de Cyberpunk demandent · V0
