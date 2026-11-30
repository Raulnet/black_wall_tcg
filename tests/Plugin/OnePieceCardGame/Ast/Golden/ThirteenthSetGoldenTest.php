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
 * **The golden tests of the Set `OP-13`** (one-piece E4/5.1.16, ADR 0242): twenty cards whose artifact was read node
 * by node against the printed English text and is compared WHOLE to what the compiler produces — one card per form the
 * Set taught the compiler and per family it named. What each card says and what its artifact carries is written in
 * `src/Plugin/OnePieceCardGame/document/ast/op-13.md#tests-dor`.
 *
 * A golden artifact is what the compiler reads TODAY; a remainder it keeps is a family named in `op-13.md`, and the
 * day a parser or the schema reads it, the fixture moves — the move is the result.
 */
final class ThirteenthSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-13';
    private const PRODUCED_BY = '5.1.16';
    private const TOTAL = 'a total of';

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.16). */
    private const FORMS = ['name_list', 'group_total', 'alternative_in_group', 'for_every', 'placed_in_phase',
        'alternative_recipient', 'window_in_clause', 'keyword_effect', 'shared_relative', 'deck_construction_rule',
        'game_start_effect', 'each_recipient', 'alternative_event', 'distinct_selection'];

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
        self::assertSame('OP-13', $fixture['set']);
        self::assertStringStartsWith('OP13-', $number);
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
     * « If your Leader is [Sabo], [Portgas.D.Ace] **or** [Monkey.D.Luffy] » — three names with no comma before `or`
     * are ONE value `any`, as « [A], [B], or [C] » (lexicon 1.9) and « [Koala] or [Monkey.D.Luffy] » (`OP12-087`).
     */
    public function testThreeNamesWithoutTheSerialComma(): void
    {
        $leaf = $this->artifact('OP13-016')['text'][0]['instructions'][0]['condition'];
        $two = $this->artifact('OP12-087')['text'][0]['condition'];
        $names = static fn (array $leaf): array => array_map(
            static fn (array $reference): string => $reference['text'],
            $leaf['object']['filters'][0]['value']['any'],
        );

        self::assertTrue($leaf['resolved']);
        self::assertSame([$two['subject']['categories'], $two['predicate']], [$leaf['subject']['categories'],
            $leaf['predicate']]);
        self::assertSame(['Sabo', 'Portgas.D.Ace', 'Monkey.D.Luffy'], $names($leaf));
        self::assertSame(['Koala', 'Monkey.D.Luffy'], $names($two));
    }

    /**
     * « If you have **a total of** 2 or more given DON!! cards » — the count of ONE group, the leaf of « If you have 2
     * or more given DON!! cards », the marker in the source of the object and its quantity (`OP12-015`, `OP12-024`,
     * `ST31-003`, `ST31-004` the same). The guards: the total of TWO players (`OP04-116`, `OP09-114`, `OP11-114`) or
     * of two zones (`OP04-040`) is not read as one group.
     */
    public function testATotalOfOneGroup(): void
    {
        $leaf = $this->artifact('OP13-112')['text'][0]['condition'];

        self::assertSame([true, 'has', ['self_player'], ['don_card'], 'exactly_n', 2, 'or_more', 'given'], [
            $leaf['resolved'], $leaf['predicate'], $leaf['subject']['categories'], $leaf['object']['categories'],
            $leaf['object']['quantity']['quantity'], $leaf['object']['quantity']['value'],
            $leaf['object']['quantity']['comparator'], $leaf['object']['filters'][0]['value']['state'],
        ]);
        self::assertSame('a total of 2 or more', $leaf['object']['quantity']['source']['text']);
        foreach (['OP12-015', 'ST31-003'] as $number) {
            self::assertSame([self::TOTAL], self::totals($this->artifact($number)), $number);
        }
        foreach (['OP04-116', 'OP09-114', 'OP11-114', 'OP04-040'] as $number) {
            self::assertSame([], self::totals($this->artifact($number)), $number);
        }
        foreach (['If you and your opponent have a total of 4 or less Life cards, draw 1 card.',
            'If you have a total of 4 or less cards in your Life area and hand, draw 1 card.',
            'If you have a total of 2 or more given DON!! cards and 1 Character, draw 1 card.'] as $text) {
            self::assertSame([], self::totals($this->assembled('OP13-112', "[On Play] {$text}")), $text);
        }
    }

    /**
     * The quantities a node reads from the marker « a total of », anywhere under it.
     *
     * @param array<mixed> $node
     *
     * @return list<string>
     */
    private static function totals(array $node): array
    {
        $found = [];
        foreach ($node as $key => $value) {
            if (!\is_array($value)) {
                continue;
            }
            $text = $key === 'quantity' ? (string) ($value['source']['text'] ?? '') : '';
            if (str_starts_with($text, self::TOTAL)) {
                $found[] = self::TOTAL;
            }
            array_push($found, ...self::totals($value));
        }

        return $found;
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
