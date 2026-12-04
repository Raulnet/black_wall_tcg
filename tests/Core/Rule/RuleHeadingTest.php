<?php

declare(strict_types=1);

namespace App\Tests\Core\Rule;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\RuleKind;
use App\Core\Rule\Import\ParsedRule;
use App\Core\Rule\Import\RulebookImporter;
use App\Core\Rule\Import\RulebookParseResult;
use App\Core\Rule\Import\RulebookParserInterface;
use App\Core\Rule\Import\RuleReferenceExtractor;
use App\Repository\GameRuleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `game_rules.heading` (ADR 0531): the unnumbered table-of-contents title a rule is printed under — written by the
 * reference import and by it alone, removed when the document stops printing it, and read back by chapter and title
 * inside ONE game, in document order (ADR 0542). A rule's chapter is the first segment of its number here.
 *
 * Two throwaway games on the test database, removed in `tearDown()`: the question is a column and a query, which a
 * stub cannot answer, and no game of `make db-test` prints a heading.
 */
final class RuleHeadingTest extends KernelTestCase
{
    private const SLUGS = ['__test_heading_one__', '__test_heading_two__'];

    public function test_the_reference_import_writes_the_heading_and_the_repository_reads_rules_under_it(): void
    {
        [$one, $two] = [$this->game(0), $this->game(1)];
        $this->import($one, 'en_EN', true, ['1.1' => 'WIN CONDITIONS', '1.2' => null, '1.3' => 'WIN CONDITIONS']);
        $this->import($two, 'en_EN', true, ['1.1' => 'WIN CONDITIONS', '1.2' => 'WIN CONDITIONS', '1.3' => null]);

        self::assertSame(['1.1', '1.3'], $this->under($one, '1', 'WIN CONDITIONS'));
        self::assertSame(['1.1', '1.2'], $this->under($two, '1', 'WIN CONDITIONS'));
        self::assertSame([], $this->under($one, '1', 'win conditions'), 'a title is matched as printed');
    }

    public function test_one_title_opening_two_chapters_is_two_disjoint_groups(): void
    {
        $game = $this->game(0);
        $this->import($game, 'en_EN', true, [
            '4.1' => 'GENERAL', '4.2' => 'GENERAL', '4.3' => 'GEARS', '5.1' => 'GENERAL', '5.2' => 'GENERAL',
        ]);

        self::assertSame(['4.1', '4.2'], $this->under($game, '4', 'GENERAL'));
        self::assertSame(['5.1', '5.2'], $this->under($game, '5', 'GENERAL'));
        self::assertSame([], $this->under($game, '5', 'GEARS'), 'a title another chapter prints is not this one\'s');
    }

    public function test_a_heading_the_document_no_longer_prints_leaves_and_a_translation_writes_none(): void
    {
        $game = $this->game(0);
        $this->import($game, 'en_EN', true, ['1.1' => 'WIN CONDITIONS', '1.2' => 'WIN CONDITIONS', '1.3' => null]);

        // A translation owns no structure: the heading it would carry is not written.
        $this->import($game, 'fr_FR', false, ['1.1' => 'CONDITIONS DE VICTOIRE', '1.2' => null, '1.3' => null]);
        self::assertSame(['1.1', '1.2'], $this->under($game, '1', 'WIN CONDITIONS'));

        $this->import($game, 'en_EN', true, ['1.1' => null, '1.2' => 'WIN CONDITIONS', '1.3' => null]);
        self::assertSame(['1.2'], $this->under($game, '1', 'WIN CONDITIONS'));
    }

    protected function tearDown(): void
    {
        $entityManager = $this->entityManager();
        foreach (self::SLUGS as $slug) {
            $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => $slug]);
            if ($game !== null) {
                $entityManager->remove($game);
            }
        }
        $entityManager->flush();

        parent::tearDown();
    }

    /**
     * @param array<string, string|null> $headings rule number → heading, in document order
     */
    private function import(Game $game, string $locale, bool $reference, array $headings): void
    {
        $importer = static::getContainer()->get(RulebookImporter::class);
        \assert($importer instanceof RulebookImporter);

        $importer->import($this->parser($headings), new RuleReferenceExtractor(), '', $game, $locale, $reference);
        $this->entityManager()->flush();
    }

    /**
     * @return list<string>
     */
    private function under(Game $game, string $section, string $heading): array
    {
        $this->entityManager()->clear();
        $repository = static::getContainer()->get(GameRuleRepository::class);
        \assert($repository instanceof GameRuleRepository);

        return array_values(array_map(
            static fn ($rule): string => (string) $rule->getRuleIndex(),
            $repository->findUnderHeading($game, $section, $heading, 'en_EN'),
        ));
    }

    /**
     * @param array<string, string|null> $headings
     */
    private function parser(array $headings): RulebookParserInterface
    {
        $rules = [];
        foreach ($headings as $number => $heading) {
            $rules[] = new ParsedRule(
                ruleIndex: $number,
                kind: RuleKind::Rule,
                text: 'Rule ' . $number,
                title: null,
                depth: 2,
                parentIndex: null,
                sectionIndex: explode('.', $number)[0],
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

    private function game(int $which): Game
    {
        $game = (new Game())->setName(self::SLUGS[$which])->setSlug(self::SLUGS[$which]);
        $this->entityManager()->persist($game);
        $this->entityManager()->flush();

        return $game;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
