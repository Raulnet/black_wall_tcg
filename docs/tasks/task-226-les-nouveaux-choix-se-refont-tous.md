# Task 226 — les nouveaux choix se refont TOUS (751-755, RUP5)

**Cadrée le 2026-10-11** au merge de la [225](task-225-les-textes-changes-de-rup5-six-relectures.md), qui l'avait
écartée nommément (`#ecartees`) : la septième des huit ancres « textes changés » de la
[217](task-217-accompagner-rup5.md#t4-nouveaux-choix). Part de `main` `e6739021` (261 / 1107 / 14, **RAD 28 · 150 · 14**,
cinq Sets publiés à 0 refusée). Numérotation **RUP5** partout (relue au `grep -nE "^NNN\."` dans `document/sections/`).
Les numéros libres : **ADR 0149, schéma d'état 1.103, CardAst 2.189** — cette task n'attend **aucun** schéma ni CardAst
(l'instruction `new_choices` est déjà compilée) ; l'ADR 0149 est attendu, parce que la 753 inverse une lecture que le
code porte (`target:{rang}:keep`).

**C'est une task de RÈGLE, comme la 225** : même discipline (relire, un test qui fige, corriger, docblocks sans un
texte périmé), ADR 0065 tenu, zéro ligne de JS (la disparition d'une réponse offerte est une remontée d'écran, dans
`plateau.md`), `riftbound:game:measure` rejoué et l'écart Lux / Garen publié graine par graine.

## La règle (751, 752.1-752.2, 753, 753.1-753.3, 754, 755-755.1)

```
751.   Some Game Effects will instruct a player to make new choices for a finalized item on the chain.
752.1. The relevant choices that can be remade for these Game Effects are locations to be played to, modes,
       destinations, and targets.
752.2. This does not refer to any choices made "as you play this" or "as I am played," or any choices made for
       Optional Additional Costs.
753.   When making new choices in this way, a player MUST choose to remake ALL choices made for a chain item, even
       if they choose to make the same choice that was previously made.
753.1. A player may not make choices this way that would be illegal or that would lead to an illegal state, even if
       there are no other options.
753.2. A player may not choose to make new choices for a chain item if there aren't legal choices that they could
       make in this way. In such a case, the instruction to make new choices is NEGATED.
753.3. Restrictions and requirements applied to a chain item will also apply to new choices made for that chain
       item in this way. (Example: a card played from facedown keeps the restriction of targeting at the battlefield
       it was played from, 811.1.d.3.)
754.   If, as a result of new choices, the chain item targets a Game Object, EVEN IF it previously targeted the same
       Game Object, any Targeting Effects of that Game Object will trigger as appropriate.
755.   Any costs "to play" the chain item that are incurred as a result of new choices made in this way are ignored.
```

**Ce qui a changé depuis la 2026-07-16.** La 753 disait « *a player can choose any subset of the possible choices to
remake* » ; elle dit désormais le **contraire** — tout se refait, même à l'identique. La 751.1 (« *requires a player to
choose … that were previously not being chosen* ») a disparu. La 753.2 fait de l'absence de choix légal une instruction
**niée** (l'issue de la 225, `InstructionOutcome::Negated`), là où le moteur « gardait » le rang sans question. La 754
gagne « *even if it previously targeted the same Game Object* ».

## Le fait, relu (main `e6739021`)

`NewChoicesInstruction` (`#un-arret-par-rang`, task-162, `Mystic Reversal`) défait les clefs `target:*` de l'item
(`ChainItem::forgetTargets()`, 752.1-752.2 tenues) et les repose rang par rang par la question de cible de la
finalisation, sans coût (755). Trois lectures sont de l'ancienne 753 :

| Ce que le code fait | Où | Ce que RUP5 dit |
|---|---|---|
| offre **« garder »** à chaque rang (`target:{rang}:keep`, `AnswerVerb::Keep`, `RiftboundChoiceActions::KEEP_SUFFIX`) — « *tout sous-ensemble, y compris rien* » | `NewChoicesInstruction#un-arret-par-rang`, `RiftboundChoiceActions` | 753 : **tout** se refait ; l'ancienne cible est une candidate comme une autre, et la rechoisir est un choix |
| un rang **sans autre cible légale est gardé sans question** (`NewChoicesReader::settle()`, test `…_is_kept_without_a_question`) | `NewChoicesReader`, `RiftboundNewChoices…` | 753.2 : s'il n'y a **aucune** cible légale, l'instruction est **niée** (l'item garde ses choix, la résolution continue, 359.3.e.14.b) ; s'il n'y a **que** l'ancienne, elle est **rechoisie d'office** (355.10.d.2) et crie `chosen` (754) |
| crie `chosen` sur une cible **nouvelle** seulement (754 ancienne) | `NewChoicesInstruction`, l'exécuteur | 754 : crie **même sur la même** |

Et un docblock faux : « *Les MODES ne se refont pas, et c'est un écart nommé* » — ils se refont depuis
`MysticReversalRemakesTheModeTest` (« *the new controller is asked the mode first* »). Le test
`test_keeping_the_mode_keeps_the_former_target_as_an_answer` et `test_keeping_the_former_target_is_a_new_choice_of_nothing`
affirment l'ancienne 753 : ils sont à **réécrire**, pas à contourner.

Le relevé d'entrée est à refaire au lancement : `grep -c "new choices"` sur `Resources/Cards/cards.json` rend **4**
impressions ; chacune est nommée dans « Livrée » avec ce qu'elle refait (cibles, mode) et son test.

## Tranches

- **T1 — 753 : tout se refait.** La réponse `target:{rang}:keep` n'est plus offerte sur un arrêt `new_choices`
  (`AnswerVerb` garde `keep` pour la 437.1.a et la 355.13, qui ne changent pas) ; l'ancienne cible est offerte parmi
  les candidates ; un rang dont la seule candidate légale est l'ancienne est pris d'office (355.10.d.2). Le mode se
  refait (déjà), **puis** chaque rang (déjà). Tests : Mystic Reversal re-cible à l'identique → `chosen` crie (754) ;
  l'ancienne cible seule légale → aucune question, `chosen` crie.
- **T2 — 753.2 : niée faute de choix.** Un item dont un rang n'a **aucune** cible légale : l'instruction `new_choices`
  est niée (`InstructionOutcome::Negated`), l'item garde toutes ses cibles, les instructions liées qui suivent
  s'exécutent (14.b). Test : la cible d'origine a quitté le Board et rien d'autre n'est légal.
- **T3 — 753.1 / 753.3 : les restrictions de l'item.** Relire ce que l'item porte (origine `facedown_zone`,
  `LimitedPlay`, un `MightBound`) et vérifier que l'offre de re-ciblage les applique. Si la restriction de la 811.1.d.3
  (une carte jouée depuis la face cachée cible au Battlefield d'où elle est jouée) **n'est écrite nulle part**, elle
  est un écart nommé de **ciblage** et non de nouveaux choix : hors périmètre, sa task à cadrer.
- **T4 — docblocks et écran.** `NewChoicesInstruction`, `NewChoicesReader`, `ChainItem#nouveaux-choix`,
  `AnswerVerb`, `RiftboundChoiceActions` sans un mot de l'ancienne 753 ; la disparition de « garder » consignée dans
  `plateau.md` (une réponse que l'écran dessinait).
- **T5 — mesure et documentation** : `make test`, `make stan`, `make cs-check`, `make docs-check`, `make rules-check`
  (recensement en dernier), couverture `var/set-coverage.php` attendue **inchangée** (261 / 1107 / 14), Lux / Garen
  graine par graine, ADR 0149, ancres moteur, `make moteur-index`, `make measures-index`.

## ⚖️ à trancher au lancement

**⚖️ n°1 — la portée de la 753.2.** Un item à deux rangs dont UN seul n'a aucune cible légale : **A** — l'instruction
entière est niée, l'item garde tous ses choix (la règle parle de l'instruction, pas du rang) ; **B** — le rang sans choix
est gardé, les autres se refont. **Recommandation A.**

**⚖️ n°2 — « garder » comme synonyme.** **A** — la réponse `keep` disparaît de l'arrêt `new_choices` : rechoisir
l'ancienne cible est un choix de cible comme un autre, et c'est ce qui fait crier la 754 ; **B** — `keep` reste offerte
et vaut « la même », avec le cri. **Recommandation A** : un synonyme est une seconde manière d'écrire la même ligne de
journal, et ce dépôt n'en veut pas.

## Sortie attendue

Les 4 impressions nommées avec leur test ; les trois lectures de l'ancienne 753 remplacées ; deux tests existants
réécrits et dits tels quels ; la 811.1.d.3 écrite ou nommée hors périmètre ; ADR 0149 ; couverture et Lux / Garen
publiés. **Les deux ⚖️ sont TRANCHÉS par Raulnet le 2026-10-11, au lancement, en option A** : l'instruction entière est niée
quand un rang n'a aucune cible légale (n°1) ; la réponse `keep` disparaît de l'arrêt `new_choices` (n°2).

## Livrée

**Livrée le 2026-10-11** sur `e5e9f450`. ADR [0149](../adr/0149-les-nouveaux-choix-se-refont-tous.md) ; aucun schéma
d'état, aucun CardAst.

<a id="releve-dentree"></a>
**Relevé d'entrée.** `grep -c "new choices" Resources/Cards/cards.json` rend bien **4** — mais ce sont 4 LIGNES, pas 4
impressions : **deux cartes**, chacune deux fois (`text` et `cardImage`).

| Impression | Ce qu'elle refait | Son test |
|---|---|---|
| `Mystic Reversal` (ogn-080-298) — « *Gain control of a spell. You may make new choices for it.* » | le mode (752.1) puis les cibles du sort volé | `MysticReversalNewChoicesTest` (7), `MysticReversalRemakesTheModeTest` (3), `GameSessionMysticReversalTest` (le chemin HTTP) |
| `Rebuttal` (ven-152-166) — « *… If you do, gain control of it and you may make new choices for it. Otherwise, counter it.* » | les mêmes, dans le `then` d'une porte de coût | compilation seule : `VendettaRanksOneHundredThirtyFourToOneHundredFiftySixTest` (« *gain control, new choices* » dans le `then`) — écart n°2 |

<a id="t1-tout-se-refait"></a>
**T1 — 753, tout se refait : corrigée.** `RiftboundTargetActions::forCandidates()` perd son `keep`, `keepId()` /
`isKeep()` disparaissent, `AnswerVerb` ne reconnaît plus `target:{rang}:keep` (`Keep` reste pour `predict:{rang}:keep`,
437.1.a / 412.1 / 355.13). `RiftboundTargetChoice::settle()` ne distingue plus « même mode / autre mode » : sur chaque
rang, l'ancienne cible est une candidate, une réponse unique est prise d'office (355.10.d.2), deux ou plus posent la
question. `PlayCard::announceNewTargets()` perd son `$former` : chaque cible crie `chosen`, la même comprise (754). Le
docblock faux de `NewChoicesInstruction` (« *les MODES ne se refont pas* ») est réécrit.

<a id="t2-niee-faute-de-choix"></a>
**T2 — 753.2, niée faute de choix : corrigée.** `NewChoicesReader::settle()` rend une issue à trois valeurs
(`NewChoicesSettlement` : `Asking`, `Made`, `Negated`). Un rang sans aucune réponse légale — ou un mode refait sans
aucun mode jouable — nie l'instruction entière (⚖️ n°1 en A) : l'item reprend TOUS ses choix d'origine (cibles et
modes, ceux déjà refaits défaits), rien ne crie, la résolution continue. Sur `Mystic Reversal` l'effet observable était
déjà celui-là (l'ancien code « gardait » la cible sans crier) ; ce qui change est le chemin du mode, et le nom.

<a id="t3-les-restrictions-de-litem"></a>
**T3 — 753.1 / 753.3 : déjà tenue, figée par un test.** La question de cible des nouveaux choix est la MÊME que celle de
la finalisation (`outstandingOn()`), donc elle lit la borne de la carte cachée (`facedownBound()` → `ChainItem::hiddenAt()`,
811.1.d.2) — et `hiddenAt()` lit la clef `location`, que `forgetTargets()` ne défait pas (752.2). Le `MightBound`
(355.9.b) relit les cibles des rangs ANTÉRIEURS, refaits dans l'ordre. Test neuf :
`test_a_spell_played_from_facedown_keeps_its_battlefield_for_the_new_choices`. **La 811.1.d.3** (le *play effect* d'un
PERMANENT caché, borné au Battlefield où il est JOUÉ) ne peut pas atteindre les nouveaux choix : les deux cartes visent
« *a spell* ». Le moteur la lit par `hidden_at` (où il était caché), ce qui diffère du « *played to* » seulement sous une
permission de jouer ailleurs : **écart de CIBLAGE, hors périmètre** (écart n°4).

<a id="t4-docblocks-et-ecran"></a>
**T4 — docblocks et écran : corrigée.** `NewChoicesInstruction`, `NewChoicesReader`, `ChainItem#nouveaux-choix`,
`AnswerVerb` (la ligne `target:{rang}:keep` de sa table), `RiftboundModeChoice#refaire-le-mode`,
`RiftboundTargetChoice#nouveaux-choix` / `#refaire-le-mode`, `PlayCard#nouveaux-choix`, `RiftboundPlayCardAction`
(`#refaire-une-cible`, `settleNewChoices()` neuve) et le commentaire du compilateur sur le « *may* ».
`RiftboundChoiceActions` ne citait pas l'ancienne 753 (sa `KEEP_SUFFIX` est celle de la 437.1.a) : rien à changer. La
disparition de « garder » est consignée dans `plateau.md#les-nouveaux-choix-au-navigateur`, zéro ligne de JS.

**Tests réécrits, tels quels :**

- `test_keeping_the_former_target_is_a_new_choice_of_nothing` → `test_rechoosing_the_former_target_is_a_choice_and_it_is_announced`
  (répondre la cible d'origine crie `chosen` sur elle, 754) ;
- `test_a_rank_with_no_other_legal_target_is_kept_without_a_question` →
  `test_the_former_target_alone_legal_is_rechosen_without_a_question_and_announced` (prise d'office ET cri) ;
- `test_keeping_the_mode_keeps_the_former_target_as_an_answer` → `test_the_same_mode_is_remade_and_its_target_too`
  (`Mesmerize`, mode « *an enemy unit* » rechoisi : l'unité d'origine est désormais amie du nouveau contrôleur, la seule
  ennemie est prise d'office et crie) ;
- `test_the_new_controller_retargets_the_spell_and_it_resolves_for_them` : `keepId(0)` offert → l'ancienne cible
  offerte, aucun `:keep`, et le cri de la nouvelle ;
- `GameSessionMysticReversalTest` : « `keep` a été servi au moins une fois » → `keep` n'est JAMAIS servi (ni en offre,
  ni dans `answers`), et l'ancienne cible est offerte ;
- `AnswerVerbTest` : `753 — target keep` passe des réponses à verbe aux identifiants SANS verbe.

Neufs : `test_no_legal_choice_negates_the_new_choices_and_the_item_keeps_its_own` (T2) et le test facedown (T3).

<a id="ecarts"></a>
### Écarts au cadrage, nommés

1. **« 4 impressions » sont 2 cartes** (relevé d'entrée ci-dessus).
2. **`Rebuttal` n'a aucun test de résolution** : son `new_choices` vit dans le `then` d'une `CostGatedInstruction`, que
   `EffectExecutor::payCostGate()` exécute par `perform()` — pas par la boucle qui s'arrête sur `NewChoicesInstruction`.
   Que l'arrêt soit atteint sur ce chemin n'est **pas vérifié** ici ; c'est un écart d'exécution d'une porte, pas de la 753.
3. **Le « *may* » n'a plus de réponse** : avant, « garder » partout valait décliner. Sans `keep` (⚖️ n°2 en A), décliner
   — ne rien refaire, donc ne rien crier (754) — n'est pas offert ; refaire à l'identique a le même état final, cri en
   plus. Un verbe `decline` sur l'arrêt serait un ⚖️ à lui.
4. **811.1.d.3** — hors périmètre, voir T3.
5. **L'écran garde un chemin mort** : `public/js/session/answers.js` compose encore `target:{rang}:keep` et
   `tests/js/unit/session-answers.test.js` l'affirme (sans serveur). Aucun scénario e2e (`tests/js/e2e/scenarios/*.json`)
   n'envoie `target:{rang}:keep` — les deux `:keep` qu'ils portent sont des `predict:0:keep`.
6. **Un rang dont la candidate dépend d'un rang antérieur** (355.9.b) peut se trouver sans réponse APRÈS une réponse du
   joueur : l'instruction est alors niée et sa réponse défaite (⚖️ n°1 en A, lu à la lettre). Aucune des deux cartes ne
   vise un tel sort dans le corpus mesuré.

## Mesures

<a id="couverture-226"></a>
### La couverture — `riftbound:effects:coverage` et `var/set-coverage.php`

| | avant (`e5e9f450`) | après (`37593ded`) |
|---|---|---|
| Global (avec effet / sans effet / refusées) | 261 / 1 107 / 14 | **261 / 1 107 / 14** |
| RAD | 28 · 150 · 14 | **28 · 150 · 14** |
| OGN · OGS · SFD · UNL · VEN | 84·269·0, 9·15·0, 45·243·0, 54·234·0, 41·196·0 | **identiques** |

**Écart nul**, carte par carte (`set-coverage.json` identique sur les 1 382 cartes) ; la sortie d'`effects:coverage` est
identique ligne à ligne.

<a id="cpu-226"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

| Paire | avant `e5e9f450` (V / D, pas, cartes jouées) | après `37593ded` | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |

**L'écart est nul**, graine par graine, et la sortie entière est identique hors durée (428,8 s avant, 508,5 s après).
**0 gel** (« Terminées 30/30 », « sans gagnant : 0 »). Aucune des deux listes ne porte `Mystic Reversal` ni `Rebuttal`.

<a id="gardes-226"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 501 tests, OK** (68 501 assertions) ; 3 notices PHPUnit, les mêmes qu'à la base — +2 tests (T2, T3), six réécrits (ci-dessus) |
| `make stan` / `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make docs-check` / `make moteur-check GAME=riftbound` | verts |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md` — `#le-controle-dun-sort` réécrit pour RUP5 (tout
  se refait, le cri sur la même cible) et une ancre neuve `#nouveaux-choix-nies` (753.2).
- `src/Plugin/Riftbound/.agent/plateau.md` — `#les-nouveaux-choix-au-navigateur` : « garder » n'est plus servi, le chemin
  mort d'`answers.js` consigné.
