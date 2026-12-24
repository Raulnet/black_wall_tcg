<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Seeds;

use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Native\NativeEngineUnavailable;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityGame;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityGames;
use App\Plugin\CyberpunkTCG\Native\Seeds\PhpGame;
use App\Plugin\CyberpunkTCG\Native\Seeds\SeedsCheck;
use App\Plugin\CyberpunkTCG\Native\Seeds\SeedsFinding;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * The comparison of the seeds more SEES (cyberpunk E12/3.1), against a service faked in PHP: the bytes of the PHP game
 * are no finding, one value changed is one, with the parts that differ and the first step; a state not served, an
 * engine that fails or a game without an end are findings too, each under its name.
 */
final class SeedsCheckTest extends TestCase
{
    private const string PREFIX = '{"contract":"1.0","content":"1.0","result":';

    public function test_the_seeds_more_are_ten_per_pair_and_none_of_the_reference(): void
    {
        $games = new ParityGames(\dirname(__DIR__, 5));
        foreach (CpuBehaviour::cases() as $behaviour) {
            $seeds = [];
            $pairs = [];
            foreach ($games->more($behaviour) as $game) {
                self::assertSame($behaviour->value, $game->behaviour);
                $seeds[] = $game->origin->seed;
                $pair = implode(',', array_column($game->play['decks'] ?? [], 'name'));
                $pairs[$pair] = ($pairs[$pair] ?? 0) + 1;
            }
            self::assertSame(range(81, 890), $seeds);
            self::assertCount(81, $pairs);
            self::assertSame([10], array_values(array_unique($pairs)));
        }
    }

    public function test_php_plays_the_game_the_measure_publishes(): void
    {
        $measured = (new ParityGames(\dirname(__DIR__, 5)))->measured()->current();
        $played = PhpGame::play($measured);

        self::assertSame(12, \strlen((string) $measured->fingerprint));
        self::assertSame($measured->fingerprint, substr($played->replay->fingerprint(), 0, 12));
        self::assertSame(\count($played->replay->facts), array_sum($played->exercised['action']));
        self::assertSame(
            $played->replay->rank,
            array_sum($played->exercised['action']) + array_sum($played->exercised['step']),
        );
    }

    public function test_the_same_bytes_are_no_finding(): void
    {
        $game = self::game();
        $bodies = [];
        $check = self::check(static function (string $route, array $body) use ($game, &$bodies): MockResponse {
            $bodies[$route] = $body;

            return new MockResponse(self::PREFIX . PhpGame::play($game)->expected() . '}');
        });
        [$played, $finding] = $check->compare($game);

        self::assertNotNull($played);
        self::assertNull($finding);
        self::assertSame(['play'], array_keys($bodies));
        self::assertSame(['random', 'random'], $bodies['play']['behaviours']);
        self::assertSame($game->origin->seed, $bodies['play']['seed']);
    }

    public function test_one_value_changed_names_its_part_and_the_first_step(): void
    {
        $game = self::game();
        $check = self::check(static function (string $route, array $body) use ($game): MockResponse {
            if ('play' === $route) {
                $result = json_decode(PhpGame::play($game)->expected(), false, 512, \JSON_THROW_ON_ERROR);
                \assert($result instanceof \stdClass);
                ++$result->end->payload->turn;

                return new MockResponse(self::PREFIX . ParityBodies::json($result) . '}');
            }
            if ('origin' === $route) {
                $origin = ParityBodies::originated(ParityBodies::json($game->origin->toArray()));

                return new MockResponse(self::PREFIX . $origin . '}');
            }

            return new MockResponse(self::PREFIX . '{"step":null}}');
        });
        [, $finding] = $check->compare($game);

        self::assertNotNull($finding);
        self::assertSame(SeedsFinding::GAP, $finding->kind);
        self::assertStringStartsWith('end.payload.turn (PHP ', $finding->differs);
        self::assertStringNotContainsString('facts', $finding->differs);
        self::assertStringStartsWith('rang 0, advance (setup_step:roll_for_chooser), HTTP 200', $finding->first);
        self::assertStringContainsString(
            'ARGS="--behaviour=random --pair=gig_control_ggy,gig_control_ggy --seed=81"',
            $finding->text(),
        );
    }

    public function test_a_guard_of_the_engine_and_an_engine_that_fails_are_two_findings(): void
    {
        $answers = [
            [400, 'invalid_state', SeedsFinding::NOT_SERVED],
            [400, 'unserved_form', SeedsFinding::NOT_SERVED],
            [400, 'bad_request', SeedsFinding::RUST_FAILS],
            [500, 'engine_failure', SeedsFinding::RUST_FAILS],
        ];
        foreach ($answers as [$status, $code, $kind]) {
            $body = sprintf('{"contract":"1.0","error":{"code":"%s","message":"…"}}', $code);
            $response = new MockResponse($body, ['http_code' => $status]);
            $check = self::check(static fn (): MockResponse => clone $response);
            [$played, $finding] = $check->compare(self::game());

            self::assertNotNull($played);
            self::assertSame($kind, $finding?->kind);
            self::assertStringContainsString('HTTP ' . $status, $finding->differs);
            self::assertStringStartsWith('rang 0, origin', $finding->first);
        }
    }

    public function test_a_game_php_does_not_end_is_a_finding_on_one_side_or_on_both(): void
    {
        $answers = [
            [SeedsFinding::PHP_FAILS, new MockResponse(self::PREFIX . '{}}')],
            [SeedsFinding::UNFINISHED, new MockResponse('{"error":{}}', ['http_code' => 500])],
        ];
        foreach ($answers as [$kind, $response]) {
            [$played, $finding] = self::check(static fn (): MockResponse => clone $response, 5)->compare(self::game());

            self::assertNull($played);
            self::assertSame($kind, $finding?->kind);
            self::assertStringContainsString('PHP, rang 5 : LogicException : aucune fin après 5', $finding->differs);
        }
    }

    public function test_a_service_that_stops_answering_stops_the_lot(): void
    {
        $this->expectException(NativeEngineUnavailable::class);
        self::check(static fn (): never => throw new TransportException('gone'))->compare(self::game());
    }

    /** @param \Closure(string, array<string, mixed>): MockResponse $engine the faked service, by route */
    private static function check(\Closure $engine, int $maxRanks = PhpGame::MAX_RANKS): SeedsCheck
    {
        $http = new MockHttpClient(static fn (string $method, string $url, array $options): MockResponse => $engine(
            basename($url),
            (array) json_decode((string) $options['body'], true, 512, \JSON_THROW_ON_ERROR),
        ));

        return new SeedsCheck(new NativeEngineClient($http), self::PREFIX, $maxRanks);
    }

    private static function game(): ParityGame
    {
        return (new ParityGames(\dirname(__DIR__, 5)))->more(CpuBehaviour::Random)->current();
    }
}
