<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Query;

use App\Core\Deck\Query\DeckListFilter;
use PHPUnit\Framework\TestCase;

/**
 * `toQuery()` existe pour les en-têtes de colonne triables (`getdesign.md` §15.2) : chacun
 * pointe sur la liste courante avec la seule clé `sort` changée. Un critère qui n'y survit
 * pas est un filtre effacé par un clic sur un tri — et le tableau qui suit ce clic n'est
 * alors plus le même jeu de decks, sans que rien ne le signale.
 */
final class DeckListFilterTest extends TestCase
{
    public function test_the_criteria_survive_a_sort_change(): void
    {
        $filter = DeckListFilter::fromQuery('1', 'aggro', DeckListFilter::OWNERSHIP_OWNED, 'cards_desc');

        $sorted = DeckListFilter::fromQuery(
            ...array_values(array_replace(
                ['game' => null, 'q' => null, 'ownership' => null, 'sort' => null],
                $filter->toQuery(),
                ['sort' => 'name_desc'],
            )),
        );

        self::assertSame(1, $sorted->gameId);
        self::assertSame('aggro', $sorted->search);
        self::assertSame(DeckListFilter::OWNERSHIP_OWNED, $sorted->ownership);
        self::assertSame('name_desc', $sorted->sort);
    }

    /** Les valeurs par défaut restent hors de l'URL : un lien de tri lisible dit `?sort=…`. */
    public function test_default_criteria_are_absent_from_the_query_parameters(): void
    {
        self::assertSame([], DeckListFilter::fromQuery(null, '', null, null)->toQuery());
    }
}
