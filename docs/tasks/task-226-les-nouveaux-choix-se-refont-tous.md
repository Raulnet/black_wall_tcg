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
