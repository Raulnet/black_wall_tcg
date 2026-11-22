<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Assembly\CardFace;
use App\Plugin\OnePieceCardGame\Ast\Assembly\Coverage;
use App\Plugin\OnePieceCardGame\Ast\Assembly\Diagnostics;
use App\Plugin\OnePieceCardGame\Ast\Assembly\ReferenceCorpus;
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
 * **The assembler against the fourteen hand-written fixtures, compared WHOLE, and on the cases the fixtures do not cover**
 * (one-piece E4/3.1). Every artifact the tests produce is passed to the validator: one it refuses is a defect of the
 * assembler.
 *
 * All fourteen are produced as written — four of them (`OP01-024`, `OP01-038`, `OP01-069`, `EB01-057`) were
 * contract fixtures until E4/2.4.1 taught the instruction parser the actor, the cause and the object zone.
 * `OP01-029 t0.i1` (« that card gains **an additional** +2000 power ») keeps its own test for what it says: the schema 1.1 does not represent « additional » and the lexicon carries no form for it, so
 * the instruction parser keeps « an additional +2000 power » in `_unparsed` and leaves the instruction unresolved —
 * and the fixture says exactly that since one-piece E4/1.4.2.
 */
final class OnePieceAstAssemblerTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const FIXTURES = __DIR__ . '/../../Fixtures/CardAst/valid';

    private static ?TrackedCardCorpus $corpus = null;

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function fixtures(): iterable
    {
        foreach (glob(self::FIXTURES . '/*.json') ?: [] as $file) {
            $fixture = json_decode((string) file_get_contents($file), true);
            yield $fixture['card'] => [$fixture];
        }
    }

    /** @param array<string, mixed> $fixture */
    #[DataProvider('fixtures')]
    public function testTheArtifactIsTheFixture(array $fixture): void
    {
        $artifact = self::assemble($fixture['card'], self::face($fixture['english']));

        self::assertSame(self::canonical($fixture['artifact']), self::canonical($artifact));
        self::assertValid($artifact, $fixture['english']);
    }

    public function testTheFourteenFixturesAreCompared(): void
    {
        self::assertCount(30, glob(self::FIXTURES . '/*.json') ?: []);
        self::assertSame(30, iterator_count(self::fixtures()));
    }

    /** `OP01-029`: « an additional » is the flag of the modifier (E4/2.4.2), the instruction resolved, no diagnostic. */
    public function testAnAdditionalModifierIsReadWithItsFlag(): void
    {
        $fixture = self::fixture('OP01-029');
        $artifact = self::assemble('OP01-029', self::face($fixture['english']));
        $read = $artifact['text'][0]['instructions'][1];

        self::assertTrue($read['resolved']);
        self::assertSame(['modifier' => 'power_increase', 'value' => 2000, 'additional' => true,
            'source' => ['text' => 'an additional +2000 power', 'start' => 146, 'end' => 171]], $read['modifier']);
        self::assertFalse($artifact['text'][0]['instructions'][0]['modifier']['additional']);
        self::assertSame([], $artifact['diagnostics']);
    }

    /**
     * The event of a window named by a verb (E4/2.4.1, `ConditionLeaf.verb`): accomplished by its subject on an object
     * (`When your opponent plays a Character`, `OP04-024`), undergone after `is` (`When this Character is K.O.'d`,
     * `OP01-061`); `a [Trigger] activates` (`OP05-109`) has no object, its subject being what is activated: since
     * E4/5.1.24 (schema 1.9), the effect its keyword designates, which `is` activated.
     */
    public function testAWindowsEventIsAVerb(): void
    {
        $active = self::assembleNumber('OP04-024')['text'][0]['windows'][0]['event'];
        $passive = self::assembleNumber('OP01-061')['text'][0]['windows'][0]['event'] ?? null;
        $intransitive = self::assembleNumber('OP05-109')['text'][0]['windows'][0]['event'] ?? null;

        self::assertSame([true, null, 'play', ['opponent_player'], ['character']], [$active['resolved'],
            $active['predicate'], $active['verb'], $active['subject']['categories'], $active['object']['categories']]);
        self::assertSame(['is', 'ko'], [$passive['predicate'] ?? null, $passive['verb'] ?? null]);
        self::assertSame(['is', 'activate', 'trigger'], [$intransitive['predicate'] ?? null,
            $intransitive['verb'] ?? null, $intransitive['subject']['keyword'] ?? null]);
    }

    /** @return iterable<string, array{string, string, string, ?string}> */
    public static function categories(): iterable
    {
        yield 'automatic — a window of role automatic_window (8.1.3.1.1)' => ['OP01-016', 'text', 't0', 'automatic'];
        yield 'activated — a window of role activation_window (8.1.3.2.1)' => ['OP01-003', 'text', 't0', 'activated'];
        yield 'activated — [Counter], by its role' => ['OP01-029', 'text', 't0', 'activated'];
        yield 'automatic — [Trigger] (10.1.5.1)' => ['OP01-029', 'trigger', 'g0', 'automatic'];
        yield 'permanent — no window (8.1.3.3.1)' => ['OP13-003', 'text', 't0', 'permanent'];
        yield 'permanent — an effect keyword on its own' => ['EB01-017', 'text', 't0', 'permanent'];
        yield 'replacement — « instead » (8.1.3.4)' => ['EB04-030', 'text', 't0', 'replacement'];
        yield 'automatic — a window written without brackets' => ['OP16-079', 'text', 't0', 'automatic'];
        // E4/5.1.26.1: a [Counter] whose clause is closed by « instead » GRANTS a replacement (`Instruction.granted`).
        yield 'activated — a window and « instead », a replacement granted' => ['EB02-030', 'text', 't0', 'activated'];
        yield 'null — « when » in a clause of an effect with no window' => ['OP01-004', 'text', 't0', null];
        yield 'automatic — a window declared in a clause of its own (E4/5.1.2)' => ['OP09-001', 'text', 't0', 'automatic'];
        // E4/5.1.6: the window printed after the cost is the effect's text window — no effect of the corpus is left
        // with a cost and no window.
        yield 'automatic — a window printed after the cost (E4/5.1.6)' => ['OP03-076', 'text', 't0', 'automatic'];
    }

    #[DataProvider('categories')]
    public function testTheCategoryOfAnEffect(string $number, string $section, string $id, ?string $category): void
    {
        $artifact = self::assembleNumber($number);
        $effect = self::effect($artifact, $section, $id);

        self::assertSame($category, $effect['category']);
        if ($category === null) {
            self::assertFalse($effect['resolved']);
            self::assertContains(
                Diagnostics::make(Diagnostics::UNRESOLVED, $section, $id, $effect['source']),
                $artifact['diagnostics'],
            );
        }
    }

    /** The three places of a header condition. */
    public function testTheHeaderConditionOfAReplacementIsItsReplacedEvent(): void
    {
        $effect = self::effect(self::assembleNumber('EB04-030'), 'text', 't0');

        self::assertSame('t0.r', $effect['replaces']['id']);
        self::assertSame('would', $effect['replaces']['predicate']);
        self::assertNull($effect['condition']);
        self::assertNull($effect['instructions'][0]['condition']);
    }

    public function testTheHeaderConditionOfAPermanentEffectIsTheEffects(): void
    {
        $effect = self::effect(self::assembleNumber('OP13-003'), 'text', 't0');

        self::assertSame('t0.c', $effect['condition']['id']);
        self::assertNull($effect['instructions'][0]['condition']);
    }

    public function testTheHeaderConditionOfAnyOtherEffectIsTheFirstInstructions(): void
    {
        $effect = self::effect(self::assembleNumber('EB01-001'), 'text', 't1');

        self::assertNull($effect['condition']);
        self::assertSame('t1.i0.c', $effect['instructions'][0]['condition']['id']);
        self::assertSame($effect['instructions'][0]['condition']['source']['start'], $effect['instructions'][0]['source']['start']);
    }

    public function testAReferenceIsResolvedAgainstTheCorpus(): void
    {
        $filters = self::effect(self::assembleNumber('OP01-016'), 'text', 't0')['instructions'][1]['target']['filters'];

        self::assertSame(['reference' => 'name', 'text' => 'Nami', 'target' => ['cards' => 34, 'example' => 'EB02-017']], $filters[1]['value']);
    }

    public function testAReferenceTheCorpusDoesNotCarryIsDangling(): void
    {
        $corpus = new InMemoryReferenceCorpus(['OP01-001' => ['name' => 'Luffy', 'types' => ['Straw Hat Crew']]]);
        $fixture = self::fixture('OP01-016');
        $artifact = self::assemble('OP01-016', self::face($fixture['english']), $corpus);
        $filters = $artifact['text'][0]['instructions'][1]['target']['filters'];

        self::assertSame(['cards' => 1, 'example' => 'OP01-001'], $filters[0]['value']['target']);
        self::assertNull($filters[1]['value']['target']);
        self::assertSame(
            [Diagnostics::make(Diagnostics::DANGLING, 'text', 't0.i1.target', $filters[1]['source'])],
            $artifact['diagnostics'],
        );
        self::assertValid($artifact, $fixture['english']);
    }

    public function testACardWithNoEnglishFaceIsAnEmptyArtifactThatSaysSo(): void
    {
        $artifact = self::assemble('OP01-016', null);

        self::assertSame([], $artifact['text']);
        self::assertSame([], $artifact['trigger']);
        self::assertSame([Diagnostics::make(Diagnostics::NO_FACE, 'text', null, null)], $artifact['diagnostics']);
        self::assertValid($artifact, ['text' => null, 'triggerText' => null]);
    }

    public function testACardWithNoTextHasNoEffectAndNoDiagnostic(): void
    {
        $artifact = self::assemble('EB01-005', new CardFace('en', null, null));

        self::assertSame(['schemaVersion' => '1.9', 'card' => 'EB01-005', 'language' => 'en', 'text' => [],
            'trigger' => [], 'diagnostics' => []], $artifact);
    }

    /** `OP01-016` has five printings: one face, one artifact, and a name counted by number, not by printing. */
    public function testACardOfSeveralPrintingsIsAssembledOnce(): void
    {
        $corpus = json_decode((string) file_get_contents(self::PLUGIN . '/Cards/cards.normalized.json'), true);
        $printings = 0;
        $namiPrintings = 0;
        foreach ($corpus['cards'] as $card) {
            $card['number'] === 'OP01-016' && $printings = \count($card['printings']);
            $card['english']['name'] === 'Nami' && $namiPrintings += \count($card['printings']);
        }
        self::assertGreaterThan(1, $printings);
        self::assertGreaterThan(34, $namiPrintings);
        self::assertCount(1, array_keys(self::corpus()->numbers(), 'OP01-016', true));
        self::assertSame(34, self::corpus()->named('Nami')?->cards);
        self::assertSame(self::canonical(self::fixture('OP01-016')['artifact']), self::canonical(self::assembleNumber('OP01-016')));
    }

    /** @return iterable<string, array{string, string}> */
    public static function codes(): iterable
    {
        yield 'unresolved' => ['OP15-022', Diagnostics::UNRESOLVED];
        yield 'unparsed' => ['OP12-020', Diagnostics::UNPARSED];
        yield 'parenthesis_dropped' => ['EB01-017', Diagnostics::DROPPED];
        yield 'parenthesis_unexplained' => ['OP02-051', Diagnostics::UNEXPLAINED];
    }

    #[DataProvider('codes')]
    public function testADiagnosticOfEachCode(string $number, string $code): void
    {
        $codes = array_column(self::assembleNumber($number)['diagnostics'], 'code');

        self::assertContains($code, $codes);
    }

    /** No card of the corpus leaves a clause body unrepresented: the code is held on a stretch no node covers. */
    public function testTextConsumedAndRepresentedNowhereIsReported(): void
    {
        $text = '[On Play] Draw 2 cards.';
        $lexicon = new OnePieceLexicon(self::PLUGIN . '/Resources/Dictionary');
        $lexer = new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor(self::PLUGIN . '/Resources/Dictionary/keywords.json'));
        $segment = (new OnePieceEffectSegmenter($lexicon, self::PLUGIN . '/Resources/Dictionary'))->segment($lexer->lex($text, 'en'))->segments[0];
        $effect = self::assemble('OP01-001', new CardFace('en', $text, null))['text'][0];
        $effect['instructions'][0]['source'] = ['text' => 'Draw', 'start' => 10, 'end' => 14];

        self::assertSame(
            [Diagnostics::make(Diagnostics::UNREPRESENTED, 'text', 't0.i0', ['text' => '2 cards', 'start' => 15, 'end' => 22])],
            Coverage::unrepresented('text', $text, $segment, $effect),
        );
    }

    /**
     * An anaphora no earlier selector takes up is rendered as a selector not read: the schema accepts it. (`OP09-080`
     * left the list with E4/5.1.6: its window, printed after the cost, is read, and « rest it » takes up the DON!!
     * card added — no instruction of the corpus keeps an open « it » after a first instruction any more.)
     */
    public function testAnAnaphoraWithoutReferentIsASelectorNotRead(): void
    {
        foreach (['OP05-080' => 't0'] as $number => $id) {
            $artifact = self::assembleNumber($number);
            $selector = self::effect($artifact, 'text', $id)['cost']['actions'][1]['instruction']['target'];

            self::assertFalse($selector['resolved'], $number);
            self::assertNull($selector['refersTo'], $number);
            self::assertSame([], array_intersect($selector['categories'], ['pronoun', 'rest_of_cards']), $number);
            self::assertSame([$selector['source']], $selector['_unparsed'], $number);
            self::assertSame('it', $selector['source']['text'], $number);
            self::assertContains(
                Diagnostics::make(Diagnostics::UNPARSED, 'text', $selector['id'], $selector['source']),
                $artifact['diagnostics'],
            );
        }
    }

    public function testTheArtifactIsDeterministicToTheByte(): void
    {
        foreach (['OP01-016', 'EB04-030', 'OP15-058', 'OP02-051'] as $number) {
            $first = json_encode(self::assembleNumber($number), \JSON_UNESCAPED_UNICODE);
            $second = json_encode(self::assemble($number, self::corpus()->face($number), new TrackedCardCorpus(
                self::PLUGIN . '/Cards/cards.normalized.json',
                self::PLUGIN . '/Resources/Dictionary',
            )), \JSON_UNESCAPED_UNICODE);

            self::assertSame($first, $second, $number);
        }
    }

    /**
     * The artifact with the keys of every object in alphabetical order: a hand-written fixture may write an object's
     * keys in another order (`OP13-003` puts `_unparsed` last), which JSON does not read. Lists keep their order.
     *
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function canonical(array $node): array
    {
        if (!array_is_list($node)) {
            ksort($node);
        }

        return array_map(static fn (mixed $value): mixed => \is_array($value) ? self::canonical($value) : $value, $node);
    }

    /** @return array<string, mixed> */
    private static function assembleNumber(string $number): array
    {
        $face = self::corpus()->face($number);
        $artifact = self::assemble($number, $face);
        self::assertValid($artifact, ['text' => $face?->text, 'triggerText' => $face?->triggerText]);

        return $artifact;
    }

    /** @return array<string, mixed> */
    private static function assemble(string $number, ?CardFace $face, ?ReferenceCorpus $corpus = null): array
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';
        $lexicon = new OnePieceLexicon($dictionary);
        $selectors = new OnePieceSelectorParser($lexicon, $dictionary);

        return (new OnePieceAstAssembler(
            $lexicon,
            new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . '/keywords.json')),
            new OnePieceEffectSegmenter($lexicon, $dictionary),
            new OnePieceInstructionParser($lexicon, $selectors, $dictionary),
            new OnePieceCostParser($lexicon, $selectors, $dictionary),
            $corpus ?? self::corpus(),
            $dictionary,
        ))->assemble($number, $face);
    }

    /**
     * @param array<string, mixed>       $artifact
     * @param array<string, string|null> $english
     */
    private static function assertValid(array $artifact, array $english): void
    {
        $validation = (new OnePieceAstValidator(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'))
            ->validate($artifact, $english['text'], $english['triggerText']);

        self::assertSame([], array_map('strval', $validation->violations), (string) $artifact['card']);
    }

    /**
     * @param array<string, mixed> $artifact
     *
     * @return array<string, mixed>
     */
    private static function effect(array $artifact, string $section, string $id): array
    {
        foreach ($artifact[$section] as $effect) {
            if ($effect['id'] === $id) {
                return $effect;
            }
        }
        self::fail("{$artifact['card']} has no effect {$id}");
    }

    /** @param array<string, string|null> $english */
    private static function face(array $english): CardFace
    {
        return new CardFace('en', $english['text'], $english['triggerText']);
    }

    /** @return array<string, mixed> */
    private static function fixture(string $number): array
    {
        return json_decode((string) file_get_contents(self::FIXTURES . "/{$number}.json"), true);
    }

    private static function corpus(): TrackedCardCorpus
    {
        return self::$corpus ??= new TrackedCardCorpus(
            self::PLUGIN . '/Cards/cards.normalized.json',
            self::PLUGIN . '/Resources/Dictionary',
        );
    }
}
