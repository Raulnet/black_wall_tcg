# Analyse de deck One Piece Card Game

L'analyse mesure un deck par des probabilités hypergéométriques sur le seul `Hypergeometric` du Core, sans lire aucun
texte d'effet. Chaque KPI cite la règle qui le fonde, lue dans `../OnePiece_Regles_completes_fr_FR.md`. Le contrat
générique est dans [`docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) ; ce dossier ne porte que ce qui est
propre à ce jeu.

<a id="documents"></a>
## Les documents

| Document | Ce qu'il porte |
|---|---|
| [`game-model.md`](game-model.md) | le modèle de jeu : deck, main de départ, repioche, Vie, pioche, DON!!, coût, Contre, Déclenchement, épuisement, et les deux tables déterministes |
| [`kpi-draw.md`](kpi-draw.md) | la famille Pioche : ses cinq KPI, leur formule, leur règle, la forme de leur payload, et les groupes d'une carte |
| [`kpi-don.md`](kpi-don.md) | la famille DON!! et coût : ses quatre KPI, leur formule, leur règle, la forme de leur payload |
| [`kpi-defense.md`](kpi-defense.md) | la famille Défense : ses deux KPI, leur formule, leur règle, la forme de leur payload |
| [`kpi-life.md`](kpi-life.md) | la famille Vie : son KPI, sa formule, ses règles, la forme de son payload |
| [`kpi-composition.md`](kpi-composition.md) | la famille Composition : ses deux KPI sans probabilité, leurs règles, la forme de leur payload |

Les documents des autres familles s'ajoutent avec leur service.

<a id="parametres"></a>
## Paramètres

- `onThePlay` : premier ou second, premier par défaut — il fixe la pioche (6.3.1) et les DON!! (6.4.1) du premier tour ;
- la Vie se lit sur le Leader du deck (2.9.2, 5.2.1.7).

<a id="kpi"></a>
## Les quatorze KPI, en cinq familles

| Famille | KPI | Règle | Modèle |
|---|---|---|---|
| Pioche | `opening_hand`, `mulligan_gain`, `seen_by_turn`, `redundancy`, `deck_exhaustion` | 5.2.1.6, 5.2.1.6.1, 6.3.1, 5.1.2.3, 1.2.1.1.2 | [pioche](game-model.md#pioche), [épuisement](game-model.md#epuisement), [famille](kpi-draw.md) |
| DON!! et coût | `don_by_turn`, `cost_curve`, `playability`, `dead_hand` | 6.4.1, 2.7 | [DON!!](game-model.md#don), [coût](game-model.md#cout), [famille](kpi-don.md) |
| Défense | `counter_density`, `blocker_density` | 2.10, 7.1.3.1, 10.2.4, 10.1.4 | [Contre](game-model.md#contre), [famille](kpi-defense.md) |
| Vie | `life_triggers` | 5.2.1.7, 7.1.4.1.1.2, 10.1.5 | [Vie](game-model.md#vie), [Déclenchement](game-model.md#declenchement), [famille](kpi-life.md) |
| Composition | `composition`, `legality` | 2.2 à 2.6, 5.1.2 | [deck](game-model.md#deck), [famille](kpi-composition.md) |
