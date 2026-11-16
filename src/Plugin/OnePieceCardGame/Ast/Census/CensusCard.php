<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

/**
 * **One card NUMBER of the English list, as the census reads it** (one-piece E4/0.2, ADR 0206: a card is compiled once,
 * by number). Its texts are those of its base printing — the block whose id IS the number (`OP01-001`) — or, when the
 * list serves none, of its first printing in selector order. `$text` is `null` when the list prints `-` (no text);
 * `$trigger` is `null` when the block has no `.trigger` element. `$printings` counts every block of the number.
 */
final readonly class CensusCard
{
    public function __construct(
        public string $number,
        public string $name,
        public string $category,
        public ?string $text,
        public ?string $trigger,
        public int $printings,
        public string $retainedId,
    ) {
    }

    /**
     * The sections that carry a text, in the order the card prints them.
     *
     * @return array<string, string> `text` and/or `trigger` => the text
     */
    public function sections(): array
    {
        return array_filter(
            ['text' => $this->text, 'trigger' => $this->trigger],
            static fn (?string $value): bool => $value !== null,
        );
    }
}
