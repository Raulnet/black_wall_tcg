<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\RuleImport;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRule;
use App\Core\Rule\Import\RulebookImporter;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRulebookParser;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRuleReferenceExtractor;
use App\Repository\GameRuleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **The promise of ADR 0183, kept**: written with dots, a One Piece rule finds its ancestors through
 * `GameRuleRepository::findAncestors()` UNCHANGED — the shared code that serves a rulebook needed
 * nothing for this game (task one-piece/E0/1.1.3).
 *
 * The whole path, on the test database: a small document in the tracked markdown's form, read by
 * this plugin's parser, written by the Core importer, flushed, then read back by the repository.
 * The game row is created inside a transaction that is rolled back, so nothing is left behind.
 */
final class OnePieceRuleAncestorsTest extends KernelTestCase
{
    private const LOCALE = 'fr_FR';

    /**
     * Two chapters, six levels, and decoys on every side: a sibling at each depth (`2.1`, `2.2.1`,
     * `2.2.2.1.1.1`), another chapter (`1`), and a citation (`voir 2.2.1.`) that is not an ancestor.
     */
    private const DOCUMENT = <<<'MD'
        # ONE PIECE CARD GAME - Règles complètes

        Version 9.9.9

        Dernière mise à jour : 01/01/2030

        ## 1. Un chapitre

        1.1. Une entrée.

        ## 2. Un second chapitre

        2.1. Un frère au deuxième niveau.

        2.2. Un intitulé

        2.2.1. Un frère au troisième niveau.

        2.2.2. Un parent.

        2.2.2.1. Un parent encore.

        2.2.2.1.1. Le dernier parent.

        2.2.2.1.1.1. Un frère au sixième niveau.

        2.2.2.1.1.2. La règle de profondeur 6 (voir 2.2.1.).
        MD;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->entityManager->getConnection()->rollBack();

        parent::tearDown();
    }

    public function test_find_ancestors_unchanged_returns_the_five_ancestors_of_a_depth_six_rule(): void
    {
        $game = (new Game())->setName('One Piece — test des ancêtres')->setSlug('__test_onepiece_ancestors__');
        $this->entityManager->persist($game);

        $report = $this->importer()->import(
            new OnePieceRulebookParser(),
            new OnePieceRuleReferenceExtractor(),
            self::DOCUMENT,
            $game,
            self::LOCALE,
            true,
        );
        $this->entityManager->flush();
        $this->entityManager->clear();

        self::assertSame(11, $report->rulesCreated);
        self::assertSame([], $report->unrecognisedLines);
        self::assertSame(1, $report->referencesResolved);

        $rules = $this->rules();
        $game = $this->entityManager->find(Game::class, $game->getId());
        self::assertInstanceOf(Game::class, $game);
        $rule = $rules->findOneByIndex($game, '2.2.2.1.1.2', self::LOCALE);
        self::assertInstanceOf(GameRule::class, $rule);
        self::assertSame([6, '2.2.2.1.1'], [$rule->getDepth(), $rule->getParentIndex()]);

        $ancestors = $rules->findAncestors($game, $rule, self::LOCALE);

        self::assertSame(
            ['2', '2.2', '2.2.2', '2.2.2.1', '2.2.2.1.1'],
            array_map(static fn (GameRule $ancestor): ?string => $ancestor->getRuleIndex(), $ancestors),
        );
        self::assertSame('Un second chapitre', $ancestors[0]->getText(self::LOCALE)?->getTitle());
    }

    private function importer(): RulebookImporter
    {
        return new RulebookImporter($this->entityManager, $this->rules());
    }

    private function rules(): GameRuleRepository
    {
        $rules = static::getContainer()->get(GameRuleRepository::class);
        \assert($rules instanceof GameRuleRepository);

        return $rules;
    }
}
