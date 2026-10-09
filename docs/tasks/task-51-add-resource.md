# Task 51 — le handler `add_resource` (429), la 164.2 généralisée

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-08-30, première task du QUATRIÈME plan (ordre et affectations validés par
Raulnet : 51 add_resource/Sonnet → 52 optional/Opus → 53 return+move/Sonnet → 54 Tank/Sonnet →
55 create_token/Opus).** Affectée à **Sonnet** : le mécanisme existe (`AddAbilities` joue la 164.2
hors Chain depuis la task-03). **Règle transverse du plan, écrite ici pour la première fois : si ta
mesure d'entrée contredit ce cadrage sur un point qui change le périmètre, tu t'ARRÊTES et tu
rapportes avant d'écrire une ligne — la task repasse à Opus.** Zéro schéma attendu, zéro CSS,
zéro JS.

## Le fait

```
429.2.   Triggered and activated abilities that Add resources resolve as soon as they are finalized.
429.2.a. Priority and Focus will not pass from Add abilities being finalized or resolving, and will
         resolve before any other outstanding items on the chain are finalized.
429.2.b. Spells that Add resources will linger on the chain as normal when they are finalized.
```

L'effet `add_resource` est « sans handler » depuis le premier jour, alors que le moteur JOUE déjà
des ajouts de ressources — les deux capacités de la 164.2 des runes, par `AddAbilities`, hors de la
Chain, exactement ce que la 429.2 décrit. La task-29 tranche 3 l'a nommé « où chercher ensuite » :
23 des 55 capacités à permission étaient refusées sous ce motif, et les fenêtres 338.1.a / 347.1
sont ouvertes sur ZÉRO occupant depuis (`#activees-fenetres`).

## Mesure d'entrée (2026-08-30, `main` = `f48d03f`, sondes rejouables)

- **47 nœuds `add_resource` sur 42 cartes** (37 dans une `activated`, 8 dans une `triggered`, 2
  dans une `static`). **25** ont ce motif comme PREMIER obstacle (`unsupported_effect:
  add_resource`) ; **17** sont refusées plus tôt (13 `unsupported_ability`, 2 `unsupported_node`,
  1 `targeting_effect`, 1 `unemitted_event`) — le mouvement de Ganking/Ambush/Accelerate/Deflect,
  à re-mesurer en sortie.
- **Montants** : `constant` ×45, `chosen_amount` ×2 (`Hextech Anomaly` sfd-083-221, « pay any
  amount of [rainbow] to Add that much Energy »).
- **Ressource/domaine** : `energy` ×20 ; `power` à domaine NOMMÉ ×12 (2 par domaine — les six
  Seals) ; **`power` à domaine `null` ×15 — c'est le Power UNIVERSEL** (`:rb_rune_rainbow:`,
  163.2.b), qu'AUCUNE source ne produit aujourd'hui et que `PaymentSolver` écarte nommément
  (« aucune carte du corpus n'en produit » — cette task serait le premier producteur).
- **13 cartes portent une restriction de dépense** au texte (« Use only to play spells », « Spend
  this Energy only to play units »), et la grammaire les REPRÉSENTE — deux formes, vérifiées sur
  artefact : `useRestriction.purposes` (ogn-247-298, déjà refusée plus tôt sous
  `activated:use_restriction:purposes`, task-41 T2) et un pas `modifier` à
  `permissionId: "spend_added_resource"` avec `permissionFilter` et `duration` (ven-141-166).
  **Aucun prérequis pipeline** : rien n'est perdu en silence, tout est refusable par son nom.

## Références

`AddAbilities` (`#chain`, `#undo`, `stillInPool()`), `ChainProcess::finalize()` (le précédent de la
337.2 : une sorte qui résout sans accorder Priority), `PlayCard::activate()` / `resolveTopItem()`,
`EffectExecutor`, `ExecutableEffect`, `RiftboundEffectCompiler` (`#appliques`, les refus par nom),
`PaymentSolver` (le Power universel écarté), `CardCost` `#domaine` et `anyPower` (task-42 T2 — le
précédent « pas une clef de `power` »), `TurnTaskId::MainRunePool` (316.3 — dont l'effet est
« invisible tant que rien ne peut ajouter des ressources » : cette task le rend OBSERVABLE),
`RiftboundSeatOffer::smartPasses()` et `#activees-fenetres`, `.agent/moteur.md`
(`#lannulation-suit-la-ressource`, `#429-1-nautorise-rien`). Règles : 429, 163, 316.3, 337.2,
338.1.a, 347.1 — par `grep` sur `document/sections/`, jamais le règlement entier.

## Spécification — une tranche moteur, une mesure

### Tranche 1 — le handler, et la voie de la 429.2

1. **Le handler `add_resource`** (`ExecutableEffect`) pour les formes SÛRES : montant `constant`,
   `energy` OU `power` à domaine nommé, SANS restriction de dépense. Il crédite le Rune Pool du
   contrôleur — la même écriture que ce que `AddAbilities` produit, jamais une seconde
   représentation du pool.
2. **Les refus PAR LEUR NOM**, chacun avec zéro assouplissement ailleurs :
   `add_resource:power_without_domain` (le Power universel — le miroir exact
   d'`activated_cost:power_without_domain` : le POOL n'a pas de case pour lui, et lui en écrire une
   toucherait `PaymentSolver`, `CardCost` et l'attente `pay` — une task à part, nommée en réserve
   du plan) ; `add_resource:amount:chosen` (les 2 « pay X ») ; `add_resource:spend_restriction`
   (le pas `spend_added_resource` — une ressource FLÉCHÉE demanderait au pool de se souvenir
   d'un filtre, la machinerie sans entrée tant que le reste n'entre pas). Les `useRestriction`
   restent refusées plus tôt, rien à faire.
3. **La voie de la 429.2** : une capacité activée ou déclenchée dont l'effet compile et qui Add
   **résout dès sa finalisation, sans fenêtre** — le mouvement de la 337.2 pour les Units/Gear,
   appliqué à une sorte de plus dans `ChainProcess::finalize()`/l'appelant. La 429.2.a dit l'ordre
   (avant tout autre item Outstanding). Un **sort** qui Add n'a AUCUNE branche : il linger déjà
   (429.2.b), le handler suffit. La détection « cet item est un Add » se lit sur l'effet compilé,
   jamais sur un nom de carte.
4. **Les fenêtres gagnent leurs premiers occupants** : `#activees-fenetres` disait « 55 capacités à
   permission, AUCUNE carte exécutable » — mesurer combien le deviennent, mettre à jour le garde
   daté (`RiftboundActivationWindowsTest` `#tranche-3-sans-carte` doit rougir et être repris), et
   vérifier le Smart Pass : un siège humain qui tient une telle capacité doit VOIR la fenêtre
   s'arrêter (`#la-liste-entiere` lit déjà la liste entière — constater, pas réécrire).
5. **L'annulation** : un `add:` de carte n'a PAS les annulations de la 164.2 (`add:ready:`/
   `add:takeback:` sont des gestes de RUNE) — ne rien offrir, et le dire dans le dossier.
6. **La 316.3 devient observable** : le pool vidé à l'entrée en Main Phase peut enfin recevoir
   quelque chose hors Main — un test le constate (le docblock de `MainRunePool` l'attend depuis la
   task-03).

### Mesure de fin

- `riftbound:effects:coverage` avant/après : `unsupported_effect: add_resource` 25 → N nommés
  restants (somme close motif par motif), les entrantes listées, les refusées-plus-profond
  comptées. Les listes de corpus (`RiftboundPlayableCardsTest`) re-mesurées — attendu : elles ne
  bougent PAS (une capacité activée ne se joue pas depuis une main), à vérifier et non supposer.
- `riftbound:game:measure` sur Lux/Garen (attendu identique — un CPU n'active jamais,
  `#never-activates` : une preuve de non-régression, la phrase des vingt remesures) ET sur une
  paire choisie sur ce que le deck JOUE (`#la-densite-de-liste-nest-pas-une-densite-de-plateau`) —
  si aucun deck ne joue une porteuse, le dire est la mesure.
- `make test` +N, `test-suites-check`, `stan` (baseline inchangée), `cs`, `rules-check` après
  régénération du census. `db-e2e`/`js-*` : à ne rejouer que si une ligne servie bouge — sinon
  nommer la prédiction.
- Documentation : ce dossier (« livrée », écarts mesurés), `.agent/moteur.md` (`#activees-fenetres`
  mis à jour + `#duree-cpu-51`), le bloc `effects:coverage` du `CLAUDE.md` racine, le vocabulaire
  (`add_resource` passe « sans handler » → « exécutable »).

## Décisions ⚖️ — TRANCHÉES AU CADRAGE (règle du plan 4)

- **⚖️ n°1 — le Power universel : REFUSÉ par son nom, pas écrit.** Lui donner une case au pool
  déborde sur `PaymentSolver`, `CardCost` et l'attente `pay` — c'est la réserve du plan, pas cette
  task. 15 nœuds attendront.
- **⚖️ n°2 — la ressource fléchée (`spend_added_resource`) : REFUSÉE par son nom.** Un pool qui se
  souvient d'un filtre est un schéma qui monte ; sans le reste, machinerie sans entrée.
- **⚖️ n°3 — la 429.2 vit dans la CHAIN et pas dans un contournement** : l'item est posé puis
  résolu immédiatement (le précédent 337.2), jamais « exécuté sans item » — sinon le journal, la
  projection et la 429.2.a n'auraient rien à lire.

## Hors périmètre — nommé

Le Power universel au pool ; les ressources fléchées ; `chosen_amount` ; les 2 nœuds `static` ;
toute politique CPU qui ACTIVE (task-44 l'a donnée à `best_score`, le défaut n'active pas) ; les
annulations d'un Add de carte ; `recycle`/`channel` (d'autres effets).

## Tranche 1 — LIVRÉE (2026-08-31)

**La mesure d'entrée est CONFIRMÉE, avec un seul écart mineur qui ne change pas le périmètre** :
sur les 47 nœuds `add_resource`, **ZÉRO** porte `add_resource:amount:chosen` en sortie — le
cadrage en annonçait 2 (« les 2 « pay X » », `Hextech Anomaly` sfd-083-221). Les deux nœuds à
montant `chosen_amount` existent bien au corpus (l'entrée l'affirmait déjà), mais leur carte est
refusée PLUS TÔT par un autre obstacle avant d'atteindre le contrôle de l'`add_resource` — la
somme close (25 = 17 exécutables + 4 `power_without_domain` + 4 `spend_restriction`) le confirme :
zéro carte manque à l'appel, zéro carte compte deux fois. Rien à corriger, rien à re-cadrer.

### Ce qui a été livré, point par point

1. **Le handler** — `ExecutableEffect::AddResource` (429), `EffectStep` porte `resource`/`domain`,
   `RiftboundEffectCompiler::addResourceCredit()` valide le couple à la compilation, et
   `EffectExecutor` dispatche vers `AddAbilities::add()` (rendue **publique**, `#pourquoi-public`)
   — la MÊME écriture que la 164.2, jamais une seconde représentation du pool.
2. **Les trois refus nommés** — `add_resource:power_without_domain` (4 cartes),
   `add_resource:spend_restriction` (4 cartes), `add_resource:amount:chosen` (0 carte, mesuré
   ci-dessus). Zéro assouplissement ailleurs.
3. **La voie de la 429.2** — `ChainProcess::finalize(Boardgame $game, bool $resolvesImmediately =
   false)` porte un booléen d'appel, jamais un champ de schéma ; `PlayCard::complete()` reçoit un
   `?CompiledEffect $immediateAbilityEffect` en dernier paramètre et, quand il est non nul,
   l'exécute au lieu de poser l'objet sur le Board, sans jamais ouvrir la fenêtre de la 338.1.a ni
   celle de la 347.1 — le mouvement de la 337.2 pour les Units/Gear, étendu à une troisième sorte.
   `RiftboundActivateAction::immediateEffectOf()` est le SEUL endroit qui lit le corpus pour le
   décider (`CompiledEffect::onlyAddsResources()`), en s'appuyant sur `RiftboundActivation::
   $effect`, déjà précalculé par l'offre — zéro lecture de corpus ajoutée à `PlayCard`, qui reste
   une fonction pure du plateau (§7.3).
4. **Les fenêtres gagnent leurs premiers occupants, et ils passent SANS LES OUVRIR** : 17 des 56
   cartes à permission deviennent exécutables (liste ci-dessous), et le garde daté
   (`RiftboundActivationWindowsTest::test_no_corpus_card_reaches_these_windows_today`,
   `#tranche-3-sans-carte`) est réécrit pour l'affirmer — les 39 autres restent inatteignables sous
   d'autres motifs. **Le Smart Pass n'a rien demandé** : `RiftboundSeatOffer::smartPasses()` lit
   déjà la liste entière d'une fenêtre (`#la-liste-entiere`, task-29), et aucune des 17 n'atteint
   jamais l'une ou l'autre fenêtre — il n'y avait donc rien de nouveau à lui faire lire.
5. **L'annulation** — vérifié PAR CONSTRUCTION et non par une garde ajoutée :
   `AddAbilities::add()` écrit directement `Player::setEnergy()`/`addPower()` sans jamais toucher
   `Boardgame::$floatingRunes` (le seul état que `add:ready:`/`add:takeback:` lisent), et le coût
   `exhaust:self` d'une activation (`PlayCard::payNonStandardCost()`) pose `$source->
   setExhausted(true)` directement, sans passer par `AddAbilities::exhaust()`. Les deux gestes de
   la 164.2 restent donc étrangers au chemin général de la 429, et aucune ligne n'a dû les exclure
   — ils ne s'y présentaient jamais.
6. **La 316.3 devient observable** — `RiftboundTurnEngineTest::
   test_a_resource_added_outside_the_main_phase_floats_until_it_is_wiped` crédite un Power via
   `AddAbilities::add()` (429.2, un geste RÉEL et non un pool posé à la main) pendant
   `Phase::Beginning`, avant que le siège n'ouvre sa propre Main Phase, puis fait tourner
   `MainRunePool` et affirme que ce que 316.3 efface EST ce que 429.2 avait réellement ajouté.

### Mesure de fin

**`riftbound:effects:coverage`** — 19 jouables avec effet (INCHANGÉ), 125 → **142** exécutables
sans effet, 1036 → **1019** refusées, 6 déclencheurs neutralisés (INCHANGÉ). `--format=json` :
seuls les trois totaux et le détail de `unsupported_effect`/`add_resource` bougent.

| | avant | après |
|---|---|---|
| `unsupported_effect: add_resource` | 25 | **0** |
| `unsupported_effect: add_resource:power_without_domain` | — | **4** |
| `unsupported_effect: add_resource:spend_restriction` | — | **4** |
| `unsupported_effect: add_resource:amount:chosen` | — | **0** (mesuré, voir ci-dessus) |

**Les dix-sept entrantes** (Gear « Seal », un Gear « Energy Conduit », un sort « Hand of Noxus »
sur ses trois tirages, un sort « Dragonsoul Sage ») :

`ogn-040-298`, `ogn-081-298`, `ogn-098-298`, `ogn-120-298`, `ogn-163-298`, `ogn-204-298`,
`ogn-245-298`, `ogn-253-298`, `ogn-302-298`, `ogn-302-star-298`, `sfd-222-221`, `sfd-226-221`,
`sfd-229-221`, `sfd-231-221`, `sfd-234-221`, `sfd-238-221`, `unl-093-219`.

**Les listes de corpus (`RiftboundPlayableCardsTest`) BOUGENT, et c'est mesuré plutôt que
supposé** — le cadrage prévoyait qu'elles ne bougeraient pas (« une capacité activée ne se joue
pas depuis une main »), et c'est vrai de la CAPACITÉ, faux de la CARTE : `compile($cardId)` refuse
la carte ENTIÈRE dès qu'UNE de ses capacités échoue à compiler (`fromAbilities()` lève sur la
première qui refuse), donc `unsupported_effect: add_resource` sur l'activation bloquait aussi le
simple fait d'ENTRER sur le plateau. Quatre des dix-sept (celles dont c'est la SEULE capacité,
sans effet de jeu à côté) rejoignent les deux listes :

- `PLAYABLE` (plateau vide) : 70 → **74** — `ogn-098-298`, `ogn-120-298`, `sfd-229-221`,
  `unl-093-219`.
- `PLAYABLE_WITH_A_UNIT_ON_THE_BOARD` : 77 → **81** — les mêmes quatre.
- L'ÉCART reste **7** pour la ONZIÈME fois : une capacité `[Add]` ne cible rien.

**`riftbound:game:measure`** — reproduit sur la stack `bwt_t51` (voir note d'environnement
ci-dessous) :

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| avant (task-43 tranche 3) | 17 / 50 / 27,1 / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 0 |
| après (task-51 tranche 1) | 17 / 50 / 27,1 / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 0 |

**IDENTIQUE au chiffre près, suite graine par graine incluse** — ni `Lux Proving Grounds` ni
`Garen Proving Grounds` ne porte l'une des dix-sept, preuve de non-régression attendue.

Seconde paire, choisie sur ce que le deck JOUE (`#la-densite-de-liste-nest-pas-une-densite-de-plateau`) :
`Orn Power Nexus 9 Seals` (3 `Seal of Focus` + 3 `Seal of Insight` au MainDeck) contre `Garen
Proving Grounds`, `git stash` des fichiers `src/` pour isoler l'effet de la tranche seule :

| | demi-tours | victoires | cartes | taps | résolutions |
|---|---|---|---|---|---|
| avant (`src/` sur `main`) | 17 / 22 / 18,5 / σ1,3 | 0 / 30 | 242 | 1 040 | 63 (`draw` 63) |
| après (task-51 tranche 1) | 17 / 22 / 18,5 / σ1,3 | 0 / 30 | **340** | **1 138** | 63 (`draw` 63) |

**QUATRE-VINGT-DIX-HUIT cartes jouées de plus, ZÉRO résolution d'`add_resource`, suite identique
graine par graine, même issue.** Les six Seals entrent enfin sur le Board (98 cartes ≈ six
exemplaires × la fréquence de pioche sur trente parties), et leur `[Exhaust]: [Reaction] — [Add]`
n'est **jamais activé** : un siège CPU n'active jamais (`FirstPlayThenFirstMovePolicy
#never-activates`), le même aveu que Ganking, Ambush, Accelerate et Deflect avant lui. C'est
exactement le résultat de la task-38 (les 24 Gear) relu une quatrième fois : une carte entre, rien
ne change à l'issue, parce que ce qu'elle rend possible demande un `CardScorer` qui n'existe pas
(task-44).

**`make test`** — 2 241 → **2 242** (une capacité de plus), 0 échec, 3 notices PHPUnit
(ANTÉRIEURES, déjà nommées par les tranches des task-42/43). **`make test-suites-check`** —
2 242 = 1 422 (engine) + 218 (cardast) + 499 (deck) + 103 (core). **`make stan`** — [OK] No
errors, `phpstan-baseline.neon` INCHANGÉE. **`make cs`** — 0 fichier sur 767. **`make
rules-check`** — cinq gardes verts après régénération du census : `docs/rules-citations.md`
17 963 → **18 081** citations (1 169 règles, **94** numéros inexistants — INCHANGÉ), l'index et
les 45 sections régénérés sans un octet de diff.

⚠️ **ET UNE FAUSSE MESURE A ÉTÉ CORRIGÉE EN COURS DE ROUTE — l'environnement, pas le code.** Un
premier passage sur une stack Docker isolée montée à la main (`compose.agent51.yml`, retiré)
rendait 15 échecs sur `DeckChainsControllerTest`, lus à tort comme « pré-existants sur `main` »
faute d'avoir rejoué la vérification sur la bonne stack. La cause réelle :
`src/Plugin/Riftbound/Resources/Knowledge/InteractionIndex.json` (gitignored, généré par
`riftbound:index:build`) était ABSENT du worktree — jamais construit dans cette copie fraîche —,
et non un défaut de `main`. Reconstruit (`riftbound:index:build`, 1 180 cartes indexées) sur la
stack `bwt_t51` (le nommage de projet Docker déjà établi par les tasks précédentes, `var/
compose.wt.yaml` pour l'isolation des ports, jamais un fichier racine), la suite entière est
VERTE : `make test` 2 242 / 0 échec / 3 notices, reproduit deux fois. Aucun test de ce dépôt ni
aucune ligne de `src/` n'a eu besoin d'être touchée pour ça — c'était un manque de provisioning,
pas un bug.

**`db-e2e`/`js-*`** — non rejoués : zéro schéma, zéro CSS, zéro JS dans cette tranche, et aucun
champ de `projection` ne bouge. C'est une prédiction et non une mesure, comme le CLAUDE.md racine
le fait pour chaque tranche qui ne touche rien de servi au navigateur.

### Écarts au cadrage, mesurés

- **`add_resource:amount:chosen` compte ZÉRO et non 2** — voir la confirmation d'entrée ci-dessus.
  Ce n'est pas un changement de périmètre : les deux nœuds `chosen_amount` existent, leur carte est
  refusée par un obstacle antérieur, la somme reste close.
- **Les listes de corpus BOUGENT** — le cadrage prévoyait « elles ne bougeront pas » ; quatre
  cartes y entrent parce que `compile()` refuse la carte entière sur l'échec d'UNE capacité, pas
  seulement l'activation elle-même. Détail ci-dessus.

### Hors périmètre, nommé (inchangé du cadrage)

Le Power universel au pool ; les ressources fléchées ; toute politique CPU qui ACTIVE (task-44) ;
les annulations d'un Add de carte (vérifiées absentes, point 5) ; `recycle`/`channel`.

### Ce qui n'a pas été rejoué

`make db-e2e`, `make js-check`, `make js-test`, `make js-e2e` — nommément, pour la raison
ci-dessus (rien de servi ne bouge).

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="duree-cpu-51"></a>
#### Ce que `add_resource` (429) y a changé — remesuré le 2026-08-31 (task-51, tranche 1)

**La paire de référence ne bouge pas d'un chiffre**, et c'est la preuve de non-régression
attendue : ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte l'une des dix-sept
entrantes.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| task-43 tranche 3 (publié) | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 0 |
| task-51 tranche 1 | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 0 |

Identique au chiffre près.

**La SECONDE paire est CHOISIE POUR CE QUE LE DECK JOUE**, la leçon de
`#la-densite-de-liste-nest-pas-une-densite-de-plateau` appliquée d'entrée : `Orn Power Nexus 9
Seals` porte **3 `Seal of Focus` + 3 `Seal of Insight`** au MainDeck — deux des dix-sept, un
`[Exhaust]: [Reaction] — [Add] {Domain} Power` chacune et rien d'autre. L'adversaire reste `Garen
Proving Grounds`, et le « avant » est pris sur `main` (`src/` remisé).

| `Orn Power Nexus 9 Seals` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | résolutions |
|---|---|---|---|---|---|
| avant (`src/` sur `main`) | 17 / 22 / **18,5** / σ1,3 | 0 / 30 | 242 | 1 040 | 63 (`draw` 63) |
| après (task-51 tranche 1) | 17 / 22 / **18,5** / σ1,3 | 0 / 30 | **340** | **1 138** | 63 (`draw` 63) |

**QUATRE-VINGT-DIX-HUIT cartes jouées de plus, ZÉRO résolution d'`add_resource`, suite identique
graine par graine, même issue.** Les six Seals entrent sur le Board — leur seconde capacité (le
Gear lui-même) cessait de refuser la carte ENTIÈRE dès que son unique activation échouait à
compiler, `fromAbilities()` levant sur la première capacité refusée. Et leur `[Add]` n'est
**jamais activé** : un siège CPU n'active jamais (`FirstPlayThenFirstMovePolicy
#never-activates`), le même aveu que Ganking, Ambush, Accelerate et Deflect avant lui — la
task-38 des Gear pour une quatrième fois, mot pour mot : une carte entre, rien ne change à
l'issue, parce que ce qu'elle rend possible demande un `CardScorer` qui n'existe pas (task-44).

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-quatre remesures précédentes : rien ici ne
juge une politique. Ce qui est mesuré est le **nombre de cartes jouables**, et il bouge du côté
attendu — un `compile()` qui refuse la carte entière sur l'échec d'UNE capacité cesse de le faire
quand cette capacité devient exécutable, même quand personne ne l'active jamais.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### `add_resource` ouvre sans ouvrir — déménagé de `.agent/moteur.md`

<a id="add-resource-ouvre-sans-ouvrir"></a>
> **⚠️ ET LA PLUS GROSSE FAMILLE CESSE D'ÊTRE UN REFUS LE 2026-08-31, SANS JAMAIS ATTEINDRE LA
> FENÊTRE — task-51, tranche 1.** `unsupported_effect: add_resource` comptait **23** cartes
> ici ; le corpus réel en porte **25** au moment où la task-51 mesure (les deux nombres
> diffèrent d'un décompte antérieur périmé, non d'un mouvement), et les **17** dont l'effet
> compile ne le font PAS en atteignant `338.1.a` ou `347.1` : la 337.2/429.2 les fait résoudre
> **immédiatement** à leur finalisation, comme un Unit ou un Gear, exactement ce que le
> paragraphe qui ouvre cette entrée disait déjà de la 164.2 elle-même (« *cette famille
> résout dès sa finalisation et ne laisse passer ni Priority ni Focus* »). Ce chantier
> n'était donc pas « où chercher ensuite » pour ouvrir la fenêtre — c'était le chantier qui
> allait démontrer que cette famille n'a **jamais** besoin d'elle. `RiftboundActivationWindowsTest`
> `#tranche-3-sans-carte` porte la liste des 17 exécutables et affirme dans le même test
> qu'aucune n'atteint l'une ou l'autre fenêtre. Détail : `#duree-cpu-51`.
