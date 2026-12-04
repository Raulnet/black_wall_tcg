<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * `/cards?game=…` for Cyberpunk TCG (cyberpunk E2/5.1, ADR 0546): the plugin's bar in place of the default one,
 * every criterion with several values a `<select multiple>` and never a checkbox, the url's criteria selected and
 * their cards counted, what the filter discards said above the form.
 */
final class CardListCyberpunkCatalogTest extends WebTestCase
{
    private KernelBrowser $client;

    private int $gameId;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The test database has no Cyberpunk TCG corpus: `make db-test`.');
        }
        $this->gameId = (int) $game->getId();
    }

    public function test_the_bar_is_the_plugins_and_a_multiple_criterion_is_a_multiple_selector(): void
    {
        $crawler = $this->list('');
        $form = $crawler->filter('form#card-filters.rb-cp-filters');

        self::assertCount(1, $form);
        self::assertCount(0, $form->filter('input[type="checkbox"]'), 'ADR 0546: a selector, never checkboxes');
        foreach (['color', 'type', 'tag', 'rarity', 'language', 'keyword', 'genre', 'verb'] as $name) {
            self::assertCount(1, $form->filter(sprintf('select[multiple][name="%s[]"]', $name)), $name);
        }
        $singles = ['cost_min', 'cost_max', 'cost_none', 'power_none', 'ram_min', 'sellable', 'set', 'printing'];
        foreach ($singles as $name) {
            self::assertCount(1, $form->filter(sprintf('select[name="%s"]', $name)), $name);
        }
        self::assertCount(1, $form->filter('input[name="number"]'));
        self::assertCount(39, $form->filter('select[name="tag[]"] option'));
        self::assertStringContainsString('Go Solo', $form->filter('select[name="keyword[]"]')->text());
        self::assertStringContainsString('look at', $form->filter('select[name="verb[]"]')->text());
        self::assertSame('154', self::text($crawler->filter('.rb-pagehead__count')));
        self::assertCount(36, $crawler->filter('.rb-card-tile'));
        self::assertCount(0, $crawler->filter('.rb-filter-chip'));
    }

    public function test_criteria_in_the_url_are_selected_chipped_and_counted(): void
    {
        $crawler = $this->list('&color[]=red&color[]=blue&type[]=unit&cost_min=2&cost_max=4&verb[]=draw');
        $form = $crawler->filter('form#card-filters');

        self::assertCount(2, $form->filter('select[name="color[]"] option[selected]'));
        self::assertSame('unit', $form->filter('select[name="type[]"] option[selected]')->attr('value'));
        self::assertSame('2', $form->filter('select[name="cost_min"] option[selected]')->attr('value'));
        self::assertSame('draw', $form->filter('select[name="verb[]"] option[selected]')->attr('value'));
        self::assertMatchesRegularExpression('/^\d+ of 154$/', self::text($crawler->filter('.rb-pagehead__count')));
        self::assertCount(5, $crawler->filter('.rb-filter-chip'), 'one chip per value, one for the range');
        self::assertSame('1', self::text($crawler->filter('.rb-cp-filters__actions .rb-num')), 'More filters says it');
    }

    public function test_every_printing_and_a_variant_criterion(): void
    {
        $all = $this->list('&printing=all');
        $french = $this->list('&language[]=fr');
        $frenchPrintings = $this->list('&printing=all&language[]=fr');

        // ADR 0547: the « M » counts what the list looks at — printings under « Every printing ».
        self::assertSame('867 of 867', self::text($all->filter('.rb-pagehead__count')));
        self::assertMatchesRegularExpression(
            '/^\d+ of 867$/',
            self::text($frenchPrintings->filter('.rb-pagehead__count')),
        );
        self::assertNotSame('867 of 867', self::text($frenchPrintings->filter('.rb-pagehead__count')));
        self::assertMatchesRegularExpression('/^\d+ of 154$/', self::text($french->filter('.rb-pagehead__count')));
        self::assertCount(36, $french->filter('.rb-card-tile'));
    }

    public function test_a_value_the_filter_discards_is_said_and_is_not_an_error(): void
    {
        $crawler = $this->list('&color[]=purple&cost_min=abc&verb[]=shuffle');
        $said = self::text($crawler->filter('#card-filters-discarded'));

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Color « purple »', $said);
        self::assertStringContainsString('Cost min. « abc »', $said);
        self::assertStringContainsString('Does « shuffle »', $said);
        self::assertCount(0, $crawler->filter('.rb-filter-chip'));
    }

    /** Cyberpunk E2/5.2: « Reset » keeps the game alone, the target « Clear all » already had. */
    public function test_reset_is_offered_with_a_criterion_and_keeps_the_game_alone(): void
    {
        $crawler = $this->list('&color[]=red&color[]=blue&type[]=unit&cost_min=2&cost_max=4&verb[]=draw&q=a');
        $reset = $crawler->filter('form#card-filters .rb-cp-filters__actions a#card-filters-reset');
        $clearAll = $crawler->filter('.rb-filterbar__row a.btn-link');

        self::assertCount(1, $reset);
        self::assertSame('Reset', self::text($reset));
        self::assertSame('/cards?game='.$this->gameId, $reset->attr('href'), 'the game, and nothing else');
        self::assertSame('Clear all', self::text($clearAll));
        self::assertSame($clearAll->attr('href'), $reset->attr('href'), 'the two gestures lead to the same url');

        $single = $this->list('&printing=all');
        self::assertSame('/cards?game='.$this->gameId, $single->filter('#card-filters-reset')->attr('href'));
        self::assertCount(0, $single->filter('.rb-filterbar__row a.btn-link'), '« Clear all » waits for two chips');
    }

    public function test_reset_is_absent_without_an_active_criterion(): void
    {
        self::assertCount(0, $this->list('')->filter('#card-filters-reset'));
        self::assertCount(0, $this->list('&color[]=purple')->filter('#card-filters-reset'), 'a discarded value');
    }

    /**
     * ADR 0550, without any script: the url of a group shows its verbs selected in « What the card does », the group
     * selected and echoed in a hidden `shown_group[]`, the same list as its verbs, and one chip for the group.
     */
    public function test_a_group_in_the_url_selects_its_verbs_without_a_script(): void
    {
        $byGroup = $this->list('&group[]=hand');
        $byVerbs = $this->list('&verb[]=draw&verb[]=add&verb[]=return');
        $form = $byGroup->filter('form#card-filters');
        $chosen = $form->filter('select[name="verb[]"] option[selected]')->each(
            static fn (Crawler $option): string => (string) $option->attr('value'),
        );
        sort($chosen);

        self::assertSame(['add', 'draw', 'return'], $chosen);
        self::assertSame('hand', $form->filter('select[name="group[]"] option[selected]')->attr('value'));
        self::assertSame('hand', $form->filter('input[type="hidden"][name="shown_group[]"]')->attr('value'));
        self::assertSame('draw add return', $form->filter('option[value="hand"]')->attr('data-cp-members'));
        self::assertSame(
            self::text($byVerbs->filter('.rb-pagehead__count')),
            self::text($byGroup->filter('.rb-pagehead__count')),
        );
        self::assertSame('hand', $byVerbs->filter('select[name="group[]"] option[selected]')->attr('value'));
        $chip = $byGroup->filter('.rb-filter-chip');
        self::assertCount(1, $chip, 'one chip for the group, none for its verbs');
        self::assertSame('Effects Draw and hand ×', self::text($chip));
        self::assertStringNotContainsString('verb', (string) $chip->filter('.rb-filter-chip__x')->attr('href'));
        self::assertCount(1, $byGroup->filter('script[type="module"][src="/js/card-filters-cyberpunk.js"]'));
        self::assertCount(1, $byGroup->filter('#filter-group[multiple]'), 'ADR 0546: a selector, never checkboxes');
    }

    /** A verb taken off by hand while its group is still selected in the form: the others stay. */
    public function test_a_verb_taken_off_by_hand_leaves_the_other_verbs_of_its_group(): void
    {
        $form = $this->list('&group[]=hand&shown_group[]=hand&verb[]=draw&verb[]=add')->filter('form#card-filters');

        self::assertCount(2, $form->filter('select[name="verb[]"] option[selected]'));
        self::assertCount(0, $form->filter('select[name="group[]"] option[selected]'));
        self::assertCount(0, $form->filter('input[name="shown_group[]"]'));
    }

    private function list(string $query): Crawler
    {
        $crawler = $this->client->request('GET', '/cards?game='.$this->gameId.$query);
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    private static function text(Crawler $node): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $node->text()));
    }
}
