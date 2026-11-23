<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * A state played on CardAst artefacts that are not the ones served now (ADR 0366): it re-reads, it does not resume
 * (`GameStateVersion::resume()`). Both versions are named, so that the caller says which artefacts the game needs.
 */
#[Draft]
final class OtherArtefacts extends \UnexpectedValueException
{
    public function __construct(
        public readonly string $played,
        public readonly string $served,
    ) {
        parent::__construct(sprintf(
            'This game was played on the CardAst artefacts "%s", the engine serves "%s": it re-reads, it does not '
            . 'resume (ADR 0366).',
            $played,
            $served,
        ));
    }
}
