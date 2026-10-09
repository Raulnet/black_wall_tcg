# Task 07 — Décisions, orchestration, boucle IA

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 8 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

> **LIVRÉE le 2026-08-15** (agent Opus supervisé). Ce qui suit la spec, sous « Livrée », dit ce
> qui a été écrit, ce qui a été mesuré, et les quatre choses que l'écriture a apprises.

**Transversale : avance tranche par tranche avec 02→06. Première tranche exécutable dès
maintenant (voir §4).**

## Objectif

Chaque point où la partie attend quelqu'un est servi des deux côtés : un humain reçoit
l'attente et ses actions légales puis l'exécution s'arrête ; un CPU reçoit une vue masquée
et répond par une politique **nommée**. C'est la §85 de la guideline (le cycle décisionnel
fondamental) — dont le dépôt possède déjà le squelette, qu'il s'agit d'étendre sans le
casser.

## Références

- Guideline §21-22 (Mulligan humain/IA — fait), §33-35 (une décision à la fois), §45
  (interruption humaine), §61-64 (Decision Request/Provider, boucle, arrêt), §80-82
  (Next Decision, orchestrateur, principe d'arrêt), RFT-GAME-004/005/019/020/021.
- `.agent/routing.md` (`advance` un pas, création/action n'avancent rien),
  `.agent/database.md` (sièges, `behaviour`, `session_decisions`).

## Existant — le squelette est là, le vérifier avant d'étendre

| Quoi | Verdict |
|---|---|
| `advance` un-pas, arrêt structurel sur siège humain (le pas n'existe pas si `awaiting.seat` est humain), boucle côté client | **Conserver — c'est l'arbitrage rendu** (README). La « boucle automatique AI » de §63 est déjà réalisée par le client qui rappelle. |
| `RiftboundSeatPolicyResolver`, `behaviour` opaque, résolution à la création (une faute de frappe échoue tôt) | **Conserver et étendre** : le résolveur gagne une dimension (voir §2). |
| Politiques de mulligan + `MulliganView` (masquage structurel) | **Conserver** — c'est le modèle à généraliser, pas un cas particulier. |
| `session_decisions` (décision, alternatives, `decided_by`, refus) | **Conserver** ; chaque nouveau kind de décision y écrit, une tâche imposée jamais (la distinction est documentée en base). |
| `CpuMulliganStep` | **Conserver** comme patron du « pas CPU » : les nouveaux kinds suivent sa forme. |

## Spécification

### 1. Le contrat d'une décision, quel que soit le kind

Pour chaque `AwaitingKind` qui gagne un producteur (03 : `pay`, `reaction` ; 04 :
`target`, `choice`, `order_triggers` ; 06 : `showdown`, `choose_staged`), la tranche qui
le produit livre **les deux moitiés dans le même commit** :

- **humain** : `projection.awaiting` porte le kind, sa règle, le siège ; `legalActions`
  liste les réponses (dont l'équivalent du Pass quand la règle en offre un) ; `POST
  /action` les accepte ; l'exécution s'arrête (RFT-GAME-019) ;
- **CPU** : une politique nommée répond, sa décision et ses alternatives vont dans
  `session_decisions` (`decided_by` = la politique, RFT-GAME-024).

Un kind produit sans l'une des deux moitiés est un blocage de partie pour un type de
siège : interdit.

### 2. Les politiques CPU au-delà du mulligan

`behaviour` reste UNE chaîne opaque en base (contrat Core) désignant un **profil** ; côté
plugin, le résolveur mappe profil × kind → politique. Le profil par défaut (`deck_plan`,
avec son repli lisible dans la partie) s'étend : chaque kind reçoit une politique par
défaut délibérément simple et nommée pour ce qu'elle fait (`pass_always` pour reaction,
`first_legal` pour target…) — une partie mesurée doit nommer ce qui a répondu, pas
prétendre à l'intelligence. `AiEngine`/`CardScorer` (`.agent/ai.md`) remplaceront ces
politiques **derrière la même interface** : c'est le point d'insertion, rien d'autre ne
bouge.

### 3. Les vues masquées, généralisées

`MulliganView` devient le patron : chaque kind définit la vue que sa décision a le droit
de lire (RFT-GAME-023 — jamais la main adverse, jamais l'ordre d'un deck). Une politique
reçoit sa vue, pas le `Boardgame`. La task-09 porte le versant projection/HTTP de la même
règle ; ici c'est le versant IA, structurel comme aujourd'hui.

### 4. Première tranche — exécutable sans attendre 02

Deux écarts déjà connus, fermables tout de suite :

- **`END_TURN` est-il consigné ?** La 305 (finir la Main Phase) est une décision du Turn
  Player (§65) ; vérifier qu'elle écrit sa ligne `session_decisions` pour les deux types
  de sièges, l'ajouter sinon.
- **Le test du contrat des deux moitiés** : pour les kinds déjà produits (`mulligan`,
  `discretionary`), un test qui vérifie « chaque kind produit a un chemin humain ET un
  répondeur CPU » — le garde-fou sur lequel les tranches suivantes s'appuieront.

## Décisions ouvertes ⚖️ — rendues (Raulnet, 2026-08-15)

- **La granularité des profils — tranchée : un `behaviour` = un profil complet.** Un siège
  mesuré se nomme d'un mot, le contrat en base ne bouge pas ; le résolveur du plugin mappe
  profil × kind → politique, et les profils d'IA de la phase 3 s'insèreront derrière la
  même interface.
- **Le profil par défaut `deck_plan` devient ACTIF — tranché le même jour.** Chaque kind de
  la Main Phase reçoit sa politique par défaut délibérément simple et nommée pour ce
  qu'elle fait (un aveu, jamais une prétention de stratégie) : jouer une carte jouable,
  bouger une unité — ce qui rend enfin les combats et les fins par points atteignables en
  CPU vs CPU. La durée de partie se REMESURE et remplace le chiffre de la task-06 en
  roadmap (71 demi-tours, variance zéro — un chiffre daté d'avant les politiques actives).
  Les mesures du mulligan ne bougent pas : elles nomment leurs politiques explicitement.

## Critères d'acceptation

- Le test du contrat des deux moitiés passe pour chaque kind produit, et échoue si un enum
  gagne un producteur sans répondeur CPU ou sans chemin `POST /action`.
- Une partie mixte humain/CPU s'arrête à chaque décision humaine et n'avance jamais à sa
  place ; une partie CPU/CPU va au bout par `advance` seul.
- `session_decisions` raconte une partie complète : qui, quoi, parmi quoi, décidé par
  quelle politique — y compris les Pass et le END_TURN.
- `make test`, `make stan` muets.

## Hors périmètre

`AiEngine`, `BehaviorTree`, `CardScorer`, `HeuristicWeight` (phase 3 roadmap — le point
d'insertion est défini ici, pas leur contenu) ; `.rb-bd__waiting` ; les décisions d'un
`SearchEngine`.

---

## Livrée — 2026-08-15

### Ce qui a été écrit

| Quoi | Où |
|---|---|
| `NamedPolicy` — l'identité commune aux cinq genres de décision | `Game/Decision/` |
| `MainPhasePolicy` + `MainPhaseView` + `OfferedAction` + `MainPhaseActionKind` | `Game/Decision/MainPhase/` |
| `FirstPlayThenFirstMovePolicy` (`first_play_then_first_move`) — la politique par défaut | `Game/Decision/MainPhase/` |
| `MainPhaseViewFactory` — l'unique traducteur identifiant → genre | `Service/GameSetup/` |
| `RiftboundDiscretionaryAction` — **le seul site** qui exécute une action de Main Phase | `Service/GameSetup/` |
| `ResolvedSeatProfile` (ex-`ResolvedSeatPolicy`) + `policyFor()` — le ⚖️ en fonction | `Service/GameSetup/` |
| `SeatDecisionContractTest` — le contrat des deux moitiés, dans les deux sens | `tests/…/GameSetup/` |
| `PolicyViewIsolationTest` — RFT-GAME-023 vérifié sur les **signatures** | `tests/…/Game/Decision/` |
| `GameSessionCpuPlaysTest` — une vraie partie CPU où la machine joue et bouge | `tests/Api/` |
| Scénario `a defended battlefield is fought over` — le premier **vrai** Combat de la famille | `tests/…/Scenario/` |

### Ce que l'écriture a appris — quatre choses, dont deux corrigent un texte

1. **La mesure de la task-06 avait un vice que sa propre variance nulle annonçait.** 71 demi-tours
   sans écart, 100 % Burn Out : le motif n'était pas « le moteur est court », c'était « personne ne
   joue ». Les politiques actives donnent **28,9 demi-tours de moyenne (σ 10,1) et 0 % de Burn
   Out** — voir `.agent/roadmap.md` `#duree-cpu` pour les deux paires mesurées.
2. **Une mesure CPU vs CPU est d'abord une mesure du corpus.** `Zed Champion Deck` perd 30/30 dans
   les deux sens de siège parce qu'il ne contient **aucune** des douze cartes exécutables. Une paire
   dont un seul camp peut agir ne mesure que la vitesse d'un Conquer non contesté ; la seconde paire
   (`Garen`) a été ajoutée pour ça et rend 21/9.
3. **`RiftboundApplySessionAction` était à treize dépendances sous un docblock qui en annonçait
   douze** — la task-06 y avait ajouté `moveAction` et `combat` sans reprendre le paragraphe. Le
   dispatcher que ce paragraphe refusait comme « une indirection sans responsabilité » en a gagné
   une : un siège CPU joue les **mêmes** identifiants, et la seule alternative était de les recopier.
   Extrait, la classe redescend à douze et `RiftboundAdvanceSession` de treize à **dix**.
4. **Le scénario rejouable ne peut pas être conduit par les politiques**, et c'est structurel : la
   famille court sans base de données par construction, une politique de Main Phase lit le corpus.
   Écarté nommément dans la roadmap, avec ce qui le débloquerait et pourquoi on ne veut pas le
   débloquer ainsi.

### Les critères d'acceptation, un par un

- ✅ le test des deux moitiés passe pour les cinq genres produits, **et échoue dans les deux sens** ;
- ✅ une partie mixte s'arrête à chaque décision humaine (inchangé, `GameSessionAdvanceControllerTest`) ;
  une partie CPU/CPU va au bout par `advance` seul — **mesuré sur 60 parties**, jamais bloquée ;
- ✅ `session_decisions` raconte une partie complète, END_TURN et Pass compris — la 305 laisse sa
  ligne pour les **deux** types de siège, vérifié sur une seule session à deux tours ;
- ✅ `make test` (1 319 tests, 32 009 assertions), `make stan` muet, baseline inchangée, `make cs-check`
  propre.

### Écarté nommément

- **le choix de la 323.12/323.13 (`choose_staged`)** reste sans producteur, et la task-07 le
  confirme plutôt que de le supposer : `advance()` fait **un pas à la fois** et `CombatProcess::
  outstanding()` est lu avant les tâches du tour, donc le premier Battlefield Staged ouvre son
  Showdown avant que le siège ne retrouve sa Main Phase. Deux Staged simultanés demanderaient donc
  la 144.3 (le Move simultané, écarté) ou un effet qui déplace sans passer par la Main Phase ;
- **`ReactionPolicy` et `ShowdownPolicy` gardent leur `passes(): bool`.** Elles ne reçoivent aucune
  vue et n'en ont pas besoin : leur seule implémentation ne juge rien. Leur donner une vue
  aujourd'hui serait écrire la signature d'un profil d'IA qui n'existe pas — c'est `#deux-choix`
  sur `ReactionPolicy`, et la task-07 n'a trouvé aucune raison de le contredire.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="duree-cpu"></a>
#### Combien dure une partie CPU vs CPU — mesuré le 2026-08-15 (task-07)

> **Cette section est datée d'avant le producteur de la 355.8**, et elle est gardée telle quelle :
> la remesure de la task-16 est juste en dessous (`#duree-cpu-16`), et l'écart entre les deux est
> lui-même le résultat. Un chiffre remplacé en silence ne dirait pas ce qui l'a déplacé.

30 parties par paire, graines 1-30, montées et déroulées par le **vrai** chemin
(`RiftboundStartGameSession` puis `POST /advance` en boucle, un snapshot par pas), sur une base
jetable. **Toutes se terminent.**

| Paire | demi-tours (min / max / moy. / σ) | fins par points | fins par Burn Out | cartes jouées | Moves | Combats |
|---|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Zed Champion Deck` | 19 / 64 / **28,9** / 10,1 | **30/30** | 0 | 114 | 54 | 60 |
| `Lux Proving Grounds` / `Garen Proving Grounds` | 19 / 63 / **27,0** / 10,2 | **30/30** | 0 | 168 | 85 | 156 |

**Le chiffre de la task-06 est remplacé** : 71 demi-tours à variance nulle, 100 % Burn Out, un
chiffre daté d'avant les politiques actives. Ce qui l'a déplacé n'est pas la longueur mais la
**source des points** : un Conquer (469.1) donne le contrôle d'un Battlefield, et son détenteur
score ensuite un point par tour au Scoring Step (469.2) — le premier Conquer réussi vaut donc les
huit points en sept tours. La variance nulle a disparu avec lui : elle venait de ce que personne ne
jouait rien, donc la longueur ne dépendait que de la taille des decks.

**Une découverte qui n'est pas une conséquence de la tranche, et qu'il faut lire comme telle** : sur
la première paire, `Lux Proving Grounds` gagne **30/30 dans les deux sens de siège**, et le journal
dit pourquoi — `Zed Champion Deck` ne joue **aucune** carte, ni ne bouge, de toute la partie. Ce
n'est ni un défaut de la politique ni un avantage de position : le corpus n'a que **douze cartes
exécutables** (`riftbound:effects:coverage`), et cette liste n'en contient aucune. La seconde paire
est là pour ça — les deux decks en portent, les deux sièges agissent, et les victoires se répartissent
21/9. **Toute mesure CPU vs CPU est donc d'abord une mesure de ce que le corpus laisse jouer**, et une
paire dont un seul camp peut agir ne mesure que la vitesse d'un Conquer non contesté.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Un siège CPU joue enfin des cartes — déménagé de `.agent/moteur.md`

- [x] **Un siège CPU joue enfin des cartes — FERMÉ (task-07, 2026-08-15).** L'entrée disait « un
      siège CPU ne joue aucune carte » et son motif était l'absence de politique, pas une limite du
      moteur : la 353 était ouverte depuis la task-03, la 144 depuis la task-06, et la machine
      passait quand même. Le ⚖️ de la task-07 (Raulnet) a tranché — le profil par défaut `deck_plan`
      devient **actif** en Main Phase, avec une politique délibérément simple et **nommée pour ce
      qu'elle fait**.

      `FirstPlayThenFirstMovePolicy` (`first_play_then_first_move`) : la première carte offerte, puis
      la première unité offerte, puis on finit la phase. Les trois choix que le nom avoue sont
      arbitraires et déterministes, jamais des jugements — choisir *mieux* demanderait `CardScorer`
      et `HeuristicWeight`, et fabriquer ce jugement ici produirait la stratégie que rien ne mesure
      dont l'ancienne entrée se protégeait. **Ce qui a changé est le gardien, pas la règle** :
      l'aveu est passé de l'absence de politique au **nom** de la politique.

      L'ordre des genres est déclaré en donnée (`self::ORDER`) et il a un motif de règle : un Move
      suppose une unité sur une Location, et rien d'autre que la 353 ne l'y met (141.1.a.1, 359.2.c) ;
      et un Move peut **couper** la phase (450 → 323.9 → 335 gèle le tour, 144.1.c interdit la suite)
      là où jouer une carte ne le peut jamais. Les actions `[Add]` ne sont jamais prises : hors d'un
      paiement, elles remplissent un Rune Pool que la 316.3 videra.

      **Deux conséquences que la tranche a rendues vraies plutôt que promises :**

      - **`most_runes_ready` a enfin un producteur.** Écrite une tranche trop tôt par le contrat des
        deux moitiés et jamais atteinte, elle répond dès qu'une machine joue une carte payable de
        plusieurs façons (444). Le contrat se justifie tout seul : la moitié écrite d'avance n'a rien
        coûté et a évité qu'une partie se bloque le jour où l'autre est arrivée ;

        > **Elle a changé de PRODUCTEUR le 2026-08-17** (sous-tranche 5.1.1 de la task-19), et ce
        > qu'elle décide avec : une machine **tape ses runes puis pose sa carte**, comme un humain
        > le fera. La politique garde son nom et son classement — c'est son application qui bouge,
        > d'un rang de paiement (`pay:{n}`) vers les Commands de la 164.2 (`add:exhaust:`,
        > `add:recycle:`), une par pas et re-décidée à chaque pas.
        > Trois conséquences : `decided_by = most_runes_ready` s'écrit désormais avec
        > `kind = discretionary` (410.1) et non plus `pay`, chaque tap porte dans son `detail` la
        > carte qu'il paie (`paysFor`), et **l'attente `pay` comme `pay:{n}` sont devenues
        > inatteignables pour un siège CPU** — mesuré : **553 lignes `kind: pay` → 0** sur 30 parties.
        > Rien n'était supprimé pour autant : le chemin humain de la 444 est arrivé en 5.1.2, et
        > la 5.1.3 a retiré `RiftboundPaymentActions` **des deux côtés à la fois** (2026-08-18) —
        > y compris la branche CPU de la 444, qui n'est plus qu'un garde bruyant
        > (`RiftboundAdvanceSession` `#inatteignable`) ;
      - **`never_plays_a_card` a disparu, et il n'a aucun site restant.** Le critère est celui d'un
        aveu : on le retire quand ce qu'il avoue cesse d'être vrai. `only_legal_action` **reste**,
        borné au cas où il est exact — une seule action ouverte —, et il est devenu rare : toute rune
        sur une Base ouvre sa 164.2, donc il ne s'écrit plus qu'au premier tour d'un siège dont la
        Base est vide.

      **Écarté nommément, et c'est le seul écart de cette entrée** : le scénario rejouable ne peut
      pas être conduit par les politiques. La famille court **sans base de données** par construction
      (`GameScenarioRunner` `#cout-declare`) et une politique de Main Phase lit `RiftboundPlayableCards`,
      donc le corpus. Les deux moitiés sont couvertes autrement — la politique par
      `FirstPlayThenFirstMovePolicyTest`, le chemin complet par `GameSessionCpuPlaysTest` (une vraie
      partie, avancée par `POST /advance` et rien d'autre). Ce qui le débloquerait est un second
      runner à corpus, c'est-à-dire exactement la seconde façon de jouer un pas que cette famille
      existe pour éviter.

      **`pass_always`, elle, était atteinte avant** (task-04), et la différence mérite d'être
      lue : une machine ne jouait pas de carte, mais elle **répondait** à celles qu'on lui jouait. Un
      humain qui lance un sort contre un siège CPU ouvre la fenêtre de la 359.3.c, et la machine y
      passe Priority — un vrai pas, une vraie ligne de `session_decisions`. C'est la première
      politique du chantier à avoir été exercée par une partie réelle plutôt qu'écrite d'avance.
      Elle **reste** un aveu après la task-07, et c'est le critère appliqué : une machine ne sait
      toujours pas *choisir* une Reaction.

      **Et depuis la task-12, cette ligne dit enfin quelque chose.** Tant que la fenêtre n'offrait
      que le Pass, `alternatives` portait un seul élément et le journal ne pouvait pas distinguer
      « il n'avait pas le choix » de « il a choisi de ne rien faire » — une limite du moteur se
      lisait comme une absence d'option. La liste porte maintenant les cartes `[Reaction]` payables
      que la machine a **déclinées**, ce qui rend l'aveu mesurable : c'est le premier endroit du
      chantier où un comportement CPU est comparable à autre chose que lui-même. La décision
      elle-même n'a pas bougé — choisir *laquelle* jouer reste un profil d'IA, sans `CardScorer`.

### Un profil complet nomme cinq choses, et `decided_by` en porte une par décision — déménagé de `.agent/database.md`

**Un profil complet nomme cinq choses, et `decided_by` en porte une par décision** (task-07) : le
mulligan (117), la Main Phase (410.1), le paiement (444), la fenêtre de Reactions (338.1) et le
Showdown (347). Deux valeurs de cette colonne ne sont **pas** des noms de politique et ne doivent pas
être comptées comme telles par une mesure : `only_legal_action`, écrit quand la phase n'offrait
qu'une action — donc quand rien n'a été décidé —, et `null`, qui dit qu'un humain a répondu
lui-même. L'aveu `never_plays_a_card` a disparu avec la task-07, qui lui a donné une politique.

### Depuis `CLAUDE.md` § Commands (task-152, 2026-09-24) — `riftbound:game:init`

```bash
# The Setup Process run on two imported deck lists, stored as snapshot 0 of a new
# `GameSession`. The first thing in this project to produce a *game* rather than an analysis,
# and the first caller `src/Plugin/Riftbound/Game/` ever had.
# A SESSION ALWAYS STOPS AT RULE 116, whatever its seats hold. The Mulligan is a player decision
# and a session that took it for a human seat would not be that player's game, so rule 117 is a
# STEP of the match, applied seat by seat on a Boardgame reread from a snapshot. Rule 118 stays
# out, and `SessionStatus::Setup` is a finished state for what it claims to be.
# `--seat1/2` say WHO plays: `human` (the default) waits to be asked, `cpu:BEHAVIOUR` names the
# strategy that will answer for it — a policy name or hand positions, resolved at creation so a
# typo fails while you are still reading the command line. Bare `cpu` takes the plugin's default
# (`deck_plan`), same as the creation screen, which no longer asks: a mulligan policy is an engine
# decision, not a player preference. The `cpu:NAME` form stays because THIS command measures, and
# a measurement names the strategy it compares.
# The one-shot 110 → 117 path is untouched and is `RiftboundGameSetup`'s own: both seats or
# neither, no session, 7 000 matches/s — what `riftbound:mulligan:measure` calls.
# Not idempotent, unlike every other command here: two runs of one seed are two matches that
# start alike, not one match imported twice.
# Determinism is per named operation, not per game: `Boardgame::randomizerFor('shuffle:…')`
# derives its own stream from the seed, so a snapshot resumes without anyone counting how
# much randomness a shuffle consumed — which is exactly what the previous mechanism could
# not do, and why no snapshot written before it would have been replayable. Rule 416.5's random
# recycle order is one of those streams, so a two-card mulligan shifts nothing else.
```

### Depuis `CLAUDE.md` § Commands (task-152, 2026-09-24) — `POST /api/sessions` et `/advance`

```bash
# The same thing over HTTP: `POST /api/sessions` with {seats: [{deck, controller?, behaviour?,
# name?}, …], seed?, matchId?} — decks by id there, by name on the command line. `seats` is
# ORDERED: a seat's index in the array is its position in the game state. Neither one mounts the round
# itself: both call `RiftboundStartGameSession`, which is the whole point. The project's strategy
# (analysis → simulation → real games) only holds if the three paths cross the SAME service, so a
# second way to start a match would make them incomparable. `--dry-run` is the one path that skips
# it, calling `RiftboundGameSetup` alone — the game rule with no session, which is exactly what the
# simulator calls.
#
# WHAT COMES AFTER 118 IS ASKED FOR ONE STEP AT A TIME. `POST /api/sessions/{id}/advance` performs
# exactly ONE thing that happens without anyone being asked — a CPU seat's decision, or a task the
# rules make Outstanding (ready, score, channel, draw, expire) — and returns it with the state it
# produced. The client calls again while a step comes back, which gives the browser the RHYTHM
# without giving it the DECISION. Neither creation nor `POST /action` advances anything any more:
# one way to play a step, or a `201` would return a state that is neither the setup's nor the
# game's. Every step writes its own snapshot, so the sequence of states IS the stream a replay will
# play back — which is why there is no `events[]` beside it (`docs/getdesign.md` §12.12 forbids the
# two structures). The turn engine itself (`Game/Turn/`) is a pure function of a `Boardgame`: eight
# positions derived from `Phase::cases()`, seven carrying a task and one — the Main Phase — waiting
# on a player, whose only legal action is rule 305. What each position does NOT do yet, and why, is
# in the plugin: `src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md#structure-du-tour`.
```
