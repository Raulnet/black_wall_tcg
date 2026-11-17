<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;

/**
 * 8.4.4, 8.1.2 — the answer to an effect that asks: the fact `respond_to_effect` writes the choice INTO the
 * resolution in progress, and the next step of `ResolveEffects` goes on from there. Nothing else changes: the
 * instruction applies at the next step, « juste avant l'application » being right after the choice (4.8.1).
 *
 * - to a `target` request: the cards chosen (`Fact::$cards`), checked against what the selector allows now (`Pick`);
 * - to a `choice` request (« vous pouvez »): the option `apply` or `decline`, no card.
 *
 * It refuses (`\DomainException`, with the rule) a seat that is not asked, an answer of the other request, a choice
 * the selector does not allow.
 */
#[Draft]
final readonly class EffectAnswerApplier implements FactApplier
{
    public const string APPLY = 'apply';
    public const string DECLINE = 'decline';

    public function __construct(private ResolvingEffects $effects)
    {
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
        $current = $this->effects->current($state);
        $instruction = $this->effects->instruction($current)
            ?? throw new \LogicException('An effect that asks stands at one of its instructions.');
        if (RequestKind::Choice === $pending->kind) {
            if ([] !== $fact->cards || !in_array($fact->option, [self::APPLY, self::DECLINE], true)) {
                throw new \DomainException('« Vous pouvez » is answered by applying or declining (8.1.2).');
            }
            $current = $current->deciding((string) $instruction->id(), self::APPLY === $fact->option);
        } else {
            if (null !== $fact->option || !Verbs::pick($state, $pending->seat, $instruction)->allows($fact->cards)) {
                throw new \DomainException(sprintf(
                    'The effect cannot designate [%s] (8.4.4.1, 4.8.1).',
                    implode(', ', $fact->cards),
                ));
            }
            $current = $current->designating((string) $instruction->node('target')?->id(), $fact->cards);
        }

        return StateResolution::replaced($state->withPending(null), $state->resolution->resolving($current));
    }
}
