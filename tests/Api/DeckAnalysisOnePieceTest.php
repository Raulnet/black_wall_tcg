<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Card\Entity\Card;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Service\DeckAnalyseService;
use App\Core\Game\Entity\Game;
use App\Tests\Controller\CardListOnePieceFixture;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * `/api/decks/{id}/analysis` for a One Piece deck (one-piece E3/4.1, ADR 0204): its game knows how to analyse a deck
 * since E3/3.1, and the response still answers `UNSUPPORTED_GAME` in a 404 — it serialises Riftbound's named
 * columns, and would hand back a list of KPI at `null`. The `POST` refuses before computing, so nothing is stored.
 *
 * The game, its cards and the deck live in the rolled-back transaction of {@see CardListOnePieceFixture}.
 */
final class DeckAnalysisOnePieceTest extends WebTestCase
{
    use CardListOnePieceFixture;

    private Game $game;

    protected function setUp(): void
    {
        $this->startOnePiece();
        $this->game = $this->onePieceGame();
    }

    protected function tearDown(): void
    {
        $this->rollBackOnePiece();

        parent::tearDown();
    }

    public function test_the_analysis_of_an_analysed_one_piece_deck_is_an_unsupported_game(): void
    {
        $deck = $this->deck();
        $service = static::getContainer()->get(DeckAnalyseService::class);
        \assert($service instanceof DeckAnalyseService);
        $service->analyse($deck);

        $this->client->request('GET', sprintf('/api/decks/%d/analysis', $deck->getId()));

        self::assertResponseStatusCodeSame(404);
        $body = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertFalse($body['success']);
        self::assertSame('UNSUPPORTED_GAME', $body['error']['code']);
        self::assertStringContainsString('one_piece', $body['error']['message']);
    }

    public function test_a_run_is_refused_before_anything_is_computed_or_stored(): void
    {
        $deck = $this->deck();

        $this->client->request('POST', sprintf('/api/decks/%d/analysis', $deck->getId()), content: '{}');

        self::assertResponseStatusCodeSame(404);
        $body = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertSame('UNSUPPORTED_GAME', $body['error']['code']);
        self::assertCount(0, $this->entityManager()->getRepository(DeckAnalyse::class)->findBy(['deck' => $deck]));
    }

    private function deck(): Deck
    {
        $entityManager = $this->entityManager();
        $deck = (new Deck())->setName('E3 4.1 One Piece deck')->setImported(true)
            ->setGame($entityManager->find(Game::class, $this->game->getId()));
        $lines = [['leader', 'OP16-001', 1]];
        for ($i = 1; $i <= 13; ++$i) {
            $lines[] = ['main', sprintf('OP99-%03d', $i), $i === 13 ? 2 : 4];
        }
        foreach ($lines as [$section, $number, $quantity]) {
            $card = $entityManager->find(Card::class, $this->onePieceCardId($this->game, $number));
            self::assertNotNull($card);
            $line = (new DeckCard())->setCard($card)->setSection($section)->setQuantity($quantity);
            $deck->addDeckCard($line);
            $entityManager->persist($line);
        }
        $entityManager->persist($deck);
        $entityManager->flush();

        return $deck;
    }
}
