<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast;

/**
 * One CARD as the compiler reads it (cyberpunk E2/2.1): its slug, its default printing's number, name and type, the
 * Sets its printings belong to, and its English rules text — `null` when it prints none. A card is compiled once,
 * never once per printing: the English text is the card's.
 */
final readonly class AstCard
{
    /**
     * @param list<string> $sets the Set codes of the card's printings, sorted
     */
    public function __construct(
        public string $slug,
        public string $number,
        public string $name,
        public string $type,
        public array $sets,
        public ?string $text,
    ) {
    }

    /** @return list<string> the lines of the text, in order; none when the card prints no text */
    public function lines(): array
    {
        if ($this->text === null || trim($this->text) === '') {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', explode("\n", str_replace("\r\n", "\n", $this->text))),
            static fn (string $line): bool => $line !== '',
        ));
    }
}
