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
 * **The answers of 22 November, written** (one-piece E4/5.1.28, ADR 0305 → 0308 and 0274), on the cards that print
 * each form, against their English text:
 *
 * - one GOLDEN test per form — the new golden of the task (`producedBy` 5.1.28: P-103) and the goldens refreshed with
 *   the reading (`covers`: OP12-020, OP15-022, OP15-031);
 * - the limits: the same words under a prohibition (ADR 0306), the cards of the same family left as they were.
 */
final class NovemberAnswersTest extends TestCase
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
            if (\is_array($fixture) && ($fixture['producedBy'] ?? null) === '5.1.28') {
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

        $forms = ['past_fact_read', 'deferred_game_result_read', 'given_don_value_read', 'per_card_from_hand_read'];

        foreach ($forms as $form) {
            self::assertContains($form, $covers);
        }
    }

    /** ADR 0306: a present predicate over this turn that conditions an action is a fact; under a prohibition, awaited. */
    public function testABattleThisTurnBeforeAnActionIsAFact(): void
    {
        $leaf = $this->artifact('OP12-020')['text'][0]['instructions'][0]['condition'];
        self::assertSame(['battles', 'opponents', 'this_turn', true], [$leaf['predicate'], $leaf['object']['owner'],
            $leaf['duration'], $leaf['past']]);

        foreach (['ST21-003' => [0, 1], 'OP07-057' => [0, 2], 'OP12-077' => [0, 2], 'ST01-016' => [0, 1]] as $number
            => [$effect, $at]) {
            $instruction = $this->artifact($number)['text'][$effect]['instructions'][$at];
            self::assertSame('cannot', $instruction['predicate'], $number);
            self::assertSame('this_turn', $instruction['condition']['duration'], $number);
            self::assertArrayNotHasKey('past', $instruction['condition'], $number);
        }
    }

    /** ADR 0307: the loss by an empty deck replaced by the loss deferred to the end of the turn, no condition read. */
    public function testTheLossIsDeferredToTheEndOfTheTurn(): void
    {
        $effect = $this->artifact('OP15-022')['text'][0];
        self::assertSame(['replacement', true, 'would', 'loses_game', 'has', 'deck_zone'], [$effect['category'],
            $effect['accordingToRules'], $effect['replaces']['predicate'], $effect['replaces']['replacedPredicate'],
            $effect['replaces']['condition']['predicate'], $effect['replaces']['condition']['object']['zone']['zone']]);
        self::assertCount(1, $effect['instructions']);
        $deferred = $effect['instructions'][0];
        self::assertSame(['loses_game', ['self_player'], 'at_end_of_turn', null], [$deferred['predicate'],
            $deferred['target']['categories'], $deferred['window']['window'], $deferred['condition']]);

        // Nami and P-117 print another form: Nami is read already, P-117 waits for the ⚖️ E4-19.
        self::assertSame('wins_game', $this->artifact('OP03-040')['text'][0]['instructions'][0]['predicate']);
        self::assertFalse($this->artifact('P-117')['text'][0]['resolved']);
    }

    /** ADR 0274: « a cost equal to the number of DON!! cards given to it » — `it` the chosen Character, all it carries. */
    public function testTheCostIsComparedToTheDonGivenToTheChosenCharacter(): void
    {
        $condition = $this->artifact('OP15-031')['text'][0]['instructions'][1]['condition'];
        self::assertSame('t0.i0.target', $condition['subject']['refersTo']);
        self::assertSame(['cost', 'equal', 'given_don', ['pronoun'], 't0.i0.target'], [$condition['object']['filter'],
            $condition['object']['comparator'], $condition['object']['value']['characteristic'],
            $condition['object']['value']['of']['categories'], $condition['object']['value']['of']['refersTo']]);

        // « Choose a cost » keeps its reading: the chosen characteristic, no filter.
        self::assertSame('cost', $this->artifact('OP11-081')['text'][0]['instructions'][0]['chosen']);
    }

    /** ADR 0308: « place 2 cards from your hand at the top or bottom of your deck in any order », card by card. */
    public function testCardsFromTheHandArePlacedCardByCard(): void
    {
        foreach (['P-103' => [0, 1], 'OP07-053' => [1, 1], 'OP08-050' => [1, 1], 'OP11-054' => [1, 1]] as $number
            => [$effect, $at]) {
            $to = $this->artifact($number)['text'][$effect]['instructions'][$at]['to'];
            self::assertSame(['deck_zone', 'top_or_bottom', 'any_order', true], [$to['zone'], $to['position'],
                $to['order'], $to['perCard']], $number);
        }
        // One card from the hand, no order printed: nothing to choose card by card.
        self::assertArrayNotHasKey('perCard', $this->artifact('OP08-002')['text'][0]['instructions'][1]['to']);
    }

    /** ADR 0305: the copy reads the opponent's Leader's CURRENT power, never its base power. */
    public function testTheCopiedValueIsTheCurrentPower(): void
    {
        foreach (['OP06-009' => 1, 'EB04-052' => 0, 'OP16-036' => 1] as $number => $effect) {
            $value = $this->artifact($number)['text'][$effect]['instructions'][0]['value'];
            self::assertSame(['base_power', 'power', 'opponents', ['leader']], [$value['characteristic'],
                $value['value']['characteristic'], $value['value']['of']['owner'],
                $value['value']['of']['categories']], $number);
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
