<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Measure;

use App\Plugin\CyberpunkTCG\Native\Measure\MeasuredPair;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameFailed;
use App\Tests\Plugin\CyberpunkTCG\Support\CyberpunkRepository;
use App\Tests\Plugin\CyberpunkTCG\Support\RequiresTheEngine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The setups of a pair measured through the native bridge (cyberpunk E12/4.5): its nine setups, `baseline` the
 * row of the tracked report, and each check seen failing on a service that errs.
 */
final class NativeSetupMeasureTest extends TestCase
{
    use RequiresTheEngine;

    public function test_the_nine_setups_replay_and_baseline_is_the_row_of_the_tracked_report(): void
    {
        $runs = (new RelayedEngine())->setups()->measure(self::pair());

        self::assertSame([null], array_values(array_unique(array_column($runs, 'failure'))));
        self::assertSame('baseline', $runs[0]->plan);
        self::assertCount(9, array_unique(array_column($runs, 'plan')));
        self::assertStringContainsString(
            '| `' . substr($runs[0]->fingerprint, 0, 12) . '` | oui |',
            PublishedGames::report(),
            'the report prints the fingerprint of the `baseline` setup alone',
        );
    }

    /**
     * @param \Closure(string, array<string, mixed>): array<string, mixed> $alter
     * @param list<string|null>                                            $failures by plan, `baseline` first
     */
    #[DataProvider('services')]
    public function test_a_service_whose_setup_does_not_replay_is_a_failure(\Closure $alter, array $failures): void
    {
        $runs = (new RelayedEngine($alter))->setups()->measure(self::pair());

        self::assertSame($failures, array_column($runs, 'failure'));
    }

    /** @return iterable<string, array{\Closure, list<string|null>}> */
    public static function services(): iterable
    {
        yield 'a game played in one go that opens otherwise' => [
            static function (string $route, array $result): array {
                if ('play' === $route) {
                    $result['trace'][0]['step']['draws'] = [7];
                }

                return $result;
            },
            ['the trace resumed from JSON differs', ...array_fill(0, 8, null)],
        ];
        $answered = 0;
        yield 'an answer that does not come twice' => [
            static function (string $route, array $result) use (&$answered): array {
                if ('answer' === $route) {
                    $result['fact'] += ['time' => ++$answered];
                }

                return $result;
            },
            array_fill(0, 9, 'the trace resumed from JSON differs'),
        ];
        yield 'a request written back otherwise' => [
            static fn (string $route, array $result): array
                => 'advance' === $route && null === $result['step'] ? self::reversed($result) : $result,
            array_fill(0, 9, 'the arrival does not read back to the byte'),
        ];
        yield 'the rest after the arrival written back otherwise' => [
            static fn (string $route, array $result): array
                => 'advance' === $route && null === $result['step'] && $result['state']['payload']['turn'] > 0
                    ? self::reversed($result)
                    : $result,
            array_fill(0, 9, 'the arrival does not read back to the byte'),
        ];
    }

    public function test_a_setup_that_never_ends_is_named(): void
    {
        $stuck = static function (string $route, array $result): array {
            if ('advance' === $route) {
                $result['state']['payload']['turn'] = 0;
            }

            return $result;
        };

        $this->expectException(NativeGameFailed::class);
        $this->expectExceptionMessage('gig_control_ggy contre yyr, graine 18 : la mise en place ');
        (new RelayedEngine($stuck))->setups()->measure(self::pair());
    }

    /**
     * @param array<string, mixed> $result
     *
     * @return array<string, mixed>
     */
    private static function reversed(array $result): array
    {
        $result['state']['payload'] = array_reverse($result['state']['payload'], true);

        return $result;
    }

    private static function pair(): MeasuredPair
    {
        $lists = [CyberpunkRepository::list('gig_control_ggy.txt'), CyberpunkRepository::list('yyr.txt')];

        return new MeasuredPair('gig_control_ggy', 'yyr', 18, ...$lists);
    }
}
