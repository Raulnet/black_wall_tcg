<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Fact;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CitesRule;

/**
 * The two ways a cost uses DON!! — what a DON!! engaged in the payment buffer is engaged FOR.
 *
 * - `rest`: rest active DON!! of the cost area (8.3.1.5, the ① symbol; 2.7.2 and 2.7.3 for the cost of a card). They
 *   are interchangeable (3.9.2): the recorded payment is a NUMBER.
 * - `return`: `DON!! −X`, return DON!! to the DON!! deck, chosen among the cost area AND the DON!! given to the Leader
 *   or the Characters (8.3.1.6, 10.2.10.1). They are not interchangeable — a given one takes power away, an active one
 *   leaves fewer to pay with — so the recorded payment says where EACH came from (`DonOrigin`).
 */
#[Draft]
enum PaymentMode: string implements CitesRule
{
    case Rest = 'rest';
    case Return = 'return';

    public function rule(): string
    {
        return match ($this) {
            self::Rest => '8.3.1.5',
            self::Return => '8.3.1.6',
        };
    }
}
