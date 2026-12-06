<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Game\Entity\Game;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * « Reset » in the default filter bar of `/cards`, Riftbound's (cyberpunk E2/5.4, ADR 0575): the link of
 * `card/_filters_reset.html.twig`, next to « Apply filters », keeps the game and drops every other criterion. On
 * this path the game is a chip, so « Reset » shows as soon as another criterion is active, and « Clear all » — which
 * drops the game too (`game=0`) — is not its target.
 */
final class CardListRiftboundResetTest extends WebTestCase
{
    private KernelBrowser $client;

    private int $gameId;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => 'riftbound']);
        if (!$game instanceof Game) {
            self::markTestSkipped('The test database has no Riftbound corpus: `make db-test`.');
        }
        $this->gameId = (int) $game->getId();
    }

    public function test_reset_keeps_the_game_and_drops_every_other_criterion(): void
    {
        $crawler = $this->list('/cards?game='.$this->gameId.'&q=a&sort=name_desc&per=72');
        $reset = $crawler->filter('form#card-filters .col-12.d-flex a#card-filters-reset');

        self::assertCount(1, $reset);
        self::assertSame('Reset', trim($reset->text()));
        self::assertSame('btn btn-outline-secondary', $reset->attr('class'), 'the class of the other bars');
        self::assertSame('/cards?game='.$this->gameId, $reset->attr('href'), 'the game, and nothing else');
        self::assertSame(
            'Apply filters',
            trim($reset->previousAll()->first()->text()),
            'next to the button that applies the filters',
        );
        $clearAll = $crawler->filter('.rb-filterbar__row a.btn-link');
        self::assertSame('/cards?game=0', $clearAll->attr('href'), '« Clear all » drops the game, « Reset » keeps it');
    }

    public function test_reset_is_absent_when_the_game_is_the_only_criterion(): void
    {
        self::assertCount(0, $this->list('/cards?game='.$this->gameId)->filter('#card-filters-reset'));
    }

    public function test_on_every_game_reset_keeps_every_game(): void
    {
        $reset = $this->list('/cards?game=0&q=a')->filter('#card-filters-reset');

        self::assertSame('/cards?game=0', $reset->attr('href'));
    }

    private function list(string $url): Crawler
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();

        return $crawler;
    }
}
