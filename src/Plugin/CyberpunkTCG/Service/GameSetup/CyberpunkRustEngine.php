<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Contract\NativeGameEngineInterface;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Exception\SessionSetupRefusedException;
use App\Core\Simulation\Native\NativeGameAnswer;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\Native\NativeGameOutcome;
use App\Core\Simulation\Native\NativeGameRoute;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Schema\GameStateSchema;

/**
 * The Rust engine as a session with a seed asks it — cyberpunk E12/4.1: one method per question, over the routes of
 * `document/engine/http.md`, a state in and the next one out.
 *
 * <a id="valide"></a>
 * **A state is held to its JSON schema before anyone stores it**, without building a `GameState`: a payload outside the
 * schema, or of another version than the schema's, is a failure of the engine.
 *
 * <a id="ce-qui-leve"></a>
 * **A refusal of the game is returned or thrown as the session's own refusal; everything else throws a failure**
 * (`NativeGameEngineUnavailable`, `NativeGameEngineFailed`), never a `422`. A caller asks every question of a move
 * before it writes anything, so a failure leaves the session where it was.
 *
 * <a id="les-gardes"></a>
 * **A guard of the engine is a failure, not a refusal** (`400 invalid_state`, `400 unserved_form`, E12/3.3): the state it
 * stops on is one the session wrote, so no seat did anything a rule forbids, and no line is recorded. The engine serves
 * every route of Cyberpunk; the `501` of the common contract is read as a failure too, and met by no session.
 */
final readonly class CyberpunkRustEngine
{
    public function __construct(private NativeGameEngineInterface $engine, private GameStateSchema $schema)
    {
    }

    /**
     * The origin of a game with a seed (ADR 0669).
     *
     * @param array{0: array{name: string, list: string}, 1: array{name: string, list: string}} $decks
     *
     * @throws SessionSetupRefusedException a deck outside 7.3: one rule, the engine's sentence
     */
    public function origin(array $decks, int $seed): CyberpunkStatePayload
    {
        $answer = $this->ask(NativeGameRoute::Origin, ['decks' => $decks, 'seed' => $seed, 'declared' => null]);
        if (NativeGameOutcome::Refused === $answer->outcome) {
            throw new SessionSetupRefusedException(
                (string) $answer->payload['message'],
                (string) ($answer->payload['rule'] ?? '7.3'),
            );
        }

        return $this->state(self::served(NativeGameRoute::Origin, $answer));
    }

    /** @return array{0: array<string, mixed>, 1: CyberpunkStatePayload}|null the step taken and its state; `null` at rest */
    public function advance(CyberpunkStatePayload $state): ?array
    {
        $result = self::served(NativeGameRoute::Advance, $this->ask(
            NativeGameRoute::Advance,
            ['state' => $state->toArray(), 'declared' => null],
        ));

        return null === $result['step'] ? null : [$result['step'], $this->state($result)];
    }

    /** @return array{request: array<string, mixed>, legalActions: list<array<string, mixed>>}|null the request open */
    public function offer(CyberpunkStatePayload $state): ?array
    {
        return self::served(NativeGameRoute::LegalActions, $this->ask(
            NativeGameRoute::LegalActions,
            ['state' => $state->toArray()],
        ))['offer'];
    }

    /**
     * What a CPU seat answers.
     *
     * @return array{actionId: string, decidedBy: string}
     *
     * @throws SessionActionRefusedException a behaviour outside the plugin's list
     */
    public function decide(CyberpunkStatePayload $state, int $seat, string $behaviour): array
    {
        $answer = $this->ask(NativeGameRoute::Decide, [
            'state' => $state->toArray(),
            'declared' => null,
            'seat' => $seat,
            'behaviour' => $behaviour,
            'answered' => null,
        ]);
        // The route answers `400 bad_request`: that an unknown behaviour is a refusal of the game is the session's (ADR 0663).
        $rejected = NativeGameOutcome::Rejected === $answer->outcome && 'bad_request' === $answer->payload['code'];
        if ($rejected && null === CpuBehaviour::tryFrom($behaviour)) {
            throw new SessionActionRefusedException(
                sprintf('The CPU at seat %d: %s', $seat, (string) $answer->payload['message']),
                'ADR 0663',
                CyberpunkRefusal::UnknownBehaviour->value,
            );
        }

        return self::served(NativeGameRoute::Decide, $answer)['decision']
            ?? throw new NativeGameEngineFailed('The Rust engine decided nothing for a game with a seed.');
    }

    public function answer(CyberpunkStatePayload $state, int $seat, string $actionId): CyberpunkRustAnswered
    {
        $answer = $this->ask(NativeGameRoute::Answer, [
            'state' => $state->toArray(),
            'declared' => null,
            'seat' => $seat,
            'action' => $actionId,
        ]);
        if (NativeGameOutcome::Refused === $answer->outcome) {
            return CyberpunkRustAnswered::refused(
                (string) $answer->payload['rule'],
                (string) $answer->payload['message'],
            );
        }
        $result = self::served(NativeGameRoute::Answer, $answer);

        return CyberpunkRustAnswered::accepted($result['fact'], $this->state($result));
    }

    /**
     * What the seat's view says of the action it sends: its identifier with the cards named by their place read back to
     * identities, and the end of the game with its rule, `null` while it goes on.
     *
     * @return array{action: string, result: array{winner: int|null, cause: string, rule: string}|null}
     */
    public function sent(CyberpunkStatePayload $state, int $seat, string $actionId): array
    {
        $view = self::served(NativeGameRoute::View, $this->ask(
            NativeGameRoute::View,
            ['state' => $state->toArray(), 'seat' => $seat, 'action' => $actionId],
        ));

        return ['action' => $view['action'], 'result' => $view['result']];
    }

    /**
     * @param array<string, mixed> $request
     *
     * @throws SessionActionRefusedException a stored state the engine does not read
     */
    private function ask(NativeGameRoute $route, array $request): NativeGameAnswer
    {
        $answer = $this->engine->ask($route, $request);
        if (NativeGameOutcome::Rejected === $answer->outcome && 'unreadable_state' === $answer->payload['code']) {
            throw new SessionActionRefusedException(
                (string) $answer->payload['message'],
                'ADR 0662',
                CyberpunkRefusal::UnreadableState->value,
            );
        }

        return $answer;
    }

    /** @return array<string, mixed> */
    private static function served(NativeGameRoute $route, NativeGameAnswer $answer): array
    {
        if (NativeGameOutcome::Served !== $answer->outcome) {
            throw new NativeGameEngineFailed(sprintf(
                'The Rust engine did not serve `%s` (%s): %s Nothing was written.',
                $route->value,
                $answer->payload['code'] ?? $answer->outcome->value,
                rtrim((string) ($answer->payload['message'] ?? ''), '.') . '.',
            ));
        }

        return $answer->payload;
    }

    /** @param array<string, mixed> $result */
    private function state(array $result): CyberpunkStatePayload
    {
        $state = new CyberpunkStatePayload((string) $result['state']['version'], $result['state']['payload']);
        $violations = array_map(
            static fn (array $violation): string => $violation['path'] . ': ' . $violation['message'],
            $this->schema->violations($state->payload),
        );
        if (GameStateSchema::version() !== $state->version) {
            array_unshift($violations, sprintf('version %s, not %s', $state->version, GameStateSchema::version()));
        }
        if ([] !== $violations) {
            throw new NativeGameEngineFailed(
                'The Rust engine returned a state outside its contract, nothing was written: ' . implode('; ', $violations),
            );
        }

        return $state;
    }
}
