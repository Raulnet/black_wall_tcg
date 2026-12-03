<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Census;

/**
 * One CARD of the corpus as the census reads it (cyberpunk E2/0.1): its slug (unique), its default printing's number
 * (`006`, `004a` — unique only within a Set), its name and its English rules text, `null` when the card prints none.
 * The card is read once, never once per printing: the English text is the card's, not the printing's.
 */
final readonly class CensusCard
{
    public function __construct(
        public string $slug,
        public string $number,
        public string $name,
        public ?string $text,
    ) {
    }

    /** `006 6th Street Recruits` — how a report names the card. */
    public function label(): string
    {
        return $this->number.' '.$this->name;
    }

    /** @return list<string> the lines of the text, in order; none when the card prints no text */
    public function lines(): array
    {
        if ($this->text === null || trim($this->text) === '') {
            return [];
        }

        return array_values(array_filter(
            explode("\n", str_replace("\r\n", "\n", $this->text)),
            static fn (string $line): bool => trim($line) !== '',
        ));
    }
}
