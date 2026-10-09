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
 * **Le geste joueur de `Mystic Reversal` par le vrai chemin de session** (task-162) : répondre à un sort
 * adverse. Aucune liste ne porte la carte, donc le plateau est monté ici — `Blast of Power` du siège CPU
 * sur la Chain, visant l'unité du siège humain — et les gestes passent par `POST /action` comme ceux du
 * navigateur : jouer `Mystic Reversal` sur le sort, puis en refaire la cible sous l'attente `target`.
 */
final class GameSessionMysticReversalTest extends WebTestCase
{
    private const MYSTIC_REVERSAL = 'ogn-080-298';

    private const BLAST = 'ogs-012-024';

    private const UNIT = 'ogn-175-298';

    public function test_the_human_steals_the_spell_and_retargets_it_onto_the_enemy_unit(): void
    {
        [$client, $sessionId] = $this->game($this->board(), [0]);

        $this->act($client, $sessionId, 'play:p0:reversal');
        $offered = $this->playUntilTheChainIsEmpty($client, $sessionId, ['p1:blast', 'p1:theirs']);

        self::assertContains('p1:theirs', $offered, 'rule 751 : la cible se refait sur l’offre courante');
        $state = $this->state($client, $sessionId);
        $theirTrash = array_keys($this->cardsIn($state['players'][1]['trash']));
        self::assertContains('p1:theirs', $theirTrash, 'rule 429 : la nouvelle cible');
        self::assertContains('p1:blast', $theirTrash, 'rule 359.3.d : au Trash de son propriétaire');
        self::assertNotContains('p0:mine', array_keys($this->cardsIn($state['players'][0]['trash'])));
    }

    /**
     * Répond aux questions du siège 0 dans l'ordre voulu, fait avancer le reste, jusqu'à ce que la
     * Chain soit vide. Rend toutes les candidates qu'une question de cible a offertes.
     *
     * @param list<string> $wanted
     *
     * @return list<string>
     */
    private function playUntilTheChainIsEmpty(KernelBrowser $client, int $sessionId, array $wanted): array
    {
        $offered = [];
        $answered = false;

        for ($i = 0; $i < 40; ++$i) {
            $state = $this->state($client, $sessionId);
            $awaiting = $this->projection($client, $sessionId)['awaiting'] ?? [];

            if ($state['chain']['items'] === [] && ($awaiting['kind'] ?? null) !== 'target') {
                break;
            }

            if (!is_array($awaiting) || ($awaiting['seat'] ?? null) !== 0) {
                $this->advance($client, $sessionId);

                continue;
            }

            $action = static::getContainer()->get(RiftboundPlayCardAction::class);
            \assert($action instanceof RiftboundPlayCardAction);
            $targets = $action->pendingTargets(Boardgame::fromArray($state));
            // task-172 — la réponse sans objet de l'offre est SERVIE en verbe, et seulement quand
            // l'offre la porte (ADR 0101) : l'écran ne la dessine pas en dur.
            $ids = array_map(static fn (array $t): string => (string) $t['id'], $targets);
            $served = array_filter($ids, static fn (string $id): bool => str_ends_with($id, ':keep')) !== [];
            self::assertSame($served, in_array('keep', $awaiting['detail']['answers'] ?? [], true), 'rule 753');
            $answered = $answered || $served;
            $offered = [...$offered, ...array_column($targets, 'instanceId')];
            $this->act($client, $sessionId, $this->nextTarget($targets, $wanted) ?? 'chain:pass_priority');
        }

        self::assertTrue($answered, 'task-172 — `keep` a été servi au moins une fois');

        return array_values(array_unique($offered));
    }

    /**
     * @param list<array<string, mixed>> $targets
     * @param list<string>               $wanted
     */
    private function nextTarget(array $targets, array $wanted): ?string
    {
        foreach ($wanted as $instanceId) {
            foreach ($targets as $target) {
                if (($target['instanceId'] ?? null) === $instanceId) {
                    return (string) $target['id'];
                }
            }
        }

        return null;
    }

    /**
     * Le siège 1 a joué `Blast of Power` sur l'unité du siège 0, à un Battlefield où il a la sienne ;
     * le siège 0 a Priority, `Mystic Reversal` en main et de quoi le payer.
     */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-162-session', 'Seat zero', 'Seat one', rngSeed: 162, firstPlayerIndex: 1);

        for ($i = 0; $i < 6; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck' . $i, self::UNIT, 0, 0, ZoneId::MainDeck));
            $board->player(1)->mainDeck->add(new CardInstance('p1:deck' . $i, self::UNIT, 1, 1, ZoneId::MainDeck));
        }

        $here = new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone));
        $here->units->add(new CardInstance('p0:mine', self::UNIT, 0, 0, ZoneId::Battlefield));
        $here->units->add(new CardInstance('p1:theirs', self::UNIT, 1, 1, ZoneId::Battlefield));
        $board->setBattlefields([$here, new Battlefield(new CardInstance('bf:1', self::UNIT, 1, 1, ZoneId::BattlefieldZone))]);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $board->player(0)->hand->add(new CardInstance('p0:reversal', self::MYSTIC_REVERSAL, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(4);
        $board->player(0)->addPower('calm', 3);
        $board->chain()->zone->add(new CardInstance('p1:blast', self::BLAST, 1, 1, ZoneId::Chain));
        $board->pushChainItem(new ChainItem(
            'p1:blast',
            1,
            ChainItemKind::Spell,
            ChainItemStatus::Finalized,
            [ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p0:mine'],
            origin: ZoneId::Hand,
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
            ->setEmail(sprintf('reversal-%d@example.test', random_int(1, 999999999)))
            ->setUsername(sprintf('reversal-%d', random_int(1, 999999999)))
            ->setPassword('x')
        ;
        $entityManager->persist($user);
        $entityManager->flush();

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->rngSeed)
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
        $wanted = [self::MYSTIC_REVERSAL, self::BLAST, self::UNIT];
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
