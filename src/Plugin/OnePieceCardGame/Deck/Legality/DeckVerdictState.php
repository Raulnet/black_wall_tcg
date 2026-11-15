<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Legality;

/**
 * The three states of a One Piece deck's verdict (one-piece E2/2.3, design spec §5.1), in their order of priority.
 *
 * `ToCheck` is **not** `Legal`: no check fails, but at least one is `OPEN` — a constraint no rule of the document
 * establishes (the format) or a card the tracked list signals (5.1.2.4). It is never rendered as legal.
 */
enum DeckVerdictState: string
{
    /** At least one check is `FAIL`. */
    case NotLegal = 'not_legal';

    /** No check is `FAIL`, at least one is `OPEN`. */
    case ToCheck = 'to_check';

    /** Every check is `PASS`. */
    case Legal = 'legal';
}
