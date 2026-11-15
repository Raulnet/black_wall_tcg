<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterRefusedDocument;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterSets;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterValidator;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportOptions;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportReport;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardNormalizer;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `OnePieceCardImporter` on the test database (one-piece E1/3.1): the six real cards of the 1.2 fixture, imported,
 * read back field by field, re-imported without a single write, updated on one changed text, filtered by Set and by
 * card, dry-run, refused on an unknown schema version, refusing one faulty card while importing the others, reporting
 * a card the corpus lost without deleting it, and leaving `banned` and a mirrored `imgUrl` alone.
 *
 * Isolation: `make db-test` loads no One Piece game; each test creates its own `Game` inside a transaction that
 * `tearDown()` rolls back, so nothing outlives it.
 */
final class OnePieceCardImporterTest extends KernelTestCase
{
    private const FIXTURE = __DIR__ . '/../../Fixtures/cards.normalized.sample.json';

    private const SET = '622116';

    private const ALL = ['OP16-001', 'OP16-019', 'OP16-021', 'OP16-022', 'OP16-034', 'OP16-051'];

    private EntityManagerInterface $entityManager;

    private OnePieceCardImporter $importer;

    private int $gameId;

    /** @var array{insertions: int, updates: int, deletions: int} what the last flushes scheduled */
    private array $flushed = ['insertions' => 0, 'updates' => 0, 'deletions' => 0];

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();
        $this->entityManager->getEventManager()->addEventListener(Events::onFlush, $this);

        $this->importer = new OnePieceCardImporter(
            $entityManager,
            new OnePieceCardImporterValidator(),
            new OnePieceCardImporterSets($entityManager),
        );
        $game = (new Game())->setName('One Piece Card Game (test)')->setSlug('one_piece_importer_test');
        $this->entityManager->persist($game);
        $this->entityManager->flush();
        $this->gameId = (int) $game->getId();
    }

    protected function tearDown(): void
    {
        $this->entityManager->getEventManager()->removeEventListener(Events::onFlush, $this);
        $connection = $this->entityManager->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }

        parent::tearDown();
    }

    /** Counts what each flush schedules: the proof that a second run writes NOTHING, not merely the same values. */
    public function onFlush(OnFlushEventArgs $args): void
    {
        $unitOfWork = $args->getObjectManager()->getUnitOfWork();
        $this->flushed['insertions'] += \count($unitOfWork->getScheduledEntityInsertions());
        $this->flushed['updates'] += \count($unitOfWork->getScheduledEntityUpdates());
        $this->flushed['deletions'] += \count($unitOfWork->getScheduledEntityDeletions());
    }

    public function test_the_fixture_is_imported_with_its_set_and_read_back_field_by_field(): void
    {
        $report = $this->import();

        self::assertSame(self::ALL, $report->created);
        self::assertSame([], $report->updated);
        self::assertSame([], $report->unchanged);
        self::assertSame([], $report->refusals);
        self::assertSame([], $report->absent);
        self::assertSame([self::SET], $report->setsCreated);
        self::assertSame([self::SET => ['created' => 6, 'updated' => 0, 'unchanged' => 0]], $report->bySet());
        self::assertSame(6, $report->written());

        $this->entityManager->clear();
        foreach (self::document()['cards'] as $expected) {
            $this->assertCardMatches($expected, $this->card($expected['number']));
        }
        $set = $this->card('OP16-001')->getCardSet();
        self::assertNotNull($set);
        self::assertSame(self::SET, $set->getOriginId());
        self::assertSame('-L\'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]', $set->getName());
        self::assertSame($this->gameId, $set->getGame()?->getId());
    }

    /** The closed vocabularies, the rarity of the BASE printing, the keyword identifiers (a `value` is not kept). */
    public function test_the_columns_receive_the_enums_the_base_rarity_and_the_keyword_identifiers(): void
    {
        $this->import();
        $this->entityManager->clear();

        $leader = $this->card('OP16-022');
        self::assertSame(OnePieceCardCategory::Leader, $leader->getCategory());
        self::assertSame([OnePieceColor::Green, OnePieceColor::Blue], $leader->getColors());
        self::assertSame([OnePieceAttribute::Strike], $leader->getAttributes());
        self::assertSame(4, $leader->getLife());
        self::assertSame(0, $leader->getConvertedCost());

        $luffy = $this->card('OP16-034');
        self::assertSame(['don_x', 'your_turn', 'on_play'], $luffy->getKeywords());
        self::assertNull($luffy->getPower(), 'A `-` power is a null (1.2).');
        self::assertSame('R', $luffy->getRarity());
        self::assertSame(
            'https://fr.onepiece-cardgame.com/images/cardlist/card/OP16-034.webp?261016',
            $luffy->getImgUrl(),
            'The image is the base printing\'s, never a parallel\'s.',
        );
        self::assertSame('OP16-034', $luffy->getOriginId());
        self::assertFalse($luffy->isBanned());
    }

    public function test_a_second_run_on_the_same_corpus_writes_nothing(): void
    {
        $this->import();
        $this->flushed = ['insertions' => 0, 'updates' => 0, 'deletions' => 0];

        $report = $this->import();

        self::assertSame([], $report->created);
        self::assertSame([], $report->updated);
        self::assertSame(self::ALL, $report->unchanged);
        self::assertSame([self::SET], $report->setsUnchanged);
        self::assertSame(0, $report->written());
        self::assertSame(['insertions' => 0, 'updates' => 0, 'deletions' => 0], $this->flushes());

        $this->entityManager->clear();
        self::assertSame(self::ALL, $this->import()->unchanged, 'Unchanged also once read back from the database.');
    }

    public function test_a_changed_text_is_one_update_and_only_that_field(): void
    {
        $this->import();
        $document = self::document();
        $document['cards'][1]['text'] = 'Un texte corrigé par la source.';
        $this->flushed = ['insertions' => 0, 'updates' => 0, 'deletions' => 0];

        $report = $this->import($document);

        self::assertSame(['OP16-019' => ['text']], $report->updated);
        self::assertCount(5, $report->unchanged);
        self::assertSame(1, $this->flushes()['updates']);
        $this->entityManager->clear();
        self::assertSame('Un texte corrigé par la source.', $this->card('OP16-019')->getText());
    }

    public function test_the_set_filter_takes_a_series_id_or_a_code(): void
    {
        $document = self::document();
        $document['sets'][] = ['seriesId' => '999999', 'code' => 'XX-99', 'name' => '-UN SET DE TEST-'];
        $document['cards'][2]['set'] = '999999';
        $document['cards'][2]['printings'][0]['set'] = '999999';

        $byCode = $this->import($document, new OnePieceCardImportOptions(set: 'XX-99'));
        self::assertSame(['OP16-021'], $byCode->created);
        self::assertSame(['999999'], $byCode->setsCreated);

        $bySeries = $this->import($document, new OnePieceCardImportOptions(set: self::SET));
        self::assertSame(['OP16-001', 'OP16-019', 'OP16-022', 'OP16-034', 'OP16-051'], $bySeries->created);
        self::assertSame([self::SET], $bySeries->setsCreated);
        self::assertSame('-UN SET DE TEST- [XX-99]', $this->card('OP16-021')->getCardSet()?->getName());

        $this->expectException(OnePieceCardImporterRefusedDocument::class);
        $this->import($document, new OnePieceCardImportOptions(set: 'OP-99'));
    }

    public function test_the_card_filter_imports_one_card_and_refuses_an_unknown_number(): void
    {
        $report = $this->import(null, new OnePieceCardImportOptions(card: 'OP16-034'));

        self::assertSame(['OP16-034'], $report->created);
        self::assertSame(['OP16-034' => self::SET], $report->setOf);
        self::assertSame(1, $this->rows('card_one_piece'));

        $this->expectException(OnePieceCardImporterRefusedDocument::class);
        $this->import(null, new OnePieceCardImportOptions(card: 'OP16-999'));
    }

    public function test_a_dry_run_writes_nothing_and_says_what_would_be_written(): void
    {
        $report = $this->import(null, new OnePieceCardImportOptions(dryRun: true));

        self::assertTrue($report->dryRun);
        self::assertSame(self::ALL, $report->created);
        self::assertSame([self::SET], $report->setsCreated);
        self::assertSame(0, $this->rows('card_one_piece'));
        self::assertSame(0, $this->rows('card_set'));

        $this->import();
        $document = self::document();
        $document['cards'][0]['name'] = 'Ace';
        $dry = $this->import($document, new OnePieceCardImportOptions(dryRun: true));
        self::assertSame(['OP16-001' => ['name']], $dry->updated);
        $this->entityManager->clear();
        self::assertSame('Portgas D. Ace', $this->card('OP16-001')->getName());
    }

    public function test_an_unknown_schema_version_is_refused_before_any_write(): void
    {
        $document = self::document();
        $document['version'] = '1.1';

        try {
            $this->import($document);
            self::fail('A 1.1 document, the previous version, must be refused.');
        } catch (OnePieceCardImporterRefusedDocument $refused) {
            self::assertStringContainsString('« 1.1 »', $refused->getMessage());
            self::assertStringContainsString(
                'version ' . OnePieceCardNormalizer::VERSION . ' de Cards.schema.json',
                $refused->getMessage(),
                'The importer reads the version the normalizer writes.',
            );
        }
        self::assertSame(0, $this->rows('card_one_piece'));
        self::assertSame(0, $this->rows('card_set'));
    }

    public function test_a_faulty_card_is_named_and_the_others_are_imported(): void
    {
        $document = self::document();
        $document['cards'][5]['category'] = 'pirate';
        $document['cards'][3]['printings'][1]['base'] = true;
        $document['cards'][] = $document['cards'][1];

        $report = $this->import($document);

        self::assertSame(['OP16-001', 'OP16-021', 'OP16-034'], $report->created);
        $refusals = array_map(
            static fn ($refusal): array => [$refusal->number, $refusal->field, $refusal->value],
            $report->refusals,
        );
        self::assertSame([
            ['OP16-019', 'number', 'OP16-019'],
            ['OP16-019', 'number', 'OP16-019'],
            ['OP16-022', 'printings', '2'],
            ['OP16-051', 'category', 'pirate'],
        ], $refusals);
        self::assertSame(3, $this->rows('card_one_piece'));
    }

    public function test_a_card_gone_from_the_corpus_is_reported_and_kept(): void
    {
        $this->import();
        $document = self::document();
        array_splice($document['cards'], 2, 1);

        $report = $this->import($document);

        self::assertSame(['OP16-021'], $report->absent);
        self::assertCount(5, $report->unchanged);
        self::assertSame(6, $this->rows('card_one_piece'));
    }

    public function test_banned_set_by_hand_survives_a_reimport_that_updates_the_card(): void
    {
        $this->import();
        $this->card('OP16-051')->setBanned(true);
        $this->entityManager->flush();
        $document = self::document();
        $document['cards'][5]['power'] = 8000;

        $report = $this->import($document);

        self::assertSame(['OP16-051' => ['power']], $report->updated);
        $this->entityManager->clear();
        self::assertTrue($this->card('OP16-051')->isBanned());
        self::assertSame(8000, $this->card('OP16-051')->getPower());
    }

    public function test_a_mirrored_image_is_kept_and_set_by_number(): void
    {
        $this->import();
        $local = '/images/game/one_piece/cards/OP16-001.webp';

        self::assertTrue($this->importer->setImageUrl($this->game(), 'OP16-001', $local));
        self::assertFalse($this->importer->setImageUrl($this->game(), 'OP16-001', $local), 'Already that value.');
        self::assertFalse($this->importer->setImageUrl($this->game(), 'OP16-999', $local), 'No such card.');
        $this->entityManager->flush();

        $report = $this->import();

        self::assertSame(self::ALL, $report->unchanged);
        self::assertSame(
            'https://fr.onepiece-cardgame.com/images/cardlist/card/OP16-001.webp?261016',
            $report->images['OP16-001'],
            'The report still carries the remote URL, for the command to mirror.',
        );
        $this->entityManager->clear();
        self::assertSame($local, $this->card('OP16-001')->getImgUrl());
    }

    /** Every lookup starts with the game: another game's Set of the same series id is never reused. */
    public function test_a_set_of_another_game_with_the_same_series_id_is_not_matched(): void
    {
        $other = (new Game())->setName('Another game (test)')->setSlug('one_piece_importer_other');
        $this->entityManager->persist($other);
        $this->entityManager->persist((new CardSet())->setName('Ailleurs')->setOriginId(self::SET)->setGame($other));
        $this->entityManager->flush();

        $report = $this->import(null, new OnePieceCardImportOptions(batchSize: 2));

        self::assertSame([self::SET], $report->setsCreated);
        self::assertSame($this->gameId, $this->card('OP16-001')->getCardSet()?->getGame()?->getId());
        self::assertSame(6, $this->rows('card_one_piece'));
    }

    /** The guard of `CardLegalityResolverTest` sweeps importers by directory: it must SEE this one. */
    public function test_the_legality_sweep_sees_this_importer(): void
    {
        $root = \dirname(__DIR__, 5);
        $importers = glob($root . '/src/Plugin/*/Service/*Import*/*.php') ?: [];

        self::assertContains(
            $root . '/src/Plugin/OnePieceCardGame/Service/CardImport/OnePieceCardImporter.php',
            $importers,
        );
        self::assertContains(
            $root . '/src/Plugin/OnePieceCardGame/Service/CardImport/OnePieceCardImporterFields.php',
            $importers,
        );
    }

    /** @return array{insertions: int, updates: int, deletions: int} */
    private function flushes(): array
    {
        return $this->flushed;
    }

    /**
     * @param array<mixed>|null $document
     */
    private function import(
        ?array $document = null,
        ?OnePieceCardImportOptions $options = null,
    ): OnePieceCardImportReport {
        return $this->importer->import(
            $this->game(),
            $document ?? self::document(),
            $options ?? new OnePieceCardImportOptions(),
        );
    }

    private function game(): Game
    {
        $game = $this->entityManager->find(Game::class, $this->gameId);
        \assert($game instanceof Game);

        return $game;
    }

    private function card(string $number): CardOnePiece
    {
        $card = $this->entityManager->getRepository(CardOnePiece::class)
            ->findOneBy(['game' => $this->game(), 'cardNumber' => $number]);
        self::assertInstanceOf(CardOnePiece::class, $card, "{$number} is in the database.");

        return $card;
    }

    private function rows(string $table): int
    {
        $sql = $table === 'card_one_piece'
            ? 'SELECT COUNT(*) FROM card_one_piece t JOIN card c ON c.id = t.id WHERE c.game_id = ?'
            : 'SELECT COUNT(*) FROM card_set WHERE game_id = ?';

        return (int) $this->entityManager->getConnection()->fetchOne($sql, [$this->gameId]);
    }

    /**
     * @param array<string, mixed> $expected a card of the fixture
     */
    private function assertCardMatches(array $expected, CardOnePiece $card): void
    {
        $number = $expected['number'];
        $base = array_values(array_filter($expected['printings'], static fn (array $p): bool => $p['base']))[0];
        $actual = [
            'number' => $card->getCardNumber(),
            'set' => $card->getCardSet()?->getOriginId(),
            'name' => $card->getName(),
            'category' => $card->getCategory()?->value,
            'colors' => array_map(static fn (OnePieceColor $c): string => $c->value, $card->getColors()),
            'types' => $card->getTypes(),
            'attributes' => array_map(static fn (OnePieceAttribute $a): string => $a->value, $card->getAttributes()),
            'power' => $card->getPower(),
            'cost' => $card->getCost(),
            'life' => $card->getLife(),
            'counter' => $card->getCounter(),
            'text' => $card->getText(),
            'triggerText' => $card->getTriggerText(),
            'block' => $card->getBlock(),
            'keywords' => $card->getKeywords(),
            'rarity' => $card->getRarity(),
            'image' => $card->getImgUrl(),
        ];
        $wanted = array_intersect_key($expected, $actual);
        $wanted['keywords'] = array_map(static fn (array $k): string => $k['id'], $expected['keywords']);
        $wanted['rarity'] = $base['rarity'];
        $wanted['image'] = $base['image'];
        ksort($wanted);
        ksort($actual);

        self::assertSame($wanted, $actual, "{$number}, field by field.");
        self::assertSame($number, $card->getOriginId());
        self::assertSame($this->gameId, $card->getGame()?->getId());
    }

    /** @return array<string, mixed> */
    private static function document(): array
    {
        $document = json_decode((string) file_get_contents(self::FIXTURE), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($document));

        return $document;
    }
}
