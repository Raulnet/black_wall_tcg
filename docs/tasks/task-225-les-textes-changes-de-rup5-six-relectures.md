# Task 225 — les textes changés de RUP5 : six relectures du moteur

**Cadrée le 2026-10-11** par la [217](task-217-accompagner-rup5.md#les-textes-changés-que-le-code-cite--chaque--change--de-la-216-une-tranche),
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
