<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck;

use App\Core\Card\Entity\CardLegality;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Deck\Service\DeckLegalityService;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePiecePrintings;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckLegality;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterSets;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterValidator;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportOptions;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The One Piece legality on the test database (one-piece E2/3.1): the container hands it to a One Piece deck through
 * `DeckLegalityService`, and the printings lookup reads every printing of a number, filtered by game — the fixture of
 * the corpus (six cards, ten printings) imported twice, into two games, inside a transaction rolled back.
 */
final class OnePieceDeckLegalityKernelTest extends KernelTestCase
{
    private const FIXTURE = __DIR__ . '/../Fixtures/cards.normalized.sample.json';

    private EntityManagerInterface $entityManager;

    private Game $game;

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();

        $importer = new OnePieceCardImporter(
            $entityManager,
            new OnePieceCardImporterValidator(),
            new OnePieceCardImporterSets($entityManager),
        );
        $this->game = $this->newGame(OnePieceGame::SLUG);
        $importer->import($this->game, self::fixture(), new OnePieceCardImportOptions());
        $other = $this->newGame('one_piece_legality_other_test');
        $importer->import($other, self::fixture(), new OnePieceCardImportOptions());
        $this->entityManager->clear();
        $game = $this->entityManager->find(Game::class, $this->game->getId());
        \assert($game instanceof Game);
        $this->game = $game;
    }

    protected function tearDown(): void
    {
        $connection = $this->entityManager->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_the_service_resolves_the_one_piece_legality_for_a_one_piece_game(): void
    {
        $service = static::getContainer()->get(DeckLegalityService::class);
        \assert($service instanceof DeckLegalityService);

        self::assertInstanceOf(OnePieceDeckLegality::class, $service->provider($this->game));
    }

    public function test_the_lookup_reads_every_printing_of_a_number_in_this_game_only(): void
    {
        $printings = new OnePiecePrintings($this->entityManager);
        $found = $printings->ofNumbers($this->game, ['OP16-034', 'OP16-051']);

        self::assertSame(
            ['OP16-034', 'OP16-034_p1', 'OP16-051'],
            array_map(static fn (CardOnePiece $card): string => (string) $card->getOriginId(), $found),
        );
        foreach ($found as $card) {
            self::assertSame($this->game->getId(), $card->getGame()?->getId());
        }
        self::assertSame([], $printings->ofNumbers($this->game, []));
    }

    /** A ban written on the parallel printing catches a deck holding only the base printing (ADR 0191). */
    public function test_a_ban_on_the_parallel_printing_catches_the_base_printing(): void
    {
        $base = $this->printing('OP16-034');
        $legality = (new CardLegality())->setCard($this->printing('OP16-034_p1'))->setGame($this->game)
            ->setFormat('essai')->setBanned(true);
        $this->entityManager->persist($legality);
        $this->entityManager->flush();

        $deck = (new Deck())->setName('Essai')->setGame($this->game);
        $sections = [
            'leader' => [(new DeckCard())->setCard($this->printing('OP16-022'))->setQuantity(1)],
            'main' => [(new DeckCard())->setCard($base)->setQuantity(4)],
        ];
        $service = static::getContainer()->get(DeckLegalityService::class);
        \assert($service instanceof DeckLegalityService);
        $checks = $service->provider($this->game)?->checks($deck, $sections, 'essai') ?? [];
        $format = array_values(array_filter(
            $checks,
            static fn (LegalityCheck $check): bool => $check->subject === 'formatLegality',
        ));

        self::assertCount(1, $format);
        self::assertStringContainsString('Format essai : OP16-034 bannie', $format[0]->label);
        self::assertSame([(int) $base->getId()], $format[0]->cardIds);
    }

    private function printing(string $originId): CardOnePiece
    {
        $card = $this->entityManager->getRepository(CardOnePiece::class)
            ->findOneBy(['game' => $this->game, 'originId' => $originId]);
        \assert($card instanceof CardOnePiece);

        return $card;
    }

    private function newGame(string $slug): Game
    {
        $game = (new Game())->setName('One Piece Card Game (' . $slug . ')')->setSlug($slug);
        $this->entityManager->persist($game);
        $this->entityManager->flush();

        return $game;
    }

    /**
     * @return array<string, mixed>
     */
    private static function fixture(): array
    {
        $document = json_decode((string) file_get_contents(self::FIXTURE), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($document));

        return $document;
    }
}
