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
