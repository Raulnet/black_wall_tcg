<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut;

use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut\CyberpunkStandOutLine;
use App\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut\CyberpunkStandsOut;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkGraphCardNode;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkGraphEdge;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkGraphKeyNode;
use App\Plugin\CyberpunkTCG\Deck\Interaction\Graph\CyberpunkInteractionGraph;
use PHPUnit\Framework\TestCase;

/**
 * « What stands out » — cyberpunk E6/2.1 (ADR 0636): each sort of line, their order, the flat corpus and the deck
 * without a fact, on inputs written by hand in the shape the analysis and the graph serve.
 */
final class CyberpunkStandsOutTest extends TestCase
{
    public function testACounterAtTheMaximumOfANonFlatCorpusIsATopLineWithItsMedian(): void
    {
        $lines = $this->lines($this->kpis(program: [29, 6, 13, 29], sellTag: [29, 24, 25, 29]));

        self::assertCount(1, $lines);
        self::assertSame([
            'kind' => 'top',
            'mark' => '▲',
            'title' => 'Programs 29 · Sell Tag 29',
            'subtitle' => 'highest of the 8 lists (medians 13 and 25)',
            'family' => 'cost',
        ], array_diff_key($lines[0]->toArray(), ['facts' => true]));
        self::assertSame(['Programs', 'Sell Tag'], array_column($lines[0]->facts['counters'], 'counter'));
    }

    public function testACounterAtTheMinimumIsALowLineLeadingToItsFirstCounterFamily(): void
    {
        $lines = $this->lines($this->kpis(unit: [11, 11, 15, 19], gear: [0, 0, 10, 18]));

        self::assertCount(1, $lines);
        self::assertSame('low', $lines[0]->kind->value);
        self::assertSame('▼', $lines[0]->mark());
        self::assertSame('Units 11 · Gears 0', $lines[0]->title);
        self::assertSame('lowest of the 8 lists (medians 15 and 10)', $lines[0]->subtitle);
        self::assertSame('attack', $lines[0]->family->value);
    }

    public function testAFlatCorpusSinglesNothingOut(): void
    {
        self::assertSame([], $this->lines($this->kpis(unit: [15, 15, 15, 15], sellTag: [25, 25, 25, 25])));
    }

    public function testAValueBetweenTheBoundsOrUnsituatedGivesNoLine(): void
    {
        $kpis = $this->kpis(program: [13, 6, 13, 29]);
        $kpis[] = ['id' => 'sell_supply', 'payload' => [], 'positions' => [
            ['keys' => ['sell_tag_copies'], 'value' => 29, 'undefined' => true, 'min' => 24, 'median' => 25,
                'max' => 29, 'of' => 8],
        ]];

        self::assertSame([], $this->lines($kpis));
    }

    public function testAnUnfedKeyIsAGapLineNamingTheCardsThatAskForIt(): void
    {
        $lines = (new CyberpunkStandsOut())->lines([], $this->graph(), []);

        self::assertCount(1, $lines);
        self::assertSame('gap', $lines[0]->kind->value);
        self::assertSame('∅', $lines[0]->mark());
        self::assertSame('« Gear played » — nothing provides it', $lines[0]->title);
        self::assertSame('asked by Jackie Welles ×3', $lines[0]->subtitle);
        self::assertSame('inter', $lines[0]->family->value);
    }

    public function testAColourWithAMarginOfZeroIsOneRamLine(): void
    {
        $lines = $this->lines([['id' => 'ram_profile', 'positions' => [], 'payload' => ['colors' => [
            'Blue' => ['limit' => 4, 'max_used' => 4, 'margin' => 0],
            'Green' => ['limit' => 2, 'max_used' => 2, 'margin' => 0],
            'Red' => ['limit' => 3, 'max_used' => 2, 'margin' => 1],
            'Yellow' => ['limit' => 0, 'max_used' => null, 'margin' => null],
        ]]]]);

        self::assertCount(1, $lines);
        self::assertSame(['note', '◆', 'RAM used to the limit', 'Blue 4 / 4 · Green 2 / 2 · margin 0', 'legends'], [
            $lines[0]->kind->value, $lines[0]->mark(), $lines[0]->title, $lines[0]->subtitle, $lines[0]->family->value,
        ]);
    }

    public function testAFailingOrOpenChecklistLineCarriesItsRuleAndAPassingOneNothing(): void
    {
        $lines = (new CyberpunkStandsOut())->lines([], null, [
            new LegalityCheck('Main deck : 38 cartes', LegalityCheck::FAIL, '7.3.2', [], 'mainSize', 38, '40-50'),
            new LegalityCheck('Trois Legends', LegalityCheck::PASS, '7.3', [], 'legends', 3, 3),
            new LegalityCheck('Format', LegalityCheck::OPEN, '7.3.6', [], 'formatLegality', 0, 0),
        ]);

        self::assertSame(
            [['fail', '✕', 'Main deck size', 'rule 7.3.2 · not met · found 38, expected 40-50', 'legal'],
                ['open', '?', 'Format legality', 'rule 7.3.6 · to check · found 0, expected 0', 'legal']],
            array_map(static fn (CyberpunkStandOutLine $l): array => [
                $l->kind->value, $l->mark(), $l->title, $l->subtitle, $l->family->value,
            ], $lines),
        );
        self::assertSame('7.3.2', $lines[0]->facts['rule']);
    }

    public function testTheCardsWhoseTextIsPartialOrUnparsedAreNamedOnOneLine(): void
    {
        $lines = $this->lines([['id' => 'ast_status', 'positions' => [], 'payload' => ['not_complete' => [
            ['card_id' => 'a', 'name' => 'Arasaka Guard', 'copies' => 3, 'section' => 'main', 'status' => 'partial'],
            ['card_id' => 'b', 'name' => 'Blank Card', 'copies' => 1, 'section' => 'main', 'status' => 'empty'],
            ['card_id' => 'c', 'name' => 'Cyberpsycho', 'copies' => 2, 'section' => 'main', 'status' => 'unparsed'],
        ]]]]);

        self::assertCount(1, $lines);
        self::assertSame('Text not fully compiled', $lines[0]->title);
        self::assertSame('Arasaka Guard ×3 (partial) · Cyberpsycho ×2 (unparsed)', $lines[0]->subtitle);
        self::assertSame(['note', 'effects'], [$lines[0]->kind->value, $lines[0]->family->value]);
    }

    public function testTheLinesComeInTheClosedOrder(): void
    {
        $kpis = [
            ...$this->kpis(unit: [11, 11, 15, 19], program: [29, 6, 13, 29]),
            ['id' => 'ast_status', 'positions' => [], 'payload' => ['not_complete' => [
                ['card_id' => 'c', 'name' => 'Cyberpsycho', 'copies' => 2, 'section' => 'main', 'status' => 'partial'],
            ]]],
            ['id' => 'ram_profile', 'positions' => [], 'payload' => ['colors' => [
                'Blue' => ['limit' => 4, 'max_used' => 4, 'margin' => 0],
            ]]],
        ];
        $checks = [new LegalityCheck('x', LegalityCheck::FAIL, '7.3.3', [], 'copies', 1, 0)];

        $lines = (new CyberpunkStandsOut())->lines($kpis, $this->graph(), $checks);

        self::assertSame(
            ['top', 'low', 'gap', 'note', 'fail', 'note'],
            array_map(static fn (CyberpunkStandOutLine $l): string => $l->kind->value, $lines),
        );
        self::assertSame('RAM used to the limit', $lines[3]->title);
        self::assertSame('Text not fully compiled', $lines[5]->title);
    }

    public function testADeckWithoutAFactHasAnEmptyList(): void
    {
        $kpis = $this->kpis(unit: [15, 11, 15, 19], program: [13, 6, 13, 29], gear: [10, 0, 10, 18]);
        $graph = new CyberpunkInteractionGraph([], [], [], [], [], []);

        self::assertSame([], (new CyberpunkStandsOut())->lines($kpis, $graph, [
            new LegalityCheck('ok', LegalityCheck::PASS, '7.3', [], 'legends', 3, 3),
        ]));
    }

    /**
     * @param list<array<string, mixed>> $kpis
     *
     * @return list<CyberpunkStandOutLine>
     */
    private function lines(array $kpis): array
    {
        return (new CyberpunkStandsOut())->lines($kpis, null, []);
    }

    /**
     * The served KPI with the four counters situated: each given as [value, min, median, max] of 8 lists.
     *
     * @param list<int>|null $unit
     * @param list<int>|null $program
     * @param list<int>|null $gear
     * @param list<int>|null $sellTag
     *
     * @return list<array<string, mixed>>
     */
    private function kpis(
        ?array $unit = null,
        ?array $program = null,
        ?array $gear = null,
        ?array $sellTag = null,
    ): array {
        $composition = [];
        foreach (['Unit' => $unit, 'Program' => $program, 'Gear' => $gear] as $type => $numbers) {
            if (null !== $numbers) {
                $composition[] = $this->position(['by_type', $type], $numbers);
            }
        }

        return [
            ['id' => 'composition', 'payload' => [], 'positions' => $composition],
            ['id' => 'sell_supply', 'payload' => [], 'positions' => null === $sellTag
                ? []
                : [$this->position(['sell_tag_copies'], $sellTag)]],
        ];
    }

    /**
     * @param list<string> $keys
     * @param list<int>    $numbers value, min, median, max
     *
     * @return array<string, mixed>
     */
    private function position(array $keys, array $numbers): array
    {
        [$value, $min, $median, $max] = $numbers;

        return ['keys' => $keys, 'value' => $value, 'atOrBelow' => 1, 'of' => 8, 'undefined' => false,
            'outsideRange' => false, 'min' => $min, 'median' => $median, 'max' => $max];
    }

    /** A key fed by a card, a key nobody feeds asked by one card, and a rival key. */
    private function graph(): CyberpunkInteractionGraph
    {
        $keys = [
            new CyberpunkGraphKeyNode('gear_played', 'events', '« Gear played »', false, 0, 0, 1, 3, []),
            new CyberpunkGraphKeyNode('fed', 'zones', 'Fed', false, 1, 2, 1, 1, []),
            new CyberpunkGraphKeyNode('rival', 'rival', 'Rival', true, 0, 0, 1, 1, []),
        ];
        $cards = [
            new CyberpunkGraphCardNode('jackie', 'Jackie Welles', 'main', 'Unit', 3),
            new CyberpunkGraphCardNode('other', 'Other', 'main', 'Program', 2),
        ];
        $edges = [
            new CyberpunkGraphEdge('key:gear_played', 'card:jackie', CyberpunkGraphEdge::DEMANDS, [], ['own'], []),
            new CyberpunkGraphEdge('card:other', 'key:fed', CyberpunkGraphEdge::PROVIDES, ['text'], [], []),
            new CyberpunkGraphEdge('key:fed', 'card:jackie', CyberpunkGraphEdge::DEMANDS, [], ['own'], []),
        ];

        return new CyberpunkInteractionGraph($keys, $cards, [], $edges, [], []);
    }
}
