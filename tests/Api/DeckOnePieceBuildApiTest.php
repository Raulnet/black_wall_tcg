<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Repository\UserRepository;
use App\Tests\Controller\CardListOnePieceFixture;
use App\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The API of the One Piece deck builder (one-piece E2/4.2), endpoint by endpoint and refusal by refusal: every write
 * answers with the full state, validated against `DeckBuildState.schema.json`.
 *
 * Everything is written inside the transaction of {@see CardListOnePieceFixture} (the six cards of the 1.3 fixture,
 * forty black Characters of OP-99), rolled back after each test.
 */
final class DeckOnePieceBuildApiTest extends WebTestCase
{
    use CardListOnePieceFixture;

    private const SCHEMA = __DIR__ . '/../../src/Plugin/OnePieceCardGame/Resources/Schema/DeckBuildState.schema.json';

    private Game $game;

    private User $player;

    protected function setUp(): void
    {
        $this->startOnePiece();
        $this->game = $this->onePieceGame();
        $this->player = $this->account('player');
    }

    protected function tearDown(): void
    {
        $this->rollBackOnePiece();

        parent::tearDown();
    }

    public function test_the_state_is_read_without_an_account_and_follows_its_schema(): void
    {
        $deck = $this->deck();

        $body = $this->call('GET', $deck);

        self::assertResponseIsSuccessful();
        self::assertTrue($body['success']);
        self::assertSame(1, $body['meta']['revision']);
        self::assertSame($deck, $body['data']['deck']['id']);
        self::assertNull($body['data']['leader']);
        $this->assertState($body);
    }

    public function test_a_deck_of_another_game_or_no_deck_answers_404(): void
    {
        $other = (new Game())->setName('Autre jeu')->setSlug('e2_4_2_other_game');
        $entityManager = $this->entityManager();
        $entityManager->persist($other);
        $entityManager->flush();
        $this->client->loginUser($this->player);

        foreach ([$this->deck(false, $other), 999999999] as $id) {
            $body = $this->call('GET', $id);
            self::assertResponseStatusCodeSame(404);
            self::assertSame('UNKNOWN_DECK', $body['error']['code']);
            $this->call('PUT', $id, '/cards/OP16-019', ['quantity' => 1]);
            self::assertResponseStatusCodeSame(404);
        }
    }

    public function test_each_write_answers_with_the_full_state(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);

        $body = $this->call('PUT', $deck, '/cards/OP16-034', ['quantity' => 4]);
        self::assertResponseIsSuccessful();
        $this->assertState($body);
        self::assertSame(2, $body['meta']['revision']);
        self::assertSame(['OP16-034' => 4], $this->quantities($body));

        $body = $this->call('PUT', $deck, '/leader', ['number' => 'OP16-022']);
        $this->assertState($body);
        self::assertSame('OP16-022', $body['data']['leader']['number']);

        $body = $this->call('DELETE', $deck, '/leader');
        $this->assertState($body);
        self::assertNull($body['data']['leader']);
        self::assertSame(['OP16-034' => 4], $this->quantities($body), 'Removing the Leader removes no card.');

        $body = $this->call('PUT', $deck, '/cards/OP16-034', ['quantity' => 0]);
        self::assertSame([], $this->quantities($body));
        self::assertSame(5, $body['meta']['revision']);
    }

    public function test_clear_takes_a_section_or_the_whole_deck(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);
        $this->call('PUT', $deck, '/leader', ['number' => 'OP16-001']);
        $this->call('PUT', $deck, '/cards/OP16-019', ['quantity' => 2]);

        $body = $this->call('POST', $deck, '/clear', ['section' => 'main']);
        self::assertResponseIsSuccessful();
        self::assertSame([], $this->quantities($body));
        self::assertSame('OP16-001', $body['data']['leader']['number']);

        $body = $this->call('POST', $deck, '/clear');
        $this->assertState($body);
        self::assertNull($body['data']['leader']);

        $body = $this->call('POST', $deck, '/clear', ['section' => 'don']);
        self::assertResponseStatusCodeSame(400);
        self::assertSame('UNKNOWN_SECTION', $body['error']['code']);
    }

    public function test_a_refusal_of_the_mutator_is_its_code_its_status_and_its_rule(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);

        $refusals = [
            ['PUT', '/cards/OP16-001', ['quantity' => 1], 'LEADER_BY_QUANTITY', '5.1.2'],
            ['PUT', '/leader', ['number' => 'OP16-034'], 'NOT_A_LEADER', '2.2.3'],
            ['PUT', '/cards/OP16-019', ['quantity' => -1], 'NEGATIVE_QUANTITY', null],
            ['PUT', '/cards/OP77-777', ['quantity' => 1], 'UNKNOWN_CARD', null],
        ];
        foreach ($refusals as [$method, $path, $payload, $code, $rule]) {
            $body = $this->call($method, $deck, $path, $payload);
            self::assertResponseStatusCodeSame(422, $code);
            self::assertFalse($body['success']);
            self::assertSame($code, $body['error']['code']);
            self::assertSame($rule, $body['error']['rule'] ?? null, $code);
        }

        foreach ([['PUT', '/cards/OP16-019', ['qty' => 1]], ['PUT', '/leader', []]] as [$method, $path, $payload]) {
            $body = $this->call($method, $deck, $path, $payload);
            self::assertResponseStatusCodeSame(400);
            self::assertSame('MALFORMED_BODY', $body['error']['code']);
        }

        self::assertSame(1, $this->call('GET', $deck)['meta']['revision'], 'A refused write leaves nothing behind.');
    }

    public function test_who_writes_401_without_an_account_403_on_an_imported_or_another_players_deck(): void
    {
        $deck = $this->deck();
        $this->call('PUT', $deck, '/cards/OP16-019', ['quantity' => 1]);
        self::assertResponseStatusCodeSame(401);

        $this->client->loginUser($this->player);
        $writes = [
            ['PUT', '/cards/OP16-019', ['quantity' => 1]],
            ['PUT', '/leader', ['number' => 'OP16-001']],
            ['DELETE', '/leader', null],
            ['POST', '/clear', null],
            ['PATCH', '', ['name' => 'Renommé']],
            ['DELETE', '', null],
            ['POST', '/import', ['text' => "# Liste\n1xOP16-001\n"]],
        ];
        $decks = [[$this->deck(true), 'IMPORTED_DECK'], [$this->deck(false, null, 'admin'), 'NOT_YOURS']];
        foreach ($decks as [$id, $code]) {
            foreach ($writes as [$method, $path, $payload]) {
                $body = $this->call($method, $id, $path, $payload);
                self::assertResponseStatusCodeSame(403, $method . $path);
                self::assertSame($code, $body['error']['code'], $method . $path);
            }
        }
    }

    public function test_the_catalog_is_the_page_for_the_colours_of_the_deck_leader(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);

        $body = $this->call('GET', $deck, '/catalog');
        self::assertResponseIsSuccessful();
        self::assertNull($body['data']['leaderColors']);
        self::assertSame(['OP16-001', 'OP16-022'], array_column($body['data']['entries'], 'number'));

        $this->call('PUT', $deck, '/leader', ['number' => 'OP16-001']);
        $body = $this->call('GET', $deck, '/catalog?sort=number');
        self::assertSame(['rouge'], $body['data']['leaderColors']);
        self::assertSame(['OP16-019', 'OP16-021'], array_column($body['data']['entries'], 'number'));
        self::assertSame(42, $body['data']['hidden']['byLeaderColours']);

        $body = $this->call('GET', $deck, '/catalog?leader_colors_only=0&q=OP16-0');
        $entries = array_column($body['data']['entries'], 'number');
        self::assertSame(['OP16-019', 'OP16-021', 'OP16-034', 'OP16-051'], $entries);
    }

    /** E2/5.2.1 — the vocabulary of the selectors, and « Change Leader » that leaves the Leader in place. */
    public function test_the_catalog_serves_its_vocabulary_and_picks_a_leader_without_removing_the_one_in_place(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);
        $this->call('PUT', $deck, '/leader', ['number' => 'OP16-001']);

        $body = $this->call('GET', $deck, '/catalog');
        self::assertSame('deck', $body['data']['mode']);
        self::assertNotSame([], $body['data']['vocabulary']['sets']);
        self::assertSame(['id', 'label'], array_keys($body['data']['vocabulary']['sets'][0]));
        self::assertSame(['id', 'printed', 'english'], array_keys($body['data']['vocabulary']['keywords'][0]));

        $body = $this->call('GET', $deck, '/catalog?pick=leader');
        self::assertResponseIsSuccessful();
        self::assertSame('leaders', $body['data']['mode']);
        self::assertSame(['OP16-001', 'OP16-022'], array_column($body['data']['entries'], 'number'));
        self::assertNull($body['data']['leaderColors']);

        $state = $this->call('GET', $deck);
        self::assertSame('OP16-001', $state['data']['leader']['number'], 'reading the Leaders removes nothing');
        $state = $this->call('PUT', $deck, '/leader', ['number' => 'OP16-022']);
        self::assertSame('OP16-022', $state['data']['leader']['number'], 'the PUT replaces the Leader in one write');
    }

    public function test_a_review_writes_nothing_and_an_applicable_list_replaces_the_composition(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);
        $this->call('PUT', $deck, '/cards/OP16-051', ['quantity' => 3]);
        $list = "# Ace\n1xOP16-001\n4xOP16-019\n2xOP16-021\n";

        $body = $this->call('POST', $deck, '/import/review', ['text' => $list]);
        self::assertResponseIsSuccessful();
        self::assertTrue($body['data']['ok']);
        self::assertSame('OP16-001', $body['data']['preview']['leader']['card_number']);
        self::assertSame(2, $body['meta']['revision'], 'The review writes nothing.');

        $body = $this->call('POST', $deck, '/import', ['text' => $list]);
        self::assertResponseIsSuccessful();
        $this->assertState($body);
        self::assertSame('OP16-001', $body['data']['leader']['number']);
        self::assertSame(['OP16-019' => 4, 'OP16-021' => 2], $this->quantities($body));
    }

    public function test_a_list_that_does_not_apply_is_a_422_carrying_its_review_and_writes_nothing(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);
        $this->call('PUT', $deck, '/cards/OP16-051', ['quantity' => 3]);

        $body = $this->call('POST', $deck, '/import', ['text' => "# Liste\n1xOP16-001\n4xOP77-777\n"]);

        self::assertResponseStatusCodeSame(422);
        self::assertFalse($body['success']);
        self::assertSame('LIST_NOT_APPLICABLE', $body['error']['code']);
        self::assertFalse($body['data']['ok']);
        self::assertSame(['unknown_card'], array_column($body['data']['diagnostics'], 'kind'));
        self::assertSame(['OP16-051' => 3], $this->quantities($this->call('GET', $deck)));

        $this->call('POST', $deck, '/import/review', ['nope' => true]);
        self::assertResponseStatusCodeSame(400);
    }

    public function test_rename_and_delete(): void
    {
        $deck = $this->deck();
        $this->client->loginUser($this->player);

        $body = $this->call('PATCH', $deck, '', ['name' => '  Ace rouge  ']);
        self::assertResponseIsSuccessful();
        $this->assertState($body);
        self::assertSame('Ace rouge', $body['data']['deck']['name']);
        self::assertSame(2, $body['meta']['revision']);

        $body = $this->call('PATCH', $deck, '', ['name' => '   ']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('EMPTY_NAME', $body['error']['code']);

        $body = $this->call('DELETE', $deck);
        self::assertResponseIsSuccessful();
        self::assertTrue($body['data']['deleted']);
        self::assertStringEndsWith('/decks', $body['data']['redirect']);
        $this->call('GET', $deck);
        self::assertResponseStatusCodeSame(404);
    }

    /**
     * @param array<string, mixed>|null $payload
     *
     * @return array<string, mixed>
     */
    private function call(string $method, int $deck, string $path = '', ?array $payload = null): array
    {
        $this->client->request(
            $method,
            sprintf('/api/onepiece/decks/%d%s', $deck, $path),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            $payload === null ? null : json_encode($payload, \JSON_THROW_ON_ERROR),
        );
        $response = $this->client->getResponse();
        self::assertSame('application/json', $response->headers->get('Content-Type'));
        $body = json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($body));

        return $body;
    }

    /** @param array<string, mixed> $body */
    private function assertState(array $body): void
    {
        $schema = json_decode((string) file_get_contents(self::SCHEMA), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($schema));
        self::assertSame([], JsonSchemaSubset::validate($body['data'], $schema));
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, int> number => quantity, the main deck
     */
    private function quantities(array $body): array
    {
        $quantities = [];
        foreach ($body['data']['groups'] as $group) {
            foreach ($group['lines'] as $line) {
                $quantities[$line['number']] = $line['quantity'];
            }
        }
        ksort($quantities);

        return $quantities;
    }

    private function deck(bool $imported = false, ?Game $game = null, string $owner = 'player'): int
    {
        $entityManager = $this->entityManager();
        $deck = (new Deck())->setName('E2 4.2 deck')->setImported($imported)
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
}
