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
 * **The golden tests of the Set `OP-12`** (one-piece E4/5.1.15, ADR 0241): twenty cards whose artifact was read node
 * by node against the printed English text and is compared WHOLE to what the compiler produces — one card per form the
 * Set taught the compiler and per family it named. What each card says and what its artifact carries is written in
 * `src/Plugin/OnePieceCardGame/document/ast/op-12.md#tests-dor`. « you only have … » (ADR 0262) has no card in the Set:
 * its test reads `OP11-046` and `OP13-095`.
 *
 * A golden artifact is what the compiler reads TODAY; a remainder it keeps is a family named in `op-11.md`, and the
 * day a parser or the schema reads it, the fixture moves — the move is the result.
 */
final class TwelfthSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-12';
    private const PRODUCED_BY = '5.1.15';

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.15). */
    private const FORMS = ['shared_modifier', 'second_modifier', 'group_total', 'past_event_object',
        'alternative_in_group', 'window_in_clause', 'keyword_effect', 'deck_construction_rule', 'number_of',
        'deferred_window', 'play_cost_reduction', 'coordinated_groups', 'instead_of_instruction'];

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
        self::assertSame('OP-12', $fixture['set']);
        self::assertStringStartsWith('OP12-', $number);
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
     * « If you only have Characters with a type including "GERMA" » — written as « If the only Characters on your field
     * are {Impel Down} type Characters » (`OP16-022`), the same representation so that the same rule applies (ADR
     * 0262): the subject `all` `character` of `your` `field`, the predicate `is`, the object the printed group, its
     * bare plural without a quantity. The guards: a printed quantity (« you only have 2 Characters … ») or a group with
     * no filter is not read.
     */
    public function testYouOnlyHaveIsTheOnlyCharacters(): void
    {
        $only = $this->artifact('OP11-046')['text'][1]['condition'];
        $impel = $this->artifact('OP16-022')['text'][0]['instructions'][0]['condition'];
        $dragons = $this->artifact('OP13-095')['text'][0]['instructions'][0]['condition'];
        $shape = static fn (array $leaf): array => [$leaf['resolved'], $leaf['predicate'],
            $leaf['subject']['quantity']['quantity'], $leaf['subject']['owner'], $leaf['subject']['categories'],
            $leaf['subject']['zone']['zone'], $leaf['subject']['zone']['owner'], $leaf['object']['quantity'],
            $leaf['object']['categories']];

        self::assertSame($shape($impel), $shape($only));
        self::assertSame($shape($impel), $shape($dragons));
        self::assertSame(['type_including', 'GERMA'], [$only['object']['filters'][0]['filter'],
            $only['object']['filters'][0]['value']['text']]);
        foreach (['If you only have 2 Characters with a cost of 5 or more, draw 1 card.',
            'If you only have Characters, draw 1 card.'] as $text) {
            $effect = $this->assembled('OP11-046', "[On Play] {$text}")['text'][0];
            $condition = $effect['instructions'][0]['condition'];
            self::assertNotSame('is', $condition['predicate'] ?? null, $text);
        }
    }

    /**
     * « give your opponent's Leader **and** all of their Characters **−1000 power during this turn** » — the modifier
     * and the duration printed once after the second object of `give` are the first's too: two `give_modifier`, each
     * its own target (`OP18-020` the same). The guard: with no modifier after the second object, `give` stays
     * undecided between `give_modifier` and `give_don`.
     */
    public function testTheModifierSharedByTwoObjects(): void
    {
        $instructions = array_slice($this->artifact('OP12-018')['text'][0]['instructions'], 2);
        $vivi = $this->artifact('OP18-020')['text'][0]['instructions'];
        $guard = $this->assembled('OP12-018', "[Main] Give your opponent's Leader and all of their Characters.");
        $read = static fn (array $i): array => [$i['verb'], $i['modifier']['modifier'], $i['modifier']['value'],
            $i['duration'], $i['target']['categories'], $i['resolved']];

        self::assertSame([
            ['give_modifier', 'power_decrease', -1000, 'this_turn', ['leader'], true],
            ['give_modifier', 'power_decrease', -1000, 'this_turn', ['character'], true],
        ], array_map($read, $instructions));
        self::assertSame([-5000, -5000], [$vivi[0]['modifier']['value'], $vivi[1]['modifier']['value']]);
        self::assertNull($guard['text'][0]['instructions'][0]['verb']);
    }

    /**
     * « this Character gains +2000 power **and +5 cost** » — one instruction carries one modifier: the second is an
     * instruction of its own, the same target and predicate. « +1000 power and +2 cost for every 5 cards in your trash »
     * (`EB04-048`) counts for both since ADR 0268 (E4/5.1.23 — this test held it unread until Raulnet decided).
     */
    public function testASecondModifierAfterAnd(): void
    {
        $instructions = $this->artifact('OP12-063')['text'][0]['instructions'];
        $guard = $this->artifact('EB04-048')['text'][0]['instructions'];

        self::assertSame([['gains', 'power_increase', 2000, null], ['gains', 'cost_increase', 5, 'and']], array_map(
            static fn (array $i): array => [$i['predicate'], $i['modifier']['modifier'], $i['modifier']['value'],
                $i['link']],
            $instructions,
        ));
        self::assertSame(['this', ['character']], [$instructions[1]['target']['owner'],
            $instructions[1]['target']['categories']]);
        self::assertSame('t0.i1.target', $instructions[1]['target']['id']);
        self::assertCount(2, $guard);
        self::assertSame([1000, 2], array_map(
            static fn (array $i): int => $i['modifier']['value']['multiplier'],
            $guard,
        ));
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
