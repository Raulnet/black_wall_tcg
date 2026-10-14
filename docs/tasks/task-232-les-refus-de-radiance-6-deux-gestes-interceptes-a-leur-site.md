# Task 232 — Les refus de Radiance (6/6) : deux gestes interceptés à leur site

**Cadrée le 2026-10-14** avec la [task-230](task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md#plan-34) (troisième
et dernière du **plan 34**), sur le relevé de l'import `93ceb72e` (**267 / 1131 / 11**, **RAD 34 · 174 · 11**) ; **le relevé
d'entrée se refait au lancement**, sur ce que la 231 aura rendu (attendu : RAD à 4 refusées). Numérotation **RUP5** partout. Les
numéros libres après la 231 : **ADR 0155, schéma d'état 1.107 si la 231 ne l'a pas pris, sinon 1.108 (la 230 a pris 1.106), CardAst 2.194** — cette task attend un **CardAst 2.194**
(un verbe actif d'épuisement en déclencheur avec un seuil d'acte ; un `would_instead` sur le Channel à montant relatif et
état mixte) et, **au plus**, un schéma à UNE clef (`#schema-232` : une action de Move à plusieurs instances, si le ⚖️ n°1
est en A et qu'aucune forme d'identifiant d'action ne la porte) ; l'ADR 0155 les porte. **Les trois ⚖️ sont TRANCHÉS**
(Raulnet, 2026-10-15, pendant la 231 — `#arbitrages-232`) : n°1 **A** (la 144.3 s'écrit ICI, la task peut doubler), n°2 **C
précisé** (accepter, sauf si la pioche ferait un Burn Out), n°3 **A**.

Règles des plans 29 à 34 inchangées (code générique, relevé d'entrée, refus nommés, ADR 0065, zéro JS, Lux / Garen graine par
graine, playbooks en dernière tranche, aucun schéma non nommé d'avance).

## La règle (ce que les trois cartes demandent, par numéro)

```
415.1.       Exhausting is an action that marks a non-spell Game Object on the board as "spent."
415.3.a.     Most Exhaust actions will be costs for Activated Abilities or Discretionary Actions. Example: A unit's
             Standard Move exhausts the unit as a cost.
144.3.       Players may perform multiple Units' standard move simultaneously. This is treated as one game action
             performed on multiple Units.
144.3.a.     When a Move like this is declared by a player, the units' Destination must be the same.
144.3.b.     When a Move like this is declared by a player, the Origins do not need to be the same.
144.3.c.     The Costs of Exhausting the Units are also paid Simultaneously.
370.1.a.2.   An event can occur simultaneously with other events only when those events are all the result of the
             same Game Action or change in state occurring.
383.3.e.     Some Triggered Abilities will trigger "once each turn," or "N times each turn."
383.3.e.1.   Such a Triggered Ability will only be performed the specified number of times each turn.
383.3.e.2.   If the Triggered Ability says "you may" or "they may" as the first part of its effect, its controller has
             the choice of whether or not it is performed.
383.3.e.2.a. During finalization of the Triggered Ability, the player who controls the Triggered Ability may choose to
             perform it.
383.3.e.2.b. If they do not, it is removed from the chain.
414.         Draw.
431.1.       Channeling is the action of taking one or more Runes from the top of a player's Rune Deck and putting
             them on the board.
431.2.       The Game Effect that instructs a player to channel 1 or more runes may specify the conditions or
             circumstances under which those runes enter the board.
431.2.a.     By default, runes are channeled readied.
431.3.       If there aren't sufficient runes in the Rune Deck, channel as many as possible.
431.4.a.     A player Channels two Runes during the Channel Phase on their turn.
431.4.b.     Players may also Channel runes when Game Effects direct them to do so.
315.3.b.     1. The Turn Player channels 2 runes from their Rune Deck.
369.1.       A Replacement Effect can usually be identified by the presence of the terms "as," "would," or "instead."
370.1.c.     Replacement Effects are applied before any qualifying event has actually occurred.
370.2.       A Replacement Effect can only be applied once to an event […].
831.1.d.     Disarm is functionally short for "When I attack, give an enemy unit here -X [M] this turn."
```

## Le fait, relu (main `93ceb72e`)

<a id="seraphine"></a>
**`Seraphine, Inspiring` (rad-065-167, rad-065a-167)** — `unsupported_ability` · `unresolved`. « *[Disarm 2] / Once each turn,
when you exhaust three or more friendly units at the same time, you may draw 1.* » `[Disarm 2]` compile (831, task-223). La
seconde capacité est `unresolved` : « *trigger clause: unknown_verb* » — le verbe ACTIF « *you exhaust* ». **Existe** : le fait
d'épuisement, `GameEvent::UnitExhausted`, crié par `Exhaust::apply()` sur la seule transition (`#la-transition-seule`), siège =
contrôleur de l'objet, depuis tous les sites (`StandardMove`, `PlayCard` ×4, `EffectExecutor`, `Kill` ×3 ;
`16-…md#lepuisement-crie`) ; le vocabulaire PASSIF (`TriggerVerbMap::PHRASES` « *become exhaust* », « *is exhaust* » →
`unit_exhausted` : Riven Broken Blade, Resplendent Rostrum, Seraphine Not Alone rad-138, Strigian Oracle, Riven Deserter
rad-114 « *When another friendly unit becomes exhausted* ») ; **le déclencheur de GROUPE** (task-227 : `TriggerListener::$group`
`#un-sujet-de-groupe`, `namesAGroup()` qui exige `at_least` ET `amount 1`, `EmittedEvent::$act` `#un-acte`, `Boardgame::newAct()`
appelé par le seul Cleanup, `17-…md#les-objets-du-fait`) ; **l'acte « *N or more* »** existe pour la pioche seule
(`TriggerClauseParser` restriction de sujet `act`, `drawActOf()` → `DrawActOfAtLeast` qui lit `EventFact::ActSize` ; tout autre
événement lève `UnsupportedTriggerRestriction 'act'`) ; « *once each turn* » sur une déclenchée (`TriggerListener::$perTurn`,
`triggerUsesPerTurn()`, `16-…md#n-fois-par-tour`). **Manque** : la grammaire — le verbe actif « *you exhaust* » (acteur = le
contrôleur) absent de `TriggerVerbMap::SINGLE_VERBS` (le modèle est `'stun'`, Radiant Dawn), « *three or more friendly units* »
et « *at the same time* » = un seuil d'acte ≥ 3 (CardAst 2.194) ; le compilateur — `namesAGroup` n'accepte que `at_least 1`, la
restriction `act` n'accepte que `draw`, et **un second refus attend derrière** : « *once each turn … you may draw 1* » tombe sur
`use_restriction:optional` (383.3.e.2 : décliner ne consomme pas l'usage — le registre note au DÉPART, ⚖️ n°2) ; le moteur —
**aucun site d'épuisement multiple ne déclare d'acte** : le Standard Move de plusieurs unités (144.3) n'est pas offert
(`StandardMove` `#ecarte` depuis la task-02, nommé encore par Gravity Field ⚖️ n°3), les coûts « *exhaust N friendly units* » et
les effets « *exhaust all* » épuisent une unité à la fois sans acte, et `unit_exhausted` ne porte pas de taille d'acte
(`ActSize`). **Ce que la carte attend vraiment, c'est la 144.3** : « *three or more friendly units at the same time* » est, en
jeu réel, l'attaque groupée — déplacer trois unités d'un coup paie trois épuisements simultanément (144.3.c, 370.1.a.2). Sans
elle, Seraphine ne se déclenche que par un coût ou un effet qui épuise trois unités en un acte, ce que le corpus porte
rarement : c'est le ⚖️ n°1, et il décide de la taille de la task.

<a id="seraphic-wyvern"></a>
**`Seraphic Wyvern` (rad-092-167)** — `unsupported_ability` · `unresolved`. « *If you would channel runes, channel that many runes
plus 1 exhausted rune instead.* » La grammaire tombe sur le repli de `ReplacementAbilityParser` (l.167) : aucune des formes
`tryParseWould…Instead` (ready/exhausted, trash, score, reveal, token) ne vise « *would channel* ». **Existe** :
`ProcedureReplacementShape` (task-195) et l'enum `ReplacedProcedure` — `ChannelRunes` remplace le NOMBRE de la Channel Phase
seulement (315.3.b, `Sandstone Chimera`), `ScoreFromConquerOrHold` (`Otterpus`), `DrawPhase` ; le site
`ProcedureReplacements::channelCount()` (`#channeler-moins`) prend le `min` et n'additionne pas ; l'appel
`RiftboundTurnEngine::channelPhase()`, la 487.7 dans `Boardgame::runesToChannel()` ; **le geste unique du Channel** :
`Channel::fromRuneDeck(Player, int $count, bool $exhausted)`, appelé par la phase ET par `EffectExecutor`
(`ExecutableEffect::Channel`, `#letat-dentree-dune-rune`) ; `ShortfallInstruction` (`#le-manque-dun-channel`, 431.3). **Manque** :
la grammaire — un `would_instead` sur un événement « *channel* » du contrôleur, à montant RELATIF (« *that many* » + 1) et à
état d'entrée MIXTE (N dans leur état d'origine, plus 1 épuisée ; CardAst 2.194) ; le compilateur —
`ProcedureReplacementShape` ne lit qu'un montant constant (`refuse('amount')`) et la seule Channel Phase ; le moteur — le
remplacement doit valoir pour TOUT Channel du contrôleur (431.4.a ET 431.4.b : la phase et les effets, ⚖️ n°3),
`Channel::fromRuneDeck()` n'a ni `Boardgame` ni point d'interception, `channelCount()` fait un `min`, et « *+1 exhausted* »
ne passe par aucun paramètre existant (`$exhausted` s'applique au lot entier). Avec une seule rune au Rune Deck (431.3), le
lot est tronqué : laquelle est épuisée (⚖️ n°3).

<a id="ce-qui-est-partage-232"></a>
**Ce qui est partagé.** Deux GESTES du moteur, `Exhaust::apply()` et `Channel::fromRuneDeck()`, qui ne savent rien du contexte
où ils s'exécutent : le premier ne dit pas combien d'objets le même acte épuise, le second ne demande à personne s'il doit
être remplacé. La task les intercepte à leur SITE — la stance de `ZoneTransfer::into()` `#vers-le-trash` (task-202 : six sites,
un point de passage, un Replacement lu en un seul endroit) : tout épuisement passe par un acte qui se compte, tout Channel passe
par un point où un Replacement le relit (370.1.c, 370.2).

<a id="schema-232"></a>
**Le schéma, nommé d'avance — une clef au plus.** Si le ⚖️ n°1 est en A, le Standard Move simultané est UNE action à plusieurs
instances (144.3) : son identifiant d'action (`move:{instance}:{destination}` aujourd'hui) doit porter plusieurs instances — un
identifiant est un contrat de `legalActions`, pas un champ du payload, donc rien ne monte s'il reste une chaîne que l'offre
compose et que le siège renvoie ; la taille d'acte voyage dans le fait (`EventFact::ActSize`, déjà écrite pour la pioche) ;
l'usage « once each turn » inscrit à l'ACCEPTATION passe par `usedAbilities` (1.69). La clef ne monterait que si une question
(un « *you may* » posé à un humain entre le cri et la finalisation) doit mémoriser la taille de l'acte qu'elle attend — à dire
au relevé d'entrée. Le Channel remplacé se dérive de l'artefact (363), rien n'est stocké.

## Tranches

- **T1 — l'acte d'épuisement.** Moteur : `Exhaust::apply()` porte la taille de l'acte dans le fait (`ActSize`) ; chaque site qui
  épuise PLUSIEURS objets en une Game Action (un coût « *exhaust N* », un effet `each`, le Move simultané de T2) déclare un acte
  (`Boardgame::newAct()`, aujourd'hui le seul Cleanup) et les cris portent la même taille ; un épuisement seul vaut un acte de 1.
  Compilateur : la restriction `act` accepte `unit_exhausted` à côté de `draw` (`DrawActOfAtLeast` → une forme générique
  `ActOfAtLeast`), `namesAGroup()` accepte `at_least N`. Grammaire : « *when you exhaust N or more friendly units at the same
  time* » (verbe actif, acteur = contrôleur, seuil ; CardAst 2.194). Tests : un coût qui épuise trois unités amies → un cri
  d'acte 3 ; deux coûts successifs de un → deux actes de 1, pas de déclenchement ; « *exhaust all enemy units* » → l'acte est
  celui de l'ADVERSAIRE (« *you exhaust* » = le siège qui agit, pas le contrôleur des objets — à relire au test : qui est
  « *you* » quand un effet ennemi épuise mes unités, 383.2 / 190.6 ; nommé dans le docblock).
- **T2 — le Move simultané (144.3), si ⚖️ n°1 en A.** Moteur : `StandardMove::destinations()` offre, pour chaque destination
  légale, l'action à PLUSIEURS instances prêtes (même destination 144.3.a, origines libres 144.3.b) ; `perform()` paie les
  épuisements en UN acte (144.3.c) puis déplace ; un seul cri de Move par unité, un seul acte ; Gravity Field taxe l'action
  UNE fois (« *one or more units* », 229 ⚖️ n°3 : l'option groupée que la 144.3 devait rendre), Mageseeker Investigator
  (`perUnitBeyondFirst`) devient exécutable — **relevé de sortie à publier** ; `RiftboundMoveView::of()` sert l'action groupée
  (`plateau.md` : l'écran ne sait pas encore sélectionner plusieurs unités pour un Move ; zéro JS) ; le CPU ne la choisit pas
  (aveu nommé, ADR 0065 : les politiques existantes composent des Moves d'une unité). Tests : trois unités prêtes → l'action
  groupée offerte, payée, trois Moves, un acte de 3, Seraphine pioche ; Gravity Field payé une fois ; Mageseeker payé pour
  deux au-delà de la première ; une unité épuisée parmi les trois → l'action groupée ne l'inclut pas ; Contested (452) une
  fois ; Lux / Garen identique (le CPU ne la choisit pas).
- **T3 — « once each turn … you may » : l'usage à l'acceptation.** Compilateur : le refus `use_restriction:optional` devient un
  mécanisme — l'usage du tour s'inscrit quand la déclenchée est ACCEPTÉE à la finalisation (383.3.e.2.a), et un refus ne
  l'inscrit pas (383.3.e.2.b) ; le registre (`TurnLedger`) sert au cri pour ne plus crier après le compte. Moteur : la question
  « *you may* » existe (`#le-you-may-en-tete`, 383.3.a) ; CPU : accepte (un Draw sans coût, ⚖️ n°2). Tests : deux actes de 3 dans
  le tour → une pioche ; déclinée au premier → le second repose la question ; tour suivant → à nouveau.
- **T4 — Seraphic Wyvern : le Channel remplacé partout.** Grammaire : « *If you would channel runes, channel that many runes
  plus 1 exhausted rune instead* » → `would_instead` sur `channel` (contrôleur), montant `that_many + 1`, état mixte (CardAst
  2.194). Compilateur : `ProcedureReplacementShape` lit un montant relatif et un état d'entrée par rune ; le Replacement vise
  le GESTE (`Channel`) et non la seule phase. Moteur : un point d'interception dans `Channel::fromRuneDeck()` (ou le site unique
  qui l'appelle), relu avant le geste (370.1.c), une fois par Channel (370.2) ; `channelCount()` additionne ce qu'un Replacement
  ajoute et garde le `min` de ce qu'un autre retranche (Sandstone Chimera + Seraphic Wyvern : 2 → 1 → +1 = 2, dont une
  épuisée — ordre 372, le contrôleur décide ; nommé au test) ; la rune de plus entre épuisée (431.2), les autres dans leur état
  (431.2.a) ; Rune Deck court → autant que possible (431.3), la rune épuisée est la dernière du lot (⚖️ n°3) ; vaut pour la
  phase ET les effets (⚖️ n°3) ; un Channel ADVERSE n'est pas remplacé (« *you* »). Tests : Channel Phase → 3 runes dont 1
  épuisée ; un effet « *channel 1 rune* » → 2 dont 1 épuisée ; Rune Deck à 1 → 1 épuisée ; Seraphic Wyvern mort → 2 ; avec
  Sandstone Chimera ; Lux / Garen identique.
- **T5 — docblocks et écran.** `Exhaust` `#un-acte`, `StandardMove` `#ecarte` (la 144.3 n'est PLUS écartée si A, et la ligne
  dit ce qu'elle a coûté : Seraphine, Gravity Field, Mageseeker), `ProcedureReplacements` `#channeler-moins` récrit
  (`#channeler-plus`), `Channel` `#le-point-dinterception` ; `plateau.md` : le Move groupé à l'écran, une rune qui entre épuisée
  pendant la Channel Phase. Zéro ligne de JS.
- **T6 — mesure et documentation** : batterie habituelle, couverture attendue **RAD à 1 refusée (Neeko, task-221)** si les trois
  entrent, les cinq autres Sets à 0 — plus `Mageseeker Investigator` si T2 (un refus de MOINS hors RAD, à publier), Lux /
  Garen graine par graine, playbooks, CardAst 2.194, ADR 0155, schéma s'il monte, ancres moteur et les trois index. Diff de
  corpus attendu : les trois cartes, plus les cartes à « *N or more* » si la forme générique d'acte bouge leur artefact (à nommer).

<a id="arbitrages-232"></a>
## ⚖️ — les trois tranchés (Raulnet, 2026-10-15)

**⚖️ n°1 — écrire la 144.3 (le Standard Move simultané) dans cette task ?** **A** — oui : c'est ce qui fait exister Seraphine en
jeu (l'attaque groupée épuise trois unités en un acte, 144.3.c), le chantier que `StandardMove` `#ecarte` nomme depuis la
task-02, et il débloque `Mageseeker Investigator` et l'option groupée moins chère de Gravity Field (229 ⚖️ n°3) ; coût : la task
peut DOUBLER (une action à plusieurs instances, l'offre, le paiement, l'écran consigné, le CPU qui ne la choisit pas). **B** —
non : l'acte d'épuisement se compte sur les sites existants (coûts « *exhaust N* », effets `each`), Seraphine ne se déclenche
que par eux — moins que la carte, nommé ; la 144.3 reste dans `#ecarte` avec un troisième nom dessus. **Recommandation A** : la
règle du plan est de dépiler chaque carte sans en écarter une parce que moins rentable, et B livre une Seraphine qui ne pioche
presque jamais ; mais c'est la plus grosse pièce du plan 34, et Raulnet décide si elle tient ici ou dans une task à part
(« 232 bis »), auquel cas la 232 livre T1, T3, T4 et nomme B.
**Tranché A** (Raulnet, 2026-10-15) : la 144.3 s'écrit dans cette task, qui peut doubler ; pas de « 232 bis ».

**⚖️ n°2 — ce que le CPU répond au « *you may draw 1* » (ADR 0065).** **A** — il accepte toujours : un Draw sans coût ne se pèse
pas (414), et c'est la forme de `AppliesOptionalEntryStatePolicy` (« appliquer, toujours »). **B** — il décline toujours (l'aveu
nu). **Recommandation A** : la seule qui fasse jouer la carte, et aucun calcul n'est engagé.
**Tranché C, précisé** (Raulnet, 2026-10-15 : « *il peut accepter sauf si ça déclenche un burnout et qu'il peut jouer une
carte qui recycle* », puis, sur le cas du deck vide sans recycleur : « *il décline* ») : le CPU **accepte, sauf si la pioche
ferait un Burn Out** — le Main Deck est vide au moment de la réponse (414.4.b, 432 : un point à l'adversaire, la trash
recyclée, puis la pioche se termine). Un point donné contre une carte n'est jamais accepté en silence. La carte qui recycle
(`fills:recycle:self`, 55 au corpus) n'est **pas** une condition du refus : c'est ce que le CPU joue ensuite pour remplir
son deck, et cela relève de sa politique de jeu, pas de cette réponse. Politique nommée (`decided_by`), générique à tout
« *you may draw N* » optionnel, pas à Seraphine : son nom et son site se nomment au relevé d'entrée, à côté de
`AppliesOptionalEntryStatePolicy`. Mécanisme et décision découplés (ADR 0065) : la 232 livre le point d'interception et la
politique ; ce qu'un plan en fait vient des simulations.

**⚖️ n°3 — Seraphic Wyvern : tout Channel, et la rune épuisée quand le deck est court.** **A** — le Replacement vaut pour la
Channel Phase ET les effets qui font channeler le contrôleur (431.4.a, 431.4.b : « *If you would channel* » ne nomme aucune
phase) ; quand 431.3 tronque le lot, la rune épuisée est la DERNIÈRE channelée (le « *plus 1* » s'ajoute à « *that many* », donc
il manque en premier). **B** — la seule Channel Phase (ce que `ReplacedProcedure::ChannelRunes` sait faire), moins que la
carte, nommé ; et au deck court, la première rune épuisée. **Recommandation A** sur les deux : le texte ne distingue pas la
phase, et l'ordre « les N d'abord, la +1 ensuite » est le seul que la phrase écrit.
**Tranché A** (Raulnet, 2026-10-15) sur les deux.

## Sortie attendue

Les trois impressions nommées avec leur test ; un acte d'épuisement compté à son site, un « once each turn » optionnel inscrit à
l'acceptation et répondu par le CPU « accepter sauf Burn Out » (⚖️ n°2), un Channel remplacé en un point, et le Standard Move
simultané (144.3) offert et payé en un acte (⚖️ n°1 en A) ; CardAst 2.194, ADR 0155, schéma s'il monte ; couverture et Lux / Garen publiés ; **RAD à une refusée** (`Neeko`, task-221)
sur l'arbre livré, et `Mageseeker Investigator` publié s'il entre.

## Hors périmètre

- `Neeko, Blending In` (task-221, trois ⚖️ à poser).
- Le Move simultané au CPU (une politique de plan, ADR 0065) et à l'écran (`plateau.md`).
- Un Replacement de Channel qui RETRANCHE (Sandstone Chimera) reste ce qu'il est ; leur ordre (372) est testé, pas récrit.

## Mesures

<a id="releve-dentree-232"></a>
### Le relevé d'entrée — `d7094555`

`make effects-coverage` : **269 / 1 136 / 4** ; `var/set-coverage.php` : **RAD 36 · 179 · 4**, les cinq autres Sets à 0
refusée (OGN 84·269, OGS 9·15, SFD 45·243, UNL 54·234, VEN 41·196) — le relevé attendu. Les quatre refus, mot pour mot :
`rad-065-167` et `rad-065a-167` Seraphine `unsupported_ability` · `unresolved` ; `rad-092-167` Seraphic Wyvern
`unsupported_ability` · `unresolved` ; `rad-167-167` Neeko `unsupported_ability` · `static:condition:unresolved` (→ 221).
`Mageseeker Investigator` (`unl-163-219`) : exécutable sans effet, son coût appliqué INERTE (le Move simultané n'existait pas).

<a id="schema-232-nomme"></a>
**Aucun schéma d'état ne monte (1.107 reste libre), nommé ici avant d'écrire.** Le Move simultané est UNE action dont
l'identifiant (`moves:{id},{id}…:{location}`) est un contrat de l'offre, composé par elle et renvoyé par le siège — rien
dans le payload ; la taille d'acte voyage dans `EventFact::ActSize`, clef déjà acceptée sur tout fait (1.98) ; l'usage à
l'acceptation s'écrit dans `usedAbilities` (1.69). La question « *you may draw 1* » ne mémorise rien de l'acte qui l'a
fait partir. Le Channel remplacé se dérive de l'artefact (363). La politique CPU du ⚖️ n°2 s'appelle
`draws_unless_burn_out` (`Game/Decision/OptionalCost/DrawsUnlessItBurnsOutPolicy`), son site est
`RiftboundAdvanceSession::decideResolutionCost()` `#une-pioche-optionnelle`, à côté de l'aveu du coût optionnel.

<a id="ecarts-232"></a>
### Ce qui est livré, et les écarts au cadrage nommés

- **T1 — l'acte d'épuisement.** `Exhaust::act()` (`#un-acte`) épuise en une Game Action, partage un acte et pose
  `ActSize` sur le DERNIER cri ; `Exhaust::apply()` est un acte de 1. Sites : le Move simultané, l'instruction `each`
  (`Unchecked Power`), la remise de `Starry-Eyed Songstress` (trois désignations sans taille, la source épuisée la
  dernière porte 4). La taille ne vaut que pour les objets du siège QUI AGIT (`#le-siege-qui-agit`, 412.1) : un épuisement
  par l'adversaire crie sans taille, et Seraphine ne part pas. `DrawActOfAtLeast` devient `ActOfAtLeast` (draw ou
  `unit_exhausted`). Grammaire : `exhaust` actif, `exhaustAct()` (seuil, mot-nombre compris, « *at the same time* »), sujet
  `at_least N`. **Écarts nommés** : le cadrage prévoyait `namesAGroup()` élargi à `at_least N` — inutile : le seuil du
  sujet EST celui de l'acte, que `ActOfAtLeast` compte ; le compilateur lit le sujet comme UN objet de l'acte et refuse un
  seuil différent (`act:quantity`). Un coût d'activée qui ferait désigner PLUSIEURS unités à épuiser hors de la remise
  crierait N actes de 1 — aucun occupant au corpus (`rad-150`, `rad-035`, `unl-045`, `rad-114` : « *exhaust A …* »).
- **T2 — le Move simultané (⚖️ n°1 en A).** `StandardMove::simultaneous()` / `performSimultaneous()` (`#le-move-simultane`) :
  par destination, le groupe MAXIMAL des unités prêtes qui y vont par leur propre Move, offert si le pool couvre la taxe
  de l'action ; un acte d'épuisement, la taxe une fois, un cri `move_completed` par unité, UN Cleanup. `Gravity Field` taxe
  l'action une fois, `Mageseeker Investigator` `(n − 1) × [A]` (`AppliedMoveCosts` `#un-move-groupe`), un Move d'une unité
  vers lui ne doit rien. Offre `simultaneousMoves`, action `moves:`, genre `MainPhaseActionKind::MoveGroup` qu'aucune
  politique ne nomme, retiré des candidats notés ET du regard en avant (`plays_everything`). **Écarts nommés** : seul le
  groupe maximal est offert (un sous-groupe se compose par des Moves seuls) ; un Move de plusieurs unités par EFFET reste
  N instructions, et « *at the same time* » n'y est jamais dû.
- **T3 — l'usage à l'acceptation.** `use_restriction:optional` n'est plus un refus : `TriggerListener::countedOnAcceptance`
  (`#a-lacceptation`) compte sans noter, `CompiledEffect::$usesTheTurnOnAcceptance`, `PlayCard` `#lusage-a-lacceptation`
  écrit à l'acceptation ; décliner n'écrit rien. CPU : `draws_unless_burn_out` (⚖️ n°2, ADR 0158) pour tout « *you may
  draw N* » nu — trois artefacts au corpus (`rad-065-167`, `rad-065a-167`, `sfd-091-221`). **Écart nommé** : la question
  est posée à la résolution (le « *you may* » nu de la 383.3.a.3), pas à la finalisation que la 383.3.e.2.a écrit — entre
  les deux, rien de cette capacité ne bouge ; deux actes du même drain avant toute réponse feraient deux items.
- **T4 — le Channel remplacé (⚖️ n°3 en A).** `ReplacedProcedure::Channel`, lu par `ProcedureReplacementShape`
  (`#channeler-plus`), relu par `ProcedureReplacements::channelExtraExhausted()` ; `Channel::forSeat()`
  (`#le-point-dinterception`) est le point unique que la Channel Phase et l'effet traversent, les N dernières runes du lot
  channelé épuisées. Chimera puis Wyvern : 2 → 1 → 1 + 1 épuisée, l'ordre de la 372.1 fixé. **Écart nommé** : deux Wyvern
  s'additionnent (N + 2), lecture non mesurée ; un « *If you couldn't channel N runes this way* » (431.5) compte le lot
  remplacé.
- **T5** — docblocks (`Exhaust` `#un-acte`, `StandardMove` `#ecarte` récrit, `ProcedureReplacements` `#channeler-plus`,
  `Channel` `#le-point-dinterception`, `AppliedCostShape`) ; deux remontées dans `plateau.md`, zéro ligne de JS.
- **Tests** : `RadianceTwoGesturesTest` (14) — acte de 3 sur son dernier cri, deux actes de 1, l'acte de l'adversaire sans
  taille, `Unchecked Power` un acte ; le groupe par destination sans l'unité épuisée, l'identifiant, le genre non noté ;
  trois unités → trois Moves, un acte de 3, Seraphine part une fois ; deux unités → rien ; Gravity Field une fois,
  Mageseeker deux `[A]` pour trois unités et rien pour une, Contested ; décliner n'inscrit rien, accepter pioche et
  inscrit, un second acte du tour ne repart pas ; la politique Burn Out ; Wyvern en phase, en effet, au Rune Deck court,
  pas pour l'adversaire, sans Wyvern, avec Chimera. `RadianceRemainderOfferedFormsTest` : la remise de Songstress, un acte
  de 4 sur la source.

<a id="couverture-232"></a>
### La couverture — `make effects-coverage` et `var/set-coverage.php`

| | entrée `d7094555` | sortie |
|---|---|---|
| corpus (jouables avec effet / exécutables sans effet / refusées) | 269 / 1 136 / 4 | **269 / 1 139 / 1** |
| RAD | 36 · 179 · 4 | **36 · 182 · 1** |
| OGN, OGS, SFD, UNL, VEN | 84·269·0, 9·15·0, 45·243·0, 54·234·0, 41·196·0 | inchangés |

Les trois unités entrent « sans effet ». Reste refusée : `rad-167-167` Neeko (→ 221). **`Mageseeker Investigator` ne
change pas de colonne** (exécutable sans effet avant comme après) ; ce qui change est que son coût, inerte jusqu'ici, est
désormais PAYÉ par le Move simultané. Les déclencheurs neutralisés (4) et les instructions inertes (2) sont inchangés.

<a id="ast-232"></a>
### Le diff de corpus — CardAst 2.194

`riftbound:ast:generate` sur tout le corpus, comparé à la copie d'avant, `schemaVersion` et identifiants de binding
canonisés : **3 artefacts sur 1 409**, exactement les attendus — `rad-065-167`, `rad-065a-167`, `rad-092-167`. Aucune carte
« *N or more* » ne bouge (la seule autre restriction `act` est `rad-069-167`, intacte).

<a id="cpu-232"></a>
### La paire CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

L'« avant » est la référence publiée par la [task-231](task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md#cpu-231)
(inchangée en `src/` jusqu'à `d7094555`), l'« après » est rejoué sur l'arbre de cette task (`f95109fd`), base jetable
`black_wall_tcg_measure` reconstruite puis supprimée.

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |

**L'écart est nul**, graine par graine (373,7 s). **0 gel** (« Terminées 30/30 », « sans gagnant : 0 »), 0 Burn Out. Le
Move simultané est offert à chaque Main Phase où deux unités partagent une destination, et aucun siège ne le prend
(`MoveGroup`, ADR 0065) : seules les `alternatives` du journal le portent. Aucune des deux listes ne porte un « *you may
draw N* » nu, Seraphine ni Seraphic Wyvern, donc `draws_unless_burn_out` ne répond jamais ici.

<a id="gardes-232"></a>
### Les gardes d'avant de rendre

`make test` **4 597 tests** (4 583 sur `d7094555`, +14 : `RadianceTwoGesturesTest`), vert — 3 *PHPUnit Notices*, celles
d'avant ; quatre recensements suivent la mécanique (`RiftboundPlayableCardsTest` ×2 : les trois impressions jouables ;
`CleanupTimingTest` : le second site de Cleanup de `StandardMove` ; `RefusalCodeTest` : les refus de `performSimultaneous()`
et de `RiftboundMoveAction`). `make test-suites-check` (3 643 + 297 + 523 + 134) ; `make stan` sans erreur,
`phpstan-baseline.neon` inchangé ; `make cs-check` ; `make js-test` (287) ; `make docs-check` ; `make moteur-check
GAME=riftbound` ; `make rules-check` (recensement régénéré en dernier). `riftbound:playbook:derive` : 38 decks, 0 écrit,
25 inchangés, 13 sans chaîne, 0 refusé. **`PlaysEverythingTest` dure ≈ 4 min** (le match regardant plus loin) : le Move
simultané en a été retiré du regard en avant (`RiftboundAdvanceSession::lookAhead()`) : au premier passage de la suite,
avant ce retrait, chaque copie pouvait le jouer et le passage a été interrompu après plus de cinq minutes sur ce test —
non mesuré plus loin, et la durée de ce test sur `d7094555` n'a pas été relevée (écart nommé).

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md` — `#n-fois-par-tour` (l'acceptation),
  `#un-cout-applique-jamais-du` récrit, `#un-acte-depuisement` neuve.
- `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md` — `#la-taxe-dun-move` (une action, une taxe),
  `#le-move-simultane` neuve.
- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#channeler-plus` neuve.
- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md` — `#les-objets-du-fait` (qui déclare un acte).
- `src/Plugin/Riftbound/.agent/database.md` — la valeur `draws_unless_burn_out` de `decided_by`.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#un-move-groupe`, `#une-rune-qui-entre-epuisee` (zéro JS).
- `docs/CARDAST.md` — `#un-acte-et-un-channel-remplace` (2.194).
- `docs/adr/0155-cardast-2-194-un-acte-d-epuisement-le-move-simultane-et-le-channel-remplace.md`, et les index régénérés
  (`make adr-index`, `make moteur-index`, `make measures-index`).
