<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;

/**
 * What the engine says at a state at rest: THE request, the seat that answers it, and the COMPLETE list of its legal
 * actions.
 *
 * <a id="l-ordre"></a>
 * **The order is the byte order of the identifiers** (`strcmp`), never a preference (ADR 0065): the same state returns
 * the same list in the same order, whatever the order its sources were asked in, and a seeded policy draws from it
 * reproducibly. A declining answer is NOT moved to the end: a policy that takes the first action is a policy, and a
 * bad one, not a reason to order the offer.
 *
 * <a id="ce-qu-une-offre-refuse"></a>
 * An offer is refused when it is empty (a request nobody can answer blocks the game), when two actions share an
 * identifier, or when an action answers another request than the one pending.
 */
#[Draft]
final readonly class Offer
{
    /** @var list<LegalAction> */
    public array $actions;

    /** @param list<LegalAction> $actions */
    public function __construct(
        public PendingRequest $request,
        array $actions,
    ) {
        $byId = [];
        foreach ($actions as $action) {
            if ($action->kind->request() !== $request->kind) {
                throw new \LogicException(sprintf(
                    'The action "%s" answers a `%s` request, not `%s`.',
                    $action->id,
                    $action->kind->request()->value,
                    $request->kind->value,
                ));
            }
            if (isset($byId[$action->id])) {
                throw new \LogicException(sprintf('The action "%s" is offered twice.', $action->id));
            }
            $byId[$action->id] = $action;
        }
        if ([] === $byId) {
            throw new \LogicException(sprintf(
                'The `%s` request offers no action: nobody could answer it.',
                $request->kind->value,
            ));
        }
        ksort($byId, SORT_STRING);
        $this->actions = array_values($byId);
    }

    /**
     * Accepted only when the seat is the one asked and the identifier is in the offer — the only definition of legal.
     * The rule of a refusal is the rule of the request pending: an offer knows what it offers, not why it left out
     * a given gesture.
     */
    public function judge(int $seat, string $actionId): ActionVerdict
    {
        $rule = $this->request->kind->rule();
        if ($seat !== $this->request->seat) {
            return ActionVerdict::refuse($rule, sprintf(
                'Seat %d is not asked: the `%s` request waits for seat %d.',
                $seat,
                $this->request->kind->value,
                $this->request->seat,
            ));
        }
        foreach ($this->actions as $action) {
            if ($action->id === $actionId) {
                return ActionVerdict::accept($action);
            }
        }

        return ActionVerdict::refuse($rule, sprintf(
            '"%s" is not a legal action of the `%s` request.',
            $actionId,
            $this->request->kind->value,
        ));
    }

    /**
     * The shape served to the seat that answers — the projection for the other seat is E6's (it is served `none`).
     *
     * @return array{awaiting: array<string, mixed>, legalActions: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'awaiting' => $this->request->toArray(),
            'legalActions' => array_map(static fn (LegalAction $action): array => $action->toArray(), $this->actions),
        ];
    }
}
