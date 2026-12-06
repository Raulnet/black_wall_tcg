<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Graph;

/**
 * An edge of the interaction graph — cyberpunk E5/2.10: a provider → a key (`provides`, from a card or a rule) or a
 * key → a demanding card (`demands`). Never card → card. `$origins` says how a card provides (`text`,
 * `characteristic`) or that a rule does (`rule`); `$sides` whom a demand is about (`own`, `self`, `rival`); `$forms`
 * the CardAst forms behind it, so that two edges of one card and one key are one.
 */
final readonly class CyberpunkGraphEdge
{
    public const string PROVIDES = 'provides';
    public const string DEMANDS = 'demands';

    /**
     * @param list<string> $origins
     * @param list<string> $sides
     * @param list<string> $forms
     */
    public function __construct(
        public string $from,
        public string $to,
        public string $role,
        public array $origins,
        public array $sides,
        public array $forms,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'from' => $this->from,
            'to' => $this->to,
            'role' => $this->role,
            'origins' => $this->origins,
            'sides' => $this->sides,
            'forms' => $this->forms,
        ];
    }
}
