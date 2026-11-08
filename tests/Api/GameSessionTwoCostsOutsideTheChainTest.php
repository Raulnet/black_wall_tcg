<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Action\AppliedMoveCosts;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Replacement\KillsWeakestFriendlyUnitPolicy;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Replacement\ReplacementQuestion;
use App\Plugin\Riftbound\Game\Replacement\ReplacementSite;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundAdvanceSession;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundReplacementChoice;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Task-229 — les deux coûts hors Chain, répondus par un siège CPU sur le vrai chemin de session** (ADR 0065 : un
 * aveu nommé dans `decided_by`, jamais la bonne politique) : la taxe de `Gravity Field` (204.4.b — il tape, puis
 * paie) et le Kill de `Mordekaiser, Twice Slain` (⚖️ n°4 en B — l'unité amie la plus faible).
 *
 * La question est posée d'avance sur le plateau, sans geste à rejouer : ce qui est éprouvé est la RÉPONSE du siège
 * CPU et sa ligne de journal ; le pas rejoué l'est par `GravityFieldTest` et `MordekaiserTwiceSlainTest`.
 */
final class GameSessionTwoCostsOutsideTheChainTest extends WebTestCase
{
    private const GRAVITY_FIELD = 'rad-062-167';

    private const MORDEKAISER = 'rad-020-167';

    /** `Recruit (DE)` — 1 Might. */
    private const RECRUIT = 'ogn-271-298';

    /** `Shipyard Skulker` — 3 Might. */
    private const SKULKER = 'ogn-175-298';

    /** `Fury Rune`. */
    private const RUNE = 'ogn-007-298';

    private const SMALL_SPELL = 'ogn-083-298';

    public function test_a_cpu_seat_taps_to_cover_the_tax_then_pays_it(): void
    {
        $board = $this->board();
        $unit = new CardInstance('p1:unit', self::SKULKER, 1, 1, ZoneId::Base);
        $board->player(1)->base->add($unit);
        foreach ([0, 1] as $i) {
            $board->player(1)->base->add(new CardInstance('p1:rune:' . $i, self::RUNE, 1, 1, ZoneId::Base));
        }
        $key = AppliedMoveCosts::decisionKey($unit, PlayLocation::battlefield(0));
        $board->replacementChoices()->ask(new ReplacementQuestion($key, 1, null, null, ReplacementSite::AppliedCost, 'p0:field'));

        [$client, $sessionId] = $this->game($board);

        $accepted = null;
        for ($i = 0; $i < 4 && $accepted === null; ++$i) {
            $step = $this->advance($client, $sessionId);
            $accepted = ($step['actionId'] ?? null) === RiftboundReplacementChoice::acceptActionId($key) ? $step : null;
        }

        self::assertNotNull($accepted, 'rule 204.4.b : il tape ses runes, puis paie');
        self::assertSame(RiftboundAdvanceSession::PAYS_APPLIED_COST_IT_COVERS, $this->decision($sessionId, RiftboundReplacementChoice::acceptActionId($key))?->getDecidedBy(), 'ADR 0065');
        self::assertNotNull($this->decision($sessionId, 'add:exhaust:p1:rune:0') ?? $this->decision($sessionId, 'add:recycle:p1:rune:0') ?? $this->decision($sessionId, 'add:exhaust:p1:rune:1') ?? $this->decision($sessionId, 'add:recycle:p1:rune:1'), 'rule 445.2.c : un tap consigné');
    }

    public function test_a_cpu_seat_kills_its_weakest_friendly_unit_to_save_mordekaiser(): void
    {
        $board = $this->board();
        $field = $board->battlefieldAt(0);
        foreach ([['p1:morde', self::MORDEKAISER], ['p1:skulker', self::SKULKER], ['p1:recruit', self::RECRUIT]] as [$id, $card]) {
            $field->units->add(new CardInstance($id, $card, 1, 1, ZoneId::Battlefield));
        }
        $board->replacementChoices()->ask(new ReplacementQuestion('p1:morde', 1, null, null));

        [$client, $sessionId] = $this->game($board);
        $step = $this->advance($client, $sessionId);

        $expected = RiftboundReplacementChoice::acceptKillingActionId('p1:morde', 'p1:recruit');
        self::assertSame($expected, $step['actionId'] ?? null, '⚖️ n°4 en B : la plus faible Might, jamais Mordekaiser');
        self::assertSame(KillsWeakestFriendlyUnitPolicy::NAME, $this->decision($sessionId, $expected)?->getDecidedBy(), 'ADR 0065');
    }

    private function decision(int $sessionId, string $actionId): ?SessionDecision
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager->getRepository(SessionDecision::class)->findOneBy(['session' => $sessionId, 'actionId' => $actionId]);
    }

    /** @return array<string, mixed>|null */
    private function advance(KernelBrowser $client, int $sessionId): ?array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        /** @var array{data: array{projection: array{seq: int}}} $state */
        $state = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), ['seq' => $state['data']['projection']['seq']]);
        self::assertResponseIsSuccessful((string) $client->getResponse()->getContent());

        /** @var array{data: array{step: array<string, mixed>|null}} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload['data']['step'];
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-229-session', 'Seat zero', 'Seat one', rngSeed: 229, firstPlayerIndex: 1);

        for ($i = 0; $i < 8; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck:' . $i, self::SMALL_SPELL, 0, 0, ZoneId::MainDeck));
            $board->player(1)->mainDeck->add(new CardInstance('p1:deck:' . $i, self::SMALL_SPELL, 1, 1, ZoneId::MainDeck));
        }

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::RECRUIT, 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', self::RECRUIT, 1, 1, ZoneId::Battlefield)),
        ]);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:field', self::GRAVITY_FIELD, 0, 0, ZoneId::Battlefield));
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    /** @return array{KernelBrowser, int} */
    private function game(Boardgame $board): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $wanted = [self::GRAVITY_FIELD, self::MORDEKAISER, self::RECRUIT, self::SKULKER, self::RUNE, self::SMALL_SPELL];
        if (count($entityManager->getRepository(CardRiftbound::class)->findBy(['originId' => $wanted])) !== count($wanted)) {
            self::markTestSkipped('Corpus Riftbound absent de la base — `make db-test` d’abord.');
        }

        $user = (new User())
            ->setEmail(sprintf('t229-%d@example.test', random_int(1, 999999999)))
            ->setUsername(sprintf('t229-%d', random_int(1, 999999999)))
            ->setPassword('x')
        ;
        $entityManager->persist($user);

        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);
        $session = (new GameSession())
            ->setGame($games->findOneBy(['slug' => 'riftbound']) ?? self::markTestSkipped('Jeu Riftbound absent de la base.'))
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())->setPosition($position);
            $position === 0
                ? $seat->setController(SeatController::Human)->setUser($user)
                : $seat->setController(SeatController::Cpu)->setBehaviour('deck_plan');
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
}
