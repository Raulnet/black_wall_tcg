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
 *   and, the second slice: another action among the cards looked at (OP16-021), « your Leader or 1 of your
 *   Characters » as one group, recipient (OP16-052) or subject (OP17-017), a comma in a series closed by `and`
 *   (OP16-026), « negate the effect of » (OP17-063, OP09-093), « as active » (OP17-073), three names listed
 *   (OP17-061), « choose one: » (OP17-112) — `golden/{Set}/`, `producedBy` 5.1.2;
 * - a `reveal` with no `look_at` before it keeps its own zone, and what takes the reveal up still names the reveal;
 * - a declared window leaves no instruction and no text consumed unrepresented.
 */
final class DeckCardsReadingsTest extends TestCase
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
        $forms = ['reveal_among_looked', 'reveal_among_looked_alternative', 'declared_window',
            'declared_window_event_remainder', 'complement_after_location', 'action_among_looked',
            'leader_or_character_recipient', 'leader_or_character_subject', 'comma_series', 'negate_effect_of',
            'as_active', 'name_list', 'choose_one'];

        foreach ($forms as $form) {
            self::assertContains($form, $covers);
        }
    }

    public function testARevealAfterALookDesignatesAmongTheCardsLookedAt(): void
    {
        $instructions = $this->artifact('OP09-095')['text'][0]['instructions'];

        self::assertSame(['look_at', 'reveal', 'add', 'place'], array_column($instructions, 'verb'));
        self::assertSame('t0.i0.target', $instructions[1]['target']['refersTo']);
        self::assertNull($instructions[1]['from']);
        self::assertSame(['card'], $instructions[1]['target']['categories']);
        self::assertSame('t0.i1.target', $instructions[2]['target']['refersTo'], 'add it: the revealed card');
        self::assertSame('t0.i0.target', $instructions[3]['target']['refersTo'], 'the rest: the cards looked at');
    }

    public function testAnotherActionAfterALookDesignatesAmongTheCardsLookedAt(): void
    {
        $add = $this->artifact('OP16-021')['text'][0]['instructions'][1];
        self::assertSame(['add', 'and', 't0.i0.target'], [$add['verb'], $add['link'], $add['target']['refersTo']]);

        // `Then,` is another sentence: what it does is not among the cards looked at (OP11-062).
        $then = $this->artifact('OP11-062')['text'][0]['instructions'][1];
        self::assertSame('then', $then['link']);
        self::assertNull($then['target']['refersTo'] ?? null);
    }

    public function testTheLeaderOrOneCharacterIsOneGroupOnlyWhenWrittenAsOne(): void
    {
        $recipient = $this->artifact('OP16-052')['text'][0]['instructions'][0]['recipient'];
        self::assertSame(['leader_or_character'], $recipient['categories']);
        self::assertSame(['exactly_n', 1, 'your'], [$recipient['quantity']['quantity'], $recipient['quantity']['value'],
            $recipient['owner']]);
        self::assertSame('your Leader or 1 of your Characters', $recipient['source']['text']);

        // Two different filters (« [Monkey.D.Luffy] Characters » · « Characters with a type including … »): never the
        // composed category — one `character` of either description (ADR 0228, the complement on both).
        $luffy = $this->artifact('OP16-001')['text'][0]['instructions'][0]['target'];
        self::assertSame(['character'], $luffy['categories']);
    }

    public function testACommaInASeriesClosedByAndIsAnd(): void
    {
        $instructions = $this->artifact('OP16-026')['text'][0]['instructions'];
        self::assertSame(['look_at', 'reveal', 'add', 'place', 'play'], array_column($instructions, 'verb'));
        self::assertSame([null, 'and', 'and', 'and', 'then'], array_column($instructions, 'link'));
        self::assertSame('t0.i1.target', $instructions[2]['target']['refersTo']);
    }

    public function testNegateTheEffectOfIsTheEffectOfTheCardAndItIsTheCard(): void
    {
        $instructions = $this->artifact('OP17-063')['text'][1]['instructions'];
        self::assertSame(['negate', 'this_turn'], [$instructions[0]['verb'], $instructions[0]['duration']]);
        self::assertNull($instructions[0]['target']['window']);
        self::assertSame(['character'], $instructions[0]['target']['of']['categories']);
        self::assertSame('t1.i0.target.of', $instructions[1]['target']['refersTo'], 'K.O. it: the Character');
    }

    public function testAStateAfterSetValueIsNeverRead(): void
    {
        // « Set … and up to 1 of your DON!! cards as active »: `set_active` whose closing part follows the second
        // object (E4/5.1.14), never a value fixed — until then the state was left unread on a `set_value`.
        $instructions = $this->artifact('OP18-031')['text'][1]['instructions'];
        self::assertSame([['set_active', null, true], ['set_active', null, true]], array_map(
            static fn (array $set): array => [$set['verb'], $set['state'], $set['resolved']],
            $instructions,
        ));
    }

    public function testARevealWithNoLookBeforeItKeepsItsOwnZone(): void
    {
        $reveal = $this->artifact('OP04-011')['text'][0]['instructions'][0];

        self::assertSame('reveal', $reveal['verb']);
        self::assertSame('deck_zone', $reveal['from']['zone']);
        self::assertNull($reveal['target']['refersTo']);
    }

    public function testADeclaredWindowIsTheEffectsWindowAndNoInstruction(): void
    {
        $effect = $this->artifact('OP16-048')['text'][1];

        self::assertSame('automatic', $effect['category']);
        self::assertSame('when', $effect['windows'][0]['window']);
        self::assertSame('attacks', $effect['windows'][0]['event']['predicate']);
        self::assertSame(['t1.i0'], array_column($effect['instructions'], 'id'));
        self::assertSame('gains', $effect['instructions'][0]['predicate']);

        $atStart = $this->artifact('OP11-040');
        self::assertSame('at_start_of_turn', $atStart['text'][0]['windows'][0]['window']);
        self::assertNull($atStart['text'][0]['windows'][0]['event']);
        self::assertSame([], $atStart['diagnostics']);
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
