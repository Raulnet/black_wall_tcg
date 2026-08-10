<?php

declare(strict_types=1);

namespace App\Core\Card\Query;

use App\Core\Card\Entity\Card;
use App\Core\Query\ResultPage;

/**
 * One page of the cards collection: the rows themselves plus what the paginator needs to draw
 * itself. The corpus is well past a thousand cards, so the view never receives the whole result
 * set — `total` is counted in SQL, not from `items`.
 *
 * **All of the arithmetic moved to `ResultPage`** the day a second collection view needed pages
 * (`SessionPage`). Nothing changed for a caller: the constructor, the method names and their
 * results are the ones this class has always had. What is left here is the one thing the generic
 * class cannot say — that these rows are cards.
 *
 * @extends ResultPage<Card>
 */
final readonly class CardPage extends ResultPage
{
}
