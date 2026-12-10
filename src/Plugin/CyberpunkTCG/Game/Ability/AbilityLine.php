<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * One printed line of a card — a paragraph, so one effect (10.1.2, 10.1.3) — as its CardAst carries it: cyberpunk
 * E8/1.6.
 *
 * Its `$genre` and the `$rule` that defines it, its `$keywords` (a keyword effect alone, 11.26), its `$bearer` on a
 * Gear, its `$ability` (none for a keyword line, the options of a choice, or a line that is not an ability), and for
 * options the line whose choice they fill (`$ofLine`). `$carries` is what the engine must know how to execute for the
 * line to be executed ({@see Capability}), and `$unparsed` says the compiler left a node of it unread.
 */
final readonly class AbilityLine
{
    /**
     * @param list<string>     $keywords
     * @param list<Capability> $carries
     */
    public function __construct(
        public int $index,
        public string $text,
        public LineGenre $genre,
        public ?string $rule,
        public array $keywords = [],
        public ?Bearer $bearer = null,
        public ?Ability $ability = null,
        public ?int $ofLine = null,
        public array $carries = [],
        public bool $unparsed = false,
    ) {
    }

    public function isAbility(): bool
    {
        return $this->genre->isAbility();
    }
}
