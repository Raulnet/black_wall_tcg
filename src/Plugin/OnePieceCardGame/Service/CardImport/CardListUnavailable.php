<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * **A page of the official list that could not be had**, NAMED (one-piece E1/4.1): a transport failure, a status
 * other than 200, a redirect off the source, a Set page without a single `<dl class="modalCol">` block, a cached page
 * missing. Never an empty Set in silence — a Set the source does not render is not a Set without cards.
 *
 * `$page` is what was asked (`index`, or the series id), so the fetch report can say which Set failed.
 */
final class CardListUnavailable extends \RuntimeException
{
    public function __construct(public readonly string $page, string $reason)
    {
        parent::__construct(\sprintf('Page « %s » de la liste indisponible : %s', $page, $reason));
    }
}
