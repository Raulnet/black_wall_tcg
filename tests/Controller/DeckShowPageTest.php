<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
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

    /** Le jeu créé par un test, retiré après son deck. */
    private ?Game $game = null;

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

        if (self::$booted && $this->game !== null) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            \assert($entityManager instanceof EntityManagerInterface);
            $game = $entityManager->find(Game::class, $this->game->getId());
            if ($game !== null) {
                $entityManager->remove($game);
                $entityManager->flush();
            }
        }

        $this->deckId = null;
        $this->game = null;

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

    /**
     * La checklist d'un deck Riftbound passe désormais par `DeckLegalityService` (ADR 0194) : elle
     * doit rester rendue, une ligne par contrainte, chacune avec sa règle.
     */
    public function test_a_riftbound_deck_renders_its_legality_checklist(): void
    {
        $client = static::createClient();
        $deckId = $this->deckOfOneCard();

        $crawler = $client->request('GET', sprintf('/decks/%d', $deckId));
        self::assertResponseIsSuccessful();

        self::assertGreaterThan(0, $crawler->filter('.rb-legality .rb-legality__row')->count());
        self::assertGreaterThan(0, $crawler->filter('.rb-legality__rule')->count());
        self::assertStringNotContainsString('Legality not checked', $crawler->filter('.rb-deck-aside')->text());
    }

    /**
     * Un jeu sans fournisseur de légalité rend la page **sans checklist**, avec un état vide qui le
     * dit : une checklist vide se lirait « ce deck est légal » (ADR 0194). Le jeu est créé pour le
     * test, sous un slug qu'aucun plugin ne déclare : aucun fournisseur ne peut le supporter, et le
     * test ne dépend pas de ce qu'une task future fera d'un jeu existant.
     */
    public function test_a_game_without_legality_provider_says_so(): void
    {
        $client = static::createClient();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $game = new Game();
        $game->setName('Jeu sans légalité');
        $game->setSlug('sans-legalite-' . uniqid());
        $entityManager->persist($game);
        $this->game = $game;

        // Une ligne au moins : un deck vide ne rend pas la colonne où vit la légalité.
        $cards = static::getContainer()->get(CardRepository::class);
        \assert($cards instanceof CardRepository);
        $card = $cards->findOneBy([]);
        if ($card === null) {
            self::markTestSkipped('Corpus absent — lancer `make db-test`.');
        }

        $deck = (new Deck())->setName('E2 1.1 deck sans légalité')->setGame($game)->setImported(true);
        $line = (new DeckCard())->setCard($card)->setSection('main')->setQuantity(1);
        $deck->addDeckCard($line);
        $entityManager->persist($line);
        $entityManager->persist($deck);
        $entityManager->flush();
        $this->deckId = (int) $deck->getId();

        $crawler = $client->request('GET', sprintf('/decks/%d', $this->deckId));
        self::assertResponseIsSuccessful();

        self::assertCount(0, $crawler->filter('.rb-legality'));
        self::assertStringContainsString('Legality not checked', $crawler->filter('.rb-deck-aside')->text());
    }

    /**
     * « Edit » mène au constructeur du deck quand son jeu en a un (ecrans E2/5.1, ADR 0623) — ici Riftbound, le
     * constructeur par défaut —, et un deck importé s'y ouvre : l'écran se rend, c'est l'écriture qui est refusée.
     */
    public function test_the_edit_button_opens_the_builder_of_a_game_that_has_one(): void
    {
        $client = static::createClient();
        $deckId = $this->deckOfOneCard();

        $crawler = $client->request('GET', sprintf('/decks/%d', $deckId));
        self::assertResponseIsSuccessful();

        $edit = $crawler->filter('.rb-deckhead__actions a')->reduce(
            static fn ($node): bool => trim($node->text()) === 'Edit',
        );
        self::assertCount(1, $edit);
        self::assertSame(sprintf('/decks/%d/build', $deckId), $edit->attr('href'));

        $client->request('GET', (string) $edit->attr('href'));
        self::assertResponseIsSuccessful();
    }

    /** Un jeu sans constructeur n'a pas de bouton « Edit » : le lien ne mènerait qu'à un 404 (ADR 0623). */
    public function test_a_game_without_builder_has_no_edit_button(): void
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $game = (new Game())->setName('Jeu sans constructeur')->setSlug('sans-constructeur-' . uniqid());
        $entityManager->persist($game);
        $this->game = $game;
        $deck = (new Deck())->setName('E2 5.1 deck sans constructeur')->setGame($game)->setImported(true);
        $entityManager->persist($deck);
        $entityManager->flush();
        $this->deckId = (int) $deck->getId();

        $crawler = $client->request('GET', sprintf('/decks/%d', $this->deckId));
        self::assertResponseIsSuccessful();

        self::assertStringNotContainsString('Edit', $crawler->filter('.rb-deckhead__actions')->text());
        self::assertCount(0, $crawler->filter('a[href$="/build"]'));
        $client->request('GET', sprintf('/decks/%d/build', $this->deckId));
        self::assertResponseStatusCodeSame(404);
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
