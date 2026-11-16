<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

/**
 * **One line of a card section, cut for the census** (one-piece E4/0.2): its raw text; its PROSE — the same bytes,
 * every note between parentheses blanked (2.8.4.1: a note does not influence the game, so no family but the
 * parentheses reads inside one), a parenthesis inside a `[…]` name (`[Mr.3(Galdino)]`) kept —; the mask of that prose
 * ({@see CensusForm::mask()}, same byte offsets); its header — the `[…]` spans it OPENS with, each with its byte
 * offset, and the byte where the body starts —, and the line before it in the same section (a note between parentheses
 * printed on its own line explains the keyword that ends the previous one).
 */
final readonly class CensusLine
{
    /**
     * @param list<array{0: string, 1: int}> $headers the opening `[…]` spans and their byte offsets
     * @param list<array{0: int, 1: int}>    $spans   every `[…]`, `{…}`, `"…"`, `<…>` of the line, start and end
     */
    public function __construct(
        public string $card,
        public string $section,
        public string $raw,
        public string $prose,
        public string $masked,
        public array $headers,
        public int $bodyStart,
        public ?string $previous,
        public bool $glued,
        public array $spans = [],
    ) {
    }

    /** Whether a byte lies INSIDE a delimited span — a word read there is a name, a type or a keyword, not prose. */
    public function inSpan(int $byte): bool
    {
        foreach ($this->spans as [$start, $end]) {
            if ($byte > $start && $byte < $end) {
                return true;
            }
        }

        return false;
    }

    /** The header spans as printed, joined by what separates them (`[DON!! x1] [When Attacking]`, `[Main]/[Counter]`).
     */
    public function headerForm(): string
    {
        if ($this->headers === []) {
            return '';
        }
        $last = $this->headers[\count($this->headers) - 1];

        return trim(substr($this->raw, $this->headers[0][1], $last[1] + \strlen($last[0]) - $this->headers[0][1]));
    }
}
