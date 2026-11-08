<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Decision\OptionalCost\DeclinesOptionalCostsPolicy;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **task-224 — l'arrêt de `[Show Off]` par HTTP** (832.1.c.2) : l'attente `choice` sert la question, la part de la
 * main au seul siège attendu (108.7), la réponse `show_off:` reprend le Process of Play, et un siège CPU y répond par
 * la politique du « *you may* » nu (383.3.a.3), nommée dans le journal.
 */
final class GameSessionShowOffTest extends WebTestCase
{
    /** `Rousing Display` — `[Show Off] a card with Energy cost [7] or more`, 5 Energy. */
    private const DISPLAY = 'rad-127-167';

    /** `The Empyrean` — 8 Energy : de quoi être montrée. */
    private const EMPYREAN = 'rad-060-167';

    /** Une rune Mind : 1 Energy en s'épuisant (164.2.a). */
    private const RUNE = 'ogn-089-298';

    /** @var list<User> */
    private array $users = [];

    public function test_a_seat_shows_off_a_card_from_its_hand_and_the_other_seat_does_not_see_it(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:' . self::DISPLAY . ':0');

        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Choice->value, $projection['awaiting']['kind'], 'rule 832.1.c.2');
        self::assertSame(
            ['p0:' . self::EMPYREAN . ':0'],
            array_column($projection['awaiting']['detail']['candidates'], 'instanceId'),
            'rule 832.1.c : « reveal [Object] from your hand »',
        );

        $client->loginUser($this->users[1]);
        self::assertSame([], $this->projection($client, $sessionId)['awaiting']['detail']['candidates'], 'rule 108.7');

        $client->loginUser($this->users[0]);
        $this->act($client, $sessionId, 'show_off:0:p0:' . self::EMPYREAN . ':0');

        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        $state = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data']['state'];
        $item = $state['chain']['items'][0] ?? [];
        self::assertSame(8, $item['choices']['shown_off:0']['energyCost'] ?? null, 'schéma 1.102 — la note, rule 832.1.d.1');
    }

    public function test_a_cpu_seat_declines_and_the_journal_names_the_policy(): void
    {
        [$client, $sessionId] = $this->game(cpuSeatZero: true);
        $client->loginUser($this->users[1]);

        self::assertSame('353', $this->advance($client, $sessionId)['rule']);

        $step = $this->advance($client, $sessionId);
        self::assertSame('show_off:0:decline', $step['actionId'], 'rule 383.3.a.3 : l’aveu décline');
        self::assertSame(DeclinesOptionalCostsPolicy::NAME, $step['decidedBy']);
    }

    private function act(KernelBrowser $client, int $sessionId, string $actionId): void
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);

        self::assertResponseIsSuccessful($actionId);
    }

    /**
     * @return array<string, mixed>
     */
    private function advance(KernelBrowser $client, int $sessionId): array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
        ]);
        self::assertResponseIsSuccessful();

        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertNotNull($body['data']['step'], 'un pas était attendu');

        return $body['data']['step'];
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        return array_merge($body['data']['projection'], ['seq' => $body['data']['sequence']]);
    }

    /**
     * @return array{KernelBrowser, int}
     */
    private function game(bool $cpuSeatZero = false): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        $this->users = [];
        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('show-off-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('show-off-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->users[] = $user;
        }

        $board = $this->board();

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())->setPosition($position);

            if ($position === 0 && $cpuSeatZero) {
                $seat->setController(SeatController::Cpu)->setBehaviour('deck_plan');
                $session->addSeat($seat);

                continue;
            }

            $seat->setController(SeatController::Human)->setUser($this->users[$position]);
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

        return [$client, (int) $session->getId()];
    }

    /** Le siège 0 tient `Rousing Display` et `The Empyrean`, et 5 Energy en pool, tapées de cinq runes. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-show-off-http', 'Seat zero', 'Seat one', rngSeed: 224);
        $board->player(0)->hand->add($this->instance(0, self::DISPLAY, ZoneId::Hand));
        $board->player(0)->hand->add($this->instance(0, self::EMPYREAN, ZoneId::Hand));
        for ($i = 0; $i < 5; $i++) {
            $board->player(0)->base->add($this->instance(0, self::RUNE, ZoneId::Base, $i));
        }
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        // 164.2 / 445.2.c — le siège a DÉJÀ tapé ses runes (`GameSessionModeTest` `tapEverything()`).
        $adds = new AddAbilities(new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer())));
        foreach ($board->player(0)->base->cards() as $card) {
            $adds->exhaust($board, 0, $card->instanceId, AddAbility::ruleGrantedRuneEnergy());
        }

        return $board;
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $wanted = [self::DISPLAY, self::EMPYREAN, self::RUNE];
        $found = $entityManager->getRepository(CardRiftbound::class)->findBy(['originId' => $wanted]);

        if (count($found) !== count($wanted)) {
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
