# Analyse de deck One Piece Card Game

L'analyse mesure un deck par des probabilités hypergéométriques sur le seul `Hypergeometric` du Core : quatorze KPI
comptent ce que le règlement impose à toute partie, sans lire aucun texte d'effet, et dix lisent l'effet compilé —
l'index des effets, les artefacts `CardAst` et les registres suivis du compilateur et du moteur. Chaque KPI cite la règle qui le fonde, lue dans `../OnePiece_Regles_completes_fr_FR.md`. Le contrat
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
| [`kpi-effect.md`](kpi-effect.md) | ce que les KPI de l'effet compilé lisent, les trois groupes, et trois KPI : pioche et recherche, retrait, accélération en DON!! |
| [`kpi-leader-conditions.md`](kpi-leader-conditions.md) | les conditions de Leader : les sept formes lues, le verdict d'un site, la forme du payload |
| [`kpi-engine-coverage.md`](kpi-engine-coverage.md) | la couverture du deck par le moteur, lue dans son registre suivi |
| [`kpi-search.md`](kpi-search.md) | les cibles de recherche : ce qu'une recherche prend, une description et les cartes qui y répondent |
| [`kpi-defense-effect.md`](kpi-defense-effect.md) | la protection et la défense par effet : trois genres, le moment et la durée |
| [`kpi-triggers.md`](kpi-triggers.md) | les déclenchements utiles : le genre de chaque `[Déclenchement]` et son tirage dans la Vie |
| [`kpi-chains.md`](kpi-chains.md) | les enchaînements : les paires de cartes du deck dont l'une désigne l'autre |
| [`kpi-trash-life.md`](kpi-trash-life.md) | la dépendance à la Défausse et à la Vie : les seuils lus, ce qui les remplit et les vide |
| [`interactions.md`](interactions.md) | le vocabulaire fermé des clefs du graphe d'interaction : les familles, les côtés d'une demande, la composition d'une description, la règle qui fournit |
| [`interactions-counts.md`](interactions-counts.md) | les clefs d'interaction comptées sur le corpus et les listes, écrit par `onepiece:interactions:report` |
| [`corpus-baseline.md`](corpus-baseline.md) | la ligne de base de corpus : ce qu'elle distribue sur six decks, ce qu'un rang « sur 6 » permet de dire, et le bruit nommé |
| [`limits.md`](limits.md) | ce que l'analyse et le graphe d'interaction ne mesurent pas, chaque ligne avec ce qui la débloquerait |
| [`verification.md`](verification.md) | le test qui tient la valeur exacte de chaque KPI, sa formule, le garde de la ligne de base, et comment le graphe d'interaction se vérifie |

<a id="utilisation"></a>
## Utilisation

`OnePieceDeckAnalyse` (`Kpi/`) est l'analyseur du jeu `one_piece`, version d'algorithme `1.3`. La commande générique
l'appelle et écrit une version de `deck_analyse` par deck :

```bash
php bin/console app:deck:analyse --game=one_piece
php bin/console app:deck:analyse --deck="Démonstration — Portgas D. Ace, rouge" --on-the-draw
```

- les vingt-quatre KPI sont rangés dans la colonne `payloads` (ADR 0205), un identifiant par KPI, clefs triées ; les
  colonnes nommées de Riftbound restent à `[]` ;
- les dix KPI de l'effet compilé lisent les artefacts et l'index des effets, que `make db` génère avant l'analyse ;
  sans eux, neuf disent « non mesuré » (`status: not_measured`), jamais un zéro, et les quatorze autres sont calculés
  ([lecture](kpi-effect.md#lecture)) ;
- `cards` est la composition mesurée, `section → originId → copies`, impressions séparées ;
- `parameters` ne porte que `onThePlay` (défaut `true`, `--on-the-draw` le passe à `false`) : une hypothèse de
  lecture recopiée, qui ne retire aucun siège des payloads ; tout autre paramètre (`--turns`) fait refuser le deck ;
- `make db` rejoue l'analyse sur chaque deck qu'il importe ; la ligne de base de corpus (`make deck-baseline
  GAME=one_piece`) situe un deck parmi les autres ([`corpus-baseline.md`](corpus-baseline.md)) ;
- un deck que la population refuse (aucun Leader, plusieurs, un Leader sans Vie) est signalé par la commande et
  enjambé, les autres decks sont analysés et la commande sort en erreur.

<a id="parametres"></a>
## Paramètres

- `onThePlay` : premier ou second, premier par défaut — il fixe la pioche (6.3.1) et les DON!! (6.4.1) du premier tour ;
- la Vie se lit sur le Leader du deck (2.9.2, 5.2.1.7).

<a id="kpi"></a>
## Les vingt-quatre KPI, en quinze familles

| Famille | KPI | Règle | Modèle |
|---|---|---|---|
| Pioche | `opening_hand`, `mulligan_gain`, `seen_by_turn`, `redundancy`, `deck_exhaustion` | 5.2.1.6, 5.2.1.6.1, 6.3.1, 5.1.2.3, 1.2.1.1.2 | [pioche](game-model.md#pioche), [épuisement](game-model.md#epuisement), [famille](kpi-draw.md) |
| DON!! et coût | `don_by_turn`, `cost_curve`, `playability`, `dead_hand` | 6.4.1, 2.7 | [DON!!](game-model.md#don), [coût](game-model.md#cout), [famille](kpi-don.md) |
| Défense | `counter_density`, `blocker_density` | 2.10, 7.1.3.1, 10.2.4, 10.1.4 | [Contre](game-model.md#contre), [famille](kpi-defense.md) |
| Vie | `life_triggers` | 5.2.1.7, 7.1.4.1.1.2, 10.1.5 | [Vie](game-model.md#vie), [Déclenchement](game-model.md#declenchement), [famille](kpi-life.md) |
| Composition | `composition`, `legality` | 2.2 à 2.7, 2.9, 4.1.2, 5.1.2 | [deck](game-model.md#deck), [famille](kpi-composition.md) |
| Pioche et recherche par effet | `effect_draw_search` | 4.5.1, 11.3.1, 6.3.1 | [famille](kpi-effect.md#effect-draw-search) |
| Retrait par effet | `effect_removal` | 4.11, 4.4.1.2, 2.2.4 | [famille](kpi-effect.md#effect-removal) |
| Accélération en DON!! | `effect_don_acceleration` | 6.4.1 à 6.4.3, 3.9.3, 5.1.2 | [famille](kpi-effect.md#effect-don-acceleration) |
| Conditions de Leader | `leader_conditions` | 8.3.3, 2.1.2, 2.3.6, 2.4.3, 2.5.4 | [famille](kpi-leader-conditions.md) |
| Couverture par le moteur | `engine_coverage` | — | [famille](kpi-engine-coverage.md) |
| Cibles de recherche | `effect_search_targets` | 11.3.1, 3.2.2, 3.2.4, 4.7.1 | [famille](kpi-search.md#effect-search-targets) |
| Protection et défense par effet | `effect_defense` | 4.11, 8.1.3.4, 2.6.3, 10.1.4.1, 7.1.3.1, 8.3.2 | [famille](kpi-defense-effect.md#effect-defense) |
| Déclenchements utiles | `effect_triggers` | 10.1.5.1, 7.1.4.1.1.2, 5.2.1.7 | [famille](kpi-triggers.md#effect-triggers) |
| Enchaînements | `effect_chains` | 11.3.1, 4.7.1, 3.5, 8.3.3 | [famille](kpi-chains.md#effect-chains) |
| Défausse et Vie | `effect_trash_life` | 3.5, 3.10, 3.1.4, 8.3.3 | [famille](kpi-trash-life.md#effect-trash-life) |
