<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Measure;

use App\Plugin\CyberpunkTCG\Native\Measure\MeasuredPair;
use App\Plugin\CyberpunkTCG\Native\Measure\MeasuredPairs;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameFailed;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeParallelSpeed;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * One pass of the native engine asked for several games at once (cyberpunk E13/3.1), on a simulated service: every game
 * asked and checked, the durations of each added up, and no number of a service that errs.
 */
final class NativeParallelSpeedTest extends KernelTestCase
{
    private const string TIMING = 'engine;dur=2.5, service;dur=6';

    public function test_the_container_gives_it_a_client_of_its_own(): void
    {
        self::assertInstanceOf(NativeParallelSpeed::class, self::getContainer()->get(NativeParallelSpeed::class));
    }

    #[DataProvider('fingerprints')]
    public function test_a_pass_asks_and_checks_every_game(bool $fingerprint, int $witnesses): void
    {
        $asked = ['timed' => 0, 'witness' => 0];
        $count = static function (string $who) use (&$asked): \Closure {
            return static function (string $method, string $url, array $options) use (&$asked, $who): MockResponse {
                ++$asked[$who];

                return PublishedGames::answer($options, self::TIMING);
            };
        };

        $pass = self::speed($count('timed'), $count('witness'))
            ->pass(self::pairs(), PublishedGames::report(), 3, $fingerprint);

        self::assertSame(['timed' => 5, 'witness' => $witnesses], $asked);
        self::assertSame(
            [5, 12_500_000, 30_000_000, 10],
            [$pass->games, $pass->engineNs, $pass->serviceNs, $pass->facts],
        );
        self::assertGreaterThan(0, $pass->phpNs);
    }

    /** @return iterable<string, array{bool, int}> */
    public static function fingerprints(): iterable
    {
        yield 'with their fingerprint, each its own proof' => [true, 0];
        yield 'without, each asked again with it' => [false, 5];
    }

    #[DataProvider('failures')]
    public function test_a_service_that_errs_gives_no_number(
        MockResponse $answer,
        bool $fingerprint,
        string $said,
    ): void {
        $witness = static fn (string $method, string $url, array $options): MockResponse
            => PublishedGames::answer($options, self::TIMING);
        $speed = self::speed(static fn (): MockResponse => clone $answer, $witness);

        $this->expectException(NativeGameFailed::class);
        $this->expectExceptionMessage($said);
        $speed->pass(self::pairs(), PublishedGames::report(), 2, $fingerprint);
    }

    /** @return iterable<string, array{MockResponse, bool, string}> */
    public static function failures(): iterable
    {
        $timed = ['response_headers' => ['Server-Timing' => self::TIMING]];
        $result = static fn (string $result): string => '{"contract":"1.0","content":"1.0","result":' . $result . '}';

        yield 'a game not played' => [
            new MockResponse('{"contract":"1.0","content":"1.0","refusal":{"message":"non"}}', ['http_code' => 422]),
            true, 'graine 0 : la route « play » du moteur natif répond « refused » : non'];
        yield 'no duration' => [new MockResponse($result('{"facts":[]}')), true, 'n\'annonce pas la durée « engine »'];
        yield 'another game' => [new MockResponse($result('{"fingerprint":"abc"}'), $timed), true,
            'l\'empreinte du moteur natif est « abc »'];
        yield 'a fingerprint refused and given' => [new MockResponse($result('{"fingerprint":"abc"}'), $timed), false,
            'une empreinte est rendue'];
        yield 'other facts' => [new MockResponse($result('{"facts":[],"fingerprint":null}'), $timed), false,
            'ne rend pas les mêmes faits'];
    }

    /** @return list<MeasuredPair> */
    private static function pairs(): array
    {
        $measured = MeasuredPairs::inPlugin(__DIR__ . '/../../../../../src/Plugin/CyberpunkTCG');

        return \array_slice($measured->pairs, 0, 5);
    }

    private static function speed(\Closure $timed, \Closure $witness): NativeParallelSpeed
    {
        return new NativeParallelSpeed(new MockHttpClient($timed), ServicePlayedInPhp::player($witness));
    }
}
