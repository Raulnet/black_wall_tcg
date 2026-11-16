<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast;

/**
 * One fault of a compiled artifact (one-piece E4/3.2): WHERE it is (`path`, written `$.text[0].instructions[2]`), WHICH
 * rule it breaks (`rule`: a JSON Schema keyword such as `anyOf` or `required`, or one of the named checks of
 * {@see OnePieceAstIntegrity}), and what the validator saw (`message`).
 */
final readonly class OnePieceAstViolation
{
    public function __construct(
        public string $path,
        public string $rule,
        public string $message,
    ) {
    }

    /** The form `JsonSchemaSubset::validate()` writes — `{path}: {message}`. */
    public function __toString(): string
    {
        return "{$this->path}: {$this->message}";
    }
}
