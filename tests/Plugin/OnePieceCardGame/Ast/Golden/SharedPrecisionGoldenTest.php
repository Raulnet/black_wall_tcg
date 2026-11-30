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
 * **A precision printed once holds for every group it accompanies** (one-piece E4/5.1.23, ADR 0268): a complement after
 * an alternative of two descriptions, a source after the last of several objects, a possessive before the first, a
 * count after the second modifier, a characteristic or a category printed once for two groups. One test per form, on
 * the cards that print it, each with its BOUND — a group that prints its own precision keeps it, the card itself is
 * never moved, an instruction not read whole shares nothing. The five cards this task gave a golden artifact are
 * compared WHOLE; the cards it changed that already had one keep theirs, updated (the task's fiche says why).
 *
 * The fixtures live in the folder of their Set (`golden/{Set}/`): this test reads only those it produced
 * (`producedBy` 5.1.23).
 */
final class SharedPrecisionGoldenTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const GOLDEN = __DIR__ . '/../../Fixtures/CardAst/golden';
    private const PRODUCED_BY = '5.1.23';
    private const FORMS = ['shared_source', 'shared_possessive', 'coordinated_value', 'coordinated_categories',
        'coordinated_names'];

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
        self::assertSame(
            [$fixture['english']['text'], $fixture['english']['triggerText']],
            [$face->text, $face->triggerText],
            "{$number}: the golden face is the tracked corpus's",
        );
        self::assertSame(self::canonical($fixture['artifact']), self::canonical($this->artifact($number)), $number);
    }

    public function testEveryFormHasAGoldenCard(): void
    {
        $covers = [];
        foreach (self::fixtures() as [$fixture]) {
            array_push($covers, ...$fixture['covers']);
        }

        self::assertCount(5, iterator_to_array(self::fixtures()));
        foreach (self::FORMS as $covered) {
            self::assertContains($covered, $covers, "a golden card covers {$covered}");
        }
    }

    /**
     * « {Cross Guild} type Character card or Character card with a type including "Baroque Works" **with a cost of 5 or
     * less** » — the alternative of the two characteristics, and the complement a filter of the group: it holds for
     * both branches (OP09-046, OP09-056, OP17-007). The bound is the selector's (`SelectorSchemaOneTwoTest`).
     */
    public function testATrailingComplementHoldsForBothBranches(): void
    {
        foreach (['OP09-046' => 'cost', 'OP09-056' => 'other_than', 'OP17-007' => 'power'] as $number => $shared) {
            $target = $this->instructions($number)[$number === 'OP09-056' ? 1 : 0]['target'];

            self::assertTrue($target['resolved'], $number);
            self::assertSame([null, $shared], self::kinds($target['filters']), $number);
            self::assertCount(2, $target['filters'][0]['any'], $number);
        }
    }

    /**
     * « play up to 1 … and a cost of 4 or less **and** up to 1 … and a cost of 1 **from your trash** » — both from the
     * trash, each with ITS cost (OP14-084); « up to 1 [Absalom], up to 1 [Dr. Hogback], and up to 1 [Perona], **with a
     * cost of 4 or less from your trash** » — three `play`, each from the trash at a cost of 4 or less (OP16-105). The
     * bounds: « place **this Character** and 1 [Kin'emon] … from your trash » (OP10-026) leaves the card where it is;
     * « … from your hand **or trash** » (EB03-049), the second not read whole, shares nothing.
     */
    public function testASourcePrintedAfterTheLastHoldsForEach(): void
    {
        $sunday = $this->instructions('OP14-084');
        self::assertSame(['trash_zone', 'trash_zone'], array_column(array_column($sunday, 'from'), 'zone'));
        self::assertSame([['or_less', 4], ['equal', 1]], array_map(
            static fn (array $i): array => [end($i['target']['filters'])['comparator'],
                end($i['target']['filters'])['value']],
            $sunday,
        ));
        foreach ($this->instructions('OP16-105') as $play) {
            self::assertSame(['play', 'trash_zone', ['name', 'cost'], 4], [$play['verb'], $play['from']['zone'],
                array_column($play['target']['filters'], 'filter'), $play['target']['filters'][1]['value']]);
        }
        $kinemon = $this->instructions('OP10-026');
        self::assertSame('this', $kinemon[0]['target']['owner']);
        self::assertNull($kinemon[0]['from']);
        self::assertNull($this->instructions('EB03-049')[0]['from']);
    }

    /**
     * « select **your opponent's rested** Leader and up to 1 Character card » — the second card is the opponent's, and
     * rested (OP07-059); « Place up to 1 of **your opponent's** Characters with 4000 base power or less and up to 1
     * Character with a base cost of 3 or less » — the opponent's too, with its own filter only (EB03-021). The bound:
     * a group that follows the card itself (« place this card and 1 card from your hand », EB01-030) takes nothing.
     */
    public function testAPossessiveBeforeTheFirstHoldsForBoth(): void
    {
        $foxy = $this->instructions('OP07-059')[1]['target'];
        self::assertSame(['opponents', ['state']], [$foxy['owner'], array_column($foxy['filters'], 'filter')]);
        $alvida = $this->instructions('EB03-021')[2]['target'];
        self::assertSame(['opponents', ['base_cost']], [$alvida['owner'], array_column($alvida['filters'], 'filter')]);
        $placed = array_values(array_filter(
            $this->instructions('EB01-030'),
            static fn (array $i): bool => $i['verb'] === 'place',
        ));
        self::assertSame(['this', null], [$placed[0]['target']['owner'], $placed[1]['target']['owner']]);
    }

    /**
     * « gains +1000 power and +2 cost **for every 5 cards in your trash** » — each modifier counted, by its own value
     * (EB04-048). The bound: « gains +2000 power and +5 cost » (OP12-063) keeps two plain values.
     */
    public function testACountAfterTheSecondModifierHoldsForBoth(): void
    {
        $lucci = $this->instructions('EB04-048');
        self::assertSame([[1000, 5, 't0.i0.count'], [2, 5, 't0.i1.count']], array_map(
            static fn (array $i): array => [$i['modifier']['value']['multiplier'], $i['modifier']['value']['divisor'],
                $i['modifier']['value']['counted']['id']],
            \array_slice($lucci, 0, 2),
        ));
        self::assertSame([2000, 5], array_map(
            static fn (array $i): mixed => $i['modifier']['value'],
            \array_slice($this->instructions('OP12-063'), 0, 2),
        ));
    }

    /**
     * « All of your [Shura] cards' base power and this Character's base power **become 6000** » (OP15-070), « Your
     * Leader and this Character's **base power becomes 7000** during this turn » (OP16-015): one `becomes` per group,
     * the value — and the duration — printed once.
     */
    public function testTwoGroupsCoordinatedHaveOneValueFixedEach(): void
    {
        $read = static fn (array $i): array => [$i['predicate'], $i['target']['owner'], $i['value'], $i['duration']];
        self::assertSame([
            ['becomes', 'your', ['characteristic' => 'base_power', 'value' => 6000], null],
            ['becomes', 'this', ['characteristic' => 'base_power', 'value' => 6000], null],
        ], array_map($read, \array_slice($this->instructions('OP15-070'), 2, 2)));
        self::assertSame([
            ['becomes', 'your', ['characteristic' => 'base_power', 'value' => 7000], 'this_turn'],
            ['becomes', 'this', ['characteristic' => 'base_power', 'value' => 7000], 'this_turn'],
        ], array_map($read, \array_slice($this->instructions('OP16-015'), 2, 2)));
    }

    /**
     * « all of your [San-Gorou] **and** [Sanji] Characters » — every Character of either name (ST26-001); « all of
     * your [Donquixote Rosinante] and {Heart Pirates} type Characters » — either description (OP12-073); « your … type
     * **Leaders and Characters** » — every card of either category (ST02-014). The bound: « if you have [Portgas.D.Ace]
     * and [Monkey.D.Luffy] Characters » (ST30-016), under no `all`, asks for two cards and stays unread.
     */
    public function testAConjunctionUnderAllIsAUnion(): void
    {
        $names = $this->instructions('ST26-001')[1]['target']['filters'][0];
        self::assertSame(['name', ['San-Gorou', 'Sanji']], [$names['filter'],
            array_column($names['value']['any'], 'text')]);
        $law = $this->instructions('OP12-073')[2];
        self::assertSame(['name', 'type'], array_column($law['target']['filters'][0]['any'], 'filter'));
        $drake = $this->instructions('ST02-014')[0]['target'];
        self::assertSame(['all', ['leader', 'character']], [$drake['quantity']['quantity'], $drake['categories']]);
        self::assertFalse($this->instructions('ST30-016')[1]['condition']['object']['resolved']);
    }

    /**
     * The characteristic of each filter of a group, `null` for an alternative of filters.
     *
     * @param list<array<string, mixed>> $filters
     *
     * @return list<string|null>
     */
    private static function kinds(array $filters): array
    {
        return array_map(static fn (array $filter): ?string => $filter['filter'] ?? null, $filters);
    }

    /**
     * Every instruction of a card, its costs' actions first, in the order printed.
     *
     * @return list<array<string, mixed>>
     */
    private function instructions(string $number): array
    {
        $artifact = $this->artifact($number);
        $all = [];
        foreach ([...$artifact['text'], ...$artifact['trigger']] as $effect) {
            foreach ($effect['cost']['actions'] ?? [] as $action) {
                if (isset($action['instruction'])) {
                    $all[] = $action['instruction'];
                }
            }
            array_push($all, ...$effect['instructions']);
        }

        return $all;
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
