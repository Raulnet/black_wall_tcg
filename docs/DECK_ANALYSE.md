# Analyse hypergéométrique de deck (`DeckAnalyse`)

> État : **implémenté et vérifié sur le corpus** (13 decks préconstruits Riftbound, dont
> les 2 decks Vendetta Shen et Zed).
> Dernière mise à jour : 2026-08-02.
>
> Lire d'abord `docs/PROJECT_GUIDELINES.md` (principes non négociables : déterminisme,
> vocabulaires fermés, changements de schéma ancrés dans les règles, séparation
> offline/runtime). Ce document-ci décrit un lot terminé : ce qui existe, pourquoi c'est
> construit ainsi, et ce qui reste ouvert.

## 1. Objectif

Calculer et persister les KPI statistiques d'un deck, fondés sur la **loi
hypergéométrique** (tirage sans remise — un deck de cartes ne fait rien d'autre).

Ces KPI sont une brique *offline*. Ils ne servent pas à jouer un coup : ils décrivent la
structure probabiliste d'un deck (consistance, redondance, risque de blocage) et sont
destinés à alimenter plus tard `DeckKnowledge` puis `GamePlan`. Aucun LLM, aucun aléa,
aucune horloge : deux exécutions sur le même deck produisent les mêmes nombres.

## 2. Architecture

Un service générique dans le Core dispatche vers l'analyseur du jeu contenu dans le deck.
Le Core ne connaît ni les runes, ni les mulligans ; le plugin ne connaît pas Doctrine.

```
DeckAnalyseService (Core)                     RiftboundDeckAnalyse (Plugin)
  │                                             │
  ├─ résout l'analyseur via Game::getSlug()  ───┤ supports(Game)
  ├─ appelle analyse(Deck, parameters)       ───┤ analyse() → DeckAnalyseResult
  ├─ upsert DeckAnalyse (create ou update)      │   (10 méthodes calculate*, pures)
  ├─ setComputedAt(now)                         │
  └─ persist + flush                            └─ aucune persistance
```

| Fichier | Rôle |
|---|---|
| `src/Core/Deck/Service/DeckAnalyseService.php` | Point d'entrée global : dispatch + upsert + flush |
| `src/Core/Contract/DeckAnalyseInterface.php` | Contrat par jeu, taggé `app.deck_analyse` via `#[AutoconfigureTag]` |
| `src/Core/Deck/Analysis/DeckAnalyseResult.php` | DTO de retour (10 payloads + paramètres) |
| `src/Core/Deck/Entity/DeckAnalyse.php` | Entité, `OneToOne` vers `Deck`, 11 colonnes `json` |
| `src/Core/Deck/Exception/UnsupportedDeckAnalyseException.php` | Aucun plugin ne réclame le jeu |
| `src/Core/Math/Hypergeometric.php` | Primitives mathématiques, sans état, sans vocabulaire de jeu |
| `src/Repository/DeckAnalyseRepository.php` | `findOneByDeck()` — toute la surface de requête |
| `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckAnalyse.php` | Les 10 KPI + la borne d'usage |
| `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckComposition.php` | Le deck lu une fois, forme exploitable |
| `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckCompositionBuilder.php` | Construit la composition depuis les `DeckCard` |
| `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundCardAstReader.php` | Lit les artefacts `Resources/Knowledge/CardAst/{cardId}.json` |
| `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundRecursionProfiler.php` | Extrait mots-clés et récursion typée depuis l'AST, et fait le matching |
| `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundCardProfile.php` | DTO : ce qu'est et fait une carte |
| `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundTrashRecursion.php` | DTO : un accès au trash (`return` ou `play`) et son filtre |
| `migrations/Version20260801093000.php` | Table `deck_analyse` |
| `migrations/Version20260801154500.php` | Colonne `deck_analyse.max_uses` |
| `migrations/Version20260802101500.php` | Colonne `deck_analyse.playability` |

Les 7 classes du plugin vivent dans `Service/DeckAnalyse/` — un sous-dossier par domaine
(`DeckAnalyse`, `DeckImport`, `CardImport`), le namespace suivant le chemin. La seule
dépendance qui traverse une frontière est
`RiftboundDeckCompositionBuilder` → `RiftboundDeckListParser::SECTIONS` (`DeckImport`) :
les ids de section sont un vocabulaire fermé écrit à l'import et relu à l'analyse, et
c'est le parser qui en est propriétaire.

Ajouter un jeu = ajouter une implémentation de `DeckAnalyseInterface`. `DeckAnalyseService`
ne change jamais.

### Pourquoi le calcul est dans le plugin

Les KPI sont hypergéométriques par nature, mais ce sur quoi ils portent est spécifique au
jeu : Riftbound a une section `main` piochable et un **rune deck séparé de 12 cartes**, un
autre jeu aurait un sideboard, une pitch zone, ou ses ressources dans le deck principal.
Faire remonter « rune » dans le Core violerait `.agent/architecture.md`.

### Pourquoi `RiftboundDeckComposition`

Les 10 KPI ont besoin du même découpage (main deck piochable / rune deck / legend /
champion). Le deck est parcouru **une fois** et chaque méthode reçoit la composition, pas
le `Deck`. Effet de bord voulu : chaque `calculate*` est extractible telle quelle dans sa
propre classe (`App\Plugin\Riftbound\Kpi\...`) sans changer sa signature.

## 3. Le modèle de jeu, et d'où il vient

Tout défaut ci-dessous est tiré de `src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md`,
jamais choisi à l'estime. Les numéros de règle sont dans les docblocks du code.

| Fait | Règle | Conséquence dans le code |
|---|---|---|
| Main Deck ≥ 40 cartes, **Chosen Champion inclus** | 103.2 | — |
| Le Chosen Champion démarre en Champion Zone | 103.2.a.1, 133.4 | **La population piochable est 39**, pas 40 |
| Le champion est jouable depuis cette zone | 108.3.d, 419.1.a | Coup garanti, hors probabilité (KPI 6 et 8) |
| Il ne peut pas revenir en Champion Zone | 108.3.c | Le coup garanti est en réalité « au plus une fois » |
| Rune Deck = exactement 12 cartes | 103.3.a | Population séparée pour le KPI 4 |
| Chaque joueur pioche 4 | 116 | `openingHandSize = 4` |
| Mulligan : jusqu'à 2 cartes mises de côté, repiochées, puis recyclées en fond de deck | 117.1–117.3 | `mulliganSize = 2` |
| 1 pioche par tour | 413.2.a | `drawsPerTurn = 1` |
| 2 runes channelées par tour | 315.3.b | `runesPerTurn = 2` |
| En Duel, le joueur second channel 1 rune en plus au T1 ; **les deux piochent** | 485.7 | `extraRuneOnTheDraw = 1` ; `cardsSeen` ne dépend pas de qui commence |
| Maximum 3 copies d'un même nom | 103.2.b | `maxCopies = 3` (borne du KPI 5) |

**Seul le mode Duel (1v1) est modélisé.** Les modes FFA (487.7, 488.7, 489.7) suppriment la
première pioche du joueur qui commence, ce qui décalerait tous les `cardsSeen`.

Cartes vues à la fin du tour T : `4 + T × 1 (+ extraDrawsByTurn[T])`.
Runes disponibles au tour T : `min(12, 2 × T (+1 si on est second))`.

## 4. Les 10 KPI

Chaque KPI a sa méthode publique, testable et modifiable isolément. Les probabilités sont
toujours des fractions de `[0, 1]`, arrondies à 6 décimales, et les cartes sont clefées par
`Card::getOriginId()` (lisible, survit à un réimport du corpus).

| # | Méthode | Ce qu'elle répond |
|---|---|---|
| 1 | `calculateOpeningHandProbabilities` | P(≥1 copie dans la main d'ouverture) |
| 2 | `calculateCumulativeDrawProbabilityByTurn` | Même chose cumulée du T1 au T6, plus **P(≥k copies)** et le **tour** où la carte franchit un seuil |
| 3 | `calculateMulliganGain` | Ce que rapporte un mulligan de 0, 1 ou 2 cartes |
| 4 | `calculateRuneConsistencyByTurn` | P(assez de runes d'une couleur) par tour |
| 5 | `calculateRedundancyThresholds` | Calcul inverse : combien de copies pour atteindre un seuil |
| 6 | `calculateComboProbabilities` | P(≥1 carte de chaque groupe d'une paire) |
| 7 | `calculateFloodRisk` | P(plus de copies utiles que nécessaire → cartes mortes) |
| 8 | `calculateScrewRisk` | P(aucun coup jouable) par tour |
| 9 | `calculateRoleDensity` | P(≥1 carte de chaque rôle fonctionnel) par tour |
| 10 | `calculatePlayability` | **P(l'avoir en main ET pouvoir la payer)** par tour |

À côté de ces 10, et **jamais mélangée avec elles**, une onzième méthode `calculateMaxUses`
produit une borne d'usage — pas une probabilité. Voir §9.

### Détails non évidents

**KPI 2 — trois lectures de la même distribution**, parce que « vais-je la voir » n'est pas
une seule question :

- `byTurn` — P(≥1 copie), le cas courant, inchangé ;
- `atLeastByTurn` — P(≥k copies) pour k de 2 jusqu'aux copies réellement jouées. Une combo
  qui demande **deux exemplaires du même nom** est invisible à la lecture `≥1`, et la
  primitive `Hypergeometric::atLeast()` existait depuis le début sans qu'aucun KPI carte ne
  s'en serve. La queue s'arrête aux copies du deck, pas à `maxCopies` : un deck ne distribue
  pas ce qu'il ne contient pas. Vide pour un singleton — `P(≥2)` d'un 1-of vaut zéro, et
  publier une table de zéros laisserait croire que la question a été posée ;
- `medianTurn` / `thresholdTurn` — la même courbe lue **en tours** au lieu d'en
  probabilités. Le KPI 5 inverse déjà sur les *copies* (« combien m'en faut-il »), jamais
  sur le temps, et « tour 4 » est actionnable là où « 0,41 » ne l'est pas.

Le 0,5 de `medianTurn` est la **définition d'une médiane**, pas un réglage : le tour où la
carte est plus probable qu'improbable. Le seuil configurable est `thresholdTurn`, qui
réutilise `consistencyThreshold` plutôt que d'inventer un second paramètre.

**Mesuré sur les 13 decks : la lecture en tours est correcte mais dégénérée dans la fenêtre
T1–T6.** Sur 237 cartes, 85 ont une médiane et elle vaut **T4 pour toutes**, 152 n'en ont
pas. Ce n'est pas un défaut de calcul, c'est la population de 39 cartes qui l'impose :

| Copies | T1 | T4 | T6 |
|---|---|---|---|
| 1 | 0,1282 | 0,2051 | 0,2564 |
| 2 | 0,2429 | 0,3725 | 0,4521 |
| 3 | 0,3452 | **0,5082** | 0,6002 |

Seul un 3-of franchit les 50 %, et il les franchit au T4. `medianTurn` se réduit donc
aujourd'hui à « T4 si 3 copies, jamais sinon » — la même stérilité que le seuil de §8.1, et
la même issue : elle ne devient discriminante qu'en élargissant la fenêtre ou en
renseignant `extraDrawsByTurn`, où chaque pioche supplémentaire déplace réellement le tour.

**KPI 3 — mulligan.** Modèle : `P_après = P₀ + (1 − P₀) × P(trouver dans les m cartes
repiochées)`. Il suppose que les cartes mises de côté **ne sont pas** celle qu'on cherche —
sans quoi ce ne serait pas un mulligan. Les cartes écartées partent en fond de deck (117.3),
donc hors de portée de la repioche : la population de la repioche est `39 − 4`.

**KPI 4 — consistance des runes.** Tirage hypergéométrique sur la pile de 12, sans rapport
avec le main deck. « Assez » n'est pas un chiffre arbitraire : c'est la plus forte exigence
en power qu'une carte du deck de ce domaine imprime (`CardRiftbound::$power`), jamais moins
de 1.

**KPI 5 — redondance.** Le nombre de copies requis ne dépend que de la taille du deck et
des cartes vues — il est donc calculé une fois par tour, et chaque carte reçoit son
`missingCopies`. `null` signifie « inatteignable dans la limite des 3 copies ».

**KPI 6 — combos.** Inclusion-exclusion :
`P(A∩B) = 1 − P(¬A) − P(¬B) + P(¬A∩¬B)`.
Un groupe contenant le Chosen Champion est marqué `guaranteed` : cette copie est en
Champion Zone dès le début et jouable de là (108.3.d, 419.1.a), donc jamais tirée au sort.
La paire se réduit alors à `P(≥1 de l'autre groupe)`. Sans paramètre `combos`, la paire par
défaut est champion × gear (l'association décrite en 103.2.a), le champion de zone inclus
même sans copie supplémentaire en main deck.

**KPI 8 — screw risk.** Deux nombres, volontairement :
- `probability` — la main seule est bloquée ;
- `championProbability` + `probabilityWithChampion` — ce qui décide vraiment si le tour est
  blanc.

Écraser le premier avec le second perdrait de l'information ; ne garder que le premier
serait faux.

Depuis l'ajout du KPI 10, il est calculé **sur les répartitions de runes**, pas sur un
plateau supposé : quelles cartes sont payables dépend des domaines réellement channelés,
et ceux-ci sont tirés sans remise dans la même pile de 12 — les domaines se disputent donc
les mêmes emplacements et ne peuvent pas être traités un par un. Chaque répartition
atteignable est énumérée, les copies payables comptées sous cette répartition, puis
pondérées. Conséquence sur la charge utile : `playableCopies` est une **espérance** et non
un compte, et `championPlayable` (booléen) est devenu `championProbability`.

**KPI 9 — densité de rôles.** Les rôles sont les **classifications réellement imprimées**
(`unit`, `spell`, `gear`, `champion`, `signature`), pas une nomenclature
starter/extender/finisher inventée : ce sont les seuls labels de rôle que le projet stocke.
Le paramètre `roles` (rôle ⇒ liste d'`originId`) remplace intégralement cette dérivation.

**KPI 10 — jouabilité.** La jointure que les autres KPI laissaient ouverte. Le KPI 2 répond
« est-elle en main », le KPI 4 répond « ai-je cette couleur », et **rien ne les multipliait** :
une carte réclamant 2 power Fury était comptée jouable par le KPI 8 sur un plateau de six
runes Order.

L'ancrage règle est la 164.2 : une rune de base fait **exactement un des deux métiers**,
l'exhauster pour ajouter 1 Energy (164.2.a, sans domaine) ou la recycler pour ajouter
1 Power de son propre domaine (164.2.b). Une carte à `E` energy et `P` power demande donc
`E + P` runes au total — c'est `getConvertedCost()`, que le KPI 8 vérifiait déjà — dont au
moins `P` portant l'un de ses domaines, ce que rien ne vérifiait.

```
P(jouable) = P(≥1 copie parmi les cartes vues) × P(≥P runes de son domaine)
```

**Le produit est exact, pas une approximation** : main deck et rune deck sont deux piles
séparées (103.3), donc les deux tirages sont indépendants par construction — exactement le
découpage autour duquel `RiftboundDeckComposition` est bâti.

Le nombre de runes channelées n'est pas aléatoire (2 par tour, 315.3.b) : la solvabilité est
un fait, pas une probabilité. Sous le coût total la réponse est un 0 franc, et `affordable`
dit derrière lequel des deux murs la carte se trouve.

## 5. Paramètres

Tous surchargeables à l'appel, tous réécrits dans `DeckAnalyse::$parameters` avec leur
valeur effective — une analyse se relit toujours avec les hypothèses qui l'ont produite.

| Paramètre | Défaut | Note |
|---|---|---|
| `openingHandSize` | `4` | Règle 116 |
| `mulliganSize` | `2` | Règle 117.1 |
| `turns` | `[1..6]` | Tours analysés |
| `onThePlay` | `true` | `false` ⇒ +1 rune au T1 (485.7) |
| `drawsPerTurn` | `1` | Règle 413.2.a |
| `extraDrawsByTurn` | `[]` | Cumulatif : `[3 => 2, 6 => 5]` |
| `burnByTurn` | `[]` | Cumulatif, cartes brûlées (règle 440) — **voir §9.7** |
| `runesPerTurn` | `2` | Règle 315.3.b |
| `extraRuneOnTheDraw` | `1` | Règle 485.7 |
| `maxCopies` | `3` | Règle 103.2.b |
| `consistencyThreshold` | `0.85` | **Voir §8.1 — inatteignable en pratique** |
| `floodThreshold` / `floodThresholds` | `2` / `[]` | Seuil global, puis surcharges par carte |
| `targetCards` | `[]` | Vide ⇒ toutes les cartes distinctes du main deck |
| `combos` | `[]` | Vide ⇒ paire champion × gear dérivée |
| `roles` | `[]` | Vide ⇒ dérivé des classifications |
| `mainDeckSize` / `runeDeckSize` / `runeSplit` | dérivés du deck | Surchargeables pour tester un build hypothétique |

`extraDrawsByTurn` et `burnByTurn` sont des **entrées de l'appelant, pas des dérivations**.
Les effets de pioche du corpus sont massivement conditionnels (« when I win a combat,
draw 1 », « spend 3 XP, exhaust: Draw 1 ») et ceux de burn tout autant (« when I move, you
may… », « when you hold here ») : estimer combien se déclenchent au tour 3 est une hypothèse
stratégique, et la coder en dur serait exactement l'heuristique inventée que
`PROJECT_GUIDELINES.md` interdit. Laissés vides, ils veulent dire « aucune pioche
supplémentaire » et « aucun burn », jamais « une valeur par défaut raisonnable ».

## 6. Décisions de conception

**Cartes ciblées = toutes les cartes distinctes de la section `main`.** Les cartes hors
main deck (legend, chosen champion, battlefields) sont exclues : elles démarrent hors de la
pile piochable, une probabilité de pioche sur elles n'aurait pas de sens.

**Le plugin ne persiste rien.** Il retourne un `DeckAnalyseResult`, le Core écrit. C'est ce
qui permet de tester les 10 KPI sans base de données.

**Colonnes `json` plutôt qu'une table normalisée.** La forme d'un payload appartient au
plugin qui l'a produit (`.agent/database.md`) ; le Core la stocke et la rend telle quelle.

**12 méthodes publiques sur `RiftboundDeckAnalyse`**, au-dessus du seuil de 10 de
`.agent/conventions.md`. Dépassement assumé et justifié en tête de classe : les 10
`calculate*` sont publiques précisément pour être testables une par une, ce qui est tout
l'intérêt du découpage.

**Cette marge est maintenant consommée.** La classe dépasse 1 100 lignes ; le prochain KPI
doit atterrir dans `App\Plugin\Riftbound\Kpi\*` (§8.6) plutôt qu'ici. Les signatures ont
été pensées pour que ce soit un déplacement, pas une réécriture — mais repousser encore
transformerait un déplacement en refonte.

**Pas de commande console, pas de contrôleur, pas d'API** dans ce lot — délibéré.

## 7. Vérifications effectuées

```bash
php bin/phpunit                                    # 86 tests, tous verts
php bin/console lint:container                     # OK
php bin/console debug:container --tag=app.deck_analyse
make db && docker compose exec php php bin/console doctrine:schema:validate
```

- **65 tests dédiés** (13 + 4 + 37 + 11) : `HypergeometricTest` (dont le cas de référence
  40 cartes / 3 copies / main de 4 ≈ 27,73 %), `DeckAnalyseServiceTest` (dispatch, upsert,
  échec bruyant), `RiftboundDeckAnalyseTest` (un test par KPI + la borne d'usage),
  `RiftboundRecursionProfilerTest` (lecture d'AST et matching). **Chaque valeur attendue
  est écrite à la main en coefficients binomiaux dans le commentaire du test** — asserter
  contre une valeur produite par le code ne prouverait que sa cohérence avec lui-même.
- Les KPI probabilistes sont testés sur des **fixtures AST contrôlées**
  (`tests/Plugin/Riftbound/Fixtures/CardAst/`) et non sur le corpus réel, pour que le
  résultat ne dépende pas de l'état des artefacts générés. **Ces fixtures doivent avoir la
  forme des vrais artefacts** : celle de la carte Flow modélisait le mot-clé en
  `keyword_grant`, une forme que le pipeline ne produit nulle part, et faisait donc passer
  au vert un chemin que le corpus réel n'empruntait pas — le même angle mort que celui
  décrit en §9.5. Elle est alignée sur `alternate_play_cost`, et une fixture d'octroi
  (`grantedKeywordId`) vérifie en négatif que donner Flow à une autre carte n'est pas
  l'avoir.
- Un test fait exception et vise
  volontairement les **vrais** artefacts : celui qui fige les 9 cartes de récursion (§9.5).
  Il ne se contente plus de les énumérer — il **balaie tout le corpus** par le profileur et
  compare la liste complète. L'énumération seule est un garde-fou à sens unique : elle
  détecte une carte qui disparaît, jamais une qui apparaît, et c'est exactement ce qui
  s'est produit à l'arrivée de Vendetta (§9.5).
- `doctrine:schema:validate` : base en phase avec le mapping ⇒ la migration écrite à la
  main est correcte, `make db-diff` ne produirait rien.
- Les 13 decks préconstruits ont été analysés sans erreur.
- **La loi multivariée est vérifiée contre la loi marginale qu'elle généralise** : la somme
  des répartitions où un groupe donné apporte au moins 1 doit égaler `atLeast(..., 1)` sur
  ce groupe. Si les deux divergent un jour, c'est l'énumération jointe qui est fausse, pas
  la marginale — et c'est elle que le KPI 8 utilise.

**La suite est entièrement verte.** L'échec préexistant `OpenAiSchemaCompatibilityTest`,
signalé par ce document depuis sa création, a été **supprimé** (2026-08-02) : il vérifiait
que `CardAst.schema.json` respecte les contraintes des Structured Outputs d'OpenAI (ni
`const`, ni `oneOf`, `additionalProperties: false` partout). Plus rien n'envoie ce schéma à
un LLM — `OpenAiClient` n'a aucun appelant — et le `const` qu'il refusait est délibéré :
c'est ainsi que le schéma épingle le `kind` de chaque nœud. Le test contraignait donc la
conception du schéma au nom d'un consommateur qui n'existe plus.

### Deux bugs trouvés par la vérification sur données réelles

Les tests unitaires passaient dans les deux cas ; c'est le passage sur le vrai corpus, puis
une remarque sur la Champion Zone, qui les ont révélés.

1. **KPI 6 sous-estimait les combos d'un facteur 3 à 10** en tirant au sort le champion
   alors qu'il est en Champion Zone. Au T1, Fiora est passée de 0,3843 à 0,7937 ; Jinx de
   0,0373 à 0,3452.
2. **KPI 8 ignorait le coup garanti du champion.** Il ne mesurait que la main.

## 8. Points ouverts et pistes

> Les limites *structurelles* du modèle (pioche, récursion depuis le trash, Flow) sont
> traitées à part en §9 : ce ne sont pas des réglages, mais des mécaniques que la loi
> hypergéométrique ne sait pas exprimer telle quelle.

### 8.1 Le seuil de consistance par défaut (0,85) est inatteignable — **décision en attente**

Avec 3 copies (maximum légal) dans 39 cartes, il faut voir **18 cartes** pour franchir
85 %, soit le tour 14. Sur la fenêtre T1–T6 (10 cartes vues au maximum), `requiredCopies`
vaut `null` pour tous les decks du corpus, decks Vendetta inclus : le KPI ne dit rien.

Ce 0,85 vient de formats à main de 7 cartes. Deux options, non tranchées :

- **baisser le défaut à ~0,5** — la réponse devient exploitable dès T3–T4 ;
- **garder 0,85** et considérer que `null` *est* l'information (« aucune redondance légale
  ne sécurise cette carte »).

Le paramètre `extraDrawsByTurn` permet déjà d'explorer la question sans toucher au code.

**Le `thresholdTurn` du KPI 2 rend la décision visible carte par carte** : au défaut de
0,85 il vaut `null` partout, exactement comme `requiredCopies`. Deux KPI muets pour la même
raison, ce qui renforce l'argument de baisser le défaut plutôt que d'assumer le `null`.

### 8.2 Le champion garanti est modélisé comme disponible en permanence

Il ne peut pas revenir en Champion Zone (108.3.c) : le coup n'est garanti qu'**au plus une
fois**. Savoir s'il a déjà été joué au T4 demande de simuler des décisions, ce que cette
analyse statique ne fait pas. Hypothèse documentée en tête de `calculateScrewRisk`. Une
couche de simulation (`GameSimulator`) pourrait un jour la remplacer par une vraie mesure.

### 8.3 La paire de combos par défaut n'existe pas partout

5 decks du corpus sur 13 n'ont aucun gear en main deck ⇒ `combos` vide : les 4 « Proving
Grounds », et désormais **Zed Champion Deck**. Comportement correct, mais le KPI reste
muet sur ces decks. Une paire par défaut plus universelle reste à trouver (ou à assumer
comme relevant du paramètre `combos`).

Le deck Shen, lui, produit bien la paire (4 copies champion `guaranteed` × 2 copies gear) :
0,2429 au T1 → 0,4521 au T6. Que le second deck Vendetta soit muet et le premier non
montre que la fréquence du cas ne baisse pas avec les nouveaux sets.

### 8.4 Modèle de ressources du KPI 8 — **la couleur est traitée, les réductions non**

**Résolu (2026-08-02).** La version initiale posait « carte jouable si
`getConvertedCost() ≤` runes channelées » et ignorait la distinction énergie / power
coloré. C'était un défaut, pas une simplification : le KPI 4 mesurait la couleur dans son
coin et rien ne joignait les deux. Le KPI 10 (§4) fait la jointure, ancrée sur la règle
164.2, et le KPI 8 énumère désormais les répartitions de runes au lieu de supposer un
plateau.

Mesuré sur les 13 decks : **53 cartes** ont une exigence de couleur qui mord réellement
(elles sont solvables mais pas certaines d'être payables), et **0 carte** est injouable
faute de couleur — aucun deck préconstruit ne joue hors de ses domaines, ce qui est le
contrôle de vraisemblance du modèle. Les cas les plus francs :

| Deck | Carte | Exigence | Tour | P(couleur) |
|---|---|---|---|---|
| Shen | Charm | 1 power Calm | T1 | 0,7727 |
| Fiora | Punch First | 2 power Body | T2 | 0,7273 |
| Fiora | Vengeance | 2 power Order | T3 | 0,9600 |

Effet sur le screw risk du deck Shen au T1 : `playableCopies` passe de 16 (compte) à 15,55
(espérance), et P(tour blanc) de 0,058443 à 0,066133 — le modèle daltonien sous-estimait le
risque de 13 %.

**Ce qui reste hors modèle** : les réductions de coût (« costs 1 less for each… ») et le
power universel de la règle 163.2.b, qu'aucune rune du corpus ne produit — les 18 runes
sont toutes des runes de base mono-domaine, donc le `colorless` du
`RiftboundDeckCompositionBuilder` est aujourd'hui du code mort. Un power universel
n'arriverait que par effet de carte, ce que ce calcul statique ne voit pas.

### 8.5 Les cartes bi-domaines ne disent pas comment leur power se répartit

La donnée source ne porte qu'**un seul compteur `power` et une liste de domaines** — aucune
ventilation par domaine. Pour une carte `[mind][body]` à power 1, c'est sans ambiguïté : un
symbole hybride payable par l'un ou l'autre. Pour power ≥ 2, ça devient ambigu : « 2 power
parmi {mind, body} » et « 1 mind ET 1 body » ne se distinguent pas dans les données.

Le modèle retient l'union des domaines — exact pour le coût hybride, **optimiste** pour les
**15 cartes** bi-domaines réclamant 2 power ou plus (14 à power 2, 1 à power 3) si leur coût
réel est un de chaque. Inventer une répartition serait exactement l'heuristique que
`PROJECT_GUIDELINES.md` interdit ; lever l'ambiguïté demande une source qui distingue les
symboles imprimés, pas un choix de modélisation.

### 8.6 Pistes d'extension

- **Dériver le profil de pioche depuis les `CardAst`.** Les AST générés contiennent déjà les
  effets de pioche typés avec leur déclencheur : un futur `CardKnowledge` pourrait produire
  une estimation *dérivée et explicable* d'`extraDrawsByTurn` plutôt qu'un nombre saisi à
  la main. C'est du ressort de la couche au-dessus, et c'est la première étape de §9.5.
- **Historiser les analyses.** Aujourd'hui `OneToOne`, une seule analyse courante par deck.
  Comparer deux versions d'un deck demanderait un `OneToMany` + une clé de version.
- **Extraire les KPI en classes dédiées** (`App\Plugin\Riftbound\Kpi\*`) si l'un d'eux
  grossit — les signatures ont été pensées pour que ce soit un déplacement, pas une
  réécriture.
- **Exposer les KPI** (commande console, API `GET /api/deck/{id}/analyse`, vue Twig) :
  hors périmètre de ce lot, rien ne consomme encore l'entité.
- **Modes de jeu autres que le Duel** : les paramètres existent déjà (`drawsPerTurn`,
  `onThePlay`), mais la suppression de la première pioche des modes FFA n'est pas modélisée.

## 9. Mécaniques qui sortent du modèle hypergéométrique

Neuf des dix KPI répondent à **une seule question** : « vais-je *voir* cette carte ? ».
Population finie, tirage sans remise. Le KPI 10 en pose une seconde — « et puis-je la
payer » — mais reste dans le même cadre : deux tirages indépendants qu'on multiplie.

Des mécaniques du jeu échappent à ce cadre, et elles ne s'y échappent pas de la même
façon — les confondre produirait des nombres faux.

### 9.1 Deux familles, pas une

**Famille A — elles changent la population vue. Compatibles avec le modèle.**

| Mécanique | Règle | Effet | État |
|---|---|---|---|
| Pioche (`Draw N`) | 413.2.a et effets de cartes | `cardsSeen` augmente | **Modélisé** via `extraDrawsByTurn` (§5) |
| **Burn N** : les N cartes du dessus du Main Deck partent au trash | 440 | Retire des cartes de la population **sans les voir** | **Modélisé** (`burnByTurn`) — et sans effet sur les autres KPI, §9.7 |
| Recycle : trash → **fond** du Main Deck | 416.1.a | Remet des cartes dans la population piochable | Non modélisé — **et sans effet sur T1–T6** |
| Burn out : deck vide ⇒ le trash est recyclé et randomisé | 431.2 | Reconstitue une population piochable | Non modélisé — hors fenêtre |

Le recycle mérite d'être compris avant d'être implémenté : les cartes reviennent **en fond
de deck** (416.1). Sur la fenêtre analysée (10 cartes vues sur 39 au T6), elles ne peuvent
pas être atteintes. Ça ne devient significatif qu'en fin de partie longue, où le burn out
(431.2) rebat le trash dans le deck. Modéliser ça demanderait d'abord d'étendre la fenêtre
d'analyse bien au-delà du T6.

**Famille B — elles changent le nombre d'*usages*, pas la probabilité de voir.
Incompatibles avec le modèle actuel.**

| Mécanique | Règle | Effet réel |
|---|---|---|
| Retour trash → main (« return a spell from your trash to your hand ») | effets de cartes | Une copie déjà vue redevient jouable depuis la main, **autant de fois qu'on la ramène** |
| Jeu direct depuis le trash (« play a spell from your trash ») | effets de cartes | Idem, sans passer par la main |
| **Flow** | 829 | Un coup supplémentaire depuis le trash, qui **bannit** la copie (829.1.b) |

Ces trois-là n'augmentent pas `P(voir X)` : la copie a déjà été vue. Elles augmentent le
nombre d'exécutions qu'on tire de cette copie.

**Le retour en main est le mécanisme central, pas Flow.** Un sort exécuté part au trash
(108.2.b) ; un effet qui l'en ramène le rend jouable à nouveau depuis la main, et la
boucle peut se répéter tant que le deck fournit des retours. Le banish de la règle 829.1.b
ne ferme **que** le coup joué via Flow lui-même — il ne borne pas le cycle
main → trash → main.

Le nombre d'exécutions d'une copie est donc :

```
usages = 1 (depuis la main)
       + R (nombre de retours trash → main effectivement résolus)
       + 1 si la carte a Flow (coup terminal depuis le trash, puis banni)
```

`R` n'est pas une propriété de la carte : c'est une propriété du **deck** et de la partie.

### 9.2 Le piège à ne pas tomber dedans

La tentation évidente est d'ajouter des « copies virtuelles » : une carte avec Flow
compterait double. **C'est faux et ça contaminerait tous les autres KPI.** La loi
hypergéométrique tire dans une population finie sans remise ; un second usage de la même
copie physique n'est pas une seconde copie dans le deck. L'ajouter fausserait à la fois
`K` (copies) et `N` (taille du deck) — or `mainDeckSize` est partagé par les 10 KPI, donc
l'erreur se propagerait à la consistance des runes, au flood, au screw risk et au reste.

Et il n'existe pas de constante à mettre à la place : on pourrait croire qu'une carte Flow
vaut « 2 usages » (une fois depuis la main, une fois depuis le trash), mais c'est faux dès
qu'un effet la ramène en main avant. Le plafond n'appartient pas à la carte, il appartient
au deck — voir la boucle mesurable de §9.4.

### 9.3 `maxUses` — **implémenté**

Un axe séparé et explicitement non probabiliste, stocké dans sa propre colonne
`deck_analyse.max_uses`, produit par `RiftboundDeckAnalyse::calculateMaxUses()`.

```
maxUses(X) = copies(X)                                  un coup par copie piochée
           + Σ (copies(enabler) × retours par résolution) chaque retour trash → main qui matche X
           + Σ (copies(enabler) × coups par résolution)   chaque « play » depuis le trash qui matche X
           + copies(X) si X a Flow                       le coup terminal (829.1.b)

maxUses(X) = null                                       si X se rejoue elle-même depuis le
                                                        trash, ou si le deck accorde une
                                                        permission générale
```

Payload par carte ciblée :

| Champ | Sens |
|---|---|
| `copies` | copies piochables dans le main deck |
| `selfReplayable` | la carte porte Flow |
| `selfLooping` | la carte se ramène **elle-même** depuis le trash, sans banish |
| `astAvailable` | un artefact CardAst existe pour cette carte |
| `recursionUses` | usages apportés par les retours trash → main |
| `trashPlayUses` | usages apportés par les « play » depuis le trash |
| `maxUses` | la borne — **`null` = non bornée** |
| `enablers` | quelles cartes l'apportent : `card`, `name`, `copies`, `returns`, `kind`, `guaranteed` |

`enablers` existe pour l'explicabilité : une borne sans la liste des cartes qui la
produisent est un nombre qu'on ne peut ni vérifier ni contester. `kind` (`return` ou `play`)
permet de remonter au texte de la carte qui a produit le chiffre.

**`null` veut dire « pas de borne », pas « pas calculé ».** C'est la conséquence directe de
§9.2 : il n'existe pas de constante honnête à mettre à la place. Voir §9.6.

**La récursion est typée.** `Annie, Stubborn` ramène un **sort**, `Cemetery Attendant` une
**unité**, `Aspiring Engineer` un **gear**. Le matching lit le filtre du nœud AST
(`cardTypeIds`, `tags`, `hasKeywordIds`, déterminant `self`) et le confronte aux
classifications de la carte cible plus les mots-clés de son propre AST. Une facette vide du
filtre ne restreint pas ; un déterminant `self` ne matche que sa propre carte.

**Le Chosen Champion compte comme enabler à part**, avec 1 copie et `guaranteed: true`, en
plus de ses copies en main deck : il démarre en Champion Zone et est jouable de là (108.3.d,
419.1.a), donc c'est une activation que la main n'a pas à trouver.

**La borne est optimiste, et c'est assumé** : elle suppose chaque enabler pioché, payé,
résolu, et ciblant cette carte-là. « Return up to two » compte pour 2. Ce qui est
réellement atteint dépend de décisions de jeu — question de simulation, pas de formule
fermée.

### 9.4 Ce que ça donne sur le corpus

**La boucle mutuelle prédite existe réellement.** Sur « Annie Proving Grounds » :

| Carte | Copies | Récursion | `maxUses` | Apportée par |
|---|---|---|---|---|
| Sai Scout (unité) | 3 | +3 | 6 | Morbid Return ×3 |
| Firestorm (sort) | 3 | +2 | 5 | Annie, Stubborn ×2 |
| **Morbid Return** (sort) | 3 | +2 | 5 | **Annie, Stubborn ×2** |
| **Annie, Stubborn** (unité) | 2 | +3 | 5 | **Morbid Return ×3** |

Chacune ramène l'autre : Annie, Stubborn ramène un sort — donc Morbid Return — qui ramène
une unité — donc Annie, Stubborn. Le modèle hypergéométrique seul comptait ces 5 cartes
comme un usage unique par copie.

**Et la branche Flow tourne enfin sur de vraies données** (mesuré le 2026-08-01, sur les
2 decks Vendetta importés). C'est l'autre moitié de la borne, restée théorique jusque-là :

| Deck | Carte | Copies | `selfReplayable` | `maxUses` |
|---|---|---|---|---|
| Shen | Twilight Shroud / Dragon Form / Lacerate / Shadow Dash | 1 chacune | `true` | 2 |
| Zed | Perfect Execution | 2 | `true` | 4 |
| Zed | Twilight Step | 2 | `true` | 4 |
| Zed | Death Mark | 1 | `true` | 2 |

Aucune de ces 7 cartes n'a d'enabler de récursion dans son deck : leur `maxUses` vient
**uniquement** du coup terminal depuis le trash (829.1.b), soit exactement `2 × copies`.
Les deux axes de la borne sont donc désormais observés séparément sur le corpus — la
récursion sur Annie/Jinx, Flow sur Shen/Zed — ce qui est plus lisible qu'un deck qui
cumulerait les deux.

**Le « play » depuis le trash débloque un cinquième deck** (mesuré le 2026-08-02). Rumble,
Hotheaded — « you may recycle another friendly unit to play a Mech from your trash » — filtre
sur le **tag** `Mech`, pas sur un type, et alimente tout le sous-thème du deck :

| Carte (Rumble Champion Deck) | Copies | `trashPlayUses` | `maxUses` |
|---|---|---|---|
| Dangerous Duo / Gem Jammer / Bubble Bot / Forecaster | 3 chacune | +2 | 5 |
| Ferrous Forerunner / Breakneck Mech | 2 chacune | +2 | 4 |
| Rumble, Hotheaded / Rumble, Scrapper | 1 chacune | +2 | 3 |

Ce deck ressortait auparavant avec `maxUses == copies` partout — pas parce qu'il n'a pas de
récursion, mais parce que la moitié « play » de la famille B n'était pas modélisée.

Sur les 13 decks préconstruits, **5** ont désormais une borne non triviale : Annie Proving
Grounds (15 cartes sur 15, récursion), Jinx Champion Deck Origin (11 sur 17, récursion),
Rumble Champion Deck (8 sur 19, play depuis le trash), Shen Champion Deck (4 sur 23, Flow),
Zed Champion Deck (3 sur 19, Flow). Les 8 autres ont `maxUses == copies` partout — la borne
est neutre quand le deck n'a ni enabler ni Flow, ce qui est le comportement attendu.

**Aucun deck du corpus n'est non borné** : les 3 cartes qui se rejouent elles-mêmes et
`Endless Riches` ne sont dans aucune liste préconstruite. Le chemin `maxUses => null` est
donc couvert par des fixtures, pas encore observé en vrai — exactement la situation où était
Flow avant l'arrivée des decks Vendetta.

### 9.5 État des données (mesuré, 2026-08-02)

**Flow : 15 cartes réelles depuis l'arrivée du set Vendetta (mesuré le 2026-08-01).**
Le mot-clé est défini en règles (829) et présent dans
`Resources/Knowledge/KeywordDictionary.json` (`id: flow`, catégorie `RESOURCE`,
`restrictions: ["Playable from trash", "Banished after resolving"]`,
`modifies: ["cost", "zone_permission"]`).

L'entrée du set `ven-*` dans `cards.normalized.json` (le filtre de
`RiftboundCardNormalizer::isCorpusCard()` excluait `ven-` en le prenant pour un préfixe
placeholder) a enfin fourni les cartes réelles que cette section attendait. Il a fallu
deux choses pour que `RiftboundCardProfile::hasFlow()` les voie :

1. Une branche `flow` dans `KeywordAbilityResolver` — sans elle, les 15 cartes
   produisaient un nœud `unresolved` et **aucun `keywordId`**, donc `hasFlow()` renvoyait
   `false` alors même que les artefacts AST existaient et que `astAvailable` valait `true`.
   Rien ne signalait la dégradation.
2. Un nœud de schéma `AlternatePlayCostAbilityNode` (schéma 2.128) qui porte le
   `keywordId: flow`, le coût Flow, `fromZone: trash` et `thenBanish: true` — la forme
   `effectId: play` + `alternateCost` existante exprime la même sémantique mais ne peut
   pas dire QUEL mot-clé l'accorde, ce que cette section a précisément besoin de savoir.

`hasFlow()` renvoie `true` sur exactement 15 cartes. **Vérifié de bout en bout depuis
l'import des decks Shen et Zed** : la branche `selfReplayable` / « +1 usage terminal depuis
le trash » de §9.3 s'exécute sur 7 cartes réelles réparties sur 2 decks (tableau §9.4).
C'est le dernier point que ce document attendait depuis l'arrivée du mot-clé.

Deux garde-fous couvrent maintenant ce chemin, à deux étages différents :
`VendettaKeywordAbilityTest` vérifie que **les 15 cartes qui impriment `[Flow]` produisent
bien un `alternate_play_cost` porteur du `keywordId`** — la régression silencieuse
possible ici est un retour à une forme sans keyword (un simple `play` depuis le trash
exprime la même sémantique de règles), qui remettrait `hasFlow()` à `false` partout sans
qu'aucun diagnostic ne bronche. `RiftboundRecursionProfilerTest` couvre l'autre axe.

À noter, deux cartes Vendetta *mentionnent* Flow sans l'avoir : `ven-113-166` (« give a
spell in your trash `[Flow]` ») et `ven-098-166` (« Spells with `[Flow]` you play from your
trash cost 2 less »). Elles ne polluent pas `hasFlow()` parce que l'AST écrit un octroi
sous `grantedKeywordId` et une exigence de filtre sous `hasKeywordIds` — jamais sous
`keywordId`, la seule clef que le profileur lit. La séparation est structurelle, pas
chanceuse, mais elle repose sur cette convention de schéma : y toucher rouvrirait un faux
positif sur `maxUses`.

**Le scan AST trouve 9 cartes de récursion, le regex n'en trouvait que 6.** Les deux
manquées justifient à elles seules le choix de la source :

| Carte | Pourquoi le regex la ratait |
|---|---|
| `ogn-252-298` Super Mega Death Rocket! | « return **this** from your trash » — déterminant `self`, effet imbriqué derrière un `discard` |
| `unl-167-219` Starhound | filtre par **tags** (`Bird, Cat, Dog, Poro`), pas par type |

Les 9 cartes et ce qu'elles ramènent :

| Carte | Ramène |
|---|---|
| `ogs-010-024` Annie, Stubborn | un sort |
| `ogn-165-298` Cemetery Attendant | une unité |
| `ogn-170-298` Morbid Return | une unité |
| `sfd-061-221` Aspiring Engineer | un gear |
| `sfd-035-221` Guardian of the Passage | une unité ou un gear |
| `ogn-264-298` Guerilla Warfare | jusqu'à **2** cartes avec le mot-clé `hidden` |
| `unl-167-219` Starhound | une carte taguée Bird / Cat / Dog / Poro |
| `ogn-252-298` Super Mega Death Rocket! | **elle-même** |
| `ven-103-166` Shadows of the Past | jusqu'à **2** unités *(Vendetta)* |

**La 9ᵉ est arrivée sans que rien ne le signale**, et c'est la leçon de méthode de ce
lot. Le test qui « fige les cartes de récursion » n'énumérait que les 8 connues et
vérifiait qu'elles étaient toujours là : un corpus qui en gagne une passe au vert, la
borne de tout deck la contenant change en silence, et ce document se met à mentir.
`RiftboundRecursionProfilerTest` compare désormais la **liste complète** produite en
balayant les 1 180 artefacts à travers le profileur lui-même — pas une réimplémentation
parallèle du prédicat, sinon les deux peuvent diverger.

`ven-103-166` n'est dans aucun des 13 decks importés : aucune borne mesurée en §9.4 ne
change. C'est ce qui rend le trou instructif plutôt que coûteux — il aurait été invisible
jusqu'au premier deck qui joue la carte.

Ces 9 cartes tournent contre les **vrais** artefacts : une régénération d'AST qui cesserait
de produire ces nœuds casse le test au lieu de fausser silencieusement la borne.

**Limite connue** : une carte dont l'AST contient encore des nœuds non résolus (~7 % du
corpus, cf. `docs/CLAUDE_CODE_HANDOFF.md`) peut cacher une récursion que le walk ne voit
pas. La borne est alors **sous-estimée**, jamais sur-estimée.

**Autres interactions avec le trash** encore non modélisées (occurrences recomptées sur
les 1 180 artefacts en schéma 2.131, le 2026-08-01) :

| Occurrences AST | Forme | Famille | État |
|---|---|---|---|
| 9 | `return` trash → main | B | **modélisé** |
| 12 | `play` depuis le trash | B | **modélisé** — voir §9.6 |
| 15 | Flow (`alternate_play_cost`) | B | **modélisé**, et désormais mesuré (§9.4) |
| 33 | `recycle` (trash → fond du deck) | A | non modélisé, sans effet sur T1–T6 |
| 9 | `burn` (deck → trash) | A | **modélisé** via `burnByTurn` — sans effet sur les autres KPI, §9.7 |

### 9.6 `play` depuis le trash — **implémenté**, et c'est le déterminant qui tranche

Ce point est resté ouvert avec la formulation « il faut décider si l'enabler apporte un
usage à sa cible ou à lui-même ». **La donnée avait déjà la réponse** : le déterminant du
nœud AST distingue trois cas, et c'est lui qui dit à qui va l'usage. Les 12 occurrences se
répartissent exactement ainsi :

| Déterminant | Cartes | Qui gagne l'usage | Traitement |
|---|---|---|---|
| ciblé (`a`) | 8 — Kai'Sa ×2, Soulgorger, The Harrowing, Rumble ×2, Fizz, Heedless Resurrection | les cibles du filtre | `copies(enabler) × 1`, comme un retour |
| `self` | 3 — Immortal Phoenix, Undying Legion, Death from Below | elle-même | **borne nulle** |
| `each` | 1 — Endless Riches | tout le trash | **borne nulle**, pour tout le deck |

**Le cas `self` a forcé une correction sur le `return` aussi.** Une carte qui se ramène
elle-même depuis le trash n'a **pas de borne** : rien ne la bannit, donc le cycle
trash → jouée → trash se répète tant que le déclencheur se déclenche et que les ressources
suivent. La version précédente comptait `copies + 1` pour `Super Mega Death Rocket!` — un
chiffre inventé, exactement l'erreur contre laquelle §9.2 met en garde. `maxUses` vaut
désormais `null`, et `selfLooping` dit pourquoi.

**Le contraste avec Flow est écrit dans les règles, pas choisi** : la 829.1.b **bannit** la
copie jouée pour son coût Flow. C'est ce banish qui fait de Flow un usage supplémentaire
fini plutôt qu'une boucle. Retirer cette ligne des règles rendrait Flow non borné lui aussi
— la distinction tient à un mot du règlement, pas à une convention de ce document.

`Endless Riches` (« You may play cards from your trash », sans filtre ni compte) lève le
plafond du **deck entier** : la permission est résolue une fois pour toute l'analyse, pas
par carte.

Les 12 cartes sont figées dans `RiftboundRecursionProfilerTest` avec le même balayage
corpus complet que les 9 de récursion — l'apparition d'une 13ᵉ casse le test au lieu de
changer une borne en silence.

### 9.6 bis Ce qui reste

1. **Recycle / burn out** seulement si la fenêtre d'analyse dépasse un jour le T6. Le burn
   rapproche cette échéance (§9.7) sans encore la franchir.
2. **Croiser `maxUses` avec la probabilité de réunir la boucle.** La borne suppose les
   enablers en main ; savoir *quand* ils y arrivent est une question hypergéométrique déjà
   outillée (KPI 6 : deux groupes simultanément). Les deux axes se rejoindraient là, mais
   il faudrait le dire explicitement dans le payload pour ne pas rendre la borne
   probabiliste par accident.
3. **Observer une borne nulle sur un vrai deck.** Aucune liste préconstruite ne contient de
   carte auto-rejouable ni `Endless Riches` : ce chemin n'est couvert que par des fixtures,
   comme Flow avant l'arrivée des decks Vendetta.

*(Les points « vérifier Flow sur un vrai deck » et « `play` depuis le trash », ouverts
depuis la création de ce document, sont clos : voir §9.4, §9.5 et §9.6.)*

### 9.7 Burn : le trash comme seconde zone d'accès — **modélisé**

Vendetta n'a pas seulement apporté Flow, il a apporté de quoi l'alimenter. `Burn N`
(règle 440) met les N cartes du dessus du Main Deck au trash — une auto-meule
**délibérée**, à ne jamais confondre avec le Burn Out de la règle 431 (l'effet de
remplacement du deck vide). 9 cartes du corpus en portent, **toutes Vendetta**, et le deck
Zed en fait un axe de construction assumé :

| Carte | Section | Copies | Effet |
|---|---|---|---|
| Blade Twirler | main | 3 | `Burn 1` sur un joueur au choix, au premier déplacement du tour |
| Shadow Order Disciple | main | 3 | `Burn 1` optionnel en se déplaçant, pour +1 Might |
| Death Mark | main | 1 | `Burn 3`, **et porte Flow** |
| Shadow Temple | battlefield | 1 | `Burn 3` en tenant le lieu |

Le couplage est le point : brûler remplit son propre trash, et Flow rend jouable ce qui
s'y trouve. Death Mark fait les deux sur la même carte.

**Ça ne change aucun des 10 KPI, et c'est démontrable.** L'ordre du deck est une
permutation uniforme ; à séquence d'actions fixée jusqu'au tour T, `D` positions du dessus
partent en main et `B` en trash. Par échangeabilité, la probabilité qu'une copie donnée
soit dans les `D` cartes piochées vaut `D / 39` — **indépendante de `B`**. Brûler ne rend
pas une carte plus ni moins probable à piocher ; ça ne fait que consommer du deck en
parallèle. Ajouter un `burnByTurn` qui rognerait `mainDeckSize` serait donc faux, et de la
même famille d'erreur que les « copies virtuelles » de §9.2.

Ce que ça change est ailleurs, et c'est **implémenté** dans le KPI 10 :

- **Pour une carte Flow, le trash est une zone d'accès, pas un cimetière.** Sa
  disponibilité réelle au tour T est `P(piochée OU brûlée)`, soit un tirage sur `D + B`
  cartes au lieu de `D` — une hypergéométrique parfaitement ordinaire, seule la population
  « sortie du deck » change de définition. C'est le champ `accessible` du KPI 10, égal à
  `inHand` pour toute carte que le trash enterre vraiment, et strictement supérieur pour
  une carte Flow dès que `B > 0`.
- **`probability` ne bouge pas.** Le coup Flow a son **propre** coût (829.1.a), qui vit dans
  l'AST et non sur la ligne de carte : le replier dans `probability` reviendrait à comparer
  deux coûts différents sous un même nombre. Deux champs, deux questions.
- **La borne `maxUses` n'en bouge pas non plus.** Elle est déjà optimiste : elle suppose la
  cible présente dans le trash quand l'enabler se résout (§9.3). Le burn ne relève pas la
  borne, il rend cette hypothèse plus réaliste — c'est précisément la distinction que
  §9.6 bis-3 propose d'expliciter un jour, jamais de fondre dans le même nombre.
- **`B` est une entrée de l'appelant, pas une dérivation.** Comme `extraDrawsByTurn` (§5) :
  la plupart des burns du corpus sont conditionnels ou optionnels (« quand je me déplace,
  vous pouvez… », « en tenant ce lieu »). Estimer combien se déclenchent au tour 3 est une
  hypothèse stratégique, et la coder en dur serait l'heuristique inventée que
  `PROJECT_GUIDELINES.md` interdit. `burnByTurn` vide ⇒ `accessible == inHand` partout : son
  absence veut dire « pas de burn », jamais « un peu de burn par défaut ».

Ordre de grandeur, sur un 3-of au T1 (5 cartes vues sur 40) : `inHand` vaut 0,3376 et
`accessible` monte à 0,6302 si 6 cartes ont été brûlées. Pour une carte Flow, brûler
**double presque** l'accès — ce qui explique que le deck Zed traite l'auto-meule comme une
ressource et non comme un coût.

Une réserve qui reste : la fenêtre T1–T6 encaisse jusqu'à 10 pioches, et un deck Zed qui
brûle agressivement y ajoute une dizaine de cartes. On reste sous les 39, donc hors burn out
(431.2) — mais c'est la première construction du corpus qui approche cette limite, et
l'hypothèse « la fenêtre d'analyse ne rencontre jamais le fond du deck » cesserait d'être
gratuite si la fenêtre s'étendait. Rien ne garde ce plafond aujourd'hui.

## 10. Utilisation

```php
// Le service est autowiré ; l'analyseur du jeu est résolu depuis $deck->getGame().
$analyse = $deckAnalyseService->analyse($deck);

// Avec des hypothèses explicites.
$analyse = $deckAnalyseService->analyse($deck, [
    'onThePlay' => false,              // on joue second
    'consistencyThreshold' => 0.5,
    'extraDrawsByTurn' => [3 => 2, 6 => 5],
    'burnByTurn' => [3 => 4, 6 => 9],  // auto-meule assumée (§9.7)
]);

// Clefé par Card::getOriginId(). Valeur réelle mesurée sur « Annie Proving Grounds » :
// ['<originId>' => ['name' => 'Disintegrate', 'copies' => 3, 'probability' => 0.2838], …]
$analyse->getOpeningHandProbabilities();
$analyse->getParameters();                // les hypothèses effectives du calcul
$analyse->getComputedAt();

// KPI 2 : trois lectures. Valeur réelle mesurée sur « Annie Proving Grounds » :
// ['ogn-170-298' => ['name' => 'Morbid Return', 'copies' => 3,
//                    'byTurn' => [1 => 0.345224, …, 4 => 0.508152, 6 => 0.600175],
//                    'atLeastByTurn' => [1 => [2 => 0.038297, 3 => 0.001094], …],
//                    'medianTurn' => 4, 'thresholdTurn' => null], …]
$analyse->getCumulativeDrawProbabilityByTurn();

// KPI 10 : « en main » et « payable » réunis. Valeur réelle mesurée sur « Shen » :
// ['ogn-043-298' => ['name' => 'Charm', 'copies' => 2, 'energy' => 1, 'power' => 1,
//                    'domains' => ['calm'], 'runesInDomain' => 6,
//                    'byTurn' => [1 => ['runesChannelled' => 2, 'affordable' => true,
//                                       'inHand' => 0.242915, 'colour' => 0.772727,
//                                       'probability' => 0.187707], …]], …]
$analyse->getPlayability();

// Axe séparé : une borne d'usage, pas une probabilité (§9). `maxUses` à null = non bornée.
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
