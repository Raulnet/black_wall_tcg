<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\UnknownLexiconLanguage;
use App\Plugin\OnePieceCardGame\Ast\Selector\AnaphoraKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * **The selector parser of the One Piece text compiler** (one-piece E4/2.3) on REAL texts of the tracked corpus: the
 * most frequent noun groups of the census, the three traps it measured, each filter, a composition, a zone with its
 * position, the anaphoras, a group it cannot read, the ambiguities and their criterion, the readings that are not a
 * group, the schema, determinism.
 */
final class OnePieceSelectorParserTest extends SelectorTestCase
{
    /**
     * The census's most frequent whole groups (`selectors`), each on a card that prints it: the source read, the
     * quantity, the owner, the categories.
     *
     * @return iterable<string, array{string, string, string, ?string, ?string, list<string>}>
     */
    public static function frequentGroups(): iterable
    {
        yield 'N card' => ['EB01-002', '1 card from your hand', '1 card', 'exactly_n', null, ['card']];
        yield 'N cards' => ['OP01-016', '5 cards from the top', '5 cards', 'exactly_n', null, ['card']];
        yield 'this Character' => ['EB01-003', 'this Character gains', 'this Character', null, 'this', ['character']];
        yield 'your Leader' => ['EB01-002', 'your Leader or 1', 'your Leader', null, 'your', ['leader']];
        yield "up to N of your opponent's Characters with a cost of N or less" => ['EB01-010', 'up to 1 of', "up to 1 of your opponent's Characters with 6000 base power or less", 'up_to_n', 'opponents', ['character']];
        yield "up to N of your opponent's Characters" => ['OP01-063', 'up to 1 card from', 'up to 1 card', 'up_to_n', null, ['card']];
        yield 'the rest' => ['OP01-016', 'the rest', 'the rest', null, 'definite', ['rest_of_cards']];
        yield 'your opponent' => ['OP01-105', 'your opponent reveals', 'your opponent', null, null, ['opponent_player']];
        yield 'up to N DON!! card' => ['EB01-002', 'up to 1 rested', 'up to 1 rested DON!! card', 'up_to_n', null, ['don_card']];
        yield 'This Character' => ['OP03-008', 'This Character', 'This Character', null, 'this', ['character']];
        yield 'Up to N of your Leader or Character cards' => ['OP01-029', 'Up to 1 of', 'Up to 1 of your Leader or Character cards', 'up_to_n', 'your', ['leader_or_character']];
        yield 'all of your' => ['EB03-037', 'all of your', 'all of your {ODYSSEY} type Leader and Character cards', 'all', 'your', ['leader_or_character']];
    }

    /** @param list<string> $categories */
    #[DataProvider('frequentGroups')]
    public function testAFrequentGroupOfTheCensus(
        string $card,
        string $at,
        string $source,
        ?string $quantity,
        ?string $owner,
        array $categories,
    ): void {
        $read = $this->readIn($card, $at);

        self::assertSame(SelectorReading::Selection, $read->reading);
        self::assertTrue($read->isFullyResolved(), (string) json_encode($read->node));
        self::assertSame($source, $read->node['source']['text'] ?? null);
        self::assertSame($quantity, $read->node['quantity']['quantity'] ?? null);
        self::assertSame($owner, $read->node['owner'] ?? null);
        self::assertSame($categories, $read->node['categories'] ?? null);
    }

    public function testYourLifeCardsIsACategoryAtTheHeadOfAGroupAndAZoneAfterAPosition(): void
    {
        // EB01-040 « turn 1 card from the top of your Life cards face-up »: after a position, the zone.
        $card = $this->readIn('EB01-040', '1 card from the top');
        self::assertSame(['card'], $card->node['categories'] ?? null);
        self::assertSame('source', $card->direction);
        self::assertSame(['life_zone', 'your', 'top'], [$card->zone['zone'] ?? null, $card->zone['owner'] ?? null,
            $card->zone['position'] ?? null]);
        // EB01-059 « trash cards from the top of your Life cards »: opened by « your », the category.
        $group = $this->read('your Life cards to your hand');
        self::assertSame(['life_card'], $group->node['categories'] ?? null);
        self::assertSame('your', $group->node['owner']);
        // Opening the span with nothing before it, the zone cannot be meant — it needs a direction, a position or a
        // zone owner before it (E4/5.1.1, OP02-004 « you cannot add Life cards to your hand »): the category.
        $alone = $this->read('Life cards to your hand');
        self::assertSame(SelectorReading::Selection, $alone->reading);
        self::assertSame(['life_card'], $alone->node['categories'] ?? null);
        self::assertNull($alone->node['owner']);
        // A choice with a verb (`rest`) is still left with both candidates: there, the verb.
        $rest = $this->read('rest up to 1 of your opponent\'s Characters');
        self::assertSame(SelectorReading::None, $rest->reading);
        self::assertEquals(
            [new LexiconEntry('instructions', 'rest'), new LexiconEntry('selector', 'rest_of_cards')],
            $rest->candidates,
        );
    }

    /** @return iterable<string, array{string, string}> */
    public static function opponentsPossessive(): iterable
    {
        yield 'turn' => ['OP17-119', "your opponent's turn"];
        yield 'next End Phase' => ['EB03-017', "your opponent's next End Phase"];
    }

    #[DataProvider('opponentsPossessive')]
    public function testYourOpponentsAloneIsAPlayersPossessiveNotACardSelector(string $card, string $at): void
    {
        $read = $this->readIn($card, $at);

        self::assertSame(SelectorReading::Determiner, $read->reading);
        self::assertSame('opponents', $read->owner);
        self::assertNull($read->node);
        self::assertSame(3, $read->consumed, 'only the possessive is consumed');
    }

    public function testYourOpponentsHandIsAZone(): void
    {
        $read = $this->readIn('OP01-105', "your opponent's hand");

        self::assertSame(SelectorReading::Zone, $read->reading);
        self::assertNull($read->node);
        self::assertSame(['hand_zone', 'opponents'], [$read->zone['zone'] ?? null, $read->zone['owner'] ?? null]);
    }

    public function testNOrLessLifeCardsIsACountNotASelection(): void
    {
        $read = $this->readIn('EB01-003', '2 or less Life cards');

        self::assertSame(SelectorReading::Count, $read->reading);
        self::assertSame(
            ['quantity' => 'exactly_n', 'value' => 2, 'comparator' => 'or_less', 'implicit' => false,
                'source' => ['text' => '2 or less', 'start' => 102, 'end' => 111]],
            $read->node['quantity'] ?? null,
        );
        self::assertSame(['life_card'], $read->node['categories']);
    }

    /**
     * One filter of each characteristic the dictionary lists, on a card that prints it: the filter, its comparator,
     * its value, its value max.
     *
     * @return iterable<string, array{string, string, int, list<mixed>, 4?: string}>
     */
    public static function filters(): iterable
    {
        yield 'cost or less' => ['EB04-030', 'up to 1 of', 0, ['cost', 'or_less', 7, null, true]];
        yield 'cost equal' => ['EB01-045', 'a Character with', 0, ['cost', 'equal', 0, null, true]];
        yield 'cost between (compound)' => ['EB03-060', 'up to 1 card with', 0, ['cost', 'between', 2, 8, true]];
        yield 'base cost' => ['EB03-036', 'up to 2 of', 0, ['base_cost', 'or_less', 3, null, true]];
        yield 'power' => ['EB05-001', 'up to 2 Character', 0, ['power', 'or_less', 2000, null, true]];
        yield 'base power' => ['EB01-010', 'up to 1 of', 0, ['base_power', 'or_less', 6000, null, true]];
        yield 'type' => ['OP04-111', '1 of your {Homies}', 0, ['type', null,
            ['reference' => 'type', 'text' => 'Homies', 'target' => null], null, true]];
        yield 'other than this Character, after a type' => ['OP04-111', '1 of your {Homies}', 1,
            ['other_than', null, null, null, true]];
        yield 'type including' => ['EB02-047', 'up to 1 Character card', 0, ['type_including', null,
            ['reference' => 'type', 'text' => 'CP', 'target' => null], null, true]];
        yield 'a cost after an and' => ['EB02-047', 'up to 1 Character card', 1, ['cost', 'or_less', 5, null, true]];
        yield 'other than a name' => ['EB02-047', 'up to 1 Character card', 2, ['other_than', null,
            ['reference' => 'name', 'text' => 'Blueno', 'target' => null], null, true]];
        yield 'other than this Character' => ['OP01-094', 'all Characters', 0, ['other_than', null, null, null, true]];
        yield 'name' => ['EB01-044', 'Up to 1 of', 0, ['name', null,
            ['reference' => 'name', 'text' => 'Spandam', 'target' => null], null, true]];
        yield 'two names' => ['OP09-045', 'a [Buggy]', 0, ['name', null, ['any' => [
            ['reference' => 'name', 'text' => 'Buggy', 'target' => null],
            ['reference' => 'name', 'text' => 'Mohji', 'target' => null],
        ]], null, true]];
        yield 'state rested' => ['OP04-038', "up to 1 of your opponent's rested", 0, ['state', null, ['state' => 'rested'], null, true]];
        yield 'state active' => ['EB03-006', 'your active', 0, ['state', null, ['state' => 'active'], null, true]];
        yield 'keyword' => ['OP03-002', 'a [Blocker]', 0, ['has_keyword', null, ['keyword' => 'blocker'], null, true]];
        yield 'colour, its value of OnePieceColor' => ['OP01-005', 'up to 1 red', 0, ['color', null,
            ['color' => 'rouge'], null, true]];
        yield 'attribute, its value of OnePieceAttribute' => ['EB03-014', 'your <Slash>', 0, ['attribute', null,
            ['attribute' => 'tranche'], null, true]];
        yield 'attribute between full-width chevrons' => ['OP11-006', "up to 1 of your opponent's ＜Special＞", 0,
            ['attribute', null, ['attribute' => 'special'], null, true]];
        yield 'Counter, after the negation' => ['EB01-001', 'All of', 1, ['has_counter', null, null, null, true]];
        yield 'keyword after with a' => ['EB03-059', 'up to 1 Character card', 0, ['has_keyword', null,
            ['keyword' => 'trigger'], null, true]];
        yield 'keyword after and a' => ['EB04-027', 'up to 1 Character card', 1, ['has_keyword', null,
            ['keyword' => 'trigger'], null, true], 'triggerText'];
    }

    /** @param list<mixed> $expected */
    #[DataProvider('filters')]
    public function testAFilter(string $card, string $at, int $index, array $expected, string $field = 'text'): void
    {
        $read = $this->readIn($card, $at, $field);
        $filter = $read->node['filters'][$index] ?? null;

        self::assertIsArray($filter, (string) json_encode($read->node));
        self::assertSame($expected, [$filter['filter'], $filter['comparator'], $filter['value'], $filter['valueMax'],
            $filter['resolved']]);
        self::assertSame(mb_substr(
            $this->face($card, $field),
            $filter['source']['start'],
            $filter['source']['end'] - $filter['source']['start'],
        ), $filter['source']['text']);
    }

    public function testATypeFilterWithTwoTypesIsOneValueAny(): void
    {
        $read = $this->readIn('EB01-002', 'up to 1 of your opponent');
        self::assertSame('opponents', $read->node['owner'] ?? null);

        $filter = $this->parser()->parse(
            $this->tokens('the {Land of Wano} or {Whitebeard Pirates} type,'),
            't0.c',
            'object',
            'text',
            'en',
        );
        self::assertSame(SelectorReading::Filter, $filter->reading);
        self::assertSame(['any' => [
            ['reference' => 'type', 'text' => 'Land of Wano', 'target' => null],
            ['reference' => 'type', 'text' => 'Whitebeard Pirates', 'target' => null],
        ]], $filter->filters[0]['value']);
        self::assertSame([], $this->schemaErrors($filter->filters[0], 'Filter'));
    }

    public function testADeclaredCompositionOfTwoCategories(): void
    {
        $read = $this->readIn('OP10-043', '1 of your');

        self::assertTrue($read->isFullyResolved());
        self::assertSame(['leader', 'stage_card'], $read->node['categories'] ?? null);
        self::assertSame('1 of your {Dressrosa} type Leader or Stage cards', $read->node['source']['text']);
    }

    public function testTheClosingNounIsReadWithTheFirstCategoryOfAComposition(): void
    {
        // OP15-106 « play up to 1 yellow Character or Stage card »: `Character card` or `Stage card`.
        $read = $this->readIn('OP15-106', 'up to 1 yellow', 'triggerText');

        self::assertSame(['character_card', 'stage_card'], $read->node['categories'] ?? null);
        self::assertTrue($read->node['resolved'] ?? false);
        self::assertSame(['color' => 'jaune'], $read->node['filters'][0]['value'] ?? null);
    }

    /** @return iterable<string, array{string, string, list<string>}> */
    public static function compositions(): iterable
    {
        yield 'Leader or Characters' => ['EB05-001', 'up to 1 of your opponent', ['leader', 'character']];
        // « DON!! cards or Characters with a cost of 4 or less » (EB03-061) is two branches since E4/5.1.24 (ADR 0278):
        // the composition is read, then split, the cost on the Characters alone (`SchemaOneNineReadingsTest`).
        yield 'Characters or DON!! cards' => ['OP06-035', 'up to a total of 2', ['character', 'don_card']];
        yield 'Characters or Stages' => ['OP14-021', "up to 1 of your opponent's rested", ['character', 'stage']];
    }

    /** @param list<string> $categories */
    #[DataProvider('compositions')]
    public function testACompositionTheSelectorParserNamedIsDeclared(string $card, string $at, array $categories): void
    {
        $read = $this->readIn($card, $at);

        self::assertSame($categories, $read->node['categories'] ?? null);
        self::assertTrue($read->node['resolved'], (string) json_encode($read->node));
    }

    public function testAnUndeclaredCompositionIsReadUnresolved(): void
    {
        // No card prints « Stages or Leader »: the pair is not declared, never one composition. Since E4/5.1.24
        // (schema 1.9) the two categories are two branches of one group (`any`), the owner printed once on both.
        $read = $this->read('up to 1 of your Stages or Leader.');

        self::assertSame([], $read->node['categories'] ?? null);
        self::assertSame([['stage'], ['leader']], array_column($read->node['any'] ?? [], 'categories'));
        self::assertSame(['your', 'your'], array_column($read->node['any'] ?? [], 'owner'));
    }

    public function testTheNegationOfAFilterIsTheSameFilterNegated(): void
    {
        $counter = $this->readIn('EB01-001', 'All of')->node['filters'][1] ?? [];
        $keyword = $this->readIn('EB03-001', 'up to 1 of your Characters')->node['filters'][0] ?? [];
        $an = $this->readIn('PRB01-001', 'Up to 1 of')->node['filters'][0] ?? [];
        // « one of your Characters with the <Wisdom> attribute and without [Blocker] »: since E4/1.4.3 the attribute is
        // a form (`with the {attribute} attribute`), the group reads both filters, the second one negated.
        $group = $this->readIn('EB05-010', 'one of your Characters')->node;
        $bare = $group['filters'][1] ?? [];
        self::assertTrue($group['resolved'] ?? false);
        self::assertSame(['attribute', ['attribute' => 'sagesse']], [$group['filters'][0]['filter'] ?? null,
            $group['filters'][0]['value'] ?? null]);

        self::assertSame(['has_counter', true, true], [$counter['filter'], $counter['negated'], $counter['resolved']]);
        self::assertSame('without a Counter', $counter['source']['text']);
        self::assertSame(
            ['has_keyword', ['keyword' => 'when_attacking'], true, true],
            [$keyword['filter'], $keyword['value'], $keyword['negated'], $keyword['resolved']],
        );
        self::assertSame(
            ['has_keyword', ['keyword' => 'on_play'], true],
            [$an['filter'], $an['value'], $an['negated']],
        );
        self::assertSame(
            ['has_keyword', ['keyword' => 'blocker'], true],
            [$bare['filter'], $bare['value'], $bare['negated']],
        );
        self::assertFalse($this->readIn('EB02-044', 'up to 1 black')->node['filters'][0]['negated'] ?? true);
    }

    public function testAZoneWithItsPositionAndOrderIsReturnedWithItsDirection(): void
    {
        $read = $this->readIn('OP01-016', 'the rest');

        self::assertSame('the rest', $read->node['source']['text'] ?? null);
        self::assertNull($read->node['zone'] ?? null, 'a destination is the instruction\'s, not the selector\'s');
        self::assertSame('destination', $read->direction);
        self::assertSame([
            'zone' => 'deck_zone', 'owner' => 'your', 'position' => 'bottom', 'order' => 'any_order',
            'source' => ['text' => 'at the bottom of your deck in any order', 'start' => 159, 'end' => 198],
        ], $read->zone);
        self::assertSame([], $this->schemaErrors((array) $read->zone, 'ZoneRef'));
        self::assertSame(\count(self::from($this->tokens($this->face('OP01-016')), 150)) - 1, $read->consumed);
    }

    public function testALocationZoneIsInTheNode(): void
    {
        $read = $this->readIn('OP13-003', '9 or less DON!! cards');

        self::assertSame('location', $read->direction);
        self::assertSame('field', $read->node['zone']['zone'] ?? null);
        self::assertSame('9 or less DON!! cards on your field', $read->node['source']['text'] ?? null);
    }

    public function testAZoneOnItsOwn(): void
    {
        $read = $this->read('from the top of your deck; reveal');

        self::assertSame(SelectorReading::Zone, $read->reading);
        self::assertSame('source', $read->direction);
        self::assertSame(['deck_zone', 'your', 'top'], [$read->zone['zone'] ?? null, $read->zone['owner'] ?? null,
            $read->zone['position'] ?? null]);
    }

    /** @return iterable<string, array{string, string, AnaphoraKind}> */
    public static function anaphoras(): iterable
    {
        yield 'it' => ['OP01-016', 'it to your hand', AnaphoraKind::Pronoun];
        yield 'that card' => ['OP01-029', 'that card', AnaphoraKind::Demonstrative];
        yield 'the rest' => ['OP01-016', 'the rest', AnaphoraKind::Rest];
        yield 'those cards' => ['OP01-105', 'those cards', AnaphoraKind::Demonstrative];
    }

    #[DataProvider('anaphoras')]
    public function testAnAnaphoraIsMarkedAndResolvedByTheCaller(string $card, string $at, AnaphoraKind $kind): void
    {
        $read = $this->readIn($card, $at);

        self::assertSame($kind, $read->anaphora);
        self::assertIsArray($read->node);
        self::assertArrayHasKey('refersTo', $read->node);
        self::assertNull($read->node['refersTo']);
        self::assertNotSame([], $this->schemaErrors((array) $read->node), 'an anaphora needs its referent');
        self::assertSame([], $this->schemaErrors($read->withReferent('t0.i0.target')));
        self::assertSame('t0.i0.target', $read->withReferent('t0.i0.target')['refersTo']);
    }

    public function testAGroupItCannotReadIsReturnedUnresolvedWithItsText(): void
    {
        $read = $this->read('up to 1 additional DON!! card and rest it.');

        self::assertSame(SelectorReading::Selection, $read->reading);
        self::assertFalse($read->node['resolved'] ?? true);
        self::assertSame([['text' => 'additional', 'start' => 8, 'end' => 18]], $read->node['_unparsed']);
        self::assertSame(['don_card'], $read->node['categories']);
        self::assertSame([], $this->schemaErrors((array) $read->node));
    }

    public function testAQuantityWithNoCategoryIsUnresolvedAndAComputedCountIsLeft(): void
    {
        $count = $this->read('the number of DON!! cards on your field is');
        self::assertFalse($count->node['resolved'] ?? true);
        self::assertSame('number of', $count->node['_unparsed'][0]['text'] ?? null);

        $headless = $this->read('up to 1 of your opponent\'s turn');
        self::assertSame(SelectorReading::Selection, $headless->reading);
        self::assertSame([], $headless->node['categories'] ?? null);
        self::assertFalse($headless->node['resolved']);
    }

    /** @return iterable<string, array{string}> */
    public static function notAGroup(): iterable
    {
        yield 'a verb' => ['Draw 2 cards.'];
        yield 'a bare number' => ['7000, and draw'];
        yield 'a comparison' => ['4 or more, draw'];
        yield 'nothing' => [''];
    }

    #[DataProvider('notAGroup')]
    public function testASpanThatOpensNoGroupConsumesNothing(string $text): void
    {
        $read = $this->read($text);

        self::assertSame(SelectorReading::None, $read->reading);
        self::assertSame(0, $read->consumed);
        self::assertNull($read->node);
    }

    public function testRestOpeningTheSpanIsTheVerbsAndLeftWithItsCandidates(): void
    {
        $read = $this->read('rest up to 1 of your opponent\'s Characters');

        self::assertSame(SelectorReading::None, $read->reading);
        self::assertEquals(
            [new LexiconEntry('instructions', 'rest'), new LexiconEntry('selector', 'rest_of_cards')],
            $read->candidates,
        );
    }

    public function testAPossessiveEndsTheGroup(): void
    {
        $read = $this->readIn('EB05-044', "your Leader's type");

        self::assertTrue($read->possessive);
        self::assertSame("your Leader's", $read->node['source']['text'] ?? null);
    }

    public function testAKeywordAfterWithAIsAFormOfHasKeyword(): void
    {
        $read = $this->read('up to 1 Character card with a [Trigger] from your hand');

        self::assertSame('has_keyword', $read->node['filters'][0]['filter'] ?? null);
        self::assertTrue($read->node['filters'][0]['resolved'] ?? false);
        self::assertTrue($read->node['resolved'] ?? false);
        self::assertArrayNotHasKey('_unparsed', (array) $read->node);
        self::assertSame('source', $read->direction);
    }

    public function testACardNameAfterWithAIsNoKeyword(): void
    {
        // `with a {name}` is a form of has_keyword: a card name in its brackets is never read as a name there.
        $read = $this->read('up to 1 Character card with a [Nami] from your hand');

        $filter = $read->node['filters'][0] ?? [];
        self::assertSame(['has_keyword', null, false], [$filter['filter'], $filter['value'], $filter['resolved']]);
    }

    public function testThePrefixMustBeOfTheSection(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->parser()->parse($this->tokens('this Character'), 't0.i0', 'target', 'trigger', 'en');
    }

    public function testAnUnknownLanguageIsRefused(): void
    {
        $this->expectException(UnknownLexiconLanguage::class);
        $this->parser()->parse($this->tokens('this Character'), 't0.i0', 'target', 'text', 'xx');
    }

    /**
     * Every node read at every start of a sample of the corpus passes the `Selector` definition of the schema — an
     * anaphora once the caller gives it a referent —, every zone `ZoneRef`, every filter read alone `Filter`.
     */
    public function testEverySelectorReadOnTheCorpusPassesTheSchema(): void
    {
        $nodes = 0;
        foreach ($this->scan(5) as $read) {
            if ($read->node !== null) {
                $node = self::withoutHandoff($read->anaphora === null ? $read->node : $read->withReferent('t0.i0'));
                self::assertSame([], $this->schemaErrors($node), (string) json_encode($node));
                ++$nodes;
            }
            if ($read->zone !== null) {
                self::assertSame([], $this->schemaErrors($read->zone, 'ZoneRef'), (string) json_encode($read->zone));
            }
            foreach ($read->filters as $filter) {
                self::assertSame([], $this->schemaErrors($filter, 'Filter'), (string) json_encode($filter));
            }
        }
        self::assertGreaterThan(1000, $nodes);
    }

    /**
     * A node without what it hands to the assembler (`_participle`, `_barePlural`, E4/2.3.2): never in an artifact.
     *
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function withoutHandoff(array $node): array
    {
        unset($node[ParsedSelector::PARTICIPLE], $node[ParsedSelector::BARE_PLURAL]);
        foreach ($node as $key => $value) {
            if (\is_array($value)) {
                $node[$key] = self::withoutHandoff($value);
            }
        }

        return $node;
    }

    public function testTheReadingIsDeterministic(): void
    {
        $first = json_encode(array_map(self::dump(...), iterator_to_array($this->scan(40), false)));
        $second = json_encode(array_map(self::dump(...), iterator_to_array($this->scan(40), false)));

        self::assertSame($first, $second);
        self::assertGreaterThan(100, \strlen((string) $first));
    }

    /**
     * The readings at every start (a quantity or an owner form) of one card in `$every` of the corpus.
     *
     * @return \Generator<ParsedSelector>
     */
    private function scan(int $every): \Generator
    {
        $index = 0;
        foreach ($this->faces() as $face) {
            if ($index++ % $every !== 0) {
                continue;
            }
            foreach ([$face['text'] ?? null, $face['triggerText'] ?? null] as $text) {
                if (!\is_string($text)) {
                    continue;
                }
                $tokens = $this->tokens($text);
                for ($i = 0; $i < \count($tokens); ++$i) {
                    $span = \array_slice($tokens, $i);
                    if ($this->parser()->opens($span, 'en') !== null) {
                        $read = $this->parser()->parse($span, 't0.i0', 'target', 'text', 'en');
                        yield $read;
                        $i += max(0, $read->consumed - 1);
                    }
                }
            }
        }
    }

    /** @return list<mixed> */
    private static function dump(ParsedSelector $read): array
    {
        return [$read->reading->value, $read->consumed, $read->node, $read->zone, $read->direction, $read->filters];
    }
}
