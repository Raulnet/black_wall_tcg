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
 * **The schema 1.9, its selection, its values and its counts** (one-piece E4/5.1.24, ADR 0281, 0268, 0278), on cards
 * that print each form, against their English text:
 *
 * - one GOLDEN test per family read — the new goldens of the task (`producedBy` 5.1.24: an alternative whose
 *   complement skips the DON!! branch, EB03-012; a value copied from the selected Character, EB01-061; two recipients
 *   of DON!! « each », EB03-026) and the goldens of the Sets refreshed with the reading (`covers`, below);
 * - the limits of each reading, on the cards that print the neighbouring form.
 */
final class SchemaOneNineReadingsTest extends TestCase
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
            if (\is_array($fixture) && ($fixture['producedBy'] ?? null) === '5.1.24') {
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

    public function testEveryFamilyHasItsGoldenCard(): void
    {
        $covers = [];
        foreach (glob(self::GOLDEN . '/*/*.json') ?: [] as $file) {
            array_push($covers, ...(array) (json_decode((string) file_get_contents($file), true)['covers'] ?? []));
        }
        $forms = ['card_effect_keyword', 'card_effect_event', 'card_effect_subject', 'selector_any',
            'selector_any_shared_complement', 'selector_any_don', 'no_base_effect_filter', 'selector_distinct',
            'chosen_value_read', 'zone_order_by', 'name_including_filter', 'copied_value_read', 'copied_value_elided',
            'given_don_filter', 'each_recipient_read', 'each_recipient_two', 'count_plus', 'swapped_read', 'count_sum',
            'selector_any_don_composition'];

        foreach ($forms as $form) {
            self::assertContains($form, $covers);
        }
    }

    /** 10.1: a bare effect keyword is the effect it designates — the object of a verb, of an event, its subject. */
    public function testAnEffectKeywordDesignatesTheEffect(): void
    {
        $target = $this->artifact('OP02-061')['text'][0]['instructions'][0]['target'];
        self::assertSame(['blocker', null, 'each'], [$target['keyword'], $target['window'],
            $target['of']['quantity']['quantity']]);

        $plain = $this->artifact('OP08-111')['text'][0]['instructions'][0]['target'];
        self::assertSame(['blocker', null], [$plain['keyword'], $plain['of']]);

        $event = $this->artifact('OP05-109')['text'][0]['windows'][0]['event'];
        self::assertSame(['trigger', 'is', 'activate', null], [$event['subject']['keyword'], $event['predicate'],
            $event['verb'], $event['object']]);

        $either = $this->artifact('OP06-048')['text'][0]['windows'][0]['event'];
        self::assertSame('or', $either['operator']);
        self::assertSame(['blocker', ['event']], [$either['operands'][0]['object']['keyword'],
            $either['operands'][1]['object']['categories']]);

        $window = $this->artifact('EB03-031')['text'][0]['instructions'][0]['target'];
        self::assertSame(['main', ['event']], [$window['window'], $window['of']['categories']]);
        self::assertArrayNotHasKey('keyword', $window);

        $without = $this->artifact('EB03-001')['text'][1]['instructions'][1]['target']['filters'][0];
        self::assertSame(['has_keyword', 'when_attacking', true], [$without['filter'], $without['value']['keyword'],
            $without['negated']]);
    }

    /** ADR 0268, 0278: one group, a branch per description; a complement only where it can bound. */
    public function testTwoDescriptionsAreBranchesOfOneGroup(): void
    {
        $group = $this->artifact('OP03-096')['text'][0]['instructions'][0]['target'];
        self::assertSame(['up_to_n', [], []], [$group['quantity']['quantity'], $group['categories'],
            $group['filters']]);
        self::assertSame([['character'], ['stage']], [$group['any'][0]['categories'], $group['any'][1]['categories']]);

        $don = $this->artifact('EB03-012')['text'][0]['instructions'][0]['target']['any'];
        self::assertSame([[], ['type', 'cost']], [array_column($don[0]['filters'], 'filter'),
            array_column($don[1]['filters'], 'filter')]);
        self::assertSame(['opponents', 'opponents'], [$don[0]['owner'], $don[1]['owner']]);

        // ADR 0278: « DON!! cards or Characters with a cost of 4 or less », a composition read, then split.
        foreach (['EB03-061' => 0, 'OP06-020' => 0, 'OP09-036' => 0, 'ST26-002' => 1] as $number => $effect) {
            $instruction = $number === 'EB03-061' ? 1 : 0;
            $target = $this->artifact($number)['text'][$effect]['instructions'][$instruction]['target'];
            self::assertSame([[], [['don_card'], ['character']]], [$target['categories'],
                array_column($target['any'], 'categories')], $number);
            self::assertSame([[], ['cost']], [array_column($target['any'][0]['filters'], 'filter'),
                array_column($target['any'][1]['filters'], 'filter')], $number);
        }
        // A state a DON!! card has (« rested Character or DON!! cards », OP07-026) stays the group's.
        self::assertSame(['character', 'don_card'], $this->artifact('OP07-026')['text'][0]['instructions'][0]['target']
            ['categories']);

        $shared = $this->artifact('OP11-022')['text'][1]['instructions'][0]['target']['any'];
        self::assertSame([['type', 'cost'], ['name', 'cost']], [array_column($shared[0]['filters'], 'filter'),
            array_column($shared[1]['filters'], 'filter')]);

        // Two descriptions each with a quantity of its own are two groups (the `alternative` family): not read here.
        self::assertStringNotContainsString('"any": [{', (string) json_encode($this->artifact('OP13-035')));
        // Two recipients stay two (the `alternative_recipient` family).
        self::assertStringNotContainsString('.any0', (string) json_encode($this->artifact('ST01-001')));
    }

    /** 2.8.5, 2.1.2.1, 6.5.5.1, 2.1: three filters and a constraint on the cards chosen. */
    public function testTheFiltersAndTheDistinctSelection(): void
    {
        $base = $this->artifact('EB03-009')['text'][0]['instructions'][0]['target']['filters'][0];
        self::assertSame(['no_base_effect', null], [$base['filter'], $base['value']]);

        $name = $this->artifact('OP16-015')['text'][0]['condition']['operands'][0]['object'];
        self::assertSame(['name_including', 'name', 'Ace'], [$name['filter'], $name['value']['reference'],
            $name['value']['text']]);

        $given = $this->artifact('OP15-001')['text'][1]['instructions'][0]['target']['filters'][0];
        self::assertSame(['given_don', 'or_more', 2], [$given['filter'], $given['comparator'], $given['value']]);

        $distinct = $this->artifact('OP16-060')['text'][0]['instructions'][0]['target'];
        self::assertSame('card_name', $distinct['distinct']);
        // In a count, the same form is what the count makes distinct (schema 1.7).
        $count = $this->artifact('OP16-034')['text'][0]['instructions'][0]['modifier']['value'];
        self::assertSame(['card_name', 'your Characters'], [$count['distinct'], $count['counted']['source']['text']]);
    }

    /** 1.3.5, 3.1.7, 4.9.2: a value chosen, the chooser of an order, a value copied. */
    public function testAValueChosenAnOrderChooserAValueCopied(): void
    {
        $effect = $this->artifact('OP11-066')['text'][0];
        $choose = $effect['instructions'][0];
        self::assertSame(['choose', 'cost'], [$choose['verb'], $choose['chosen']]);
        self::assertSame(['chosen' => 't0.i0'], $effect['instructions'][2]['condition']['object']['value']);

        self::assertSame('owners', $this->artifact('OP17-041')['text'][1]['instructions'][0]['to']['orderBy']);

        $copied = $this->artifact('EB01-061')['text'][1]['instructions'][1]['value'];
        self::assertSame(['base_power', 'power', 't1.i0.target'], [$copied['characteristic'],
            $copied['value']['characteristic'], $copied['value']['of']['refersTo']]);
        $same = $this->artifact('OP14-053')['text'][1]['instructions'][0]['value']['value'];
        self::assertArrayNotHasKey('characteristic', $same);
        // Printed with no characteristic, the copy reads the power (EB04-052, OP16-036: « la puissance du Leader »).
        self::assertSame('power', $this->artifact('OP16-036')['text'][1]['instructions'][0]['value']['value']
            ['characteristic']);
    }

    /** 6.5.5.1, 1.3.6: a quantity per recipient, two players' cards added, a characteristic summed, a swap. */
    public function testEachSumPlusAndSwap(): void
    {
        [$leader, $character] = $this->artifact('EB03-026')['text'][1]['instructions'];
        self::assertSame([true, true, 'your'], [$leader['each'], $character['each'], $character['recipient']['owner']]);

        $count = $this->artifact('OP04-112')['text'][0]['instructions'][0]['target']['filters'][0]['value'];
        self::assertSame(['your', 'opponents'], [$count['counted']['owner'], $count['plus'][0]['owner']]);

        $sum = $this->artifact('OP15-119')['text'][1]['instructions'][1]['modifier']['value'];
        self::assertSame(['cost', 1, 1000], [$sum['sum'], $sum['divisor'], $sum['multiplier']]);

        self::assertSame('base_power', $this->artifact('OP14-001')['text'][0]['instructions'][1]['swapped']);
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
