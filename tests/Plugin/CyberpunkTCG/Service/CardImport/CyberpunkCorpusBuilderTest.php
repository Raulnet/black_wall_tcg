<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\CardImport;

use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListCache;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCorpusBuilder;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkKeywordReader;
use PHPUnit\Framework\TestCase;

/**
 * The harvested pages → the tracked corpus (cyberpunk E1/1.1): every printing kept (ADR 0502), no signed URL, the
 * keywords read between braces of the English text (ADR 0503, 0504), and the same bytes for the same pages; the
 * card's default printing kept by its id and marked on that printing (ADR 0509, 1.2).
 */
final class CyberpunkCorpusBuilderTest extends TestCase
{
    private const PAGE = __DIR__ . '/../../Fixtures/page.sample.json';

    public function test_every_printing_is_kept_and_cards_are_sorted(): void
    {
        $corpus = CyberpunkCorpusBuilder::build([$this->page()]);

        self::assertSame(2, $corpus['total']);
        self::assertSame(5, $corpus['printings']);
        self::assertSame(
            ['cb-royce-psycho-on-the-edge', 'cb-v-streetkid'],
            array_column($corpus['cards'], 'external_id'),
        );
        $languages = array_column($corpus['cards'][1]['printings'], 'language');
        self::assertSame(['en', 'en', 'fr'], $languages);
    }

    public function test_no_url_and_no_selected_printing_is_kept(): void
    {
        $encoded = CyberpunkCorpusBuilder::encode(CyberpunkCorpusBuilder::build([$this->page()]));

        self::assertStringNotContainsString('images.example.test', $encoded);
        self::assertStringNotContainsString('Signature', $encoded);
        self::assertStringNotContainsString('selected_printing_id', $encoded);
        $card = CyberpunkCorpusBuilder::build([$this->page()])['cards'][1];
        self::assertSame('3fc63c58-5954-4744-a5af-047bfc5cb159.webp', $card['printings'][0]['image']);
        self::assertArrayNotHasKey('language', $card);
    }

    public function test_keywords_are_read_between_braces_of_the_english_text(): void
    {
        $card = CyberpunkCorpusBuilder::build([$this->page()])['cards'][1];

        self::assertSame([], $card['keywords']);
        self::assertSame(['Call', 'Go Solo'], $card['text_keywords']);
        self::assertSame(
            ['Blocker', 'Play'],
            CyberpunkKeywordReader::read("{Blocker}\n{Play} Draw 1. {Blocker} again. {  }"),
        );
        self::assertSame([], CyberpunkKeywordReader::read(null));
    }

    public function test_the_default_printing_is_kept_and_marked_once(): void
    {
        $card = CyberpunkCorpusBuilder::build([$this->page()])['cards'][1];

        self::assertSame('3fc63c58-5954-4744-a5af-047bfc5cb159', $card['printing_id']);
        self::assertSame('005a', $card['print_number']);
        self::assertSame([true, false, false], array_column($card['printings'], 'is_default'));
        self::assertSame(['005a', '005b', '005a'], array_column($card['printings'], 'collector_number'));
    }

    public function test_a_default_printing_that_is_none_of_the_printings_is_refused(): void
    {
        $page = $this->page();
        /** @var array<int, array<string, mixed>> $items */
        $items = $page['items'];
        $items[1]['printing_id'] = 'not-a-printing';
        $page['items'] = $items;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('pas une impression par défaut');
        CyberpunkCorpusBuilder::build([$page]);
    }

    public function test_a_print_number_other_than_the_default_printing_s_is_refused(): void
    {
        $page = $this->page();
        /** @var array<int, array<string, mixed>> $items */
        $items = $page['items'];
        $items[1]['print_number'] = '005b';
        $page['items'] = $items;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("imprime le numéro '005b', son impression par défaut le 005a");
        CyberpunkCorpusBuilder::build([$page]);
    }

    public function test_the_same_pages_give_the_same_bytes(): void
    {
        self::assertSame(
            CyberpunkCorpusBuilder::encode(CyberpunkCorpusBuilder::build([$this->page()])),
            CyberpunkCorpusBuilder::encode(CyberpunkCorpusBuilder::build([$this->page()])),
        );
    }

    public function test_a_card_count_other_than_the_announced_total_is_refused(): void
    {
        $page = $this->page();
        $page['total'] = 3;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('la source en annonce 3');
        CyberpunkCorpusBuilder::build([$page]);
    }

    public function test_a_printing_served_twice_is_refused(): void
    {
        $page = $this->page();
        /** @var array<int, array<string, mixed>> $items */
        $items = $page['items'];
        /** @var list<array<string, mixed>> $printings */
        $printings = $items[0]['printings'];
        $printings[] = $printings[1];
        $items[0]['printings'] = $printings;
        $page['items'] = $items;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Impression servie deux fois');
        CyberpunkCorpusBuilder::build([$page]);
    }

    /** @return array<string, mixed> */
    private function page(): array
    {
        return CyberpunkCardListCache::decode((string) file_get_contents(self::PAGE), self::PAGE);
    }
}
