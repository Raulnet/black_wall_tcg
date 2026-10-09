# Task 120 — le REPLACEMENT de la 370 : « *would die … instead* » — le point d'interception AVANT l'événement (370.1.c), pour la mort d'une unité

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 21 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-14, plan 18 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les trois ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-14,
« on suit les recommandations en A »).** Zéro JS/CSS. **Un schéma de partie monte, 1.48** : un
Replacement OPTIONNEL à coût pose une question au moment où une unité VA mourir, en dehors de toute
résolution — un arrêt d'un genre que le plateau ne porte pas.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `f716d8de`, 2026-09-14)

**La plus vieille famille sous un mot** : depuis le plan 9 (« *les Replacements (31)* »), tout
« *would … instead* » est refusé en bloc, `static:would_instead` (5, dont 3 partagées) ; la 90 a
nommé le Replacement RETARDÉ (`delayed:replacement`, 2), la 116 a séparé le « instead » de MONTANT
(qui n'en est pas un). Reste le vrai : **une unité qui VA mourir ne meurt pas**.

| Carte | Le texte | Ce qui remplace | Optionnel ? |
|---|---|---|---|
| `Zhonya's Hourglass` (ogn-077-298) | *The next time a friendly unit would die, kill this instead. Recall that unit exhausted.* | la mort de l'unité → la mort du gear + un Recall | **non** — un retardé `first` (390.3), la forme de la 90 |
| `Unlicensed Armory` (ogn-023-298, 114) | *Choose a friendly unit. The next time it dies this turn, you may pay [Fury] to recall it exhausted instead.* | idem, LIÉ à une unité | **oui**, à coût |
| `Altar of Blood` (unl-206-219) | *If a unit here would die during combat, its controller may pay [C][C][C] to heal it, exhaust it, and recall it instead.* | mort en COMBAT → heal + exhaust + recall | **oui**, à coût, par le CONTRÔLEUR de l'unité |
| `The Boss` (ogn-269-298, ogn-310-298, -star) | *When a buffed unit you control would die, you may pay [C] and exhaust me to spend its buff and recall it exhausted instead.* | mort d'une unité buffée → spend buff + recall | **oui**, à coût (une rune + exhaust) |

```
370.1.   Replacement Effects apply to any event or instruction that qualifies…
370.1.a. An event is the singular moment that results from a Game Action being performed…
370.1.b. When a Replacement Effect applies, it replaces the qualifying event with one or more
         Game Actions or events…
370.1.c. Replacement Effects are applied before any qualifying event has actually occurred.
370.2.   A Replacement Effect can only be applied once to an event…
371.2.   If the Replacement Effect says a player "may" apply… the player has the choice.
371.2.a. When an event the Replacement Effect could apply to occurs, the player who controls the
         Replacement Effect may choose to apply it to the event.
```

**Le seul site où une unité meurt est UN geste** : `Game/Action/Kill` (428), dont le docblock
distingue le Kill **actif** (428.1.a.1, une instruction, `EffectExecutor`) et **passif** (428.1.a.2,
les Lethal Damage constatés par la routine de fin de geste, 323.5). Un Replacement de mort
s'intercepte donc à UN endroit — c'est ce qui rend la 370.1.c écrivable.

## Ce qui existe, `fichier:ligne`

- `Game/Action/Kill.php:18-47` — le geste et ses deux causes ; `Game/Cleanup/` — la 323.5 ;
  `GameEvent::PermanentKilled` (crié par unité) ; `CleanupReport::$killed` ;
- `Boardgame::$delayedAbilities` (schéma 1.38, task-86/90) — `DelayedWindow`, `first`/`each`, la
  RECETTE (`EffectAddress`) ; le refus `delayed:replacement` (`RiftboundEffectCompiler`, task-90 :
  « *demande un point d'interception AVANT l'événement (370.1.c)* ») ; la grammaire enregistre le
  « instead » depuis 2.158 (ADR 0053) ;
- `Service/GameSetup/PassiveAbility.php:317` — `static:would_instead` refusé par la SORTE ;
  `EntryStateShape.php:38` — les Replacements d'entrée nommés à part ;
- les gestes du remplaçant : `Recall` (454-458), `Heal` (418), `Exhaust` (414), `SpendBuff`
  (702.2.b), `Kill` — tous écrits ; `CostResolver` et les `add:*` (444.2.c) pour un coût « pay
  [C] » hors résolution ;
- `SuspensionStage` (neuf arrêts, tous DANS une résolution ou un item Pending) ; `AwaitingKind`
  (neuf genres) ; `.agent/routing.md` — le tableau d'`awaiting.detail` ; la politique
  `declines_optional_costs` ;
- `docs/adr/0066`, `0067` — le modèle d'un ADR de schéma.

## Spécification — trois tranches, un commit chacune

### T1 — le point d'interception et le Replacement OBLIGATOIRE

1. **⚖️ n°1 — UN site, un registre relu** : **option A** — `Kill::perform()` (les deux causes)
   consulte AVANT de tuer un `DeathReplacements` qui RELIT (363, rien de stocké) les Replacements
   actifs sur l'unité qui va mourir : les passives `would_instead` des objets du Board (Altar of
   Blood « *a unit HERE* », The Boss « *a buffed unit you control* ») et les retardés
   `delayedAbilities` à `replacesEvent` (Zhonya's Hourglass, Unlicensed Armory), avec leur
   circonstance (« *during combat* » = `SourceIsInShowdown`/Combat, « *buffed* » =
   `TargetState::Buffed`, « *friendly* » = 740.1.a). La 370.2 : un seul Replacement par
   événement — le premier applicable dans l'ordre 370.3/371 ; s'il y en a plusieurs, le contrôleur
   choisit (370.2, une question de plus — **refusée par son nom** si zéro occupant, à mesurer).
   **Option B** — un `ActiveEffect` de sorte « replacement » posé sur l'unité : ce serait stocker
   ce qu'une passive relit, et la 90 a déjà rangé le retardé dans `delayedAbilities`.
2. **Le Replacement OBLIGATOIRE s'applique sans question** : Zhonya's Hourglass — l'événement est
   remplacé (370.1.b) par « kill Zhonya + recall l'unité exhausted » ; `permanent_killed` est crié
   pour Zhonya et JAMAIS pour l'unité (370.1.a.1 : « *the moment that results from a unit being
   killed* » n'a pas lieu), donc aucun Deathknell de l'unité ne part (808) et un « *when a friendly
   unit dies* » ne voit rien. Le retardé `first` quitte le plateau à l'application (390).
3. Tests : Zhonya sur le Board, une unité amie prend des dégâts létaux → Zhonya au Trash, l'unité
   à la Base exhausted, pas de Deathknell ; Zhonya et un Kill par instruction → idem ; deux morts
   simultanées → une seule remplacée (370.2 + `first`) ; une unité ENNEMIE qui meurt → rien.

### T2 — le Replacement OPTIONNEL à coût : l'arrêt (schéma 1.48)

4. **⚖️ n°2 — la question « *may pay … to … instead* » hors de toute résolution** : **option A** —
   un DIXIÈME arrêt, `SuspensionStage::Replacement` (schéma **1.48**, ADR 0069), porté par le
   plateau au moment où le Kill est suspendu : l'unité n'est pas encore morte (370.1.c), le geste
   attend la réponse du contrôleur du Replacement (371.2.a — pour Altar of Blood c'est le
   contrôleur de l'UNITÉ). L'attente est de genre `choice` avec la forme du `rescost:` de la 83
   (`{stepIndex?, source, cost{energy, power, paidWith?}}`), deux réponses `replace:accept:{instance}`
   / `replace:decline:{instance}`, le coût payé du pool ou par `paidWith` (`exhaust` de The Boss —
   357.2), **une question à réponse unique ne se pose pas** (un pool qui ne couvre pas → pas
   d'offre d'`accept`, décliner seul). Ce qui est stocké : l'unité qui allait mourir, le
   Replacement candidat (son adresse), la cause (active / passive — 428.1.a) pour reprendre le
   geste au bon site. **Option B** — réemployer `ResolutionCost` : il suspend un ITEM en résolution,
   or une mort passive (323.5) n'en a aucun.
5. **La politique CPU** est `declines_optional_costs` (le genre `choice`, la stance de la 83) — un
   siège CPU ne remplace jamais une mort à coût, et c'est l'aveu à publier (ADR 0065 : la décision
   viendra du plan de jeu).
6. **Le Cleanup** : une mort passive suspendue par un Replacement optionnel arrête le Cleanup
   (320 : « *Chain Items cannot be Finalized or Resolved* » — ici c'est le Cleanup lui-même qui
   attend) ; la 322 (point fixe) reprend après la réponse. Vérifier que `Cleanup` sait rendre la
   main au milieu de la 323.5 et reprendre — sinon **T2 s'arrête là et le dit** : c'est la
   difficulté réelle de cette task, et un `ARRÊTE` vaut mieux qu'un Cleanup qui ment.
7. Tests : The Boss avec une unité buffée qui meurt → question posée, `accept` (rune + exhaust)
   → le buff dépensé, l'unité à la Base exhausted, The Boss exhausted, pas de mort ; `decline` → la
   mort a lieu ; Altar of Blood hors Combat → rien ; un siège CPU décline ; la projection sert le
   `detail` aux deux sièges (la mort d'une unité est publique) ; relecture 1.47 → aucun arrêt.

### T3 — la mesure

8. `make effects-coverage` avant/après (référence **85/481/614**), la somme close des SIX (les 5
   `would_instead` + Unlicensed Armory), le backlog ; **deux paires CPU**, 30 parties, graines
   1..30, `php -d memory_limit=4G` : Lux/Garen (référence **14-16, 17 226 pas**) et une paire qui
   porte The Boss, Zhonya's Hourglass ou Altar of Blood. 0 gel. Le compte de morts remplacées /
   déclinées.
9. Documentation : ce dossier ; ADR 0069 ; `.agent/database.md` (1.48) ; `.agent/routing.md` (la
   dixième ligne d'`awaiting.detail`) ; `.agent/moteur.md` — « *les Replacements de la 370 sont
   dehors, nommés* » réécrit au présent, le tableau des genres (`choice` gagne une source) ;
   `make adr-index` ; `make measures-index`.

## Hors périmètre — nommé

- **les autres événements remplacés** : « *would be dealt damage* » (Lotus Trap, Ki Barrier,
  Unyielding Spirit — 437 Prevent est un « *Delayed Replacement Effect* », 437.7), « *if you would
  play a token* » (Zilean), un Combat qui finit en égalité (Symbol of the Solari) — chacun son site
  d'interception, chacun sa task ; celle-ci n'écrit que la MORT ;
- **`replacement:entered_board`** (« *I enter ready if…* ») : ce n'est pas la 370 mais l'état
  d'entrée (359.2.c) à condition — task-122 ;
- **Replace (438)**, Green Father : une Game Action à part (créer un token à la place d'un lieu).

---

## Tranche 2 — ARRÊTÉE (2026-09-15), et le ⚖️ n°3 avait prévu l'arrêt

> « *Vérifier que `Cleanup` sait rendre la main au milieu de la 323.5 et reprendre — sinon **T2
> s'arrête là et le dit** : c'est la difficulté réelle de cette task, et un `ARRÊTE` vaut mieux
> qu'un Cleanup qui ment.* »

**Il ne sait pas, et ce n'est pas un manque de câblage : c'est la pile de continuations que
`.agent/moteur.md` nomme comme non écrite depuis la task-04.** Trois constats, chacun vérifié au
code plutôt que supposé.

### 1. Un Cleanup n'est pas un pas du moteur — il est appelé DEPUIS le milieu d'un pas

`Cleanup::becomesOutstanding()` et `invokeSpecial()` sont invoqués **synchroniquement depuis 30
sites** (`PlayCard` ×15, `CombatProcess` ×4, `AddAbilities` ×4, `StandardMove`, `ExpireTurn`,
`RiftboundTurnEngine`), et aucun n'est un point d'entrée du moteur : ce sont des lignes au milieu
de méthodes que `RiftboundAdvanceSession::performEngineStep()` appelle en entier. Suspendre le
Cleanup demanderait que **chacun de ces 30 appelants** sache rendre la main et reprendre là où il
en était.

### 2. Le cas qui le montre est celui qui compte — `CombatProcess::resolveCombat()`

C'est **le** chemin par lequel des Lethal Damage arrivent, donc le chemin de `Altar of Blood`
(« *would die **during combat*** ») et de `The Boss`. Il fait, dans un seul pas de moteur :

```
466.1  $this->cleanup->invokeSpecial($game, SpecialCleanup::Combat);   // 323.5 est ICI
466.3  $this->announceCombatResult(...);      // lit les unités restantes
466.5  $this->establishControl(...);          // les lit aussi
466.7  $this->announceCombatEnd(...); $this->clearDesignations(...);
```

Un arrêt au milieu de la 323.5 devrait reprendre **entre** la 466.1 et la 466.3, sur un objet que
rien ne stocke : la position d'un pas de moteur dans sa propre méthode. `SuspendedResolution` ne
peut pas la porter — il est clefé sur l'`instanceId` d'un **Chain Item** (419.3), et une mort
passive n'en a aucun, ce que le ⚖️ n°2 avait vu (« *option B — réemployer `ResolutionCost` : il
suspend un ITEM en résolution, or une mort passive (323.5) n'en a aucun* »).

### 3. Le contournement « différer la mort et répondre plus tard » FAIT MENTIR le Cleanup

La forme qui évite la pile de continuations serait : poser la question, **sauter** cette unité,
laisser le Cleanup finir, répondre plus tard, puis rejouer un Cleanup. Elle est refusée par une
mesure et non par un goût — dans `resolveCombat()`, le **3c de la 466.1.a.1 efface les dégâts du
plateau entier dans le même passage**. L'unité survivrait donc **gratuitement**, sans que personne
ait payé ; et un `decline` arrivant après coup devrait tuer une unité dont la mort aurait dû
changer le Combat Result (466.3) et le contrôle (466.5), tous deux déjà calculés. C'est exactement
« un Cleanup qui ment ».

### Ce que la T2 livre donc, et ce qu'elle ne livre pas

| | État |
|---|---|
| `SuspensionStage::Replacement`, le dixième arrêt | **non écrit** |
| le schéma de partie **1.48** | **NE MONTE PAS** — rien n'est stocké, la 1.47 reste la dernière |
| l'**ADR 0069** | **non écrit** — un ADR de schéma sans schéma serait un ADR sur rien |
| la projection, le journal, la politique CPU | **rien** — il n'y a aucune attente à servir |
| les quatre cartes optionnelles | refusées **par leur nom**, `would_instead:die:optional` |

**Le refus est la livraison de cette tranche**, et il est plus précis qu'avant : `The Boss` ×3 et
`Altar of Blood` sortaient de `static:would_instead`, un mot qui recouvrait cinq cartes et deux
chantiers ; elles portent maintenant le nom du seul travail qui les ouvrirait. Les accepter en
appliquant **toujours** le Replacement ferait payer un coût que personne n'a accepté ; les accepter
en ne l'appliquant **jamais** rendrait la carte jouable en promettant un texte inerte — les deux
sont ce que `#grain-action` appelle « silencieusement faux ».

**Ce qui la débloquerait** est nommé plutôt que laissé ouvert : une **pile de continuations** pour
les pas du moteur, c'est-à-dire de quoi reprendre un pas au milieu de lui-même. C'est une task à
part, avec son schéma, et elle débloquerait du même coup le `play:spell` de la 419.3 (⚖️ n°1 de la
task-88), qui bute sur exactement la même chose.

### ⚠️ Et une carte de la T2 porte un TROU DE GRAMMAIRE derrière son refus

`Altar of Blood` (unl-206-219) imprime « *If a unit **here** would die **during combat**…* » et son
artefact ne porte **ni** l'un **ni** l'autre : `subject.filter` n'a pas de Location et le nœud a
`scope: null` / `condition: null`. Si la question de la 371.2 existait demain, l'accepter telle
quelle remplacerait la mort de **n'importe quelle** unité, **à tout moment** — c'est-à-dire PLUS
que la carte, le sens non sûr que ce dépôt refuse. Le refus `:optional` la couvre aujourd'hui par
accident ; le jour où la pile de continuations existera, il faudra **d'abord** que la grammaire
enregistre ces deux clauses.

---

## Mesures

<a id="couverture-120"></a>
### La couverture des effets, avant et après

`make effects-coverage`, corpus de 1 180 cartes, rejouée sur le même arbre.

| | jouables avec effet | exécutables sans effet | refusées | déclencheurs inertes |
|---|---|---|---|---|
| avant (`d6f25e8d`) | 85 | 481 | 614 | 4 |
| après (T1) | 85 | **482** | **613** | 4 |

**Une carte entre, et c'est `Zhonya's Hourglass`** (ogn-077-298). Elle entre du côté *exécutable
sans effet* et non *jouable avec effet*, ce qui est exact : un Replacement n'est pas un effet que
la résolution exécute, c'est une passive que le point d'interception relit (363).

<a id="somme-close-120"></a>
### La somme close — les SEPT Replacements de MORT, carte par carte

Le cadrage en annonçait **six** (« les 5 `would_instead` + `Unlicensed Armory` ») ; le corpus en
porte **sept**, et le compte du cadrage était celui des **premiers refus** et non celui des cartes.
Écart nommé plutôt que corrigé en silence.

| Carte | `cardId` | Verdict après T1 | Pourquoi |
|---|---|---|---|
| `Zhonya's Hourglass` | ogn-077-298 | **LUE** | obligatoire, « *kill this instead. Recall that unit exhausted.* » |
| `The Boss` | ogn-269-298 | `would_instead:die:optional` | 371.2 — la question de la T2 |
| `The Boss` | ogn-310-298 | `would_instead:die:optional` | idem |
| `The Boss` | ogn-310-star-298 | `would_instead:die:optional` | idem |
| `Altar of Blood` | unl-206-219 | `would_instead:die:optional` | idem, **plus** un trou de grammaire (`#tranche-2`) |
| `Soraka, Wanderer` ×3 | sfd-173-221, sfd-239-221, sfd-239-star-221 | `unsupported_keyword:backline` | refusée **plus haut** : le Replacement n'est jamais atteint |

Les **trois** Replacements RETARDÉS (390.3) gardent leur refus `delayed:replacement`, hors
périmètre de cette task : `Highlander` (ogs-020-024), `Tactical Retreat` (unl-175-219),
`Unlicensed Armory` (ogn-023-298). Le cadrage en comptait **deux** — un second écart de compte,
et `DelayedAbilityShape` `#le-instead` en nommait déjà trois depuis la task-90.

`Counter Strike` (sfd-194-221) écrit un `would_instead` sur `be_dealt_damage` (437) : hors
périmètre par le cadrage, et il garde son refus sous `unsupported_node: would_instead`.

**Le motif `static:would_instead` (5 cartes) a DISPARU** de la couverture — il est remplacé par
`would_instead:die:optional` (4), qui nomme un chantier au lieu d'une famille.

<a id="cpu-120"></a>
### Les deux paires CPU — et ZÉRO mort remplacée, ce qui est le résultat

`riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`, `deck_plan` des
deux côtés.

| Paire | Score | Pas | Terminées | Gels | `kill` résolus | morts REMPLACÉES | DÉCLINÉES |
|---|---|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | **14-16** | **17 226** | 30/30 | **0** | 53 | **0** | — |
| `Ambessa Fox And Wolf` / `Vi Champion Deck` | **18-12** | **13 779** | 30/30 | **0** | 18 | **0** | — |

**La paire de référence est IDENTIQUE à la 119** — 14-16 et 17 226 pas, au pas près : le point
d'interception est consulté à chaque mort et ne change rien tant qu'aucun Replacement n'est
applicable, ce qui est exactement ce qu'on lui demande.

**« Déclinées » n'a pas de colonne mesurable**, et ce n'est pas un oubli : décliner demande une
question, que la T2 a arrêtée. La colonne existe pour dire qu'elle est vide **pour cette raison-là**.

**Relu du journal et des snapshots** : `0` occurrence de `replaced` sur **31 065 snapshots** et
**16 847 lignes de `session_decisions`** — les 60 parties réunies.

<a id="aucun-deck-ne-joue-lentrante"></a>
### ⚠️ AUCUN DECK DU CORPUS NE JOUE L'ENTRANTE, et c'est une mesure

La règle du plan 18 demande « *une paire CPU qui JOUE une entrante* ». Elle **ne peut pas être
satisfaite** ici, et le fait est vérifié sur les 37 listes :

| Carte | Decks qui la portent |
|---|---|
| `Zhonya's Hourglass` (la seule entrante) | **0 / 37** |
| `The Boss` | **0 / 37** |
| `Altar of Blood` | **0 / 37** |
| `Tactical Retreat` | 2 (`Ambessa Fox And Wolf`, `Vi Champion Deck`) — **refusée** (390.3) |
| `Highlander` | 1 (`Yi Proving Grounds`) — **refusée** |
| `Unlicensed Armory` | 1 (`Endless Jinx`) — **refusée** |

La seconde paire est donc celle qui porte la **famille** — deux listes à `Tactical Retreat` — et
non celle qui joue l'entrante, qui n'existe pas. C'est la stance de la task-90 (« *aucune partie du
corpus n'en pose un* ») : le chiffre publié est zéro, et il est mesuré.

<a id="le-reglement-cite-lhourglass"></a>
### ⚠️ Le règlement cite `Zhonya's Hourglass` — et PAS avec le texte du corpus

La 370.1.a.1 donne son exemple mot pour mot : « *Zhonya's Hourglass reads in part "If a friendly
unit would die, kill this instead. **Heal that unit**, exhaust it, and recall it."* » Le corpus, lui,
imprime « *The next time a friendly unit would die, kill this instead. **Recall that unit
exhausted.*** » — **deux textes différents**, dont un seul est joué.

C'est **le corpus qui fait foi** ici, comme partout dans ce dépôt : l'artefact est dérivé de la
carte imprimée, et le règlement paraphrase une révision de la carte qui n'est pas celle du set
chargé. La conséquence est observable, et elle est testée : sans « *heal it* », l'unité revient à la
Base **avec ses Lethal Damage marqués** (454 n'efface rien, 458 le dit) et meurt au passage suivant
de la 322 — sauf dans un **Combat Cleanup**, dont le 3c (466.1.a.1) efface les dégâts du plateau
entier dans le même passage. C'est-à-dire : la carte sauve une unité d'une mort en **combat**, et
d'une mort par instruction, mais pas d'un ménage ordinaire. Le corpus écrit « *heal it* » sur les
trois cartes qui veulent réellement sauver l'unité (`Soraka, Wanderer`, `Altar of Blood`,
`Tactical Retreat`) et l'omet sur celle-ci.

**La CASCADE de la 370.2 est gratuite, et son exemple est aussi `Zhonya's Hourglass`** : deux copies
sur un plateau appliquent chacune son Replacement **une fois** — la première tue sa source, ce qui
est une mort, donc un nouvel événement auquel la seconde s'applique. `Kill::byInstruction()` repasse
par le même point d'interception, donc rien n'a été écrit pour ça. Aucun occupant du corpus en
revanche : une seule carte de cette famille compile.

---

## Journal des .agent

**`.agent/moteur.md`** — deux endroits, et un seul ajout de doctrine :

- la phrase de la task-85 « *Les **vrais** Replacements de la 370 (« would … instead ») sont
  dehors, nommés* » est **réécrite au présent** : ils ont leur lecteur, et ce qu'il ne lit pas est
  dehors, nommé ;
- une entrée `#un-replacement-de-mort` sous « Ce que l'OFFRE porte » : le point d'interception
  unique, le registre relu, la 370.1.a.1 (ce qui ne part pas), les cinq verbes exécutés hors
  `EffectExecutor`, `Recall` comme Game Action, et **l'arrêt de la T2** avec ce qui le
  débloquerait ;
- une phrase sous « Ce que le Cleanup constate » : une mort remplacée n'entre dans aucune des
  quatorze sous-étapes, et `CleanupReport::$replaced` la publie.

**`.agent/routing.md`** — **AUCUNE ligne**, et c'est la conséquence de l'arrêt : la dixième source
d'`awaiting.detail` que le cadrage annonçait n'existe pas, puisqu'il n'y a aucune attente à servir.
Écrire la ligne aurait décrit un payload que rien ne produit.

**`.agent/database.md`** — **AUCUNE ligne** : le schéma de partie ne monte pas (rien n'est stocké,
`DeathReplacement` `#rien-nest-stocke`), donc la **1.47** reste la dernière et il n'y a pas de 1.48
à documenter. L'**ADR 0069** n'est pas écrit pour la même raison — un ADR de schéma sans schéma
serait un ADR sur rien.

**La table des genres d'attente ne bouge pas** : `choice` gagnerait une source avec l'arrêt de la
T2, pas avant.

Index régénérés : `make adr-index` (69 ADR, inchangé), `make measures-index` (175 ancres, 0
orpheline), `make check-anchors` (1 293 références, 0 cassée), `make rules-index GAME=riftbound`
puis `make rules-check` — le recensement passe de 32 168 à **32 432** citations, et les **130
citations vers un numéro inexistant ne bougent pas** : chaque numéro cité par cette tranche existe.
