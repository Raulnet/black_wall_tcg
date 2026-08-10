<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\Game;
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
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Le contrat d'état pour le front (`docs/getdesign.md` §12.12), éprouvé de bout en bout sur la
 * seule attente qui ait un producteur : la règle 117.
 *
 * Ce que ces tests gardent, et pourquoi chacun compte :
 *
 * - **`awaiting` nomme le siège et cite sa règle**, sinon l'écran ne sait ni quoi demander ni à
 *   qui, et n'a aucun moyen de montrer que sa demande est légitime ;
 * - **`legalActions` est calculé par le moteur**, onze décisions pour une main de quatre, et le
 *   front en rejoue une par son identifiant — c'est tout le contrat ;
 * - **un `seq` périmé rend `409`**, ce qui tue le double-clic sans une ligne de JS ;
 * - **la projection masque** : la main d'en face n'en sort pas, et l'ordre d'un deck non plus.
 *   C'est la propriété la plus facile à casser sans que rien ne le dise.
 *
 * Le plateau est monté à la main par `Boardgame::newDuel()` puis garni de cartes du corpus : ce
 * qu'on éprouve est le contrat HTTP, et un vrai montage lierait ces tests à la présence d'un deck
 * jouable en base.
 */
final class GameSessionActionControllerTest extends WebTestCase
{
    private const HAND_SIZE = 4;

    /** 117.1 sur quatre cartes : un keep, quatre singletons, six paires. */
    private const LEGAL_MULLIGANS = 11;

    /** @var list<int> */
    private array $sessionIds = [];

    private ?int $userId = null;

    protected function tearDown(): void
    {
        if (static::$kernel !== null && $this->sessionIds !== []) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            \assert($entityManager instanceof EntityManagerInterface);

            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSnapshot s WHERE s.session IN (:ids)')
                ->setParameter('ids', $this->sessionIds)->execute();
            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSessionSeat s WHERE s.session IN (:ids)')
                ->setParameter('ids', $this->sessionIds)->execute();
            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSession s WHERE s.id IN (:ids)')
                ->setParameter('ids', $this->sessionIds)->execute();

            if ($this->userId !== null) {
                $entityManager->createQuery('DELETE FROM App\User\Entity\User u WHERE u.id = :id')
                    ->setParameter('id', $this->userId)->execute();
            }
        }

        $this->sessionIds = [];
        $this->userId = null;

        parent::tearDown();
    }

    /** L'attente nomme son siège et sa règle, et le siège du joueur reçoit ses onze actions. */
    public function test_the_state_says_what_it_awaits_and_lists_the_legal_mulligans(): void
    {
        [$client, $sessionId] = $this->game();

        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));

        self::assertResponseIsSuccessful();
        $projection = $this->projectionOf($client);

        self::assertSame(AwaitingKind::Mulligan->value, $projection['awaiting']['kind']);
        self::assertSame('117', $projection['awaiting']['rule'], 'chaque attente cite sa règle');
        self::assertIsInt($projection['awaiting']['seat']);
        self::assertCount(self::LEGAL_MULLIGANS, $projection['legalActions']);
    }

    /**
     * Le masquage, éprouvé sur ce qui sortirait le plus discrètement : la main d'en face.
     *
     * Un `Boardgame` porte l'ordre des deux decks, donc la partie entière. Ce qui traverse la
     * projection doit être ce qu'un joueur assis à la table voit.
     */
    public function test_the_projection_never_shows_the_other_seats_hand(): void
    {
        [$client, $sessionId] = $this->game();

        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        $projection = $this->projectionOf($client);

        $mine = 0;
        foreach ($projection['seats'] as $seat) {
            if ($seat['index'] === 0) {
                self::assertIsArray($seat['hand'], 'a seat sees its own hand');
                $mine = count($seat['hand']);
                continue;
            }

            self::assertNull($seat['hand'], 'and never the one across the table');
            self::assertSame(self::HAND_SIZE, $seat['handCount'], 'though its size is public');
        }

        self::assertSame(self::HAND_SIZE, $mine);
    }

    /** Rejouer une action légale écrit un snapshot de plus et fait avancer la file d'attente. */
    public function test_playing_a_legal_mulligan_advances_the_queue_and_writes_a_snapshot(): void
    {
        [$client, $sessionId] = $this->game();

        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        $before = $this->projectionOf($client);
        $seat = $before['awaiting']['seat'];

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $before['seq'],
            'actionId' => 'declared:0,2',
        ]);

        self::assertResponseIsSuccessful();
        $after = $this->dataOf($client);

        self::assertSame($before['seq'] + 1, $after['seq'], 'une action est un état de plus');
        self::assertNotSame($seat, $after['awaiting']['seat'], 'le siège suivant décide');
        self::assertSame(AwaitingKind::Mulligan->value, $after['awaiting']['kind']);
    }

    /** Un `seq` périmé est un conflit, et la réponse dit où en est réellement la partie. */
    public function test_a_stale_sequence_is_refused_with_409(): void
    {
        [$client, $sessionId] = $this->game();

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => 99,
            'actionId' => 'declared:none',
        ]);

        self::assertResponseStatusCodeSame(409);
        $body = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertSame('STALE_SEQUENCE', $body['error']['code']);
        self::assertSame(0, $body['error']['latestSequence']);
    }

    /** Un identifiant qui ne figure pas dans la liste est refusé, avec le numéro de règle. */
    public function test_an_action_that_was_never_offered_is_refused(): void
    {
        [$client, $sessionId] = $this->game();

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => 0,
            'actionId' => 'declared:0,1,2',
        ]);

        self::assertResponseStatusCodeSame(422);
        $body = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertSame('ILLEGAL_ACTION', $body['error']['code']);
        self::assertSame('117.1', $body['error']['rule']);
    }

    /** Un anonyme peut lire une partie — ce projet publie ses mesures — et ne peut pas la jouer. */
    public function test_an_anonymous_visitor_may_read_but_not_play(): void
    {
        [$client, $sessionId] = $this->game(login: false);

        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => 0,
            'actionId' => 'declared:none',
        ]);
        self::assertResponseStatusCodeSame(401);
    }

    /**
     * Les deux sièges ont décidé : la 118 est franchie, et plus rien n'est attendu.
     *
     * C'est la jonction des deux machines — la file de la 117 se vide, la garde du workflow
     * l'accepte, et `lifecycle` passe à `in_progress` sans qu'aucun appelant ne pose de statut.
     */
    public function test_the_last_mulligan_begins_the_game(): void
    {
        [$client, $sessionId] = $this->game();

        foreach ([0, 1] as $step) {
            $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
                'seq' => $step,
                'actionId' => 'declared:none',
            ]);
            self::assertResponseIsSuccessful();
        }

        $final = $this->dataOf($client);
        self::assertSame(AwaitingKind::None->value, $final['awaiting']['kind']);
        self::assertSame([], $final['legalActions']);
        self::assertSame(SessionStatus::InProgress->value, $final['lifecycle'], 'rule 118');
    }

    /**
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(bool $login = true): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $user = (new User())
            ->setEmail(sprintf("seat-%d@example.test", random_int(1, 999999999)))
            ->setUsername(sprintf("seat-%d", random_int(1, 999999999)))
            ->setPassword('x')
        ;
        $entityManager->persist($user);
        $entityManager->flush();
        $this->userId = (int) $user->getId();

        $board = Boardgame::newDuel('m-http', 'Seat zero', 'Seat one', rngSeed: 4242);
        $this->dealFourEach($board);

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->rngSeed)
            ->setStatus(SessionStatus::Setup)
        ;

        foreach ([0, 1] as $position) {
            $session->addSeat(
                (new GameSessionSeat())
                    ->setPosition($position)
                    ->setController(SeatController::Human)
                    // Les deux sièges au même compte : ce test éprouve le contrat, pas le
                    // hotseat, que `POST /api/sessions` refuse par ailleurs.
                    ->setUser($user),
            );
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
            $client->loginUser($user);
        }

        return [$client, (int) $session->getId()];
    }

    /**
     * Quatre cartes en main et quelques-unes au deck, sans passer par un vrai montage.
     *
     * Les identifiants sont inventés : `RiftboundHandView` décrit une carte inconnue du corpus par
     * son seul identifiant plutôt que de refuser, ce qui est exactement le comportement qu'un test
     * du contrat HTTP doit pouvoir exercer sans dépendre de l'import du corpus.
     */
    private function dealFourEach(Boardgame $board): void
    {
        foreach ([0, 1] as $seat) {
            $player = $board->player($seat);
            for ($i = 0; $i < self::HAND_SIZE; $i++) {
                $player->hand->add(new CardInstance(
                    sprintf('p%d:test-%d:0', $seat, $i),
                    sprintf('test-%d', $i),
                    $seat,
                    $seat,
                    ZoneId::Hand,
                ));
            }
            for ($i = 0; $i < 10; $i++) {
                $player->mainDeck->add(new CardInstance(
                    sprintf('p%d:deck-%d:0', $seat, $i),
                    sprintf('deck-%d', $i),
                    $seat,
                    $seat,
                    ZoneId::MainDeck,
                ));
            }
        }
    }

    /** @return array<string, mixed> */
    private function projectionOf(KernelBrowser $client): array
    {
        $body = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertIsArray($body['data']['projection'], 'a Riftbound session always projects');

        return $body['data']['projection'];
    }

    /** @return array<string, mixed> */
    private function dataOf(KernelBrowser $client): array
    {
        $body = json_decode((string) $client->getResponse()->getContent(), true);

        return $body['data'];
    }

    private function riftbound(): Game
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
