<?php

declare(strict_types=1);

namespace App\Tests\Core\Rule;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRule;
use App\Core\Rule\Entity\RuleKind;
use App\Core\Rule\Import\ParsedRule;
use App\Core\Rule\Import\RulebookImporter;
use App\Core\Rule\Import\RulebookImportReport;
use App\Core\Rule\Import\RulebookParseResult;
use App\Core\Rule\Import\RulebookParserInterface;
use App\Core\Rule\Import\RuleHeadingReference;
use App\Core\Rule\Import\RuleHeadingReferenceExtractorInterface;
use App\Core\Rule\Import\RuleReferenceExtractor;
use App\Core\Rule\Import\RuleReferenceExtractorInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `game_rules.heading_refs` (ADR 0535): a citation of an unnumbered title resolves to the pair (section, title) the
 * rows carry — never to the title alone, never to a row chosen in its place —, an unresolved one is reported dangling
 * with its printed citation, and an extractor that reads no title leaves the column `NULL`.
 *
 * One throwaway game on the test database, removed in `tearDown()`.
 */
final class RuleHeadingReferenceTest extends KernelTestCase
{
    private const SLUG = '__test_heading_reference__';

    public function test_a_title_resolves_by_its_section_and_its_title(): void
    {
        $report = $this->import($this->extractor([
            new RuleHeadingReference('2', 'GENERAL', '2 TWO > General'),
            new RuleHeadingReference('1', 'GENERAL', '1 ONE > General'),
            new RuleHeadingReference('1', 'GEARS', '1 ONE > Gears'),
        ]));

        self::assertSame(1, $report->headingReferencesResolved);
        self::assertSame(
            [['from' => '1.2', 'to' => '2 TWO > General'], ['from' => '1.2', 'to' => '1 ONE > Gears']],
            $report->danglingReferences,
        );
        self::assertSame(
            [['section' => '1', 'heading' => 'GENERAL', 'citation' => '1 ONE > General']],
            $this->rule('1.2')->getHeadingRefs(),
        );
    }

    public function test_an_extractor_that_reads_no_title_leaves_the_column_null(): void
    {
        $report = $this->import(new RuleReferenceExtractor());

        self::assertSame(0, $report->headingReferencesResolved);
        self::assertSame([], $this->rule('1.2')->getHeadingRefs());

        $stored = $this->entityManager()->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM game_rules r JOIN game g ON g.id = r.game_id'
            . ' WHERE g.slug = :slug AND r.heading_refs IS NOT NULL',
            ['slug' => self::SLUG],
        );
        self::assertSame(0, (int) $stored);
    }

    public function test_a_title_the_document_no_longer_cites_leaves(): void
    {
        $this->import($this->extractor([new RuleHeadingReference('1', 'GENERAL', '1 ONE > General')]));
        self::assertCount(1, $this->rule('1.2')->getHeadingRefs());

        $this->import($this->extractor([]));
        self::assertSame([], $this->rule('1.2')->getHeadingRefs());
    }

    protected function tearDown(): void
    {
        $entityManager = $this->entityManager();
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => self::SLUG]);
        if ($game !== null) {
            $entityManager->remove($game);
            $entityManager->flush();
        }

        parent::tearDown();
    }

    private function import(RuleReferenceExtractorInterface $extractor): RulebookImportReport
    {
        $importer = static::getContainer()->get(RulebookImporter::class);
        \assert($importer instanceof RulebookImporter);

        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => self::SLUG]);
        if ($game === null) {
            $game = (new Game())->setName(self::SLUG)->setSlug(self::SLUG);
            $this->entityManager()->persist($game);
        }

        $report = $importer->import($this->parser(), $extractor, '', $game, 'en_EN', true);
        $this->entityManager()->flush();
        $this->entityManager()->clear();

        return $report;
    }

    private function rule(string $index): GameRule
    {
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => self::SLUG]);
        $rule = $this->entityManager()->getRepository(GameRule::class)->findOneBy([
            'game' => $game,
            'ruleIndex' => $index,
        ]);
        self::assertInstanceOf(GameRule::class, $rule);

        return $rule;
    }

    /**
     * Chapter 1 prints `GENERAL` above `1.1`; `1.2` cites; chapter 2 prints no title at all.
     */
    private function parser(): RulebookParserInterface
    {
        $rules = [];
        foreach ([['1', RuleKind::Section, null, null], ['1.1', RuleKind::Rule, '1', 'GENERAL'],
            ['1.2', RuleKind::Rule, '1', 'GENERAL'], ['2', RuleKind::Section, null, null],
            ['2.1', RuleKind::Rule, '2', null]] as [$index, $kind, $section, $heading]) {
            $rules[] = new ParsedRule(
                ruleIndex: $index,
                kind: $kind,
                text: 'Rule ' . $index,
                title: null,
                depth: substr_count($index, '.') + 1,
                parentIndex: $section,
                sectionIndex: $section,
                partIndex: null,
                position: count($rules),
                sourceLine: count($rules) + 1,
                heading: $heading,
            );
        }

        return new class (new RulebookParseResult($rules, [])) implements RulebookParserInterface {
            public function __construct(private readonly RulebookParseResult $result)
            {
            }

            public function parse(string $contents): RulebookParseResult
            {
                return $this->result;
            }
        };
    }

    /**
     * @param list<RuleHeadingReference> $cited what `1.2` cites; no other rule cites anything
     */
    private function extractor(array $cited): RuleHeadingReferenceExtractorInterface
    {
        return new class ($cited) implements RuleHeadingReferenceExtractorInterface {
            /**
             * @param list<RuleHeadingReference> $cited
             */
            public function __construct(private readonly array $cited)
            {
            }

            public function extract(string $text): array
            {
                return [];
            }

            public function extractHeadings(string $text): array
            {
                return $text === 'Rule 1.2' ? $this->cited : [];
            }
        };
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
