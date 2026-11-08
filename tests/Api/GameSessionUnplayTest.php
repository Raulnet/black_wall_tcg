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
 * **Un joueur se ravise** — la 445.2.a sur le chemin HTTP, sous-tranche 5.1.5 de la task-19.
 *
 * ```
 * 445.2.a. If the instruction to Pay resources is part of paying costs for a card or ability,
 *          choosing not to pay those resources will cause the act of playing the card or ability
 *          to be undone.
 * 358.5.   ...the actions taken in this process are undone and the action is cancelled.
 * ```
 *
 * C'est la dernière porte de 5.1 : depuis 5.1.2, un joueur qui pose sans avoir tapé laisse sa carte
 * **Pending** et l'attente `pay` n'avait qu'une sortie — payer. La 445.2 en promettait une seconde
 * en disant « *may* », et elle est ici.
 *
 * <a id="bout-en-bout"></a>
 * ## Ce que ce fichier tient et que les tests de seuil ne tiennent pas
 *
 * `PlayCardTest` tient ce que défait le moteur, `RiftboundPaymentActionTest` tient quelles runes
 * reviennent. Ce qui n'existe qu'ici est la **boucle complète** : l'identifiant est **composé** par
 * le client, accepté par le moteur, consigné au journal avec sa règle, et l'état d'après est de
 * nouveau une Main Phase ouverte — c'est-à-dire que le joueur a réellement récupéré son tour.
 *
 * La première étape disait « l'action est offerte par la projection » jusqu'au 2026-08-20 : la
 * sous-tranche 5.5 a retiré `legalActions`, donc l'offre n'atteint plus l'écran et le geste se
 * compose (`#deux-sorties-composees`). Le reste de la boucle est inchangé, et c'est le point — le
 * moteur vérifie toujours l'appartenance, la trace est toujours écrite.
 */
final class GameSessionUnplayTest extends WebTestCase
{
    /** Une unité sans aucune capacité dans son artefact CardAst, 3 Energy. */
    private const UNIT = 'ogn-175-298';

    private const FURY_RUNE = 'ogn-007-298';

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /** @var list<User> */
    private array $users = [];

    private ?KernelBrowser $client = null;

    /**
     * **(a) L'attente `pay` a DEUX sorties, et la seconde s'emprunte sans être servie** (445.2.a
     * et 445.2.c).
     *
     * <a id="deux-sorties-composees"></a>
     * Ce test lisait l'entrée `unplay:` dans `legalActions` pour vérifier qu'elle porte sa
     * **propre** règle — la 445.2.c autorise à taper, la 445.2.a à renoncer, et un écran qui
     * afficherait la même puce sur les deux dirait que renoncer est une façon de payer. La
     * sous-tranche 5.5 a retiré ce champ, et la vérification s'est séparée en deux moitiés qui
     * existaient déjà : la **forme** de l'entrée (son identifiant, sa règle, son type, son
     * instance) est tenue par `RiftboundSeatOfferTest`, et la **règle du geste** est tenue au bout
     * du chemin HTTP par (c), qui la lit dans le journal — l'endroit où elle survit à l'action.
     *
     * Ce qu'il reste ici est ce que 5.5 rend vrai : le siège compose `unplay:{instance}` sans que
     * rien ne le lui souffle, et le moteur l'accepte. C'est le geste que 5.3 a mis derrière deux
     * clics droits.
     */
    public function test_a_pending_payment_accepts_a_withdrawal_nobody_offered(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');

        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Pay->value, $projection['awaiting']['kind'], 'rule 445');
        self::assertSame(0, $projection['awaiting']['seat'], 'rule 337.1 : le contrôleur de l’item');
        self::assertArrayNotHasKey('legalActions', $projection, 'sous-tranche 5.5 : rien n’est énuméré');

        // `act()` refuse tout ce qui n'est pas un succès : cette ligne EST l'assertion.
        $this->act($client, $sessionId, 'unplay:p0:'.self::UNIT.':0');

        self::assertSame(
            AwaitingKind::Discretionary->value,
            $this->projection($client, $sessionId)['awaiting']['kind'],
            'rule 358.5 : l’acte de jouer est défait, la Main Phase reprend',
        );
    }

    /**
     * **(b) La boucle entière — poser, taper, se raviser.**
     *
     * Trois choses reviennent ensemble et aucune ne se déduit des autres : la **carte** (358.5), la
     * **rune** dont l'Energy flotte encore (`RiftboundPaymentAction` `#runes`), et le **tour** —
     * l'attente repasse à `discretionary`, donc le joueur peut jouer autre chose, ce qui est ce que
     * la reprise sert à faire.
     */
    public function test_withdrawing_gives_back_the_card_the_rune_and_the_main_phase(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');
        $this->act($client, $sessionId, 'add:exhaust:'.$this->runeInstances()[0]);
        $this->act($client, $sessionId, 'unplay:p0:'.self::UNIT.':0');

        $projection = $this->projection($client, $sessionId);

        self::assertSame(
            AwaitingKind::Discretionary->value,
            $projection['awaiting']['kind'],
            'rule 411.1 : la Main Phase est rendue',
        );
        self::assertFalse($projection['state']['closed'], 'rule 310.1 : la Chain n’existe plus');
        self::assertSame([], $projection['chain']['items'], 'rule 330');

        self::assertContains(
            self::UNIT,
            array_column($projection['seats'][0]['hand'], 'cardId'),
            'rule 358.5 : la carte est de nouveau en main',
        );

        $rune = $this->runeNamed($projection['seats'][0], $this->runeInstances()[0]);
        self::assertFalse($rune['exhausted'], 'rule 416.1 : la rune est de nouveau prête');
        self::assertSame(0, $projection['seats'][0]['energy'], 'rule 430.1 : son Energy repart avec elle');
    }

    /**
     * **(c) Le journal raconte ce qui a été défait**, ce qu'aucun snapshot ne dirait.
     *
     * L'état d'après une reprise est exactement l'état d'avant la pose : sans le journal, il n'y
     * aurait **aucune trace** qu'une carte a été posée puis reprise. C'est le premier pas de ce
     * moteur qui défait, et la ligne le raconte comme un pas — genre, règle, identifiant, et ce que
     * `detail` seul peut porter : d'où la carte est revenue et quelles runes avec elle.
     */
    public function test_the_journal_records_the_withdrawal_and_what_came_back(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');
        $this->act($client, $sessionId, 'add:exhaust:'.$this->runeInstances()[0]);
        $this->act($client, $sessionId, 'unplay:p0:'.self::UNIT.':0');

        $journal = $this->journal($client, $sessionId);
        $last = $journal[count($journal) - 1];

        self::assertSame(AwaitingKind::Pay->value, $last['kind'], 'rule 445 : l’attente à laquelle il répond');
        self::assertSame('445.2.a', $last['rule'], 'la règle du GESTE');
        self::assertSame('unplay:p0:'.self::UNIT.':0', $last['actionId']);
        self::assertNull($last['decidedBy'], 'un humain a répondu lui-même');

        self::assertContains(
            'add:exhaust:'.$this->runeInstances()[1],
            array_column($last['alternatives'], 'id'),
            'rule 445.2.c : il pouvait encore taper',
        );

        self::assertSame(self::UNIT, $last['detail']['cardId']);
        self::assertSame('hand', $last['detail']['origin'], 'rule 420.1.a : où elle est revenue');
        self::assertSame([$this->runeInstances()[0]], $last['detail']['returned']['readied']);
        self::assertSame([], $last['detail']['returned']['takenBack']);
        self::assertSame([], $last['detail']['undone'], 'rien n’était posé au-dessus');
        self::assertSame(0, $last['detail']['energy'], 'rule 166.3 : le pool après');
    }

    /**
     * **(d) L'adversaire ne reprend rien** — 337.1, et c'est le refus inter-sièges qui existait déjà.
     *
     * Pendant une finalisation personne ne détient Priority (312.1.b) : la carte est le **devoir**
     * de son contrôleur, donc le siège d'en face n'a rien à défaire. Le refus est pris avant même
     * l'appartenance, parce que c'est le siège attendu qui est en cause et pas l'identifiant.
     */
    public function test_the_other_seat_cannot_withdraw_this_card(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);
        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');

        $client->loginUser($this->users[1]);
        self::assertSame('not_your_seat', $this->refusalOf($client, $sessionId, 'unplay:p0:'.self::UNIT.':0'));
    }

    /**
     * **(e) Une carte déjà JOUÉE ne se reprend plus**, et l'appartenance suffit à le dire.
     *
     * Le Process of Play est allé à son terme : il n'y a plus d'item Pending, donc plus rien à
     * défaire — l'attente n'est même plus `pay`. Le code est celui de la liste (`action_not_offered`)
     * et non celui du moteur : la question « cet identifiant était-il offert » se pose la première.
     */
    public function test_a_finished_play_can_no_longer_be_withdrawn(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');
        foreach (array_slice($this->runeInstances(), 0, 3) as $instanceId) {
            $this->act($client, $sessionId, 'add:exhaust:'.$instanceId);
        }

        self::assertSame(
            AwaitingKind::Discretionary->value,
            $this->projection($client, $sessionId)['awaiting']['kind'],
            'rule 337.2 : l’unité est entrée sur le Board',
        );
        self::assertSame(
            'action_not_offered',
            $this->refusalOf($client, $sessionId, 'unplay:p0:'.self::UNIT.':0'),
        );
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
        $this->client = null;

        parent::tearDown();
    }

    /**
     * Les quatre runes du siège 0, dans l'ordre où le montage les pose.
     *
     * @return list<string>
     */
    private function runeInstances(): array
    {
        $instances = [];
        for ($i = 0; $i < 4; $i++) {
            $instances[] = sprintf('p0:%s:%d', self::FURY_RUNE, $i);
        }

        return $instances;
    }

    /**
     * @param array<string, mixed> $seat
     *
     * @return array<string, mixed>
     */
    private function runeNamed(array $seat, string $instanceId): array
    {
        foreach ($seat['runes'] as $rune) {
            if ($rune['instanceId'] === $instanceId) {
                return $rune;
            }
        }

        self::fail(sprintf('la rune "%s" n’est pas décrite sur ce plateau.', $instanceId));
    }

    private function act(KernelBrowser $client, int $sessionId, string $actionId): void
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);
        self::assertResponseIsSuccessful();
    }

    /** Le code du `422`, pour que les tests s'accrochent au vocabulaire fermé et jamais à la phrase. */
    private function refusalOf(KernelBrowser $client, int $sessionId, string $actionId): string
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);
        self::assertResponseStatusCodeSame(422);

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)
            ['error']['code'];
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

    /**
     * Une partie à sa Main Phase ouverte, **deux sièges humains** : le siège 1 doit pouvoir poster
     * pour que le refus du test (d) soit celui du siège et non celui d'un anonyme.
     *
     * @return array{KernelBrowser, int}
     */
    private function game(): array
    {
        $client = $this->client ??= static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('unplay-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('unplay-%d-%d', $position, random_int(1, 999999999)))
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

        $seatUsers = array_slice($this->users, -2);
        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())
                ->setPosition($position)
                ->setController(SeatController::Human)
                ->setUser($seatUsers[$position])
            ;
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
     * L'unité en main, quatre runes Fury prêtes, et le **Rune Pool vide** : c'est ce qui fait de la
     * 445 une vraie question, donc de la reprise une vraie réponse.
     */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-unplay-http', 'Seat zero', 'Seat one', rngSeed: 555);

        $board->player(0)->hand->add($this->instance(0, self::UNIT, ZoneId::Hand));
        for ($i = 0; $i < 4; $i++) {
            $board->player(0)->base->add($this->instance(0, self::FURY_RUNE, ZoneId::Base, $i));
        }
        $board->player(1)->base->add($this->instance(1, self::FURY_RUNE, ZoneId::Base));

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
            ->findBy(['originId' => [self::UNIT, self::FURY_RUNE]]);

        if (count($found) !== 2) {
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
