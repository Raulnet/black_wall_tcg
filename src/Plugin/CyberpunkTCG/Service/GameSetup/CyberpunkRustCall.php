<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Contract\NativeGameEngineInterface;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Simulation\Native\NativeGameAnswer;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\Native\NativeGameOutcome;
use App\Core\Simulation\Native\NativeGameRoute;
use App\Plugin\CyberpunkTCG\Schema\GameStateSchema;

/**
 * One request of a session to the Rust engine, whichever it is — cyberpunk E12/4.2: what [plays](CyberpunkRustEngine.php)
 * and what [reads](CyberpunkRustReader.php) share. An answer that is neither served nor a refusal of the game is a
 * failure of the engine (`502 ENGINE_FAILED`), `invalid_state` and `unserved_form` included: on a state the session
 * wrote, they are a defect, never a refusal shown to a player.
 */
final readonly class CyberpunkRustCall
{
    public function __construct(private NativeGameEngineInterface $engine, private GameStateSchema $schema)
    {
    }

    /**
     * @param array<string, mixed> $request
     *
     * @throws SessionActionRefusedException a stored state the engine does not read
     */
    public function ask(NativeGameRoute $route, array $request): NativeGameAnswer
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

    /** @return array<string, mixed> the result of an answer served */
    public static function served(NativeGameRoute $route, NativeGameAnswer $answer): array
    {
        if (NativeGameOutcome::Served !== $answer->outcome) {
            throw new NativeGameEngineFailed(sprintf(
                'The Rust engine did not serve `%s` (%s): %s',
                $route->value,
                $answer->payload['code'] ?? $answer->outcome->value,
                rtrim((string) ($answer->payload['message'] ?? ''), '.') . '.',
            ));
        }

        return $answer->payload;
    }

    /** @param array<string, mixed> $result a result carrying a state, held to its contract before anything is written */
    public function state(array $result): CyberpunkStatePayload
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
