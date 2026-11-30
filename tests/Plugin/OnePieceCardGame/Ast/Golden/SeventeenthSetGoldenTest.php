<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Golden;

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
 * **The golden tests of the Set `OP-17`** (one-piece E4/5.1.20, ADR 0246): twenty-two cards whose artifact was read
 * node by node against the printed English text and is compared WHOLE to what the compiler produces — one card per form
 * the Set taught the compiler and per family it named, the reading left as it is (`actor_optional`), and one per
 * category of effect it prints. What each card says and what its artifact carries is written in
 * `src/Plugin/OnePieceCardGame/document/ast/op-17.md#tests-dor`.
 *
 * The folder `golden/OP-17/` also holds seven fixtures of E4/5.1.2 to 5.1.5 (the cards of the deck lists) read by their
 * own tests: this test reads only the fixtures it produced (`producedBy` 5.1.20).
 */
final class SeventeenthSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-17';
    private const PRODUCED_BY = '5.1.20';

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.20). */
    private const FORMS = ['monocolored', 'misprinted_characters', 'activation_clause', 'order_chooser',
        'reorganized_order', 'trailing_complement', 'alternative_zone', 'distinct_selection', 'actor_optional'];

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
        self::assertSame('OP-17', $fixture['set']);
        self::assertMatchesRegularExpression('/^OP17-/', $number);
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

        self::assertCount(22, iterator_to_array(self::fixtures()));
        foreach (self::FORMS as $covered) {
            self::assertContains($covered, $covers, "a golden card covers {$covered}");
        }
    }

    /**
     * « Your **monocolored** Leader's base power becomes 8000 » — the filter `multicolored`, negated: a card of one
     * colour is not multicoloured, every card having colours (2.3.2, 2.3.6). The guard: « If your Leader is
     * multicolored » keeps its filter un-negated.
     */
    public function testAMonocoloredCard(): void
    {
        $target = $this->artifact('OP17-005')['text'][1]['instructions'][0]['target'];
        $filters = array_map(static fn (array $f): array => [$f['filter'], $f['negated']], $target['filters']);

        self::assertSame([true, 'your', ['leader'], [['multicolored', true]]], [$target['resolved'], $target['owner'],
            $target['categories'], $filters]);
        $guard = $this->artifact('OP05-011')['trigger'][0]['instructions'][0]['condition']['object'];
        self::assertSame(['multicolored', false], [$guard['filter'], $guard['negated']]);
    }

    /**
     * « Up to 1 of your Leader or **Charactes** gains +3000 power » — the misprint of the English face read as
     * « Characters », as « with a cost 5 or less » is (lexicon 1.19): the group is the one « Leader or Characters »
     * gives (`OP17-001`, the guard).
     */
    public function testTheMisprintedCharacters(): void
    {
        $misprint = $this->artifact('OP17-076')['text'][0]['instructions'][0];
        $printed = $this->artifact('OP17-001')['text'][0]['instructions'][0];

        self::assertTrue($misprint['resolved']);
        foreach (['owner', 'categories', 'filters', 'zone'] as $key) {
            self::assertSame($printed['target'][$key], $misprint['target'][$key], $key);
        }
        self::assertSame($printed['target']['quantity']['value'], $misprint['target']['quantity']['value']);
    }

    /** @return array<string, mixed> */
    private function artifact(string $number): array
    {
        $face = $this->corpus()->face($number);
        self::assertNotNull($face, $number);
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
        $artifact = $this->assembler->assemble($number, $face);
        $validation = (new OnePieceAstValidator(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'))
            ->validate($artifact, $face->text, $face->triggerText);
        self::assertSame([], array_map('strval', $validation->violations), $number);

        return $artifact;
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
