<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Measure;

use App\Core\Simulation\Service\NativeGameEngineService;
use App\Plugin\CyberpunkTCG\Game\Measure\GameMeasure;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Native\Measure\MeasuredPair;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameFailed;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameMeasure;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGamePlayer;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * One game measured through the native bridge — cyberpunk E11/4.3: every count of the PHP measure, read from what the
 * service answered; each of its three checks seen failing on a service that errs; and a service that answers without
 * playing named, never a number.
 */
final class NativeGameMeasureTest extends TestCase
{
    /** `gig_control` against `ola_rrg_jackie`, seed 4: attacks in Lag, a replacement applied, dice touched. */
    public function test_a_game_with_its_effects_is_the_run_of_the_php_measure(): void
    {
        $cards = Corpus::cards();
        $pair = self::pair('gig_control', 'ola_rrg_jackie', 4);
        $php = (new GameMeasure($cards, GameMeasure::MAX_TURNS, $cards->abilities()))
            ->measure($pair->first, $pair->second, self::origin($pair));

        $run = (new ServicePlayedInPhp())->measure()->measure($pair);

        self::assertSame($php->toArray(), $run->toArray());
        self::assertNull($run->failure);
        self::assertSame([3, 1], [$run->lagged, $run->replaced], 'what no other count shows is met');
        self::assertNotSame([], $run->touched);
        self::assertNotSame([], $run->executed);
    }

    /** The cards read without their abilities: the effects are skipped, by the steps and by the answers. */
    public function test_the_effects_skipped_are_counted_by_card_and_genre(): void
    {
        $pair = self::pair('gig_control', 'hanako_control', 2026);
        $php = (new GameMeasure(Corpus::cards()))->measure($pair->first, $pair->second, self::origin($pair));

        $run = (new ServicePlayedInPhp(false))->measure()->measure($pair);

        self::assertSame($php->toArray(), $run->toArray());
        self::assertSame(['program' => 1], $run->skipped['memory-relapse'] ?? null);
        self::assertSame(['call' => 1], $run->skipped['padre-man-of-the-cross'] ?? null);
    }

    /** @param \Closure(string, array<string, mixed>): array<string, mixed> $alter */
    #[DataProvider('services')]
    public function test_a_service_whose_game_does_not_replay_is_a_failure(\Closure $alter, string $failure): void
    {
        $run = (new ServicePlayedInPhp(true, $alter))->measure()->measure(self::pair('yyr', 'yyr', 80));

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

    /**
     * Every state written with its keys in another order: a first pass hashes them, a second announces that
     * fingerprint, so the game replays and only the state contract, which writes its own order, sees the difference.
     */
    public function test_an_end_the_state_contract_writes_otherwise_is_a_failure(): void
    {
        $pair = self::pair('yyr', 'yyr', 80);
        $hash = hash_init('sha256');
        $hashed = static function (string $route, array $result) use ($hash): array {
            $result = self::reversed($result);
            if ('play' === $route) {
                hash_update($hash, json_encode($result['origin']['payload'], \JSON_THROW_ON_ERROR));
            } elseif ('answer' === $route || null !== $result['step']) {
                $entry = 'answer' === $route ? ['fact' => $result['fact']] : ['step' => $result['step']];
                $entry['state'] = $result['state']['payload'];
                hash_update($hash, json_encode($entry, \JSON_THROW_ON_ERROR));
            }

            return $result;
        };
        (new ServicePlayedInPhp(true, $hashed))->measure()->measure($pair);
        $fingerprint = hash_final($hash);
        $announced = static fn (string $route, array $result): array
            => ('play' === $route ? ['fingerprint' => $fingerprint] : []) + self::reversed($result);

        $run = (new ServicePlayedInPhp(true, $announced))->measure()->measure($pair);

        self::assertSame('the end does not read back to the byte', $run->failure);
    }

    /**
     * @param array<string, mixed> $result
     *
     * @return array<string, mixed>
     */
    private static function reversed(array $result): array
    {
        foreach (['origin', 'end', 'state'] as $key) {
            if (isset($result[$key])) {
                $result[$key]['payload'] = array_reverse($result[$key]['payload'], true);
            }
        }

        return $result;
    }

    #[DataProvider('refusals')]
    public function test_a_service_that_does_not_play_the_game_is_named(int $status, string $body, string $said): void
    {
        $measure = ServicePlayedInPhp::over(new MockResponse(
            '{"contract":"1.0","content":"1.0",' . $body . '}',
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
        (new ServicePlayedInPhp(true, $unfinished))->measure()->measure(self::pair('yyr', 'yyr', 80));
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
            Corpus::list($first . '.txt'),
            Corpus::list($second . '.txt'),
        );
    }

    private static function origin(MeasuredPair $pair): GameState
    {
        return Setups::origin($pair->first . '.txt', $pair->second . '.txt', $pair->seed);
    }
}
