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
- L'IA d'un plugin est entièrement la sienne : ses lectures, ses portes, ses plans et sa chaîne de décision, de la forme à quatre étages de l'[ADR 0163](../docs/adr/0163-la-decision-du-cpu-est-une-chaine-a-quatre-etages-pas-un-arbre.md) ; le Core n'en porte que les interfaces ([ADR 0890](../docs/adr/0890-la-chaine-de-decision-vit-dans-chaque-plugin-et-migre-en-rust-cyberpunk-d-abord.md))
- Le `DeckAnalyzer` du plugin connaît les archétypes propres au jeu

## Ajouter un nouveau jeu

1. Créer `src/Plugin/NewGame/` avec la structure ci-dessus
2. Créer l'entité `CardNewGame extends Card` avec les attributs spécifiques
3. Implémenter les 4 interfaces obligatoires
4. Insérer une ligne dans la table `games` avec le `plugin_class` FQCN
5. Créer les scripts Lua dans `resources/lua/cards/new_game/`
6. Créer les migrations Doctrine pour la nouvelle table de cartes

Le moteur d'un jeu se porte ensuite en Rust sous `native/`, dans l'ordre et avec les gardes de
[`native/MIGRATION.md`](../native/MIGRATION.md), à lire avant d'ouvrir son crate.

Ne pas modifier `Core/` pour ajouter un jeu — si une modification de `Core/` semble nécessaire,
discuter de l'évolution de l'interface plutôt que de contourner le système.

## Ce qu'un plugin PEUT implémenter — des contrats optionnels, taggés

À côté des quatre interfaces obligatoires vivent des contrats qu'un jeu implémente **s'il a de
quoi répondre**. Ils suivent tous la même forme, celle de `DeckChainsInterface` : un
`AutoconfigureTag` sur l'interface, un service Core qui résout le fournisseur par
`supports(Game)`, et **deux réponses distinctes** — « ce jeu ne sait pas répondre » n'est pas
« ce jeu répond rien ».

| Contrat | Ce qu'il rend | Résolu par |
|---|---|---|
| `DeckChainsInterface` | les chaînes d'un deck | `DeckChainsService` |
| `MechanicsBacklogInterface` | ce que le moteur d'un jeu ne sait pas encore faire, ordonné par ce que chaque chantier débloquerait | `MechanicsBacklogService` |
| `PlayGameInterface` | les termes qu'un siège peut évaluer de ce qu'il voit | `PlayGameService` |
| `AnalyseGameInterface` | les termes de l'état complet | `AnalyseGameService` |
| `CardCatalogInterface` | le filtre, la page de cartes et la barre de filtres d'un jeu dont le modèle commun ne suffit pas | `CardCatalogService` |
| `DeckLegalityInterface` | la checklist de construction d'un deck, chaque ligne avec sa règle ([ADR 0194](../docs/adr/0194-la-legalite-d-un-deck-est-un-contrat-optionnel-resolu-par-jeu.md)) | `DeckLegalityService` |
| `GameSessionConcedeInterface` | la concession d'une partie en cours par un siège, à tout moment ([ADR 0425](../docs/adr/0425-la-concession-passe-par-une-route-du-core-utilisable-a-tout-moment.md)) | `GameSessionConcedeService` |
| `GameSessionJournalInterface` | le journal d'une partie servi à un siège, masqué à la lecture ([ADR 0819](../docs/adr/0819-le-journal-d-une-partie-traverse-le-plugin-par-un-contrat-optionnel-du-core.md)) | `GameSessionJournalService` |
| `GameSessionScreenlessInterface` | qu'un jeu qui sait démarrer une partie n'a pas encore d'écran pour la montrer : « New game » masqué et `GET /games/{id}/sessions/new` en `404`, l'API et la commande restant ouvertes ; aucun jeu ne l'implémente aujourd'hui ([ADR 0703](../docs/adr/0703-new-game-est-rouvert-pour-cyberpunk-son-plateau-reste-ouvert.md)) | `GameSessionScreenService` |
| `DeckBuilderInterface` | le gabarit de l'écran de construction d'un deck et son contexte, Riftbound restant le chemin par défaut ([ADR 0197](../docs/adr/0197-le-constructeur-de-deck-d-un-jeu-est-un-contrat-optionnel.md)) | `DeckBuilderService` |
| `DeckSheetInterface` | les morceaux d'un jeu dans la fiche commune d'un deck, un gabarit par emplacement fermé, dont la légalité qui remplace la checklist commune, la fiche restant inchangée sans fournisseur ([ADR 0634](../docs/adr/0634-la-fiche-commune-d-un-deck-recoit-les-morceaux-d-un-jeu-par-un-contrat-optionnel.md), [ADR 0643](../docs/adr/0643-la-legalite-se-replie-sur-la-fiche-d-un-deck-cyberpunk-comme-le-design.md)) | `DeckSheetService` |
| `NativeGameEngineInterface` | la réponse du moteur natif d'un jeu sur une route de jeu ; « pas de moteur natif » (`null`) n'est pas « il ne répond pas » (une exception) ([ADR 0888](../docs/adr/0888-le-moteur-natif-d-un-jeu-est-un-contrat-optionnel-du-core.md)) | `NativeGameEngineService` |
| `SimulationCampaignInterface` | les campagnes de simulations d'un jeu : ce qu'il refuse d'une configuration ou des réglages de la machine, le jeu d'une campagne, deux synthèses côte à côte ; `SimulationCampaignLauncher` les stocke, `SimulationCampaignQueue` les lance hors de la requête, l'événement `SimulationCampaignStored` annonce celle qui vient d'être stockée ; « pas de campagnes » (`null`) n'est pas « aucune campagne » (une liste vide) ([ADR 0897](../docs/adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)) | `SimulationCampaignService` |
| `SimulationScreenInterface` | ce qu'un jeu apporte aux écrans de ses campagnes : les champs d'une configuration, leurs choix, son module JavaScript et ses feuilles de style ([la fiche](../docs/tasks/cyberpunk/E14-simulations/5.1-l-ecran-des-campagnes.md#livree)) | `SimulationScreenService` |
| `PlaybookInterface` | le livre d'un jeu en lecture : le playbook d'une liste, ses plans, sa réponse pour une main, un play à travers les listes, les plays que des cartes ouvrent ; « ce jeu ne sert pas de livre », ou pas cette part (`null`), n'est pas « cette liste n'a pas de playbook » (`PlaybookRefused`) ([ses routes](../src/Plugin/CyberpunkTCG/document/playbook/README.md#api)) | `PlaybookService` |

**Ne pas les implémenter est une réponse, jamais un manque** : Magic n'a ni corpus ni compilateur, donc il n'a ni chaînes ni backlog ; Cyberpunk a son moteur et publie son
backlog, sans fournir de chaînes — et l'appelant demande `supports()` avant
de rendre quoi que ce soit. Un rapport vide confondrait les deux.

**Le Core transporte, il ne lit pas.** Le vocabulaire de ces payloads appartient au plugin
(`mechanic`, `family`, `detail` sont opaques côté Core, comme `session_decisions.kind`) : un enum
côté Core devrait énumérer celui de tous les jeux.

## Jeux supportés actuellement

| Slug             | Plugin class                              | Statut                |
|------------------|-------------------------------------------|-----------------------|
| riftbound        | Plugin\Riftbound\RiftboundPlugin          | En cours              |
| magic            | Plugin\Magic\MagicPlugin                  | Règlement seul        |
| cyberpunk_tcg    | Plugin\CyberpunkTCG\CyberpunkPlugin       | Règlement, corpus de cartes, compilateur du texte, import, légalité, constructeur et analyse d'un deck, que sa fiche montre par `DeckSheetInterface`, moteur en Rust (`native/cyberpunk/`), qui fait foi et joue les sessions comme CPU contre CPU, plateau en cours |
| one_piece        | Plugin\OnePieceCardGame\OnePiecePlugin    | Règlement, corpus, analyse de deck et compilateur du texte intégrés |
| flesh_and_blood  | Plugin\FleshAndBlood\FaBPlugin            | Prévu                 |

**« Règlement seul » est un statut réel, pas une étape ratée.** Magic n'a ni
entité carte, ni corpus, ni aucune des quatre interfaces — seulement un `document/` et une
commande `{jeu}:rules:import` de trente lignes. Cela suffit à leur donner une ligne dans
`game` et un règlement navigable, et c'est le premier morceau utile qu'un nouveau jeu peut
livrer : le reste du plugin se construit ensuite contre des règles qu'on peut enfin citer
par numéro. Parmi les `plugin_class` ci-dessus, seul celui de Riftbound existe. Cyberpunk a son corpus de cartes
(`CardCyberpunk`, une ligne par impression), la checklist et le constructeur de ses decks (`DeckLegalityInterface`,
`DeckBuilderInterface`), leur analyse (`DeckAnalyseInterface`, rejouée par `make db`), son moteur (`native/cyberpunk/`,
[E8](../docs/tasks/cyberpunk/E8-moteur/README.md)) et aucune des quatre
interfaces obligatoires ([cyberpunk E4](../docs/tasks/cyberpunk/E4-construction-de-deck/README.md),
[E5](../docs/tasks/cyberpunk/E5-analyse-de-deck/README.md)).
