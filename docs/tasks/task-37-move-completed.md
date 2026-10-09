# Task 37 — l'émetteur `move_completed` (453, 319.8) : `Traveling Merchant` bouge enfin

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 8 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-08-25, sur `main` à `503f14c`, à la demande de Raulnet** (« *Traveling Merchant,
qui lorsqu'il bouge doit trash puis draw* »). Moteur, **une tranche**, zéro schéma, zéro CSS, zéro
JS — mais c'est la première task du second plan qu'un joueur **voit** : le Move d'une unité qui
écoute son propre déplacement cesse d'être retenu, la question de la 422.1.a s'ouvre (glissé main →
Trash **ou** menu contextuel, task-32), et une carte est piochée. Insérée **après la 32** et avant
la 33.

## Le fait

```
144.   Standard Move (144.2 : le coût, épuiser l'unité).
319.8. A Cleanup is made Outstanding after a Move is completed.
453.   When a Move action is complete, perform a Cleanup.
383.3. When a Condition is met, a Triggered Ability is placed on the Chain (383.3.c : in Closed or
       Open States, on any player's turn).
```

`Traveling Merchant` (ogn-185-298) : « *When I move, discard 1, then draw 1.* » — un déclenchement
sur `move_completed`, sujet `self`, effet `sequence[discard 1, draw 1]` que le compilateur sait
exécuter **entièrement** depuis la 7b (le `discard` suspend et pose la question 422.1.a) et la
tranche 2 de la task-23 (la `sequence`).

**Ce qui la retient n'est pas un handler mais un cri** : `UnemittedEvent::MoveCompleted`
(`#le-cas-2`) — « *le seul événement du corpus dont l'unique producteur soit une action
discrétionnaire de l'objet lui-même* ». C'est le cas 2 de `#grain-action` : la carte est jouable, son
Move est **refusé** (`RefusalCode::ListenerEventUnemitted`, `RiftboundMoveView` / `assertMovable()`),
et Raulnet l'a rencontré en partie 95 — c'est cette carte qui a fait naître la doctrine du grain.

**Mesuré sur `main`** : 47 artefacts écoutent `move_completed` ; **8 cartes** sont retenues au cas 2
(`own_standard_move` : `Traveling Merchant`, `unl-080-219`, `unl-105-219`, `ven-033-166`,
`ven-095-166`, `sfd-041-221`, `sfd-048-221`, `sfd-130-221`) ; les autres sont au cas 3 (sujet non
`self`, ou refusées ailleurs). `Traveling Merchant` est dans **9 decks** du corpus, dont
`Zed Champion Deck`, `Zed Look At The Moves`, `Jinx Champion Deck Origin` — donc dans un plateau
pré-monté existant (`defausse-attendue` est monté sur `Jinx Champion Deck Origin`).

## Références

- `Game/Move/StandardMove.php` (le seul producteur ; `#ecarte` pour la 144.3), `Game/Action/`
  (les émetteurs existants : `Kill`, `Buff`, `Discard`, `PlayCard::begin()`, `ScoreHolds`,
  `Cleanup::observeMight()`), `Game/Trigger/GameEvent.php` / `UnemittedEvent.php` `#le-cas-2` /
  `EventProducer.php` `#vacuite`, `InertTrigger`, `RiftboundTriggerDetector` (drainage en fin de pas,
  `#ordre`, `#look-back`), `RiftboundMoveView`, `RiftboundMoveAction::assertMovable()`,
  `RefusalCode::ListenerEventUnemitted`, `EffectCompilationRefusal`.
- `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` (le tableau des trois cas, « le cas 2 est le seul où une carte est
  jouable PARCE QU'une action lui est retirée »), `#7b-atteint` (le cycle discard → question →
  réponse → reprise de la résolution), `docs/tasks/task-25-…` et `task-26-…` (deux émetteurs
  livrés cette semaine : le format).

## Spécification — une tranche

1. **`GameEvent::MoveCompleted`** émis par `StandardMove` **après** que le Move est accompli (453 :
   « *when a Move action is complete* », donc après le changement de Location et avant le Cleanup
   de la 319.8 — l'agent vérifie l'ordre et le nomme) : siège = le contrôleur, sujet = l'unité.
   `looksBack()` = `false` (l'unité est sur le Board). `UnemittedEvent::MoveCompleted` sort, son
   docblock `#le-cas-2` **déménagé** avec la date.
2. **Le cas 2 disparaît pour cet événement** : `EventProducer::OwnStandardMove` n'a plus de
   producteur ; s'il ne sert plus à rien, il sort **avec** son test (`UnemittedEventTest` tient la
   table fermée) — s'il reste pour un autre événement, dis lequel. `RefusalCode::ListenerEventUnemitted`
   : garde-le si un site le pose encore, sinon retire-le avec `RefusalCodeTest`. Le refus du Move
   dans `RiftboundMoveView`/`assertMovable()` cesse pour ces huit cartes.
3. **Les 47 écoutantes se re-classent** : les huit du cas 2 deviennent **jouables ET mobiles** (leur
   capacité part) ou refusées plus profond par leur effet ; les autres (cas 3) changent de motif ou
   entrent — **nommées une par une**, avec le compte `unemitted_event: move_completed` avant/après.
4. **Le cycle entier de `Traveling Merchant` en test** : un test d'API — l'unité bouge (`move:`),
   le Cleanup 453 court, la capacité se pose sur la Chain (383.3), résout, le `discard` **suspend**
   (`awaiting.kind: choice`, `detail` servi au seul siège attendu), la réponse par `choice:` (le
   glissé et le menu de la 32 composent le même identifiant), puis `draw 1` reprend la résolution.
   Un scénario rejouable si le runner sans corpus le permet (il ne compile pas de carte — dis-le,
   comme la task-07).
5. **L'ordre avec un Showdown** (323.12/323.13) : si le Move ouvre un Showdown au Cleanup de la 453,
   la capacité se pose quand même sur la Chain (383.3.c) et l'état est Closed — l'agent vérifie
   contre `CombatProcess` que le Showdown attend la Chain (336), et que le Focus ne tourne pas sur
   cette résolution (346.1 : la Chain s'est ouverte sur un déclenchement). Un test.
6. **Politique CPU** : rien à écrire — `first_card_in_hand` répond déjà au `choice`, et
   `first_play_then_first_move` bougera enfin ces unités. Mesure : Lux/Garen (ni l'un ni l'autre ne
   porte la carte — attendu identique), et **`Zed Champion Deck` / `Garen`** avant/après (3 ×
   `Traveling Merchant`) — la task-07 notait que Zed « ne joue aucune carte » ; ce n'est plus vrai
   depuis longtemps, et cette mesure dira ce que le marchand y change.

## Décisions ⚖️

Aucun : la règle est écrite, le handler existe, le cri manque. Deux choses à **vérifier** plutôt
qu'à trancher, nommées au point 1 et au point 5.

## Mesure de fin

`unemitted_event: move_completed` → 0 au cas 2, les cas 3 re-comptés ; `effects:coverage` : la
seconde colonne bouge (les huit sortent du tableau des déclencheurs neutralisés `own_standard_move`
— **17 → 9 inertes**), la troisième selon ce qui entre ; `make test` +N ; stan, cs ; `db-e2e` :
`defausse-attendue` (Jinx) et `cible-attendue`/`move-et-showdown` peuvent **changer** si un CPU y
déplace un marchand — un checkpoint qui rougit se dit ; `js-e2e` en non-régression ; et **une partie
réelle de Raulnet** où le marchand bouge, défausse par glissé ou menu, et pioche.

## Hors périmètre — nommé

Le handler d'effet `move` (`unsupported_effect: move`, un sort qui déplace — un second producteur
du même cri, à brancher sur le même émetteur le jour venu), le Move simultané (144.3), `[Ganking]`
et `[Ambush]` (task-28, déjà livrés — un Move Ganking émet aussi).

---

## Tranche 1 — livrée (2026-08-25)

Une seule tranche, comme le cadrage l'annonçait. **Zéro schéma, zéro CSS, zéro JS**, et la paire CPU
vs CPU de référence identique graine par graine. Ce que la tranche n'avait pas prévu tient en une
phrase et vaut d'être lu d'abord : **`Traveling Merchant` gagne son Move et perd sa jouabilité**, et
le cycle complet que le point 4 demandait n'est atteignable par aucune carte.

### Livré

**`GameEvent::MoveCompleted` (453), le NEUVIÈME émetteur** — `StandardMove::perform()` le crie
quand le Move est accompli : après le coût (144.2), après le déplacement (447), après Contested
(450), et **avant** le Cleanup de la 319.8. Siège = le contrôleur (189), sujet = l'unité,
`looksBack()` = `false` (141.1.a.1 met les deux Locations sur le Board, donc rien n'a quitté sa zone
d'écoute).

**L'ORDRE est le point 1 du cadrage, vérifié et nommé.** La 453 se lit dans le sens où elle est
écrite — « *When a Move action **is complete**, perform a Cleanup* » —, donc le cri est en **tête de
file**, devant les `permanent_killed` (323.4) et le `became_mighty` (709) que ce Cleanup-là peut
ajouter. Ce n'est pas un détail d'écriture : la file est drainée en fin de pas et son ordre est celui
dans lequel les capacités arrivent sur la Chain (383.3.d.1), donc crier après ferait passer un
« *when I move* » derrière une conséquence de son propre Move.

**LE CAS 2 DE `#grain-action` DISPARAÎT, et c'est le premier cas entier que ce dépôt ferme.**
`move_completed` en était l'unique porteur, donc sont retirés **dans le même commit** :
`EventProducer::OwnStandardMove`, `RefusalCode::ListenerEventUnemitted` (le premier code de ce
vocabulaire jamais retiré), `RiftboundMoveAction::assertMovable()`,
`InertTrigger::withholdsStandardMove()`, `RiftboundEffectCompiler::standardMoveWithheldFor()` et
`subjectIsTheSourceItself()`, plus le `continue` de `RiftboundMoveView`. Les deux services perdent
leur dépendance au compilateur : ni l'un ni l'autre ne lit plus d'artefact.

**Un verdict et ce qui le paie se retirent ensemble**, jamais séparément — c'est la seule règle de
forme de cette tranche, et `RefusalCodeTest` la tient dans les deux sens (un code sans site rougit,
un site sans code aussi).

**La DOCTRINE ne bouge pas d'un mot**, et les paragraphes qui la portent sont **gardés, barrés et
datés** plutôt qu'effacés : `EventProducer` `#le-cas-2-est-vide` conserve la table des trois cas avec
sa ligne rayée, parce que le raisonnement décidera du prochain événement qui prendrait cette forme.

**Les tests** :

- **`StandardMoveTest`** (16 → **20**) — quatre neufs : le cri et sa **place** (`pendingEvents()`
  lit sans consommer), un Move `[Ganking]` qui crie comme les autres (810.1.c.1 : la 810 ajoute une
  origine, pas une sorte de Move), un **gear emporté qui ne crie PAS** (719.3.a, 718.5.c, 434.4.a —
  il change de Location sans avoir bougé), et le **point 5 du cadrage** : un Move qui ouvre un
  Showdown crie quand même (383.3.c) et crie **en premier** ;
- **`GameSessionMoveCompletedTest`** — l'ancien `GameSessionWithheldMoveTest`, **renommé et
  retourné** : le marchand bouge sur le chemin HTTP, l'autre unité aussi, un siège CPU bouge
  désormais le marchand (il est premier sur la Base et enfin offert), et **le cri ne réveille rien**
  — Chain vide, main inchangée, la vacuité affirmée plutôt que supposée ;
- **`RiftboundMoveViewTest`, `RiftboundEffectCompilerTest`, `UnemittedEventTest`,
  `RiftboundPlayableCardsTest`** — assertions retournées, avec l'ancienne citée en bloc au-dessus de
  la neuve. Un test a été **retiré et rendu au typage** (`UnemittedEventTest`
  `#un-test-rendu-au-typage`) : avec deux `case`, « aucun événement ne porte un verdict que rien ne
  paie » est vrai par `match` exhaustif, et `make stan` refuse la tautologie — à juste titre.

### Trouvé — ce que le cadrage ne prévoyait pas

**⚠️ LE POINT 4 EST INATTEIGNABLE, et pour DEUX murs dont un seul aurait suffi.** Le cadrage
prévoyait que les huit deviennent « jouables ET mobiles » ; elles deviennent **mobiles et
injouables**. `Traveling Merchant` est refusée sur :

1. **`unsupported_trigger: role:none`** — et ce n'est pas une propriété de la carte. Le compilateur
   lit `trigger.reference.role` ; l'artefact niche souvent le rôle sous
   `trigger.reference.reference.role`, dans une `TargetPhrase` complète. Mesuré sur tout le corpus :
   **363 déclenchements portent la forme plate, 179 la forme nichée**, et les 179 sont **uniformes**
   (`determiner: self`, `filter` vide, `zone: null`, `innerRole: self`). Tant que `move_completed`
   était inerte, le compilateur ne lisait jamais jusque-là ;
2. **`unsupported_node: cost_gated`** — sa carte imprime « *discard 1, **then** draw 1* » (une
   séquence) et la grammaire l'écrit comme un **coût** (« *discard 1 **to** draw 1* »).

**⚠️ Une phrase du dossier était fausse et est démentie** : la task-25 écrivait que le rôle est
« *absent de l'artefact* ». Il est **niché**, ce qui n'est pas la même chose — et la différence
décide de ce qu'il faut écrire pour l'ouvrir.

**Une sonde jetable a chiffré le premier mur plutôt que de le supposer** : accepter la forme nichée
ferait tomber `role:none` de 43 à **15**, pousserait **28 cartes** vers un refus plus profond
(`unsupported_node` 182 → 196) — et **n'ouvrirait qu'UNE carte**, sans ouvrir le marchand, qui reste
refusé sous `cost_gated`. La sonde a été **retirée** : c'est une tranche à elle seule, avec sa propre
mesure.

**⚠️ ET LE CADRAGE COMPTAIT 47 ÉCOUTANTES ; elles sont 44** (42 en `abilities`, 2 en
`effectTextAbilities`), sur 44 cartes. **Aucune ne compile** : 41 sur `role:none`, 2 sur
`role:opponent`, et **une seule** passe le contrôle de rôle pour se faire refuser par son effet
(`unl-133-219`, `cost_gated`). C'est donc un **émetteur écrit et sans auditeur**, exactement comme
`became_mighty` depuis la task-25.

**⚠️ Un Chosen Champion exécutable est SORTI, ce que le cadrage n'avait pas vu** :
`Hwei, Brooding Painter` (unl-080-219) est l'une des huit. Les Chosen Champions exécutables passent
de **3 cartes / 3 noms à 2 / 2**, et les fichiers de test qui l'employaient prennent
`Nocturne, Horrifying` (ogn-194-298, 4 Energy + 1 Power **Chaos**) — donc leurs runes changent de
domaine. C'est le **troisième** remplacement de cette constante, chaque fois pour la même raison
(`EventProducer` `#vacuite`) : une constante de test qui nomme une carte inerte est **périssable par
construction**.

**Un défaut introduit et rattrapé pendant la tranche, noté parce qu'il valait la relecture** : en
retirant le bloc `assertMovable()` de `RiftboundDiscretionaryAction::perform()`, la ligne
`$move = RiftboundTurnActions::parseMove($actionId)` est partie avec lui — donc **plus aucun `move:`
n'était exécuté**, en PHP 8.4 avec un simple warning. Cinq tests l'ont dit tout de suite
(`GameSessionShowdownTest` ×4, `GameSessionCpuPlaysTest` ×1), et c'est le genre de régression qu'une
lecture ne voit pas : la méthode compilait, `$move` valait `null`, et le `match` tombait à côté.

### Mesuré

| | avant | après |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 93 | **85** |
| refusées | 1 069 | **1 077** |
| déclencheurs neutralisés | 14 | **6** (`own_standard_move` 8 → **0**) |
| `unsupported_trigger` | 93 | **112** (`role:none` 24 → **43**) |
| `unemitted_event` | 113 | **102** (`move_completed` ×11 disparaît) |
| liste jouable, plateau vide | 29 | **21** |
| liste jouable, une unité au Battlefield | 35 | **27** |
| Chosen Champions exécutables | 3 / 3 | **2 / 2** |

**Les deux listes perdent les MÊMES huit cartes, donc leur écart reste à 6** : ce sont des unités qui
ne ciblent rien, donc elles étaient offertes des deux côtés et sortent des deux côtés.

`make test` 1 905 → **1 909** (35 911 assertions), `test-suites-check` **1 909 = 1119+205+497+88**,
`js-test` **inchangé à 215**, `js-e2e` **58 verts**, `make db-e2e` remonte les **cinq mêmes plateaux**
(20/117/15/17/111) sans qu'aucun checkpoint ne rougisse — aucun scénario n'employait le marchand.
`make stan` muet, `make cs` sans diff, baseline inchangée.

**CPU vs CPU** : `Lux Proving Grounds` / `Garen Proving Grounds` **identique graine par graine**
(17/50/32,1/σ9,5, 20-10, 427 cartes, 2 047 taps, 26 cibles, 276 résolutions, 13 630 pas, `draw` 138 /
`deal_damage` 84 / `kill` 54) — ni l'un ni l'autre ne porte l'une des huit. Une **seconde paire
choisie pour la carte**, `Zed Champion Deck` (2 × `Traveling Merchant`) contre le même `Garen`, avant
et après sur le même commit (`git stash push -- src/`) :

| | demi-tours | victoires | cartes | taps | pas |
|---|---|---|---|---|---|
| avant | 17 / 39 / **20,9** / σ5,7 | 0 / 30 | **157** | **515** | 6 914 |
| après | 17 / 39 / **20,9** / σ5,7 | 0 / 30 | **97** | **395** | 6 734 |

**Soixante cartes de moins et AUCUNE issue déplacée** — suite identique graine par graine, mêmes
gagnants. C'est ce qu'on attend d'une carte qui **sort** de la liste jouable, et c'est la seconde
remesure de ce dépôt à montrer un retrait après `became_mighty`. Base de mesure supprimée.

### Écarté nommément

- **le POINT 4 et le POINT 6 du cadrage** — le cycle complet en test d'API et le plateau pré-monté
  `marchand-bouge` avec son `session-merchant.spec.js`. Aucun des deux n'est montable : le marchand
  n'est plus jouable depuis une main, et sa capacité ne compile pas. C'est le mur de la tranche 2 de
  la task-32 et celui de la 7b avant `Chemtech Enforcer`, pour la troisième fois. Le montage à la
  main a été **écarté plutôt que choisi** : il aurait éprouvé un plateau que personne ne joue.
  Détail : `docs/tasks/task-39-cout-de-base-declenchee.md#marchand-impossible` ;
- **la forme NICHÉE du `reference.role`** (179 déclenchements) — chiffrée par une sonde jetable, puis
  retirée : 28 cartes déplacées pour en ouvrir une, et le marchand toujours refusé. Sa propre
  tranche, avec sa propre mesure ;
- **le `cost_gated` de « *, then* »** — un trou de **grammaire** avant d'être un trou de moteur, et
  le corriger déplacerait la sémantique de la carte. `CLAUDE.md` le compte déjà parmi les refus en
  bloc ;
- **le scénario rejouable** (`tests/Plugin/Riftbound/Scenario/`), pour la raison de la task-07 : la
  famille court **sans base de données** et appelle `StandardMove` directement, donc elle ne
  traverse ni l'offre ni le refus. Ce que la tranche y aurait mesuré — le cri — n'a d'ailleurs aucun
  auditeur ;
- **le handler d'effet `move`** (`unsupported_effect: move`, 12 cartes) : un second producteur du
  même cri, à brancher sur le même émetteur le jour venu. Rien à écrire aujourd'hui, l'émetteur est
  déjà au bon endroit ;
- **le Move simultané** (144.3), reconduit — `StandardMove` `#ecarte` ;
- **la 340.2.a** (le Focus qui tourne pendant un Showdown) : la 346.1 l'exclut nommément quand la
  Chain s'est ouverte sur un **déclenchement**, ce qui est exactement le cas ici. Rien à écrire —
  `ChainProcess` le porte — et c'est la conséquence à connaître, nommée dans le test du point 5.

### À vérifier au merge

- **`make js-e2e-full` n'a pas été rejoué** : le parcours `@long` déroule une partie CPU contre CPU
  et aucun des deux decks de cette paire ne porte l'une des huit cartes, donc il est attendu à
  l'identique. **C'est une prédiction, pas une mesure** ;
- **personne n'a vu ce cri dans un navigateur**, et personne ne le peut : aucune carte du corpus ne
  l'écoute. Ce que Raulnet **peut** constater en partie réelle est la moitié négative — une unité qui
  ne se jouait pas et ne se joue toujours pas, et sept autres qui bougent enfin ;
- **la partie réelle de la recette n°6 n'a pas été jouée à la main**, les deux moitiés étant
  éprouvées par les tests d'API et les plateaux pré-montés existants.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="move-completed-remesure"></a>
**ET LE HUITIÈME ÉMETTEUR EST NÉ LE 2026-08-25 — task-37, `move_completed` (453), et c'est le SEUL
qui ferme un CAS entier.** `StandardMove::perform()` crie quand le Move est accompli, donc
l'événement a quitté `UnemittedEvent` pour `GameEvent` (8 émetteurs → **9**, 26 verdicts → **25**) —
et avec lui **le cas 2 de `#grain-action`**, dont il était l'unique porteur
(`#le-cas-2-na-plus-dexemple`).

Les **huit** cartes dont le déclencheur écoutait leur propre Move cessent d'être inertes et
retournent au refus. C'est le mouvement des trois émetteurs précédents, à une différence près qui
change tout : elles étaient jouables **contre une retenue**, donc elles gagnent leur Move en perdant
leur jouabilité — le même échange vu des deux côtés.

| Carte | Ce qui la refuse maintenant |
|---|---|
| `Traveling Merchant` (ogn-185-298) | `unsupported_trigger: role:none`, puis `unsupported_node: cost_gated` |
| `Apprentice Smith` (sfd-041-221), `Stellacorn Herder` (sfd-048-221) | `unsupported_trigger: role:none` |
| `Treasure Hunter` (sfd-130-221), `Imposing Challenger` (unl-105-219) | idem |
| `Hwei, Brooding Painter` (unl-080-219) | idem — et c'était un **Chosen Champion** exécutable |
| `Pakaa Protector` (ven-033-166), `Shadow Order Disciple` (ven-095-166) | idem |

Mesuré, dans le commit qui déplace les chiffres :

| | avant | après |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 93 | **85** |
| refusées | 1 069 | **1 077** |
| déclencheurs neutralisés | 14 | **6** (`own_standard_move` 8 → **0**, `no_producer` inchangé à 6) |
| `unsupported_trigger` | 93 | **112** (`role:none` 24 → **43**) |
| `unemitted_event` | 113 | **102** (`move_completed` ×11 disparaît) |
| liste jouable, plateau vide | 29 | **21** |
| liste jouable, une unité au Battlefield | 35 | **27** |

<a id="duree-cpu-37"></a>
#### Ce que l'émetteur `move_completed` y a changé — remesuré le 2026-08-25 (task-37)

**La paire de référence ne bouge pas d'un chiffre**, pour la raison qui vaut depuis la tranche 2 de
la task-23 : ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte l'une des huit cartes que
la tranche déplace.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-32 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-37 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`) et mêmes effets résolus (`draw` 138, `deal_damage` 84,
`kill` 54).

**La SECONDE paire est CHOISIE POUR LA CARTE**, et c'est la cinquième fois que ce dossier le fait :
`Zed Champion Deck` porte **2 `Traveling Merchant`**, l'adversaire reste `Garen Proving Grounds` pour
ne faire varier qu'une chose. Le « avant » est pris sur le même commit, `src/` remisé.

| `Zed Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | pas |
|---|---|---|---|---|---|
| avant | 17 / 39 / **20,9** / σ5,7 | **0 / 30** | **157** | **515** | 6 914 |
| après | 17 / 39 / **20,9** / σ5,7 | **0 / 30** | **97** | **395** | 6 734 |

**Soixante cartes jouées de moins, et AUCUNE issue ne bouge** — la suite des demi-tours est identique
graine par graine, les trente parties se finissent au même tour avec le même gagnant. C'est
exactement ce qu'on attend d'une carte qui **sort** de la liste jouable : le marchand n'est plus posé
(il est refusé, `#move-completed-remesure`), donc soixante poses et cent vingt taps disparaissent —
et rien d'autre.

**C'est la seconde fois qu'une remesure de ce dossier montre un RETRAIT**, après `became_mighty`
(`#duree-cpu-25`, huit cartes de moins). La direction est la seule qu'un émetteur puisse donner
(`#grain-action`), et l'écart est ici plus gros parce que le marchand coûte 2 Energy — donc il était
posé souvent.

**Ce que ça ne dit PAS**, et c'est la phrase des dix remesures précédentes : rien ici ne juge
`first_play_then_first_move`. Ce qui est mesuré est le **nombre de cartes jouables**, jamais une
stratégie. Et rien ici ne peut voir ce que la tranche **ouvre** — un Move qui crie — puisque aucune
carte du corpus n'écoute ce cri (`#move-completed-sans-auditeur`).

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Le cas 2 du grain d'un refus n'a plus aucun exemple — déménagé de `.agent/moteur.md`

<a id="le-cas-2-na-plus-dexemple"></a>
**⚠️ LE CAS 2 N'A PLUS AUCUN EXEMPLE DEPUIS LE 2026-08-25 (task-37), et la ligne est barrée plutôt
que retirée.** Son unique porteur était `move_completed` (453), qui a gagné son émetteur
(`GameEvent::MoveCompleted` `#le-cas-2`) : `EventProducer::OwnStandardMove`,
`RefusalCode::ListenerEventUnemitted`, `RiftboundMoveAction::assertMovable()` et le `continue` de
`RiftboundMoveView` sont partis **dans le même commit**, parce qu'un verdict et ce qui le paie ne se
retirent pas séparément.

Le paragraphe qui décrivait le mécanisme est gardé pour ce qu'il apprend :

> **Le cas 2 est le seul où une carte est jouable PARCE QU'une action lui est retirée.** Il a son
> code de refus nommé — `RefusalCode::ListenerEventUnemitted` —, posé à deux endroits qui lisent le
> même verdict : `RiftboundMoveView` n'offre pas le Move, `RiftboundMoveAction::assertMovable()` le
> refuse en nommant la carte et l'événement à qui contournerait la liste. Un siège CPU n'a rien à
> savoir : sa politique choisit dans la liste que l'offre construit.

**La DOCTRINE ne bouge pas d'un mot** — un refus se pose sur la plus petite action qui mentirait —
et le cas 2 reste une **issue possible** : le jour où un événement n'aura pour producteur qu'une
action discrétionnaire de son propre objet, il se réécrira. Ce qui a disparu est un exemple, pas une
règle, et `EventProducer` `#le-cas-2-est-vide` garde le raisonnement qui décidera du prochain.

**Ce que la dernière phrase du paragraphe promettait a été VÉRIFIÉ en le retirant** : la politique
CPU n'a pas eu une ligne à changer. Elle lit la même offre, l'offre a changé, et le siège bouge
désormais le marchand qu'il évitait — `GameSessionMoveCompletedTest` le constate sur une vraie
partie. C'est l'argument « la retenue est posée à l'offre et non chez chaque décideur » démontré par
sa levée plutôt que par sa pose.

### L'écran ne rend rien de neuf, et un toast perd son motif — déménagé de `.agent/plateau.md`

**La task-37 (2026-08-25) ne rend RIEN de neuf à l'écran, et elle RETIRE un toast.** L'émetteur
`move_completed` (453) fait disparaître le **cas 2** de `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`, donc le refus
`listener_event_unemitted` n'a plus de site — et c'était exactement celui dont la tranche 6 disait
qu'il « *a enfin sa voix, un toast, ce que la 5.5 avait laissé sans porte* ». Le toast reste, son
motif n'a plus d'occurrence. **Zéro ligne de JS, zéro ligne de CSS.**

Deux choses valent d'être retenues :

- **une unité de plus est saisissable, et l'écran l'apprend sans rien savoir** : le glissé de la
  tranche 6 lit l'offre, l'offre a changé, donc `Traveling Merchant` et les sept autres se
  déplacent. C'est la discipline « le JS rend et envoie, il ne décide rien » vérifiée par une
  **suppression** plutôt que par un ajout ;
- **une carte de MAIN de plus est grisée**, et elle porte son motif : les huit sortent de la liste
  jouable (`unplayable = {layer: not_executable, reason: unsupported_trigger, detail: role:none}`).
  C'est `#pourquoi-pas-jouable` qui s'applique, et le menu contextuel de la task-32 en fait
  désormais une entrée **grisée avec sa raison** plutôt qu'une absence — la première fois qu'un
  motif de refus né d'un émetteur se lit à l'écran sans qu'on ait rien écrit pour lui.
