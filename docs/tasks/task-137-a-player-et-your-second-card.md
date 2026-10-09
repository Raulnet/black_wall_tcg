# Task 137 — « *When a PLAYER plays a spell, they may…* » (383.4, 411.1) et « *your SECOND card each turn* » (383.1.b) — deux écritures de grammaire, huit cartes, aucun schéma

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-16, plan 21 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-16, « ok cadre le plan 21, on suit les recommandations en A »).** Zéro JS/CSS, **aucun
schéma** : un rôle « *a player* » s'arme pour les deux sièges et l'acteur est le siège du fait, un
« *second card* » se compte au registre du tour (schéma 1.35) que la 75 lit déjà sous deux
écritures.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `a67d6880`, 2026-09-16)

### `unsupported_trigger:role:any_player` — 4 Battlefields, 4 à obstacle unique

| Carte | Le texte | Ce qu'il faut lire |
|---|---|---|
| `Abandoned Hall` (unl-205-219) | *When a player plays a spell, they may give a unit they control here +1 [M] this turn.* | l'écouteur part pour CHAQUE siège ; « *they* » = le siège du fait (411.1) ; « *they control here* » = relatif à ce siège (740.1.a) ; « *may* » = le `ResolutionCost` nu (83) posé à CE siège |
| `Star Spring` (unl-215-219) | *The first time a player plays a non-token unit here each turn, they may move another unit they control here to its base.* | idem + un ORDINAL au registre (75, `#la-nieme-fois`, portée SIÈGE — « *a player* … *each turn* ») + un `move` (73) |
| `The Dreaming Tree` (ogn-292-298) | *When a player chooses a friendly unit here with a spell for the first time each turn, they draw 1.* | `chosen` (87, crié à la finalisation) + ordinal + « *friendly* » relatif au siège du fait |
| `Valley of Idols` (unl-218-219) | *When a player plays a unit here, they may pay [1] to [Buff] it.* | « *may pay* » = un `ResolutionCost` À COÛT (83) posé au siège du fait, payé de SON pool |

La 80 a fermé `MATCHABLE_ROLES` à `self`, `opponent`, `none` (`RiftboundEffectCompiler.php:279`,
`:2090`) et nommé `any_player` / `each_player` / `self_or_teammate` dehors : « *ils demandent QUI
est allié* ». En Duel « *a player* » est l'un des DEUX sièges, et ce qui manque n'est pas
l'alliance mais **qui accomplit** (411.1) — la 97 et la 107 ont écrit qu'un pas peut être
accompli par un autre siège que le contrôleur (`EffectStep::$actorStep`, `performerRole`,
`byEachSeat`).

### `unsupported_trigger:determiner:each` — 4 cartes, 4 à obstacle unique

| Carte | Le texte | Ce qu'il faut lire |
|---|---|---|
| `Astral Heron` (ven-044-166) | *When you play your first card each turn, if I'm at a battlefield, your next card costs [2][A][A] less.* | l'ordinal **1** au registre ; « *if I'm at a battlefield* » = la condition d'une déclenchée (118) ; « *your next card costs … less* » = la passive retardée `first` de la 86 (`#une-capacite-retardee`) |
| `Darius, Trifarian` (ogn-027-298, -a) | *When you play your second card in a turn, give me +2 [M] this turn and ready me.* | l'ordinal **2** ; deux effets écrits |
| `Frigid Jewel` (unl-074-219) | *When you draw your second card each turn, give a friendly unit +2 [M] this turn.* | l'ordinal **2** sur `draw` (413, crié par CARTE depuis la 87 — « *parce que `Frigid Jewel` compte* », `#trois-engine-facts-de-moins`) |

`#la-nieme-fois` : « *La grammaire écrit la même question sous DEUX clefs —
`trigger.filters[]: ordinal_occurrence` et `subject.restrictions[]: ordinal` — et le compilateur
les réconcilie en UN rang* ». `determiner: each` sur le SUJET (« *your second card* ») est une
**TROISIÈME écriture** du même fait, que le compilateur refuse par son nom au lieu de la
réconcilier. Mesurer sur les artefacts que le rang y est bien écrit (`quantity`, ou un
`ordinal` voisin).

## Ce qui existe, `fichier:ligne`

- `RiftboundEffectCompiler::MATCHABLE_ROLES` `:279`, la garde `:2090`, `RiftboundTriggerDetector.php:1106`
  (le rôle comparé au siège du fait), `TriggerListener` ; `EffectStep::$actorStep` /
  `performerRole` (97, 107 — « *up to ONE player* », 411.1) ; `SuspendedResolution::$seatIndex`
  (la question posée à l'AUTRE siège, 97) ; le `ResolutionCost` nu et à coût (83,
  `rescost:accept/decline`, payé depuis les sources 444.2.c du siège qui répond) ;
- `Boardgame::$turnLedger` (1.35), `ORDINAL_OCCURRENCE` / `ORDINAL_RESTRICTION`
  (`RiftboundEffectCompiler.php:320,352,2349-2362`), les deux portées du compte (objet / siège) ;
  `GameEvent::Draw` (par carte, 413.1), `GameEvent::Chosen` (à la finalisation), `card_played`
  (419.4.a) ;
- `TriggerConditionShape` (118 — « *if I'm at a battlefield* »), la passive retardée `first`
  (86, `CostResolver` `#la-remise-dune-fenetre` — « *the next spell you play this turn costs [5]
  less* » est écrit ; ici « *your next card* » sans type : mesurer si le filtre vide passe) ;
  `Buff` (426), `StandardMove::destinationsByInstruction()` (73, un Move vers la Base) ;
- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md#le-sujet-est-un-objet`, `#la-nieme-fois`, `#choisir-un-joueur`.

## Spécification — deux tranches, un commit chacune

### T1 — les deux lectures

1. **⚖️ n°1 — `role: any_player` arme l'écouteur pour les DEUX sièges, et l'ACTEUR du pas est le
   siège du fait** : **option A** — `MATCHABLE_ROLES` gagne `any_player` : la capacité part pour
   un fait de N'IMPORTE QUEL siège (383.4 — la source, un Battlefield, n'a pas de contrôleur qui
   compte ici), et l'item posé porte le siège du fait comme ACTEUR de ses pas (`actorStep` /
   `performerRole: player_of_event`, la forme de la 97 avec un siège lu sur `EmittedEvent::$seatIndex`
   au lieu d'un rang) — « *they* », « *they control* », « *unit they control here* » se lisent
   relativement à ce siège (740.1.a), et le « *may* » (nu ou à coût) est posé à CE siège
   (`SuspendedResolution::$seatIndex`, la 97 l'a écrit pour « *They discard 1* ») et payé de SON
   pool. `each_player` et `self_or_teammate` restent dehors, nommés (ils demandent QUI est allié).
   **Option B** — dédoubler la capacité en deux écouteurs, un par siège : deux items pour un fait,
   et le RANG d'une capacité ne bouge pas (95).
2. **⚖️ n°2 — `determiner: each` (« *your second card each turn* ») est la TROISIÈME écriture de
   l'ordinal, réconciliée avec les deux autres** : **option A** — le compilateur lit le rang porté
   par le sujet (`quantity`, ou l'`ordinal` voisin — mesurer sur l'artefact) et le range dans le
   même `ordinal` que `#la-nieme-fois` lit au registre du tour, portée SIÈGE (« *your* »), deux
   rangs différents restant refusés par leur nom ; `Frigid Jewel` compte des `draw` (par carte,
   413.1), Darius et Astral Heron des `card_played` du siège. **Option B** — une restriction de
   plus : la même question sous un troisième mot.
3. Les effets : Astral Heron — la condition « *if I'm at a battlefield* » par le lecteur de la 118,
   puis une passive retardée `first` « *your next card costs [2][A][A] less* » (86 — un filtre de
   type VIDE et une remise de Power universel `[A][A]` : mesurer si `CostModifier` sait remiser du
   Power universel, sinon refus par son nom) ; Darius (+2 et ready) ; Frigid Jewel (+2 à une amie,
   une cible) ; Valley of Idols (`rescost:` à coût `[1]`, puis `Buff`) ; Star Spring (un `move`
   vers la Base d'une AUTRE unité du siège — « *another* » = l'exclusion de la 132 par rang, la
   132 étant mergée avant) ; The Dreaming Tree (`chosen` « *with a spell* » = `cause_kind` 98,
   ordinal 1) ; Abandoned Hall (+1 this turn à une unité du siège du fait ici).
4. **La politique CPU** : `declines_optional_costs` décline chaque « *may* » — l'aveu, publié ;
   ADR 0065, `MechanicsAndDecisionAreDecoupledTest` vert.
5. Tests : Abandoned Hall part pour un sort du siège 0 ET pour un sort du siège 1, la question
   posée au bon siège, la cible bornée à SES unités ici ; Valley of Idols — le `[1]` payé du pool
   du siège du fait, décliné par un CPU ; Darius — rien à la première carte, +2 et ready à la
   deuxième, rien à la troisième, remis à zéro au tour suivant ; Frigid Jewel — la deuxième PIOCHE
   du tour (la pioche de tour compte-t-elle ? 413 — mesurer : c'est un `draw` crié, donc oui, et
   c'est la lettre) ; Astral Heron — la remise posée à la première carte si Heron est à un
   Battlefield, consommée par la carte suivante ; Star Spring — la première unité non-token jouée
   ici chaque tour, par chaque siège.

### T2 — la mesure

6. `make effects-coverage` avant/après (relire l'état réel de `main`), la somme close des huit, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Darius, Frigid Jewel ou l'un des quatre
   Battlefields ; 0 gel ; le compte de départs par siège et de « *may* » déclinés. **`make db-e2e`
   dans la batterie.**
7. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md#le-sujet-est-un-objet` (le tableau des rôles
   gagne `any_player`), `#la-nieme-fois` (la troisième écriture), `#choisir-un-joueur` (l'acteur =
   le siège du fait) ; `make measures-index`, `make rules-index GAME=riftbound`.

## Hors périmètre — nommé

- **`each_player` / `self_or_teammate`** (un lot par siège, ou l'alliance) — refusés par leur nom ;
- **`for_each`** (« *Each player chooses a unit they control* », 4 sorts — une question posée à
  chaque siège tour à tour) — la réserve ;
- **une politique CPU qui accepte** — ADR 0065.

---

## Mesures

**Livrée le 2026-09-16** (worktree `agent-task-137`, base `bf735378`). **Un seul ⚖️ sur deux est
écrit** : le ⚖️ n°2 est livré, le ⚖️ n°1 est **arrêté et nommé** — il demande le schéma 1.52, que le
cadrage interdit.

<a id="le-schema-que-le-role-demande"></a>
### ⚖️ n°1 — ARRÊTÉ, et ce qu'il demande est MESURÉ

Le cadrage supposait que `role: any_player` ne coûtait qu'une entrée dans `MATCHABLE_ROLES`. La
lecture des quatre artefacts dit autre chose, et c'est ce qui l'arrête :

| Ce que la carte demande | Où ça se lit | Ce que l'item porte |
|---|---|---|
| le **siège du fait** (411.1) — « *they* », « *they control here* » | à la RÉSOLUTION, donc après la détection | `PendingTrigger::$seatIndex` porte le **contrôleur** de la capacité, dont la 383.3.d a besoin pour l'ordre. Sur un Battlefield (190.2) ce n'est pas le même siège |
| l'**INSTANCE du fait** — `Valley of Idols`, `target.reference: {role: event_param, eventParam: card}` | idem | **rien** : ni `PendingTrigger` ni `ChainItem` ne portent l'objet de l'événement |

`EmittedEvent` est **transitoire** (drainé à la détection), `EventFacts` est un vocabulaire fermé
dont une clef de plus monte la version ([ADR 0059](../adr/0059-schema-1-42-la-charge-utile-dun-fait.md)),
et `PendingTrigger` (1.24) comme `ChainItem` sont sérialisés. Deux champs de plus = **schéma 1.52**,
avec son ADR. Les quatre Battlefields gardent donc leur refus `unsupported_trigger:role:any_player`,
inchangé. Doctrine : `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md#un-fait-de-nimporte-quel-siege`.

<a id="la-troisieme-ecriture-nen-etait-pas-une"></a>
### ⚖️ n°2 — la mesure a corrigé sa propre prémisse

Le cadrage annonçait « *`determiner: each` est la TROISIÈME écriture de l'ordinal* ». **Faux, mesuré
sur les quatre artefacts** : le rang y est écrit dans `subject.restrictions[]: {kind: ordinal, n,
scope: turn}`, c'est-à-dire la **SECONDE** clef que `#la-nieme-fois` réconcilie depuis la task-75
(`ven-044-166` porte même les deux, et elles s'accordent). Ce qui refusait ces cartes est le
`determiner: each` posé sur le **FILTRE du sujet**, et ce filtre ne dit que `controller: friendly`.

La lecture livrée est donc celle-là : **un sujet qui ne restreint rien de l'objet n'est pas un sujet
filtré**, il redit le siège que `role: controller` nomme déjà. Il entre par la branche `any`, le
compte reste par siège, et `ordinal:filtered_subject` garde ses **zéro occupant**.

Quatre conditions, cinq refus nommés à **zéro occupant chacun**
(`RiftboundEffectCompiler` `#le-siege-redit`). La quatrième est celle qui empêche la lecture d'être
fausse : la liste des faits dont l'objet est au siège du fait est **fermée** — `card_played`
(419.4.a) et `draw` (413.1) —, parce qu'une unité AMIE peut mourir de l'action d'un adversaire.

<a id="couverture-137"></a>
### La couverture — `make effects-coverage`

| | avant | après | écart |
|---|---|---|---|
| jouables (un effet compilé) | 108 | **108** | 0 |
| exécutables sans rien exécuter | 550 | **553** | **+3** |
| refusées | 522 | **519** | **−3** |
| inertes | 4 | **4** | 0 |

`unsupported_trigger` passe de **40 à 36** et le motif `determiner:each` **disparaît** ;
`unsupported_node` passe de 123 à **124** (`Astral Heron`, un cran plus profond).

### La somme close des HUIT

| Carte | Avant | Après |
|---|---|---|
| `Abandoned Hall` (unl-205-219) | `unsupported_trigger:role:any_player` | **inchangé** — ⚖️ n°1 arrêté |
| `Star Spring` (unl-215-219) | idem | **inchangé** |
| `The Dreaming Tree` (ogn-292-298) | idem | **inchangé** |
| `Valley of Idols` (unl-218-219) | idem | **inchangé** |
| `Astral Heron` (ven-044-166) | `unsupported_trigger:determiner:each` | **`unsupported_node:delayed:scope:none`** — le refus DESCEND d'un cran |
| `Darius, Trifarian` (ogn-027-298) | `unsupported_trigger:determiner:each` | **ENTRANTE** — exécutable |
| `Darius, Trifarian` (ogn-027a-298) | idem | **ENTRANTE** |
| `Frigid Jewel` (unl-074-219) | idem | **ENTRANTE**, et la seule des trois à entrer dans les DEUX listes jouables |

**`Astral Heron` est l'écart au cadrage le plus net.** Le cadrage attendait qu'elle bute sur la
remise de Power **universel** (`[2][A][A]`) de sa passive retardée ; la mesure dit qu'elle bute un
cran plus tôt, sur `delayed:scope:none` — son texte n'écrit **aucune fenêtre** (« *your next card
costs … less* », sans « *this turn* »), et `DelayedWindow` n'a que `this_turn` (317.2.c) et
`until_next_main_phase`. En choisir une dirait plus ou moins que la carte ; en ajouter une troisième
est une valeur de plus dans un champ stocké, donc une montée de schéma (ADR 0033). Le refus était
déjà nommé par `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md#une-capacite-retardee` ; il a désormais une carte derrière lui.

**Les deux Darius n'entrent PAS dans la liste jouable, et le motif est un PAIEMENT** : ce sont des
cartes **Fury**, et le balayage de `RiftboundPlayableCards` n'a que des runes Mind (164.2.b,
`#liste-jouable-plateau`). `Frigid Jewel` est **Mind**, donc elle entre — sur les deux listes, n'ayant
aucune cible à l'annonce.

<a id="cpu-137"></a>
### Les deux paires CPU — 30 parties, graines 1..30

| Paire | Avant | Après |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 11-19, 18 369 pas | **11-19, 18 369 pas — identique graine par graine** |
| `Endless Jinx` / `Vi Champion Deck` | 5-25, 16 876 pas, 567 cartes jouées, 1 429 résolutions | **10-20, 17 381 pas, 587 cartes jouées, 1 478 résolutions** |

**0 gel des deux côtés** (30/30 terminées sur les quatre passages).

La paire de référence ne porte **aucune** des huit cartes, donc son immobilité est le contrôle. La
seconde porte **2 `Darius, Trifarian`** côté Jinx (plus `Star Spring` et `Valley of Idols` côté Vi,
toujours refusées), et l'entrante y est observable : les graines **1 à 7 sont identiques**, la
divergence commence à la graine 8 — la signature d'un déclenchement qui se met à partir. `ready`
monte de **123 à 144** (+21), la seconde moitié de l'effet de Darius (« *give me +2 [M] this turn
and ready me* ») ; l'issue passe de 5-25 à **10-20**.

**Aucune politique CPU n'a changé de nom** : `declines_optional_costs`, `first_*` et le reste sont
intacts — ce qui bouge est ce que le moteur sait **exécuter**, jamais ce qu'un siège **décide**
([ADR 0065](../adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).

### La batterie

`make test` **3 488** (3 479 + 9 : trois au détecteur, un au compilateur, cinq cas de fournisseur),
`make stan` OK, `make cs-check` 0/1064, `make test-suites-check` 3 488 = 2574+273+507+134,
`make rules-check` OK (94 tests), `make check-anchors` 1 373 références / 0 cassée,
`make measures-index` 175 ancres / 0 orpheline.

**`make db-e2e` est VERT** : les huit plateaux pré-montés se montent sans un geste de plus et sans
changer de graine (`attaque-cible` 4, `capacite-offerte` 32001, `cible-attendue` 26001,
`defausse-attendue` 2, `equipement-offert` 38001, `main-phase-runes` 22001, `marchand-bouge` 1,
`move-et-showdown` 26001). **`make js-e2e` n'est pas jouable dans la stack d'agent** — elle ne monte
que `php` et `database`, et `tests/js/node_modules` est un lien d'environnement qu'on ne commite
pas : l'écart est nommé plutôt que passé sous silence.

### Ce qui reste hors périmètre, nommé

- **`role: any_player`** — le schéma 1.52 ci-dessus, avec son ADR ;
- **`each_player` / `self_or_teammate`** — ils demandent QUI est allié, inchangé ;
- **`for_each`** (« *Each player chooses a unit they control* », 4 sorts) — la réserve ;
- **une fenêtre retardée sans portée** (`delayed:scope:none`) — une troisième valeur de
  `DelayedWindow`, donc une montée de schéma ;
- **une politique CPU qui accepte** — ADR 0065.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md#la-nieme-fois` gagne `#ton-nieme-objet` : ce que « *your second card each turn* »
  est réellement, et pourquoi `ordinal:filtered_subject` garde ses zéro occupant ;
- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md#le-sujet-est-un-objet` gagne `#un-fait-de-nimporte-quel-siege` : `any_player` ne
  demande pas qui est allié, il demande deux champs que l'item ne porte pas — et la ligne du tableau
  des rôles cesse de le ranger avec `each_player` et `self_or_teammate`.
