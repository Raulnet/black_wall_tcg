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
 * **The golden tests of the Set `OP-09`** (one-piece E4/5.1.12, ADR 0238): twenty cards whose artifact was read node
 * by node against the printed English text and is compared WHOLE to what the compiler produces — one card per form the
 * Set taught the compiler and per family it named. What each card says and what its artifact carries is written in
 * `src/Plugin/OnePieceCardGame/document/ast/op-09.md#tests-dor`.
 *
 * A golden artifact is what the compiler reads TODAY; a remainder it keeps is a family named in `op-09.md`, and the
 * day a parser or the schema reads it, the fixture moves — the move is the result.
 */
final class NinthSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-09';
    private const PRODUCED_BY = '5.1.12';

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.12). */
    private const FORMS = ['filter_conjunction', 'either_or', 'alternative_grant', 'trailing_complement', 'number_of',
        'none_of_prohibition', 'coordinated_subject', 'keyword_effect'];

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
        self::assertSame('OP-09', $fixture['set']);
        self::assertStringStartsWith('OP09-', $number);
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
     * « If your Leader has 7000 power or more and the {Kid Pirates} type » — two filters the subject has, joined by
     * `and`: two leaves, the subject and the predicate recopied, both required. The guard: a second leaf with its own
     * subject (« … the {ODYSSEY} type and you have 2 or more rested Characters », `OP09-039`) keeps its reading.
     */
    public function testTwoFiltersASubjectHas(): void
    {
        $condition = $this->artifact('OP09-017')['text'][0]['condition'];
        $kept = $this->artifact('OP09-039')['text'][0]['instructions'][0]['condition'];

        self::assertSame(['and', true], [$condition['operator'], $condition['resolved']]);
        self::assertSame([['leader'], ['leader']], array_map(
            static fn (array $leaf): array => $leaf['subject']['categories'],
            $condition['operands'],
        ));
        self::assertSame(['power', 'type'], array_map(
            static fn (array $leaf): string => $leaf['object']['filter'],
            $condition['operands'],
        ));
        self::assertSame([7000, 'or_more'], [$condition['operands'][0]['object']['value'],
            $condition['operands'][0]['object']['comparator']]);
        self::assertSame(['self_player'], $kept['operands'][1]['subject']['categories']);
    }

    /**
     * « if either you or your opponent has 0 Life cards » — the two subjects `either` announces: a compound `or`, the
     * predicate and its object read for both. The guard: « If you and your opponent have a total of 5 or less Life
     * cards » (`OP09-114`, `coordinated_subject`) is no `either`, and stays unread.
     */
    public function testEitherOfTwoSubjects(): void
    {
        $condition = $this->artifact('OP09-118')['text'][1]['instructions'][0]['condition'];
        $guard = $this->artifact('OP09-114')['text'][0]['instructions'][0]['condition'];

        self::assertSame(['or', true], [$condition['operator'], $condition['resolved']]);
        foreach ($condition['operands'] as $k => $leaf) {
            self::assertSame([[['self_player'], ['opponent_player']][$k], 'has', ['life_card'], 0], [
                $leaf['subject']['categories'], $leaf['predicate'], $leaf['object']['categories'],
                $leaf['object']['quantity']['value'],
            ]);
        }
        self::assertSame(['t1.i0.c.c0.object', 't1.i0.c.c1.object'], array_map(
            static fn (array $leaf): string => $leaf['object']['id'],
            $condition['operands'],
        ));
        self::assertFalse($guard['resolved']);
    }

    /**
     * « When your {Dressrosa} type Character is removed from the field by your opponent's effect or K.O.'d »
     * (`OP10-042`; no card of `OP-09` prints it) — an event the same subject undergoes, its subject and `is` elided
     * after `or`; the cause printed before the `or` is the removal's alone. The guard: a REPLACED event (« would be
     * removed … or K.O.'d », `OP08-045`, `alternative_event`) is not elided, and keeps its remainder.
     */
    public function testAnEventElidedAfterOr(): void
    {
        $event = $this->artifact('OP10-042')['text'][1]['windows'][0]['event'];
        $replaced = $this->artifact('OP08-045')['text'][0]['replaces'];

        self::assertSame(['or', true], [$event['operator'], $event['resolved']]);
        self::assertSame(['leave', 'ko'], array_column($event['operands'], 'verb'));
        self::assertSame(['card_effect', null], array_map(
            static fn (array $leaf): ?string => $leaf['cause']['cause'] ?? null,
            $event['operands'],
        ));
        self::assertSame($event['operands'][0]['subject']['filters'], $event['operands'][1]['subject']['filters']);
        // Two replaced events joined by `or` are read since E4/5.1.26 (schema 1.9): the options of an alternative.
        self::assertSame([true, ['leave', 'ko']], [$replaced['resolved'], [$replaced['choices'][0][0]['verb'],
            $replaced['choices'][1][0]['verb']]]);
    }

    /**
     * The guard against a keyword list closed by `or`: « gains [Double Attack], [Banish] or [Blocker] » gives ONE of
     * them — `grants` would say all three, resolved and false; the list stays unread (`alternative_grant`), while a
     * list joined by `and` is given whole.
     */
    public function testAKeywordListClosedByOrIsNotGiven(): void
    {
        $alternative = $this->artifact('OP09-084')['text'][0]['instructions'][0];
        $joined = $this->assembled('OP09-084', '[On Play] This Character gains [Rush] and [Blocker] during this turn.')
            ['text'][0]['instructions'][0];

        self::assertSame([[], false], [$alternative['grants'], $alternative['resolved']]);
        self::assertFalse($this->artifact('OP18-085')['text'][0]['instructions'][0]['resolved']);
        self::assertSame(['rush', 'blocker'], array_column($joined['grants'], 'keyword'));
        self::assertTrue($joined['resolved']);
    }

    /**
     * A complement printed after the second branch of an alternative between two descriptions of one category
     * (« {Cross Guild} type Character card or Character card with a type including "Baroque Works" with a cost of 5 or
     * less ») bounds both branches (ADR 0268, E4/5.1.23 — this test held it unread until Raulnet decided): a filter of
     * the group beside the alternative; with nothing after the second branch (`OP09-044`), the alternative alone.
     */
    public function testATrailingComplementBoundsBothBranches(): void
    {
        $trailing = $this->artifact('OP09-046')['text'][0]['instructions'][0]['target'];
        $read = $this->artifact('OP09-044')['text'][0]['instructions'][1]['target'];

        self::assertTrue($trailing['resolved']);
        self::assertSame([null, 'cost'], array_map(static fn (array $f): ?string => $f['filter'] ?? null, $trailing['filters']));
        self::assertTrue($read['resolved']);
        self::assertSame(['type', 'type_including'], array_column($read['filters'][0]['any'], 'filter'));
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
