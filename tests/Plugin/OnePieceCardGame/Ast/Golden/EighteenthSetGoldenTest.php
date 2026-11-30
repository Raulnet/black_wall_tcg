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
 * **The golden tests of the Set `OP-18`** (one-piece E4/5.1.21, ADR 0247): twenty-four cards whose artifact was read
 * node by node against the printed English text and is compared WHOLE to what the compiler produces — one card per form
 * the Set taught the compiler and per family it named, the card of the deck lists (`OP18-014`), and one per category of
 * effect it prints. What each card says and what its artifact carries is written in
 * `src/Plugin/OnePieceCardGame/document/ast/op-18.md#tests-dor`.
 *
 * The folder `golden/OP-18/` is this test's alone: it reads the fixtures it produced (`producedBy` 5.1.21).
 */
final class EighteenthSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-18';
    private const PRODUCED_BY = '5.1.21';

    /** The form the Set taught the compiler, and the families it named (E4/5.1.21). */
    private const FORMS = ['coordinated_prohibition', 'apply_each_following', 'given_don_count',
        'alternative_in_group', 'don_minus_instruction', 'misprinted_reference', 'each_recipient', 'alternative_verb',
        'keyword_effect', 'order_chooser', 'reorganized_order', 'copied_value', 'alternative_grant',
        'deck_construction_rule', 'play_cost_reduction', 'distinct_selection', 'alternative_zone'];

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
        self::assertSame('OP-18', $fixture['set']);
        self::assertMatchesRegularExpression('/^OP18-/', $number);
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

        self::assertCount(24, iterator_to_array(self::fixtures()));
        foreach (self::FORMS as $covered) {
            self::assertContains($covered, $covers, "a golden card covers {$covered}");
        }
    }

    /**
     * « Up to 1 of your opponent's Characters with 7000 base power or less **and** up to 1 of your opponent's Characters
     * with 5000 base power or less cannot attack until … » — two groups, each the ACTOR its prohibition binds: two
     * `cannot attack` instructions linked by `and`, the duration printed once read for each (`coordinated_groups`,
     * E4/5.1.21). The guards: one group keeps one instruction (`OP16-056`), and two groups undergoing a predicate stay
     * TARGETS with no actor (`OP02-024`).
     */
    public function testTwoGroupsBoundByOneProhibition(): void
    {
        $read = static fn (array $i): array => [$i['resolved'], $i['link'], $i['verb'], $i['predicate'],
            $i['actor']['filters'][0]['value'] ?? null, $i['target'], $i['duration']];
        $instructions = $this->artifact('OP18-064')['text'][0]['instructions'];

        self::assertSame([
            [true, null, 'attack', 'cannot', 7000, null, 'until_end_of_opponents_next_end_phase'],
            [true, 'and', 'attack', 'cannot', 5000, null, 'until_end_of_opponents_next_end_phase'],
        ], array_map($read, $instructions));
        self::assertCount(2, $this->artifact('OP16-056')['text'][0]['instructions']);
        foreach ($this->artifact('OP02-024')['text'][0]['instructions'] as $gains) {
            self::assertSame(['gains', null], [$gains['predicate'], $gains['actor']]);
            self::assertNotNull($gains['target']);
        }
    }

    /**
     * « you may **DON!! −X** instead » — the keyword written as an ACTION (E4/5.1.26.1, 10.2.10.1): what the rule says
     * it is, X DON!! returned from the field to the DON!! deck, the form EB04-030 prints in words; the source keeps the
     * keyword as printed.
     */
    public function testDonMinusAsAnActionIsAReturn(): void
    {
        $effect = $this->artifact('OP18-068')['text'][0];
        $instruction = $effect['instructions'][0];

        self::assertSame(['replacement', true, 'ko'], [$effect['category'], $effect['replaces']['resolved'],
            $effect['replaces']['verb']]);
        self::assertSame([true, true, 'return', 1, ['don_card'], 'field', 'don_deck_zone', 'DON!! −1'], [
            $instruction['resolved'], $instruction['optional'], $instruction['verb'],
            $instruction['target']['quantity']['value'], $instruction['target']['categories'],
            $instruction['from']['zone'], $instruction['to']['zone'], $instruction['target']['source']['text']]);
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
