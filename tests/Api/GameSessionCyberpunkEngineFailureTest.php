<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Simulation\Native\NativeGameAnswer;
use App\Core\Simulation\Native\NativeGameOutcome;
use App\Core\Simulation\Native\NativeGameRoute;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Native\NativeEngineUnavailable;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionMotor;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\HttpClient;

/**
 * A Cyberpunk session whose Rust engine fails — cyberpunk E12/4.1: the route answers a JSON error of its own, `503`
 * `ENGINE_UNAVAILABLE` or `502` `ENGINE_FAILED`, the base holds exactly what it held, whichever question of the move
 * failed, and the game goes on once the service answers again.
 */
final class GameSessionCyberpunkEngineFailureTest extends WebTestCase
{
    use PlaysCyberpunkSessions;

    /** A state whose effect is resolving, one of those the Rust engine's own tests read. */
    private const string RESOLVING = __DIR__ . '/../../native/cyberpunk/tests/states/delayed-trigger.json';

    /** Identifiers of no action, of an action without its card, or naming a card, a die, a line that does not exist. */
    private const array UNREADABLE = ['nonsense', ':', 'play_unit', 'play_unit:', 'play_unit:nobody', 'play_gear:a,b,c,d',
        'sell_for_turn:s9-hand-99', 'attack:s0-legends-00', 'attack:,', 'activate:s0-legends-00,l00', 'call_legend:s1-legends-00',
        'roll_gig:d7', 'steal_gig:', 'block:nobody', 'react_call_legend', 'order_effects:e99', 'choose_number:n-1', 'keep_hand:x',
        'order_replacements:r9', 'go_solo:s0-hand-00', 'play_program:s1-hand-00'];

    public function test_a_service_that_is_stopped_creates_no_session(): void
    {
        $engine = new AskedNativeEngine(client: new NativeEngineClient(HttpClient::create(), 'http://127.0.0.1:9'));

        $game = $this->open(CyberpunkSessionMotor::Rust, 'cpu', 7, $engine);

        self::assertSame([503, 0], [$game->status(), $game->created()]);
        $body = $game->creation;
        self::assertSame([false, 'ENGINE_UNAVAILABLE'], [$body['success'], $body['error']['code']]);
        self::assertStringContainsString('docker compose up -d engine', $body['error']['message']);
    }

    /** A service that accepts the connection and never answers: given up after the silence the client allows. */
    public function test_a_service_that_is_slow_is_given_up_and_the_session_kept(): void
    {
        $engine = new AskedNativeEngine();
        $game = $this->open(CyberpunkSessionMotor::Rust, 'cpu', 7, $engine);
        $before = $game->stored();
        $silent = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($silent);
        $slow = new AskedNativeEngine(client: new NativeEngineClient(
            HttpClient::create(),
            'http://' . stream_socket_get_name($silent, false),
            0.3,
        ));
        $engine->instead = static fn (NativeGameRoute $route, array $request): NativeGameAnswer
            => $slow->ask($route, $request);

        $body = $game->advance();

        self::assertSame([503, 'ENGINE_UNAVAILABLE'], [$game->status(), $body['error']['code']]);
        self::assertSame($before, $game->stored());
        fclose($silent);
    }

    #[DataProvider('failures')]
    public function test_whichever_question_of_a_move_fails_nothing_is_written(
        \Closure $failure,
        int $status,
        string $code,
    ): void {
        $engine = new AskedNativeEngine();
        $game = $this->open(CyberpunkSessionMotor::Rust, 'cpu', 7, $engine);
        while ('first_or_second' !== ($game->advance()['data']['projection']['awaiting']['kind'] ?? null)) {
            self::assertSame(200, $game->status());
        }
        $before = $game->stored();

        foreach (['advance', 'legal-actions', 'decide', 'answer'] as $failing) {
            $engine->instead = static fn (NativeGameRoute $route): ?NativeGameAnswer
                => $failing === $route->value ? $failure() : null;
            $body = $game->advance();
            self::assertSame([$status, $code], [$game->status(), $body['error']['code'] ?? null], $failing);
            self::assertSame(['success', 'error'], array_keys($body));
            self::assertNotSame('', $body['error']['message']);
            self::assertSame($before, $game->stored(), $failing);
        }

        $engine->instead = null;
        self::assertSame('go_first', $game->advance()['data']['step']['actionId'], 'the game goes on');
        self::assertCount(\count($before['snapshots']) + 1, $game->stored()['snapshots']);
    }

    /** Cyberpunk E12/4.2 — a reading that fails is the same error, and a concession not judged is not written. */
    #[DataProvider('failures')]
    public function test_a_reading_whose_service_fails_says_so_and_reads_again(
        \Closure $failure,
        int $status,
        string $code,
    ): void {
        $engine = new AskedNativeEngine();
        $game = $this->open(CyberpunkSessionMotor::Rust, 'human', 2026, $engine);
        $this->playUntilAsked($game, 'main_phase');
        $before = $game->stored();
        $readings = [
            'view' => static fn (): array => $game->read('state'),
            'step' => static fn (): array => $game->read('state'),
            'journal' => static fn (): array => $game->read('journal'),
            'concede' => $game->concede(...),
        ];

        foreach ($readings as $failing => $read) {
            $engine->instead = static fn (NativeGameRoute $route): ?NativeGameAnswer
                => $failing === $route->value ? $failure() : null;
            $body = $read();
            self::assertSame([$status, $code], [$game->status(), $body['error']['code'] ?? null], $failing);
            self::assertSame(['success', 'error'], array_keys($body));
            self::assertSame($before, $game->stored(), $failing);
            $engine->instead = null;
            $read();
            self::assertSame(200, $game->status(), $failing);
        }
    }

    /** The rank is written before it is read: a reading that fails loses nothing, and `/state` serves the rank written. */
    public function test_a_step_written_and_not_read_is_kept(): void
    {
        $engine = new AskedNativeEngine();
        $game = $this->open(CyberpunkSessionMotor::Rust, 'cpu', 7, $engine);
        $engine->instead = static fn (NativeGameRoute $route): ?NativeGameAnswer => NativeGameRoute::View === $route
            ? throw NativeEngineUnavailable::unreachable('http://engine:8080', 'refused') : null;

        self::assertSame('ENGINE_UNAVAILABLE', $game->advance()['error']['code']);

        self::assertCount(2, $game->stored()['snapshots']);
        $engine->instead = null;
        self::assertSame(1, $game->read('state')['data']['projection']['sequence']);
        self::assertSame(2, $game->advance()['data']['projection']['sequence']);
    }

    /** @return iterable<string, array{\Closure, int, string}> */
    public static function failures(): iterable
    {
        yield 'no answer' => [
            static fn (): never => throw NativeEngineUnavailable::unreachable('http://engine:8080', 'refused'),
            503,
            'ENGINE_UNAVAILABLE',
        ];
        // No route of Cyberpunk answers it any more (E12/3.3): the common contract keeps it for an engine being ported.
        yield '501' => [
            static fn (): NativeGameAnswer => new NativeGameAnswer(NativeGameOutcome::NotMigrated, ['route' => 'x',
                'message' => 'pas encore migrée']),
            502,
            'ENGINE_FAILED',
        ];
        yield '500' => [
            static fn (): NativeGameAnswer => new NativeGameAnswer(NativeGameOutcome::Failed, [
                'code' => 'engine_failure', 'message' => 'le moteur a paniqué']),
            502,
            'ENGINE_FAILED',
        ];
        foreach (['invalid_state', 'unserved_form', 'bad_request'] as $code) {
            yield '400 ' . $code => [
                static fn (): NativeGameAnswer => new NativeGameAnswer(NativeGameOutcome::Rejected, [
                    'code' => $code, 'message' => 'garde : impossible']),
                502,
                'ENGINE_FAILED',
            ];
        }
    }

    public function test_a_human_s_answer_is_not_lost_nor_written_when_the_service_fails(): void
    {
        $engine = new AskedNativeEngine();
        $game = $this->open(CyberpunkSessionMotor::Rust, 'human', 2026, $engine);
        do {
            $body = $game->advance();
        } while (null !== $body['data']['step']);
        $action = $body['data']['projection']['legalActions'][0]['id'];
        $before = $game->stored();

        foreach (['legal-actions', 'view', 'answer'] as $failing) {
            $engine->instead = static fn (NativeGameRoute $route): ?NativeGameAnswer => $failing === $route->value
                ? throw NativeEngineUnavailable::unreachable('http://engine:8080', 'refused') : null;
            self::assertSame('ENGINE_UNAVAILABLE', $game->act($action)['error']['code'], $failing);
            self::assertSame(503, $game->status());
            self::assertSame($before, $game->stored(), $failing);
        }

        $engine->instead = null;
        $game->act($action);
        self::assertSame(200, $game->status());
    }

    /**
     * The service itself, on a state put in the base that no session writes: the order of the pending effects is asked
     * and none waits. A CPU step and a human's answer both fail; neither is a refusal, and no line is recorded.
     */
    public function test_a_state_the_engine_calls_impossible_is_a_failure_and_no_refusal(): void
    {
        $game = $this->open(CyberpunkSessionMotor::Rust, 'human', 2026);
        while (null !== ($game->advance()['data']['step'] ?? null)) {
            self::assertSame(200, $game->status());
        }
        $game->replaceState(['request' => ['seat' => 0, 'kind' => 'order_effects']] + $game->state());
        $before = $game->stored();

        foreach ([$game->advance(...), static fn (): array => $game->act('order_effects:e1')] as $call) {
            $this->assertStoppedByAGuard($game, $call(), 'invalid_state', 'empty_offer');
            self::assertSame($before, $game->stored());
        }
    }

    /** The service itself, resolving the one activated line of the corpus the compiler does not read, never offered. */
    public function test_a_form_the_engine_does_not_serve_is_a_failure_and_no_refusal(): void
    {
        $game = $this->open(CyberpunkSessionMotor::Rust, 'human', 2026);
        $state = (array) json_decode((string) file_get_contents(self::RESOLVING), true, flags: JSON_THROW_ON_ERROR);
        $state['effects']['resolving']['effect']['source']['card'] = 'wired-reaver';
        $state['effects']['resolving'] = ['next' => 'effects.0', 'done' => []] + $state['effects']['resolving'];
        $game->replaceState($state);
        $before = $game->stored();

        $this->assertStoppedByAGuard($game, $game->advance(), 'unserved_form', 'node/unparsed');
        self::assertSame($before, $game->stored());
    }

    /** @param array<string, mixed> $body */
    private function assertStoppedByAGuard(CyberpunkSessionGame $game, array $body, string $code, string $guard): void
    {
        self::assertSame([502, 'ENGINE_FAILED'], [$game->status(), $body['error']['code'] ?? null]);
        self::assertArrayNotHasKey('rule', $body['error']);
        self::assertStringContainsString($code, $body['error']['message']);
        self::assertStringContainsString($guard, $body['error']['message']);
    }

    /**
     * What a client may send that names nothing the game knows is a refusal of the rules under both engines, never a
     * guard: the state is a good one.
     */
    public function test_an_unreadable_action_is_the_same_refusal_under_both_engines(): void
    {
        $answers = [];
        $stored = [];
        foreach (CyberpunkSessionMotor::cases() as $motor) {
            $game = $this->open($motor, 'human', 2026);
            $answers[$motor->value] = [];
            foreach (['mulligan', 'main_phase'] as $kind) {
                $this->playUntilAsked($game, $kind);
                foreach (self::UNREADABLE as $action) {
                    $answers[$motor->value][] = [$kind, $action, $game->act($action), $game->status()];
                }
            }
            $stored[$motor->value] = $game->stored();
        }

        self::assertSame([$answers['php'], $stored['php']], [$answers['rust'], $stored['rust']]);
        foreach ($answers['rust'] as [, $action, , $status]) {
            self::assertSame(422, $status, $action);
        }
    }

    private function playUntilAsked(CyberpunkSessionGame $game, string $kind): void
    {
        for ($calls = 0; $calls < 200; ++$calls) {
            $body = $game->advance();
            self::assertSame(200, $game->status());
            if (null !== $body['data']['step']) {
                continue;
            }
            if ($kind === $body['data']['projection']['awaiting']['kind']) {
                return;
            }
            $game->act($body['data']['projection']['legalActions'][0]['id']);
        }
        self::fail(sprintf('No `%s` was asked.', $kind));
    }

    /** A state outside `GameState.schema.json` is never stored, whatever the engine says of it. */
    public function test_a_state_outside_its_schema_is_not_written(): void
    {
        $engine = new AskedNativeEngine();
        $game = $this->open(CyberpunkSessionMotor::Rust, 'cpu', 7, $engine);
        $before = $game->stored();
        $engine->instead = static fn (NativeGameRoute $route, array $request): NativeGameAnswer => new NativeGameAnswer(
            NativeGameOutcome::Served,
            ['step' => ['step' => 'roll_for_chooser', 'rules' => ['7.5.1'], 'seat' => null], 'skipped' => [],
                'state' => ['version' => '1.15', 'payload' => ['turn' => 'one'] + $request['state']['payload']]],
        );

        $body = $game->advance();

        self::assertSame([502, 'ENGINE_FAILED'], [$game->status(), $body['error']['code']]);
        self::assertStringContainsString('turn', $body['error']['message']);
        self::assertSame($before, $game->stored());
    }

    /** ADR 0663 — a seat stored with a behaviour outside the list: the same refusal of the game under both engines. */
    public function test_an_unknown_behaviour_is_the_same_refusal_under_both_engines(): void
    {
        $errors = [];
        foreach (CyberpunkSessionMotor::cases() as $motor) {
            $game = $this->open($motor, 'cpu', 7);
            while ('first_or_second' !== ($game->advance()['data']['projection']['awaiting']['kind'] ?? null)) {
                self::assertSame(200, $game->status());
            }
            $game->renameBehaviour(0, 'nobody');
            $game->renameBehaviour(1, 'nobody');
            $errors[$motor->value] = $game->advance()['error'];
            self::assertSame(422, $game->status());
        }

        self::assertSame($errors['php'], $errors['rust']);
        self::assertSame(['unknown_behaviour', 'ADR 0663'], [$errors['rust']['code'], $errors['rust']['rule']]);
        self::assertMatchesRegularExpression('/^The CPU at seat [01]: Unknown CPU behaviour "nobody"/', $errors['rust']['message']);
    }
}
