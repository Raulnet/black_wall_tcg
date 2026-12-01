<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceEffectRequest;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.24.1 — a « You may … : » cost answered « Yes » and paid in the rank of its answer, on real ranks of
 * the seventy games (`DraftRanks`), one per form the games pay:
 *
 * - the moves of the cost FIRST, then the `effect` (ADR 0484, point 5), its `[Once Per Turn]` `mark` beside it — the
 *   same kinds served to both seats;
 * - the line `effect.pay_cost` (ADR 0484, point 3), « Player 2 pay the cost of X » / « Player 2 paie le coût de X »,
 *   no admission left;
 * - the question that asked it — the state before the rank — served with `awaiting.cost` (ADR 0487, point 3): the
 *   numbers the payment will ask and each action of the cost, enough to write « Pay ①? » without the card's text.
 */
final class PaidCostStepsTest extends TestCase
{
    private const string TEACH = 'black_teach_sabotee_yp_11_08_2026';

    private const string KAIDO = 'purple_kaido_shimomon_11_12_2026';

    private const string KOALA = 'koala_hand_cream_11_10_2026';

    private const string ROBIN = 'robin_dalen_11_12_2026';

    /**
     * @return array<string, array{string, string, int, int, list<string>, string, array<string, mixed>}> game, rank,
     *                                                                                                   the kinds, the
     *                                                                                                   card, `cost`
     */
    public static function cases(): array
    {
        return [
            'DON!! −1, an [Once Per Turn]' => [self::TEACH, self::KAIDO, 1, 195, ['don', 'effect', 'mark'], 'OP17-058',
                ['due' => ['rest' => 0, 'return' => 1, 'cards' => 0], 'parts' => [['kind' => 'return_don',
                    'count' => 1]]]],
            'DON!! −2' => [self::TEACH, self::KAIDO, 6, 209, ['don', 'effect'], 'EB04-030',
                ['due' => ['rest' => 0, 'return' => 2, 'cards' => 0], 'parts' => [['kind' => 'return_don',
                    'count' => 2]]]],
            'a card of the hand trashed' => [self::TEACH, self::KOALA, 7, 59, ['move', 'effect'], 'EB05-047',
                ['due' => ['rest' => 0, 'return' => 0, 'cards' => 1], 'parts' => [['kind' => 'trash_hand',
                    'count' => 1]]]],
            'this Character rested' => [self::TEACH, self::ROBIN, 10, 236, ['rest', 'effect'], 'EB04-018',
                ['due' => ['rest' => 0, 'return' => 0, 'cards' => 0], 'parts' => [['kind' => 'rest_this',
                    'count' => 1]]]],
            'three cards of the deck trashed' => [self::TEACH, self::KOALA, 6, 52, ['move', 'move', 'move', 'effect'],
                'OP15-088', ['due' => ['rest' => 0, 'return' => 0, 'cards' => 0], 'parts' => [['kind' => 'trash_deck',
                    'count' => 3]]]],
        ];
    }

    /**
     * @param list<string>         $kinds
     * @param array<string, mixed> $cost
     */
    #[DataProvider('cases')]
    public function test_the_cost_then_the_effect_and_the_line_of_the_cost_paid(
        string $first,
        string $second,
        int $seed,
        int $index,
        array $kinds,
        string $number,
        array $cost,
    ): void {
        $rank = self::rank($first, $second, $seed, $index);
        self::assertSame(['respond_to_effect', 'apply'], [$rank->fact?->kind, $rank->fact?->option], $rank->at);
        $moves = $rank->read();
        self::assertFalse($moves->partial, $rank->at);
        self::assertFalse($rank->plain()->partial, $rank->at . ': the cost is read in the two states');
        [$one, $other] = [$moves->served(new StepNames(0)), $moves->served(new StepNames(1))];
        self::assertSame($kinds, array_column($one, 'kind'), $rank->at . ': the cost, then the effect');
        self::assertSame(array_column($one, 'kind'), array_column($other, 'kind'), $rank->at . ': both seats');

        $lines = RankLines::of(1, $rank->before, $moves, $rank->fact, ['Player 1', 'Player 2'], $rank->after);
        $line = $lines[0];
        self::assertSame(['effect.pay_cost', ['subject' => 'Player 2', 'number' => $number]], [$line->key,
            $line->params], $rank->at);
        self::assertNotNull($line->template(), $rank->at);
        self::assertSame(['Player 1 pay the cost of X', 'Player 1 paie le coût de X'], EffectCardsSurvey::texts(
            EffectCardsSurvey::first($line),
        ));
        $keys = array_map(static fn (JournalEntry $one): string => $one->key, $lines);
        self::assertNotContains('respond_to_effect', $keys, $rank->at . ': no admission left');

        $offer = SetupGames::referee()->offer(new LiveGame($rank->before));
        self::assertNotNull($offer);
        $awaiting = (new OnePieceEffectRequest(new ArtefactFiles()))->served(
            $offer->request->toArray(),
            $offer,
            $rank->before,
            (int) $rank->fact?->seat,
        );
        self::assertSame(['choice', $cost], [$awaiting['kind'], $awaiting['cost']], $rank->at . ': the question');
    }

    /** A `choice` no cost precedes — an effect declined that costs nothing — serves `cost: null`. */
    public function test_a_choice_no_cost_precedes_serves_a_null_cost(): void
    {
        $rank = self::rank(self::TEACH, self::KOALA, 9, 166);
        self::assertSame(['respond_to_effect', 'decline'], [$rank->fact?->kind, $rank->fact?->option], $rank->at);
        $offer = SetupGames::referee()->offer(new LiveGame($rank->before));
        self::assertNotNull($offer);
        $awaiting = (new OnePieceEffectRequest(new ArtefactFiles()))->served(
            $offer->request->toArray(),
            $offer,
            $rank->before,
            null,
        );
        self::assertSame('choice', $awaiting['kind']);
        self::assertArrayHasKey('cost', $awaiting);
        self::assertNull($awaiting['cost'], $rank->at);
    }

    private static function rank(string $first, string $second, int $seed, int $index): DraftRank
    {
        $texts = new ArtefactFiles();
        $power = Readers::of(new TrackedCorpus(), $texts)->power;
        foreach (DraftRanks::game($first, $second, $seed) as $at => [$before, $after, $fact]) {
            if ($index === $at + 1) {
                $name = sprintf('%s / %s #%d, rank %d', $first, $second, $seed, $index);

                return new DraftRank($name, $before, $after, $fact, $power, $texts);
            }
        }
        self::fail(sprintf('%s / %s #%d has no rank %d', $first, $second, $seed, $index));
    }
}
