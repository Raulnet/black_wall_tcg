<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\SeatRequest;
use App\Core\Session\Service\GameSessionPlayService;
use App\Core\Simulation\Service\GameSimulatorService;
use App\Core\Simulation\SimulationRequest;
use App\Plugin\Riftbound\Game\Decision\MainPhase\HidesWhatItCannotPlayPolicy;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckImporter;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionSetup;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundStartGameSession;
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

    private const REAL_STEPS = 300;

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
     * La copie paie un jeu de Main Phase comme le siège le paie — en tapant AVANT de jouer
     * (`RiftboundLookahead` `#taper-d-abord`). Sans ce pas, la graine 14 de cette paire s'arrêtait dans une
     * copie sur « *Rule 445: seat 1 is a CPU seat and left a Pending Chain Item nothing can pay* ».
     */
    public function test_a_copy_pays_a_main_phase_play_the_way_the_seat_does(): void
    {
        // Mesuré par la task-182 : `Gentle Gemdragon` et `Repulse` jouent désormais dans `Voilbear Dragon
        // Storm`, la graine 14 passe de 677 à 849 pas, et le noyau de TEST (debug) garde la trace de
        // chaque requête de carte (`profiling_collect_backtrace`) — 155 Mo de pointe à la base, 590 Mo
        // après, 50 Mo sans debug. Une limite d'environnement, levée pour cette partie seule.
        //
        // **Relevée à 1,5 Go par la task-233, mesuré** : `Teemo, Strategist` écoute désormais `card_played` par son
        // alternative (`TriggerListening#alternatives`), donc les rôles du plan de `Teemo Turbo Tempo` changent, son
        // mulligan aussi, et la graine 14 joue une autre partie — 827 Mo de pointe pour ce test seul sur main
        // (`47340691`), 858 Mo après ; la classe entière 808-853 Mo contre 882-927 Mo, et `make test` complet, qui
        // culminait à 961 Mo sur main, franchissait le 1 Go au test suivant. La limite reste levée pour le
        // processus, comme avant.
        ini_set('memory_limit', '1536M');
        $game = $this->game();
        $entityManager = $this->entityManager();
        $entityManager->beginTransaction();

        try {
            [$one, $two] = $this->import($game, 'teemo_turbo_tempo', 'voilbear_dragon_storm');
            $match = $this->simulator()->simulate(new SimulationRequest($game, [
                0 => SeatRequest::cpu(0, RiftboundSeatPolicyResolver::DEFAULT, $one, 'Seat zero'),
                1 => SeatRequest::cpu(1, RiftboundSeatPolicyResolver::PLAYS_EVERYTHING, $two, 'Seat one'),
            ], 14));
        } finally {
            $entityManager->rollback();
            $entityManager->clear();
        }

        self::assertTrue($match->finished, 'graine 14 : la partie se conclut');
    }

    /**
     * Une carte cachée qui cible, jouée depuis sa Facedown Zone, se relit comme une cachée une fois sa cible désignée
     * (`RiftboundPlayableCards` `#la-pendante-cachee`) : la graine 5 de cette paire s'arrêtait sur « *Rule 337.1:
     * the Pending Chain Item stopped being playable mid-choice* » — le premier siège CPU qui cache l'a trouvé.
     */
    public function test_a_hidden_card_that_targets_stays_playable_once_its_target_is_chosen(): void
    {
        $game = $this->game();
        $entityManager = $this->entityManager();
        $entityManager->beginTransaction();

        try {
            [$one, $two] = $this->import($game, 'rumble_champion_deck', 'garen_proving_grounds');
            $match = $this->simulator()->simulate(new SimulationRequest($game, [
                0 => SeatRequest::cpu(0, RiftboundSeatPolicyResolver::PLAYS_EVERYTHING, $one, 'Seat zero'),
                1 => SeatRequest::cpu(1, RiftboundSeatPolicyResolver::DEFAULT, $two, 'Seat one'),
            ], 5));
        } finally {
            $entityManager->rollback();
            $entityManager->clear();
        }

        self::assertTrue($match->finished, 'graine 5 : la partie se conclut');
    }

    /**
     * Sur le chemin réel, chaque décision `best_after:` consigne la réponse au meilleur score parmi celles qu'elle a
     * comparées. Borné à {@see self::REAL_STEPS} pas : une partie entière garde tous ses snapshots dans l'unité de
     * travail d'un test, et c'est le journal que ce test lit, pas la fin.
     */
    public function test_the_real_path_journals_the_best_scoring_answer(): void
    {
        $game = $this->game();
        $entityManager = $this->entityManager();
        $entityManager->beginTransaction();

        try {
            $session = $this->playForReal($game, $this->seats($game));
            $this->assertEveryLookAheadKeptTheBestScore($session);
        } finally {
            $entityManager->rollback();
            $entityManager->clear();
        }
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

    private function assertEveryLookAheadKeptTheBestScore(GameSession $session): void
    {
        $decisions = $this->entityManager()->getRepository(SessionDecision::class)->findBy([
            'session' => $session,
            'decidedBy' => 'best_after:uniform',
        ]);

        self::assertNotEmpty($decisions, 'le profil a regardé plus loin au moins une fois');

        foreach ($decisions as $decision) {
            $scores = $decision->getDetail()['scores'] ?? null;
            self::assertIsArray($scores);
            self::assertGreaterThanOrEqual(2, count($scores), 'une comparaison porte au moins deux réponses');

            $best = null;
            foreach ($scores as $id => $entry) {
                if ($best === null || $entry['score'] > $scores[$best]['score']) {
                    $best = $id;
                }
            }

            self::assertSame($best, $decision->getActionId(), 'la réponse consignée est celle du meilleur score');
        }
    }

    /**
     * @param array<int, SeatRequest> $seats
     */
    private function playForReal(Game $game, array $seats): GameSession
    {
        $start = static::getContainer()->get(RiftboundStartGameSession::class);
        \assert($start instanceof RiftboundStartGameSession);
        $play = static::getContainer()->get(GameSessionPlayService::class);
        \assert($play instanceof GameSessionPlayService);

        $session = $start->start($game, $seats, 1, sprintf('plays-everything:%s', uniqid()))->session;

        for ($steps = 0; $steps < self::REAL_STEPS && $play->advance($session) !== null; ++$steps) {
        }

        return $session;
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
