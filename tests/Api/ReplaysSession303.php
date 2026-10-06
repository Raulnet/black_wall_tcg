<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Mulligan\DeclaredMulliganPolicy;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckImporter;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * **La partie 303 de la base de dev, remontée par `POST /action`** — task-178, entrées 1 et 2.
 *
 * Même graine, mêmes listes (`Jinx Champion Deck Origin` contre `Garen Proving Grounds`), même
 * identifiant de partie : `riftbound:game:init` rend avec eux un état 0 identique à celui de la 303
 * au nom du siège près. Le siège 0 est humain et rejoue les décisions acceptées de Raulnet ; le
 * siège 1 est le CPU `deck_plan` qui avait joué les siennes.
 *
 * Les listes sont importées dans une transaction ANNULÉE (la base de test n'en porte aucune) : seul
 * l'état 0 en sort, sérialisé dans la session. Les deux Mulligans de la 303 y sont DÉCLARÉS
 * (`declared:0,1` et `declared:1,2`), seules décisions qui exigeraient la liste d'un siège CPU.
 *
 * @phpstan-require-extends \Symfony\Bundle\FrameworkBundle\Test\WebTestCase
 */
trait ReplaysSession303
{
    private const SEED = 362722959;

    private const MATCH_ID = 'ef1b13a932fdf130';

    /** @return array<string, mixed> */
    private function advanceUntilAwaiting(KernelBrowser $client, int $sessionId, string $kind): array
    {
        for ($i = 0; $i < 60; $i++) {
            $projection = $this->projection($client, $sessionId);
            if ($projection['awaiting']['kind'] === $kind && $projection['awaiting']['seat'] === 0) {
                /** @var array<string, mixed> $awaiting */
                $awaiting = $projection['awaiting'];

                return $awaiting;
            }

            $this->advance($client, $sessionId);
        }

        self::fail(sprintf('L’attente « %s » du siège 0 n’a jamais été atteinte.', $kind));
    }

    /** @return array<string, mixed> */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        /** @var array{data: array{projection: array<string, mixed>}} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload['data']['projection'];
    }

    private function act(KernelBrowser $client, int $sessionId, string $actionId): void
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);

        self::assertResponseIsSuccessful($actionId . ' — ' . $client->getResponse()->getContent());
    }

    private function advance(KernelBrowser $client, int $sessionId): void
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
        ]);
        self::assertResponseIsSuccessful();
    }

    /** @return array{KernelBrowser, int} */
    private function game(string $who = 'session303'): array
    {
        $client = static::createClient();
        $entityManager = $this->entityManager();
        $board = $this->openingState();

        $user = (new User())
            ->setEmail(sprintf('%s-%d@example.test', $who, random_int(1, 999999999)))
            ->setUsername(sprintf('%s-%d', $who, random_int(1, 999999999)))
            ->setPassword('x')
        ;
        $entityManager->persist($user);

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed(self::SEED)
            ->setStatus(SessionStatus::InProgress)
        ;
        $session->addSeat((new GameSessionSeat())->setPosition(0)->setController(SeatController::Human)->setUser($user));
        $session->addSeat((new GameSessionSeat())->setPosition(1)->setController(SeatController::Cpu)->setBehaviour('deck_plan'));

        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);
        $session->addSnapshot(
            (new GameSnapshot())
                ->setSequence(0)
                ->setState($state)
                ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
                ->setTurnNumber($board->turnNumber())
                ->setPhase($board->currentPhase()->value),
        );

        $entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $entityManager->persist($seat);
        }
        foreach ($session->getSnapshots() as $snapshot) {
            $entityManager->persist($snapshot);
        }
        $entityManager->flush();

        $client->loginUser($user);

        return [$client, (int) $session->getId()];
    }

    /**
     * L'état 0 de la 303 : les deux listes du corpus importées puis ANNULÉES, et la mise en place
     * de `riftbound:game:init` (`RiftboundGameSetup`, arrêtée avant la 117).
     */
    private function openingState(): Boardgame
    {
        $game = $this->riftbound();
        $entityManager = $this->entityManager();
        $entityManager->beginTransaction();

        try {
            $this->reprint($game);
            [$jinx, $garen] = $this->import($game, 'jinx_champion_deck_origin', 'garen_proving_grounds');
            $setup = static::getContainer()->get(RiftboundGameSetup::class);
            \assert($setup instanceof RiftboundGameSetup);
            // 117 — les deux Mulligans de la 303, déclarés : `declared:0,1` (siège 0) et `declared:1,2`
            // (le CPU, `unplayable_first_turn`). Ce sont les seules décisions qui exigent la liste
            // d'un siège CPU (`RiftboundAdvanceSession::deckOf()`), et la transaction est annulée.
            $board = $setup->setUp(self::MATCH_ID, self::SEED, $jinx, $garen, mulliganPolicies: [
                0 => new DeclaredMulliganPolicy([0, 1]),
                1 => new DeclaredMulliganPolicy([1, 2]),
            ])->game;
        } finally {
            $entityManager->rollback();
            $entityManager->clear();
        }

        // La main de la 303 après sa 117, lue dans sa base : les deux cartes que la décision 15 joue
        // et que la décision 20 défausse.
        $hand = array_map(static fn ($card): string => $card->instanceId, $board->player(0)->hand->cards());
        self::assertContains('p0:ogn-003-298:1', $hand, 'la graine et les listes rendent la main de la 303');
        self::assertContains('p0:ogn-006-298:2', $hand, 'Flame Chompers, que la décision 20 défausse');

        return $board;
    }

    /**
     * The printings a test adds to the corpus BEFORE the lists are imported, inside the same
     * annulled transaction — none here; `GameSessionReprintedRuneTest` overrides it (task-188, T0).
     */
    private function reprint(Game $game): void
    {
    }

    /** @return array{Deck, Deck} */
    private function import(Game $game, string $deckOne, string $deckTwo): array
    {
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(is_string($projectDir));
        $root = $projectDir . '/src/Plugin/Riftbound/Resources/Decks/';
        $importer = static::getContainer()->get(RiftboundDeckImporter::class);
        \assert($importer instanceof RiftboundDeckImporter);

        $report = $importer->import([$root . $deckOne . '.txt', $root . $deckTwo . '.txt'], $game);
        self::assertSame([], $report->failures);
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

    private function riftbound(): Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        return $games->findOneBy(['slug' => 'riftbound'])
            ?? self::markTestSkipped('Jeu Riftbound absent de la base — `make db-test` d’abord.');
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
