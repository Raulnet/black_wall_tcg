<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;

/**
 * The effect a state names, read again in its artefact: the queued or resolving effect is kept in the state by its
 * card number and artefact id only, never as a copy of its nodes.
 */
#[Draft]
final readonly class ResolvingEffects
{
    public function __construct(private CompiledTexts $texts)
    {
    }

    public function effect(QueuedEffect $queued): CompiledEffect
    {
        foreach ($this->texts->effects($queued->number) as $effect) {
            if ($effect->id() === $queued->effect) {
                return $effect;
            }
        }

        throw new \LogicException(sprintf('The %s artefact has no effect %s.', $queued->number, $queued->effect));
    }

    /**
     * The instruction the resolution in progress stands at, or null when it has applied them all — for an alternative
     * whose branch is chosen, the branch's instruction (`Alternative::applying()`).
     */
    public function instruction(ResolvingEffect $current): ?Node
    {
        $instruction = $this->effect($current->effect)->instructions()[$current->next] ?? null;

        return null === $instruction
            ? null
            : EachActor::applying($current, Alternative::applying($current, $instruction)); // EachActor#chacun
    }

    /** The instruction just before the one the resolution in progress stands at, or null (`DesignatedConditions`). */
    public function previous(ResolvingEffect $current): ?Node
    {
        return $this->effect($current->effect)->instructions()[$current->next - 1] ?? null;
    }

    /** The alternative the resolution in progress stands at (`Alternative`), or null. */
    public function alternative(ResolvingEffect $current): ?Node
    {
        $instruction = $this->effect($current->effect)->instructions()[$current->next] ?? null;

        return null !== $instruction && Alternative::is($instruction) ? $instruction : null;
    }

    /** The resolution in progress of a state that is asked a `target` or `choice` request about it — or a throw. */
    public function current(GameState $state): ResolvingEffect
    {
        return $state->resolution->current
            ?? throw new \DomainException('No effect is resolving: nothing asks this answer (8.4.4).');
    }
}
