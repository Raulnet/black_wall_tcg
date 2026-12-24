<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Fixture\E2eFixtureCopy;
use App\Core\Session\Fixture\E2eFixtureFile;
use App\Core\Session\SeatRequest;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkPointCopy;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionMotor;
use App\Tests\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournalGames;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * What the routes of a session answer under each engine — cyberpunk E12/4.2: every point of every fixture, copied as the
 * declared game it is (E12/4.4), read by each seat (`/state`, `/journal`), refused an answer to each (E12/4.3), conceded
 * by one and read again, the bodies compared byte by byte; and how many questions each reading asks the Rust service.
 */
final class GameSessionCyberpunkReadingsTest extends WebTestCase
{
    use PlaysCyberpunkSessions;

    /** Seat 0, then seat 1. */
    private const array PLAYERS = ['player', 'admin'];

    public function test_every_fixture_point_answers_the_same_bytes_under_both_engines(): void
    {
        $answers = [];
        foreach (CyberpunkSessionMotor::cases() as $motor) {
            $engine = new AskedNativeEngine();
            $this->open($motor, 'human', 7, $engine);
            $client = self::getClient();
            \assert($client instanceof KernelBrowser);
            $answers[$motor->value] = [];
            foreach (CyberpunkJournalGames::fixtures() as $file) {
                foreach ($file->record()['points'] as $index => $point) {
                    $id = $this->copy($file, $point);
                    foreach ($this->bodies($client, $id, $index % 2) as $what => $body) {
                        $answers[$motor->value][sprintf('%s:%s, %s', $file->slug, $point['name'], $what)] = $body;
                    }
                }
            }
            self::assertSame(CyberpunkSessionMotor::Rust === $motor, isset($engine->asked['view']));
        }

        self::assertSame(array_keys($answers['php']), array_keys($answers['rust']));
        self::assertCount(34 * 10, $answers['rust']);
        foreach ($answers['php'] as $where => $body) {
            self::assertSame($body, $answers['rust'][$where], $where);
        }
    }

    /** The questions of each reading, once the game has been read up to the rank before. */
    public function test_a_reading_asks_only_what_was_never_read(): void
    {
        $engine = new AskedNativeEngine();
        $game = $this->open(CyberpunkSessionMotor::Rust, 'cpu', 7, $engine);
        do {
            $step = $game->advance()['data']['step'];
        } while ('pass_turn' !== $step['actionId']);
        $asked = static fn (\Closure $read): array => self::askedBy($engine, $read);

        self::assertEquals(['view' => 1, 'step' => 1], $asked(static fn () => $game->read('state')));
        self::assertEquals(
            ['advance' => 1, 'view' => 1, 'step' => 1, 'journal' => 1],
            $asked($game->advance(...)),
            'an imposed step: its rank is told once',
        );
        self::assertSame(['journal' => 1], $asked(static fn () => $game->read('journal')));
        self::assertSame([], $asked(static fn () => $game->read('journal')));
    }

    /** What a human's answer and concession ask: what decides, then the rank written read once. */
    public function test_an_answer_and_a_concession_ask_their_own_and_one_reading(): void
    {
        $engine = new AskedNativeEngine();
        $game = $this->open(CyberpunkSessionMotor::Rust, 'human', 2026, $engine);
        while ('main_phase' !== ($asked = self::atRest($game))['awaiting']['kind']) {
            $game->act($asked['legalActions'][0]['id']);
        }

        self::assertEquals(
            ['legal-actions' => 1, 'view' => 2, 'answer' => 1],
            self::askedBy($engine, static fn () => $game->act('play_unit:s1-hand-00')),
            'a refusal: what the seat sees, for its sentence, and no rank to read',
        );
        self::assertSame(422, $game->status());
        self::assertEquals(['journal' => 1, 'view' => 1], self::askedBy($engine, static fn () => $game->read('journal')));
        self::assertSame([], self::askedBy($engine, static fn () => $game->read('journal')));
        self::assertEquals(
            ['legal-actions' => 1, 'view' => 2, 'answer' => 1, 'step' => 1],
            self::askedBy($engine, static fn () => $game->act('pass_turn')),
        );
        self::assertEquals(
            ['concede' => 1, 'view' => 1, 'step' => 1],
            self::askedBy($engine, $game->concede(...)),
        );
        self::assertSame(200, $game->status());
    }

    /** @return array<string, mixed> the projection where the game waits for the human */
    private static function atRest(CyberpunkSessionGame $game): array
    {
        do {
            $data = $game->advance()['data'];
        } while (null !== $data['step']);

        return $data['projection'];
    }

    /** @return array<string, int> the questions of each route while `$read` runs */
    private static function askedBy(AskedNativeEngine $engine, \Closure $read): array
    {
        $before = $engine->asked;
        $read();
        $asked = [];
        foreach ($engine->asked as $route => $count) {
            $asked[$route] = $count - ($before[$route] ?? 0);
        }

        return array_filter($asked);
    }

    /**
     * What the routes answer of one game: read by each seat, an answer refused to each — a card of the Rival's hand —,
     * conceded by `$seat`, read again, conceded again.
     *
     * @return array<string, string>
     */
    private function bodies(KernelBrowser $client, int $id, int $seat): array
    {
        $bodies = [];
        $last = $this->entities()->getRepository(GameSnapshot::class)->findOneBy(['session' => $id], ['sequence' => 'DESC']);
        self::assertNotNull($last);
        foreach ([0, 1] as $reader) {
            $bodies["state of seat $reader"] = $this->body($client, $reader, $id, 'state');
            $sent = ['seq' => $last->getSequence(), 'actionId' => sprintf('play_unit:s%d-hand-00', 1 - $reader)];
            $refused = $this->body($client, $reader, $id, 'action', 'POST', $sent);
            self::assertStringStartsWith('422 ', $refused);
            $bodies["refusal of seat $reader"] = $refused;
        }
        $bodies['concession'] = $this->body($client, $seat, $id, 'concede', 'POST');
        $bodies['concession again'] = $this->body($client, 1 - $seat, $id, 'concede', 'POST');
        foreach ([0, 1] as $reader) {
            $bodies["state left to seat $reader"] = $this->body($client, $reader, $id, 'state');
            $bodies["journal of seat $reader"] = $this->body($client, $reader, $id, 'journal');
        }

        return $bodies;
    }

    /**
     * The answer, its status first, without the identifier of the session nor the hour of a line.
     *
     * @param array<string, mixed> $sent
     */
    private function body(
        KernelBrowser $client,
        int $reader,
        int $id,
        string $path,
        string $method = 'GET',
        array $sent = [],
    ): string {
        $client->loginUser($this->user(self::PLAYERS[$reader]));
        $client->request($method, sprintf('/api/sessions/%d/%s', $id, $path), server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: [] === $sent ? null : (string) json_encode($sent));
        $response = $client->getResponse();
        $body = $response->getStatusCode() . ' ' . $response->getContent();

        return (string) preg_replace(['/"at":"[^"]+"/', '/"sessionId":\d+/', '#/sessions/\d+#'], '', $body);
    }

    /** @param array{name: string, rank: int, schemaVersion: string, turnNumber: int, phase: string|null, state: array<string, mixed>} $point */
    private function copy(E2eFixtureFile $file, array $point): int
    {
        $entities = $this->entities();
        $game = $entities->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        self::assertNotNull($game);
        $seats = [];
        foreach ((array) $file->data['decks'] as $position => $name) {
            $deck = $entities->getRepository(Deck::class)->findOneBy(['name' => $name, 'game' => $game]);
            self::assertNotNull($deck);
            $user = $this->user(self::PLAYERS[$position]);
            $seats[] = SeatRequest::human($position, $deck, 1 === $position ? 'Alix' : null, $user);
        }
        $copies = static::getContainer()->get(CyberpunkPointCopy::class);
        \assert($copies instanceof CyberpunkPointCopy);
        $session = $copies->write($game, $seats, new E2eFixtureCopy($point, (array) $file->data['declaration']));
        $id = (int) $session->getId();
        $entities->clear();

        return $id;
    }

    private function user(string $name): User
    {
        return $this->entities()->getRepository(User::class)->findOneBy(['username' => $name])
            ?? self::markTestSkipped('Fixtures absentes — `make db-test`.');
    }

    private function entities(): EntityManagerInterface
    {
        $entities = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entities instanceof EntityManagerInterface);

        return $entities;
    }
}
