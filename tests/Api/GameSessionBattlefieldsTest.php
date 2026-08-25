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
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **`projection.battlefields`, servi depuis la task-23 (tranche 0, ⚖️ n°3)** — le champ que
 * `.agent/moteur.md` réclamait depuis le 2026-08-16, et qui fait tomber la dernière lecture de
 * `state` du plateau.
 *
 * <a id="pourquoi-ici"></a>
 * ## Pourquoi une session réelle et pas un test de service
 *
 * Le contrat qu'on éprouve est celui d'une **réponse HTTP** — quelles clefs un navigateur reçoit,
 * et si les deux sièges reçoivent la même chose. Un test sur `RiftboundBattlefieldView` seule
 * prouverait la forme d'un tableau ; il ne dirait pas que la projection le sert, ni qu'aucune
 * branche par siège ne s'est glissée entre les deux. C'est la stance de
 * `GameSessionTargetTest` `#detail-verrouille`, appliquée à un champ public.
 *
 * <a id="might-couche-zero"></a>
 * ## La Might servie est celle du RÉSOLVEUR, et la tranche 0 la veut ÉGALE à l'imprimée
 *
 * `might` sort de `UnitMight`, donc de `LayersResolver`, qui ne connaît aujourd'hui que la
 * couche 0 (`LayersResolver` `#vide`). Le test compare donc la valeur servie au Might **du
 * corpus**, lu ici en base : c'est la preuve de la couture, et c'est **exactement** l'assertion
 * qui devra changer à la tranche 1 — le jour où un `[Assault 2]` s'applique, une unité désignée
 * Attacker servira 5 là où son carton imprime 3, et cette ligne rougira comme il faut.
 */
final class GameSessionBattlefieldsTest extends WebTestCase
{
    /** `Grove of the God-Willow` — un vrai Battlefield du corpus, donc une carte réellement décrite. */
    private const BATTLEFIELD = 'ogn-280-298';

    /** `Shipyard Skulker` — Might imprimé 3, aucune capacité. La garnison du siège 0. */
    private const HOST_UNIT = 'ogn-175-298';

    /** `Traveling Merchant` — Might imprimé 2. La garnison du siège 1, celle qui conteste. */
    private const GUEST_UNIT = 'ogn-185-298';

    /** Les dégâts marqués sur l'unité du siège 0 (143.1) — non létaux, donc le Cleanup la laisse. */
    private const MARKED_DAMAGE = 1;

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /**
     * <a id="clefs-verrouillees"></a>
     * **Les cinq clefs d'un Battlefield, exactement**, et les quatre d'une unité par-dessus la
     * carte décrite.
     *
     * Un `assertSame` sur la liste des clefs et pas un `assertArrayHasKey` : ce qui protège un
     * contrat de payload est autant ce qu'il ne porte **pas** — c'est la stance de la 7a sur
     * l'absence d'`id`, et celle du `{energy, power}` de la 5.1.3.
     */
    public function test_a_battlefield_is_served_with_exactly_these_keys(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->userAt(0));

        $battlefields = $this->projection($client, $sessionId)['battlefields'];

        self::assertCount(1, $battlefields, 'le montage n’en pose qu’un');
        self::assertSame(
            ['index', 'card', 'controller', 'contestedBy', 'units'],
            array_keys($battlefields[0]),
            'les cinq clefs du champ, et aucune sixième',
        );

        // 190.2.b / 190.3.a.1 — l'état du lieu, et QUI le conteste : la 464.2.c.1 en fait
        // l'Attacker, donc l'index et pas un booléen.
        self::assertSame(0, $battlefields[0]['controller']);
        self::assertSame(1, $battlefields[0]['contestedBy']);
        // Le rang, servi et non compté par l'écran — c'est lui que `PlayLocation` écrit.
        self::assertSame(0, $battlefields[0]['index']);
    }

    /**
     * **La carte du lieu est DÉCRITE, et ses `damage` / `might` valent `null`** — la 142.4.b ne
     * parle que des Units, la 143.1 ne marque de dégâts que sur elles.
     *
     * `damage: 0` affirmerait qu'un lieu peut être blessé ; `null` dit que la question ne se pose
     * pas, le sens exact qu'`UnitMight` `#null` donne déjà au sien.
     */
    public function test_the_battlefield_card_is_described_and_carries_two_nulls(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->userAt(0));

        $card = $this->projection($client, $sessionId)['battlefields'][0]['card'];

        self::assertSame(self::BATTLEFIELD, $card['cardId']);
        self::assertSame('Grove of the God-Willow', $card['name'], 'le corpus, pas l’identifiant recopié');
        self::assertArrayHasKey('damage', $card);
        self::assertArrayHasKey('might', $card);
        self::assertNull($card['damage'], '143.1 — un lieu ne porte pas de dégâts marqués');
        self::assertNull($card['might'], '142.4.b — un lieu n’est pas une Unit');
    }

    /**
     * **La garnison des DEUX sièges au même endroit** (141.1.a.1), chacune avec son contrôleur,
     * son épuisement, ses dégâts, sa Might courante et son compteur de Buff.
     *
     * L'ordre du test suit celui de la zone, mais le **côté** d'une unité se lit sur `controller`
     * et jamais sur sa position — c'est ce que `board.js` fait, et une convention de position
     * serait juste jusqu'au premier Combat.
     */
    public function test_each_unit_carries_its_controller_its_damage_and_its_current_might(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->userAt(0));

        $units = $this->projection($client, $sessionId)['battlefields'][0]['units'];
        self::assertCount(2, $units);

        $byCard = [];
        foreach ($units as $unit) {
            $byCard[(string) $unit['cardId']] = $unit;
        }

        $host = $byCard[self::HOST_UNIT];
        self::assertSame(0, $host['controller']);
        self::assertSame(self::MARKED_DAMAGE, $host['damage'], '143.1 — les dégâts marqués');
        self::assertFalse($host['exhausted'], '415.1.a — l’épuisement vit sur l’instance');
        self::assertSame($this->printedMight(self::HOST_UNIT), $host['might'], '`#might-couche-zero`');
        self::assertFalse($host['buffed'], '426 — aucun compteur sur celle-ci');

        $guest = $byCard[self::GUEST_UNIT];
        self::assertSame(1, $guest['controller'], '141.1.a.1 — les deux joueurs au même lieu');
        self::assertSame(0, $guest['damage'], '0 est un FAIT, jamais une absence de réponse');
        self::assertTrue($guest['exhausted']);
        self::assertTrue($guest['buffed'], '426 / 704 — l’objet posé sur elle');
    }

    /**
     * **703 — un compteur de Buff est DÉJÀ dans la `might` servie, et `buffed` ne la répète pas.**
     *
     * Les deux clefs répondent à deux questions : « combien de Might » (142.4.b, la valeur que le
     * Cleanup compare aux dégâts) et « un objet est-il posé sur elle » (704, ce qu'un `spend_buff`
     * de la 702.2.b et la 705 manipulent). Ce test tient les deux ensemble sur la même unité —
     * l'imprimée **plus un** —, parce que servir l'une sans l'autre laisserait un écran recomposer
     * un total que le résolveur a déjà calculé.
     */
    public function test_a_buffed_unit_is_served_one_might_above_its_printed_value(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->userAt(0));

        $units = $this->projection($client, $sessionId)['battlefields'][0]['units'];

        $byCard = [];
        foreach ($units as $unit) {
            $byCard[(string) $unit['cardId']] = $unit;
        }

        $printed = $this->printedMight(self::GUEST_UNIT);
        self::assertNotNull($printed, 'le montage choisit une Unit du corpus');
        self::assertSame($printed + 1, $byCard[self::GUEST_UNIT]['might'], 'rule 703');
    }

    /**
     * **Servi IDENTIQUE aux deux sièges**, et sans une garde à écrire : 107.1.d met les
     * Battlefields sur le Board, zone publique, et la 141.1.a.1 y met les unités des deux joueurs.
     *
     * C'est le contraire du `detail` de la 422.1.a, qui se **tait** devant un siège parce que ses
     * candidates sont une main (108.7). Un test qui compare les deux réponses est ce qui empêche
     * qu'une branche par siège s'y glisse plus tard « par prudence ».
     */
    public function test_the_field_is_public_and_identical_for_both_seats(): void
    {
        [$client, $sessionId] = $this->game();

        $client->loginUser($this->userAt(0));
        $seen = $this->projection($client, $sessionId)['battlefields'];

        $client->loginUser($this->userAt(1));
        $opposite = $this->projection($client, $sessionId)['battlefields'];

        self::assertSame($seen, $opposite, '107.1.d — rien à masquer, donc rien à oublier de masquer');
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        /** @var array{data: array{projection: array<string, mixed>}} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload['data']['projection'];
    }

    /**
     * Le Might **imprimé** du corpus, lu en base — l'attendu de `#might-couche-zero`.
     */
    private function printedMight(string $cardId): ?int
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $card = $entityManager->getRepository(CardRiftbound::class)->findOneBy(['originId' => $cardId]);
        \assert($card instanceof CardRiftbound);

        return $card->getMight();
    }

    private function userAt(int $position): User
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $user = $entityManager->find(User::class, $this->userIds[$position]);
        \assert($user instanceof User);

        return $user;
    }

    /**
     * Une partie à Main Phase ouverte, un Battlefield contrôlé par le siège 0 et contesté par le
     * siège 1, avec une unité de chacun — dont une blessée.
     *
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('bf-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('bf-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->userIds[] = (int) $user->getId();
        }

        $board = $this->board();

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->rngSeed)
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

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-battlefields', 'Seat zero', 'Seat one', rngSeed: 4242);

        $battlefield = new Battlefield($this->instance(0, self::BATTLEFIELD, ZoneId::Battlefield));
        $battlefield->setController(0);

        $host = $this->instance(0, self::HOST_UNIT, ZoneId::Battlefield);
        $host->markDamage(self::MARKED_DAMAGE);
        $battlefield->units->add($host);

        $guest = $this->instance(1, self::GUEST_UNIT, ZoneId::Battlefield);
        $guest->setExhausted(true);
        // 426 / 703 — une seule des deux unités porte un compteur, pour que le test distingue
        // « servi » de « servi à `true` partout ».
        $guest->placeBuff();
        $battlefield->units->add($guest);

        // 190.3.a.1 — l'unité d'en face applique Contested : le siège 1 ne contrôle pas le lieu.
        $battlefield->applyContested(1);

        $board->setBattlefields([$battlefield]);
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

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $found = $entityManager->getRepository(CardRiftbound::class)
            ->findBy(['originId' => [self::BATTLEFIELD, self::HOST_UNIT, self::GUEST_UNIT]]);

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
