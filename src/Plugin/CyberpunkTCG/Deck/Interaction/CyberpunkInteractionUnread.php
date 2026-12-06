<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction;

/**
 * A demand the CardAst does not let the index read — cyberpunk E5/2.9. Never guessed, never read in the English
 * text: it is named with its card, the key it would be, its form and what the compiler would have to carry.
 *
 * - `unresolved_reference`: the side is given by a reference (« that Unit », « it ») the compiler does not resolve;
 * - `opposing_side_unstated`: the target of an attack or a fight names no side, though the rule makes it a rival's;
 * - `referenced_gig`: a Gig designated by a reference (« its value is even »), a reading of `CyberpunkGigReader`;
 * - `outside_vocabulary`: a key `interactions.json` does not declare;
 * - `unparsed`: a node the compiler left `unparsed`.
 */
final readonly class CyberpunkInteractionUnread
{
    public const string REFERENCE = 'unresolved_reference';
    public const string OPPOSING = 'opposing_side_unstated';
    public const string REFERENCED_GIG = 'referenced_gig';
    public const string OUTSIDE = 'outside_vocabulary';
    public const string UNPARSED = 'unparsed';

    private const array NEEDS = [
        self::REFERENCE => 'the compiler resolves the reference to the card it designates, or carries its allegiance',
        self::OPPOSING => 'the compiler carries `allegiance: rival` on the target of an attack or a fight (9.3.2.1)',
        self::REFERENCED_GIG => 'the compiler resolves the reference to the Gig of the previous instruction or event',
        self::OUTSIDE => 'an entry of interactions.json for this key',
        self::UNPARSED => 'a grammar for the sentence',
    ];

    public function __construct(
        public string $reason,
        public string $key,
        public string $printed,
    ) {
    }

    /** What the compiler (or the vocabulary) would have to carry for the demand to be read. */
    public function need(): string
    {
        return self::NEEDS[$this->reason] ?? $this->reason;
    }
}
