<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Message\PlaySimulationCampaign;
use App\MessageHandler\PlaySimulationCampaignHandler;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Cyberpunk E14/4.1 — the campaigns over HTTP, route by route. **No route may ask the engine**: the one these tests
 * have fails them when it is asked, until a campaign is played, by the handler alone, on the synthesis of the
 * engine's own test.
 */
final class SimulationCampaignCyberpunkTest extends WebTestCase
{
    use SimulationRoutes;

    private const string PATH = '/api/cyberpunk_tcg/simulation-campaigns';

    private const string PLAYED = __DIR__ . '/../../native/cyberpunk/tests/campaign-vector.json';

    public function test_a_campaign_is_created_read_and_listed_without_being_played(): void
    {
        $configuration = self::vector()['configuration'];

        $created = $this->call(201, 'POST', self::PATH, ['configuration' => $configuration, 'seed' => 11]);

        self::assertSame(
            ['id', 'status', 'seed', 'scenario', 'games', 'progress', 'configuration', 'settings', 'createdAt'],
            array_keys($created),
        );
        self::assertSame(['created', 11, null, null], [
            $created['status'], $created['seed'], $created['games'], $created['settings'],
        ]);
        self::assertSame($configuration, $created['configuration']);
        self::assertSame($created + ['synthesis' => null], $this->call(200, 'GET', self::PATH . '/' . $created['id']));

        self::assertNull($created['scenario']);

        $drawn = $this->call(201, 'POST', self::PATH, ['configuration' => $configuration, 'scenario' => 'neuf decks']);
        self::assertSame('neuf decks', $drawn['scenario']);
        self::assertIsInt($drawn['seed']);
        self::assertSame([], $this->sent());
        self::assertSame([$drawn, $created], \array_slice($this->call(200, 'GET', self::PATH), 0, 2));
    }

    public function test_a_refused_configuration_is_a_422_with_its_lines_and_writes_nothing(): void
    {
        $configuration = self::vector()['configuration'];
        $before = $this->rows();
        foreach ([
            [[...$configuration, 'seeds' => 0, 'threads' => 0], ['$.seeds', '$.threads']],
            [[...$configuration, 'deck' => 'nobody'], ['$.deck']],
        ] as [$refused, $paths]) {
            $error = $this->call(422, 'POST', self::PATH, ['configuration' => $refused]);
            self::assertSame('INVALID_CONFIGURATION', $error['code']);
            self::assertSame($paths, array_column($error['violations'], 'path'));
            self::assertSame(['path', 'schema', 'message'], array_keys($error['violations'][0]));
        }
        foreach ([-1, 2147483648] as $seed) {
            $body = ['configuration' => $configuration, 'seed' => $seed];
            self::assertSame('INVALID_SEED', $this->call(422, 'POST', self::PATH, $body)['code']);
        }
        foreach (['', ' ', 'neuf ', str_repeat('é', 65)] as $scenario) {
            $body = ['configuration' => $configuration, 'scenario' => $scenario];
            self::assertSame('INVALID_SCENARIO', $this->call(422, 'POST', self::PATH, $body)['code'], $scenario);
        }
        foreach ([
            '{"configuration":{},"scenario":4}',
            '', '{', '[]', '{"configuration":4}', '{"configuration":{},"seed":"11"}', '{"configuration":{},"sed":1}',
        ] as $body) {
            self::assertSame('MALFORMED_BODY', $this->call(400, 'POST', self::PATH, $body)['code'], $body);
        }

        self::assertSame($before, $this->rows());
    }

    public function test_a_launch_answers_at_once_and_a_running_campaign_is_read_without_the_engine(): void
    {
        $id = $this->create();

        self::assertSame('running', $this->call(202, 'POST', self::PATH . "/{$id}/launch")['status']);

        self::assertEquals([new PlaySimulationCampaign($id)], $this->sent());
        $read = $this->call(200, 'GET', self::PATH . '/' . $id);
        self::assertSame(['running', null, null], [$read['status'], $read['settings'], $read['synthesis']]);
        self::assertSame('running', $this->call(200, 'GET', self::PATH)[0]['status']);

        self::assertSame('ALREADY_LAUNCHED', $this->call(409, 'POST', self::PATH . "/{$id}/launch")['code']);
        self::assertSame([], $this->sent());
    }

    public function test_a_running_campaign_says_its_games_done_only_when_a_process_wrote_them(): void
    {
        $id = $this->create();
        $this->call(202, 'POST', self::PATH . "/{$id}/launch");
        self::assertNull($this->call(200, 'GET', self::PATH . '/' . $id)['progress']);

        $read = [];
        foreach (['0 seconds', '1 hour'] as $ago) {
            $this->connection->executeStatement(
                'UPDATE simulation_campaigns SET games = 7200, progress = 1200, progress_at = ? WHERE id = ?',
                [(new \DateTimeImmutable("-{$ago}"))->format('Y-m-d H:i:s'), $id],
            );
            $this->manager()->clear();
            $one = $this->call(200, 'GET', self::PATH . '/' . $id);
            self::assertSame($one['progress'], $this->call(200, 'GET', self::PATH)[0]['progress']);
            self::assertSame(['games', 'at', 'silent'], array_keys($one['progress']));
            $read[] = [$one['games'], $one['progress']['games'], $one['progress']['silent']];
        }

        self::assertSame([[7200, 1200, false], [7200, 1200, true]], $read);
    }

    /** The worker's own path: the engine is asked for its progress, and the lines it streams end in the synthesis. */
    public function test_the_handler_follows_the_campaign_the_engine_streams(): void
    {
        $synthesis = self::vector()['synthesis'];
        $id = $this->create();
        $this->call(202, 'POST', self::PATH . "/{$id}/launch");
        $asked = null;
        $this->engine->setResponseFactory(static function (string $method, string $url, array $options) use (
            &$asked,
            $synthesis,
        ): MockResponse {
            if ('GET' === $method) {
                return self::health();
            }
            $asked = json_decode($options['body'], true)['progressEvery'] ?? null;
            $envelope = '{"contract":"1.4","content":"1.12",';

            return new MockResponse([
                $envelope . '"progress":{"done":0,"total":16}}' . "\n",
                $envelope . '"result":' . json_encode($synthesis, \JSON_THROW_ON_ERROR) . "}\n",
            ]);
        });

        $this->play($id);

        self::assertSame(5, $asked);
        $read = $this->call(200, 'GET', self::PATH . '/' . $id);
        self::assertSame(
            ['finished', $synthesis['games'], null, $synthesis],
            [$read['status'], $read['games'], $read['progress'], $read['synthesis']],
        );
    }

    public function test_the_handler_plays_a_launched_campaign_once_and_only_a_launched_one(): void
    {
        $synthesis = self::vector()['synthesis'];
        $id = $this->create();
        $this->play($id);
        self::assertSame('created', $this->call(200, 'GET', self::PATH . '/' . $id)['status']);

        $this->finish($id);

        $read = $this->call(200, 'GET', self::PATH . '/' . $id);
        self::assertSame(['finished', $synthesis['games']], [$read['status'], $read['games']]);
        self::assertSame(['serviceThreads' => 1, 'maxThreads' => 12], $read['settings']);
        self::assertSame($synthesis, $read['synthesis']);
        self::assertArrayNotHasKey('synthesis', $this->call(200, 'GET', self::PATH)[0]);

        // The same message again, and one that names no campaign: nothing is asked, nothing changes.
        $this->engine->setResponseFactory(static fn () => self::fail('Played twice.'));
        $this->play($id);
        $this->play(999999999);
        self::assertSame($read, $this->call(200, 'GET', self::PATH . '/' . $id));
        self::assertSame('ALREADY_LAUNCHED', $this->call(409, 'POST', self::PATH . "/{$id}/launch")['code']);
    }

    public function test_a_campaign_the_engine_does_not_play_is_failed_and_its_message_keeps_the_cause(): void
    {
        $id = $this->create();
        $this->call(202, 'POST', self::PATH . "/{$id}/launch");
        $this->engine->setResponseFactory(static fn (string $method): MockResponse => 'GET' === $method
            ? self::health()
            : new MockResponse('{"error":{"code":"engine_failure","message":"en panne"}}', ['http_code' => 500]));
        try {
            $this->play($id);
            self::fail('It failed.');
        } catch (UnrecoverableMessageHandlingException $failed) {
            self::assertStringContainsString("Campagne {$id} : ", $failed->getMessage());
            self::assertStringContainsString('en panne', $failed->getMessage());
        }

        $read = $this->call(200, 'GET', self::PATH . '/' . $id);
        self::assertSame(['failed', null], [$read['status'], $read['synthesis']]);
    }

    public function test_two_syntheses_are_compared_side_by_side(): void
    {
        [$one, $other, $created] = [$this->create(), $this->create(), $this->create()];
        $this->finish($one);
        $this->finish($other);

        $answer = $this->call(200, 'GET', self::PATH . "/comparison?one={$one}&other={$other}");

        self::assertSame(['one', 'other', 'comparison'], array_keys($answer));
        self::assertSame([$one, $other], [$answer['one']['id'], $answer['other']['id']]);
        self::assertArrayNotHasKey('synthesis', $answer['one']);
        $games = self::vector()['synthesis']['games'];
        self::assertSame([$games, $games], $answer['comparison']['counts']['games']);
        self::assertSame(['openingHand.hands'], $answer['comparison']['notCompared']);

        $error = $this->call(409, 'GET', self::PATH . "/comparison?one={$one}&other={$created}");
        self::assertSame('NO_SYNTHESIS', $error['code']);
        self::assertStringContainsString("{$created}", $error['message']);
        foreach (['', "?one={$one}", "?one={$one}&other=x", "?one={$one}&other=999999999"] as $query) {
            self::assertSame('UNKNOWN_CAMPAIGN', $this->call(404, 'GET', self::PATH . '/comparison' . $query)['code']);
        }
    }

    public function test_a_campaign_of_another_game_a_game_without_campaigns_and_no_game_are_404(): void
    {
        $magic = (new Game())->setName('Autre jeu')->setSlug('un-autre-jeu');
        $theirs = new SimulationCampaign($magic, ['à' => 'un autre'], 7);
        $this->manager()->persist($magic);
        $this->manager()->persist($theirs);
        $this->manager()->flush();

        self::assertSame('UNKNOWN_CAMPAIGN', $this->call(404, 'GET', self::PATH . '/' . $theirs->getId())['code']);
        self::assertSame(
            'UNKNOWN_CAMPAIGN',
            $this->call(404, 'POST', self::PATH . '/' . $theirs->getId() . '/launch')['code'],
        );
        foreach (['un-autre-jeu' => 'UNSUPPORTED_GAME', 'aucun-jeu' => 'UNKNOWN_GAME'] as $slug => $code) {
            foreach (self::routes($slug) as [$method, $path]) {
                self::assertSame($code, $this->call(404, $method, $path)['code'], $method . ' ' . $path);
            }
        }
    }

    public function test_every_route_asks_for_an_account_in_json(): void
    {
        $this->client->getCookieJar()->clear();
        $tokens = static::getContainer()->get('security.untracked_token_storage');
        \assert($tokens instanceof TokenStorageInterface);
        $tokens->setToken(null);
        foreach (self::routes('cyberpunk_tcg') as [$method, $path]) {
            self::assertSame('UNAUTHENTICATED', $this->call(401, $method, $path)['code'], $method . ' ' . $path);
        }
    }

    /** @return list<array{string, string}> */
    private static function routes(string $slug): array
    {
        return [
            ['GET', "/api/{$slug}/simulation-campaigns"],
            ['POST', "/api/{$slug}/simulation-campaigns"],
            ['GET', "/api/{$slug}/simulation-campaigns/1"],
            ['POST', "/api/{$slug}/simulation-campaigns/1/launch"],
            ['GET', "/api/{$slug}/simulation-campaigns/comparison?one=1&other=2"],
            ['GET', "/api/{$slug}/simulation-settings"],
            ['PUT', "/api/{$slug}/simulation-settings"],
        ];
    }

    private function create(): int
    {
        $body = ['configuration' => self::vector()['configuration'], 'seed' => 11];

        return $this->call(201, 'POST', self::PATH, $body)['id'];
    }

    /** Launched over HTTP, then played as the worker plays it. */
    private function finish(int $id): void
    {
        $this->call(202, 'POST', self::PATH . "/{$id}/launch");
        $this->engine->setResponseFactory(static fn (string $method): MockResponse => 'GET' === $method
            ? self::health()
            : new MockResponse('{"contract":"1.4","content":"1.12","result":'
                . json_encode(self::vector()['synthesis'], \JSON_THROW_ON_ERROR) . '}'));
        $this->play($id);
    }

    private function play(int $id): void
    {
        $handler = static::getContainer()->get(PlaySimulationCampaignHandler::class);
        self::assertInstanceOf(PlaySimulationCampaignHandler::class, $handler);
        $handler(new PlaySimulationCampaign($id));
    }

    private static function health(): MockResponse
    {
        return new MockResponse('{"contract":"1.4","games":{"cyberpunk_tcg":"1.12"},"threads":1,'
            . '"settings":{"cyberpunk_tcg":{"maxThreads":12}}}');
    }

    /** @return list<object> the messages the LAST request sent: the transport is emptied by the next one */
    private function sent(): array
    {
        $transport = static::getContainer()->get('messenger.transport.simulations');
        self::assertInstanceOf(InMemoryTransport::class, $transport);

        return array_map(static fn ($envelope): object => $envelope->getMessage(), array_values($transport->getSent()));
    }

    private function rows(): int
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM simulation_campaigns');
    }

    /** @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    private static function vector(): array
    {
        return json_decode((string) file_get_contents(self::PLAYED), true, 512, \JSON_THROW_ON_ERROR);
    }
}
