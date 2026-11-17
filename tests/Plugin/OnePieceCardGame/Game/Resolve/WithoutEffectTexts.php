<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;

/**
 * The real artefacts, with ONE effect of one card left out — a permanent the AST does not read yet, that would make
 * `Interference` skip every effect of the field (fiche 3.6.8: OP16-118's own `t0`), so that the effect under test is
 * read as the compiler wrote it, everything else untouched.
 */
final readonly class WithoutEffectTexts implements CompiledTexts
{
    public function __construct(
        private string $number,
        private string $effect,
        private CompiledTexts $texts = new ArtefactFiles(),
    ) {
    }

    public function windows(string $number): array
    {
        return $this->texts->windows($number);
    }

    public function effects(string $number): array
    {
        $effects = $this->texts->effects($number);

        return $number !== $this->number ? $effects : array_values(array_filter(
            $effects,
            fn (CompiledEffect $effect): bool => $effect->id() !== $this->effect,
        ));
    }
}
