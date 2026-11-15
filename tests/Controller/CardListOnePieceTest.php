<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Game\Entity\Game;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * `/cards` navigates the One Piece corpus (one-piece E1/5.1): the filter bar of `card/one_piece/_filters.html.twig`,
 * fed by `OnePieceCardCatalog::filtersContext()`, and the card sheet of `card/one_piece/detail.html.twig`.
 *
 * The game and its 46 cards live in a transaction rolled back after each test ({@see CardListOnePieceFixture}).
 */
final class CardListOnePieceTest extends WebTestCase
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

    public function test_the_bar_offers_each_criterion_with_its_number_of_cards(): void
    {
        $form = $this->list('')->filter('form#card-filters');

        self::assertSame('4', $this->cardsOf($form, 'category[]', 'leader'), 'Two Leaders, two printings each.');
        self::assertSame('43', $this->cardsOf($form, 'category[]', 'personnage'));
        self::assertSame('0', $this->cardsOf($form, 'category[]', 'don'));
        self::assertSame('40', $this->cardsOf($form, 'color[]', 'noir'));
        self::assertSame('20', $this->cardsOf($form, 'counter_value[]', '2000'));
        self::assertSame('10', $this->cardsOf($form, 'keyword[]', 'blocker'));
        self::assertSame('40', $this->cardsOf($form, 'rarity[]', 'SEC'));
        self::assertSame('40', $this->cardsOf($form, 'block[]', '4'));
        // A keyword no card carries is hidden; its printed form is the dictionary's.
        self::assertCount(0, $form->filter('input[name="keyword[]"][value="trash"]'));
        self::assertStringContainsString('[Bloqueur]', $this->labelOf($form, 'keyword[]', 'blocker'));
        // The ranges are the game's bounds, power by steps of 1 000.
        self::assertSame(['', '1', '2', '3', '4', '5', '6', '7', '8', '9'], $this->values($form, 'cost_min'));
        self::assertSame('1000', $this->values($form, 'power_max')[1]);
        self::assertSame('10000', $this->values($form, 'power_max')[10]);
        self::assertStringContainsString('Avec (11)', $form->filter('select[name="has_trigger"]')->text());
        self::assertStringContainsString('BOOSTER -SET DE TEST- [OP-99] (40)', $form->filter('select[name="set"]')->text());
        self::assertCount(0, $form->filter('input:checked'));
    }

    public function test_a_criterion_in_the_url_checks_its_option_and_keeps_its_cards(): void
    {
        $crawler = $this->list('&color[]=vert&cost_max=1');
        $form = $crawler->filter('form#card-filters');

        self::assertCount(1, $form->filter('input[name="color[]"][value="vert"]:checked'));
        self::assertSame('1', $form->filter('select[name="cost_max"] option[selected]')->attr('value'));
        self::assertSame([
            $this->onePieceCardId($this->game, 'OP16-034'),
            $this->onePieceCardId($this->game, 'OP16-034_p1'),
        ], $this->tiles($crawler));
        self::assertSame('2 of 50', trim(preg_replace('/\s+/', ' ', $crawler->filter('.rb-pagehead__count')->text())
            ?? ''));
        self::assertCount(2, $crawler->filter('.rb-filter-chip'));
    }

    public function test_the_pagination_replays_the_criteria(): void
    {
        $crawler = $this->list('&color[]=noir&keyword[]=blocker&cost_min=2');
        self::assertCount(10, $this->tiles($crawler));

        $page = $this->list('&color[]=noir');
        $next = $page->filter('.pagination a[rel="next"]');
        self::assertCount(2, $next);
        $href = (string) $next->first()->attr('href');
        parse_str((string) parse_url($href, \PHP_URL_QUERY), $query);
        self::assertSame(['game' => (string) $this->game->getId(), 'color' => ['noir'], 'page' => '2'], $query);

        $second = $this->client->request('GET', $href);
        self::assertCount(4, $this->tiles($second));
        self::assertCount(1, $second->filter('input[name="color[]"][value="noir"]:checked'));
    }

    public function test_a_value_the_filter_discards_is_said_and_is_not_an_error(): void
    {
        $crawler = $this->list('&color[]=zzz&cost_min=-1');

        $said = $crawler->filter('#card-filters-discarded');
        self::assertCount(1, $said);
        self::assertStringContainsString('Couleur « zzz »', $said->text());
        self::assertStringContainsString('Coût min. « -1 »', $said->text());
        self::assertCount(36, $this->tiles($crawler));
        self::assertCount(0, $crawler->filter('.rb-filter-chip'));
    }

    /**
     * One card per category: its characteristics, its text, its trigger, its keywords each linked to its rule.
     */
    public function test_the_sheet_of_each_category_shows_its_characteristics(): void
    {
        $leader = $this->sheet('OP16-001');
        self::assertSame('5', $this->term($leader, 'Vie'));
        self::assertSame('5000', $this->term($leader, 'Puissance'));
        self::assertSame('Leader', $this->term($leader, 'Catégorie'));
        self::assertSame('Rouge', $this->term($leader, 'Couleur'));
        self::assertSame('—', $this->term($leader, 'Contre'));
        self::assertSame('L', $this->term($leader, 'Rareté'));
        self::assertStringContainsString('[Une fois par tour]', $leader->filter('.rb-rules')->text());
        self::assertSame(
            '/rules/10.1.1?game=' . $this->game->getId(),
            $leader->filter('a.rb-ruleref:contains("10.1.1")')->attr('href'),
        );

        $event = $this->sheet('OP16-019');
        self::assertSame('Événement', $this->term($event, 'Catégorie'));
        self::assertSame('9', $this->term($event, 'Coût'));
        self::assertSame('—', $this->term($event, 'Puissance'));
        self::assertCount(2, $event->filter('.rb-rules'));
        self::assertStringContainsString('+1000 de puissance', $event->filter('.rb-rules')->last()->text());

        $stage = $this->sheet('OP16-021');
        self::assertSame('Lieu', $this->term($stage, 'Catégorie'));
        self::assertSame('1', $this->term($stage, 'Coût'));

        $character = $this->sheet('OP16-051');
        self::assertSame('Personnage', $this->term($character, 'Catégorie'));
        self::assertSame('+1000', $this->term($character, 'Contre'));
        self::assertSame('7000', $this->term($character, 'Puissance'));
        self::assertSame('Bleu', $this->term($character, 'Couleur'));

        // `don_x` is stored without its value (⚖️ E1-14): its generic printed form, the value read in the text.
        $don = $this->sheet('OP16-034');
        self::assertSame('[DON !! xX]', $don->filter('ul .rb-keyword')->first()->text());
        self::assertStringContainsString('x1]', $don->filter('.rb-rules')->text());
    }

    public function test_the_text_of_the_source_is_escaped(): void
    {
        $body = $this->body('/cards/' . $this->onePieceCardId($this->game, 'OP99-001'));

        self::assertStringNotContainsString('<script>alert("op")</script>', $body);
        self::assertStringContainsString('&lt;script&gt;alert(&quot;op&quot;)&lt;/script&gt;', $body);
    }

    /** The preview modal's fragment includes the same per-game sheet, by slug. */
    public function test_the_preview_fragment_shows_the_one_piece_sheet(): void
    {
        $crawler = $this->client->request('GET', '/cards/' . $this->onePieceCardId($this->game, 'OP16-051') . '/preview');
        self::assertResponseIsSuccessful();

        self::assertSame('+1000', $this->term($crawler, 'Contre'));
        self::assertCount(0, $crawler->filter('dt:contains("Domains")'));
    }

    private function list(string $query): Crawler
    {
        $crawler = $this->client->request('GET', '/cards?game=' . $this->game->getId() . $query);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    private function sheet(string $number): Crawler
    {
        $crawler = $this->client->request('GET', '/cards/' . $this->onePieceCardId($this->game, $number));
        self::assertResponseIsSuccessful($number);

        return $crawler;
    }

    /** @return list<int> */
    private function tiles(Crawler $crawler): array
    {
        return $crawler->filter('.rb-card-tile')->each(
            static fn (Crawler $tile): int => (int) basename((string) $tile->attr('href')),
        );
    }

    private function cardsOf(Crawler $form, string $name, string $value): string
    {
        return trim($this->option($form, $name, $value)->filter('.rb-num')->text());
    }

    private function labelOf(Crawler $form, string $name, string $value): string
    {
        return $this->option($form, $name, $value)->text();
    }

    private function option(Crawler $form, string $name, string $value): Crawler
    {
        $input = $form->filter(sprintf('input[name="%s"][value="%s"]', $name, $value));
        self::assertCount(1, $input, $name . ' ' . $value);

        return $form->filter(sprintf('label[for="%s"]', $input->attr('id')));
    }

    /** @return list<string> */
    private function values(Crawler $form, string $name): array
    {
        return $form->filter(sprintf('select[name="%s"] option', $name))->each(
            static fn (Crawler $option): string => (string) $option->attr('value'),
        );
    }

    private function term(Crawler $crawler, string $term): string
    {
        $dt = $crawler->filter(sprintf('dl dt:contains("%s")', $term));
        self::assertGreaterThanOrEqual(1, $dt->count(), $term);

        return trim(preg_replace('/\s+/', ' ', $dt->first()->nextAll()->first()->text()) ?? '');
    }
}
