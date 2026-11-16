<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

/**
 * **What a `[…]` span is, for the census** (one-piece E4/0.2, ⚖️ E4-6): a keyword of the closed dictionary (its id,
 * its family and its rule), the name of a card the English list prints, an exclusion of `bracket-exclusions.json`, or
 * none of these — `unknown`, which the census lists as what it could not file.
 */
final readonly class BracketVerdict
{
    public const KEYWORD = 'keyword';
    public const CARD_NAME = 'card_name';
    public const EXCLUDED = 'excluded';
    public const UNKNOWN = 'unknown';

    public function __construct(
        public string $class,
        public ?string $id = null,
        public ?string $family = null,
        public ?string $rule = null,
    ) {
    }

    public function isName(): bool
    {
        return $this->class === self::CARD_NAME || $this->class === self::EXCLUDED;
    }

    /** `mot-clef on_play (10.2.x, keyword)`, `nom de carte`, `exclusion`, `ni mot-clef ni nom`. */
    public function label(): string
    {
        return match ($this->class) {
            self::KEYWORD => \sprintf('mot-clef %s (%s, %s)', $this->id, $this->rule, $this->family),
            self::CARD_NAME => 'nom de carte',
            self::EXCLUDED => 'exclusion',
            default => 'ni mot-clef ni nom',
        };
    }
}
