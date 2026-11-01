<?php

declare(strict_types=1);

namespace App\Core\Deck\Query;

use App\Core\Deck\Entity\Deck;
use App\Core\Query\ResultPage;

/**
 * One page of the decks collection. All of the arithmetic is `ResultPage`'s, exactly as for
 * `CardPage` and `SessionPage`; what is left here is the one thing the generic class cannot
 * say — that these rows are decks.
 *
 * @extends ResultPage<Deck>
 */
final readonly class DeckPage extends ResultPage
{
}
