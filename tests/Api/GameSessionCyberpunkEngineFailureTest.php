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

    /** @return iterable<string, array{\Closure, int, string}> */
    public static function failures(): iterable
    {
        yield 'no answer' => [
            static fn (): never => throw NativeEngineUnavailable::unreachable('http://engine:8080', 'refused'),
            503,
            'ENGINE_UNAVAILABLE',
        ];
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
        yield '400' => [
            static fn (): NativeGameAnswer => new NativeGameAnswer(NativeGameOutcome::Rejected, [
                'code' => 'invalid_state', 'message' => 'garde : impossible']),
            502,
            'ENGINE_FAILED',
        ];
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
