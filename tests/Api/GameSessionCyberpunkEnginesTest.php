<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionMotor;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The same game played by a session on the PHP engine, then on the Rust one — cyberpunk E12/4.1: the snapshots and the
 * `session_decisions` lines are compared as the text the base stores.
 *
 * <a id="deux-chemins"></a>
 * **Two games go through the routes, two through the service the routes call** (`GameSessionPlayService::advance()`):
 * `/advance` also answers a projection, which takes the whole journal again at each rank and is nearly all of the time.
 * The first two compare every body answered; the last two every step returned.
 *
 * @phpstan-type PlayedSession array{snapshots: list<string>, decisions: list<string>, session: list<string>,
 *     answers: list<string>, refused: list<string>, asked: array<string, int>, seconds: float}
 */
final class GameSessionCyberpunkEnginesTest extends WebTestCase
{
    use PlaysCyberpunkSessions;

    private const int MAX_CALLS = 3000;

    /** A game of the service reads its session again from the base every so many steps. */
    private const int READ_AGAIN = 25;

    public function test_cpu_against_cpu_by_the_routes_leaves_the_same_session_to_the_byte(): void
    {
        $this->assertBothEnginesLeaveTheSame(
            fn (CyberpunkSessionMotor $motor): array => $this->playByTheRoutes($motor, 'cpu', 1),
        );
    }

    /** @return iterable<string, array{int, string}> */
    public static function gamesOfTheService(): iterable
    {
        yield 'baseline, seed 7' => [7, 'baseline'];
        yield 'random, seed 2026' => [2026, 'random'];
    }

    #[DataProvider('gamesOfTheService')]
    public function test_cpu_against_cpu_by_the_service_leaves_the_same_session_to_the_byte(
        int $seed,
        string $behaviour,
    ): void {
        $this->assertBothEnginesLeaveTheSame(
            fn (CyberpunkSessionMotor $motor): array => $this->playByTheService($motor, $seed, $behaviour),
        );
    }

    /** A human answering by `/action`, its refusals included: off the offer, not asked, and the game over. */
    public function test_a_human_against_the_cpu_leaves_the_same_session_to_the_byte(): void
    {
        $refused = $this->assertBothEnginesLeaveTheSame(
            fn (CyberpunkSessionMotor $motor): array => $this->playByTheRoutes($motor, 'human', 2026),
        );

        self::assertSame(['game_over', 'not_asked', 'not_offered', 'nothing_asked'], $refused);
    }

    /**
     * @param \Closure(CyberpunkSessionMotor): PlayedSession $play
     *
     * @return list<string> the codes of the refusals met
     */
    private function assertBothEnginesLeaveTheSame(\Closure $play): array
    {
        $php = $play(CyberpunkSessionMotor::Php);
        $rust = $play(CyberpunkSessionMotor::Rust);

        self::assertSame([], $php['asked'], 'the PHP engine asks the service nothing');
        self::assertSame(1, $rust['asked']['origin'] ?? 0);
        foreach (['snapshots', 'decisions', 'session', 'answers'] as $what) {
            self::assertCount(\count($php[$what]), $rust[$what], $what);
            foreach ($php[$what] as $rank => $text) {
                self::assertSame($text, $rust[$what][$rank], sprintf('%s, line %d', $what, $rank));
            }
        }
        self::assertStringStartsWith('finished|', $rust['session'][0], 'a whole game');
        self::assertGreaterThan(100, \count($rust['snapshots']));
        self::assertGreaterThan(30, \count($rust['decisions']));
        if (false !== getenv('CYBERPUNK_ENGINES_COUNTS')) {
            fwrite(\STDERR, sprintf(
                "\n%s: %d snapshots, %d lines, %d answers, %s; %.1f s PHP, %.1f s Rust, asked %s\n",
                $this->nameWithDataSet(),
                \count($rust['snapshots']),
                \count($rust['decisions']),
                \count($rust['answers']),
                $rust['session'][0],
                $php['seconds'],
                $rust['seconds'],
                json_encode($rust['asked']),
            ));
        }

        return $rust['refused'];
    }

    /** @return PlayedSession [without the projections](#deux-chemins) */
    private function playByTheService(CyberpunkSessionMotor $motor, int $seed, string $behaviour): array
    {
        $engine = new AskedNativeEngine();
        $game = $this->open($motor, 'cpu', $seed, $engine, $behaviour);
        self::assertSame(201, $game->status());
        $steps = [];
        $start = microtime(true);
        while (null !== $step = $game->step(0 === \count($steps) % self::READ_AGAIN)) {
            $steps[] = $step;
            self::assertLessThan(self::MAX_CALLS, \count($steps), 'The game did not end.');
        }

        return [...$game->stored(), 'answers' => $steps, 'refused' => [],
            'asked' => $engine->asked, 'seconds' => microtime(true) - $start];
    }

    /** @return PlayedSession */
    private function playByTheRoutes(CyberpunkSessionMotor $motor, string $seat0, int $seed): array
    {
        $engine = new AskedNativeEngine();
        $game = $this->open($motor, $seat0, $seed, $engine);
        self::assertSame(201, $game->status());
        $bodies = [];
        $refused = [];
        $start = microtime(true);
        for ($calls = 0; $calls < self::MAX_CALLS; ++$calls) {
            $body = $game->advance();
            self::assertSame(200, $game->status(), (string) json_encode($body));
            $bodies[] = self::text($body, $game->id);
            $projection = $body['data']['projection'];
            if ('human' === $seat0) {
                foreach (self::humanMoves($projection, null === $body['data']['step'], $refused) as $actionId) {
                    $acted = $game->act($actionId);
                    $bodies[] = self::text($acted, $game->id);
                    $refused[$acted['error']['code'] ?? ''] = true;
                }
            }
            $game->forget();
            if (null !== $projection['state']['result']) {
                unset($refused['']);
                ksort($refused);

                return [...$game->stored(), 'answers' => $bodies, 'refused' => array_keys($refused),
                    'asked' => $engine->asked, 'seconds' => microtime(true) - $start];
            }
        }

        self::fail('The game did not end.');
    }

    /**
     * What the human sends after a call: each refusal once, where it is met first, then the answer `baseline` would give
     * when the game waits for it.
     *
     * @param array<string, mixed> $projection
     * @param array<string, true>  $refused
     *
     * @return list<string>
     */
    private static function humanMoves(array $projection, bool $atRest, array $refused): array
    {
        $asked = $projection['awaiting'];
        if (null === $asked) {
            $code = null === $projection['state']['result'] ? 'nothing_asked' : 'game_over';

            return isset($refused[$code]) ? [] : ['pass_turn'];
        }
        if (0 !== $asked['seat']) {
            return isset($refused['not_asked']) ? [] : ['pass_turn'];
        }
        if (!$atRest) {
            return []; // the next call says that the game waits
        }
        $offer = new Offer(
            new PendingRequest(0, RequestKind::from((string) $asked['kind'])),
            array_values(array_map(static fn (array $action): LegalAction => LegalAction::parse((string) $action['id'])
                ?? self::fail('unreadable ' . $action['id']), $projection['legalActions'])),
        );
        $answer = CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
        $illegal = 'main_phase' === $asked['kind'] && !isset($refused['not_offered']);

        return $illegal ? ['play_unit:s1-hand-00', 'attack:s0-legends-00,s1-gig', $answer] : [$answer];
    }

    /**
     * @param array<string, mixed> $body
     */
    private static function text(array $body, int $id): string
    {
        return str_replace(sprintf('/sessions/%d', $id), '/sessions/N', (string) json_encode($body));
    }
}
