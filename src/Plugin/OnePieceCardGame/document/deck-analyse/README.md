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
| [`corpus-baseline.md`](corpus-baseline.md) | la ligne de base de corpus : ce qu'elle distribue sur six decks, ce qu'un rang « sur 6 » permet de dire, et le bruit nommé |
| [`limits.md`](limits.md) | ce que l'analyse ne mesure pas, chaque ligne avec ce qui la débloquerait |
| [`verification.md`](verification.md) | le test qui tient la valeur exacte de chaque KPI, sa formule, et le garde de la ligne de base |

<a id="utilisation"></a>
## Utilisation

`OnePieceDeckAnalyse` (`Kpi/`) est l'analyseur du jeu `one_piece`, version d'algorithme `1.0`. La commande générique
l'appelle et écrit une version de `deck_analyse` par deck :

```bash
php bin/console app:deck:analyse --game=one_piece
php bin/console app:deck:analyse --deck="Démonstration — Portgas D. Ace, rouge" --on-the-draw
```

- les quatorze KPI sont rangés dans la colonne `payloads` (ADR 0205), un identifiant par KPI, clefs triées ; les
  colonnes nommées de Riftbound restent à `[]` ;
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
## Les quatorze KPI, en cinq familles

| Famille | KPI | Règle | Modèle |
|---|---|---|---|
| Pioche | `opening_hand`, `mulligan_gain`, `seen_by_turn`, `redundancy`, `deck_exhaustion` | 5.2.1.6, 5.2.1.6.1, 6.3.1, 5.1.2.3, 1.2.1.1.2 | [pioche](game-model.md#pioche), [épuisement](game-model.md#epuisement), [famille](kpi-draw.md) |
| DON!! et coût | `don_by_turn`, `cost_curve`, `playability`, `dead_hand` | 6.4.1, 2.7 | [DON!!](game-model.md#don), [coût](game-model.md#cout), [famille](kpi-don.md) |
| Défense | `counter_density`, `blocker_density` | 2.10, 7.1.3.1, 10.2.4, 10.1.4 | [Contre](game-model.md#contre), [famille](kpi-defense.md) |
| Vie | `life_triggers` | 5.2.1.7, 7.1.4.1.1.2, 10.1.5 | [Vie](game-model.md#vie), [Déclenchement](game-model.md#declenchement), [famille](kpi-life.md) |
| Composition | `composition`, `legality` | 2.2 à 2.7, 2.9, 4.1.2, 5.1.2 | [deck](game-model.md#deck), [famille](kpi-composition.md) |
