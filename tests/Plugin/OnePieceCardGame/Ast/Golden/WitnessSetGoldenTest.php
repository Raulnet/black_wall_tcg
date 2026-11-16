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
 * **The golden tests of the witness Set `OP-01`** (one-piece E4/5.1, ⚖️ E4-8): twenty-two cards whose artifact was
 * read node by node against the printed English text, and is compared WHOLE to what the compiler produces. What each
 * card says and what its artifact carries — the readings judged doubtful included — is written in
 * `src/Plugin/OnePieceCardGame/document/ast/op-01.md#tests-dor`.
 *
 * A golden artifact is not a target the compiler must reach: it is what the compiler reads TODAY, read again by hand.
 * A remainder it keeps (`_unparsed`, `resolved: false`) is a form the schema 1.1 does not represent, named in
 * `op-01.md`; the day the schema carries it, the fixture moves, and the move is the result. A change that moves a
 * fixture without a reason named is the defect these tests exist to see — the one no report sees: a node read
 * `resolved: true` in a wrong sense.
 *
 * The English face of each fixture is the tracked corpus's: a harvest that changes a text is seen here first.
 */
final class WitnessSetGoldenTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-01';

    /** What the Set must cover, one card at least each (⚖️ E4-8); `OP-01` prints no replacement (see below). */
    private const CATEGORIES = ['automatic', 'activated', 'permanent', 'counter', 'trigger', 'cost', 'condition'];

    private static ?TrackedCardCorpus $corpus = null;

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function fixtures(): iterable
    {
        foreach (glob(self::GOLDEN . '/*.json') ?: [] as $file) {
            $fixture = json_decode((string) file_get_contents($file), true);
            yield $fixture['card'] => [$fixture];
        }
    }

    /** @param array<string, mixed> $fixture */
    #[DataProvider('fixtures')]
    public function testTheArtifactIsTheGoldenOne(array $fixture): void
    {
        $number = (string) $fixture['card'];
        $face = self::corpus()->face($number);

        self::assertNotNull($face, $number);
        self::assertSame('OP-01', $fixture['set']);
        self::assertStringStartsWith('OP01-', $number);
        self::assertSame(
            [$fixture['english']['text'], $fixture['english']['triggerText']],
            [$face->text, $face->triggerText],
            "{$number}: the golden face is the tracked corpus's",
        );
        $artifact = self::assemble($number, $face);

        self::assertSame(self::canonical($fixture['artifact']), self::canonical($artifact), $number);
        $validation = (new OnePieceAstValidator(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'))
            ->validate($artifact, $face->text, $face->triggerText);
        self::assertSame([], array_map('strval', $validation->violations), $number);
    }

    public function testTheSetHasTwentyGoldenCardsAndEveryCategory(): void
    {
        $covers = [];
        foreach (self::fixtures() as [$fixture]) {
            array_push($covers, ...$fixture['covers']);
        }

        self::assertGreaterThanOrEqual(20, iterator_count(self::fixtures()));
        foreach (self::CATEGORIES as $category) {
            self::assertContains($category, $covers, "a golden card covers {$category}");
        }
    }

    /**
     * No golden card of `OP-01` is a replacement because the Set prints none (8.1.3.4: « instead »); the category is
     * covered by the fixture `EB04-030` of the assembler, and by the first Set that prints one.
     */
    public function testTheWitnessSetPrintsNoReplacement(): void
    {
        foreach (self::corpus()->numbers() as $number) {
            if (!str_starts_with($number, 'OP01-')) {
                continue;
            }
            $face = self::corpus()->face($number);
            self::assertNotNull($face, $number);
            self::assertStringNotContainsString('instead', ($face->text ?? '') . ($face->triggerText ?? ''), $number);
        }
    }

    /** @return array<string, mixed> */
    private static function assemble(string $number, CardFace $face): array
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';
        $lexicon = new OnePieceLexicon($dictionary);
        $selectors = new OnePieceSelectorParser($lexicon, $dictionary);

        return (new OnePieceAstAssembler(
            $lexicon,
            new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . '/keywords.json')),
            new OnePieceEffectSegmenter($lexicon, $dictionary),
            new OnePieceInstructionParser($lexicon, $selectors, $dictionary),
            new OnePieceCostParser($lexicon, $selectors, $dictionary),
            self::corpus(),
            $dictionary,
        ))->assemble($number, $face);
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

        return array_map(static fn (mixed $value): mixed => \is_array($value) ? self::canonical($value) : $value, $node);
    }

    private static function corpus(): TrackedCardCorpus
    {
        return self::$corpus ??= new TrackedCardCorpus(
            self::PLUGIN . '/Cards/cards.normalized.json',
            self::PLUGIN . '/Resources/Dictionary',
        );
    }
}
