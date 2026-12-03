<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;

/**
 * The sheet of a Cyberpunk TCG printing (cyberpunk E1/1.2, laid out by its design guide in E1/1.4):
 * `card/cyberpunk_tcg/detail.html.twig` shows what the card is, its classifications in printed order, its stats, its
 * text with the keywords drawn as glyphs, the facts of the printing, and every printing of the card, the one shown
 * marked.
 *
 * Read on the corpus `make db-test` imports (`Cards/cards.json`): `Goro Takemura` has eight printings, the one the guide
 * names its French 012 (Embracing Power — Retail Starter Deck — FR); `V: Streetkid` (Red) fifteen; `Alt Cunningham`'s
 * Legend prints no cost; `David Martinez` has one printing.
 */
final class CardListCyberpunkDetailTest extends WebTestCase
{
    private const GORO_FR_012 = '6f154367-d0cb-4650-9d31-d87193f32bfc';

    private const V_DEFAULT = '3fc63c58-5954-4744-a5af-047bfc5cb159';

    private const V_FRENCH = '1c3de235-c8a3-4d05-8f8a-7e9c12b799b2';

    private const ALT_LEGEND = 'cb23a651-dd1d-48f8-aca3-8d33fef79fdd';

    private const DAVID_MARTINEZ = '327e8f40-89c0-4311-ab47-bb3f021c417e';

    /** 002 Dexter DeShawn — Off the Grid, its default printing: the source serves `{Spend}:` (cyberpunk E1/1.5). */
    private const DEXTER_OFF_THE_GRID = '9a298f42-3a9f-4510-b2fd-9cf1b34ade27';

    /** 004a Lucyna Kushinada — Fresh Beginnings: the source serves `{Call}:`, the printed card no colon (ADR 0529). */
    private const LUCYNA_FRESH_BEGINNINGS = '9b4231da-b5e9-44ee-9de9-75ba6a6e6de6';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function test_the_text_draws_its_keywords_as_glyphs_and_never_shows_a_brace(): void
    {
        $crawler = $this->sheet(self::GORO_FR_012);

        $text = $crawler->filter('#card-rules-text');
        self::assertCount(1, $text->filter('.cp-kw[aria-label="Go Solo"]'));
        self::assertCount(1, $text->filter('.cp-kw[aria-label="Blocker"]'));
        self::assertCount(2, $text->filter('.cp-kw'));
        self::assertStringNotContainsString('{', $text->html());
        self::assertStringNotContainsString('{', $crawler->filter('#card-reference-text')->html());
        self::assertCount(2, $crawler->filter('#card-reference-text .cp-kw'));
        self::assertCount(1, $crawler->filter('details.cp-ref:not([open]) #card-reference-text'), 'folded');
    }

    public function test_the_keywords_section_and_the_card_panel_are_gone(): void
    {
        $crawler = $this->sheet(self::GORO_FR_012);

        self::assertCount(0, $crawler->filter('#card-keywords'));
        self::assertCount(0, $crawler->filter('#card-variants'));
        self::assertNotContains('Carte', $crawler->filter('.rb-hud-title')->each(
            static fn (Crawler $node): string => trim($node->text()),
        ));
    }

    public function test_the_identity_reads_the_type_and_the_printed_classifications(): void
    {
        $crawler = $this->sheet(self::GORO_FR_012);

        self::assertSame('Legend', trim($crawler->filter('#card-type')->text()));
        self::assertSame('Epic', trim($crawler->filter('#card-rarity')->text()));
        self::assertSame('Français', trim($crawler->filter('#card-language')->text()));
        self::assertSame(['Arasaka', 'Corpo'], $crawler->filter('#card-classifications .rb-type--chip')->each(
            static fn (Crawler $node): string => trim($node->text()),
        ));
        self::assertSame('Texte de la carte · Français', trim($crawler->filter('.rb-hud-title')->first()->text()));
        self::assertCount(0, $this->sheet(self::V_DEFAULT)->filter('#card-language'), 'English is not written');
    }

    public function test_every_printing_is_listed_and_the_one_shown_is_marked(): void
    {
        $crawler = $this->sheet(self::GORO_FR_012);

        self::assertSame('Impressions 8', trim((string) preg_replace('/\s+/', ' ', $crawler->filter(
            '.rb-hud-title',
        )->last()->text())));
        $printings = $crawler->filter('#card-printings li');
        self::assertCount(8, $printings);
        $current = $crawler->filter('#card-printings a[aria-current="page"]');
        self::assertCount(1, $current);
        self::assertSame('/cards/' . $this->card(self::GORO_FR_012)->getId(), $current->attr('href'));
        self::assertStringContainsString('par défaut', $printings->first()->text(), 'the default printing first');
        self::assertStringContainsString('#012', $current->text());
    }

    public function test_a_legend_without_a_cost_has_no_cost_chip(): void
    {
        $crawler = $this->sheet(self::ALT_LEGEND);

        self::assertSame('Legend', trim($crawler->filter('#card-type')->text()));
        self::assertCount(0, $crawler->filter('#card-cost'));
        self::assertStringNotContainsString('Coût', $crawler->filter('#card-stats')->text());
        self::assertDoesNotMatchRegularExpression('/\b0\b/', $crawler->filter('#card-stats')->text());
    }

    public function test_the_colour_chip_and_the_ram_carry_the_colour_of_the_card(): void
    {
        $goro = $this->sheet(self::GORO_FR_012);
        self::assertStringContainsString('cp-color--green', (string) $goro->filter('#card-ram')->attr('class'));
        self::assertStringContainsString('cp-color--green', (string) $goro->filter('#card-color')->attr('class'));
        self::assertSame('Green', trim($goro->filter('#card-color')->text()), 'the name stays written');

        $v = $this->sheet(self::V_FRENCH);
        self::assertStringContainsString('cp-color--red', (string) $v->filter('#card-ram')->attr('class'));
        self::assertStringContainsString('cp-color--red', (string) $v->filter('#card-color')->attr('class'));
    }

    public function test_a_card_without_colour_has_neither_the_chip_nor_a_colour_class(): void
    {
        $card = $this->card(self::GORO_FR_012);
        $card->setCharacteristics(['color' => null]);
        $twig = static::getContainer()->get(Environment::class);
        \assert($twig instanceof Environment);
        $crawler = new Crawler($twig->render('card/cyberpunk_tcg/detail.html.twig', ['card' => $card]));

        self::assertCount(0, $crawler->filter('#card-color'));
        self::assertCount(1, $crawler->filter('#card-ram'));
        self::assertStringNotContainsString('cp-color--', (string) $crawler->filter('#card-ram')->attr('class'));
    }

    public function test_a_card_with_one_printing_lists_it_alone(): void
    {
        $crawler = $this->sheet(self::DAVID_MARTINEZ);

        self::assertCount(1, $crawler->filter('#card-printings li'));
        self::assertCount(1, $crawler->filter('#card-printings a[aria-current="page"]'));
        self::assertCount(0, $crawler->filter('#card-classifications'), 'no classification, no line');
    }

    public function test_the_printing_facts_hold_on_one_line(): void
    {
        $facts = $this->sheet(self::V_FRENCH)->filter('#card-printing-facts');

        self::assertSame(['Set', 'Numéro', 'Illustration'], $facts->filter('dt')->each(
            static fn (Crawler $node): string => trim($node->text()),
        ));
        self::assertSame('Welcome to Night City — Retail — FR', trim($facts->filter('dd a')->text()));
        self::assertSame('005a', trim($facts->filter('#card-collector-number')->text()));
    }

    public function test_no_colon_follows_the_spend_glyph_twice_nor_the_call_glyph(): void
    {
        $dexter = $this->sheet(self::DEXTER_OFF_THE_GRID)->filter('#card-rules-text');
        self::assertCount(1, $dexter->filter('.cp-kw[aria-label="Spend"]'));
        self::assertStringContainsString('</svg></span> Increase a Gig by up to 2.', $dexter->html());
        self::assertStringNotContainsString(':', $dexter->text());

        $lucyna = $this->sheet(self::LUCYNA_FRESH_BEGINNINGS)->filter('#card-rules-text');
        self::assertCount(1, $lucyna->filter('.cp-kw[aria-label="Call"]'));
        self::assertStringContainsString('</svg></span> Draw 1.', $lucyna->html());
        self::assertStringNotContainsString(':', $lucyna->text());
    }

    private function sheet(string $printing): Crawler
    {
        $crawler = $this->client->request('GET', '/cards/' . $this->card($printing)->getId());
        self::assertResponseIsSuccessful();

        return $crawler;
    }

    private function card(string $printing): CardCyberpunk
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $card = $entityManager->getRepository(CardCyberpunk::class)->findOneBy(['printingId' => $printing]);
        self::assertInstanceOf(CardCyberpunk::class, $card, 'the corpus is imported by `make db-test`');

        return $card;
    }
}
