<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\CardImport;

use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardClassifications;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardFacets;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardImages;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardImporter;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardImporterSets;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListCache;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCorpusBuilder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The corpus → `card_set`, `card`, `card_cyberpunk` (cyberpunk E1/1.1): one row per printing, every language kept
 * (ADR 0502), keyed by the printing's id, its `originId` its Set and collection number and its default printing marked
 * (ADR 0509, 1.2), its type and classifications linked in this game's own vocabulary (1.3, ADR 0511, ADR 0512),
 * idempotent, the hand-curated flags untouched, a missing image never a failure. Runs in a transaction rolled back, on
 * a game of its own.
 */
final class CyberpunkCardImporterTest extends KernelTestCase
{
    private const PAGE = __DIR__ . '/../../Fixtures/page.sample.json';

    private const V_FR = '1c3de235-c8a3-4d05-8f8a-7e9c12b799b2';

    private const V_STREETKID = '3fc63c58-5954-4744-a5af-047bfc5cb159';

    private EntityManagerInterface $entityManager;

    private CyberpunkCardImporter $importer;

    private Game $game;

    private string $directory;

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();
        $this->directory = sys_get_temp_dir() . '/cyberpunk-import-' . bin2hex(random_bytes(4));
        $images = new CyberpunkCardImages($this->directory);
        $images->write(self::V_FR . '.webp', 'webp');
        $sets = new CyberpunkCardImporterSets($entityManager);
        $classifications = new CyberpunkCardClassifications($entityManager);
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(\is_string($projectDir));
        $facets = new CyberpunkCardFacets($projectDir);
        $this->importer = new CyberpunkCardImporter($entityManager, $sets, $images, $classifications, $facets);
        $this->game = (new Game())->setName('Cyberpunk TCG (test)')->setSlug('cyberpunk_importer_test');
        $this->entityManager->persist($this->game);
        $this->entityManager->flush();
    }

    protected function tearDown(): void
    {
        $connection = $this->entityManager->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        exec('rm -rf ' . escapeshellarg($this->directory));
        parent::tearDown();
    }

    public function test_one_row_per_printing_in_its_set_and_its_language(): void
    {
        $report = $this->importer->import($this->game, $this->corpus(), false);

        self::assertCount(5, $report->created);
        self::assertSame(['welcometonightcityretail', 'welcometonightcityretail-fr'], $report->sets['created']);
        $french = $this->card(self::V_FR);
        self::assertSame('V — Gosse Des Rues', $french->getName());
        self::assertSame('welcometonightcityretail-fr', $french->getCardSet()?->getOriginId());
        self::assertSame('fr', $french->getLanguage());
        self::assertSame(['Call', 'Go Solo'], $french->getKeywords());
        self::assertStringStartsWith('{Call} Jetez 3.', (string) $french->characteristics()['rulesText']);
        self::assertStringStartsWith('{Call} Trash 3.', (string) $french->characteristics()['referenceRulesText']);
        self::assertSame('/images/game/cyberpunk_tcg/cards/' . self::V_FR . '.webp', $french->getImgUrl());
        self::assertSame(5, $french->getConvertedCost());
        self::assertSame('welcometonightcityretail-fr-005a', $french->getOriginId(), 'Set and number (ADR 0510)');
        self::assertSame('005a', $french->getCollectorNumber());
        self::assertSame(self::V_FR, $french->getPrintingId());
        self::assertFalse($french->isDefaultPrinting());
        $english = $this->card(self::V_STREETKID);
        self::assertSame('V: Streetkid', $english->getName());
        self::assertNull($english->getImgUrl(), 'an image not on disk leaves the row without one');
        self::assertSame('welcometonightcityretail-005a', $english->getOriginId());
        self::assertTrue($english->isDefaultPrinting());
        self::assertSame(
            'welcometonightcityretail-005b',
            $this->card('c2d0e2a7-470f-4498-b6d5-5df1e3ecc3ef')->getOriginId(),
        );
        self::assertSame(['en' => 3, 'fr' => 1], array_map('count', $report->imagesMissing));
        self::assertSame(['fr' => 1], $report->imagesLocal);
    }

    public function test_an_image_brought_after_the_import_is_attached_to_its_row(): void
    {
        $report = $this->importer->import($this->game, $this->corpus(), false);
        (new CyberpunkCardImages($this->directory))->write(self::V_STREETKID . '.webp', 'webp');

        $this->importer->attachImages($this->game, [self::V_STREETKID => self::V_STREETKID . '.webp'], $report);
        $this->entityManager->clear();

        self::assertSame(
            '/images/game/cyberpunk_tcg/cards/' . self::V_STREETKID . '.webp',
            $this->card(self::V_STREETKID)->getImgUrl(),
        );
        self::assertSame(['en' => 2, 'fr' => 1], array_map('count', $report->imagesMissing));
        self::assertSame(['en' => 1, 'fr' => 1], $report->imagesLocal);
        $second = $this->importer->import($this->game, $this->corpus(), false);
        self::assertSame([], $second->updated, 'the next import finds the row already pointed at its image');
    }

    public function test_every_printing_carries_its_cards_ast_facets_and_a_lost_facet_goes(): void
    {
        $this->importer->import($this->game, $this->corpus(), false);
        $french = $this->card(self::V_FR)->characteristics();
        $english = $this->card(self::V_STREETKID)->characteristics();

        self::assertSame(['call', 'go_solo'], $french['astKeywords']);
        self::assertContains('trash', $french['astVerbs']);
        self::assertSame(
            [$english['astKeywords'], $english['astGenres'], $english['astVerbs']],
            [$french['astKeywords'], $french['astGenres'], $french['astVerbs']],
            'the facets of a card are the same on all its printings',
        );

        $corpus = $this->corpus();
        $cards = $corpus['cards'];
        \assert(\is_array($cards));
        foreach ($cards as $index => $card) {
            \assert(\is_array($card));
            if (str_contains((string) ($card['official_rules_text_en'] ?? ''), '{Call} Trash 3.')) {
                $cards[$index]['official_rules_text_en'] = 'Draw 1.';
            }
        }
        $corpus['cards'] = $cards;
        $report = $this->importer->import($this->game, $corpus, false);
        $this->entityManager->clear();
        $french = $this->card(self::V_FR)->characteristics();

        self::assertContains('astKeywords', $report->updated[self::V_FR]);
        self::assertSame([], $french['astKeywords'], 'a facet the card no longer carries goes');
        self::assertSame(['draw'], $french['astVerbs']);
        self::assertSame([], $this->importer->import($this->game, $corpus, false)->updated, 'idempotent');
    }

    public function test_a_second_import_changes_nothing_and_keeps_the_curated_flags(): void
    {
        $this->importer->import($this->game, $this->corpus(), false);
        $this->card(self::V_FR)->setBanned(true)->setFoil(true);
        $this->entityManager->flush();

        $report = $this->importer->import($this->game, $this->corpus(), false);

        self::assertSame([], $report->created);
        self::assertSame([], $report->updated);
        self::assertCount(5, $report->unchanged);
        self::assertSame(['welcometonightcityretail', 'welcometonightcityretail-fr'], $report->sets['unchanged']);
        $this->entityManager->clear();
        $french = $this->card(self::V_FR);
        self::assertTrue($french->isBanned());
        self::assertTrue($french->isFoil());
        $sets = $this->entityManager->getRepository(CardSet::class)->findBy(['game' => $this->game->getId()]);
        self::assertCount(2, $sets);
    }

    public function test_rows_of_1_1_keyed_by_their_printing_id_are_updated_and_not_duplicated(): void
    {
        $this->importer->import($this->game, $this->corpus(), false);
        // What 1.1 left: the printing id in `originId`, no default printing marked (the migration copies the id).
        foreach ($this->entityManager->getRepository(CardCyberpunk::class)->findBy(['game' => $this->game]) as $card) {
            $card->setOriginId((string) $card->getPrintingId())->setCharacteristics(['defaultPrinting' => false]);
        }
        $this->entityManager->flush();

        $report = $this->importer->import($this->game, $this->corpus(), false);

        self::assertSame([], $report->created);
        self::assertCount(5, $report->updated);
        self::assertSame(['defaultPrinting', 'originId'], $report->updated[self::V_STREETKID]);
        self::assertSame(['originId'], $report->updated[self::V_FR]);
        self::assertSame([], $this->importer->import($this->game, $this->corpus(), false)->updated);
    }

    public function test_a_printing_the_corpus_drops_is_reported_and_kept(): void
    {
        $this->importer->import($this->game, $this->corpus(), false);
        $corpus = $this->corpus();
        /** @var list<array<string, mixed>> $cards */
        $cards = $corpus['cards'];
        array_pop($cards);
        $corpus['cards'] = $cards;

        $report = $this->importer->import($this->game, $corpus, false);

        self::assertCount(3, $report->absent);
        self::assertContains(self::V_FR, $report->absent);
        self::assertSame('welcometonightcityretail-fr-005a', $this->card(self::V_FR)->getOriginId());
    }

    public function test_type_and_classifications_are_linked_in_this_games_vocabulary_to_every_printing(): void
    {
        // Another game printing a `Legend` type of the same origin id: its row is never reused nor touched.
        $other = (new Game())->setName('Other (test)')->setSlug('cyberpunk_importer_other');
        $foreign = (new Classification())->setGame($other)->setCategory(Classification::CATEGORY_CARD_TYPE)
            ->setOriginId('legend')->setName('Legend');
        $this->entityManager->persist($other);
        $this->entityManager->persist($foreign);
        $this->entityManager->flush();

        $report = $this->importer->import($this->game, $this->corpus(), false);

        self::assertSame(
            ['cardType|legend', 'tag|maelstrom', 'tag|ganger', 'tag|merc'],
            $report->classificationsCreated,
        );
        $vocabulary = $this->entityManager->getRepository(Classification::class)->findBy(['game' => $this->game]);
        self::assertCount(4, $vocabulary);
        self::assertSame(['cardType|legend', 'tag|merc'], $this->links(self::V_FR));
        self::assertSame(['cardType|legend', 'tag|merc'], $this->links(self::V_STREETKID));
        foreach ($this->card(self::V_FR)->getClassifications() as $classification) {
            self::assertSame($this->game, $classification->getGame());
            self::assertNotSame($foreign, $classification);
        }
        self::assertCount(0, $foreign->getCards());
        self::assertSame(12, (int) $this->entityManager->getConnection()->fetchOne(
            'SELECT count(*) FROM card_classification cc JOIN card c ON c.id = cc.card_id WHERE c.game_id = ?',
            [$this->game->getId()],
        ));
        self::assertSame([], $this->importer->import($this->game, $this->corpus(), false)->classificationsCreated);
    }

    public function test_a_classification_the_corpus_drops_is_unlinked_and_the_row_kept(): void
    {
        $this->importer->import($this->game, $this->corpus(), false);
        $corpus = $this->corpus();
        /** @var list<array<string, mixed>> $cards */
        $cards = $corpus['cards'];
        foreach ($cards as $index => $card) {
            if ($card['classifications'] === ['Maelstrom', 'Ganger']) {
                $cards[$index]['classifications'] = ['Maelstrom'];
            }
        }
        $corpus['cards'] = $cards;

        $report = $this->importer->import($this->game, $corpus, false);

        self::assertCount(2, $report->updated);
        foreach ($report->updated as $printing => $fields) {
            // The plugin's JSON column and the Core relation move together.
            self::assertSame(['printedClassifications', 'classifications'], $fields);
            self::assertSame(['cardType|legend', 'tag|maelstrom'], $this->links($printing));
        }
        self::assertNotNull($this->entityManager->getRepository(Classification::class)
            ->findOneBy(['game' => $this->game, 'originId' => 'ganger']));
        self::assertSame([], $this->importer->import($this->game, $corpus, false)->updated);
    }

    public function test_a_dry_run_writes_nothing(): void
    {
        $report = $this->importer->import($this->game, $this->corpus(), true);

        self::assertCount(5, $report->created);
        self::assertNull(
            $this->entityManager->getRepository(CardCyberpunk::class)
                ->findOneBy(['game' => $this->game->getId(), 'printingId' => self::V_FR]),
        );
    }

    /** @return array<string, mixed> */
    private function corpus(): array
    {
        $page = CyberpunkCardListCache::decode((string) file_get_contents(self::PAGE), self::PAGE);

        return CyberpunkCorpusBuilder::build([$page]);
    }

    /** @return list<string> the printing's links, `category|originId`, sorted */
    private function links(string $printing): array
    {
        $links = [];
        foreach ($this->card($printing)->getClassifications() as $classification) {
            $links[] = $classification->getCategory() . '|' . $classification->getOriginId();
        }
        sort($links);

        return $links;
    }

    private function card(string $printing): CardCyberpunk
    {
        $card = $this->entityManager->getRepository(CardCyberpunk::class)
            ->findOneBy(['game' => $this->game->getId(), 'printingId' => $printing]);
        self::assertInstanceOf(CardCyberpunk::class, $card);

        return $card;
    }
}
