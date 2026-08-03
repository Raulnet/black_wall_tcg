<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * L'endpoint des KPI, et la garantie qui compte : **on ne rend jamais une analyse d'un état
 * périmé sans le dire**.
 *
 * Voir `CardCatalogControllerTest` pour la base de test et `make test-db`.
 */
final class DeckAnalysisControllerTest extends WebTestCase
{
    private ?int $deckId = null;

    protected function tearDown(): void
    {
        if ($this->deckId !== null && static::$kernel !== null) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            foreach (['DeckCard dc WHERE dc.deck', 'DeckAnalyse a WHERE a.deck'] as $target) {
                $entityManager->createQuery(sprintf('DELETE FROM App\Core\Deck\Entity\%s = :deck', $target))
                    ->setParameter('deck', $this->deckId)->execute();
            }

            $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\Deck d WHERE d.id = :deck')
                ->setParameter('deck', $this->deckId)->execute();
        }

        $this->deckId = null;

        parent::tearDown();
    }

    /** Un deck jamais analysé n'est pas une erreur : c'est l'état d'un deck qu'on vient de créer. */
    public function test_a_deck_never_analysed_returns_null_rather_than_an_error(): void
    {
        $client = $this->clientWithDeck();

        $client->request('GET', sprintf('/api/decks/%d/analysis', $this->deckId));
        $body = json_decode((string) $client->getResponse()->getContent(), true);

        self::assertResponseIsSuccessful();
        self::assertTrue($body['success']);
        self::assertNull($body['data']);
    }

    public function test_a_run_returns_the_kpis_and_stamps_the_revision(): void
    {
        $client = $this->clientWithDeck();

        $body = $this->analyse($client, ['revision' => 1]);

        self::assertResponseIsSuccessful();
        self::assertSame(1, $body['data']['revision']);
        self::assertFalse($body['data']['stale']);
        self::assertCount(2, $body['data']['kpis']);
        self::assertArrayHasKey('curve', $body['data']);
        self::assertArrayHasKey('domainBalance', $body['data']);
        self::assertNotNull($body['data']['computedAt']);
    }

    /**
     * Une révision périmée répond `409` **avec la révision réelle** : rendre l'analyse d'un
     * état qui n'existe plus sans le dire est précisément ce que la marque de fraîcheur
     * existe pour empêcher.
     */
    public function test_a_stale_revision_is_refused_with_the_real_one(): void
    {
        $client = $this->clientWithDeck();

        $body = $this->analyse($client, ['revision' => 99]);

        self::assertResponseStatusCodeSame(409);
        self::assertFalse($body['success']);
        self::assertSame('STALE_REVISION', $body['error']['code']);
        self::assertSame(1, $body['meta']['revision']);
    }

    /** Sans révision, l'appelant déclare ne pas en avoir : on calcule sur l'état courant. */
    public function test_a_run_without_a_revision_is_accepted(): void
    {
        $client = $this->clientWithDeck();

        $this->analyse($client, []);

        self::assertResponseIsSuccessful();
    }

    /**
     * Le second calcul **remplace** le premier plutôt que d'empiler une version : le builder
     * recalcule après chaque rafale d'édition, et une version par rafale ferait de
     * l'historique un journal de frappe.
     */
    public function test_running_twice_replaces_rather_than_stacks_versions(): void
    {
        $client = $this->clientWithDeck();

        $first = $this->analyse($client, []);
        $second = $this->analyse($client, []);

        self::assertSame($first['data']['schemaVersion'], $second['data']['schemaVersion']);

        $count = static::getContainer()->get(EntityManagerInterface::class)
            ->createQuery('SELECT COUNT(a.id) FROM App\Core\Deck\Entity\DeckAnalyse a WHERE a.deck = :deck')
            ->setParameter('deck', $this->deckId)
            ->getSingleScalarResult();

        self::assertSame(1, (int) $count);
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function analyse(KernelBrowser $client, array $payload): array
    {
        $client->request(
            'POST',
            sprintf('/api/decks/%d/analysis', $this->deckId),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload, JSON_THROW_ON_ERROR),
        );

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    private function clientWithDeck(): KernelBrowser
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $game = static::getContainer()->get(GameRepository::class)->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make test-db` first.');
        }

        $deck = new Deck();
        $deck->setName('Analysis test ' . uniqid());
        $deck->setGame($game);

        // Un deck vide s'analyse, mais un deck qui contient quelque chose éprouve la courbe
        // et l'équilibre de domaine, qui sont les deux moitiés de la colonne.
        $card = $entityManager->createQueryBuilder()
            ->select('c')->from(CardRiftbound::class, 'c')
            ->innerJoin('c.classifications', 'cl')->where('cl.originId = :type')
            ->setParameter('type', 'unit')->setMaxResults(1)
            ->getQuery()->getOneOrNullResult();

        if ($card !== null) {
            $line = new \App\Core\Deck\Entity\DeckCard();
            $line->setCard($card)->setSection('main')->setQuantity(3);
            $deck->addDeckCard($line);
            $entityManager->persist($line);
        }

        $entityManager->persist($deck);
        $entityManager->flush();

        $this->deckId = (int) $deck->getId();

        return $client;
    }
}
