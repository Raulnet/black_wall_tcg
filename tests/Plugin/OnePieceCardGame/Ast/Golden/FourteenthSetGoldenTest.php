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
 * **The golden tests of the Set `OP14-EB04`** (one-piece E4/5.1.17, ADR 0243): twenty cards whose artifact was read
 * node by node against the printed English text and is compared WHOLE to what the compiler produces — one card per form
 * the Set taught the compiler and per family it named. What each card says and what its artifact carries is written in
 * `src/Plugin/OnePieceCardGame/document/ast/op-14-eb04.md#tests-dor`.
 *
 * The folder `golden/OP14-EB04/` also holds `EB04-031`, `OP14-054` and `OP14-108`, fixtures of E4/5.1.3 and E4/5.1.5
 * read by their own tests: this test reads only the fixtures it produced (`producedBy` 5.1.17).
 */
final class FourteenthSetGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden/OP14-EB04';
    private const PRODUCED_BY = '5.1.17';

    /** The forms the Set taught the compiler, and the families it named (E4/5.1.17). */
    private const FORMS = ['quantity_count', 'second_name', 'state_cause', 'prenominal_cost', 'swapped_characteristic',
        'alternative_verb', 'alternative_in_group', 'alternative_zone', 'copied_value', 'each_recipient', 'number_of',
        'shared_source', 'damage_amount'];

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
        self::assertSame('OP14-EB04', $fixture['set']);
        self::assertMatchesRegularExpression('/^(OP14|EB04)-/', $number);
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
     * « Draw **a card for each of** your {Neptunian} type Characters » — the quantity of the target is a `Count`, one
     * card per counted card, its source the article; the count's type reference resolved against the corpus. The
     * guards: a modifier's count is unchanged (`P-024`), and a quantity that is not one card or a plain number (« up to
     * 2 cards ») takes no count.
     */
    public function testACountOnTheQuantity(): void
    {
        $quantity = $this->artifact('EB04-011')['text'][1]['instructions'][0]['target']['quantity'];
        $counted = $quantity['value']['counted'];

        self::assertSame(['exactly_n', 'a', 1, 1, ['character'], 'your'], [$quantity['quantity'],
            $quantity['source']['text'], $quantity['value']['divisor'], $quantity['value']['multiplier'],
            $counted['categories'], $counted['owner']]);
        self::assertNotNull($counted['filters'][0]['value']['target'], 'the counted type is resolved');
        self::assertSame(1000, $this->artifact('P-024')['text'][0]['instructions'][0]['modifier']['value']['multiplier']);
        $guard = $this->assembled('EB04-011', '[On Play] Draw up to 2 cards for each of your Characters.');
        $target = $guard['text'][0]['instructions'][0]['target'];
        self::assertSame(['up_to_n', 2], [$target['quantity']['quantity'], $target['quantity']['value']]);
    }

    /**
     * « also treat this card's name as [Trafalgar Law] **and [Donquixote Rosinante]** » — two `treat_name_as`, one name
     * each, the card and `also` recopied. The guard: a name followed by anything else is not read as a second name.
     */
    public function testASecondNameGiven(): void
    {
        $instructions = $this->artifact('EB04-038')['text'][0]['instructions'];
        $names = array_map(static fn (array $one): array => [$one['verb'], $one['also'], $one['target']['owner'],
            $one['name']['text'], $one['resolved']], $instructions);

        self::assertSame([['treat_name_as', true, 'this', 'Trafalgar Law', true],
            ['treat_name_as', true, 'this', 'Donquixote Rosinante', true]], $names);
        $guard = $this->assembled('EB04-038', 'Also treat this card\'s name as [Kouzuki Oden] and [Yamato] here.');
        $named = array_map(static fn (array $one): ?string => $one['name']['text'] ?? null, $guard['text'][0]['instructions']);
        self::assertNotContains('Yamato', $named);
    }

    /**
     * « When this Character **becomes rested by your opponent's Character's effect** » — the cause of a change of
     * state, on the event of the window. The guard: « If a Character **is** rested by your effect » (`OP07-031`,
     * `OP10-036`), an event printed as a condition (`window_in_clause`), keeps its text unread.
     */
    public function testTheCauseOfABecomeState(): void
    {
        $event = $this->artifact('OP14-070')['text'][0]['windows'][0]['event'];

        self::assertSame([true, 'becomes', 'rested', 'card_effect', 'opponents', ['character']], [$event['resolved'],
            $event['predicate'], $event['object']['value']['state'], $event['cause']['cause'],
            $event['cause']['of']['owner'], $event['cause']['of']['categories']]);
        foreach (['OP07-031' => 1, 'OP10-036' => 0] as $number => $effect) {
            $condition = $this->artifact($number)['text'][$effect]['condition'];
            self::assertSame([null, 'by your effect'], [$condition['cause'], $condition['_unparsed'][0]['text']]);
        }
    }

    /**
     * « your opponent's **0 cost** Characters » — the cost printed before the category, `cost` `equal` 0. The guard: a
     * cost MODIFIER (« −2 cost ») stays a modifier (`EB01-042`).
     */
    public function testACostPrintedBeforeTheCategory(): void
    {
        $target = $this->artifact('OP14-083')['text'][0]['instructions'][0]['target'];
        $modifier = $this->artifact('EB01-042')['text'][0]['instructions'];
        $modifier = array_values(array_filter($modifier, static fn (array $one): bool => $one['modifier'] !== null))[0];

        self::assertSame([true, 'opponents', ['character'], 'cost', 'equal', 0], [$target['resolved'],
            $target['owner'], $target['categories'], $target['filters'][0]['filter'],
            $target['filters'][0]['comparator'], $target['filters'][0]['value']]);
        self::assertSame(['cost_decrease', -2], [$modifier['modifier']['modifier'], $modifier['modifier']['value']]);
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
