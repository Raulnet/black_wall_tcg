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
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Mulligan\DeclaredMulliganPolicy;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckImporter;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Task-178, entrée 1 — la partie 303 REJOUÉE : `Flame Chompers` se déclenche quand on la
 * défausse** (383.2.c.1, 383.3.a, 383.3.b, 419.3).
 *
 * ```
 * 383.2.c.1. If a Game Object has a Triggered Ability that is active in a specific zone, it is
 *            evaluated and subsequently triggered if it enters that zone at the same time that its
 *            Trigger's condition is met.
 * ```
 *
 * La partie est celle que Raulnet a jouée (session 303 de la base de dev) : même graine, mêmes
 * listes (`Jinx Champion Deck Origin` contre `Garen Proving Grounds`), même identifiant de partie —
 * `riftbound:game:init` rend avec eux un état 0 identique à celui de la 303 au nom du siège près.
 * Le siège 0 rejoue SES décisions acceptées une à une par `POST /action`, les passes
 * `only_legal_action` étant prises par `advance` comme elles l'avaient été ; le siège 1 est le CPU
 * `deck_plan` qui les avait jouées.
 *
 * Jusqu'à la décision 20 de la 303 (`choice:0:p0:ogn-006-298:2`), la partie est la même ; ensuite,
 * la 303 ne posait rien. Ici l'attente `pay` s'ouvre, la rune Fury recyclée (164.2.b — ce que la 303
 * avait tenté à la décision 22) couvre le prix, et la carte entre au Board depuis le Trash.
 *
 * Les listes sont importées dans une transaction ANNULÉE (la base de test n'en porte aucune, la
 * précédente est `MeasuredSeedReplayTest`) : seul l'état 0 en sort, sérialisé dans la session.
 */
final class GameSessionDiscardedTriggerTest extends WebTestCase
{
    private const SEED = 362722959;

    private const MATCH_ID = 'ef1b13a932fdf130';

    private const CHOMPERS = 'p0:ogn-006-298:2';

    private const FURY_RUNE = 'p0:ven-r01:0';

    public function test_the_discarded_flame_chompers_asks_for_its_base_cost_and_enters_the_board(): void
    {
        [$client, $sessionId] = $this->replayTheDiscard();

        $awaiting = $this->projection($client, $sessionId)['awaiting'];
        self::assertSame(AwaitingKind::Pay->value, $awaiting['kind'], '383.3.a — la question est posée');
        self::assertSame(0, $awaiting['seat']);
        self::assertSame(
            ['energy' => 0, 'power' => ['fury' => 1], 'answers' => ['decline']],
            $awaiting['detail'],
            '383.3.b — le prix est [Fury] et le pool ne le couvre pas encore',
        );
        self::assertSame(
            [],
            $this->trashCard($client, $sessionId)['gestures'] ?? null,
            'pas d’entrée « Jouer » tant que le pool ne couvre pas : une offre doit être vraie',
        );

        // 164.2.b — recycler la rune Fury ajoute [Fury] au pool : `pay` entre dans l'offre.
        $this->act($client, $sessionId, 'add:recycle:' . self::FURY_RUNE);
        $projection = $this->projection($client, $sessionId);
        self::assertSame(['pay', 'decline'], $projection['awaiting']['detail']['answers']);

        // E1-T3 — la carte du Trash porte l'entrée que le menu contextuel compose en
        // `basecost:pay:{instance}`, avec le PRIX servi (383.3.b).
        self::assertContains(
            ['kind' => 'basecost', 'rule' => '383.3.a', 'unavailable' => null, 'cost' => ['energy' => 0, 'power' => ['fury' => 1]]],
            $this->trashCard($client, $sessionId)['gestures'] ?? [],
        );

        $this->act($client, $sessionId, 'basecost:pay:' . self::CHOMPERS);

        for ($i = 0; $i < 20 && !$this->onTheBoard($client, $sessionId); $i++) {
            $this->advance($client, $sessionId);
        }

        self::assertTrue($this->onTheBoard($client, $sessionId), '419.3 — « play me » : elle entre au Board');
        self::assertNull($this->trashCard($client, $sessionId), 'et elle a quitté le Trash');
    }

    public function test_declining_leaves_the_card_in_the_trash(): void
    {
        [$client, $sessionId] = $this->replayTheDiscard();

        $this->act($client, $sessionId, 'basecost:decline:' . self::CHOMPERS);

        $projection = $this->projection($client, $sessionId);
        self::assertSame([], $projection['chain']['items'], '383.3.a.2 — elle n’a pas déclenché');
        self::assertNotNull($this->trashCard($client, $sessionId));
    }

    /**
     * Les décisions ACCEPTÉES du siège 0 de la 303, dans l'ordre, jusqu'à la défausse.
     *
     * @return array{KernelBrowser, int}
     */
    private function replayTheDiscard(): array
    {
        [$client, $sessionId] = $this->game();

        foreach ([
            AwaitingKind::Discretionary->value => [
                'add:exhaust:p0:ven-r01:0',
                'add:exhaust:p0:ven-r05:4',
                'play:p0:ogn-003-298:1:base',
            ],
            AwaitingKind::Choice->value => ['choice:0:' . self::CHOMPERS],
        ] as $kind => $actions) {
            $this->advanceUntilAwaiting($client, $sessionId, $kind);
            foreach ($actions as $action) {
                $this->act($client, $sessionId, $action);
            }
        }

        $this->advanceUntilAwaiting($client, $sessionId, AwaitingKind::Pay->value);

        return [$client, $sessionId];
    }

    /** @return array<string, mixed>|null */
    private function trashCard(KernelBrowser $client, int $sessionId): ?array
    {
        foreach ($this->projection($client, $sessionId)['seats'][0]['trash'] as $card) {
            if (($card['instanceId'] ?? null) === self::CHOMPERS) {
                return $card;
            }
        }

        return null;
    }

    private function onTheBoard(KernelBrowser $client, int $sessionId): bool
    {
        $permanents = $this->projection($client, $sessionId)['seats'][0]['permanents'];

        return in_array(self::CHOMPERS, array_column($permanents, 'instanceId'), true);
    }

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
    private function game(): array
    {
        $client = static::createClient();
        $entityManager = $this->entityManager();
        $board = $this->openingState();

        $user = (new User())
            ->setEmail(sprintf('chompers-%d@example.test', random_int(1, 999999999)))
            ->setUsername(sprintf('chompers-%d', random_int(1, 999999999)))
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
        self::assertContains(self::CHOMPERS, $hand);

        return $board;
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
