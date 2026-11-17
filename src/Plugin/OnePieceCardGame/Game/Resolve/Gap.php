<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;

/**
 * Why an effect cannot be executed in full (E5-8): whose gap it is and what is missing, at the grain of the capability
 * (« verbe `ko` », « coût d'effet », « filtre `type` dans une condition »), never « non supporté ».
 *
 * `ast()` — the artefact is not read, or lacks what an executor needs (a question for the compiler); `engine()` — the
 * engine does not execute it yet, or a question of rule is open.
 */
#[Draft]
final readonly class Gap
{
    private function __construct(
        public string $cause,
        public string $missing,
        public ?string $node = null,
    ) {
    }

    public static function ast(string $missing, ?string $node = null): self
    {
        return new self(EffectOutcome::CAUSE_AST, $missing, $node);
    }

    public static function engine(string $missing, ?string $node = null): self
    {
        return new self(EffectOutcome::CAUSE_ENGINE, $missing, $node);
    }

    /** The gap of an effect another effect activates (`EffectActivation`): the same cause, naming both. */
    public function within(string $effect): self
    {
        return new self($this->cause, sprintf('%s — dans l\'effet activé `%s`', $this->missing, $effect), $this->node);
    }
}
