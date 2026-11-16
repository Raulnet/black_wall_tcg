<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast;

/**
 * The answer of {@see OnePieceAstValidator}: `valid` is true exactly when no violation was found — an artifact with
 * one fault is never valid, and nothing in it has been corrected.
 */
final readonly class OnePieceAstValidation
{
    public bool $valid;

    /**
     * @param list<OnePieceAstViolation> $violations the schema's first, then each named check's, in walk order
     */
    public function __construct(public array $violations)
    {
        $this->valid = $violations === [];
    }

    /**
     * @return list<string> the path of each violation of the rule named, in order
     */
    public function pathsOf(string $rule): array
    {
        $paths = [];
        foreach ($this->violations as $violation) {
            if ($violation->rule === $rule) {
                $paths[] = $violation->path;
            }
        }

        return $paths;
    }
}
