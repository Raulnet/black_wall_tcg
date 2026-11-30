<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Golden;

use App\Plugin\OnePieceCardGame\Ast\Assembly\CardFace;
use App\Plugin\OnePieceCardGame\Ast\Assembly\TrackedCardCorpus;
use App\Plugin\OnePieceCardGame\Ast\Cost\OnePieceCostParser;
use App\Plugin\OnePieceCardGame\Ast\Instruction\OnePieceInstructionParser;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstAssembler;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstValidator;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\OnePieceEffectSegmenter;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The golden tests of the Set `OP-08`** (one-piece E4/5.1.11, ADR 0237): twenty cards whose artifact was read node
 * by node against the printed English text and is compared WHOLE to what the compiler produces — one card per form the
 * Set taught the compiler and per family it named. What each card says and what its artifact carries is written in
 * `src/Plugin/OnePieceCardGame/document/ast/op-08.md#tests-dor`.
 *
 * A golden artifact is what the compiler reads TODAY; a remainder it keeps is a family named in `op-08.md`, and the
 * day a parser or the schema reads it, the fixture moves — the move is the result.
 */
final class EighthSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-08';
    private const PRODUCED_BY = '5.1.11';

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.11). */
    private const FORMS = ['has_cost', 'coordinated_names', 'named_branch', 'player_count', 'filter_after_zone',
        'bounding_relative', 'each_recipient', 'alternative_event', 'attack_tax', 'split_selection',
        'deck_construction_rule', 'none_of_prohibition', 'keyword_effect'];

    private ?TrackedCardCorpus $corpus = null;

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function fixtures(): iterable
    {
        foreach (glob(self::GOLDEN . '/*.json') ?: [] as $file) {
            $fixture = json_decode((string) file_get_contents($file), true);
            if ($fixture['producedBy'] === self::PRODUCED_BY) {
                yield $fixture['card'] => [$fixture];
            }
        }
    }

    /** @param array<string, mixed> $fixture */
    #[DataProvider('fixtures')]
    public function testTheArtifactIsTheGoldenOne(array $fixture): void
    {
        $number = (string) $fixture['card'];
        $face = $this->corpus()->face($number);

        self::assertNotNull($face, $number);
        self::assertSame('OP-08', $fixture['set']);
        self::assertStringStartsWith('OP08-', $number);
        self::assertSame(
            [$fixture['english']['text'], $fixture['english']['triggerText']],
            [$face->text, $face->triggerText],
            "{$number}: the golden face is the tracked corpus's",
        );
        self::assertSame(self::canonical($fixture['artifact']), self::canonical($this->artifact($number)), $number);
    }

    public function testEveryFormAndFamilyHasAGoldenCard(): void
    {
        $covers = [];
        foreach (self::fixtures() as [$fixture]) {
            array_push($covers, ...$fixture['covers']);
        }

        self::assertCount(20, iterator_to_array(self::fixtures()));
        foreach (self::FORMS as $covered) {
            self::assertContains($covered, $covers, "a golden card covers {$covered}");
        }
    }

    /**
     * « If the trashed card has a cost of 6 or more » — the filter the predicate `has` reads, printed without « with »,
     * as « If your Leader has the {X} type » reads its type.
     */
    public function testACostThePredicateHasReads(): void
    {
        $condition = $this->artifact('OP08-096')['text'][0]['instructions'][1]['condition'];

        self::assertSame(['has', 'cost', 'or_more', 6, 't0.i0.target', true], [$condition['predicate'],
            $condition['object']['filter'], $condition['object']['comparator'], $condition['object']['value'],
            $condition['subject']['refersTo'], $condition['resolved']]);
    }

    /**
     * « If you have [Kuromarimo] and [Chess] in your trash » — two leaves, the player and the predicate recopied, the
     * zone printed once held by both. The guard: a name followed by anything but a zone (« [Portgas.D.Ace] and
     * [Monkey.D.Luffy] Characters with 6000 base power », `ST30-016`) is not two bare names, and stays unread.
     */
    public function testTwoCardNamesAPlayerHas(): void
    {
        $condition = $this->artifact('OP08-006')['text'][0]['condition'];
        $guard = $this->artifact('ST30-016')['text'][0]['instructions'][1]['condition'];

        self::assertSame(['and', true], [$condition['operator'], $condition['resolved']]);
        foreach ($condition['operands'] as $leaf) {
            self::assertSame(['has', ['self_player'], 'trash_zone', 'your'], [$leaf['predicate'],
                $leaf['subject']['categories'], $leaf['object']['zone']['zone'], $leaf['object']['zone']['owner']]);
        }
        self::assertSame(['Kuromarimo', 'Chess'], array_map(
            static fn (array $leaf): string => $leaf['object']['filters'][0]['value']['text'],
            $condition['operands'],
        ));
        self::assertFalse($guard['resolved']);
    }

    /**
     * « reveal up to 1 card with a type including "Whitebeard Pirates" or [Monkey.D.Luffy] » — a `FilterAny` of the
     * type and the name, over any card. Over another category, the name's branch would take that category too, which
     * the text does not say: since E4/5.1.24 (schema 1.9) the two descriptions are two branches of one group (`any`),
     * the name's with no category.
     */
    public function testACardNameAsTheSecondBranchOfAnAlternative(): void
    {
        $target = $this->artifact('OP08-053')['text'][0]['instructions'][1]['target'];
        $guard = $this->assembled('OP08-117', "[Main] K.O. up to 1 of your opponent's Characters with a cost of 3 or "
            . 'less or [Kuromarimo].')['text'][0]['instructions'][0];

        self::assertSame(['card'], $target['categories']);
        self::assertSame(['type_including', 'name'], array_column($target['filters'][0]['any'], 'filter'));
        self::assertTrue($target['resolved']);
        self::assertTrue($guard['resolved']);
        self::assertSame([['character'], []], array_column($guard['target']['any'], 'categories'));
        self::assertSame(['cost', 'name'], [$guard['target']['any'][0]['filters'][0]['filter'],
            $guard['target']['any'][1]['filters'][0]['filter']]);
    }

    /** « with a cost equal to or less than your number of Life cards » — the player before the count owns it. */
    public function testAPlayerBeforeTheMarkerOfACount(): void
    {
        $filter = $this->artifact('OP08-102')['text'][0]['instructions'][0]['target']['filters'][0];

        self::assertSame(['cost', 'or_less', 'your', ['life_card']], [$filter['filter'], $filter['comparator'],
            $filter['value']['counted']['owner'], $filter['value']['counted']['categories']]);
    }

    /**
     * « play up to 1 [Charlotte Katakuri] from your hand with a cost of 3 or more that is equal to or less than the
     * number of DON!! cards on your opponent's field » — the filters printed after the zone the card comes from, and
     * the relative that bounds the cost: two `cost` filters, the second compared to a count.
     */
    public function testAFilterAfterTheZoneAndARelativeThatBoundsIt(): void
    {
        $instruction = $this->artifact('OP08-062')['text'][0]['instructions'][0];
        $filters = $instruction['target']['filters'];

        self::assertSame(['hand_zone', true], [$instruction['from']['zone'], $instruction['resolved']]);
        self::assertSame(['name', 'cost', 'cost'], array_column($filters, 'filter'));
        self::assertSame([3, 'or_more', 'or_less', 'opponents'], [$filters[1]['value'], $filters[1]['comparator'],
            $filters[2]['comparator'], $filters[2]['value']['counted']['zone']['owner']]);
    }

    /**
     * The guard against « the other »: after the definite, the elliptic `other` is the card a selection's first
     * instruction did not take, never « a card other than this one » — an `other_than` with no value would be resolved
     * and false; it stays unread (`split_selection`), while « no other [Black Maria] Characters » keeps its reading.
     */
    public function testTheOtherIsNotTheExclusionOfTheCardItself(): void
    {
        $other = $this->artifact('OP08-118')['text'][0]['instructions'][2]['target'];
        $kept = $this->artifact('OP08-074')['text'][0]['instructions'][0]['condition'];

        self::assertFalse($other['resolved']);
        self::assertFalse($this->artifact('OP06-086')['text'][0]['instructions'][3]['target']['resolved']);
        self::assertTrue($kept['resolved']);
    }

    /** @return array<string, mixed> */
    private function artifact(string $number): array
    {
        $face = $this->corpus()->face($number);
        self::assertNotNull($face, $number);
        $artifact = $this->assemble($number, $face);
        $validation = (new OnePieceAstValidator(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'))
            ->validate($artifact, $face->text, $face->triggerText);
        self::assertSame([], array_map('strval', $validation->violations), $number);

        return $artifact;
    }

    /**
     * An artifact assembled from a text the corpus does not print, under a number it does — a guard with no card.
     *
     * @return array<string, mixed>
     */
    private function assembled(string $number, string $text): array
    {
        return $this->assemble($number, new CardFace('en', $text, null));
    }

    /** @return array<string, mixed> */
    private function assemble(string $number, CardFace $face): array
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';
        if ($this->assembler === null) {
            $lexicon = new OnePieceLexicon($dictionary);
            $selectors = new OnePieceSelectorParser($lexicon, $dictionary);
            $this->assembler = new OnePieceAstAssembler(
                $lexicon,
                new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . '/keywords.json')),
                new OnePieceEffectSegmenter($lexicon, $dictionary),
                new OnePieceInstructionParser($lexicon, $selectors, $dictionary),
                new OnePieceCostParser($lexicon, $selectors, $dictionary),
                $this->corpus(),
                $dictionary,
            );
        }

        return $this->assembler->assemble($number, $face);
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function canonical(array $node): array
    {
        if (!array_is_list($node)) {
            ksort($node);
        }

        return array_map(
            static fn (mixed $value): mixed => \is_array($value) ? self::canonical($value) : $value,
            $node,
        );
    }

    private function corpus(): TrackedCardCorpus
    {
        return $this->corpus ??= new TrackedCardCorpus(
            self::PLUGIN . '/Cards/cards.normalized.json',
            self::PLUGIN . '/Resources/Dictionary',
        );
    }
}
