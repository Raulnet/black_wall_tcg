# Architecture générale

## Principe fondamental

Le projet est séparé en deux couches :

- `src/Core/` — moteur générique indépendant de tout jeu
- `src/Plugin/{GameName}/` — implémentations spécifiques à chaque jeu

Le moteur central ne connaît jamais les classes concrètes des plugins.
Il ne communique avec eux qu'à travers les interfaces définies dans `src/Core/Contract/`.

Toute classe listée ci-dessous doit respecter les limites de taille et de complexité
décrites dans `.agent/conventions.md` (méthodes < 50 lignes, lignes < 120 caractères,
< 10 méthodes par classe, ≤ 10 dépendances par constructeur). Si une classe de ce schéma
dépasse ces seuils en pratique, la découper plutôt que l'étendre.

## Structure src/

# Architecture générale

## Principe fondamental

Le projet est séparé en deux couches :

- `src/Core/` — moteur générique indépendant de tout jeu
- `src/Plugin/{GameName}/` — implémentations spécifiques à chaque jeu

Le moteur central ne connaît jamais les classes concrètes des plugins.
Il ne communique avec eux qu'à travers les interfaces définies dans `src/Core/Contract/`.

## Structure project

```
tcg-engine/
├── CLAUDE.md
│
├── .agent/
│   ├── architecture.md
│   ├── conventions.md
│   ├── ai.md
│   ├── plugins.md
│   ├── lua.md
│   ├── database.md
│   ├── frontend.md
│   └── routing.md
│
├── src/
│   ├── Core/
│   │   ├── Card/
│   │   │   ├── Entity/
│   │   │   │   └── Card.php
│   │   │   └── Repository/
│   │   │       └── CardRepository.php
│   │   │
│   │   ├── CardEffect/
│   │   │   ├── Entity/
│   │   │   │   └── CardEffect.php
│   │   │   └── Repository/
│   │   │       └── CardEffectRepository.php
│   │   │
│   │   ├── CardCombo/
│   │   │   ├── Entity/
│   │   │   │   └── CardCombo.php
│   │   │   └── Repository/
│   │   │       └── CardComboRepository.php
│   │   │
│   │   ├── Game/
│   │   │   ├── Entity/
│   │   │   │   ├── Game.php
│   │   │   │   └── CardSet.php
│   │   │   └── Repository/
│   │   │       └── GameRepository.php
│   │   │
│   │   ├── Deck/
│   │   │   ├── Entity/
│   │   │   │   ├── Deck.php
│   │   │   │   ├── DeckCard.php
│   │   │   │   └── DeckProfile.php
│   │   │   ├── Repository/
│   │   │   │   └── DeckRepository.php
│   │   │   └── Service/
│   │   │       └── DeckAnalyzer.php
│   │   │
│   │   ├── Session/
│   │   │   ├── Entity/
│   │   │   │   ├── GameSession.php
│   │   │   │   ├── GameSnapshot.php
│   │   │   │   └── AiDecisionLog.php
│   │   │   ├── Repository/
│   │   │   │   ├── GameSessionRepository.php
│   │   │   │   └── GameSnapshotRepository.php
│   │   │   └── Service/
│   │   │       ├── StateSerializer.php
│   │   │       └── ReplayEngine.php
│   │   │
│   │   ├── AI/
│   │   │   ├── Entity/
│   │   │   │   ├── AiProfile.php
│   │   │   │   └── HeuristicWeight.php
│   │   │   ├── Repository/
│   │   │   │   └── HeuristicWeightRepository.php
│   │   │   ├── BehaviorTree/
│   │   │   │   ├── Node/
│   │   │   │   │   ├── NodeInterface.php
│   │   │   │   │   ├── SelectorNode.php
│   │   │   │   │   ├── SequenceNode.php
│   │   │   │   │   ├── ConditionNode.php
│   │   │   │   │   └── ActionNode.php
│   │   │   │   └── BehaviorTreeRunner.php
│   │   │   ├── Scoring/
│   │   │   │   ├── CardScorer.php
│   │   │   │   └── ActionEvaluator.php
│   │   │   ├── Decision/
│   │   │   │   └── DecisionLogger.php
│   │   │   └── Service/
│   │   │       └── AiEngine.php
│   │   │
│   │   ├── Optimizer/
│   │   │   ├── Entity/
│   │   │   │   ├── OptimizerRun.php
│   │   │   │   └── HeuristicSnapshot.php
│   │   │   ├── Service/
│   │   │   │   ├── GameSimulator.php
│   │   │   │   ├── GeneticOptimizer.php
│   │   │   │   └── WeightUpdater.php
│   │   │   └── Message/
│   │   │       └── RunOptimizerMessage.php
│   │   │
│   │   ├── Lua/
│   │   │   ├── LuaScriptLoader.php
│   │   │   ├── LuaSanitizer.php
│   │   │   └── GameContext.php
│   │   │
│   │   └── Contract/
│   │       ├── GameRulesInterface.php
│   │       ├── DeckAnalyzerInterface.php
│   │       ├── AiStrategyInterface.php
│   │       ├── CardScorerInterface.php
│   │       └── StateSerializerInterface.php
│   │
│   ├── Plugin/
│   │   ├── Magic/
│   │   │   ├── Entity/
│   │   │   │   └── CardMagic.php
│   │   │   ├── Rules/
│   │   │   │   └── MagicRules.php
│   │   │   ├── AI/
│   │   │   │   ├── MagicAiStrategy.php
│   │   │   │   └── MagicCardScorer.php
│   │   │   ├── Analyzer/
│   │   │   │   └── MagicDeckAnalyzer.php
│   │   │   └── MagicPlugin.php
│   │   │
│   │   ├── Riftbound/
│   │   │   ├── Entity/
│   │   │   │   └── CardRiftbound.php
│   │   │   ├── Rules/
│   │   │   │   └── RiftboundRules.php
│   │   │   ├── AI/
│   │   │   │   ├── RiftboundAiStrategy.php
│   │   │   │   └── RiftboundCardScorer.php
│   │   │   ├── Analyzer/
│   │   │   │   └── RiftboundDeckAnalyzer.php
│   │   │   └── RiftboundPlugin.php
│   │   │
│   │   └── FleshAndBlood/
│   │       ├── Entity/
│   │       │   └── CardFleshAndBlood.php
│   │       ├── Rules/
│   │       │   └── FaBRules.php
│   │       ├── AI/
│   │       │   ├── FaBAiStrategy.php
│   │       │   └── FaBCardScorer.php
│   │       ├── Analyzer/
│   │       │   └── FaBDeckAnalyzer.php
│   │       └── FaBPlugin.php
│   │
│   ├── User/
│   │   ├── Entity/
│   │   │   └── User.php
│   │   └── Repository/
│   │       └── UserRepository.php
│   │
│   ├── Controller/
│   │   ├── HomeController.php
│   │   ├── DeckController.php
│   │   ├── GameController.php
│   │   └── ReplayController.php
│   │
│   ├── Api/
│   │   ├── SessionController.php
│   │   ├── DeckController.php
│   │   ├── ReplayController.php
│   │   └── AiDecisionController.php
│   │
│   └── MessageHandler/
│       └── RunOptimizerHandler.php
│
├── resources/
│   └── lua/
│       ├── cards/
│       │   ├── magic/
│       │   ├── riftbound/
│       │   └── flesh_and_blood/
│       └── combos/
│           ├── magic/
│           └── riftbound/
│
├── templates/
│   ├── base.html.twig
│   ├── home/
│   ├── deck/
│   ├── game/
│   └── replay/
│
├── assets/
│   └── js/
│       ├── game.js
│       ├── deck-builder.js
│       └── replay.js
│
├── migrations/
├── config/
└── tests/
    ├── Core/
    ├── Plugin/
    │   ├── Magic/
    │   ├── Riftbound/
    │   └── FleshAndBlood/
    └── Api/
```

## Flux d'une partie

1. Le joueur crée ou modifie un deck → `DeckAnalyzer` calcule et persiste le `DeckProfile`
2. Le joueur sélectionne un deck pour jouer → le `DeckProfile` existant est simplement lu en base
3. `GameSession` est créée avec le profil IA sélectionné et le `DeckProfile` déjà calculé
4. À chaque tour, `StateSerializer` prend un `GameSnapshot`
5. `AiEngine` consulte le `BehaviorTree`, le `CardScorer` et le `DecisionLogger`
6. L'action choisie est résolue par `GameRulesInterface` (implémentée par le plugin)
7. Les effets de cartes sont exécutés via Lua ou PHP selon le cas

## Flux de l'optimiseur

1. Un `RunOptimizerMessage` est dispatché via Messenger
2. `RunOptimizerHandler` déclenche `GeneticOptimizer`
3. `GameSimulator` joue N parties entre deux instances d'IA
4. `WeightUpdater` applique les nouveaux `HeuristicWeight` en base
5. Chaque génération est archivée dans `HeuristicSnapshot`

## Ressources hors `src/`

Le dossier `resources/` porte ce qui n'est ni du code ni un fichier propre à un plugin. Un
fichier y est **toujours clefé par le slug du jeu**, jamais par un chemin qu'un plugin
connaîtrait : c'est ce qui permet au Core d'y écrire sans savoir qu'un plugin existe.

```
resources/
├── lua/cards/{game_slug}/{card_id}.lua
├── lua/combos/{game_slug}/{combo_name}.lua
└── deck-baseline/{game_slug}.json
```

## Les domaines du Core, et celui qui ne porte aucune entité

`src/Core/` est découpé par domaine (`Card/`, `Deck/`, `Game/`, `Session/`, `AI/`, `Optimizer/`,
`Rule/`, `Contract/`). **`Core/Mechanics/` est le premier à ne porter ni entité ni table** : il
n'y a qu'un service de résolution (`MechanicsBacklogService`), parce que ce qu'il transporte est
une **mesure** et non une donnée — un backlog se dérive du corpus d'un jeu à chaque passage, donc
il ne se stocke pas. C'est la stance de `DeckChainsService`, qui vit dans `Core/Deck/` parce que
ce domaine existait déjà ; « mécaniques » n'en avait aucun.

`deck-baseline/` porte la **ligne de base de corpus** de l'analyse de deck : la distribution de
chaque champ de KPI sur tout le corpus d'un jeu, produite par `app:deck:baseline`. Elle est
**suivie dans git** et non régénérée dans `var/`, délibérément — le seul garde contre un
changement de pipeline qui déplace une distribution en silence est que la régénération produise
un diff. Voir `docs/DECK_ANALYSE.md#ligne-de-base`.

