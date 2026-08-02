# Base de données et entités Doctrine

## Stratégie d'héritage : Class Table Inheritance (CTI)

La table `cards` contient les champs communs.
Chaque plugin ajoute une table dédiée (`cards_magic`, `cards_riftbound`...).
Doctrine gère le JOIN automatiquement via le discriminateur `game_type`.

Champs communs dans `cards` :
- `id`, `card_set_id`, `game_id`, `name`, `type`, `image_url`, `text`, `game_type`
- `banned` (booléen, défaut `false`) — la carte est interdite en jeu sanctionné, jouable en
  privé. Sa place est ici parce que **tout TCG a une banlist**, pas parce qu'un jeu donné en
  a une.

**`banned` est le seul champ de `cards` qu'aucun importeur n'écrit.** Il est saisi à la
main — la donnée source des cartes ne porte aucune information de légalité — alors que les
imports sont idempotents et rejoués régulièrement. Un importeur qui se mettrait à écrire cette
colonne réinitialiserait silencieusement toutes les interdictions au prochain passage ; un
test le verrouille.

À savoir avant de s'en servir : la légalité est définie **par format** et non par carte. Un
booléen dit donc « interdite dans le format qui nous intéresse », rien de plus. Passer au
multi-format demanderait une table `card_legality` clefée par (carte, format).

## Le règlement : structure et traduction sont deux tables

Comme la banlist, **tout TCG a un règlement numéroté** — `game_rules` vit donc dans
`src/Core/Rule/`, et le parsing du document d'un jeu donné reste dans son plugin
(`Plugin/Riftbound/Service/RuleImport/`).

Deux tables et non une, parce que structure et traduction n'ont pas la même durée de vie :
le document français de Riftbound traduit une révision plus ancienne (2 045 lignes de règle
contre 2 332, 346 numéros qu'il est seul à porter). Une colonne `locale` sur une table
unique dupliquerait la hiérarchie par langue et laisserait les deux copies se contredire
sur la question qu'un numéro ne doit jamais rendre ambiguë : qui est le parent de qui.

- `game_rules` — le numéro, le type (partie / section / règle), la profondeur, le parent, la
  section, la partie, et les renvois résolus dans les deux sens. **`position` porte l'ordre,
  pas le numéro** : `103.2.b` se lit entre `103.2.a.3` et `103.2.b.1`, la numérotation mêle
  chiffres et lettres au même niveau et ne trie donc pas — l'ordre du document, si.
- `game_rule_texts` — un texte par langue, avec les marques markdown du document intactes.

Les deux sont **entièrement dérivées** : `riftbound:rules:import` les reconstruit depuis le
document, aucune donnée n'y est saisie à la main. C'est ce qui rend les rétroliens sûrs à
dénormaliser en JSON — rien d'autre que l'import ne les écrit.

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
| `game_rules`           | `game_id`       | Règlement : une ligne par numéro          |
| `game_rule_texts`      | `game_rules.id` | Le texte d'une règle dans une langue      |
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

