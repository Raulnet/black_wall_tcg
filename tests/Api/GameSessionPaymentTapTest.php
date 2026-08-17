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
 * **Un JOUEUR tape ses runes pour payer la carte qu'il vient de poser** — la 444.2.c sur le chemin
 * HTTP, sous-tranche 5.1.2 de la task-19.
 *
 * <a id="la-sequence"></a>
 * ## La séquence décidée par Raulnet, et sa règle
 *
 * ```
 * 357.1.a. During this step, the card's controller can use activated abilities with the Reaction
 *          tag that Add resources to add Energy and Power to pay the card's costs.
 * 444.2.c. Players may activate abilities that Add resources with the Reaction keyword at any time
 *          that they are instructed to Pay resources. Those abilities finalize and resolve
 *          immediately, ignoring normal restrictions.
 * ```
 *
 * Le joueur pose sa carte, l'item reste **Pending** (354.2), l'état est Closed (354.1) — et sa
 * réponse est de **taper ses runes**. Quand le Rune Pool couvre le coût, le play s'achève **dans le
 * même pas** : il a déclaré en posant, payer est l'achèvement et non un second choix
 * (`RiftboundPaymentAction` `#achevement`).
 *
 * <a id="coexistence"></a>
 * **Les rangs `pay:{n}` répondent toujours**, et c'est délibéré : la sous-tranche 5.1.3 les
 * retirera, celle-ci se contente d'ouvrir l'autre porte. Les deux réponses sont éprouvées ici sur
 * **le même plateau**, ce qui est la seule façon de montrer qu'elles mènent au même endroit.
 *
 * <a id="corpus"></a>
 * **Le plateau est à DEUX domaines, et c'est ce qui pose la question.** `Shipyard Skulker` coûte
 * 3 Energy ; deux runes Fury et deux Calm en offrent deux répartitions, donc `PaymentSolver` rend
 * deux options et la 444 attend une réponse (`PlayCard` `#un-pas` : une seule façon serait
 * appliquée sans rien demander). Un plateau monochrome ne ferait jamais apparaître cette attente.
 */
final class GameSessionPaymentTapTest extends WebTestCase
{
    /** Une unité sans aucune capacité dans son artefact CardAst, 3 Energy — voir `#corpus`. */
    private const UNIT = 'ogn-175-298';

    /** `Consult the Past` — 4 Energy, « Draw 2 ». Un **sort**, donc il *lingers* (359.3). */
    private const SPELL = 'ogn-083-298';

    private const FURY_RUNE = 'ogn-007-298';

    private const CALM_RUNE = 'ogn-042-298';

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /** @var list<User> */
    private array $users = [];

    /**
     * **Un seul navigateur pour tout le test**, parce que le noyau ne se démarre qu'une fois : le
     * contrôle de `#coexistence` monte DEUX parties et les déroule par les deux portes, et un
     * second `createClient()` lèverait. Le siège se choisit par `loginUser()`, comme partout.
     */
    private ?KernelBrowser $client = null;

    /**
     * **(a) L'attente `pay` offre les DEUX réponses**, et rien d'autre.
     *
     * Les taps viennent du plateau (444.2.c), les rangs de l'énumération (444) ; la Main Phase,
     * elle, n'est plus ouverte — jouer une seconde carte en Closed State est interdit (331.1.a),
     * donc aucun `play:` ne figure dans la liste.
     */
    public function test_a_pending_payment_offers_both_the_taps_and_the_ranks(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');

        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Pay->value, $projection['awaiting']['kind'], 'rule 444');
        self::assertSame(0, $projection['awaiting']['seat'], 'rule 337.1 : le contrôleur de l’item');

        $offered = $projection['legalActions'];
        $ids = array_column($offered, 'id');

        // 444.2.c — les quatre runes de la Base sont activables, chacune par ses deux capacités.
        foreach ($this->runeInstances() as $instanceId) {
            self::assertContains('add:exhaust:'.$instanceId, $ids, 'rule 444.2.c / 164.2.a');
            self::assertContains('add:recycle:'.$instanceId, $ids, 'rule 444.2.c / 164.2.b');
        }

        self::assertSame(
            ['pay:0', 'pay:1'],
            array_values(array_filter($ids, static fn (string $id): bool => str_starts_with($id, 'pay:'))),
            'rule 444 : les rangs restent servis jusqu’à la sous-tranche 5.1.3 (`#coexistence`)',
        );
        self::assertSame(
            [],
            array_values(array_filter($ids, static fn (string $id): bool => str_starts_with($id, 'play:'))),
            'rule 331.1.a : rien d’autre ne se joue en Closed State',
        );

        // 444.3 / 312.1 — le `type` dit `pay` et non `discretionary` : en état Closed, personne ne
        // détient Priority, donc ce n'est plus une Discretionary Action (312.1.b).
        $tap = $this->actionNamed($offered, 'add:exhaust:'.$this->runeInstances()[0]);
        self::assertSame(AwaitingKind::Pay->value, $tap['type']);
        self::assertSame('444.2.c', $tap['rule'], 'la permission qui l’ouvre ICI, pas la 429.2');
    }

    /**
     * **(b) Taper ne suffit pas, puis ça suffit — et le play s'achève dans CE pas.**
     *
     * Trois Energy à couvrir, quatre runes à un Energy chacune : deux taps laissent l'item Pending
     * (le pool ne couvre pas), le troisième l'achève. C'est le cœur de la sous-tranche, et il est
     * éprouvé par la marche complète plutôt que par son dernier pas — un test qui ne taperait
     * qu'une fois ne montrerait pas que l'attente **continue**.
     */
    public function test_the_taps_that_cover_the_cost_finish_the_play_in_the_same_step(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');
        [$first, $second, $third] = $this->runeInstances();

        $this->act($client, $sessionId, 'add:exhaust:'.$first);
        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Pay->value, $projection['awaiting']['kind'], '1 Energy sur 3');
        self::assertSame(1, $projection['seats'][0]['energy'], 'rule 164.2.a : le pool a grossi');

        $this->act($client, $sessionId, 'add:exhaust:'.$second);
        self::assertSame(
            AwaitingKind::Pay->value,
            $this->projection($client, $sessionId)['awaiting']['kind'],
            '2 Energy sur 3 : l’item reste Pending',
        );

        $before = $this->projection($client, $sessionId)['seq'];
        $this->act($client, $sessionId, 'add:exhaust:'.$third);
        $projection = $this->projection($client, $sessionId);

        self::assertSame($before + 1, $projection['seq'], 'UN pas et un seul, comme un `pay:{n}`');
        self::assertSame([], $projection['chain']['items'], 'rules 337.2 / 340.1 : l’item a résolu');
        self::assertFalse($projection['state']['closed'], 'rule 340.2 : on repart en Open State');
        self::assertSame(AwaitingKind::Discretionary->value, $projection['awaiting']['kind'], 'rule 410.1');

        $unit = $this->permanentOf($projection['seats'][0], self::UNIT);
        self::assertNotNull($unit, 'rule 359.2.c : l’unité est entrée sur le plateau');
        self::assertSame(0, $projection['seats'][0]['energy'], 'rule 444.1 : les 3 Energy sont retirées');
    }

    /**
     * **(b bis) Le journal dit que c'est un TAP qui a payé** — et il le dit sous l'attente à
     * laquelle le siège répondait.
     *
     * `kind` vaut `pay` (444, l'attente), `rule` porte le mot du **geste** (429.2 — le même que
     * la Main Phase écrit, `PaymentMode` exigeant qu'un journal n'ait pas deux mots pour un même
     * geste), `actionId` est le tap, et `decidedBy` est nul : un humain a répondu lui-même.
     *
     * Le paiement ne disparaît pas pour autant — `detail.played` porte ce que la carte a coûté et
     * où elle est entrée, exactement comme un choix de cible qui achève une carte
     * (`RiftboundPlayCardAction` `#quel-outcome`).
     */
    public function test_the_journal_carries_the_tap_and_what_it_paid_for(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');
        foreach (array_slice($this->runeInstances(), 0, 3) as $instanceId) {
            $this->act($client, $sessionId, 'add:exhaust:'.$instanceId);
        }

        $journal = $this->journal($client, $sessionId);
        $last = $journal[count($journal) - 1];

        self::assertSame(AwaitingKind::Pay->value, $last['kind'], 'rule 444 : l’attente à laquelle il répond');
        self::assertSame('429.2', $last['rule'], 'le mot du GESTE, celui qu’une Main Phase écrit déjà');
        self::assertSame('add:exhaust:'.$this->runeInstances()[2], $last['actionId']);
        self::assertNull($last['decidedBy'], 'un humain a répondu lui-même');

        self::assertContains(
            'add:exhaust:'.$this->runeInstances()[3],
            array_column($last['alternatives'], 'id'),
            'rule 444.2.c : ce parmi quoi il pouvait choisir',
        );

        self::assertArrayHasKey('played', $last['detail'], 'le tap a ACHEVÉ le jeu de la carte');
        self::assertSame(self::UNIT, $last['detail']['played']['cardId']);
        self::assertSame('base', $last['detail']['played']['location'], 'rule 355.2');
        self::assertCount(
            0,
            $last['detail']['played']['spent']['exhausted'],
            'rule 444.1 : le pool suffisait, donc le paiement lui-même n’a épuisé aucune rune',
        );
    }

    /**
     * **(c) L'adversaire ne tape rien** — 312.1.b, et c'est le refus qui existait déjà.
     *
     * Pendant une finalisation, **personne** ne détient Priority : le siège d'en face n'a aucun
     * droit d'agir, et la 312.1.b.1 ne l'ouvre pas non plus — son exception vise les Limited
     * Actions « *when instructed* », et personne ne l'instruit de payer quoi que ce soit. Le code
     * est celui du refus inter-sièges, et la règle citée est la 337.1 : c'est un DEVOIR du
     * contrôleur de l'item.
     */
    public function test_the_other_seat_cannot_tap_during_a_payment(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');

        $client->loginUser($this->users[1]);
        self::assertSame(
            [],
            $this->projection($client, $sessionId)['legalActions'],
            'rule 312.1.b : rien ne lui est offert',
        );

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => 'add:exhaust:p1:'.self::FURY_RUNE.':0',
        ]);

        self::assertResponseStatusCodeSame(422);
        $error = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['error'];
        self::assertSame('not_your_seat', $error['code'], 'rule 337.1');
    }

    /**
     * **(c bis) Un identifiant qui ne désigne rien du plateau de ce siège est refusé aussi**, et
     * par l'appartenance : `RiftboundSeatOffer::assertLegalPayment()` est le seul garde, donc il
     * doit refuser ce que la liste ne portait pas.
     */
    public function test_a_tap_on_something_the_seat_does_not_hold_is_refused(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => 'add:exhaust:p1:'.self::FURY_RUNE.':0',
        ]);

        self::assertResponseStatusCodeSame(422);
        $error = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['error'];
        self::assertSame('action_not_offered', $error['code'], 'rule 444 : ce n’était pas dans la liste');
    }

    /**
     * **(d) `pay:{n}` répond toujours** — la coexistence de `#coexistence`, sur le même plateau que
     * les taps ci-dessus.
     *
     * Le rang disparaîtra en 5.1.3 ; tant qu'il est servi, il doit marcher, sans quoi la liste
     * offrirait une action que le serveur refuse.
     */
    public function test_a_payment_rank_still_answers(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:'.self::UNIT.':0:base');
        $this->act($client, $sessionId, 'pay:0');

        $projection = $this->projection($client, $sessionId);

        self::assertSame([], $projection['chain']['items'], 'rule 340.1');
        self::assertNotNull($this->permanentOf($projection['seats'][0], self::UNIT), 'rule 359.2.c');
        self::assertCount(
            3,
            array_filter($projection['seats'][0]['runes'], static fn (array $r): bool => $r['exhausted']),
            'rule 164.2.a : le rang a bien épuisé trois runes',
        );
    }

    /**
     * **(e) Un SORT payé en tapant ouvre la même fenêtre qu'un sort payé par un rang** — 359.3.
     *
     * C'est le contrôle qui vaut le plus dans ce fichier : les deux façons de payer doivent mener
     * au **même** état, sinon la 444.2.c aurait créé une seconde façon de jouer une carte. Le même
     * plateau est monté deux fois et déroulé par les deux portes ; les deux projections finales
     * sont comparées sur ce qui décide de la suite — l'attente, l'état, et le statut de l'item.
     *
     * ```
     * 359.3.  A Spell lingers on the Chain.
     * 359.3.c Other players have an opportunity to play Reactions before the resolution of spells.
     * ```
     */
    public function test_a_spell_paid_by_tapping_lingers_exactly_as_one_paid_by_a_rank(): void
    {
        [$tapClient, $tapSession] = $this->game(spell: true);
        $tapClient->loginUser($this->users[0]);
        $this->act($tapClient, $tapSession, 'play:p0:'.self::SPELL.':0');
        foreach (array_slice($this->runeInstances(spell: true), 0, 4) as $instanceId) {
            $this->act($tapClient, $tapSession, 'add:exhaust:'.$instanceId);
        }
        $byTaps = $this->projection($tapClient, $tapSession);

        [$rankClient, $rankSession] = $this->game(spell: true);
        $rankClient->loginUser($this->users[2]);
        $this->act($rankClient, $rankSession, 'play:p0:'.self::SPELL.':0');
        $this->act($rankClient, $rankSession, 'pay:0');
        $byRank = $this->projection($rankClient, $rankSession);

        self::assertSame(AwaitingKind::Reaction->value, $byTaps['awaiting']['kind'], 'rule 359.3.c');
        self::assertSame($byRank['awaiting'], $byTaps['awaiting'], 'la même fenêtre, au siège près');
        self::assertSame($byRank['state'], $byTaps['state'], 'rule 354.1 : Closed des deux côtés');
        self::assertCount(1, $byTaps['chain']['items']);
        self::assertSame(
            array_column($byRank['chain']['items'], 'status'),
            array_column($byTaps['chain']['items'], 'status'),
            'rule 359.3 : le sort *lingers*, quelle qu’ait été la façon de le payer',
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
     * Les runes de la Base du siège 0, dans l'ordre où le montage les pose — Fury d'abord.
     *
     * @return list<string>
     */
    private function runeInstances(bool $spell = false): array
    {
        $instances = [];
        $count = $spell ? 3 : 2;

        for ($i = 0; $i < $count; $i++) {
            $instances[] = sprintf('p0:%s:%d', self::FURY_RUNE, $i);
        }
        for ($i = 0; $i < $count; $i++) {
            $instances[] = sprintf('p0:%s:%d', self::CALM_RUNE, $count + $i);
        }

        return $instances;
    }

    /**
     * @param list<array<string, mixed>> $actions
     *
     * @return array<string, mixed>
     */
    private function actionNamed(array $actions, string $id): array
    {
        foreach ($actions as $action) {
            if ($action['id'] === $id) {
                return $action;
            }
        }

        self::fail(sprintf('"%s" n’est pas dans la liste offerte.', $id));
    }

    /**
     * @param array<string, mixed> $seat
     *
     * @return array<string, mixed>|null
     */
    private function permanentOf(array $seat, string $cardId): ?array
    {
        foreach ($seat['permanents'] as $permanent) {
            if ($permanent['cardId'] === $cardId) {
                return $permanent;
            }
        }

        return null;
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

    /**
     * Une partie à sa Main Phase ouverte, **deux sièges humains** : la fenêtre de la 359.3.c doit
     * s'ouvrir plutôt qu'être refermée par une politique.
     *
     * @return array{KernelBrowser, int}
     */
    private function game(bool $spell = false): array
    {
        $client = $this->client ??= static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('tap-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('tap-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->userIds[] = (int) $user->getId();
            $this->users[] = $user;
        }

        $board = $this->board($spell);

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->rngSeed)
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
     * Le plateau à deux domaines de `#corpus`, et le **Rune Pool est vide** : c'est ce qui fait de
     * la 444 une vraie question et du tap une vraie réponse.
     *
     * Le siège 1 tient une rune Fury pour le test (c) — sans elle, son `add:` serait refusé parce
     * qu'il ne possède rien, et on ne saurait pas si c'est le siège ou la carte qui l'a fait
     * refuser.
     */
    private function board(bool $spell): Boardgame
    {
        $board = Boardgame::newDuel('m-tap-http', 'Seat zero', 'Seat one', rngSeed: 777);
        $count = $spell ? 3 : 2;

        $board->player(0)->hand->add(
            $this->instance(0, $spell ? self::SPELL : self::UNIT, ZoneId::Hand),
        );

        for ($i = 0; $i < $count; $i++) {
            $board->player(0)->base->add($this->instance(0, self::FURY_RUNE, ZoneId::Base, $i));
        }
        for ($i = 0; $i < $count; $i++) {
            $board->player(0)->base->add($this->instance(0, self::CALM_RUNE, ZoneId::Base, $count + $i));
        }

        $board->player(1)->base->add($this->instance(1, self::FURY_RUNE, ZoneId::Base));

        // 413.1.a — « Draw 2 » prend du dessus du Main Deck : sans cartes dedans, le sort ferait un
        // Burn Out (413.4) et ce test mesurerait autre chose que ce qu'il annonce.
        for ($i = 0; $i < 6; $i++) {
            $board->player(0)->mainDeck->add($this->instance(0, self::UNIT, ZoneId::MainDeck, 10 + $i));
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

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $found = $entityManager->getRepository(CardRiftbound::class)
            ->findBy(['originId' => [self::UNIT, self::SPELL, self::FURY_RUNE, self::CALM_RUNE]]);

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
