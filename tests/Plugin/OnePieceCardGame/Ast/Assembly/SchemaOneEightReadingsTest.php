<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Assembly;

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
 * **The schema 1.8** (one-piece E4/5.1.5, ADR 0227, 0228, 0229, 0230), on cards that print each form, against their
 * English text:
 *
 * - one GOLDEN test per form, the whole artifact read by hand — whose turn it is and a sum chosen with no number
 *   (OP17-119), two counts and their offset (EB05-033), the second count elided (EB02-035), an instruction deferred,
 *   its stop condition and « the same number of … as » (OP08-074), a stop condition alone (OP14-054), a sum with its
 *   quantity printed (OP09-018), a complement between commas after two descriptions (OP16-001) — `golden/{Set}/`,
 *   `producedBy` 5.1.5; the two declared windows of 5.1.2 (OP12-081, OP16-048) carry the mark;
 * - the limits of each reading, on the cards that print the neighbouring form.
 */
final class SchemaOneEightReadingsTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden';

    private ?TrackedCardCorpus $corpus = null;

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function goldens(): iterable
    {
        foreach (glob(self::GOLDEN . '/*/*.json') ?: [] as $file) {
            $fixture = json_decode((string) file_get_contents($file), true);
            if (\is_array($fixture) && ($fixture['producedBy'] ?? null) === '5.1.5') {
                yield $fixture['card'] => [$fixture];
            }
        }
    }

    /** @param array<string, mixed> $fixture */
    #[DataProvider('goldens')]
    public function testTheArtifactIsTheGoldenOne(array $fixture): void
    {
        $number = (string) $fixture['card'];
        $face = $this->corpus()->face($number);

        self::assertNotNull($face, $number);
        self::assertSame(
            [$fixture['english']['text'], $fixture['english']['triggerText']],
            [$face->text, $face->triggerText],
        );
        self::assertSame(self::canonical($fixture['artifact']), self::canonical($this->artifact($number)), $number);
    }

    public function testEveryFormHasItsGoldenCard(): void
    {
        $covers = [];
        foreach (glob(self::GOLDEN . '/*/*.json') ?: [] as $file) {
            array_push($covers, ...(array) (json_decode((string) file_get_contents($file), true)['covers'] ?? []));
        }
        $forms = ['condition_turn', 'selection_total', 'selection_total_chosen', 'count_offset', 'count_comparison',
            'count_comparison_elided', 'deferred_window', 'until', 'same_number', 'declared_window_mark',
            'complement_both_descriptions'];

        foreach ($forms as $form) {
            self::assertContains($form, $covers);
        }
    }

    /** 10.2.12.1: « it is your opponent's turn » has no subject; the clause before « and if » holds no condition. */
    public function testATurnIsAConditionWithNoSubject(): void
    {
        [$first, $second] = $this->artifact('OP17-119')['text'][0]['instructions'];

        self::assertNull($first['condition']);
        self::assertSame(['cost_increase', 12], [$first['modifier']['modifier'], $first['modifier']['value']]);
        self::assertSame([null, 'is', 'opponents_turn', null], [$second['condition']['subject'],
            $second['condition']['predicate'], $second['condition']['turn'], $second['condition']['object']]);
    }

    /** ADR 0229: a bare plural under a sum is chosen; a quantity printed is kept; a sum after « and » is unread. */
    public function testASumBoundsWhatIsChosen(): void
    {
        $chosen = $this->artifact('OP17-119')['text'][1]['instructions'][0]['target'];
        self::assertSame(['chosen', true, null], [$chosen['quantity']['quantity'], $chosen['quantity']['implicit'],
            $chosen['quantity']['source']]);
        self::assertSame(['cost', 'or_less', 4], [$chosen['total']['characteristic'], $chosen['total']['comparator'],
            $chosen['total']['value']]);

        $printed = $this->artifact('OP05-007')['text'][0]['instructions'][0]['target'];
        self::assertSame(['up_to_n', 2, 'power'], [$printed['quantity']['quantity'], $printed['quantity']['value'],
            $printed['total']['characteristic']]);

        // Since E4/5.1.24 (schema 1.9): « with different card names and a total cost of 9 or less » reads both.
        $both = $this->artifact('OP17-118')['text'][1]['instructions'][1]['target'];
        self::assertSame(['card_name', 'cost', 9], [$both['distinct'], $both['total']['characteristic'],
            $both['total']['value']]);
    }

    /** 1.3.6: « at least 3 less than the number in your opponent's hand » — the same cards, the other player's zone. */
    public function testTheSecondCountElidedIsTheFirstGroupInTheZonePrinted(): void
    {
        $object = $this->artifact('OP09-092')['text'][0]['instructions'][0]['condition']['object'];
        $count = $object['quantity']['value'];

        self::assertSame(['or_less', -3], [$object['quantity']['comparator'], $count['offset']]);
        self::assertSame([['card'], 'hand_zone', 'your'], [$object['categories'], $object['zone']['zone'],
            $object['zone']['owner']]);
        self::assertSame([['card'], 'hand_zone', 'opponents'], [$count['counted']['categories'],
            $count['counted']['zone']['zone'], $count['counted']['zone']['owner']]);
        self::assertArrayNotHasKey('offset', $this->artifact('EB02-035')['text'][1]['instructions'][0]['condition']
            ['object']['quantity']['value']);
    }

    /** 6.6.1.1, 7.1.5.2: a window of no phase at the head of a clause defers it; « until the end … » is a duration. */
    public function testAWindowAtTheHeadOfAClauseDefersIt(): void
    {
        $battle = $this->artifact('OP02-064')['text'][0]['instructions'][1];
        self::assertSame(['place', 'at_end_of_battle'], [$battle['verb'], $battle['window']['window']]);

        $turn = $this->artifact('OP08-074')['text'][0]['instructions'][2];
        self::assertSame(['return', 'at_end_of_turn', 'field'], [$turn['verb'], $turn['window']['window'],
            $turn['from']['zone']]);
        self::assertSame('equal', $turn['until']['object']['quantity']['comparator']);

        self::assertStringNotContainsString('"until"', (string) json_encode($this->artifact('OP09-093')));
    }

    /** 8.1.3.1.1, ADR 0257: the mark is on a window declared in a sentence of its own, never under a bracketed one. */
    public function testOnlyADeclaredWindowCarriesTheMark(): void
    {
        self::assertTrue($this->artifact('OP16-048')['text'][1]['windows'][0]['declared']);
        self::assertTrue($this->artifact('OP11-040')['text'][0]['windows'][0]['declared']);
        self::assertStringNotContainsString('"declared"', (string) json_encode($this->artifact('OP11-043')));
        self::assertStringNotContainsString('"declared"', (string) json_encode($this->artifact('OP01-004')));
    }

    /** @return array<string, mixed> */
    private function artifact(string $number): array
    {
        $face = $this->corpus()->face($number);
        $artifact = $this->assemble($number, $face);
        $validation = (new OnePieceAstValidator(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'))
            ->validate($artifact, $face?->text, $face?->triggerText);
        self::assertSame([], array_map('strval', $validation->violations), $number);

        return $artifact;
    }

    /** @return array<string, mixed> */
    private function assemble(string $number, ?CardFace $face): array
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
