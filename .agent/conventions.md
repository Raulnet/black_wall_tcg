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

## Version d'une structure

Une structure versionnée (un format, un schéma, un contrat) **ajoute** dans une version mineure et reste compatible : ce qui
lisait l'ancienne trouve toujours ses clefs, au même sens. Retirer, renommer ou changer un sens est une version **majeure**.
« Identique à l'octet » est une autre garde, celle d'une chose qui ne doit pas bouger du tout
([ADR 0911](../docs/adr/0911-une-structure-versionnee-est-compatible-ou-change-de-version-majeure.md)).

## Où va l'historique — règle posée par la task-62 (2026-09-04)

Un fichier importé par `CLAUDE.md` (les `.agent/*.md`, `CLAUDE.md` lui-même) ne porte que la
**doctrine courante** — un contrat, un invariant, une règle citée avec ce qu'elle décide,
l'état COURANT d'une chose — et des **liens**. Trois destinations, jamais d'autre :

- une **DÉCISION** (un `⚖️` tranché, une « décision Raulnet », une doctrine adoptée à une
  date) s'écrit en **ADR** sous `docs/adr/NNNN-titre.md` — un fichier par décision, corps
  mot pour mot (`docs/adr/0000-format-des-adr.md`) ;
- une **LIVRAISON** (ce qui a bougé, mesuré) va dans le **dossier de la task** qui l'a
  livrée, `docs/tasks/task-NN-*.md` — mot pour mot, dans sa section « Livrée » ou une
  section « Mesures » / « Journal des .agent » ajoutée, jamais deux copies ;
- une **MESURE** (« Mesuré : … », un tableau de remesure, un compte avant/après) va dans le
  dossier de la task qui l'a **produite**, section `## Mesures` — ce n'est pas une décision,
  donc pas un ADR ; `.agent/mesures.md` est un **index généré** (`make measures-index`),
  jamais un contenu.

**Un fichier importé décrit l'INSTANT T, et rien d'autre** (second amendement de la
task-62). Quand une chose change, **on remplace, on ne superpose pas** : une doctrine
périmée (« ce paragraphe décrit un moteur qui n'existe plus », « a cessé d'être vrai le … »,
« barré plutôt que retiré ») n'a pas sa place dans un fichier importé — l'ancien état et la
raison du changement vont dans un ADR, et ce qui reste est réécrit au présent, en une ou
deux phrases, avec un lien. Un compteur ou un tableau daté ne reste que s'il est celui
d'**aujourd'hui** ; un chiffre qui a bougé est une mesure, pas une doctrine.
**`make docs-check` le tient au commit** : un répertoire de travail dont la chaîne de `CLAUDE.md`
et ses imports dépassent la limite de l'outil fait rougir `make rules-check`.

