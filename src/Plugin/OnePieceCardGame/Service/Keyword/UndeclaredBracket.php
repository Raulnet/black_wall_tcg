<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Keyword;

/**
 * One bracketed form of the corpus that no dictionary entry declares, and what it is (one-piece E1/4.3).
 *
 * `$form` is the form as first printed; `$cards` how many cards print it; `$examples` the first three of their
 * numbers in corpus order. `$reason` and `$rule` are the exclusion's, set only when `$class` is `Excluded`.
 */
final readonly class UndeclaredBracket
{
    /**
     * @param list<string> $examples
     */
    public function __construct(
        public string $form,
        public BracketClass $class,
        public int $cards,
        public array $examples,
        public ?string $reason = null,
        public ?string $rule = null,
    ) {
    }

    /**
     * @return array{form: string, class: string, cards: int, examples: list<string>, reason: ?string, rule: ?string}
     */
    public function toArray(): array
    {
        return [
            'form' => $this->form,
            'class' => $this->class->value,
            'cards' => $this->cards,
            'examples' => $this->examples,
            'reason' => $this->reason,
            'rule' => $this->rule,
        ];
    }
}
