# Task 07 — Décisions, orchestration, boucle IA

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
