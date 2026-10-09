# Task 159 — Les neuf battlefields d'OGN : Trifarian War Camp / Windswept Hillock, Aspirant's Climb, The Grand Plaza, Bandle Tree, Fortified Position, Hallowed Tomb, Reckoner's Arena, The Dreaming Tree

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 11 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-25 (plan 26, première task)**, au merge de la 158 qui ferme le plan 25. La pile
OGN tient en 32 impressions et 22 textes ; celle-ci prend **tous les battlefields**, parce qu'un
battlefield est dans **une liste sur deux** du corpus (Aspirant's Climb dans six, Windswept Hillock
dans six, Trifarian War Camp dans cinq) : c'est la task du plan qui bouge le plus de parties, et la
paire de référence avec elle. Règles du plan 24 inchangées. **Les numéros de règle ci-dessous ont été
relus dans le texte du règlement, pas trouvés par mot-clef** ; l'agent les confirme quand même au
`grep` avant de les écrire (les tasks 154 à 158 en ont corrigé trente-cinq au total).

## Le fait — RELEVÉ par `var/set-coverage.php` (main `14439c8d`, 2026-09-25 : 160/667/353, OGN 32)

| Carte | Rang | Refus | Détail | Listes du corpus |
|---|---|---|---|---|
| Trifarian War Camp | 294 | `unsupported_ability` | `static:target:each:any` | Garen PG, Viktor CD, Azir, Rumble, Vex |
| Windswept Hillock | 297 | `unsupported_ability` | `static:target:each:any` | Renekton Nexus, Renekton Draft, Ambessa, LeBlanc, Rumble, Ornn Poro |
| Aspirant's Climb | 276 | `unsupported_ability` | `static:victory_score_modifier` | **Lux PG**, Voilbear, Annie PG, Baron, Lux Infinite Combo, Yi PG |
| The Grand Plaza | 293 | `unsupported_effect` | `win_game` | **Garen PG**, Viktor CD |
| Bandle Tree | 278 | `unsupported_ability` | `static:granted_permission:hide_additional_card_here` | Teemo Turbo Tempo, Vex |
| Fortified Position | 279 | `unsupported_node` | `modifier:duration:this_combat` | Yi PG |
| Hallowed Tomb | 281 | `unsupported_effect` | `optional:return:to:champion_zone` | aucune |
| Reckoner's Arena | 286 | `unsupported_node` | `activate_triggers` | aucune |
| The Dreaming Tree | 292 | `unsupported_trigger` | `ordinal:filtered_subject:location` | aucune |

## 1. Trifarian War Camp et Windswept Hillock — une passive de battlefield sur « *units here* » (199.1, 477.1, 477.2, 190.6)

« *Units here have +1 Might. (This includes attackers.)* » / « *Units here have [Ganking].* » Une
passive continue dont la population est **toute unité à cette Location, de tout contrôleur**
(« units here », sans « friendly »), qui suit les entrées et sorties sans rien stocker : la Might se
recalcule à chaque lecture (`LayersResolver`, couche 477.1 pour la Might, 477.2 pour le mot-clef), et
`FriendlyGrant` ne convient pas parce qu'il filtre le contrôleur. Le refus `static:target:each:any`
dit exactement ça : `each` sans restriction de camp. Un battlefield est un objet à sa propre Location
(199.1), donc « here » se lit comme la Location de la source. Son contrôle ne change rien à la
passive (190.6 ne parle que des capacités à choix ; une passive sans « you » s'applique
uncontrolled aussi). C'est la brique la plus rentable de la task : deux textes, onze listes.

## 2. Aspirant's Climb — « *Increase the points needed to win the game by 1* » (194.3, 194.3.a, 194.2)

Le Victory Score vaut 8 par défaut (194.3) et « card effects may alter » (194.3.a). `Boardgame` porte
déjà un `victoryScore` (lu par la projection et par `NearVictoryShape`) ; ce qu'il faut est une
passive de battlefield qui le **dérive** (jamais stocké : 8 + le nombre d'Aspirant's Climb sur le
Board) et un `LayersResolver` ou équivalent qui réponde « quel est le Victory Score maintenant ».
La 194.2 lit ce nombre au Cleanup ; la condition de fin de partie doit lire la valeur dérivée. **Elle
est dans Lux Proving Grounds : la référence Lux/Garen bouge**, et c'est attendu — dire de combien.

## 3. The Grand Plaza — « *When you hold here, if you have 7+ units here, you win the game* » (195, 383.4, 190.6.d)

195 : « *A player also wins the game if an effect instructs them to do so* ». Un déclencheur « hold »
(déjà émis pour les battlefields qui l'écoutent — vérifier que l'événement existe, sinon c'est
la première écriture), une condition de compte (7+ unités du contrôleur ici, un `DerivedAmount`
de zone), et une instruction `win_game` que `ExecutableEffect` n'a pas : elle conclut la partie
par le chemin de `conclude` (le monopole de la 472, `.agent/routing.md`) et **jamais** par une
écriture de statut à part. « You » est le contrôleur du battlefield (190.6.d). Dans Garen PG et
Viktor CD.

## 4. Bandle Tree — « *You may hide an additional card here* » (107.3.b, 107.3.b.1, 107.3.b.2, 421.1)

L'occupation maximale d'une Facedown Zone est 1 (107.3.b) et « can increase or decrease »
(107.3.b.1). `Battlefield` porte déjà `occupancy` et `Hide` la lit ; `GrantedPermission` a déjà
l'identifiant `hide_additional_card_here`. Il manque la lecture : l'occupation d'un battlefield est
**dérivée** (1 + les permissions actives sur cette Location), jamais stockée. 107.3.b.2 : si elle
redescend sous le nombre de cartes présentes, le contrôleur en met la différence à la trash — à
écrire, puisque Bandle Tree peut quitter le Board (un Cleanup le fait).

## 5. Fortified Position — « *It gains [Shield 2] this combat* » (466.7.c, 814.1.c, 814.2, 383.4.f)

Un Defend Trigger (383.4.f : « *When you defend here* », première prise de la désignation Defender)
qui accorde un mot-clef à valeur (814.1.b) pour une durée **this combat** : « *All "this combat"
effects expire simultaneously* » à la fin du combat (466.7.c). `DelayedWindow` sait `ThisTurn` ; il
lui faut `ThisCombat`, dont l'expiration est un pas du Combat Cleanup. Shield se **somme** (814.2) si
l'unité en a déjà. « choose a unit » : n'importe laquelle (les deux camps).

## 6. Hallowed Tomb — « *return your Chosen Champion from your trash to your Champion Zone if it is empty* » (108.3.c, 108.3.c.1, 705.1)

108.3.c.1 : le retour n'est possible que si la zone est vide — c'est la condition écrite sur la
carte, et la règle la rend obligatoire même sans elle. `PlacementDestination` connaît la Champion
Zone (14 fichiers) ; le refus `optional:return:to:champion_zone` dit que le `return` n'a pas cette
destination. 705.1 : les buffs ne suivent pas. « When you hold here » : même déclencheur que la Plaza.

## 7. Reckoner's Arena — « *activate the conquer effects of units here* » (383.4.g, 383.4.g.1, 383.4.c)

La 383.4.g.1 cite la carte elle-même : pour chaque unité ici, on vérifie la condition de ses Conquer
Effects **comme si** la partie « conquer » était remplie, et on pose les déclenchées qui passent. Ce
n'est pas un `for_each` d'instructions : c'est une **émission synthétique** d'événements conquer
pour ces unités (avec les conditions restantes évaluées normalement — 383.4.g.1, seconde moitié).
`activate_triggers` n'existe qu'à la grammaire (`EffectWrapperParser`, `ChainYield`).

## 8. The Dreaming Tree — « *When a player chooses a friendly unit here with a spell for the first time each turn, they draw 1* » (383.3.e, 383.3.e.1, 355)

La 150 l'a nommée `ordinal:filtered_subject:location`. Trois choses : un événement « une unité a
été choisie (ciblée) par un sort » — à émettre au moment où les cibles sont figées (355), s'il ne
l'est pas encore ; un filtre de sujet « friendly [du contrôleur du battlefield] et here » ; et « for
the first time each turn » par **joueur** (383.3.e.1 : déjà accompli ce tour → ne déclenche pas),
un compte dans `TurnLedger` clefé (source, joueur). « They » = le joueur qui a choisi.

## Ce qui existe (fichiers ; lignes relues sur `main` au lancement)

- `Game/Layers/LayersResolver.php`, `FriendlyGrant.php`, `ActiveEffect.php`, `PassiveAbility.php`,
  `ContinuousGrantShape.php` ; `Game/Boardgame.php` (`victoryScore`), `NearVictoryShape.php`,
  `RiftboundSessionProjection.php` ; `Game/Battlefield.php` (`occupancy`), `Game/Action/Hide.php`,
  `RiftboundHideView.php`, `Game/Layers/GrantedPermission.php` ;
- `Game/Effect/DelayedWindow.php`, `Game/Cleanup/*` (Combat Cleanup, la 157 y a écrit
  `CombatTieReplacementShape`), `Game/Turn/RiftboundTurnEngine.php` ;
- `PlacementShape.php`, `PlacementDestination.php`, `RiftboundCardLocator.php` (Champion Zone) ;
- `Game/Trigger/*` (émission de `conquer`, `hold`), `TurnLedger.php`, `RiftboundTriggerDetector.php`
  (`#le-nieme-objet-filtre`) ; `Ast/Grammar/EffectWrapperParser.php` (`activate_triggers`).

## Tranches

- **T1** — n°1 (les deux passives « units here »), n°2 (Aspirant's Climb), n°4 (Bandle Tree) : trois
  lectures dérivées, aucun stockage.
- **T2** — n°3 (Grand Plaza, `win_game` par `conclude`), n°6 (Hallowed Tomb), n°5 (Fortified Position,
  `ThisCombat`).
- **T3** — n°7 (Reckoner's Arena), n°8 (The Dreaming Tree).
- **T4 — la mesure** : couverture globale ET par Set ; Lux/Garen (**14-16 / 20 309** — les deux
  listes portent un battlefield de cette task, l'écart est attendu, le dire par quoi), `Renekton
  Nexus` / `Garen Proving Grounds` (Windswept, Trifarian, Plaza), `Teemo Turbo Tempo` / `Voilbear
  Dragon Storm` (Bandle Tree, Aspirant's Climb), 30 parties chacune, 0 gel ; le nombre de parties
  gagnées par la Plaza et le Victory Score effectif dans les parties à Aspirant's Climb ; Hallowed
  Tomb, Reckoner's Arena, Dreaming Tree : tests de moteur ; `make db-e2e`, `make js-e2e`, indices.

## Sortie attendue

−9 textes OGN (9 impressions) : OGN 32 → 23 ; un schéma possible pour `ThisCombat` (si la fenêtre
doit survivre à un snapshot pris en plein combat : 1.66 avec l'ADR 0097, à dire), aucun pour le
Victory Score ni l'occupation (dérivés).

## Livrée

Worktree `agent-task-159`, commits `Task-159 T1` → `T5`, **opus-moteur**, 2026-09-25.

- **T1** — les trois lectures dérivées, aucun stockage. `Trifarian War Camp` / `Windswept Hillock` :
  « *units here* » sans camp (`FriendlyGrant::$anySide`), le carton d'un Battlefield balayé par
  `LayersResolver` (`#le-carton-du-lieu`, 199.1), contrôlé ou non (190.6) ; +1 [M] à la couche
  arithmétique (477.3), `[Ganking]` à la couche Ability (477.2). `Aspirant's Climb` : `VictoryScoreShape`
  et `VictoryScore::of()` — le nombre du Mode plus les passives du Board —, lu par le Victory Check
  (472 / 194.2, `Cleanup::victoryScore()`), le Final Point (471.1.b), la 431.3.c.1 (`BurnOut`), le
  « *near victory* » (469.1) et la projection. `Bandle Tree` : `GrantedPermission::HideAdditionalCardHere`
  et `PermissionGrants::maximumOccupancy()` (107.3.b / 107.3.b.1, 190.6.d), le même site pour l'offre
  (`RiftboundHideView`) et l'exécution (`Hide`).
- **T2** — `The Grand Plaza` : `ExecutableEffect::WinGame` (195), `Boardgame::winGame()` écrit la fin de
  partie comme la 472 et `conclude` la constate — aucune écriture de statut à part ; « *7+ units here* »
  se compte à la source (`#un-compte-ici`, un Battlefield étant sa propre Location dans
  `BoardPopulation::matching()`). `Hallowed Tomb` : `PlacementDestination::ChampionZone` vérifiée vide
  à chaque carte (108.3.c.1), le Chosen Champion comme statut posé au montage (`CardInstance`
  `#chosen-champion`, `TargetState::ChosenChampion`, 103.2.a.3), et le « *you may* » d'une branche hissé
  au rang du `conditional`, posé seulement si la condition tient (`#le-you-may-dune-branche`, 383.3.a.3).
  `Fortified Position` : `EffectDuration::ThisCombat`, retirée par `CombatProcess::resolveCombat()`
  (466.7.c) ; le Shield accordé se somme (814.2). Schéma **1.66**, [ADR 0097](../adr/0097-schema-1-66-ce-combat-le-chosen-champion-et-le-lieu-dun-choix.md).
- **T3** — `Reckoner's Arena` : `ActivatedTriggersInstruction`, un `conquered` synthétique par siège qui
  a des unités ici, entendu d'elles seules (`EmittedEvent::$activatedFor`) et jamais inscrit au registre
  (`Boardgame::emitActivation()`, 383.4.g.1) ; grammaire : « *units here* » enregistré sur `of`.
  `The Dreaming Tree` : `EventFact::ChosenAt` noté par `ChainProcess::finalize()` (355.8), « *here* » d'un
  `chosen` comparé au lieu noté (`TriggerListener::hearsAChoiceHere()`), le premier choix par un sort de
  CHAQUE joueur relu sur le registre, charge utile comprise (383.1, 355.9.a.2).
- **T4** — la mesure, ci-dessous, et la réparation du plateau `attaque-cible`. **T5** — la documentation.

### Écarts au cadrage, nommés

1. **Numéros de règle corrigés** (relus au `grep`) : **477.1** (cité pour le +1 [M] de Trifarian) est la
   couche Trait — un accord de Might est la couche Arithmetic, **477.3** ; **383.3.e / 383.3.e.1** (cités
   pour « *for the first time each turn* ») bornent une déclenchée « *once / N times each turn* » — la
   règle est **383.1 / 383.1.b** (« *the [Nth] time* »), et « *chooses* » est un Targeting Effect
   (**383.4.b**, 355.6) ; **355** nu est précisé en **355.8** (le choix figé à la finalisation). Les
   autres (199.1, 190.6, 194.2-194.3.a, 195, 383.4.f, 466.7.c, 814.1.c, 814.2, 107.3.b-107.3.b.2, 421.1,
   108.3.c-108.3.c.1, 705.1, 383.4.g-383.4.g.1, 383.4.c) sont justes.
2. **Un schéma est monté, et le cadrage ne l'attendait que pour `ThisCombat`** : la **1.66** porte trois
   valeurs — `this_combat`, `chosenChampion` et `chosen_at` (ADR 0097). Le Chosen Champion n'est pas
   dérivable du plateau une fois la carte sortie de sa zone (deux champions partagent le tag d'une Legend,
   103.2.a.2), et le lieu d'un choix passé ne l'est pas non plus.
3. **« *first time each turn* » se compte PAR JOUEUR sur les FAITS**, pas par un compte de départs clefé
   (source, joueur) comme le cadrage le proposait : un choix qui n'a pas fait partir la capacité compte
   quand même (383.1), et le registre reste la seule source.
4. **La 107.3.b.2 n'est PAS écrite** : aucun Battlefield ne quitte le Board dans ce moteur, et une perte
   de contrôle met déjà toute la Facedown Zone au Trash (`Cleanup`) — l'occupation ne redescend jamais
   sous le compte. Écrire la mise au Trash de la différence serait un choix du contrôleur sans occupant.
5. **Deux défauts préexistants corrigés en passant** : `Protective Sands` (ven-162-166) compilait une
   porte de coût dans une branche que `branch()` n'arrête pas — la paire `Renekton Nexus` / `Garen Proving
   Grounds` du cadrage **plantait à la première graine** sur `main` (`Rule 340.1: instruction "cost_gated"
   is neither a Game Action nor a layered effect`) ; elle est refusée par son nom
   (`conditional:branch:cost_gated:suspends`, VEN +1). Une condition d'effet « *N units here* » ne recevait
   aucun sujet et répondait non par construction (`#un-compte-ici`).
6. **`Gutter Palace` (unl-088-219) aurait ENTRÉ faux** avec `win_game` : la grammaire jetait « *at
   battlefields* » de « *exactly 4 units at battlefields* », donc le compte aurait lu tout le Board, Base
   comprise. Le lieu est enregistré (`zone.allLocations`, la forme plurielle du schéma 2.162) et la carte
   garde un refus nommé (`conditional:existence:zone:role:none`). Deux artefacts changent sur 1 180
   (`ogn-286-298`, `unl-088-219`) ; le schéma CardAst ne monte pas.
7. **Entrantes non annoncées** : `Fiora, Peerless` ×2 (sfd-110-221, sfd-110a-221, « *double my Might this
   combat* »). **Descendent d'une couche** : `Brush` (unl-t03, `optional:replace`), `Kinkou Temple` et
   `Black Flame Altar` (`static:target:filter:hasKeywordIds`) ; `Sprite Fountain` change de nom
   (`activate_triggers:card_played`).
8. **Paire ajoutée** : `Rumble Mecha Zero Battering Ram` / `Garen Proving Grounds` (Trifarian ×2, Windswept,
   Plaza), mesurée avant et après, parce que la paire `Renekton Nexus` n'avait pas d'« avant » exploitable.
9. **Le plateau `attaque-cible` est réparé** par un `chain:pass_priority` de plus au pas 92 : sur la
   graine 4 le siège CPU répond désormais par une Chain avant le focus (371 → 375 pas).

### Hors périmètre, et qui le reste

- la 107.3.b.2 (voir l'écart n°4) ;
- une continuation qui reprenne DANS une branche (`Protective Sands`) ;
- `Gutter Palace` (`conditional:existence:zone:role:none`), `Sprite Fountain` (`activate_triggers:card_played`),
  `Brush` (`optional:replace`), `Kinkou Temple` / `Black Flame Altar` (`hasKeywordIds`) ;
- ce qu'un siège CPU DÉCIDE du « *you may* » de `Hallowed Tomb` (ADR 0065) ;
- une remontée plateau consignée, zéro JS : `plateau.md#deux-cartes-cachees-au-navigateur`.

<a id="mesures"></a>
## Mesures

<a id="couverture-159"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`a1a507bf`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 160 / 667 / 353 | **160 / 677 / 343** |
| refusées OGN / SFD / UNL / VEN | 32 / 100 / 119 / 102 | **23 / 98 / 119 / 103** |

Les neuf battlefields entrent au second compte (« sans effet » : leurs capacités sont des déclenchées et
des passives, aucune n'est un effet de carte jouée).

| Carte | avant | après |
|---|---|---|
| `Aspirant's Climb` (ogn-276-298) | `static:victory_score_modifier` | **entre** (T1) |
| `Bandle Tree` (ogn-278-298) | `static:granted_permission:hide_additional_card_here` | **entre** (T1) |
| `Trifarian War Camp` (ogn-294-298) | `static:target:each:any` | **entre** (T1) |
| `Windswept Hillock` (ogn-297-298) | `static:target:each:any` | **entre** (T1) |
| `The Grand Plaza` (ogn-293-298) | `win_game` | **entre** (T2) |
| `Hallowed Tomb` (ogn-281-298) | `optional:return:to:champion_zone` | **entre** (T2) |
| `Fortified Position` (ogn-279-298) | `modifier:duration:this_combat` | **entre** (T2) |
| `Fiora, Peerless` ×2 (sfd-110-221, sfd-110a-221) | `double:duration:this_combat` | **entrent**, non annoncées (T2) |
| `Reckoner's Arena` (ogn-286-298) | `activate_triggers` | **entre** (T3) |
| `The Dreaming Tree` (ogn-292-298) | `ordinal:filtered_subject:location` | **entre** (T3) |
| `Protective Sands` (ven-162-166) | exécutable, **plantait en partie** | refusée, `conditional:branch:cost_gated:suspends` |
| `Gutter Palace` (unl-088-219) | `win_game` | `conditional:existence:zone:role:none` |
| `Brush` (unl-t03) | `static:target:each:any` | `optional:replace` |
| `Kinkou Temple` (ven-159-166), `Black Flame Altar` (unl-208-219) | `static:target:each:any` | `static:target:filter:hasKeywordIds` |
| `Sprite Fountain` (unl-078-219) | `activate_triggers` | `activate_triggers:card_played` |

**−9 textes OGN (9 impressions)**, la sortie attendue, et **−10 refusées** au total (+2 SFD entrantes, +1 VEN
refusée). Diff de corpus CardAst (liaisons canonisées) : **2 artefacts sur 1 180** ; `make ast-report`
identique (7 diagnostics non résolus, 15 cas de lacune, 0 contexte non lu).

<a id="cpu-159"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`

« Avant » : rejoué dans ce worktree sur `a1a507bf`, avant la première modification.

| Paire | avant (score / pas / gels) | après (score / pas / gels) | Ce que les battlefields y font |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 14-16 / 20 309 / 0 | **14-16 / 21 111 / 0** | voir ci-dessous |
| `Renekton Nexus` / `Garen Proving Grounds` | **plante graine 1** (Protective Sands) | **1-29 / 14 763 / 0** | Windswept 11, Trifarian 9, Plaza 6 parties |
| `Teemo Turbo Tempo` / `Voilbear Dragon Storm` | 8-22 / 16 977 / 0 | **7-23 / 18 068 / 0** | Aspirant's Climb 15, Bandle Tree 11 parties |
| `Rumble Mecha Zero Battering Ram` / `Garen Proving Grounds` | 12-18 / 15 227 / 0 | **11-19 / 15 115 / 0** | Trifarian 20, Windswept 8, Plaza 6 parties |

**La nouvelle référence Lux/Garen est 14-16 / 21 111**, et elle bouge par **`Aspirant's Climb` seul** :
tiré dans **11** parties sur 30 (Victory Score effectif **9**), il allonge **9** graines (1, 2, 7, 8, 12,
13, 14, 21, 28 — demi-tours moyens 23,2 → 24,1, +802 pas), et **aucune graine sans lui ne bouge** —
`Trifarian War Camp` (9 parties) et `The Grand Plaza` (6) ne changent aucune issue. Le score ne change pas.

**`The Grand Plaza` n'a gagné AUCUNE des 120 parties** (0 victoire à moins que le Victory Score effectif) :
sept unités amies au même Battlefield à un Hold n'arrivent sur aucune paire. **0 gel sur 120 parties.**
`Hallowed Tomb`, `Reckoner's Arena` et `The Dreaming Tree` ne sont dans aucune liste montable : leurs
tests de moteur sont `BattlefieldTriggersTest` et `BattlefieldActivationsTest`, ceux de T1
`BattlefieldPassivesTest`.

<a id="e2e-159"></a>
### Les plateaux pré-montés — `make db-e2e`, `make js-e2e`

`attaque-cible` (Garen / Lux, graine 4) refusait `showdown:pass_focus` au pas 92 — « *not a legal action
while a Chain is resolving* » : un `chain:pass_priority` de plus le répare (375 pas). Les huit scénarios
se montent, `make js-e2e` rend **68 passed**.

<a id="batteries-159-fin"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **3 806 tests, OK** (3 notices PHPUnit préexistantes) — 3 796 avant ; `make test-suites-check` vert |
| `make stan`, `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make db-e2e` puis `make js-e2e` | **68 passed** |
| `make docs-check`, `make rules-check`, `make moteur-check GAME=riftbound` | verts ; `make moteur-index GAME=riftbound`, `make rules-index GAME=riftbound` (144 citations vers un numéro inexistant, inchangé), `make adr-index`, `make measures-index` régénérés |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md` — `#gagner-par-une-instruction` (neuve) ;
- `…/03-fenetres-continuations-et-regards.md` — `#le-you-may-dune-branche` (neuve) ;
- `…/04-cout-en-resolution.md` — `#une-porte-dans-une-branche` (neuve) ;
- `…/05-destinations-modes-et-retrait.md` — `#la-champion-zone` (neuve) ;
- `…/07-etat-dentree-replacement-retardees.md` — `#ce-combat` (neuve) ;
- `…/08-cacher-et-face-cachee.md` — `#une-carte-cachee-de-plus` (neuve) ;
- `…/11-conditions-de-plateau.md` — la phrase sur le carton d'un Battlefield, réécrite au présent ;
- `…/12-montants-derives.md` — `#le-victory-score-courant` (neuve) ;
- `…/17-sujet-des-declenchements.md` — `#activer-les-conquer`, `#un-choix-ici` (neuves) ;
- `…/18-charge-utile-et-structure-du-tour.md` — `#les-deux-camps` (neuve), la phrase « *reste refusé* » réécrite au présent ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.66** de la table des versions ;
- `src/Plugin/Riftbound/.agent/plateau.md` — une remontée consignée : `#deux-cartes-cachees-au-navigateur` ;
- `.agent/*.md` racine (`@`-importés) : **rien**.
