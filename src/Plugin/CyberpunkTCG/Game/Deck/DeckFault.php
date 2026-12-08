<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Deck;

/**
 * One reason a deck list is refused by the engine — cyberpunk E8/2.2: its rule, its code, and the lines of the list it
 * accuses (1-based, as the list's own numbers).
 *
 * `$rule` is a number of 7.3 when the deck breaks a deck requirement; it is `null` when the TEXT does not say a deck
 * (a line the parser refused, a list without a title, a name no card of the corpus carries): the list format is the
 * plugin's (`document/deck/README.md`), not a rule of the game.
 */
final readonly class DeckFault
{
    /** @param list<int> $lines */
    public function __construct(
        public ?string $rule,
        public string $code,
        public array $lines,
        public string $message,
    ) {
    }

    public function describe(): string
    {
        return sprintf(
            '%s%s%s',
            null === $this->rule ? '' : 'rule ' . $this->rule . ': ',
            $this->message,
            [] === $this->lines ? '' : ' (line ' . implode(', ', $this->lines) . ')',
        );
    }
}
