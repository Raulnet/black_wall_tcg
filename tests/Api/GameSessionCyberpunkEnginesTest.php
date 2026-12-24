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
 * The same game played by the session routes on the PHP engine, then on the Rust one — cyberpunk E12/4.1: the snapshots
 * and the `session_decisions` lines are compared as the text the base stores, and every body the routes answered too.
 */
final class GameSessionCyberpunkEnginesTest extends WebTestCase
{
    use PlaysCyberpunkSessions;

    private const int MAX_CALLS = 3000;

    /** @return iterable<string, array{int, string}> */
    public static function seeds(): iterable
    {
        yield 'baseline, seed 1' => [1, 'baseline'];
        yield 'baseline, seed 7' => [7, 'baseline'];
        yield 'random, seed 2026' => [2026, 'random'];
    }

    #[DataProvider('seeds')]
    public function test_cpu_against_cpu_leaves_the_same_session_to_the_byte(int $seed, string $behaviour): void
    {
        $this->assertBothEnginesLeaveTheSame('cpu', $seed, $behaviour);
    }

    /** A human answering by `/action`, its refusals included: off the offer, not asked, and the game over. */
    public function test_a_human_against_the_cpu_leaves_the_same_session_to_the_byte(): void
    {
        $refused = $this->assertBothEnginesLeaveTheSame('human', 2026);

        self::assertSame(['game_over', 'not_asked', 'not_offered', 'nothing_asked'], $refused);
    }

    /** @return list<string> the codes of the refusals met */
    private function assertBothEnginesLeaveTheSame(string $seat0, int $seed, string $behaviour = 'baseline'): array
    {
        $php = $this->play(CyberpunkSessionMotor::Php, $seat0, $seed, $behaviour);
        $rust = $this->play(CyberpunkSessionMotor::Rust, $seat0, $seed, $behaviour);

        self::assertSame([], $php['asked'], 'the PHP engine asks the service nothing');
        self::assertSame(1, $rust['asked']['origin'] ?? 0);
        foreach (['snapshots', 'decisions', 'session', 'bodies'] as $what) {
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
                "\n%s, seed %d: %d snapshots, %d lines, %d bodies, %s; %.1f s PHP, %.1f s Rust, asked %s\n",
                $seat0,
                $seed,
                \count($rust['snapshots']),
                \count($rust['decisions']),
                \count($rust['bodies']),
                $rust['session'][0],
                $php['seconds'],
                $rust['seconds'],
                json_encode($rust['asked']),
            ));
        }

        return $rust['refused'];
    }

    /**
     * @return array{snapshots: list<string>, decisions: list<string>, session: list<string>, bodies: list<string>,
     *     refused: list<string>, asked: array<string, int>, seconds: float}
     */
    private function play(CyberpunkSessionMotor $motor, string $seat0, int $seed, string $behaviour): array
    {
        $engine = new AskedNativeEngine();
        $game = $this->open($motor, $seat0, $seed, $engine, $behaviour);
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

                return [...$game->stored(), 'bodies' => $bodies, 'refused' => array_keys($refused),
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
