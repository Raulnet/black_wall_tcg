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
 * **The forms the cards of the decks taught the compiler** (one-piece E4/5.1.2), each on cards that print it, against
 * their English text:
 *
 * - one GOLDEN test per form, the whole artifact read by hand — the `reveal` among the cards looked at (OP09-095), the
 *   same in each option of an alternative (OP16-118), the window declared in a sentence of its own (OP16-048), the
 *   same with its event partly read (OP12-081), a complement printed after a zone where the group is (OP17-063) —
 *   `golden/{Set}/`, `producedBy` 5.1.2;
 * - a `reveal` with no `look_at` before it keeps its own zone, and what takes the reveal up still names the reveal;
 * - a declared window leaves no instruction and no text consumed unrepresented.
 */
final class DeckCardsReadingsTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden';

    private static ?TrackedCardCorpus $corpus = null;

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function goldens(): iterable
    {
        foreach (glob(self::GOLDEN . '/*/*.json') ?: [] as $file) {
            $fixture = json_decode((string) file_get_contents($file), true);
            if (\is_array($fixture) && ($fixture['producedBy'] ?? null) === '5.1.2') {
                yield $fixture['card'] => [$fixture];
            }
        }
    }

    /** @param array<string, mixed> $fixture */
    #[DataProvider('goldens')]
    public function testTheArtifactIsTheGoldenOne(array $fixture): void
    {
        $number = (string) $fixture['card'];
        $face = self::corpus()->face($number);

        self::assertNotNull($face, $number);
        self::assertSame(
            [$fixture['english']['text'], $fixture['english']['triggerText']],
            [$face->text, $face->triggerText],
        );
        self::assertSame(self::canonical($fixture['artifact']), self::canonical(self::artifact($number)), $number);
    }

    public function testEveryFormHasItsGoldenCard(): void
    {
        $covers = [];
        foreach (self::goldens() as [$fixture]) {
            array_push($covers, ...$fixture['covers']);
        }
        $forms = ['reveal_among_looked', 'reveal_among_looked_alternative', 'declared_window',
            'declared_window_event_remainder', 'complement_after_location'];

        foreach ($forms as $form) {
            self::assertContains($form, $covers);
        }
    }

    public function testARevealAfterALookDesignatesAmongTheCardsLookedAt(): void
    {
        $instructions = self::artifact('OP09-095')['text'][0]['instructions'];

        self::assertSame(['look_at', 'reveal', 'add', 'place'], array_column($instructions, 'verb'));
        self::assertSame('t0.i0.target', $instructions[1]['target']['refersTo']);
        self::assertNull($instructions[1]['from']);
        self::assertSame(['card'], $instructions[1]['target']['categories']);
        self::assertSame('t0.i1.target', $instructions[2]['target']['refersTo'], 'add it: the revealed card');
        self::assertSame('t0.i0.target', $instructions[3]['target']['refersTo'], 'the rest: the cards looked at');
    }

    public function testARevealWithNoLookBeforeItKeepsItsOwnZone(): void
    {
        $reveal = self::artifact('OP04-011')['text'][0]['instructions'][0];

        self::assertSame('reveal', $reveal['verb']);
        self::assertSame('deck_zone', $reveal['from']['zone']);
        self::assertNull($reveal['target']['refersTo']);
    }

    public function testADeclaredWindowIsTheEffectsWindowAndNoInstruction(): void
    {
        $effect = self::artifact('OP16-048')['text'][1];

        self::assertSame('automatic', $effect['category']);
        self::assertSame('when', $effect['windows'][0]['window']);
        self::assertSame('attacks', $effect['windows'][0]['event']['predicate']);
        self::assertSame(['t1.i0'], array_column($effect['instructions'], 'id'));
        self::assertSame('gains', $effect['instructions'][0]['predicate']);

        $atStart = self::artifact('OP11-040');
        self::assertSame('at_start_of_turn', $atStart['text'][0]['windows'][0]['window']);
        self::assertNull($atStart['text'][0]['windows'][0]['event']);
        self::assertSame([], $atStart['diagnostics']);
    }

    /** @return array<string, mixed> */
    private static function artifact(string $number): array
    {
        $face = self::corpus()->face($number);
        $artifact = self::assemble($number, $face);
        $validation = (new OnePieceAstValidator(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'))
            ->validate($artifact, $face?->text, $face?->triggerText);
        self::assertSame([], array_map('strval', $validation->violations), $number);

        return $artifact;
    }

    /** @return array<string, mixed> */
    private static function assemble(string $number, ?CardFace $face): array
    {
        static $assembler = null;
        $dictionary = self::PLUGIN . '/Resources/Dictionary';
        if ($assembler === null) {
            $lexicon = new OnePieceLexicon($dictionary);
            $selectors = new OnePieceSelectorParser($lexicon, $dictionary);
            $assembler = new OnePieceAstAssembler(
                $lexicon,
                new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . '/keywords.json')),
                new OnePieceEffectSegmenter($lexicon, $dictionary),
                new OnePieceInstructionParser($lexicon, $selectors, $dictionary),
                new OnePieceCostParser($lexicon, $selectors, $dictionary),
                self::corpus(),
                $dictionary,
            );
        }

        return $assembler->assemble($number, $face);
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

    private static function corpus(): TrackedCardCorpus
    {
        return self::$corpus ??= new TrackedCardCorpus(
            self::PLUGIN . '/Cards/cards.normalized.json',
            self::PLUGIN . '/Resources/Dictionary',
        );
    }
}
