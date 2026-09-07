<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Repository\CardRepository;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * La fiche d'un deck vue du navigateur, pour la seule chose qu'aucune autre couche ne garde :
 * son **lien sortant** vers le catalogue (task-103).
 *
 * C'est le second lien du dépôt qui pré-sélectionne un critère de `/cards` depuis une autre
 * page — le premier étant celui d'un set sur la fiche d'un jeu — et le défaut qu'il répare est
 * silencieux : un `path()` qui oublie un paramètre ne lève rien, il envoie simplement sur le
 * catalogue entier. Un test de gabarit est donc la seule chose qui puisse le dire.
 *
 * Il **saute** plutôt qu'échouer quand le corpus n'est pas chargé. Voir `make db-test`.
 */
final class DeckShowPageTest extends WebTestCase
{
    private ?int $deckId = null;

    protected function tearDown(): void
    {
        if (self::$booted && $this->deckId !== null) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            \assert($entityManager instanceof EntityManagerInterface);

            $decks = static::getContainer()->get(DeckRepository::class);
            \assert($decks instanceof DeckRepository);

            $deck = $decks->find($this->deckId);
            if ($deck !== null) {
                $entityManager->remove($deck);
                $entityManager->flush();
            }
        }

        $this->deckId = null;

        parent::tearDown();
    }

    /**
     * Le bouton porte `deck=` **et** `game=`, et son libellé le dit : un bouton qui filtre ne
     * doit pas s'appeler comme celui qui ne filtrait pas.
     */
    public function test_the_browse_button_carries_the_deck_to_the_catalogue(): void
    {
        $client = static::createClient();
        $deckId = $this->deckOfOneCard();

        $crawler = $client->request('GET', sprintf('/decks/%d', $deckId));
        self::assertResponseIsSuccessful();

        $link = $crawler->filter('.rb-deckhead__actions a')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Browse'),
        );

        self::assertCount(1, $link);
        $href = (string) $link->attr('href');
        self::assertStringContainsString(sprintf('deck=%d', $deckId), $href);
        self::assertStringContainsString('game=', $href);
        self::assertStringContainsString("deck's cards", $link->text());

        // Et il mène réellement à une liste filtrée : un lien qui pointe sur une page qui
        // ignore son paramètre est le même défaut, une couche plus loin.
        $catalogue = $client->request('GET', $href);
        self::assertResponseIsSuccessful();
        self::assertCount(1, $catalogue->filter('select#filter-deck option[selected]'));
    }

    private function deckOfOneCard(): int
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $cards = static::getContainer()->get(CardRepository::class);
        \assert($cards instanceof CardRepository);
        $card = $cards->findOneBy([]);

        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);
        $game = $games->findOneBy(['slug' => 'riftbound']);

        if ($card === null || $game === null) {
            self::markTestSkipped('Corpus absent — lancer `make db-test`.');
        }

        $deck = (new Deck())
            ->setName('Task 103 sheet deck ' . uniqid())
            ->setGame($game)
            ->setImported(true);

        $line = (new DeckCard())->setCard($card)->setSection('main')->setQuantity(1);
        $deck->addDeckCard($line);
        $entityManager->persist($line);
        $entityManager->persist($deck);
        $entityManager->flush();

        $this->deckId = (int) $deck->getId();

        return $this->deckId;
    }
}
