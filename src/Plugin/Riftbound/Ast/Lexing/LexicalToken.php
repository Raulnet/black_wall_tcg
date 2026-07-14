<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Lexing;

final readonly class LexicalToken
{
    public function __construct(
        public string $raw,
        public LexicalTokenType $type,
        public ?string $canonical = null,
        public ?int $numericValue = null,
    ) {
    }
}
