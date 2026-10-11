# Task 225 — les textes changés de RUP5 : six relectures du moteur

**Cadrée le 2026-10-11** par la [217](task-217-accompagner-rup5.md),
une fois les trois mots-clefs entrés ([222](task-222-deploy-le-mot-clef-et-le-jeton-bomb.md) Deploy,
[223](task-223-disarm-l-attack-trigger-a-valeur-sommee.md) Disarm,
[224](task-224-show-off-le-choix-de-finalisation-qui-note.md) Show Off). Part de `main` `9ff1b8e6` (261 / 1107 / 14,
**RAD 28 · 150 · 14**, cinq Sets publiés à 0 refusée). Numérotation **RUP5** partout (relue au `grep -nE "^NNN\."` dans
`document/sections/`). Les numéros libres : **ADR 0148, schéma d'état 1.103, CardAst 2.189** — et cette task n'en attend
**aucun** : elle ne compile pas une carte de plus et ne stocke rien de neuf. Un ADR n'est écrit que si un ⚖️ ci-dessous
tranche une lecture que le code portait autrement.

**Ce n'est pas une task de carte, c'est une task de RÈGLE.** La 216 a installé la révision 2026-10-09 sans changer une
ligne de comportement, et a relu 68 textes que le code cite : 20 changent un comportement, huit sont des ancres de la
217. Cette task en prend **six** — celles qui se tarifent en une relecture, un test et au plus une correction locale.
Les deux autres s'écartent nommément (`#ecartees`) : chacune est un chantier à elle seule.

**La discipline d'une tranche est la même six fois** : (1) relire le code contre le texte RUP5, cité mot pour mot dans
le docblock ; (2) écrire **un test qui fige la lecture nouvelle** — et s'il passe du premier coup, c'est la preuve que
la lecture était déjà tenue, à dire telle quelle dans « Livrée » ; (3) corriger si écart ; (4) réécrire tout docblock
qui cite encore l'ancien texte ou un numéro d'avant la 216. Code générique, ADR 0065 tenu (`Game/` applique,
`Game/Decision/` lit, `Service/GameSetup/` arbitre), **zéro ligne de JS** (une remontée d'écran va dans `plateau.md`),
`riftbound:game:measure` rejoué et l'écart Lux / Garen publié graine par graine — un zéro attendu est une preuve.

<a id="t1-focus"></a>
## T1 — `#t3-focus` : le Focus à l'ouverture d'un Combat (466.1, 466.2.b, 466.2.c.1.a/b, 466.2.d, 323.13)

```
466.1.       Combat will open in one of two ways: when a Combat and Showdown are staged at the same Battlefield and
             the turn player initiates the Showdown; or when the turn is in a Showdown Open State and a Combat is
             staged at the Battlefield where the current Showdown is ongoing.
466.2.b.     1. Start of combat effects happen now. If the Combat opened with a Combat Showdown, start of showdown
             effects happen simultaneously.
466.2.c.1.a. If a showdown opens as part of combat, this player gains Focus as the showdown begins.
466.2.c.1.b. If a showdown was already ongoing when the combat opens, the player who has Focus maintains their Focus.
466.2.d.     3. Add items to the Combat Chain if establishing Attacker and Defender has caused Triggered Abilities
             to become Pending.
```

**Le fait, relu.** La 464.2.d (« *The Attacker gains Focus* ») a disparu ; `CombatProcess::open()` cite déjà la
466.2.c.1.a et accorde le Focus au siège qui conteste (345), c'est la **première** voie de la 466.1 et elle est tenue.
La **seconde** voie — un Non-Combat Showdown ouvert, un Combat qui s'y stage — est `Cleanup::showdownBecomesCombat()`
(323.13), qui promeut le Showdown **sans toucher au Focus** : c'est la lettre de la 466.2.c.1.b, mais rien ne le teste.
Et son docblock `#inatteignable` est **faux depuis la task-125** : « *rien d'autre ne déplace d'unité* » — un Move par
effet pendant un Showdown existe (« *When you defend at a battlefield, you may move me there* », `EffectStep` 466.2.c ;
`Demon Shade`), donc la promotion est atteignable. Deux lignes de `CombatProcess#ecarte` sont périmées de la même
façon depuis la 223 : « *rien ne se déclenche sur une désignation* » — `[Disarm]` (831) se déclenche sur
`GainsAttackerDesignation`, donc la 466.2.d a un occupant.

**Ce que la tranche écrit.** Un test qui **atteint** la promotion : un Non-Combat Showdown ouvert par le siège A, une
unité de B amenée au Battlefield par un effet, le Cleanup promeut (323.13) ; on lit que (a) le Focus est **inchangé**
(466.2.c.1.b), (b) les désignations sont posées par la 323.2 au tour de boucle suivant, (c) un `[Disarm]` présent se
déclenche (466.2.d), (d) l'Attacker est le siège qui a appliqué Contested et pas celui qui a ouvert le Showdown si ce
n'est pas le même (466.2.c.1). Le docblock `#inatteignable` est réécrit au présent ; les deux lignes de `#ecarte`
aussi (la 466.2.b reste écartée — aucune carte n'écoute « *start of combat* » — mais la 466.2.d ne l'est plus).

**⚖️ n°1 — le cri `combat_opened` à la promotion.** `open()` crie `CombatOpened` (466.1) ; la promotion ne crie rien.
La 466.1 nomme **deux** façons d'ouvrir et un seul fait. **Recommandation A** : la promotion crie le même
`combat_opened` (un émetteur partagé par les deux voies, la source et les participants relus au Battlefield), parce
qu'un « *when combat opens* » qui se tairait pour une voie sur deux serait un fait à moitié vrai. B : ne rien crier,
écart nommé.

<a id="t2-ignoree-ou-niee"></a>
## T2 — `#ignoree-ou-niee` : « ignored » se scinde (359.3.e.6, 359.3.e.11, 359.3.e.14.a/b, 423.4, 445.2)

```
359.3.e.6.    Instructions that can't be followed because of illegal targets, or because they reference information
              that is unavailable, are considered Ignored. Instructions that can't be followed for any other reason
              are Negated.
359.3.e.11.   Instructions that can be partially followed are followed as much as possible and negated otherwise.
359.3.e.14.a. … If the earlier linked instruction is Ignored, the later linked instruction will also be Ignored. …
359.3.e.14.b. If the Game Action performed in an earlier linked instruction is Negated, this will not affect the
              later linked instruction, unless the later linked instruction directly references the Game Action
              being performed. An instruction is Negated if the event its execution generates is replaced or
              skipped, or …
423.4 / 445.2 Discard au-delà de la main : les instructions suivantes sont NIÉES ; un Pay refusé : NIÉ.
```

**Le fait, relu.** Le moteur n'a qu'un mot : « sautée / ignorée » (`CostGatedInstruction`, `RefusalCode`,
`ShownOffNote`, `MightBound`…), et ses lecteurs d'instructions liées (`MightBound`, `ShownOffNote`, `CreatedToken`,
`ConditionalInstruction`, `TargetExclusion`, `LimitedPlay`) ne distinguent pas **pourquoi** l'instruction d'avant n'a
pas eu lieu. La règle le fait désormais, avec une conséquence différente : après une **ignorée**, la liée est
ignorée ; après une **niée**, la liée s'exécute sauf si elle référence l'action même.

**Ce que la tranche écrit.** D'abord une **mesure** : `Undercover Agent` (« *Discard 2, then draw 2* », l'exemple de la
359.3.e.11) avec une main vide — la pioche a-t-elle lieu aujourd'hui ? Et `Hidden Blade` (« *Kill a unit. Its
controller draws 2* », l'exemple de la 14) avec une cible devenue illégale — la pioche est-elle sautée ? Puis la
correction que la mesure demande, et un test par cas.

**⚖️ n°2 — un mot ou deux dans le moteur.** **Recommandation A** : une issue d'instruction à trois valeurs
(exécutée / ignorée / niée), portée par l'exécuteur et lue par les lecteurs d'instructions liées, qui appliquent
14.a et 14.b ; aucun stockage (une issue vit le temps d'une résolution, 340.1). B : garder le mot unique et nommer
l'écart par règle.

<a id="t3-item-finalise"></a>
## T3 — `#cibler-un-item-finalise` : seul un item FINALISÉ se cible sur la Chain (355.9.a, 355.9.a.2)

```
355.9.a.   It is a permanent or rune on the board, a FINALIZED spell or ability on the chain, …
355.9.a.2. "Spell" and "ability" refer to FINALIZED objects on the Chain unless specified otherwise.
```

**Le fait, relu.** `TargetRequirement` (`#le-sixieme-champ`) cite l'ancien texte (« *objects on the Chain* »). Un item
en cours de finalisation n'est sur la Chain qu'à la 355.12 ; la question est de savoir si la population « *a spell* »
l'exclut **par construction** ou par chance. **Ce que la tranche écrit** : un test — un contre (426) offert pendant la
finalisation d'un sort ne voit que les items finalisés, jamais celui qu'on est en train de jouer ; le docblock
réécrit avec le mot.

<a id="t4-sous-ensemble"></a>
## T4 — `#un-sous-ensemble-legal` : le MAXIMUM de cibles légales (355.11.b, 355.11.b.1)

```
355.11.b.   … that spell or ability's controller must choose a legal subset of the original targets …
355.11.b.1. Any legal subset must include the maximum number of legal targets possible for that subset.
```

**Le fait, relu.** `SuspensionStage::Subset` (task-175, `Fox-Fire`) pose la question. La `.b.1` est nouvelle : le
sous-ensemble choisi doit être **le plus grand** légal — on ne peut pas garder une seule cible quand deux restent
légales. **Ce que la tranche écrit** : un test sur l'exemple de la règle (`Bellow's Breath`, trois unités, une part :
les deux restantes sont obligatoires), la réponse en-deçà du maximum **refusée** (un `RefusalCode` nommé, journalisé
`refused` comme toute réponse illégale), et la question qui n'a qu'une réponse ne se pose pas (355.10.d.2).

<a id="t5-scorer"></a>
## T5 — `#scorer-nest-pas-gagner` : Scoring ≠ Gaining Points (470.1-470.3, 383.4.d.2.b)

```
470.1. Scoring is a distinct process from Gaining Points. …
470.2. Card text will refer to the process of Gaining Points in the following way: "Score X points." …
470.3. Card text will refer to the process of Scoring using the word "score" without referring to some number of points.
383.4.d.2.b. The Hold Abilities of anything that references the player Holding are put on the Chain as Pending Items
             when the Condition that the player that controls the triggering source has performed a Hold.
```

**Le fait, relu.** `ReplacedProcedure::ScoreFromConquerOrHold` (`Otterpus`, 470.1 / 473.2) et `PassivePermission`
(« *la 470.1 fait de tout Score un Gain* » — une phrase que la 470.1 **ne dit plus**) ; `DelayedInstruction` 391.5 /
383.4.d.2.b (`Ashe, Focused`, task-185). La `.b` n'attend plus « *gained 1 victory point* » : une capacité « *when they
hold* » part sur le **Hold**, point gagné ou remplacé. **Ce que la tranche écrit** : un test — le point d'un Hold
remplacé par une pioche (`Otterpus`) déclenche quand même « *when they hold* » ; la vérification que le compilateur
sépare « *Score 2 points* » (un Gain, 470.2) de « *when you score* » (le process, 470.3) sur le corpus, avec le compte
des deux formes ; les docblocks réécrits.

<a id="t6-reaction"></a>
## T6 — `#reaction-le-tour-suivant` : une carte cachée ne gagne [Reaction] que le tour SUIVANT (811.6)

```
811.6. A card that is Hidden gains Reaction the turn after it is hidden while facedown or played from facedown, and
       may be played any time a card with Reaction may be played as a result.
```

**Le fait, relu.** `RiftboundEffectCompiler::wouldHaveReaction($fromFacedown)` dérive le `[Reaction]` d'« être dans une
Facedown Zone », sans date ; or le tour où la carte a été cachée est **déjà stocké** (`CardInstance::$hiddenAtTurn`,
schéma 1.50, ADR 0071) — cette tranche ne stocke rien, elle **lit**. **Ce que la tranche écrit** : le lecteur devient
« cachée à un tour **antérieur** au tour courant » ; un test par bord — cachée au tour N, pas de `[Reaction]` au tour N
(l'offre de `RiftboundPlayableCards` ne la propose pas hors Main Phase), `[Reaction]` dès le tour N+1 ; les docblocks
(`CardInstance`, `Boardgame#955`, `CostResolver#1386`) réécrits.

**⚖️ n°3 — « le tour suivant » est celui du compteur de la partie.** **Recommandation A** : `turn > hiddenAtTurn` —
le tour de l'adversaire qui suit mon tour est « *the turn after* », la règle ne dit pas « *your next turn* ». B : le
prochain tour **du siège** qui a caché (deux tours de compteur plus loin).

<a id="ecartees"></a>
## Les deux ancres écartées nommément — chacune sa task

| Ancre | Pourquoi pas ici | Suite |
|---|---|---|
| `#t4-nouveaux-choix` (751-753) | un **changement de comportement** de `NewChoicesInstruction` : refaire **tous** les choix même identiques (753), l'instruction **niée** faute de choix légal (753.2), les restrictions de l'item reportées (753.3) ; le lecteur `NewChoicesReader` sert aussi la 355.11.b (T4) — à toucher APRÈS T4 | une task, cadrée au merge de celle-ci |
| `#la-couche-copie` (479.1-479.1.d, 478.1) + **446 Copy** | une **couche n°1 nouvelle** de `LayersResolver` et une Game Action nouvelle : les traits copiables, leur dépendance au niveau de l'objet, et `DictionaryRulebookAnchorTest` qui ne couvre pas la 446 | une task, cadrée non planifiée |

## Tranches

- **T1 → T6** dans l'ordre ci-dessus, chacune close par son test. Si une tranche révèle plus que « une relecture, un
  test, une correction locale », elle s'arrête, nomme ce qu'elle a vu dans « Livrée » et passe à la suivante : le
  périmètre est la règle, jamais ce qu'on découvre en chemin.
- **T7 — mesure et documentation** : `make test`, `make stan`, `make cs-check`, `riftbound:game:measure` Lux / Garen
  graine par graine, `make rules-check` ; la couverture par Set rejouée (`var/set-coverage.php`) — attendue
  **inchangée** (261 / 1107 / 14), un chiffre qui bouge est un défaut ; les ancres moteur des six lectures ;
  `MOTEUR_INDEX.md`, `.agent/mesures.md` et `docs/rules-citations.md` régénérés ; ADR 0148 **si et seulement si** un
  ⚖️ a tranché une lecture que le code portait autrement.

## Sortie attendue

Six lectures tenues et figées par un test chacune ; pour chaque tranche, la phrase « déjà tenue » ou « corrigée »
avec la mesure qui le prouve ; les docblocks sans un numéro d'avant la 216 ; les deux ancres écartées nommées avec
leur raison ; Lux / Garen publié. **Les trois ⚖️ sont TRANCHÉS par Raulnet le 2026-10-11, au lancement, tous en option A** : la promotion crie
`combat_opened` par un émetteur partagé (n°1) ; une issue d'instruction à trois valeurs, exécutée / ignorée / niée, lue
par les lecteurs d'instructions liées (n°2) ; « *the turn after* » est le tour du compteur, `turn > hiddenAtTurn` (n°3).
Le découpage six + deux écartées est confirmé le même jour.

<a id="livree"></a>
## Livrée

**Livrée le 2026-10-11** sur `3b600002`, en trois commits de travail (T1 ; T2 ; T3 à T6) puis la documentation. Les
six tests sont dans `tests/Plugin/Riftbound/Service/GameSetup/RulebookRup5ReadingsTest.php`, un par tranche (deux pour
T2). Aucun schéma d'état, aucun CardAst, aucune ligne de JS ; un ADR,
[0148](../adr/0148-les-textes-changes-de-rup5.md), parce que cinq lectures que le code portait autrement ont changé.

| Tranche | Verdict | Ce qui le prouve |
|---|---|---|
| T1 — Focus à l'ouverture (466.1, 466.2.c.1.a/b, 466.2.d, 323.13) | **corrigée** | la promotion ne désignait pas les JOUEURS (`Showdown::designate()` n'était appelé que par `open()`), donc la 323.2 ne désignait aucune unité, `[Disarm]` ne partait pas, et rien ne criait ; elle n'était pas non plus comptée par la 322. Corrigé : `CombatOpening` (émetteur partagé, ⚖️ n°1 en A), `CleanupReport::$promoted`. Le Focus était déjà gardé (466.2.c.1.b) |
| T2 — ignorée / niée (359.3.e.6, .11, .14.a/b, 423.4, 445.2) | **corrigée** | mesuré d'abord (`#mesure-t2`) : `Undercover Agent` main vide ne piochait pas ; `Hidden Blade` cible partie du Board, pioche ignorée — tenu. Corrigé : la défausse de tête est une suite (423.4), l'issue à trois valeurs `InstructionOutcome` (⚖️ n°2 en A) |
| T3 — seul un item FINALISÉ se cible (355.9.a.2) | **déjà tenue** | le test passe du premier coup : `RiftboundTargetView::onTheChain()` saute tout item non finalisé, par construction. Docblock réécrit avec le mot |
| T4 — le sous-ensemble MAXIMAL (355.11.b.1) | **corrigée** | la 355.11.b ne se posait que sur une somme de Might et « s'arrêter » (zéro) était toujours servi. Corrigé : tout groupe (`constrainsTheGroup()`), « s'arrêter » servi seulement quand plus aucune cible d'origine ne tient, une réponse en-deçà refusée |
| T5 — Scoring ≠ Gain (470.1-470.3, 383.4.d.2.b) | **déjà tenue** | le test passe du premier coup : `ScoreHolds` crie `held` hors de la branche du point, donc `Grove of the God-Willow` part sous `Otterpus`. Le corpus sépare les deux formes (`#mesure-t5`). Docblocks réécrits (`PassivePermission`, `ReplacedProcedure`, `ProcedureReplacements`) |
| T6 — `[Reaction]` le tour SUIVANT (811.6) | **corrigée** (lecture) | la lecture ne datait pas ; elle n'était juste que parce que l'offre depuis la face cachée attend elle-même le tour suivant (811.1.b). `wouldHaveReaction()` lit `hiddenAtTurn < turnNumber` (⚖️ n°3 en A), aucun comportement observable ne bouge |

<a id="ecarts-225"></a>
### Écarts au cadrage, nommés

1. **T2 a demandé plus qu'une correction locale, et c'est la mesure qui l'a dit** : `Undercover Agent` n'était pas
   « *sautée* » par l'exécuteur, sa défausse était lue comme le **coût de base** de la 383.3.b (task-39), payé à la
   finalisation — une main vide retirait la capacité (`chain:base_cost_unpaid`). La 423.4 de RUP5 prend cette carte
   pour exemple d'une défausse NIÉE : la correction est une ligne du compilateur (`#defausser-puis-est-une-suite`),
   mais elle déplace la question de huit impressions de la finalisation à la résolution, après la fenêtre de
   Reactions. Trois fichiers de test le portaient : `GameSessionBaseCostTest` (réécrit et renommé
   `GameSessionDiscardThenDrawTest` — son test « *main vide, aucune pioche* » affirmait l'inverse de la 423.4), trois
   tests de `RiftboundEffectCompilerTest`, et le rejeu de la partie 303 (`GameSessionShowdownGustTest`, `Zaun Warrens`
   conquis : la fenêtre passe avant la question).
2. **Le scénario e2e `session-merchant.spec.js` attend la question JUSTE après le Move** : sous RUP5 une fenêtre de
   Reactions la précède. Non touché (zéro ligne de JS) et non rejoué ici (`js-e2e` est au merge) — **à rejouer par
   Fable, probablement rouge** sur `awaitTheQuestion()`.
   **Rejoué au merge (Fable, 2026-10-11)** : rouge comme annoncé, et un second rouge que l'agent ne pouvait pas voir —
   `make db-e2e` s'arrêtait au montage de `reaction-en-showdown` (pas 19 : la réponse `choice:0:p0:ogn-008-298:1` de
   `Zaun Warrens` envoyée avant la fenêtre, « *not a legal action while a Chain is resolving* »), ce qui laissait les
   scénarios suivants sans snapshot (dix parcours en `NO_SNAPSHOT`). Les deux sont des tests qui portaient la lecture
   d'avant RUP5 : le scénario pré-monté passe `chain:pass_priority` AVANT la question (le même ordre que
   `GameSessionShowdownGustTest`), et `session-merchant.spec.js` traverse la fenêtre
   (`#la-fenetre-avant-la-question`) puis attend un item **finalisé** en résolution, titres et commentaires réécrits
   sur la 423.4. Aucune ligne de `public/js/`.
3. **T2, `Hidden Blade` rappelée en Base en réaction** (l'exemple de la 359.3.e.6) : le moteur la tue et pioche,
   parce que la Location d'une cible restée sur le Board (« *at a battlefield* ») n'est pas relue à la résolution
   (359.3.e.2). L'issue ignorée ne voit qu'une cible partie du Board. **Hors périmètre** : relire toutes les clauses
   de ciblage à la résolution est un chantier (la population entière de `RiftboundTargetView`), pas une relecture.
4. **T4, le refus est `action_not_offered` sous la règle 355.11.b.1**, pas un `RefusalCode` neuf : un code neuf exige
   sa phrase dans la table `REFUSALS` d'`api.js` (`SessionScreenVocabularyTest`), donc une ligne de JS. Le refus est
   nommé par sa règle et journalisé `refused` comme toute réponse illégale.
5. **T4, `Bellows Breath` se lit « *at a battlefield* »** (`atBattlefield: true`) : l'exemple de la 355.11.b.1 (deux
   unités rappelées en Base, le sous-ensemble « *the two units in base* ») n'est donc pas atteignable — la Base n'est
   jamais offerte. Le test suit le cadrage (une unité part, les deux restantes sont obligatoires). La lecture de
   « *at the same location* » est une question de compilation, hors périmètre.
6. **T4 a élargi la 355.11.b à tout groupe** (somme, lieu, contrôleur) : sans cela, `Bellows Breath` ne posait aucune
   question. Un rang dont le groupe tient encore n'arrête rien, et `PlayCard` ne prend plus un autre arrêt du même rang
   pour un sous-ensemble (`Alpha Strike` : une répartition, 355.14.e, sur un groupe lié au lieu).
7. **T1 (d)** — « *l'Attacker est celui qui a appliqué Contested et pas celui qui a ouvert le Showdown si ce n'est pas
   le même* » : dans ce moteur les deux coïncident par construction (la 345 donne le Focus au contestataire), donc le
   test lit `contestedBy()` et l'Attacker, sans pouvoir monter deux sièges distincts.

<a id="ecartees-rappel"></a>
**Les deux ancres écartées restent dehors** (`#ecartees`) : les nouveaux choix 751-753 (sa task, cadrée au merge de
celle-ci — le lecteur `NewChoicesReader` n'a pas été touché) et la couche Copie 479.1 + 446.

<a id="mesures"></a>
## Mesures

<a id="mesure-t2"></a>
### T2 — la mesure d'abord, sur `3b600002` (code d'avant la tranche)

| Cas | Ce que le moteur faisait | RUP5 |
|---|---|---|
| `Undercover Agent` (ogn-178-298), main vide | la défausse est le **coût de base** (`baseCost` = `discard 2`) : à la finalisation la capacité est retirée, aucune pioche | 423.4 : défausse NIÉE, « *they then draw 2* » |
| `Hidden Blade` (ogn-213-298), cible partie en main | Kill ignoré, `controllerOfStep` lu sur un absent : pas de pioche | 359.3.e.14.a : tenu |
| `Hidden Blade`, cible rappelée en Base | Kill accompli (la cible est encore sur le Board), le contrôleur pioche 2 | 359.3.e.6 : ignorée, pas de pioche — écart n°3 |
| `Lunar Boon` (unl-125-219, sort), main vide | l’exécuteur s’arrête sur la défausse ; `PlayCard::executeFrom()` la saute (423.4, relu) et la pioche a lieu | tenu |

<a id="mesure-t5"></a>
### T5 — les deux « *score* » au corpus compilé

28 Game Actions `gain_point` (« *Score N points* », 470.2) sur 26 artefacts ; 13 déclencheurs sur le Conquer ET le Hold
(« *when you score* », le Scoring de la 470.3) sur 13 artefacts. Aucun événement de « point gagné » n'existe dans
`EventDictionary.json` : rien n'écoute un Gain.

<a id="couverture-225"></a>
### La couverture — `riftbound:effects:coverage` et `var/set-coverage.php`

| | avant (`3b600002`) | après (code commité) |
|---|---|---|
| Global (avec effet / sans effet / refusées) | 261 / 1 107 / 14 | **261 / 1 107 / 14** |
| RAD | 28 · 150 · 14 | **28 · 150 · 14** |
| OGN · OGS · SFD · UNL · VEN | 84·269·0, 9·15·0, 45·243·0, 54·234·0, 41·196·0 | **identiques** |

**Écart nul**, carte par carte (aucune impression ne change de verdict) ; la sortie d'`effects:coverage` est identique
ligne à ligne. Les huit impressions « *discard N, then …* » restent exécutables AVEC effet : leur effet gagne un rang.

<a id="cpu-225"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

| Paire | avant `3b600002` (V / D, pas, cartes jouées) | après (code commité) | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |

**L'écart est nul**, graine par graine, et la sortie entière est identique hors durée (386,2 s avant, 373,8 s après).
**0 gel** (« Terminées 30/30 », « sans gagnant : 0 »). Aucune des deux listes ne porte une carte touchée par les six
relectures.

<a id="gardes-225"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 499 tests, OK** ; 3 notices PHPUnit, les mêmes qu'à la base — +7 tests (`RulebookRup5ReadingsTest`) ; réécrits : `GameSessionBaseCostTest` → `GameSessionDiscardThenDrawTest` (5), trois tests de `RiftboundEffectCompilerTest`, `GroupSubsetAndRuneOrderTest` (deux), `GameSessionFoxFireTest`, le rejeu de la 303 (`GameSessionShowdownGustTest`), `RefusalCodeTest` (un site) |
| `make test-suites-check` | vert (4 499 = somme des suites) |
| `make stan` / `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make docs-check` / `make moteur-check GAME=riftbound` | verts |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md` — la ligne 323.13 de la table du Cleanup :
  « *inatteignable* » → « *écrite, atteignable* », ce que la promotion fait (466.1, 466.2.c.1, 466.2.c.1.b).
- `…/moteur/04-cout-en-resolution.md` — `#un-cout-obligatoire-est-une-sequence` (la défausse de tête, 423.4) et une
  ancre neuve `#lissue-dune-instruction` (359.3.e.6, 359.3.e.14).
- `…/moteur/10-ciblage.md` — deux ancres neuves : `#un-item-finalise` (355.9.a.2) et `#le-sous-ensemble-maximal`
  (355.11.b, 355.11.b.1) ; « *zéro compris* » retiré de `#nimporte-quel-nombre`.
- `…/moteur/07-etat-dentree-replacement-retardees.md` — `#une-procedure-remplacee` : le Gain remplacé, jamais le
  Scoring (470.1).
- `…/moteur/08-cacher-et-face-cachee.md` — ancre neuve `#reaction-le-tour-suivant` (811.6, ⚖️ n°3) ;
  `…/moteur/03-fenetres-continuations-et-regards.md` y renvoie.
- `MOTEUR_INDEX.md`, `docs/adr/README.md`, `.agent/mesures.md` et `docs/rules-citations.md` régénérés.
