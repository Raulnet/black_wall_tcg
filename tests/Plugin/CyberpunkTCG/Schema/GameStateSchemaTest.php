<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Schema;

use App\Core\Validation\JsonSchemaValidatorInterface;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\Effect\DelayedTiming;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectWhile;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\GameResult;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Schema\GameStateSchema;
use App\Tests\Plugin\CyberpunkTCG\Game\State\States;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E8/1.3 — `Resources/Schema/GameState.schema.json` holds the state as `GameState::toArray()` writes it,
 * through the Core's contract `JsonSchemaValidatorInterface`, and refuses what the state never writes.
 *
 * The origin state is built by the test helpers (`States`), never by the setup: the deck of a game is fiche 2.2.
 */
final class GameStateSchemaTest extends TestCase
{
    public function test_the_schema_uses_only_the_keywords_the_validator_evaluates_and_names_the_version(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(GameStateSchema::schema()));
        self::assertSame(GameStateVersion::CURRENT, GameStateSchema::version());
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

        $violations = (new GameStateSchema($validator))->violations(States::placed()->toArray());

        self::assertSame([['path' => '$', 'schema' => 'spy', 'message' => 'refused']], $violations);
        self::assertSame([GameStateSchema::schema()], $validator->schemas);
    }

    /** @return iterable<string, array{GameState}> */
    public static function states(): iterable
    {
        yield 'an origin, seeded' => [States::placed()];
        yield 'an origin, declared' => [States::placed(null)];
        yield 'an origin, first or second asked' => [
            States::placed()->withRequest(new PendingRequest(0, RequestKind::FirstOrSecond)),
        ];
        yield 'a mulligan asked' => [
            States::placed()->withFirstPlayer(1)->withRequest(new PendingRequest(1, RequestKind::Mulligan)),
        ];
        yield 'a game in progress (the 1.1 serialised state)' => [States::midGame()];
        yield 'a turn under way: lag, Gear, sale, call, steal (contract 1.1)' => [States::turning()];
        yield 'a game over in overtime (contract 1.1)' => [States::over()];
        yield 'every effect key holding something (contract 1.5)' => [States::effects()];
        yield 'a tie on two empty decks (contract 1.1)' => [
            States::midGame()->withTurn(3, 0, Phase::End)->withResult(new GameResult(null, GameEnd::EmptyDeck)),
        ];
    }

    #[DataProvider('states')]
    public function test_a_state_holds_the_schema(GameState $state): void
    {
        $json = json_decode(json_encode($state->toArray(), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($json);

        self::assertSame([], (new GameStateSchema())->violations($json));
        self::assertSame([], (new GameStateSchema())->violations($state->toArray()));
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
        yield 'a negative draw count' => [static fn (array $p): array => [...$p, 'randomDraws' => -1], '$.randomDraws'];
        yield 'an unknown request kind' => [
            static fn (array $p): array => [...$p, 'request' => ['seat' => 0, 'kind' => 'attack']],
            '$.request',
        ];
        yield 'a d4 showing 6' => [static function (array $p): array {
            $p['seats'][1]['zones']['gig'][0]['value'] = 6;

            return $p;
        }, '$.seats[1].zones.gig[0]'];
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
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $corrupt */
    #[DataProvider('refused')]
    public function test_a_payload_the_state_never_writes_is_refused(\Closure $corrupt, string $path): void
    {
        /** @var array<string, mixed> $payload */
        $payload = States::midGame()->toArray();

        $violations = (new GameStateSchema())->violations($corrupt($payload));

        self::assertNotSame([], $violations);
        self::assertSame($path, $violations[0]['path']);
        self::assertSame('cyberpunk_tcg/game-state.schema.json', $violations[0]['schema']);
    }

    /** The closed vocabularies of the schema are the engine's enums, value for value. */
    public function test_the_closed_vocabularies_are_the_engines(): void
    {
        $schema = GameStateSchema::schema();
        $defs = $schema['$defs'];
        self::assertIsArray($defs);
        $values = static fn (array $cases): array => array_map(
            static fn (\BackedEnum $case): string => (string) $case->value,
            $cases,
        );

        self::assertSame([...$values(Phase::cases()), null], $schema['properties']['phase']['enum']);
        self::assertSame([...$values(Readiness::cases()), null], $defs['card']['properties']['state']['enum']);
        self::assertSame($values(RequestKind::cases()), $defs['request']['properties']['kind']['enum']);
        self::assertSame($values(ZoneKind::cases()), $defs['seat']['properties']['zones']['required']);
        foreach (DieShape::cases() as $shape) {
            $die = $defs[$shape->value]['properties'];
            self::assertSame($shape->value, $die['shape']['const']);
            self::assertSame([1, $shape->sides()], [$die['value']['minimum'], $die['value']['maximum']]);
        }
        self::assertCount(count(DieShape::cases()), $defs['die']['anyOf']);
        self::assertSame($values(DieShape::cases()), $defs['dieIdentity']['properties']['shape']['enum']);
        self::assertSame($values(AttackStep::cases()), $defs['attack']['properties']['step']['enum']);
        self::assertSame($values(GameEnd::cases()), $defs['result']['properties']['cause']['enum']);
        self::assertSame($values(EffectDuration::cases()), $defs['lastingEffect']['properties']['duration']['enum']);
        self::assertSame([...$values(EffectWhile::cases()), null], $defs['lastingEffect']['properties']['while']['enum']);
        self::assertSame($values(DelayedTiming::cases()), $defs['delayedTrigger']['properties']['timing']['enum']);
        self::assertSame(
            [...$values(ZoneKind::cardZones()), null],
            $defs['effectSource']['properties']['zone']['enum'],
        );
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
        $values = static fn (array $cases): array => array_map(
            static fn (\BackedEnum $case): string => (string) $case->value,
            $cases,
        );

        self::assertSame([...$ids['duration'], 'next_time_this_turn'], $values(EffectDuration::cases()));
        self::assertSame($ids['while'], $values(EffectWhile::cases()));
        self::assertSame([], array_diff($values(DelayedTiming::cases()), $ids['timing']));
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
        $violations = (new GameStateSchema())->violations(
            $corrupt(States::effects()->toArray()),
        );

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
}
