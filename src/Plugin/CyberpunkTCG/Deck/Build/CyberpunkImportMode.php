<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build;

/**
 * How a reviewed list is applied to the deck open in the builder — cyberpunk E4/3.6, the `replace`/`merge` of the
 * common builder's import (E4/0.1, path B).
 */
enum CyberpunkImportMode: string
{
    /** The deck becomes the list: a row the list does not name goes. */
    case Replace = 'replace';

    /** The list is added to the deck: the quantities of a card in a section add up. */
    case Merge = 'merge';
}
