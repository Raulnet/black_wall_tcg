<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Fixture\E2eFixtureCopy;
use App\Core\Session\Fixture\E2eFixtureFile;
use App\Core\Session\Fixture\E2eFixtureRefused;
use App\Core\Session\SeatRequest;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Repository\CyberpunkDeclarationRowRepository;
use App\Plugin\CyberpunkTCG\Schema\GameStateSchema;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkDeclaredEngine;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkDeclaredGames;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkE2eFixtures;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionSetup;
use App\Repository\DeckRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * <a id="garde-de-relecture"></a>
 * THE GUARD OF THE CYBERPUNK FIXTURE GAMES — cyberpunk E8/4.5, ADR 0665 — without playing a game through the routes:
 *
 *   - every `tests/js/e2e/fixtures/*.json` of this game keeps the fingerprint of its record: changed by hand, it is
 *     refused here, naming the command that records it again;
 *   - every named point reads under the CURRENT state contract — `GameStateVersion::read()` under the version it was
 *     recorded in (a 1.0 point reads exactly, E8/1.4), and the state read holds the current JSON schema —, and its
 *     declaration still passes through it from the origin rebuilt from its decks (`DeclaredGame::reach()`, which
 *     compares every state it goes through with the point, to the byte, the cards read for the offers of the turn —
 *     cyberpunk E8/4.7): the position recorded is the one the current engine plays;
 *   - the copy door refuses any database but the e2e one, and the factory of a declared game any environment but
 *     `test`.
 *
 * A version of the state contract, or an engine change, that no longer reads or reaches a fixture turns it red here:
 * record it again (`make e2e-fixtures SLUG=…`), which plays its declaration under the current engine.
 */
final class CyberpunkE2eFixturesTest extends KernelTestCase
{
    private const string FIXTURES = __DIR__ . '/../../../../../tests/js/e2e/fixtures';

    public function test_every_fixture_keeps_the_fingerprint_of_its_record(): void
    {
        $files = self::fixtures();
        self::assertNotEmpty($files, 'at least one Cyberpunk fixture game');
        foreach ($files as $file) {
            self::assertCount(\count((array) $file->data['points']), $file->record()['points'], $file->slug);
        }
    }

    public function test_a_fixture_changed_by_hand_is_refused_with_its_regeneration(): void
    {
        $file = self::fixtures()[0];
        $path = sys_get_temp_dir() . '/' . $file->slug . '.json';
        $data = $file->data;
        $data['record']['points'][0]['state']['randomDraws'] = 99;
        file_put_contents($path, json_encode($data, JSON_THROW_ON_ERROR));

        $this->expectException(E2eFixtureRefused::class);
        $this->expectExceptionMessage(sprintf('make e2e-fixtures SLUG=%s', $file->slug));
        try {
            E2eFixtureFile::read($path)->record();
        } finally {
            unlink($path);
        }
    }

    public function test_every_point_reads_under_the_current_contract_and_is_reached_by_its_declaration(): void
    {
        self::bootKernel();
        $schema = self::service(GameStateSchema::class);
        $setup = self::service(CyberpunkSessionSetup::class);
        $cards = self::service(CyberpunkCards::class);
        foreach (self::fixtures() as $file) {
            $origin = $setup->origin(self::seats($file), null);
            $declared = DeclaredGame::of(
                $origin,
                Declaration::fromArray((array) $file->data['declaration']),
                $cards->reader(),
                $cards->abilities(),
            );
            foreach ($file->record()['points'] as $point) {
                $where = sprintf('%s, point %s', $file->slug, $point['name']);
                $state = GameStateVersion::read($point['schemaVersion'], $point['state']);
                self::assertSame([], $schema->violations($state->toArray()), $where);
                self::assertSame($point['turnNumber'], $state->turn, $where);
                self::assertSame($origin->toArray(), $declared->reach($state)->origin->toArray(), $where);
            }
        }
    }

    public function test_the_copy_door_refuses_any_database_but_the_e2e_one(): void
    {
        self::bootKernel();
        $door = self::service(CyberpunkE2eFixtures::class);
        $game = (new Game())->setName(CyberpunkGame::NAME)->setSlug(CyberpunkGame::SLUG);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('e2e database only');
        $door->copy($game, [], new E2eFixtureCopy(
            ['name' => 'p', 'rank' => 0,
            'schemaVersion' => GameStateVersion::CURRENT, 'turnNumber' => 0, 'phase' => null, 'state' => []],
            ['rolls' => [[2, 1]]],
        ));
    }

    public function test_a_declared_game_starts_in_the_test_environment_only(): void
    {
        self::bootKernel();
        $factory = new CyberpunkDeclaredGames(
            self::service(CyberpunkSessionSetup::class),
            self::service(CyberpunkDeclaredEngine::class),
            self::service(EntityManagerInterface::class),
            'dev',
        );
        $game = (new Game())->setName(CyberpunkGame::NAME)->setSlug(CyberpunkGame::SLUG);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('in the `test` environment only, not in `dev`');
        $factory->start($game, [], ['rolls' => [[2, 1]]], 'm');
    }

    /** In `test`, the session has no seed, its snapshot 0 is the origin, and its declaration is written whole. */
    public function test_a_declared_game_writes_its_declaration_whole_beside_a_seedless_session(): void
    {
        self::bootKernel();
        $entityManager = self::service(EntityManagerInterface::class);
        $file = self::fixtures()[0];
        $declaration = (array) $file->data['declaration'];
        $entityManager->getConnection()->beginTransaction();
        try {
            $game = self::game($entityManager);
            $started = self::service(CyberpunkDeclaredGames::class)->start($game, self::seats($file), $declaration, 'm');
            $row = self::service(CyberpunkDeclarationRowRepository::class)->findOfSession($started->session);

            self::assertNull($started->session->getRngSeed());
            self::assertNull($started->snapshot->getState()['seed']);
            self::assertNotNull($row);
            self::assertSame(Declaration::fromArray($declaration)->toArray(), $row->getDeclaration());
            self::assertNull($row->getOrigin(), 'its snapshot 0 is its origin');
        } finally {
            $entityManager->getConnection()->rollBack();
        }
    }

    /** @return list<E2eFixtureFile> */
    private static function fixtures(): array
    {
        $files = array_map(E2eFixtureFile::read(...), E2eFixtureFile::in(self::FIXTURES));

        return array_values(array_filter(
            $files,
            static fn (E2eFixtureFile $f): bool => CyberpunkGame::SLUG === $f->data['game'],
        ));
    }

    /**
     * The fixture's decks as the test database imports them (`make db-test`); the controllers do not change an
     * origin, so both seats are CPU seats here.
     *
     * @return list<SeatRequest>
     */
    private static function seats(E2eFixtureFile $file): array
    {
        $game = self::game(self::service(EntityManagerInterface::class));
        $decks = self::service(DeckRepository::class);
        $seats = [];
        foreach ((array) $file->data['decks'] as $position => $name) {
            $deck = $decks->findOneBy(['name' => $name, 'game' => $game]);
            if (!$deck instanceof Deck) {
                self::markTestSkipped(sprintf('The list « %s » is not in the test database (make db-test).', $name));
            }
            $seats[] = SeatRequest::cpu((int) $position, 'baseline', $deck, null);
        }

        return $seats;
    }

    private static function game(EntityManagerInterface $entityManager): Game
    {
        return $entityManager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG])
            ?? self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private static function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        \assert($service instanceof $id);

        return $service;
    }
}
