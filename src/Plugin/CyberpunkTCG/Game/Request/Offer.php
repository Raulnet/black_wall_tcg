<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request;

/**
 * What the engine says at a state at rest: THE request, the seat that answers it, and the COMPLETE list of its legal
 * actions.
 *
 * <a id="l-ordre"></a>
 * **The order is the byte order of the identifiers** (`strcmp`), never a preference (ADR 0065): the same state returns
 * the same list in the same order, and a seeded policy draws from it reproducibly. A declining answer is not moved to
 * the end.
 *
 * <a id="l-ordre-servi"></a>
 * **An effect request (`RequestKind::isEffect()`, fiche 1.8) keeps the order its rules serve**, never sorted:
 * that order is written by the engine, each request saying its own and its reason (`Effect\EffectOffer`), and
 * `baseline` takes the first (ADR 0698). Its offer also says what it is about, `$ask` ([`EffectAsk`](Effect/EffectAsk.php)): which
 * effect of which card, the place asked, the specific rule.
 *
 * <a id="ce-qu-une-offre-refuse"></a>
 * An offer is refused when it is empty (a request nobody can answer blocks the game), when two actions share an
 * identifier, or when an action answers another request than the one open.
 *
 * Not part of the state: an offer is recomputed from the state on every read (`LegalActions::offer()`), never stored.
 *
 * <a id="le-refus"></a>
 * **A refusal says why** (`cp-anim-kit.html`, B9: « Il manque 2 €$ … Un coût se paie en entier. 11.1.2 »): an offer of
 * the turn carries the reading of its rules (`$refusal`), which names, for an action it does not offer, the first
 * condition that fails and its rule. Without one — the two requests of the setup — or for an identifier that names no
 * action of this request, the refusal cites the rule of the request.
 */
final readonly class Offer
{
    /** @var list<LegalAction> */
    public array $actions;

    /** @var (\Closure(LegalAction): ?ActionVerdict)|null */
    private ?\Closure $refusal;

    /** Whether the actions keep the order served — an effect request — rather than the byte order. */
    public bool $served;

    /**
     * @param list<LegalAction>                           $actions
     * @param (\Closure(LegalAction): ?ActionVerdict)|null $refusal why an action of this request is not offered
     */
    public function __construct(
        public PendingRequest $request,
        array $actions,
        ?\Closure $refusal = null,
        public ?Effect\EffectAsk $ask = null,
    ) {
        $this->refusal = $refusal;
        $this->served = $request->kind->isEffect();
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
            throw new \LogicException(sprintf('The `%s` request offers no action.', $request->kind->value));
        }
        if (!$this->served) {
            ksort($byId, SORT_STRING);
        }
        $this->actions = array_values($byId);
    }

    /**
     * Accepted only when the seat is the one asked and the identifier is in the offer — the only definition of legal.
     * A refusal cites the rule of the request open: 7.5.2 gives the choice to the player chosen, 7.9.2 to the player
     * going first before the second.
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

        $action = LegalAction::parse($actionId);
        if (null !== $action && null !== $this->refusal && $action->kind->request() === $this->request->kind) {
            $verdict = ($this->refusal)($action);
            if (null !== $verdict) {
                return $verdict;
            }
        }

        return ActionVerdict::refuse($rule, sprintf(
            '"%s" is not a legal action of the `%s` request.',
            $actionId,
            $this->request->kind->value,
        ));
    }

    /** The one legal action when the request admits no other — the seat is asked, nothing is chosen; else null. */
    public function single(): ?LegalAction
    {
        return 1 === count($this->actions) ? $this->actions[0] : null;
    }

    /**
     * The shape served to the seat that answers; what the other seat sees is the projection (fiche 4.3).
     *
     * The request of an effect also carries `effect`, [what it is about](Effect/EffectAsk.php) (`null` for
     * `order_effects`, whose actions name the effects).
     *
     * @return array{request: array<string, mixed>, legalActions: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        $request = [
            'seat' => $this->request->seat,
            'kind' => $this->request->kind->value,
            'label' => $this->request->kind->label(),
            'rule' => $this->request->kind->rule(),
        ];
        if ($this->served) {
            $request['effect'] = $this->ask?->toArray();
        }

        return [
            'request' => $request,
            'legalActions' => array_map(static fn (LegalAction $action): array => $action->toArray(), $this->actions),
        ];
    }
}
