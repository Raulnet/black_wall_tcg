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
 * **The schema 1.7 and the three readings decided by Fable** (one-piece E4/5.1.3, ADR 0226), each on cards that print
 * them, against their English text:
 *
 * - one GOLDEN test per form, the whole artifact read by hand — the event a replacement replaces when it is a
 *   predicate (EB05-052), a count of distinct card names (OP16-034), a value fixed after a possessive (OP16-058) and by
 *   `set_value` (OP07-002), `multicolored` (OP14-108), the source of an `add` « additional » (EB04-031), the action
 *   after a `reveal` that prints its zone (OP06-057), a duration printed once after « A and B » (OP09-097) —
 *   `golden/{Set}/`, `producedBy` 5.1.3; the goldens of 5.1.2 the montée moved (OP12-081, OP16-118, OP17-112,
 *   OP09-093) carry the forms they now show;
 * - the limits of each reading, on the cards that print the neighbouring form.
 */
final class SchemaOneSevenReadingsTest extends TestCase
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
            if (\is_array($fixture) && ($fixture['producedBy'] ?? null) === '5.1.3') {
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
        $forms = ['replaced_predicate', 'count_distinct', 'value_becomes', 'value_becomes_possessive', 'value_set',
            'multicolored', 'repeated_window', 'cause_of', 'additional_source', 'action_after_reveal',
            'shared_duration'];

        foreach ($forms as $form) {
            self::assertContains($form, $covers);
        }
    }

    /** 8.1.3.4, 4.6: the replaced event is a predicate; a replaced K.O. keeps its verb and no `replacedPredicate`. */
    public function testTheReplacedPredicateIsWrittenOnlyWhenTheEventIsAPredicate(): void
    {
        $damage = $this->artifact('EB05-052')['text'][0]['replaces'];
        self::assertSame(['would', 'takes_damage', null], [$damage['predicate'], $damage['replacedPredicate'],
            $damage['verb']]);
        self::assertSame(['self_player'], $damage['target']['categories']);

        $ko = $this->artifact('EB04-031')['text'][0]['replaces'];
        self::assertSame(['would', 'ko'], [$ko['predicate'], $ko['verb']]);
        self::assertArrayNotHasKey('replacedPredicate', $ko);
    }

    /**
     * 2.1, 1.3.6: « with different card names » that is no count (a group played, OP06-062) is not read as one — since
     * E4/5.1.24 (schema 1.9) it is what the cards chosen have distinct, `Selector.distinct`.
     */
    public function testADistinctNameCountIsAModifiersCountOnly(): void
    {
        $count = $this->artifact('OP16-034')['text'][0]['instructions'][0]['modifier']['value'];
        self::assertSame(['card_name', 1, 1000], [$count['distinct'], $count['divisor'], $count['multiplier']]);

        $play = $this->artifact('OP06-062')['text'][0]['instructions'][0];
        self::assertSame('card_name', $play['target']['distinct']);
        self::assertStringNotContainsString('"counted"', (string) json_encode($play));
    }

    /** 4.12.1: `base_power` is not `power`, the value is the number printed, a sign kept. */
    public function testAValueFixedNamesItsCharacteristic(): void
    {
        $values = [
            ['OP16-118', 0, ['counter_symbol', 2000]], ['OP17-112', 0, ['base_power', 8000]],
            ['EB05-046', 1, ['base_power', 7000]], ['OP07-002', 0, ['power', 0]],
        ];
        foreach ($values as [$number, $effect, $value]) {
            $instruction = $this->artifact($number)['text'][$effect]['instructions'][0];
            $fixed = [$instruction['value']['characteristic'], $instruction['value']['value']];
            self::assertSame($value, $fixed, $number);
            self::assertNull($instruction['modifier'], $number);
        }
        // « Your monocolored Leader's base power »: the value is read, and since lexicon 1.26 (E4/5.1.20) the word is
        // the filter `multicolored`, negated (2.3.2, 2.3.6).
        $monocolored = $this->artifact('OP17-005')['text'][1]['instructions'][0];
        self::assertTrue($monocolored['resolved']);
        self::assertSame(['base_power', 8000], [$monocolored['value']['characteristic'], $monocolored['value']['value']]);
    }

    /** 2.3.6: `multicolored` is the object of `is`, alone or as one side of an alternative (OP13-051). */
    public function testMulticoloredIsAFilterWithNoValue(): void
    {
        $leaf = $this->artifact('OP14-108')['text'][0]['instructions'][0]['condition']['operands'][0];
        self::assertSame(['is', 'multicolored', null], [$leaf['predicate'], $leaf['object']['filter'],
            $leaf['object']['value']]);

        $any = $this->artifact('OP13-051')['text'][0]['instructions'][0]['condition']['object']['filters'][0]['any'];
        self::assertSame(['name', 'multicolored'], array_column($any, 'filter'));
    }

    /** 10.2.1.3: the card whose effect is the cause; a window printed again after `or` is one event `or` another. */
    public function testTheCauseOfAnEffectIsTheCardAndTheRepeatedWindowIsOneEvent(): void
    {
        $event = $this->artifact('OP12-081')['text'][1]['windows'][0]['event'];
        $operands = array_column($event['operands'], 'id');
        self::assertSame(['or', ['t1.w0.c0', 't1.w0.c1']], [$event['operator'], $operands]);
        $cause = $event['operands'][1]['cause'];
        self::assertSame(['card_effect', null, null], [$cause['cause'], $cause['owner'], $cause['agent']]);
        self::assertSame(['t1.w0.c1.cause', ['character']], [$cause['of']['id'], $cause['of']['categories']]);

        // « by your opponent's effect »: no card named, no `of`.
        self::assertArrayNotHasKey('of', $this->artifact('EB01-057')['text'][0]['windows'][0]['event']['cause']);
    }

    /** « additional »: the zone of the `add` before it in the sentence, copied; never across « Then, ». */
    public function testAnAdditionalCardTakesTheSourceOfTheAddBeforeIt(): void
    {
        $instructions = $this->artifact('EB04-031')['text'][1]['instructions'];
        self::assertSame($instructions[0]['from'], $instructions[2]['from']);
        self::assertTrue($instructions[2]['resolved']);
    }

    /** An action right after a `reveal` that prints its own zone designates the revealed card. */
    public function testTheActionAfterARevealDesignatesTheRevealedCard(): void
    {
        $instructions = $this->artifact('OP06-057')['text'][0]['instructions'];
        self::assertSame(['play', 't0.i1.target'], [$instructions[2]['verb'], $instructions[2]['target']['refersTo']]);
        self::assertNull($instructions[2]['from']);

        // A `look_at` before the `reveal`: the reveal is among the cards looked at, the action takes it up by « it ».
        $looked = $this->artifact('OP09-095')['text'][0]['instructions'];
        self::assertSame('t0.i1.target', $looked[2]['target']['refersTo']);
    }

    /** A duration printed once after « A and B », both continuous; an action that happens once never takes it. */
    public function testADurationPrintedOnceHoldsForBothContinuousInstructions(): void
    {
        $instructions = $this->artifact('OP09-097')['text'][0]['instructions'];
        self::assertSame(['this_turn', 'this_turn'], array_column($instructions, 'duration'));

        $draw = $this->artifact('OP09-119')['text'][0]['instructions'];
        self::assertSame(['draw', null], [$draw[0]['verb'], $draw[0]['duration']]);
        self::assertSame('this_turn', $draw[1]['duration']);

        // « Then, » is another sentence: OP09-093's first `negate` keeps its own duration.
        $teach = $this->artifact('OP09-093')['text'][1]['instructions'];
        self::assertSame(
            ['this_turn', 'until_end_of_opponents_next_turn', 'until_end_of_opponents_next_turn'],
            array_column($teach, 'duration'),
        );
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
