<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * **What the selector parser reads of the schema 1.2** (one-piece E4/2.3.2), each family on a card that prints it and
 * read against its English text: the participle of an anaphora, the past fact, the alternative between two
 * characteristics, the bare plural, the value read on other cards, the relative clause — and what each leaves
 * unread, so that the day it is read the test says so.
 */
final class SelectorSchemaOneTwoTest extends SelectorTestCase
{
    public function testTheParticipleOfAnAnaphoraIsHandedToTheAssembler(): void
    {
        $node = self::node($this->readIn('OP01-063', 'the revealed card'));

        self::assertSame(['the revealed card', 'definite', ['card']], [$node['source']['text'], $node['owner'],
            $node['categories']]);
        self::assertTrue($node['resolved']);
        self::assertNull($node['refersTo']);
        self::assertSame('reveal', $node[ParsedSelector::PARTICIPLE]['verb'] ?? null);
        self::assertSame('revealed', $node[ParsedSelector::PARTICIPLE]['source']['text'] ?? null);
    }

    public function testAParticipleNoCategoryFollowsOpensNoGroup(): void
    {
        // OP11-066: « If the revealed card has the chosen cost » — a cost is no category: `the` is a determiner.
        self::assertSame(SelectorReading::Determiner, $this->readIn('OP11-066', 'the chosen cost')->reading);
    }

    public function testThePastFactIsAFilter(): void
    {
        $read = $this->readIn('EB03-013', 'played on this turn');

        self::assertSame(SelectorReading::Filter, $read->reading);
        self::assertCount(1, $read->filters);
        $value = ['verb' => 'play', 'object' => null, 'cause' => null, 'duration' => 'this_turn'];
        $filter = $read->filters[0];
        self::assertSame(
            ['past_event', $value, true, 'played on this turn'],
            [$filter['filter'], $filter['value'], $filter['resolved'], $filter['source']['text']],
        );
        self::assertSame([], $this->schemaErrors($read->filters[0], 'Filter'));
    }

    /** @return iterable<string, array{string, string, list<string>, string}> */
    public static function alternatives(): iterable
    {
        yield 'two complements (OP18-047)' => ['OP18-047', 'Your Leader with the', ['type', 'type_including'],
            'with the {Cross Guild} type or a type including "Baroque Works"'];
        yield 'two epithets, a name and a type (EB05-014)' => ['EB05-014', 'up to a total of 2 [Megalo]',
            ['name', 'type'], '[Megalo] or {Neptunian} type'];
        yield 'two epithets, a type and an attribute (ST12-003)' => ['ST12-003', 'up to 1 {Muggy Kingdom}',
            ['type', 'attribute'], '{Muggy Kingdom} type or <Slash> attribute'];
        yield 'two attributes in one form (EB05-057)' => ['EB05-057', '1 of your Leader or Character cards',
            ['attribute', 'attribute'], 'with the <Special> or <Wisdom> attribute'];
        yield 'one category printed twice (OP05-002)' => ['OP05-002', 'Up to 3 of your', ['type', 'has_keyword'],
            '{Revolutionary Army} type Characters or Characters with a [Trigger]'];
    }

    /** @param list<string> $filters */
    #[DataProvider('alternatives')]
    public function testAnAlternativeBetweenTwoCharacteristicsIsAFilterAny(
        string $card,
        string $at,
        array $filters,
        string $source,
    ): void {
        $read = $this->readIn($card, $at);
        $any = self::node($read)['filters'][0] ?? [];

        self::assertTrue($read->isFullyResolved(), (string) json_encode($read->node));
        self::assertSame($filters, array_column($any['any'] ?? [], 'filter'));
        self::assertSame($source, $any['source']['text'] ?? null);
        self::assertSame([], $this->schemaErrors(self::node($read)));
    }

    public function testANameAlternativeBeforeACategoryThatIsNotAnyCardIsNotRead(): void
    {
        // OP07-013: « [Portgas.D.Ace] or red Event » — Ace is no Event: the category describes one branch only. Never a
        // `FilterAny` under `event`; since E4/5.1.24 (schema 1.9) two branches of one group, the name's headless.
        $node = self::node($this->readIn('OP07-013', 'up to 1 [Portgas.D.Ace]'));

        self::assertTrue($node['resolved']);
        self::assertSame([[], ['event']], array_column($node['any'], 'categories'));
        self::assertSame([['name'], ['color']], [array_column($node['any'][0]['filters'], 'filter'),
            array_column($node['any'][1]['filters'], 'filter')]);
    }

    public function testAComplementAfterTheSecondBranchOfARepeatedCategoryBoundsBoth(): void
    {
        // OP09-046: « … type Character card or Character card with a type including … with a cost of 5 or less » —
        // the complement holds for both branches (ADR 0268): a filter of the group beside the alternative.
        $node = self::node($this->readIn('OP09-046', 'up to 1 {Cross Guild}'));
        self::assertTrue($node['resolved']);
        self::assertSame([null, 'cost'], array_map(static fn (array $f): ?string => $f['filter'] ?? null, $node['filters']));
        // The bounds: a complement of a characteristic a branch prints itself, or a first branch printing two, is not
        // shared — nothing is read.
        self::assertFalse(self::node($this->read(
            'up to 1 {Cross Guild} type Character card or Character card with a cost of 3 with a cost of 5 or less',
        ))['resolved']);
        self::assertFalse(self::node($this->read(
            'up to 1 red {Cross Guild} type Character card or Character card with a type including "Baroque Works" '
            . 'with a cost of 5 or less',
        ))['resolved']);
    }

    public function testBothATypeAndAKeywordAreTwoRequiredFilters(): void
    {
        $read = $this->readIn('EB05-005', 'Up to 3 of your Characters');

        self::assertTrue($read->isFullyResolved());
        self::assertSame(['type', 'has_keyword'], array_column(self::node($read)['filters'], 'filter'));
    }

    public function testAnAlternativeIsNotReadAsTheObjectOfACondition(): void
    {
        // OP13-025: « has the {FILM} type or the <Strike> attribute » — `ConditionLeaf.object` holds no `FilterAny`.
        $read = $this->readIn('OP13-025', 'the {FILM} type');

        self::assertSame(SelectorReading::Filter, $read->reading);
        self::assertSame(['type', 'attribute'], array_column($read->filters, 'filter'));
        self::assertFalse($read->filters[1]['resolved']);
    }

    public function testABarePluralIsHandedToTheAssembler(): void
    {
        $node = self::node($this->readIn('OP01-067', 'blue Events'));

        self::assertNull($node['quantity']);
        self::assertTrue($node[ParsedSelector::BARE_PLURAL] ?? false);
        self::assertArrayNotHasKey(ParsedSelector::BARE_PLURAL, self::node($this->readIn('OP01-002', '1 of your')));
    }

    public function testAnOwnedExclusionIsACardValue(): void
    {
        $node = self::node($this->readIn('OP01-099', '{Kurozumi Clan}'));
        $other = $node['filters'][1];

        self::assertTrue($node['resolved']);
        self::assertSame(['other_than', 'other than your [Kurozumi Semimaru]'], [$other['filter'],
            $other['source']['text']]);
        self::assertSame(['t0.i0.target.of', 'your', 'name'], [$other['value']['of']['id'],
            $other['value']['of']['owner'], $other['value']['of']['filters'][0]['filter']]);
    }

    public function testARelativeClauseIsAFilterOfItsGroup(): void
    {
        $read = $this->readIn('OP01-120', 'a [Blocker] Character');
        $power = self::node($read)['filters'][1] ?? [];

        self::assertTrue($read->isFullyResolved());
        self::assertSame(['power', 'or_less', 2000, 'that has 2000 or less power'], [$power['filter'],
            $power['comparator'], $power['value'], $power['source']['text']]);
        self::assertSame('a [Blocker] Character that has 2000 or less power', self::node($read)['source']['text']);
    }

    public function testARelativeClauseAfterAZoneReadsAColourOfOtherCards(): void
    {
        $read = $this->readIn('OP01-002', 'up to 1 Character with');
        $color = self::node($read)['filters'][1] ?? [];

        self::assertSame('up to 1 Character with a cost of 5 or less', self::node($read)['source']['text']);
        self::assertSame('source', $read->direction);
        self::assertSame(['color', true, 'the returned Character'], [$color['filter'], $color['negated'],
            $color['value']['of']['source']['text']]);
        self::assertSame('return', $color['value']['of'][ParsedSelector::PARTICIPLE]['verb'] ?? null);
    }

    public function testARelativeClauseNoFilterReadsStaysTheGroups(): void
    {
        // OP15-038: « … that has 2 or more DON!! cards given will not become active … » — the relative is the
        // group's, and since E4/5.1.24 (schema 1.9) the filter `given_don` reads it.
        $node = self::node($this->readIn('OP15-038', 'Up to 1 of your'));

        self::assertTrue($node['resolved']);
        $given = array_values(array_filter(
            $node['filters'],
            static fn (array $f): bool => $f['filter'] === 'given_don',
        ));
        self::assertSame(['or_more', 2, 'that has 2 or more DON!! cards given'], [$given[0]['comparator'],
            $given[0]['value'], $given[0]['source']['text']]);
    }

    /** @return array<string, mixed> */
    private static function node(ParsedSelector $read): array
    {
        self::assertIsArray($read->node, 'a group is read');

        return $read->node;
    }
}
