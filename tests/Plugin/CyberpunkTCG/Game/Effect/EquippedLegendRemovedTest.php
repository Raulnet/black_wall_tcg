<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Chance\SeededChance;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\Moves;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An equipped Legend moved to an invalid area — cyberpunk E11/2.2.1, ADR 0878, on the states of {@see TurnStates}: the
 * Legend is removed from the game, face up, in its owner's removed pile (4.4.1, 5.13.2.1), and its Gears go to the
 * area it was sent to, unequipped (4.12.1, 4.12.2); no card is lost (1.7.3). The case of the measured game 38: Unlikely
 * Bond bottom-decks Jackie Welles: Mama's Favorite, played on the field with two Gears.
 */
final class EquippedLegendRemovedTest extends TestCase
{
    /** @return iterable<string, array{string, ZoneKind}> */
    public static function destinations(): iterable
    {
        yield 'bottom of the deck (11.15.1)' => ['bottom', ZoneKind::Deck];
        yield 'hand (5.4)' => ['hand', ZoneKind::Hand];
        yield 'trash (5.9.3)' => ['trash', ZoneKind::Trash];
        yield 'Eddies area (11.12.1.1)' => ['eddies', ZoneKind::Eddies];
    }

    #[DataProvider('destinations')]
    public function test_an_equipped_legend_is_removed_and_its_gears_go_where_it_was_sent(string $to, ZoneKind $area): void
    {
        $origin = self::equipped();
        [$state, $moved] = Moves::move($origin, ['s0-l9'], $to, new SeededChance(), new SlugCharacteristics());

        self::assertSame([], GameStateInvariants::conservation($origin, $state), '1.7.3: no card is lost');
        self::assertSame(['s0-l9'], self::ids($state->seat(0)->cards(ZoneKind::Removed)), '4.4.1');
        self::assertTrue($state->seat(0)->cards(ZoneKind::Removed)[0]->faceUp, '5.13.2.1');
        self::assertNull($state->seat(0)->cards(ZoneKind::Removed)[0]->equippedTo);
        $gears = array_values(array_filter(
            $state->seat(0)->cards($area),
            static fn (CardInstance $card): bool => \in_array($card->id, ['s0-g1', 's0-g2'], true),
        ));
        self::assertCount(2, $gears, '4.12.2: the Gears follow the Legend');
        foreach ($gears as $gear) {
            self::assertNull($gear->equippedTo, '4.12.1');
        }
        self::assertSame(
            [['s0-l9', 'removed'], ['s0-g1', $area->value], ['s0-g2', $area->value]],
            array_map(static fn (array $move): array => [$move['card'], $move['to']], $moved),
        );
    }

    /** 11.15.1.3: a Legend bottom-decked with a Unit, both equipped: the Legend is removed, nothing else is lost. */
    public function test_a_legend_bottom_decked_with_an_equipped_unit_loses_no_card(): void
    {
        $origin = self::equipped();
        $field = $origin->seat(0)->cards(ZoneKind::Field);
        $unit = $field[0]->id;
        $origin = $origin->withSeat($origin->seat(0)->withCards(ZoneKind::Field, [
            ...$field,
            new CardInstance('s0-g3', 'gear-1', 0, true, Readiness::Ready, false, $unit),
        ]));
        [$state, $moved] = Moves::move(
            $origin,
            ['s0-l9', $unit],
            'bottom',
            new SeededChance(),
            new SlugCharacteristics(),
        );

        self::assertSame([], GameStateInvariants::conservation($origin, $state));
        self::assertSame(['s0-l9'], self::ids($state->seat(0)->cards(ZoneKind::Removed)));
        $to = array_column($moved, 'to');
        self::assertSame('removed', $to[0]);
        self::assertSame(array_fill(0, \count($to) - 1, 'deck'), \array_slice($to, 1), '4.12.3');
        self::assertContains('s0-g3', self::ids($state->seat(0)->cards(ZoneKind::Deck)));
    }

    private static function equipped(): GameState
    {
        $state = TurnStates::main();

        return $state->withSeat($state->seat(0)->withCards(ZoneKind::Field, [
            ...$state->seat(0)->cards(ZoneKind::Field),
            new CardInstance('s0-l9', 'legend-2', 0, true, Readiness::Ready),
            new CardInstance('s0-g1', 'gear-1', 0, true, Readiness::Ready, false, 's0-l9'),
            new CardInstance('s0-g2', 'gear-2', 0, true, Readiness::Ready, false, 's0-l9'),
        ]));
    }

    /**
     * @param list<CardInstance> $cards
     *
     * @return list<string>
     */
    private static function ids(array $cards): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $cards);
    }
}
