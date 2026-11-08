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
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Le geste joueur de `Fox-Fire` par le vrai chemin de session** (task-161) — le plateau « pré-monté »
 * que le cadrage demande. Aucune des 37 listes ne porte la carte, donc le plateau est monté ici plutôt
 * que par `app:e2e:stage` (Livrée, écart nommé) ; les gestes passent par `POST /action` comme ceux du
 * navigateur. `Guerilla Warfare` n'a pas de geste de main à rejouer : son coût bi-domaine n'est pas
 * représentable (`CardCost` `#domaine`, `FoxFireAndGuerillaWarfareTest`).
 */
final class GameSessionFoxFireTest extends WebTestCase
{
    private const FOX_FIRE = 'ogn-256-298';

    private const ONE = 'ogn-271-298';

    private const THREE = 'ogn-175-298';

    private const FIVE = 'ogn-049-298';

    public function test_fox_fire_designates_a_group_under_its_total_might_and_kills_it(): void
    {
        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:fox', self::FOX_FIRE, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(3);
        [$client, $sessionId] = $this->game($board, [0]);

        $this->act($client, $sessionId, 'play:p0:fox');
        $offered = $this->playUntilTheChainIsEmpty($client, $sessionId, ['p1:three', 'p1:one']);

        self::assertNotContains('p1:five', $offered, 'rule 355.10.b / 355.16 : la 5 [M] n’est jamais offerte');
        $trash = array_keys($this->cardsIn($this->state($client, $sessionId)['players'][1]['trash']));
        self::assertContains('p1:three', $trash, 'rule 429');
        self::assertContains('p1:one', $trash, 'rule 429');
        self::assertNotContains('p1:five', $trash);
    }

    /**
     * **355.11.b (task-175) — le sous-ensemble, par le chemin du navigateur** : `Fox-Fire` finalisé sur
     * 3 + 1 [M], la Recrue pompée à 2 avant la résolution. L'attente est une question de CIBLE (la forme
     * de la 355.13) : les cibles d'origine en candidates ; « s'arrêter » n'est pas servi tant qu'une cible d'origine peut
     * rejoindre le sous-ensemble (355.11.b.1, task-225).
     */
    public function test_a_group_that_no_longer_fits_serves_a_subset_question(): void
    {
        $board = $this->board();
        $board->chain()->zone->add(new CardInstance('p0:fox', self::FOX_FIRE, 0, 0, ZoneId::Chain));
        $board->pushChainItem(new ChainItem('p0:fox', 0, ChainItemKind::Spell, ChainItemStatus::Finalized, [
            ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p1:three',
            ChainItem::TARGET_CHOICE_PREFIX . ':0:1' => 'p1:one',
            ChainItem::TARGET_CHOICE_PREFIX . ':0:done' => true,
        ], origin: ZoneId::Hand));
        $board->addActiveEffect(new ActiveEffect(null, 'p1:one', EffectLayer::Arithmetic, ModifierOperation::Increase, 1, EffectDuration::ThisTurn));
        $board->grantPriorityTo(1);
        [$client, $sessionId] = $this->game($board, [0]);

        for ($i = 0; $i < 10 && ($this->projection($client, $sessionId)['awaiting']['kind'] ?? null) !== 'target'; ++$i) {
            $awaiting = $this->projection($client, $sessionId)['awaiting'];
            ($awaiting['kind'] ?? null) === 'reaction' && ($awaiting['seat'] ?? null) === 0
                ? $this->act($client, $sessionId, 'chain:pass_priority')
                : $this->advance($client, $sessionId);
        }

        $awaiting = $this->projection($client, $sessionId)['awaiting'];
        self::assertSame('target', $awaiting['kind'], 'rule 355.11.b');
        self::assertSame(0, $awaiting['seat']);
        self::assertSame(['p1:one', 'p1:three'], array_column($awaiting['detail']['candidates'], 'instanceId'), 'les cibles d’origine seules');
        self::assertNull($awaiting['detail']['answers'] ?? null, 'rule 355.11.b.1 (task-225) : zéro n’est pas maximal, « s’arrêter » n’est pas servi');

        $this->act($client, $sessionId, 'target:0:p1:three');

        for ($i = 0; $i < 10 && $this->state($client, $sessionId)['chain']['items'] !== []; ++$i) {
            $this->advance($client, $sessionId);
        }

        $trash = array_keys($this->cardsIn($this->state($client, $sessionId)['players'][1]['trash']));
        self::assertContains('p1:three', $trash, 'rule 429 : le sous-ensemble');
        self::assertNotContains('p1:one', $trash);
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
            $served = array_filter($ids, static fn (string $id): bool => str_ends_with($id, ':done')) !== [];
            self::assertSame($served, in_array('done', $awaiting['detail']['answers'] ?? [], true), 'rule 355.13');
            $answered = $answered || $served;
            $offered = [...$offered, ...array_column($targets, 'instanceId')];
            $this->act($client, $sessionId, $this->nextTarget($targets, $wanted) ?? 'chain:pass_priority');
        }

        self::assertTrue($answered, 'task-172 — `done` a été servi au moins une fois');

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

        foreach ($targets as $target) {
            if (str_ends_with((string) $target['id'], ':done')) {
                return (string) $target['id'];
            }
        }

        return null;
    }

    /** Le siège 0 contrôle le Battlefield 0, où l'adversaire a 1, 3 et 5 [M]. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-161-session', 'Seat zero', 'Seat one', rngSeed: 161);

        for ($i = 0; $i < 6; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck' . $i, self::THREE, 0, 0, ZoneId::MainDeck));
            $board->player(1)->mainDeck->add(new CardInstance('p1:deck' . $i, self::THREE, 1, 1, ZoneId::MainDeck));
        }

        $here = new Battlefield(new CardInstance('bf:0', self::THREE, 0, 0, ZoneId::BattlefieldZone), controllerIndex: 0);
        $here->units->add(new CardInstance('p1:one', self::ONE, 1, 1, ZoneId::Battlefield));
        $here->units->add(new CardInstance('p1:three', self::THREE, 1, 1, ZoneId::Battlefield));
        $here->units->add(new CardInstance('p1:five', self::FIVE, 1, 1, ZoneId::Battlefield));
        $board->setBattlefields([$here, new Battlefield(new CardInstance('bf:1', self::THREE, 1, 1, ZoneId::BattlefieldZone), controllerIndex: 1)]);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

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
            ->setEmail(sprintf('fox-%d@example.test', random_int(1, 999999999)))
            ->setUsername(sprintf('fox-%d', random_int(1, 999999999)))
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
        $wanted = [self::FOX_FIRE, self::ONE, self::THREE, self::FIVE];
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
