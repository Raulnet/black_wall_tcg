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
 * **The golden tests of the Set `OP-05`** (one-piece E4/5.1.8, ADR 0234): sixteen cards whose artifact was read node by
 * node against the printed English text and is compared WHOLE to what the compiler produces — one card per form the
 * Set taught the compiler and per family it named. What each card says and what its artifact carries is written in
 * `src/Plugin/OnePieceCardGame/document/ast/op-05.md#tests-dor`.
 *
 * A golden artifact is what the compiler reads TODAY; a remainder it keeps is a family named in `op-05.md`, and the
 * day a parser or the schema reads it, the fixture moves — the move is the result.
 */
final class FifthSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-05';
    private const PRODUCED_BY = '5.1.8';

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.8). */
    private const FORMS = ['count_filter', 'more_than', 'except', 'extra_turn', 'keyword_effect',
        'restated_replaced_event', 'both_players_phase', 'outside_phase_event', 'coordinated_actor',
        'alternative_quantity', 'zone_anaphora', 'play_cost_reduction', 'count_event', 'zone_left'];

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
        self::assertSame('OP-05', $fixture['set']);
        self::assertStringStartsWith('OP05-', $number);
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

        self::assertCount(16, iterator_to_array(self::fixtures()));
        foreach (self::FORMS as $covered) {
            self::assertContains($covered, $covers, "a golden card covers {$covered}");
        }
    }

    /**
     * 1.3.6: « K.O. up to 1 of your opponent's Characters with a cost equal to or less than the number of your
     * opponent's Life cards » — the cost filter compared to a `Count` of the opponent's Life cards, divisor and
     * multiplier 1.
     */
    public function testAFilterComparedToACount(): void
    {
        $filter = $this->artifact('OP05-102')['text'][0]['instructions'][0]['target']['filters'][0];

        self::assertSame(['cost', 'or_less', true], [$filter['filter'], $filter['comparator'], $filter['resolved']]);
        self::assertSame([1, 1], [$filter['value']['divisor'], $filter['value']['multiplier']]);
        self::assertSame(['opponents', ['life_card'], null], [$filter['value']['counted']['owner'],
            $filter['value']['counted']['categories'], $filter['value']['counted']['quantity']]);
    }

    /**
     * « the total of your and your opponent's Life cards » (a sum over two players) is, since E4/5.1.24 (schema 1.9),
     * the count of the first player's cards with the second's ADDED (`Count.plus`) — never one player's cards alone.
     */
    public function testTheTotalOfTwoPlayersIsNotACount(): void
    {
        $instruction = $this->artifact('OP04-112')['text'][0]['instructions'][0];
        $count = $instruction['target']['filters'][0]['value'];

        self::assertTrue($instruction['resolved']);
        self::assertSame(['your', ['opponents']], [$count['counted']['owner'], array_column($count['plus'], 'owner')]);
    }

    /**
     * « If your opponent has more DON!! cards on their field than you » — the opponent's DON!! cards, `or_more` the
     * count of yours, plus one: strictly more.
     */
    public function testMoreThanIsAtLeastOneMore(): void
    {
        $object = $this->artifact('OP05-071')['text'][0]['instructions'][0]['condition']['object'];

        self::assertSame(['exactly_n', 'or_more', 1], [$object['quantity']['quantity'],
            $object['quantity']['comparator'], $object['quantity']['value']['offset']]);
        self::assertSame(['their', 'your'], [$object['zone']['owner'],
            $object['quantity']['value']['counted']['zone']['owner']]);
    }

    /**
     * « Place all of your Characters except this Character at the bottom of your deck in any order. Then, take an
     * extra turn after this one. » — `except` is the exclusion of the card itself; the verb's definition says « après
     * celui-ci ».
     */
    public function testExceptThisCharacterAndAnExtraTurn(): void
    {
        $instructions = $this->artifact('OP05-119')['text'][0]['instructions'];

        self::assertSame(['other_than', null, true], [$instructions[0]['target']['filters'][0]['filter'],
            $instructions[0]['target']['filters'][0]['value'], $instructions[0]['resolved']]);
        self::assertSame(['take_extra_turn', true], [$instructions[1]['verb'], $instructions[1]['resolved']]);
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
