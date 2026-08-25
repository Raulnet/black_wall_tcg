# Task 24 — le Smart Pass sur le Showdown (347, UX §45-46)

**Cadrée le 2026-08-25 (Fable, sur demande de Raulnet). Les deux ⚖️ sont TRANCHÉS le même jour
(Raulnet) : option A partout — le Combat Showdown est dans la fenêtre, et le scénario task-22 se
re-dérive avec un deck qui porte `Cleave`.** Pur moteur, une tranche, zéro schéma, zéro CSS, zéro JS. C'est la première des huit suites
planifiées dans `.local/last_task_reporting.md`, et la plus petite : une dette **datée** que
`.agent/moteur.md#une-action-enfin` porte depuis la tranche 4 de la task-23.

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
- **`riftbound:game:measure`** : Lux/Garen identique graine par graine — c'est la preuve attendue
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
