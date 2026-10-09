# Analyse de deck Riftbound

> État : **implémenté et vérifié sur le corpus** (26 listes : 13 préconstruites, dont les 2
> Vendetta Shen et Zed, plus 13 listes de joueur. Quatre d'entre elles portent un cas que
> rien d'autre n'exerce : `Vex Spiderlings` joue plus de 3 exemplaires d'un nom, sa carte l'y
> autorisant par la règle 002 ; `Endless Jinx` est la seule dont la borne d'usage est non
> bornée ; `Baron Do Mf Things` la seule qui ajoute un battlefield au plateau ; et
> `Teemo Turbo Tempo` la seule dont une synergie se dérive d'un **mot-clé** et dont le
> **Legend** est lui-même un payoff.
> Dernière mise à jour : 2026-08-04 — [étape 3](roadmap.md#etape-3) : le KPI 6 dérive ses
> groupes de l'AST au lieu de les attendre. Avant elle, [étape 2](roadmap.md#etape-2) : le corpus a sa
> [ligne de base](corpus-baseline.md) (`make deck-baseline`), 680 champs distribués dont 205
> qui ne distinguent aucun deck, et un sixième document. Elle a défait sa première affirmation
> publiée dès la première exécution — `attritionPressure`, annoncée à 0,423, mesurée à 0,577.
> Avant elle, [étape 0](roadmap.md#etape-0) : la population piochable a son garde paramétré et
> les chiffres publiés ici sont remesurés par commande (`make deck-remeasure`), ce qui en a
> corrigé cinq ; [étape 1](roadmap.md#etape-1) : la légalité est une checklist de onze
> contraintes portant chacune son numéro de règle.
>
> La couche **générique** (contrat Core ↔ plugin, entité, primitives mathématiques) est
> décrite dans [`docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md). Ce dossier-ci
> ne contient que ce qui est propre à Riftbound — et il est voisin de
> [`../RiftboundCoreRules_en_EN.md`](../RiftboundCoreRules_en_EN.md), la source de tous les
> numéros de règle cités.
>
> Lire d'abord `docs/PROJECT_GUIDELINES.md` (déterminisme, vocabulaires fermés, changements
> ancrés dans les règles, séparation offline/runtime).

<a id="les-documents"></a>
## Les documents

| Fichier | Contenu | Classe |
|---|---|---|
| [`KPI_INDEX.md`](KPI_INDEX.md) | **Les 27 KPI en une page** : une ligne chacun, et vers quel fichier aller | — |
| [`kpi-draw.md`](kpi-draw.md) | KPI 1, 2, 3, 5, 7, 9, 12, 14 — main deck seul | `RiftboundDrawKpi` |
| [`kpi-resources.md`](kpi-resources.md) | KPI 4, 8, 10, 11, 15, 16, 17 — main deck × rune deck | `RiftboundResourceKpi` |
| [`kpi-supply.md`](kpi-supply.md) | KPI 13, 27 — ce que le deck **se fournit** : pioche et ressources | `RiftboundSupplyKpi` |
| [`kpi-combo.md`](kpi-combo.md) | KPI 6 — le seul qui raisonne sur des *groupes* | `RiftboundComboKpi` |
| [`kpi-board.md`](kpi-board.md) | KPI 18, 19, 21, 23, 24, 26 — le **plateau** : Might, battlefields, combat, réponses, tokens, points | `RiftboundBoardKpi` |
| [`kpi-permission.md`](kpi-permission.md) | KPI 20, 22, 25 — les **permissions** : tour adverse, Legend, légalité | `RiftboundPermissionKpi` |
| [`usage-bound.md`](usage-bound.md) | `maxUses` : trash, récursion, Flow, Burn — **pas une probabilité** | `RiftboundUsageBound` |
| [`corpus-baseline.md`](corpus-baseline.md) | La **distribution du corpus** : ce que 26 listes font sur chaque champ, et pourquoi c'est le seul seuil autorisé | `Core\Deck\Baseline\*` |
| [`classification.md`](classification.md) | **Profil, plan, forme** : ce qui est dérivé des KPI et comment chaque nombre se calcule — aucun KPI de plus | `Service\DeckAnalyse\*` |
| [`limits.md`](limits.md) | Décisions de conception, points ouverts, boucles de ressources | — |
| [`verification.md`](verification.md) | Comment c'est vérifié, et ce que ça a trouvé | — |
| [`roadmap.md`](roadmap.md) | Les étapes 0 à 6, ce qui est livré et ce qui ne l'est pas | — |

**Le découpage suit la population tirée, pas le sens des KPI**, exactement comme le code.
Ce n'est pas cosmétique : mélanger la famille « pioche » et la famille « ressources » dans
une seule classe est *comment* un screw risk daltonien a survécu longtemps — le KPI 4
mesurait les couleurs d'un côté, le KPI 8 les ignorait de l'autre, et rien ne rendait la
couture visible ([`kpi-resources.md`](kpi-resources.md#couleur-et-reductions)).

<a id="modele"></a>
## Le modèle de jeu, et d'où il vient

Tout défaut ci-dessous est tiré de `src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md`,
jamais choisi à l'estime. Les numéros de règle sont dans les docblocks du code.

| Fait | Règle | Conséquence dans le code |
|---|---|---|
| Main Deck ≥ 40 cartes, **Chosen Champion inclus** | 103.3 | — |
| Le Chosen Champion démarre en Champion Zone | 103.3.a.1, 133.4 | **La population piochable est 39**, pas 40 |
| Le champion est jouable depuis cette zone | 108.3.d, 420.1.a | Coup garanti, hors probabilité (KPI 6 et 8) |
| Il ne peut pas revenir en Champion Zone | 108.3.c | Le coup garanti est en réalité « au plus une fois » |
| Le Champion Legend dicte la **Domain Identity** du deck | 103.2.b | Le plafond de couleur du [KPI 22](kpi-permission.md#kpi-22) |
| Il reste en Legend Zone toute la partie, jamais pioché ni joué | 174.2, 174.2.b | Un moteur garanti hors probabilité |
| Rune Deck = exactement 12 cartes, dans l'identité | 103.4.a, 103.4.a.1 | Population séparée pour le KPI 4 |
| Chaque joueur pioche 4 | 116 | `openingHandSize = 4` |
| Mulligan : jusqu'à 2 cartes mises de côté, repiochées, puis recyclées en fond de deck | 117.1–117.3 | `mulliganSize = 2` |
| 1 pioche par tour | 414.2.a | `drawsPerTurn = 1` |
| 2 runes channelées par tour | 315.3.b | `runesPerTurn = 2` |
| En Duel, le joueur second channel 1 rune en plus au T1 ; **les deux piochent** | 487.7 | `extraRuneOnTheDraw = 1` ; `cardsSeen` ne dépend pas de qui commence |
| Maximum 3 copies d'un même nom | 103.3.b | `maxCopies = 3` (borne du KPI 5) |

**Seul le mode Duel (1v1, règle 487 — Best of 1) est modélisé**, et l'analyse porte donc sur
**une manche**. Deux voisins sont hors périmètre pour des raisons différentes :

- les modes **FFA** (489.7, 490.7, 491.7) suppriment la première pioche du joueur qui
  commence, ce qui décalerait tous les `cardsSeen` — c'est un changement de formule ;
- le mode **1v1 (Match)** de la règle 488 est un Best of 3 : la formule ne bouge pas, mais le
  **deck** change entre les manches via le sideboard, et une analyse par deck ne peut pas
  décrire ça. Voir [les pistes](limits.md#pistes).

Cartes vues à la fin du tour T : `4 + T × 1 (+ extraDrawsByTurn[T])`.
Runes disponibles au tour T : `min(12, 2 × T (+1 si on est second))`.

**Pourquoi la fenêtre s'arrête au T6.** Ce n'est pas un chiffre rond : c'est l'horloge du
jeu. Le Victory Score est de 8 points (194.3), un joueur marque 1 point par battlefield tenu
et par tour (471.2, plafonné par la 472), et le Duel met **2 battlefields en jeu** (487.4.a).
À 1–2 points par tour, une partie se décide dans cet intervalle — un KPI qui ne répond qu'au
tour 14 ne répond donc jamais ([le seuil de consistance](limits.md#seuil-de-consistance)).


<a id="parametres"></a>
## Paramètres

Tous surchargeables à l'appel, tous réécrits dans `DeckAnalyse::$parameters` avec leur
valeur effective — une analyse se relit toujours avec les hypothèses qui l'ont produite.

| Paramètre | Défaut | Note |
|---|---|---|
| `openingHandSize` | `4` | Règle 116 |
| `mulliganSize` | `2` | Règle 117.1 |
| `turns` | `[1..6]` | Tours analysés |
| `onThePlay` | `true` | `false` ⇒ +1 rune au T1 (487.7) |
| `drawsPerTurn` | `1` | Règle 414.2.a |
| `extraDrawsByTurn` | `[]` | Cumulatif : `[3 => 2, 6 => 5]` |
| `burnByTurn` | `[]` | Cumulatif, cartes brûlées (règle 441) — **voir [Burn](usage-bound.md#burn)** |
| `extraRunesByTurn` | `[]` | **Par tour, pas cumulatif** — le Rune Pool se vide (167). Ressources ajoutées, hors channel |
| `runesPerTurn` | `2` | Règle 315.3.b |
| `extraRuneOnTheDraw` | `1` | Règle 487.7 |
| `battlefieldsInPlay` | `2` | Règle 487.4 — le Battlefield Count du Duel, les autres modes diffèrent |
| `maxCopies` | `3` | Règle 103.3.b |
| `consistencyThreshold` | `0.5` | Seul défaut qu'aucune règle ne dicte — [le seuil de consistance](limits.md#seuil-de-consistance) |
| `floodThreshold` / `floodThresholds` | `2` / `[]` | Seuil global, puis surcharges par carte |
| `targetCards` | `[]` | Vide ⇒ toutes les cartes distinctes du main deck |
| `combos` | `[]` | `[['name' => …, 'groups' => [[id, …], …]]]`, N groupes — vide ⇒ paire champion × gear dérivée |
| `roles` | `[]` | Vide ⇒ dérivé des classifications |
| `sideboard` | `[]` | `['out' => [id => n], 'in' => [id => n]]` — la manche 2 d'un match, [ci-dessous](#sideboard) |
| `mainDeckSize` / `runeDeckSize` / `runeSplit` | dérivés du deck | Surchargeables pour tester un build hypothétique |

`extraDrawsByTurn` et `burnByTurn` sont des **entrées de l'appelant, pas des dérivations**.
Les effets de pioche du corpus sont massivement conditionnels (« when I win a combat,
draw 1 », « spend 3 XP, exhaust: Draw 1 ») et ceux de burn tout autant (« when I move, you
may… », « when you hold here ») : estimer combien se déclenchent au tour 3 est une hypothèse
stratégique, et la coder en dur serait exactement l'heuristique inventée que
`PROJECT_GUIDELINES.md` interdit. Laissés vides, ils veulent dire « aucune pioche
supplémentaire » et « aucun burn », jamais « une valeur par défaut raisonnable ».

<a id="sideboard"></a>
## `sideboard` — analyser la manche 2

```php
'sideboard' => [
    'out' => ['ogn-207-298' => 3],  // copies retirées du main deck
    'in'  => ['ogn-231-298' => 3],  // copies entrées depuis le sideboard
],
```

Jusqu'ici une analyse stockée décrivait la **manche 1**, et rien d'autre : le
`RiftboundDeckCompositionBuilder` ne lisait que `maindeck`, `runes`, `legend` et `champion`,
donc une carte de sideboard n'était jamais piochée, jamais channelée, jamais comptée. Or la
règle 488 fait du 1v1 (Match) un **Best of 3** et le sideboard est la façon d'adapter le deck
entre les manches : la *majorité* d'un match était analysée comme si c'était la manche 1.

Quatre décisions valent d'être écrites, parce que chacune aurait pu se prendre autrement :

- **Un paramètre, pas une dérivation.** Les Core Rules ne nomment pas le sideboard
  (`RiftboundDeckListParser::UNGROUNDED_SECTIONS`) et rien n'y dit quelles cartes entrer
  contre quel adversaire — c'est une lecture de matchup, exactement le jugement que
  `PROJECT_GUIDELINES.md` garde hors d'une couche offline déterministe. L'appelant énonce
  l'échange ; l'analyse répond sur le deck qui en résulte.
- **Appliqué à la composition, avant tout KPI.** Sideboarder change le deck, pas une mesure
  du deck. Les 27 KPI voient donc le deck post-side d'un coup, et aucun n'a besoin de savoir
  que le concept existe.
- **Rejet plutôt que clamp.** Entrer 4 copies quand le sideboard en tient 3 lève une
  `InvalidSideboardSubstitutionException`. Ramener silencieusement à 3 répondrait sur un
  autre deck que celui demandé, sans le dire — et tout l'intérêt de ces nombres est qu'on
  puisse les lire tels quels. En revanche la **légalité du résultat** n'est pas vérifiée
  (dépasser les 3 copies de 103.3.b, changer la taille du deck) : l'analyseur n'applique
  aucune règle de construction, commencer par celle-ci serait incohérent.
- **Main deck seulement.** Aucun sideboard du corpus ne contient de rune, et la moitié
  « runes » d'un build hypothétique est déjà atteignable par `runeSplit` — un second
  mécanisme pour la même chose serait une seconde façon de dire la même chose.

Les cartes sortent **avant** que les cartes entrent, et les copies sorties retournent au
sideboard : `out: [X => 3], in: [X => 2]` laisse donc 2 copies de X, pas 5.

Depuis que les analyses sont **versionnées**, une analyse post-side n'écrase plus la manche 1
— elle est la version suivante du même deck —, et la colonne `cards` est le seul endroit de
la base où la composition post-substitution est écrite. C'était l'objection principale à ce
mécanisme, elle est levée.

Mesuré sur les deux decks Lux, en entrant `Cull the Weak` (la pièce qui déclenche le
Deathknell d'Ekko) contre `Stupefy` :

| | manche 1 | post-side, T4 | post-side, T6 |
|---|---|---|---|
| Lux Infinite Combo (3 copies) | boucle à 4 pièces inassemblable | 0,042 | 0,098 |
| Lux Infinite 1 (2 copies) | boucle à 4 pièces inassemblable | 0,030 | 0,072 |

La boucle complète n'existe *pas* en manche 1 — la combo est écartée faute de pièce — et
devient mesurable après side. Le garde-fou a d'ailleurs servi tout de suite : demander
3 `Cull the Weak` sur Lux Infinite 1 lève l'exception, ce deck n'en tient que 2.

<a id="utilisation"></a>
## Utilisation

```bash
# Analyse tous les decks Riftbound, une version de plus par deck.
php bin/console app:deck:analyse --game=riftbound

# Un seul deck, par nom exact ou par id.
php bin/console app:deck:analyse --deck="Zed Champion Deck"
```

```php
// Le service est autowiré ; l'analyseur du jeu est résolu depuis $deck->getGame().
$analyse = $deckAnalyseService->analyse($deck);

// Avec des hypothèses explicites.
$analyse = $deckAnalyseService->analyse($deck, [
    'onThePlay' => false,              // on joue second
    'consistencyThreshold' => 0.5,
    'extraDrawsByTurn' => [3 => 2, 6 => 5],
    'burnByTurn' => [3 => 4, 6 => 9],  // auto-meule assumée ([Burn](usage-bound.md#burn))
]);

// Clefé par Card::getOriginId(). Valeur réelle mesurée sur « Annie Proving Grounds » :
// ['<originId>' => ['name' => 'Disintegrate', 'copies' => 3, 'probability' => 0.2838], …]
$analyse->getOpeningHandProbabilities();
$analyse->getParameters();                // les hypothèses effectives du calcul
$analyse->getComputedAt();
$analyse->getVersion();                   // 1, 2, 3… par deck
$analyse->getAlgorithmVersion();          // RiftboundDeckAnalyse::ALGORITHM_VERSION

// La composition **réellement analysée** — post-substitution, ce que ni Deck ni DeckCard
// n'enregistrent. Valeur réelle mesurée sur « Zed » (56 cartes, 6 sections) :
// ['legend' => ['ven-143-166' => 1], 'champion' => ['ven-112-166' => 1],
//  'main' => ['ogn-185-298' => 2, 'ven-002-166' => 3, …],
//  'rune' => […], 'battlefield' => […], 'sideboard' => []]
$analyse->getCards();

// KPI 2 : trois lectures. Valeur réelle mesurée sur « Annie Proving Grounds » :
// ['ogn-170-298' => ['name' => 'Morbid Return', 'copies' => 3,
//                    'byTurn' => [1 => 0.345224, …, 4 => 0.508152, 6 => 0.600175],
//                    'atLeastByTurn' => [1 => [2 => 0.038297, 3 => 0.001094], …],
//                    'medianTurn' => 4, 'thresholdTurn' => null], …]
$analyse->getCumulativeDrawProbabilityByTurn();

// KPI 12 : jusqu'où le reste de cette analyse est vrai. `exhaustionTurn` à null = la
// fenêtre n'épuise jamais la pile, le cas ordinaire.
// ['mainDeckSize' => 39, 'exhaustionTurn' => null, 'validThroughTurn' => 6,
//  'byTurn' => [6 => ['cardsSeen' => 10, 'remaining' => 29, 'exhausted' => false], …]]
$analyse->getDeckExhaustion();

// KPI 11 : la décision de mulligan. Valeur réelle mesurée sur « Garen Proving Grounds » :
// ['criterion' => 'at_least_one_playable_card', 'openingHandSize' => 4, 'resources' => 2,
//  'playableCopies' => 6.0, 'keepable' => 0.5025, 'championProbability' => 0.0,
//  'keepableWithChampion' => 0.5025,
//  'afterMulligan' => [0 => 0.5025, 1 => 0.5878, 2 => 0.6605],
//  'gain' => [0 => 0.0, 1 => 0.0853, 2 => 0.1580]]
$analyse->getOpeningHandKeep();

// KPI 10 : « en main » et « payable » réunis. Valeur réelle mesurée sur « Shen » :
// ['ogn-043-298' => ['name' => 'Charm', 'copies' => 2, 'energy' => 1, 'power' => 1,
//                    'domains' => ['calm'], 'runesInDomain' => 6,
//                    'byTurn' => [1 => ['runesChannelled' => 2, 'affordable' => true,
//                                       'inHand' => 0.242915, 'colour' => 0.772727,
//                                       'probability' => 0.187707], …]], …]
$analyse->getPlayability();

// KPI 20 : ce que le deck peut faire au tour adverse. Valeur réelle mesurée sur « Zed » —
// 4 copies ouvertes, aucune payable au T1, et pas une seule [Reaction] parmi elles.
// ['openCopies' => 4, 'openShare' => 0.102564, 'reactionCopies' => 0, 'actionCopies' => 4,
//  'abilityOpenCopies' => 2, 'cheapestCost' => 3, 'meanCost' => 3.0,
//  'astCoverage' => ['cards' => 19, 'withAst' => 19],
//  'byCard' => ['ven-008-166' => ['name' => 'Ruthless Strike', 'copies' => 3, 'cost' => 3,
//                                 'keywords' => ['action'], 'scope' => 'card'],
//               'ven-112-166' => ['name' => 'Zed, Without a Sound', 'copies' => 2,
//                                 'cost' => 5, 'keywords' => ['action'],
//                                 'scope' => 'ability'], …],
//  'byTurn' => [1 => ['runesChannelled' => 2, 'affordableCopies' => 0,
//                     'inHand' => 0.436165, 'payable' => 0.0],
//               2 => ['runesChannelled' => 4, 'affordableCopies' => 4,
//                     'inHand' => 0.502498, 'payable' => 0.502498], …]]
$analyse->getInteractionSpeed();

// KPI 21 : de combien le KPI 18 se trompe. Valeur réelle mesurée sur « Vi » :
// ['unitCopies' => 25, 'printedMight' => 86, 'attackMight' => 104, 'defenceMight' => 86,
//  'attackUplift' => 0.209302, 'defenceUplift' => 0.0, 'assaultCopies' => 8,
//  'shieldCopies' => 0, 'mightyCopies' => 9,
//  'becomesMightyAttacking' => 3, 'becomesMightyDefending' => 0,
//  'byKeyword' => ['assault' => ['copies' => 8, 'cards' => 4, 'value' => 18],
//                  'deflect' => ['copies' => 1, 'cards' => 1, 'value' => 1]],
//  'astCoverage' => ['cards' => 14, 'withAst' => 14],
//  'byTurn' => [1 => ['runesInPlay' => 2, 'reachableMight' => 2,
//                     'reachableAttackMight' => 3, 'uplift' => 1], …]]
$analyse->getCombatModifiers();

// KPI 22 : l'identité et le moteur garanti. Valeur réelle mesurée sur « Zed » :
// ['originId' => 'ven-143-166', 'name' => 'Master of Shadows', 'astAvailable' => true,
//  'identityDomains' => ['chaos', 'fury'], 'championTags' => ['zed'],
//  'championTagMatch' => true,
//  'identity' => ['runeDeckSize' => 12, 'runesInIdentity' => 12, 'unusedDomains' => [],
//                 'mainCopies' => 39, 'offIdentityCopies' => 0, 'offIdentityCards' => []],
//  'abilities' => [['kind' => 'triggered', 'cost' => 0, 'exhausts' => false,
//                   'permissiveKeywordIds' => [], 'availableFromTurn' => null],
//                  ['kind' => 'activated', 'cost' => 0, 'exhausts' => true,
//                   'permissiveKeywordIds' => ['action'], 'availableFromTurn' => 1]],
//  'engineFromTurn' => 1, 'openAbilities' => 1]
$analyse->getLegendProfile();

// KPI 23 : les réponses. Valeur réelle mesurée sur « Vex » — 11 copies de stun sur 6 cartes,
// et un T1 où l'on tient une réponse 4 fois sur 5 sans pouvoir la payer une fois sur deux.
// ['removalCopies' => 11, 'unconditionalCopies' => 5, 'conditionalCopies' => 6,
//  'removalShare' => 0.282051, 'counterCopies' => 0,
//  'byEffect' => ['stun' => ['copies' => 11, 'cards' => 6]],
//  'astCoverage' => ['cards' => 23, 'withAst' => 23],
//  'byTurn' => [1 => ['runesInPlay' => 2, 'affordableCopies' => 4,
//                     'inHand' => 0.829303, 'payable' => 0.436165],
//               2 => ['runesInPlay' => 4, 'affordableCopies' => 11,
//                     'inHand' => 0.884528, 'payable' => 0.884528], …]]
$analyse->getRemovalDensity();

// KPI 24 : les corps que le KPI 18 ne voit pas. Valeur réelle mesurée sur « Jayce » :
// ['tokenCards' => 3, 'tokenCopies' => 7, 'guaranteedTokens' => 4, 'conditionalTokens' => 3,
//  'tokenMight' => 21, 'bodiedTokens' => 7, 'entersReadyTokens' => 5,
//  'byMight' => [3 => 7], 'printedMight' => 42, 'mightUplift' => 0.5]
$analyse->getTokenPressure();

// KPI 25 : la légalité. Aucune carte interdite dans les 22 listes du corpus — mais `legal`
// est la ligne du KPI 25 seul, pas le `deckLegal` de la checklist des onze contraintes
// (roadmap.md#etape-1), qui échoue sur `Yi Proving Grounds` faute d'un Legend importé.
// ['legal' => true, 'format' => null, 'bannedCopies' => 0, 'bannedCards' => [],
//  'bySection' => ['legend' => 0, 'champion' => 0, 'main' => 0, 'rune' => 0,
//                  'battlefield' => 0, 'sideboard' => 0]]
$analyse->getLegality();

// KPI 26 : les points marqués sans conquérir ni tenir. Valeur réelle mesurée sur
// « Lux Infinite Combo » — 1 copie de Renata Glasc, dont l'ability activée est la seule
// source de points hors battlefield du corpus, et qui n'est payable qu'au T3.
// ['victoryScore' => 8, 'scoringCards' => 1, 'scoringCopies' => 1,
//  'offBattlefieldCopies' => 1, 'scoringShare' => 0.025641,
//  'guaranteedPoints' => 0, 'battlefieldPoints' => 0.0,
//  'symmetricCards' => 0, 'winConditionCards' => 0,
//  'byKind' => ['activated' => 1], 'bySection' => ['main' => 1],
//  'byCard' => ['sfd-088-221' => ['name' => 'Renata Glasc, Mastermind', 'section' => 'main',
//                                 'copies' => 1, 'points' => 1, 'kind' => 'activated',
//                                 'battlefieldBound' => false, 'scope' => 'self',
//                                 'probability' => null]],
//  'astCoverage' => ['cards' => 23, 'withAst' => 23],
//  'byTurn' => [1 => ['runesInPlay' => 2, 'affordableCopies' => 0,
//                     'inHand' => 0.128205, 'payable' => 0.0],
//               3 => ['runesInPlay' => 6, 'affordableCopies' => 1,
//                     'inHand' => 0.179487, 'payable' => 0.179487], …]]
$analyse->getPointScoring();

// Axe séparé : une borne d'usage, pas une probabilité ([la borne d'usage](usage-bound.md)). `maxUses` à null = non bornée.
// ['<originId>' => ['name' => 'Sai Scout', 'copies' => 3, 'recursionUses' => 3,
//                   'trashPlayUses' => 0, 'maxUses' => 6, 'selfReplayable' => false,
//                   'selfLooping' => false, 'astAvailable' => true,
//                   'enablers' => [['name' => 'Morbid Return', 'copies' => 3,
//                                   'kind' => 'return', …]]], …]
$analyse->getMaxUses();
```

`UnsupportedDeckAnalyseException` est levée si aucun plugin ne réclame le jeu du deck :
c'est une erreur de configuration (plugin incomplet), pas une erreur utilisateur — elle
doit être bruyante plutôt que produire une analyse vide.
