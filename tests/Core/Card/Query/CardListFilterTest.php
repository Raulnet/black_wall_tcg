<?php

declare(strict_types=1);

namespace App\Tests\Core\Card\Query;

use App\Core\Card\Query\CardListFilter;
use PHPUnit\Framework\TestCase;

/**
 * The filter is the only thing standing between a hand-edited url and the query builder:
 * the cards view reads its criteria straight from the query string, so every value that
 * reaches a repository has to come out of `fromQuery()` already whitelisted.
 *
 * What is asserted here is therefore not "the getters work" but the two guarantees the
 * rest of the chain relies on: an unknown value never survives, and `toQuery()` round-trips
 * the criteria so that walking the pages cannot lose them.
 */
final class CardListFilterTest extends TestCase
{
    public function test_an_empty_query_string_yields_the_defaults(): void
    {
        $filter = CardListFilter::fromQuery([]);

        self::assertNull($filter->gameId);
        self::assertNull($filter->cardSetId);
        self::assertNull($filter->search);
        self::assertNull($filter->originId);
        self::assertSame(CardListFilter::LEGALITY_ALL, $filter->legality);
        self::assertSame(CardListFilter::DEFAULT_SORT, $filter->sort);
        self::assertSame(1, $filter->page);
        self::assertSame(CardListFilter::PER_PAGES[0], $filter->perPage);
        self::assertFalse($filter->isActive());
    }

    public function test_it_reads_every_criterion_of_the_form(): void
    {
        $filter = CardListFilter::fromQuery([
            'game' => '1',
            'set' => '3',
            'q' => '  Yasuo ',
            'origin' => ' OGN-001 ',
            'domain' => '4',
            'type' => '5',
            'legality' => CardListFilter::LEGALITY_BANNED,
            'sort' => 'set_desc',
            'page' => '7',
            'per' => '108',
        ]);

        self::assertSame(1, $filter->gameId);
        self::assertSame(3, $filter->cardSetId);
        self::assertSame('Yasuo', $filter->search);
        self::assertSame('OGN-001', $filter->originId);
        self::assertSame(4, $filter->domainId);
        self::assertSame(5, $filter->classificationId);
        self::assertSame(CardListFilter::LEGALITY_BANNED, $filter->legality);
        self::assertSame('set_desc', $filter->sort);
        self::assertSame(7, $filter->page);
        self::assertSame(108, $filter->perPage);
        self::assertTrue($filter->isActive());
    }

    /**
     * A sort key is interpolated into DQL by `CardRepository::applySort()`, and a page size
     * becomes a LIMIT: neither may ever be anything the form did not offer.
     */
    public function test_unknown_sort_legality_and_page_size_fall_back_to_the_defaults(): void
    {
        $filter = CardListFilter::fromQuery([
            'sort' => 'c.name; DROP TABLE card',
            'legality' => 'whatever',
            'per' => '5000',
        ]);

        self::assertSame(CardListFilter::DEFAULT_SORT, $filter->sort);
        self::assertSame(CardListFilter::LEGALITY_ALL, $filter->legality);
        self::assertSame(CardListFilter::PER_PAGES[0], $filter->perPage);
    }

    /**
     * `0` is the value a "no filter" `<option value="">` submits back as soon as something
     * casts it, and a negative id only comes from a hand-edited url. Both mean "no filter",
     * never "the row with id 0" — which would silently return an empty list.
     */
    public function test_non_positive_and_non_numeric_identifiers_mean_no_filter(): void
    {
        $filter = CardListFilter::fromQuery([
            'game' => '0',
            'set' => '-3',
            'domain' => 'abc',
            'type' => '',
        ]);

        self::assertNull($filter->gameId);
        self::assertNull($filter->cardSetId);
        self::assertNull($filter->domainId);
        self::assertNull($filter->classificationId);
        self::assertFalse($filter->isActive());
    }

    /**
     * The grid opens on the printed card id, which is the order a set is printed in — the
     * whole reason the page is a wall of images rather than a table.
     *
     * The second assertion is the one that catches a real breakage: a default missing from
     * the whitelist would be dropped by `toQuery()` and yet counted as active by
     * `isActive()`, so the url and the form would disagree about what the list is showing.
     */
    public function test_the_default_sort_is_the_printed_card_id_and_is_offered_by_the_form(): void
    {
        self::assertSame('origin', CardListFilter::DEFAULT_SORT);
        self::assertArrayHasKey(CardListFilter::DEFAULT_SORT, CardListFilter::SORTS);
    }

    /** A blank search box must not become a `LIKE '%%'` criterion. */
    public function test_a_blank_search_is_dropped(): void
    {
        self::assertNull(CardListFilter::fromQuery(['q' => '   '])->search);
        self::assertNull(CardListFilter::fromQuery(['origin' => '  '])->originId);
    }

    /**
     * The card id is kept verbatim rather than upper/lower-cased: the repository lowers
     * both sides of the comparison itself, and normalising here would make the value the
     * form echoes back differ from the one the visitor typed.
     */
    public function test_the_card_id_is_trimmed_but_left_as_typed(): void
    {
        self::assertSame('OGN-001', CardListFilter::fromQuery(['origin' => ' OGN-001 '])->originId);
        self::assertTrue(CardListFilter::fromQuery(['origin' => 'ogn'])->isActive());
    }

    /** Page 0 and page -1 would offset the query below zero. */
    public function test_the_page_number_never_goes_below_one(): void
    {
        self::assertSame(1, CardListFilter::fromQuery(['page' => '0'])->page);
        self::assertSame(1, CardListFilter::fromQuery(['page' => '-4'])->page);
        self::assertSame(1, CardListFilter::fromQuery(['page' => 'last'])->page);
    }

    /**
     * The paginator merges a page number into this array, so anything missing from it is a
     * criterion silently dropped on the second page — the bug this asserts against.
     */
    public function test_the_criteria_round_trip_through_the_query_parameters(): void
    {
        $query = [
            'game' => '1',
            'set' => '3',
            'q' => 'Yasuo',
            'origin' => 'ogn-001',
            'domain' => '4',
            'type' => '5',
            'legality' => CardListFilter::LEGALITY_LEGAL,
            'sort' => 'set',
            'per' => '72',
        ];

        $filter = CardListFilter::fromQuery($query);
        $roundTripped = CardListFilter::fromQuery($filter->toQuery());

        self::assertEquals($filter, $roundTripped);
        self::assertArrayNotHasKey('page', $filter->toQuery());
    }

    /** Defaults stay out of the url — a paginator link should read `?page=2`, not carry six. */
    public function test_default_criteria_are_absent_from_the_query_parameters(): void
    {
        self::assertSame([], CardListFilter::fromQuery(['page' => '4'])->toQuery());
    }
}
