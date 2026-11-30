<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Golden;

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
 * **The golden tests of the Sets outside the main series** (one-piece E4/5.1.22, ADR 0248): the extra boosters `EB-…`,
 * the starter decks `ST-…`, the promotion packs `PRB-…` and the promotional cards. Fourteen cards whose artifact was
 * read node by node against the printed English text and is compared WHOLE to what the compiler produces — the form
 * the task taught the compiler, the four cards of the deck lists that had no golden card, one card per family it named
 * or created. What each card says and what its artifact carries is written in
 * `src/Plugin/OnePieceCardGame/document/ast/hors-sets-principaux.md#tests-dor`.
 *
 * The fixtures live in the folder of their Set (`golden/{Set}/`), next to those other tasks produced: this test reads
 * only the fixtures it produced (`producedBy` 5.1.22).
 */
final class OtherSetsGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden';
    private const PRODUCED_BY = '5.1.22';
    private const MAIN_SET = '/^(OP-\d\d|OP1[45]-EB04)$/';

    /** The forms the task taught the compiler, and the families it named or created (E4/5.1.22). */
    private const FORMS = ['or_is_name', 'deck_list', 'alternative_verb', 'alternative_recipient', 'no_base_effect',
        'restated_replaced_event', 'alternative_zone', 'alternative_value', 'coordinated_object', 'granted_replacement',
        'coordinated_groups'];

    private ?TrackedCardCorpus $corpus = null;

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function fixtures(): iterable
    {
        foreach (glob(self::GOLDEN . '/*/*.json') ?: [] as $file) {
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
        self::assertDoesNotMatchRegularExpression(self::MAIN_SET, (string) $fixture['set'], $number);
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
     * « If your Leader has the {Land of Wano} type **or is [Portgas.D.Ace]** » — a bare `is` after the connector is the
     * elided predicate of the previous subject, never an existence (which prints `there is`): a compound `or` of two
     * leaves on « your Leader ». The guards: « and there are no other [Oars] cards » (`OP15-080`) is an existence
     * (ADR 0275), and « and is active » (`OP06-088`) keeps its reading.
     */
    public function testOrIsNameIsTheElidedPredicate(): void
    {
        $leaf = static fn (array $l): array => [$l['subject']['owner'], $l['subject']['categories'], $l['predicate']];
        foreach (['EB02-006' => 0, 'ST23-002' => 1] as $number => $effect) {
            $condition = $this->artifact($number)['text'][$effect]['instructions'][0]['condition'];

            self::assertSame(['or', true], [$condition['operator'], $condition['resolved']], $number);
            self::assertSame(
                [['your', ['leader'], 'has'], ['your', ['leader'], 'is']],
                array_map($leaf, $condition['operands']),
                $number,
            );
            self::assertSame('name', $condition['operands'][1]['object']['filters'][0]['filter'], $number);
        }
        // « and there are no other [Oars] cards » is the existence, on the field the first leaf prints (E4/5.1.27,
        // ADR 0275).
        $oars = $this->artifact('OP15-080')['text'][0]['condition'];
        self::assertSame(['and', true, 'is', null, ['field', 'your']], [$oars['operator'], $oars['resolved'],
            $oars['operands'][1]['predicate'], $oars['operands'][1]['object'],
            [$oars['operands'][1]['subject']['zone']['zone'], $oars['operands'][1]['subject']['zone']['owner']]]);
        self::assertSame(['and', true], [$this->artifact('OP06-088')['text'][0]['condition']['operator'],
            $this->artifact('OP06-088')['text'][0]['condition']['resolved']]);
    }

    /**
     * « When this Character **battles and K.O.'s** your opponent's Character » — ONE event (ADR 0265): the opponent's
     * Character is K.O.'d, the cause `battle`, its author this Character.
     */
    public function testBattlesAndKnockOutsIsOneEvent(): void
    {
        foreach (['OP02-094', 'OP04-086'] as $number) {
            $event = $this->artifact($number)['text'][0]['windows'][0]['event'];

            self::assertSame([true, 'opponents', ['character'], 'is', 'ko', 'battle', 'this', ['character']], [
                $event['resolved'], $event['subject']['owner'], $event['subject']['categories'], $event['predicate'],
                $event['verb'], $event['cause']['cause'], $event['cause']['agent']['owner'],
                $event['cause']['agent']['categories'],
            ], $number);
        }
    }

    /** @return array<string, mixed> */
    private function artifact(string $number): array
    {
        $face = $this->corpus()->face($number);
        self::assertNotNull($face, $number);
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
        $artifact = $this->assembler->assemble($number, $face);
        $validation = (new OnePieceAstValidator(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'))
            ->validate($artifact, $face->text, $face->triggerText);
        self::assertSame([], array_map('strval', $validation->violations), $number);

        return $artifact;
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
