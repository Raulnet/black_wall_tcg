<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Fixture\E2eFixtureCopy;
use App\Core\Session\Fixture\E2eFixtureFile;
use App\Core\Session\Fixture\E2eFixtureRefused;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\OnePieceCardGame\Entity\OnePieceDeclarationRow;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceE2eFixtures;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceSessionSetup;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * <a id="garde-de-relecture"></a>
 * LE GARDE DES PARTIES DE FIXTURE One Piece (task 242, livrable 4, ADR 0492, 0505) — sans jouer une partie :
 *
 *   - chaque fixture `tests/js/e2e/fixtures/*.json` de ce jeu garde l'empreinte de son enregistrement : retouchée à la
 *     main, elle rougit ici en nommant la commande qui la régénère ;
 *   - chaque point nommé se relit sous le contrat d'état courant (`GameStateVersion::read()`), chacun de ses numéros
 *     de carte est au corpus suivi, et il se PROJETTE pour chacun des deux sièges par le service des routes ;
 *   - la porte de copie (`OnePieceE2eFixtures::copy()`) refuse toute base qui n'est pas celle de l'e2e.
 *
 * Une montée de version du contrat d'état qui ne relit plus une fixture la fait rougir ici : la régénérer
 * (`make e2e-fixtures SLUG=…`) rejoue sa déclaration sous le moteur courant.
 */
final class OnePieceE2eFixturesTest extends KernelTestCase
{
    private const string FIXTURES = __DIR__ . '/../../../../../tests/js/e2e/fixtures';

    public function test_every_fixture_keeps_the_fingerprint_of_its_record(): void
    {
        $files = self::fixtures();
        self::assertNotEmpty($files, 'at least one One Piece fixture game');
        foreach ($files as $file) {
            self::assertNotEmpty($file->record()['points'], $file->slug);
        }
    }

    public function test_a_fixture_changed_by_hand_is_refused_with_its_regeneration(): void
    {
        $file = self::fixtures()[0];
        $path = sys_get_temp_dir() . '/' . $file->slug . '.json';
        $data = $file->data;
        $data['record']['points'][0]['state']['turn'] = 99;
        file_put_contents($path, json_encode($data, JSON_THROW_ON_ERROR));

        $this->expectException(E2eFixtureRefused::class);
        $this->expectExceptionMessage(sprintf('make e2e-fixtures SLUG=%s', $file->slug));
        try {
            E2eFixtureFile::read($path)->record();
        } finally {
            unlink($path);
        }
    }

    public function test_every_point_reads_under_the_current_contract_names_only_corpus_cards_and_projects(): void
    {
        $numbers = self::corpus();
        foreach (self::fixtures() as $file) {
            $this->readsAndProjects($file, $numbers);
        }
    }

    /**
     * One kernel per fixture file, shut down once its points are read (ADR 0459): a single kernel for the whole
     * test kept what the projection of 152 points had built, 250 MB at its peak, and the blocks PHP took for it stayed
     * to the process for the rest of the suite (task-243).
     *
     * @param list<string> $numbers
     */
    private function readsAndProjects(E2eFixtureFile $file, array $numbers): void
    {
        self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $play = self::getContainer()->get(GameSessionPlayService::class);
        \assert($play instanceof GameSessionPlayService);
        $entityManager->getConnection()->beginTransaction();
        try {
            $game = (new Game())->setName(OnePieceGame::NAME)->setSlug(OnePieceGame::SLUG);
            $entityManager->persist($game);
            foreach ($file->record()['points'] as $point) {
                $session = self::session($entityManager, $game, $point, (array) $file->data['declaration']);
                $snapshot = $session->getSnapshots()->first();
                \assert($snapshot instanceof GameSnapshot);
                $where = sprintf('%s, point %s', $file->slug, $point['name']);
                GameStateVersion::read($snapshot->getSchemaVersion(), $snapshot->getState());
                self::assertSame(
                    [],
                    array_values(array_diff(self::numbers($snapshot->getState()), $numbers)),
                    $where . ': numbers off the corpus',
                );
                foreach ([0, 1] as $seat) {
                    self::assertNotEmpty($play->project($session, $snapshot, $seat), $where);
                }
            }
        } finally {
            $entityManager->getConnection()->rollBack();
            self::ensureKernelShutdown();
        }
    }

    public function test_the_copy_door_refuses_any_database_but_the_e2e_one(): void
    {
        self::bootKernel();
        $door = self::getContainer()->get(OnePieceE2eFixtures::class);
        \assert($door instanceof OnePieceE2eFixtures);
        $game = (new Game())->setName(OnePieceGame::NAME)->setSlug(OnePieceGame::SLUG);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('e2e database only');
        $door->copy($game, [], new E2eFixtureCopy(['name' => 'p', 'rank' => 0,
            'schemaVersion' => GameStateVersion::CURRENT,
            'turnNumber' => 0, 'phase' => null, 'state' => []], ['draws' => [], 'answers' => [[], []]]));
    }

    /** @return list<E2eFixtureFile> */
    private static function fixtures(): array
    {
        $files = array_map(E2eFixtureFile::read(...), E2eFixtureFile::in(self::FIXTURES));

        return array_values(array_filter(
            $files,
            static fn (E2eFixtureFile $f): bool => OnePieceGame::SLUG === $f->data['game'],
        ));
    }

    /**
     * The point as the copy door writes it, as rank 0 of a session of its own (`E2eFixtureCopy#un-point-une-session`),
     * its declaration with it: an opening point projects the setup draws it is about to take.
     *
     * @param array<string, mixed> $point
     * @param array<string, mixed> $declaration
     */
    private static function session(
        EntityManagerInterface $entityManager,
        Game $game,
        array $point,
        array $declaration,
    ): GameSession {
        $session = (new GameSession())->setGame($game)->setMode(OnePieceSessionSetup::MODE)->setRngSeed(null);
        foreach ([SeatController::Human, SeatController::Cpu] as $position => $controller) {
            $session->addSeat((new GameSessionSeat())->setPosition($position)->setController($controller)
                ->setBehaviour(SeatController::Cpu === $controller ? 'random_legal:kind' : null));
        }
        $entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $entityManager->persist($seat);
        }
        $snapshot = (new GameSnapshot())->setSequence(0)->setState($point['state'])
            ->setSchemaVersion($point['schemaVersion'])->setTurnNumber($point['turnNumber'])
            ->setPhase($point['phase'] ?? OnePieceSessionSetup::BEFORE_THE_FIRST_TURN);
        $session->addSnapshot($snapshot);
        $entityManager->persist($snapshot);
        $entityManager->persist(new OnePieceDeclarationRow($session, $declaration));
        $entityManager->flush();

        return $session;
    }

    /** @return list<string> */
    private static function corpus(): array
    {
        $document = json_decode((string) file_get_contents(TrackedCorpus::PATH), true, flags: JSON_THROW_ON_ERROR);

        return array_column($document['cards'], 'number');
    }

    /**
     * @param array<mixed> $state
     *
     * @return list<string> every card number a state names
     */
    private static function numbers(array $state): array
    {
        $found = [];
        array_walk_recursive($state, static function (mixed $value, int|string $key) use (&$found): void {
            if ('card' === $key && \is_string($value) && 1 === preg_match('/^[A-Z0-9]+-\d+$/', $value)) {
                $found[$value] = true;
            }
        });

        return array_keys($found);
    }
}
