<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRuleText;
use App\Repository\GameRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `/rules` and `/api/rules/…` serve a rulebook in the game's reference locale (one-piece E0/5.1, ADR 0180).
 *
 * Read from `game.rules_locale`, falling back on `GameRuleText::DEFAULT_LOCALE` when the column is
 * `null`; the API's `?locale=` stays an explicit override and `meta.locale` names what was served.
 *
 * Isolation: `make db-test` loads neither the One Piece nor the Magic rulebook. Each test imports what
 * it needs inside a transaction that `tearDown()` rolls back, through the client's own kernel, which
 * is never rebooted (`disableReboot()`) — so the requests read the same connection, hence the same
 * uncommitted rows, and nothing outlives the test. The Riftbound rulebook is the one `make db-test`
 * imports; without it the Riftbound and fallback tests skip rather than fail.
 */
final class RulebookLocaleTest extends WebTestCase
{
    private KernelBrowser $client;

    private Connection $connection;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->connection = $entityManager->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->connection->rollBack();

        parent::tearDown();
    }

    public function test_the_api_serves_one_piece_in_french_without_a_locale(): void
    {
        $this->import('onepiece:rules:import');

        $body = $this->json('/api/rules/one_piece/1.2.1');

        self::assertSame('fr_FR', $body['meta']['locale']);
        self::assertStringStartsWith(
            "La partie se termine lorsque l'un des deux joueurs perd la partie.",
            (string) $body['data']['text'],
        );
    }

    public function test_the_rulebook_route_announces_the_reference_locale(): void
    {
        $this->import('onepiece:rules:import');

        $body = $this->json('/api/rules/one_piece');

        self::assertSame('fr_FR', $body['meta']['locale']);
        self::assertSame('28/08/2026', $body['data']['rulesVersion']);
    }

    /**
     * The override always wins, and `meta.locale` says so — a locale the rulebook does not carry is
     * served as asked, with a `null` text, which is what the route answered before this task.
     */
    public function test_an_explicit_locale_always_wins(): void
    {
        $this->import('onepiece:rules:import');

        $body = $this->json('/api/rules/one_piece/1.2.1?locale=en_EN');

        self::assertSame('en_EN', $body['meta']['locale']);
        self::assertNull($body['data']['text']);
        self::assertSame('fr_FR', $this->json('/api/rules/one_piece/1.2.1?locale=fr_FR')['meta']['locale']);
    }

    public function test_the_browser_and_the_rule_page_show_the_french_text(): void
    {
        $game = $this->import('onepiece:rules:import');

        $index = $this->raw(sprintf('/rules?game=%d&section=1', $game->getId()));
        $show = $this->raw(sprintf('/rules/1.2.1?game=%d', $game->getId()));

        self::assertStringContainsString('joueurs perd la partie', $index);
        self::assertStringContainsString('joueurs perd la partie', $show);
        self::assertStringNotContainsString('Pas de texte pour la locale', $show);
    }

    /**
     * A game whose column is `null` falls back on the default locale — the answer every rulebook got
     * before ADR 0180, and the one a game that has imported nothing still gets.
     */
    public function test_a_game_without_a_reference_locale_falls_back_on_the_default(): void
    {
        $game = $this->riftbound();
        $this->connection->executeStatement('UPDATE game SET rules_locale = NULL WHERE id = ?', [$game->getId()]);

        $body = $this->json('/api/rules/riftbound/103.2.b');

        self::assertSame(GameRuleText::DEFAULT_LOCALE, $body['meta']['locale']);
        self::assertNotNull($body['data']['text']);
        self::assertSame(GameRuleText::DEFAULT_LOCALE, $this->json('/api/rules/riftbound')['meta']['locale']);
    }

    /**
     * Riftbound and Magic serve what they served: a request naming no locale answers byte for byte what
     * the same request answers with `?locale=en_EN` — the constant every caller got before this task —
     * and the pages still show the English text.
     */
    public function test_riftbound_and_magic_answer_what_they_answered(): void
    {
        $riftbound = $this->riftbound();
        $magic = $this->import('magic:rules:import');

        foreach (['riftbound' => '103.2.b', 'magic' => '100.1'] as $slug => $index) {
            $url = sprintf('/api/rules/%s/%s', $slug, $index);
            $implicit = $this->raw($url);
            self::assertSame($this->raw($url . '?locale=' . GameRuleText::DEFAULT_LOCALE), $implicit);
            self::assertStringContainsString('"meta":{"game":"' . $slug . '","locale":"en_EN"}', $implicit);
        }

        self::assertStringContainsString(
            'These Magic rules apply to any Magic game with two or more players',
            $this->raw(sprintf('/rules/100.1?game=%d', $magic->getId())),
        );
        self::assertStringContainsString(
            '<span class="rb-label">en_EN</span>',
            $this->raw(sprintf('/rules?game=%d', $riftbound->getId())),
        );
    }

    private function import(string $command): Game
    {
        $application = new Application(self::$kernel ?? self::bootKernel());
        $tester = new CommandTester($application->find($command));
        $tester->execute([]);
        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());

        return $this->game($command === 'magic:rules:import' ? 'magic' : 'one_piece');
    }

    private function riftbound(): Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        self::assertInstanceOf(GameRepository::class, $games);
        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null || $game->getRulesLocale() === null) {
            self::markTestSkipped('The Riftbound rulebook is not loaded — run `make db-test`.');
        }

        return $game;
    }

    private function game(string $slug): Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        self::assertInstanceOf(GameRepository::class, $games);
        $game = $games->findOneBy(['slug' => $slug]);
        self::assertInstanceOf(Game::class, $game);

        return $game;
    }

    /**
     * @return array<string, mixed>
     */
    private function json(string $url): array
    {
        $decoded = json_decode($this->raw($url), true);
        self::assertIsArray($decoded);
        self::assertTrue($decoded['success']);

        return $decoded;
    }

    private function raw(string $url): string
    {
        $this->client->request('GET', $url);
        self::assertSame(200, $this->client->getResponse()->getStatusCode(), $url);

        return (string) $this->client->getResponse()->getContent();
    }
}
