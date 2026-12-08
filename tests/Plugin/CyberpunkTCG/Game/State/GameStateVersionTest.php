<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\State;

use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\UnreadableState;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E8/1.3 — the state contract 1.0: its version is written beside the payload, and the re-read THROWS on a
 * version or a value it does not know. Pure: no kernel, no database.
 */
final class GameStateVersionTest extends TestCase
{
    /** @return iterable<string, array{GameState}> */
    public static function states(): iterable
    {
        yield 'origin, seeded' => [States::placed()];
        yield 'origin, declared' => [States::placed(null)];
        yield 'a request open' => [States::placed()->withRequest(new PendingRequest(1, RequestKind::FirstOrSecond))];
        yield 'mid game' => [States::midGame()];
    }

    #[DataProvider('states')]
    public function test_a_stored_state_re_reads_identical_through_json(GameState $state): void
    {
        $stored = self::stored($state);

        $read = GameStateVersion::read(GameStateVersion::CURRENT, $stored);

        self::assertEquals($state, $read);
        self::assertSame($stored, $read->toArray());
    }

    public function test_the_re_read_does_not_care_for_the_order_of_an_objects_keys(): void
    {
        $stored = self::stored(States::midGame());
        $reversed = array_reverse($stored, true);

        self::assertEquals(States::midGame(), GameStateVersion::read(GameStateVersion::CURRENT, $reversed));
    }

    /** @return iterable<string, array{string}> */
    public static function unknownVersions(): iterable
    {
        yield 'a later minor' => ['1.1'];
        yield 'a later major' => ['2.0'];
        yield 'no version' => [''];
        yield 'one piece current' => ['1.2'];
    }

    #[DataProvider('unknownVersions')]
    public function test_a_payload_of_an_unknown_version_throws(string $version): void
    {
        $this->expectException(UnreadableState::class);
        $this->expectExceptionMessage(sprintf('State contract version "%s" is unknown', $version));

        GameStateVersion::read($version, self::stored(States::placed()));
    }

    /** @return iterable<string, array{\Closure(array<string, mixed>): array<string, mixed>}> */
    public static function unknownValues(): iterable
    {
        yield 'an unknown root key' => [static fn (array $p): array => [...$p, 'overtime' => false]];
        yield 'a missing root key' => [static function (array $p): array {
            unset($p['request']);

            return $p;
        }];
        yield 'an unknown phase' => [static fn (array $p): array => [...$p, 'phase' => 'end']];
        yield 'an unknown request kind' => [static fn (array $p): array => [...$p, 'request' => [
            'seat' => 0,
            'kind' => 'attack',
        ]]];
        yield 'an unknown zone' => [static function (array $p): array {
            $p['seats'][0]['zones']['side'] = [];

            return $p;
        }];
        yield 'an unknown die shape' => [static function (array $p): array {
            $p['seats'][0]['zones']['fixer'][0]['shape'] = 'd100';

            return $p;
        }];
        yield 'a die beyond its sides' => [static function (array $p): array {
            $p['seats'][0]['zones']['gig'][0]['value'] = 7;

            return $p;
        }];
        yield 'an unknown readiness' => [static function (array $p): array {
            $p['seats'][0]['zones']['field'][0]['state'] = 'exhausted';

            return $p;
        }];
        yield 'a key on a card' => [static function (array $p): array {
            $p['seats'][0]['zones']['field'][0]['lag'] = true;

            return $p;
        }];
        yield 'a string where an integer is' => [static fn (array $p): array => [...$p, 'turn' => '3']];
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $corrupt */
    #[DataProvider('unknownValues')]
    public function test_a_payload_carrying_what_the_state_does_not_write_throws(\Closure $corrupt): void
    {
        $this->expectException(UnreadableState::class);

        GameStateVersion::read(GameStateVersion::CURRENT, $corrupt(self::stored(States::midGame())));
    }

    /** @return array<string, mixed> the state as a database gives it back: JSON-encoded, then decoded */
    private static function stored(GameState $state): array
    {
        $decoded = json_decode(json_encode($state->toArray(), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
