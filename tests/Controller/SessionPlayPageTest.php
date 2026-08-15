<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * `/sessions/{id}` — le **shell** de la vue de partie.
 *
 * Ce gabarit ne rend aucun état : le premier geste de son JS est d'appeler
 * `GET /api/sessions/{id}/state`, et servir l'état dans le HTML puis le rafraîchir en JSON
 * donnerait deux sérialisations du même plateau. Ce qu'un test peut donc éprouver ici est
 * exactement ce que le shell porte : des conteneurs vides et les URL que le JS appellera — parce
 * qu'une route se construit avec `path()` et jamais en concaténant une chaîne côté navigateur.
 *
 * La session est montée **à la main**, comme dans `SessionListPageTest` et pour la même raison :
 * un vrai montage lierait ce test à la disponibilité du corpus.
 */
final class SessionPlayPageTest extends WebTestCase
{
    private ?int $sessionId = null;

    protected function tearDown(): void
    {
        if (static::$kernel !== null && $this->sessionId !== null) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            \assert($entityManager instanceof EntityManagerInterface);

            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSessionSeat s WHERE s.session = :id')
                ->setParameter('id', $this->sessionId)->execute();
            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSession s WHERE s.id = :id')
                ->setParameter('id', $this->sessionId)->execute();
        }

        $this->sessionId = null;

        parent::tearDown();
    }

    /**
     * La colonne d'outils est dans le cadre, et elle porte les deux URL du retour arrière.
     *
     * Les deux ensemble : une colonne sans URL serait un bouton qui ne peut rien demander, et une
     * URL sans colonne un point d'entrée que rien n'atteint.
     */
    public function test_the_board_carries_the_tool_column_and_its_two_routes(): void
    {
        $client = static::createClient();
        $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.rb-bd [data-tools]', 'la colonne vit DANS le cadre 16/9');
        self::assertSelectorExists('[data-tools][data-targets-url][data-rollback-url]');
        self::assertSelectorExists('[data-tools] [data-rollback-open]');
    }

    /**
     * Le bouton part **éteint** : il n'a de cible qu'une fois un tour joué.
     *
     * Éteint et non absent, et c'est la différence que ce test verrouille — une commande qui
     * disparaîtrait dirait « elle n'existe pas » là où elle dit « pas encore ».
     */
    public function test_the_rollback_button_starts_disabled(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertNotNull($crawler->filter('[data-rollback-open]')->attr('disabled'));
    }

    /**
     * La modale de confirmation existe, **vide**, et elle dit que rien n'est supprimé.
     *
     * Vide parce que ses points de reprise viennent de l'API comme tout le reste de cet écran ; et
     * la phrase est éprouvée parce que c'est elle qui rend l'outil utilisable : un joueur qui
     * croirait effacer douze tours n'oserait pas s'en servir.
     */
    public function test_the_confirmation_modal_is_served_empty_and_promises_nothing_is_deleted(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#rollback-modal [data-rollback-list]');
        self::assertSelectorExists('#rollback-modal [data-rollback-confirm]');
        self::assertSame('', trim($crawler->filter('[data-rollback-list]')->text()));
        self::assertStringContainsString(
            'Rien n\'est supprimé',
            html_entity_decode($crawler->filter('#rollback-modal .modal-body')->text()),
        );
    }

    /** Le composant est neuf : sa feuille est chargée par la seule vue qui en a l'usage. */
    public function test_the_view_loads_the_tool_column_stylesheet(): void
    {
        $client = static::createClient();
        $client->request('GET', sprintf('/sessions/%d', $this->game()));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('link[href="/css/rb-bd-tools.css"]');
    }

    private function game(): int
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        $session = (new GameSession())
            ->setGame($game)
            ->setMode('1v1_duel')
            ->setRngSeed(random_int(1, 999999))
            ->setStatus(SessionStatus::InProgress)
        ;
        foreach ([0, 1] as $position) {
            $session->addSeat(
                (new GameSessionSeat())
                    ->setPosition($position)
                    ->setController(SeatController::Cpu)
                    ->setBehaviour('keep'),
            );
        }

        $entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $entityManager->persist($seat);
        }
        $entityManager->flush();

        $this->sessionId = (int) $session->getId();

        return $this->sessionId;
    }
}
