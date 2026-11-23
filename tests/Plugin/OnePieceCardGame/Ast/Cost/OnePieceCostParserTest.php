<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Cost;

use App\Plugin\OnePieceCardGame\Ast\Cost\OnePieceCostParser;
use App\Plugin\OnePieceCardGame\Ast\Cost\ParsedCost;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\OnePieceEffectSegmenter;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\SegmentCost;
use App\Plugin\OnePieceCardGame\Ast\Selector\AnaphoraKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The cost parser of the One Piece text compiler** (one-piece E4/2.5, `document/ast/cost.md`), on the English faces
 * of the tracked corpus.
 *
 * The fixtures are the target: the cost of every fixture that carries one is compared to the fixture WHOLE, except
 * `Selector.refersTo` and every `Reference.target`, set to null on both sides — the assembler (E4/3.1) fills them.
 */
final class OnePieceCostParserTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const FIXTURES = __DIR__ . '/../../Fixtures/CardAst/valid';

    private static ?OnePieceCostParser $parser = null;
    private static ?OnePieceTextLexer $lexer = null;
    private static ?OnePieceEffectSegmenter $segmenter = null;

    /** @var array<string, array{text: ?string, triggerText: ?string}>|null */
    private static ?array $faces = null;

    /** @var array<string, mixed>|null */
    private static ?array $schema = null;

    /** @return iterable<string, array{string, string, int, array<string, mixed>}> */
    public static function fixtureCosts(): iterable
    {
        foreach (glob(self::FIXTURES . '/*.json') ?: [] as $file) {
            $fixture = json_decode((string) file_get_contents($file), true);
            foreach (['text', 'trigger'] as $section) {
                foreach ($fixture['artifact'][$section] as $index => $effect) {
                    if ($effect['cost'] !== null) {
                        yield "{$fixture['card']} {$effect['cost']['id']}" => [$fixture['card'], $section, $index,
                            $effect['cost']];
                    }
                }
            }
        }
    }

    /** @param array<string, mixed> $expected */
    #[DataProvider('fixtureCosts')]
    public function testTheCostOfAFixtureIsTheFixture(string $card, string $section, int $index, array $expected): void
    {
        $parsed = self::costs($card, $section)[$index] ?? null;

        self::assertNotNull($parsed, "{$card} has a cost on its effect {$index}");
        self::assertSame(self::comparable($expected), self::comparable($parsed->node));
        self::assertSame([], self::schemaErrors($parsed->node));
    }

    public function testThreeFixturesCarryACost(): void
    {
        self::assertCount(3, iterator_to_array(self::fixtureCosts()));
    }

    /**
     * The most frequent forms of the census's `costs` family, on a card that prints each: the verb, the target's
     * categories, the zones and the state read, the whole cost resolved.
     *
     * @return iterable<string, array{string, string, list<string>, ?string, ?string, ?string}>
     */
    public static function frequentForms(): iterable
    {
        yield 'You may trash N card from your hand' => ['EB02-052', 'trash', ['card'], 'hand_zone', null, null];
        yield 'You may rest this Character' => ['EB01-016', 'rest', ['character'], null, null, null];
        yield 'You may rest N of your DON!! cards' => ['EB03-029', 'rest', ['don_card'], null, null, null];
        yield 'You may trash this Character' => ['EB01-013', 'trash', ['character'], null, null, null];
        yield 'You may add N card from the top or bottom of your Life cards to your hand'
            => ['EB01-056', 'add', ['card'], 'life_zone', 'hand_zone', null];
        yield 'You may trash N cards from your hand' => ['EB04-022', 'trash', ['card'], 'hand_zone', null, null];
        yield 'You may rest this Stage' => ['EB02-009', 'rest', ['stage'], null, null, null];
        yield 'You may add N card from the top of your Life cards to your hand'
            => ['EB05-006', 'add', ['card'], 'life_zone', 'hand_zone', null];
        yield 'You may trash N {T} type card from your hand'
            => ['OP01-059', 'trash', ['card'], 'hand_zone', null, null];
        yield 'You may rest N of your cards' => ['EB04-015', 'rest', ['card'], null, null, null];
        yield 'You may turn N card from the top of your Life cards face-up'
            => ['EB01-040', 'turn_face', ['card'], 'life_zone', null, 'face_up'];
        yield 'You may place N cards from your trash at the bottom of your deck in any order'
            => ['EB02-045', 'place', ['card'], 'trash_zone', 'deck_zone', null];
        yield "You may return N of your Characters to the owner's hand"
            => ['OP07-055', 'return', ['character'], null, 'hand_zone', null];
    }

    /** @param list<string> $categories */
    #[DataProvider('frequentForms')]
    public function testAFrequentFormIsReadWhole(
        string $card,
        string $verb,
        array $categories,
        ?string $from,
        ?string $to,
        ?string $state,
    ): void {
        $parsed = self::firstCost($card);
        $instruction = $parsed->actions()[0]['instruction'] ?? null;

        self::assertTrue($parsed->isFullyResolved(), json_encode($parsed->node, \JSON_UNESCAPED_UNICODE) ?: '');
        self::assertTrue($parsed->node['optional']);
        self::assertCount(1, $parsed->actions());
        self::assertIsArray($instruction);
        self::assertSame($verb, $instruction['verb']);
        self::assertSame($categories, $instruction['target']['categories']);
        self::assertSame($from, $instruction['from']['zone'] ?? null);
        self::assertSame($to, $instruction['to']['zone'] ?? null);
        self::assertSame($state, $instruction['state']);
        self::assertFalse($instruction['optional'], 'the cost is optional, not its instruction');
        self::assertSame([], self::schemaErrors($parsed->node));
    }

    public function testAnOptionalCostAndAMandatoryOne(): void
    {
        $optional = self::firstCost('EB02-052');
        $mandatory = self::firstCost('OP01-003');

        self::assertTrue($optional->node['optional']);
        self::assertSame('You may trash 1 card from your hand', $optional->node['source']['text']);
        self::assertSame('trash 1 card from your hand', $optional->actions()[0]['instruction']['source']['text']);
        self::assertFalse($mandatory->node['optional']);
    }

    public function testTheCircledSymbolCarriesItsDigit(): void
    {
        $action = self::firstCost('OP01-002')->actions()[0];

        self::assertSame('don_rest_symbol', $action['symbol']);
        self::assertSame(2, $action['value']);
        self::assertSame('➁', $action['source']['text']);
    }

    public function testDonMinusCarriesItsValue(): void
    {
        $parsed = self::firstCost('EB01-031');

        self::assertTrue($parsed->isFullyResolved());
        self::assertSame('don_minus_x', $parsed->actions()[0]['keyword']);
        self::assertGreaterThanOrEqual(1, $parsed->actions()[0]['value']);
    }

    public function testTwoActionsJoinedByAndInPrintedOrder(): void
    {
        $parsed = self::firstCost('OP02-092');
        [$first, $second] = array_map(static fn (array $action): array => $action['instruction'], $parsed->actions());

        self::assertTrue($parsed->isFullyResolved());
        self::assertSame(['t0.k.i0', 'trash', null], [$first['id'], $first['verb'], $first['link']]);
        self::assertSame(['t0.k.i1', 'rest', 'and'], [$second['id'], $second['verb'], $second['link']]);
        self::assertSame('rest this Stage', $second['source']['text']);
        self::assertSame('t0.k.i1.target', $second['target']['id']);
    }

    public function testASymbolThenAnOptionalInstruction(): void
    {
        $parsed = self::costs('OP11-070', 'text')[1];
        $instruction = $parsed->actions()[1]['instruction'];

        self::assertTrue($parsed->isFullyResolved());
        self::assertFalse($parsed->node['optional']);
        self::assertSame('don_minus_x', $parsed->actions()[0]['keyword']);
        self::assertTrue($instruction['optional']);
        self::assertSame('You may rest this Character', $instruction['source']['text']);
        self::assertNull($instruction['link'], 'a comma prints no connector');
    }

    public function testTheObjectOfAnElidedVerbTakesThePreviousVerb(): void
    {
        $parsed = self::firstCost('EB02-025');
        $second = $parsed->actions()[1]['instruction'];

        self::assertTrue($parsed->isFullyResolved());
        self::assertSame(['rest', 'and', 'this Character'], [$second['verb'], $second['link'],
            $second['source']['text']]);
    }

    /** `You can trash …:` — `can` is a marker of the `optional` fold (E4/1.4.2): the cost is optional and read. */
    public function testYouCanMakesTheCostOptional(): void
    {
        $parsed = self::firstCost('OP01-031');
        $instruction = $parsed->actions()[0]['instruction'];

        self::assertSame(ParsedCost::RESOLVED, $parsed->status());
        self::assertTrue($parsed->node['optional']);
        self::assertSame(['trash', true], [$instruction['verb'], $instruction['resolved']]);
        self::assertSame([], self::schemaErrors($parsed->node));
    }

    public function testAnIllegibleCostIsReturnedWithItsText(): void
    {
        // EB01-004 was this test's card until the selector parser read an owner before the quantity (E4/2.3.1): the
        // corpus has no illegible cost left, so the text is written here — `reorganize` is no verb of the dictionaries.
        $segment = self::segment('[Activate: Main] You may reorganize your hand: Draw 1 card.')[0];
        self::assertNotNull($segment->cost);
        $parsed = self::parser()->parse($segment->cost, 't0', 'text', 'en');
        $instruction = $parsed->actions()[0]['instruction'];

        self::assertSame(ParsedCost::UNRESOLVED, $parsed->status());
        self::assertFalse($parsed->node['resolved']);
        self::assertNull($instruction['verb']);
        self::assertSame('reorganize your hand', $instruction['_unparsed'][0]['text']);
        self::assertSame([], self::schemaErrors($parsed->node));
    }

    /** `your 1 active Leader`: the owner printed before the quantity (E4/2.3.1) — EB01-004's cost is read whole. */
    public function testAnOwnerBeforeTheQuantityIsRead(): void
    {
        $parsed = self::firstCost('EB01-004');
        $target = $parsed->actions()[0]['instruction']['target'];

        self::assertSame(ParsedCost::RESOLVED, $parsed->status());
        self::assertSame('your 1 active Leader', $target['source']['text']);
        self::assertSame(['your', 'exactly_n', 1, ['leader']], [$target['owner'], $target['quantity']['quantity'],
            $target['quantity']['value'], $target['categories']]);
        self::assertSame([], self::schemaErrors($parsed->node));
    }

    /**
     * `trash 1 of your … Characters or 1 card from your hand`: the second group reads a zone the first does not, which
     * the alternative does not guess (E4/2.4.2) — the rest is kept.
     */
    public function testAHalfReadCostKeepsTheRest(): void
    {
        $parsed = self::firstCost('OP13-079');
        $instruction = $parsed->actions()[0]['instruction'];

        self::assertSame(ParsedCost::PARTIAL, $parsed->status());
        self::assertSame('trash', $instruction['verb']);
        self::assertFalse($instruction['resolved']);
        self::assertSame('or 1 card from your hand', $instruction['_unparsed'][0]['text']);
        self::assertSame([], self::schemaErrors($parsed->node));
    }

    /** `trash 1 card from your hand or rest 1 of your DON!! cards` (E4/2.4.2): a cost offers two actions. */
    public function testACostOfTwoActionsIsAnAlternative(): void
    {
        $parsed = self::firstCost('OP17-020');
        $instruction = $parsed->actions()[0]['instruction'];

        self::assertSame(ParsedCost::RESOLVED, $parsed->status());
        self::assertSame([null, 2], [$instruction['verb'], \count($instruction['choices'])]);
        self::assertSame(['trash', 'rest'], [$instruction['choices'][0][0]['verb'], $instruction['choices'][1][0]['verb']]);
        self::assertSame('or', $instruction['choices'][1][0]['link']);
        self::assertSame([], self::schemaErrors($parsed->node));
    }

    public function testAnAnaphoraIsReturnedWithItsMarkerAndNoReferent(): void
    {
        $parsed = self::firstCost('OP05-080');
        $shuffle = $parsed->actions()[1]['instruction'];

        self::assertSame(['t0.k.i1.target' => AnaphoraKind::Pronoun], $parsed->anaphora);
        self::assertNull($shuffle['target']['refersTo']);
        self::assertFalse($shuffle['resolved']);
    }

    /** Every cost of the corpus with no anaphora is a node the schema 1.1 accepts. */
    public function testEveryCostOfTheCorpusPassesTheSchema(): void
    {
        $costs = 0;
        foreach (array_keys(self::faces()) as $card) {
            foreach (['text', 'trigger'] as $section) {
                foreach (self::costs($card, $section) as $parsed) {
                    ++$costs;
                    if ($parsed->anaphora === []) {
                        self::assertSame([], self::schemaErrors($parsed->node), "{$card} {$parsed->node['id']}");
                    }
                }
            }
        }
        // 972 since E4/5.1.30: the cost of OP17-040, closed by « to activate this effect » and no colon.
        self::assertSame(972, $costs);
    }

    public function testTheSameCostGivesTheSameNodeAndTheTokensReadTheSame(): void
    {
        [$segment, $tokens] = self::segmentCost('OP02-092');
        $once = self::parser()->parse($segment, 't0', 'text', 'en');
        $twice = self::parser()->parse($segment, 't0', 'text', 'en');
        $byTokens = self::parser()->parseTokens($tokens, true, 't0', 'text', 'en');

        self::assertSame(json_encode($once->node), json_encode($twice->node));
        self::assertSame(json_encode($once->node), json_encode($byTokens->node));
    }

    public function testAPrefixOfAnotherSectionIsRefused(): void
    {
        [$segment] = self::segmentCost('OP02-092');

        $this->expectException(\InvalidArgumentException::class);
        self::parser()->parse($segment, 't0', 'trigger', 'en');
    }

    private static function parser(): OnePieceCostParser
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';
        $lexicon = new OnePieceLexicon($dictionary);

        return self::$parser ??= new OnePieceCostParser(
            $lexicon,
            new OnePieceSelectorParser($lexicon, $dictionary),
            $dictionary,
        );
    }

    /** @return array<int, ParsedCost> effect index => its cost */
    private static function costs(string $card, string $section): array
    {
        $text = self::faces()[$card][$section === 'text' ? 'text' : 'triggerText'] ?? null;
        if ($text === null) {
            return [];
        }
        $costs = [];
        foreach (self::segment($text) as $index => $segment) {
            if ($segment->cost !== null) {
                $prefix = ($section === 'text' ? 't' : 'g') . $index;
                $costs[$index] = self::parser()->parse($segment->cost, $prefix, $section, 'en');
            }
        }

        return $costs;
    }

    /** The first cost of a card's text, or of its `[Trigger]` when its text has none. */
    private static function firstCost(string $card): ParsedCost
    {
        $costs = self::costs($card, 'text') ?: self::costs($card, 'trigger');
        self::assertNotSame([], $costs, "{$card} has a cost");

        return $costs[array_key_first($costs)];
    }

    /**
     * The first cost of a card as the segmenter cut it, and its tokens from its start to its end, notes excluded.
     *
     * @return array{SegmentCost, list<\App\Plugin\OnePieceCardGame\Ast\Lexing\Token>}
     */
    private static function segmentCost(string $card): array
    {
        foreach (self::segment((string) self::faces()[$card]['text']) as $segment) {
            if ($segment->cost !== null) {
                $tokens = [];
                foreach ([...$segment->cost->parts] as $part) {
                    if ($part->start >= $segment->cost->start() && $part->end <= $segment->cost->end()) {
                        array_push($tokens, ...$part->tokens);
                    }
                }

                return [$segment->cost, $tokens];
            }
        }
        self::fail("{$card} has no cost.");
    }

    /** @return list<\App\Plugin\OnePieceCardGame\Ast\Segmentation\EffectSegment> */
    private static function segment(string $text): array
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';
        $lexicon = new OnePieceLexicon($dictionary);
        self::$lexer ??= new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . '/keywords.json'));
        self::$segmenter ??= new OnePieceEffectSegmenter($lexicon, $dictionary);

        return self::$segmenter->segment(self::$lexer->lex($text, 'en'))->segments;
    }

    /** @return array<string, array{text: ?string, triggerText: ?string}> */
    private static function faces(): array
    {
        if (self::$faces === null) {
            $corpus = json_decode((string) file_get_contents(self::PLUGIN . '/Cards/cards.normalized.json'), true);
            self::$faces = [];
            foreach ($corpus['cards'] as $card) {
                self::$faces[$card['number']] ??= $card['english'] ?? ['text' => null, 'triggerText' => null];
            }
        }

        return self::$faces;
    }

    /**
     * A node with `refersTo` and every `Reference.target` set to null, its keys sorted: what the comparison reads.
     *
     * @return mixed
     */
    private static function comparable(mixed $node): mixed
    {
        if (!\is_array($node)) {
            return $node;
        }
        $out = [];
        foreach ($node as $key => $value) {
            $out[$key] = $key === 'refersTo' || ($key === 'target' && isset($node['reference'])) ? null
                : self::comparable($value);
        }
        if (!array_is_list($out)) {
            ksort($out);
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return list<string>
     */
    private static function schemaErrors(array $node): array
    {
        self::$schema ??= (array) json_decode(
            (string) file_get_contents(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'),
            true,
        );

        return JsonSchemaSubset::validate($node, ['$ref' => '#/$defs/Cost', '$defs' => self::$schema['$defs']]);
    }
}
