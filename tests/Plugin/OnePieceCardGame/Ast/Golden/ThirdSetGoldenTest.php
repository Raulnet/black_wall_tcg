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
 * **The golden tests of the Set `OP-03`** (one-piece E4/5.1.6, ADR 0232): ten cards whose artifact was read node by
 * node against the printed English text and is compared WHOLE to what the compiler produces — one card per form the
 * Set taught the compiler (the five cards it made treated) and per family it named. What each card says and what its
 * artifact carries is written in `src/Plugin/OnePieceCardGame/document/ast/op-03.md#tests-dor`.
 *
 * The folder `golden/OP-03/` also holds `OP03-004`, a fixture of E4/2.4.3 read by its own test: this test reads the
 * fixtures `producedBy` 5.1.6 only. A golden artifact is what the compiler reads TODAY; a remainder it keeps is a
 * family named in `op-03.md`, and the day a parser or the schema reads it, the fixture moves — the move is the result.
 */
final class ThirdSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-03';
    private const PRODUCED_BY = '5.1.6';

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.6). */
    private const FORMS = ['deferred_window_tail', 'fewer_than', 'elided_subject', 'counted_participle',
        'window_after_cost', 'damage_event', 'game_result_replacement', 'lost_attribute_icon', 'alternative_in_group',
        'no_base_effect'];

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
        self::assertSame('OP-03', $fixture['set']);
        self::assertStringStartsWith('OP03-', $number);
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

        self::assertCount(10, iterator_to_array(self::fixtures()));
        foreach (self::FORMS as $covered) {
            self::assertContains($covered, $covers, "a golden card covers {$covered}");
        }
    }

    /** 6.6.1.1: « trash this Character at the end of this turn » defers the instruction, its window at its tail. */
    public function testAWindowAtTheTailDefersTheInstruction(): void
    {
        $trash = $this->artifact('OP03-005')['text'][0]['instructions'][1];

        self::assertSame(['trash', 'then', 'at_end_of_turn', true], [$trash['verb'], $trash['link'],
            $trash['window']['window'], $trash['resolved']]);
        self::assertSame('trash this Character at the end of this turn', $trash['source']['text']);
    }

    /**
     * « add up to 1 DON!! card … and set it as active at the end of this turn » (OP13-066): the clause the segmenter
     * cuts after `and` is one instruction, the window its own; a clause of two instructions keeps its tail unread.
     */
    public function testTheTailWindowIsTheOnlyInstructionOfItsClause(): void
    {
        [, $add, $set] = $this->artifact('OP13-066')['text'][1]['instructions'];

        self::assertArrayNotHasKey('window', $add);
        self::assertSame(['set_active', 'at_end_of_turn'], [$set['verb'], $set['window']['window']]);
    }

    /** « you have less Life cards than your opponent »: `or_less` the opponent's Life cards, `Count.offset` −1. */
    public function testFewerThanIsStrictlyLess(): void
    {
        $object = $this->artifact('OP03-108')['text'][0]['condition']['object'];

        self::assertSame(['or_less', -1, 'opponents', ['life_card']], [$object['quantity']['comparator'],
            $object['quantity']['value']['offset'], $object['quantity']['value']['counted']['owner'],
            $object['quantity']['value']['counted']['categories']]);
    }

    /**
     * « When this Leader attacks or is attacked »: two events of the same subject, the second's subject elided;
     * « for every card trashed »: the cards the trash before it moved.
     */
    public function testAnElidedSubjectAndACountedParticiple(): void
    {
        $effect = $this->artifact('OP03-001')['text'][0];
        [$attacks, $attacked] = $effect['windows'][0]['event']['operands'];

        self::assertSame(['attacks', null], [$attacks['predicate'], $attacks['verb']]);
        self::assertSame(['is', 'attack', 'this Leader'], [$attacked['predicate'], $attacked['verb'],
            $attacked['subject']['source']['text']]);
        self::assertSame('t0.i0.target', $effect['instructions'][1]['modifier']['value']['counted']['refersTo']);
    }

    /** « You may trash 2 cards from your hand: When your opponent's Character is K.O.'d, … » — the window is read. */
    public function testAWindowAfterTheCost(): void
    {
        $effect = $this->artifact('OP03-076')['text'][0];

        self::assertSame(['automatic', 'when', 'ko'], [$effect['category'], $effect['windows'][0]['window'],
            $effect['windows'][0]['event']['verb']]);
        self::assertTrue($effect['cost']['optional']);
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
