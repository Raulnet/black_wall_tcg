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
 * **The conditions of the attack and a keyword's long forms** (one-piece E4/2.4.3, ADR 0221, ADR 0222), each on cards
 * that print it, against their English text:
 *
 * - one GOLDEN test per form, the whole artifact read by hand: the long form the card carries (OP07-032), the long
 *   form given to what the subject names (OP11-001), the circumstance of a prohibition (OP03-004), its exception
 *   `unless` (EB04-051) — `golden/{Set}/`, `producedBy` 2.4.3;
 * - a keyword's reminder between parentheses is never read as its long form: one keyword, not two;
 * - « any » under a prohibition is `each`, « any number of » stays `any_number` (decided with Raulnet).
 */
final class AttackConditionsReadingsTest extends TestCase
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
            if (\is_array($fixture) && ($fixture['producedBy'] ?? null) === '2.4.3') {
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
        foreach (self::goldens() as [$fixture]) {
            array_push($covers, ...$fixture['covers']);
        }

        foreach (['long_form_carried', 'long_form_granted', 'circumstance', 'unless'] as $form) {
            self::assertContains($form, $covers);
        }
    }

    public function testACarriedLongFormIsTheCardsKeywordWithNoInstructionLeft(): void
    {
        $effect = $this->artifact('OP07-032')['text'][0];

        self::assertSame([], $effect['instructions']);
        self::assertSame([['keyword' => 'rush_character', 'source' => ['text' =>
            'This Character can attack Characters on the turn in which it is played', 'start' => 0, 'end' => 70],
            'longForm' => true]], $effect['effectKeywords']);
    }

    /** Under a condition, or to other cards, the keyword is GIVEN, as « gains [Rush] » is. */
    public function testAGrantedLongFormIsAGainsWithItsCondition(): void
    {
        $effect = $this->artifact('EB02-019')['text'][0];
        $instruction = $effect['instructions'][0];

        self::assertNotNull($effect['condition']);
        self::assertSame([], $effect['effectKeywords']);
        self::assertSame(['gains', null, 'this', 'rush_character', true], [$instruction['predicate'],
            $instruction['verb'], $instruction['target']['owner'], $instruction['grants'][0]['keyword'],
            $instruction['grants'][0]['longForm']]);
    }

    /** The reminder of `[Rush: Character]` is its long form word for word: it is set aside, one keyword is read. */
    public function testAReminderBetweenParenthesesIsNeverReadAsALongForm(): void
    {
        $artifact = $this->artifact('EB04-011');
        $keywords = [];
        $effects = [$artifact['text'], $artifact['trigger']];
        array_walk_recursive($effects, static function (mixed $value, string|int $key) use (&$keywords): void {
            $key === 'keyword' && \is_string($value) && str_starts_with($value, 'rush') && $keywords[] = $value;
        });

        self::assertSame(['rush_character'], $keywords);
        self::assertSame([['keyword' => 'rush_character', 'source' => ['text' => '[Rush: Character]', 'start' => 0,
            'end' => 17], 'longForm' => false]], $artifact['text'][0]['effectKeywords']);
        self::assertSame([], $artifact['text'][0]['instructions']);
    }

    public function testAProhibitionInACircumstanceIsNoKeyword(): void
    {
        $instruction = $this->artifact('OP03-004')['text'][0]['instructions'][0];

        self::assertSame(['attack', 'cannot', 'turn_played', null, [], 'leader'], [$instruction['verb'],
            $instruction['predicate'], $instruction['circumstance'], $instruction['duration'], $instruction['grants'],
            $instruction['target']['categories'][0]]);
    }

    /** « cannot attack unless X »: the attack is allowed when X holds — X read as printed, never negated. */
    public function testTheExceptionOfAProhibitionIsTheConditionAsPrinted(): void
    {
        $instruction = $this->artifact('EB04-005')['text'][0]['instructions'][0];

        self::assertSame(['attack', 'cannot', null], [$instruction['verb'], $instruction['predicate'],
            $instruction['condition']]);
        self::assertSame(['t0.i0.u', 'has', false, 'opponent_player'], [$instruction['unless']['id'],
            $instruction['unless']['predicate'], $instruction['unless']['negated'],
            $instruction['unless']['subject']['categories'][0]]);
    }

    public function testAnyUnderAProhibitionIsEachAndAnyNumberOfStaysAChoice(): void
    {
        $prohibition = $this->artifact('OP01-051')['text'][0]['instructions'][0];
        $choice = $this->artifact('OP03-001')['text'][0]['instructions'][0];
        // E4/5.1.26.1: the replaced event of the replacement EB02-030 grants (`Instruction.granted`).
        $existential = $this->artifact('EB02-030')['text'][0]['instructions'][0]['granted']['replaces'];

        self::assertSame(
            ['cannot', 'each'],
            [$prohibition['predicate'], $prohibition['target']['quantity']['quantity']],
        );
        self::assertSame(['any number of', 'any_number'], [$choice['target']['quantity']['source']['text'],
            $choice['target']['quantity']['quantity']]);
        self::assertSame('any_number', $existential['target']['quantity']['quantity']);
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
