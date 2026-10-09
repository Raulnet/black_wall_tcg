<?php

declare(strict_types=1);

namespace App\Tests\Core\Rule\Import;

use App\Core\Rule\Import\RuleReferenceExtractor;
use App\Plugin\Riftbound\Service\RuleImport\RiftboundRulebookParser;
use PHPUnit\Framework\TestCase;

/**
 * The cross-references are the one thing the browser knows that the printed rulebook does
 * not: extracted forward, they also give the **backlinks** — which rules depend on this
 * constraint — and §12.6 builds a whole block on them.
 *
 * They are also the part of this import that fails quietly. A pattern that matches 95 % of
 * the citations produces a page that looks entirely correct, with a handful of missing
 * links nobody can notice by reading it. Hence a count against the real document, and an
 * explicit test for the trap that cost this exact mistake once.
 */
final class RuleReferenceExtractorTest extends TestCase
{
    private const DOCUMENT = '/src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md';

    private RuleReferenceExtractor $extractor;

    protected function setUp(): void
    {
        $this->extractor = new RuleReferenceExtractor();
    }

    /**
     * The regression guard for the underscore trap.
     *
     * The canonical citation is written `**_rule 197._**`, so the character preceding the
     * word is an underscore — which `\b` counts as a word character and therefore refuses to
     * see a boundary at. With `\b` this pattern finds 9 citations out of 201, and the 192 it
     * drops are the ones the document uses everywhere.
     */
    public function test_it_finds_the_citation_inside_markdown_emphasis(): void
    {
        self::assertSame(
            ['197'],
            $this->extractor->extract(
                'Each Base is a **Location.** _See_ **_rule 197. Locations_** _for more information._',
            ),
        );
    }

    /**
     * Three forms, and matching only the canonical one would have looked right.
     */
    public function test_it_finds_all_three_citation_forms(): void
    {
        self::assertSame(['179'], $this->extractor->extract(
            'They will follow the normal rules for tokens. See rule 179. Tokens for more information.',
        ));
        self::assertSame(['356.2'], $this->extractor->extract(
            'applies that additional cost in **rule 356.2** , applies the discount',
        ));
        self::assertSame(['363'], $this->extractor->extract('_See_ **_rule 363. Passive Abilities_**'));
    }

    /**
     * `rule 197. Locations` cites **197**, not `197.`: a segment is a dot followed by
     * something, so a trailing dot is punctuation. The same subtlety is what makes
     * `rule 357.2.` come out as `357.2`.
     */
    public function test_it_stops_the_number_at_the_sentence_punctuation(): void
    {
        self::assertSame(['197'], $this->extractor->extract('_See_ **_rule 197. Locations_**'));
        self::assertSame(['357.2'], $this->extractor->extract('to pay that additional cost in **rule 357.2.**'));
    }

    public function test_it_deduplicates_and_keeps_reading_order(): void
    {
        self::assertSame(
            ['349', '318'],
            $this->extractor->extract('See rule 349. Playing Cards, then rule 318. Cleanups, then rule 349 again.'),
        );
    }

    public function test_it_finds_nothing_in_a_rule_that_cites_nothing(): void
    {
        self::assertSame([], $this->extractor->extract('Your **Main Deck** can include up to 3 copies.'));
    }

    /**
     * The census: 201 citations in the real document. A revision that changes how the
     * rulebook cites itself has to fail here rather than in a page nobody scrolls to.
     *
     * **This is the one place a Core test names a plugin parser, and the census is the reason**
     * — turning a real rulebook into rules is a game's grammar, so the only way to count what a
     * real document cites is to read it with the parser its game owns. Its neighbour
     * `RulebookVersionTest` proves a DECISION of the importer on inline fixtures and uses a stub
     * instead (ADR 0064, task-109). Nothing in `src/Core/` imports a plugin either way, which is
     * what `CoreKnowsNoPluginTest` holds.
     */
    public function test_it_finds_every_citation_of_the_real_rulebook(): void
    {
        $document = (string) file_get_contents(\dirname(__DIR__, 4) . self::DOCUMENT);
        $parsed = (new RiftboundRulebookParser())->parse($document);

        $total = 0;
        foreach ($parsed->rules as $entry) {
            $total += count($this->extractor->extract($entry->text));
        }

        // 212 since the 2026-10-09 revision (201 before it, the count `docs/getdesign.md` §12.5
        // sized the "See also" block against). A revision that changes how the rulebook cites
        // itself fails here, not in a page nobody scrolls to.
        self::assertSame(212, $total);
    }
}
