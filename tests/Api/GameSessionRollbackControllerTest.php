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
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\Repository\GameSnapshotRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * `GET`/`POST /api/sessions/{id}/rollback` — **reprendre depuis un état antérieur**.
 *
 * Ce que ces tests gardent, et le premier est celui dont tout le reste dépend :
 *
 * - **un retour arrière AJOUTE**. Le nombre de snapshots monte, aucun ne disparaît, et les états
 *   « annulés » restent lisibles par `?sequence=N`. L'immuabilité d'un snapshot est un contrat
 *   absolu (`.agent/database.md`, task-08 « ne rien élaguer ») et une route qui l'élaguerait
 *   rendrait le replay faux plutôt que plus court ;
 * - **la provenance est écrite**, sinon le retour serait invisible et l'histoire mentirait par
 *   omission — le rang du nouvel état se lirait comme un pas de plus joué ;
 * - **le statut suit l'état repris**, dans les deux sens du problème : une partie finie se rouvre,
 *   et une partie ramenée avant le Mulligan redevient un montage. Sans ça, `canConclude()`
 *   répondrait non pour toujours et la partie serait morte debout ;
 * - **`winnerIndex` tombe avec le statut** : une partie rouverte qui garderait le nom de son
 *   vainqueur en afficherait un sur un plateau où personne n'a gagné ;
 * - **les droits et le `seq`** sont ceux de `POST /advance`, mot pour mot.
 *
 * Le plateau est monté à la main, comme dans `GameSessionAdvanceControllerTest` et pour la même
 * raison : ce qu'on éprouve est le contrat HTTP du retour arrière, pas la 117.
 */
final class GameSessionRollbackControllerTest extends WebTestCase
{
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
     * **Le test qui porte la décision de conception** : revenir en arrière écrit un état de plus.
     *
     * Trois choses sont vérifiées ensemble parce qu'elles ne veulent rien dire séparément — le
     * compte monte, l'état visé est intact, et les états « annulés » répondent toujours.
     */
    public function test_a_rollback_appends_a_state_and_deletes_none(): void
    {
        [$client, $sessionId] = $this->game();
        $seq = $this->play($client, $sessionId, 4);

        $before = $this->snapshotCount($sessionId);
        self::assertSame($seq + 1, $before, 'un pas, un état');

        $body = $this->rollback($client, $sessionId, seq: $seq, target: 1);

        self::assertSame($before + 1, $this->snapshotCount($sessionId), 'le retour AJOUTE');
        self::assertSame($seq, $body['data']['rollback']['from']);
        self::assertSame(1, $body['data']['rollback']['to']);
        self::assertSame($seq + 1, $body['data']['rollback']['sequence'], 'ni `from` ni `to` : le suivant');

        // Les états « annulés » sont toujours là, et lisibles un par un.
        foreach (range(0, $seq) as $sequence) {
            $client->request('GET', sprintf('/api/sessions/%d/state?sequence=%d', $sessionId, $sequence));
            self::assertResponseIsSuccessful(sprintf('le snapshot %d a survécu au retour', $sequence));
        }
    }

    /**
     * L'état repris est la **copie** de l'état visé — mêmes octets, autre rang.
     *
     * C'est la propriété que `.agent/database.md` exige d'un snapshot (« complet, reconstituable
     * sans aucune autre donnée ») éprouvée pour la première fois : si la copie suffit, c'est que le
     * contrat tient.
     */
    public function test_the_new_state_is_a_byte_for_byte_copy_of_the_target(): void
    {
        [$client, $sessionId] = $this->game();
        $seq = $this->play($client, $sessionId, 4);

        $this->rollback($client, $sessionId, seq: $seq, target: 2);

        self::assertSame(
            $this->stateOf($sessionId, 2),
            $this->stateOf($sessionId, $seq + 1),
            'le retour recopie, il ne recalcule pas',
        );
    }

    /**
     * **La provenance est écrite**, et servie par `GET /state`.
     *
     * Sans elle, le rang du nouvel état se lirait comme un pas de plus joué là où c'en est un
     * ancien, repris — et rien dans l'histoire ne dirait qu'on est revenu en arrière.
     */
    public function test_the_new_state_names_the_state_it_copied(): void
    {
        [$client, $sessionId] = $this->game();
        $seq = $this->play($client, $sessionId, 3);

        $this->rollback($client, $sessionId, seq: $seq, target: 1);

        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();
        $data = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'];

        self::assertSame(1, $data['rolledBackFrom'], 'cet état recopie le 1');
        self::assertSame($seq + 1, $data['sequence']);

        $client->request('GET', sprintf('/api/sessions/%d/state?sequence=%d', $sessionId, $seq));
        $played = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'];
        self::assertNull($played['rolledBackFrom'], 'un état joué ne recopie rien');
    }

    /**
     * **Revenir avant le Mulligan** — la demande nommée, et le cas qui met le cycle de vie à
     * l'épreuve : la partie était `in_progress`, elle redevient un montage.
     *
     * Sans le retour de statut, `begin_play` resterait infranchissable pour toujours (le workflow
     * n'y revient jamais depuis `in_progress`) et la partie serait morte debout, avec un plateau
     * qui attend la 117 et une session qui se croit commencée.
     */
    public function test_rolling_back_before_the_mulligan_puts_the_session_back_in_setup(): void
    {
        // Le snapshot 0 attend la 117 ; le 1 est l'état d'après, posé à la main. Faire jouer un
        // vrai mulligan demanderait un deck du corpus et lierait ce fichier à la 117, alors que ce
        // qu'il éprouve est le retour arrière et le cycle de vie qu'il réaligne.
        [$client, $sessionId] = $this->game(mulliganed: false);
        $this->appendMulliganedState($sessionId);

        $this->play($client, $sessionId, 1);
        $seq = $this->latestSequence($sessionId);
        self::assertSame(SessionStatus::InProgress->value, $this->statusOf($sessionId), 'rule 118');

        $body = $this->rollback($client, $sessionId, seq: $seq, target: 0);

        self::assertSame(SessionStatus::Setup->value, $body['meta']['lifecycle']);
        self::assertSame(SessionStatus::Setup->value, $this->statusOf($sessionId));
        self::assertSame(
            AwaitingKind::Mulligan->value,
            $body['data']['projection']['awaiting']['kind'],
            'rule 117 : la partie redemande le mulligan',
        );
    }

    /**
     * **Une partie finie se rouvre**, et son vainqueur s'efface.
     *
     * Les deux vont ensemble : un statut rouvert sans effacer `winnerIndex` afficherait un gagnant
     * sur un plateau où personne n'a gagné, et `/sessions` listerait la partie comme gagnée.
     */
    public function test_rolling_back_a_finished_game_reopens_it_and_clears_the_winner(): void
    {
        [$client, $sessionId] = $this->game();
        $seq = $this->play($client, $sessionId, 3);
        $this->declareFinished($sessionId);

        $body = $this->rollback($client, $sessionId, seq: $seq, target: 2);

        self::assertSame(SessionStatus::InProgress->value, $body['meta']['lifecycle']);

        $session = $this->session($sessionId);
        self::assertSame(SessionStatus::InProgress, $session->getStatus());
        self::assertNull($session->getWinnerIndex(), 'personne n’a gagné cet état-là');
    }

    /**
     * Un retour **à l'intérieur** d'une partie en cours ne touche pas au statut.
     *
     * Le troisième cas de `GameSessionLifecycle::rewind()`, et il compte autant que les deux
     * autres : les gardes doivent savoir ne rien faire. Une transition franchie « au cas où »
     * renverrait une partie en cours au montage.
     */
    public function test_a_rollback_inside_a_running_game_leaves_the_status_alone(): void
    {
        [$client, $sessionId] = $this->game();
        $seq = $this->play($client, $sessionId, 4);

        $body = $this->rollback($client, $sessionId, seq: $seq, target: 3);

        self::assertSame(SessionStatus::InProgress->value, $body['meta']['lifecycle']);
    }

    /**
     * Les points de reprise : un par tour déjà joué, l'état courant exclu.
     *
     * Le premier est le snapshot 0 et il porte `setup: true` — « début du tour 1 » et « avant le
     * mulligan » sont un seul état, et l'écran doit pouvoir le nommer pour ce qu'il est.
     */
    public function test_the_targets_are_the_first_state_of_each_turn(): void
    {
        [$client, $sessionId] = $this->game();
        $this->play($client, $sessionId, 4);

        $client->request('GET', sprintf('/api/sessions/%d/rollback', $sessionId));
        self::assertResponseIsSuccessful();
        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        $targets = $body['data']['targets'];
        self::assertNotSame([], $targets);
        self::assertSame(0, $targets[0]['sequence']);
        self::assertSame(1, $targets[0]['turn']);
        self::assertTrue($targets[0]['setup'], 'le tour 1 commence avant le mulligan');

        $latest = $body['meta']['latestSequence'];
        foreach ($targets as $target) {
            self::assertLessThan($latest, $target['sequence'], 'l’état courant n’est pas une cible');
        }
    }

    /**
     * Lire les points de reprise demande un compte — comme `/state` et `/journal` (2026-08-16).
     *
     * Ce test disait l'inverse (« c'est public, comme `/sessions` et `/journal` ») et il est
     * retourné plutôt que supprimé : tout le bloc « session » est passé derrière
     * l'authentification, et l'appui qu'il citait a cédé avec lui.
     *
     * `401` en JSON et non une redirection : le point d'entrée du pare-feu `form_login` renverrait
     * du HTML que `fetch()` finirait par parser (`.agent/routing.md`).
     */
    public function test_reading_the_targets_needs_an_account(): void
    {
        [$client, $sessionId] = $this->game(login: false);

        $client->request('GET', sprintf('/api/sessions/%d/rollback', $sessionId));

        self::assertResponseStatusCodeSame(401);
        self::assertSame('UNAUTHENTICATED', $this->error($client)['code']);
    }

    /**
     * Mais **aucun siège**, et c'est ce qui distingue encore les deux verbes de cette route.
     *
     * Un inconnu connecté lit les points de reprise et se voit refuser le retour lui-même
     * (`test_someone_who_holds_no_seat_cannot_roll_back`, juste en dessous). La frontière entre
     * lire et écrire n'est plus dans l'authentification depuis le revirement, elle est ici.
     */
    public function test_reading_the_targets_needs_no_seat(): void
    {
        [$client, $sessionId] = $this->game();
        $this->play($client, $sessionId, 2);

        $client->loginUser($this->stranger());
        $client->request('GET', sprintf('/api/sessions/%d/rollback', $sessionId));

        self::assertResponseIsSuccessful();
    }

    /** Mais revenir en arrière écrit, donc demande un compte — même règle que `POST /advance`. */
    public function test_an_anonymous_visitor_cannot_roll_back(): void
    {
        [$client, $sessionId] = $this->game(login: false);

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/rollback', $sessionId), ['seq' => 0, 'target' => 0]);

        self::assertResponseStatusCodeSame(401);
    }

    /** Et il faut tenir un siège de cette partie-là. */
    public function test_someone_who_holds_no_seat_cannot_roll_back(): void
    {
        [$client, $sessionId] = $this->game();
        $seq = $this->play($client, $sessionId, 2);

        $client->loginUser($this->stranger());
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/rollback', $sessionId), [
            'seq' => $seq,
            'target' => 1,
        ]);

        self::assertResponseStatusCodeSame(403);
        self::assertSame('NOT_A_PLAYER', $this->error($client)['code']);
    }

    /**
     * **Une partie de mesure — aucun siège humain — reste manipulable.**
     *
     * C'est le cas d'usage de l'outil : c'est précisément une partie CPU contre CPU qu'on met au
     * point, et personne ne pourrait la dérouler autrement. Même exception que `POST /advance`.
     */
    public function test_a_cpu_only_game_can_be_rolled_back_by_any_account(): void
    {
        [$client, $sessionId] = $this->game(cpuSeats: [0, 1], login: false);

        // Le compte est exigé pour AVANCER aussi, et par la même exception : une partie sans siège
        // humain se déroule et se reprend par n'importe quel compte, sinon personne ne le pourrait.
        $client->loginUser($this->stranger());
        $seq = $this->play($client, $sessionId, 2);

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/rollback', $sessionId), [
            'seq' => $seq,
            'target' => 1,
        ]);

        self::assertResponseIsSuccessful();
    }

    /** Un écran en retard viserait un tour que le joueur n'a plus sous les yeux. */
    public function test_a_stale_sequence_is_refused_with_409(): void
    {
        [$client, $sessionId] = $this->game();
        $this->play($client, $sessionId, 2);

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/rollback', $sessionId), [
            'seq' => 99,
            'target' => 1,
        ]);

        self::assertResponseStatusCodeSame(409);
        self::assertSame('STALE_SEQUENCE', $this->error($client)['code']);
    }

    /** Un état qui n'existe pas : le même code que `GET /state?sequence=N`, pour le même refus. */
    public function test_an_unknown_target_is_refused_with_404(): void
    {
        [$client, $sessionId] = $this->game();
        $seq = $this->play($client, $sessionId, 2);

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/rollback', $sessionId), [
            'seq' => $seq,
            'target' => 900,
        ]);

        self::assertResponseStatusCodeSame(404);
        self::assertSame('NO_SNAPSHOT', $this->error($client)['code']);
    }

    /** Revenir là où l'on est n'ajouterait qu'un jumeau du dernier état : refusé plutôt qu'écrit. */
    public function test_rolling_back_to_the_current_state_is_refused(): void
    {
        [$client, $sessionId] = $this->game();
        $seq = $this->play($client, $sessionId, 2);
        $before = $this->snapshotCount($sessionId);

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/rollback', $sessionId), [
            'seq' => $seq,
            'target' => $seq,
        ]);

        self::assertResponseStatusCodeSame(409);
        self::assertSame('ALREADY_AT_TARGET', $this->error($client)['code']);
        self::assertSame($before, $this->snapshotCount($sessionId), 'un refus n’écrit rien');
    }

    /** Le payload est `{seq, target}` et rien d'autre. */
    public function test_a_malformed_payload_is_refused_with_400(): void
    {
        [$client, $sessionId] = $this->game();

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/rollback', $sessionId), ['seq' => 0]);

        self::assertResponseStatusCodeSame(400);
        self::assertSame('INVALID_PAYLOAD', $this->error($client)['code']);
    }

    /**
     * **Rejouer les mêmes gestes depuis un retour arrière redonne les mêmes états.**
     *
     * C'est ce qui rend l'outil utile plutôt que curieux : `randomizerFor()` dérive son flux de
     * `(graine, opération, occurrence)` et le compteur d'occurrences voyage **dans** le payload,
     * donc un état recopié reprend son hasard exactement où il l'avait laissé. Mettre au point un
     * déclenchement demande de repasser au même endroit avec la même main.
     */
    public function test_replaying_the_same_steps_after_a_rollback_yields_the_same_states(): void
    {
        [$client, $sessionId] = $this->game();

        $seq = $this->play($client, $sessionId, 4);
        $original = array_map(fn (int $n): array => $this->stateOf($sessionId, $n), range(2, $seq));

        $this->rollback($client, $sessionId, seq: $seq, target: 1);
        $resumed = $this->play($client, $sessionId, $seq - 1);

        $replayed = array_map(
            fn (int $n): array => $this->stateOf($sessionId, $n),
            range($seq + 2, $resumed),
        );

        self::assertSame($original, $replayed, 'même graine, mêmes compteurs, mêmes tirages');
    }

    /* ---- Montage ---------------------------------------------------------- */

    /**
     * @return array<string, mixed>
     */
    private function rollback(KernelBrowser $client, int $sessionId, int $seq, int $target): array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/rollback', $sessionId), [
            'seq' => $seq,
            'target' => $target,
        ]);
        self::assertResponseIsSuccessful();

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    /** Fait avancer la partie de `$steps` pas, et rend le rang atteint. */
    private function play(KernelBrowser $client, int $sessionId, int $steps): int
    {
        $seq = $this->latestSequence($sessionId);
        for ($n = 0; $n < $steps; $n++) {
            $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), ['seq' => $seq]);
            self::assertResponseIsSuccessful();
            $step = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data']['step'];
            self::assertNotNull($step, 'la partie s’est arrêtée avant le nombre de pas demandé');
            $seq = $step['sequence'];
        }

        return $seq;
    }

    /**
     * L'état d'après les deux Mulligans, posé à la main par-dessus un snapshot 0 qui les attend.
     *
     * Le raccourci est le même que celui de `GameSessionAdvanceControllerTest` : monter le plateau
     * plutôt que le jouer, parce que ce fichier éprouve le retour arrière et non la 117. Ce qui
     * compte pour lui est qu'un état *antérieur* attende le Mulligan et que l'état courant non — le
     * reste est la matière du fichier d'à côté.
     */
    private function appendMulliganedState(int $sessionId): int
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $session = $this->session($sessionId);
        $zero = $this->snapshots()->findOneBySequence($session, 0);
        self::assertNotNull($zero);

        $board = Boardgame::fromArray($zero->getState());
        $board->markMulliganed(0);
        $board->markMulliganed(1);

        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);
        $snapshot = (new GameSnapshot())
            ->setSequence(1)
            ->setState($state)
            ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
            ->setTurnNumber($board->turnNumber())
            ->setPhase($board->currentPhase()->value)
        ;
        $session->addSnapshot($snapshot);
        $entityManager->persist($snapshot);
        $entityManager->flush();

        return 1;
    }

    /** @return array<string, mixed> */
    private function error(KernelBrowser $client): array
    {
        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['error'];
    }

    /** @return array<string, mixed> */
    private function stateOf(int $sessionId, int $sequence): array
    {
        $snapshot = $this->snapshots()->findOneBySequence($this->session($sessionId), $sequence);
        self::assertNotNull($snapshot, sprintf('no snapshot %d', $sequence));

        return $snapshot->getState();
    }

    private function snapshotCount(int $sessionId): int
    {
        return count($this->snapshots()->findBy(['session' => $this->session($sessionId)]));
    }

    private function latestSequence(int $sessionId): int
    {
        return $this->snapshots()->nextSequenceFor($this->session($sessionId)) - 1;
    }

    private function statusOf(int $sessionId): string
    {
        return $this->session($sessionId)->getStatus()->value;
    }

    /** Une partie gagnée sans la jouer : ce fichier éprouve le retour arrière, pas la 474. */
    private function declareFinished(int $sessionId): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $session = $this->session($sessionId);
        $session->setStatus(SessionStatus::Finished)->setWinnerIndex(0);
        $entityManager->flush();
    }

    private function session(int $sessionId): GameSession
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $entityManager->clear();
        $session = $entityManager->find(GameSession::class, $sessionId);
        self::assertNotNull($session);

        return $session;
    }

    private function snapshots(): GameSnapshotRepository
    {
        $repository = static::getContainer()->get(GameSnapshotRepository::class);
        \assert($repository instanceof GameSnapshotRepository);

        return $repository;
    }

    private function stranger(): User
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $suffix = random_int(1, 999999999);
        $user = (new User())
            ->setEmail(sprintf('rollback-out-%d@example.test', $suffix))
            ->setUsername(sprintf('rollback-out-%d', $suffix))
            ->setPassword('x')
        ;
        $entityManager->persist($user);
        $entityManager->flush();
        $this->userIds[] = (int) $user->getId();

        return $user;
    }

    /**
     * @param list<int> $cpuSeats
     *
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(array $cpuSeats = [], bool $login = true, bool $mulliganed = true): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        foreach ([0, 1] as $position) {
            $suffix = random_int(1, 999999999);
            $user = (new User())
                ->setEmail(sprintf('rollback-%d@example.test', $suffix))
                ->setUsername(sprintf('rollback-%d', $suffix))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $this->users[$position] = $user;
        }
        $entityManager->flush();
        foreach ($this->users as $user) {
            $this->userIds[] = (int) $user->getId();
        }

        $board = Boardgame::newDuel('m-rollback', 'Seat zero', 'Seat one', rngSeed: 4242);
        $this->fill($board);
        if ($mulliganed) {
            $board->markMulliganed(0);
            $board->markMulliganed(1);
        }

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::Setup)
        ;

        foreach ([0, 1] as $position) {
            $isCpu = in_array($position, $cpuSeats, true) || !$mulliganed;
            $seat = (new GameSessionSeat())
                ->setPosition($position)
                ->setController($isCpu ? SeatController::Cpu : SeatController::Human)
            ;
            if ($isCpu) {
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
            $human = null;
            foreach ($session->getSeats() as $seat) {
                if ($seat->isHuman()) {
                    $human = $seat->getPosition();
                    break;
                }
            }
            $client->loginUser($this->users[$human ?? 0]);
        }

        return [$client, (int) $session->getId()];
    }

    /** Assez de cartes pour que le début de tour ait de quoi travailler (315.3.b, 315.4.b). */
    private function fill(Boardgame $board): void
    {
        foreach ([0, 1] as $seat) {
            $player = $board->player($seat);
            for ($i = 0; $i < 20; $i++) {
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
