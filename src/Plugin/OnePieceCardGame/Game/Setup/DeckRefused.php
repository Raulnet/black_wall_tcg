<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Setup;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * 5.2.1.1 — a deck presented for a game that does not follow 5.1.2: refused, with EVERY reason and the rule of each.
 */
#[Draft]
final class DeckRefused extends \DomainException
{
    /** @param list<array{rule: string, reason: string}> $reasons */
    public function __construct(
        public readonly string $deck,
        public readonly array $reasons,
    ) {
        parent::__construct(sprintf(
            'The deck "%s" does not follow 5.1.2 (5.2.1.1): %s',
            $deck,
            implode('; ', array_map(static fn (array $r): string => $r['reason'] . ' (' . $r['rule'] . ')', $reasons)),
        ));
    }

    /** @return list<string> the rules broken, in the order of the reasons */
    public function rules(): array
    {
        return array_map(static fn (array $reason): string => $reason['rule'], $this->reasons);
    }
}
