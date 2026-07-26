# Conventions de code

## Nommage

- Classes : PascalCase — `CardMagic`, `MagicRules`, `AiEngine`
- Méthodes et propriétés : camelCase — `evaluateBoard()`, `$deckProfile`
- Tables SQL : snake_case pluriel — `game_sessions`, `heuristic_weights`
- Routes : kebab-case — `/api/session/{id}/decisions`
- Fichiers Lua : snake_case — `card_042.lua`, `storm_combo.lua`

## Services vs Entités

- Les entités Doctrine ne contiennent **aucune logique métier**, uniquement des getters/setters.
- La logique métier vit dans les services (`src/Core/*/Service/`).
- Les repositories ne contiennent que des requêtes DQL/SQL, pas de logique métier.

## Interfaces obligatoires

Tout plugin doit implémenter :
- `GameRulesInterface` — résolution des effets, actions valides, fin de partie
- `DeckAnalyzerInterface` — analyse de deck et production d'un `DeckProfile`
- `AiStrategyInterface` — stratégie IA spécifique au jeu
- `CardScorerInterface` — calcul du score d'une carte en contexte

## Injection de dépendances

Toujours utiliser l'injection par constructeur. Pas de service locator, pas de `$container->get()`.

## Limites de taille et de complexité

Ces limites s'appliquent à tout le code PHP du projet (`Core/` comme `Plugin/`) :

- **Méthodes** : moins de 50 lignes. Une méthode qui dépasse doit être décomposée en
  méthodes privées plus petites plutôt que laissée telle quelle.
- **Lignes** : moins de 120 caractères.
- **Classes** : moins de 10 méthodes publiques/protégées. Une classe qui en accumule
  plus doit être scindée (ex. extraire un service dédié plutôt que tout centraliser).
- **Dépendances** : maximum 10 dépendances injectées au constructeur. Au-delà, c'est un
  signal que la classe a trop de responsabilités — envisager de la découper.

Ces seuils sont des garde-fous de lisibilité, pas des règles absolues : en cas de
dépassement ponctuel justifié, préférer un commentaire expliquant pourquoi plutôt qu'un
découpage artificiel qui nuirait à la clarté.

## Gestion des erreurs

- Les services lancent des exceptions métier (`InvalidDeckException`, `GameRuleViolationException`...)
- Les controllers API les capturent et retournent des réponses JSON structurées avec le bon code HTTP
- Ne jamais laisser une exception remonter au client sans être traitée

## Format des réponses API

```json
{ "success": true, "data": { ... }, "meta": { "turn": 5, "phase": "mid" } }
```
En cas d'erreur :
```json
{ "success": false, "error": { "code": "INVALID_ACTION", "message": "..." } }
```
## Tests

- Tests unitaires pour tous les services `Core/`
- Tests fonctionnels pour les endpoints API critiques (action de jeu, replay)
- Les plugins ont leurs propres tests dans `tests/Plugin/{GameName}/`
- Le simulateur a un mode dry-run pour les tests sans écriture en base

