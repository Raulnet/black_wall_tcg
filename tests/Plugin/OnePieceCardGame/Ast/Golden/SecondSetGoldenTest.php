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
 * **The golden tests of the Set `OP-02`** (one-piece E4/5.1.1, ⚖️ E4-8, ADR 0231): twenty-six cards whose artifact was
 * read node by node against the printed English text, and is compared WHOLE to what the compiler produces — one card
 * at least per category of effect, per form the Set taught the compiler, and per family the Set named. What each card
 * says and what its artifact carries, the remainders and the readings judged doubtful included, is written in
 * `src/Plugin/OnePieceCardGame/document/ast/op-02.md#tests-dor`.
 *
 * A golden artifact is what the compiler reads TODAY, read again by hand; a remainder it keeps is a family named in
 * `op-02.md`, and the day a parser or the schema reads it, the fixture moves — the move is the result.
 */
final class SecondSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP-02';

    /** What the Set must cover, one card at least each (⚖️ E4-8); `OP-02` prints no replacement (no « instead »). */
    private const CATEGORIES = ['automatic', 'activated', 'permanent', 'counter', 'trigger', 'cost', 'condition'];

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.1). */
    private const FORMS = ['own_effects', 'life_cards_head', 'until_so_that', 'card_s', 'leader_and_all_characters',
        'no_base_effect', 'keyword_effect', 'recipient_event', 'battle_ko_event', 'coordinated_groups'];

    private ?TrackedCardCorpus $corpus = null;

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function fixtures(): iterable
    {
        foreach (glob(self::GOLDEN . '/*.json') ?: [] as $file) {
            $fixture = json_decode((string) file_get_contents($file), true);
            yield $fixture['card'] => [$fixture];
        }
    }

    /** @param array<string, mixed> $fixture */
    #[DataProvider('fixtures')]
    public function testTheArtifactIsTheGoldenOne(array $fixture): void
    {
        $number = (string) $fixture['card'];
        $face = $this->corpus()->face($number);

        self::assertNotNull($face, $number);
        self::assertSame(['OP-02', '5.1.1'], [$fixture['set'], $fixture['producedBy']]);
        self::assertStringStartsWith('OP02-', $number);
        self::assertSame(
            [$fixture['english']['text'], $fixture['english']['triggerText']],
            [$face->text, $face->triggerText],
            "{$number}: the golden face is the tracked corpus's",
        );
        self::assertSame(self::canonical($fixture['artifact']), self::canonical($this->artifact($number)), $number);
    }

    public function testTheSetHasTwentyGoldenCardsEveryCategoryFormAndFamily(): void
    {
        $covers = [];
        foreach (self::fixtures() as [$fixture]) {
            array_push($covers, ...$fixture['covers']);
        }

        self::assertGreaterThanOrEqual(20, iterator_count(self::fixtures()));
        foreach ([...self::CATEGORIES, ...self::FORMS] as $covered) {
            self::assertContains($covered, $covers, "a golden card covers {$covered}");
        }
    }

    public function testTheSetPrintsNoReplacement(): void
    {
        foreach ($this->corpus()->numbers() as $number) {
            if (str_starts_with($number, 'OP02-')) {
                $face = $this->corpus()->face($number);
                self::assertNotNull($face, $number);
                self::assertStringNotContainsString('instead', ($face->text ?? '') . ($face->triggerText ?? ''));
            }
        }
    }

    /**
     * 10.2.1.3: « using your own effects » is the effect's owner; « Life cards » opening a group is the category — the
     * zone after a direction (« from the top of your Life cards »).
     */
    public function testYourOwnEffectsAndLifeCardsAtTheHead(): void
    {
        $prohibited = $this->artifact('OP02-004')['text'][0]['instructions'][1];
        self::assertSame(['add', 'cannot', ['life_card'], 'hand_zone'], [$prohibited['verb'], $prohibited['predicate'],
            $prohibited['target']['categories'], $prohibited['to']['zone']]);
        self::assertSame(['card_effect', 'your', 'using your own effects'], [$prohibited['cause']['cause'],
            $prohibited['cause']['owner'], $prohibited['cause']['source']['text']]);

        $added = $this->artifact('OP02-001')['text'][0]['instructions'][0];
        self::assertSame([['card'], 'life_zone', 'top'], [$added['target']['categories'], $added['from']['zone'],
            $added['from']['position']]);
    }

    /** 1.3.2: « draw cards so that you have 2 cards in your hand » stops the draw as « until » does. */
    public function testSoThatIsTheStopCondition(): void
    {
        $draw = $this->artifact('OP02-069')['text'][0]['instructions'][1];

        self::assertSame(['draw', 'has', 2, 'hand_zone'], [$draw['verb'], $draw['until']['predicate'],
            $draw['until']['object']['quantity']['value'], $draw['until']['object']['zone']['zone']]);
        $cards = $this->artifact('OP02-051')['text'][0]['instructions'][0]['target'];
        self::assertSame(['card(s)', ['card']], [$cards['source']['text'], $cards['categories']]);
    }

    /**
     * « your Leader and all of your Characters » is every Leader or Character card of the player; two groups of
     * different filters are not one group: each undergoes the predicate printed once, two instructions joined by `and`
     * (E4/5.1.6, `coordinated_groups`) — and a relative clause after the second (OP13-064) stays unread.
     */
    public function testTheLeaderAndAllOfTheCharactersIsOneGroup(): void
    {
        $target = $this->artifact('OP02-120')['text'][0]['instructions'][0]['target'];
        self::assertSame(['all', 'your', ['leader_or_character']], [$target['quantity']['quantity'], $target['owner'],
            $target['categories']]);

        [$named, $all] = $this->artifact('OP02-024')['text'][0]['instructions'];
        self::assertSame([null, 'gains', 2000, 'Edward.Newgate'], [$named['link'], $named['predicate'],
            $named['modifier']['value'], $named['target']['filters'][0]['value']['text']]);
        self::assertSame(['and', 'gains', 2000, 'all', ['character']], [$all['link'], $all['predicate'],
            $all['modifier']['value'], $all['target']['quantity']['quantity'], $all['target']['categories']]);
        self::assertFalse($this->artifact('OP13-064')['text'][0]['instructions'][0]['resolved']);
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
