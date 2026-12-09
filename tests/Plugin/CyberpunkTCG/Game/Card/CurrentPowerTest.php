<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Card;

use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The current power of a Unit or a Legend, derived from the state and the tracked corpus — cyberpunk E8/2.5 (3.17.2).
 *
 * Seat 0's field: `s0-m1` 6th Street Recruits (6) with Gorilla Arms (3) and Mantis Blades (2) equipped, `s0-m2` the
 * same Unit bare, `s0-l1` V: Streetkid (6) played as a Unit with Mandibular Upgrade (0), `s0-m6` Delamain (0).
 * Seat 0's Legends area: `s0-l2` Rebecca (null cost, no power) face up with Kiroshi Optics (1). Seat 1's field: `s1-m1`
 * the Recruits, bare. Seat 0's hand: `s0-m9` a Program.
 */
final class CurrentPowerTest extends TestCase
{
    public function test_a_unit_adds_the_power_of_every_gear_equipped_to_it(): void
    {
        $power = new CurrentPower(Corpus::tracked());
        $state = self::state();

        self::assertSame(11, $power->of($state, 's0-m1'));
        self::assertSame(6, $power->of($state, 's0-m2'), 'a Gear equipped to another Unit adds nothing');
        self::assertSame(6, $power->of($state, 's1-m1'));
        self::assertSame(0, $power->of($state, 's0-m6'));
    }

    public function test_a_legend_on_the_field_and_a_face_up_legend_with_their_gears(): void
    {
        $power = new CurrentPower(Corpus::tracked());
        $state = self::state();

        self::assertSame(6, $power->of($state, 's0-l1'), 'a Gear of power 0 adds 0');
        self::assertSame(1, $power->of($state, 's0-l2'), 'a Legend that prints no power has its Gears\' (4.10.2)');
    }

    public function test_the_power_is_read_again_from_the_state_never_stored(): void
    {
        $power = new CurrentPower(Corpus::tracked());
        $state = self::state();
        $field = array_values(array_filter(
            $state->seat(0)->cards(ZoneKind::Field),
            static fn (CardInstance $card): bool => 's0-m4' !== $card->id,
        ));

        self::assertSame(9, $power->of($state->withSeat($state->seat(0)->withCards(ZoneKind::Field, $field)), 's0-m1'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function refused(): iterable
    {
        yield 'an equipped Gear' => ['s0-m3', 'is a Gear'];
        yield 'a Program' => ['s0-m9', 'is a Program'];
        yield 'a card no area holds' => ['s0-m99', 'No area of either seat holds the card s0-m99'];
    }

    #[DataProvider('refused')]
    public function test_only_a_unit_or_a_legend_of_the_state_has_a_power(string $id, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        (new CurrentPower(Corpus::tracked()))->of(self::state(), $id);
    }

    private static function state(): GameState
    {
        $ready = Readiness::Ready;
        $zero = new SeatState(0, [
            ZoneKind::Hand->value => [new CardInstance('s0-m9', 'all-is-lost', 0)],
            ZoneKind::Field->value => [
                new CardInstance('s0-m1', '6th-street-recruits', 0, true, $ready),
                new CardInstance('s0-m3', 'gorilla-arms', 0, true, null, false, 's0-m1'),
                new CardInstance('s0-m4', 'mantis-blades', 0, true, null, false, 's0-m1'),
                new CardInstance('s0-m2', '6th-street-recruits', 0, true, $ready),
                new CardInstance('s0-l1', 'v-streetkid', 0, true, $ready),
                new CardInstance('s0-m5', 'mandibular-upgrade', 0, true, null, false, 's0-l1'),
                new CardInstance('s0-m6', 'delamain-rideshare-ai', 0, true, $ready),
            ],
            ZoneKind::Legends->value => [
                new CardInstance('s0-l2', 'rebecca-having-a-moment', 0, true, $ready),
                new CardInstance('s0-m7', 'kiroshi-optics', 0, true, null, false, 's0-l2'),
            ],
        ]);
        $one = new SeatState(1, [
            ZoneKind::Field->value => [new CardInstance('s1-m1', '6th-street-recruits', 1, true, $ready)],
        ]);

        return new GameState(null, [$zero, $one]);
    }
}
