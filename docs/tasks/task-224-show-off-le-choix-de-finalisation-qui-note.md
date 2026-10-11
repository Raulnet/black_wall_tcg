# Task 224 — Show Off : le choix de finalisation qui note ce qu'il montre

**Cadrée le 2026-10-11**, la troisième et dernière des tasks de mot-clef que la
[217](task-217-accompagner-rup5.md#t3-show-off) a annoncées (Deploy — [222](task-222-deploy-le-mot-clef-et-le-jeton-bomb.md) —,
Disarm — [223](task-223-disarm-l-attack-trigger-a-valeur-sommee.md) —, puis Show Off). Part au merge de la 223 (`main`
`a8ab4a7e` : 260 / 1097 / 10, **RAD 27 · 140 · 10**, les cinq Sets publiés à 0 refusée). Numérotation **RUP5** partout
(relue au `grep -nE "^NNN\."` dans `document/sections/` : la 832 dans `800-keywords.md`, la 355 dans `349-playing-cards.md`,
la 425 et la 437 dans `408-game-actions.md`, la 187 dans `179-tokens.md`). Règles inchangées : code générique (le
mot-clef est écrit UNE fois, par sa règle, jamais par carte), relevé d'entrée refait au lancement, **une carte entre entière
ou pas du tout** et une carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS (les remontées d'écran dans `plateau.md`), `riftbound:playbook:derive` rejoué en T5. Les numéros libres : **ADR 0147,
schéma d'état 1.102, CardAst 2.188**.

**Le mot-clef est DÉCLARÉ, pas écrit** : la 216 l'a mis au `KeywordDictionary.json` (`show_off`, 832, `modifies:
dependent_ability`) ; `make keywords-discover` rend 0 terme inconnu. La grammaire refuse les trois impressions au même mot
(`keyword 'show_off' with trailer has no KeywordAbilityResolver mapping`, `KeywordAbilityResolver::resolve()` tombe au
`default`), puis la condition liée « *if you showed off …* » (`embedded "if" condition did not match a recognized shape`).
Cette task écrit la mécanique.

## La règle (832, 832.1.b-d, 832.1.c.1-4, 832.1.d.1, 832.2, 832.2.a, 832.3 ; 355.1, 355.7, 355.15 ; 425.1 ; 359.3.e.14)

```
832.1.     Show Off is a Passive Ability keyword.
832.1.b.   Show Off is formatted as "[Show Off] [Object]."
832.1.b.1. The "[Object]" in this ability could be one object or multiple; object/s of a given type; or it could have
           further specifications on qualities of the object/s. The object in question could be Game Objects on the
           board or cards in hand.
832.1.c.   Show Off is functionally short for "As you play [me/this], you may reveal [Object] from your hand and/or pick
           [Object] from among friendly game objects on the board."
832.1.c.1. Showing Off one or more Cards or Game Objects in this way can be referenced by linked abilities and
           instructions.
832.1.c.2. The decision of whether or not to Show Off is made by the controller of the chain item with Show Off during
           the process of finalizing it. See rule 355.
832.1.c.3. If [Object] is a set …, that set can be composed of Game Objects on the board as well as Cards in hand …
832.1.c.4. If some or all of the [Object] set leave the appropriate zones during the finalization process after being
           shown off, it will not prevent the source of the Show Off ability from becoming a Finalized Chain Item.
832.1.d.   Linked abilities and instructions can reference information about the shown off object/s.
832.1.d.1. The information referenced in this way is checked when the card/s in question are shown off during
           finalization. Any later changes to the shown off objects will not be considered.
832.2.     Multiple instances of Show Off are treated separately.
832.3.     Show Off, and whether or not a card has Show Off, is a characteristic of the card …
355.1.     If the card has an effect that specifies a choice or instructs an action that is not a cost "As I am played,"
           or "As you play me," those choices or actions are made or performed now.
355.7.     … If a card Picks one or more specific Game Objects, Players, or zones, they are not Targeted.
355.15.    These choices cannot be changed after this step unless instructed to by a spell or ability.
425.1.     Revealing is the act of presenting a card to all players from a zone that one or more players do not have
           access to the information of.
```

**Une phrase, et chacun de ses mots est un site du moteur** :

1. **« *As you play [me/this], you may* »** (832.1.c, 832.1.c.2, 355.1) : un choix de l'**étape 2** du Process of Play,
   OPTIONNEL, pris par le contrôleur de l'item — la famille exacte du coût additionnel optionnel (355.1.a,
   `SuspensionStage::OptionalCost` `#jamais-auto-repondu` : la question s'ouvre TOUJOURS, décliner est une réponse). Un
   **nouvel arrêt** `SuspensionStage::ShowOff` (`show_off`), posé dans `PlayCard` juste après `OptionalCost` et AVANT
   `Target` (355.1 précède la 355.5 ; et la 832.1.d.1 fige ce que les cibles liront). Sa réponse est figée par la 355.15
   dans `ChainItem::$choices` (`#choices`), comme `additional`, `mode:`, `location`.
2. **« *reveal [Object] from your hand and/or pick [Object] from among friendly game objects on the board* »** (832.1.c,
   832.1.b.1, 832.1.c.3) : UNE question, UNE population en deux parts — les cartes de la main qui répondent à l'« *[Object]* »
   (425.1 : révéler ne déplace rien, 425.1.a.2) ET les objets amis du Board qui y répondent. Une offre masquée au siège
   adverse pour sa part de main (`asksForACardInHand()` vrai, la stance de la 423.1.a) et publique pour sa part de Board
   (107.1.d). L'« *[Object]* » est un `TargetRequirement` ordinaire (type, coût borné `TargetCostBound`, « *another* »
   `TargetExclusion`) lu dans DEUX zones (`TargetZone::Hand` et le Board) — ce que `RiftboundTargetView` sait déjà
   énumérer pour l'une et l'autre.
3. **« *pick* » n'est PAS « *choose* »** (355.7, 355.10.a) : l'objet montré n'est pas une cible — aucune clef `target:`,
   aucun cri `chosen` (809.1.c compte les « *choose* », `GameEvent::Chosen` `#un-cri-par-cible`), aucune restriction de
   ciblage (« *can't be chosen* ») ne s'y oppose, et la 359.3.e.2 ne le rend jamais illégal : la 832.1.c.4 dit qu'il peut
   même partir pendant la finalisation sans rien empêcher. La clef est `shown_off:{rang}` (832.2 : une par instance du
   mot-clef), le précédent de `paid_designation` (`#lobjet-du-cout`, « *ce n'est pas une cible, donc pas une clef
   `target:`* »).
4. **« *information … checked when … shown off* »** (832.1.d.1) : la NOTE — la Might courante (710) et le coût de Power
   de l'objet au moment où il est montré, posés sur l'item avec l'instance (le modèle est `DepartureNote` /
   `noted_might:{rang}` `#la-might-notee`, 808.1.d.3 : « *note its location, its attributes…* »). Rien ne redérive une
   caractéristique d'il y a trois réactions, donc elle se STOCKE : `chain.items[].choices["shown_off:{rang}"]` porte
   `{instanceId, might, energyCost, powerCost, cardTypes}` — **schéma d'état 1.102** (ADR 0147), et le même fait sur le
   cri `card_played` (site 6). Un `DerivedAmount::ofShownOffStat(rang, DerivedStat)` lit la note, jamais l'objet ; la
   lecture qui n'a rien à lire rend `null` et l'instruction est Ignorée (359.3.e.6).
5. **« *If you showed off [a X]* »** (832.1.c.1, 832.1.d, 359.3.e.14) : une condition NOMMÉE sans sujet de plateau —
   `showed_off`, avec un filtre optionnel sur ce qui a été montré (« *a unit* », « *a card* », rien) — la forme exacte de
   `paid_additional_cost` (`AdditionalCostWasPaid` : « *ne pose aucune question au plateau* », `ConditionalAmountShape`
   `#trois-noms` : « *aucun sujet — c'est la DÉCISION de l'étape 2* »). Absente = `false`, et ce n'est pas une prudence
   (`#absente-repond-non`).
6. **DEUX lecteurs, UN fait** (`AdditionalCostWasPaid` `#deux-lecteurs-un-fait`) : l'effet du SORT relit l'item
   (`Primordial Roar`, `Rousing Display`), la déclenchée de pose (« *When you play me, if you showed off a card* »,
   `The Empyrean`) ne le peut plus (337.2) — donc `PlayCard::begin()` pose le fait `shown_off` sur le cri `card_played`
   aussi (`EventFact::ShownOff`, la note entière), et les deux lecteurs lisent la même clef.
7. **832.2 — plusieurs instances, séparées** : le rang est celui du mot-clef sur la carte ; aucune carte du corpus n'en
   porte deux, le code est écrit pour N et le test le vérifie avec un artefact à deux `[Show Off]`.
8. **832.3 — une caractéristique** : « *a-t-elle Show Off* » se lit dans `hasKeywordIds` comme les sept déclenchés ;
   aucun filtre du corpus ne la demande, rien à écrire.

<a id="releve-224"></a>
## Le fait — RELEVÉ (main `a8ab4a7e`, publié par la 223 `#releve-show-off` ; à refaire au lancement)

**3 impressions, 3 noms**, toutes refusées `unsupported_ability` · `unresolved`. Aucune liste de deck, aucun scénario e2e
ne les porte. Deux tests TÉMOINS les tiennent pour « un sort que le moteur ne sait pas exécuter » (site des ⚖️ ci-dessous).

| Carte | Impression | Type | Coût | L'« *[Object]* » | Ce que la carte porte EN PLUS | Tranche |
|---|---|---|---|---|---|---|
| `Primordial Roar` | rad-082-167 | spell | 4 E, 2 P | « *a unit* » (main OU Board) | « *If you showed off a unit, deal damage equal to that unit's Might to a unit* » — la Might NOTÉE (832.1.d.1, l'exemple de la règle), une cible ordinaire pour les dégâts | T1 + T2 |
| `The Empyrean` | rad-060-167 | unit (Dragon, 8 M) | 8 E | « *a card* » (« *pick ANOTHER friendly one* ») | « *When you play me, if you showed off a card, [Predict] equal to its Power cost, then draw 2* » — le coût de Power NOTÉ, lu par la déclenchée de pose (site 6) ; `Predict X` existe (`SuspensionStage::Predict`, 437.1.a) | T3 |
| `Rousing Display` | rad-127-167 | spell | 5 E | « *a card with Energy cost 7 or more* » (`TargetCostBound`) | « *Play two 1 [M] Recruit unit tokens to your base. If you showed off, play four to your base instead* » — un montant conditionnel (`ConditionalAmountShape`, la forme de « *If you paid the additional cost, … instead* ») sur le `create_object` du Recruit (187.1) ; **le texte finit par « *instead.disa* »**, coquille de la source | T4 |

<a id="arbitrages-224"></a>
## ⚖️ tranchés d'avance

1. **Un arrêt, une question, deux parts de population** (832.1.c « *and/or* ») : pour un « *[Object]* » au singulier, montrer
   est révéler UNE carte de la main OU désigner UN objet ami du Board. Une seule offre (`show_off:{rang}:{instanceId}` et
   `show_off:{rang}:decline`), jamais deux arrêts. Un « *[Object]* » pluriel (832.1.c.3, « *five units with different
   names* ») n'est imprimé nulle part : écrit pour N dans la population, pas dans l'offre — nommé en écart si le coût dépasse.
2. **Ce qui se note** (832.1.d.1) : ce qu'une instruction liée du corpus lit — Might courante (710, `Primordial Roar`),
   coût de Power (`The Empyrean`) et, pour que « *if you showed off a unit* » se lise sans l'objet, ses types de carte ; le
   coût d'Energy s'y ajoute parce que l'« *[Object]* » de `Rousing Display` en parle. Rien de plus : « *on ne stocke que
   ce que rien ne redérive* », et une caractéristique de plus se rajoute à la clef sans changer de forme.
3. **La coquille « *instead.disa* » de rad-127** : une correction du NORMALISEUR, clefée par l'id ET par la faute, sur le
   modèle exact de `#les-noms-corriges` (`NAME_CORRECTIONS`, task-188 : « *le jour où la source se corrige, elle ne
   s'applique plus et ne masque rien* ») — `TEXT_CORRECTIONS['rad-127-167']['instead.disa' => 'instead.']`, ancre
   `#les-textes-corriges`, et un test qui dit que la correction est encore nécessaire. Jamais `cards.json` à la main, jamais
   une tolérance de grammaire (un mot sans sens n'a pas de forme à tolérer, à l'inverse du « ). » de la 223). MESURÉE : le
   diff de corpus ne bouge que pour rad-127.
4. **Les deux tests témoins changent de carte** (la stance de l'écart 10 de la 223) : `RiftboundPlayableCardsTest::REFUSED_BY_TARGETING`
   et `GameSessionPlaySpellTest::UNPLAYABLE_SPELL` tiennent `Primordial Roar` ; **`Hexplosive Minefield` (rad-142-167,
   spell, 2 E 1 P, `unparsed_context:kill`, refus nommé de la 222)** la remplace — le seul sort RAD encore refusé après
   cette task, même couche `not_executable`. Son docblock gagne la ligne « *a remplacé … le 2026-10-11 (task-224)* ».
5. **`Predict` « *equal to its Power cost* »** : `DerivedStat` gagne `PowerCost` (il n'a que `Might`, `EnergyCost`,
   `MarkedDamage`), lu sur la NOTE et jamais sur la carte (832.1.d.1). Un coût de Power nul ou absent prédit 0 : zéro est une
   réponse (437.1.a « *any number* », `#predict`), le `Predict` ne s'ouvre pas et « *then draw 2* » s'exécute.
6. **Le rang d'une capacité liée à une instance** (832.2.a) : une seule instance par carte au corpus, donc « *showed off* »
   se lie au rang 0 ; écrit pour N par le rang du mot-clef dans l'ordre d'impression. Pas de ⚖️ ouvert.

## Les seconds textes (T2 / T3 / T4), chacun avec ce qu'il demande

- **`Primordial Roar`** (T2) : « *deal damage equal to that unit's Might to a unit* » — un `deal_damage` dont l'amount est
  `DerivedAmount::ofShownOffStat(0, Might)` (site 4) et dont la cible est un `target:` ordinaire (355.5) ; sans objet montré,
  la condition `showed_off(unit)` est fausse et rien ne se passe. L'exemple de la 832.1.d.1 est le test : montrée à 4 M,
  réduite de 2 en réaction (`Frigid Touch` ou un modificateur posé par le test), le sort inflige 4.
- **`The Empyrean`** (T3) : la déclenchée de pose lit le FAIT du cri (site 6) ; `Predict X` avec `X = ofShownOffStat(0,
  PowerCost)` ; « *pick another friendly one* » exclut la source (`TargetExclusion`, `another`) — une unité qui se joue n'est
  pas encore sur le Board, donc l'exclusion ne mord que sur sa part de main (la carte elle-même y est encore à l'étape 2).
- **`Rousing Display`** (T4) : « *Play two … If you showed off, play four … instead* » = un `create_object` de 2 dont le
  montant conditionnel passe à 4 sous `showed_off` (sans filtre) ; la coquille corrigée au normaliseur (⚖️ 3) AVANT que la
  grammaire ne lise la ligne. « *to your base* » est la Location de création déjà écrite (187.1, `CreatedToken`).

## Ce qui existe (fichiers)

- `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php` — le `match` par `keywordId` ; `show_off` y gagne sa
  branche (`buildShowOff()` : l'« *[Object]* » lu comme un `TargetNode` par `TargetPhraseParser`, zone `hand_or_board`).
- `src/Plugin/Riftbound/Ast/Grammar/InEffectConditionParser.php` — les formes « *if …* » ; `showed_off` est une `named`
  avec un filtre optionnel (CardAst 2.188 : le nœud `show_off` et la condition `showed_off`).
- `src/Plugin/Riftbound/Game/Play/SuspensionStage.php` — seize arrêts ; `ShowOff` est le dix-septième, docblock sur le
  modèle d'`OptionalCost` (`#jamais-auto-repondu`) et de `Predict` (`asksForACardInHand()`).
- `src/Plugin/Riftbound/Game/Play/PlayCard.php` — l'étape 2 (`OptionalCost` l. ~2228, `Target` l. ~2437) ; `begin()` pose
  les faits du cri `card_played`.
- `src/Plugin/Riftbound/Game/Chain/ChainItem.php` — `#choices`, les préfixes (`NOTED_MIGHT_PREFIX`, `PAID_DESIGNATION`,
  `REVEALED_PREFIX`) ; `SHOWN_OFF_PREFIX`.
- `src/Plugin/Riftbound/Game/Action/DepartureNote.php` — la note prise avant un départ (808.1.d.3) : le modèle de la note.
- `src/Plugin/Riftbound/Game/Effect/Condition/AdditionalCostWasPaid.php` — le modèle de `ShowedOff`.
- `src/Plugin/Riftbound/Game/Effect/DerivedAmount.php`, `DerivedStat.php` — `ofShownOffStat()`, `PowerCost`.
- `src/Plugin/Riftbound/Game/Trigger/EventFact.php` — `ShownOff` ; `EventDictionary.json` (le fait sur `card_played`).
- `src/Plugin/Riftbound/Service/GameSetup/ConditionalAmountShape.php`, `PaidCostChoiceShape.php` — la décision de
  l'étape 2 lue par un montant et par une désignation.
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetView.php` et les énumérateurs de choix (`RiftboundDiscardChoice`,
  `RiftboundPredictChoice`) — le modèle de `RiftboundShowOffChoice` (une VUE, ADR 0065 : aucune stratégie).
- `src/Plugin/Riftbound/Analyzer/RiftboundCardNormalizer.php` — `#les-noms-corriges`.
- `src/Plugin/Riftbound/Game/Boardgame.php` — `SCHEMA_VERSION` 1.101 → 1.102 ; `src/Plugin/Riftbound/.agent/database.md`
  (la table des versions) ; `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` — 2.187 → 2.188.
- Tests témoins à faire changer de carte : `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php`
  (`REFUSED_BY_TARGETING`, l. ~2471), `tests/Api/GameSessionPlaySpellTest.php` (`UNPLAYABLE_SPELL`, l. ~127).

## Tranches

- **T0 — relevé et mesure « avant »** : refaire le relevé (3 / 3), vérifier qu'aucune liste de deck ni e2e ne porte ces
  cartes, mesurer `effects:coverage`, `var/set-coverage.php`, `ast-report`, Lux / Garen (30 graines) sur la base.
- **T1 — le mot-clef, écrit une fois** : la grammaire (`show_off` + « *[Object]* », CardAst 2.188), le compilateur
  (`unsupported_keyword:show_off` tombe), l'arrêt `ShowOff` dans `PlayCard` (sites 1-3), la note et le fait (sites 4-6,
  schéma 1.102, ADR 0147), la condition `showed_off`, la vue de choix. **Mesure après T1** : les trois impressions
  compilent-elles déjà ? (`Rousing Display` non, par la coquille ; `The Empyrean` non, par `PowerCost`.)
- **T2 — `Primordial Roar`** : `ofShownOffStat(Might)`, le test de la 832.1.d.1.
- **T3 — `The Empyrean`** : `DerivedStat::PowerCost`, le fait lu par la déclenchée de pose, `Predict` à 0 = pas d'arrêt.
- **T4 — `Rousing Display`** : la correction du normaliseur (⚖️ 3, mesurée seule au diff), le montant conditionnel.
  **Mesure après T4**.
- **T5 — gardes** : `make test`, `stan`, `cs`, `test-suites-check`, `db-e2e`, `keywords-discover`, `docs-check`,
  `moteur-check GAME=riftbound`, `check-anchors`, `rules-check`, `playbook:derive` (0 écrit), Lux / Garen sur le code
  commité (identique graine par graine : aucun deck de mesure ne porte ces cartes).
- **T6 — documentation** : le dossier (Livrée, écarts nommés, Mesures, Journal des .agent), l'ADR 0147, les ancres moteur
  (`SuspensionStage`, `ChainItem`, `DerivedAmount`, la condition, le normaliseur) + `MOTEUR_INDEX.md`, `plateau.md` (ce que
  l'écran ne montre pas : l'offre masquée, l'objet montré, la note), la ligne 1.102 de `database.md`, `CARDAST.md`
  (2.188), `make adr-index`, `make measures-index`, `docs/rules-citations.md` en dernier commit ; et **le relevé des sept
  refus RAD restants** avec leur raison et leur coût (Neeko → [221](task-221-neeko-blending-in-trois-legendes-declarees-a-la-construction.md),
  les six de la [222](task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#refusees-222)).

## Sortie attendue

- **RAD 27 · 140 · 10 → 27 · 143 · 7** ; global 260 / 1097 / 10 → 260 / 1100 / 7 ; les cinq Sets publiés à 0.
- `make ast-report` : 18 → ~14 diagnostics (`show_off` ×3, la condition ×3 et le « *.disa* » tombent), 4 `_unparsedContext`,
  26 → ~23 cas de `report-gaps`.
- `make test` : 4 480 → ~4 495 ; Lux / Garen identique graine par graine ; 0 gel.
- Diff de corpus : rad-082, rad-127, rad-060 seules (et rad-127 seule pour la correction du normaliseur).
- Consommés : ADR 0147, schéma 1.102, CardAst 2.188 ; libres après : **ADR 0148, 1.103, 2.189**.

## Livrée

**Livrée le 2026-10-11, les 3 impressions entrent** (3 noms sur 3), aucune ne garde de refus. **Schéma d'état 1.102**
(l'arrêt `show_off`, la clef `shown_off:{rang}`, le fait `shown_off`), **CardAst 2.188** (`KeywordAbilityNode.object`, la
condition `showed_off`, le rôle `shown_off`), [ADR 0147](../adr/0147-schema-1-102-et-cardast-2-188-show-off-la-note-de-lobjet-montre.md).
Le prochain ADR est **0148**, le prochain schéma d'état **1.103**, le prochain CardAst **2.189**. Aucun ⚖️ rouvert. Zéro
ligne de JS, aucune ligne dans `Game/Decision/`. Numérotation RUP5 partout.

- **T0 — le relevé** ([`#releve-dentree-224`](#releve-dentree-224)) : les 3 impressions avaient le refus que le tableau du
  fait leur donne (`unsupported_ability` · `unresolved`, « *keyword 'show_off' with trailer has no KeywordAbilityResolver
  mapping* ») ; aucune liste de `Resources/Decks/*.txt` ni scénario de `tests/js/e2e/` ne porte l'une d'elles ; deux tests
  TÉMOINS la tenaient (`Primordial Roar`).
- **T1 — le mot-clef, écrit une fois** (832.1.b, 832.1.c, 832.1.c.2, 832.1.d.1, 832.2, 355.1, 355.7). La grammaire lit
  « *[Show Off] [Object]* » comme un `keyword` qui porte `object` — l'objet de « *reveal [Object]* », lu par la grammaire
  de l'effet (types, borne de coût) — et « *if you showed off [a X]* » comme la condition nommée `showed_off`
  (`InEffectConditionParser::tryParseShowedOff()`). L'arrêt `SuspensionStage::ShowOff` (`#show-off`) s'ouvre TOUJOURS sur
  l'item Pending, avant les modes et les cibles (`RiftboundPlayCardAction` `#show-off-avant-tout`) ; `RiftboundShowOffChoice`
  (`#deux-parts`) énumère UNE offre à deux parts — la main, les permanents amis du Board — plus `decline`, masque la part
  de la main à l'autre siège et prend la NOTE à la réponse (`ShownOffNote` `#ce-qui-se-note` : Might courante, coût
  d'Energy, coût de Power, types) ; `PlayCard::answerShowOff()` la fige (`ChainItem` `#lobjet-montre`, `shown_off:{rang}`,
  jamais `target:`). Le fait `shown_off` est DÉRIVÉ de ces clefs (`ChainItem::playFacts()`) et porté par l'effet du sort
  et par le cri `card_played` — qui, pour un permanent à `[Show Off]`, part à la décision (`PlayCard`
  `#le-cri-attend-le-montre`). `ShowedOff` (`#deux-lecteurs-un-fait`) le lit, relevée dans la Condition d'une déclenchée de
  pose (`TriggerEventConditionShape` `#lobjet-montre`). L'attente est `choice` (projection, routeur, `show_off:`), et un
  siège CPU répond par `OptionalCostPolicy::performs()` (`RiftboundAdvanceSession` `#montrer`).
- **T2 — `Primordial Roar`** : « *deal damage equal to THAT UNIT'S Might TO A UNIT* » — le possessif relu au rôle
  `shown_off` (`AstAssembler` `#lobjet-montre`), `DerivedAmount::ofShownOffStat(0, Might)` (`#la-note-de-lobjet-montre`) ;
  la branche qui DÉSIGNE se tranche à l'étape 2 (`ShownOffBranchShape`), et une réponse qui laisserait l'instruction sans
  cible légale n'est pas offerte (`RiftboundShowOffChoice` `#la-355-8-apres-le-montre`). Le test de la 832.1.d.1 : montrée
  à 3 [M], l'unité quitte le Board avant la résolution, le sort inflige 3.
- **T3 — `The Empyrean`** : `DerivedStat::PowerCost`, lu sur la note seule ; le nombre d'un `[Predict]` dérivé se lit à
  l'arrêt (`EffectExecutor` `#le-nombre-dun-arret`) — 0 n'ouvre aucune question et « *then draw 2* » s'exécute (⚖️ n°5).
- **T4 — `Rousing Display`** : la coquille « *instead.disa* » corrigée au normaliseur (`RiftboundCardNormalizer`
  `#les-textes-corriges`, `TEXT_CORRECTIONS`, clefée par l'id et la faute, et un test qui dit qu'elle est encore
  nécessaire) ; « *play four to your base instead* » est le `create_token` du pas d'avant répété
  (`SequenceEffectParser::tryParseCountOverrideOfPreviousToken()`), tranché à l'étape 2 (`ShownOffBranchShape`
  `#au-lieu-du-pas-precedent`).
- **T5 — la mesure** ([`#mesures`](#mesures)) et **T6 — la documentation** (ce dossier, ADR 0147, quatre ancres moteur,
  `plateau.md` `#un-show-off-a-lecran`, la ligne 1.102 de `database.md`, `docs/CARDAST.md`, et
  [le relevé des quatorze refus RAD restants](#releve-des-refus-rad)).

Les parties scénarisées : `RadianceShowOffKeywordTest` (8 — les trois cartes compilent ; Primordial Roar et la note
832.1.d.1 ; décliner ; The Empyrean prédit le coût de Power noté ; Predict 0 ; sans montrer, aucune déclenchée ; Rousing
Display 4 contre 2 et la borne de coût ; 832.2 et la relecture qui LÈVE), `GameSessionShowOffTest` (2 — l'attente par
HTTP et son masquage ; un siège CPU décline et le journal le nomme), `RiftboundCardTextCorrectionTest` (2).

<a id="ecarts-224"></a>
### Écarts au cadrage, nommés

1. **Le cri `card_played` d'un permanent à `[Show Off]` part à la DÉCISION, pas dans `begin()`** (site 6 du cadrage) :
   `begin()` pose l'item et crie avant que l'arrêt ne s'ouvre, donc il ne peut pas porter une réponse qui n'existe pas
   encore. Le cri est extrait (`PlayCard::announcePermanentPlayed()`) et part à la dernière réponse ; pour un permanent
   sans `[Show Off]`, rien ne bouge. Une reprise (445.2.a) avant la réponse ne crie rien, et la retire l'arrêt.
2. **Le fait `shown_off` porte la note en JSON**, ou `false` : une charge utile (`EventFacts`) ne porte que des scalaires.
   Il n'est pas STOCKÉ sur l'item (`$facts` y est en lecture seule et posé à la pose) mais DÉRIVÉ de ses clefs
   (`ChainItem::playFacts()`) : un seul stockage, deux lecteurs.
3. **`asksForACardInHand()` reste FAUX** (le cadrage le voulait vrai) : ce prédicat est celui de `RiftboundDiscardChoice`,
   qui décrirait la main entière devant une question qui n'en veut qu'une partie et sans le Board. Le masquage de la part
   de la main est porté par le `detail` de l'énumérateur propre (`RiftboundShowOffChoice::detail()`), la stance de
   `pendingTargetIsPrivate()`.
4. **`Primordial Roar` n'est pas un `conditional` de résolution** : une branche ne sait pas désigner
   (`conditional:then:deal_damage`), et la décision de l'étape 2 précède la cible (355.1 avant 355.5). La branche se
   TRANCHE sur l'artefact par les choix figés (`ShownOffBranchShape`, la forme de `PaidCostChoiceShape`) ; une réponse
   après laquelle la cible n'aurait aucun choix légal n'est pas offerte (355.8). La compilation sans choix (l'offre, la
   couverture) valide la branche gardée (`#chaque-branche`).
5. **`Rousing Display` n'est pas lu par `ConditionalAmountShape`** : « *play four … instead* » remplace un `repeat` que le
   compilateur déroule en DEUX pas, et la garde de résolution (`#une-branche-a-la-place`) ne griserait que le dernier — une
   garde de pas ne lit d'ailleurs pas la charge utile (`EffectStep::isActiveOn()`). Le remplacement se tranche à l'étape 2
   comme celui de `Primordial Roar` (`#au-lieu-du-pas-precedent`). `ConditionalAmountShape` et `TriggerConditionShape`
   lisent quand même `showed_off` (un « *deal 2 … instead* » sous Show Off y trouverait sa lecture).
6. **CardAst 2.188 porte UN champ de plus que le cadrage** : le rôle de référence `shown_off` (« *that unit's Might* »,
   « *its Power cost* »), relu par une passe finale d'`AstAssembler` (`#lobjet-montre`) — les passes d'antécédent
   ordinaires le remplissaient AVANT avec le seul candidat qu'elles voient (la cible du même pas, l'objet du fait
   `card_played`). « *Play four to your base* » ne fait naître aucun champ.
7. **« *pick ANOTHER friendly one* » (`The Empyrean`) n'écrit aucune exclusion** : « *another* » n'est que dans le rappel,
   et la carte est sur la Chain à l'étape 2 (`begin()` l'y a mise), donc ni sa part de main ni sa part de Board ne la
   contiennent.
8. **La part du Board de « *a card* » est ses PERMANENTS** (Unit, Gear — 133.4.a.2) : le balayage du Board de
   `RiftboundTargetView` n'atteint ni une rune, ni une Legend, ni un Battlefield. Le moteur offre moins que la carte
   (une rune montrée prédirait 0), jamais plus.
9. **Le coût de Power noté est la somme des Power imprimés** (de domaine et `[A]`), et les types notés sont filtrés sur
   les classifications (133.3) — `cardTypesOf()` rend aussi les tags.
10. **Le rang lu par la condition est 0** (⚖️ n°6) : la 832.2.a lie un « *if you showed off* » NU à TOUTES les instances
    de la carte ; une seule au corpus, donc la lecture est la même. 832.2 est tenue par un test d'item, de fait et de
    condition à deux rangs — aucune carte du corpus n'en porte deux, et un artefact synthétique demanderait une carte
    synthétique au corpus.
11. **Un siège CPU répond par `OptionalCostPolicy::performs()`** (le « *you may* » nu de la 383.3.a.3), sans politique
    neuve ; une politique qui accepterait montrerait le premier objet offert (un aveu), et `lookAhead()` remplace les deux.
12. **Le nombre d'un `[Predict]` dérivé se lit à l'arrêt** (`EffectExecutor::amountAtTheStop()`) : la suspension de la
    437.1 se pose avant que `perform()` ne résolve le montant.
13. **La coquille a été corrigée pendant la grammaire de T1**, et la mesure « après T1 seul » est reconstituée sur le
    même code en neutralisant les seconds textes : la lecture `shown_off` de `DerivedAmountShape` remise en refus (T2,
    T3) et le `cards.normalized.json` de `main` (T4, la coquille) — puis restaurés ([`#t1-seul`](#t1-seul)).
16. **La 224 a été REBASÉE sur l'import de 15 cartes Radiance** (`main` `6ba4020b`, corpus 1 382 cartes à la couverture)
    après ses tranches T1–T4 : la base de toutes les mesures est `6ba4020b` et non `293f8dc8`, et elle a été REJOUÉE —
    une copie détachée de `6ba4020b` sous `var/base`, son propre autoload, ses propres artefacts. Le rebase n'a eu aucun
    conflit ; `app:riftbound:cards:normalize` rejoué rend `cards.normalized.json` à une ligne de `main` (rad-127). Les
    sept refus de l'import restent nommés tels quels ([`#releve-des-refus-rad`](#releve-des-refus-rad)).
14. **Numéros relus** (RUP5) : 107.1.d, 108.7, 133.3, 133.4.a.2, 158.2, 163, 187.1, 337.2, 355.1, 355.5, 355.7, 355.8,
    355.10.d, 355.15, 356.4.f.1, 359.3.e.6, 359.3.e.14, 359.3.f.2, 383.2.a.1, 383.3.a.3, 420.4.a, 425.1, 425.1.a.2,
    437.1, 437.1.a, 445, 710, 832.1.b.1, 832.1.c.1, 832.1.c.4, 832.1.d.1, 832.2.a, 832.3.
15. **L'écran** ne sait pas rendre cette question (une rangée mêlant main et Board, « *ne rien montrer* », la carte
    révélée, la note) : remontée consignée, `plateau.md` `#un-show-off-a-lecran`.

<a id="mesures"></a>
## Mesures

**La base de mesure est `main` `6ba4020b` — l'import des 15 cartes Radiance —, et non `293f8dc8`** sur lequel la task a été
cadrée ([écart n°16](#ecarts-224)). L'« avant » est REJOUÉ sur une copie détachée de `6ba4020b` (`var/base`, son autoload,
ses artefacts régénérés), sur la même base de données.

<a id="releve-dentree-224"></a>
### Le relevé d'entrée (cadrage `293f8dc8`, puis base `6ba4020b`)

Sur `293f8dc8` : couverture 260 / 1 097 / 10, RAD 27 · 140 · 10 ; `make ast-report` 18 / 4 / 26. Les 3 impressions avaient
le refus que le tableau du fait leur donne, mot pour mot ; aucune liste de `Resources/Decks/*.txt` ni scénario de
`tests/js/e2e/` ne porte l'une d'elles. Sur `6ba4020b` (1 382 cartes à la couverture) : 260 / 1 105 / 17, RAD 27 · 148 · 17 —
les 7 refus de plus sont les cartes de l'import ; `make ast-report` 23 / 5 / 34.

<a id="t1-seul"></a>
### Après T1 seul — le mot-clef, sans second texte

| | avant (`6ba4020b`) | après T1 |
|---|---|---|
| Global (avec effet / sans effet / refusées) | 260 / 1 105 / 17 | **260 / 1 105 / 17** |
| RAD | 27 · 148 · 17 | **27 · 148 · 17** |
| Refus des trois | `unsupported_ability` · `unresolved` ×3 | `Primordial Roar` `unsupported_node` · `stat_ref:might:shown_off` ; `The Empyrean` `unsupported_node` · `stat_ref:power_cost:shown_off` ; `Rousing Display` `unsupported_node` · `unresolved` (la coquille) |

Le mot-clef seul ne fait entrer aucune carte : chacune porte un second texte qui lit l'objet montré ou bute sur la coquille
— la prédiction du cadrage pour `The Empyrean` et `Rousing Display`, et `Primordial Roar` avec elles (sa Might notée est
T2). Reconstitué sur le même code ([écart n°13](#ecarts-224)).

<a id="couverture-224"></a>
### La couverture — `riftbound:effects:coverage` et `var/set-coverage.php`

| | avant (`6ba4020b`) | après T1 | après (code commité) |
|---|---|---|---|
| Global (avec effet / sans effet / refusées) | 260 / 1 105 / 17 | 260 / 1 105 / 17 | **261 / 1 107 / 14** |
| RAD | 27 · 148 · 17 | 27 · 148 · 17 | **28 · 150 · 14** |
| OGN · OGS · SFD · UNL · VEN | 0 refusée | 0 refusée | **0 refusée** (inchangés : 84·269, 9·15, 45·243, 54·234, 41·196) |

`Rousing Display` entre AVEC effet ; `Primordial Roar` SANS effet à la couverture — compilée sans choix, sa seule
instruction est la branche que montrer fait exister (`ShownOffBranchShape`), donc l'effet est vide tant que rien n'est
montré, et la branche est validée gardée (`#chaque-branche`) ; `The Empyrean` sans effet (une unité dont la capacité est
déclenchée). La sortie attendue du cadrage (27 · 143 · 7 sur `293f8dc8`) se lit donc 28 · 150 · 14 sur `6ba4020b` : +3
exécutables, dont une avec effet. Les 14 refus restants :
[`#releve-des-refus-rad`](#releve-des-refus-rad).

<a id="ast-224"></a>
### La grammaire — `make ast-report` et le diff de corpus

`report-unresolved` **23 → 16** diagnostics, `report-unparsed` **5 → 3** nœuds, `report-gaps` **34 → 28** cas (5 → 4
catégories). Le diff de corpus contre `6ba4020b` (identifiants de liaison canonisés, schéma ignoré) est **trois
artefacts** : rad-060, rad-082, rad-127 ; et `rule-tokens/token:bomb` ne change que d'un identifiant de liaison. La
correction du normaliseur, seule, ne change que la ligne de rad-127 de `cards.normalized.json`.

<a id="cpu-224"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

| Paire | avant `6ba4020b` (V / D, pas, cartes jouées) | après T1 | après (code commité) | Graines déplacées |
|---|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |

**L'écart est nul aux points mesurés**, graine par graine. **0 gel** (« Terminées 30/30 », « sans gagnant : 0 » à chaque
passage). Aucune des deux listes ne porte `[Show Off]` ni une carte de l'import. La sortie entière est identique ligne à ligne hors durée (378,5 s avant, 365,7 s après T1, 373,3 s après). `riftbound:playbook:derive` : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne, 0 refusé.

<a id="gardes-224"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 492 tests, OK** ; 3 notices PHPUnit, les mêmes qu'à la base — +12 tests (`RadianceShowOffKeywordTest` 8, `GameSessionShowOffTest` 2, `RiftboundCardTextCorrectionTest` 2) ; témoins mis à jour : `RiftboundPlayableCardsTest` (deux listes : +`The Empyrean`, +`Rousing Display` ; le refus témoin passe à `Hexplosive Minefield`), `GameSessionPlaySpellTest` (le sort injouable, idem), `RefusalCodeTest` (trois sites : `PlayCard::answerShowOff()`, `RiftboundPlayCardAction::chooseShowOff()`, `RiftboundShowOffChoice`) |
| `make stan` / `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 492 = somme des suites) |
| `make db-e2e` | vert (`js-e2e` laissé au merge) |
| `make keywords-discover` | 35 termes entre crochets, tous déclarés — 0 inconnu |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` | verts |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |

<a id="releve-des-refus-rad"></a>
## Le relevé des quatorze refus RAD restants

Fait sur l'arbre de cette task, après la mesure (`var/set-coverage.php`). **14 impressions, 12 noms** ; chacune garde le
refus que la couverture lui donne, mot pour mot, et ce qui la débloquerait est relu sur sa carte. Aucune n'est portée par
une liste de deck ni un scénario e2e. Les sept dernières lignes sont les refus de l'import `6ba4020b`, hors périmètre de
la 224 : leur raison est relue sur la carte, et leur coût n'est qu'une estimation de lecture.

| Carte | Impression | Refus courant | Ce qui manque, relu | Coût relu | Task |
|---|---|---|---|---|---|
| `Neeko, Blending In` | rad-167-167 | `unsupported_ability` · `static:condition:unresolved` | « *If Neeko is in your deck, choose 3 legends …* » : une déclaration de CONSTRUCTION (103.1) — trois légendes choisies au deck et lues en partie, ni grammaire ni modèle de deck | une task dédiée : format de liste, import, état d'entrée | [221](task-221-neeko-blending-in-trois-legendes-declarees-a-la-construction.md) |
| `Demacian Standard` | rad-156-167 | `targeting_effect` · `modifier:filter:no_type` | « *give ONE OF THEM +2 [M]* » sous « *When one or more friendly units attack here* » : « *them* » lié à sa propre liaison au lieu du groupe du sujet, et aucune désignation parmi les objets d'un fait (les Attackers, 466) | grammaire (l'antécédent d'un sujet pluriel) + une population « objets du fait » à la désignation | suite ([222](task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#refusees-222)) |
| `Dockside Lock-Up` | rad-136-167 | `unsupported_node` · `cost_gated:kill` | « *kill this to play the banished card, ignoring its cost* » : un Kill de soi en coût de résolution (204.3) et « *the banished card* » laissé au `_unparsedContext` — la carte que CETTE source a bannie (`banishedBy`, 420.3) | un coût de résolution `kill:self` + la référence « *the banished card* » | suite ([222](task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#refusees-222)) |
| `Gravity Field` | rad-062-167 | `unsupported_ability` · `unresolved` | « *Opponents must pay [1][A] to move one or more units to this battlefield* » : une TAXE sur le Move adverse (144.2, 356 au Standard Move ; le Move par effet n'y est pas soumis) | grammaire (la taxe) + un surcoût au Standard Move adverse et son offre | suite ([222](task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#refusees-222)) |
| `Hexplosive Minefield` | rad-142-167 | `unparsed_context` · `kill` | « *Kill any number of friendly Bomb TOKENS* » (le mot laissé), puis « *At end of turn, play that many Bomb tokens to a single battlefield* » : un compte noté passé à une retardée de fin de tour (391.2) qui crée N jetons à UNE case choisie | grammaire (le pluriel « *tokens* ») + un compte transmis à une retardée + une case choisie à la création | suite — le témoin `not_executable` depuis cette task |
| `Ziggs, Short-Fused` | rad-023-167, rad-023a-167 | `unsupported_ability` · `unresolved` | « *Abilities of friendly gear deal 1 Bonus Damage* » : la 713 ne connaît que « *spells and abilities* » et « *affecting units here* » ; une source « capacité d'un gear ami », Bomb mort compris (808.1.d.3), est une famille neuve | grammaire (le sujet) + une source de Bonus Damage par contrôleur de la capacité | suite ([222](task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#refusees-222)) |
| `Mordekaiser, Twice Slain` | rad-020-167, rad-020a-167 | `unsupported_ability` · `unresolved` | « *Once each turn, if I would die, you may kill a friendly unit to heal me, exhaust me, and recall me instead* » : un Replacement de mort optionnel, payé par un Kill, limité une fois par tour | grammaire (la forme « *if I would die … instead* » à coût) + un Replacement à coût optionnel | suite (import `6ba4020b`) |
| `Bushwhack Trap` | rad-108-167 | `unsupported_ability` · `unresolved` | « *While you or an ally control this battlefield, that player may hide an additional card here* » : une permission de Hide supplémentaire posée par un gear au Battlefield, et « *ally* » sans occupant en Duel | grammaire (la permission) + le compte de cartes cachées par Battlefield (811) | suite (import) |
| `Demon Shade` | rad-102-167 | `targeting_effect` · `choose:unrecorded_restriction` | « *Choose a friendly unit, then choose one — Move it to an open battlefield. / Give it [Ganking] this turn if there are no open battlefields* » : la seconde option est gardée par une condition que l'artefact avoue sans l'enregistrer | grammaire : nommer la restriction de l'option | suite (import) |
| `Hush` | rad-041-167 | `unparsed_context` · `counter` | « *Counter a spell with Power cost [A][A] or more* » : la borne de coût en Power laissée au `_unparsedContext` | grammaire : la borne « *Power cost … or more* » d'une cible sur la Chain | suite (import) |
| `Resource Extractor` | rad-052-167 | `unsupported_node` · `conditional:existence:reference` | « *At the end of your turn, if you control this battlefield, play a Gold gear token exhausted* » : « *this battlefield* » vu d'un gear qui y est déployé — une existence dont la référence n'a aucun lecteur | moteur : le Battlefield de la source comme sujet | suite (import) |
| `Scrutinizing Scope` | rad-064-167 | `unsupported_node` · `unresolved` | « *Choose an opponent. They guess a card type. Reveal the top card … If it has that type, recycle it. Otherwise, draw it* » : un choix de type par l'ADVERSAIRE, puis une branche sur le type révélé | grammaire (« *guess* ») + une question de type posée à l'autre siège | suite (import) |

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md` — `#show-off-a-letape-2`.
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md` — `#si-vous-avez-montre`.
- `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md` — `#la-note-de-lobjet-montre`.
- `src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md` — `#le-cri-attend-le-montre`.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#un-show-off-a-lecran` (une huitième forme de `choice`, à moitié privée ;
  la carte révélée et la note : remontée d'écran).
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.102** de la table des versions.
- `docs/CARDAST.md` — `#les-textes-corriges`, `#lobjet-dun-mot-clef` (2.188).
- [ADR 0147](../adr/0147-schema-1-102-et-cardast-2-188-show-off-la-note-de-lobjet-montre.md) ; `docs/adr/README.md`,
  `MOTEUR_INDEX.md`, `.agent/mesures.md` et `docs/rules-citations.md` régénérés.
