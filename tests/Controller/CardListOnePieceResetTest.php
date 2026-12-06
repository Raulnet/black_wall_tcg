<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Game\Entity\Game;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * « Reset » in One Piece's filter bar of `/cards` (cyberpunk E2/5.4, ADR 0575): the link of
 * `card/_filters_reset.html.twig`, next to « Filtrer », with the target « Clear all » already had — the game alone,
 * which the One Piece filter never counts as a criterion. Absent without an active criterion.
 *
 * The game and its 46 cards live in a transaction rolled back after each test ({@see CardListOnePieceFixture}).
 */
final class CardListOnePieceResetTest extends WebTestCase
{
    use CardListOnePieceFixture;

    private Game $game;

    protected function setUp(): void
    {
        $this->startOnePiece();
        $this->game = $this->onePieceGame();
    }

    protected function tearDown(): void
    {
        $this->rollBackOnePiece();

        parent::tearDown();
    }

    public function test_reset_keeps_the_game_and_drops_every_other_criterion(): void
    {
        $crawler = $this->list('&color[]=vert&cost_max=1&q=a');
        $reset = $crawler->filter('form#card-filters .rb-op-filters__actions a#card-filters-reset');

        self::assertCount(1, $reset);
        self::assertSame('Reset', trim($reset->text()));
        self::assertSame('btn btn-outline-secondary', $reset->attr('class'), 'the class of the other bars');
        self::assertSame('/cards?game='.$this->game->getId(), $reset->attr('href'), 'the game, and nothing else');
        self::assertSame('Filtrer', trim($reset->previousAll()->first()->text()), 'next to the button that filters');
        $clearAll = $crawler->filter('.rb-filterbar__row a.btn-link');
        self::assertSame($clearAll->attr('href'), $reset->attr('href'), 'the two gestures lead to the same url');

        $single = $this->list('&cost_min=2');
        self::assertSame('/cards?game='.$this->game->getId(), $single->filter('#card-filters-reset')->attr('href'));
    }

    public function test_reset_is_absent_without_an_active_criterion(): void
    {
        self::assertCount(0, $this->list('')->filter('#card-filters-reset'));
        self::assertCount(0, $this->list('&color[]=zzz')->filter('#card-filters-reset'), 'a discarded value');
    }

    private function list(string $query): Crawler
    {
        $crawler = $this->client->request('GET', '/cards?game='.$this->game->getId().$query);
        self::assertResponseIsSuccessful();

        return $crawler;
    }
}
