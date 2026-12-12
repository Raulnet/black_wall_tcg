<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\State;

use App\Plugin\CyberpunkTCG\Game\State\Effect\Effects;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\UnreadableState;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E8/1.7 — contract 1.5: the effects are in the state, a 1.4 payload reads exactly with no effect, a payload
 * before 1.5 carrying `effects` throws, and the re-read throws on a value of the effects it does not know. Pure.
 */
final class EffectsVersionTest extends TestCase
{
    /** @return iterable<string, array{GameState}> */
    public static function earlierStates(): iterable
    {
        yield 'origin' => [States::placed()];
        yield 'mid game' => [States::midGame()];
        yield 'a turn under way' => [States::turning()];
        yield 'a game over' => [States::over()];
        yield 'the end of turn check' => [States::midGame()->withTurn(3, 0, Phase::End)];
    }

    public function test_a_state_with_every_effect_key_re_reads_identical_through_json(): void
    {
        $state = States::effects();
        $stored = self::stored($state);

        $read = GameStateVersion::read(GameStateVersion::CURRENT, $stored);

        self::assertEquals($state, $read);
        self::assertSame($stored, $read->toArray());
    }

    #[DataProvider('earlierStates')]
    public function test_a_1_4_payload_reads_exactly_with_no_effect(GameState $state): void
    {
        $stored = self::stored($state);
        unset($stored['effects']);

        $read = GameStateVersion::read(GameStateVersion::END_OF_TURN, $stored);

        self::assertEquals($state, $read);
        self::assertEquals(Effects::none(), $read->effects);
        self::assertFalse($read->effects->busy());
    }

    /** @return iterable<string, array{string}> */
    public static function versionsBefore15(): iterable
    {
        foreach (['1.0', '1.1', '1.2', '1.3', '1.4'] as $version) {
            yield $version => [$version];
        }
    }

    /** Even an empty `effects`: the key itself is 1.5's. */
    #[DataProvider('versionsBefore15')]
    public function test_a_payload_before_1_5_carrying_the_effects_throws(string $version): void
    {
        $stored = self::stored(States::placed());
        if (in_array($version, ['1.0', '1.1', '1.2'], true)) {
            unset($stored['phaseStep']);
        }
        if ('1.0' === $version) {
            unset($stored['attack'], $stored['emptyFixerTurns'], $stored['overtime'], $stored['result']);
            foreach ($stored['seats'] as $s => $seat) {
                unset($seat['soldThisTurn'], $seat['calledThisTurn']);
                foreach (['legends', 'deck'] as $zone) {
                    $seat['zones'][$zone] = array_map(static function (array $card): array {
                        unset($card['lag'], $card['equippedTo']);

                        return $card;
                    }, $seat['zones'][$zone]);
                }
                $stored['seats'][$s] = $seat;
            }
        }

        $this->expectException(UnreadableState::class);
        $this->expectExceptionMessage('carries no [effects]');

        GameStateVersion::read($version, $stored);
    }

    public function test_a_1_5_payload_does_not_read_as_1_4(): void
    {
        $this->expectException(UnreadableState::class);

        GameStateVersion::read(GameStateVersion::END_OF_TURN, self::stored(States::effects()));
    }

    /** E8/2.13 — contract 1.7 adds `effects.resolver` (10.14.1): a 1.5 or 1.6 payload reads with nobody resolving. */
    public function test_a_1_5_or_1_6_payload_reads_with_nobody_resolving_and_throws_carrying_the_resolver(): void
    {
        $state = States::effects()->withEffects(States::effects()->effects->resolvedBy(null));
        foreach ([GameStateVersion::EFFECTS, GameStateVersion::EFFECT_REQUESTS] as $version) {
            $stored = self::stored($state);
            unset($stored['effects']['resolver'], $stored['effects']['replaced'], $stored['effects']['suspended']);
            self::assertEquals($state, GameStateVersion::read($version, $stored), $version);

            $stored['effects']['resolver'] = null;
            try {
                GameStateVersion::read($version, $stored);
                self::fail($version . ': the resolver is 1.7\'s');
            } catch (UnreadableState $refused) {
                self::assertStringContainsString('resolver', $refused->getMessage());
            }
        }
    }

    /** @return iterable<string, array{string}> */
    public static function fixtures(): iterable
    {
        foreach (['setup', 'turn', 'overtime'] as $name) {
            yield $name => [$name];
        }
    }

    /**
     * The three fixture games, recorded under 1.4 (cyberpunk E8/4.5, 4.7) and recorded again under the current
     * contract by E8/2.20 and E8/2.21, none holding an effect: each point, brought back to the 1.4 payload it was (its
     * `effects` key taken away), reads under 1.4 to the state it is recorded as now, to the byte. Since E8/2.23.2 the
     * turn-6 points of `turn` follow Peace Offering, played so that Jacked-In Voodoo Boy may attack (FAQ A121): they
     * hold its effect and its mark, and are not of a 1.4 payload.
     */
    #[DataProvider('fixtures')]
    public function test_the_recorded_fixture_points_read_under_1_5_with_no_effect(string $name): void
    {
        $file = sprintf('%s/../../../../js/e2e/fixtures/cyberpunk-%s.json', __DIR__, $name);
        $fixture = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($fixture);
        $points = $fixture['record']['points'];
        self::assertNotEmpty($points);

        foreach ($points as $point) {
            if ('turn' === $name && $point['turnNumber'] >= 6) {
                self::assertSame(1, $point['state']['effects']['sequence'], $point['name']);
                continue;
            }
            self::assertSame(GameStateVersion::CURRENT, $point['schemaVersion'], $point['name']);
            self::assertSame(Effects::none()->toArray(), $point['state']['effects'], $point['name']);
            $before = $point['state'];
            unset($before['effects']);
            $read = GameStateVersion::read(GameStateVersion::END_OF_TURN, $before);
            self::assertSame($point['state'], $read->toArray());
        }
    }

    /** @return iterable<string, array{\Closure(array<string, mixed>): array<string, mixed>}> */
    public static function unknownValues(): iterable
    {
        yield 'no effects key' => [static function (array $p): array {
            unset($p['effects']);

            return $p;
        }];
        yield 'an unknown duration' => [static fn (array $p): array => self::lasting($p, 'duration', 'forever')];
        yield 'a while of a category not while' => [static fn (array $p): array => self::lasting($p, 'while', 'when')];
        yield 'an unknown timing' => [static function (array $p): array {
            $p['effects']['delayed'][0]['timing'] = 'first_time_each_turn';

            return $p;
        }];
        yield 'a source in a dice area' => [static function (array $p): array {
            $p['effects']['pending'][0]['source']['zone'] = 'gig';

            return $p;
        }];
        yield 'a source in an area of no seat' => [static function (array $p): array {
            $p['effects']['pending'][0]['source']['seat'] = null;

            return $p;
        }];
        yield 'an effect ranked 0' => [static function (array $p): array {
            $p['effects']['pending'][0]['id'] = 0;

            return $p;
        }];
        yield 'a trigger and a node' => [static function (array $p): array {
            $p['effects']['pending'][0]['node'] = 'effects.1';

            return $p;
        }];
        yield 'a place that is no path' => [static function (array $p): array {
            $p['effects']['resolving']['next'] = 'effects..1';

            return $p;
        }];
        yield 'a negative number chosen' => [static function (array $p): array {
            $p['effects']['resolving']['done'][0]['amount'] = -1;

            return $p;
        }];
        yield 'a card named by a number' => [static function (array $p): array {
            $p['effects']['lasting'][0]['cards'] = [5];

            return $p;
        }];
        yield 'a key on a binding' => [static function (array $p): array {
            $p['effects']['pending'][0]['bound'][0]['value'] = 3;

            return $p;
        }];
        yield 'a mark of turn 0' => [static function (array $p): array {
            $p['effects']['oncePerTurn'][0]['turn'] = 0;

            return $p;
        }];
        yield 'a negative sequence' => [static function (array $p): array {
            $p['effects']['sequence'] = -1;

            return $p;
        }];
        yield 'the source without its power' => [static function (array $p): array {
            unset($p['effects']['lasting'][1]['source']['power']);

            return $p;
        }];
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $corrupt */
    #[DataProvider('unknownValues')]
    public function test_a_payload_carrying_an_effect_the_state_does_not_write_throws(\Closure $corrupt): void
    {
        $this->expectException(UnreadableState::class);

        GameStateVersion::read(GameStateVersion::CURRENT, $corrupt(self::stored(States::effects())));
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private static function lasting(array $payload, string $key, string $value): array
    {
        $payload['effects']['lasting'][0][$key] = $value;

        return $payload;
    }

    /** @return array<string, mixed> */
    private static function stored(GameState $state): array
    {
        $decoded = json_decode(json_encode($state->toArray(), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
