<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Payment\MostRunesReadyPolicy;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **135.2.e.6.c — une carte BI-DOMAINE se joue en partie, par les deux portes** (task-163).
 *
 * ```
 * 135.2.e.6.c. A [C] shorthand on a card with multiple Domains is processed as any power of that
 *              card's Domains.
 * 357.1.a.     During this step, the card's controller can use activated abilities with the
 *              Reaction tag that Add resources to add Energy and Power to pay the card's costs.
 * ```
 *
 * `Guerilla Warfare` (Mind / Chaos, `[2][C]`) sur une Base qui porte deux runes Fury, une Mind et une
 * Chaos : l'Energy vient des Fury, le Power de la Mind **ou** de la Chaos — deux façons de payer,
 * donc un CHOIX de siège. Un humain le fait en tapant la rune qu'il veut (`POST /action`), une
 * machine par sa politique de paiement nommée (`POST /advance`), et le journal dit laquelle.
 */
final class GameSessionBiDomainPowerTest extends WebTestCase
{
    private const GUERILLA = 'ogn-264-298';

    private const FURY_RUNE = 'ogn-007-298';

    private const MIND_RUNE = 'ogn-089-298';

    private const CHAOS_RUNE = 'ogn-166-298';

    private const MAX_STEPS = 40;

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /**
     * **Le joueur pose, l'attente dit « 1 Power Mind OU Chaos », il tape la Chaos, la carte part.**
     *
     * `powerOneOf` est la clef du reste-à-payer d'un `[C]` bi-domaine (`RiftboundPlayCardAction`
     * `#la-cinquieme-clef`) ; le journal du tap qui achève le jeu porte la rune choisie
     * (`actionId`) et celle qu'il n'a pas prise (`alternatives`).
     */
    public function test_a_player_pays_the_bi_domain_power_with_the_rune_he_taps(): void
    {
        [$client, $sessionId, $users] = $this->game(SeatController::Human);
        $client->loginUser($users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::GUERILLA.':0');

        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Pay->value, $projection['awaiting']['kind'], 'rule 445');
        self::assertSame(
            ['energy' => 2, 'power' => [], 'powerOneOf' => ['domains' => ['chaos', 'mind'], 'amount' => 1]],
            $projection['awaiting']['detail'],
            'rule 135.2.e.6.c : un Power de l’un OU de l’autre, jamais « un de chaque »',
        );

        $this->act($client, $sessionId, 'add:exhaust:p0:'.self::FURY_RUNE.':0');
        $this->act($client, $sessionId, 'add:exhaust:p0:'.self::FURY_RUNE.':1');
        $this->act($client, $sessionId, 'add:recycle:p0:'.self::CHAOS_RUNE.':3');

        $journal = $this->journal($client, $sessionId);
        $last = $journal[count($journal) - 1];

        self::assertSame('add:recycle:p0:'.self::CHAOS_RUNE.':3', $last['actionId'], 'la rune choisie');
        self::assertContains(
            'add:recycle:p0:'.self::MIND_RUNE.':2',
            array_column($last['alternatives'], 'id'),
            'rule 357.1.a : l’autre rune qui convenait',
        );
        self::assertSame(self::GUERILLA, $last['detail']['played']['cardId'] ?? null, 'le tap a achevé le jeu');
        self::assertTrue($last['detail']['played']['paid']);
    }

    /**
     * **Une machine joue la même carte sans qu'on lui demande rien**, et sa politique de paiement
     * nommée choisit entre la Mind et la Chaos — ce que le journal consigne, avec l'autre en
     * alternative.
     */
    public function test_a_cpu_seat_plays_it_and_its_payment_policy_names_the_rune(): void
    {
        [$client, $sessionId] = $this->game(SeatController::Cpu);

        $steps = $this->walk($client, $sessionId);
        $actions = array_map(static fn (array $s): string => (string) $s['actionId'], $steps);
        $play = array_search('play:p0:'.self::GUERILLA.':0', $actions, true);
        self::assertIsInt($play, 'rule 353 : la carte bi-domaine est offerte, et jouée');

        $recycles = array_values(array_filter(
            array_slice($steps, 0, $play),
            static fn (array $s): bool => str_starts_with((string) $s['actionId'], 'add:recycle:'),
        ));
        self::assertCount(1, $recycles, 'un seul Power dû');
        self::assertSame(MostRunesReadyPolicy::NAME, $recycles[0]['decidedBy'], 'la politique nomme la rune');
        self::assertContains(
            (string) $recycles[0]['actionId'],
            ['add:recycle:p0:'.self::MIND_RUNE.':2', 'add:recycle:p0:'.self::CHAOS_RUNE.':3'],
            'rule 135.2.e.6.c : une rune de l’un de ses domaines',
        );
        self::assertSame('play:p0:'.self::GUERILLA.':0', $recycles[0]['detail']['paysFor'] ?? null);
    }

    protected function tearDown(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        foreach ($this->sessionIds as $id) {
            $session = $entityManager->find(GameSession::class, $id);
            if ($session !== null) {
                $entityManager->remove($session);
            }
        }
        foreach ($this->userIds as $id) {
            $user = $entityManager->find(User::class, $id);
            if ($user !== null) {
                $entityManager->remove($user);
            }
        }
        $entityManager->flush();

        $this->sessionIds = [];
        $this->userIds = [];

        parent::tearDown();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function walk(KernelBrowser $client, int $sessionId): array
    {
        $steps = [];
        $seq = 0;

        for ($guard = 0; $guard < self::MAX_STEPS; $guard++) {
            $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), ['seq' => $seq]);
            self::assertResponseIsSuccessful();

            $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
            $step = $body['data']['step'];
            if ($step === null) {
                break;
            }

            $steps[] = $step;
            $seq = $step['sequence'];

            if (str_starts_with((string) $step['actionId'], 'play:')) {
                break;
            }
        }

        return $steps;
    }

    /**
     * @return array{0: KernelBrowser, 1: int, 2: list<User>}
     */
    private function game(SeatController $controller): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->skipWithoutCorpus($entityManager);

        $users = [];
        foreach ([0, 1] as $position) {
            $suffix = random_int(1, 999999999);
            $user = (new User())
                ->setEmail(sprintf('bi-domain-%d-%d@example.test', $position, $suffix))
                ->setUsername(sprintf('bi-domain-%d-%d', $position, $suffix))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->userIds[] = (int) $user->getId();
            $users[] = $user;
        }

        $board = $this->boardWithGuerilla();
        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())->setPosition($position)->setController($controller);
            $controller === SeatController::Human
                ? $seat->setUser($users[$position])
                : $seat->setBehaviour(RiftboundSeatPolicyResolver::DEFAULT);
            $session->addSeat($seat);
        }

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
        $this->sessionIds[] = (int) $session->getId();

        if ($controller === SeatController::Cpu) {
            $client->loginUser($users[0]);
        }

        return [$client, (int) $session->getId(), $users];
    }

    private function boardWithGuerilla(): Boardgame
    {
        $board = Boardgame::newDuel('m-bi-domain', 'Seat zero', 'Seat one', rngSeed: 163);

        $board->player(0)->hand->add($this->instance(0, self::GUERILLA, ZoneId::Hand));
        foreach ([self::FURY_RUNE, self::FURY_RUNE, self::MIND_RUNE, self::CHAOS_RUNE] as $copy => $rune) {
            $board->player(0)->base->add($this->instance(0, $rune, ZoneId::Base, $copy));
        }

        $board->setBattlefields([
            new Battlefield($this->instance(0, self::FURY_RUNE, ZoneId::Battlefield, 200)),
            new Battlefield($this->instance(1, self::FURY_RUNE, ZoneId::Battlefield, 201)),
        ]);

        foreach ([0, 1] as $seat) {
            for ($i = 0; $i < 10; $i++) {
                $board->player($seat)->mainDeck->add(new CardInstance(
                    sprintf('p%d:deck-%d:0', $seat, $i),
                    sprintf('deck-%d', $i),
                    $seat,
                    $seat,
                    ZoneId::MainDeck,
                ));
            }
        }

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    private function act(KernelBrowser $client, int $sessionId, string $actionId): void
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);
        self::assertResponseIsSuccessful();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function journal(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        self::assertResponseIsSuccessful();

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'];
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)
            ['data']['projection'];
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $found = $entityManager->getRepository(CardRiftbound::class)
            ->findBy(['originId' => [self::GUERILLA, self::FURY_RUNE, self::MIND_RUNE, self::CHAOS_RUNE]]);

        if (count($found) !== 4) {
            self::markTestSkipped('Corpus Riftbound absent de la base — `make db-test` d’abord.');
        }
    }

    private function riftbound(): \App\Core\Game\Entity\Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('Jeu riftbound absent de la base — `make db-test` d’abord.');
        }

        return $game;
    }
}
