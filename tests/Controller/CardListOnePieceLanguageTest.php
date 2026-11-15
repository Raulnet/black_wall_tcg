<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Game\Entity\Game;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * `/cards` says the language of a One Piece card (one-piece E1/5.1.3): a `language[]` criterion counted per language
 * like the other closed vocabularies, a chip, a discarded value said; and a mention on the sheet of a card printed in
 * another language than the game's reference one (`Game::$rulesLocale`, ADR 0180).
 *
 * The corpus of {@see CardListOnePieceFixture} is all French; nine of its generated rows (`OP99-001` … `OP99-009`) are
 * turned English inside the rolled-back transaction, the shape of the merged corpus (ADR 0203).
 */
final class CardListOnePieceLanguageTest extends WebTestCase
{
    use CardListOnePieceFixture;

    private const ENGLISH = 9;

    private const ROWS = 50;

    private Game $game;

    protected function setUp(): void
    {
        $this->startOnePiece();
        $this->game = $this->onePieceGame();
        $this->connection->executeStatement(
            "UPDATE card_one_piece SET language = 'en' WHERE id IN"
            . " (SELECT c.id FROM card c WHERE c.game_id = ? AND c.origin_id LIKE 'OP99-00%')",
            [$this->game->getId()],
        );
    }

    protected function tearDown(): void
    {
        $this->rollBackOnePiece();

        parent::tearDown();
    }

    public function test_the_bar_offers_each_language_with_its_number_of_cards(): void
    {
        $form = $this->list('')->filter('form#card-filters');

        self::assertSame((string) (self::ROWS - self::ENGLISH), $this->cardsOf($form, 'fr'));
        self::assertSame((string) self::ENGLISH, $this->cardsOf($form, 'en'));
        self::assertStringContainsString('Français', $this->labelOf($form, 'fr'));
        self::assertStringContainsString('Anglais', $this->labelOf($form, 'en'));
        self::assertStringContainsString('Langue', $form->filter('legend:contains("Langue")')->text());
        self::assertCount(0, $form->filter('input[name="language[]"]:checked'));
    }

    public function test_a_language_in_the_url_keeps_its_cards_checks_its_option_and_has_its_chip(): void
    {
        $crawler = $this->list('&language[]=en');

        self::assertCount(self::ENGLISH, $crawler->filter('.rb-card-tile'));
        self::assertSame(
            self::ENGLISH . ' of ' . self::ROWS,
            trim(preg_replace('/\s+/', ' ', $crawler->filter('.rb-pagehead__count')->text()) ?? ''),
        );
        self::assertCount(1, $crawler->filter('form#card-filters input[name="language[]"][value="en"]:checked'));
        $chips = $crawler->filter('.rb-filter-chip');
        self::assertCount(1, $chips);
        self::assertStringContainsString('Anglais', $chips->text());

        // Both languages: the union, every card.
        self::assertSame(
            self::ROWS . ' of ' . self::ROWS,
            trim(preg_replace('/\s+/', ' ', $this->list('&language[]=en&language[]=fr')
                ->filter('.rb-pagehead__count')->text()) ?? ''),
        );
    }

    public function test_an_unknown_language_is_said_and_is_not_applied(): void
    {
        $crawler = $this->list('&language[]=de');

        self::assertStringContainsString('Langue « de »', $crawler->filter('#card-filters-discarded')->text());
        self::assertCount(36, $crawler->filter('.rb-card-tile'));
        self::assertCount(0, $crawler->filter('.rb-filter-chip'));
    }

    public function test_the_sheet_says_the_language_only_when_it_is_not_the_reference_one(): void
    {
        $this->connection->executeStatement(
            "UPDATE game SET rules_locale = 'fr_FR' WHERE id = ?",
            [$this->game->getId()],
        );

        $english = $this->sheet('OP99-001');
        self::assertSame('Anglais', $english->filter('#card-language')->text());
        self::assertSame('Anglais', $this->term($english, 'Langue'));

        $french = $this->sheet('OP99-010');
        self::assertCount(0, $french->filter('#card-language'));
        self::assertCount(0, $french->filter('dl dt:contains("Langue")'));
    }

    /**
     * A keyword a card carries is shown as that card prints it (5.1.4): `[Blocker]` on an English card, `[Bloqueur]`
     * on a French one carrying the same keyword.
     */
    public function test_the_sheet_names_a_keyword_in_the_language_of_its_card(): void
    {
        $english = $this->sheet('OP99-001')->filter('ul .rb-keyword');
        self::assertSame(['[Blocker]'], $english->each(static fn (Crawler $k): string => $k->text()));

        $french = $this->sheet('OP99-010')->filter('ul .rb-keyword');
        self::assertSame(['[Bloqueur]'], $french->each(static fn (Crawler $k): string => $k->text()));
    }

    /** A criterion stays in the reference language, the English form beside it: one search finds both cards. */
    public function test_the_keyword_criterion_names_both_forms_and_retains_both_languages(): void
    {
        $form = $this->list('')->filter('form#card-filters');
        $input = $form->filter('input[name="keyword[]"][value="blocker"]');
        self::assertCount(1, $input);
        self::assertStringContainsString(
            '[Bloqueur] · [Blocker]',
            $form->filter(sprintf('label[for="%s"]', $input->attr('id')))->text(),
        );

        $crawler = $this->list('&keyword[]=blocker');
        self::assertCount(10, $crawler->filter('.rb-card-tile'));
        self::assertStringContainsString('[Bloqueur] · [Blocker]', $crawler->filter('.rb-filter-chip')->text());
    }

    /** A game whose reference locale is not written has nothing to match: the language is said, never presumed. */
    public function test_without_a_reference_locale_the_language_is_said(): void
    {
        self::assertSame('Français', $this->sheet('OP99-010')->filter('#card-language')->text());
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

    private function cardsOf(Crawler $form, string $value): string
    {
        return trim($this->option($form, $value)->filter('.rb-num')->text());
    }

    private function labelOf(Crawler $form, string $value): string
    {
        return $this->option($form, $value)->text();
    }

    private function option(Crawler $form, string $value): Crawler
    {
        $input = $form->filter(sprintf('input[name="language[]"][value="%s"]', $value));
        self::assertCount(1, $input, $value);

        return $form->filter(sprintf('label[for="%s"]', $input->attr('id')));
    }

    private function term(Crawler $crawler, string $term): string
    {
        $dt = $crawler->filter(sprintf('dl dt:contains("%s")', $term));
        self::assertGreaterThanOrEqual(1, $dt->count(), $term);

        return trim(preg_replace('/\s+/', ' ', $dt->first()->nextAll()->first()->text()) ?? '');
    }
}
