<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Combat\CombatStep;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\AlternatePlayCost;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\Step;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\TurnState;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * The contract `.agent/database.md` puts on `game_snapshots.state`: the payload must
 * reconstitute the match from that point **with no other data**. Everything here is one
 * question — does `json_encode` → `fromArray` → `json_encode` come back unchanged, and does
 * the resumed game make the same random choices the uninterrupted one would have.
 *
 * These nine classes had no test and no caller at all until the session work needed them, so
 * this is also the first time any of them runs.
 */
final class BoardgameSerializationTest extends TestCase
{
    public function testRoundTripPreservesTheWholeState(): void
    {
        $game = $this->populatedGame();

        $json = json_encode($game, JSON_THROW_ON_ERROR);
        $rebuilt = Boardgame::fromArray(json_decode($json, true, 512, JSON_THROW_ON_ERROR));

        self::assertSame($json, json_encode($rebuilt, JSON_THROW_ON_ERROR));
    }

    public function testRoundTripKeepsEveryPieceOfPerCardState(): void
    {
        $rebuilt = $this->roundTrip($this->populatedGame());

        $unit = $rebuilt->findCard('i-unit');
        self::assertNotNull($unit, 'a card in a battlefield-adjacent zone must still be findable');
        self::assertTrue($unit->isExhausted());
        self::assertSame(['stunned'], $unit->statusMarkers());
        self::assertSame('i-gear', $unit->attachedToInstanceId());
        self::assertSame(1, $unit->controllerIndex());
        self::assertSame(0, $unit->ownerIndex());
    }

    public function testRoundTripKeepsPlayerCountersAndBattlefieldControl(): void
    {
        $rebuilt = $this->roundTrip($this->populatedGame());

        $first = $rebuilt->player(0);
        self::assertSame(3, $first->energy());
        self::assertSame(['fury' => 2, 'calm' => 1], $first->powerPool());
        self::assertSame(5, $first->points());
        self::assertSame(2, $first->xp());
        self::assertSame(4, $first->hand->count());

        self::assertSame(1, $rebuilt->battlefields()[0]->controllerIndex());
        self::assertTrue($rebuilt->battlefields()[0]->isContested());
        self::assertSame(0, $rebuilt->battlefields()[0]->contestedBy(), 'rule 466.2.c.1');
        self::assertNull($rebuilt->battlefields()[1]->controllerIndex());
    }

    /**
     * **1.13 / 341 / 472** — le Showdown en cours et l'ardoise de la 472 survivent au round trip.
     *
     * Les deux sont ce que la task-06 a ajouté à l'état, et aucun ne se redérive : un Combat porte
     * son Step et ses désignations (468.3 en a besoin **après** que la 468.5.a ait effacé Contested,
     * donc la dérivation ne répondrait plus), et « ce Battlefield a déjà scoré ce tour » est un fait
     * du passé qu'aucune lecture du plateau ne retrouve.
     *
     * Sans ce round trip, une partie reprise au milieu d'un Combat repartirait en Neutral State et
     * rejouerait ses trois Steps — ou marquerait un second point sur le même Battlefield.
     */
    public function testRoundTripKeepsTheShowdownAndTheScoringLedger(): void
    {
        $rebuilt = $this->roundTrip($this->populatedGame());

        $showdown = $rebuilt->showdown();
        self::assertNotNull($showdown, 'rule 341');
        self::assertSame(0, $showdown->battlefieldIndex);
        self::assertSame(CombatStep::Damage, $showdown->step(), 'rule 465');
        self::assertSame(1, $showdown->attackerIndex(), 'rule 466.2.c.1');
        self::assertSame(0, $showdown->defenderIndex(), 'rule 466.2.c.2');
        self::assertSame(1, $showdown->consecutivePasses(), 'rule 347.2.a');

        self::assertTrue($rebuilt->hasScoredThisTurn(1), 'rule 472');
        self::assertFalse($rebuilt->hasScoredThisTurn(0));

        // 310.4 — et l'état du tour s'en dérive : un Combat en cours plus une Chain non vide.
        self::assertSame(TurnState::ShowdownClosed, $rebuilt->turnState(), 'rule 310.4');
    }

    /**
     * **1.12 / 141.1.a.1** — une Unit à un Battlefield survit au round trip, avec ses dégâts.
     *
     * C'est la moitié de la 1.12 qu'aucun autre test ne verrait : sans elle, un snapshot pris au
     * milieu d'un Combat rendrait un plateau où les unités ont disparu de leurs Locations, et le
     * Cleanup suivant retirerait le contrôle de tous les battlefields (323.5) sans qu'un test
     * rougisse.
     */
    public function testRoundTripKeepsUnitsAtABattlefield(): void
    {
        $rebuilt = $this->roundTrip($this->populatedGame());

        $unit = $rebuilt->battlefields()[0]->units->find('i-bf-unit');

        self::assertNotNull($unit, 'rule 141.1.a.1');
        self::assertSame(2, $unit->damage(), 'rule 124.1 — Board vers Board n’efface rien');
        self::assertSame([0], $rebuilt->battlefields()[0]->occupyingSeats());
        // Et elle est bien sur le Board : `allZones()` la trouve, donc le Cleanup l'inventorie.
        self::assertNotNull($rebuilt->findCard('i-bf-unit'));
    }

    public function testRoundTripKeepsTurnStateAndSchemaVersion(): void
    {
        $rebuilt = $this->roundTrip($this->populatedGame());

        self::assertSame(7, $rebuilt->turnNumber());
        self::assertSame(1, $rebuilt->turnPlayerIndex());
        self::assertSame(Phase::Ending, $rebuilt->currentPhase());
        self::assertSame(Step::Expiration, $rebuilt->currentStep());
        self::assertCount(2, $rebuilt->chain()->items());

        $payload = json_decode(json_encode($rebuilt, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(Boardgame::SCHEMA_VERSION, $payload['schemaVersion']);
    }

    /**
     * **The event queue is NEVER serialized** — `docs/getdesign.md` §12.12, and `Boardgame`
     * `#transitoire`.
     *
     * The rule it enforces is not about size: §12.12 forbids writing an `events[]` beside the
     * sequence of snapshots, because that sequence already IS a game's stream, and two structures
     * for one thing drift. This is the only guard, and it has to be asserted rather than trusted —
     * a field that only a serializer touches is exactly the kind someone adds "for debugging".
     *
     * The round trip is the second half of the same claim: a Boardgame reread from a snapshot has
     * an empty queue, so an event cannot outlive the step that emitted it.
     *
     * <a id="la-file-nest-pas-le-registre"></a>
     * **Ce que ce test n'affirme PLUS depuis le schéma 1.35** : que le payload ne contienne aucun
     * identifiant d'événement. La 383.1.b fait compter les faits du tour, donc `turnLedger` en
     * porte — et il porte les mêmes objets que la file, appendus au même endroit. La revendication
     * exacte est celle de la CLEF : `events` est absente, et une reprise de snapshot a une file
     * vide. Les deux structures ne disent pas la même chose et le test suivant les sépare.
     */
    public function testTheEventQueueNeverReachesASnapshot(): void
    {
        $game = $this->populatedGame();
        $game->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'i-hand-0'));
        $game->emit(new EmittedEvent(GameEvent::Held, 1, 'i-bf-0'));

        self::assertTrue($game->hasPendingEvents());

        $payload = $this->payloadOf($game);

        self::assertArrayNotHasKey('events', $payload);

        self::assertFalse($this->roundTrip($game)->hasPendingEvents(), 'an event cannot outlive its step');
        self::assertTrue($game->hasPendingEvents(), 'serializing is not draining');
    }

    /**
     * **383.1.b — le registre du tour, lui, TRAVERSE le snapshot** (schéma 1.35).
     *
     * C'est la moitié complémentaire du test ci-dessus, et les deux ensemble disent la
     * distinction : la file est un message d'un pas à lui-même, le registre est un compte que
     * « *the [Nth] time … each turn* » interroge et que rien ne redérive
     * ({@see \App\Plugin\Riftbound\Game\Trigger\TurnLedger} `#pourquoi-stocke`).
     *
     * **Un drain ne le vide pas** : lire la file fait partir des capacités, compter n'en fait
     * partir aucune.
     */
    public function testTheTurnLedgerSurvivesASnapshot(): void
    {
        $game = $this->populatedGame();
        $game->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'i-hand-0'));
        $game->emit(new EmittedEvent(GameEvent::MoveCompleted, 1, 'i-bf-unit', ['i-bf-0']));

        $game->drainEvents();
        self::assertFalse($game->hasPendingEvents());
        self::assertCount(2, $game->turnLedger()->entries(), 'drainer n’est pas oublier');

        $payload = $this->payloadOf($game);
        self::assertArrayHasKey('turnLedger', $payload);

        $rebuilt = $this->roundTrip($game);
        $entries = $rebuilt->turnLedger()->entries();

        self::assertCount(2, $entries);
        self::assertSame(GameEvent::CardPlayed, $entries[0]->event);
        self::assertSame(0, $entries[0]->seatIndex);
        self::assertSame('i-hand-0', $entries[0]->sourceInstanceId);
        self::assertSame(['i-bf-0'], $entries[1]->participantInstanceIds);
    }

    /**
     * **Le registre se vide au TOUR SUIVANT, et là seulement** (383.1.b, « *each turn* »).
     *
     * Le même point du tour que `$scoredThisTurn` (472), pour la même raison : les deux ardoises
     * ont le même cycle de vie, et `advanceToNextTurn()` est le seul endroit du moteur qui sache
     * qu'un tour vient de finir.
     */
    public function testTheTurnLedgerIsClearedWithTheTurn(): void
    {
        $game = $this->populatedGame();
        $game->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'i-hand-0'));

        self::assertCount(1, $game->turnLedger()->entries());

        $game->advanceToNextTurn();

        self::assertSame([], $game->turnLedger()->entries());
    }

    /**
     * 383.3 / schema 1.10 — a Chain Item says **which** ability of its source it is, and `null`
     * says "this item is a card".
     *
     * `null` is a reading and not a default, which is why the round trip has to keep both: an item
     * that lost its index would resolve the first ability of a card that has three.
     */
    public function testRoundTripKeepsWhichAbilityAChainItemIs(): void
    {
        $game = $this->populatedGame();
        $game->pushChainItem(new ChainItem('i-legend', 1, ChainItemKind::Ability, sourceAbilityIndex: 2));

        $items = $this->roundTrip($game)->chain()->items();

        self::assertSame(2, $items[count($items) - 1]->sourceAbilityIndex);
        self::assertFalse($items[count($items) - 1]->awaitsItsController(), 'rule 383.3');
        self::assertNull($items[0]->sourceAbilityIndex, 'the items already there are cards');
        self::assertTrue($items[0]->awaitsItsController(), 'rule 337.1');
    }

    /**
     * Schema 1.14 / rule 420.1.a — a Chain Item says **which zone the card was played from**, and
     * the round trip has to keep it: the rewind of 358.5 gives the card back to that zone, and a
     * Chosen Champion returned to a hand it never sat in would be a wrong board with no error.
     */
    public function testRoundTripKeepsWhereAChainItemCameFrom(): void
    {
        $game = $this->populatedGame();
        $game->pushChainItem(new ChainItem(
            'i-champ',
            0,
            ChainItemKind::Permanent,
            origin: ZoneId::ChampionZone,
        ));

        $items = $this->roundTrip($game)->chain()->items();

        self::assertSame(ZoneId::ChampionZone, $items[count($items) - 1]->origin);
    }

    /**
     * Schema 1.15 / rules 420.3, 423.1.a — a **suspended resolution** survives the round trip.
     *
     * It is the one thing about a resolution that no reading of the board can recover: rule 340.1
     * executes an item's effects "in their entirety", so a Chain Item still sitting on the Chain
     * says nothing about how far its resolution got. A snapshot that lost this would replay the
     * steps before the question — draw, then ask, then draw again.
     */
    public function testRoundTripKeepsASuspendedResolution(): void
    {
        $game = $this->populatedGame();
        $game->suspendResolution(new SuspendedResolution('i-spell', 1, 2, 3));

        $suspended = $this->roundTrip($game)->suspendedResolution();

        self::assertNotNull($suspended);
        self::assertSame('i-spell', $suspended->instanceId);
        self::assertSame(1, $suspended->seatIndex, 'rule 423.1.a: the player performing the action');
        self::assertSame(2, $suspended->stepIndex, 'the rank the resolution stopped at');
        self::assertSame(3, $suspended->remaining, 'rule 423.5: how many designations are still due');
        self::assertFalse($suspended->isAnswered());
    }

    /**
     * A stored 1.14 payload carries no `suspended` key, and `null` is its EXACT reading rather than
     * a default: the only instruction that suspends a resolution is a Discard (423.1.a), and the
     * `discard` handler did not exist. A resolution that had started had, by construction, already
     * finished.
     */
    public function testABoardWrittenBeforeTheSuspensionReadsAsNoneSuspended(): void
    {
        $payload = $this->payloadOf($this->populatedGame());
        unset($payload['continuations'], $payload['suspended']);

        self::assertNull(Boardgame::fromArray($payload)->suspendedResolution());
    }

    /**
     * **Schéma 1.25 / règle 355.5.b — le TROISIÈME arrêt survit à l'aller-retour** (task-40,
     * tranche 3).
     *
     * C'est le champ `stage` de la 1.23 dont le vocabulaire s'élargit, et rien d'autre : aucune
     * clef n'est ajoutée. Ce que ce test tient est ce qu'un aller-retour pourrait perdre en gardant
     * tous ses champs — **lequel** des trois arrêts est ouvert, dont dépend qui le referme
     * (`SuspensionStage` `#deux-axes`).
     */
    public function testRoundTripKeepsATargetSuspension(): void
    {
        $game = $this->populatedGame();
        $game->suspendResolution(new SuspendedResolution('i-unit', 0, 1, 1, SuspensionStage::Target));

        $suspended = $this->roundTrip($game)->suspendedResolution();

        self::assertNotNull($suspended);
        self::assertSame(SuspensionStage::Target, $suspended->stage);
        self::assertSame('i-unit', $suspended->instanceId, 'la SOURCE de la capacité, pas un carton de Chain');
        self::assertSame(1, $suspended->stepIndex, '355.8 — le rang que la dérivation a rendu');
        self::assertSame(1, $suspended->remaining, 'une désignation à la fois');
        self::assertTrue($suspended->stage->onAPendingItem(), '329 — l’item n’est pas finalisé');
        self::assertFalse($suspended->stage->asksForACardInHand(), '355.9.a.1 — un objet du Board');
    }

    /**
     * **Un payload 1.24 se lit `resolution` ou `base_cost`, et c'est la lecture EXACTE.**
     *
     * Le compilateur refusait toute capacité déclenchée qui cible (`#cible-capacite`), donc aucun
     * plateau écrit avant cette tranche ne pouvait porter un item de capacité en attente d'une
     * désignation. La valeur par défaut n'est donc pas un repli mais un **fait**.
     */
    public function testABoardWrittenBeforeTheTargetStageReadsAsAResolution(): void
    {
        $game = $this->populatedGame();
        $game->suspendResolution(new SuspendedResolution('i-spell', 1, 2, 3));

        $payload = $this->payloadOf($game);
        self::assertIsArray($payload['continuations']);
        self::assertIsArray($payload['continuations'][0]);
        unset($payload['continuations'][0]['stage']);

        $suspended = Boardgame::fromArray($payload)->suspendedResolution();

        self::assertNotNull($suspended);
        self::assertSame(SuspensionStage::Resolution, $suspended->stage);
    }

    /**
     * **La relecture LÈVE sur un quatrième arrêt**, la stance d'`AbilitySection::from()`.
     *
     * Lu comme une résolution, un arrêt d'une sorte inconnue ferait reprendre l'exécution d'un
     * effet que personne n'a commencé — silencieusement.
     */
    public function testAnUnknownSuspensionStageThrows(): void
    {
        $game = $this->populatedGame();
        $game->suspendResolution(new SuspendedResolution('i-spell', 1, 2, 3));

        $payload = $this->payloadOf($game);
        self::assertIsArray($payload['continuations']);
        self::assertIsArray($payload['continuations'][0]);
        $payload['continuations'][0]['stage'] = 'une_quatrieme_sorte';

        $this->expectException(\ValueError::class);

        Boardgame::fromArray($payload);
    }

    /**
     * Schema 1.16 / rules 475-482 — the **active effects** survive the round trip, in order.
     *
     * The order is the whole of the timestamp (482.1.a: "Timestamps are not rote values"), so a
     * round trip that kept the effects and shuffled them would keep every field and lose the rule.
     * Nothing else in this payload carries a meaning in its ordering, which is why this assertion
     * names the list rather than its members.
     */
    public function testRoundTripKeepsTheActiveEffectsInOrder(): void
    {
        $game = $this->populatedGame();
        $game->addActiveEffect(new ActiveEffect(
            'i-spell',
            'i-unit',
            EffectLayer::Arithmetic,
            ModifierOperation::Increase,
            2,
            EffectDuration::ThisTurn,
        ));
        $game->addActiveEffect(new ActiveEffect(
            null,
            'i-unit',
            EffectLayer::Arithmetic,
            ModifierOperation::Decrease,
            1,
            EffectDuration::Permanent,
        ));

        $effects = $this->roundTrip($game)->activeEffects();

        self::assertCount(2, $effects);
        self::assertSame('i-spell', $effects[0]->sourceInstanceId);
        self::assertSame('i-unit', $effects[0]->targetInstanceId);
        // 479 — la couche EST affirmée depuis la tranche 4 : `EffectLayer` a deux `case`, donc
        // l'assertion dit enfin quelque chose que la sérialisation aurait pu perdre.
        self::assertSame(EffectLayer::Arithmetic, $effects[0]->layer);
        self::assertSame(ModifierOperation::Increase, $effects[0]->operation);
        self::assertSame(2, $effects[0]->amount);
        self::assertSame(EffectDuration::ThisTurn, $effects[0]->duration);
        self::assertNull($effects[0]->keyword, '479.4 — un effet arithmétique n’accorde aucun mot-clef');

        // 482.3 — the second one is still second, and a source may legitimately be absent.
        self::assertNull($effects[1]->sourceInstanceId);
        self::assertSame(ModifierOperation::Decrease, $effects[1]->operation);
        self::assertSame(EffectDuration::Permanent, $effects[1]->duration);
    }

    /**
     * Schema 1.18 / rule 479.3 — a **granted keyword** survives the round trip, keyword included.
     *
     * The two layers share one list and one arrival order (`ActiveEffect` `#deux-couches`), so what
     * this test really holds is that `layer`, `operation` and `keyword` come back **together**: a
     * round trip that dropped the keyword would rebuild an effect `ActiveEffect` `#coherence`
     * refuses, and one that dropped the layer would file a granted `[Assault 2]` as a `+2` applied
     * to everyone regardless of designation.
     */
    public function testRoundTripKeepsAGrantedKeyword(): void
    {
        $game = $this->populatedGame();
        $game->addActiveEffect(new ActiveEffect(
            'i-spell',
            'i-unit',
            EffectLayer::Ability,
            ModifierOperation::GrantKeyword,
            2,
            EffectDuration::ThisTurn,
            MightKeyword::Assault,
        ));

        $effects = $this->roundTrip($game)->activeEffects();

        self::assertCount(1, $effects);
        self::assertSame(EffectLayer::Ability, $effects[0]->layer);
        self::assertSame(ModifierOperation::GrantKeyword, $effects[0]->operation);
        self::assertSame(MightKeyword::Assault, $effects[0]->keyword);
        self::assertSame(2, $effects[0]->amount, '807.1.a — le X du mot-clef vit dans le montant');
    }

    /**
     * Schema 1.20 / rule 810 — a granted keyword of **another family** survives the same trip, and
     * comes back as itself.
     *
     * ```
     * 810.2. Multiple instances of Ganking are redundant.
     * ```
     *
     * The 1.20 bump is a **vocabulary** one and adds no key: `keyword` could carry `"assault"`,
     * `"shield"` or `null`, and it can now carry `"ganking"`. What must hold on the way back is the
     * FAMILY — `MoveKeyword::Ganking` and not `MightKeyword::Assault` — because that identity is
     * the only thing keeping a Move permission out of a Might sum (`LayersResolver` reads
     * `MightKeyword::cases()` and compares with `===`).
     *
     * The `amount: 0` is asserted for the same reason: a redundant keyword carries no X, and
     * `ActiveEffect` `#coherence` refuses to rebuild one that does — so a round trip that turned
     * 0 into 1 would throw here rather than quietly invent a value.
     */
    public function testRoundTripKeepsAGrantedKeywordOfAnotherFamily(): void
    {
        $game = $this->populatedGame();
        $game->addActiveEffect(new ActiveEffect(
            'i-spell',
            'i-unit',
            EffectLayer::Ability,
            ModifierOperation::GrantKeyword,
            0,
            EffectDuration::ThisTurn,
            MoveKeyword::Ganking,
        ));

        $effects = $this->roundTrip($game)->activeEffects();

        self::assertCount(1, $effects);
        self::assertSame(MoveKeyword::Ganking, $effects[0]->keyword);
        self::assertSame(0, $effects[0]->amount, '810.2 — un mot-clef redondant n’a pas de X');
    }

    /**
     * A stored 1.17 payload carries no `keyword` key on its active effects, and `null` is its EXACT
     * reading rather than a default: the compiler refused the whole Ability layer under
     * `modifier:layer:ability` before task-23's fourth slice, so every effect a 1.17 board could
     * hold was an arithmetic one.
     */
    public function testAnActiveEffectWrittenBeforeTheAbilityLayerReadsAsArithmetic(): void
    {
        $game = $this->populatedGame();
        $game->addActiveEffect(new ActiveEffect(
            'i-spell',
            'i-unit',
            EffectLayer::Arithmetic,
            ModifierOperation::Increase,
            2,
            EffectDuration::ThisTurn,
        ));

        $payload = $this->payloadOf($game);
        unset($payload['activeEffects'][0]['keyword']);

        $effects = Boardgame::fromArray($payload)->activeEffects();

        self::assertCount(1, $effects);
        self::assertSame(EffectLayer::Arithmetic, $effects[0]->layer);
        self::assertNull($effects[0]->keyword);
    }

    /**
     * A stored 1.15 payload carries no `activeEffects` key, and "none" is its EXACT reading rather
     * than a default: no `modifier` node compiled before task-23's second slice, and the two layers
     * written before it — Assault (807) and Shield (814) — are DERIVED from a designation and store
     * nothing at all. A 1.15 board therefore had no effect to apply.
     */
    public function testABoardWrittenBeforeTheLayersReadsAsNoActiveEffect(): void
    {
        $payload = $this->payloadOf($this->populatedGame());
        unset($payload['activeEffects']);

        self::assertSame([], Boardgame::fromArray($payload)->activeEffects());
    }

    /**
     * Schema 1.17 / rules 427, 702.3 — the **Buff counter** survives the round trip.
     *
     * A boolean and not a count, because 702.3 caps it at one; `placeBuff()` is deliberately NOT
     * used to rebuild it (`CardInstance::fromArray()` says why: rereading a snapshot is not Buffing
     * a unit, and 427.1.b.1 would answer `false` on a stored `true`).
     */
    public function testRoundTripKeepsTheBuffCounter(): void
    {
        $unit = $this->roundTrip($this->populatedGame())->findCard('i-unit');

        self::assertNotNull($unit);
        self::assertTrue($unit->isBuffed());
    }

    /**
     * A stored 1.16 payload carries no `buffed` key, and `false` is its EXACT reading rather than a
     * default: rule 427.2.a makes Buffing a Limited Action that only Game Effects order, the `buff`
     * effect had no handler before task-23's third slice, and nothing else in the rulebook places a
     * counter. No 1.16 board could carry one.
     */
    public function testABoardWrittenBeforeTheBuffsReadsAsNoCounter(): void
    {
        $payload = $this->payloadOf($this->populatedGame());
        foreach (array_keys($payload['players'][0]['base']['cards']) as $position) {
            unset($payload['players'][0]['base']['cards'][$position]['buffed'], $payload['players'][0]['base']['cards'][$position]['buffs']);
        }

        $unit = Boardgame::fromArray($payload)->findCard('i-unit');

        self::assertNotNull($unit);
        self::assertFalse($unit->isBuffed());
    }

    /**
     * Schema 1.19 / rule 709 — the **Might a Cleanup last observed** survives the round trip.
     *
     * It is the one field of `CardInstance` whose loss would not corrupt a board but would corrupt
     * the *next* Cleanup: a resumed game with no memory reads every unit for the first time, so a
     * unit already at 6 stays silent (correct) and one that crossed 5 in the lost step never
     * shouts (not). Written straight on reread rather than through `noteMight()`, for the reason
     * `CardInstance::fromArray()` gives: rereading a snapshot is not observing a Might.
     */
    public function testRoundTripKeepsTheLastObservedMight(): void
    {
        $unit = $this->roundTrip($this->populatedGame())->findCard('i-unit');

        self::assertNotNull($unit);
        self::assertSame(4, $unit->lastObservedMight());
    }

    /**
     * A stored 1.18 payload carries no `lastObservedMight` key, and `null` is its EXACT reading
     * rather than a default: nothing observed a Might before task-25, so no 1.18 board could carry
     * one. Rereading such a board is therefore a FIRST observation, which rule 709 makes silent —
     * a unit that was already Mighty has not *become* Mighty.
     */
    public function testABoardWrittenBeforeTheTransitionDetectorObservedNothing(): void
    {
        $payload = $this->payloadOf($this->populatedGame());
        foreach (array_keys($payload['players'][0]['base']['cards']) as $position) {
            unset($payload['players'][0]['base']['cards'][$position]['lastObservedMight']);
        }

        $unit = Boardgame::fromArray($payload)->findCard('i-unit');

        self::assertNotNull($unit);
        self::assertNull($unit->lastObservedMight());
    }

    /**
     * 124.1 / 709 — leaving the Board forgets it, exactly as it forgets damage and the Buff.
     *
     * Asserted here rather than only in `BecameMightyTest` because this is the file that owns the
     * *shape* of a `CardInstance`: a field that serializes and never resets would come back from a
     * snapshot describing an object that no longer exists.
     */
    public function testLeavingTheBoardClearsTheLastObservedMight(): void
    {
        $unit = new CardInstance('i-forgets', 'ogn-001-007', 0, 0, ZoneId::Board);
        $unit->noteMight(6);

        $unit->moveTo(ZoneId::Trash);

        self::assertNull($unit->lastObservedMight());
    }

    /**
     * Schema 1.26 / rules 442.1.a, 442.2 — the **Empowered status** survives the round trip.
     *
     * A boolean because 442.1.a writes the type itself ("*Empowered is a **binary state***"), which
     * is one deduction fewer than the Buff needed: that one is a boolean because 702.3 caps a count
     * at one. `empower()` is deliberately NOT used to rebuild it, for the reason
     * `CardInstance::fromArray()` gives: rereading a snapshot is not Empowering an object, and
     * 442.1.b would answer `false` on a stored `true`.
     */
    public function testRoundTripKeepsTheEmpoweredStatus(): void
    {
        $unit = $this->roundTrip($this->populatedGame())->findCard('i-unit');

        self::assertNotNull($unit);
        self::assertTrue($unit->isEmpowered());
    }

    /**
     * **1.50 — un payload écrit AVANT la task-134 se relit « *aucune carte n'est face cachée* »**,
     * et c'est la lecture EXACTE
     * ([ADR 0071](../../../../../docs/adr/0071-schema-1-50-le-tour-ou-une-carte-a-ete-cachee.md)) :
     * la Game Action Hide (422) n'existait pas, donc aucune partie ne peuplait cette zone.
     *
     * Le champ est **ABSENT** de la sérialisation d'une carte qui n'est pas cachée — la stance de
     * `declared` (1.48), des `facts` (1.42) et des `pockets` (1.45) —, donc un snapshot d'une partie
     * où personne n'a caché reste byte pour byte celui d'un moteur 1.49.
     */
    public function testACardThatIsNotHiddenCarriesNoTurnAndSerializesNoKey(): void
    {
        $card = new CardInstance('p0:plain:0', 'a-card', 0, 0, ZoneId::Base);

        self::assertNull($card->hiddenAtTurn());
        self::assertArrayNotHasKey('hiddenAtTurn', $card->jsonSerialize());
        self::assertNull(CardInstance::fromArray($card->jsonSerialize())->hiddenAtTurn());
    }

    /**
     * **422.4 / 124.1 — le tour d'arrivée tombe en QUITTANT la Facedown Zone**, et pas à la ligne
     * Board / Non-Board des cinq états que la 124.1 efface (`CardInstance`
     * `#le-tour-ou-elle-a-ete-cachee`).
     *
     * Une Facedown Zone est **sur le Board** (107.3), donc la condition de la 124.1 est fausse pour
     * un retrait vers la Base et vraie pour un retrait vers le Trash : une seule des deux aurait
     * effacé le champ, ce qui est exactement le genre d'écart qu'on ne voit pas.
     */
    public function testTheHiddenTurnFallsOnLeavingTheFacedownZoneWhicheverWayItLeaves(): void
    {
        foreach ([ZoneId::Base, ZoneId::Trash] as $destination) {
            $card = new CardInstance('p0:hidden:0', 'a-card', 0, 0, ZoneId::FacedownZone);
            $card->markHiddenAt(3);

            $card->moveTo($destination);

            self::assertNull($card->hiddenAtTurn(), $destination->value);
        }
    }

    /**
     * **1.51 — un payload écrit AVANT la task-135 se relit « *aucune carte n'a été jouée depuis la
     * face cachée* »**, et c'est la lecture EXACTE
     * ([ADR 0072](../../../../../docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md)) : la
     * 134 avait écrit le Hide, et rien ne jouait depuis la zone — `PlayCard::fromOrigin()` ne
     * l'ouvrait à aucun appelant.
     *
     * Ce que le test affirme est la relecture **et** son refus : `facedown_zone` est une valeur de
     * `ZoneId`, donc un item la porte sans qu'aucune clef change ; un identifiant inconnu **LÈVE**
     * (`ZoneId::from()`), donc un item écrit par un moteur plus récent ne se relit jamais à moitié.
     */
    public function testAChainItemCanCarryTheFacedownOrigin(): void
    {
        $item = new ChainItem('p0:hidden', 0, ChainItemKind::Permanent, origin: ZoneId::FacedownZone);

        self::assertSame('facedown_zone', $item->jsonSerialize()['origin'], 'schéma 1.51');
        self::assertSame(ZoneId::FacedownZone, ChainItem::fromArray($item->jsonSerialize())->origin);

        $unknown = $item->jsonSerialize();
        $unknown['origin'] = 'nowhere';

        $this->expectException(\ValueError::class);
        ChainItem::fromArray($unknown);
    }

    /**
     * **1.51 / 358.5 — la CHAIN garde le tour d'arrivée**, et c'est la seule exception à
     * « *ABSENTE partout ailleurs* » ({@see CardInstance} `#la-chain-garde-le-tour`).
     *
     * Une REPRISE (445.2.a) doit rendre la carte **face cachée** — « *the actions taken in this
     * process are undone* » —, or rien ne redériverait le tour une fois effacé : la carte
     * reviendrait dans une Facedown Zone sans tour d'arrivée, un état que `fromArray()` refuse de
     * relire. Le test affirme les deux bords : la Chain le garde, le Board l'efface.
     */
    public function testTheHiddenTurnSurvivesTheChainAndFallsOnTheBoard(): void
    {
        $card = new CardInstance('p0:hidden:0', 'a-card', 0, 0, ZoneId::FacedownZone);
        $card->markHiddenAt(3);

        $card->moveTo(ZoneId::Chain);

        self::assertSame(3, $card->hiddenAtTurn(), 'rule 358.5');
        self::assertSame(3, CardInstance::fromArray($card->jsonSerialize())->hiddenAtTurn());

        $card->moveTo(ZoneId::Battlefield);

        self::assertNull($card->hiddenAtTurn(), '359.2 — elle est entrée, elle n’est plus cachée');
    }

    /**
     * A stored 1.25 payload carries no `empowered` key, and `false` is its EXACT reading rather
     * than a default: rule 442.3.a makes Empowering a Limited Action that only Game Effects order,
     * the `empower` effect had no handler before task-41, and nothing else in the rulebook places
     * the status. No 1.25 board could carry one.
     */
    public function testABoardWrittenBeforeTheEmpowerReadsAsNotEmpowered(): void
    {
        $payload = $this->payloadOf($this->populatedGame());
        foreach (array_keys($payload['players'][0]['base']['cards']) as $position) {
            unset($payload['players'][0]['base']['cards'][$position]['empowered']);
        }

        $unit = Boardgame::fromArray($payload)->findCard('i-unit');

        self::assertNotNull($unit);
        self::assertFalse($unit->isEmpowered());
    }

    /**
     * 442.2 — leaving the Board forgets it, exactly as it forgets damage and the Buff.
     *
     * **And the rule that says so is 442.2, not 124.1** — « *"Empowered" is a state for Game
     * Objects **on the board*** ». It is the same frontier `CardInstance::moveTo()` already
     * crosses, named by the ZONE rather than by the gesture, which is what makes the existing
     * condition carry it without a `case` of its own.
     */
    public function testLeavingTheBoardClearsTheEmpoweredStatus(): void
    {
        $unit = new CardInstance('i-loses-it', 'ogn-001-007', 0, 0, ZoneId::Board);
        $unit->empower();

        $unit->moveTo(ZoneId::Trash);

        self::assertFalse($unit->isEmpowered());
    }

    /**
     * 442.2 — but walking from the Base to a Battlefield KEEPS it, and that is the half that
     * matters: 106 splits the Board from the rest, so a unit that marches is the same object.
     *
     * Without this assertion, a `moveTo()` that cleared the status unconditionally would look
     * correct on the test above and would silently Disempower every unit that moves.
     */
    public function testWalkingAcrossTheBoardKeepsTheEmpoweredStatus(): void
    {
        $unit = new CardInstance('i-walks', 'ogn-001-007', 0, 0, ZoneId::Base);
        $unit->empower();

        $unit->moveTo(ZoneId::Battlefield);

        self::assertTrue($unit->isEmpowered());
    }

    /**
     * A stored 1.13 payload carries no `origin` at all, and what follows is its EXACT reading
     * rather than a default: the hand was the only origin this engine had, so a card item came
     * from the hand and an ability came from nowhere.
     *
     * **`kind` is what tells the two apart** — never `sourceAbilityIndex`, which answers a
     * different question (WHICH ability of the source) and whose `null` would have read an
     * ability as "played from hand".
     */
    public function testAChainItemWrittenBeforeTheOriginReadsAsPlayedFromHand(): void
    {
        $payload = $this->payloadOf($this->populatedGame());
        foreach (array_keys($payload['chain']['items']) as $position) {
            unset($payload['chain']['items'][$position]['origin']);
        }

        $rebuilt = Boardgame::fromArray($payload);

        self::assertNotSame([], $rebuilt->chain()->items());
        foreach ($rebuilt->chain()->items() as $item) {
            self::assertSame(
                $item->kind === ChainItemKind::Ability ? null : ZoneId::Hand,
                $item->origin,
            );
        }
    }

    /**
     * A stored 1.9 payload carries no `sourceAbilityIndex`, and `null` is its EXACT reading: no
     * triggered ability could reach the Chain before this slice, the whole family being refused at
     * compile time.
     *
     * **⚠️ ET IL N'AFFIRME PLUS « donc c'est une carte » (task-57)**, parce que ce n'était pas ce
     * que l'absence disait : c'est le **`kind`** qui distingue une carte d'une capacité
     * (`ChainItem` `#cest-le-kind-qui-dit-carte`), et une capacité SYNTHÉTISÉE par un mot-clef n'a
     * pas d'index non plus (816.1.b). Le rang répond à « *laquelle* des capacités », jamais à
     * « *est-ce* une capacité » — la lecture d'avant confondait les deux, et un `[Temporary]` était
     * rendu à son contrôleur avec une attente `pay` que rien ne pouvait satisfaire.
     */
    public function testAChainItemWrittenBeforeTheAbilityIndexReadsAsACard(): void
    {
        $payload = $this->payloadOf($this->populatedGame());
        foreach (array_keys($payload['chain']['items']) as $position) {
            unset($payload['chain']['items'][$position]['sourceAbilityIndex']);
        }

        $rebuilt = Boardgame::fromArray($payload);

        self::assertNotSame([], $rebuilt->chain()->items());
        foreach ($rebuilt->chain()->items() as $item) {
            self::assertNull($item->sourceAbilityIndex);
            self::assertSame(
                $item->kind !== ChainItemKind::Ability,
                $item->awaitsItsController(),
                'rule 337.1 : c’est le `kind` qui dit « carte », jamais l’absence de rang',
            );
        }
    }

    /**
     * **Schema 1.21 — `awaitsController` fait l'aller-retour, `false` compris.**
     *
     * Le champ est TOUJOURS écrit, à la différence de `sourceAbilityIndex` et d'`origin` dont le
     * `null` porte un sens : ici « le moteur la finit seul » et « la question ne se pose pas pour
     * une carte » sont la même réponse, donc une clef absente serait une seconde façon d'écrire
     * `false` (`Boardgame::SCHEMA_VERSION`).
     */
    public function testAnActivatedAbilityKeepsItsAwaitedFlagAcrossARoundTrip(): void
    {
        $game = $this->populatedGame();
        $game->pushChainItem(new ChainItem(
            'i-activated',
            1,
            ChainItemKind::Ability,
            sourceAbilityIndex: 0,
            awaitsController: true,
        ));

        $rebuilt = Boardgame::fromArray($this->payloadOf($game));
        $items = $rebuilt->chain()->items();
        $last = $items[count($items) - 1];

        self::assertTrue($last->awaitsController, 'rule 402.1 : un joueur l’a déclarée');
        self::assertTrue($last->awaitsItsController(), 'rule 337.1 : il la paie');

        // Et les items déjà là — des cartes et une capacité déclenchée — n'ont pas changé de sens.
        foreach (array_slice($items, 0, -1) as $item) {
            self::assertFalse($item->awaitsController);
        }
    }

    /**
     * **Un payload 1.20 se lit `false` partout, et c'est la lecture EXACTE.**
     *
     * La 383.3 était le seul chemin d'une capacité vers la Chain — rien n'activait, et le seul coût
     * qu'une déclenchée puisse porter (383.3.b.1) était refusé sous `unsupported_node: cost_gated`.
     * Toute capacité d'un plateau 1.20 était donc, par construction, une capacité que le moteur
     * finalisait seul.
     */
    public function testAChainItemWrittenBeforeTheAwaitedFlagReadsAsEngineFinalized(): void
    {
        $game = $this->populatedGame();
        $game->pushChainItem(new ChainItem('i-triggered', 1, ChainItemKind::Ability, sourceAbilityIndex: 3));

        $payload = $this->payloadOf($game);
        foreach (array_keys($payload['chain']['items']) as $position) {
            unset($payload['chain']['items'][$position]['awaitsController']);
        }

        $rebuilt = Boardgame::fromArray($payload);
        $items = $rebuilt->chain()->items();

        self::assertNotSame([], $items);
        foreach ($items as $item) {
            self::assertFalse($item->awaitsController);
            // 337.1 reste inconditionnelle pour un item-CARTE : le champ ne la décide pas, d'où le
            // `||` de `awaitsItsController()` plutôt qu'un remplacement. Et « carte » se lit sur le
            // `kind` depuis la task-57 (`ChainItem` `#cest-le-kind-qui-dit-carte`).
            self::assertSame(
                $item->kind !== ChainItemKind::Ability,
                $item->awaitsItsController(),
            );
        }
    }

    /**
     * Schema 1.11 — a floating rune carries **the state it left the board in**, and the round trip
     * has to keep it.
     *
     * It is the one thing about a floating rune that cannot be re-derived: `recycle()` clears the
     * flag on the instance on purpose (a rune in a deck has no exhausted state), so a payload that
     * lost this value would hand an exhausted rune back READIED — minting the 164.2.a Energy a
     * second time, and doing it silently.
     */
    public function testRoundTripKeepsTheStateAFloatingRuneLeftIn(): void
    {
        $game = $this->populatedGame();
        $game->markRuneFloating(0, 'i-rune-used', wasExhausted: true);
        $game->markRuneFloating(0, 'i-rune-ready');

        $rebuilt = $this->roundTrip($game);

        self::assertSame(['i-rune-used', 'i-rune-ready'], $rebuilt->floatingRunes(0));
        self::assertTrue($rebuilt->floatingRuneWasExhausted(0, 'i-rune-used'));
        self::assertFalse($rebuilt->floatingRuneWasExhausted(0, 'i-rune-ready'));
        self::assertSame([], $rebuilt->floatingRunes(1), 'a seat that recycled nothing has no entry');
    }

    /**
     * A stored 1.10 payload carried a LIST of instance ids, and "all of them were readied" is its
     * EXACT reading rather than a default: 1.10 recorded a rune only when it was Recycled unused.
     */
    public function testFloatingRunesWrittenAsAListReadAsRunesThatWereReadied(): void
    {
        $payload = $this->payloadOf($this->populatedGame());
        $payload['floatingRunes'] = [0 => ['i-rune-a', 'i-rune-b']];

        $rebuilt = Boardgame::fromArray($payload);

        self::assertSame(['i-rune-a', 'i-rune-b'], $rebuilt->floatingRunes(0));
        self::assertFalse($rebuilt->floatingRuneWasExhausted(0, 'i-rune-a'));
        self::assertTrue($rebuilt->isFloatingRune(0, 'i-rune-b'));
    }

    /**
     * Rule 417's tally — the one counter nothing increments yet.
     *
     * It is tested precisely BECAUSE it has no producer: a field only a serializer ever
     * touches is the kind that gets dropped in a refactor without a single test going red,
     * and the day `EffectExecutor` starts recycling runes it must find a working counter
     * rather than one that silently stopped surviving the round trip.
     */
    public function testRoundTripKeepsTheRecycledRuneTallyPerDomain(): void
    {
        $game = $this->populatedGame();
        self::assertSame([], $game->recycledRunes(0), 'Nothing has recycled anything yet.');

        // Rule 103.2.b.2 — a deck carries up to two domains, so the tally has to as well.
        $game->recordRecycledRunes(0, 'order', 2);
        $game->recordRecycledRunes(0, 'body');
        $game->recordRecycledRunes(0, 'order');

        $rebuilt = $this->roundTrip($game);

        self::assertSame(['order' => 3, 'body' => 1], $rebuilt->recycledRunes(0));
        self::assertSame([], $rebuilt->recycledRunes(1), 'A seat that recycled nothing has no entry.');
    }

    /**
     * A stored 1.3 payload has no tally, and empty is the truthful reading of that: nothing
     * recycled a rune before the field existed.
     */
    public function testAStateWrittenBeforeTheTallyReadsEmpty(): void
    {
        $payload = $this->payloadOf($this->populatedGame());
        unset($payload['recycledRunes']);

        self::assertSame([], Boardgame::fromArray($payload)->recycledRunes(0));
    }

    /**
     * A 1.4 payload counted per seat and not per domain. It is dropped rather than migrated,
     * and this test is what makes that a decision rather than a crash: no 1.4 state can carry
     * a non-zero tally, the field having never had a producer.
     */
    public function testAStateFromBeforeTheDomainSplitIsDroppedAndNotMisread(): void
    {
        $payload = $this->payloadOf($this->populatedGame());
        $payload['recycledRunes'] = [0 => 3];

        self::assertSame([], Boardgame::fromArray($payload)->recycledRunes(0));
    }

    public function testARecycleCannotRunBackwards(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->populatedGame()->recordRecycledRunes(0, 'order', -1);
    }

    /** 163.1.a nomme même l'absence de domaine (`colorless`) : une chaîne vide est un appelant perdu. */
    public function testARecycledRuneCarriesItsDomain(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->populatedGame()->recordRecycledRunes(0, '');
    }

    /**
     * **Schéma 1.28 — le COMPTEUR de tokens fait l'aller-retour, et il ne se recompte pas.**
     *
     * ```
     * 119.    Each physical copy of a card is a separate Game Object.
     * 186.1.  If a token is put into a Non-Board zone besides the chain, it ceases to exist
     *         immediately after it finishes moving.
     * ```
     *
     * Il est **stocké** parce que rien ne le redérive : un token qui a cessé d'exister ne laisse
     * aucune trace, donc recompter les objets présents rendrait un rang **déjà donné** — deux Game
     * Objects porteraient le même identifiant, ce qui est précisément la collision que la task-43
     * a payée une fois (`.agent/mesures.md#la-collision-didentifiants`).
     */
    public function testTheTokenCounterSurvivesARoundTrip(): void
    {
        $game = $this->populatedGame();
        $game->nextTokenOrdinal();
        $game->nextTokenOrdinal();

        $rebuilt = Boardgame::fromArray($this->payloadOf($game));

        self::assertSame(2, $rebuilt->nextTokenOrdinal(), 'rule 119 : le rang suivant, jamais le premier');
    }

    /**
     * **Un payload 1.27 se lit « aucun token créé », et c'est la lecture EXACTE.**
     *
     * L'effet `create_token` n'avait aucun handler avant la task-55 et rien d'autre au règlement ne
     * pose un token (440.3.a le réserve aux Game Effects), donc **aucun plateau 1.27 ne pouvait en
     * porter un**. Le zéro n'est pas un défaut de lecture : c'est ce que ce plateau disait.
     */
    public function testABoardWrittenBeforeTheCounterReadsAsHavingCreatedNoToken(): void
    {
        $payload = $this->payloadOf($this->populatedGame());
        unset($payload['tokensCreated']);

        $rebuilt = Boardgame::fromArray($payload);

        self::assertSame(0, $rebuilt->nextTokenOrdinal(), 'un plateau 1.27 n’avait aucun token');
    }

    /**
     * **Schéma 1.29 — la capacité SYNTHÉTISÉE d'un mot-clef fait l'aller-retour** (816.1.b).
     *
     * ```
     * 816.1.b. It is functionally short for "…kill this."
     * ```
     *
     * Elle est stockée parce que rien ne la redérive : deux items de capacité posés sur la Chain
     * sont **indiscernables** une fois écrits — même `kind`, même contrôleur, même `origin: null` —,
     * donc *par quel chemin celui-ci est arrivé* n'est lisible nulle part ailleurs. Une partie
     * reprise ici irait chercher un rang qui n'existe pas (`ChainItem` `#capacite-synthetisee`).
     */
    public function testASynthesizedKeywordAbilitySurvivesARoundTrip(): void
    {
        $game = $this->populatedGame();
        $game->pushChainItem(new ChainItem(
            instanceId: 'p0:sprite:0',
            controllerIndex: 0,
            kind: ChainItemKind::Ability,
            sourceAbilityIndex: null,
            sourceKeyword: TriggeredKeyword::Temporary,
        ));

        $rebuilt = Boardgame::fromArray($this->payloadOf($game));
        $item = $rebuilt->topChainItem();

        self::assertNotNull($item);
        self::assertSame(TriggeredKeyword::Temporary, $item->sourceKeyword, 'rule 816.1.b');
        self::assertNull($item->sourceAbilityIndex, 'aucune liste où compter un rang');
    }

    /**
     * **Un payload 1.28 se lit « aucune capacité n'est synthétisée », et c'est la lecture EXACTE.**
     *
     * Le compilateur refusait `[Temporary]` par son nom (`unsupported_keyword: temporary`, 9 cartes)
     * et la 315.2 n'avait **aucun émetteur**, donc rien ne pouvait faire partir cette capacité :
     * toute capacité d'un plateau 1.28 se lit dans un artefact, à un rang que le payload porte.
     */
    public function testAChainItemWrittenBeforeTheKeywordReadsAsComingFromAnArtifact(): void
    {
        $game = $this->populatedGame();
        $game->pushChainItem(new ChainItem(
            instanceId: 'p0:unit:0',
            controllerIndex: 0,
            kind: ChainItemKind::Ability,
            sourceAbilityIndex: 0,
        ));

        $payload = $this->payloadOf($game);
        unset($payload['chain']['items'][0]['sourceKeyword']);

        $rebuilt = Boardgame::fromArray($payload);

        self::assertNull($rebuilt->topChainItem()?->sourceKeyword, 'un plateau 1.28 n’en portait aucune');
    }

    /**
     * **Et la relecture LÈVE sur un mot-clef qu'aucune famille ne connaît** — la stance
     * d'`AbilitySection::from()` et de `SuspensionStage::from()`.
     *
     * Une capacité synthétisée d'une seconde sorte ne doit pas se lire comme un Temporary : le
     * moteur **tuerait** une source que la règle voulait seulement faire piocher.
     */
    public function testAnUnknownSynthesizedKeywordIsRefusedRatherThanReadAsATemporary(): void
    {
        $game = $this->populatedGame();
        $game->pushChainItem(new ChainItem(
            instanceId: 'p0:unit:0',
            controllerIndex: 0,
            kind: ChainItemKind::Ability,
            sourceKeyword: TriggeredKeyword::Temporary,
        ));

        $payload = $this->payloadOf($game);
        $payload['chain']['items'][0]['sourceKeyword'] = 'deathknell';

        $this->expectException(\ValueError::class);

        Boardgame::fromArray($payload);
    }

    /**
     * **Schéma 1.32 — le coût ALTERNATIF fait l'aller-retour** (829.1.c.1).
     *
     * Il est stocké parce que rien ne le redérive, et l'origine ne suffit **pas** : trois familles
     * jouent depuis le Trash — les sorts à `[Flow]`, les 16 rejeux d'effet du corpus et une
     * permission globale — et une seule bannit (829.1.b.1). Un plateau repris sans ce champ
     * enverrait au Trash un sort que la règle bannit, ou l'inverse.
     */
    public function testAnAlternatePlayCostSurvivesARoundTrip(): void
    {
        $game = $this->populatedGame();
        $game->pushChainItem(new ChainItem(
            instanceId: 'p0:flow:0',
            controllerIndex: 0,
            kind: ChainItemKind::Spell,
            origin: ZoneId::Trash,
            alternateCost: AlternatePlayCost::Flow,
        ));

        $rebuilt = Boardgame::fromArray($this->payloadOf($game));
        $item = $rebuilt->topChainItem();

        self::assertNotNull($item);
        self::assertSame(AlternatePlayCost::Flow, $item->alternateCost, 'rule 829.1.c.1');
        self::assertSame(ZoneId::Trash, $item->origin, 'rule 420.1.a — les deux, et pas l’un pour l’autre');
    }

    /**
     * **Un payload 1.31 se lit « aucune carte n'a été jouée pour un coût alternatif ».**
     *
     * C'est la lecture EXACTE et non un défaut : le compilateur refusait `[Flow]` par la sorte de
     * sa capacité (`unsupported_ability: alternate_play_cost`, 15 cartes), donc aucune carte ne
     * pouvait être jouée depuis le Trash pour son Flow.
     */
    public function testAChainItemWrittenBeforeFlowReadsAsPlayedForItsOwnCost(): void
    {
        $game = $this->populatedGame();
        $game->pushChainItem(new ChainItem(
            instanceId: 'p0:unit:0',
            controllerIndex: 0,
            kind: ChainItemKind::Permanent,
            origin: ZoneId::Hand,
        ));

        $payload = $this->payloadOf($game);
        unset($payload['chain']['items'][0]['alternateCost']);

        $rebuilt = Boardgame::fromArray($payload);

        self::assertNull($rebuilt->topChainItem()?->alternateCost, 'un plateau 1.31 n’en portait aucun');
    }

    /**
     * **Et la relecture LÈVE sur un coût alternatif inconnu** — la stance de
     * `TriggeredKeyword::from()` et d'`AbilitySection::from()`.
     *
     * La 356.1 (« *for [Cost]* ») et la 356.5 (« *ignoring any and all costs* ») sont deux autres
     * coûts alternatifs sans producteur : lire l'un d'eux comme un Flow ferait **bannir** une carte
     * que la règle renvoie au Trash.
     */
    public function testAnUnknownAlternatePlayCostIsRefusedRatherThanReadAsFlow(): void
    {
        $game = $this->populatedGame();
        $game->pushChainItem(new ChainItem(
            instanceId: 'p0:flow:0',
            controllerIndex: 0,
            kind: ChainItemKind::Spell,
            origin: ZoneId::Trash,
            alternateCost: AlternatePlayCost::Flow,
        ));

        $payload = $this->payloadOf($game);
        $payload['chain']['items'][0]['alternateCost'] = 'ignoring_all_costs';

        $this->expectException(\ValueError::class);

        Boardgame::fromArray($payload);
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadOf(Boardgame $game): array
    {
        /** @var array<string, mixed> $payload */
        $payload = json_decode(json_encode($game, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

        return $payload;
    }

    /**
     * The reason the RNG was reworked before any of this was written.
     *
     * A shuffle consumes an unobservable number of values from its engine, so the old
     * mechanism — replaying a count of `getInt()` calls — could not restore the state after
     * one. Setup shuffles four decks, which made the very first snapshot unresumable. Here
     * the interrupted game and the uninterrupted one must agree on what comes next.
     */
    public function testAResumedGameDrawsWhatTheUninterruptedOneWouldHave(): void
    {
        $uninterrupted = Boardgame::newDuel('m-1', 'Alice', 'Bo', rngSeed: 4242);
        $this->fillDeck($uninterrupted->player(0), 40);

        // A shuffle, exactly the operation the old fast-forward could not account for.
        $uninterrupted->player(0)->mainDeck->shuffle($uninterrupted->randomizerFor('shuffle:main_deck:0'));

        $resumed = $this->roundTrip($uninterrupted);

        self::assertSame(
            $uninterrupted->randomizerFor('draw')->getInt(0, 1_000_000),
            $resumed->randomizerFor('draw')->getInt(0, 1_000_000),
            'a snapshot taken after a shuffle must resume the same random stream',
        );
    }

    public function testTheSameOperationTwiceDoesNotRepeatItself(): void
    {
        $game = Boardgame::newDuel('m-2', 'Alice', 'Bo', rngSeed: 99);

        $first = $game->randomizerFor('shuffle:main_deck:0')->getInt(0, 1_000_000);
        $second = $game->randomizerFor('shuffle:main_deck:0')->getInt(0, 1_000_000);

        self::assertNotSame($first, $second, 'an effect that reshuffles a deck must not deal the same order again');
        self::assertSame(['shuffle:main_deck:0' => 2], $game->rngOperationCounts());
    }

    public function testTwoOperationsAreIndependentOfEachOthersConsumption(): void
    {
        $game = Boardgame::newDuel('m-3', 'Alice', 'Bo', rngSeed: 7);
        $other = Boardgame::newDuel('m-3', 'Alice', 'Bo', rngSeed: 7);

        // The same seed, but one game consumes an unrelated operation first. Under a single
        // shared stream that would shift every later draw; under per-operation derivation it
        // must not.
        $other->randomizerFor('turn_order')->getInt(0, 1);

        self::assertSame(
            $game->randomizerFor('shuffle:rune_deck:1')->getInt(0, 1_000_000),
            $other->randomizerFor('shuffle:rune_deck:1')->getInt(0, 1_000_000),
        );
    }

    public function testTheSameSeedAndOperationGiveTheSameStreamAcrossRuns(): void
    {
        $draw = static fn (): int => Boardgame::newDuel('m-4', 'Alice', 'Bo', rngSeed: 2026)
            ->randomizerFor('shuffle:main_deck:0')
            ->getInt(0, 1_000_000);

        self::assertSame($draw(), $draw());
    }

    public function testTurnOrderConsumedBeforeTheGameExistsIsNotLost(): void
    {
        // Rule 115's draw decides firstPlayerIndex, a constructor argument, so it necessarily
        // happens before a Boardgame owns it. Handing the count back is what keeps the state
        // honest — a later call must get occurrence 1, not repeat occurrence 0.
        $seed = 555;
        $before = new \Random\Randomizer(new \Random\Engine\Mt19937(Boardgame::deriveSeed($seed, 'turn_order')));
        $firstPlayerIndex = $before->getInt(0, 1);

        $game = Boardgame::newDuel(
            'm-5',
            'Alice',
            'Bo',
            rngSeed: $seed,
            firstPlayerIndex: $firstPlayerIndex,
            rngOperationCounts: ['turn_order' => 1],
        );

        self::assertSame($firstPlayerIndex, $game->turnPlayerIndex());

        // The next call must continue at occurrence 1, not replay occurrence 0. Compared
        // against the derivation itself rather than against the drawn index: over a 0/1 draw
        // "the two differ" agrees by luck half the time, which is no assertion at all.
        $expected = new \Random\Randomizer(
            new \Random\Engine\Mt19937(Boardgame::deriveSeed($seed, 'turn_order', 1)),
        );
        self::assertSame(
            $expected->getInt(0, 1_000_000),
            $game->randomizerFor('turn_order')->getInt(0, 1_000_000),
        );
        self::assertSame(['turn_order' => 2], $game->rngOperationCounts());
    }

    private function roundTrip(Boardgame $game): Boardgame
    {
        return Boardgame::fromArray(
            json_decode(json_encode($game, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR),
        );
    }

    /**
     * A game with something in every field that serializes, so a dropped one fails rather
     * than passing on an empty default.
     */
    private function populatedGame(): Boardgame
    {
        $alice = new Player(0, 'Alice', points: 5, xp: 2);
        for ($i = 0; $i < 4; $i++) {
            $alice->hand->add(new CardInstance("i-hand-{$i}", 'ogn-001-001', 0, 0, ZoneId::Hand));
        }
        $this->fillDeck($alice, 6);
        $alice->trash->add(new CardInstance('i-trash', 'ogn-001-003', 0, 0, ZoneId::Trash));
        $alice->legendZone->add(new CardInstance('i-legend', 'ogn-001-004', 0, 0, ZoneId::LegendZone));
        $alice->championZone->add(new CardInstance('i-champ', 'ogn-001-005', 0, 0, ZoneId::ChampionZone));
        $alice->banishment->add(new CardInstance('i-banished', 'ogn-001-006', 0, 0, ZoneId::Banishment));

        $unit = new CardInstance('i-unit', 'ogn-001-007', 0, 1, ZoneId::Board, exhausted: true, attachedToInstanceId: 'i-gear');
        $unit->addStatusMarker('stunned');
        // 427 / 702 — schema 1.17: a Buff counter is a field that serializes, so it belongs to
        // "something in every field" above.
        $unit->placeBuff();
        // 709 — schema 1.19: the Might a Cleanup last observed. Written straight rather than by a
        // Cleanup, for the reason the Buff above is: this game is a payload, not a match.
        $unit->noteMight(4);
        // 442.1.a — schema 1.26: the Empowered status, a field that serializes, so it belongs to
        // "something in every field" above.
        $unit->empower();
        $alice->base->add($unit);

        $bo = new Player(1, 'Bo', points: 2, xp: 0);
        $bo->hand->add(new CardInstance('i-bo-hand', 'ogn-001-008', 1, 1, ZoneId::Hand));

        $contested = new Battlefield(
            new CardInstance('i-bf-0', 'ogn-002-001', 0, 0, ZoneId::Battlefield),
            controllerIndex: 1,
            // 1.12 — l'index du siège et non plus un booléen : 466.2.c.1 fait de LUI l'Attacker,
            // donc un round trip qui perdrait le nom perdrait les désignations du Combat.
            contestedBy: 0,
        );
        // 422.1 / 811.1.b — une carte face cachée porte le TOUR où elle l'a été (schéma 1.50) :
        // la relecture LÈVE sans lui (`CardInstance` `#une-carte-cachee-muette-leve`), et c'est ce
        // plateau monté à la main qui le prouve — aucune partie écrite avant la task-134 ne pouvait
        // peupler cette zone, mais un montage le peut, et c'est exactement le cas que le refus vise.
        $hidden = new CardInstance('i-hidden', 'ogn-001-009', 1, 1, ZoneId::FacedownZone);
        $hidden->markHiddenAt(4);
        $contested->facedownZone->add($hidden);
        // 141.1.a.1 — une Unit **à** un Battlefield, la zone que la 1.12 ajoute. Blessée, pour que
        // le round trip prouve qu'une unité d'un Battlefield est un Game Object aussi complet que
        // celle d'une Base — 124.1 ne l'efface qu'en quittant le Board, ce qu'elle ne fait pas ici.
        $atBattlefield = new CardInstance('i-bf-unit', 'ogn-001-011', 0, 0, ZoneId::Battlefield);
        $atBattlefield->markDamage(2);
        $contested->units->add($atBattlefield);

        $open = new Battlefield(new CardInstance('i-bf-1', 'ogn-002-002', 1, 1, ZoneId::Battlefield));

        $game = new Boardgame(
            matchId: 'm-round-trip',
            mode: GameMode::Duel1v1,
            victoryScore: GameMode::Duel1v1->victoryScore(),
            players: [$alice, $bo],
            battlefields: [$contested, $open],
            firstPlayerIndex: 1,
            rngSeed: 1234,
            rngOperationCounts: ['turn_order' => 1, 'shuffle:main_deck:0' => 1],
        );
        // Rule 328 makes the Chain both things at once: the card physically waits in its Zone
        // while the Chain Item beside it carries what the FEPR process reads (329, 337-340).
        // Both halves are populated so a round trip that dropped either one fails here.
        $game->chain()->zone->add(new CardInstance('i-spell', 'ogn-001-010', 1, 1, ZoneId::Chain));
        $game->pushChainItem(new ChainItem('i-spell', 1, ChainItemKind::Spell, ChainItemStatus::Finalized));
        $game->pushChainItem(new ChainItem('i-ability', 0, ChainItemKind::Ability));
        $game->chain()->recordPass();
        $game->grantPriorityTo(1);

        // Turn 7 with player 1 to play. `turnNumber` has no setter by design, so the only way
        // there is to play the turns. The resources are set afterwards out of order-independence
        // rather than necessity: rule 317.2.d's clearing lives in `ExpireTurn` (the Expiration
        // Step, and for every seat), not in the handover this loop calls.
        while ($game->turnNumber() < 7) {
            $game->advanceToNextTurn();
        }
        $alice->setEnergy(3);
        $alice->addPower('fury', 2);
        $alice->addPower('calm', 1);
        $bo->setEnergy(1);
        $game->setPhase(Phase::Ending, Step::Expiration);

        // 341/465 — un Combat en plein Damage Step, avec une passe déjà encaissée : l'état le plus
        // riche que la 1.13 sache porter, donc celui qu'un round trip doit rendre intact.
        //
        // **Après la boucle de tours, et c'est la 472 qui l'impose** : `advanceToNextTurn()` vide
        // l'ardoise des Battlefields scorés, ce qui est exactement son travail (« *once per
        // Battlefield **per turn*** »). Poser le marquage avant l'aurait effacé — et le test aurait
        // dénoncé une sérialisation cassée là où c'était le montage qui simulait un changement de
        // tour.
        $game->beginShowdown(new Showdown(
            battlefieldIndex: 0,
            step: CombatStep::Damage,
            attackerIndex: 1,
            defenderIndex: 0,
            consecutivePasses: 1,
        ));
        $game->markScoredThisTurn(1);

        return $game;
    }

    private function fillDeck(Player $player, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $player->mainDeck->add(
                new CardInstance("i-deck-{$player->index}-{$i}", 'ogn-001-002', $player->index, $player->index, ZoneId::MainDeck),
            );
        }
        for ($i = 0; $i < 12; $i++) {
            $player->runeDeck->add(
                new CardInstance("i-rune-{$player->index}-{$i}", 'ogn-003-001', $player->index, $player->index, ZoneId::RuneDeck),
            );
        }
    }
}
