<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceBand;
use App\Plugin\Riftbound\Scenario\Agreement\AgreementReader;
use App\Plugin\Riftbound\Scenario\Agreement\AgreementReport;
use App\Plugin\Riftbound\Scenario\ReferenceBand;
use App\Plugin\Riftbound\Scenario\Scenario;
use App\Plugin\Riftbound\Scenario\ScenarioReader;
use App\Plugin\Riftbound\Scenario\SecondReading;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Task E3/2.19 — le rapport d'accord : l'écart en bandes, « plus d'un point » lu sur l'ordre des bandes, `pending`
 * qui l'emporte sur un désaccord, la couverture par bande et le tableau Markdown figé.
 */
final class AgreementReaderTest extends TestCase
{
    private const SCENARIOS = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Scenarios';
    private const V2_FILE = __DIR__ . '/../Fixtures/Scenarios/lux-garen-frozen-after-mulligans.json';
    private const DRAFT_FILE = __DIR__ . '/../Fixtures/Scenarios/lux-garen-frozen-draft.json';
    private const GOLDEN = __DIR__ . '/fixtures/agreement-report.md';

    private ?Scenario $base = null;

    public function testSameOrNeighbouringBandsAreAnAgreement(): void
    {
        $report = (new AgreementReader())->compare([
            $this->at('a', PertinenceBand::Irrelevant, PertinenceBand::Irrelevant),
            $this->at('b', PertinenceBand::Relevant, PertinenceBand::HighlyRelevant),
            $this->at('c', PertinenceBand::Marginal, PertinenceBand::Irrelevant),
        ]);

        self::assertSame(AgreementReport::AGREEMENT, $report->verdict());
        self::assertSame([0, 1, 1], array_map(static fn ($p): ?int => $p->gap(), $report->positions));
        self::assertSame([], $report->disagreements());
        self::assertSame([], $report->pending());
    }

    public function testTwoBandsApartIsADisagreement(): void
    {
        $report = (new AgreementReader())->compare([
            $this->at('near', PertinenceBand::Relevant, PertinenceBand::Marginal),
            $this->at('far', PertinenceBand::Irrelevant, PertinenceBand::Relevant),
            $this->at('farthest', PertinenceBand::HighlyRelevant, PertinenceBand::Irrelevant),
        ]);

        self::assertSame(AgreementReport::DISAGREEMENT, $report->verdict());
        $disagreements = $report->disagreements();
        self::assertSame(['far', 'farthest'], array_map(static fn ($p): string => $p->slug, $disagreements));
        self::assertSame(2, $disagreements[0]->gap());
        self::assertSame([PertinenceBand::Marginal], $disagreements[0]->bandsBetween());
        self::assertSame(3, $disagreements[1]->gap());
        self::assertSame(
            [PertinenceBand::Marginal, PertinenceBand::Relevant],
            $disagreements[1]->bandsBetween(),
        );
    }

    public function testOneMissingSecondReadingMakesThePendingVerdictEvenOverADisagreement(): void
    {
        $report = (new AgreementReader())->compare([
            $this->at('far', PertinenceBand::Irrelevant, PertinenceBand::HighlyRelevant),
            $this->at('waiting', PertinenceBand::Marginal, null),
        ]);

        self::assertSame(AgreementReport::PENDING, $report->verdict());
        self::assertSame(['waiting'], array_map(static fn ($p): string => $p->slug, $report->pending()));
        self::assertNull($report->pending()[0]->gap());
        self::assertFalse($report->pending()[0]->isDisagreement());
        self::assertCount(1, $report->disagreements(), 'le désaccord reste publié sous `pending`');
    }

    public function testNoClassifiedPositionIsPending(): void
    {
        self::assertSame(AgreementReport::PENDING, (new AgreementReader())->compare([])->verdict());
    }

    public function testCoverageCountsTheFirstReadersBandAndKeepsEmptyBandsAtZero(): void
    {
        $report = (new AgreementReader())->compare([
            $this->at('a', PertinenceBand::Relevant, PertinenceBand::Irrelevant),
            $this->at('b', PertinenceBand::Relevant, null),
            $this->at('c', PertinenceBand::Irrelevant, PertinenceBand::Irrelevant),
        ]);

        self::assertSame(
            ['irrelevant' => 1, 'marginal' => 0, 'relevant' => 2, 'highly_relevant' => 0],
            $report->coverage(),
        );
    }

    public function testAPositionWithoutReferenceBandIsCountedAndLeftOut(): void
    {
        $report = (new AgreementReader())->compare([
            $this->at('classified', PertinenceBand::Marginal, PertinenceBand::Marginal),
            $this->at('unclassified', null, null),
        ]);

        self::assertSame(['classified'], array_map(static fn ($p): string => $p->slug, $report->positions));
        self::assertSame(['unclassified'], $report->unclassified);
        self::assertSame(AgreementReport::AGREEMENT, $report->verdict());
        self::assertSame(1, array_sum($report->coverage()));
    }

    public function testTheMarkdownTableIsFrozen(): void
    {
        $report = (new AgreementReader())->compare([
            $this->at('same-band', PertinenceBand::Relevant, PertinenceBand::Relevant),
            $this->at('one-band', PertinenceBand::Marginal, PertinenceBand::Relevant),
            $this->at('two-bands', PertinenceBand::Irrelevant, PertinenceBand::Relevant),
            $this->at('waiting', PertinenceBand::HighlyRelevant, null),
            $this->at('scripted', null, null),
        ]);

        self::assertStringEqualsFile(self::GOLDEN, $report->toMarkdown());
    }

    public function testTheTwoFixtureReadingsAreReadThroughTheScenarioReader(): void
    {
        $reader = new ScenarioReader();
        $report = (new AgreementReader())->compare([$reader->read(self::V2_FILE), $reader->read(self::DRAFT_FILE)]);

        self::assertSame(1, $report->positions[0]->gap());
        self::assertTrue($report->positions[1]->isPending());
        self::assertSame(AgreementReport::PENDING, $report->verdict());
    }

    /** Les scénarios suivis tels qu'ils sont : aucun n'a encore de bande, le rapport attend (task 5.4). */
    public function testTheTrackedScenariosAwaitTheirReferencePositions(): void
    {
        $scenarios = (new ScenarioReader())->readAll(self::SCENARIOS);
        $report = (new AgreementReader())->compare($scenarios);

        self::assertSame(AgreementReport::PENDING, $report->verdict());
        self::assertSame(
            count($scenarios),
            count($report->positions) + count($report->unclassified),
        );
    }

    private function at(string $slug, ?PertinenceBand $first, ?PertinenceBand $second): Scenario
    {
        $base = $this->base ??= (new ScenarioReader())->read(self::V2_FILE);
        $readAt = new DateTimeImmutable('2026-11-10');
        $band = $first === null ? null : new ReferenceBand(
            $first,
            'Premier',
            $readAt,
            $second === null ? null : new SecondReading('Second', $second, new DateTimeImmutable('2026-11-12')),
        );

        return new Scenario(
            $slug,
            $base->title,
            $base->source,
            $base->position,
            $base->seatUnderTest,
            $base->opponentAnswers,
            $base->lines,
            $base->expectedProfile,
            $base->decisiveHypothesis,
            $base->reversalCondition,
            $base->verdict,
            $base->revisions,
            $base->formatVersion,
            $band,
            $base->clock,
            $base->draft,
        );
    }
}
