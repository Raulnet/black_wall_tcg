# Task 73 — `move` vers une Location CHOISIE (449) : la destination qu'une résolution demande

**Cadrée le 2026-09-05, PREMIÈRE task du plan 8 — affectée à OPUS** (`opus-moteur`, effort
medium, en worktree, **un seul agent à la fois, une commande à la fois**). **Trois ⚖️ avec
recommandation, un quatrième tranché par la règle.** Zéro JS/CSS : la porte navigateur d'une
Location choisie en résolution est une remontée au design, nommée hors périmètre comme celle de
la prédiction (`.agent/plateau.md#predire-au-navigateur`).

**⚖️ CONFIRMÉS par Raulnet le 2026-09-05 (les recommandations, option A partout où une option est nommée).** Ordre du plan 8 validé : 73 → 74 → 75 → 76, chacune lancée au merge de la précédente, un seul agent à la fois.

## Le fait

`move` est « écrit, inatteignable » : le handler existe (`EffectExecutor::moveToBase()`, task-53)
et ne sait rendre une unité qu'**en Base**, parce que la seule destination que le compilateur
accepte est une fonction de l'objet déplacé (`RiftboundEffectCompiler` `#deux-formes-et-pas-une-de-
plus`). Tout `move` dont la destination est **choisie** ou **désignée** est refusé par son nom :

| motif (`make effects-coverage`, 2026-09-05, main `50252c0f`) | cartes | ce que le nœud écrit |
|---|---|---|
| `unsupported_effect: move:to:none` | **5** | `toZone: null` — « *Move a friendly unit* » : la carte ne dit pas où, **le joueur choisit** (449.1) |
| `unsupported_effect: move:to:battlefield` | **3** | `toZone: {zoneId: battlefield, location: {…}}` — une destination **DÉRIVÉE** d'une liaison (`self`, `location_of_binding`, `event_param`) |
| `unsupported_effect: move:from:battlefield` | **4** | un `fromZone` qui restreint l'ORIGINE (« *from a battlefield* ») |
| `targeting_effect: move:*` | **8** | `filter:namedConditions:is_exhausted` ×3, `determiner:any` ×2, `filter:statComparisons` ×2, `determiner:up_to` ×1 |
| `unsupported_node: optional:move` | **9** | « *you may move* » |

Le corpus porte **81 nœuds `move` sur 69 cartes** (mesuré sur les artefacts, schéma 2.156), et
c'est la décision de Raulnet du 2026-09-05 qui ouvre celui-ci : `Ride the Wind` (ogn-173-298,
« *Move a friendly unit and ready it* », `[Action]`) — le combo de Caitlyn nommé par la task-69
`#caitlyn` (« *Caitlyn, Patrolling* » n'active qu'à un Battlefield, et une fois épuisée ne bouge
plus ; ce sort la bouge **et** la réveille).

```
420.2.   Moving is a Limited Action.
420.2.a. Players may only move Game Objects when instructed to do so by Game Effects or costs.
446.1.   A Permanent changing its position from any space on the Board to another space on the
         Board is a Move …
446.3.c. Moving does not use the Chain, nor is it able to be Reacted to.
447.     Moving is defined by the Origin and Destination of the Permanent that is changing locations.
449.     Spells, Abilities, or other effects may cause a Move to occur.
449.1.   The source of the Move will provide details on any restrictions on legality for Destination.
449.2.   Units cannot Move to a Battlefield that already has units from 2 other players present …
450.     The Destination becomes Contested if it is an Uncontested Battlefield not controlled by the
         controller of the Unit or Units that moved.
451.     Units may cause a Non-Combat Showdown when they Move.
452.     Units may cause Combat when they Move.
```

**Ce que la 449 ne dit PAS, et qu'il ne faut pas lui faire dire** : la 144.4 (Base → Battlefield,
Battlefield → Base) borne le **Standard Move** (420.2.b, 448), pas un Move par effet. « *Move a
friendly unit* » sans autre précision autorise **toute** Location du Board autre que l'origine
(446.1), Battlefield → Battlefield compris, sans `[Ganking]` (810.1.c.1 ne parle que du Standard
Move). La 449.2 est vide en Duel (deux joueurs).

## Mesure d'entrée (à rejouer AVANT d'écrire une ligne)

Coverage **42 / 225 / 913**, inert 1 ; les cinq lignes du tableau ci-dessus avec **le nom de chaque
carte** (le rapport ne les liste pas par détail : `--format=json --output=` puis relire) ; les
listes de corpus (plateau vide / une unité) ; `game:measure` Lux/Garen 30 parties sous `deck_plan`
(attendu : 24-6, 12 645 pas, la référence de la 72) ; **la paire de Caitlyn** — un deck du corpus
qui porte `Ride the Wind` ET `Caitlyn, Patrolling`, à trouver par `grep` dans
`Resources/Decks/*.txt` ; s'il n'y en a aucun, le dire et mesurer la paire qui porte le plus de
copies de `Ride the Wind`.

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php:456` — le bras `ExecutableEffect::Move` ;
  `:863` `moveToBase()` `#la-destination-se-derive` (« *Le champ arrivera avec la SECONDE
  destination — un Battlefield lié* ») ; `:596` `readyTarget()` — le second pas de `Ride the Wind`
  (`ready` sur `target_binding`) passe par `onBoard()` avec `targetInstanceId ?? chosen`, donc la
  liaison au pas 0 doit déjà se lire par `boundToStep` : **vérifier avant d'écrire**, c'est peut-être
  gratuit ; `:203` `execute()` — rend le rang où la résolution s'arrête, `?int` ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php` ~`:4630-4720`
  `assertZoneShape()` `#zone-de-destination` — le refus `move:to:none` cite la 449.1 (« *un nœud sans
  destination ne dit pas où, donc l'honorer serait choisir à la place de la carte* » : c'est
  exactement ce que cette task fait **demander** au lieu de refuser) ; `#fromzone-est-refuse` ;
  `:4639` la table des deux formes ;
- `src/Plugin/Riftbound/Game/Action/StandardMove.php:219` `perform()` (le Standard Move, 144 —
  coût, moment, 450-452) ; `:301` `byInstruction()` (le Move par effet, 420.2.a — **déjà appelé avec
  un `PlayLocation`** : lire ce qu'il fait des 450/451/452 quand la destination est un Battlefield,
  ce que `moveToBase()` n'a jamais exercé) ; `:143` `destinations()` et `isValidDestination()` ;
- `src/Plugin/Riftbound/Game/Play/PlayLocation.php:67` `base()`, `:73` `battlefield(int)`, `:87`
  `fromId()`, `:120` `id()` — le vocabulaire d'une Location est déjà fermé et sérialisable ;
- `src/Plugin/Riftbound/Game/Play/SuspensionStage.php:63-193` — six arrêts, `:199` leur règle,
  `:222` / `:239` les deux prédicats ; `Predict` (task-61) est le modèle d'un stage ajouté : les
  sites touchés sont listés dans `docs/tasks/task-61-hunt-quick-draw-vision.md:202` ;
- `src/Plugin/Riftbound/Game/Play/PlayCard.php:248` `choose('location', …)` — la Location de la
  355.2 vit **déjà** dans `ChainItem::$choices` sous cette clef, **posée à l'annonce** ; `:1095`
  l'arrêt `Target` ; `:1322` `resumeResolution()` ; `:1550` et `:2240` les deux lecteurs ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php:240`
  `resolveObviousChoices()` — « *une question à réponse unique ne se pose pas* » ; `:120`
  `outstanding()` ; `:341` `satisfiable()` ;
- `src/Plugin/Riftbound/Game/Boardgame.php:572` `SCHEMA_VERSION = '1.33'` ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatPolicyResolver.php:212-221` — le profil
  complet, une politique par genre d'attente ; `Game/Decision/Predict/KeepsTopCardPolicy.php` — le
  dixième aveu, le modèle d'une politique de plus ;
- `.agent/routing.md` § `awaiting.detail` — `choice` a QUATRE sources (422.1.a, 383.3.b, 355.3,
  436.1) et « *une source de plus n'est pas un genre de plus* » ; `mode:{stepIndex}:{rank}` est le
  précédent d'un `choice` qui ne désigne **pas une instance**.

## Spécification — trois tranches, un commit chacune

### T1 — la destination CHOISIE (`move:to:none`), demandée en résolution

1. **⚖️ n°1 — OÙ le choix se pose : en résolution, par un `SuspensionStage` de plus, jamais à
   l'annonce.** La 355.2 choisit la Location d'une **unité jouée** à l'étape 2 ; ici l'objet déplacé
   est une **cible** (355.8) qui peut avoir bougé ou disparu entre l'annonce et la résolution
   (359.3.e.5), et la 449.1 fait porter la légalité de la destination par « *the source of the
   Move* » — au moment où il a lieu. **Option A (recommandée)** : `SuspensionStage::Location`
   (`'location'`, règle 449.1), rendu par `execute()` au rang du `move` comme `Target` l'est au
   rang d'une cible ; **option B** : choisir à l'annonce et stocker sous `choices['location']` —
   refusée d'avance : cette clef porte déjà la 355.2 d'une unité jouée, et un sort n'en a pas.
   Schéma **1.34** (une valeur de plus dans `suspended.stage`, la règle des ADR 0023/0027/0029 :
   « *un payload 1.33 signifie : tout arrêt est l'un des six précédents* »), ADR **0046**.
2. **⚖️ n°2 — la FORME servie : un `choice` de plus, dont les candidates sont des LOCATIONS et non
   des instances.** `detail = {stepIndex, source, locations: [{id, index|null, name}]}` — la forme
   des `modes` (355.3) plutôt que celle des `candidates` : on ne désigne pas un objet, on nomme une
   case. Identifiant `location:{stepIndex}:{locationId}` (le vocabulaire de `PlayLocation::id()`,
   `base` ou `battlefield:N`), et **pas** `choice:` (qui porte une instance) ni `mode:` (un rang).
   **Non masqué** (le Board est public, 107.1.d). Une cinquième source du genre, aucun genre de
   plus — `AwaitingKindProducerTest` et `SeatDecisionContractTest` doivent tenir tels quels.
3. **⚖️ n°3 — QUELLES Locations sont légales** : toutes les Locations du Board **sauf l'origine**
   (446.1, « *from any space … to another* ») — la Base du contrôleur et **chaque** Battlefield,
   `[Ganking]` non requis (144.4 ne borne que le Standard Move). **Tranché par la règle**, avec
   deux bornes écrites : la 447.2.a/b est vide en Duel, et la 449.2 aussi. Ce que le nœud
   restreint (`toZone.location.filter`, ex. `is_open`, `controller: enemy`) est **T2**. **En Duel
   la question a toujours au moins deux réponses** (depuis la Base : deux Battlefields ; depuis un
   Battlefield : la Base et l'autre Battlefield), donc `resolveObviousChoices()` n'a rien à
   trancher ici — l'écrire quand même dans un test, pour le jour d'un filtre de T2 qui ne laisse
   qu'une case.
4. **L'exécution** passe par `StandardMove::byInstruction()` avec la `PlayLocation` choisie — le
   **même** exécuteur que la Base (`#jamais-deux-listes` posé sur un déplacement) ; lire ce qu'il
   fait des **450** (Contested), **451** (Showdown) et **452** (Combat) sur une destination
   Battlefield, ce que la Base n'exerçait pas, et le tenir par un test : une unité amie déplacée
   sur un Battlefield adverse non contesté le **conteste** (450), et une unité déplacée là où
   l'adversaire a des unités ouvre un Showdown (451) ou un Combat (452) **à la résolution**, pas
   après un Cleanup de plus.
5. **Le second pas de `Ride the Wind`** — `ready` sur `target_binding` : vérifier que `readyTarget()`
   lit la liaison (`boundToStep`) ; sinon c'est le seul ajout à l'exécuteur. Une unité qui a bougé
   en Combat ou en Showdown puis se réveille est le cas que le corpus écrit — test.
6. **La politique CPU** : `first_location` (un aveu — la première Location offerte, la Base en
   tête, comme `destinations()` les énumère pour le Standard Move), `decided_by` le nomme, `kind =
   choice`. **Pas de `best_score`** dans cette tranche : `BestScore*` note des **actions** portant
   une instance, et une Location n'en porte pas — le jour venu, ce sera `contested_battlefield` et
   `enemy_controlled` relues sur une case (`ActionFeature` les lit déjà pour `move:` en Main
   Phase), c'est-à-dire une lecture existante ; à nommer, pas à écrire.
7. **Coverage** : `move:to:none` **5 → N** ; la somme close **5 = entrées + motifs suivants**, carte
   par carte.

### T2 — la destination DÉRIVÉE (`move:to:battlefield`) et RESTREINTE

8. **Une destination liée se DÉRIVE au moment de l'exécution** — `Boardgame::locationOf()` sur
   l'instance que la liaison désigne (`location_of_binding`, `self`, `self_before_move`) — et ne se
   demande à personne : « *move your unit there* » (`Stormbringer`, ogn-250-298, après un
   `deal_damage` à un Battlefield). Le compilateur refuse aujourd'hui parce que « *la table de
   liaisons rend le rang d'un PAS, pas l'index d'un lieu* » (`#zone-de-destination`) : ce qu'il faut
   n'est pas une table de plus mais une **lecture au plateau** au rang de l'exécution — le régime
   de `#la-destination-se-derive` étendu à une liaison. `event_param` (`to_location`, `battlefield`)
   n'a pas de charge utile dans `EmittedEvent` (task-71, famille F) : **refusé par son nom**, pas
   forcé.
9. **Un `toZone.location.filter`** (`is_open`, `controller: enemy`, `is_different_location`,
   `containsFilter`) restreint les candidates de T1 — écrire les prédicats de Location qui ont un
   occupant **et** un fait de plateau (`is_open` = aucune unité, `controller` = 190) ; refuser les
   autres par leur nom (`move:to:battlefield:filter:{champ}`).
10. **`fromZone`** (4 cartes, « *from a battlefield* ») — une restriction sur la CIBLE, pas sur la
    destination : `TargetRequirement::$atBattlefield` existe déjà (`:124`). Si c'est bien la même
    lecture, la brancher ; sinon nommer pourquoi.

### T3 — la mesure, et le combo de Caitlyn

11. `game:measure` Lux/Garen graine par graine (attendu : identique — dire si un des deux decks
    porte un `move` à destination choisie) ; **la paire de Caitlyn** sous `deck_plan` : combien de
    `Ride the Wind` joués, sur quelle Location (`first_location` choisira la Base — le dire, c'est
    la mesure de l'aveu), combien de `Caitlyn, Patrolling` activées **après** un Move par effet
    (le combo de la 69 `#caitlyn`, confronté pour la première fois). Publier tel quel.
12. Documentation : ce dossier ; `.agent/database.md` (1.34 + ADR 0046, ligne du tableau) ;
    `.agent/routing.md` (`choice` — cinq sources, la ligne `location`) ; `.agent/moteur.md` (le
    tableau des `kind`, `SuspensionStage` sept arrêts, la ligne « *`move` vers un Battlefield CHOISI
    n'a pas de handler* » de « Ce que l'OFFRE porte » **remplacée** par l'état courant, jamais
    barrée — `.agent/conventions.md` § « Où va l'historique ») ; `.agent/plateau.md` (la porte
    navigateur d'une Location en résolution : **remontée nommée**, zéro JS — un `choice` dont les
    candidates sont des cases et non des cartes n'a aucun module qui réponde) ;
    `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, la somme close des 5 + 3 + 4, listes de corpus, schéma **1.34**,
`SuspensionStage` **7**, `session_decisions.decided_by` gagne `first_location`. `make test` /
`test-suites-check` / `stan` / `cs` / `rules-check`, `make db-e2e` (une clef de plus dans
`suspended.stage`, les scénarios ne la lisent pas — vérifier), `make js-test` (zéro JS attendu,
prédiction et non mesure).

## Hors périmètre — nommé

- **la porte navigateur** d'une Location choisie en résolution (`.agent/plateau.md`) ;
- **`optional:move`** (9 cartes, « *you may move* ») — le `optional` autour d'un effet est la
  famille `cost_gated`/`optional` de la 39, pas celle-ci ;
- **`targeting_effect: move:*`** (8) — des prédicats de CIBLE (`is_exhausted`, `statComparisons`,
  `any`, `up_to`) : `is_exhausted` rejoint la task-76 (le même champ que `is_stunned`), les autres
  restent nommés ;
- **`event_param` comme destination** (famille F de la 71) ;
- **le Move SIMULTANÉ** (144.3, `Tricksy Tentacles` « *any number of enemy units … to a single
  location* ») — un seul objet par instruction ici ;
- un `best_score` sur une Location ;
- le rendu, tout JS/CSS.
