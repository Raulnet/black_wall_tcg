# Analyse hypergéométrique de deck (`DeckAnalyse`) — la couche générique

> État : **implémenté et vérifié**. Dernière mise à jour : 2026-08-02.
>
> Ce document décrit la partie du lot qui **ne connaît aucun jeu**. Tout ce qui est propre à
> Riftbound — le modèle de jeu, les 22 KPI, les paramètres ancrés dans les règles, la borne
> d'usage, les limites — vit à côté du règlement qu'il cite, dans
> [`src/Plugin/Riftbound/document/deck-analyse/`](../src/Plugin/Riftbound/document/deck-analyse/README.md).
>
> Lire d'abord `docs/PROJECT_GUIDELINES.md` (principes non négociables : déterminisme,
> vocabulaires fermés, changements de schéma ancrés dans les règles, séparation
> offline/runtime).

## 1. Objectif

Calculer et persister les KPI statistiques d'un deck, fondés sur la **loi hypergéométrique**
(tirage sans remise — un deck de cartes ne fait rien d'autre).

Ces KPI sont une brique *offline*. Ils ne servent pas à jouer un coup : ils décrivent la
structure probabiliste d'un deck (consistance, redondance, risque de blocage) et sont
destinés à alimenter plus tard `DeckKnowledge` puis `GamePlan`. Aucun LLM, aucun aléa, aucune
horloge : deux exécutions sur le même deck produisent les mêmes nombres.

## 2. Architecture

Un service générique dans le Core dispatche vers l'analyseur du jeu contenu dans le deck.
Le Core ne connaît ni les runes, ni les mulligans ; le plugin ne connaît pas Doctrine.

```
DeckAnalyseService (Core)                     RiftboundDeckAnalyse (Plugin)
  │                                             │
  ├─ résout l'analyseur via Game::getSlug()  ───┤ supports(Game)
  ├─ appelle analyse(Deck, parameters)       ───┤ analyse() → DeckAnalyseResult
  ├─ upsert DeckAnalyse (create ou update)      │     │ résout les paramètres,
  ├─ setComputedAt(now)                         │     │ parcourt le deck une fois,
  └─ persist + flush                            │     │ délègue — ne calcule rien
                                                │     ▼
                                                │   App\Plugin\Riftbound\Kpi\*
                                                └─ aucune persistance
```

| Fichier | Rôle |
|---|---|
| `src/Core/Deck/Service/DeckAnalyseService.php` | Point d'entrée global : dispatch + upsert + flush |
| `src/Core/Contract/DeckAnalyseInterface.php` | Contrat par jeu, taggé `app.deck_analyse` via `#[AutoconfigureTag]` |
| `src/Core/Deck/Analysis/DeckAnalyseResult.php` | DTO de retour (22 payloads + paramètres) |
| `src/Core/Deck/Entity/DeckAnalyse.php` | Entité, `OneToOne` vers `Deck`, 24 colonnes `json` |
| `src/Core/Deck/Exception/UnsupportedDeckAnalyseException.php` | Aucun plugin ne réclame le jeu |
| `src/Core/Math/Hypergeometric.php` | Primitives mathématiques, sans état, sans vocabulaire de jeu |
| `src/Repository/DeckAnalyseRepository.php` | `findOneByDeck()` — toute la surface de requête |
| `migrations/Version20260801093000.php` | Table `deck_analyse` |
| `migrations/Version20260801154500.php` | Colonne `deck_analyse.max_uses` |
| `migrations/Version20260802101500.php` | Colonne `deck_analyse.playability` |
| `migrations/Version20260802161000.php` | Colonne `deck_analyse.opening_hand_keep` |
| `migrations/Version20260802231500.php` | Colonne `deck_analyse.deck_exhaustion` |
| `migrations/Version20260802234500.php` | Colonne `deck_analyse.draw_potential` |
| `migrations/Version20260803001500.php` | Colonne `deck_analyse.cost_curve` |
| `migrations/Version20260803003000.php` | Colonne `deck_analyse.domain_balance` |
| `migrations/Version20260803120000.php` | Colonne `deck_analyse.rune_economy` |
| `migrations/Version20260803160000.php` | Colonne `deck_analyse.power_balance` |
| `migrations/Version20260803183000.php` | Colonnes `board_pressure`, `battlefield_selection` |
| `migrations/Version20260803210000.php` | Colonnes `interaction_speed`, `combat_modifiers`, `legend_profile` |

L'implémentation Riftbound et ses fichiers sont listés dans
[le README du plugin](../src/Plugin/Riftbound/document/deck-analyse/README.md).

### `Hypergeometric` — la seule brique de calcul du Core

Sans état, sans vocabulaire de jeu : une `population` d'objets dont `wanted` nous
intéressent, et `drawn` tirés. Chaque analyseur de jeu l'appelle plutôt que de redériver un
coefficient binomial.

| Méthode | Réponse |
|---|---|
| `binomial(n, k)` | C(n, k), calculé multiplicativement — `40!` déborde bien avant C(40, 4) |
| `none` / `atLeastOne` | Le bloc de base, et son complément |
| `exactly` / `atLeast` | La masse de probabilité, et sa queue |
| `multivariateOutcomes(groups, drawn)` | **Toutes les répartitions jointes** entre groupes disjoints, avec leur probabilité |

`multivariateOutcomes()` existe parce que les autres ne suffisent plus dès qu'un résultat
doit être jugé sur **plusieurs groupes à la fois** : les groupes ne sont pas indépendants —
tirer dans l'un, c'est une place de moins pour l'autre — donc multiplier des marginales
séparées est faux. L'énumération est exacte et peu coûteuse ici : les populations sont des
decks, pas des urnes de milliers d'objets.

`clampDrawn()` plafonne le tirage à la taille de la population, pour que le tour 6 d'un deck
de 3 cartes ne soit pas une erreur. **C'est aussi un piège** : passé l'épuisement, les
probabilités saturent silencieusement à 1,0. C'est ce que le KPI 12 du plugin sert à borner.

### Pourquoi le calcul est dans le plugin

Les KPI sont hypergéométriques par nature, mais ce sur quoi ils portent est spécifique au
jeu : Riftbound a une section `main` piochable et un **rune deck séparé de 12 cartes**, un
autre jeu aurait une pitch zone ou ses ressources dans le deck principal. Faire remonter
« rune » dans le Core violerait `.agent/architecture.md`.

Le découpage en sections est du même ordre : `main`, `rune`, `legend` et `champion` entrent
dans une population, `battlefield` et `sideboard` non — ce dernier n'y entrant que si
l'appelant déclare une substitution, ce qui est encore une notion que seul le plugin
interprète. Le Core ne fait que stocker la chaîne dans `DeckCard::$section` — c'est le
plugin qui sait laquelle se pioche.

### Ce que le Core ne stocke pas

**Colonnes `json` plutôt qu'une table normalisée.** La forme d'un payload appartient au
plugin qui l'a produit (`.agent/database.md`) ; le Core la stocke et la rend telle quelle.
Il n'en valide ni la forme ni le sens — c'est ce qui permet à un second jeu d'avoir des
payloads entièrement différents sans toucher au Core.

**Le plugin ne persiste rien.** Il retourne un `DeckAnalyseResult`, le Core écrit. C'est ce
qui permet de tester les KPI sans base de données.

## 3. Ajouter un jeu

1. Implémenter `DeckAnalyseInterface` — `supports(Game)` et `analyse(Deck, parameters)`.
2. La classe est découverte par le tag `app.deck_analyse` (`#[AutoconfigureTag]` sur
   l'interface), rien à déclarer.
3. Remplir les 22 payloads de `DeckAnalyseResult` avec la forme voulue par le jeu.

`DeckAnalyseService` ne change jamais. `UnsupportedDeckAnalyseException` est levée si aucun
plugin ne réclame le jeu du deck : c'est une erreur de configuration (plugin incomplet), pas
une erreur utilisateur — elle doit être bruyante plutôt que produire une analyse vide.

## 4. Utilisation

```php
// Le service est autowiré ; l'analyseur du jeu est résolu depuis $deck->getGame().
$analyse = $deckAnalyseService->analyse($deck);

// Avec des hypothèses explicites — les clés dépendent du jeu.
$analyse = $deckAnalyseService->analyse($deck, ['onThePlay' => false]);

$analyse->getParameters();   // les hypothèses effectives du calcul
$analyse->getComputedAt();
```

Les payloads et leurs exemples réels sont documentés côté plugin :
[Riftbound](../src/Plugin/Riftbound/document/deck-analyse/README.md#utilisation).
