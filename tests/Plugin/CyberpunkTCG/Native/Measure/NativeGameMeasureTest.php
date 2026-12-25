<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Measure;

use App\Core\Simulation\Service\NativeGameEngineService;
use App\Plugin\CyberpunkTCG\Native\Measure\MeasuredPair;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameFailed;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameMeasure;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGamePlayer;
use App\Tests\Plugin\CyberpunkTCG\Support\CyberpunkRepository;
use App\Tests\Plugin\CyberpunkTCG\Support\RequiresTheEngine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * One game measured through the native bridge — cyberpunk E11/4.3: every count read from what the service answered, the
 * ones the tracked report publishes of that game; each of its three checks seen failing on a service that errs; and a service that answers without
 * playing named, never a number.
 */
final class NativeGameMeasureTest extends TestCase
{
    use RequiresTheEngine;

    /** `gig_control_ggy` against `ola_rrg_jackie`, seed 4: attacks in Lag, a replacement applied, dice touched. */
    public function test_a_game_with_its_effects_is_the_row_of_the_tracked_report(): void
    {
        $run = (new RelayedEngine())->measure()->measure(self::pair('gig_control_ggy', 'ola_rrg_jackie', 4));

        self::assertNull($run->failure);
        $row = sprintf(
            '| `gig_control_ggy` | `ola_rrg_jackie` | 4 | %d | %d | `%s` | %d | %d | %d |',
            $run->firstPlayer,
            $run->winner,
            $run->cause,
            $run->turn,
            $run->facts,
            array_sum($run->steps),
        );
        self::assertMatchesRegularExpression(
            '/^' . preg_quote($row, '/') . '.*`' . substr($run->fingerprint, 0, 12) . '` \| oui \|$/m',
            PublishedGames::report(),
        );
        self::assertSame([3, 1], [$run->lagged, $run->replaced], 'what no other count shows is met');
        self::assertSame([], $run->skipped);
        self::assertNotSame([], $run->touched);
        self::assertNotSame([], $run->executed);
        self::assertSame($run->facts, array_sum($run->actions));
    }

    /** No tracked list has an effect the engine skips: a service that names some, by a step and by an answer. */
    public function test_the_effects_skipped_are_counted_by_card_and_genre(): void
    {
        $skipping = static function (string $route, array $result): array {
            if ('advance' === $route && 'begin_turn' === ($result['step']['step'] ?? null)) {
                $result['skipped'][] = ['printed' => 'padre-man-of-the-cross', 'genre' => 'start_of_turn'];
            }
            if ('answer' === $route && 'keep_hand' === $result['fact']['option']) {
                $result['skipped'][] = ['printed' => 'padre-man-of-the-cross', 'genre' => 'call'];
                $result['skipped'][] = ['printed' => 'memory-relapse', 'genre' => 'program'];
            }

            return $result;
        };

        $run = (new RelayedEngine($skipping))->measure()->measure(self::pair('yyr', 'yyr', 80));

        self::assertSame([
            'memory-relapse' => ['program' => 2],
            'padre-man-of-the-cross' => ['call' => 2, 'start_of_turn' => $run->steps['begin_turn']],
        ], $run->skipped);
        self::assertGreaterThan(1, $run->steps['begin_turn']);
    }

    /** @param \Closure(string, array<string, mixed>): array<string, mixed> $alter */
    #[DataProvider('services')]
    public function test_a_service_whose_game_does_not_replay_is_a_failure(\Closure $alter, string $failure): void
    {
        $run = (new RelayedEngine($alter))->measure()->measure(self::pair('yyr', 'yyr', 80));

        self::assertSame($failure, $run->failure);
    }

    /** @return iterable<string, array{\Closure, string}> */
    public static function services(): iterable
    {
        yield 'another fingerprint' => [
            static fn (string $route, array $result): array
                => 'play' === $route ? ['fingerprint' => 'autre'] + $result : $result,
            'the game resumed from JSON differs',
        ];
        yield 'a fact missing' => [
            static function (string $route, array $result): array {
                if ('play' === $route) {
                    array_pop($result['facts']);
                }

                return $result;
            },
            'the game resumed from JSON differs',
        ];
        yield 'another end' => [
            static function (string $route, array $result): array {
                if ('play' === $route) {
                    $result['end']['payload'] = array_reverse($result['end']['payload'], true);
                }

                return $result;
            },
            'the facts do not replay to the end',
        ];
    }

    /** The end sent back comes written otherwise: nothing moves it any more, only the third check sees it. */
    public function test_an_end_the_engine_writes_otherwise_is_a_failure(): void
    {
        $other = static function (string $route, array $result): array {
            if ('advance' === $route && null !== $result['state']['payload']['result'] && null === $result['step']) {
                $result['state']['payload'] = array_reverse($result['state']['payload'], true);
            }

            return $result;
        };

        $run = (new RelayedEngine($other))->measure()->measure(self::pair('yyr', 'yyr', 80));

        self::assertSame('the end does not read back to the byte', $run->failure);
    }

    /** An action, a cause or a genre the report has no line for: refused, never a count that vanishes. */
    public function test_a_name_the_report_does_not_know_is_refused(): void
    {
        $renamed = static function (string $route, array $result): array {
            if ('answer' === $route) {
                $result['fact']['option'] = 'juggle';
            }

            return $result;
        };

        $this->expectException(NativeGameFailed::class);
        $this->expectExceptionMessage('Le moteur natif rend « juggle », que le rapport ne sait pas ranger');
        (new RelayedEngine($renamed))->measure()->measure(self::pair('yyr', 'yyr', 80));
    }

    #[DataProvider('refusals')]
    public function test_a_service_that_does_not_play_the_game_is_named(int $status, string $body, string $said): void
    {
        $measure = RelayedEngine::over(new MockResponse(
            '{"contract":"1.1","content":"1.2",' . $body . '}',
            ['http_code' => $status],
        ));

        $this->expectException(NativeGameFailed::class);
        $this->expectExceptionMessage(
            'yyr contre yyr, graine 80 : la route « play » du moteur natif répond « ' . $said,
        );
        $measure->measure(self::pair('yyr', 'yyr', 80));
    }

    /** @return iterable<string, array{int, string, string}> */
    public static function refusals(): iterable
    {
        yield 'a list refused' => [422, '"refusal":{"message":"7.3"}', 'refused » : 7.3'];
        yield 'not migrated' => [501, '"not_migrated":{"message":"plus tard"}', 'not_migrated » : plus tard'];
        yield 'a request rejected' => [400, '"error":{"message":"une clef"}', 'rejected » : une clef'];
        yield 'an engine that fails' => [500, '"error":{"message":"panique"}', 'failed » : panique'];
    }

    public function test_a_game_rendered_unfinished_is_named(): void
    {
        $unfinished = static fn (string $route, array $result): array
            => 'play' === $route ? ['end' => $result['origin']] + $result : $result;

        $this->expectException(NativeGameFailed::class);
        $this->expectExceptionMessage('yyr contre yyr, graine 80 : la partie rendue n\'est pas finie.');
        (new RelayedEngine($unfinished))->measure()->measure(self::pair('yyr', 'yyr', 80));
    }

    public function test_no_native_engine_registered_is_named(): void
    {
        $this->expectException(NativeGameFailed::class);
        $this->expectExceptionMessage('Cyberpunk TCG n\'a pas de moteur natif enregistré.');
        (new NativeGameMeasure(new NativeGamePlayer(new NativeGameEngineService([]))))->measure(self::pair('yyr', 'yyr', 80));
    }

    private static function pair(string $first, string $second, int $seed): MeasuredPair
    {
        return new MeasuredPair(
            $first,
            $second,
            $seed,
            CyberpunkRepository::list($first . '.txt'),
            CyberpunkRepository::list($second . '.txt'),
        );
    }
}
