<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Exception\SessionSetupRefusedException;
use App\Core\Simulation\Native\NativeGameAnswer;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\Native\NativeGameOutcome;
use App\Core\Simulation\Native\NativeGameRoute;
use App\Plugin\CyberpunkTCG\Native\CyberpunkSearchSettings;

/**
 * The Rust engine as a session asks it — cyberpunk E12/4.1: one method per question, over the routes of
 * `document/engine/http.md`, a state in and the next one out.
 *
 * <a id="declaree"></a>
 * **`$declared` is the declaration of a game without a seed** (E12/4.4), whole at each question that draws or decides, and
 * `null` for a game with one. What the route refuses of it is `400 bad_request` with a sentence whose
 * first words say which refusal of the session it is (`undeclared`, `declaration_refused`).
 *
 * <a id="valide"></a>
 * **A state is held to its JSON schema before anyone stores it**: a payload outside the
 * schema, or of another version than the schema's, is a failure of the engine.
 *
 * <a id="ce-qui-leve"></a>
 * **A refusal of the game is returned or thrown as the session's own refusal; everything else throws a failure**
 * (`NativeGameEngineUnavailable`, `NativeGameEngineFailed`), never a `422`. A caller asks every question of a move
 * before it writes anything, so a failure leaves the session where it was. What a session reads is asked by
 * [`CyberpunkRustReader`](CyberpunkRustReader.php): after a rank was written, a reading that fails loses nothing, the rank
 * is there and the next reading serves it (E12/4.2).
 *
 * <a id="les-gardes"></a>
 * **A guard of the engine is a failure, not a refusal** (`400 invalid_state`, `400 unserved_form`, E12/3.3): the state it
 * stops on is one the session wrote, so no seat did anything a rule forbids, and no line is recorded. The engine serves
 * every route of Cyberpunk; the `501` of the common contract is read as a failure too, and met by no session.
 *
 * @phpstan-type Score array{score: int, decisive: null, wins: int, draws: int, losses: int}
 * @phpstan-type Decision array{actionId: string, decidedBy: string, scores?: array<string, Score>}
 */
final readonly class CyberpunkRustEngine
{
    /** The rule a refused declaration cites. */
    private const string DECLARED_RULE = 'ADR 0665';

    /** The rule a search without a budget cites. */
    private const string BUDGET_RULE = 'ADR 0913';

    public function __construct(private CyberpunkRustCall $call, private CyberpunkSearchSettings $search)
    {
    }

    /**
     * The origin of a game (ADR 0669), with a seed or declared.
     *
     * @param array{0: array{name: string, list: string}, 1: array{name: string, list: string}} $decks
     * @param array<string, mixed>|null $declared
     *
     * @throws SessionSetupRefusedException a deck outside 7.3 (one rule, the engine's sentence), or a declaration refused
     */
    public function origin(array $decks, ?int $seed, ?array $declared = null): CyberpunkStatePayload
    {
        try {
            $answer = $this->ask(NativeGameRoute::Origin, ['decks' => $decks, 'seed' => $seed, 'declared' => $declared]);
        } catch (SessionActionRefusedException $refused) {
            throw new SessionSetupRefusedException($refused->getMessage(), self::DECLARED_RULE);
        }
        if (NativeGameOutcome::Refused === $answer->outcome) {
            throw new SessionSetupRefusedException(
                (string) $answer->payload['message'],
                (string) ($answer->payload['rule'] ?? '7.3'),
            );
        }

        return $this->call->state(CyberpunkRustCall::served(NativeGameRoute::Origin, $answer));
    }

    /**
     * @param array<string, mixed>|null $declared
     *
     * @return array{0: array<string, mixed>, 1: CyberpunkStatePayload}|null the step taken and its state; `null` at rest
     */
    public function advance(CyberpunkStatePayload $state, ?array $declared): ?array
    {
        $result = CyberpunkRustCall::served(NativeGameRoute::Advance, $this->ask(
            NativeGameRoute::Advance,
            ['state' => $state->toArray(), 'declared' => $declared],
        ));

        return null === $result['step'] ? null : [$result['step'], $this->call->state($result)];
    }

    /** @return array{request: array<string, mixed>, legalActions: list<array<string, mixed>>}|null the request open */
    public function offer(CyberpunkStatePayload $state): ?array
    {
        return CyberpunkRustCall::served(NativeGameRoute::LegalActions, $this->call->ask(
            NativeGameRoute::LegalActions,
            ['state' => $state->toArray()],
        ))['offer'];
    }

    /**
     * What a CPU seat of a game with a seed answers; `scores`, one per action offered, when it searched. The settings of a
     * search are the ones the service applies at this moment.
     *
     * @return Decision
     *
     * @throws SessionActionRefusedException a behaviour outside the plugin's list, or one that searches without a budget
     */
    public function decide(CyberpunkStatePayload $state, int $seat, string $behaviour): array
    {
        $searches = CyberpunkCpuBehaviour::Mcts->value === $behaviour;
        $answer = $this->call->ask(NativeGameRoute::Decide, [
            'state' => $state->toArray(),
            'declared' => null,
            'seat' => $seat,
            'behaviour' => $behaviour,
            'answered' => null,
            ...($searches ? ['search' => $this->budget($seat)] : []),
        ]);
        // The route answers `400 bad_request`: that an unknown behaviour is a refusal of the game is the session's (ADR 0663).
        $rejected = NativeGameOutcome::Rejected === $answer->outcome && 'bad_request' === $answer->payload['code'];
        if ($rejected && null === CyberpunkCpuBehaviour::tryFrom($behaviour)) {
            throw new SessionActionRefusedException(
                sprintf('The CPU at seat %d: %s', $seat, (string) $answer->payload['message']),
                'ADR 0663',
                CyberpunkRefusal::UnknownBehaviour->value,
            );
        }

        return CyberpunkRustCall::served(NativeGameRoute::Decide, $answer)['decision']
            ?? throw new NativeGameEngineFailed('The Rust engine decided nothing for a game with a seed.');
    }

    /**
     * @return array{playouts: int, exploration: float}
     *
     * @throws SessionActionRefusedException the seat was accepted with a budget, and the machine retains none any more
     */
    private function budget(int $seat): array
    {
        return $this->search->board() ?? throw new SessionActionRefusedException(
            sprintf('The CPU at seat %d: %s', $seat, CyberpunkSessionSetup::NO_BUDGET),
            self::BUDGET_RULE,
            CyberpunkRefusal::NoSearchBudget->value,
        );
    }

    /**
     * What the declaration makes a CPU seat answer, `$answered` the answers it has given since the declaration begins.
     *
     * @param array<string, mixed> $declared
     *
     * @return array{actionId: string, decidedBy: string}|null `null` past what is declared for this seat
     */
    public function declared(CyberpunkStatePayload $state, int $seat, array $declared, int $answered): ?array
    {
        return CyberpunkRustCall::served(NativeGameRoute::Decide, $this->ask(NativeGameRoute::Decide, [
            'state' => $state->toArray(),
            'declared' => $declared,
            'seat' => $seat,
            'behaviour' => null,
            'answered' => $answered,
        ]))['decision'];
    }

    /** @param array<string, mixed>|null $declared */
    public function answer(
        CyberpunkStatePayload $state,
        int $seat,
        string $actionId,
        ?array $declared,
    ): CyberpunkRustAnswered {
        $answer = $this->ask(NativeGameRoute::Answer, [
            'state' => $state->toArray(),
            'declared' => $declared,
            'seat' => $seat,
            'action' => $actionId,
        ]);
        if (NativeGameOutcome::Refused === $answer->outcome) {
            return CyberpunkRustAnswered::refused(
                (string) $answer->payload['rule'],
                (string) $answer->payload['message'],
            );
        }
        $result = CyberpunkRustCall::served(NativeGameRoute::Answer, $answer);

        return CyberpunkRustAnswered::accepted($result['fact'], $this->call->state($result));
    }

    /**
     * What the seat's view says of the action it sends: its identifier with the cards named by their place read back to
     * identities, and the end of the game with its rule, `null` while it goes on.
     *
     * @return array{action: string, result: array{winner: int|null, cause: string, rule: string}|null}
     */
    public function sent(CyberpunkStatePayload $state, int $seat, string $actionId): array
    {
        $view = CyberpunkRustCall::served(NativeGameRoute::View, $this->call->ask(
            NativeGameRoute::View,
            ['state' => $state->toArray(), 'seat' => $seat, 'action' => $actionId],
        ));

        return ['action' => $view['action'], 'result' => $view['result']];
    }

    /**
     * @param array<string, mixed> $request
     *
     * @throws SessionActionRefusedException a stored state the engine does not read, or [a declaration](#declaree) that
     *                                       does not give the draw asked, or that is refused
     */
    private function ask(NativeGameRoute $route, array $request): NativeGameAnswer
    {
        $answer = $this->call->ask($route, $request);
        $message = (string) ($answer->payload['message'] ?? '');
        $code = null === ($request['declared'] ?? null) ? null : self::declarationRefusal($answer, $message);
        if (null !== $code) {
            throw new SessionActionRefusedException($message, self::DECLARED_RULE, $code->value);
        }

        return $answer;
    }

    /** `UndeclaredDraw` and `RefusedDraw` name their draw first, `DeclarationRefused` its key. */
    private static function declarationRefusal(NativeGameAnswer $answer, string $message): ?CyberpunkRefusal
    {
        return match (true) {
            NativeGameOutcome::Rejected !== $answer->outcome || 'bad_request' !== $answer->payload['code'] => null,
            1 === preg_match('/^Draw \d+ of [a-z]+\d?: /', $message) => CyberpunkRefusal::Undeclared,
            str_starts_with($message, 'Declaration refused at "') => CyberpunkRefusal::DeclarationRefused,
            default => null,
        };
    }
}
