# Système de plugins par jeu

## Principe

Chaque jeu est un plugin autonome dans `src/Plugin/{GameName}/`.
Le moteur central n'importe jamais directement une classe de plugin — uniquement via les interfaces de `Core/Contract/`.

Chaque classe d'un plugin doit respecter les limites de taille et de complexité de
`.agent/conventions.md` (méthodes < 50 lignes, lignes < 120 caractères, < 10 méthodes par
classe, ≤ 10 dépendances par constructeur) — un plugin volumineux doit être découpé en
plusieurs services plutôt que de concentrer la logique dans une seule classe.

## Structure d'un plugin

```markdown
src/Plugin/GameName/ 
├── Entity/ 
│ └── CardGameName.php # extends Card (CTI Doctrine) 
├── Rules/ 
│ └── GameNameRules.php # implements GameRulesInterface 
├── AI/ 
│ ├── GameNameAiStrategy.php # implements AiStrategyInterface 
│ └── GameNameCardScorer.php # implements CardScorerInterface 
├── Analyzer/ 
│ └── GameNameDeckAnalyzer.php # implements DeckAnalyzerInterface 
└── GameNamePlugin.php 
```
# Point d'entrée, déclaré dans games.plugin_class
## Entité Card et CTI Doctrine

La table `cards` contient les champs communs à tous les jeux :
- `id`, `card_set_id`, `game_id`, `name`, `type`, `image_url`, `text`

Chaque plugin ajoute sa propre table (`cards_magic`, `cards_riftbound`...) via CTI Doctrine.

**Le coût d'une carte est défini dans l'entité enfant**, jamais dans `Card` parent,
car le format varie trop entre jeux (mana coloré, pitch, eddies...).

Chaque entité enfant doit exposer une méthode `getConvertedCost(): int`
pour que le `DeckAnalyzer` puisse tracer la courbe de mana sans connaître le format spécifique.

## Conventions par plugin

- Les règles spécifiques au jeu (pile Magic, chaîne F&B...) sont entièrement dans `Rules/`
- L'IA dédiée peut surcharger le comportement générique du `BehaviorTree`
- Le `DeckAnalyzer` du plugin connaît les archétypes propres au jeu

## Ajouter un nouveau jeu

1. Créer `src/Plugin/NewGame/` avec la structure ci-dessus
2. Créer l'entité `CardNewGame extends Card` avec les attributs spécifiques
3. Implémenter les 4 interfaces obligatoires
4. Insérer une ligne dans la table `games` avec le `plugin_class` FQCN
5. Créer les scripts Lua dans `resources/lua/cards/new_game/`
6. Créer les migrations Doctrine pour la nouvelle table de cartes

Ne pas modifier `Core/` pour ajouter un jeu — si une modification de `Core/` semble nécessaire,
discuter de l'évolution de l'interface plutôt que de contourner le système.

## Jeux supportés actuellement

| Slug             | Plugin class                              | Statut                |
|------------------|-------------------------------------------|-----------------------|
| riftbound        | Plugin\Riftbound\RiftboundPlugin          | En cours              |
| magic            | Plugin\Magic\MagicPlugin                  | Règlement seul        |
| cyberpunk_tcg    | Plugin\CyberpunkTCG\CyberpunkPlugin       | Règlement seul        |
| flesh_and_blood  | Plugin\FleshAndBlood\FaBPlugin            | Prévu                 |

**« Règlement seul » est un statut réel, pas une étape ratée.** Magic et Cyberpunk n'ont ni
entité carte, ni corpus, ni aucune des quatre interfaces — seulement un `document/` et une
commande `{jeu}:rules:import` de trente lignes. Cela suffit à leur donner une ligne dans
`game` et un règlement navigable, et c'est le premier morceau utile qu'un nouveau jeu peut
livrer : le reste du plugin se construit ensuite contre des règles qu'on peut enfin citer
par numéro. Leur `plugin_class` ci-dessus n'existe pas encore.
