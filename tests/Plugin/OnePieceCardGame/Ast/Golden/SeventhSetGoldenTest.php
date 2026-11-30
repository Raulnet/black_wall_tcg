<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Golden;

use App\Plugin\OnePieceCardGame\Ast\Assembly\CardFace;
use App\Plugin\OnePieceCardGame\Ast\Assembly\ParticipleAnaphora;
use App\Plugin\OnePieceCardGame\Ast\Assembly\TrackedCardCorpus;
use App\Plugin\OnePieceCardGame\Ast\Cost\OnePieceCostParser;
use App\Plugin\OnePieceCardGame\Ast\Instruction\OnePieceInstructionParser;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstAssembler;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstValidator;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\OnePieceEffectSegmenter;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The golden tests of the Set `OP-07`** (one-piece E4/5.1.10, ADR 0236): eighteen cards whose artifact was read node
 * by node against the printed English text and is compared WHOLE to what the compiler produces — one card per form the
 * Set taught the compiler and per family it named. What each card says and what its artifact carries is written in
 * `src/Plugin/OnePieceCardGame/document/ast/op-07.md#tests-dor`.
 *
 * A golden artifact is what the compiler reads TODAY; a remainder it keeps is a family named in `op-07.md`, and the
 * day a parser or the schema reads it, the fixture moves — the move is the result.
 */
final class SeventhSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-07';
    private const PRODUCED_BY = '5.1.10';

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.10). */
    private const FORMS = ['leave_event', 'conditioned_replacement', 'participle_destination', 'condition_duration',
        'alternative_in_group', 'window_in_clause', 'plural_anaphora', 'each_of_groups', 'keyword_effect'];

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
        self::assertSame('OP-07', $fixture['set']);
        self::assertStringStartsWith('OP07-', $number);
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

        self::assertCount(18, iterator_to_array(self::fixtures()));
        foreach (self::FORMS as $covered) {
            self::assertContains($covered, $covers, "a golden card covers {$covered}");
        }
    }

    /**
     * 4.11: « when a Character is removed from the field by your effect » — the event `leave`, the zone it leaves in
     * `from`, the cause read after it, as « this Character is K.O.'d by your opponent's effect » already is.
     */
    public function testARemovalFromTheFieldIsALeaveEvent(): void
    {
        $event = $this->artifact('OP07-038')['text'][0]['windows'][0]['event'];

        self::assertSame(['is', 'leave', 'field', 'card_effect', 'your', true], [$event['predicate'], $event['verb'],
            $event['from']['zone'], $event['cause']['cause'], $event['cause']['owner'], $event['resolved']]);
    }

    /**
     * 8.1.3.4: « If your Leader has the {X} type and this Character would be removed … instead » — the condition that
     * gates the replacement in `Effect.condition`, the replaced event in `Effect.replaces`. The guard: two replaced
     * events joined by `or` (« would be K.O.'d or would be removed », `OP13-046`) are not a condition and stay unread.
     */
    public function testAConditionPrintedBeforeTheReplacedEvent(): void
    {
        $effect = $this->artifact('OP07-042')['text'][0];
        $two = $this->artifact('OP13-046')['text'][1];

        self::assertSame(['replacement', 'has', ['leader']], [$effect['category'], $effect['condition']['predicate'],
            $effect['condition']['subject']['categories']]);
        self::assertSame(['would', 'leave', 'opponents', true], [$effect['replaces']['predicate'],
            $effect['replaces']['verb'], $effect['replaces']['cause']['owner'], $effect['resolved']]);
        self::assertNull($two['condition']);
        // « would be K.O.'d or would be removed … » is read since E4/5.1.26 (schema 1.9): an alternative of events.
        self::assertSame([true, 'or'], [$two['replaces']['resolved'], $two['replaces']['choices'][1][0]['link']]);
    }

    /**
     * 1.3.6: « for every 3 cards placed at the bottom of your deck » — the cards the earlier `place` moved there, the
     * divisor 3. The destination the participle prints must be the one that instruction moved them to.
     */
    public function testAParticipleWithItsDestination(): void
    {
        $value = $this->artifact('OP07-091')['text'][0]['instructions'][2]['modifier']['value'];

        self::assertSame(['t0.i1.target', 3, 1000, true], [$value['counted']['refersTo'], $value['divisor'],
            $value['multiplier'], $value['counted']['resolved']]);
    }

    /** The guard: a participle whose printed destination is not the one its verb moved the cards to takes up nothing. */
    public function testAParticipleToAnotherZoneTakesNothingUp(): void
    {
        $zone = static fn (string $position): array => ['zone' => 'deck_zone', 'owner' => 'your',
            'position' => $position, 'order' => null];
        $effect = ['id' => 't0', 'resolved' => true, 'instructions' => [
            ['id' => 't0.i0', 'resolved' => true, 'verb' => 'place', 'target' => ['id' => 't0.i0.target',
                'resolved' => true, 'categories' => ['card']], 'to' => $zone('top')],
            ['id' => 't0.i1', 'resolved' => true, 'verb' => null, 'target' => null, 'modifier' => ['value' => [
                'counted' => ['id' => 't0.i1.count', 'resolved' => true, 'categories' => ['card'],
                    ParsedSelector::PARTICIPLE => ['verb' => 'place', 'source' => ['text' => 'placed at the bottom',
                        'start' => 0, 'end' => 20], 'plural' => false, 'to' => $zone('bottom')]],
            ]]],
        ]];

        $counted = ParticipleAnaphora::resolve($effect)['instructions'][1]['modifier']['value']['counted'];

        self::assertFalse($counted['resolved']);
        self::assertArrayNotHasKey('refersTo', $counted);
    }

    /**
     * `ConditionLeaf.duration`: « if the selected card attacks during this turn » — the duration over which the
     * attack is awaited. The guard: « If a Character is rested by your effect » (`OP07-031`), an event an effect
     * printed without a window, stays the family `window_in_clause`.
     */
    public function testADurationAfterAPredicateWithNoObject(): void
    {
        $condition = $this->artifact('OP07-057')['text'][0]['instructions'][2]['condition'];
        $window = $this->artifact('OP07-031')['text'][1];

        self::assertSame(['attacks', 'this_turn', true, 't0.i0.target'], [$condition['predicate'],
            $condition['duration'], $condition['resolved'], $condition['subject']['refersTo']]);
        self::assertSame(['permanent', false], [$window['category'], $window['condition']['resolved']]);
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
