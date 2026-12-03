<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Census;

/**
 * One printed shape a family looks for: a regular expression, the text it runs on — the RAW line, or the MASKED one
 * where braces, parentheses and flavour are blanked ({@see CensusLineMasker}) — and how a match becomes a form label.
 */
final readonly class CensusPattern
{
    /** @param \Closure(array<int|string, string>, string, int): string $form groups, raw line, byte offset → label */
    public function __construct(
        public string $regex,
        public \Closure $form,
        public bool $raw = false,
    ) {
    }

    /** A pattern whose form is the matched text, normalised ({@see CensusText::normalize()}). */
    public static function text(string $regex, bool $raw = false): self
    {
        return new self($regex, static fn (array $groups): string => CensusText::normalize($groups[0]), $raw);
    }

    /** A pattern whose form is a fixed label. */
    public static function labelled(string $regex, string $label, bool $raw = false): self
    {
        return new self($regex, static fn (): string => $label, $raw);
    }
}
