<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\UnreadableState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use PHPUnit\Framework\TestCase;

/**
 * Play and call by an effect — cyberpunk E8/2.23, 11.7.2, 11.7.3, 11.14: the card played by the gesture of the turn
 * (`Turn\PlayACard::byEffect()`), the Legend called by its one writing (`Turn\CallALegend::flipped()`), nothing paid.
 * The lines are written as the CardAst prints Tyger's Whisper, We Gotta Live Together, River Ward and Judy Álvarez.
 */
final class PlayAndCallTest extends TestCase
{
    /** Tyger's Whisper: « You may Call a Legend for free » — the face-down one, flipped, kept as the call, unpaid. */
    public function test_a_legend_is_called_for_free_once_per_turn(): void
    {
        $state = EffectGames::state();
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [self::call()])]);
        [$after, $asked] = HandAndDeckGames::run($referee, $state, ['apply_effect', 'choose_targets:s0-l1']);

        self::assertSame(['choose_targets:s0-l1'], $asked[1][2], '11.14.1.1: the friendly face-down Legend only');
        self::assertTrue(self::legend($after, 's0-l1')->faceUp);
        self::assertSame('s0-l1', $after->seat(0)->calledThisTurn, '11.14.2');
        self::assertSame(Readiness::Ready, $after->seat(0)->cards(ZoneKind::Eddies)[0]->readiness, 'for free');
    }

    /** FAQ A275, 11.14.2: a seat that has called this turn calls no other, the « may » not even asked. */
    public function test_no_legend_is_called_twice_in_a_turn(): void
    {
        $origin = EffectGames::state();
        $zero = $origin->seat(0);
        $state = $origin->withSeat($zero->withTurnActions($zero->soldThisTurn, 's0-l2'));
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [self::call()])]);
        [$after, $asked] = HandAndDeckGames::run($referee, $state);

        self::assertSame([], $asked);
        self::assertFalse(self::legend($after, 's0-l1')->faceUp);
    }

    /** We Gotta Live Together: up to 2 Units of cost 3 or less from the trash, entering ready with Lag, unpaid. */
    public function test_units_are_played_from_the_trash_for_free(): void
    {
        $origin = EffectGames::state();
        $trash = [new CardInstance('s0-t1', 'unit-2', 0, true), new CardInstance('s0-t2', 'unit-9', 0, true),
            new CardInstance('s0-t3', 'unit-3', 0, true)];
        $state = $origin->withSeat($origin->seat(0)->withCards(ZoneKind::Trash, $trash));
        $play = ['kind' => 'instruction', 'verb' => 'play', 'from' => ['trash'], 'free' => true,
            'target' => ['quantifier' => 'up_to', 'count' => 2, 'types' => ['unit'], 'filters' => [
                ['property' => 'cost', 'comparison' => 'le', 'value' => 3, 'text' => 'cost 3 or less'],
            ], 'text' => 'up to 2 Units with cost 3 or less'], 'text' => 'Play up to 2 Units … for free'];
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [$play])]);
        [$after, $asked] = HandAndDeckGames::run($referee, $state, ['choose_targets:s0-t1,s0-t3']);

        self::assertContains('choose_targets:s0-t1,s0-t3', $asked[0][2], 'unit-9 costs more than 3');
        self::assertSame(['s0-t2'], HandAndDeckGames::zone($after, 0, ZoneKind::Trash));
        $entered = \array_slice($after->seat(0)->cards(ZoneKind::Field), -2);
        self::assertSame(['s0-t1', 's0-t3'], array_map(static fn (CardInstance $c): string => $c->id, $entered));
        self::assertTrue($entered[0]->lag && Readiness::Ready === $entered[0]->readiness, '4.6, 4.7: ready, Lag');
        self::assertSame(Readiness::Ready, $after->seat(0)->cards(ZoneKind::Eddies)[0]->readiness, 'for free');
    }

    /** River Ward: a Gear played for free asks its holder after it is chosen (4.10.2), and is equipped to it. */
    public function test_a_gear_played_by_an_effect_asks_its_holder(): void
    {
        $state = EffectGames::state();
        $play = ['kind' => 'instruction', 'verb' => 'play', 'from' => ['hand'], 'free' => true,
            'target' => ['quantifier' => 'a', 'types' => ['gear'], 'text' => 'a Gear'], 'text' => 'Play a Gear'];
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [$play])]);
        [$after, $asked] = HandAndDeckGames::run($referee, $state, ['choose_targets:s0-m3', 'choose_targets:s0-m6']);

        self::assertSame('choose_targets:s0-m3', $asked[0][1]);
        self::assertContains('choose_targets:s0-l2', $asked[1][2], 'a face-up Legend holds a Gear');
        self::assertNotContains('choose_targets:s0-l1', $asked[1][2], 'a face-down one does not');
        $gear = self::find($after, 's0-m3');
        self::assertSame(['s0-m6', true], [$gear?->equippedTo, $gear?->faceUp]);
    }

    /**
     * Contract 1.11: the holder chosen is a binding at `effects.0.holder` — read back exactly, and refused in a
     * payload of 1.10 ({@see GameStateVersion}, `#relecture-1-10`).
     */
    public function test_the_holder_chosen_is_a_binding_of_the_contract_1_11(): void
    {
        $origin = EffectGames::state();
        $play = ['kind' => 'instruction', 'verb' => 'play', 'from' => ['hand'], 'free' => true,
            'target' => ['quantifier' => 'a', 'types' => ['gear'], 'text' => 'a Gear'], 'text' => 'Play a Gear'];
        $referee = EffectGames::referee($origin, [LineAbilities::play(0, [$play])]);
        $state = $referee->settle(EffectGames::play($referee, $origin)->state)->state;
        $state = $referee->settle($referee->answer($state, 0, 'choose_targets:s0-m3')->state)->state;
        $state = $referee->answer($state, 0, 'choose_targets:s0-m6')->state;
        $stored = json_decode((string) json_encode($state->toArray()), true);
        self::assertIsArray($stored);

        self::assertContains('effects.0.holder', array_column($stored['effects']['resolving']['done'], 'at'));
        self::assertEquals($state, GameStateVersion::read(GameStateVersion::CURRENT, $stored));
        $this->expectException(UnreadableState::class);
        $this->expectExceptionMessage('it is chosen since 1.11');
        GameStateVersion::read(GameStateVersion::KEYWORD_PLACES, $stored);
    }

    /**
     * Judy Álvarez: « Reveal the top card of your deck. You may play it for free. Otherwise, add it to your hand. »
     * — a Unit played from the deck, its {PLAY} pending and resolved; declined, it is added to the hand.
     */
    public function test_the_top_card_revealed_is_played_or_added(): void
    {
        $origin = EffectGames::state();
        $state = $origin->withSeat($origin->seat(0)->withCards(ZoneKind::Deck, [
            new CardInstance('s0-d1', 'unit-1-play', 0), new CardInstance('s0-d2', 'unit-1', 0),
        ]));
        $lines = [LineAbilities::play(0, self::judy())];
        $others = ['unit-1-play' => [LineAbilities::play(0, [LineAbilities::draw(1)])]];
        $referee = EffectGames::referee($state, $lines, $others);
        [$played] = HandAndDeckGames::run($referee, $state, ['apply_effect']);
        [$added] = HandAndDeckGames::run($referee, $state, ['decline_effect']);

        self::assertNotNull(self::find($played, 's0-d1') ?? null);
        self::assertSame(ZoneKind::Field, $played->seat(0)->zoneOf('s0-d1'));
        self::assertContains('s0-d2', EffectGames::hand($played), 'its {PLAY} drew the next card (11.7.3)');
        self::assertContains('s0-d1', EffectGames::hand($added));
    }

    /**
     * Heywood Ripperdoc: « You may defeat a Gear. If its cost equals the value of a friendly Gig, draw 1. » — the cost
     * of the Gear defeated, read in the trash (`CompareCondition`, E8/2.23).
     */
    public function test_the_cost_of_the_card_defeated_is_compared(): void
    {
        $its = ['property' => 'cost', 'of' => ['ref' => 'its', 'antecedent' => ['at' => 'effects.0.target',
            'role' => 'target', 'verbs' => ['defeat'], 'quantifier' => 'a', 'types' => ['gear'], 'text' => 'a Gear'],
            'text' => 'its'], 'text' => 'its cost'];
        $gig = ['property' => 'value', 'of' => ['quantifier' => 'a', 'allegiance' => 'friendly', 'types' => ['gig'],
            'text' => 'a friendly Gig'], 'text' => 'the value of a friendly Gig'];
        $lines = [LineAbilities::play(0, [
            ['kind' => 'instruction', 'verb' => 'defeat', 'modality' => 'may', 'text' => 'You may defeat a Gear',
                'target' => ['quantifier' => 'a', 'types' => ['gear'], 'text' => 'a Gear']],
            LineAbilities::draw(1, ['condition' => ['kind' => 'condition', 'test' => 'compare', 'left' => $its,
                'comparison' => 'eq', 'right' => $gig, 'text' => 'its cost equals the value of a friendly Gig']]),
        ])];
        $answers = ['apply_effect', 'choose_targets:s0-m10'];
        $equal = EffectGames::state(3, [2]);
        [$drawn] = HandAndDeckGames::run(EffectGames::referee($equal, $lines), $equal, $answers);
        $other = EffectGames::state(3, [3]);
        [$not] = HandAndDeckGames::run(EffectGames::referee($other, $lines), $other, $answers);

        self::assertSame(ZoneKind::Trash, $drawn->seat(0)->zoneOf('s0-m10'));
        self::assertContains('s0-m21', EffectGames::hand($drawn), 'gear-2 costs 2, a d4 shows 2');
        self::assertNotContains('s0-m21', EffectGames::hand($not));
    }

    /** @return array<string, mixed> « You may Call a Legend for free » */
    private static function call(): array
    {
        return ['kind' => 'instruction', 'verb' => 'call', 'free' => true, 'modality' => 'may',
            'target' => ['quantifier' => 'a', 'types' => ['legend'], 'text' => 'a Legend'],
            'text' => 'You may Call a Legend for free'];
    }

    /** @return list<array<string, mixed>> */
    private static function judy(): array
    {
        $it = ['ref' => 'it', 'antecedent' => ['at' => 'effects.0.target', 'role' => 'target', 'verbs' => ['reveal'],
            'quantifier' => 'the', 'count' => 1, 'owner' => 'you', 'types' => ['card'], 'text' => 'the top card'],
            'text' => 'it'];

        return [
            ['kind' => 'instruction', 'verb' => 'reveal', 'target' => ['quantifier' => 'the', 'count' => 1,
                'types' => ['card'], 'zone' => 'deck', 'owner' => 'you', 'position' => 'top',
                'text' => 'the top card of your deck'], 'text' => 'Reveal the top card of your deck'],
            ['kind' => 'instruction', 'verb' => 'play', 'target' => $it, 'free' => true, 'modality' => 'may',
                'text' => 'You may play it for free'],
            ['kind' => 'instruction', 'verb' => 'add', 'target' => $it, 'to' => 'hand', 'link' => 'otherwise',
                'text' => 'add it to your hand'],
        ];
    }

    private static function legend(GameState $state, string $id): CardInstance
    {
        return self::find($state, $id) ?? self::fail($id . ' is nowhere');
    }

    private static function find(GameState $state, string $id): ?CardInstance
    {
        foreach ($state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                if ($card->id === $id) {
                    return $card;
                }
            }
        }

        return null;
    }
}
