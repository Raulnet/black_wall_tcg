<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Card\Entity\Card;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The language chosen holds on the whole site (ADR 0514, one-piece E6/4.26): `?locale=fr` once, and every page after
 * it is served in French — the pages that translate nothing too, Riftbound's among them. They receive the language
 * without translating it, and this file holds that they do not break on it: each answers as in English, its
 * `<html lang>` says the language of the request, and its body is the English body to the byte once that attribute
 * and the CSRF tokens (random on every rendering) are set aside.
 *
 * Fixtures: the database of `make db-test` (a Riftbound game, its cards, the fixture player); the Riftbound game
 * opened is written by hand inside a transaction rolled back after each test, as `SessionPlayPageTest` mounts its own.
 */
final class SessionLocaleAcrossPagesTest extends WebTestCase
{
    private KernelBrowser $client;

    private Connection $connection;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
        $user = $this->entityManager()->getRepository(User::class)->findOneBy(['email' => 'player@blackwall.local']);
        if (!$user instanceof User) {
            self::markTestSkipped('No fixture player in the database — run `make db-test` first.');
        }
        $this->client->loginUser($user);
    }

    protected function tearDown(): void
    {
        if ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_the_language_chosen_once_holds_on_the_pages_that_translate_nothing(): void
    {
        // Page by page, English then French: the current game is in session too (`CurrentGame`), and `/cards?game=1`
        // changes what `/cards` lists next — each page is compared with itself, the language alone chosen in between,
        // once, on the home page.
        foreach ($this->pages() as $page) {
            $this->client->request('GET', '/?locale=en');
            $english = $this->body($page, 'en');
            $this->client->request('GET', '/?locale=fr');
            self::assertResponseIsSuccessful();
            self::assertSame($english, $this->body($page, 'fr'), $page . ': the same page, in French');
        }
    }

    public function test_a_value_outside_the_enabled_languages_is_ignored_and_another_choice_replaces_it(): void
    {
        $this->client->request('GET', '/decks?locale=fr');
        self::assertSame('fr', $this->client->getCrawler()->filter('html')->attr('lang'));

        foreach (['de', 'fr_FR', 'en_EN'] as $ignored) {
            $this->client->request('GET', '/decks?locale=' . $ignored);
            self::assertResponseIsSuccessful();
            self::assertSame('fr', $this->client->getCrawler()->filter('html')->attr('lang'), $ignored);
        }
        $this->client->request('GET', '/decks?locale=en');
        $this->client->request('GET', '/cards');
        self::assertSame('en', $this->client->getCrawler()->filter('html')->attr('lang'), 'the url always wins');
    }

    /** The body of `$page`, asserted served in `$locale`, its `lang` and its CSRF tokens set aside. */
    private function body(string $page, string $locale): string
    {
        $crawler = $this->client->request('GET', $page);
        self::assertResponseIsSuccessful($page . ' in ' . $locale);
        self::assertSame($locale, $crawler->filter('html')->attr('lang'), $page);
        $html = (string) $this->client->getResponse()->getContent();
        $html = (string) preg_replace('/<html lang="[a-z]+"/', '<html', $html, 1);

        return (string) preg_replace('/(name="_?(csrf_)?token"[^>]*value=")[^"]*"/', '$1"', $html);
    }

    /** @return list<string> the screens of the site, Riftbound's game screens among them */
    private function pages(): array
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);
        $riftbound = $games->findOneBy(['slug' => 'riftbound']);
        if (!$riftbound instanceof Game) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }
        $id = (int) $riftbound->getId();
        $card = $this->entityManager()->getRepository(Card::class)->findOneBy(['game' => $riftbound]);
        self::assertInstanceOf(Card::class, $card);

        return [
            '/', '/cards', sprintf('/cards?game=%d', $id), sprintf('/cards/%d', (int) $card->getId()), '/decks',
            sprintf('/rules?game=%d', $id), '/sessions', sprintf('/games/%d/sessions/new', $id),
            sprintf('/sessions/%d', $this->riftboundSession($riftbound)),
        ];
    }

    private function riftboundSession(Game $game): int
    {
        $session = (new GameSession())->setGame($game)->setMode('1v1_duel')->setRngSeed(7)
            ->setStatus(SessionStatus::InProgress);
        foreach ([0, 1] as $position) {
            $session->addSeat((new GameSessionSeat())->setPosition($position)->setController(SeatController::Cpu)
                ->setBehaviour('keep'));
        }
        $this->entityManager()->persist($session);
        $this->entityManager()->flush();

        return (int) $session->getId();
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
