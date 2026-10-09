# Task 24 — le Smart Pass sur le Showdown (347, UX §45-46)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 8 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-08-25 (Fable, sur demande de Raulnet). Les deux ⚖️ sont TRANCHÉS le même jour
(Raulnet) : option A partout — le Combat Showdown est dans la fenêtre, et le scénario task-22 se
re-dérive avec un deck qui porte `Cleave`.** Pur moteur, une tranche, zéro schéma, zéro CSS, zéro JS. C'est la première des huit suites
planifiées dans `.local/last_task_reporting.md`, et la plus petite : une dette **datée** que
`.agent/mesures.md#une-action-enfin` porte depuis la tranche 4 de la task-23.

> **Note d'exécution** : la task touche `src/`, donc elle se mène en **worktree**
> (`.claude/worktrees/agent-a7b1a2f7fc541526d`, `reset --hard main` d'abord — `vendor`, `CardAst`,
> `InteractionIndex.json` COPIÉS, `compose.yaml` 8010/5442 jamais committé). Elle re-mesure
> `riftbound:effects:coverage` (attendu : **inchangé**, 18 / 63 / 1 099) et la paire CPU vs CPU
> (attendu : **identique graine par graine** — aucun siège humain dans une mesure).

## Le fait

La 347 donne au siège qui tient le Focus deux gestes : jouer une carte ou une capacité légalement
timée (347.1), ou passer (347.2). Quand tous ont passé une fois en séquence, le Showdown se ferme
(347.2.a, 348).

Jusqu'au 2026-08-25, **aucune carte exécutable du corpus ne portait `[Action]` seul** (806.1), donc
l'offre d'un Showdown ne contenait que la passe — pour tout le monde. `.agent/moteur.md` (entrée
`showdown`) l'écrivait, et posait la condition de ce chantier mot pour mot : « *le jour où une
`[Action]` deviendra exécutable, c'est aussi ce jour-là qu'il faudra étendre le Smart Pass
(task-12) à cette fenêtre* ». `Cleave` (ogn-004-298, « *[Action] — Give a unit [Assault 3] this
turn* ») est entrée avec la couche Ability de la task-23. La condition est remplie ; le travail
ne l'est pas.

**Ce que ça coûte aujourd'hui** : un siège humain sans `[Action]` payable voit un Showdown qui
n'offre que « Passer le Focus », et clique — à chaque Showdown, y compris ceux qu'ouvre le Move
d'un siège CPU **sur son propre tour**, et à chaque Step d'un Combat (60 Combats sur 30 parties
CPU vs CPU, deux passes chacun). C'est choisir dans un ensemble à un élément, ce que ce dépôt
refuse déjà à trois endroits (`PlayCard` `#un-pas` pour la 444 à solution unique,
`RiftboundPlayableCard::location()` pour la 355.2, `RiftboundSeatOffer::smartPasses()` pour la
338.1).

**Pourquoi il ne pouvait pas être écrit avant, et pourquoi c'est un ajout maintenant** : sans
réponse existante, un Smart Pass aurait fait disparaître la fenêtre **entière** — un joueur
n'aurait jamais vu un Showdown, et le jour où une `[Action]` serait entrée, il l'aurait vue
apparaître sans comprendre. C'est l'ordre que la task-12 avait protégé pour la fenêtre de
Reactions (« *les deux sont dans le même commit* »). Ici les deux moitiés existent déjà — l'offre
(`showdownPlays()`, `#une-action-enfin`) depuis hier, la passe depuis la task-06 — donc la
tranche n'écrit que le pas.

## Références

- 341-348 (le Showdown ; 345 le Focus initial ; 346/346.1 le Focus qui passe à la fermeture d'une
  Chain ; 347.1 / 347.2 les deux gestes ; 347.2.a / 348 la fermeture) ;
- 343.1.a / 343.1.b (par défaut rien ne se joue en Showdown State) ; 806 (`[Action]`), 813
  (`[Reaction]`, « *only Permission* ») ; 308.1.a (l'attente) ;
- 463-466 (les Steps de Combat ; 464.2.c.1.a / 464.2.d le Focus de l'Attaquant) ;
- 312.1.b (personne ne tient Priority pendant une finalisation), 337.1 (un item Pending est un
  devoir), 419.3 / 340.1 (une résolution suspendue n'est pas une fenêtre) — les trois bornes que
  `smartPasses()` porte déjà et que la nouvelle branche hérite ;
- UX §45-46 (le Smart Pass), §47 (la fuite « il a passé tout de suite »), sans objet en solo ;
- `.agent/moteur.md` : entrées `showdown`, « Le Smart Pass », `#une-action-enfin`,
  `#showdown-ne-se-refermait-pas` ; `.agent/database.md` : « une tâche imposée n'y figure pas ».

## Existant

| Où | Ce que c'est |
|---|---|
| `RiftboundSeatOffer::smartPasses()` `#smart-pass` | la condition de la 338.1 : Chain non vide, rien de Pending, aucune résolution suspendue, `reactions()` vide → `true` |
| `RiftboundSeatOffer::showdownPlays()` `#filtre-showdown` | le filtre `isAction` de l'offre — ce qu'un Showdown laisse jouer (308.1.a, 813.3) |
| `RiftboundSeatOffer::showdownActions()` | `forShowdown()` : la passe **plus** ces cartes — jamais vide |
| `RiftboundAdvanceSession::advance()` | branche « siège humain attendu » : `smartPasses() ? smartPass() : null` ; branche CPU : `showdown() !== null → passFocus()` avec sa ligne de journal (`pass_focus_always`) |
| `RiftboundAdvanceSession::smartPass()` | un pas, un snapshot, **aucune** ligne de `session_decisions`, via `playCard->passPriority()` |
| `RiftboundSessionProjection::advanceable()` | lit **le même** `smartPasses()` — c'est ce qui garantit que `projection.advance` et `POST /advance` ne divergent pas (`#un-seul-lecteur`) |
| `CombatProcess::passFocus()` | la 347.2 elle-même, et `outstanding()` rend `CombatTaskId::Close` quand tous ont passé |
| `RiftboundTurnEngine::awaitedSeat()` | en Showdown, le détenteur du Focus |
| `RiftboundSeatOfferTest` | `test_the_smart_pass_fires_only_when_nothing_can_answer`, `test_the_smart_pass_needs_a_window_to_exist`, `test_a_pending_item_is_not_a_window_the_smart_pass_may_close`, `test_a_showdown_offers_the_first_action_only_card` (`#une-action-enfin`) |
| `GameSessionShowdownTest` | `test_a_human_seat_in_a_showdown_is_asked_and_the_engine_stops`, `test_passing_the_focus_closes_the_showdown_and_conquers` (lit `projection.advance` avant chaque pas, `#la-boucle-du-navigateur`), la moitié CPU |
| `tests/js/e2e/scenarios/move-et-showdown.json` | checkpoint `showdown-focus` : siège **0 humain** (`Lux Proving Grounds`, aucun `Cleave`), `awaiting.kind = showdown`, `awaiting.seat = 0` |
| `tests/js/e2e/session-move.spec.js` | « 347.2 — le bouton unique porte son TROISIÈME verbe » : clique « Passer le Focus », compte les `showdown:pass_focus` du journal, attend `data-state` neutral |

**Ce que la nouvelle branche ne réinvente pas** : la doctrine des trois bornes. Une résolution
suspendue (419.3) et un item Pending (337.1) sont déjà refusés en tête de `smartPasses()`, et un
Showdown **Closed** (Chain non vide) est d'abord une fenêtre de Reactions — la branche existante
s'y applique, et `advance()` lit la Chain avant le Showdown pour cette raison. La nouvelle
branche ne se lit donc que sur un Showdown **Open** : Chain vide, `showdown() !== null`.

## Spécification — une tranche

**`RiftboundSeatOffer::smartPasses()` gagne une seconde fenêtre.** Après les deux bornes
existantes :

```
si la Chain est vide et qu'un Showdown est ouvert
    et que $seatIndex tient le Focus
    → rendre showdownPlays(of($board, $seatIndex)) === []
sinon (la branche de la 338.1, inchangée)
```

Trois choses que la forme doit tenir :

- **le Focus, pas Priority.** La 347 attend « *the player with Focus* » ; `awaitedSeat()` le
  rend déjà, mais `smartPasses()` doit le **vérifier** plutôt que le supposer de son appelant —
  la branche de la 338.1 vérifie bien que la fenêtre existe avant de lire l'offre, et celle-ci
  fait pareil ;
- **« aucune réponse » est `showdownPlays()` vide**, c'est-à-dire aucune carte à `[Action]` ou
  `[Reaction]` **payable** (au sens de `of()` — le même énumérateur que la Main Phase, ce que la
  task-12 a rendu structurel). Une `Cleave` en main mais impayable est « aucune réponse » : la
  règle est la même qu'en 338.1, et une carte impayable n'est pas une alternative ;
- **dès qu'UNE réponse existe, l'arrêt est total** — pas de « la carte est mauvaise ». Juger
  serait une stratégie, et ce chantier n'en écrit pas en passant (task-31).

**`RiftboundAdvanceSession::smartPass()` apprend la seconde fenêtre.** Aujourd'hui il appelle
`passPriority()` ; sur un Showdown Open c'est `combat->passFocus()`. Un `match` sur ce que le
plateau dit (Chain non vide → Priority, Showdown → Focus), un désaccord **lève** — jamais un
`default` qui passerait l'un pour l'autre : ce sont trois passes distinctes
(`.agent/moteur.md`, « *`showdown:pass_focus` est une TROISIÈME passe, et les confondre serait
une faute de règle* »). Le pas rendu porte `kind: showdown`, `rule: 347.2`, pas de ligne de
journal (une alternative vide n'est pas une décision — `.agent/database.md`).

**`advanceable()` ne change pas d'une ligne**, et c'est le test de la forme : il lit
`smartPasses()`, donc `projection.advance` dit `true` sur ce Showdown sans qu'on y touche. Le
navigateur redemande un pas, le Focus passe, le siège CPU passe à son tour, `Close` — la boucle
que `#showdown-ne-se-refermait-pas` a réparée court désormais **sans clic**.

**Le siège CPU ne bouge pas.** Il garde `passFocus()` et sa ligne `pass_focus_always`, dont les
`alternatives` portent ce qu'il a décliné — c'est ce qui rend l'aveu mesurable (task-12,
`#hors-smart-pass` : « *il ne regarde pas le contrôleur du siège* »).

### Ce que la tranche livre aussi

- **Deux tests d'offre sur le même plateau à une carte près** (`RiftboundSeatOfferTest`) : un
  Showdown Open, le siège tient le Focus, main sans `[Action]` → `true` ; on pose `Cleave` payable
  en main → `false`. Plus les bornes : Focus tenu par l'**autre** siège → `false` ; Showdown Closed
  (une carte sur la Chain) → c'est la branche de la 338.1 qui répond, pas celle-ci ;
- **le test d'API** (`GameSessionShowdownTest`) : `test_a_human_seat_in_a_showdown_is_asked_and_the_engine_stops`
  devient faux tel quel — le moteur ne s'arrête plus. Il se **scinde** : (a) un siège humain
  **avec** une `[Action]` payable est demandé et le moteur s'arrête (le contrat d'avant, tenu
  sous la condition qui le fonde) ; (b) un siège humain **sans** réponse voit le moteur passer
  pour lui — `POST /advance` rend un pas `347.2`, **aucune** ligne de `session_decisions` pour ce
  siège, `projection.advance` vrai avant et le Showdown fermé après. Le test lit
  `projection.advance` avant chaque pas, comme `#la-boucle-du-navigateur` l'exige ;
- **le scénario task-08** : un Showdown non-Combat avec un siège dont l'offre est vide, la suite
  des identifiants de pas gagne un `347.2` sans décision ;
- **`.agent/moteur.md`** : l'entrée `showdown` et `#une-action-enfin` disent « fait », datées ;
  l'entrée « Le Smart Pass » gagne sa seconde fenêtre et ses bornes ;
- **Un passage de `make stan` a segfaulté et il est nommé plutôt que tu** : « *Child process error
(exit code 139) while running parallel worker* », une fois, pendant que le conteneur `node` et la
suite PHPUnit chargeaient la même machine. Les trois passages suivants — dont un `--debug`, qui
analyse **sans** parallélisme — rendent `[OK] No errors`. C'est une panne d'environnement et pas une
trouvaille d'analyse, mais un `make stan` rouge se raconte.

**`riftbound:game:measure`** : Lux/Garen identique graine par graine — c'est la preuve attendue
  et non un résultat nul.

## Décisions ⚖️

### ⚖️ n°1 — le Combat Showdown est-il dans la fenêtre ?

Les 347.1/347.2 s'appliquent aussi pendant un **Combat** (343.1 : « *Showdown State if a Showdown
or Combat is in progress* » ; 348.1 : après les passes, les Steps reprennent), où le Focus est
donné à l'Attaquant (464.2.d) puis tourne entre deux tâches imposées.

- **Option A (recommandée, et TRANCHÉE — Raulnet, 2026-08-25)** : les deux — la condition « rien à jouer » ne dépend pas d'un Step,
  et `smartPasses()` ne lit que `showdown() !== null`, ce qui couvre les deux sans une ligne de
  plus. C'est là que le clic inutile est le plus fréquent (deux passes par Combat, 60 Combats
  sur 30 parties). Le test d'API en exerce **un de chaque**.
- **Option B** : le Showdown sans Step seulement (celui de la session 2 du 2026-08-24). Coût :
  une condition de plus à écrire (`currentStep() === null`) pour refuser un pas que la règle
  autorise, et un joueur qui clique deux fois par Combat.

### ⚖️ n°2 — le plateau pré-monté `showdown-focus` et le parcours de la 347.2

Le checkpoint `showdown-focus` de `move-et-showdown.json` affirme qu'un siège **humain** reçoit
`awaiting.kind = showdown` — avec `Lux Proving Grounds`, qui ne porte aucun `Cleave`. Après cette
tranche, cet état **n'existe plus** : le moteur passe pour lui, et `make db-e2e` rougit sur le
checkpoint, ce qui est l'ordre dans lequel on veut l'apprendre. Le parcours Playwright
« 347.2 — le bouton unique porte son TROISIÈME verbe » perd son plateau avec lui.

- **Option A (recommandée, et TRANCHÉE — Raulnet, 2026-08-25)** : **re-dériver le scénario avec un deck qui porte `Cleave`** pour le
  siège humain (`Zed Look At The Moves` ou `Rumble Mecha Zero Battering Ram`, les deux seuls du
  corpus) et une graine où elle est en main et payable au moment du Showdown. Le checkpoint
  gagne une assertion (`seats.0.hand` porte `ogn-004-298` avec `unplayable: null`), le parcours
  garde son bouton **et** prouve la moitié qui compte : un humain qui **a** une réponse voit la
  fenêtre. Un second checkpoint, `showdown-smart-pass`, tient l'autre moitié sur un siège sans
  réponse (`awaiting` n'est **pas** `showdown` pour lui, la partie a continué). Coût : trouver la
  graine (la task-22 le fait par balayage), et un `db-e2e` à rejouer.
- **Option B** : garder le scénario tel quel et **retirer** le parcours de la 347.2 — le bouton
  « Passer le Focus » n'aurait plus de plateau où être vu par un humain sans `[Action]`. Coût :
  le seul parcours qui constate `#showdown-ne-se-refermait-pas` dans un navigateur disparaît, et
  le troisième verbe du bouton n'est plus éprouvé qu'en unitaire.
- **Option C** : Option B plus un siège humain mis **volontairement** en main-vide-de-Showdown
  par un `act` du scénario — refusée d'avance : un scénario ne manipule pas la main.

## Prescrit sans arbitrage

- **aucune ligne de `session_decisions`** pour le pas d'un siège humain : des alternatives vides
  ne sont pas une décision (`.agent/database.md`), c'est la doctrine de la task-12 mot pour mot,
  et `passedFocus()` du parcours compte alors les passes **CPU** seulement — à relire ;
- **le pas existe, daté, avec son snapshot**, rejouable : ce qui disparaît est l'**attente**, pas
  l'**événement** (`#pas-la-fenetre`) — sans quoi la 347.2.a ne pourrait plus compter les passes ;
- **il ne juge aucune réponse** et **ne regarde pas le contrôleur** : l'appelant (`advance()`,
  `advanceable()`) ajoute la moitié « qui tient le siège », comme aujourd'hui ;
- **la 346.1 n'est pas touchée** (le Focus ne passe pas si la Chain s'est ouverte sur un
  déclenchement ou un `[Add]`) : elle concerne la fermeture d'une Chain, pas une passe, et elle
  n'a pas de producteur ;
- **§47 (la fuite d'information) reste sans objet** en solo contre un CPU, reconduit tel quel ;
- **aucune ligne de JS ni de CSS** : `loop.js` redemande un pas quand `projection.advance` le
  dit, et c'est déjà ce qu'il fait ;
- **`riftbound:effects:coverage` est inchangé** — la tranche n'ouvre aucune carte —, et un
  chiffre qui bougerait serait un défaut.

## La recette

1. `make test` (engine : les deux tests d'offre, le test d'API scindé, le scénario task-08) ; stan
   muet, baseline inchangée, cs sans diff ;
2. `make db-e2e` — rougit sur `showdown-focus` **avant** la re-dérivation (⚖️ n°2 A), vert après ;
3. `make js-e2e` (le parcours de la 347.2 sur son nouveau plateau, plus `showdown-smart-pass`) ;
4. `make game-measure` : Lux/Garen **identique** graine par graine (17/52/29,2/σ9,6, 17-13, 399
   cartes, 1 918 taps) ;
5. `riftbound:effects:coverage` : 18 / 63 / 1 099, inchangé ;
6. une partie réelle contre CPU, dans un navigateur : le Showdown ouvert par le Move d'un CPU
   sur son tour se referme **sans clic** quand la main ne porte pas d'`[Action]`, et s'arrête
   quand elle en porte une.

## Critères d'acceptation

- un siège humain sans `[Action]`/`[Reaction]` payable dans un Showdown Open ne reçoit plus
  d'attente : `POST /advance` rend un pas `347.2`, sans décision consignée ;
- un siège humain **avec** une telle carte reçoit l'attente et le moteur s'arrête — les deux
  tenus sur le même plateau à une carte près ;
- `projection.advance` et `POST /advance` ne divergent pas (un seul lecteur, `smartPasses()`) ;
- `smartPass()` lève sur un plateau où ni la Chain ni le Showdown ne disent quelle passe faire ;
- le siège CPU garde sa ligne de journal et ses `alternatives` ;
- la paire CPU vs CPU est identique graine par graine ; la couverture ne bouge pas ;
- `.agent/moteur.md` dit « fait » là où il disait « la condition est remplie et le travail ne
  l'est pas ».

## Hors périmètre — nommé

- le mode MANUAL du §46 (un joueur qui veut voir chaque fenêtre, même vide) — V2 ;
- les **capacités activées** de la 347.1 (« *or Activated Ability* ») — task-29 ; la fenêtre les
  offrira par `showdownPlays()` étendu, et ce Smart Pass les lira sans changer ;
- `[Reaction]` conditionnel d'Ambush (822.1.b) — task-28, même remarque ;
- la 346.1 ; la 340.2.a (le Focus passe après une résolution en Showdown — sans item qui résolve
  en Showdown jusqu'à ce qu'un humain joue `Cleave`, et c'est une conséquence de cette tranche à
  **observer**, pas à écrire : la première résolution d'une `[Action]` en Showdown est un cas
  que `CombatProcess` doit déjà savoir tenir, sinon c'est un défaut trouvé et nommé) ;
- toute politique CPU qui **choisit** de jouer `Cleave` en Showdown — task-31.

---

## Tranche 1 — livrée (2026-08-25)

Une seule tranche, comme le cadrage l'annonçait. **Zéro schéma, zéro CSS, zéro JS de `public/`**,
`riftbound:effects:coverage` inchangé au chiffre près et la paire CPU vs CPU identique graine par
graine. Ce que la tranche n'avait pas prévu tient en une ligne et vaut le reste : **la première
carte à porter `[Action]` seul n'est pas `Cleave`, et ne l'était déjà plus depuis neuf jours.**

### Livré

**`RiftboundSeatOffer::smartPasses()` `#deux-fenetres` — une seconde fenêtre, et une borne
hoistée.** La condition se lit désormais en trois temps : une résolution suspendue n'est jamais une
fenêtre (419.3, inchangé), un item **Pending** n'en est pas une non plus (337.1, *remonté* parce
qu'il vaut des deux branches), puis la Chain **avant** le Showdown — une Chain non vide est la
fenêtre de la 359.3.c (336 lui donne le sol même pendant un Showdown), sinon un Showdown ouvert dont
ce siège tient le **Focus** répond `showdownPlays() === []`.

Trois décisions de forme, chacune parce qu'elle est une façon de se tromper :

- **le Focus est vérifié ici** (347.2) et pas supposé de l'appelant. `awaitedSeat()` le rend déjà
  (335.1 + 313.2), mais la branche de la 338.1 vérifie bien que *sa* fenêtre existe avant de lire
  l'offre ; un `true` rendu au siège qui ne tient pas le Focus ferait passer un droit que personne
  ne lui a donné, et le pas suivant ferait tourner le Focus dans le mauvais sens (347.2.b) ;
- **l'ordre Chain → Showdown** est celui des deux appelants, et il est **observable** : `Cleave`
  porte `[Action]` seul, donc la 347.1 l'accepte et la 338.1.a la refuse (813.1 fait d'une Reaction
  une Action, jamais l'inverse). Les deux branches rendent donc des réponses **opposées** sur la
  même main, à un item de Chain près — c'est le seul montage qui rende l'ordre visible, et c'est un
  test ;
- **`showdown() !== null` et rien de plus** (⚖️ n°1, option A) : un Combat Showdown est dans la
  fenêtre. Les Steps 2 et 3 n'y tombent jamais — la 465.1 et la 466.2 en font des Tasks, donc
  `CombatProcess::outstanding()` les rend au moteur avant qu'aucun siège ne soit consulté, ce que la
  suite de pas du test d'API montre plutôt qu'elle ne le promet.

**`RiftboundAdvanceSession::smartPass()` `#quelle-passe` — un `match` qui lève.** Chain non vide →
`passPriority()` (338.1.b) ; Showdown → `focusPass()` (347.2) ; `default` → `LogicException`. Ce sont
trois passes distinctes et les confondre est une faute de règle ; un `default` silencieux passerait
Priority que personne ne détient (312.1.b) ou ferait tourner un Focus qui n'existe pas (313.5). Le
nouveau `focusPass()` `#focus-sans-journal` est le pendant exact de `passFocus()` **à la ligne de
journal près**, et cette différence-là est tout le Smart Pass : il rend un `TurnTaskOutcome`, donc le
pas repasse par `engineStep()` comme une tâche du tour — un snapshot, aucune décision.

**Un écart au cadrage, nommé** : la spécification écrivait « *le pas rendu porte `kind: showdown`* ».
Il porte `kind: turn_task`, comme le Smart Pass de la 338.1 qui le précède — le `kind` d'un
`AdvancedStep` dit *de quelle nature* est le pas, et « personne n'a décidé » est précisément ce que
`turn_task` veut dire. Lui donner `showdown` aurait fait ressembler à une décision de siège un pas
sans ligne de journal, et aurait fait diverger les deux moitiés d'un même mécanisme. Aucun lecteur
n'en dépend : `public/js/session/` ne lit `kind` que sur `awaiting`, sur un item de Chain et sur une
cible de dépôt — jamais sur le pas que `POST /advance` rend.

**`advanceable()` n'a pas changé d'une ligne de code**, et c'est le test de la forme : elle lit le
même `smartPasses()` (`#jamais-deux-listes`), donc `projection.advance` a suivi sans qu'on y touche.
Seul son commentaire dit maintenant « une fenêtre de Reactions (338.1) **ou de Showdown (347)** ».
Le siège CPU n'a pas bougé non plus : `passFocus()`, `pass_focus_always`, ses `alternatives`.

**Les tests** — `make test` 1 696 → **1 702** :

| Où | Ce qu'il tient |
|---|---|
| `RiftboundSeatOfferTest` (+5) | le couple sur le même plateau à une carte près ; la borne du **Focus** (les deux sièges d'un même plateau, un seul `true`) ; le Showdown **Closed** répondu par la 338.1 ; et `#pas-la-premiere` (voir « Trouvé ») |
| `GameSessionShowdownTest` (+2, un **scindé**) | (a) un humain **avec** une `[Action]` payable est demandé et le moteur s'arrête ; (b) un humain **sans** réponse voit le moteur passer — `projection.advance` lu avant chaque pas, `decidedBy: null`, **une** seule ligne de `showdown:pass_focus` au journal et c'est celle du CPU ; (c) un **Combat** Showdown, dont la nature se lit à la suite de pas (`combat:damage` après les deux passes, jamais `combat:close`) |
| `StageE2eScenariosCommandTest` | son `expect` change de motif, voir « Trouvé » |
| `tests/js/e2e/session-move.spec.js` (+1) | le Showdown qu'un joueur **ne voit pas**, constaté dans un navigateur par une absence au journal |
| `tests/js/e2e/scenarios/` | `move-et-showdown.json` gagne le checkpoint `showdown-smart-pass` et perd un `act` ; `cible-attendue.json` perd le même |

### Trouvé — ce que le cadrage ne prévoyait pas

**1. `Cleave` n'est pas la première carte exécutable à porter `[Action]` seul, et c'est la
découverte de la tranche.** Sur les **dix-huit** cartes que `riftbound:effects:coverage` compte
jouables avec effet, **neuf** portent `[Action]` sans `[Reaction]` :

| Carte | Entrée depuis |
|---|---|
| `Falling Comet`, `Final Spark`, `Hextech Ray`, `Incinerate`, `Void Seeker`, `Blast of Power` | **task-16** (2026-08-15) |
| `Primal Strength`, `Punch First` | task-23, tranche 2 (2026-08-25) |
| `Cleave` | task-23, tranche 4 — la **neuvième** |

La phrase de la task-06 (« *aucune carte exécutable du corpus ne porte `[Action]` seul* ») a donc
cessé d'être vraie **le jour de la task-16** et personne ne l'a relue ; la tranche 4 de la task-23 l'a
recopiée en croyant la contredire, et le cadrage de cette task s'appuie dessus. Le compte se fait en
une ligne — les cartes de `--format=json` dont le texte imprime `[Action]` et pas `[Reaction]`.

**Ce que ça change et ce que ça ne change pas** : le travail est le même et sa justification
grandit — la 347.1 offrait de vraies réponses depuis neuf jours, donc le clic pour rien coûtait
depuis neuf jours. Ce qui reste vrai de `Cleave` se dit autrement : c'est la première `[Action]`
seule dont l'effet soit un `grant_keyword`, et la première dont la cible se satisfasse d'une unité à
la **Base** (355.9.a.1) — les six de la task-16 exigent « *at a battlefield* » ou tuent. Les deux
paragraphes fautifs de `.agent/moteur.md` sont **gardés** avec leur démenti daté au-dessus, parce
que l'erreur est le renseignement : une affirmation de vacuité se re-mesure à chaque chantier qui
pourrait la déplacer, ce que `EventProducer` `#vacuite` demande déjà pour les événements. Un test
daté la garde désormais (`RiftboundSeatOfferTest` `#pas-la-premiere`).

**2. Le ⚖️ n°2 reposait sur une prémisse fausse, et la mesure l'a dit avant la première ligne de
scénario.** Il annonçait que l'état `showdown-focus` « n'existe plus » après la tranche, et donc une
re-dérivation avec un deck portant `Cleave` plus une graine à balayer. C'est faux : à **ce**
Showdown-là, `Lux Proving Grounds` tient `Falling Comet` (5 Energy Mind, `[Action]`, payable), donc
le siège humain garde sa fenêtre et le parcours de la 347.2 garde son bouton **sans qu'on touche ni
au deck ni à la graine**.

Ce qui disparaît est ailleurs, et le staging l'a dit en refusant : **deux** scénarios portaient un
`act` `showdown:pass_focus` à un Showdown **antérieur** — celui qu'ouvre le Move du siège CPU sur son
propre tour, au tour 4 — où la main du joueur n'a effectivement rien à répondre. C'est exactement le
clic que la task retire, et les deux fichiers le perdent :

- `cible-attendue.json` : un `act` en moins, **tout le reste identique** — les 114 pas, les quatre
  candidates, les mêmes `instanceId`. Le seul mouvement mesurable est un clic ;
- `move-et-showdown.json` : le même `act` remplacé par un **checkpoint `showdown-smart-pass`** —
  l'état où la partie a traversé un Showdown que le siège tenu n'a jamais vu (T5, sa Main Phase,
  `awaiting.kind: discretionary`). Ses 108 pas, `move-offert` (rang 106) et `showdown-focus`
  (rang 108) sont **inchangés**.

Le ⚖️ voulait deux choses — que le parcours garde son bouton, et qu'un second checkpoint tienne
l'autre moitié. Les deux sont livrées, dans **un seul** fichier et sans balayage : la même partie
porte les deux Showdowns, l'un répondu et l'autre passé, sur le même siège humain. C'est plus fort
que l'option A telle qu'elle était écrite, et c'est la mesure qui l'a permis.

`showdown-focus` gagne malgré tout l'assertion que le ⚖️ demandait, sur la carte que la mesure a
trouvée : `seats.0.hand.2.cardId = ogn-085-298` avec `unplayable: null`, et — parce que c'est le
même passage qui le calcule — `seats.0.hand.4.unplayable.reason = not_an_action` (308.1.a) sur le
`Daring Poro` d'à côté. Le checkpoint affirme donc les **deux** côtés du filtre de la 347.1.

**3. `StageE2eScenariosCommandTest` a rougi, et son `expect` disait pourquoi.** Ses trois tests
montent une partie sur des listes de **quatre** cartes que `make db-test` ne connaît pas, et leur
checkpoint affirmait `awaiting.seat => 0` — « *`advance` s'arrête parce qu'on attend le siège 0, et
c'est vrai des deux issues* ». Le motif est mort avec la tranche : sur ces listes-là le tour du siège
humain s'ouvre sur un **Showdown** (le renseignement que la task-22 avait déjà payé), le moteur y
passe désormais pour lui, la partie roule jusqu'au bout et `lifecycle` vaut `finished` — plus
personne n'est attendu. Le checkpoint affirme donc ce qui tient quelle que soit la liste :
`viewerSeat => 0` et `advance => false`, « la projection est celle du siège nommé, et `advance: 400`
s'est arrêté parce que le moteur n'a plus rien à faire seul ». Vrai des deux issues, cette fois pour
de bon.

**4. `passedFocus()` du parcours ne compte plus tout, et c'est ce qui rend le test neuf possible.**
Un clic humain reste consigné (`decided_by: null`) ; un Smart Pass n'écrit rien. La fonction gagne
son `#il-ne-compte-plus-tout`, et le parcours neuf mesure **exactement cette absence** — borné au
rang du checkpoint, parce qu'un plateau pré-monté sert plusieurs passages et que le test du 347.2
consigne, lui, de vraies passes humaines plus loin dans la même partie (`#il-reprend` appliqué au
journal).

### Mesuré

| | avant | après |
|---|---|---|
| `make test` | 1 696 | **1 702** (34 832 assertions) |
| suite `engine` | 916 | **922** |
| `test-suites-check` | 1 696 = 916+195+497+88 | **1 702 = 922+195+497+88** |
| `make stan` | muet | **muet**, baseline inchangée (0 ligne) |
| `make cs-check` | 0 diff | **0 diff** (632 fichiers) |
| `make js-test` | 205 | **205** |
| `make js-e2e` | 51 verts | **52 verts**, 7,3 min |
| `make db-e2e` | 114 / 15 / 20 / 108 pas | **114 / 15 / 20 / 108** — inchangés |
| `riftbound:effects:coverage` | 18 / 63 / 1 099, 20 inertes | **18 / 63 / 1 099, 20 inertes** |

**`riftbound:game:measure`** (`Lux Proving Grounds` / `Garen Proving Grounds`, 30 graines, base
jetable montée puis **supprimée**) : **identique graine par graine** — 17 / 52 / **29,2** / σ 9,6,
17-13, 30/30 terminées, 399 cartes, 1 918 taps, 33 cibles, 254 résolutions (`draw` 127,
`deal_damage` 77, `kill` 50), 0 Burn Out, 12 013 pas en 86,7 s. La suite des demi-tours est celle de
`#duree-cpu-23` au chiffre près.

**Ce zéro ne se lit pas comme ceux de la task-23** : il n'est pas « aucun des deux decks ne porte la
carte », il est **structurel** — une mesure CPU vs CPU n'a aucun siège humain, donc elle ne peut
rien voir de cette tranche. C'est une preuve de non-régression du chemin CPU, et rien de plus ; ce
que la tranche retire se compte en clics, donc en parties humaines. `#duree-cpu-24` le dit.

### Écarté nommément

- **le scénario task-08 que le cadrage demandait n'est PAS écrit**, et c'est la limite que la
  task-07 avait déjà nommée pour les politiques : `GameScenarioRunner` court **sans base de
  données** (`#cout-declare`) et construit ses services au `new`, alors que `smartPasses()` lit
  `RiftboundSeatOffer::of()`, donc `RiftboundPlayableCards`, donc le corpus. Un scénario ne peut pas
  atteindre ce pas. Ce qui le remplace est nommé plutôt que sous-entendu : le cycle complet est tenu
  au moteur (`RiftboundSeatOfferTest`, cinq tests), de bout en bout sur le chemin HTTP
  (`GameSessionShowdownTest`, trois tests dont un Combat), et **dans un navigateur** par le plateau
  pré-monté `showdown-smart-pass` — ce qu'aucun scénario rejouable n'aurait montré ;
- **le mode MANUAL du §46** et la **fuite du §47**, reconduits tels quels — sans objet en solo ;
- **les capacités activées de la 347.1** (task-29), le `[Reaction]` conditionnel d'Ambush
  (task-28) : `showdownPlays()` les offrira, et ce Smart Pass les lira sans changer une ligne ;
- **la 346.1** et la **340.2.a** : la seconde est une **conséquence à observer**, et cette tranche
  la rend un cran plus probable — un humain qui joue `Falling Comet` ou `Cleave` dans un Showdown
  fait résoudre un item pendant un Showdown, ce que `CombatProcess` doit déjà savoir tenir. Rien ne
  l'a exercée ici ;
- **aucune extension au CPU** : il garde sa politique nommée et sa ligne de journal, ce qui est ce
  qui rend l'aveu mesurable ;
- **aucune ligne de `public/js/` ni de `public/css/`**, aucune migration, aucun champ de payload,
  aucune montée de `SCHEMA_VERSION`.

### À vérifier au merge

- **le parcours `@long`** n'a pas été rejoué (`make js-e2e-full`) : il déroule une partie **CPU
  contre CPU**, donc aucun siège n'y atteint le Smart Pass, et les 45 relances jusqu'à T46 sont
  attendues à l'identique. C'est une prédiction, pas une mesure ;
- **une partie réelle dans un navigateur** (recette n°6 du cadrage) : le Showdown ouvert par le Move
  d'un CPU sur son tour se referme sans clic quand la main ne porte pas d'`[Action]` payable, et
  s'arrête quand elle en porte une. Les deux moitiés sont éprouvées par les plateaux pré-montés
  (`showdown-smart-pass`, `showdown-focus`), qui sont exactement cette partie rejouée — mais
  personne ne l'a jouée à la main ;
- **la correction du fait publié** (« Trouvé » n°1) touche deux paragraphes de `.agent/moteur.md`
  écrits la veille : ils sont **gardés et démentis** plutôt que réécrits, et c'est un choix à
  relire.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="une-action-enfin"></a>
**⚠️ ET C'EST LA PREMIÈRE CARTE EXÉCUTABLE DU CORPUS À PORTER `[Action]` SEUL** (806.1), ce que
la tranche n'avait pas prévu. `.agent/moteur.md` écrivait sous `showdown` que « *aucune carte
exécutable du corpus ne porte `[Action]` seul* » et que « *le lecteur existe
(`RiftboundEffectCompiler::isAction()`), il n'a simplement pas d'`[Action]` pure à trouver* » ;
il en a une. **Un Showdown offre donc enfin autre chose que la passe du Focus** (347.1), et
`RiftboundSeatOfferTest` `#une-action-enfin` le constate sur un plateau réel.

> **⚠️ FAUX, MESURÉ ET CORRIGÉ LE LENDEMAIN (task-24, 2026-08-25).** `Cleave` est la
> **neuvième** et non la première : sur les dix-huit cartes exécutables, neuf portent
> `[Action]` seul, et six d'entre elles compilent depuis la **task-16** — `Falling Comet`
> (ogn-085-298), `Final Spark`, `Hextech Ray`, `Incinerate`, `Void Seeker`, `Blast of Power`.
> Ce qui a été relu ici est la phrase de la task-06, jamais le corpus ; le compte se fait en
> une ligne (les cartes de `riftbound:effects:coverage --format=json` dont le texte imprime
> `[Action]` et pas `[Reaction]`) et personne ne l'avait fait.
>
> **Ce que la tranche 4 a réellement apporté reste vrai et se dit autrement** : `Cleave` est la
> première carte à porter `[Action]` seul dont l'effet soit un **`grant_keyword`**, et la
> première dont la cible se satisfasse d'une unité à la **Base** (355.9.a.1) — les six de la
> task-16 exigent « *at a battlefield* » ou tuent. Ce qui est faux est le « première » nu.

**Ce que ça déclenchait est FAIT — task-24, le 2026-08-25.** La même entrée disait « *le jour
où une `[Action]` deviendra exécutable, c'est aussi ce jour-là qu'il faudra étendre le Smart
Pass (task-12) à cette fenêtre* » ; c'est écrit, avec la mesure qui montre que le jour en
question était le 2026-08-15. Un siège humain sans `[Action]` payable ne voit plus le
Showdown : le moteur passe pour lui, sans ligne de journal, et ce qui disparaît est l'attente
et jamais l'événement (la 347.2.a compte toujours ses deux passes).

<a id="duree-cpu-24"></a>
#### Ce que le Smart Pass du Showdown y a changé — remesuré le 2026-08-25 (task-24)

**RIEN, et ce zéro-là ne se lit pas comme les précédents.** Les quatre remesures de la task-23
disaient « aucun des deux decks ne porte la carte que la tranche ouvre » ; celle-ci dit quelque
chose de plus fort et de structurel : **une mesure CPU vs CPU n'a aucun siège humain**, donc elle ne
peut par construction rien voir de ce que cette tranche écrit.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| task-23 tranche 4 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |
| task-24 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |

La suite des demi-tours est identique **graine par graine** (`17,52,30,26,43,20,22,37,24,19,19,19,
29,36,42,41,23,20,40,30,37,17,23,34,44,32,36,21,22,20`), et les trois effets résolus aussi
(`draw` 127, `deal_damage` 77, `kill` 50). C'est donc une **preuve de non-régression** et rien
d'autre : `RiftboundSeatOffer::smartPasses()` ne regarde pas le contrôleur du siège
(`#hors-smart-pass`), mais son appelant le fait — un siège CPU garde son `passFocus()` et sa ligne de
journal, et c'est exactement ce qu'on veut voir ne pas bouger.

**Ce qu'aucune paire ne pourra jamais mesurer ici** : le clic retiré. Il se compte en parties
**humaines**, et le seul chiffre disponible est celui que la task-24 cite du corpus — 60 Combats sur
30 parties, deux passes chacun, plus les Showdowns sans Step. La mesure de ce que ça vaut demande un
joueur, pas une graine.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Le Smart Pass gagne sa seconde fenêtre — déménagé de `.agent/moteur.md`

<a id="smart-pass-showdown"></a>
**IL A UNE SECONDE FENÊTRE DEPUIS LE 2026-08-25 — le SHOWDOWN (347), task-24.** Quand un
Showdown est **Open** (Chain vide), que le siège tient le **Focus** et qu'aucune carte à
permission n'est payable, le moteur passe le Focus pour lui : un pas, un snapshot, la règle
347.2, et **aucune** ligne de `session_decisions`. C'est la branche de la 338.1 recopiée mot
pour mot dans son raisonnement, et rien d'autre n'a bougé — `advanceable()` n'a pas changé
d'une ligne de code, parce qu'il lit le **même** `smartPasses()` (`#jamais-deux-listes`).

Cinq choses que la seconde fenêtre ajoute, et chacune est une façon de se tromper :

- **le FOCUS est vérifié, jamais supposé de l'appelant** (347.2). `awaitedSeat()` rend déjà le
  détenteur du Focus pendant un Showdown, mais la branche de la 338.1 vérifie bien que *sa*
  fenêtre existe avant de lire l'offre, et celle-ci fait pareil : un `true` rendu au siège qui
  ne tient pas le Focus ferait passer un droit que personne ne lui a donné, et ferait tourner
  le Focus dans le mauvais sens (347.2.b) ;
- **la Chain se lit AVANT le Showdown**, chez les deux appelants comme dans la condition : un
  Showdown **Closed** (310.4) est d'abord une fenêtre de Reactions (336). La preuve tient sur
  une seule main — `Cleave` porte `[Action]` seul, donc la 347 l'accepte et la 338.1.a la
  refuse, et les deux branches rendent des réponses **opposées** sur le même plateau à un item
  de Chain près (`RiftboundSeatOfferTest`, « *un Showdown Closed est répondu par la fenêtre de
  Reactions* ») ;
- **le COMBAT est dans la fenêtre** (⚖️ n°1 de la task-24, option A, Raulnet) : la 343.1 met
  « *a Showdown **or Combat** in progress* » en Showdown State, et « rien à jouer » ne dépend
  d'aucun Step. C'est même là que le clic inutile était le plus fréquent — deux passes par
  Combat, 60 Combats sur 30 parties CPU vs CPU. Les Steps 2 et 3 n'y tombent jamais : la 465.1
  et la 466.2 en font des **Tasks**, donc `CombatProcess::outstanding()` les rend au moteur
  avant qu'aucun siège ne soit consulté ;
- **`smartPass()` porte un `match` qui LÈVE** — Chain non vide → Priority (338.1.b), Showdown →
  Focus (347.2), et rien d'autre. Ce sont trois passes distinctes et les confondre est une
  faute de règle ; un `default` silencieux passerait Priority que personne ne détient (312.1.b)
  ou ferait tourner un Focus qui n'existe pas (313.5) ;
- **le siège CPU ne bouge pas d'une ligne** : il garde `passFocus()`, sa politique nommée
  (`pass_focus_always`) et ses `alternatives`. C'est `#hors-smart-pass` inchangé — cette
  méthode ne regarde toujours pas le contrôleur du siège.

<a id="la-liste-entiere"></a>
**⚠️ ET IL LISAIT UNE LISTE DE CARTES, ce que la task-29 a corrigé le 2026-08-25.** Les deux
branches comparaient `reactions()` et `showdownPlays()` à `[]` — deux listes de cartes de la
**main** —, exact tant qu'une carte était la seule réponse possible. Or la 338.1.a et la 347.1
écrivent toutes deux « *Play a Card **or Activated Ability** that is legally timed* » : dès
qu'une capacité activée est offerte dans une fenêtre, passer pour son détenteur lui **retire
un droit sans laisser de trace** — la 347.2.a compte quand même sa passe.

Il lit désormais la **liste entière** de la fenêtre (celle que la projection sert, que le
journal consigne en `alternatives` et que `POST /action` vérifie) et passe quand il n'en reste
qu'une, la passe. Deux choses en découlent : « *une seule action* » se lit « *rien à
répondre* » **quel que soit le genre de la réponse**, donc une quatrième sorte n'aura pas à
repasser ici ; et c'est `#jamais-deux-listes` vérifié une seconde fois après la task-24, cette
fois par une tranche qui **aurait dû** y toucher et n'a eu qu'à changer ce qu'elle lit.

Le cas était **inatteignable au moment de l'écrire** (aucune capacité du corpus ne porte une
permission exécutable, `#activees-fenetres`), et c'est justement ce qui en fait le bon moment :
la correction est arrivée avec la règle qui la rend nécessaire, pas avec la carte qui l'aurait
révélée.

**Ce qu'un navigateur en voit est une ABSENCE**, et c'est le plateau pré-monté
`showdown-smart-pass` qui la rend constatable (`tests/js/e2e/session-move.spec.js`) : le
Showdown que la partie vient de traverser s'est refermé sur **deux** passes (347.2.a) et une
seule est consignée — celle du siège CPU. Celle du siège tenu n'existe pas.
> **⚠️ CE PARAGRAPHE EST FAUX SUR UN POINT, et la task-24 l'a MESURÉ le lendemain** :
> `Cleave` n'est ni la première ni la seule. **Neuf** des dix-huit cartes exécutables du corpus
> portent `[Action]` seul, et six d'entre elles compilent depuis la **task-16** (2026-08-15) —
> `Falling Comet`, `Final Spark`, `Hextech Ray`, `Incinerate`, `Void Seeker`, `Blast of Power` —,
> deux depuis la tranche 2 de la task-23 (`Primal Strength`, `Punch First`). La phrase de la
> task-06 (« *aucune carte exécutable du corpus ne porte `[Action]` seul* ») a donc cessé
> d'être vraie le jour de la task-16 et **personne ne l'a relue pendant neuf jours** ; la
> tranche 4 l'a recopiée en croyant la contredire.
>
> Les deux moitiés sont gardées telles quelles parce que l'erreur est le renseignement : une
> affirmation de vacuité (« aucune carte ne… ») se **re-mesure** à chaque chantier qui pourrait
> la déplacer, exactement ce que `EventProducer` `#vacuite` demande pour les événements. Le
> garde est écrit depuis : `RiftboundSeatOfferTest` `#pas-la-premiere` offre `Falling Comet`
> dans un Showdown, et le plateau pré-monté `showdown-focus` l'affirme sur une partie réelle.

**LE SMART PASS A ÉTÉ ÉTENDU À CETTE FENÊTRE LE 2026-08-25 — task-24**, et l'écart que ce
paragraphe nommait est fermé : un siège humain dont l'offre de Showdown est vide ne reçoit plus
d'attente, le moteur passe pour lui (347.2), sans ligne de `session_decisions`. La condition que
cette entrée posait — « *le jour où une `[Action]` deviendra exécutable, c'est aussi ce jour-là
qu'il faudra étendre le Smart Pass (task-12) à cette fenêtre* » — était en fait remplie depuis
la task-16 ; elle l'est doublement, et le travail l'est aussi. Le détail se lit sous « Le Smart
Pass », qui porte désormais ses **deux** fenêtres.

**Et `pass_focus_always` est exercée depuis la task-07**, ce que sa propre note attendait : elle
était écrite « avant que la première politique de Move existe », et cette politique existe.
Mesuré : 60 Combats sur 30 parties CPU vs CPU, chacun refermé par deux passes de Focus.

### Le Smart Pass RETIRE un clic et n'ajoute aucun pixel — déménagé de `.agent/plateau.md`

**La task-24 (2026-08-25) RETIRE un clic et n'ajoute aucun pixel** — le Smart Pass du Showdown
(347, §45-46). Un joueur dont la main ne porte aucune carte à permission payable ne voit plus la
fenêtre : le moteur passe le Focus pour lui, l'écran ne s'arrête pas, et le bouton unique garde son
verbe de la 305 au lieu de prendre le troisième. **Zéro ligne de JS, zéro ligne de CSS** — `loop.js`
redemande un pas quand `projection.advance` le dit, et c'est déjà ce qu'il fait.

Deux choses valent d'être retenues :

- **le troisième verbe du bouton ne disparaît pas**, il devient conditionnel à ce qu'un joueur peut
  réellement faire. Le parcours qui l'éprouve garde son plateau (`showdown-focus`) : à ce
  Showdown-là, la main tient `Falling Comet`, une `[Action]` payable, donc la fenêtre s'ouvre pour de
  bon. C'est la moitié « il a une réponse » du contrat, et elle est affirmée par le checkpoint
  lui-même (`seats.0.hand.2.unplayable: null`) plutôt que par le parcours ;
- **la moitié « il n'a rien » se constate par une ABSENCE**, et c'est un plateau pré-monté de plus :
  `showdown-smart-pass` reprend l'état où la partie a traversé un Showdown que le siège tenu n'a
  jamais vu. Le journal le prouve — deux passes ont refermé la fenêtre (347.2.a) et une seule est
  consignée, celle du siège CPU. C'est le premier parcours de ce dossier dont l'assertion porte sur
  quelque chose qui **n'a pas eu lieu**.
