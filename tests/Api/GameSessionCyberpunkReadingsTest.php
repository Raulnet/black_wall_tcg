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
use App\Tests\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournalGames;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * What the routes of a session read — cyberpunk E12/4.2: every point of every fixture, copied as the declared game it is
 * (E12/4.4), read by each seat (`/state`, `/journal`), refused an answer to each (E12/4.3), conceded by one and read again;
 * and how many questions each reading asks the Rust service.
 */
final class GameSessionCyberpunkReadingsTest extends WebTestCase
{
    use PlaysCyberpunkSessions;

    /** Seat 0, then seat 1. */
    private const array PLAYERS = ['player', 'admin'];

    /** What the routes answer of a game that waits, is refused an answer, and is conceded, for each seat. */
    public function test_every_fixture_point_is_read_refused_and_conceded_by_each_seat(): void
    {
        $this->open('human', 7);
        $client = self::getClient();
        \assert($client instanceof KernelBrowser);
        $points = 0;
        foreach (CyberpunkJournalGames::fixtures() as $file) {
            foreach ($file->record()['points'] as $index => $point) {
                $where = sprintf('%s:%s', $file->slug, $point['name']);
                $codes = $this->codes($client, $this->copy($file, $point), $index % 2);
                $ended = null !== $point['state']['result'];
                $conceded = match (true) {
                    $ended => 'game_over',
                    0 === $point['state']['turn'] => 'game_not_started',
                    default => null,
                };
                $asked = $point['state']['request']['seat'] ?? null;
                foreach ([0, 1] as $reader) {
                    $refused = match (true) {
                        $ended => 'game_over',
                        null === $asked => 'nothing_asked',
                        $asked !== $reader => 'not_asked',
                        default => 'not_offered',
                    };
                    self::assertSame($refused, $codes['refused'][$reader], $where . ', seat ' . $reader);
                }
                $again = 'game_not_started' === $conceded ? $conceded : 'game_over';
                self::assertSame([$conceded, $again], $codes['conceded'], $where);
                ++$points;
            }
        }

        self::assertSame(34, $points);
    }

    /** The questions of each reading, once the game has been read up to the rank before. */
    public function test_a_reading_asks_only_what_was_never_read(): void
    {
        $engine = new AskedNativeEngine();
        $game = $this->open('cpu', 7, $engine);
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
        $game = $this->open('human', 2026, $engine);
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
     * One game read by each seat, an answer refused to each — a card of the Rival's hand —, conceded by `$seat`, read
     * again, conceded again: the code of each refusal, `null` for a concession taken.
     *
     * @return array{refused: list<string>, conceded: list<string|null>}
     */
    private function codes(KernelBrowser $client, int $id, int $seat): array
    {
        $last = $this->entities()->getRepository(GameSnapshot::class)->findOneBy(['session' => $id], ['sequence' => 'DESC']);
        self::assertNotNull($last);
        $refused = [];
        foreach ([0, 1] as $reader) {
            $this->body($client, $reader, $id, 'state', 200);
            $sent = ['seq' => $last->getSequence(), 'actionId' => sprintf('play_unit:s%d-hand-00', 1 - $reader)];
            $refused[] = (string) $this->body($client, $reader, $id, 'action', 422, $sent)['error']['code'];
        }
        $conceded = [
            $this->body($client, $seat, $id, 'concede', null, [])['error']['code'] ?? null,
            $this->body($client, 1 - $seat, $id, 'concede', null, [])['error']['code'] ?? null,
        ];
        foreach ([0, 1] as $reader) {
            $state = $this->body($client, $reader, $id, 'state', 200)['data']['projection'];
            self::assertSame($reader, $state['viewer']);
            foreach ($this->body($client, $reader, $id, 'journal', 200)['data'] as $line) {
                self::assertTrue('accepted' === $line['outcome'] || $reader === $line['seat'], 'ADR 0822');
            }
        }

        return ['refused' => $refused, 'conceded' => $conceded];
    }

    /**
     * @param array<string, mixed>|null $sent posted when there is one, read otherwise
     *
     * @return array<string, mixed> the answer, its status checked when one is expected
     */
    private function body(
        KernelBrowser $client,
        int $reader,
        int $id,
        string $path,
        ?int $status,
        ?array $sent = null,
    ): array {
        $client->loginUser($this->user(self::PLAYERS[$reader]));
        $client->request(null === $sent ? 'GET' : 'POST', sprintf('/api/sessions/%d/%s', $id, $path), server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: null === $sent ? null : (string) json_encode((object) $sent));
        $content = (string) $client->getResponse()->getContent();
        if (null !== $status) {
            self::assertSame($status, $client->getResponse()->getStatusCode(), $content);
        }

        return (array) json_decode($content, true, flags: JSON_THROW_ON_ERROR);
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
