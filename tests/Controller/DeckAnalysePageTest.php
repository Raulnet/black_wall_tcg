<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * La page `/decks/{id}/analyse` vue du navigateur (`getdesign.md` §12.7).
 *
 * `RiftboundKpiPageTest` couvre les vingt-sept lectures sans base ; ce qui reste à éprouver
 * ici est le **câblage** : la route existe, elle ne recalcule rien, et l'état « jamais
 * analysé » est une page utile plutôt qu'une erreur.
 *
 * Voir `CardCatalogControllerTest` pour la base de test et `make db-test`.
 */
final class DeckAnalysePageTest extends WebTestCase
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

    /**
     * **Jamais analysé n'est pas une erreur** : c'est l'état d'un deck qu'on vient de créer.
     *
     * §14.3 impose de nommer la commande manquante plutôt que d'afficher une page vide — la
     * page qui dit « lance ceci » est utile, la page blanche envoie chercher un bug.
     */
    public function test_a_deck_never_analysed_gets_the_command_rather_than_an_error(): void
    {
        $client = $this->clientWithDeck();

        $crawler = $client->request('GET', sprintf('/decks/%d/analyse', $this->deckId));

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('app:deck:analyse', $crawler->filter('.rb-diag')->text());
        self::assertCount(0, $crawler->filter('.rb-kpi'), 'Aucune carte inventée sans analyse.');
    }

    /**
     * Une fois l'analyse calculée, la page rend **les sept familles et le bandeau d'horizon**.
     *
     * Le calcul passe par l'API, pas par la page : `GET` ne doit rien écrire, et cette
     * séparation est ce qui rend la page rejouable sans effet de bord.
     */
    public function test_an_analysed_deck_shows_the_families_the_horizon_and_the_bound(): void
    {
        $client = $this->clientWithDeck();
        $client->request('POST', sprintf('/api/decks/%d/analysis', $this->deckId), [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], '{}');
        self::assertResponseIsSuccessful();

        $crawler = $client->request('GET', sprintf('/decks/%d/analyse', $this->deckId));

        self::assertResponseIsSuccessful();
        self::assertCount(7, $crawler->filter('.rb-famrail__link'), 'Sept familles, une par population.');
        self::assertCount(1, $crawler->filter('.rb-horizon'), "Le KPI 12 ouvre la page en chrome.");
        self::assertCount(1, $crawler->filter('.rb-kpi--meta'), 'Et se distingue dans sa famille.');
        self::assertStringContainsString('27 KPI', $crawler->filter('.rb-pagehead__count')->text());

        // La population est affichée sous le nom de la famille, dans le rail : c'est la
        // frontière que le découpage sert à rendre visible, pas un sous-titre décoratif.
        self::assertStringContainsString('main deck seul', $crawler->filter('.rb-famrail__pop')->first()->text());
    }

    /**
     * La page ne recalcule pas.
     *
     * Un `GET` qui écrit est un `GET` qu'un préchargement de lien déclenche — c'est la même
     * raison qui a fait de `/decks/new` un `POST`. Ici la conséquence serait plus sournoise :
     * une analyse rejouée à chaque affichage rendrait la marque de fraîcheur inutile.
     */
    public function test_opening_the_page_writes_no_analysis(): void
    {
        $client = $this->clientWithDeck();

        $client->request('GET', sprintf('/decks/%d/analyse', $this->deckId));

        self::assertResponseIsSuccessful();
        self::assertSame(0, $this->storedAnalyses());
    }

    private function storedAnalyses(): int
    {
        return (int) static::getContainer()->get(EntityManagerInterface::class)
            ->createQuery('SELECT COUNT(a.id) FROM App\Core\Deck\Entity\DeckAnalyse a WHERE a.deck = :deck')
            ->setParameter('deck', $this->deckId)
            ->getSingleScalarResult();
    }

    private function clientWithDeck(): KernelBrowser
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $game = static::getContainer()->get(GameRepository::class)->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        $deck = new Deck();
        $deck->setName('Analyse page test '.uniqid());
        $deck->setGame($game);

        $card = $entityManager->createQueryBuilder()
            ->select('c')->from(CardRiftbound::class, 'c')
            ->innerJoin('c.classifications', 'cl')->where('cl.originId = :type')
            ->setParameter('type', 'unit')->setMaxResults(1)
            ->getQuery()->getOneOrNullResult();

        if ($card !== null) {
            $line = new DeckCard();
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
