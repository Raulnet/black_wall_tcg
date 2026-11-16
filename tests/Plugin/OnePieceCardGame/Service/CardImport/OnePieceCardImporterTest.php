<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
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
 * `OnePieceCardImporter` on the test database (one-piece E1/3.1, 3.1.1): the six real cards of the 1.3 fixture, ten
 * printings, imported ONE ROW PER PRINTING, read back field by field, a base imported one row per number converging, re-imported without a single write, updated on one changed text, filtered by Set and by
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

    /** The ten printings of the six cards, in id order: one row each (3.1.1). */
    private const ALL = [
        'OP16-001', 'OP16-001_p1', 'OP16-019', 'OP16-021', 'OP16-021_p1',
        'OP16-022', 'OP16-022_p1', 'OP16-034', 'OP16-034_p1', 'OP16-051',
    ];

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
        self::assertSame([self::SET => ['created' => 10, 'updated' => 0, 'unchanged' => 0]], $report->bySet());
        self::assertSame(10, $report->written());

        $this->entityManager->clear();
        foreach (self::document()['cards'] as $expected) {
            foreach ($expected['printings'] as $printing) {
                $this->assertCardMatches($expected, $printing, $this->card($printing['id']));
            }
        }
        self::assertSame(10, $this->rows('card_one_piece'));
        self::assertSame(6, $this->numbers(), 'Ten rows, six card numbers.');
        $set = $this->card('OP16-001')->getCardSet();
        self::assertNotNull($set);
        self::assertSame(self::SET, $set->getOriginId());
        self::assertSame('BOOSTER -L\'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]', $set->getName(), 'The label, entire.');
        self::assertSame($this->gameId, $set->getGame()?->getId());
    }

    /** The closed vocabularies, the rarity and image of EACH printing, the keyword identifiers (no `value` kept). */
    public function test_the_columns_receive_the_enums_each_printing_rarity_and_the_keyword_identifiers(): void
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
            'The base row carries the base printing\'s image.',
        );
        self::assertSame('OP16-034', $luffy->getOriginId());
        self::assertFalse($luffy->isBanned());

        $parallel = $this->card('OP16-034_p1');
        self::assertSame('OP16-034', $parallel->getCardNumber(), 'The number is shared by the printings.');
        self::assertSame(
            'https://fr.onepiece-cardgame.com/images/cardlist/card/OP16-034_p1.webp?261016',
            $parallel->getImgUrl(),
        );
        self::assertSame($luffy->getText(), $parallel->getText(), 'The text is the card\'s (⚖️ E1-17).');
        self::assertSame(OnePieceCardLanguage::French, $parallel->getLanguage(), 'The language is the card\'s.');
    }

    /** 1.4 (ADR 0200): `language` is written from the corpus, and changing it is one update of that field alone. */
    public function test_the_language_is_written_and_a_changed_one_is_only_that_field(): void
    {
        $this->import();
        $document = self::document();
        $document['cards'][0]['language'] = 'en';
        $number = $document['cards'][0]['number'];
        \assert(\is_string($number));

        $report = $this->import($document);
        $this->entityManager->clear();

        self::assertSame(OnePieceCardLanguage::English, $this->card($number)->getLanguage());
        self::assertSame(['language'], $report->updated[$number] ?? null);
        self::assertSame([], $report->created);
    }

    /**
     * 1.6 (E4/1.1, ADR 0208): the English face is written on EVERY printing of its number, a rerun writes nothing, a
     * changed face is an update of those columns alone, and the report counts the numbers with and without one.
     */
    public function test_the_english_face_is_written_on_each_printing_and_idempotent(): void
    {
        $document = self::document();
        $document['cards'][0]['english'] = [
            'name' => 'Portgas.D.Ace',
            'types' => ['Whitebeard Pirates'],
            'text' => 'An English text.',
            'triggerText' => null,
        ];

        $report = $this->import($document);
        $this->entityManager->clear();

        foreach (['OP16-001', 'OP16-001_p1'] as $printing) {
            $card = $this->card($printing);
            self::assertSame(
                ['Portgas.D.Ace', ['Whitebeard Pirates'], 'An English text.', null],
                [$card->getEnglishName(), $card->getEnglishTypes(), $card->getEnglishText(),
                    $card->getEnglishTriggerText()],
                $printing,
            );
        }
        self::assertNull($this->card('OP16-019')->getEnglishName(), 'a null face is four null columns');
        self::assertSame(['OP16-001'], $report->withEnglishFace);
        self::assertCount(5, $report->withoutEnglishFace);

        self::assertSame([], $this->import($document)->updated, 'a rerun writes nothing');
        $document['cards'][0]['english']['text'] = 'A corrected text.';
        $report = $this->import($document);
        self::assertSame(['englishText'], $report->updated['OP16-001'] ?? null);
        self::assertSame(['englishText'], $report->updated['OP16-001_p1'] ?? null);
    }

    public function test_a_card_without_a_known_language_is_refused(): void
    {
        $document = self::document();
        $document['cards'][0]['language'] = 'ja';

        $report = $this->import($document);

        self::assertSame('language', $report->refusals[0]->field);
        self::assertSame('ja', $report->refusals[0]->value);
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
        self::assertCount(9, $report->unchanged);
        self::assertSame(1, $this->flushes()['updates']);
        $this->entityManager->clear();
        self::assertSame('Un texte corrigé par la source.', $this->card('OP16-019')->getText());
    }

    /** The filter covers PRINTINGS: a parallel listed in another Set is written with that Set, not with its card. */
    public function test_the_set_filter_takes_a_series_id_or_a_code(): void
    {
        $document = self::document();
        $document['sets'][] = [
            'seriesId' => '999999', 'code' => 'XX-99',
            'name' => 'BOOSTER -UN SET DE TEST- [XX-99]',
            'source' => 'fr',
        ];
        $document['cards'][2]['set'] = '999999';
        $document['cards'][2]['printings'][0]['set'] = '999999';
        $document['cards'][3]['printings'][1]['set'] = '999999';

        $byCode = $this->import($document, new OnePieceCardImportOptions(set: 'XX-99'));
        self::assertSame(['OP16-021', 'OP16-022_p1'], $byCode->created);
        self::assertSame(['999999'], $byCode->setsCreated);

        $bySeries = $this->import($document, new OnePieceCardImportOptions(set: self::SET));
        self::assertSame(
            ['OP16-001', 'OP16-001_p1', 'OP16-019', 'OP16-021_p1', 'OP16-022', 'OP16-034', 'OP16-034_p1', 'OP16-051'],
            $bySeries->created,
        );
        self::assertSame([self::SET], $bySeries->setsCreated);
        self::assertSame('BOOSTER -UN SET DE TEST- [XX-99]', $this->card('OP16-022_p1')->getCardSet()?->getName());
        self::assertSame(self::SET, $this->card('OP16-022')->getCardSet()?->getOriginId());

        $this->expectException(OnePieceCardImporterRefusedDocument::class);
        $this->import($document, new OnePieceCardImportOptions(set: 'OP-99'));
    }

    public function test_the_card_filter_imports_one_card_and_refuses_an_unknown_number(): void
    {
        $report = $this->import(null, new OnePieceCardImportOptions(card: 'OP16-034'));

        self::assertSame(['OP16-034', 'OP16-034_p1'], $report->created);
        self::assertSame(['OP16-034' => self::SET, 'OP16-034_p1' => self::SET], $report->setOf);
        self::assertSame(2, $this->rows('card_one_piece'));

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
        self::assertSame(['OP16-001' => ['name'], 'OP16-001_p1' => ['name']], $dry->updated);
        $this->entityManager->clear();
        self::assertSame('Portgas D. Ace', $this->card('OP16-001')->getName());
    }

    public function test_an_unknown_schema_version_is_refused_before_any_write(): void
    {
        $document = self::document();
        $document['version'] = '1.2';

        try {
            $this->import($document);
            self::fail('A 1.2 document, the previous version, must be refused.');
        } catch (OnePieceCardImporterRefusedDocument $refused) {
            self::assertStringContainsString('« 1.2 »', $refused->getMessage());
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
        $document['cards'][4]['printings'][1]['id'] = 'OP16-001_p1';

        $report = $this->import($document);

        self::assertSame(['OP16-021', 'OP16-021_p1'], $report->created);
        $refusals = array_map(
            static fn ($refusal): array => [$refusal->number, $refusal->field, $refusal->value],
            $report->refusals,
        );
        self::assertSame([
            ['OP16-001', 'printings.id', 'OP16-001_p1'],
            ['OP16-019', 'number', 'OP16-019'],
            ['OP16-019', 'number', 'OP16-019'],
            ['OP16-022', 'printings', '2'],
            ['OP16-034', 'printings.id', 'OP16-001_p1'],
            ['OP16-051', 'category', 'pirate'],
        ], $refusals, 'A printing id listed twice refuses both cards that carry it, whole.');
        self::assertSame(2, $this->rows('card_one_piece'));
    }

    public function test_a_card_gone_from_the_corpus_is_reported_and_kept(): void
    {
        $this->import();
        $document = self::document();
        array_splice($document['cards'], 2, 1);
        array_pop($document['cards'][0]['printings']);

        $report = $this->import($document);

        self::assertSame(['OP16-001_p1', 'OP16-021', 'OP16-021_p1'], $report->absent);
        self::assertCount(7, $report->unchanged);
        self::assertSame(10, $this->rows('card_one_piece'));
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

    public function test_a_mirrored_image_is_kept_and_set_by_printing(): void
    {
        $this->import();
        $local = '/images/game/one_piece/cards/OP16-001.webp';

        self::assertTrue($this->importer->setImageUrl($this->game(), 'OP16-001', $local));
        self::assertFalse($this->importer->setImageUrl($this->game(), 'OP16-001', $local), 'Already that value.');
        self::assertFalse($this->importer->setImageUrl($this->game(), 'OP16-999', $local), 'No such printing.');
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
        self::assertStringStartsWith('https://', (string) $this->card('OP16-001_p1')->getImgUrl(), 'Its own image.');
    }

    /**
     * A base imported one row per number (3.1, before ADR 0191) converges: its row's `originId` is the number, the id
     * of the base printing, so it is found again as the base's row; only the other printings are created.
     */
    public function test_a_base_imported_one_row_per_number_converges_without_a_duplicate(): void
    {
        $document = self::document();
        foreach ($document['cards'] as &$card) {
            $card['printings'] = array_values(array_filter($card['printings'], static fn (array $p): bool => $p['base']));
        }
        unset($card);
        $this->import($document);
        $this->entityManager->clear();

        $report = $this->import();

        self::assertSame(['OP16-001_p1', 'OP16-021_p1', 'OP16-022_p1', 'OP16-034_p1'], $report->created);
        self::assertSame(['OP16-001', 'OP16-019', 'OP16-021', 'OP16-022', 'OP16-034', 'OP16-051'], $report->unchanged);
        self::assertSame(10, $this->rows('card_one_piece'));
        self::assertSame(6, $this->numbers());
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
        self::assertSame(10, $this->rows('card_one_piece'));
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

    /** The row of a printing: the key is `Card::$originId` (3.1.1); a base printing's id is its card's number. */
    private function card(string $printing): CardOnePiece
    {
        $card = $this->entityManager->getRepository(CardOnePiece::class)
            ->findOneBy(['game' => $this->game(), 'originId' => $printing]);
        self::assertInstanceOf(CardOnePiece::class, $card, "{$printing} is in the database.");

        return $card;
    }

    private function numbers(): int
    {
        return (int) $this->entityManager->getConnection()->fetchOne(
            'SELECT COUNT(DISTINCT t.card_number) FROM card_one_piece t JOIN card c ON c.id = t.id WHERE c.game_id = ?',
            [$this->gameId],
        );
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
     * @param array<string, mixed> $printing one of its printings
     */
    private function assertCardMatches(array $expected, array $printing, CardOnePiece $card): void
    {
        $number = $printing['id'];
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
        $wanted['set'] = $printing['set'];
        $wanted['rarity'] = $printing['rarity'];
        $wanted['image'] = $printing['image'];
        ksort($wanted);
        ksort($actual);

        self::assertSame($wanted, $actual, "{$number}, field by field.");
        self::assertSame($printing['id'], $card->getOriginId());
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
