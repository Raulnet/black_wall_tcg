<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundAdvanceSession;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * `POST /api/sessions/{id}/advance` — **un pas par requête**, et le protocole que la structure du
 * tour rend nécessaire.
 *
 * Ce que ces tests gardent :
 *
 * - **un appel, un pas** : la réponse ne contient jamais deux choses qui se sont passées, sans quoi
 *   l'écran n'aurait à animer que leur résultat cumulé ;
 * - **un pas est un snapshot**, donc la suite des états est déjà le flux du replay — c'est ce qui
 *   permet de ne pas écrire d'`events[]` à côté (`docs/getdesign.md` §12.12) ;
 * - **le moteur s'arrête devant un joueur** : la Main Phase attend, et la boucle du client meurt là
 *   plutôt que de jouer le tour à sa place ;
 * - **une tâche imposée n'est pas une décision** : elle n'a pas de ligne au journal, et son pas
 *   porte `decidedBy: null` pour que la différence soit lisible sans connaître Riftbound.
 *
 * Le plateau est monté à la main puis avancé au-delà de la 117 : ce qu'on éprouve est le contrat
 * HTTP du tour, et faire jouer un vrai mulligan avant chaque test lierait ces cas à la 117.
 */
final class GameSessionAdvanceControllerTest extends WebTestCase
{
    /**
     * Rules 315.1 à 316.3 : les tâches imposées d'un début de tour, dans l'ordre.
     *
     * La dernière est **dans** la Main Phase et non avant elle : 316.2 fait vider les Rune Pools
     * une fois la phase commencée, et c'est ce qui ouvre la 316.5.a.
     */
    private const START_OF_TURN = [
        'awaken:ready',
        'beginning:effects',
        'beginning:hold',
        'channel:runes',
        'draw:card',
        'main:rune_pool',
    ];

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /** @var array<int, User> */
    private array $users = [];

    protected function tearDown(): void
    {
        if (static::$kernel !== null && $this->sessionIds !== []) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            \assert($entityManager instanceof EntityManagerInterface);

            foreach ([
                'App\Core\Session\Entity\SessionDecision d WHERE d.session IN (:ids)',
                'App\Core\Session\Entity\GameSnapshot s WHERE s.session IN (:ids)',
                'App\Core\Session\Entity\GameSessionSeat s WHERE s.session IN (:ids)',
                'App\Core\Session\Entity\GameSession s WHERE s.id IN (:ids)',
            ] as $target) {
                $entityManager->createQuery("DELETE FROM {$target}")
                    ->setParameter('ids', $this->sessionIds)->execute();
            }

            if ($this->userIds !== []) {
                $entityManager->createQuery('DELETE FROM App\User\Entity\User u WHERE u.id IN (:ids)')
                    ->setParameter('ids', $this->userIds)->execute();
            }
        }

        $this->sessionIds = [];
        $this->userIds = [];
        $this->users = [];

        parent::tearDown();
    }

    /**
     * Rules 315.1 à 315.4 — cinq appels, cinq pas, cinq états, et la Main Phase au bout.
     *
     * C'est le test qui dit que la boucle appartient au client : chaque réponse porte **une**
     * tâche, nommée avec la règle qui la rend Outstanding, et l'état qu'elle a produit.
     */
    public function test_each_call_performs_exactly_one_task_and_stops_at_the_main_phase(): void
    {
        [$client, $sessionId] = $this->game();

        $walked = [];
        $seq = 0;
        for ($guard = 0; $guard < 10; $guard++) {
            $body = $this->advance($client, $sessionId, $seq);
            $step = $body['data']['step'];
            if ($step === null) {
                break;
            }

            $walked[] = $step['actionId'];
            self::assertSame($seq + 1, $step['sequence'], 'un pas est un état de plus');
            self::assertNull($step['decidedBy'], 'personne n’a décidé : la règle imposait la tâche');
            self::assertSame(RiftboundAdvanceSession::TASK_KIND, $step['kind']);
            $seq = $step['sequence'];
        }

        self::assertSame(self::START_OF_TURN, $walked);

        $projection = $this->projection($client, $sessionId);
        self::assertSame(Phase::Main->value, $projection['turn']['phase'], 'rule 316.1');
        self::assertSame(AwaitingKind::Discretionary->value, $projection['awaiting']['kind'], 'rule 411.1');
        self::assertSame(0, $projection['awaiting']['seat'], 'rule 316.5.b : le joueur actif');
        self::assertFalse($projection['advance'], 'et le moteur n’a plus rien à faire seul');
    }

    /** Chaque tâche cite la règle qui la rend Outstanding — c'est ce que l'écran affiche à côté. */
    public function test_a_step_names_the_rule_that_made_it_outstanding(): void
    {
        [$client, $sessionId] = $this->game();

        $first = $this->advance($client, $sessionId, 0)['data']['step'];

        self::assertSame('awaken:ready', $first['actionId']);
        self::assertSame('315.1.b', $first['rule']);
        self::assertSame('awaken', $first['detail']['phase'], 'la phase où la tâche a eu lieu');
    }

    /** Rule 431 — la Channel Phase pose deux runes sur le plateau et le pas les nomme. */
    public function test_the_channel_step_reports_the_two_runes_it_put_on_the_board(): void
    {
        [$client, $sessionId] = $this->game();

        $seq = 0;
        $channel = null;
        for ($guard = 0; $guard < 5; $guard++) {
            $step = $this->advance($client, $sessionId, $seq)['data']['step'];
            $seq = $step['sequence'];
            if ($step['actionId'] === 'channel:runes') {
                $channel = $step;
                break;
            }
        }

        self::assertNotNull($channel);
        self::assertCount(2, $channel['detail']['channeled'], 'rule 315.3.b');
        self::assertSame('315.3.b', $channel['rule'], 'la règle qui rend la tâche Outstanding');
        self::assertSame('channel', $channel['detail']['phase']);
    }

    /**
     * Rule 305 — le joueur passe sa Main Phase, et le tour finit chez l'autre.
     *
     * `endsTurn` est le signal d'arrêt de la boucle : sans lui le client enchaînerait sur le tour
     * suivant sans que personne ne l'ait demandé.
     */
    public function test_the_player_passes_the_main_phase_and_the_turn_changes_hands(): void
    {
        [$client, $sessionId] = $this->game();
        $seq = $this->runToMainPhase($client, $sessionId);

        $client->loginUser($this->users[0]);
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $seq,
            'actionId' => RiftboundTurnEngine::PASS,
        ]);
        self::assertResponseIsSuccessful();

        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(Phase::Ending->value, $body['data']['turn']['phase'], 'rule 305');

        // Puis les deux tâches de la 317, une par appel.
        $seq = $body['data']['seq'];
        $last = null;
        for ($guard = 0; $guard < 3; $guard++) {
            $step = $this->advance($client, $sessionId, $seq)['data']['step'];
            if ($step === null) {
                break;
            }
            $seq = $step['sequence'];
            $last = $step;
            if ($step['endsTurn']) {
                // Le signal d'arrêt, éprouvé en s'y fiant : continuer entamerait le tour suivant.
                break;
            }
        }

        self::assertSame('ending:expiration', $last['actionId'], 'rule 317.2');
        self::assertTrue($last['endsTurn'], 'rule 317.3');

        $projection = $this->projection($client, $sessionId);
        self::assertSame(2, $projection['turn']['n']);
        self::assertSame(1, $projection['turn']['player'], 'rule 306');
        self::assertSame(Phase::Awaken->value, $projection['turn']['phase'], 'rule 315 recommence');
    }

    /**
     * Un siège CPU passe sa Main Phase tout seul — et le journal dit qu'**il n'a rien choisi**.
     *
     * `decided_by` nomme ce qui a répondu ; avec une seule action légale, rien n'a répondu. Y
     * inscrire un nom de politique laisserait croire qu'une décision a été prise, et une mesure
     * comparerait des stratégies là où elle ne compare rien.
     */
    public function test_a_cpu_seat_passes_its_own_main_phase(): void
    {
        [$client, $sessionId] = $this->game(cpuSeats: [0]);
        $seq = $this->runToMainPhase($client, $sessionId);

        $body = $this->advance($client, $sessionId, $seq);
        $step = $body['data']['step'];

        self::assertSame(RiftboundTurnEngine::PASS, $step['actionId']);
        self::assertSame(AwaitingKind::Discretionary->value, $step['kind']);
        self::assertSame(RiftboundTurnActions::FORCED, $step['decidedBy']);

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        $entries = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'];
        $passes = array_values(array_filter($entries, static fn (array $e): bool => $e['actionId'] === 'pass'));

        self::assertCount(1, $passes, 'une décision, une ligne — et les tâches n’en ont aucune');
        self::assertSame('cpu', $passes[0]['controller']);
        self::assertSame('305', $passes[0]['rule']);
        self::assertSame('accepted', $passes[0]['outcome']);
        self::assertCount(1, $passes[0]['alternatives'], 'la 305 est tout ce qui était ouvert');
    }

    /**
     * **La 305 est consignée pour les DEUX types de siège, et elle ne dit pas la même chose des
     * deux** — le point que la task-07 §4 demandait de vérifier.
     *
     * <a id="deux-sieges"></a>
     * Finir sa Main Phase est une décision du Turn Player (§65), donc les deux chemins écrivent leur
     * ligne. Ce qui les distingue est **`decided_by`**, et sa règle n'a rien d'esthétique :
     *
     * | Siège | `controller` | `decided_by` | Pourquoi |
     * |---|---|---|---|
     * | humain | `human` | `null` | personne n'a répondu *pour* lui — il a choisi lui-même |
     * | CPU | `cpu` | une politique nommée | une partie mesurée nomme ce qui l'a jouée |
     *
     * Les deux moitiés sont **la même partie**, deux tours de suite : le siège 0 est humain et finit
     * son tour 1, le siège 1 est une machine et finit son tour 2. Comparer deux sessions séparées
     * aurait laissé les deux moitiés diverger sans qu'on le voie ; ici les deux lignes sont voisines
     * dans le même journal.
     */
    public function test_ending_the_main_phase_is_journalled_for_both_kinds_of_seat(): void
    {
        [$client, $sessionId] = $this->game(cpuSeats: [1]);

        $seq = $this->runToMainPhase($client, $sessionId);
        $client->loginUser($this->users[0]);
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $seq,
            'actionId' => RiftboundTurnEngine::PASS,
        ]);
        self::assertResponseIsSuccessful();
        $seq = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data']['seq'];

        // Puis le tour du siège 1 : les tâches imposées, et sa propre 305 au bout.
        for ($guard = 0; $guard < 20; $guard++) {
            $step = $this->advance($client, $sessionId, $seq)['data']['step'];
            if ($step === null) {
                break;
            }
            $seq = $step['sequence'];
            if ($step['actionId'] === RiftboundTurnEngine::PASS && $step['seatIndex'] === 1) {
                break;
            }
        }

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        self::assertResponseIsSuccessful();
        $entries = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'];
        $passes = array_values(array_filter(
            $entries,
            static fn (array $entry): bool => $entry['actionId'] === RiftboundTurnEngine::PASS,
        ));

        self::assertCount(2, $passes, 'les deux 305 laissent chacune leur ligne');

        [$human, $cpu] = $passes[0]['controller'] === 'human' ? [$passes[0], $passes[1]] : [$passes[1], $passes[0]];

        self::assertSame('305', $human['rule']);
        self::assertSame('305', $cpu['rule']);
        self::assertSame('accepted', $human['outcome']);
        self::assertSame('accepted', $cpu['outcome']);

        self::assertSame('human', $human['controller']);
        self::assertNull($human['decidedBy'], 'personne n’a répondu à sa place');

        self::assertSame('cpu', $cpu['controller']);
        self::assertNotNull($cpu['decidedBy'], 'une partie mesurée nomme ce qui l’a jouée');
    }

    /**
     * Une tâche imposée par les règles **n'écrit aucune ligne au journal**.
     *
     * C'est la décision de conception que ce test verrouille : channeler deux runes n'est pas une
     * décision, `alternatives` y serait vide et `controller` mentirait. Ces pas-là existent comme
     * snapshots, et un snapshot est déjà un historique complet.
     */
    public function test_the_turn_tasks_leave_the_decision_journal_empty(): void
    {
        [$client, $sessionId] = $this->game();
        $this->runToMainPhase($client, $sessionId);

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        self::assertResponseIsSuccessful();
        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame([], $body['data'], 'six tâches, zéro décision');
        self::assertSame(
            count(self::START_OF_TURN),
            $this->latestSequence($client, $sessionId),
            'et pourtant un état de plus par tâche',
        );
    }

    /** Deux boucles ouvertes sur deux onglets dérouleraient la partie deux fois plus vite. */
    public function test_a_stale_sequence_is_refused_with_409(): void
    {
        [$client, $sessionId] = $this->game();

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), ['seq' => 99]);

        self::assertResponseStatusCodeSame(409);
        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('STALE_SEQUENCE', $body['error']['code']);
    }

    /** Lire une partie est public, la faire avancer écrit — donc demande un compte. */
    public function test_an_anonymous_visitor_cannot_advance(): void
    {
        [$client, $sessionId] = $this->game(login: false);

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), ['seq' => 0]);

        self::assertResponseStatusCodeSame(401);
    }

    /** La 118 est franchie par le premier pas du tour, sans qu'aucun appelant ne pose de statut. */
    public function test_the_first_step_of_the_turn_begins_play(): void
    {
        [$client, $sessionId] = $this->game();

        $body = $this->advance($client, $sessionId, 0);

        self::assertSame(SessionStatus::InProgress->value, $body['meta']['lifecycle'], 'rule 118');
    }

    /**
     * Les six tâches du début de tour, puis on s'arrête **sur l'attente** et pas sur l'absence de
     * pas : un siège CPU passerait sa Main Phase dans la foulée, et la boucle traverserait la
     * position qu'on cherche à observer.
     *
     * Le critère est `awaiting` et non la phase, et il l'est depuis la 316.3 : entrer en Main Phase
     * et y attendre quelqu'un sont deux moments, séparés par la tâche qui vide les Rune Pools.
     */
    private function runToMainPhase(KernelBrowser $client, int $sessionId): int
    {
        $seq = 0;
        for ($guard = 0; $guard < 10; $guard++) {
            $projection = $this->projection($client, $sessionId);
            if ($projection['turn']['phase'] === Phase::Main->value
                && $projection['awaiting']['kind'] === AwaitingKind::Discretionary->value) {
                return $projection['seq'];
            }

            $step = $this->advance($client, $sessionId, $seq)['data']['step'];
            if ($step === null) {
                self::fail('The engine stopped before the Main Phase.');
            }
            $seq = $step['sequence'];
        }

        self::fail('The start of turn never reached the Main Phase.');
    }

    /**
     * @return array<string, mixed>
     */
    private function advance(KernelBrowser $client, int $sessionId, int $seq): array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), ['seq' => $seq]);
        self::assertResponseIsSuccessful();

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data']['projection'];
    }

    private function latestSequence(KernelBrowser $client, int $sessionId): int
    {
        return $this->projection($client, $sessionId)['seq'];
    }

    /**
     * Une partie **au début d'un tour** : les deux sièges ont fait leur 117, personne n'a encore
     * joué, et la première tâche de la 315 attend.
     *
     * @param list<int> $cpuSeats
     *
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(array $cpuSeats = [], bool $login = true): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        foreach ([0, 1] as $position) {
            $suffix = random_int(1, 999999999);
            $user = (new User())
                ->setEmail(sprintf('turn-%d@example.test', $suffix))
                ->setUsername(sprintf('turn-%d', $suffix))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $this->users[$position] = $user;
        }
        $entityManager->flush();
        foreach ($this->users as $user) {
            $this->userIds[] = (int) $user->getId();
        }

        $board = Boardgame::newDuel('m-turn-http', 'Seat zero', 'Seat one', rngSeed: 4242);
        $this->fill($board);
        // La 117 est faite : ce fichier éprouve le tour, pas le montage.
        $board->markMulliganed(0);
        $board->markMulliganed(1);

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::Setup)
        ;

        foreach ([0, 1] as $position) {
            $isCpu = in_array($position, $cpuSeats, true);
            $seat = (new GameSessionSeat())
                ->setPosition($position)
                ->setController($isCpu ? SeatController::Cpu : SeatController::Human)
            ;
            if ($isCpu) {
                // Un siège CPU sans comportement est refusé ailleurs ; ici il n'a rien à décider
                // qu'une politique de mulligan pourrait trancher, la 117 étant déjà faite.
                $seat->setBehaviour('keep');
            } else {
                $seat->setUser($this->users[$position]);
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
        $this->sessionIds[] = (int) $session->getId();

        if ($login) {
            // Le premier siège humain : c'est lui qui tient un compte, et `advance` exige d'en
            // tenir un quand la partie en compte au moins un.
            $human = in_array(0, $cpuSeats, true) ? 1 : 0;
            $client->loginUser($this->users[$human]);
        }

        return [$client, (int) $session->getId()];
    }

    /** Assez de cartes pour que la 315.3.b et la 315.4.b aient de quoi travailler. */
    private function fill(Boardgame $board): void
    {
        foreach ([0, 1] as $seat) {
            $player = $board->player($seat);
            for ($i = 0; $i < 10; $i++) {
                $player->mainDeck->add(new CardInstance(
                    sprintf('p%d:deck-%d:0', $seat, $i),
                    sprintf('deck-%d', $i),
                    $seat,
                    $seat,
                    ZoneId::MainDeck,
                ));
            }
            for ($i = 0; $i < 12; $i++) {
                $player->runeDeck->add(new CardInstance(
                    sprintf('p%d:rune-%d:0', $seat, $i),
                    sprintf('rune-%d', $i),
                    $seat,
                    $seat,
                    ZoneId::RuneDeck,
                ));
            }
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
}
