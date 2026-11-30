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
 * **The golden tests of the Set `OP15-EB04`** (one-piece E4/5.1.18, ADR 0244): twenty-three cards whose artifact was
 * read node by node against the printed English text and is compared WHOLE to what the compiler produces — one card per
 * form the Set taught the compiler and per family it named. What each card says and what its artifact carries is
 * written in `src/Plugin/OnePieceCardGame/document/ast/op-15-eb04.md#tests-dor`.
 *
 * The folder `golden/OP15-EB04/` also holds `EB04-051`, a fixture of E4/2.4.3 read by its own test: this test reads
 * only the fixtures it produced (`producedBy` 5.1.18).
 */
final class FifteenthSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP15-EB04';
    private const PRODUCED_BY = '5.1.18';

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.18). */
    private const FORMS = ['owners_leader_or_character', 'power_of', 'leader_and_character_cause', 'given_don_count',
        'turn_number', 'zone_subject', 'apply_each_following', 'attribute_grant', 'player_cause', 'shared_count',
        'unzoned_existence', 'alternative_in_group', 'past_event_object', 'postposed_participle', 'characteristic_total',
        'game_result_replacement', 'deck_construction_rule', 'keyword_effect', 'actor_optional', 'only_characters'];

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
        self::assertSame('OP15-EB04', $fixture['set']);
        self::assertMatchesRegularExpression('/^(OP15|EB04)-/', $number);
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

        self::assertCount(23, iterator_to_array(self::fixtures()));
        foreach (self::FORMS as $covered) {
            self::assertContains($covered, $covers, "a golden card covers {$covered}");
        }
    }

    /**
     * « Give up to 1 rested DON!! card to **its owner's Leader or 1 of their Characters** » — one group of the composed
     * category, the owner of the DON!! card both times (`owners`), as « your Leader or 1 of your Characters » is. The
     * guard: after `your`, `their` names someone else, and the two groups are not joined.
     */
    public function testTheOwnersLeaderOrOneOfTheirCharacters(): void
    {
        $recipient = $this->artifact('OP15-010')['text'][0]['instructions'][0]['recipient'];

        self::assertSame([true, 'owners', ['leader_or_character'], 'exactly_n', 1], [$recipient['resolved'],
            $recipient['owner'], $recipient['categories'], $recipient['quantity']['quantity'],
            $recipient['quantity']['value']]);
        $guard = $this->assembled('OP15-010', 'Give up to 1 rested DON!! card to your Leader or 1 of their Characters.');
        $instruction = $guard['text'][0]['instructions'][0];
        self::assertSame(['leader'], $instruction['recipient']['categories']);
        self::assertFalse($instruction['resolved']);
    }

    /**
     * « trash 1 Character card **with a power of 6000 or less** from your hand instead » — `power` `or_less`, the form
     * « with a base power of {n} » already reads for the base power. The guard: that form still reads `base_power`.
     */
    public function testAPowerOf(): void
    {
        $instruction = $this->artifact('OP15-003')['text'][0]['instructions'][0];
        $filter = $instruction['target']['filters'][0];

        self::assertSame([true, 'power', 'or_less', 6000, 'hand_zone'], [$instruction['resolved'], $filter['filter'],
            $filter['comparator'], $filter['value'], $instruction['from']['zone']]);
        $guard = $this->artifact('EB04-005')['text'][0]['instructions'][0]['unless']['object']['filters'][0];
        self::assertSame(['base_power', 'or_more', 5000], [$guard['filter'], $guard['comparator'], $guard['value']]);
    }

    /**
     * « cannot be rested **by your opponent's Leader and Character effects** and gains [Blocker] » — a `card_effect`
     * cause owned by the opponent, `of` the composed category, then the second instruction. The guard: another
     * category than `Character` after `and` is not read.
     */
    public function testTheEffectsOfALeaderAndCharacters(): void
    {
        $instructions = $this->artifact('OP15-024')['text'][0]['instructions'];
        $cause = $instructions[0]['cause'];

        self::assertSame(['card_effect', 'opponents', ['leader_or_character'], 'gains', 'blocker'], [$cause['cause'],
            $cause['owner'], $cause['of']['categories'], $instructions[1]['predicate'],
            $instructions[1]['grants'][0]['keyword']]);
        $guard = $this->assembled('OP15-024', '[Opponent\'s Turn] This Character cannot be rested by your opponent\'s'
            . ' Leader and Stage effects.');
        self::assertNull($guard['text'][0]['instructions'][0]['cause']);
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
