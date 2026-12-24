<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Simulation\Native\NativeGameOutcome;
use App\Core\Simulation\Native\NativeGameRoute;

/**
 * What a session reads of the Rust engine — cyberpunk E12/4.2: the [view](../../document/engine/http.md#view) of a seat,
 * the [step](../../document/engine/http.md#step) of a rank, a window of the
 * [journal](../../document/engine/http.md#journal) and a [concession](../../document/engine/http.md#concede). A step taken
 * again draws: a game with a seed from its state, a game without one from its declaration, sent with it.
 */
final readonly class CyberpunkRustReader
{
    public function __construct(private CyberpunkRustCall $call, private CyberpunkSessionDeclarations $declarations)
    {
    }

    /** @return array<string, mixed> the state as the seat sees it, whole for no seat */
    public function view(CyberpunkStatePayload $state, ?int $seat): array
    {
        return $this->ask(NativeGameRoute::View, ['state' => $state->toArray(), 'seat' => $seat, 'action' => null]);
    }

    /**
     * @param array<string, mixed> $by what wrote the rank: `imposed`, `answer` or `concession`
     *
     * @return array<string, mixed>|null `null` when the step taken again does not leave the state of the rank
     */
    public function step(
        GameSession $session,
        CyberpunkStatePayload $before,
        CyberpunkStatePayload $after,
        ?int $seat,
        array $by,
    ): ?array {
        return $this->ask(NativeGameRoute::Step, [
            'before' => $before->toArray(),
            'after' => $after->toArray(),
            'declared' => $this->declared($session),
            'seat' => $seat,
            'by' => $by,
        ])['step'];
    }

    /**
     * @param array<int, CyberpunkStatePayload> $states by rank, those the lines and the steps asked are read against
     * @param list<array<string, mixed>>        $rows
     * @param list<int>                         $steps
     *
     * @return array{rows: list<array<string, mixed>>, steps: list<array<string, mixed>>}
     */
    public function journal(GameSession $session, array $states, array $rows, array $steps, ?int $seat): array
    {
        $sent = [];
        foreach ($states as $sequence => $state) {
            $sent[] = ['sequence' => $sequence, 'state' => $state->toArray()];
        }
        $served = $this->ask(NativeGameRoute::Journal, [
            'states' => $sent,
            'rows' => $rows,
            'steps' => $steps,
            'declared' => $this->declared($session),
            'seat' => $seat,
        ]);

        return ['rows' => $served['rows'], 'steps' => $served['steps']];
    }

    /** @return CyberpunkStatePayload|string the state conceded, or the rule of the end when the game is over already */
    public function concede(CyberpunkStatePayload $state, int $seat): CyberpunkStatePayload|string
    {
        $answer = $this->call->ask(NativeGameRoute::Concede, ['state' => $state->toArray(), 'seat' => $seat]);

        return NativeGameOutcome::Refused === $answer->outcome
            ? (string) $answer->payload['rule']
            : $this->call->state(CyberpunkRustCall::served(NativeGameRoute::Concede, $answer));
    }

    /** @return array<string, mixed>|null */
    private function declared(GameSession $session): ?array
    {
        return null !== $session->getRngSeed() ? null : $this->declarations->declarationOf($session)?->toArray();
    }

    /**
     * @param array<string, mixed> $request
     *
     * @return array<string, mixed>
     */
    private function ask(NativeGameRoute $route, array $request): array
    {
        return CyberpunkRustCall::served($route, $this->call->ask($route, $request));
    }
}
