<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Keyword;

/**
 * **What the long-form guard found** (one-piece E4/2.4.3, `onepiece:keywords:long-forms`): the cards that print a
 * long form `keywords.json` declares, and — apart — the cards that print a NEIGHBOUR, the same stem with another end,
 * outside any parenthesis. A neighbour is not a defect: it is a form nobody has decided, named so that a next Set
 * cannot slip one in unseen.
 */
final readonly class LongFormReport
{
    /**
     * @param list<array{card: string, section: string, keyword: string, form: string}>  $declared
     * @param list<array{card: string, section: string, keyword: string, stem: string, text: string}> $neighbours
     * @param list<array{keyword: string, form: string, stem: string}>                    $forms    the declared forms
     */
    public function __construct(
        public int $cards,
        public array $forms,
        public array $declared,
        public array $neighbours,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'cards' => $this->cards,
            'forms' => $this->forms,
            'declared' => $this->declared,
            'neighbours' => $this->neighbours,
        ];
    }
}
