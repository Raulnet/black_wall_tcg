<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

/**
 * One row of a FAQ table (one-piece E4/5.4): a card's number and name — or, in the rules PDF, a category — with the
 * question and the answer word for word, and the page its row starts on. Only the table's line breaks are gone.
 */
final readonly class FaqEntry
{
    public function __construct(
        public ?string $card,
        public ?string $name,
        public ?string $category,
        public string $question,
        public string $answer,
        public int $page,
    ) {
    }

    /**
     * The entry as the tracked-format JSON writes it: `card` and `name` for a card, `category` for a rule.
     *
     * @return array<string, string|int>
     */
    public function toArray(): array
    {
        $label = $this->category !== null
            ? ['category' => $this->category]
            : ['card' => (string) $this->card, 'name' => (string) $this->name];

        return [...$label, 'question' => $this->question, 'answer' => $this->answer, 'page' => $this->page];
    }
}
