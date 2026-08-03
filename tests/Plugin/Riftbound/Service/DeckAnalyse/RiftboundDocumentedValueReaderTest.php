<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckAnalyse;

use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDocumentedValue;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDocumentedValueReader;
use PHPUnit\Framework\TestCase;

/**
 * The reader is what stands between "the documentation is checked" and a check that quietly
 * measures nothing, so every case below is one it could fail silently: a value it does not
 * see is not a red test, it is a missing line in a report nobody reads twice.
 *
 * Written against a markdown fixture rather than the real documents on purpose — the real
 * ones are edited constantly, and a parser test that moves whenever a table gains a row is a
 * parser test nobody trusts.
 */
final class RiftboundDocumentedValueReaderTest extends TestCase
{
    private string $directory;
    private RiftboundDocumentedValueReader $reader;

    protected function setUp(): void
    {
        $this->reader = new RiftboundDocumentedValueReader();
        $this->directory = sys_get_temp_dir() . '/remeasure-' . uniqid('', true);
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->directory);
    }

    public function test_it_reads_one_value_per_deck_and_per_mapped_column(): void
    {
        $this->write('kpi.md', <<<'MARKDOWN'
            ### Ce que ça donne sur le corpus

            <!-- remeasure: tokenPressure | deck=0 | tokenCopies=1 | mightUplift=2 -->
            | Deck | Copies | `mightUplift` |
            |---|---|---|
            | Jayce Aurora Blue 1 | 7 | **+0,500** |
            | Zed Champion Deck | 3 | 0,000 — que du gear |
            MARKDOWN);

        $values = $this->reader->read($this->directory);

        self::assertCount(4, $values);
        self::assertSame('Jayce Aurora Blue 1', $values[0]->deck);
        self::assertSame('tokenPressure.tokenCopies', $values[0]->field());
        self::assertSame(7.0, $values[0]->published);
        // The trailing prose of the last cell is commentary, not part of the number.
        self::assertSame(0.0, $values[3]->published);
    }

    /**
     * The published precision is the tolerance. `+0,500` claims three decimals: a measurement
     * that differs in the fourth is not a drift the reader of that table could ever see.
     */
    public function test_the_published_precision_is_the_tolerance(): void
    {
        $this->write('kpi.md', <<<'MARKDOWN'
            <!-- remeasure: tokenPressure | deck=0 | mightUplift=1 -->
            | Deck | `mightUplift` |
            |---|---|
            | Zed Champion Deck | 0,500 |
            MARKDOWN);

        $value = $this->reader->read($this->directory)[0];

        self::assertTrue($value->matches(0.5000004));
        self::assertFalse($value->matches(0.4994));
    }

    public function test_a_row_naming_several_decks_yields_one_value_each(): void
    {
        $this->write('kpi.md', <<<'MARKDOWN'
            <!-- remeasure: tokenPressure | deck=0 | tokenCopies=1 -->
            | Deck | Copies |
            |---|---|
            | **Annie Proving Grounds, Yi Proving Grounds** | 0 |
            MARKDOWN);

        $values = $this->reader->read($this->directory);

        self::assertSame(
            ['Annie Proving Grounds', 'Yi Proving Grounds'],
            array_map(static fn (RiftboundDocumentedValue $value): string => $value->deck, $values),
        );
    }

    /**
     * A summary row is derived from the decks, not measured on one. Italics say so; bold does
     * not, because the tables use bold to point at a deck that stays a deck.
     */
    public function test_an_italic_row_names_no_deck_and_is_skipped(): void
    {
        $this->write('kpi.md', <<<'MARKDOWN'
            <!-- remeasure: drawPotential | deck=0 | ceiling=1 -->
            | Deck | Plafond |
            |---|---|
            | *médiane du corpus* | +3 |
            | **Lux Infinite 1** | +30 |
            MARKDOWN);

        $values = $this->reader->read($this->directory);

        self::assertCount(1, $values);
        self::assertSame('Lux Infinite 1', $values[0]->deck);
    }

    public function test_a_column_may_name_another_payload_and_a_percentage(): void
    {
        $this->write('kpi.md', <<<'MARKDOWN'
            <!-- remeasure: powerBalance | deck=0 | costCurve:mean=1 | powerShare%=2 -->
            | Deck | Coût moyen | part P |
            |---|---|---|
            | Zed Champion Deck | 3,28 | 5 % |
            MARKDOWN);

        [$mean, $share] = $this->reader->read($this->directory);

        self::assertSame('costCurve.mean', $mean->field());
        self::assertSame('powerBalance.powerShare', $share->field());
        self::assertSame(0.05, $share->published);
        self::assertTrue($share->matches(0.0512));
    }

    public function test_an_untagged_table_publishes_nothing_and_is_counted_as_uncovered(): void
    {
        $this->write('kpi.md', <<<'MARKDOWN'
            ### Ce que ça donne sur le corpus

            | Deck | Copies | Composition |
            |---|---|---|
            | Zed Champion Deck | 3 | `stun` seul |
            MARKDOWN);

        self::assertSame([], $this->reader->read($this->directory));

        $coverage = $this->reader->coverage($this->directory);
        self::assertCount(1, $coverage);
        self::assertSame(2, $coverage[0]['columns']);
        self::assertSame(0, $coverage[0]['mapped']);
    }

    /**
     * Coverage counts the columns of a corpus table, deck column aside. Anything else would
     * flatter the report: a table of five columns with one mapping is not "covered".
     */
    public function test_coverage_counts_mapped_columns_against_published_ones(): void
    {
        $this->write('kpi.md', <<<'MARKDOWN'
            ### Ce que ça donne sur le corpus

            <!-- remeasure: drawPotential | deck=0 | ceiling=1 -->
            | Deck | Plafond | Cartes | % du deck |
            |---|---|---|---|
            | Lux Infinite 1 | +30 | 5 | 77 % |
            MARKDOWN);

        $coverage = $this->reader->coverage($this->directory);

        self::assertSame(3, $coverage[0]['columns']);
        self::assertSame(1, $coverage[0]['mapped']);
    }

    /**
     * A table that is not under a corpus heading is still read — `verification.md` publishes
     * measurements under headings of its own — but it is not counted as corpus coverage,
     * which is a claim about the KPI documents.
     */
    public function test_a_table_outside_a_corpus_heading_is_read_but_not_counted(): void
    {
        $this->write('verification.md', <<<'MARKDOWN'
            ## Comment c'est vérifié

            <!-- remeasure: openingHandKeep | deck=0 | keepable=1 -->
            | Deck | `keepable` |
            |---|---|
            | Garen Proving Grounds | 0,5025 |
            MARKDOWN);

        self::assertCount(1, $this->reader->read($this->directory));
        self::assertSame([], $this->reader->coverage($this->directory));
    }

    private function write(string $name, string $content): void
    {
        file_put_contents($this->directory . '/' . $name, $content . "\n");
    }
}
