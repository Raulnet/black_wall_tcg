# Base de données et entités Doctrine

## Stratégie d'héritage : Class Table Inheritance (CTI)

La table `cards` contient les champs communs.
Chaque plugin ajoute une table dédiée (`cards_magic`, `cards_riftbound`...).
Doctrine gère le JOIN automatiquement via le discriminateur `game_type`.

Champs communs dans `cards` :
- `id`, `card_set_id`, `game_id`, `name`, `type`, `image_url`, `text`, `game_type`

## Champs JSON

Les champs JSON sont utilisés uniquement quand le format est trop variable pour des colonnes fixes.
Dans les entités enfant, le coût est généralement en JSON car le format diffère par jeu.

Chaque entité enfant expose `getConvertedCost(): int` pour normaliser.

## Tables principales

| Table                  | Rattachée à     | Description                              |
|------------------------|-----------------|------------------------------------------|
| `games`                | —               | Jeux supportés                           |
| `card_sets`            | `game_id`       | Extensions/sets                          |
| `cards`                | `game_id`       | Table parente CTI                        |
| `cards_magic`          | `card.id`       | Attributs Magic                          |
| `cards_riftbound`      | `card.id`       | Attributs Riftbound                      |
| `card_effects`         | `card_id`       | Effets déclarés (complète les scripts Lua)|
| `card_combos`          | `game_id`       | Combos définies                          |
| `decks`                | `game_id`       | Decks joueurs et IA                      |
| `deck_cards`           | `deck_id`       | Composition d'un deck                   |
| `deck_profiles`        | `deck_id`       | Empreinte calculée par DeckAnalyzer      |
| `ai_profiles`          | `game_id`       | Personnalités IA (agressif, défensif...) |
| `heuristic_weights`    | `game_id`       | Poids par carte, phase, contexte         |
| `game_sessions`        | `game_id`       | Parties                                  |
| `game_snapshots`       | `session_id`    | État complet à chaque tour               |
| `ai_decision_logs`     | `snapshot_id`   | Log décisionnel de l'IA                  |
| `optimizer_runs`       | `game_id`       | Suivi des générations d'entraînement     |
| `heuristic_snapshots`  | `optimizer_run` | Archive des poids par génération         |

## Règle importante

Toute entité rattachée à un jeu porte un `game_id`.
Les requêtes cross-game sont interdites — toujours filtrer par `game_id` en premier.

Les entités et repositories respectent aussi les limites de `.agent/conventions.md`
(méthodes < 50 lignes, lignes < 120 caractères, < 10 méthodes par classe, ≤ 10
dépendances par constructeur). Un repository qui accumule trop de requêtes spécialisées
doit être scindé plutôt qu'étendu indéfiniment.

## Snapshots de partie

`game_snapshots.state` est un champ JSON qui contient l'état complet et sérialisable de la partie.
Il doit être suffisamment complet pour reconstituer une partie depuis ce point sans aucune autre donnée.

Format minimal du state :
```json
{
    "turn": 5, 
    "phase": "mid", 
    "player": { 
        "hp": 20, 
        "mana": 5, 
        "hand": [], 
        "board": [], 
        "graveyard": []
    }, 
    "ai": {
        "hp": 14, 
        "mana": 5, 
        "hand": [], 
        "board": [], 
        "graveyard": []
    }
}
```
Les champs additionnels sont définis par chaque plugin (pile Magic, chaîne F&B...).

