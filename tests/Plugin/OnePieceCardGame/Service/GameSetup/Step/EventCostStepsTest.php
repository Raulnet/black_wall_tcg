<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/5.2.4 — the rank of an Event played whose effect prints a cost paid with the card
 * (`MainSteps#cout-de-l-effet`, `EventPlaced`), on the first rank of each sub-case and each DON!! route the survey of
 * the fiche named, taken in the seventy games as a session writes them (`DraftRanks`): served without `partial`, with
 * the artefacts and without them, the card's payment, the Event to the trash, then the cost of its effect; the same
 * moves to both seats, the Event and a card trashed from the hand revealed to the seat that did not see them; the
 * line of the fact by its template, the Event named, the DON!! of the card's payment its `cost`.
 *
 * - `OP06-115` — « [Counter] You may trash 1 card from your hand: … » (cost 0);
 * - `OP07-076` Ramollo Beam Sword — « [Counter] DON!! −1: … » (cost 2);
 * - `OP15-078` Mamaragan — « [Main] DON!! −2: … » (cost 0, ADR 0255).
 */
final class EventCostStepsTest extends TestCase
{
    private const string TEACH = 'black_teach_sabotee_yp_11_08_2026';

    private const string KAIDO = 'purple_kaido_shimomon_11_12_2026';

    private const string ROBIN = 'robin_dalen_11_12_2026';

    private const string KOALA = 'koala_hand_cream_11_10_2026';

    /**
     * @return array<string, array{string, string, int, int, list<string>, string, array<string, int|string>}> game,
     *                                                                                                        rank, the
     *                                                                                                        moves,
     *                                                                                                        line
     */
    public static function cases(): array
    {
        $counter = 'battle.counter_event';
        $main = 'main.play_event';

        return [
            '1. [Contre], a card of the hand trashed' => [self::TEACH, self::ROBIN, 3, 97, ['move', 'move:hand>trash'],
                $counter, ['subject' => 'Player 2', 'cost' => 0, 'number' => 'OP06-115']],
            '2. [Contre] DON!! −1, an active DON!!, seat 2' => [self::TEACH, self::KAIDO, 3, 126,
                ['don:active>rested', 'move', 'don:active>don_deck'], $counter,
                ['subject' => 'Player 2', 'cost' => 2, 'number' => 'OP07-076']],
            '2. [Contre] DON!! −1, an active DON!!, seat 1' => [self::KAIDO, self::ROBIN, 2, 160,
                ['don:active>rested', 'move', 'don:active>don_deck'], $counter,
                ['subject' => 'Player 1', 'cost' => 2, 'number' => 'OP07-076']],
            '2. [Contre] DON!! −1, a given DON!!' => [self::KOALA, self::KAIDO, 9, 235,
                ['don:active>rested', 'move', 'don:given>don_deck'], $counter,
                ['subject' => 'Player 2', 'cost' => 2, 'number' => 'OP07-076']],
            '2. [Contre] DON!! −1, a rested DON!!' => [self::KOALA, self::KAIDO, 2, 169,
                ['don:active>rested', 'move', 'don:rested>don_deck'], $counter,
                ['subject' => 'Player 2', 'cost' => 2, 'number' => 'OP07-076']],
            '3. [Principale] DON!! −2, two given DON!!, one card' => [self::TEACH, self::KAIDO, 6, 67,
                ['move', 'don:given>don_deck'], $main,
                ['subject' => 'Player 2', 'cost' => 0, 'number' => 'OP15-078']],
            '3. [Principale] DON!! −2, two active DON!!' => [self::TEACH, self::KAIDO, 5, 14,
                ['move', 'don:active>don_deck'], $main, ['subject' => 'Player 2', 'cost' => 0, 'number' => 'OP15-078']],
            '3. [Principale] DON!! −2, two rested DON!!' => [self::TEACH, self::KAIDO, 9, 108,
                ['move', 'don:rested>don_deck'], $main, ['subject' => 'Player 2', 'cost' => 0, 'number' => 'OP15-078']],
            '3. [Principale] DON!! −2, given and rested' => [self::TEACH, self::KAIDO, 10, 149,
                ['move', 'don:given>don_deck', 'don:rested>don_deck'], $main,
                ['subject' => 'Player 2', 'cost' => 0, 'number' => 'OP15-078']],
            '3. [Principale] DON!! −2, rested and active, seat 1' => [self::KAIDO, self::ROBIN, 2, 50,
                ['move', 'don:rested>don_deck', 'don:active>don_deck'], $main,
                ['subject' => 'Player 1', 'cost' => 0, 'number' => 'OP15-078']],
        ];
    }

    /**
     * @param list<string>              $kinds
     * @param array<string, int|string> $params
     */
    #[DataProvider('cases')]
    public function test_the_cost_of_the_effect_follows_the_event(
        string $first,
        string $second,
        int $seed,
        int $index,
        array $kinds,
        string $key,
        array $params,
    ): void {
        $rank = self::rank($first, $second, $seed, $index);
        $moves = $rank->read();
        self::assertFalse($moves->partial, $rank->at);
        self::assertFalse($rank->plain()->partial, $rank->at . ': no artefact is read');
        $seat = (int) $rank->fact?->seat;
        [$own, $other] = [$moves->served(new StepNames($seat)), $moves->served(new StepNames(1 - $seat))];
        $event = (string) ($rank->fact?->cards[0] ?? '');
        $said = static fn (array $move): string => self::said($move, $event);
        self::assertSame($kinds, array_map($said, $own), $rank->at);
        self::assertSame(array_map($said, $own), array_map($said, $other), $rank->at . ': both seats');
        foreach ($other as $at => $move) {
            $hand = 'move' === $move['kind'] && 'hand' === $move['from']['zone'];
            self::assertSame($hand, isset($move['revealed']), $rank->at . ': revealed to the other seat, ' . $at);
            self::assertArrayNotHasKey('revealed', $own[$at], $rank->at . ': its owner saw it');
        }
        $lines = RankLines::of(1, $rank->before, $moves, $rank->fact, ['Player 1', 'Player 2'], $rank->after);
        self::assertSame([[$key, $seat, $params]], array_map(
            static fn (JournalEntry $line): array => [$line->key, $line->seat, $line->params],
            $lines,
        ), $rank->at);
        self::assertNotNull($lines[0]->template(), $rank->at);
    }

    /** A rank read twice gives the same bytes to every reader. */
    public function test_a_reading_is_pure(): void
    {
        $rank = self::rank(self::TEACH, self::ROBIN, 3, 97);
        $again = self::rank(self::TEACH, self::ROBIN, 3, 97);
        foreach ([null, 0, 1] as $viewer) {
            self::assertSame(
                json_encode($rank->read()->served(new StepNames($viewer))),
                json_encode($again->read()->served(new StepNames($viewer))),
            );
        }
    }

    /**
     * A move as the cases write it: `don` with its route, `move` for the Event, with its route for another card.
     *
     * @param array<string, mixed> $move
     */
    private static function said(array $move, string $event): string
    {
        return match (true) {
            'don' === $move['kind'] => 'don:' . $move['from'] . '>' . $move['to'],
            'move' === $move['kind'] && $event !== $move['card'] => 'move:' . $move['from']['zone'] . '>'
                . $move['to']['zone'],
            default => $move['kind'],
        };
    }

    private static function rank(string $first, string $second, int $seed, int $index): DraftRank
    {
        $texts = new ArtefactFiles();
        $power = Readers::of(new TrackedCorpus(), $texts)->power;
        foreach (DraftRanks::game($first, $second, $seed) as $at => [$before, $after, $fact]) {
            if ($index === $at + 1) {
                return new DraftRank(
                    sprintf('%s / %s #%d, rank %d', $first, $second, $seed, $index),
                    $before,
                    $after,
                    $fact,
                    $power,
                    $texts,
                );
            }
        }
        self::fail(sprintf('%s / %s #%d has no rank %d', $first, $second, $seed, $index));
    }
}
