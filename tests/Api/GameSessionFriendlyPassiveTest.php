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
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **La passive amie de la couche ABILITY, servie par la projection** (363, 479.3, 807.1.d.1) —
 * task-43, tranches 2-3-4. C'est le fichier que `RiftboundPassiveAbilityTest`
 * `#ce-que-ce-fichier-ne-tient-pas` réservait : « *ce que la Might servie devient dans la
 * **projection** est tenu par `GameSessionFriendlyPassiveTest`* ».
 *
 * <a id="pas-un-doublon"></a>
 * ## Ce n'est PAS un doublon de `GameSessionBattlefieldsTest`
 *
 * `GameSessionBattlefieldsTest::test_a_friendly_passive_raises_the_served_might_at_both_locations`
 * couvre déjà la sixième source côté **Arithmetic** (`Garen, Commander`, un `+1 [M]` qui ne dépend
 * d'aucun état de l'objet visé). Ce fichier couvre l'autre couche — la 479.3, `Captain Farron`
 * (« *Other friendly units here have [Assault]* ») — et c'est une question différente : un
 * mot-clef accordé ne pèse sur la Might servie **que si l'objet porte la désignation** que le
 * Cleanup pose (323.2, `LayersResolver::keywordIncreases()` `#477-3-e-1`). Une source qui
 * n'éprouverait que l'Arithmetic ne dirait rien de ce gardien-là.
 *
 * <a id="deux-lieux-une-seule-question"></a>
 * ## « à la Base et au Battlefield » n'est pas la même paire de tests que pour Garen
 *
 * Le statut Attaquant/Défenseur n'existe qu'au Battlefield (466.2.c) : une unité à sa Base n'est
 * jamais désignée. La comparaison n'est donc pas « avec/sans désignation aux deux endroits » mais
 * « avec/sans désignation au Battlefield » contre « toujours sans, à la Base, quoi qu'on y pose » —
 * ce que le troisième test affirme en y postant une allié·e et en constatant qu'aucune ligne de
 * ce moteur ne lui donne jamais la marque à cette Location.
 */
final class GameSessionFriendlyPassiveTest extends WebTestCase
{
    /**
     * `Captain Farron` (OGN-015) — « *Other friendly units here have [Assault]* ». La sixième
     * source, couche Ability : son grant est un mot-clef et non un nombre (`ContinuousGrant`
     * `#operation-ouverte`, task-43 tranche 3).
     */
    private const COMMANDER = 'ogn-015-298';

    /** `Shipyard Skulker` — Might imprimé, aucune capacité : la même allié·e vanille que les autres. */
    private const ALLY = 'ogn-175-298';

    /** `Grove of the God-Willow` — un vrai Battlefield du corpus. */
    private const BATTLEFIELD = 'ogn-280-298';

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /**
     * **807.1.b / 807.1.d.1 — sans la désignation, le mot-clef accordé ne pèse RIEN.**
     *
     * Le grant existe déjà — `abilityLayer()` l'a lu — mais `keywordIncreases()` ne le somme que
     * si `statusMarkers()` porte `Showdown::ATTACKER` (`LayersResolver` `#477-3-e-1`). C'est le
     * quatrième état nommé dans `src/Plugin/Riftbound/.agent/plateau.md#unite-blessee` : une Might qui monte
     * *parce qu'une désignation la rend active*, et qui reste basse tant qu'elle ne l'est pas.
     */
    public function test_at_battlefield_without_the_designation_the_might_stays_printed(): void
    {
        [$client, $sessionId] = $this->game($this->boardAtBattlefield(designated: false));
        $client->loginUser($this->userAt(0));

        $ally = $this->allyOnBattlefield($this->projection($client, $sessionId));

        self::assertSame(
            $this->printedMight(self::ALLY),
            $ally['might'],
            'rule 807.1.d.1 : sans la désignation, [Assault] ne vaut rien',
        );
    }

    /**
     * **Le cas positif — mid-Combat, la désignation est posée, la Might servie monte.**
     *
     * C'est le test que la tranche 4 devait ajouter : la première carte du corpus qui rende
     * observable, par la projection, qu'un mot-clef ACCORDÉ (et non imprimé) contribue à la Might
     * exactement comme un mot-clef imprimé le ferait — la 807.2 ne distingue pas les deux origines.
     */
    public function test_at_battlefield_with_the_attacker_designation_the_might_rises(): void
    {
        [$client, $sessionId] = $this->game($this->boardAtBattlefield(designated: true));
        $client->loginUser($this->userAt(0));

        $ally = $this->allyOnBattlefield($this->projection($client, $sessionId));

        self::assertSame(
            $this->printedMight(self::ALLY) + 1,
            $ally['might'],
            'rules 807.1.b / 807.1.d.1 : « *while I am an attacker, I have +X [M]* », X = 1 (807.1.b.3)',
        );
    }

    /**
     * **À la Base, l'allié·e ne tient jamais la désignation** (466.2.c est un fait de Combat, donc
     * de Battlefield) — la Might servie y reste l'imprimée, quel que soit ce que le commandant
     * accorde à côté.
     */
    public function test_at_base_the_might_stays_printed_since_no_unit_is_ever_designated_there(): void
    {
        [$client, $sessionId] = $this->game($this->boardAtBase());
        $client->loginUser($this->userAt(0));

        $projection = $this->projection($client, $sessionId);
        $ally = null;
        foreach ($projection['seats'][0]['permanents'] as $card) {
            if (($card['cardId'] ?? null) === self::ALLY) {
                $ally = $card;
            }
        }

        self::assertNotNull($ally, 'le montage pose l’allié·e à la Base');
        self::assertSame(
            $this->printedMight(self::ALLY),
            $ally['might'],
            '466.2.c : aucune unité de Base ne porte jamais l’attacker designation',
        );
    }

    /**
     * **355.9 — « *Other* » : le commandant ne se renforce jamais lui-même**, même désigné
     * attaquant — le pendant exact de `GameSessionBattlefieldsTest` pour la couche Ability.
     */
    public function test_the_commander_never_raises_its_own_might_even_when_designated(): void
    {
        [$client, $sessionId] = $this->game($this->boardAtBattlefield(designated: true, designateCommanderToo: true));
        $client->loginUser($this->userAt(0));

        $projection = $this->projection($client, $sessionId);
        $commander = null;
        foreach ($projection['battlefields'][0]['units'] as $unit) {
            if (($unit['cardId'] ?? null) === self::COMMANDER) {
                $commander = $unit;
            }
        }

        self::assertNotNull($commander);
        self::assertSame(
            $this->printedMight(self::COMMANDER),
            $commander['might'],
            'rule 355.9 : « Other » — la source de la passive ne se vise jamais elle-même',
        );
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return array<string, mixed>
     */
    private function allyOnBattlefield(array $projection): array
    {
        foreach ($projection['battlefields'][0]['units'] as $unit) {
            if (($unit['cardId'] ?? null) === self::ALLY) {
                return $unit;
            }
        }

        self::fail('l’allié·e n’est pas servi·e dans la garnison du Battlefield');
    }

    /**
     * Le commandant et son allié·e au MÊME Battlefield (359.3.f.1) — `$designated` pose la marque
     * de Combat sur l'allié·e, `$designateCommanderToo` la pose aussi sur le commandant.
     */
    private function boardAtBattlefield(bool $designated, bool $designateCommanderToo = false): Boardgame
    {
        $board = Boardgame::newDuel('m-friendly-ability', 'Seat zero', 'Seat one', rngSeed: 4344);

        $battlefield = new Battlefield($this->instance(0, self::BATTLEFIELD, ZoneId::Battlefield));
        $battlefield->setController(0);

        $commander = $this->instance(0, self::COMMANDER, ZoneId::Battlefield);
        if ($designateCommanderToo) {
            $commander->addStatusMarker(Showdown::ATTACKER);
        }
        $battlefield->units->add($commander);

        $ally = $this->instance(0, self::ALLY, ZoneId::Battlefield);
        if ($designated) {
            // 466.2.c.3.a / 323.2 — le SEUL écrivain de cette marque est le Cleanup ; on pose ici
            // directement le FAIT qu'il aurait posé, comme `LayersResolverTest` le fait pour la
            // même raison (`#chaque-ami`).
            $ally->addStatusMarker(Showdown::ATTACKER);
        }
        $battlefield->units->add($ally);

        $board->setBattlefields([$battlefield]);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    /** Le commandant et son allié·e à la Base du siège 0 (141.1.a.1, la seconde Location). */
    private function boardAtBase(): Boardgame
    {
        $board = Boardgame::newDuel('m-friendly-ability-base', 'Seat zero', 'Seat one', rngSeed: 4345);

        $board->player(0)->base->add($this->instance(0, self::COMMANDER, ZoneId::Base));
        $board->player(0)->base->add($this->instance(0, self::ALLY, ZoneId::Base));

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

    /** @return array{0: KernelBrowser, 1: int} */
    private function game(Boardgame $board): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('friendly-passive-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('friendly-passive-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->userIds[] = (int) $user->getId();
        }

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())->setPosition($position)->setController(SeatController::Human);
            $seat->setUser($this->userAt($position));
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

    private function userAt(int $position): User
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $user = $entityManager->find(User::class, $this->userIds[$position]);
        \assert($user instanceof User);

        return $user;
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

    private function printedMight(string $cardId): ?int
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $card = $entityManager->getRepository(CardRiftbound::class)->findOneBy(['originId' => $cardId]);
        \assert($card instanceof CardRiftbound);

        return $card->getMight();
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $found = $entityManager->getRepository(CardRiftbound::class)
            ->findBy(['originId' => [self::COMMANDER, self::ALLY, self::BATTLEFIELD]]);

        if (count($found) !== 3) {
            self::markTestSkipped('Corpus Riftbound absent de la base — `make db-test` d’abord.');
        }
    }

    private function riftbound(): \App\Core\Game\Entity\Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        return $game;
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
}
