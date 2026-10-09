# Task 178 — Les retours du test en live

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 15 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Ouverte le 2026-09-30.** Raulnet joue OGS et OGN en partie réelle depuis la clôture du plan 28 ;
ce dossier reçoit **chaque défaut qu'il rencontre en jouant**, dans l'ordre où il les trouve, et
chaque entrée est fermée dans une tranche à part. C'est un cahier : il grandit tant que le test
dure, et une entrée ne s'y ferme que rejouée depuis la partie qui l'a montrée (`game_sessions`,
`session_decisions`, `game_snapshots` de la base de dev — **lecture seule**, ne jamais y écrire).

## Entrée 1 — Flame Chompers ne se déclenche pas quand on la défausse (session 303, 2026-09-30)

**Le fait.** Chemtech Enforcer (ogn-003-298, « *When you play me, discard 1* ») est joué ; la
défausse désigne Flame Chompers (ogn-006-298, « *When you discard me, you may pay [Fury] to play
me* », décision 20 de la session 303). Le registre du tour porte bien
`card_discarded` avec Flame Chompers pour source ; sa capacité compile sans refus (`triggered`,
`card_discarded`, sujet `self`, effet `cost_gated` [Fury] → `play self`). **Aucune déclenchée
n'est posée** : Chain vide, `pendingTriggers` vide, aucune attente. La carte est au Trash et rien
ne permet de la jouer.

**La cause.** `TriggerListener::$listensFromTrash` n'est posé que sur la forme « *return THIS from
your trash* » (`RiftboundEffectCompiler` `#le-trash-se-decrit`, task-158). Le détecteur ne balaie
les Trashes que pour ces capacités. Or une carte défaussée est **au Trash** au moment où sa
condition s'évalue (385.2 : une déclenchée hors du Board se décrit elle-même ; 383.2.c.1 : elle
s'évalue si elle entre dans la zone en même temps que sa condition est remplie). Flame Chompers est
donc comptée « exécutable » par `riftbound:effects:coverage` sans avoir jamais pu fonctionner.

**Ce qui s'écrit.**

1. **Le moteur** : une déclenchée dont la Condition est un fait qui envoie **sa propre source** au
   Trash écoute depuis le Trash — `card_discarded` sur `self`, et toute forme équivalente que le
   relevé trouvera (« *when I die* » hors `[Deathknell]`, si une carte l'écrit ainsi). Le
   compilateur pose `$listensFromTrash` sur la **forme** de la Condition, pas sur un nom de carte.
   Relire 383.2.c.1, 383.2.c.2, 385, 385.1, 385.2, 808.1.d.2 dans le texte.
2. **Le coût de base optionnel** (383.3.a, 383.3.b) : « *you may pay [Fury] to play me* » en tête de
   l'effet est le coût de base de la déclenchée, payé à la finalisation. L'attente est celle que
   la 172 rend déjà (`basecost:pay:{instance}` / `basecost:decline:{instance}`, `answers`). Le jeu
   qui suit est un Limited Play depuis le Trash (419.3, la forme de la task-88).
3. **Le relevé** : toutes les cartes du corpus, par Set, dont une déclenchée écoute un fait qui
   envoie sa source hors du Board, avec leur verdict de couverture aujourd'hui — c'est le nombre
   de cartes que la couverture surestime de la même façon. Publié dans `## Mesures` avant le code.
4. **L'écran — demande de Raulnet** : quand cette attente est ouverte, **un clic droit sur la carte
   dans le Trash (la case, ou le tiroir ouvert) offre « Jouer »**, en plus des boutons du panneau
   des réponses. Le serveur porte l'entrée dans `gestures` de la carte du Trash (`routing.md` :
   `gestures` sur les cartes du Trash est servi au spectateur, et « *aucune ligne de projection n'a
   été écrite pour elle* » — c'est cette ligne), l'écran compose `basecost:pay:{instance}` à partir
   de ce qui est servi, et le libellé dit le prix servi (`detail.cost`, « Jouer — payer [Fury] »).
   « Décliner » reste au panneau. C'est « un geste au glissé a toujours une alternative » à
   l'envers : la question a un bouton, elle gagne un geste sur la carte.
5. **Le test qui rejoue la partie** : un test de session `POST /action` qui joue Chemtech Enforcer,
   défausse Flame Chompers, reçoit l'attente `pay` avec `answers: [pay, decline]`, paie avec une rune
   Fury et voit Flame Chompers entrer au Board — et un parcours e2e si un plateau pré-monté y mène
   (une liste avec les deux cartes : vérifier `Resources/Decks/`).

**Ce qui existe.** `TriggerListener.php`, `RiftboundTriggerDetector.php`, `RiftboundEffectCompiler`
(`#le-trash-se-decrit`), `RiftboundOptionalBaseCost.php`, `Game/Play/LimitedPlay.php`,
`RiftboundSeatGestures.php`, `RiftboundSessionProjection.php` (les `gestures` du Trash),
`public/js/session/context-menu.js`, `trash.js`, `answers.js`, `.agent/moteur/17-sujet-des-declenchements.md#depuis-le-trash`.

<a id="livree-e1"></a>
### Entrée 1 — Livrée (2026-09-30)

`Flame Chompers` défaussée par `Chemtech Enforcer` se déclenche, demande son coût, et entre au Board :

1. **la défausse pose la carte au Trash, et c'est de là qu'elle l'entend** (383.2.c.1) : le compilateur lit la
   FORME de la Condition — un sujet `self` et un fait qui pose son objet au Trash (`GameEvent::arrivesInTheTrash()`,
   la défausse seule) — et pose `$listensFromTrash` sur ces faits-là (`RiftboundEffectCompiler`
   `#elle-arrive-au-trash`). Une Condition à plusieurs faits se DÉCOUPE en deux écouteurs de même rang
   (`TriggerListener::splitAtTheTrash()`) : `Scrapheap` entend sa défausse depuis le Trash, son jeu depuis le Board,
   sa mort par le *look-back* ;
2. **la déclenchée est posée Pending et pose sa question** (383.3.a) : l'attente `pay` de la task-172, `answers:
   [decline]` tant que le pool ne couvre pas, `[pay, decline]` ensuite ; le coût de base [Fury] est payé à la
   finalisation (383.3.b) ;
3. **« *pay [Fury] to play me* » : le coût de base EST le prix du Play** (419.3.b, `RiftboundEffectCompiler`
   `#le-prix-du-jeu`) — le Limited Play qui suit met les coûts de base de la carte à zéro (`BaseCostWaiver::All`),
   sans quoi la carte demandait [Fury] PUIS ses 3 Energy ; `Immortal Phoenix` en profite de la même façon ;
4. **le geste d'écran** : quand payer JOUE la source (`PendingOptionalCost::$playsItsSource`), l'entrée d'offre
   `basecost:pay:` porte l'instance et le prix (`RiftboundTurnActions` `#payer-cest-jouer`), donc la carte du Trash
   sert `{kind: basecost, rule: 383.3.a, unavailable: null, cost}` dans ses `gestures`, et le clic droit — sur la
   case comme dans le tiroir — offre « Jouer — payer 1 Fury » (`context-menu.js` `#payer-cest-jouer`). « Décliner »
   reste au panneau. Le menu d'une carte du tiroir est posé DANS l'`offcanvas`, dont le piège à focus avalait
   `Entrée` (`#dans-le-tiroir`) ;
5. **la partie 303 rejouée** : `GameSessionDiscardedTriggerTest` (même graine, mêmes listes, les décisions du siège 0
   par `POST /action`, la rune Fury recyclée comme à la décision 22 de la 303), `DiscardedIntoTheTrashTest` (les trois
   cartes du relevé, le découpage de `Scrapheap`, le prix), le plateau pré-monté `defausse-qui-joue` et le parcours
   `session-trash-play.spec.js` (case, puis tiroir).

**Écarts au cadrage, nommés.** (a) `$listensFromTrash` n'est pas posé sur la CAPACITÉ entière mais sur les faits
qui arrivent au Trash : `Scrapheap` l'imposait, un drapeau global lui aurait retiré son jeu et sa mort. (b) Le
cadrage ne disait pas si le Play payait aussi le coût imprimé ; sa mesure de fin (« *paie avec une rune Fury et voit
Flame Chompers entrer au Board* ») l'exclut, et `#le-prix-du-jeu` l'écrit. (c) La décision de `RiftboundTurnActions`
`#pas-un-geste-de-carte` (aucune réponse sans objet n'est un geste de carte) garde son sens et gagne une exception
bornée : `pay` seul, quand payer joue la source. (d) Le plateau pré-monté pose les deux Mulligans par
`DeclaredMulliganPolicy` dans le test PHP (le siège CPU n'a pas de liste en base de test) ; le scénario e2e, lui,
laisse le CPU `deck_plan` décider comme dans la 303.

<a id="mesures-178-e1"></a>
### Entrée 1 — Mesures

#### E1-T1 — le relevé, avant le code (main `f74d7bcb`)

**La question** : quelles cartes du corpus portent une déclenchée qui écoute un fait envoyant **sa propre source** hors
du Board, et laquelle de ces capacités part réellement aujourd'hui. Balayage des 1 180 artefacts CardAst, toutes les
déclenchées de sujet `self` (Rules Text et Effect Text) dont un fait écouté déplace l'objet : `card_discarded`,
`permanent_killed`, `left_board` — plus, pour mémoire, les deux faits `self` qui se produisent hors du Board sans
déplacement (`card_seen_while_looking`, `reveal`). Verdict de couverture = `RiftboundEffectsCoverageMeasure`, carte et
capacité.

| Forme | Fait | Chemin du détecteur aujourd'hui | Cartes (Set) | Verdict carte / capacité | Part-elle ? |
|---|---|---|---|---|---|
| « *When you discard me* » | `card_discarded` | **aucun** : la carte est au Trash, et le Trash n'écoute que la 385.2 | `Flame Chompers` (OGN), `Mask Mother` (VEN) | exécutable / sans refus | **non** |
| « *When this is played, discarded, or killed* » | `card_played` + `card_discarded` + `permanent_killed` | Board pour le jeu, *look-back* pour la mort, **aucun** pour la défausse | `Scrapheap` (OGN) | exécutable / sans refus | **à moitié** : jeu et mort oui, défausse non |
| « *When this leaves the board* » | `left_board` | *look-back* (`GameEvent::looksBack()`, 808.1.d.2) | `Treasure Trove` (OGN) | exécutable / sans refus | oui |
| `[Deathknell]` et « *When I die in combat* » | `permanent_killed` | *look-back* | 28 cartes : OGN 7, SFD 9 (dont `Draven, Audacious` ×2, seule forme hors Deathknell, et deux Deathknell d'Effect Text, `The Zero Drive` et `Sacred Shears`), UNL 12 | 24 exécutables ; 4 refusées pour une autre raison (`The Zero Drive`, `Scuttle Crab`, `Sprite Fountain`, `Loyal Poro`) | oui |
| « *As I'm revealed from your deck* » | `reveal` | **aucun** : le Main Deck n'est pas une zone qui écoute (`UnemittedEvent` `#reveal-est-parti`) | `Undertitan` (SFD) | exécutable / sans refus | non — **hors périmètre**, déjà nommé |
| « *When you look at … and see me* » | `card_seen_while_looking` | inerte (`UnemittedEvent`) | `Nocturne, Horrifying` (OGN) | exécutable — compté parmi les 4 « *déclencheur inerte* » | non — déjà nommé |

**Ce que la couverture surestimait de la même façon que `Flame Chompers` : 3 cartes** — OGN 2 (`Flame Chompers`,
`Scrapheap` pour sa défausse), VEN 1 (`Mask Mother`), OGS 0, SFD 0, UNL 0. Les trois sont comptées exécutables sans
refus et aucune n'a jamais pu faire partir sa défausse. `Mask Mother` était déjà décrite comme telle dans le docblock
de `GameSessionOptionalCostTest` (`#la-carte`), sans que la couverture le dise.

**Une seconde surestimation, trouvée en rejouant la 303 et non par le balayage** : « *you may pay [X] to play me* »
faisait payer le coût de base de la capacité (383.3.b) **puis** le coût imprimé de la carte au Play qui suit (419.3) —
`Flame Chompers` (OGN, [Fury] puis 3 Energy) et `Immortal Phoenix` (OGN, [1][Fury] puis 3 Energy), exécutables et
sans refus, n'entraient au Board que sur un pool couvrant les deux (voir Livrée, `#le-prix-du-jeu`).

#### E1-T5 — couverture et mesure CPU, rejouées

| Mesure | Avant (main `f74d7bcb`) | Après (E1-T4 `09f718fe`) | Écart |
|---|---|---|---|
| `make effects-coverage` — jouables / sans effet / refusées | 173 / 735 / 272 (4 inertes) | 173 / 735 / 272 (4 inertes) | nul |
| verdicts carte et capacité (`var/set-coverage.php`, 1 180 cartes) | — | — | 0 carte, 0 capacité ne change |
| `riftbound:game:measure --no-debug`, `Lux Proving Grounds` / `Garen Proving Grounds`, 30 parties | 12-18 / 21 614 | 12-18 / 21 614, 30/30 terminées | nul, 0 gel |
| `make test` | 3 971 | 3 979 (+8 : `DiscardedIntoTheTrashTest` 6, `GameSessionDiscardedTriggerTest` 2) | +8 |
| `make js-test` | 281 | 282 (+1, `session-context-menu.test.js`) | +1 |

**Pourquoi la couverture ne bouge pas** : les trois cartes du relevé étaient déjà comptées exécutables, sans refus —
c'est exactement la surestimation que l'E1-T1 nomme. Ce qui a changé est que leur défausse part ; aucune colonne n'a
de quoi le dire. **Pourquoi Lux/Garen ne bouge pas** : aucune des deux listes ne porte une carte du relevé ni
`Immortal Phoenix`, donc aucune graine ne traverse le code touché.

<a id="journal-e1"></a>
### Entrée 1 — Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md#depuis-le-trash` réécrit au présent : les deux
  formes qui écoutent depuis le Trash (elle s'y décrit, son fait l'y pose) et le prix du Play ;
- `src/Plugin/Riftbound/.agent/plateau.md#jouer-depuis-le-trash-au-menu` : le geste « Jouer — payer » au menu de la
  carte du Trash, et ce qui reste ouvert (entrée absente plutôt que grisée tant que le pool ne couvre pas) ;
- `src/Plugin/Riftbound/.agent/routing.md` : la ligne de projection de `gestures` sur les cartes du Trash, qui
  n'existait pas.

## Entrée 2 — Gust ne peut pas se payer ni se jouer pendant un Showdown (session 303, décision 123, 2026-09-30)

**Le fait.** Le CPU monte sur le Battlefield 0 avec Daring Poro (décision 121) ; un Showdown s'ouvre
et le siège 0 humain a le Focus, Gust (ogn-169-298, `[Reaction]`, « *Return a unit at a battlefield
with 3 [M] or less to its owner's hand* ») en main et deux runes prêtes. Trois refus consécutifs au
même rang (123) : `add:exhaust:p0:ven-r01:1` et `add:exhaust:p0:ven-r05:4` — « *is not a legal action
during a Showdown* » — puis `play:p0:ogn-169-298:1:battlefield:0` — même refus. Le joueur passe le
Focus (124) sans avoir pu jouer sa Reaction.

**Deux causes.**

1. **Moteur — taper une rune est légal pendant un Showdown.** 164.2.a : l'Add d'une Basic Rune est
   une capacité `[Reaction]` (« *[E]: [Reaction] — Add [1]* », 164.2.b pour le recyclage) ; 347.1 : le
   joueur qui a le Focus peut « *Play a Card or Activated Ability that is legally timed* » ; 429.3 :
   une capacité d'Add avec Reaction s'active à tout moment où un coût doit être payé, et 429.2 la
   résout dès sa finalisation. `RiftboundTurnActions` (le refus « *during a Showdown* ») n'offre les
   `add:` que sous une attente `pay` déjà ouverte ; l'ordre « taper d'abord, puis jouer », qui est
   celui de la Main Phase (décisions 60 → 62 de la même session), est refusé ici. Relire 347, 347.1,
   164.2, 429.2, 429.3, 167 (le Rune Pool se vide au début de la Main Phase et à la fin du tour — donc
   pas entre deux items d'un Showdown) dans le texte, et écrire l'offre des taps dans la fenêtre
   d'un Showdown comme dans la fenêtre de Réactions (338.1), par le même code.
2. **Écran — un sort glissé sur une case compose une destination.** `drag.js` compose
   `play:{instance}:{location}` depuis la case où la carte tombe (`#la-case-compose`) ; un sort n'a
   pas de destination (355.2.a ne s'applique qu'aux permanents). En Main Phase, le refus est suivi
   d'une seconde tentative sans destination qui passe (61 → 62) ; en Showdown, il n'y en a pas.
   Ce qui s'écrit : l'écran compose `play:{instance}` pour un sort quelle que soit la case du
   dépôt — la case n'est pas une destination, et le ciblage (355.8) vient ensuite par la question
   servie ; vérifier que `gestures` de la carte dit assez pour distinguer un permanent d'un sort
   (le type est servi), et retirer la double tentative si elle existe : un geste est composé juste
   ou pas envoyé.

**Ce qui s'écrit en plus.** Un test de session qui rejoue la partie (Daring Poro arrive au
Battlefield, Showdown, le siège humain tape deux runes, joue Gust, cible Daring Poro, qui revient en
main), un plateau pré-monté si une partie réelle y mène (la liste de Raulnet est celle de la session
303 : la relever dans `game_session_seats`), et le parcours qui glisse Gust sur le battlefield
pendant le Showdown.

**Ce qui existe.** `RiftboundTurnActions.php` (`#…during a Showdown`), `RiftboundShowdownAction.php`,
`ShowdownViewFactory.php`, `RiftboundReactionAction.php` (la fenêtre de la 338.1, le précédent),
`RiftboundActivatedAdds.php`, `RunePoolPayment.php`, `public/js/session/drag.js` (`#la-case-compose`),
`move.js`, `.agent/moteur/03-fenetres-continuations-et-regards.md` (`#le-smart-pass`).

<a id="livree-e2"></a>
### Entrée 2 — Livrée (2026-09-30)

`Gust` se paie et se joue pendant le Showdown du rang 123, et renvoie `Daring Poro` dans la main de son propriétaire :

1. **le moteur offre les taps au Focus** (164.2.a, 164.2.b, 347.1, 429.3) : `RiftboundTurnActions::forShowdown()`
   énumère les quatre `add:` du plateau par l'émetteur de la Main Phase et du paiement (`#un-seul-emetteur-add`),
   après la passe et avant la main, sous la règle 347.1 (`#les-taps-du-showdown`) ; `RiftboundShowdownAction` les
   exécute par `RiftboundAddAbilityAction`, lu dans le même ordre que `ShowdownViewFactory` les classe (genre `Add`,
   `#lordre`). Au texte : la 429.2 résout un Add dès sa finalisation et la 429.2.a ne fait passer ni Priority ni
   Focus — **un tap n'est pas un « Play » de la 347.1.b**, il n'appelle pas `somethingWasPlayed()`
   (`#un-tap-nest-pas-un-play`) ;
2. **un tap n'est pas une réponse** : `RiftboundTurnActions::answersIn()` retire les `add:` du compte que le Smart Pass
   (`nothingButThePass()`) et `only_legal_action` (`RiftboundAdvanceSession::showdownWindow()`) lisent, et
   `ShowdownView::firstAnswer()` saute le genre `Add` — le CPU ne tape jamais d'avance, sa politique de Showdown est
   inchangée ;
3. **l'écran** : un sort que l'offre joue sans Location compose `play:{instance}` quelle que soit la case du dépôt
   (`drag.js` `#un-sort-na-pas-de-case`, `unlocatedPlay()`), et le ciblage (355.8) vient par la question servie. Le
   menu contextuel composait déjà la même chose depuis `gesture.destination` ;
4. **la partie 303 rejouée** : `GameSessionShowdownGustTest` (deux taps, `play:` sans destination, cible, Daring Poro
   renvoyé ; et `play:…:battlefield:0` reste refusé — le moteur est strict, l'écran compose juste), le trait
   `ReplaysSession303` que l'entrée 1 partage désormais, le plateau pré-monté `reaction-en-showdown` et le parcours
   `session-showdown-reaction.spec.js` (clic sur deux runes, glissé de Gust sur le Battlefield 0, clic sur la cible).

**Écarts au diagnostic et au cadrage, nommés.** (a) **La fenêtre de Réactions de la 338.1 n'offre pas les taps
non plus** : `forReactionWindow()` n'a jamais énuméré les `add:`, le « précédent » n'existait pas. Le cadrage borne
l'entrée au Showdown ; la 338.1 garde le même défaut (taper puis jouer une Reaction en réponse à un sort est refusé,
jouer puis payer sous l'attente `pay` passe), **ouvert et nommé** — sa correction toucherait `BestScoreReactionPolicy`,
qui note chaque candidate. (b) **Aucune double tentative n'existe dans `drag.js`** : les paires 61 → 62 et 231 → 232
de la 303 sont Raulnet qui relâche la carte ailleurs ; rien à retirer, et le docblock dit désormais qu'un dépôt
compose UN identifiant. (c) **Le sort se reconnaît à l'OFFRE, pas au type** : le champ servi sur la carte de main est
`types` (les classifications, `RiftboundHandView`), mais en tirer « pas de Location » ferait appliquer la 355.2 au
navigateur ; `gestures` porte déjà un `play` offert sans `destination` exactement pour un sort. Une carte non offerte
compose depuis la case et le refus dit pourquoi. (d) **La 303 porte un retour arrière** : les rangs 49 à 69 sont une
branche reprise (le snapshot 72 recopie le 26, `rolled_back_from`), exclue du rejeu ; la défausse de `Flame Chompers`
ouvre maintenant sa question (entrée 1), déclinée pour retrouver l'état de la 303. (e) Le CPU passe le Focus le
premier au rang 123 (`only_legal_action`), le siège humain le reçoit ensuite — la chronologie du diagnostic tient.

<a id="mesures-178-e2"></a>
### Entrée 2 — Mesures

| Mesure | Avant (main `e7851392`) | Après (E2-T1 `79828c17`, `src/` identique à E2-T3 `6946df44`) | Écart |
|---|---|---|---|
| `make effects-coverage` — jouables / sans effet / refusées | 173 / 735 / 272 (4 inertes) | 173 / 735 / 272 (4 inertes) | nul — sortie identique ligne à ligne (263 lignes) |
| `riftbound:game:measure --no-debug`, `Lux Proving Grounds` / `Garen Proving Grounds`, 30 parties | 12-18 / 21 614, taps 5 441, 30/30 | 12-18 / 21 614, taps 5 441, 30/30 | nul, 0 gel, demi-tours par graine identiques |
| `riftbound:game:measure --no-debug`, `Lux Proving Grounds` / `Annie Proving Grounds`, 30 parties | 22-8 / 25 927, taps 5 728, 30/30 | 22-8 / 25 927, taps 5 728, 30/30 | nul, 0 gel, demi-tours par graine identiques |
| `make test` | 3 979 | 3 985 (+6 : `ShowdownRuneTapsTest` 4, `GameSessionShowdownGustTest` 2) | +6 |
| `make js-test` | 282 | 284 (+2, `session-drag.test.js`) | +2 |

**Pourquoi rien ne bouge** : aucune carte ne change de verdict (le compilateur n'est pas touché), et le CPU ne tape
jamais dans un Showdown — `firstAnswer()` saute le genre `Add` et `answersIn()` garde `only_legal_action` et le Smart
Pass sur le même compte qu'avant. La seconde paire est `Lux` / `Annie` parce qu'`Annie Proving Grounds` porte `Gust`
et que `Lux` porte deux `Stupefy` jouables en Showdown.

**Trouvé en choisissant la seconde paire, hors périmètre** : `Lux Proving Grounds` / `Jinx Champion Deck Origin` (la
liste de la 303) GÈLE sur main `e7851392`, graine 18 — « *Rule 444: seat 1 is a CPU seat and left a Pending Chain
Item nothing can pay* » (`RiftboundAdvanceSession`), rejouable par `riftbound:game:measure --deck1="Lux Proving
Grounds" --deck2="Jinx Champion Deck Origin" --seed=18`. Il précède cette entrée ; non diagnostiqué ici.

<a id="journal-e2"></a>
### Entrée 2 — Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#les-taps-du-showdown` (nouvelle ancre)
  et `#le-smart-pass` réécrit au présent : le Showdown offre les taps, et le Smart Pass lit les réponses ;
- `src/Plugin/Riftbound/.agent/plateau.md#un-sort-glisse-sur-une-case` : le glissé d'un sort sur une case.

## Entrée 3 — Choisir le comportement du CPU à la création d'une partie (décision Raulnet, 2026-09-30)

**Le fait.** En test, le CPU par défaut (`deck_plan`) ne joue que le Battlefield 0 : sa politique de
Main Phase, `first_play_then_first_move`, prend « le premier couple énuméré » et l'avoue
(`FirstPlayThenFirstMovePolicy` `#aveu`). Le profil `plays_everything` (176) regarde un pas plus loin
et évalue chaque destination, mais **rien ne permet de le choisir dans le navigateur** : l'écran de
création a retiré le choix du comportement (`templates/session/new.html.twig`, `session-new.js`
`payloadOf()` — « *le comportement du CPU appartient au plugin* »), décision prise quand il n'existait
qu'un profil. `POST /api/sessions` accepte pourtant `seats[].behaviour` et le valide contre la liste
que le plugin offre (`GameSessionController` : « *Seat %d asks for behaviour "%s"; %s offers %s* »).
Raulnet tranche le 2026-09-30 : **le choix revient à l'écran**, maintenant qu'il y a deux profils.

**Ce qui s'écrit.**

1. **Un sélecteur par siège CPU** sur l'écran de création, alimenté par la liste que le plugin offre
   (`GameSessionSetupInterface`, ce que le contrôleur affiche déjà comme `defaultBehaviour`) : une
   option par comportement avec son `label` et sa `description`, le défaut du plugin présélectionné
   et nommé comme tel. Le bloc reste caché pour un siège humain (`toggleBehaviour`).
2. **`payloadOf()` envoie `behaviour`** pour un siège CPU — la crainte du commentaire (« *une valeur
   dont il pourrait mentir* ») est déjà tenue par le serveur, qui refuse un identifiant hors de la
   liste en `422` ; le client n'invente rien, il choisit parmi ce qui est servi. Le gabarit explique
   ce qui change : deux profils, un choix.
3. **La liste des parties** (`session/index.html.twig`) montre déjà `seat.behaviour` : vérifier que le
   libellé servi (et non l'identifiant brut) s'y lit, ou consigner.
4. **Les tests** : `SessionNewPageTest` (ou l'équivalent) tient le sélecteur et le défaut ; un test
   d'API crée une partie avec `plays_everything` et lit `game_session_seats.behaviour` ; un parcours
   e2e crée une partie avec le second profil depuis l'écran et la joue jusqu'au premier Move du CPU.
5. **Le commentaire de code et le gabarit** qui disaient « ne se choisit plus » sont réécrits au
   présent ; `.agent/database.md` (le bloc « *Ce que le client n'a plus à fournir, le plugin le
   fournit* ») dit désormais : le plugin fournit le défaut, l'écran offre la liste. Un ADR consigne
   le retour sur la décision d'août (`docs/adr/0105-…`), avec sa raison : un second profil existe.

**Ce qui existe.** `templates/session/new.html.twig` (`data-behaviour-field`), `public/js/session-new.js`
(`toggleBehaviour`, `payloadOf`), `src/Api/GameSessionController.php` (la validation, `defaultBehaviour`),
`RiftboundSessionSetup.php` (`SeatBehaviour`, la liste offerte), `RiftboundSeatPolicyResolver::PLAYS_EVERYTHING`,
`templates/session/index.html.twig`, `tests/js/e2e/session-*.spec.js`, `.agent/database.md`,
`src/Plugin/Riftbound/.agent/database.md`.

<a id="livree-e3"></a>
### Entrée 3 — Livrée (2026-10-01)

Le comportement d'un siège CPU se choisit à la création, parmi ce que le plugin offre
([ADR 0105](../adr/0105-le-comportement-du-cpu-se-choisit-a-la-creation.md)) :

1. **l'écran** (`templates/session/new.html.twig`) : `data-behaviour-field` porte un `<select data-behaviour>` par
   siège, une `<option>` par comportement de `GameSessionSetupInterface::seatBehaviours()` avec son `label`, sa
   `description` en `data-description`, le défaut du plugin présélectionné et suffixé « (default) » ; la description
   du choix courant est sous le champ dès le premier rendu (`data-behaviour-description`), et `session-new.js` la
   recopie de l'option servie à chaque changement (`describeBehaviour()`). Le bloc reste caché pour un siège humain
   (`toggleBehaviour()`). `SessionController::new()` sert la liste (`behaviours`) à côté du défaut ;
2. **le payload** : `payloadOf()` passe chaque siège à `seatPayload()` (`public/js/session-new-payload.js`, pur et
   éprouvé par `node --test`), qui envoie `behaviour` pour un siège CPU et n'envoie **aucune** clef pour un siège
   humain ; l'API reçoit donc `seats[].behaviour` et le valide contre la même liste, `422` hors liste ;
3. **la liste des parties** (`session/index.html.twig`) écrit le LIBELLÉ servi (« Plays everything ») et garde
   l'identifiant en `title` — `SessionController::behaviourLabelsOf()`, par jeu ; un identifiant que la liste
   courante ne porte plus reste écrit brut ;
4. **les tests** : `SessionListPageTest` (le sélecteur, sa liste exacte dans l'ordre du plugin, le défaut
   présélectionné et nommé, la description sous le champ ; le libellé dans la liste des parties),
   `GameSessionControllerTest::test_a_cpu_seat_can_ask_for_plays_everything` (la colonne lue en base),
   `session-new-payload.test.js` (3 tests), et le parcours `session-new-behaviour.spec.js` — l'écran choisit
   `plays_everything`, le payload part avec, la liste des parties le nomme, et la vue avance jusqu'au premier Move
   (144) du siège 1.

**Écarts au cadrage, nommés.** (a) **Le défaut est suffixé « (default) » et non « (défaut) »** : l'écran est en
anglais de bout en bout (« Controlled by », « Start the game »), et un mot français y serait le seul. (b) **L'écran
offre la liste ENTIÈRE**, les profils de mesure compris (`keep`, `unplayable_first_turn`, `best_score:*`,
`deck_plan:*`) : la filtrer dans le gabarit ferait une seconde liste que le serveur ne tient pas, et chaque option
dit déjà ce qu'elle est (ADR 0105, troisième conséquence). (c) **Le parcours e2e joue deux sièges CPU** : un siège
humain n'aurait apporté qu'un Mulligan et des passes à cliquer, rien du comportement choisi. (d) Le libellé de la
liste des parties est servi par le contrôleur et non par l'entité `GameSessionSeat` : le Core stocke le `behaviour`
sans le lire, et un libellé est une donnée du plugin.

<a id="mesures-178-e3"></a>
### Entrée 3 — Mesures

| Mesure | Avant (main `2923a96f`) | Après (E3) | Écart |
|---|---|---|---|
| `make effects-coverage` — jouables / sans effet / refusées | 173 / 735 / 272 (4 inertes) | 173 / 735 / 272 (4 inertes) | nul — aucun code du moteur touché |
| `make test` | 3 985 | 3 988 (+3 : `SessionListPageTest` 2, `GameSessionControllerTest` 1) | +3 |
| `make js-test` | 284 | 287 (+3, `session-new-payload.test.js`) | +3 |
| `make js-e2e` | — | `session-new-behaviour.spec.js` vert (≈ 1 min) | +1 parcours |

La mesure CPU contre CPU n'est pas rejouée pour cette entrée seule : aucun fichier sous `src/Plugin/` ne change, et
`riftbound:game:measure` ne traverse ni l'écran ni le contrôleur de la page. Elle est rejouée à l'entrée 4.

<a id="journal-e3"></a>
### Entrée 3 — Journal des .agent

- `.agent/database.md` (§ « Un siège dit qui décide ») : le bloc « *Ce que le client n'a plus à fournir, le plugin
  le fournit* » réécrit au présent — le plugin fournit le défaut, l'écran offre la liste, le serveur refuse en
  `422` —, avec le lien vers l'ADR 0105 ;
- `docs/adr/0105-le-comportement-du-cpu-se-choisit-a-la-creation.md` (nouveau), `docs/adr/README.md` régénéré.
## Entrée 4 — Taper une rune dans la fenêtre de Réactions est refusé (trouvé par l'entrée 2, 2026-10-01)

**Le fait.** L'entrée 2 a établi que `forReactionWindow()` (338.1) n'énumère aucun `add:` : dans la
fenêtre de Réactions, « taper puis jouer une Reaction » est refusé, « jouer puis payer sous l'attente
`pay` » passe. C'est le même défaut que le Showdown, borné à une autre fenêtre, et le même argument de
règle : 164.2.a (l'Add d'une Basic Rune est `[Reaction]`), 338.1 (ce que la fenêtre offre), 429.2 /
429.2.a (un Add se résout à la finalisation, ni Priority ni Focus ne passent), 429.3.

**Ce qui s'écrit.** La fenêtre offre les quatre `add:` du plateau par le MÊME émetteur que le
Showdown (`addActions`, `#les-taps-du-showdown`) ; un tap n'est pas une réponse à la fenêtre : il
n'entre pas dans le compte que lisent le Smart Pass et `only_legal_action`, et
`BestScoreReactionPolicy` / `FirstReactionPolicy` ne le voient pas comme une Reaction (vérifier
`ReactionView` et `ReactionActionKind`). Un test de session tape deux runes dans la fenêtre puis joue
une Reaction ; Lux/Garen et Lux/Annie identiques attendus (le CPU ne tape jamais d'avance).
`#les-taps-du-showdown` réécrit au présent pour les deux fenêtres.

<a id="livree-e4"></a>
### Entrée 4 — Livrée (2026-10-01)

Le siège qui a la Priority tape ses runes dans la fenêtre de Reactions, puis joue sa Reaction :

1. **le moteur offre les taps sous la 338.1.a** (164.2.a, 164.2.b, 429.3) : `RiftboundTurnActions::forReactionWindow()`
   énumère les quatre `add:` du plateau par l'émetteur de la Main Phase et du Showdown (`addActions`), après la
   passe et avant la main ; `RiftboundSeatOffer` lui passe le plateau (`boardBase()`, qui s'appelait
   `showdownBase()`), et `RiftboundReactionAction` les exécute par `RiftboundAddAbilityAction`
   (`#un-tap-garde-la-priority`) — la 429.2 les résout sur-le-champ, la 429.2.a garde la Priority au siège, et la
   suite de passes de la 339.1 n'est pas touchée ;
2. **un tap n'est pas une réponse** : la vue d'une politique de Reaction est construite sur
   `RiftboundTurnActions::answersIn()` — `ReactionView`, `FirstReactionPolicy`, `BestScoreReactionPolicy` et les
   lectures d'`ActionFeature` ne voient jamais un `add:`, et `ReactionActionKind` garde ses trois valeurs ;
   `RiftboundAdvanceSession::reactionWindow()` compte `only_legal_action` et passe au regard d'un pas plus loin
   (`plays_everything`) les seules réponses ; le Smart Pass lisait déjà `answersIn()` (entrée 2) ;
3. **le test de session** `GameSessionReactionTapsTest` : `Consult the Past` joué en face, le siège 1 tape deux
   runes Calm (la fenêtre reste ouverte, la Priority à lui, la Chain inchangée), joue `Wind Wall` sur le pool
   qu'elles ont rempli, et contre le sort ; un tap que l'offre ne porte pas (une rune épuisée) reste refusé en
   `422`. `ReactionWindowRuneTapsTest` tient l'offre (ordre, règles citées, type) et le compte des réponses.

**Écarts au cadrage, nommés.** (a) **Le journal d'un siège CPU porte les taps dans `alternatives`** : c'est tout ce
qui était ouvert, comme au Showdown depuis l'entrée 2 ; `GameSessionPlaySpellTest` lit désormais les réponses
déclinées par `answersIn()`, et trois assertions de `RiftboundSeatOfferTest` aussi. (b) **La vue est filtrée en
amont plutôt que de gagner un genre `Add`** : le Showdown a reçu `ShowdownActionKind::Add` parce que sa vue classe
tout ce que l'offre porte ; ici la vue sert aussi de liste de candidates notées (`candidates()`), et y laisser des
taps les aurait fait noter par `best_score:*`. (c) Aucun parcours e2e ni plateau pré-monté : le cadrage n'en demande
pas, et le clic sur une rune compose un `add:` depuis ce que l'offre sert, sans rien savoir de la fenêtre.

<a id="mesures-178-e4"></a>
### Entrée 4 — Mesures

| Mesure | Avant (main `2923a96f`, publiée à l'entrée 2) | Après (E4) | Écart |
|---|---|---|---|
| `make effects-coverage` — jouables / sans effet / refusées | 173 / 735 / 272 (4 inertes) | 173 / 735 / 272 (4 inertes) | nul — le compilateur n'est pas touché |
| `riftbound:game:measure --no-debug`, `Lux Proving Grounds` / `Garen Proving Grounds`, 30 parties | 12-18 / 21 614, taps 5 441, 30/30 | 12-18 / 21 614, taps 5 441, 30/30 | nul, 0 gel |
| `riftbound:game:measure --no-debug`, `Lux Proving Grounds` / `Annie Proving Grounds`, 30 parties | 22-8 / 25 927, taps 5 728, 30/30 | 22-8 / 25 927, taps 5 728, 30/30 | nul, 0 gel |
| `make test` | 3 988 | 3 993 (+5 : `ReactionWindowRuneTapsTest` 3, `GameSessionReactionTapsTest` 2) | +5 |

**Pourquoi rien ne bouge** : `deck_plan` joue `pass_always` en fenêtre de Reactions, et aucune politique ne voit un
tap ; `only_legal_action` compte les mêmes réponses qu'avant. Demi-tours par graine, Lux/Garen :
21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23 ; Lux/Annie :
36,27,17,22,33,26,32,23,29,21,16,25,31,25,27,28,18,29,30,26,37,21,30,40,19,22,31,23,22,25.

<a id="journal-e4"></a>
### Entrée 4 — Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#les-taps-du-showdown` réécrit au
  présent pour les deux fenêtres (le Focus d'un Showdown, la Priority d'une Chain) ; `MOTEUR_INDEX.md` régénéré.

## Entrée 5 — Un gel sur main : Lux Proving Grounds / Jinx Champion Deck Origin, graine 18 (trouvé par l'entrée 2, 2026-10-01)

**Le fait.** « *Rule 444: seat 1 is a CPU seat and left a Pending Chain Item nothing can pay* » sur
`Lux Proving Grounds` / `Jinx Champion Deck Origin`, graine 18, `deck_plan` des deux côtés. Le gel
existe sur `main` avant l'entrée 2 et n'est pas diagnostiqué.

**Ce qui s'écrit.** Rejouer la graine (`riftbound:game:measure --deck1="Lux Proving Grounds"
--deck2="Jinx Champion Deck Origin" --seed=18`), lire le dernier snapshot (l'item Pending, son coût,
le pool du siège 1, ses runes, l'offre), nommer la cause avec sa règle, corriger dans le moteur (jamais
dans une politique), et ajouter la paire aux références (30 parties, 0 gel). Les gels des 175 et 176
ont eu deux causes déjà vues : un Limited Play resté Pending sans cible ni coût (Promising Future), et
une copie qui payait après avoir joué. Vérifier d'abord si celui-ci en est une troisième forme ou l'une
des deux.

<a id="mesures-178-e5"></a>
### Entrée 5 — Mesures

#### E5-T1 — le diagnostic, avant le correctif (branche à `e888cfbc`, `src/` du moteur de Play identique à main `2923a96f`)

**Rejoué** : `riftbound:game:measure --no-debug --deck1="Lux Proving Grounds" --deck2="Jinx Champion Deck Origin"
--seed=18` lève « *Rule 444: seat 1 is a CPU seat and left a Pending Chain Item nothing can pay* »
(`RiftboundAdvanceSession`, attente `pay`) au rang 485 de la session, tour 16, Main Phase du siège 1.

**Ce que le dernier snapshot (rang 484) et le journal portent** :

| Rang | Ce qui s'est passé |
|---|---|
| 478-481 | le siège 1 tape quatre runes (`add:exhaust:p1:ven-r05:0/5/3/1`) : Rune Pool **4 Energy**, une rune encore prête (`p1:ven-r05:2`) ; la main porte **deux** cartes, `Brazen Buccaneer` (ogn-002-298) et `Void Seeker` (ogn-024-298) |
| 482 | `play:p1:ogn-002-298:1:base:additional` — la forme DÉCLARÉE : « *As you play me, you may discard 1 as an additional cost. If you do, reduce my cost by [2]* » (356.2.b.1, 356.4.f), 6 Energy → **4** ; l'item est Pending, l'arrêt du coût additionnel s'ouvre (416.3) |
| 483 | `choice:0:p1:ogn-024-298:1` — la défausse désigne `Void Seeker` (422.1.a) : la main est **vide**, le coût additionnel est payé (357.2), `facts.additional_cost_paid: true` |
| 484 | le pas du moteur `chain:activation_cost_paid` referme l'arrêt et **laisse l'item Pending** |
| 485 | l'attente `pay` du siège CPU : `pendingPaymentOptions()` rend `[{sources: []}]` — « le pool couvre déjà » —, donc aucune rune à taper, et le pas lève |

L'item : `p1:ogn-002-298:1`, `status: pending`, `choices: {location: base, additional: true}`,
`facts: {additional_cost_paid: true}`. `pendingCost()` le chiffre à **4 Energy** (domaine Fury, 0 Power) ; le pool
porte **4 Energy** : il couvre.

**La cause** : `RiftboundPaymentAction::completeActivationCost()` (`#une-carte-aussi`) n'achève la carte que si
`RiftboundPlayableCards::pending()` la relit JOUABLE ; `pending()` la ré-énumère par `among()`, qui la chiffre
d'abord NUE — **6 Energy**, que 4 Energy et une rune prête ne couvrent pas — puis sous sa forme déclarée par
`declaredOnlyTotal()`, qui **revérifie que le coût additionnel est payable** : « *discard 1* » demande une carte
en main hors la carte jouée, et la main est vide… **parce que la défausse vient d'être payée**. `pending()` rend
donc `null`, l'arrêt se referme sans rien achever, et l'item reste Pending sur un pool qui le couvre — ni le
chemin de la 444 (plus rien à taper) ni celui du pas du moteur (qui ne repasse pas) ne le finalisent.

Règles, relues dans le texte : 356.2.b.1 (un optionnel se paie parce qu'il a été choisi à l'étape 2), **356.4.f.1**
(« *An optional additional cost was "paid" if the player made the decision to pay it* »), 357.2 (les coûts non
standard se paient à l'étape 4), 422.1 (la défausse part de la main), 444 / 444.2.c (le pool couvre, rien à taper).
Le coût payé est redemandé comme s'il ne l'était pas.

**Une troisième forme**, ni le Limited Play Pending sans cible ni coût (175), ni la copie qui payait après avoir joué
(176) : **un coût additionnel optionnel déjà PAYÉ, revérifié à la relecture de son item Pending**. Le précédent
exact est dans le même fichier : pour un coût additionnel OBLIGATOIRE qui désigne, `among()` ne revérifie pas une
carte déjà sur la Chain (« *Une carte déjà sur la Chain a PAYÉ sa désignation* », task-156) — le chemin optionnel
(`declaredOnlyTotal()`, task-151) n'a pas reçu la même garde. Il ne se voit que quand les deux conditions se
cumulent : la forme nue n'est pas payable (sinon `among()` rend la carte par elle, `#le-total-survit-a-l-offre`) et
payer le coût additionnel a épuisé ce qu'il demandait (la dernière carte de la main, l'XP, la dernière unité
buffée).

#### E5-T2 — le correctif, rejoué

| Mesure | Avant (main `2923a96f`) | Après (E5-T2) | Écart |
|---|---|---|---|
| `make effects-coverage` — jouables / sans effet / refusées | 173 / 735 / 272 (4 inertes) | 173 / 735 / 272 (4 inertes) | nul — sortie identique ligne à ligne (263 lignes) |
| `riftbound:game:measure --no-debug`, `Lux Proving Grounds` / `Jinx Champion Deck Origin`, 30 parties | **lève à la graine 18** (« *Rule 444* »), aucune référence | **9-21 / 23 403**, taps 5 134, défausses (422.1.a) 424, 30/30 terminées | la paire entre aux références, 0 gel |
| `riftbound:game:measure --no-debug`, `Lux Proving Grounds` / `Garen Proving Grounds`, 30 parties | 12-18 / 21 614, taps 5 441 | 12-18 / 21 614, taps 5 441, 30/30 | nul, demi-tours par graine identiques à l'entrée 4 |
| `riftbound:game:measure --no-debug`, `Lux Proving Grounds` / `Annie Proving Grounds`, 30 parties | 22-8 / 25 927, taps 5 728 | 22-8 / 25 927, taps 5 728, 30/30 | nul, demi-tours par graine identiques à l'entrée 4 |
| `make test` | 3 993 | 3 995 (+2 : `RiftboundPlayCardActionTest` 1, `MeasuredSeedReplayTest` 1 graine) | +2 |

Demi-tours par graine, Lux/Jinx : 31,26,21,21,20,21,26,23,20,31,20,28,22,20,18,17,26,18,23,30,27,19,19,19,26,17,20,30,19,23.
**Pourquoi la couverture ne bouge pas** : `Brazen Buccaneer` était déjà comptée exécutable, sans refus ; ce qui a
changé est que sa forme déclarée finit quand la défausse vide la main. **Pourquoi Lux/Garen ne bouge pas** : aucune
des deux listes ne porte de coût additionnel optionnel de carte.

<a id="livree-e5"></a>
### Entrée 5 — Livrée (2026-10-01)

1. **Le correctif, dans le moteur** : `RiftboundPlayableCards::declaredOnlyTotal()` ne revérifie plus la
   payabilité d'un coût additionnel optionnel quand la carte est l'item Pending qui l'a DÉCLARÉ (356.4.f.1,
   `#un-cout-deja-paye`, `declaredOnItsPendingItem()` lit la déclaration sur l'item) — la garde que le coût
   OBLIGATOIRE portait déjà dans `among()` depuis la task-156. Aucune politique n'est touchée : le CPU jouait un
   coup légal, c'est la relecture de l'item qui le perdait ;
2. **les tests** : `RiftboundPlayCardActionTest::test_a_paid_optional_additional_cost_is_not_asked_again_when_the_pending_item_is_read`
   (le plateau réduit : 4 Energy, la forme nue impayable, la défausse vide la main, la carte finit à 0 Energy) et la
   graine 18 ajoutée à `MeasuredSeedReplayTest` (la partie rejouée par le simulateur sans base, jusqu'à sa fin) —
   les deux rouges avant le correctif, pour la raison nommée ;
3. **la paire `Lux Proving Grounds` / `Jinx Champion Deck Origin` entre aux références** : 9-21 / 23 403, 30/30.

**Ce qui différait du diagnostic du cadrage** : ce n'est aucune des deux formes des 175 et 176 — ni un Limited Play
sans cible ni coût, ni une copie qui paie après avoir joué —, mais une troisième, dans le Process of Play d'une
carte jouée depuis la main : un coût additionnel payé, redemandé à la relecture de l'item.

<a id="journal-e5"></a>
### Entrée 5 — Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#un-cout-paye-ne-se-redemande-pas`
  (nouvelle ancre) : la relecture d'un item Pending ne redemande pas un coût additionnel payé ;
  `MOTEUR_INDEX.md` régénéré.

<a id="entree-6"></a>
## Entrée 6 — Un plateau pré-monté e2e bouge quand une carte de la liste du CPU entre dans le jeu (trouvé au merge de la 194, 2026-10-07)

**Le fait.** `make db-e2e` s'arrête sur « *Scénario « case-nommee », checkpoint « case-nommee » : awaiting.kind vaut
"discretionary", attendu "choice"* » : Garen Proving Grounds (humain, siège 0) contre **Zed Champion Deck en CPU**,
graine 38111, joue Recruit the Vanguard au checkpoint final, et le jeton n'a plus qu'une destination — aucune question
n'est posée (449.1), le montage s'arrête et les parcours qui reprennent un état monté après lui tombent derrière. La
task-193 avait déjà déplacé `main-adverse-revelee` (Elder Dragon, `d39270aa`). C'est structurel : chaque task de moteur
fait entrer des cartes, et un scénario dont le CPU joue une liste qui en porte de refusées bougera encore.

<a id="diagnostic-e6"></a>
### Entrée 6 — Le diagnostic

Le journal `session_decisions` de la session montée (base `black_wall_tcg_e2e`, main `f5aa9c67`) : tous les `act` du
script sont **acceptés** — rien n'est refusé en route, c'est la position d'arrivée qui a changé. La partie diverge au
**pas 42** du script (l'`advance` qui suit le `pass` du rang 41, quatrième tour du siège 1), décision **129** :
`play:p1:ven-096-166:0:base` — **Shadowblade Lurker**, entrée par la task-194 (`e31d37ae`, « *I cost [2] less for each
card named …* » lu au Trash). `first_play_activate_move` prend la première carte jouable de l'offre ; Lurker y était
déjà à la décision 82 derrière Punching Poro, et à la 129 elle est la première. Le siège 1 la bouge ensuite sur
`battlefield:0` (décision 195), puis Traveling Merchant (201) : au tour 12 Garen ne contrôle plus Altar to Unity, et la
439.2.b.1 n'a plus qu'une case à offrir au jeton. Shadow Assassin et Morgana, entrées par la même task, ne sont pas
jouées dans cette partie.

**Aucun défaut de moteur** : le CPU joue un coup légal que la 194 a rendu possible, la 449.1 ne pose pas de question à
une seule destination. Le scénario supposait une liste CPU figée.

<a id="livree-e6"></a>
### Entrée 6 — Livrée (2026-10-07)

1. **Le scénario est rendu vrai, et moins sensible** : `case-nommee.json` met en face **Yi Proving Grounds** au lieu de
   Zed Champion Deck — une liste de référence dont **aucune carte du deck principal n'est refusée** (relevé :
   `riftbound:effects:coverage --format=json`, `refusedCards`, croisé avec `Resources/Decks/*.txt` ; Zed Champion Deck
   en porte cinq). Graine, siège humain et **script inchangés, pas à pas** : les 283 pas se rejouent tels quels contre
   Yi, et le checkpoint tient — `choice`, Recruit the Vanguard, `locations` = `base`, `battlefield:0` (Altar to Unity).
   Ni le nom du scénario ni le sens de son checkpoint ne changent ;
2. **les deux lecteurs.** `session-answers.spec.js` (« *449.1 — une case se nomme au bouton* », qui exige la liste
   exacte `['base', 'battlefield:0']`) passe **sans modification**. `session-reading.spec.js` (« *une unité Empowered
   porte le MOT* », 441.1.a) lisait le même état pour une autre raison : l'unité Empowered de ce plateau était un
   **Punching Poro du CPU Zed** (Empower activé à la décision 83), que Yi ne joue pas — premier `js-e2e` après le
   changement : 97 verts, ce parcours rouge. Il lit désormais un **nouveau plateau, `unite-empowered.json`** : Lux
   Infinite 1 humain contre Garen Proving Grounds CPU (aucune carte refusée de part ni d'autre), graine 1, 95 pas — le
   script joue `Applied Researchers` au tour 4 et active son Empower (3 Energy) au tour 6 ; le checkpoint affirme
   `seats.0.permanents.0.name` = Applied Researchers et `.empowered` = `true`. L'Empower est un geste **du script**, pas
   du CPU : parmi les listes de référence qui portent une carte à `[Empower]`, toutes ont des cartes refusées sauf Lux
   Infinite 1 (Applied Researchers) et Ornn Fire Below the Mountain (Helm of Suppression, un équipement), et Lux
   Infinite 1 en CPU contre le script de `case-nommee` n'active pas l'Empower (essayé, aucune unité Empowered). Le
   sens du parcours ne change pas, sa source si — un commentaire le dit dans le spec ;
3. **la règle des scénarios à venir** est écrite à côté d'eux, `tests/js/e2e/scenarios/README.md#un-cpu-en-face` : un
   CPU en face joue une liste sans carte refusée, sinon le scénario nomme celles qu'il suppose absentes (table :
   `cacher-et-jouer` et `main-phase-runes` jouent encore Zed Champion Deck) ; `make db-e2e` nomme déjà le scénario et
   le pas qui divergent, rien n'y est ajouté.

**Écarts au cadrage, nommés.** (a) **La règle vit dans un `README.md` créé pour elle** dans `tests/js/e2e/scenarios/`
(le cadrage le prévoyait « s'il existe ») : c'est là que se lit un scénario qu'on écrit, et le stager ne lit que les
`*.json` du dossier ; `plateau.md` porte une phrase et le lien (`#un-plateau-pre-monte-et-son-cpu`). (b) **Garen
Proving Grounds en miroir, Lux et Annie Proving Grounds, toutes sans carte refusée, ne tiennent PAS ce script** : la
partie diverge et le jeton n'a qu'une destination (même message) ; Yi Proving Grounds est la première liste essayée qui
le tient tel quel, et une réécriture du script n'a donc pas été nécessaire. (c) **Les deux autres scénarios à Zed
Champion Deck ne sont pas changés** : ils montent aujourd'hui, la table du README les nomme. (d) **La règle vaut aussi
pour le siège humain** : `main-adverse-revelee` a bougé par Elder Dragon, carte de la liste humaine (Baron Do Mf
Things) — le README le dit. (e) **Un plateau de plus et un spec touché**, que le cadrage n'annonçait pas : le
parcours Empowered lisait `case-nommee` pour une unité du CPU Zed (point 2) ; le garder sur Zed aurait gardé la
sensibilité que l'entrée retire.

<a id="mesures-178-e6"></a>
### Entrée 6 — Mesures

| Mesure | Avant (main `f5aa9c67`) | Après (E6) | Écart |
|---|---|---|---|
| `make effects-coverage` — jouables / sans effet / refusées | 222 / 932 / 184 (4 inertes) | 222 / 932 / 184 (4 inertes) | nul — aucun code |
| `make db-e2e` — scénarios montés | **5 / 21**, arrêt au 6e (`case-nommee`, checkpoint, `awaiting.kind` = `discretionary`) | **22 / 22**, `case-nommee` 283 pas, `unite-empowered` 95 pas (nouveau) | le montage passe, un plateau de plus |
| `make js-e2e` (sans `@long`) | 44 parcours tombent derrière le montage (relevé du cadrage) | Yi seul : **97 / 98** (le parcours Empowered rouge, point 2) ; avec `unite-empowered` : **98 / 98** (13,7 min) | vert |

<a id="journal-e6"></a>
### Entrée 6 — Journal des .agent

- `src/Plugin/Riftbound/.agent/plateau.md#un-plateau-pre-monte-et-son-cpu` (nouvelle ancre) : une phrase et le lien
  vers `tests/js/e2e/scenarios/README.md#un-cpu-en-face`.

## Entrées suivantes

*(à ajouter au fil des parties, une section par défaut, avec le numéro de session et la décision)*

## Tranches

Une tranche par entrée, dans l'ordre du cahier ; chaque tranche a son commit « Task-178 EN — … »,
sa mesure (couverture avant/après si une carte change de verdict, Lux/Garen identique attendu),
ses tests, et sa documentation (`.agent/moteur/` par ancre, `plateau.md` au présent pour un geste
d'écran).

## Sortie attendue

Chaque entrée fermée est rejouable depuis la partie qui l'a montrée. La couverture peut **bouger**
ici — une carte qui ne fonctionnait pas peut changer de colonne — et chaque mouvement est expliqué.
