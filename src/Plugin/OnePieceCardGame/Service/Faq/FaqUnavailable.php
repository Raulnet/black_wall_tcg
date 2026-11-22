<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

/**
 * **The FAQ page or one of its PDFs could not be had**, NAMED with its URL (one-piece E4/5.4): a status other than 200,
 * a transfer failure, a URL off the official host, a file `pdftotext` cannot read. Never an empty FAQ in silence.
 */
final class FaqUnavailable extends \RuntimeException
{
    public function __construct(public readonly string $url, string $reason)
    {
        parent::__construct(\sprintf('%s indisponible : %s', $url, $reason));
    }
}
