# Task 90 — le DÉCLENCHEUR RETARDÉ (390.2, 392) : « *When it dies this turn, play a Gold gear* », « *ready 2 runes at the end of this turn* »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 8 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-06, plan 11 (la dernière) — affectée à OPUS** (`opus-moteur`, effort medium,
en worktree, un seul agent, une commande à la fois). **Trois ⚖️ avec recommandation, dont un de
GRAMMAIRE qui précède tout ; deux tranchés par la règle.** Zéro JS/CSS ; **le schéma Boardgame
monte (1.39)** — c'est l'écart nommé de la task-86, et il est structurel : un Chain Item dont la
source n'est plus sur le plateau ; **le schéma CardAst monte** (T1).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `9273c87d`)

La task-86 a écrit la passive retardée (390.4) et laissé les deux autres sortes de la 390 sous des
refus nommés. Ce qui reste, carte par carte :

| ligne | cartes | ce que la carte écrit | nœud |
|---|---|---|---|
| `delayed:trigger:permanent_killed` | Deadly Flourish `unl-073-219` — **et** Highlander `ogs-020-024`, Tactical Retreat `unl-175-219` | « *Deal 3 to an enemy unit. When it dies this turn, play a Gold gear token exhausted* » — contre « *The next time it dies this turn, recall it exhausted **instead*** » | `delayed {eventId: permanent_killed, boundTo: target_binding, scope: this_turn, quantifier: first, appliedEffect}` — **STRICTEMENT IDENTIQUE** pour les trois ; seul l'`appliedEffect` diffère |
| `delayed:trigger:combat_won` | Grim Resolve `unl-095-219` | « *Give a friendly unit +3 [M] this turn. When it wins a combat this turn, gain 2 XP* » | `eventId: combat_won`, `boundTo`, `first` |
| `delayed:trigger:deal_damage` | Imperial Decree `ogn-221-298` | « *When any unit takes damage this turn, kill it* » | `filter: {unit}`, `boundTo: null`, `each`, `appliedEffect: kill event_param` |
| `delayed:applied:action:buff` | Rally the Troops `sfd-166-221` | « *When a friendly unit is played this turn, buff it. Draw 1* » | `eventId: card_played`, `filter: {unit, friendly}`, `each` |
| `delayed_ability` (une capacité `triggered` ENTIÈRE nichée) | Targon's Peak `ogn-289-298` (« *When you conquer here, ready 2 runes at the end of this turn* »), Iascylla `unl-050-219` (« *at the start of your **next** Main Phase* »), Forgotten Relic `ven-108-166` (« *When you burn a unit this way* », un `stat_ref`) | `delayed_ability {ability: {triggered, trigger: {events: [ending_step_started \| main_phase_started \| burn]}, effect}}` | 
| `choice:mode:0:…:delayed_ability` | Sanction `ven-035-166` (« *Empower a unit. Disempower it at end of turn* », deux modes) | `ending_step_started`, `target_binding` |
| `delayed:applied:modifier` | Ravenborn Tome `ogn-032-298` (Bonus Damage 712), The Academy `unl-216-219` (`[Repeat]` accordé) | une charge utile sans lecteur — hors périmètre de la 86, inchangé |

```
390.2.  Delayed Triggers are Triggered Abilities that can be recognized by describing a specific
        time of the turn, or by structuring a Triggered Ability with a specific frame of time as a
        restriction.
390.3.  Delayed Replacements are Replacement Effects that can be recognized by specifying the
        effect they are replacing at a specific time, or "the [Nth] time" in the description of
        the effect as it resolves.
391.    … Example: Noxian Guillotine reads "Choose a unit. Kill it the next time it takes damage
        this turn." When the chosen unit takes damage is the specified time, and killing it is the
        condition for a Delayed Triggered Ability.
392.    Delayed Abilities are not associated with Units or Gear; they are created by other
        Abilities or Spells. As such they are executed when their condition and/or specified time
        occurs regardless of whether the source of the Delayed Ability is still on the board or
        not.
384.2.  Triggered Abilities of Permanents are only able to have their Conditions evaluated while
        on the Board.
383.3.d. If more than one Triggered Ability is Triggered simultaneously, then the player that
        controls the Abilities selects the order to place them on the Chain.
317.2.c. Insert "3d. All 'this turn' effects expire simultaneously."
```

**La 392 est la clef** : une capacité retardée s'exécute « *regardless of whether the source … is
still on the board* ». Tout ce que le moteur sait poser sur la Chain est clefé sur un `instanceId`
vivant — `PendingTrigger::$instanceId` (non nullable), `ChainItem::$instanceId` (non nullable),
et cinq des six appelants de `compileAbility()` font `findCard($item->instanceId)->cardId` avant
de recompiler. Le look-back de la 808.1.d.3 (`GameEvent::looksBack()`, `PermanentKilled` seul)
rattrape un objet qui VIENT de partir au même pas, jamais une capacité qui n'a jamais eu de porteur
sur le Board.

<a id="instead-perdu"></a>
**⚠️ HIGHLANDER ET DEADLY FLOURISH SONT LE MÊME NŒUD, et c'est ce qui borne la task.** La
grammaire n'enregistre nulle part le « *instead* » de la 390.3 (`DelayedAbilityShape.php:31-39`,
ADR 0051). Un détecteur qui lirait ces nœuds ferait partir Highlander APRÈS la mort comme un
déclencheur — « *recall it* » sur une unité déjà au Trash —, c'est-à-dire un texte faux exécuté
sans erreur. **La T1 est donc une tranche de grammaire, avant toute ligne de moteur.**

## Mesure d'entrée (à rejouer)

Coverage **54 / 308 / 818** (à remesurer après les 87-89) ; les lignes ci-dessus avec leurs cartes ;
**quels événements ont un émetteur** : `permanent_killed` et `card_played` oui, `ending_step_started`
et `main_phase_started` oui (task-60), `burn` oui (79) ; `combat_won` et `deal_damage` (le fait
« *takes damage* ») — à VÉRIFIER dans `GameEvent` (25 cas) et `UnemittedEvent` : un événement sans
émetteur laisse sa carte refusée sous le nom de l'événement, la stance de la 87 ; `game:measure`
Lux/Garen (référence 21-9) et **`Lee Sin Champion Deck`** (Targon's Peak) contre **`Vex Champion
Deck`** (Iascylla) ; Rally the Troops est dans `Lux Infinite 1` et `Lux Infinite Combo`.

## Ce qui existe, `fichier:ligne`

- `Boardgame.php:956` `$delayedAbilities`, `:963` `$delayedAbilitiesPosted` (`d:{n}`),
  `delayedAbilities()` `:1566-1569`, `expireDelayedAbilities()` `:~1630` — appelé par
  `Cleanup::expireThisTurnEffects()` (317.2.c, **déjà câblé**) ; `DelayedAbility.php:64-73` —
  `{id, controllerIndex, address: EffectAddress, stepIndex, window, quantifier, boundToInstanceId}`,
  **sans champ `listener`** (la livraison de la 86 n'en a pas eu besoin : ses deux lecteurs sont
  passifs) ; `DelayedWindow` — UNE valeur (`this_turn`), `from()` LÈVE ; `DelayedQuantifier` ;
- `EffectAddress.php` — `{cardId, section, abilityIndex, choices}` : un identifiant de CORPUS,
  aucun `instanceId` ; `RiftboundEffectCompiler::delayedAt()` `:882-901` — la recette recompilée,
  `null` est un aveu ; `DelayedAbilityShape.php` (le namer) ; `DelayedAbilityReader` (l'interface
  côté `Game/`, `#pourquoi-pas-printedcharacteristics`) ;
- `RiftboundTriggerDetector.php` (`Service/GameSetup/`) — `detect()` `:118-138`, `collect()`
  `:236-274` (une source × un listener × un événement → N `PendingTrigger`), `place()` `:159-197`
  (fabrique le `ChainItem(instanceId, controllerIndex, Ability, sourceAbilityIndex,
  sourceAbilitySection, sourceKeyword)` `:172-180`), `resume()` `:211-221`, `sources()`
  `:1020-1086` (Board seul + `departed()` `:1124-1148`), `synthesized()` (les écoutantes sans
  artefact), `cardIdOf()` `:676-679` (`findCard() ?? ''`) — **`delayedAbilities` n'y est lu nulle
  part** ;
- `PendingTrigger.php:65-90` — `{instanceId, seatIndex, abilityIndex, section, event, keyword}` ;
  `PendingTriggers.php` (`leadingBatch()`, `reordered()`) ; `RiftboundOrderTriggersActions`
  (`MAX_ORDERED = 4`, aucune distinction de sorte — un lot mixte se range sans code) ;
- `ChainItem.php:92-124` — `awaitsItsController()` `:171-174` ne lit que `kind` et
  `awaitsController` (vérifié : substituer la source ne la casse pas) ; **les six appelants** de
  `compileAbility()` : `RiftboundModeChoice.php:119`, `RiftboundOptionalBaseCost.php:133`,
  `RiftboundPlayCardAction.php:1739` (l'exécution), `:1918` (le coût de base),
  `RiftboundTargetChoice.php:573`, et `:503` (`satisfiableAbility()`, le seul qui prend `cardId`
  en argument) ;
- `RiftboundChainView::abilitySources()` `:129-135` — `chain.items[].source`, « *une source
  introuvable est un AVEU à trois `null`* » ; `RiftboundApplySessionAction.php:364-377` — la
  narration `detail.triggered` ;
- `EffectExecutor.php:637` — `Burn` crié avec `sourceInstanceId: null` : le modèle d'un
  ÉVÉNEMENT sans source, pas d'un item sans source ;
- `docs/tasks/task-86-*.md` `:253-259` et `:267-273` (l'écart mot pour mot), `docs/adr/0051-*.md`,
  `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md#une-capacite-retardee`, `.agent/database.md` (ADR 0024 : un champ posé avant
  son écrivain ne fait pas monter la version — ici l'écrivain arrive AVEC le champ, donc elle
  monte) ; `tests/…/RiftboundTriggerDetectorTest.php` (1 496 lignes, aucun scénario retardé),
  `DelayedAbilityTest.php`, `DelayedAbilityShapeTest.php`.

## Spécification — trois tranches, un commit chacune

### T1 — GRAMMAIRE : le « *instead* » de la 390.3 s'enregistre

1. **⚖️ n°1** : **option A (recommandée)** — le nœud `delayed` gagne un champ qui dit la SORTE
   (390.2 déclencheur / 390.3 Replacement), posé par la grammaire sur « *instead* » et « *would* »
   (« *The next time it would die this turn, … instead* ») ; version CardAst +1, ADR ; le namer
   `DelayedAbilityShape` refuse `delayed:replacement` par son nom, avec la 370 ; **option B** —
   une heuristique moteur (« un `appliedEffect` qui vise `boundTo` après `permanent_killed` est un
   Replacement ») : elle rangerait Deadly Flourish (`create_token`, ne vise pas l'objet) du bon
   côté et Highlander de l'autre, par accident — une lecture que le texte de la carte ne fonde
   pas, exactement ce que la 71 refuse (« *une grammaire qui dit PLUS ne fait pas jouer le moteur
   davantage* », dans l'autre sens). Mesurer COMBIEN de nœuds `delayed` du corpus impriment
   « *instead* » / « *would* » (attendu : Highlander, Tactical Retreat — et les 390.3.a « *then
   recycle it* », qui sont d'autres nœuds).
2. **Tranché par la règle — `delayed_ability` et `delayed` sont UNE forme** : une capacité
   `triggered` nichée (Targon's Peak, Sanction, Iascylla) est un déclencheur retardé dont le
   `trigger` porte l'événement et le `filter` — le compilateur les lit par le même
   `DelayedAbilityShape` (eventId, filtre, `boundTo`, fenêtre, quantificateur), la 390.2 ne
   distinguant pas les deux écritures. `make ast-report` avant/après, artefacts régénérés.

### T2 — le PORTEUR : un Chain Item dont la source a quitté le plateau (schéma 1.39)

3. **⚖️ n°2 — la FORME du Chain Item** : **option A (recommandée)** — `ChainItem` et
   `PendingTrigger` gagnent une **origine retardée** : `delayedAddress: ?EffectAddress` +
   `delayedStepIndex: ?int` (la recette de la 86, recopiée champ par champ — un item se recompile
   DE LUI-MÊME, la stance de `DelayedAbility`), et `instanceId` devient **nullable** pour ce seul
   cas (392 : « *not associated with Units or Gear* ») ; schéma **1.39**, ADR ; « *un payload 1.38
   signifie : tout item de la Chain a une source sur le plateau* » ; la relecture LÈVE sur un item
   sans `instanceId` ni adresse ; **option B** — un `delayedId` (`d:{n}`) qui renvoie à l'entrée de
   `Boardgame::$delayedAbilities` : une entrée `first` est retirée quand elle part, donc l'item
   citerait une entrée disparue — deux vérités à tenir d'accord. **L'entrée reste la source du
   `boundTo` et du contrôleur** ; l'item en recopie le contrôleur (392 : c'est le contrôleur de la
   capacité qui a créé l'entrée, pas le siège dont l'action a produit le fait).
4. **Les six appelants de `compileAbility()` AIGUILLENT** sur une seule fonction —
   `ChainItem::effectAddress(Boardgame)` : `findCard($instanceId)->cardId` + `sourceAbilityIndex` +
   `sourceAbilitySection` pour un item à source, `delayedAddress` + `delayedStepIndex` →
   `delayedAt()->appliedEffect` pour un item retardé — de sorte qu'aucun des six ne recopie
   l'aiguillage (`#jamais-deux-listes` posé sur une adresse). `awaitsItsController()` ne bouge
   pas. **La projection** `chain.items[].source` sert `{instanceId: null, cardId, name, location:
   null}` pour un item retardé — un aveu à DEUX `null` et non trois, parce que le `cardId` est
   connu (`.agent/routing.md` à amender) ; la narration `cardIdOf()` lit la même adresse.
5. **Le DÉTECTEUR** : `collect()` lit `Boardgame::delayedAbilities()` **après** les sources du
   Board (383.3.d.1 pour l'ordre), recompile chaque entrée par `delayedAt()` pour lire son
   événement, son filtre et son `boundTo` — **aucun `listener` stocké** (« *on ne stocke que ce que
   rien ne redérive* » ; le coût est N entrées × M événements drainés par pas, avec N ∈ {0, 1, 2} au
   corpus : mesurer, ne pas pré-optimiser) —, et produit un `PendingTrigger` retardé par objet qui
   satisfait (383.1, ⚖️ n°1 de la 80 : trois morts sont trois faits). `first` **retire l'entrée à la
   pose** de l'item (383.3.a.2 : une capacité retirée « *is considered to have not triggered* » ne
   s'applique pas ici, l'entrée a bien servi) ; `each` la laisse jusqu'à la fenêtre. Un lot mixte
   (un Deathknell et Deadly Flourish sur la même mort) se range par `leadingBatch()` sans code.
6. **⚖️ n°3 — la fenêtre d'Iascylla** (« *at the start of your **next** Main Phase* ») : **option A
   (recommandée)** — `DelayedWindow` gagne `until_next_main_phase`, expirée au `main_phase_started`
   du contrôleur qui SUIT sa pose (un `each` ou un `first` y meurt de toute façon en partant) ;
   c'est une valeur de plus dans un champ relu par `from()`, donc 1.39 la porte avec le reste ;
   **option B** — hors périmètre : une carte, mais c'est la seule fenêtre du corpus qui traverse
   un tour, et l'écrire ici évite un 1.40 pour elle seule. Une fenêtre qui traverse la 317.2.c ne
   doit PAS être vidée par `expireDelayedAbilities()` : le site gagne un filtre sur `window`, et
   « *une comparaison à une énumération d'une seule valeur serait une tautologie* » (86) cesse d'être
   vrai à la seconde valeur — c'est exactement ce que ce paragraphe annonçait.
7. **L'`appliedEffect` s'exécute comme n'importe quelle capacité déclenchée** : l'item retardé
   finalise (400.1), les cibles et les coûts de base passent par les arrêts existants, la
   résolution par `EffectExecutor` avec `boundTo` résolu en instance (« *it* », 359.3.e.14) et
   `event_param` lu sur l'événement (Imperial Decree « *kill it* », Rally the Troops « *buff it* »).
   **Somme close** : entrantes attendues (à MESURER) — Deadly Flourish, Rally the Troops, Targon's
   Peak, Sanction, Iascylla, et Grim Resolve / Imperial Decree SI `combat_won` / le fait « *takes
   damage* » ont un émetteur ; refusées par leur nom — Highlander, Tactical Retreat
   (`delayed:replacement`, avec la 370), Forgotten Relic (`stat_ref`), Ravenborn Tome (712), The
   Academy (`[Repeat]` accordé à un sort en main).

### T3 — la mesure

8. Lux/Garen graine par graine (référence 21-9 — aucune des cartes : identique attendu) ;
   **`Lee Sin Champion Deck` / `Vex Champion Deck`** (Targon's Peak contre Iascylla) et **`Lux
   Infinite 1` / `Garen Proving Grounds`** (Rally the Troops), 30 graines : combien d'items
   retardés ont été POSÉS, RÉSOLUS, EXPIRÉS sans partir — trois comptes, publiés tels quels ;
   un `each` qui part plusieurs fois dans un tour (Rally the Troops) est la preuve que l'entrée
   survit à sa première pose.
9. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md#une-capacite-retardee` réécrit au présent (« *la
   390 nomme trois sortes, le moteur en écrit UNE* » devient DEUX ; ce qui reste : le Replacement
   retardé, avec la 370) ; `.agent/routing.md` (`chain.items[].source` d'un item retardé) ;
   `.agent/database.md` (la ligne 1.39) ; l'ADR Boardgame et l'ADR CardAst ;
   `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

`make ast-report` (T1), coverage avant/après et somme close, `make test` / `test-suites-check` /
`stan` / `cs-check` / `rules-check` / `deck-remeasure` / `db-e2e` (+ `js-e2e` : la surimpression
de la Chain dessine une source à deux `null` — vérifier `session-read.spec.js`, qui lit
`chain.items[].source`), backlog, `UnemittedEventTest` (si un émetteur naît en chemin, c'est un
déplacement à tester comme la 87), `AwaitingKindProducerTest` et `SeatDecisionContractTest`
(aucun genre de plus : un item retardé se range par `order_triggers`).

## Hors périmètre — nommé

- **le Replacement retardé** (390.3 — Highlander, Tactical Retreat) : avec les Replacements (370),
  un point d'interception AVANT l'événement (370.1.c) ; la T1 les NOMME, elle ne les écrit pas ;
- **`delayed:applied:modifier`** (Ravenborn Tome — le Bonus Damage 712 n'a aucun lecteur ; The
  Academy — `[Repeat]` accordé à un sort en main) ;
- **Forgotten Relic** (`stat_ref` sur la carte brûlée — famille F de la 71) ;
- **un émetteur qui manque** (`combat_won`, « *takes damage* ») : la stance de la 87, un cadrage
  d'émetteur à part, jamais fabriqué ici ;
- tout JS/CSS (la surimpression de la Chain montrera une source sans instance — remontée
  `src/Plugin/Riftbound/.agent/plateau.md#refonte-chaine-et-trash`).

<a id="mesures"></a>
## Mesures

**Base** : `main` `7971d328` (tasks 87, 88 et 89 mergées). Mesure d'entrée rejouée telle quelle —
`riftbound:effects:coverage` **56 / 328 / 796**, `game:measure` Lux/Garen **21-9, 14 919 pas**.

### T1 — la grammaire (schéma CardAst 2.158)

| | avant | après |
|---|---|---|
| `riftbound:effects:coverage` | 56 / 328 / 796 | **56 / 328 / 796** |
| nœuds `delayed` au corpus | 19 | 19 |
| `replacesEvent: true` | — (le champ n'existait pas) | **3** |
| artefacts qui diffèrent | — | **19 / 1 180**, une ligne additive chacun |
| `report-unresolved` | 7 (6 `effect_text`, 1 `rules_text`) | inchangé |
| `report-unparsed` | 0 | 0 |
| `report-gaps` | 15 cas / 4 catégories | inchangé |

**Les trois `replacesEvent: true`, mesurés et non lus** — le cadrage en attendait deux :

| Carte | Ce qu'elle imprime | Marqueur |
|---|---|---|
| `Highlander` (ogs-020-024) | « *The next time it dies this turn, recall it exhausted **instead*** » | `instead` |
| `Tactical Retreat` (unl-175-219) | « *The next time it **would** die this turn, … **instead*** » | les deux |
| **`Unlicensed Armory`** (ogn-023-298) | « *The next time it dies this turn, you may pay [Fury] to recall it exhausted **instead*** » | `instead` |

**Trois `instead` du corpus ne sont PAS des marqueurs**, et c'est pourquoi la lecture est faite
**clause par clause** et jamais sur le texte de la carte : `Noxian Guillotine` (ogn-254-298, dont
la 391 fait elle-même l'exemple d'un déclencheur retardé) et `Siphoning Strike` (ven-146-166)
écrivent « instead » dans une **autre** phrase.

**Ce que le refus dit maintenant** : `delayed:trigger:permanent_killed` tombe de **3 cartes à 1**
(Deadly Flourish reste seule), et `delayed:replacement` en porte **2** au plafond du backlog
(Unlicensed Armory bute plus haut, sur son coût d'activation).

### T2 — le moteur (schéma Boardgame 1.39)

| | avant | après |
|---|---|---|
| `riftbound:effects:coverage` | 56 / 328 / 796 | **58 / 328 / 794** |
| déclencheurs neutralisés (`no_producer`) | 1 | **1** — inchangé |
| tests | 2 847 | **2 856** |

**Les deux entrantes**, toutes deux **liées** à la cible d'un pas antérieur (359.3.e.14) :

| Carte | Événement | Effet appliqué |
|---|---|---|
| `Deadly Flourish` (unl-073-219) | `permanent_killed` | `create_token` (un Gold gear exhausted) |
| `Grim Resolve` (unl-095-219) | `combat_won` | `gain_xp 2` |

**La somme close des nœuds `delayed` et `delayed_ability` du corpus** — 19 + 8 nœuds, et ce que
chacun devient :

| Refus après | Cartes | Ce qu'il attend |
|---|---|---|
| *(aucun — exécutable)* | 2 | — |
| `delayed:replacement` | 2 | les Replacements de la 370, un point d'interception AVANT l'événement (370.1.c) |
| `delayed:applied:ready.amount` | 1 (`Targon's Peak`) | un `ready` **à montant** sur un filtre (« *ready 2 runes* ») |
| `delayed:applied:suspends:move` | 1 (`Iascylla`) | un arrêt de résolution clefé autrement que par l'instance de l'item |
| `delayed:applied:buff:determiner:self` | 1 (`Rally the Troops`) | la charge utile d'événement de la famille F (task-71) — « *buff **it*** » vise `event_param` |
| `delayed:applied:grant_keyword:repeat` | 1 (`The Academy`) | un `[Repeat]` accordé à un sort en main |
| `delayed:applied:modifier:attribute:bonus_damage` | 1 (`Ravenborn Tome`) | le Bonus Damage (712), sans lecteur |
| `delayed:trigger:deal_damage` | 1 (`Imperial Decree`) | un **émetteur** pour « *takes damage* » — la stance de la task-87 |
| `delayed:nested:subject` | 1 (`Forgotten Relic`) | un sujet de déclenchement niché (un `stat_ref` sur la carte brûlée) |
| `choice:mode:0:…:delayed:applied:disempower` | 1 (`Sanction`) | un `disempower` dans un mode |
| *(le reste des passives, inchangé)* | — | — |

### T3 — les remesures CPU contre CPU

**Trois paires, 30 graines chacune (1..30), avant et après — IDENTIQUES graine par graine.**

| Paire | Victoires | Pas | Cartes jouées | Résolutions | `delayed` résolus |
|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 21-9 | 14 919 | 767 | 438 | 46 |
| `Lee Sin Champion Deck` / `Vex Champion Deck` | 21-9 | 10 658 | 304 | 426 | 0 |
| `Lux Infinite 1` / `Garen Proving Grounds` | 0-30 | 11 928 | 606 | 383 | 44 |

**AUCUN DÉCLENCHEUR RETARDÉ N'EST POSÉ DANS UNE PARTIE, et c'est la mesure** : les deux entrantes
ne figurent dans **aucune** des 36 listes du corpus (`grep` sur `Resources/Decks/`). Les six cartes
retardées que des listes portent — `Targon's Peak` (Lee Sin, Jinx), `Iascylla` (Vex),
`Rally the Troops` (Lux Infinite ×2), `Highlander` (Yi), `Tactical Retreat` (Ambessa, Vi),
`Unlicensed Armory` (Endless Jinx) — restent **toutes** refusées, à un nom près.

Les trois comptes que le cadrage demandait (posés / résolus / expirés sans partir) valent donc
**0 / 0 / 0**, et les 46 et 44 `delayed` de la colonne de droite sont des **passives** (390.4,
`Confront`), inchangées depuis la task-86. C'est la stance de `#lxp-en-partie` de la task-64 : le
moteur écrit la règle, et le corpus ne l'exerce pas.

### Les gardes

`make test` (2 856, OK), `make test-suites-check` (2 856 = 1 274+217+499+101 → recompté OK),
`make stan` (aucune erreur), `make cs` (0 fichier), `make rules-check` (OK après
`make rules-index` — **115 numéros inexistants avant comme après**, aucune citation neuve vers un
numéro absent), `make deck-remeasure` (429 valeurs, 0 écart).
