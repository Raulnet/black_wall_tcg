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
 * **The cards that entered the corpus on 22 November** (one-piece E4/5.1.29, E1/4.1.2 and E1/4.1.3), against their
 * English text:
 *
 * - the GOLDEN test of the task (`producedBy` 5.1.29: P-118) — a complement printed after a comma behind ONE object
 *   whose descriptions are joined by `or` bounds the whole group;
 * - the limits: the remainders of the other entered cards stay where they were, each named by a family of the ledger,
 *   and the two cards entered by their English base are read whole.
 */
final class EnteredCardsTest extends TestCase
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
            if (\is_array($fixture) && ($fixture['producedBy'] ?? null) === '5.1.29') {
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

    /** P-118: the cost printed after the comma bounds both descriptions of the alternative; the source follows it. */
    public function testACommaComplementBoundsTheWholeAlternative(): void
    {
        $instruction = $this->artifact('P-118')['text'][0]['instructions'][0];
        $filters = $instruction['target']['filters'];

        self::assertTrue($instruction['resolved']);
        self::assertCount(2, $filters[0]['any']);
        self::assertSame(
            ['cost', 'or_less', 5],
            [$filters[1]['filter'], $filters[1]['comparator'], $filters[1]['value']],
        );
        self::assertSame('hand_zone', $instruction['from']['zone']);
    }

    /**
     * The other entered cards keep their remainder, as text, each named by the ledger — but `P-136` and `P-159`, read
     * since E4/5.1.31 (schema 1.10 `Selector.oneOf` and `Selector.givenTo`).
     */
    public function testTheOtherEnteredCardsKeepTheirRemainder(): void
    {
        $instruction = $this->artifact('P-059')['text'][0]['instructions'][1];
        self::assertSame('for every returned Character', $instruction['_unparsed'][0]['text'] ?? null);
        $recipient = $this->artifact('P-136')['text'][0]['instructions'][0]['recipient'];
        self::assertSame([['leader'], ['character']], array_column($recipient['oneOf'], 'categories'));
        $leaf = $this->artifact('P-159')['text'][0]['instructions'][0]['condition'];
        self::assertSame(
            [['leader'], ['don_card']],
            [$leaf['object']['givenTo']['categories'], $leaf['object']['categories']],
        );
        self::assertFalse($this->artifact('P-088')['trigger'][0]['resolved']);
    }

    /** OP03-009 and ST13-001, entered by their English base (ADR 0315), are read whole. */
    public function testTheCardsEnteredByTheirEnglishBaseAreReadWhole(): void
    {
        foreach (['OP03-009', 'ST13-001'] as $number) {
            $artifact = $this->artifact($number);
            self::assertSame('en', $artifact['language'], $number);
            self::assertTrue($artifact['text'][0]['resolved'], $number);
        }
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
