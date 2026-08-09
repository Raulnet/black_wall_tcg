<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * `POST /api/sessions` — la route qui démarre une partie.
 *
 * Ce qu'elle garde tient en une phrase : **une partie démarrée par HTTP est la même qu'une
 * partie démarrée par la commande**. C'est la condition de toute la stratégie du projet
 * (analyse → simulation → parties réelles) : trois chemins qui ne traversent pas le même
 * service ne se comparent pas. Le test l'éprouve par le résultat plutôt que par la lecture —
 * même graine, mêmes decks, même état.
 *
 * Voir `CardCatalogControllerTest` pour la base de test et `make db-test`.
 */
final class GameSessionControllerTest extends WebTestCase
{
    /** @var list<int> */
    private array $deckIds = [];

    /** @var list<int> */
    private array $sessionIds = [];

    protected function tearDown(): void
    {
        if (static::$kernel !== null) {
            $entityManager = $this->entityManager();

            foreach ($this->sessionIds as $sessionId) {
                $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSnapshot s WHERE s.session = :id')
                    ->setParameter('id', $sessionId)->execute();
                $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSessionSeat s WHERE s.session = :id')
                    ->setParameter('id', $sessionId)->execute();
                $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSession s WHERE s.id = :id')
                    ->setParameter('id', $sessionId)->execute();
            }

            foreach ($this->deckIds as $deckId) {
                $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\DeckCard dc WHERE dc.deck = :id')
                    ->setParameter('id', $deckId)->execute();
                $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\Deck d WHERE d.id = :id')
                    ->setParameter('id', $deckId)->execute();
            }
        }

        $this->deckIds = [];
        $this->sessionIds = [];

        parent::tearDown();
    }

    /**
     * Une session s'arrête **toujours** avant la 117 : le mulligan est une décision de joueur,
     * et une partie qui la prendrait à la place d'un siège humain ne serait pas la sienne.
     */
    public function test_a_session_stops_before_the_mulligan(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => $this->seats(), 'seed' => 42]);

        self::assertResponseStatusCodeSame(201);
        self::assertTrue($body['success']);
        self::assertSame(42, $body['data']['seed']);
        self::assertSame('setup', $body['data']['status']);
        self::assertSame('117', $body['meta']['setup']['stoppedBeforeRule']);
        self::assertSame(0, $body['meta']['snapshotSequence']);
        self::assertContains($body['meta']['setup']['firstPlayerIndex'], [0, 1]);
    }

    /** Les sièges sont rendus dans l'ordre des positions, avec qui les contrôle. */
    public function test_the_seats_are_stored_and_returned(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => [
            ['deck' => $this->deckIds[0], 'controller' => 'human', 'name' => 'Raulnet'],
            ['deck' => $this->deckIds[1], 'controller' => 'cpu', 'behaviour' => 'unplayable_first_turn'],
        ]]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame([0, 1], array_column($body['data']['seats'], 'position'));
        self::assertSame(['human', 'cpu'], array_column($body['data']['seats'], 'controller'));
        self::assertSame([null, 'unplayable_first_turn'], array_column($body['data']['seats'], 'behaviour'));
        self::assertSame('Raulnet', $body['data']['seats'][0]['name']);
    }

    /**
     * **Un siège CPU sans comportement ne sait rien décider**, et c'est refusé plutôt que
     * rattrapé par un défaut : une partie mesurée doit pouvoir nommer la stratégie qui l'a jouée.
     */
    public function test_a_cpu_seat_without_a_behaviour_is_refused(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => [
            ['deck' => $this->deckIds[0]],
            ['deck' => $this->deckIds[1], 'controller' => 'cpu'],
        ]]);

        self::assertResponseStatusCodeSame(422);
        self::assertFalse($body['success']);
        self::assertSame('INVALID_SEAT', $body['error']['code']);
    }

    /**
     * Un comportement inconnu échoue **à la création**, pendant que le client est encore devant
     * son formulaire — pas à l'étape de décision, trois écrans plus loin.
     */
    public function test_an_unknown_behaviour_is_refused(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => [
            ['deck' => $this->deckIds[0]],
            ['deck' => $this->deckIds[1], 'controller' => 'cpu', 'behaviour' => 'always_win'],
        ]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('INVALID_SEAT', $body['error']['code']);
        self::assertStringContainsString('unplayable_first_turn', $body['error']['message']);
    }

    public function test_an_unknown_deck_is_refused(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => [
            ['deck' => $this->deckIds[0]],
            ['deck' => 999999999],
        ]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('INVALID_SEAT', $body['error']['code']);
    }

    /** Un duel a deux sièges. Trois n'est pas un duel, et un n'est pas une partie. */
    public function test_a_duel_needs_exactly_two_seats(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => [['deck' => $this->deckIds[0]]]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('INVALID_SEAT', $body['error']['code']);
    }

    /**
     * **La garantie du découpage** : la même graine et les mêmes decks rendent le même état par
     * HTTP que par le service. Si la route montait la manche autrement, ces deux JSON
     * différeraient — et le simulateur, qui appelle le service, émulerait une partie que
     * personne ne joue.
     */
    public function test_the_route_produces_the_state_the_service_produces(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, [
            'seats' => $this->seats(),
            'seed' => 4242,
            'matchId' => 'iso-check',
        ]);

        $setup = static::getContainer()->get(RiftboundGameSetup::class);
        \assert($setup instanceof RiftboundGameSetup);

        $deckOne = $this->entityManager()->find(Deck::class, $this->deckIds[0]);
        $deckTwo = $this->entityManager()->find(Deck::class, $this->deckIds[1]);
        self::assertNotNull($deckOne);
        self::assertNotNull($deckTwo);

        $direct = $setup->setUp('iso-check', 4242, $deckOne, $deckTwo);

        self::assertSame(
            json_decode(json_encode($direct->game, JSON_THROW_ON_ERROR), true),
            $body['data']['state'],
        );
    }

    /** L'état rendu est bien celui qui a été écrit : la réponse ne re-sérialise rien. */
    public function test_the_response_state_is_the_stored_snapshot(): void
    {
        $client = $this->clientWithDecks();

        $body = $this->post($client, ['seats' => $this->seats(), 'seed' => 11]);

        $session = $this->entityManager()->find(GameSession::class, $body['data']['sessionId']);
        self::assertNotNull($session);
        self::assertCount(1, $session->getSnapshots());

        $snapshot = $session->getSnapshots()->first();
        self::assertInstanceOf(GameSnapshot::class, $snapshot);
        self::assertSame($body['data']['state'], $snapshot->getState());
    }

    /**
     * Deux sièges humains, un deck chacun — la forme la plus simple qu'un duel accepte.
     *
     * @return list<array<string, mixed>>
     */
    private function seats(): array
    {
        return [['deck' => $this->deckIds[0]], ['deck' => $this->deckIds[1]]];
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function post(KernelBrowser $client, array $payload): array
    {
        $client->request(
            'POST',
            '/api/sessions',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload, JSON_THROW_ON_ERROR),
        );

        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        if (($body['data']['sessionId'] ?? null) !== null) {
            $this->sessionIds[] = (int) $body['data']['sessionId'];
        }

        return $body;
    }

    /**
     * Deux decks jouables **au sens de `assertPlayable`**, et rien de plus : un Champion
     * Legend, un Chosen Champion, exactement trois Battlefields (485.4.a) et de quoi tirer
     * quatre cartes (116). Le setup ne lit que des `originId` — construire un deck de corpus
     * complet n'éprouverait rien de plus et lierait le test à une liste importée.
     */
    private function clientWithDecks(): KernelBrowser
    {
        $client = static::createClient();
        $entityManager = $this->entityManager();

        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        $cards = $entityManager->createQueryBuilder()
            ->select('c')->from(CardRiftbound::class, 'c')
            ->orderBy('c.originId', 'ASC')->setMaxResults(12)
            ->getQuery()->getResult();

        if (count($cards) < 12) {
            self::markTestSkipped('Not enough Riftbound cards in the database — run `make db-test` first.');
        }

        foreach ([0, 1] as $seat) {
            $deck = new Deck();
            $deck->setName(sprintf('Session test %d %s', $seat, uniqid()));
            $deck->setGame($game);

            $sections = [
                'legend' => [$cards[0]],
                'champion' => [$cards[1]],
                'battlefield' => [$cards[2], $cards[3], $cards[4]],
                'main' => [$cards[5], $cards[6], $cards[7], $cards[8]],
                'rune' => [$cards[9], $cards[10], $cards[11]],
            ];

            foreach ($sections as $section => $sectionCards) {
                foreach ($sectionCards as $card) {
                    $line = (new DeckCard())->setCard($card)->setSection($section)->setQuantity(1);
                    $deck->addDeckCard($line);
                    $entityManager->persist($line);
                }
            }

            $entityManager->persist($deck);
            $entityManager->flush();

            $this->deckIds[] = (int) $deck->getId();
        }

        return $client;
    }
}
