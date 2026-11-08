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
 * **164.2 / 430.3 / 338.1.a — le siège qui a la Priority tape ses runes dans la fenêtre de Reactions,
 * PUIS joue sa Reaction** (task-178, entrée 4, `RiftboundTurnActions` `#les-taps-du-showdown`).
 *
 * ```
 * 164.2.a. [E]: [Reaction] — Add [1].
 * 338.1.a. Play a Card or Activated Ability that is legally timed.
 * 430.2.a. Priority and Focus will not pass from Add abilities being finalized or resolving, [...]
 * 430.3.   Activated abilities that Add resources and have the Reaction tag can be activated at any
 *          time that spells or abilities require resources be paid.
 * ```
 *
 * L'entrée 2 a ouvert les taps au Focus d'un Showdown et nommé la fenêtre de Reactions comme le même
 * défaut : « taper puis jouer une Reaction » y était refusé (« *is not a legal action while a Chain is
 * resolving* »). Le plateau est celui de `GameSessionCounterTest` — `Consult the Past` en face,
 * `Wind Wall` en main —, avec deux runes Calm laissées prêtes.
 */
final class GameSessionReactionTapsTest extends WebTestCase
{
    /** `Consult the Past` — 4 Energy, `[Reaction]`, « Draw 2 ». Le sort qu'on contre. */
    private const SPELL = 'ogn-083-298';

    /** `Wind Wall` — 3 Energy + 2 Power Calm, `[Reaction]`, « Counter a spell. ». */
    private const COUNTER = 'ogn-064-298';

    private const FURY_RUNE = 'ogn-007-298';

    private const CALM_RUNE = 'ogn-042-298';

    private const CALM_DOMAIN = 'calm';

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /** @var list<User> */
    private array $users = [];

    /**
     * Deux taps, la Priority reste au siège (430.2.a), puis `Wind Wall` se joue sur le pool qu'ils ont
     * rempli et contre le sort.
     */
    public function test_the_priority_taps_two_runes_then_plays_its_reaction(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        // Le siège 0 pose son sort (359.3) et rend la parole (339).
        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');
        $this->act($client, $sessionId, 'chain:pass_priority');

        $client->loginUser($this->users[1]);
        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Reaction->value, $projection['awaiting']['kind'], 'rule 338.1');
        self::assertSame(1, $projection['awaiting']['seat']);

        foreach ([3, 4] as $copy) {
            $this->act($client, $sessionId, sprintf('add:exhaust:p1:%s:%d', self::CALM_RUNE, $copy));

            $projection = $this->projection($client, $sessionId);
            self::assertSame(AwaitingKind::Reaction->value, $projection['awaiting']['kind'], 'rule 430.2.a : la fenêtre reste ouverte');
            self::assertSame(1, $projection['awaiting']['seat'], 'rule 430.2.a : la Priority ne passe pas');
            self::assertCount(1, $projection['chain']['items'], 'rule 430.2 : un Add ne pose aucun item');
        }

        // Le pool porte 3 Energy et 2 Power Calm : la Reaction se finalise sans attente `pay`.
        $this->act($client, $sessionId, 'play:p1:' . self::COUNTER . ':0');
        $projection = $this->projection($client, $sessionId);
        self::assertNotSame(AwaitingKind::Pay->value, $projection['awaiting']['kind'], 'rule 357 : le pool couvre');
        self::assertCount(2, $projection['chain']['items'], 'rule 338.1.a.4 : le contre est sur la Chain');

        $this->passUntilResolved($client, $sessionId);

        $client->loginUser($this->users[0]);
        $trash = array_column($this->seat($this->projection($client, $sessionId), 0)['trash'], 'instanceId');
        self::assertContains('p0:' . self::SPELL . ':0', $trash, 'rule 426.1.a.1 : le sort est contré');
    }

    /** Et un tap que l'offre ne porte pas — une rune déjà épuisée — reste refusé sous la 338.1. */
    public function test_a_tap_the_window_does_not_offer_is_refused(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);
        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');
        $this->act($client, $sessionId, 'chain:pass_priority');

        $client->loginUser($this->users[1]);
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => sprintf('add:exhaust:p1:%s:2', self::CALM_RUNE),
        ]);

        self::assertResponseStatusCodeSame(422);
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
        $this->users = [];

        parent::tearDown();
    }

    /**
     * Rend la parole jusqu'à ce que la Chain se vide — les passes des deux sièges, puis la
     * résolution que le moteur fait seul (340.1).
     */
    private function passUntilResolved(KernelBrowser $client, int $sessionId): void
    {
        for ($guard = 0; $guard < 12; ++$guard) {
            $projection = $this->projection($client, $sessionId);

            if ($projection['chain']['items'] === []) {
                return;
            }

            if ($projection['awaiting']['kind'] === AwaitingKind::Reaction->value) {
                $client->loginUser($this->users[$projection['awaiting']['seat']]);
                $this->act($client, $sessionId, 'chain:pass_priority');

                continue;
            }

            $this->advance($client, $sessionId);
        }

        self::fail('la Chain ne s’est pas vidée en douze pas');
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return array<string, mixed>
     */
    private function seat(array $projection, int $index): array
    {
        /** @var list<array<string, mixed>> $seats */
        $seats = $projection['seats'];

        return $seats[$index];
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
     * @return array<string, mixed>
     */
    private function advance(KernelBrowser $client, int $sessionId): array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
        ]);
        self::assertResponseIsSuccessful();

        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertNotNull($body['data']['step'], 'un pas était annoncé');

        return $body['data']['step'];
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

    /**
     * @return array{KernelBrowser, int}
     */
    private function game(): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('reaction-taps-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('reaction-taps-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->userIds[] = (int) $user->getId();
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
            $seat = (new GameSessionSeat())->setPosition($position)->setController(SeatController::Human);
            $user = $entityManager->find(User::class, $this->userIds[$position]);
            \assert($user instanceof User);
            $seat->setUser($user);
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

        return [$client, (int) $session->getId()];
    }

    /**
     * Le siège 0 tient le sort et quatre runes Fury ; le siège 1 tient le contre et cinq runes
     * Calm — deux recyclées pour les 2 Power de `Wind Wall` (164.2.b), UNE épuisée pour la première
     * de ses 3 Energy (164.2.a), et deux PRÊTES que le test tape dans la fenêtre.
     *
     * Ce qui est déjà tapé l'est par le vrai geste (`AddAbilities`) et jamais par un pool posé à la
     * main — la stance de `GameSessionPlaySpellTest` `#deja-tape`.
     */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-reaction-taps-http', 'Seat zero', 'Seat one', rngSeed: 707);

        $board->player(0)->hand->add($this->instance(0, self::SPELL, ZoneId::Hand));
        for ($i = 0; $i < 4; ++$i) {
            $board->player(0)->base->add($this->instance(0, self::FURY_RUNE, ZoneId::Base, $i));
        }

        // 414.1.a — de quoi piocher : sans cartes au deck, « Draw 2 » ferait un Burn Out (414.4) et
        // « il n'a pas pioché » cesserait de vouloir dire ce que ce test lui fait dire.
        for ($i = 0; $i < 6; ++$i) {
            $board->player(0)->mainDeck->add($this->instance(0, self::SPELL, ZoneId::MainDeck, 10 + $i));
        }

        $board->player(1)->hand->add($this->instance(1, self::COUNTER, ZoneId::Hand));
        for ($i = 0; $i < 5; ++$i) {
            $board->player(1)->base->add($this->instance(1, self::CALM_RUNE, ZoneId::Base, $i));
        }

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $this->tapEverything($board, 0, null, 0);
        // Deux runes restent PRÊTES : ce sont elles que la fenêtre de Reactions doit laisser taper.
        $this->tapEverything($board, 1, self::CALM_DOMAIN, 2, 2);

        return $board;
    }

    /**
     * 164.2 — `$recycled` runes recyclées pour du Power, les autres épuisées pour de l'Energy, sauf
     * les `$ready` dernières, laissées prêtes.
     */
    private function tapEverything(Boardgame $board, int $seat, ?string $powerDomain, int $recycled, int $ready = 0): void
    {
        $runes = $board->player($seat)->base->cards();
        $last = count($runes) - $ready;

        $adds = new AddAbilities(new Cleanup(
            new LayersResolver(new DeclaredCharacteristics()),
            new Kill(new ZoneTransfer()),
        ));

        foreach ($runes as $index => $rune) {
            if ($index >= $last) {
                continue;
            }

            if ($index < $recycled && $powerDomain !== null) {
                $adds->recycle($board, $seat, $rune->instanceId, $powerDomain);

                continue;
            }

            $adds->exhaust($board, $seat, $rune->instanceId, AddAbility::ruleGrantedRuneEnergy());
        }
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $found = $entityManager->getRepository(CardRiftbound::class)
            ->findBy(['originId' => [self::SPELL, self::COUNTER, self::FURY_RUNE, self::CALM_RUNE]]);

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
