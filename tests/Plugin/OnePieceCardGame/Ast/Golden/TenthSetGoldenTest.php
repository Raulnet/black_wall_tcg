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
 * **The golden tests of the Set `OP-10`** (one-piece E4/5.1.13, ADR 0239): twenty cards whose artifact was read node
 * by node against the printed English text and is compared WHOLE to what the compiler produces — one card per form the
 * Set taught the compiler and per family it named. What each card says and what its artifact carries is written in
 * `src/Plugin/OnePieceCardGame/document/ast/op-10.md#tests-dor`.
 *
 * A golden artifact is what the compiler reads TODAY; a remainder it keeps is a family named in `op-10.md`, and the
 * day a parser or the schema reads it, the fixture moves — the move is the result.
 */
final class TenthSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-10';
    private const PRODUCED_BY = '5.1.13';

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.13). */
    private const FORMS = ['category_effects', 'had_replaced', 'cost_misprint', 'count_elided', 'comma_and',
        'shared_destination', 'characteristic_total', 'once_per_turn_protection', 'each_of_groups', 'split_selection',
        'window_in_clause', 'combined_total', 'coordinated_subject'];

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
        self::assertSame('OP-10', $fixture['set']);
        self::assertStringStartsWith('OP10-', $number);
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
     * « you cannot set DON!! cards as active **using Character effects** » — the effects of a CATEGORY of cards, the
     * category printed before the effect noun with no determiner: a `card_effect` cause whose `of` is the category, as
     * the card of « using a Character's effect » is. The guard: « using your own effects » (`OP02-004`) names no card,
     * and keeps its owner and no `of`.
     */
    public function testTheEffectsOfACategoryAreACause(): void
    {
        $cause = $this->artifact('OP10-030')['text'][1]['instructions'][1]['cause'];
        $own = $this->artifact('OP02-004')['text'][0]['instructions'][1]['cause'];

        self::assertSame(['card_effect', null], [$cause['cause'], $cause['owner']]);
        self::assertSame([['character'], null, null, []], [$cause['of']['categories'], $cause['of']['owner'],
            $cause['of']['quantity'], $cause['of']['filters']]);
        self::assertSame('using Character effects', $cause['source']['text']);
        self::assertSame(['card_effect', 'your'], [$own['cause'], $own['owner']]);
        self::assertArrayNotHasKey('of', $own);
    }

    /**
     * « If **you have** a green Character other than [Tashigi] **that would** be removed from the field by your
     * opponent's effect » — the replaced event of one of your cards, printed as what you have: the group, its owner
     * `your`, and the event the relative names. The guard: a relative that is no replaced event (« that has … ») keeps
     * the header unread.
     */
    public function testAReplacedEventPrintedAsWhatAPlayerHas(): void
    {
        $replaced = $this->artifact('OP10-032')['text'][0]['replaces'];
        $guard = $this->assembled('OP10-032', 'If you have a green Character that has 5000 power, you may rest this '
            . 'Character instead.')['text'][0]['replaces'];

        self::assertSame(['leave', 'would', true], [$replaced['verb'], $replaced['predicate'], $replaced['resolved']]);
        self::assertSame(['your', ['character']], [$replaced['target']['owner'], $replaced['target']['categories']]);
        self::assertSame(['color', 'other_than'], array_column($replaced['target']['filters'], 'filter'));
        self::assertSame(['card_effect', 'opponents'], [$replaced['cause']['cause'], $replaced['cause']['owner']]);
        self::assertFalse($guard['resolved']);
    }

    /**
     * « K.O. up to 1 of your opponent's Characters **with a cost 5 or less** » — the English face omits « of » (the
     * French prints « ayant un coût de 5 ou moins ») : the lexicon's form of the misprint reads the same filter.
     */
    public function testTheMisprintedCostIsTheCostFilter(): void
    {
        $filters = $this->artifact('OP10-079')['text'][0]['instructions'][0]['target']['filters'];

        self::assertSame([['cost', 'or_less', 5, true]], array_map(
            static fn (array $filter): array => [$filter['filter'], $filter['comparator'], $filter['value'],
                $filter['resolved']],
            $filters,
        ));
    }

    /**
     * « if you have 7 or more DON!! cards on your field **and 5 or less cards in your hand** » — a counted group whose
     * subject and predicate are elided after the connector: two leaves, both counted, each with its own zone; `or`
     * the same (`ST10-002`). The guard: two quantities of ONE group (« 0 or 3 or more DON!! cards », `OP05-060`,
     * `alternative_quantity`) stays unread.
     */
    public function testACountElidedAfterTheConnector(): void
    {
        $condition = $this->artifact('OP10-080')['text'][0]['instructions'][1]['condition'];
        $or = $this->artifact('ST10-002')['text'][0]['instructions'][0]['condition'];
        $guard = $this->artifact('OP05-060')['text'][0]['instructions'][0]['condition'];

        self::assertSame(['and', true], [$condition['operator'], $condition['resolved']]);
        self::assertSame([[7, 'or_more', 'field'], [5, 'or_less', 'hand_zone']], array_map(
            static fn (array $leaf): array => [$leaf['object']['quantity']['value'],
                $leaf['object']['quantity']['comparator'], $leaf['object']['zone']['zone']],
            $condition['operands'],
        ));
        self::assertSame([['self_player'], ['self_player']], array_map(
            static fn (array $leaf): array => $leaf['subject']['categories'],
            $condition['operands'],
        ));
        self::assertSame(['or', true], [$or['operator'], $or['resolved']]);
        self::assertFalse($guard['resolved']);
    }

    /**
     * « If your Leader has the {Blackbeard Pirates} type**, and** this Character was played on this turn » — a comma
     * before `and` joins two whole leaves as `and` alone does. The guard: a comma before `and` that closes the
     * condition and opens the next instruction (`EB01-020`) is no part of it.
     */
    public function testACommaBeforeAndJoinsTwoLeaves(): void
    {
        $condition = $this->artifact('OP10-086')['text'][1]['instructions'][0]['condition'];
        $guard = $this->artifact('EB01-020')['text'][0]['instructions'][0]['condition'];

        self::assertSame(['and', true], [$condition['operator'], $condition['resolved']]);
        self::assertSame([['leader'], ['character']], array_map(
            static fn (array $leaf): array => $leaf['subject']['categories'],
            $condition['operands'],
        ));
        self::assertArrayNotHasKey('operator', $guard);
        self::assertTrue($guard['resolved']);
    }

    /**
     * « place this Character **and** 1 [Kin'emon] with 0 power from your trash **at the bottom of your deck in any
     * order** » — the destination printed once after two objects of one verb is where both go; the source printed
     * after the second (« from your trash ») is its own. The same in an effect (`OP06-056`). The guard: a verb
     * printed twice (« place 1 at the top of your deck and place the rest back in your Life area », `ST13-016`) keeps
     * each destination its own.
     */
    public function testTheDestinationOfTwoObjectsOfOneVerb(): void
    {
        $cost = $this->artifact('OP10-026')['text'][0]['cost']['actions'];
        $effect = $this->artifact('OP06-056')['text'][0]['instructions'];
        $guard = $this->artifact('ST13-016')['text'][1]['instructions'];

        self::assertSame($cost[1]['instruction']['to'], $cost[0]['instruction']['to']);
        self::assertSame(['deck_zone', 'bottom', 'any_order'], [$cost[0]['instruction']['to']['zone'],
            $cost[0]['instruction']['to']['position'], $cost[0]['instruction']['to']['order']]);
        self::assertNull($cost[0]['instruction']['from']);
        self::assertSame('trash_zone', $cost[1]['instruction']['from']['zone']);
        self::assertSame($effect[1]['to'], $effect[0]['to']);
        self::assertNull($guard[1]['to']);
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
