<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Card\Entity\Card;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Repository\UserRepository;
use App\Tests\Controller\CardListOnePieceFixture;
use App\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * `/api/onepiece/decks/{id}/analysis` — what the One Piece deck builder receives of the deck's analysis (one-piece
 * E2/5.4): the stored analysis read without computing anything, situated in the tracked baseline as a rank and its
 * denominator, said stale by the server after a mutation, re-run on demand, and a refused deck shown as refused.
 *
 * Everything lives in the rolled-back transaction of {@see CardListOnePieceFixture}: the Leader OP16-001 (Life 5) and
 * forty black Characters of OP-99.
 */
final class DeckOnePieceAnalysisApiTest extends WebTestCase
{
    use CardListOnePieceFixture;

    private Game $game;

    private User $player;

    protected function setUp(): void
    {
        $this->startOnePiece();
        $this->game = $this->onePieceGame();
        $this->player = $this->account();
    }

    protected function tearDown(): void
    {
        $this->rollBackOnePiece();

        parent::tearDown();
    }

    public function test_a_deck_never_analysed_says_so_and_nothing_is_computed_by_reading(): void
    {
        $deck = $this->deck();

        $body = $this->call('GET', $deck);

        self::assertResponseIsSuccessful();
        self::assertSame('never', $body['data']['status']);
        self::assertNull($body['data']['analysis']);
        self::assertSame([], $body['data']['families']);
        self::assertSame(1, $body['data']['revision']);
        self::assertSame(0, $this->stored($deck));
    }

    public function test_a_run_needs_an_account_then_stores_one_analysis_situated_in_the_baseline(): void
    {
        $deck = $this->deck();

        $this->call('POST', $deck, ['revision' => 1]);
        self::assertResponseStatusCodeSame(401);
        self::assertSame(0, $this->stored($deck));

        $this->client->loginUser($this->player);
        $body = $this->call('POST', $deck, ['revision' => 1]);

        self::assertResponseIsSuccessful();
        $data = $body['data'];
        self::assertSame('analysed', $data['status']);
        self::assertFalse($data['analysis']['stale']);
        self::assertSame(1, $data['analysis']['analysedRevision']);
        self::assertSame('1.3', $data['analysis']['algorithmVersion']);
        self::assertSame(6, $data['baseline']['deckCount']);
        self::assertSame('Draw', $data['families'][0]['label']);
        self::assertSame('opening_hand', $data['families'][0]['kpis'][0]['id']);

        $field = $this->field($data, 'opening_hand');
        self::assertSame(
            ['path', 'value', 'atOrBelow', 'of', 'undefined', 'outsideRange', 'min', 'median', 'max'],
            array_keys($field),
            'a rank and its denominator, never a share',
        );
        self::assertLessThanOrEqual($field['of'], $field['atOrBelow']);

        $this->call('POST', $deck, ['revision' => 1]);
        self::assertSame(1, $this->stored($deck), 'a re-run replaces, it does not append');
    }

    public function test_every_payload_of_the_analysis_is_shown_once(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);

        $data = $this->call('POST', $deck)['data'];

        $shown = array_merge(...array_map(
            static fn (array $family): array => array_column($family['kpis'], 'id'),
            $data['families'],
        ));
        $analysis = $this->entityManager()->getRepository(DeckAnalyse::class)->findOneBy(['deck' => $deck]);
        self::assertNotNull($analysis);
        $payloads = array_keys($analysis->getPayloads());
        sort($shown);
        sort($payloads);
        self::assertSame($payloads, $shown);
        self::assertCount(24, $shown);
    }

    public function test_a_mutation_makes_the_stored_analysis_stale_and_an_outdated_run_is_a_409(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);
        $this->call('POST', $deck);

        $this->client->request(
            'PUT',
            sprintf('/api/onepiece/decks/%d/cards/OP99-020', $deck),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            '{"quantity":1}',
        );
        self::assertResponseIsSuccessful();
        $body = $this->call('GET', $deck);

        self::assertSame('analysed', $body['data']['status']);
        self::assertTrue($body['data']['analysis']['stale']);
        self::assertSame(['deck'], $body['data']['analysis']['staleBecause']);
        self::assertSame(2, $body['data']['revision']);
        self::assertNotSame([], $body['data']['families'], 'outdated numbers stay shown, marked as such');

        $refused = $this->call('POST', $deck, ['revision' => 1]);
        self::assertResponseStatusCodeSame(409);
        self::assertSame('STALE_REVISION', $refused['error']['code']);

        $fresh = $this->call('POST', $deck, ['revision' => 2]);
        self::assertFalse($fresh['data']['analysis']['stale']);
        self::assertSame(2, $fresh['data']['analysis']['analysedRevision']);
    }

    public function test_a_deck_the_analysis_refuses_shows_the_refusal_and_its_reason_never_numbers(): void
    {
        $deck = $this->deck(withLeader: false);

        $read = $this->call('GET', $deck);
        self::assertSame('refused', $read['data']['status']);
        self::assertSame('no_leader', $read['data']['refusal']['code']);
        self::assertStringContainsString('5.1.2', $read['data']['refusal']['message']);
        self::assertSame([], $read['data']['families']);

        $this->client->loginUser($this->player);
        $run = $this->call('POST', $deck);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('ANALYSIS_REFUSED', $run['error']['code']);
        self::assertSame('refused', $run['data']['status']);
        self::assertSame(0, $this->stored($deck));
    }

    public function test_a_deck_of_another_game_answers_404(): void
    {
        $other = (new Game())->setName('Autre jeu')->setSlug('e2_5_4_other_game');
        $this->entityManager()->persist($other);
        $this->entityManager()->flush();
        $deck = (new Deck())->setName('E2 5.4 other')->setGame($other);
        $this->entityManager()->persist($deck);
        $this->entityManager()->flush();

        $body = $this->call('GET', (int) $deck->getId());

        self::assertResponseStatusCodeSame(404);
        self::assertSame('UNKNOWN_DECK', $body['error']['code']);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function field(array $data, string $kpi): array
    {
        foreach ($data['families'] as $family) {
            foreach ($family['kpis'] as $entry) {
                if ($entry['id'] === $kpi && $entry['fields'] !== []) {
                    return $entry['fields'][0];
                }
            }
        }
        self::fail(sprintf('No situated field for %s.', $kpi));
    }

    /**
     * @param array<string, mixed>|null $payload
     *
     * @return array<string, mixed>
     */
    private function call(string $method, int $deck, ?array $payload = null): array
    {
        $this->client->request(
            $method,
            sprintf('/api/onepiece/decks/%d/analysis', $deck),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            $payload === null ? null : json_encode($payload, \JSON_THROW_ON_ERROR),
        );
        $body = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($body));

        return $body;
    }

    private function stored(int $deck): int
    {
        return \count($this->entityManager()->getRepository(DeckAnalyse::class)->findBy(['deck' => $deck]));
    }

    private function deck(bool $withLeader = true): int
    {
        $entityManager = $this->entityManager();
        $deck = (new Deck())->setName('E2 5.4 deck')
            ->setGame($entityManager->find(Game::class, $this->game->getId()))
            ->setOwner($entityManager->find(User::class, $this->player->getId()));
        $lines = $withLeader ? [['leader', 'OP16-001', 1]] : [];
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

        return (int) $deck->getId();
    }

    private function account(): User
    {
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $user = $users->findOneBy(['username' => 'player']);
        if ($user === null) {
            self::markTestSkipped('Fixtures absentes — lancer `make db-test`.');
        }

        return $user;
    }
}
