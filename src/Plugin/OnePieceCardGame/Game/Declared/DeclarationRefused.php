<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Declared;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * A declaration the game refuses where it is read (one-piece E5/5.4): an order of a deck that is not an order of the
 * cards shuffled, a pick out of its range, a draw of the other kind at a rank, or a declared answer the offer does not
 * hold — judged by the offer, as a human's (`Request/Offer::judge()`), with the rule and the reason of the refusal.
 */
#[Draft]
final class DeclarationRefused extends \DomainException
{
    public function __construct(
        string $message,
        public readonly string $rule,
    ) {
        parent::__construct($message);
    }
}
