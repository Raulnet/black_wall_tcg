<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **420.3 / 359.3 — un sort joué EN RÉSOLUTION, par le vrai chemin de session** (task-161,
 * `Kai'Sa, Evolutionary`) : la résolution extérieure parque, le sort suit son Process of Play et
 * résout, puis la résolution reprend — sans qu'aucun pas ne gèle.
 */
final class GameSessionSpellPlayedInResolutionTest extends WebTestCase
{
    private const KAISA = 'ogn-112-298';

    private const RAY = 'ogn-009-298';

    /** `Retreat` — 1 Energy, aucun Power : « *Return a friendly unit to its owner's hand.* » */
    private const RETREAT = 'ogn-104-298';

    private const THE_RETREAT = 'p0:ogn-104-298:0';

    private const HOMEBOUND = 'p0:ogn-175-298:2';

    private const UNIT = 'ogn-175-298';

    private const THE_RAY = 'p0:ogn-009-298:0';

    public function test_a_cpu_seat_declines_the_you_may_and_the_chain_still_empties(): void
    {
        [$client, $sessionId] = $this->game($this->kaisaBoard(), []);

        $actions = [];
        for ($i = 0; $i < 60 && $this->state($client, $sessionId)['chain']['items'] !== []; ++$i) {
            $step = $this->advance($client, $sessionId);
            $actions[] = (string) ($step['actionId'] ?? 'none');
        }

        $state = $this->state($client, $sessionId);
        self::assertSame([], $state['chain']['items'], 'la Chain se vide : ' . implode(', ', $actions));
        self::assertArrayNotHasKey(self::THE_RAY, $this->cardsIn($state['players'][0]['trash']), 'rule 417 : « Then recycle it »');
        self::assertArrayHasKey(self::THE_RAY, $this->cardsIn($state['players'][0]['mainDeck']));
    }

    public function test_a_human_accepts_the_spell_names_its_target_and_the_resolution_resumes(): void
    {
        [$client, $sessionId] = $this->game($this->kaisaBoard(self::RETREAT), [0]);

        $trace = [];
        for ($i = 0; $i < 40 && $this->state($client, $sessionId)['chain']['items'] !== []; ++$i) {
            $awaiting = $this->projection($client, $sessionId)['awaiting'] ?? [];

            if (!is_array($awaiting) || ($awaiting['seat'] ?? null) !== 0) {
                $step = $this->advance($client, $sessionId);
                $trace[] = (string) ($step['actionId'] ?? 'none');

                continue;
            }

            $answer = $this->answer(Boardgame::fromArray($this->state($client, $sessionId)));
            $trace[] = $answer;
            $this->act($client, $sessionId, $answer);
        }

        $state = $this->state($client, $sessionId);
        $trail = implode(', ', $trace);
        self::assertSame([], $state['chain']['items'], $trail);
        self::assertContains('chain:resume_resolution', $trace, 'la résolution parquée reprend : ' . $trail);
        self::assertArrayHasKey(self::HOMEBOUND, $this->cardsIn($state['players'][0]['hand']), 'rule 420.3 : le sort a résolu — ' . $trail);
        self::assertArrayHasKey(self::THE_RETREAT, $this->cardsIn($state['players'][0]['mainDeck']), 'rule 417 : « Then recycle it »');
        self::assertSame(0, $state['players'][0]['energy'], 'rule 356.1.b.2 : rien n’a été payé en Energy');
    }

    /** Le geste du siège 0 sur ce plateau, lu par les énumérateurs du moteur. */
    private function answer(Boardgame $board): string
    {
        $action = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($action instanceof RiftboundPlayCardAction);

        foreach (array_column($action->pendingResolutionCosts($board), 'id') as $id) {
            if (str_contains((string) $id, 'accept')) {
                return (string) $id;
            }
        }

        foreach ($action->pendingTargets($board) as $target) {
            if ($target['instanceId'] === self::HOMEBOUND) {
                return (string) $target['id'];
            }
        }

        return 'chain:pass_priority';
    }

    /**
     * La capacité de `Kai'Sa` est sur la Chain, finalisée, sa cible posée : `Hextech Ray` au Trash
     * du siège 0, qui a 2 points et un [Fury] ; une unité ennemie au Battlefield 0.
     */
    private function kaisaBoard(string $spell = self::RAY): Boardgame
    {
        $board = Boardgame::newDuel('m-kaisa-session', 'Seat zero', 'Seat one', rngSeed: 161);

        for ($i = 0; $i < 6; ++$i) {
            $board->player(0)->mainDeck->add($this->instance(0, self::UNIT, ZoneId::MainDeck, 30 + $i));
            $board->player(1)->mainDeck->add($this->instance(1, self::UNIT, ZoneId::MainDeck, 40 + $i));
        }

        $here = new Battlefield($this->instance(0, self::UNIT, ZoneId::BattlefieldZone, 90), controllerIndex: 0);
        $here->units->add($this->instance(0, self::KAISA, ZoneId::Battlefield, 0));
        $here->units->add($this->instance(1, self::UNIT, ZoneId::Battlefield, 1));
        $board->setBattlefields([$here, new Battlefield($this->instance(1, self::UNIT, ZoneId::BattlefieldZone, 93), controllerIndex: 1)]);
        $board->player(0)->trash->add($this->instance(0, $spell, ZoneId::Trash, 0));
        $board->player(0)->base->add($this->instance(0, self::UNIT, ZoneId::Base, 2));
        $board->player(0)->addPoints(2);
        $board->player(0)->addPower('fury');

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->pushChainItem(new ChainItem(
            'p0:' . self::KAISA . ':0',
            0,
            ChainItemKind::Ability,
            ChainItemStatus::Finalized,
            [ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p0:' . $spell . ':0'],
            sourceAbilityIndex: 1,
        ));
        $board->grantPriorityTo(0);

        return $board;
    }

    /** @return array<string, mixed> */
    private function cardsIn(mixed $zone): array
    {
        $cards = [];
        foreach (is_array($zone) ? ($zone['cards'] ?? $zone) : [] as $card) {
            if (is_array($card) && isset($card['instanceId'])) {
                $cards[(string) $card['instanceId']] = $card;
            }
        }

        return $cards;
    }

    /** @return array<string, mixed> */
    private function act(KernelBrowser $client, int $sessionId, string $actionId): array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);

        self::assertResponseIsSuccessful($actionId . ' ' . $client->getResponse()->getContent());

        /** @var array<string, mixed> $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload;
    }

    /** @return array<string, mixed>|null */
    private function advance(KernelBrowser $client, int $sessionId): ?array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
        ]);
        self::assertResponseIsSuccessful((string) $client->getResponse()->getContent());

        /** @var array{data: array{step: array<string, mixed>|null}} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload['data']['step'];
    }

    /** @return array<string, mixed> */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        /** @var array{projection: array<string, mixed>} $data */
        $data = $this->stateAndProjection($client, $sessionId);

        return $data['projection'];
    }

    /** @return array<string, mixed> */
    private function state(KernelBrowser $client, int $sessionId): array
    {
        /** @var array{state: array<string, mixed>} $data */
        $data = $this->stateAndProjection($client, $sessionId);

        return $data['state'];
    }

    /** @return array<string, mixed> */
    private function stateAndProjection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        /** @var array{data: array<string, mixed>} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload['data'];
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    /**
     * @param list<int> $humanSeats
     *
     * @return array{KernelBrowser, int}
     */
    private function game(Boardgame $board, array $humanSeats): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        $user = (new User())
            ->setEmail(sprintf('kaisa-%d@example.test', random_int(1, 999999999)))
            ->setUsername(sprintf('kaisa-%d', random_int(1, 999999999)))
            ->setPassword('x')
        ;
        $entityManager->persist($user);
        $entityManager->flush();

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())->setPosition($position);
            if (in_array($position, $humanSeats, true)) {
                $seat->setController(SeatController::Human)->setUser($user);
            } else {
                $seat->setController(SeatController::Cpu)->setBehaviour('deck_plan');
            }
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

        $client->loginUser($user);

        return [$client, (int) $session->getId()];
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $wanted = [self::KAISA, self::RAY, self::RETREAT, self::UNIT];
        $found = $entityManager->getRepository(CardRiftbound::class)->findBy(['originId' => $wanted]);

        if (count($found) !== count($wanted)) {
            self::markTestSkipped('Corpus Riftbound absent de la base — `make db-test` d’abord.');
        }
    }

    private function riftbound(): \App\Core\Game\Entity\Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        return $games->findOneBy(['slug' => 'riftbound'])
            ?? self::markTestSkipped('Jeu Riftbound absent de la base.');
    }
}
