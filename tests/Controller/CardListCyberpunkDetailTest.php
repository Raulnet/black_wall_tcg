<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * The sheet of a Cyberpunk TCG printing (cyberpunk E1/1.2): `card/cyberpunk_tcg/detail.html.twig` shows the
 * printing's collection number, Set and language, the card's characteristics, and the card's OTHER printings, each
 * linking to its own sheet.
 *
 * Read on the corpus `make db-test` imports (`Cards/cards.json`): `V: Streetkid` has fifteen printings, its default
 * one `005a` in English (Retail), and a French Retail printing with the same number.
 */
final class CardListCyberpunkDetailTest extends WebTestCase
{
    private const DEFAULT_PRINTING = '3fc63c58-5954-4744-a5af-047bfc5cb159';

    private const FRENCH_PRINTING = '1c3de235-c8a3-4d05-8f8a-7e9c12b799b2';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function test_the_default_printing_shows_its_characteristics_and_its_variants(): void
    {
        $crawler = $this->sheet(self::DEFAULT_PRINTING);

        self::assertSame('005a', trim($crawler->filter('#card-collector-number')->text()));
        self::assertSame('Anglais', trim($crawler->filter('#card-language')->text()));
        self::assertCount(1, $crawler->filter('#card-default-printing'));
        $list = $this->list($crawler);
        self::assertSame('Red', $list['Couleur']);
        self::assertSame('Legend', $list['Type']);
        self::assertSame('Merc', $list['Classifications']);
        self::assertSame('5', $list['Coût']);
        self::assertSame('6', $list['Puissance']);
        self::assertSame('2', $list['RAM']);
        self::assertSame('Oui', $list['Eddiable']);
        self::assertSame('Rare', $list['Rareté']);
        self::assertSame('Olgierd Ciszak', $list['Artiste']);
        self::assertSame('Welcome to Night City — Retail', $list['Set']);
        self::assertSame(['Call', 'Go Solo'], $crawler->filter('#card-keywords .rb-keyword')->each(
            static fn (Crawler $node): string => trim($node->text()),
        ));
        self::assertStringStartsWith('{Call} Trash 3.', trim($crawler->filter('#card-rules-text')->text()));
        self::assertCount(0, $crawler->filter('#card-reference-text'), 'the printed text IS the reference one');
        self::assertCount(14, $crawler->filter('#card-variants .rb-card-tile'));
        self::assertStringNotContainsString(
            'par défaut',
            $crawler->filter('#card-variants')->text(),
            'the default printing is the sheet, not one of its variants',
        );
    }

    public function test_a_variant_shows_its_own_printing_and_leads_back_to_the_default_one(): void
    {
        $crawler = $this->sheet(self::FRENCH_PRINTING);

        self::assertSame('005a', trim($crawler->filter('#card-collector-number')->text()));
        self::assertSame('Français', trim($crawler->filter('#card-language')->text()));
        self::assertCount(0, $crawler->filter('#card-default-printing'));
        self::assertSame('V — Gosse Des Rues', trim($crawler->filter('h1')->text()));
        self::assertStringStartsWith('{Call} Jetez 3.', trim($crawler->filter('#card-rules-text')->text()));
        self::assertStringStartsWith('{Call} Trash 3.', trim($crawler->filter('#card-reference-text')->text()));
        self::assertSame('Welcome to Night City — Retail — FR', $this->list($crawler)['Set']);
        $variants = $crawler->filter('#card-variants .col-4');
        self::assertCount(14, $variants);
        self::assertStringContainsString('par défaut', $variants->first()->text(), 'the default printing first');
        self::assertSame(
            '/cards/' . $this->card(self::DEFAULT_PRINTING)->getId(),
            $variants->first()->filter('a')->attr('href'),
        );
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

    /** @return array<string, string> the card panel's list, label => value, whitespace collapsed */
    private function list(Crawler $crawler): array
    {
        $panel = $crawler->filter('.rb-frame')->eq(1);
        $labels = $panel->filter('dt')->each(static fn (Crawler $node): string => trim($node->text()));
        $values = $panel->filter('dd')->each(
            static fn (Crawler $node): string => trim((string) preg_replace('/\s+/', ' ', $node->text())),
        );

        return array_combine($labels, $values);
    }
}
