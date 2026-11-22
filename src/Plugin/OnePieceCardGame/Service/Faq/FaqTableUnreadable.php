<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

/**
 * **A FAQ PDF whose table the reader cannot render whole**, NAMED with its page (one-piece E4/5.4): an entry without
 * question or answer, a card number without a row or a row without one, a header it does not know. The PDF writes
 * nothing — never an entry half read in a JSON file.
 */
final class FaqTableUnreadable extends \RuntimeException
{
    public function __construct(public readonly string $pdf, public readonly int $page, string $reason)
    {
        parent::__construct(\sprintf('%s, page %d : %s', $pdf, $page, $reason));
    }
}
