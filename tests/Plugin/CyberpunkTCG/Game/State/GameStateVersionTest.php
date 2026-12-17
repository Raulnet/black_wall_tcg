<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\State;

use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Effects;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\UnreadableState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E8/1.3 — the state contract: its version is written beside the payload, and the re-read THROWS on a
 * version or a value it does not know. E8/1.4 — contract 1.1: a 1.0 payload reads exactly, and one carrying what 1.1
 * adds throws. Pure: no kernel, no database.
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
        yield 'a turn under way (1.1)' => [States::turning()];
        yield 'a game over (1.1)' => [States::over()];
        yield 'the end of turn check (1.1)' => [States::midGame()->withTurn(3, 0, Phase::End)];
    }

    /** @return iterable<string, array{GameState}> the states a 1.0 payload could carry: the palier A's */
    public static function firstContractStates(): iterable
    {
        yield 'origin, seeded' => [States::placed()];
        yield 'origin, declared' => [States::placed(null)];
        yield 'a request open' => [States::placed()->withRequest(new PendingRequest(1, RequestKind::FirstOrSecond))];
        yield 'mid game' => [States::midGame()];
    }

    #[DataProvider('firstContractStates')]
    public function test_a_1_0_payload_reads_exactly_each_turn_key_at_nothing_yet(GameState $state): void
    {
        $first = self::firstContract(self::stored($state));

        $read = GameStateVersion::read(GameStateVersion::FIRST, $first);

        self::assertEquals($state, $read);
        self::assertNull($read->attack);
        self::assertNull($read->result);
        self::assertSame([0, false], [$read->emptyFixerTurns, $read->overtime]);
        self::assertSame([null, null], [$read->seat(0)->soldThisTurn, $read->seat(1)->calledThisTurn]);
    }

    /** @return iterable<string, array{\Closure(array<string, mixed>): array<string, mixed>, string}> */
    public static function notFirstContract(): iterable
    {
        yield 'a 1.1 root key' => [static fn (array $p): array => [...$p, 'overtime' => false], 'overtime'];
        yield 'a 1.1 seat key' => [static function (array $p): array {
            $p['seats'][1]['soldThisTurn'] = null;

            return $p;
        }, 'soldThisTurn'];
        yield 'a 1.1 card key' => [static function (array $p): array {
            $p['seats'][0]['zones']['field'][0]['lag'] = false;

            return $p;
        }, 'lag'];
        yield 'the end phase' => [static fn (array $p): array => [...$p, 'phase' => 'end'], '`end`'];
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $corrupt */
    #[DataProvider('notFirstContract')]
    public function test_a_1_0_payload_carrying_what_1_1_adds_throws(\Closure $corrupt, string $named): void
    {
        $this->expectException(UnreadableState::class);
        $this->expectExceptionMessage($named);

        GameStateVersion::read(GameStateVersion::FIRST, $corrupt(self::firstContract(self::stored(States::midGame()))));
    }

    public function test_a_1_1_payload_does_not_read_as_1_0(): void
    {
        $this->expectException(UnreadableState::class);

        GameStateVersion::read(GameStateVersion::FIRST, self::stored(States::placed()));
    }

    /**
     * 1.2 (E8/1.5) adds no key and 1.3 (E8/2.6) adds `phaseStep`: a 1.1 or 1.2 payload, which does not carry it, reads
     * exactly, the step of the phase at nothing yet; carrying it, it throws.
     */
    #[DataProvider('states')]
    public function test_a_1_1_payload_reads_exactly(GameState $state): void
    {
        $stored = self::stored($state);
        unset($stored['phaseStep'], $stored['effects']);

        self::assertEquals($state, GameStateVersion::read(GameStateVersion::TURN, $stored));
        self::assertEquals($state, GameStateVersion::read(GameStateVersion::REQUESTS, $stored));
    }

    public function test_a_1_2_payload_carrying_the_step_of_the_phase_throws(): void
    {
        $this->expectException(UnreadableState::class);
        $this->expectExceptionMessage('A game state payload before 1.3 carries no [phaseStep]');

        $stored = self::stored(States::midGame());
        unset($stored['effects']);

        GameStateVersion::read(GameStateVersion::REQUESTS, $stored);
    }

    /** 1.4 (E8/2.10) adds no key, only the four steps of the End of Turn check: a 1.3 payload reads exactly. */
    #[DataProvider('states')]
    public function test_a_1_3_payload_reads_exactly(GameState $state): void
    {
        $stored = self::stored($state);
        unset($stored['effects']);

        self::assertEquals($state, GameStateVersion::read(GameStateVersion::PHASE_STEP, $stored));
    }

    /** @return iterable<string, array{string, string}> */
    public static function endSteps(): iterable
    {
        foreach (['end_of_turn_effects', 'lose_lag', 'reset_turn_actions', 'begin_overtime'] as $step) {
            yield $step . ' under 1.3' => [GameStateVersion::PHASE_STEP, $step];
        }
    }

    #[DataProvider('endSteps')]
    public function test_a_payload_before_1_4_taking_a_step_of_the_end_of_turn_throws(string $version, string $step): void
    {
        $stored = self::stored(States::midGame());
        $stored['phase'] = 'end';
        $stored['request'] = null;
        $stored['phaseStep'] = $step;
        unset($stored['effects']);
        $read = GameStateVersion::read(GameStateVersion::END_OF_TURN, $stored);
        self::assertSame($step, $read->phaseStep?->value, 'read under 1.4');

        $this->expectException(UnreadableState::class);
        GameStateVersion::read($version, $stored);
    }

    /**
     * 1.8 (E8/2.18) adds no key, only the step of the triggers of the end (8.16.1): a 1.7 payload reads exactly, and a
     * payload before 1.8 taking it throws. Both carry no key of 1.9 (E8/2.21).
     */
    #[DataProvider('states')]
    public function test_a_1_7_payload_reads_exactly(GameState $state): void
    {
        $stored = self::before19(self::stored($state));
        self::assertEquals($state, GameStateVersion::read(GameStateVersion::RESOLVER, $stored));
    }

    public function test_a_payload_before_1_8_taking_the_step_of_the_triggers_of_the_end_throws(): void
    {
        $stored = self::stored(States::midGame());
        $stored['phase'] = 'end';
        $stored['request'] = null;
        $stored['phaseStep'] = 'end_of_turn_triggers';
        $read = GameStateVersion::read(GameStateVersion::CURRENT, $stored);
        self::assertSame('end_of_turn_triggers', $read->phaseStep?->value, 'read under 1.9');
        $read = GameStateVersion::read(GameStateVersion::END_TRIGGERS, self::before19($stored));
        self::assertSame('end_of_turn_triggers', $read->phaseStep?->value, 'read under 1.8');

        $this->expectException(UnreadableState::class);
        $this->expectExceptionMessage('it is taken since 1.8');
        GameStateVersion::read(GameStateVersion::RESOLVER, self::before19($stored));
    }

    /**
     * 1.9 (E8/2.21) adds `effects.replaced` and `effects.suspended`: a 1.8 payload reads exactly with no replacement
     * met, and one carrying either key throws.
     */
    #[DataProvider('states')]
    public function test_a_1_8_payload_reads_exactly_and_throws_carrying_a_key_of_1_9(GameState $state): void
    {
        $stored = self::stored($state);
        self::assertEquals($state, GameStateVersion::read(GameStateVersion::END_TRIGGERS, self::before19($stored)));

        $this->expectException(UnreadableState::class);
        $this->expectExceptionMessage('those keys are 1.9\'s');
        GameStateVersion::read(GameStateVersion::END_TRIGGERS, $stored);
    }

    /**
     * A payload brought back before 1.9: no `effects.replaced`, no `effects.suspended`.
     *
     * @param array<string, mixed> $stored
     *
     * @return array<string, mixed>
     */
    private static function before19(array $stored): array
    {
        if (\is_array($stored['effects'] ?? null)) {
            unset($stored['effects']['replaced'], $stored['effects']['suspended']);
        }

        return $stored;
    }

    /** @return iterable<string, array{string, string}> */
    public static function turnRequests(): iterable
    {
        foreach (['roll_in', 'main_phase', 'react', 'steal'] as $kind) {
            yield $kind . ' under 1.0' => [GameStateVersion::FIRST, $kind];
            yield $kind . ' under 1.1' => [GameStateVersion::TURN, $kind];
        }
    }

    #[DataProvider('turnRequests')]
    public function test_a_payload_before_1_2_asking_a_request_of_the_turn_throws(string $version, string $kind): void
    {
        $payload = self::stored(States::placed());
        unset($payload['effects']);
        $payload['request'] = ['seat' => 0, 'kind' => $kind];

        $this->expectException(UnreadableState::class);
        $this->expectExceptionMessage(sprintf('A %s payload asks no request of the turn: `%s`', $version, $kind));

        GameStateVersion::read($version, $payload);
    }

    public function test_a_1_2_payload_asking_a_request_of_the_turn_reads(): void
    {
        $state = States::midGame()->withRequest(new PendingRequest(0, RequestKind::MainPhase));

        self::assertEquals($state, GameStateVersion::read(GameStateVersion::CURRENT, self::stored($state)));
    }

    /**
     * [Before 1.13](../../../../../src/Plugin/CyberpunkTCG/Game/State/GameStateVersion.php#relecture-1-12) — cyberpunk
     * E8/2.23.4: a 1.12 payload reads exactly, and one asking the order of the replacements (10.28.1) is not of its
     * version; under 1.13 the same payload reads.
     */
    public function test_a_1_12_payload_reads_exactly_and_throws_asking_the_order_of_the_replacements(): void
    {
        self::assertEquals(States::midGame(), GameStateVersion::read('1.12', self::stored(States::midGame())));
        $asked = States::midGame()->withRequest(new PendingRequest(1, RequestKind::OrderReplacements));
        self::assertEquals($asked, GameStateVersion::read(GameStateVersion::CURRENT, self::stored($asked)));

        $this->expectException(UnreadableState::class);
        $this->expectExceptionMessage('A 1.12 payload asks no order of the replacements');

        GameStateVersion::read('1.12', self::stored($asked));
    }

    /**
     * [Before 1.14](../../../../../src/Plugin/CyberpunkTCG/Game/State/GameStateVersion.php#relecture-1-13) — cyberpunk
     * E8/2.23.5, ADR 0711: a 1.13 payload reads exactly; one binding the holder of a Gear at a trigger keyword
     * (`triggers.0`, 11.6.3), or giving an effect for a while to a Program no area holds (11.15.3), is not of its
     * version; under 1.14 both read.
     */
    public function test_a_1_13_payload_reads_exactly_and_throws_on_the_places_of_1_14(): void
    {
        self::assertEquals(States::midGame(), GameStateVersion::read('1.13', self::stored(States::midGame())));
        $source = new EffectSource('s0-g', 'gear-1', 0, 0, ZoneKind::Trash, true);
        $holder = States::midGame()->withEffects(new Effects(1, [
            new EffectInstance(1, 0, $source, 0, 0, null, [new Binding('triggers.0', ['s0-u'])]),
        ]));
        $under = States::midGame()->withEffects(new Effects(0, [], null, [
            new LastingEffect($source, 0, 0, 'effects.1', ['s0-held'], null, EffectDuration::ThisTurn, null, 3),
        ]));
        foreach ([$holder, $under] as $state) {
            self::assertEquals($state, GameStateVersion::read(GameStateVersion::CURRENT, self::stored($state)));
        }
        try {
            GameStateVersion::read('1.13', self::stored($holder));
            self::fail('a 1.13 payload keeps no holder');
        } catch (UnreadableState $refused) {
            self::assertStringContainsString('binds nothing at a trigger keyword', $refused->getMessage());
        }

        $this->expectException(UnreadableState::class);
        $this->expectExceptionMessage('A 1.13 payload gives nothing for a while to a card no area holds (s0-held)');

        GameStateVersion::read('1.13', self::stored($under));
    }

    /**
     * The fixture game of the palier A, recorded under 1.0 until cyberpunk E8/4.7 and since under the current contract:
     * each of its points, brought back to the 1.0 payload it was recorded as (the 4.7 compared both files key by key),
     * reads under 1.0 to the current state it is recorded as now, to the byte.
     */
    public function test_the_recorded_fixture_points_of_the_palier_a_read_exactly(): void
    {
        $file = __DIR__ . '/../../../../js/e2e/fixtures/cyberpunk-setup.json';
        $fixture = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($fixture);
        $points = $fixture['record']['points'];
        self::assertNotEmpty($points);

        foreach ($points as $point) {
            self::assertSame(GameStateVersion::CURRENT, $point['schemaVersion'], $point['name']);
            $read = GameStateVersion::read(GameStateVersion::FIRST, self::firstContract($point['state']));
            self::assertSame($point['state'], $read->toArray());
        }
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
        yield 'a later minor' => ['1.16'];
        yield 'a later major' => ['2.0'];
        yield 'no version' => [''];
        yield 'the next minor' => ['1.16'];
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
        yield 'an unknown root key' => [static fn (array $p): array => [...$p, 'sideDeck' => []]];
        yield 'a missing root key' => [static function (array $p): array {
            unset($p['request']);

            return $p;
        }];
        yield 'an unknown phase' => [static fn (array $p): array => [...$p, 'phase' => 'night']];
        yield 'an unknown attack step' => [static function (array $p): array {
            $p['attack']['step'] = 'block';

            return $p;
        }];
        yield 'an unknown cause of the end' => [static fn (array $p): array => [...$p, 'result' => [
            'winner' => 0,
            'cause' => 'alternate',
        ]]];
        yield 'a key on an attack' => [static function (array $p): array {
            $p['attack']['defender'] = 1;

            return $p;
        }];
        yield 'a die chosen with its value' => [static function (array $p): array {
            $p['attack']['chosen'][0]['value'] = 4;

            return $p;
        }];
        yield 'a lag that is not a boolean' => [static function (array $p): array {
            $p['seats'][0]['zones']['field'][2]['lag'] = 1;

            return $p;
        }];
        yield 'a seat without its sale of the turn' => [static function (array $p): array {
            unset($p['seats'][0]['soldThisTurn']);

            return $p;
        }];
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
            $p['seats'][0]['zones']['field'][0]['power'] = 3;

            return $p;
        }];
        yield 'a string where an integer is' => [static fn (array $p): array => [...$p, 'turn' => '3']];
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $corrupt */
    #[DataProvider('unknownValues')]
    public function test_a_payload_carrying_what_the_state_does_not_write_throws(\Closure $corrupt): void
    {
        $this->expectException(UnreadableState::class);

        GameStateVersion::read(GameStateVersion::CURRENT, $corrupt(self::stored(States::turning())));
    }

    /**
     * A 1.1 payload as 1.0 wrote it: every key 1.1 adds taken out, on the root, each seat and each card.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private static function firstContract(array $payload): array
    {
        unset($payload['attack'], $payload['emptyFixerTurns'], $payload['overtime'], $payload['result']);
        unset($payload['phaseStep'], $payload['effects']);
        foreach ($payload['seats'] as $s => $seat) {
            unset($seat['soldThisTurn'], $seat['calledThisTurn']);
            foreach ($seat['zones'] as $zone => $pieces) {
                if (!in_array($zone, ['fixer', 'gig'], true)) {
                    foreach ($pieces as $c => $card) {
                        unset($card['lag'], $card['equippedTo']);
                        $seat['zones'][$zone][$c] = $card;
                    }
                }
            }
            $payload['seats'][$s] = $seat;
        }

        return $payload;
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
