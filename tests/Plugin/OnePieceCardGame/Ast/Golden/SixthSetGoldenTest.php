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
 * **The golden tests of the Set `OP-06`** (one-piece E4/5.1.9, ADR 0235): seventeen cards whose artifact was read node
 * by node against the printed English text and is compared WHOLE to what the compiler produces — one card per form the
 * Set taught the compiler and per family it named. What each card says and what its artifact carries is written in
 * `src/Plugin/OnePieceCardGame/document/ast/op-06.md#tests-dor`.
 *
 * A golden artifact is what the compiler reads TODAY; a remainder it keeps is a family named in `op-06.md`, and the
 * day a parser or the schema reads it, the fixture moves — the move is the result.
 */
final class SixthSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-06';
    private const PRODUCED_BY = '5.1.9';

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.9). */
    private const FORMS = ['base_power_of', 'power_between', 'obligation', 'effect_subject', 'elided_state',
        'copied_value', 'lost_attribute_icon', 'alternative', 'alternative_zone', 'keyword_effect',
        'distinct_selection'];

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
        self::assertSame('OP-06', $fixture['set']);
        self::assertStringStartsWith('OP06-', $number);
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

        self::assertCount(17, iterator_to_array(self::fixtures()));
        foreach (self::FORMS as $covered) {
            self::assertContains($covered, $covers, "a golden card covers {$covered}");
        }
    }

    /**
     * 4.9.2 and 2.6.1: « with a base power of 6000 or more » is the `base_power` filter, « with 2000 to 5000 power »
     * the `power` filter between its two bounds — the compound form `with a cost of {n} to {m}` already read for cost.
     */
    public function testABasePowerOfAndAPowerRange(): void
    {
        $base = $this->artifact('OP06-012')['text'][0]['condition']['object']['filters'][0];
        $range = $this->artifact('OP06-015')['text'][0]['instructions'][0]['target']['filters'][1];

        self::assertSame(['base_power', 'or_more', 6000, true], [$base['filter'], $base['comparator'], $base['value'],
            $base['resolved']]);
        self::assertSame(['power', 'between', 2000, 5000], [$range['filter'], $range['comparator'], $range['value'],
            $range['valueMax']]);
    }

    /**
     * 8.1.2: « your opponent must place 1 card from their hand at the bottom of their deck » — `must` says what an
     * instruction printed without « may » already is: the opponent acts, `optional` false.
     */
    public function testMustIsTheObligation(): void
    {
        $instruction = $this->artifact('OP06-044')['text'][0]['instructions'][0];

        self::assertSame(['place', false, true, ['opponent_player']], [$instruction['verb'], $instruction['optional'],
            $instruction['resolved'], $instruction['actor']['categories']]);
    }

    /**
     * 8.2.1.1: « This Character's effect is negated during this turn » — the subject is the EFFECT the card possesses,
     * the `CardEffect` of « negate the effect of … ». The guard: « Your opponent's [On Play] effects are negated »
     * (a player's effects, no card possessed) stays the group of effects it was.
     */
    public function testAPossessedEffectAsTheSubject(): void
    {
        $target = $this->artifact('OP06-083')['text'][1]['instructions'][0]['target'];
        $players = $this->artifact('OP09-081')['text'][1]['instructions'][0]['target'];

        self::assertSame([null, ['character'], 'this', true], [$target['window'], $target['of']['categories'],
            $target['of']['owner'], $target['resolved']]);
        self::assertSame([['effect'], 'opponents'], [$players['categories'], $players['owner']]);
    }

    /**
     * « If your Leader has the {Dressrosa} type and is active » — the subject of the second leaf is elided, and a bare
     * state (`active`) designates no card. « or is [Portgas.D.Ace] » was left unread here, an inverted leaf being
     * thought possible; since E4/5.1.22 a ONE-word `is` is never an existence (which prints `there is`), and the leaf
     * is the elided predicate of « your Leader » (`OtherSetsGoldenTest::testOrIsNameIsTheElidedPredicate`).
     */
    public function testAnElidedSubjectBeforeABareState(): void
    {
        $condition = $this->artifact('OP06-088')['text'][0]['condition'];
        $inverted = $this->artifact('EB02-006')['text'][0]['instructions'][0]['condition'];

        self::assertSame(['and', true], [$condition['operator'], $condition['resolved']]);
        self::assertSame(['leader'], $condition['operands'][1]['subject']['categories']);
        self::assertSame(['state', 'active'], [$condition['operands'][1]['object']['filter'],
            $condition['operands'][1]['object']['value']['state']]);
        self::assertSame(['or', true], [$inverted['operator'], $inverted['resolved']]);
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
