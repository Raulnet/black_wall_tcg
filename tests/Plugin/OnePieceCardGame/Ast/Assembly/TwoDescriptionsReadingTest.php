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
use PHPUnit\Framework\TestCase;

/**
 * **One card with either of two descriptions** (one-piece E4/5.1.4): « Up to 1 of your {Land of Wano} type Characters
 * or up to 1 of your Characters with a type including "Whitebeard Pirates" » is ONE Character with one characteristic
 * or the other, the `FilterAny` of the schema 1.2 — the golden card `OP17-004` (`golden/OP-17/`, `producedBy` 5.1.4),
 * and the limits of the reading on the cards that print the neighbouring forms.
 */
final class TwoDescriptionsReadingTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-17/OP17-004.json';

    private ?TrackedCardCorpus $corpus = null;

    public function testTheArtifactIsTheGoldenOne(): void
    {
        $fixture = json_decode((string) file_get_contents(self::GOLDEN), true);
        self::assertIsArray($fixture);
        self::assertSame('5.1.4', $fixture['producedBy']);
        self::assertContains('two_descriptions', $fixture['covers']);
        $face = $this->corpus()->face('OP17-004');

        self::assertNotNull($face);
        self::assertSame(
            [$fixture['english']['text'], $fixture['english']['triggerText']],
            [$face->text, $face->triggerText],
        );
        self::assertSame(self::canonical($fixture['artifact']), self::canonical($this->artifact('OP17-004')));
    }

    public function testTheTwoDescriptionsAreOneFilterAlternative(): void
    {
        $target = $this->artifact('OP17-004')['text'][0]['instructions'][0]['target'];

        self::assertSame(['character'], $target['categories']);
        self::assertSame(['up_to_n', 1], [$target['quantity']['quantity'], $target['quantity']['value']]);
        self::assertCount(1, $target['filters']);
        self::assertSame(['type', 'type_including'], array_column($target['filters'][0]['any'], 'filter'));
        self::assertTrue($target['resolved']);
    }

    /**
     * « …, with 8000 power or more, gains … » (`OP16-001`, ADR 0228): the complement between commas holds for BOTH
     * descriptions — written beside the `FilterAny`, on the group; a complement against one description without a
     * comma (« with a type including … ») is that branch's filter.
     */
    public function testAComplementBetweenCommasHoldsForBothDescriptions(): void
    {
        $instruction = $this->artifact('OP16-001')['text'][0]['instructions'][0];
        $filters = $instruction['target']['filters'];

        self::assertTrue($instruction['resolved']);
        self::assertSame(['name', 'type_including'], array_column($filters[0]['any'], 'filter'));
        self::assertSame(['power', 'or_more', 8000], [$filters[1]['filter'], $filters[1]['comparator'],
            $filters[1]['value']]);
        self::assertSame('with 8000 power or more', $filters[1]['source']['text']);
    }

    /** The Leader and a Character with the SAME filter stay the composed category, never an alternative. */
    public function testTheLeaderOrACharacterStaysTheComposedCategory(): void
    {
        $target = $this->artifact('OP17-017')['text'][0]['instructions'][0]['target'];

        self::assertSame(['leader_or_character'], $target['categories']);
        self::assertSame('type_including', $target['filters'][0]['filter']);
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
