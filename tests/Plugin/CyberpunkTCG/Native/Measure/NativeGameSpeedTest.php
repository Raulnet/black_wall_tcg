<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Measure;

use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Plugin\CyberpunkTCG\Native\Measure\MeasuredPair;
use App\Plugin\CyberpunkTCG\Native\Measure\MeasuredPairs;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameFailed;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameSpeed;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeSpeedPass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * One pass of the native engine's speed (cyberpunk E11/4.4), on a simulated service: which duration goes where, and that
 * a wrong engine, a silent one or an absent one gives no number.
 */
final class NativeGameSpeedTest extends TestCase
{
    private const string TIMING = 'engine;dur=2.5, service;dur=6';

    public function test_a_pass_sums_the_three_durations_apart(): void
    {
        $service = static function (string $method, string $url, array $options): MockResponse {
            usleep(20_000);

            return PublishedGames::answer($options, self::TIMING);
        };

        $pass = self::speed($service)->pass(self::pairs(), PublishedGames::report());

        self::assertSame([2, 5_000_000, 12_000_000, 4], [$pass->games, $pass->engineNs, $pass->serviceNs, $pass->facts]);
        self::assertGreaterThan(40_000_000, $pass->phpNs, 'timed here, around the call');
        self::assertSame(2.5, $pass->perGame($pass->engineNs));
        self::assertSame(400.0, $pass->gamesPerSecond($pass->engineNs));
    }

    public function test_an_empty_pass_divides_by_nothing(): void
    {
        $pass = new NativeSpeedPass(0, 0, 0, 0, 0);

        self::assertSame([0.0, 0.0], [$pass->perGame(0), $pass->gamesPerSecond(0)]);
    }

    #[DataProvider('failures')]
    public function test_no_number_comes_of_a_service_that_errs(\Closure $service, string $report, string $said): void
    {
        $this->expectException(NativeGameFailed::class);
        $this->expectExceptionMessage($said);

        self::speed($service)->pass(self::pairs(), $report);
    }

    /** @return iterable<string, array{\Closure, string, string}> */
    public static function failures(): iterable
    {
        $answer = static fn (?string $timing, ?string $fingerprint = null): \Closure
            => static fn (string $method, string $url, array $options): MockResponse
                => PublishedGames::answer($options, $timing, $fingerprint);
        $report = PublishedGames::report();

        yield 'no duration announced' => [$answer(null), $report, 'n\'annonce pas la durée « engine »'];
        yield 'no duration of the engine' => [$answer('service;dur=6'), $report, 'n\'annonce pas la durée « engine »'];
        yield 'no duration of the service' => [$answer('engine;dur=6'), $report, 'n\'annonce pas la durée « service »'];
        yield 'another game' => [$answer(self::TIMING, str_repeat('a', 64)), $report,
            'gig_control contre gig_control, graine 0 : l\'empreinte du moteur natif est « aaaaaaaaaaaa »'];
        yield 'a game the report does not publish' => [$answer(self::TIMING), '', 'le rapport suivi publie « rien »'];
        yield 'a game not played' => [
            static fn (): MockResponse => new MockResponse(
                '{"contract":"1.0","content":"1.0","refusal":{"message":"liste refusée"}}',
                ['http_code' => 422],
            ),
            $report,
            'répond « refused » : liste refusée',
        ];
    }

    public function test_a_service_stopped_is_unavailable(): void
    {
        $this->expectException(NativeGameEngineUnavailable::class);

        self::speed(static fn (): never => throw new TransportException('Connection refused'))
            ->pass(self::pairs(), PublishedGames::report());
    }

    /** @return list<MeasuredPair> */
    private static function pairs(): array
    {
        $measured = MeasuredPairs::inPlugin(__DIR__ . '/../../../../../src/Plugin/CyberpunkTCG');

        return \array_slice($measured->pairs, 0, 2);
    }

    private static function speed(\Closure $service): NativeGameSpeed
    {
        return new NativeGameSpeed(ServicePlayedInPhp::player($service));
    }
}
