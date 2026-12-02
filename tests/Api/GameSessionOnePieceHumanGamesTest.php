<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step\ClosureMeasure;
use App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step\ClosureSurvey;
use App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step\DraftRecords;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * <a id="sonde"></a>
 * One-piece E5/5.5 — **the probe of the games a human plays against the CPU**: each game of `OnePieceHumanGames` played
 * to its end through the services the routes cross (`OnePieceHumanSessions`), the human answering by
 * `OnePieceHumanSeat`; then each rank the session wrote read by the survey of the closing measure (`ClosureSurvey`, the
 * same reading as `make onepiece-step-closure`): its genre, `partial` or not, and each `partial` rank named by its
 * family, cause and card. The game's record goes to `var/onepiece/human-games.json`; nothing of the game is kept.
 *
 * <a id="garde"></a>
 * The comparison reads the records back against its own list in the tracked file of the guard (`ClosureSurvey::SERVED`,
 * key `human`): the genres no rank of which was `partial` in these games when it was written. Every game played, it is
 * the guard of `ClosureMeasure::guard()` whole; the first game of each policy only (`make test`), a genre listed and
 * `partial` again. `ONEPIECE_CLOSURE_WRITE=1` with every game rewrites the list
 * (`make onepiece-human-closure WRITE=1`), `ONEPIECE_CLOSURE_MEASURE=1` writes the measure — each `partial` rank named — to `var/onepiece/human-closure-measure
 * .json` and its tables to `.md`.
 *
 * <a id="un-rang"></a>
 * `ONEPIECE_HUMAN_RANK="<game>, rank <n>"` (a name the measure gives) writes that rank to `var/onepiece/human-rank
 * .json`: its fact, what each reader is served, and the two states where they differ — what the fiche relates of it.
 *
 * <a id="processus"></a>
 * **Each test in a process of its own** (`RunTestsInSeparateProcesses`): `tests/Api` already peaks at 481 MB of its
 * 512 without these games, and the memory they leave behind made `GameSessionOnePieceJournalPagesTest` exhaust it.
 */
#[RunTestsInSeparateProcesses]
final class GameSessionOnePieceHumanGamesTest extends WebTestCase
{
    use OnePieceProtocolDecks;
    use OnePieceHumanSessions;

    private const string RECORDS = 'human-games';

    protected function tearDown(): void
    {
        $this->release();

        parent::tearDown();
    }

    /** @return array<string, array{string, string, int, string}> */
    public static function games(): array
    {
        return OnePieceHumanGames::played();
    }

    #[DataProvider('games')]
    public function test_a_game_against_the_cpu_is_played_to_its_end_and_read_rank_by_rank(
        string $first,
        string $second,
        int $seed,
        string $policy,
    ): void {
        $game = sprintf('%s / %s #%d %s', $first, $second, $seed, $policy);
        if (array_key_first(OnePieceHumanGames::played()) === $game) { // each test is its own process
            (new DraftRecords(self::RECORDS))->clear();
        }
        $survey = new ClosureSurvey();
        $read = 0;
        foreach ($this->ranks($this->played($first, $second, $seed, $policy), $game) as $rank) {
            $survey->rank($rank);
            if ($rank->at === getenv('ONEPIECE_HUMAN_RANK')) {
                OnePieceHumanRank::write($rank, dirname(__DIR__, 2) . '/var/onepiece/human-rank.json');
            }
            ++$read;
        }
        self::assertGreaterThan(0, $read, $game);
        (new DraftRecords(self::RECORDS))->add($game, $survey->record());
    }

    public function test_the_closure_of_the_games_against_the_cpu(): void
    {
        $records = (new DraftRecords(self::RECORDS))->of(array_keys(OnePieceHumanGames::played()));
        $measure = ClosureMeasure::of($records);
        if ('1' === getenv('ONEPIECE_CLOSURE_MEASURE')) {
            $path = dirname(__DIR__, 2) . '/var/onepiece/human-closure-measure';
            ClosureMeasure::write($measure, $path . '.json');
            file_put_contents($path . '.md', ClosureMeasure::markdown($measure));
        }
        $all = OnePieceHumanGames::all() === OnePieceHumanGames::played();
        $tracked = json_decode((string) file_get_contents(ClosureSurvey::SERVED), true, 512, JSON_THROW_ON_ERROR);
        if ($all && '1' === getenv('ONEPIECE_CLOSURE_WRITE')) {
            $tracked['human'] = ClosureMeasure::served($measure);
            ClosureMeasure::write($tracked, ClosureSurvey::SERVED);
        }
        $failures = array_values(array_filter(
            ClosureMeasure::guard($measure, $tracked['human'] ?? []),
            static fn (string $failure): bool => $all || str_contains($failure, 'again'),
        ));

        self::assertSame([], $failures, basename(ClosureSurvey::SERVED) . ' (`human`), against the games');
    }
}
