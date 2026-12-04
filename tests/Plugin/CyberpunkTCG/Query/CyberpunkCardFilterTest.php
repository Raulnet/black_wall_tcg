<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Query;

use App\Plugin\CyberpunkTCG\Query\CyberpunkCardFilter;
use App\Plugin\CyberpunkTCG\Query\CyberpunkFacetDictionary;
use App\Plugin\CyberpunkTCG\Query\CyberpunkLabels;
use App\Plugin\CyberpunkTCG\Query\CyberpunkQueryReader;
use App\Plugin\CyberpunkTCG\Query\CyberpunkRange;
use PHPUnit\Framework\TestCase;

/**
 * The filter of `/cards` for Cyberpunk TCG (cyberpunk E2/5.1): every criterion read from the url, its refused values
 * set aside and said, and the round trip — what `toQuery()` writes, `fromQuery()` reads back to the same filter.
 */
final class CyberpunkCardFilterTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';

    public function test_an_untouched_form_is_not_active_and_the_game_is_not_a_criterion(): void
    {
        $filter = self::read(['game' => '3', 'color' => [''], 'cost_min' => '', 'printing' => '']);

        self::assertFalse($filter->isActive());
        self::assertSame(['game' => 3], $filter->toQuery());
        self::assertSame([], $filter->discarded());
        self::assertFalse($filter->allPrintings);
    }

    public function test_every_criterion_is_read(): void
    {
        $filter = self::read([
            'game' => '3', 'q' => ' Goro ', 'color' => ['Red', 'blue', 'red'], 'type' => 'UNIT',
            'tag' => ['tyger-claws', 'ganger'], 'rarity' => ['Nova Rare'], 'language' => ['fr'],
            'cost_min' => '5', 'cost_max' => '2', 'cost_none' => '1', 'power_min' => '3', 'power_none' => '1',
            'ram_max' => '2', 'ram_none' => '1', 'sellable' => '0', 'number' => 'β005a', 'set' => 'nightcitybrawls1-FR',
            'printing' => 'all', 'keyword' => ['go_solo', 'blocker'], 'genre' => ['triggered'],
            'verb' => ['look_at', 'draw'],
        ]);

        self::assertSame('Goro', $filter->search);
        self::assertSame(['blue', 'red'], $filter->colors, 'sorted, lowercase, once');
        self::assertSame(['unit'], $filter->types, 'a scalar is a list of one');
        self::assertSame(['ganger', 'tyger-claws'], $filter->tags);
        self::assertSame(['Nova Rare'], $filter->rarities);
        self::assertSame(['fr'], $filter->languages);
        self::assertSame([2, 5, true], [$filter->cost->min, $filter->cost->max, $filter->cost->none], 'swapped');
        self::assertSame([3, null, true], [$filter->power->min, $filter->power->max, $filter->power->none]);
        self::assertFalse($filter->ram->none, 'RAM has no « none » to ask');
        self::assertFalse($filter->sellable);
        self::assertSame('β005a', $filter->number);
        self::assertSame('nightcitybrawls1-FR', $filter->setId);
        self::assertTrue($filter->allPrintings);
        self::assertSame(['blocker', 'go_solo'], $filter->keywords);
        self::assertSame(['triggered'], $filter->genres);
        self::assertSame(['draw', 'look_at'], $filter->verbs);
        self::assertSame(['ram_none' => ['1']], $filter->discarded());
        self::assertTrue($filter->isActive());
    }

    public function test_the_query_round_trips(): void
    {
        $filter = self::read([
            'game' => '3', 'q' => 'V', 'color' => ['yellow'], 'tag' => ['merc'], 'cost_max' => '3', 'cost_none' => '1',
            'sellable' => '1', 'printing' => 'all', 'keyword' => ['play'], 'verb' => ['defeat', 'draw'],
        ]);
        $query = $filter->toQuery();

        self::assertSame([
            'game' => 3, 'q' => 'V', 'color' => ['yellow'], 'tag' => ['merc'], 'cost_max' => 3, 'cost_none' => 1,
            'sellable' => 1, 'printing' => 'all', 'keyword' => ['play'], 'verb' => ['defeat', 'draw'],
        ], $query);
        self::assertEquals($filter, self::read($query));
        self::assertSame($query, self::read(array_map(
            static fn (mixed $v): mixed => \is_array($v) ? array_reverse($v) : (string) $v,
            $query,
        ))->toQuery(), 'the order of selection does not change the url');
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function refused(): iterable
    {
        yield 'a color the rulebook does not have' => [['color' => ['purple']], 'color'];
        yield 'a card type the rulebook does not have' => [['type' => ['event']], 'type'];
        yield 'a classification that is not an origin id' => [['tag' => ['Tyger Claws']], 'tag'];
        yield 'a rarity with a digit' => [['rarity' => ['Rare 2']], 'rarity'];
        yield 'a language of three letters' => [['language' => ['fra']], 'language'];
        yield 'a cost that is not a number' => [['cost_min' => 'abc'], 'cost_min'];
        yield 'a negative power' => [['power_max' => '-1'], 'power_max'];
        yield 'a « none » that is not 1' => [['cost_none' => 'yes'], 'cost_none'];
        yield 'a sellable that is not 0 or 1' => [['sellable' => 'maybe'], 'sellable'];
        yield 'a number with a space' => [['number' => '005 a'], 'number'];
        yield 'a Set with a slash' => [['set' => '../etc'], 'set'];
        yield 'a printing mode the filter does not know' => [['printing' => 'variants'], 'printing'];
        yield 'a keyword the dictionary does not declare' => [['keyword' => ['street_cred']], 'keyword'];
        yield 'a genre the schema does not declare' => [['genre' => ['static']], 'genre'];
        yield 'a verb the dictionary does not declare' => [['verb' => ['shuffle']], 'verb'];
        yield 'a name too long' => [['q' => str_repeat('a', 201)], 'q'];
    }

    /** @param array<string, mixed> $query */
    #[\PHPUnit\Framework\Attributes\DataProvider('refused')]
    public function test_a_refused_value_is_set_aside_and_said(array $query, string $parameter): void
    {
        $filter = self::read(['game' => '3', ...$query]);

        self::assertArrayHasKey($parameter, $filter->discarded());
        self::assertFalse($filter->isActive(), 'a refused value filters nothing');
        self::assertNotSame($parameter, CyberpunkLabels::parameter($parameter), 'the bar names the parameter');
    }

    public function test_a_list_too_long_is_set_aside_whole(): void
    {
        $filter = self::read(['verb' => array_fill(0, CyberpunkQueryReader::MAX_VALUES + 1, 'draw')]);

        self::assertSame([], $filter->verbs);
        self::assertSame(['verb' => ['[…]']], $filter->discarded());
    }

    public function test_the_dictionaries_give_the_values_and_their_labels(): void
    {
        $dictionary = self::dictionary();

        self::assertSame(
            ['spend', 'call', 'defeated', 'play', 'attack', 'adrenaline', 'blocker', 'go_solo', 'quick'],
            $dictionary->ids(CyberpunkFacetDictionary::KEYWORD),
            'the braced terms only: ☆ and €$ are symbols',
        );
        self::assertSame('Go Solo', $dictionary->label(CyberpunkFacetDictionary::KEYWORD, 'go_solo'));
        self::assertSame('look at', $dictionary->label(CyberpunkFacetDictionary::VERB, 'look_at'));
        self::assertCount(43 + 9, $dictionary->ids(CyberpunkFacetDictionary::VERB), 'the verbs, an effect per keyword');
        self::assertSame('effect on Go Solo', $dictionary->label(CyberpunkFacetDictionary::VERB, 'on_go_solo'));
        self::assertSame('11.29', $dictionary->entries(CyberpunkFacetDictionary::VERB)['on_go_solo']['rule']);
        self::assertSame('program effect', $dictionary->label(CyberpunkFacetDictionary::GENRE, 'program_effect'));
        self::assertSame('unknown', $dictionary->label(CyberpunkFacetDictionary::VERB, 'unknown'));
    }

    /** ADR 0550: the url of a group is the union of its verbs, and the filter carries verbs only. */
    public function test_a_group_reads_as_the_union_of_its_verbs(): void
    {
        $members = self::dictionary()->members('destruction');
        $hand = self::dictionary()->members('hand');
        $byGroups = self::read(['game' => '3', 'group' => ['hand', 'destruction'], 'verb' => ['swap']]);
        $byVerbs = self::read(['game' => '3', 'verb' => [...$hand, ...$members, 'swap']]);

        self::assertSame(['add', 'defeat', 'draw', 'return', 'swap'], $byGroups->verbs);
        self::assertSame($byVerbs->toQuery(), $byGroups->toQuery());
        self::assertArrayNotHasKey('group', $byGroups->toQuery(), 'the url a filter writes carries verbs, not groups');
        self::assertSame(['hand', 'destruction'], $byGroups->groups, 'chosen: all their verbs are');
        self::assertSame(['hand', 'destruction'], $byVerbs->groups, 'the same verbs chosen by hand choose the group');
        self::assertSame([], self::read(['verb' => ['draw', 'add']])->groups, 'not all of hand: not chosen');
    }

    /**
     * The form echoes the chosen groups in `shown_group[]`: a group still selected is not expanded again, so a verb
     * taken off by hand stays off and leaves the others; a group the form no longer selects takes its verbs away.
     */
    public function test_a_group_shown_by_the_form_is_not_expanded_again(): void
    {
        $verbOff = self::read(['group' => ['hand'], 'shown_group' => ['hand'], 'verb' => ['draw', 'add', 'defeat']]);
        $groupOff = self::read(['shown_group' => ['hand'], 'verb' => ['draw', 'add', 'return', 'defeat']]);
        $groupOn = self::read(['group' => ['hand'], 'shown_group' => [], 'verb' => ['defeat']]);

        self::assertSame(['add', 'defeat', 'draw'], $verbOff->verbs, 'return stays off, the others stay');
        self::assertSame(['destruction'], $verbOff->groups, 'hand is no longer chosen');
        self::assertSame(['defeat'], $groupOff->verbs, 'removing the group removes its verbs');
        self::assertSame(['add', 'defeat', 'draw', 'return'], $groupOn->verbs);
        self::assertSame(['group' => ['nope']], self::read(['group' => ['nope']])->discarded());
    }

    public function test_a_range_reads_its_label(): void
    {
        self::assertSame('2–5', CyberpunkLabels::range(new CyberpunkRange(5, 2)));
        self::assertSame('3', CyberpunkLabels::range(new CyberpunkRange(3, 3)));
        self::assertSame('≥ 2 or none', CyberpunkLabels::range(new CyberpunkRange(2, null, true)));
        self::assertSame('none', CyberpunkLabels::range(new CyberpunkRange(null, null, true)));
        self::assertNull(CyberpunkLabels::range(new CyberpunkRange()));
    }

    /** @param array<string, mixed> $query */
    private static function read(array $query): CyberpunkCardFilter
    {
        return CyberpunkCardFilter::fromQuery($query, self::dictionary());
    }

    private static function dictionary(): CyberpunkFacetDictionary
    {
        return new CyberpunkFacetDictionary(self::ROOT);
    }
}
