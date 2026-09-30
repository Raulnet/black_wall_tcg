<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\SeatRequest;
use App\Core\Simulation\Service\GameSimulatorService;
use App\Core\Simulation\SimulationRequest;
use App\Plugin\Riftbound\Game\Decision\MainPhase\HidesWhatItCannotPlayPolicy;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckImporter;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionSetup;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * task-176 — le profil `plays_everything` : un profil de PLUS, qui regarde un pas plus loin sur une copie, et le
 * défaut qui n'a pas bougé.
 */
final class PlaysEverythingTest extends KernelTestCase
{
    private const DECKS = '/src/Plugin/Riftbound/Resources/Decks/';

    public function test_the_default_does_not_look_ahead_and_the_new_profile_does(): void
    {
        $resolver = static::getContainer()->get(RiftboundSeatPolicyResolver::class);
        \assert($resolver instanceof RiftboundSeatPolicyResolver);

        self::assertNull($resolver->resolve(RiftboundSeatPolicyResolver::DEFAULT, null, 0, true)->lookahead);

        $profile = $resolver->resolve(RiftboundSeatPolicyResolver::PLAYS_EVERYTHING, null, 0, true);
        self::assertSame('best_after:uniform', $profile->lookahead?->name());
        self::assertInstanceOf(HidesWhatItCannotPlayPolicy::class, $profile->mainPhase);
    }

    public function test_the_profile_is_offered_at_creation_and_is_not_the_default(): void
    {
        $setup = static::getContainer()->get(RiftboundSessionSetup::class);
        \assert($setup instanceof RiftboundSessionSetup);

        $ids = array_map(static fn ($offered): string => $offered->id, $setup->seatBehaviours());

        self::assertContains(RiftboundSeatPolicyResolver::PLAYS_EVERYTHING, $ids);
        self::assertSame(RiftboundSeatPolicyResolver::DEFAULT, $setup->defaultSeatBehaviour());
    }

    /**
     * La copie ne touche ni la graine ni la base : deux simulations de la même graine jouent la même partie, et la
     * partie se conclut — 0 gel.
     */
    public function test_a_simulated_match_looking_ahead_is_deterministic_and_ends(): void
    {
        $game = $this->game();
        $entityManager = $this->entityManager();
        $entityManager->beginTransaction();

        try {
            $seats = $this->seats($game);
            $first = $this->simulator()->simulate(new SimulationRequest($game, $seats, 1));
            $second = $this->simulator()->simulate(new SimulationRequest($game, $seats, 1));
        } finally {
            $entityManager->rollback();
            $entityManager->clear();
        }

        self::assertTrue($first->finished, 'la partie se conclut');
        self::assertSame($first->steps, $second->steps, 'la même graine joue la même partie');
        self::assertSame($first->winnerIndex, $second->winnerIndex);
    }

    /**
     * @return array<int, SeatRequest>
     */
    private function seats(Game $game): array
    {
        [$one, $two] = $this->import($game, 'lux_proving_grounds', 'garen_proving_grounds');

        return [
            0 => SeatRequest::cpu(0, RiftboundSeatPolicyResolver::PLAYS_EVERYTHING, $one, 'Seat zero'),
            1 => SeatRequest::cpu(1, RiftboundSeatPolicyResolver::DEFAULT, $two, 'Seat one'),
        ];
    }

    /**
     * @return array{Deck, Deck}
     */
    private function import(Game $game, string $deckOne, string $deckTwo): array
    {
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(is_string($projectDir));
        $root = $projectDir . self::DECKS;
        $importer = static::getContainer()->get(RiftboundDeckImporter::class);
        \assert($importer instanceof RiftboundDeckImporter);

        $report = $importer->import([$root . $deckOne . '.txt', $root . $deckTwo . '.txt'], $game);
        self::assertSame([], $report->failures, 'les deux listes du corpus se lisent');
        $this->entityManager()->flush();

        $decks = [];
        foreach ([$deckOne, $deckTwo] as $slug) {
            $deck = $this->entityManager()->getRepository(Deck::class)->findOneBy([
                'game' => $game,
                'name' => (new RiftboundDeckListParser())->deckNameFromPath($slug . '.txt'),
            ]);
            self::assertInstanceOf(Deck::class, $deck, $slug);
            $decks[] = $deck;
        }

        return [$decks[0], $decks[1]];
    }

    private function game(): Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('Aucun jeu Riftbound en base — lancer `make db-test`.');
        }

        return $game;
    }

    private function simulator(): GameSimulatorService
    {
        $simulator = static::getContainer()->get(GameSimulatorService::class);
        \assert($simulator instanceof GameSimulatorService);

        return $simulator;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
