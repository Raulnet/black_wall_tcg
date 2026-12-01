<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\EffectRequestSurvey;
use App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\NextRequestSurvey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The seventy games of `make onepiece-draft-measure` (the seven pairs of the protocol, seeds 1 to 10), as a session
 * writes their ranks (`DraftRanks`), read by six fiches at once — task-240, ADR 0468:
 *
 * - ONE game per test: it is played, each of its ranks read by the six surveys, which assert on the spot what a rank
 *   says on its own; the game's record — scalars and arrays, never a state — is added to `var/onepiece/seventy-games
 *   .json` and nothing of the game is kept;
 * - then one comparison per fiche reads the whole file back and makes the comparisons over the seventy games. Replayed
 *   alone, a comparison fails naming the games it misses: the file is emptied before the first game of the class.
 *
 * Each game is played ONCE for the six (`## Mesures` of the task-240: once per class cost four times the games).
 */
final class SeventyGamesTest extends TestCase
{
    private const string RECORDS = 'seventy-games';

    /** @var array<string, class-string<DraftSurvey>> */
    private const array SURVEYS = [
        'answers' => AnswerSurvey::class,
        'cards' => EffectCardsSurvey::class,
        'values' => EffectValuesSurvey::class,
        'steps' => EffectStepsSurvey::class,
        'requests' => EffectRequestSurvey::class,
        'closure' => ClosureSurvey::class,
        'next' => NextRequestSurvey::class,
    ];

    public static function setUpBeforeClass(): void
    {
        (new DraftRecords(self::RECORDS))->clear();
    }

    /** @return array<string, array{string, string, int}> */
    public static function games(): array
    {
        return DraftRanks::games();
    }

    #[DataProvider('games')]
    public function test_a_game_is_read_rank_by_rank_and_recorded(string $first, string $second, int $seed): void
    {
        $game = sprintf('%s / %s #%d', $first, $second, $seed);
        $surveys = array_map(static fn (string $survey): DraftSurvey => new $survey(), self::SURVEYS);
        $texts = new ArtefactFiles();
        $power = Readers::of(new TrackedCorpus(), $texts)->power;
        $ranks = 0;
        foreach (DraftRanks::game($first, $second, $seed) as $index => [$before, $after, $fact]) {
            $rank = new DraftRank(sprintf('%s, rank %d', $game, $index + 1), $before, $after, $fact, $power, $texts);
            foreach ($surveys as $survey) {
                $survey->rank($rank);
            }
            ++$ranks;
        }
        self::assertGreaterThan(0, $ranks, $game);
        (new DraftRecords(self::RECORDS))->add($game, array_map(
            static fn (DraftSurvey $survey): array => $survey->record(),
            $surveys,
        ));
    }

    /** E5/4.23 — `AnswerSurvey`: the answers said in full, the keys of their lines, a card from a secret zone. */
    public function test_the_answers_of_the_seventy_games(): void
    {
        AnswerSurvey::compare(self::records('answers'));
    }

    /** E5/4.20 — `EffectCardsSurvey`: no rank regressed, the routes, the lines, each case of a search. */
    public function test_the_cards_the_effects_of_the_seventy_games_move(): void
    {
        EffectCardsSurvey::compare(self::records('cards'));
    }

    /** E5/4.21 and 4.22 — `EffectValuesSurvey`: the forms, their lines, the durations, the marks, the DON!!. */
    public function test_the_values_the_effects_of_the_seventy_games_pose(): void
    {
        EffectValuesSurvey::compare(self::records('values'));
    }

    /** E5/4.19 — `EffectStepsSurvey`: the twelve windows, an effect of a hidden card. */
    public function test_the_windows_the_seventy_games_open(): void
    {
        EffectStepsSurvey::compare(self::records('steps'));
    }

    /** E5/4.23 — `EffectRequestSurvey`: the three kinds of request an effect poses, a hidden source. */
    public function test_the_requests_of_the_seventy_games(): void
    {
        EffectRequestSurvey::compare(self::records('requests'));
    }

    /** E5/4.23.2 — `NextRequestSurvey`: the arrangement each answer leads to, exact and never unannounced. */
    public function test_the_requests_to_come_of_the_seventy_games(): void
    {
        NextRequestSurvey::compare(self::records('next'));
    }

    /** E5/5.2 — `ClosureSurvey`: the genres served without `partial` stay so (`make onepiece-step-closure`). */
    public function test_the_closure_of_the_seventy_games(): void
    {
        ClosureSurvey::compare(self::records('closure'));
    }

    /** @return array<string, array<string, mixed>> the record of `$survey` for each game, in the order played */
    private static function records(string $survey): array
    {
        $records = (new DraftRecords(self::RECORDS))->of(array_keys(DraftRanks::games()));
        foreach ($records as $game => $record) {
            self::assertArrayHasKey($survey, $record, $game . ': a record without ' . $survey);
        }

        return array_map(static fn (array $record): array => $record[$survey], $records);
    }
}
