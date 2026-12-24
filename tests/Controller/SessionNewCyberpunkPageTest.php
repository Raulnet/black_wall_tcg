<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Cyberpunk E9/3.2 — the creation screen of a Cyberpunk TCG game, its two seat partials
 * (`templates/session/cyberpunk_tcg/`).
 *
 * The decks offered are the ones `PlayableDecks` serves, each option naming its three Legends (the `legends` section
 * of its lines) for the JS to copy under the field; seat 0 is the human, seat 1 the CPU at the plugin's default
 * (`CyberpunkCpuBehaviour::default()`); no word of One Piece; the texts come from the plugin's `cyberpunk_session` pool, in the
 * language of the request (`?locale=`, kept in session by the Core — ADR 0514).
 *
 * Fixtures: the Cyberpunk game and its eight imported lists of `make db-test`; nothing is written.
 */
final class SessionNewCyberpunkPageTest extends WebTestCase
{
    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $player = $users->findOneBy(['username' => 'player']);
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$player instanceof User || !$game instanceof Game) {
            self::markTestSkipped('Fixtures or the Cyberpunk game absent — `make db-test`.');
        }
        $this->game = $game;
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
        $this->client->loginUser($player);
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_each_deck_offered_names_its_three_legends(): void
    {
        $crawler = $this->client->request('GET', $this->url());

        self::assertResponseIsSuccessful();
        foreach ([0, 1] as $seat) {
            $options = $crawler->filter(sprintf('#deck-%d option', $seat));
            self::assertSame('random', $options->first()->attr('value'));
            self::assertGreaterThan(1, $options->count(), 'the imported lists of make db-test are offered');
            $options->slice(1)->each(function ($option): void {
                $deck = $this->entityManager()->find(Deck::class, (int) $option->attr('value'));
                self::assertInstanceOf(Deck::class, $deck);
                $legends = [];
                $images = [];
                foreach ($deck->getDeckCards() as $line) {
                    if ('legends' === $line->getSection()) {
                        $legends[] = (string) $line->getCard()?->getName();
                        $images[] = ['src' => (string) $line->getCard()?->getImgUrl(), 'alt' => end($legends)];
                    }
                }
                self::assertCount(3, $legends, (string) $deck->getName());
                self::assertSame('Legends — ' . implode(' · ', $legends), $option->attr('data-preview-text'));
                // E9/3.3 (ADR 0791): the three images, in the order of the lines, for the JS to copy as vignettes.
                self::assertSame($images, json_decode((string) $option->attr('data-preview-images'), true));
                self::assertSame((string) $deck->getName(), trim($option->text()));
            });
            self::assertCount(1, $crawler->filter(sprintf('[data-seat="%d"] [data-deck-preview]', $seat)));
        }
    }

    public function test_seat_0_is_the_human_and_seat_1_the_cpu_at_the_plugin_default(): void
    {
        $crawler = $this->client->request('GET', $this->url());

        self::assertResponseIsSuccessful();
        $values = static fn ($radio): string => (string) $radio->attr('value');
        self::assertSame(['human'], $crawler->filter('[data-seat="0"] [data-controller]')->each($values));
        self::assertSame(['cpu'], $crawler->filter('[data-seat="1"] [data-controller]')->each($values));
        $default = $crawler->filter('#behaviour-1 option[selected]');
        self::assertSame('baseline', $default->attr('value'));
        self::assertStringContainsString('(default)', $default->text());
    }

    public function test_no_word_of_one_piece_and_the_texts_follow_the_language(): void
    {
        foreach (['en' => ['Controlled by', 'Human'], 'fr' => ['Joué par', 'Humain']] as $locale => $texts) {
            $crawler = $this->client->request('GET', $this->url() . '?locale=' . $locale);

            self::assertResponseIsSuccessful($locale);
            $form = $crawler->filter('#session-form');
            $html = (string) $form->html();
            // A key the translator does not find is rendered as the key itself.
            $keys = ['controller.label', 'controller.help', 'controller.human', 'deck.random', 'deck.help'];
            foreach (['One Piece', 'Leader', ...$keys] as $absent) {
                self::assertStringNotContainsString($absent, $html, sprintf('%s: « %s »', $locale, $absent));
            }
            foreach ($texts as $text) {
                self::assertStringContainsString($text, $form->filter('[data-seat="0"]')->text(), $locale);
            }
        }
    }

    private function url(): string
    {
        return sprintf('/games/%d/sessions/new', (int) $this->game->getId());
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
