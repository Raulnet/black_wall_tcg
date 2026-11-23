<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Battle\DamageReplacements;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\CostApplier;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPart;
use App\Plugin\OnePieceCardGame\Game\Cost\CostStage;
use App\Plugin\OnePieceCardGame\Game\Cost\OncePerTurn;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Request\Arrangement;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\Battle;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;

/**
 * 8.4.4, 8.1.2 — the answer to an effect that asks: the fact `respond_to_effect` writes the choice INTO the
 * resolution in progress, and the next step of `ResolveEffects` goes on from there. Nothing else changes: the
 * instruction applies at the next step, « juste avant l'application » being right after the choice (4.8.1).
 *
 * - to a `target` request: the cards chosen (`Fact::$cards`), checked against what the selector allows now (`Pick`);
 * - to a `choice` request (« vous pouvez »): the option `apply` or `decline`, no card;
 * - to the `choice` of an alternative (8.4.4, `Alternative`): the option `o{n}`, the n-th branch, no card;
 * - to the `choice` of a value (« Choose a cost », `ChosenValues`): the option `v{n}`, the number announced, no card;
 * - to the `choice` of a cost awaiting (8.3.1.4, `Cost/CostStage`): `apply` with the payment, or `decline`;
 * - to the `choice` of a K.O. awaiting its replacement (8.1.3.4), and to the `target` requests of a replacement being
 *   applied (the cards it places, then their order): handed to `ReplacementAnswer`.
 * - to the `choice` of a damage a replacement may replace (8.1.3.4, the battle at `asked`): handed to
 *   `Battle/DamageReplacements`.
 *
 * It refuses (`\DomainException`, with the rule) a seat that is not asked, an answer of the other request, a choice
 * the selector does not allow.
 */
#[Draft]
final readonly class EffectAnswerApplier implements FactApplier
{
    public const string APPLY = 'apply';
    public const string DECLINE = 'decline';

    public function __construct(
        private ResolvingEffects $effects,
        private CostStage $costs,
        private CostApplier $applier,
        private Verbs $verbs,
        private ReplacementAnswer $replacement,
        private ?DamageReplacements $damages = null,
        private ?ZoneEvents $zones = null,
    ) {
    }

    public function kinds(): array
    {
        return [FactKind::RespondToEffect];
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        $pending = $state->pending;
        if (null === $pending || $fact->seat !== $pending->seat
            || !in_array($pending->kind, [RequestKind::Target, RequestKind::Choice], true)) {
            throw new \DomainException(sprintf('Seat %d is asked no effect\'s question (8.4.4).', $fact->seat));
        }
        if (RequestKind::Choice === $pending->kind && Battle::ASKED === $state->battle?->replacement
            && null !== $this->damages) {
            $answered = $this->damages->answered($state, $fact); // ZoneEvents: a damage replaced, by the seat

            return $this->zones?->opened($state, $answered, $fact->seat) ?? $answered;
        }
        $knockOut = $state->resolution->knockOut;
        if (null !== $knockOut && (RequestKind::Choice === $pending->kind || null !== $knockOut->applying)) {
            $answered = $this->replacement->answered($state, $fact, $knockOut);
            $causes = array_fill_keys([$knockOut->card, ...$knockOut->then], $knockOut->byEffectOf);

            return $this->zones?->opened($state, $answered, $fact->seat, null, $causes) ?? $answered;
        }
        $current = $this->effects->current($state);
        $cost = RequestKind::Choice === $pending->kind ? $this->costs->awaiting($state) : null;
        if (null !== $cost) {
            return $this->settled($state, $fact, $cost);
        }
        $instruction = $this->effects->instruction($current)
            ?? throw new \LogicException('An effect that asks stands at one of its instructions.');
        if (RequestKind::Choice === $pending->kind && ChosenValues::awaiting($current, $instruction)) {
            $current = ChosenValues::announced($current, $instruction, $fact); // the number, 0 to 10 (ADR 0327)
        } elseif (RequestKind::Choice === $pending->kind && Destinations::awaiting($current, $instruction)) {
            $current = Destinations::decided($current, $instruction, $fact); // Destinations#destination-alternative
        } elseif (RequestKind::Choice === $pending->kind && Alternative::awaiting($current, $instruction)) {
            $current = self::branch($current, $instruction, $fact);
        } elseif (RequestKind::Choice === $pending->kind) {
            if ([] !== $fact->cards || !in_array($fact->option, [self::APPLY, self::DECLINE], true)) {
                throw new \DomainException('« Vous pouvez » is answered by applying or declining (8.1.2).');
            }
            $current = $current->deciding((string) $instruction->id(), self::APPLY === $fact->option);
        } else {
            $current = $this->designated($state, $current, $instruction, $fact);
        }

        return StateResolution::replaced($state->withPending(null), $state->resolution->resolving($current));
    }

    /**
     * 8.4.4, 4.8.1 — what the effect designates, checked by the selector's own reading (`Pick::allows()`); a choice
     * where each card goes to the top or the bottom of a deck also carries how many go to the top (`top{k}`, ADR 0277),
     * kept beside the designation (`Search::TOP`).
     */
    private function designated(
        GameState $state,
        ResolvingEffect $current,
        Node $instruction,
        Fact $fact,
    ): ResolvingEffect {
        $pick = $this->verbs->pick($state, $current, $instruction);
        $top = Arrangement::top($fact->option);
        $placed = $pick->sides ? null !== $top && $top <= count($fact->cards) : null === $fact->option;
        if (!$placed || !$pick->allows($fact->cards)) {
            throw new \DomainException(sprintf(
                'The effect cannot designate [%s] (8.4.4.1, 4.8.1).',
                implode(', ', $fact->cards),
            ));
        }
        $asked = (string) Verbs::asked($state, $current, $instruction);
        $current = Verbs::designating($state, $current, $instruction, $asked, $fact->cards);

        return null === $top
            ? $current
            : $current->designating($asked . Search::TOP, array_slice($fact->cards, 0, $top));
    }

    /** 8.4.4 — the branch `o{n}` of the alternative the resolution stands at, chosen: its first instruction decided. */
    private static function branch(ResolvingEffect $current, Node $alternative, Fact $fact): ResolvingEffect
    {
        $branches = Alternative::branches($alternative);
        $index = 1 === preg_match('/^o(\d+)$/', (string) $fact->option, $match) ? (int) $match[1] : -1;
        $first = $branches[$index][0] ?? null;
        if ([] !== $fact->cards || null === $first) {
            throw new \DomainException('An alternative is answered by one of its branches (8.4.4).');
        }

        return $current->deciding((string) $first->id(), true);
    }

    /**
     * 8.3.1.4 — the cost awaiting before the first instruction, paid (`apply`, the payment the fact carries, applied by
     * `Cost/CostApplier`: the effect is executed) or declined (`decline`, nothing paid: the effect is not activated).
     *
     * The optional action of a declared window (ADR 0257) is settled the same way, with nothing to pay: declined, not
     * activated by 8.1.2 and its `[Once Per Turn]` not retained; done, retained and executed.
     *
     * @param array{card: string, effect: CompiledEffect, parts: list<CostPart>, key: string, declined: string} $cost
     */
    private function settled(GameState $state, Fact $fact, array $cost): GameState
    {
        $current = $this->effects->current($state);
        $id = $cost['key'];
        if ([] !== $fact->cards || !in_array($fact->option, [self::APPLY, self::DECLINE], true)
            || (self::DECLINE === $fact->option && !$fact->payment->isNone())) {
            throw new \DomainException('A cost is answered by paying or declining it (8.3.1.4).');
        }
        if (self::DECLINE === $fact->option) {
            $resolution = $state->resolution->resolving(null)
                ->noting(EffectOutcome::notActivated($current->effect, $cost['declined']));

            return StateResolution::replaced($state->withPending(null), $resolution);
        }
        $paid = OncePerTurn::activated($state, $cost['card'], $cost['effect']->node); // 10.2.13.5, then the cost:
        $paid = $this->applier->pay($paid, $fact->seat, $cost['card'], $cost['parts'], $fact->payment); // 10.2.13.4
        $resolution = $paid->resolution->resolving($current->deciding($id, true))
            ->noting(EffectOutcome::executed($current->effect));

        return StateResolution::replaced($paid->withPending(null), $resolution);
    }
}
