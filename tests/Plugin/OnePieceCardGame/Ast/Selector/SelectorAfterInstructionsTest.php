<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * What the selector parser reads since the instruction parser listed what it could not (one-piece E4/2.3.1,
 * `document/ast/selector.md`), each on a card that prints it — and what it leaves unresolved, named.
 */
final class SelectorAfterInstructionsTest extends SelectorTestCase
{
    /** `has 7000 power or more`: a number filter that opens on its value is a `Filter` reading, one filter. */
    public function testANumberFilterAloneAfterAPredicateIsAFilterReading(): void
    {
        $read = $this->readIn('OP05-004', '7000 power or more');

        self::assertSame(SelectorReading::Filter, $read->reading);
        self::assertCount(1, $read->filters);
        self::assertSame(['power', 'or_more', 7000, true], [$read->filters[0]['filter'],
            $read->filters[0]['comparator'], $read->filters[0]['value'], $read->filters[0]['resolved']]);
        self::assertSame('7000 power or more', $read->filters[0]['source']['text']);
        self::assertSame([], $this->schemaErrors($read->filters[0], 'Filter'));
    }

    /** Any other epithet opening the span still opens a group: `[Koala] or [Monkey.D.Luffy]` is a headless group. */
    public function testANameOpeningTheSpanStillOpensAGroup(): void
    {
        $read = $this->readIn('OP12-087', '[Koala] or');

        self::assertSame(SelectorReading::Selection, $read->reading);
    }

    /** @return iterable<string, array{string, string, list<string>}> */
    public static function conjunctions(): iterable
    {
        yield 'base power and a type' => ['EB05-059', 'all of your Characters', ['base_power', 'type']];
        yield 'power and a type' => ['ST35-004', 'up to 1 Character card with 4000', ['power', 'type']];
        yield 'cost and a type including' => ['OP17-012', 'up to 1 card with a cost of 1', ['cost', 'type_including']];
        yield 'power and a type including' => ['OP16-005', 'a Character with 8000', ['power', 'type_including']];
    }

    /**
     * `and` between two complements: two filters, both required — what `Selector.filters` says; nothing skipped.
     *
     * @param list<string> $filters
     */
    #[DataProvider('conjunctions')]
    public function testTheConjunctionBetweenTwoComplementsGivesTwoFilters(
        string $card,
        string $at,
        array $filters,
    ): void {
        $read = $this->readIn($card, $at);

        self::assertSame($filters, array_column(self::node($read)['filters'], 'filter'));
        self::assertTrue($read->isFullyResolved(), (string) json_encode($read->node));
        self::assertSame([], $this->schemaErrors(self::node($read)));
    }

    /** `or` between two filters is the `FilterAny` of the schema 1.2 (E4/2.3.2): the card meets one of them. */
    public function testTheCoordinatorBetweenTwoFiltersIsAnAlternative(): void
    {
        $read = $this->readIn('EB03-046', 'a Character with a cost of 0');
        $any = self::node($read)['filters'][0] ?? [];

        self::assertTrue($read->isFullyResolved(), (string) json_encode($read->node));
        self::assertCount(1, self::node($read)['filters']);
        self::assertSame([['cost', 'equal', 0], ['cost', 'or_more', 8]], array_map(
            static fn (array $filter): array => [$filter['filter'], $filter['comparator'], $filter['value']],
            $any['any'] ?? [],
        ));
        self::assertSame('with a cost of 0 or with a cost of 8 or more', $any['source']['text'] ?? null);
        self::assertSame([], $this->schemaErrors(self::node($read)));
    }

    /**
     * `and` between two names before the category, under `all`, is a union — one name filter of either value (ADR
     * 0268, E4/5.1.23; this test held it unread until then); under any other quantity it asks for two cards and stays
     * unread.
     */
    public function testTheConjunctionBetweenTwoEpithetsUnderAllIsAUnion(): void
    {
        $node = self::node($this->readIn('ST26-001', 'all of your [San-Gorou]'));

        self::assertTrue($node['resolved']);
        self::assertSame(['San-Gorou', 'Sanji'], array_column($node['filters'][0]['value']['any'] ?? [], 'text'));
        self::assertFalse(self::node($this->read('up to 1 [San-Gorou] and [Sanji] Character'))['resolved'] ?? true);
    }

    /** `your or your opponent's Life cards`: the zone of either player — no owner, the source over both. */
    public function testACoordinatedOwnerIsTheZoneOfEitherPlayer(): void
    {
        $read = $this->readIn('EB02-053', 'up to 1 card from');

        self::assertSame('source', $read->direction);
        self::assertIsArray($read->zone);
        $zone = $read->zone;
        self::assertSame(['life_zone', null, 'top'], [$zone['zone'], $zone['owner'], $zone['position']]);
        self::assertSame("from the top of your or your opponent's Life cards", $read->zone['source']['text'] ?? null);
        self::assertTrue($read->isFullyResolved());
    }

    /** `your 1 active Leader`: the owner printed before the quantity. */
    public function testAnOwnerBeforeTheQuantity(): void
    {
        $read = $this->readIn('EB01-004', 'your 1 active Leader');

        $node = self::node($read);
        self::assertSame('your 1 active Leader', $node['source']['text']);
        self::assertSame(['your', 'exactly_n', 1, ['leader']], [$node['owner'], $node['quantity']['quantity'],
            $node['quantity']['value'], $node['categories']]);
        self::assertSame('state', $node['filters'][0]['filter']);
        self::assertTrue($read->isFullyResolved());
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function appositions(): iterable
    {
        yield 'your Leader [Shirahoshi]' => ['EB05-020', 'your Leader [Shirahoshi]', 'Shirahoshi'];
        yield 'your Character [Bonk Punch]' => ['OP09-012', 'your Character [Bonk Punch]', 'Bonk Punch'];
        yield 'the Character [Captain John]' => ['OP17-044', 'the Character [Captain John]', 'Captain John'];
    }

    /** A card name printed right after the category is that group's `name` filter. */
    #[DataProvider('appositions')]
    public function testANameAfterTheCategory(string $card, string $at, string $name): void
    {
        $read = $this->readIn($card, $at);

        $filter = self::node($read)['filters'][0];
        self::assertSame($at, self::node($read)['source']['text']);
        self::assertSame(['name', $name], [$filter['filter'], $filter['value']['text']]);
        self::assertTrue($read->isFullyResolved());
    }

    /** @return iterable<string, array{string, string, list<string>, list<string>}> */
    public static function anotherOne(): iterable
    {
        yield 'no other [Itomimizu]' => ['OP07-060', 'no other [Itomimizu]', ['other_than', 'name'], []];
        yield 'no other [Cavendish] Characters' => ['EB01-012', 'no other [Cavendish]', ['other_than', 'name'],
            ['character']];
        yield 'with a base cost after it' => ['OP12-102', 'no other [Shirahoshi]', ['other_than', 'name', 'base_cost'],
            []];
    }

    /**
     * `other [X]`, the elliptic form of `other than`: another card named so — the card itself excluded (value null),
     * the name the group's. `other than [X]` keeps the name as its value.
     *
     * @param list<string> $filters
     * @param list<string> $categories
     */
    #[DataProvider('anotherOne')]
    public function testTheEllipticOtherQualifiesTheName(
        string $card,
        string $at,
        array $filters,
        array $categories,
    ): void {
        $read = $this->readIn($card, $at);

        $node = self::node($read);
        self::assertSame($filters, array_column($node['filters'], 'filter'));
        self::assertNull($node['filters'][0]['value']);
        self::assertSame($categories, $node['categories']);
        self::assertSame(['exactly_n', 0], [$node['quantity']['quantity'], $node['quantity']['value']]);
        self::assertTrue($read->isFullyResolved(), (string) json_encode($read->node));
    }

    public function testOtherThanANameKeepsTheName(): void
    {
        $read = $this->readIn('EB02-047', 'up to 1 Character card');
        $other = array_values(array_filter(
            self::node($read)['filters'],
            static fn (array $filter): bool => $filter['filter'] === 'other_than',
        ))[0];

        self::assertSame('name', $other['value']['reference'] ?? null);
    }

    /**
     * `this card's [Main] effect`: the schema 1.1 has no node for the effect OF a card — the possessed words are
     * `_unparsed`, the group unresolved and no longer possessive; nothing is forced.
     */
    public function testWhatAPossessivePossessesIsLeftUnresolved(): void
    {
        $read = $this->readIn('EB01-020', "this card's [Main] effect", 'triggerText');

        self::assertFalse($read->possessive);
        self::assertSame("this card's [Main] effect", self::node($read)['source']['text'] ?? null);
        self::assertSame('[Main] effect', self::node($read)['_unparsed'][0]['text'] ?? null);
        self::assertFalse(self::node($read)['resolved']);
        self::assertSame([], $this->schemaErrors(self::node($read)));
    }

    /** What is not an effect stays the caller's: `the opponent's Character`, `your Leader's card name`. */
    public function testAPossessiveFollowedByAnythingElseStillEndsTheGroup(): void
    {
        self::assertSame("your Leader's", self::node($this->readIn('OP16-015', "your Leader's card"))['source']['text']);
        // « the opponent's » is a form of the owner `opponents` since E4/5.1.31 (lexicon 1.33): no possessive.
        $read = $this->readIn('OP04-047', "the opponent's Character you");
        self::assertFalse($read->possessive);
        self::assertSame('opponents', self::node($read)['owner'] ?? null);
    }

    /** @return array<string, mixed> */
    private static function node(ParsedSelector $read): array
    {
        self::assertIsArray($read->node, 'a group is read');

        return $read->node;
    }
}
