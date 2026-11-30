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
 * **The golden tests of the Set `OP-11`** (one-piece E4/5.1.14, ADR 0240): twenty cards whose artifact was read node
 * by node against the printed English text and is compared WHOLE to what the compiler produces — one card per form the
 * Set taught the compiler and per family it named. What each card says and what its artifact carries is written in
 * `src/Plugin/OnePieceCardGame/document/ast/op-11.md#tests-dor`.
 *
 * A golden artifact is what the compiler reads TODAY; a remainder it keeps is a family named in `op-11.md`, and the
 * day a parser or the schema reads it, the fixture moves — the move is the result.
 */
final class EleventhSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-11';
    private const PRODUCED_BY = '5.1.14';

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.14). */
    private const FORMS = ['shared_closing', 'cost_after_condition', 'colors_include', 'effects_of', 'chosen_value',
        'only_have', 'condition_list', 'postposed_participle', 'each_of_groups', 'alternative_in_group',
        'trailing_complement', 'alternative_verb', 'keyword_effect', 'coordinated_subject'];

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
        self::assertSame('OP-11', $fixture['set']);
        self::assertStringStartsWith('OP11-', $number);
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
     * « set up to 1 of your {Fish-Man} or {Merfolk} type Characters **and** up to 1 of your DON!! cards **as active** »
     * — the closing part of the gap form `set {selector} as active` printed once after the second object: two
     * `set_active`, neither with a state of its own. The same with a second object of another kind (`EB04-013`, « … and
     * your Leader as active »). The guard: no closing part after the second object, and the gap form is not read.
     */
    public function testTheClosingPartSharedByTwoObjects(): void
    {
        $instructions = $this->artifact('OP11-021')['text'][0]['instructions'];
        $leader = $this->artifact('EB04-013')['text'][0]['instructions'];
        $guard = $this->assembled('OP11-021', 'Set up to 1 of your Characters and up to 1 of your DON!! cards.');

        self::assertSame([['set_active', null, true], ['set_active', null, true]], array_map(
            static fn (array $i): array => [$i['verb'], $i['state'], $i['resolved']],
            $instructions,
        ));
        self::assertSame(['character', 'don_card'], [$instructions[0]['target']['categories'][0],
            $instructions[1]['target']['categories'][0]]);
        self::assertSame(['set_active', 'set_active'], array_column($leader, 'verb'));
        self::assertNotSame('set_active', $guard['text'][0]['instructions'][0]['verb']);
    }

    /**
     * « If your Leader is [Shirahoshi], **you may** rest this Character and turn 1 card …: » — after a condition that
     * opens the body, `you may` opens the cost as at the head of the effect: the COST is optional, its two actions one
     * choice (8.3.1.4). The guard: `you may` inside a cost (« DON!! −1, You may rest this Character », `OP11-070`)
     * still makes its own action optional, not the cost.
     */
    public function testAnOptionalCostAfterACondition(): void
    {
        $cost = $this->artifact('OP11-103')['text'][0]['cost'];
        $inside = $this->artifact('OP11-070')['text'][1]['cost'];

        self::assertTrue($cost['optional']);
        self::assertSame([false, false], array_map(
            static fn (array $action): bool => $action['instruction']['optional'],
            $cost['actions'],
        ));
        self::assertFalse($inside['optional']);
        self::assertTrue($inside['actions'][1]['instruction']['optional']);
    }

    /**
     * « If your Leader's **colors include blue** » — a multicolored card has each of its colors (2.3.5): the predicate
     * `includes` and the filter `color`, as « your Leader's type includes "X" » gives `includes` and its filter.
     */
    public function testTheColorsALeaderIncludes(): void
    {
        $condition = $this->artifact('OP11-080')['text'][0]['instructions'][0]['condition'];

        self::assertSame(['includes', true, ['leader']], [$condition['predicate'], $condition['resolved'],
            $condition['subject']['categories']]);
        self::assertSame(['color', ['color' => 'bleu']], [$condition['object']['filter'],
            $condition['object']['value']]);
    }

    /**
     * « cannot be K.O.'d **by effects of Characters without the ＜Special＞ attribute** » — the cards printed after the
     * effect noun are `Cause.of` (10.2.1.3); the same with an owner (`OP14-003`). The guards: the marker `of` belongs
     * to the causes, not to the selector — « the same number of cards » (`OP09-059`) stays unread —, and « by your
     * opponent's effects » keeps its owner and no `of`.
     */
    public function testTheEffectsOfCardsAsACause(): void
    {
        $cause = $this->artifact('OP11-005')['text'][1]['instructions'][0]['cause'];
        $owned = $this->artifact('OP14-003')['text'][0]['instructions'][0]['cause'];
        $guard = $this->artifact('OP09-059')['text'][0]['instructions'];
        $opponents = $this->artifact('OP11-101')['text'][1]['replaces']['cause'];

        self::assertSame(['card_effect', null, ['character']], [$cause['cause'], $cause['owner'],
            $cause['of']['categories']]);
        self::assertSame([['attribute', true]], array_map(
            static fn (array $filter): array => [$filter['filter'], $filter['negated']],
            $cause['of']['filters'],
        ));
        self::assertSame('opponents', $owned['of']['owner']);
        self::assertFalse($guard[array_key_last($guard)]['resolved']);
        self::assertSame('opponents', $opponents['owner']);
        self::assertArrayNotHasKey('of', $opponents);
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
