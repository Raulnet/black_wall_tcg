<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\Play\PlayedEvents;
use App\Plugin\OnePieceCardGame\Game\Play\PlayEffects;
use App\Plugin\OnePieceCardGame\Game\Resolve\EventActivations;
use App\Plugin\OnePieceCardGame\Game\Resolve\WindowEvents;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.25, point 4 — « When you activate an Event » (8.1.3.1.1, `EventActivations`): opened AFTER the Event's own
 * effect, never in its group (FAQ `qa_op11`); and « When your opponent activates [Blocker] », opened with the block —
 * on REAL cards and their REAL artefacts.
 */
final class EighthLotActivateTest extends TestCase
{
    private const string PAGE_ONE = 'OP04-053'; // [DON!! x1] [Once Per Turn] When you activate an Event, draw 1 card …
    private const string EVENT = 'OP01-116';    // an Event with a [Main]
    private const string LUFFY = 'ST10-006';    // [Once Per Turn] When your opponent activates a [Blocker], K.O. …

    /** The Event activated: its [Main] waits first, Page One's window after it, the two in no common group. */
    public function test_the_window_opens_after_the_events_effect(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        [$game, $pageOne] = FieldGames::place($game, 0, self::PAGE_ONE);
        $event = $game->state->seat(0)->zone(ZoneKind::Hand)->cards[0]->id;
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            $data['zones']['hand'][0]['card'] = self::EVENT;

            return $data;
        });
        $texts = new ArtefactFiles();
        $cards = SetupGames::corpus();
        $played = new PlayEffects(
            $texts,
            new PlayedEvents($texts, $cards, Readers::of($cards, $texts)->filters),
            new EventActivations($texts),
        );

        $state = $played->eventActivated($game->state, 0, $event);

        $queue = $state->resolution->queue;
        self::assertSame([$event, $pageOne], array_map(static fn (QueuedEffect $one): string => $one->card, $queue));
        self::assertSame([PlayEffects::MAIN, WindowEvents::WHEN], array_map(
            static fn (QueuedEffect $one): string => $one->window,
            $queue,
        ));
        self::assertNull($queue[0]->together);
        self::assertNull($queue[1]->together);
    }

    /** The opponent's [Blocker] activated: the attacking seat's Luffy waits; the blocking seat's own card does not. */
    public function test_the_opponents_blocker_opens_the_attacking_seats_window(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        [$game, $luffy] = FieldGames::place($game, 0, self::LUFFY);
        [$game] = FieldGames::place($game, 1, self::LUFFY);
        $activations = new EventActivations(new ArtefactFiles());

        $opened = $activations->blocked($game->state, 1);

        self::assertSame([[0, $luffy, 't1']], array_map(
            static fn (QueuedEffect $one): array => [$one->seat, $one->card, $one->effect],
            $opened,
        ));
    }

    /** The cards of the corpus read in full; « your opponent activates an Event » stays a gap, named. */
    public function test_cards_printing_the_windows(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::PAGE_ONE, 'OP10-003', self::LUFFY] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
        $remainders = $coverage->card('OP11-012')->remainders;
        self::assertStringContainsString('Événement adverse', $remainders[0]->missing);
    }
}
