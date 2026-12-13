<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkBoard;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatMask;
use PHPUnit\Framework\TestCase;

/**
 * What the board serves the screen so that it computes nothing — cyberpunk E9/4.2, readings 1, 2, 3, 6 and 12, each on
 * the declared game of the board (`cyberpunk-board`, E9/4.1) or of the turn (`cyberpunk-turn`), played on by the pure
 * engine. Without a base.
 */
final class CyberpunkBoardReadingsTest extends TestCase
{
    /** Reading 1: each die of the fixer and Gig areas carries the identifier the offers designate. */
    public function test_a_die_is_served_with_the_identifier_the_offer_designates(): void
    {
        $points = new BoardPoints('cyberpunk-turn');
        $state = BoardPoints::state('cyberpunk-turn', 'roll-in');
        $seat = self::board($points, $state)['seats'][$state->activeSeat];
        $offer = $points->referee->offer($state);
        self::assertNotNull($offer);

        $fixer = array_column($seat['dice']['fixer'], 'id');
        self::assertNotEmpty($fixer);
        foreach ($offer->actions as $action) {
            self::assertContains($action->designates[0], $fixer, 'the roll in designates a die by the id served');
        }
        self::assertSame(
            array_map(
                static fn (GigDie $die): string => sprintf('s%d-%s', $die->owner, $die->shape->value),
                $state->seat((int) $state->activeSeat)->dice(ZoneKind::Fixer),
            ),
            $fixer,
            'in the order of the state',
        );
        $gigs = self::board($points, BoardPoints::state('cyberpunk-board', 'attack-gig'))['seats'][1]['dice']['gig'];
        self::assertSame(['s1-d4', 's1-d6', 's0-d4', 's1-d8'], array_column($gigs, 'id'), 'a die stolen keeps its id');
        self::assertSame(
            ['id' => 's0-d4', 'owner' => 0, 'shape' => 'd4', 'value' => 3, 'min' => false, 'max' => false],
            $gigs[2],
        );
    }

    /** Reading 2: the ready Eddies and their total, read from orientations whatever their face. */
    public function test_the_ready_eddies_and_their_total_are_served(): void
    {
        $points = new BoardPoints();

        self::assertSame(['ready' => 1, 'total' => 1], self::eddies($points, 'play-unit'));
        self::assertSame(['ready' => 0, 'total' => 1], self::eddies($points, 'refused'));
        self::assertSame(['ready' => 0, 'total' => 0], self::eddies($points, 'sell'));
    }

    /** Reading 3: a die at its lowest value is min (6.3.1), at its highest max (6.3.2); a fixer die at its highest. */
    public function test_a_gig_at_its_lowest_or_highest_value_is_min_or_max(): void
    {
        $points = new BoardPoints();
        $state = BoardPoints::state('cyberpunk-board', 'sell');
        foreach (self::board($points, $state)['seats'][0]['dice']['fixer'] as $die) {
            self::assertSame([false, true], [$die['min'], $die['max']], $die['id'] . ': ADR 0666');
        }
        $seat = $state->seat(0);
        foreach ([1 => [true, false], 3 => [false, false], 4 => [false, true]] as $value => $marks) {
            $die = $seat->dice(ZoneKind::Gig)[0]->withValue($value);
            $rolled = $state->withSeat($seat->withDice(ZoneKind::Gig, [$die]));
            $die = self::board($points, $rolled)['seats'][0]['dice']['gig'][0];
            self::assertSame($marks, [$die['min'], $die['max']], 'a d4 at ' . $value);
        }
    }

    /** Reading 6: the rule that forbids a Unit to attack — « This Unit can't attack » (2.6), the Lag (9.3.1.1). */
    public function test_a_unit_that_cannot_attack_is_marked_with_its_rule(): void
    {
        $points = new BoardPoints();
        $marks = static fn (GameState $state, int $seat): array => array_column(
            self::board($points, $state)['seats'][$seat]['bodies'],
            'cannotAttack',
            'id',
        );

        $refused = BoardPoints::state('cyberpunk-board', 'refused');
        self::assertSame(['s0-m01' => '2.6'], $marks($refused, 0), 'Corpo Security « can\'t attack », lagging too');
        self::assertSame(
            ['s0-m01' => '2.6', 's0-m04' => '9.3.1.1', 's0-l1' => null],
            $marks(self::lagging(BoardPoints::state('cyberpunk-board', 'play-gear'), 's0-m04'), 0),
            'lagging, Augmented Negotiators; a Legend of the Legends area is never asked',
        );
        $gear = BoardPoints::state('cyberpunk-board', 'play-gear');
        self::assertSame(['s0-m01' => '2.6', 's0-m04' => null, 's0-l1' => null], $marks($gear, 0));
        self::assertSame(
            ['s1-m01' => '2.6'],
            $marks(BoardPoints::state('cyberpunk-board', 'play-gear'), 1),
            'Jacked-In Voodoo Boy « can\'t attack unless you played a Program this turn »',
        );
        $bare = CyberpunkBoard::of(
            self::lagging(BoardPoints::state('cyberpunk-board', 'play-gear'), 's0-m04'),
            $points->cards->reader(),
        )['seats'][0]['bodies'];
        self::assertSame(
            [null, '9.3.1.1'],
            array_column(\array_slice($bare, 0, 2), 'cannotAttack'),
            'without the CardAst no prohibition is read, and nothing lifts the Lag',
        );
    }

    /** Reading 12: the Gigs the attack steals, served from the declaration to the steal, the Steal Step's own count. */
    public function test_the_gigs_to_steal_are_served_from_the_declaration_until_the_steal(): void
    {
        $points = new BoardPoints();
        [$state] = $points->answer(BoardPoints::state('cyberpunk-board', 'attack-gig'), 0, 'attack:s0-m04,s1-gig');
        $served = [self::board($points, $state)['attack']];
        $opened = null;
        foreach ($points->until($state, 0, static fn (GameState $one): bool => null !== $one->attack
            && 'steal' === $one->attack->step->value && null !== $one->request) as [, $after, $step]) {
            $served[] = self::board($points, $after)['attack'];
            $opened = 'open_steal_step' === $step?->step->value ? $step : $opened;
        }

        self::assertNotNull($opened);
        foreach ($served as $attack) {
            self::assertSame($opened->revealed['toChoose'], $attack['toSteal'], 'the count the Steal Step opens with');
            self::assertSame([], $attack['chosen']);
        }
        self::assertSame(1, $opened->revealed['toChoose'], 'power 3 steals 1 (9.20.1.2)');
        self::assertNull(self::board($points, BoardPoints::state('cyberpunk-board', 'attack-unit'))['attack']);
    }

    /** Reading 12: against a Unit, nothing is stolen; the Gigs chosen are served by their id. */
    public function test_an_attack_on_a_unit_steals_nothing_and_a_gig_chosen_is_served_by_its_id(): void
    {
        $points = new BoardPoints();
        [$state] = $points->answer(BoardPoints::state('cyberpunk-board', 'attack-unit'), 0, 'attack:s0-m04,s1-m01');
        self::assertNull(self::board($points, $state)['attack']['toSteal']);

        $points = new BoardPoints('cyberpunk-turn');
        $steal = BoardPoints::state('cyberpunk-turn', 'steal');
        $offer = $points->referee->offer($steal);
        self::assertNotNull($offer);
        self::assertSame([], self::board($points, $steal)['attack']['chosen']);
        $first = $offer->actions[0];
        $chosen = $points->referee->answer($steal, $offer->request->seat, $first->id)->state;
        self::assertSame(
            [$first->designates[0]],
            self::board($points, $chosen)['attack']['chosen'],
            'chosen, by the id the offer designated, and not moved yet (11.5.1.6.1)',
        );
    }

    /** @return array<string, mixed> the Eddies seat 0 is served at the point `$point` of the board's game */
    private static function eddies(BoardPoints $points, string $point): array
    {
        return self::board($points, BoardPoints::state('cyberpunk-board', $point))['seats'][0]['eddies'];
    }

    /** @return array<string, mixed> the board as seat 0 reads it */
    private static function board(BoardPoints $points, GameState $state): array
    {
        $abilities = $points->cards->abilities();

        $board = CyberpunkBoard::of($state, $points->cards->reader(), $abilities);

        return CyberpunkSeatMask::board($board, $state, 0, $abilities);
    }

    private static function lagging(GameState $state, string $id): GameState
    {
        $seat = $state->seat(0);

        return $state->withSeat($seat->withCards(ZoneKind::Field, array_map(
            static fn (CardInstance $card): CardInstance => $card->id === $id ? $card->withLag(true) : $card,
            $seat->cards(ZoneKind::Field),
        )));
    }
}
