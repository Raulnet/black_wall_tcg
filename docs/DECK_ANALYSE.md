# Analyse hypergéométrique de deck (`DeckAnalyse`) — la couche générique

> État : **implémenté et vérifié**. Dernière mise à jour : 2026-08-02.
>
> Ce document décrit la partie du lot qui **ne connaît aucun jeu**. Tout ce qui est propre à
> Riftbound — le modèle de jeu, les 27 KPI, les paramètres ancrés dans les règles, la borne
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
  ├─ lit algorithmVersion()                  ───┤ algorithmVersion() → '1.0'
  ├─ appelle analyse(Deck, parameters)       ───┤ analyse() → DeckAnalyseResult
  ├─ écrit la version max+1 (ou remplace)       │     │ résout les paramètres,
  ├─ setComputedAt(now)                         │     │ parcourt le deck une fois,
  └─ persist + flush                            │     │ délègue — ne calcule rien
                                                │     ▼
                                                │   App\Plugin\Riftbound\Kpi\*
                                                └─ aucune persistance
```

| Fichier | Rôle |
|---|---|
| `src/Core/Deck/Service/DeckAnalyseService.php` | Point d'entrée global : dispatch + versionnage + flush |
| `src/Core/Contract/DeckAnalyseInterface.php` | Contrat par jeu, taggé `app.deck_analyse` via `#[AutoconfigureTag]` |
| `src/Core/Deck/Analysis/DeckAnalyseResult.php` | DTO de retour (27 payloads + snapshot + paramètres) |
| `src/Core/Deck/Entity/DeckAnalyse.php` | Entité, `ManyToOne` vers `Deck`, 30 colonnes `json` + `version` |
| `src/Command/AnalyseDecksCommand.php` | `app:deck:analyse` — analyse et stocke une version |
| `src/Command/GenerateCorpusBaselineCommand.php` | `app:deck:baseline` — mesure la distribution du corpus |
| `src/Command/ReadCorpusPositionCommand.php` | `app:deck:position` — situe un deck dans cette distribution |
| `src/Core/Deck/Baseline/` | La ligne de base : marcheur, distribution, magasin, lecteur de position |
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
| `migrations/Version20260804090000.php` | Versionnage : `version`, `algorithm_version`, `cards` |
| `migrations/Version20260804140000.php` | Colonnes `removal_density`, `token_pressure`, `legality` |
| `migrations/Version20260805120000.php` | Colonne `deck_analyse.point_scoring` |
| `migrations/Version20260805180000.php` | Colonne `deck_analyse.rune_potential` |

L'implémentation Riftbound et ses fichiers sont listés dans
[le README du plugin](../src/Plugin/Riftbound/document/deck-analyse/README.md) ; celle de One Piece, dans
[le sien](../src/Plugin/OnePieceCardGame/document/deck-analyse/README.md).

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

<a id="versionnage"></a>
### Le versionnage — trois champs qui ne servent qu'ensemble

`DeckAnalyse` était un `OneToOne` réécrit à chaque calcul. Deux choses étaient donc
impossibles, et les deux existaient déjà dans le code : garder côte à côte l'analyse manche 1
et l'analyse post-sideboard d'un même deck, et savoir si un nombre a bougé parce que le deck
a changé ou parce que l'algorithme a changé.

| Champ | Ce qu'il répond |
|---|---|
| `version` | Séquence **par deck**, à partir de 1. Unique avec `deck_id` |
| `algorithmVersion` | Quel code a produit ces nombres — chaîne opaque, fournie par le plugin |
| `cards` | Sur **quelle composition** ils ont été calculés, section par section |

Aucun des trois ne suffit seul : un numéro de version sans snapshot est une étiquette sur une
boîte vide, et un snapshot sans version d'algo ne distingue pas un deck modifié d'une formule
corrigée.

**Le Core ne dérive pas `cards` lui-même**, alors qu'il le pourrait — grouper `DeckCard` par
section ne demande aucune connaissance de jeu. Il écrirait le deck *stocké*, alors que la
seule chose qui vaille d'être écrite est le deck *analysé* : quand une substitution de
sideboard a eu lieu, les deux diffèrent, et c'est précisément le cas où le snapshot sert.
C'est donc le plugin qui le remplit.

**Ajouter par défaut, remplacer sur demande.** Chaque appel écrit la version `max + 1` —
sémantique de journal, rien n'est comparé ni deviné. `$replace` (option `--replace` de la
commande) réécrit la dernière version à la place. La troisième voie possible, « ne créer une
version que si quelque chose a changé », a été écartée : elle obligerait le Core à comparer
des payloads qu'il n'a pas le droit d'interpréter, et l'appelant sait toujours laquelle des
deux il voulait.

`max + 1` est lu en base et non compté sur la collection : une version supprimée ne doit pas
céder son numéro à une nouvelle. Sous écriture concurrente la lecture est sujette à une
course, et c'est la contrainte d'unicité qui fait échouer le second écrivain bruyamment
plutôt que réutiliser un numéro en silence — le bon compromis pour un outil local.

<a id="ligne-de-base"></a>
### La ligne de base de corpus — le seul endroit où un seuil a le droit d'exister

`src/Core/Deck/Baseline/` mesure ce que **tout un corpus de decks** fait sur chaque champ de
chaque KPI, et permet ensuite de situer un deck dans cette distribution. C'est générique au
même titre que le reste : rien n'y connaît une rune ni un mulligan, la classe qui décide quoi
mesurer ne lit que `DeckAnalyseResult`. Un second jeu a sa ligne de base le jour où il a son
analyseur, sans une ligne à écrire ici.

| Classe | Rôle |
|---|---|
| `CorpusValueWalker` | Aplatit une analyse en **champs comparables** — la seule classe qui décide de ce qu'on a le droit de distribuer |
| `CorpusDistribution` | Les valeurs observées, triées, et leurs cinq statistiques d'ordre |
| `CorpusBaselineBuilder` | Assemble un corpus analysé en une ligne de base |
| `CorpusBaselineStore` | Lit/écrit `resources/deck-baseline/{slug}.json` |
| `CorpusPositionReader` | Situe **une** analyse dans **une** ligne de base |
| `CorpusPosition` | Un rang et son dénominateur — sans `severity`, sans couleur, sans note |

Quatre décisions valent d'être lues avant d'y toucher, parce que chacune a une alternative
plausible et fausse :

1. **Ce qui est distribué est un filtre, pas une liste.** Un registre de champs comparables
   écrit à la main serait une seconde copie de la forme des payloads, et une seconde copie
   dérive — même raisonnement que le lecteur de valeurs documentées, qui lit les documents
   plutôt qu'un registre à côté d'eux. Quatre règles suffisent : `cards` et `parameters` ne
   sont pas des KPI, une clef qui nomme une carte n'est pas un champ, une position dans une
   liste n'est pas un nom, et seul ce qui est nombre ou `null` a un quantile.
2. **Les quantiles sont des statistiques d'ordre** (`rang = ceil(p × n)`), jamais des
   interpolations : un `q1` publié est une valeur qu'un deck a produite. L'interpolation
   linéaire habituelle publierait une médiane que le corpus ne contient pas, ce que
   `PROJECT_GUIDELINES.md` interdit.
3. **Les valeurs brutes sont stockées à côté du résumé.** De cinq nombres, « 18ᵉ sur 20 » n'est
   pas dérivable. Sur vingt decks la liste coûte vingt nombres et achète un rang exact.
4. **Une position n'est jamais persistée.** Elle se calcule à la lecture, à partir d'une analyse
   et du fichier. La stocker recopierait la ligne de base dans chaque ligne de `deck_analyse`,
   et figerait des rangs contre un corpus qui n'existe plus dès la régénération suivante —
   exactement le mode de panne que la remesure du plugin existe pour attraper, recréé un étage
   plus bas. Conséquence à assumer : aucun rang n'est interrogeable en SQL.

Le fichier est **suivi dans git**, et c'est la contrepartie de la décision 4 : le seul garde
contre un changement de pipeline qui déplace une distribution en silence est que la
régénération produise un **diff**. `tests/Core/Deck/Baseline/TrackedBaselineTest.php` balaie le
dossier — pas un fichier nommé — et redérive chaque résumé de ses propres valeurs, ce qui rend
visible tout quantile retouché à la main.

```bash
php bin/console app:deck:baseline --game=riftbound            # make deck-baseline
php bin/console app:deck:baseline --game=riftbound --dry-run  # mesure, n'écrit rien
php bin/console app:deck:position --deck="Zed Champion Deck"  # make deck-position DECK=…
php bin/console app:deck:position -d 12 --extremes --format=json
```

Ce que la ligne de base **donne** sur le corpus Riftbound — 680 chemins, 205 champs plats, et
les affirmations publiées qu'elle a défaites — vit dans le plugin, à côté du corpus qu'elle
décrit : [`corpus-baseline.md`](../src/Plugin/Riftbound/document/deck-analyse/corpus-baseline.md).

## 3. Ajouter un jeu

1. Implémenter `DeckAnalyseInterface` — `supports(Game)`, `algorithmVersion()` et
   `analyse(Deck, parameters)`.
2. La classe est découverte par le tag `app.deck_analyse` (`#[AutoconfigureTag]` sur
   l'interface), rien à déclarer.
3. Rendre ses KPI dans `DeckAnalyseResult::$payloads`, une map `identifiant de KPI → payload`
   dont le jeu choisit les identifiants et la forme, plus le snapshot `cards` et les
   `parameters`. Les vingt-huit champs nommés (`runeConsistencyByTurn`, `legendProfile`…) sont
   ceux de Riftbound : facultatifs, ils restent à `[]` pour un autre jeu. Le Core écrit
   `payloads` dans la colonne `deck_analyse.payloads` sans la lire, et la ligne de base
   distribue chaque entrée sous son propre identifiant, par les quatre règles de
   [la ligne de base](#ligne-de-base) ([ADR 0205](adr/0205-deckanalyseresult-porte-un-champ-opaque-payloads-pour-un-second-jeu.md)).
4. Rien d'autre : `app:deck:analyse` est générique et analysera le nouveau jeu sans
   modification.

`DeckAnalyseService` ne change jamais. `UnsupportedDeckAnalyseException` est levée si aucun
plugin ne réclame le jeu du deck : c'est une erreur de configuration (plugin incomplet), pas
une erreur utilisateur — elle doit être bruyante plutôt que produire une analyse vide.

## 4. Utilisation

### En ligne de commande

```bash
php bin/console app:deck:analyse                        # tous les decks, tous les jeux
php bin/console app:deck:analyse --deck=12              # un seul deck, par id
php bin/console app:deck:analyse --deck="Zed Champion Deck"   # ou par nom exact
php bin/console app:deck:analyse --game=riftbound       # un jeu
php bin/console app:deck:analyse --deck=12 --replace    # refaire la v3 au lieu d'écrire une v4
php bin/console app:deck:analyse --deck=12 --on-the-draw
```

La commande vit dans `src/Command/` et non dans un plugin : `DeckAnalyseService` résout déjà
l'analyseur depuis `Game::getSlug()`, donc elle ne nomme aucun jeu. Un deck qui échoue
(jeu sans analyseur, substitution refusée) est signalé et enjambé — un lot complet renseigne
quand même sur tous les autres.

### En PHP

```php
// Le service est autowiré ; l'analyseur du jeu est résolu depuis $deck->getGame().
$analyse = $deckAnalyseService->analyse($deck);                    // écrit la version max+1

// Avec des hypothèses explicites — les clés dépendent du jeu.
$analyse = $deckAnalyseService->analyse($deck, ['onThePlay' => false]);

// Réécrire la dernière version au lieu d'en ajouter une.
$analyse = $deckAnalyseService->analyse($deck, null, replace: true);

$analyse->getVersion();           // 1, 2, 3… par deck
$analyse->getAlgorithmVersion();  // '1.0' — quel code a produit ces nombres
$analyse->getCards();             // la composition analysée, section => originId => copies
$analyse->getParameters();        // les hypothèses effectives du calcul
$analyse->getComputedAt();

$deck->getLatestAnalyse();        // la plus récente
$deck->getAnalyses();             // l'historique, plus récent d'abord
```

Les payloads et leurs exemples réels sont documentés côté plugin :
[Riftbound](../src/Plugin/Riftbound/document/deck-analyse/README.md#utilisation).
