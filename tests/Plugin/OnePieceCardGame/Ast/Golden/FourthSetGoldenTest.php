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
 * **The golden tests of the Set `OP-04`** (one-piece E4/5.1.7, ADR 0233): fourteen cards whose artifact was read node by
 * node against the printed English text and is compared WHOLE to what the compiler produces — one card per form the
 * Set taught the compiler (the three cards it made treated) and per family it named. What each card says and what its
 * artifact carries is written in `src/Plugin/OnePieceCardGame/document/ast/op-04.md#tests-dor`.
 *
 * A golden artifact is what the compiler reads TODAY; a remainder it keeps is a family named in `op-04.md`, and the
 * day a parser or the schema reads it, the fixture moves — the move is the result.
 */
final class FourthSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-04';
    private const PRODUCED_BY = '5.1.7';

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.7). */
    private const FORMS = ['refresh_active', 'named_head_exclusion', 'combined_total', 'instead_of_instruction',
        'battle_partner', 'copied_value', 'none_of_prohibition', 'alternative_zone', 'number_of', 'battle_ko_event',
        'coordinated_subject', 'lost_attribute_icon'];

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
        self::assertSame('OP-04', $fixture['set']);
        self::assertStringStartsWith('OP04-', $number);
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

        self::assertCount(14, iterator_to_array(self::fixtures()));
        foreach (self::FORMS as $covered) {
            self::assertContains($covered, $covers, "a golden card covers {$covered}");
        }
    }

    /**
     * 6.2.4: « … will not become active in your opponent's next Refresh Phase » — the prohibition `will_not`, the
     * arrival state `active` and the phase named; no verb and no negation.
     */
    public function testACardThatWillNotBecomeActive(): void
    {
        $instruction = $this->artifact('OP04-031')['text'][0]['instructions'][0];

        self::assertSame(['will_not', null, 'active', true], [$instruction['predicate'], $instruction['verb'],
            $instruction['state'], $instruction['resolved']]);
        self::assertSame(['refresh_phase', 'opponents', true], [$instruction['phase']['phase'],
            $instruction['phase']['owner'], $instruction['phase']['next']]);
        self::assertSame('up_to_total_n', $instruction['target']['quantity']['quantity']);
    }

    /** « Then, this Character will not become active in YOUR next Refresh Phase » — the phase's owner is printed. */
    public function testTheRefreshPhaseOfItsOwnController(): void
    {
        $instruction = $this->artifact('OP04-090')['text'][1]['instructions'][1];

        self::assertSame(['will_not', 'active', 'your', 'then'], [$instruction['predicate'], $instruction['state'],
            $instruction['phase']['owner'], $instruction['link']]);
        self::assertSame('this', $instruction['target']['owner']);
    }

    /**
     * `would become` is a replaced event, never an arrival state: the reading of `will not become active` takes only
     * a prohibition followed by `become` and a card state (« base power becomes the same as … » stays unread).
     */
    public function testBecomeWithoutAStateIsNotAnArrival(): void
    {
        $effect = $this->artifact('OP04-069')['text'][0];

        // The instruction is read since E4/5.1.31 (schema 1.10, « attacking », `Selector.battle`): still no state.
        self::assertTrue($effect['instructions'][0]['resolved']);
        self::assertNull($effect['instructions'][0]['state']);
    }

    /** « If you have a [Kung Fu Jugon] other than this Character » — a card name, the card itself excluded. */
    public function testANameOtherThanTheCardItself(): void
    {
        $object = $this->artifact('OP04-005')['text'][0]['condition']['object'];

        self::assertTrue($object['resolved']);
        self::assertSame([], $object['categories']);
        self::assertSame(['name', 'other_than'], array_column($object['filters'], 'filter'));
        self::assertNull($object['filters'][1]['value']);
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
