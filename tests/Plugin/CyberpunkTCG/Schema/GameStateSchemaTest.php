<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Schema;

use App\Core\Validation\JsonSchemaValidatorInterface;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Schema\GameStateSchema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E8/1.3 — `Resources/Schema/GameState.schema.json` holds the state as the engine writes it, through the
 * Core's contract `JsonSchemaValidatorInterface`, and refuses what it never writes: every state PHP keeps passes it
 * (`CyberpunkRustCall`). The states are the tracked ones the Rust engine reads back to the byte
 * (`native/cyberpunk/tests/states/`); the points of the fixture games are `CyberpunkE2eFixturesTest`'s.
 */
final class GameStateSchemaTest extends TestCase
{
    private const string STATES = __DIR__ . '/../../../../native/cyberpunk/tests/states/';

    public function test_the_schema_uses_only_the_keywords_the_validator_evaluates_and_names_its_version(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(GameStateSchema::schema()));
        self::assertMatchesRegularExpression('/^\d+\.\d+$/', GameStateSchema::version());
    }

    /** The schema is applied by whatever answers the Core's contract: the one given, never a validator of its own. */
    public function test_the_schema_is_applied_through_the_cores_contract(): void
    {
        $validator = new class () implements JsonSchemaValidatorInterface {
            /** @var list<array<mixed>> */
            public array $schemas = [];

            public function validate(array $data, array $schema): array
            {
                $this->schemas[] = $schema;

                return [['path' => '$', 'schema' => 'spy', 'message' => 'refused']];
            }
        };

        $violations = (new GameStateSchema($validator))->violations(self::state('setup-first-turn'));

        self::assertSame([['path' => '$', 'schema' => 'spy', 'message' => 'refused']], $violations);
        self::assertSame([GameStateSchema::schema()], $validator->schemas);
    }

    /** @return iterable<string, array{string}> */
    public static function states(): iterable
    {
        foreach (glob(self::STATES . '*.json') ?: [] as $file) {
            yield basename($file, '.json') => [basename($file, '.json')];
        }
    }

    #[DataProvider('states')]
    public function test_a_state_holds_the_schema(string $name): void
    {
        self::assertSame([], (new GameStateSchema())->violations(self::state($name)));
    }

    /** @return iterable<string, array{\Closure(array<string, mixed>): array<string, mixed>, string}> */
    public static function refused(): iterable
    {
        yield 'an unknown root key' => [static fn (array $p): array => [...$p, 'sideDeck' => []], '$.sideDeck'];
        yield 'an unknown phase' => [static fn (array $p): array => [...$p, 'phase' => 'night'], '$.phase'];
        yield 'an overtime that is not a boolean' => [static fn (array $p): array => [...$p, 'overtime' => 1],
            '$.overtime'];
        yield 'a negative count of turns begun fixers empty' => [
            static fn (array $p): array => [...$p, 'emptyFixerTurns' => -1],
            '$.emptyFixerTurns',
        ];
        yield 'an unknown attack step' => [static fn (array $p): array => [...$p, 'attack' => [
            'attacker' => 's0-m5', 'target' => null, 'step' => 'block', 'chosen' => [],
        ]], '$.attack'];
        yield 'an unknown cause of the end' => [static fn (array $p): array => [...$p, 'result' => [
            'winner' => 0, 'cause' => 'alternate',
        ]], '$.result'];
        yield 'a card without its lag' => [static function (array $p): array {
            unset($p['seats'][0]['zones']['field'][0]['lag']);

            return $p;
        }, '$.seats[0].zones.field[0].lag'];
        yield 'a Gear equipped to an empty identity' => [static function (array $p): array {
            $p['seats'][0]['zones']['field'][0]['equippedTo'] = '';

            return $p;
        }, '$.seats[0].zones.field[0].equippedTo'];
        yield 'a seat without its call of the turn' => [static function (array $p): array {
            unset($p['seats'][1]['calledThisTurn']);

            return $p;
        }, '$.seats[1].calledThisTurn'];
        yield 'a third seat' => [static fn (array $p): array => [...$p, 'seats' => [...$p['seats'], $p['seats'][0]]],
            '$.seats'];
        yield 'a seat 2' => [static fn (array $p): array => [...$p, 'firstPlayer' => 2], '$.firstPlayer'];
        yield 'one draw count for every source' => [
            static fn (array $p): array => [...$p, 'randomDraws' => 6],
            '$.randomDraws',
        ];
        yield 'a negative draw count' => [static function (array $p): array {
            $p['randomDraws']['decks'][1] = -1;

            return $p;
        }, '$.randomDraws.decks[1]'];
        yield 'an unknown request kind' => [
            static fn (array $p): array => [...$p, 'request' => ['seat' => 0, 'kind' => 'attack']],
            '$.request',
        ];
        yield 'a d4 showing 6' => [static function (array $p): array {
            $p['seats'][1]['zones']['gig'][2]['value'] = 6;

            return $p;
        }, '$.seats[1].zones.gig[2]'];
        yield 'a die showing 0' => [static function (array $p): array {
            $p['seats'][0]['zones']['fixer'][0]['value'] = 0;

            return $p;
        }, '$.seats[0].zones.fixer[0]'];
        yield 'a card without its state' => [static function (array $p): array {
            unset($p['seats'][0]['zones']['hand'][0]['state']);

            return $p;
        }, '$.seats[0].zones.hand[0].state'];
        yield 'a zone missing' => [static function (array $p): array {
            unset($p['seats'][0]['zones']['removed']);

            return $p;
        }, '$.seats[0].zones.removed'];
        yield 'a thief that left from the trash' => [
            static fn (array $p): array => self::withThief($p, ['zone' => 'trash', 'power' => 9]),
            '$.effects.resolving',
        ];
        yield 'a departed thief without its Power' => [
            static fn (array $p): array => self::withThief($p, ['zone' => 'field']),
            '$.effects.resolving',
        ];
    }

    /** ADR 0907: the zone and the Power an effect keeps of its thief, once that piece left the board. */
    public function test_an_effect_keeps_what_its_departed_thief_was(): void
    {
        $state = self::withThief(self::state('lasting-while'), ['zone' => 'legends', 'power' => 9]);

        self::assertSame([], (new GameStateSchema())->violations($state));
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $thief
     *
     * @return array<string, mixed>
     */
    private static function withThief(array $payload, array $thief): array
    {
        $payload['effects']['resolving']['effect']['thief'] = $thief;

        return $payload;
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $corrupt */
    #[DataProvider('refused')]
    public function test_a_payload_the_state_never_writes_is_refused(\Closure $corrupt, string $path): void
    {
        $violations = (new GameStateSchema())->violations($corrupt(self::state('lasting-while')));

        self::assertNotSame([], $violations);
        self::assertSame($path, $violations[0]['path']);
        self::assertSame('cyberpunk_tcg/game-state.schema.json', $violations[0]['schema']);
    }

    /** A die shows 1 to the number its shape is named after (6.2), and every shape has its definition. */
    public function test_a_die_is_bounded_by_its_shape(): void
    {
        $defs = GameStateSchema::schema()['$defs'];
        $shapes = $defs['dieIdentity']['properties']['shape']['enum'];

        self::assertSame(['d4', 'd6', 'd8', 'd10', 'd12', 'd20'], $shapes);
        self::assertCount(\count($shapes), $defs['die']['anyOf']);
        foreach ($shapes as $shape) {
            $die = $defs[$shape]['properties'];
            self::assertSame($shape, $die['shape']['const']);
            self::assertSame([1, (int) substr($shape, 1)], [$die['value']['minimum'], $die['value']['maximum']]);
        }
    }

    /**
     * Contract 1.5 (E8/1.7): the durations, the moments within one and the moments of a created trigger are ids of
     * `Resources/Dictionary/durations.json` — `next_time_this_turn` a duration as the occurrence a permission is bound to.
     */
    public function test_the_vocabularies_of_the_effects_are_the_dictionary_s(): void
    {
        $file = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/Resources/Dictionary/durations.json';
        $dictionary = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($dictionary);
        $ids = [];
        foreach ($dictionary['entries'] as $entry) {
            $ids[$entry['category']][] = $entry['id'];
        }
        $defs = GameStateSchema::schema()['$defs'];
        $lasting = $defs['lastingEffect']['properties'];

        self::assertSame([...$ids['duration'], 'next_time_this_turn'], $lasting['duration']['enum']);
        self::assertSame([...$ids['while'], null], $lasting['while']['enum']);
        self::assertSame([], array_diff($defs['delayedTrigger']['properties']['timing']['enum'], $ids['timing']));
    }

    /** @return iterable<string, array{\Closure(array<string, mixed>): array<string, mixed>, string}> */
    public static function refusedEffects(): iterable
    {
        yield 'a path that is no place' => [static function (array $p): array {
            $p['effects']['resolving']['next'] = '1.effects';

            return $p;
        }, '$.effects.resolving'];
        yield 'a lasting effect begun on turn 0' => [static function (array $p): array {
            $p['effects']['lasting'][0]['turn'] = 0;

            return $p;
        }, '$.effects.lasting[0].turn'];
        yield 'an effect without its controller' => [static function (array $p): array {
            unset($p['effects']['pending'][0]['controller']);

            return $p;
        }, '$.effects.pending[0]'];
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $corrupt */
    #[DataProvider('refusedEffects')]
    public function test_an_effect_the_state_never_writes_is_refused(\Closure $corrupt, string $path): void
    {
        $violations = (new GameStateSchema())->violations($corrupt(self::effects()));

        self::assertNotSame([], $violations);
        self::assertTrue(str_starts_with($violations[0]['path'], $path), $violations[0]['path']);
    }

    /** A schema rejected by its own validator would make every check above vacuous. */
    public function test_the_validator_reddens_on_a_fabricated_violation(): void
    {
        $violations = (new CyberpunkJsonSchemaValidator())->validate(
            ['n' => 5],
            ['$id' => 'x', 'type' => 'object', 'properties' => ['n' => ['type' => 'integer', 'maximum' => 4]]],
        );

        self::assertSame([['path' => '$.n', 'schema' => 'x', 'message' => '5 dépasse le maximum 4']], $violations);
    }

    /**
     * An effect resolving, two lasting ones, and a pending one: the resolving effect queued again.
     *
     * @return array<string, mixed>
     */
    private static function effects(): array
    {
        $state = self::state('lasting-while');
        $state['effects']['pending'] = [$state['effects']['resolving']['effect']];
        self::assertSame([], (new GameStateSchema())->violations($state));

        return $state;
    }

    /** @return array<string, mixed> */
    private static function state(string $name): array
    {
        return json_decode((string) file_get_contents(self::STATES . $name . '.json'), true, flags: JSON_THROW_ON_ERROR);
    }
}
