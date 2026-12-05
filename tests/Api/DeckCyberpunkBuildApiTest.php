<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Repository\UserRepository;
use App\Tests\Plugin\CyberpunkTCG\Deck\TrackedCorpus;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The API of the Cyberpunk deck builder (cyberpunk E4/4.2), route by route and refusal by refusal: the full state
 * with its `ETag` on every read and write, `404` for a deck of another game, `401` without an account, the mutator's
 * `403` and `422`, `409` with the state on a stale `If-Match`, a replayed `Idempotency-Key`, the import reviewed then
 * applied.
 *
 * Everything is written inside one transaction on the corpus `make db-test` loads, rolled back after each test.
 */
final class DeckCyberpunkBuildApiTest extends WebTestCase
{
    private const string UNIT = 'Corpo Security';

    private const string LEGEND = 'Padre: Man of the Cross';

    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    private User $player;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $this->player = $this->account('player');
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_the_state_is_read_without_an_account_with_its_etag(): void
    {
        $deck = $this->deck();

        $body = $this->call('GET', $deck);

        self::assertResponseIsSuccessful();
        self::assertTrue($body['success']);
        self::assertSame($deck, $body['data']['deck']['id']);
        self::assertSame(['legends', 'main', 'sideboard'], array_keys($body['data']['sections']));
        self::assertSame($body['data']['etag'], $this->client->getResponse()->headers->get('ETag'));
        self::assertSame(1, $body['meta']['revision']);
    }

    public function test_a_deck_of_another_game_or_no_deck_answers_404_on_every_route(): void
    {
        $other = (new Game())->setName('Autre jeu')->setSlug('cyberpunk_e4_4_2_other');
        $this->entityManager()->persist($other);
        $this->entityManager()->flush();
        $this->client->loginUser($this->player);

        foreach ([$this->deck(game: $other), 999999999] as $id) {
            foreach ([
                ['GET', '', null], ['GET', '/catalog', null], ['PATCH', '', ['name' => 'x']], ['DELETE', '', null],
                ['POST', '/cards', ['cardId' => 1, 'section' => 'main', 'delta' => 1]], ['POST', '/clear', null],
                ['POST', '/import', ['text' => 'x']], ['POST', '/import', ['text' => 'x', 'dryRun' => false]],
            ] as [$method, $path, $payload]) {
                $body = $this->call($method, $id, $path, $payload);
                self::assertResponseStatusCodeSame(404, $method . ' ' . $path);
                self::assertSame('UNKNOWN_DECK', $body['error']['code']);
            }
        }
    }

    public function test_cards_adds_removes_and_sets_a_quantity_each_answering_the_state(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);
        $unit = $this->card(self::UNIT);

        $body = $this->call('POST', $deck, '/cards', ['cardId' => $unit, 'section' => 'main', 'delta' => 3]);
        self::assertResponseIsSuccessful();
        self::assertSame([self::UNIT => 3], $this->main($body));
        self::assertSame(2, $body['meta']['revision']);
        self::assertSame($body['data']['etag'], $this->client->getResponse()->headers->get('ETag'));

        $body = $this->call('POST', $deck, '/cards', ['cardId' => $unit, 'section' => 'main', 'delta' => -1]);
        self::assertSame([self::UNIT => 2], $this->main($body));

        $body = $this->call('POST', $deck, '/cards', ['cardId' => $unit, 'section' => 'main', 'quantity' => 4]);
        self::assertSame([self::UNIT => 4], $this->main($body));
        self::assertSame('fail', $body['data']['status']);

        $body = $this->call('POST', $deck, '/cards', ['cardId' => $unit, 'section' => 'main', 'quantity' => 0]);
        self::assertSame([], $this->main($body));

        $body = $this->call('POST', $deck, '/cards', [
            'cardId' => $this->card(self::LEGEND), 'section' => 'legends', 'delta' => 1,
        ]);
        self::assertSame(1, $body['data']['sections']['legends']['count']);
    }

    public function test_a_refusal_of_the_mutator_is_its_code_its_status_and_its_rule(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);
        $unit = $this->card(self::UNIT);
        $legend = $this->card(self::LEGEND);

        foreach ([
            [['cardId' => $legend, 'section' => 'main', 'delta' => 1], 'LEGEND_OUTSIDE_LEGENDS', '7.3'],
            [['cardId' => $unit, 'section' => 'legends', 'delta' => 1], 'NOT_A_LEGEND', '7.3'],
            [['cardId' => 999999999, 'section' => 'main', 'delta' => 1], 'UNKNOWN_CARD', null],
            [['cardId' => $unit, 'section' => 'main', 'quantity' => -1], 'INVALID_QUANTITY', null],
            [['cardId' => $unit, 'section' => 'main', 'delta' => 0], 'INVALID_QUANTITY', null],
        ] as [$payload, $code, $rule]) {
            $body = $this->call('POST', $deck, '/cards', $payload);
            self::assertResponseStatusCodeSame(422, $code);
            self::assertFalse($body['success']);
            self::assertSame($code, $body['error']['code']);
            self::assertSame($rule, $body['error']['rule'] ?? null, $code);
        }

        foreach ([
            [['cardId' => $unit, 'section' => 'main'], 'MALFORMED_BODY'],
            [['cardId' => $unit, 'section' => 'main', 'delta' => 1, 'quantity' => 1], 'MALFORMED_BODY'],
            [['cardId' => $unit, 'section' => 'deck', 'delta' => 1], 'UNKNOWN_SECTION'],
        ] as [$payload, $code]) {
            $body = $this->call('POST', $deck, '/cards', $payload);
            self::assertResponseStatusCodeSame(400, $code);
            self::assertSame($code, $body['error']['code']);
        }

        self::assertSame(1, $this->call('GET', $deck)['meta']['revision'], 'A refused write leaves nothing behind.');
    }

    public function test_a_write_needs_an_account_and_a_deck_the_player_may_write(): void
    {
        $payload = ['cardId' => $this->card(self::UNIT), 'section' => 'main', 'delta' => 1];

        $body = $this->call('POST', $this->deck(), '/cards', $payload);
        self::assertResponseStatusCodeSame(401);
        self::assertSame('NOT_AUTHENTICATED', $body['error']['code']);

        $this->client->loginUser($this->player);
        $refused = [[$this->deck(imported: true), 'IMPORTED_DECK'], [$this->deck(owner: 'admin'), 'NOT_YOURS']];
        foreach ($refused as [$id, $code]) {
            foreach ([['POST', '/cards', $payload], ['PATCH', '', ['name' => 'x']], ['POST', '/clear', null],
                ['DELETE', '', null], ['POST', '/import', ['text' => 'x', 'dryRun' => false, 'mode' => 'replace']],
            ] as [$method, $path, $sent]) {
                $body = $this->call($method, $id, $path, $sent);
                self::assertResponseStatusCodeSame(403, $method . ' ' . $path);
                self::assertSame($code, $body['error']['code']);
            }
        }
    }

    public function test_a_stale_if_match_answers_409_with_the_current_state(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);
        $first = $this->call('GET', $deck)['data']['etag'];
        $payload = ['cardId' => $this->card(self::UNIT), 'section' => 'main', 'delta' => 1];

        $body = $this->call('POST', $deck, '/cards', $payload, ['HTTP_IF_MATCH' => $first]);
        self::assertResponseIsSuccessful();
        $second = $body['data']['etag'];
        self::assertNotSame($first, $second);

        $body = $this->call('POST', $deck, '/cards', $payload, ['HTTP_IF_MATCH' => $first]);
        self::assertResponseStatusCodeSame(409);
        self::assertFalse($body['success']);
        self::assertSame('STALE_VERSION', $body['error']['code']);
        self::assertSame($second, $body['data']['etag']);
        self::assertSame([self::UNIT => 1], $this->main($body), 'The stale write wrote nothing.');

        $this->call('POST', $deck, '/cards', $payload, ['HTTP_IF_MATCH' => 'W/' . $second]);
        self::assertResponseIsSuccessful();
        $body = $this->call('PATCH', $deck, '', ['name' => 'renamed'], ['HTTP_IF_MATCH' => '*']);
        self::assertResponseIsSuccessful();
        self::assertSame('renamed', $body['data']['deck']['name']);
    }

    public function test_an_idempotency_key_replays_the_first_answer(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);
        $payload = ['cardId' => $this->card(self::UNIT), 'section' => 'main', 'delta' => 1];
        $key = ['HTTP_IDEMPOTENCY_KEY' => bin2hex(random_bytes(8))];

        $first = $this->call('POST', $deck, '/cards', $payload, $key);
        $second = $this->call('POST', $deck, '/cards', $payload, $key);

        self::assertResponseIsSuccessful();
        self::assertSame($first, $second);
        self::assertSame($first['data']['etag'], $this->client->getResponse()->headers->get('ETag'));
        self::assertSame([self::UNIT => 1], $this->main($this->call('GET', $deck)), 'A double send adds one card.');
    }

    public function test_clear_takes_a_section_or_the_whole_deck(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);
        $this->call('POST', $deck, '/cards', ['cardId' => $this->card(self::UNIT), 'section' => 'main', 'delta' => 2]);
        $this->call('POST', $deck, '/cards', [
            'cardId' => $this->card(self::LEGEND), 'section' => 'legends', 'delta' => 1,
        ]);

        $body = $this->call('POST', $deck, '/clear', ['section' => 'main']);
        self::assertResponseIsSuccessful();
        self::assertSame([], $this->main($body));
        self::assertSame(1, $body['data']['sections']['legends']['count']);

        $body = $this->call('POST', $deck, '/clear');
        self::assertSame(0, $body['data']['sections']['legends']['count']);

        $body = $this->call('POST', $deck, '/clear', ['section' => 'don']);
        self::assertResponseStatusCodeSame(400);
        self::assertSame('UNKNOWN_SECTION', $body['error']['code']);
    }

    public function test_rename_and_delete(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);

        $body = $this->call('PATCH', $deck, '', ['name' => '  Night City  ']);
        self::assertResponseIsSuccessful();
        self::assertSame('Night City', $body['data']['deck']['name']);

        $body = $this->call('PATCH', $deck, '', ['name' => '   ']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('INVALID_NAME', $body['error']['code']);
        $this->call('PATCH', $deck, '', []);
        self::assertResponseStatusCodeSame(400);

        $body = $this->call('DELETE', $deck);
        self::assertResponseIsSuccessful();
        self::assertTrue($body['data']['deleted']);
        self::assertStringEndsWith('/decks', $body['data']['redirect']);
        $this->call('GET', $deck);
        self::assertResponseStatusCodeSame(404);
    }

    public function test_the_catalog_is_the_page_for_this_deck(): void
    {
        $deck = $this->deck();

        $body = $this->call('GET', $deck, '/catalog?page=1');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $body['data']['page']);
        self::assertGreaterThan(0, $body['data']['total']);
        self::assertNotEmpty($body['data']['entries']);
        self::assertArrayHasKey('ramLimits', $body['data']);
        self::assertSame(1, $body['meta']['revision']);
    }

    public function test_the_import_is_reviewed_then_applied_in_the_mode_named(): void
    {
        $deck = $this->deck();
        $list = (new TrackedCorpus())->referenceDeck();

        $body = $this->call('POST', $deck, '/import', ['text' => $list]);
        self::assertResponseIsSuccessful();
        self::assertFalse($body['data']['applied']);
        self::assertTrue($body['data']['review']['ok']);
        self::assertSame(1, $this->call('GET', $deck)['meta']['revision'], 'A review writes nothing.');

        $this->call('POST', $deck, '/import', ['text' => $list, 'dryRun' => false, 'mode' => 'replace']);
        self::assertResponseStatusCodeSame(401);

        $this->client->loginUser($this->player);
        $body = $this->call('POST', $deck, '/import', ['text' => $list, 'dryRun' => false]);
        self::assertResponseStatusCodeSame(400);
        self::assertSame('UNKNOWN_MODE', $body['error']['code']);

        $body = $this->call('POST', $deck, '/import', ['text' => $list, 'dryRun' => false, 'mode' => 'replace']);
        self::assertResponseIsSuccessful();
        self::assertSame(3, $body['data']['sections']['legends']['count']);
        self::assertSame(40, $body['data']['sections']['main']['count']);

        $body = $this->call('POST', $deck, '/import', [
            'text' => "// Units (1)\n1 No Such Card Anywhere\n", 'dryRun' => false, 'mode' => 'merge',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('LIST_NOT_APPLICABLE', $body['error']['code']);
        self::assertFalse($body['data']['review']['ok']);
        self::assertSame(40, $this->call('GET', $deck)['data']['sections']['main']['count'], 'Nothing was written.');

        $this->call('POST', $deck, '/import', ['text' => 42]);
        self::assertResponseStatusCodeSame(400);
    }

    /**
     * @param array<string, mixed>|null $payload
     * @param array<string, string>     $headers
     *
     * @return array<string, mixed>
     */
    private function call(
        string $method,
        int $deck,
        string $path = '',
        ?array $payload = null,
        array $headers = [],
    ): array {
        $this->client->request(
            $method,
            sprintf('/api/cyberpunk/decks/%d%s', $deck, $path),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'] + $headers,
            $payload === null ? null : json_encode($payload, \JSON_THROW_ON_ERROR),
        );
        $response = $this->client->getResponse();
        self::assertSame('application/json', $response->headers->get('Content-Type'));
        $body = json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($body));

        return $body;
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, int> card name => quantity, the main deck
     */
    private function main(array $body): array
    {
        $quantities = [];
        foreach ($body['data']['sections']['main']['groups'] as $group) {
            foreach ($group['lines'] as $line) {
                $quantities[$line['name']] = $line['quantity'];
            }
        }

        return $quantities;
    }

    private function card(string $name): int
    {
        $card = $this->entityManager()->getRepository(CardCyberpunk::class)->findOneBy([
            'game' => $this->game,
            'name' => $name,
            'defaultPrinting' => true,
        ]);
        self::assertInstanceOf(CardCyberpunk::class, $card, $name);

        return (int) $card->getId();
    }

    private function deck(bool $imported = false, ?Game $game = null, string $owner = 'player'): int
    {
        $entityManager = $this->entityManager();
        $deck = (new Deck())->setName('E4 4.2 deck')->setImported($imported)
            ->setGame($entityManager->find(Game::class, ($game ?? $this->game)->getId()))
            ->setOwner($entityManager->find(User::class, $this->account($owner)->getId()));
        $entityManager->persist($deck);
        $entityManager->flush();

        return (int) $deck->getId();
    }

    private function account(string $username): User
    {
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $user = $users->findOneBy(['username' => $username]);
        if ($user === null) {
            self::markTestSkipped('Fixtures absentes — lancer `make db-test`.');
        }

        return $user;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
