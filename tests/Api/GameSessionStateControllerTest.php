<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * `GET /api/sessions/{id}/state` — **le premier appel que fait la vue de jeu**, et le seul
 * chemin par lequel un plateau atteint l'écran.
 *
 * Ce que ces tests gardent : l'état rendu est celui qui a été **écrit**, jamais recalculé, et
 * un état antérieur reste lisible — « reprendre depuis un état » commence par pouvoir en lire
 * un.
 *
 * Voir `CardCatalogControllerTest` pour la base de test et `make db-test`.
 */
final class GameSessionStateControllerTest extends WebTestCase
{
    /** @var list<int> */
    private array $deckIds = [];

    private ?int $sessionId = null;

    /** Le compte qui démarre la partie : la création exige d'être connecté. */
    private ?int $userId = null;

    protected function tearDown(): void
    {
        if (static::$kernel !== null) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            \assert($entityManager instanceof EntityManagerInterface);

            foreach (['GameSnapshot s WHERE s.session', 'GameSessionSeat s WHERE s.session'] as $target) {
                $entityManager->createQuery(sprintf('DELETE FROM App\Core\Session\Entity\%s = :id', $target))
                    ->setParameter('id', $this->sessionId)->execute();
            }

            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSession s WHERE s.id = :id')
                ->setParameter('id', $this->sessionId)->execute();

            foreach ($this->deckIds as $deckId) {
                $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\DeckCard dc WHERE dc.deck = :id')
                    ->setParameter('id', $deckId)->execute();
                $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\Deck d WHERE d.id = :id')
                    ->setParameter('id', $deckId)->execute();
            }

            // Après les sièges : la colonne est en `SET NULL`, donc l'ordre inverse passerait sans
            // erreur en laissant des sièges sans joueur.
            if ($this->userId !== null) {
                $entityManager->createQuery('DELETE FROM App\User\Entity\User u WHERE u.id = :id')
                    ->setParameter('id', $this->userId)->execute();
            }
        }

        $this->deckIds = [];
        $this->sessionId = null;
        $this->userId = null;

        parent::tearDown();
    }

    /**
     * Sans paramètre, c'est le **dernier** état — ce que veut une vue qui s'ouvre. Il arrive
     * avec les sièges, que le Core connaît sans lire le payload.
     */
    public function test_the_latest_state_comes_with_its_seats(): void
    {
        $client = $this->clientWithSession();

        $client->request('GET', sprintf('/api/sessions/%d/state', $this->sessionId));
        $body = json_decode((string) $client->getResponse()->getContent(), true);

        self::assertResponseIsSuccessful();
        self::assertTrue($body['success']);
        self::assertSame(0, $body['data']['sequence']);
        self::assertSame('setup', $body['data']['status']);
        self::assertSame(['human', 'cpu'], array_column($body['data']['seats'], 'controller'));
        self::assertSame(0, $body['meta']['latestSequence']);
        self::assertSame(1, $body['meta']['snapshotCount']);
    }

    /**
     * **L'état rendu est celui qui a été écrit.** Le contrôleur recopie un payload qu'il n'a
     * pas le droit d'interpréter ; s'il le reconstruisait, la vue afficherait un plateau que
     * la base ne contient pas.
     */
    public function test_the_state_is_the_stored_payload(): void
    {
        $client = $this->clientWithSession();

        $client->request('GET', sprintf('/api/sessions/%d/state', $this->sessionId));
        $body = json_decode((string) $client->getResponse()->getContent(), true);

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $stored = $entityManager->createQuery(
            'SELECT s.state FROM App\Core\Session\Entity\GameSnapshot s WHERE s.session = :id AND s.sequence = 0',
        )->setParameter('id', $this->sessionId)->getSingleResult();

        self::assertSame($stored['state'], $body['data']['state']);
    }

    /** `?sequence=N` lit un état nommé : c'est la moitié lecture de « reprendre depuis un état ». */
    public function test_a_named_sequence_is_readable(): void
    {
        $client = $this->clientWithSession();

        $client->request('GET', sprintf('/api/sessions/%d/state?sequence=0', $this->sessionId));

        self::assertResponseIsSuccessful();
        self::assertSame(0, json_decode((string) $client->getResponse()->getContent(), true)['data']['sequence']);
    }

    /**
     * Un rang qui n'existe pas est un 404 **qui le dit**, jamais un plateau vide : un écran
     * vide se lit comme une partie qui n'a rien fait, ce qui serait faux.
     */
    public function test_an_unknown_sequence_says_so(): void
    {
        $client = $this->clientWithSession();

        $client->request('GET', sprintf('/api/sessions/%d/state?sequence=99', $this->sessionId));
        $body = json_decode((string) $client->getResponse()->getContent(), true);

        self::assertResponseStatusCodeSame(404);
        self::assertSame('NO_SNAPSHOT', $body['error']['code']);
    }

    /**
     * **Sans compte, rien** — `401` en JSON (Raulnet, 2026-08-16).
     *
     * Cette route était publique au motif qu'« une partie jouée est un résultat de mesure » ; tout
     * le bloc « session » est passé derrière l'authentification, et celle-ci est la plus concernée
     * des trois lectures : elle sert le snapshot **brut** à côté de la projection, donc la main
     * d'en face et l'ordre des deux decks (task-09).
     *
     * **Le code et le format comptent autant que le refus** : un `IsGranted` déclencherait le point
     * d'entrée du pare-feu `form_login` et rendrait une redirection HTML que le `fetch()` de la vue
     * de jeu suivrait, pour finir par parser une page de connexion en croyant lire un état
     * (`.agent/routing.md`). C'est ce que la seconde assertion garde.
     */
    public function test_reading_a_state_needs_an_account(): void
    {
        $client = $this->clientWithSession();

        // Connecté d'abord : le refus est une porte, et il faut avoir vu qu'elle s'ouvre.
        $client->request('GET', sprintf('/api/sessions/%d/state', $this->sessionId));
        self::assertResponseIsSuccessful();

        // Puis déconnecté — par le pare-feu et non par un second client : `createClient()` deux
        // fois dans un test refuse de démarrer un noyau déjà démarré, et se déconnecter est de
        // toute façon le geste réel.
        $client->request('GET', '/logout');

        $client->request('GET', sprintf('/api/sessions/%d/state', $this->sessionId));

        self::assertResponseStatusCodeSame(401);
        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertFalse($body['success']);
        self::assertSame('UNAUTHENTICATED', $body['error']['code']);
    }

    /** La vue de jeu est un shell : elle ne rend aucun état, elle porte l'URL qui le charge. */
    public function test_the_play_view_carries_the_state_url_and_no_state(): void
    {
        $client = $this->clientWithSession();

        $crawler = $client->request('GET', sprintf('/sessions/%d', $this->sessionId));

        self::assertResponseIsSuccessful();
        self::assertSame(
            sprintf('/api/sessions/%d/state', $this->sessionId),
            $crawler->filter('#board')->attr('data-state-url'),
        );
        self::assertStringNotContainsString('instanceId', (string) $client->getResponse()->getContent());
    }

    private function clientWithSession(): KernelBrowser
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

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

        // La création exige d'être connecté : un siège humain **est** un compte, donc une partie
        // anonyme aurait un joueur que rien ne nomme.
        $user = (new User())
            ->setEmail(sprintf('state-%s@test.local', uniqid()))
            ->setUsername('state-test')
            ->setPassword('irrelevant')
        ;
        $entityManager->persist($user);
        $entityManager->flush();
        $this->userId = (int) $user->getId();
        $client->loginUser($user);

        foreach ([0, 1] as $seat) {
            $deck = (new Deck())->setName(sprintf('State test %d %s', $seat, uniqid()));
            $deck->setGame($game);

            $sections = [
                'legend' => [$cards[0]], 'champion' => [$cards[1]],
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

        $client->request('POST', '/api/sessions', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'seats' => [
                ['deck' => $this->deckIds[0], 'controller' => 'human'],
                ['deck' => $this->deckIds[1], 'controller' => 'cpu', 'behaviour' => 'keep'],
            ],
            'seed' => 42,
        ], JSON_THROW_ON_ERROR));

        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $this->sessionId = (int) $body['data']['sessionId'];

        return $client;
    }
}
