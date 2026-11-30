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
 * **The forms the schema 1.9 already holds, read with no rise** (one-piece E4/5.1.27, ADR 0274, 0275, 0279), on cards
 * that print each form, against their English text:
 *
 * - one GOLDEN test per form read — the new goldens of the task (`producedBy` 5.1.27: ST02-010, OP15-008, EB02-021)
 *   and the goldens refreshed with the reading (`covers`: OP15-080, P-084, ST14-006);
 * - the limits of each reading: what a form does not take, and the cards of the same form left as they were.
 */
final class ReadableFormsTest extends TestCase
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
            if (\is_array($fixture) && ($fixture['producedBy'] ?? null) === '5.1.27') {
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
        $forms = ['unzoned_existence_read', 'battle_window_read', 'given_don_count_read', 'cross_effect_anaphora_read',
            'alternative_value_read', 'coordinated_object_read', 'participle_anaphora_read'];

        foreach ($forms as $form) {
            self::assertContains($form, $covers);
        }
    }

    /** ADR 0275: an existence with no zone, after `and`, looks at the field the first leaf prints. */
    public function testAnExistenceWithNoZoneTakesTheFieldOfTheFirstLeaf(): void
    {
        $leaf = $this->artifact('OP15-080')['text'][0]['condition']['operands'][1];

        self::assertSame(['is', null, 'exactly_n', 0], [$leaf['predicate'], $leaf['object'],
            $leaf['subject']['quantity']['quantity'], $leaf['subject']['quantity']['value']]);
        self::assertSame(['other_than', 'name'], array_column($leaf['subject']['filters'], 'filter'));
        self::assertSame(['field', 'your'], [$leaf['subject']['zone']['zone'], $leaf['subject']['zone']['owner']]);
        // An existence that prints no other leaf keeps its reading: no zone (EB03-046).
        self::assertNull($this->artifact('EB03-046')['text'][0]['instructions'][0]['condition']['subject']['zone']);
    }

    /** ADR 0279: « If this Character battles … , <an action> » is triggered when the battle begins. */
    public function testIfThisCharacterBattlesIsATrigger(): void
    {
        $effect = $this->artifact('ST02-010')['text'][0];

        self::assertSame(['automatic', null], [$effect['category'], $effect['condition']]);
        self::assertSame(['when', 'battles', 't0.w0'], [$effect['windows'][0]['window'],
            $effect['windows'][0]['event']['predicate'], $effect['windows'][0]['event']['id']]);
        self::assertSame(['don_x', 'once_per_turn', 'your_turn'], array_column($effect['restrictions'], 'keyword'));
        // The same form under a window of activation is left as it was (OP12-020, a question to Raulnet).
        $leader = $this->artifact('OP12-020')['text'][0];
        self::assertSame(['activated', 'battles'], [$leader['category'],
            $leader['instructions'][0]['condition']['predicate']]);
    }

    /**
     * ADR 0274: the count is every DON!! card given to that Character, and « that Character » is the recipient of the
     * [On Play] — never Krieg himself, whom « this Character » names.
     */
    public function testKriegCountsTheDonGivenToTheRecipientOfHisOnPlay(): void
    {
        $count = $this->artifact('OP15-008')['text'][1]['instructions'][0]['modifier']['value'];

        self::assertSame([1, -1000, 'given_don', 't0.i0.recipient'], [$count['divisor'], $count['multiplier'],
            $count['sum'], $count['counted']['refersTo']]);
        self::assertTrue($this->artifact('OP15-008')['text'][1]['resolved']);
    }

    /** Two possible referents in the earlier effects, or a referent in the effect itself: the rule does not apply. */
    public function testTheAnaphoraAcrossEffectsNeedsOneReferent(): void
    {
        // OP15-031: « If the chosen Character has a cost equal to the number of DON!! cards given to it » — its own
        // effect: « it » is the chosen Character, read in its own scope by E4/5.1.28 (`NovemberAnswersTest`).
        self::assertSame('t0.i0.target', $this->artifact('OP15-031')['text'][0]['instructions'][1]['condition']['object']
            ['value']['of']['refersTo']);
        // OP05-080, « shuffle it » (a deck, `zone_anaphora`): no earlier effect, still open.
        self::assertFalse($this->artifact('OP05-080')['text'][0]['resolved']);
    }

    /** « with a cost of 3 or 4 »: two values of one filter, a `FilterAny` of two `equal`. */
    public function testASecondValueOfTheSameFilter(): void
    {
        $actor = $this->artifact('P-084')['text'][1]['instructions'][0]['actor'];
        $any = $actor['filters'][0]['any'];

        self::assertSame([['cost', 'equal', 3], ['cost', 'equal', 4]], array_map(
            static fn (array $f): array => [$f['filter'], $f['comparator'], $f['value']],
            $any,
        ));
        self::assertSame('all', $actor['quantity']['quantity']);
    }

    /** « 6 or less cards in your hand and a Character with … »: one group per leaf; one group joined by `and` stays one. */
    public function testAnIndefiniteGroupAfterACount(): void
    {
        $condition = $this->artifact('ST14-006')['text'][1]['instructions'][0]['condition'];

        self::assertSame(['and', 'has', 'indefinite', null], [$condition['operator'],
            $condition['operands'][1]['predicate'], $condition['operands'][1]['object']['owner'],
            $condition['operands'][1]['object']['zone']]);
        $one = $this->artifact('OP16-005')['text'][0]['condition'];
        self::assertSame(['power', 'type_including'], array_column($one['object']['filters'], 'filter'));
    }

    /** « the selected Character », no instruction selecting: the one card a predicate's target let the player select. */
    public function testSelectedTakesUpThePredicatesTarget(): void
    {
        $target = $this->artifact('EB02-021')['text'][0]['instructions'][1]['target'];

        self::assertSame([true, 't0.i0.target'], [$target['resolved'], $target['refersTo']]);
    }

    /** What the task leaves named: each card still unread, its family on the ledger. */
    public function testTheFormsLeftAreStillUnread(): void
    {
        // OP05-100, OP17-040 and OP11-023 are read since E4/5.1.30 (`RetainedCardsTest`).
        $cards = ['PRB02-009' => 0, 'ST30-016' => 0, 'ST31-004' => 1, 'OP11-092' => 0, 'EB02-039' => 0, 'OP05-001' => 0, 'OP15-092' => 0, 'OP13-064' => 0,
            'OP01-062' => 0, 'OP07-031' => 1, 'OP10-036' => 0];
        foreach ($cards as $number => $at) {
            self::assertFalse($this->artifact($number)['text'][$at]['resolved'], $number);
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
