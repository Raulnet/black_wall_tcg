<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceAsiaSupplement;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListPage;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardsRaw;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E1/4.1.2 (ADR 0314): the Asian English list adds the numbers neither the French nor the English list
 * serves — read in English, in its own Sets (`source: asia-en`) —, and nothing else.
 */
final class OnePieceAsiaSupplementTest extends TestCase
{
    private const SETS = [
        ['seriesId' => '622901', 'label' => 'Carte promo', 'source' => 'fr'],
        ['seriesId' => '569901', 'label' => 'Promotion card', 'source' => 'en'],
        ['seriesId' => '556901', 'label' => 'Promotion card', 'source' => 'asia-en'],
        ['seriesId' => '556801', 'label' => 'Limited Product Card', 'source' => 'asia-en'],
    ];

    public function test_a_list_is_not_a_language(): void
    {
        self::assertSame('en', OnePieceCardListPage::languageOf('asia-en'));
        self::assertSame('fr', OnePieceCardListPage::languageOf('fr'));
        self::assertSame('en', OnePieceCardListPage::languageOf('en'));
        $page = new OnePieceCardListPage('asia-en');
        $sets = $page->sets('<select name="series"><option value="">-</option><option value="556901">Promotion card'
            . '</option></select>');

        self::assertSame(['en', 'asia-en'], [$page->language(), $sets[0]->source]);
    }

    public function test_the_raw_corpus_keeps_only_the_numbers_no_other_list_serves(): void
    {
        $raw = self::raw();

        $kept = OnePieceAsiaSupplement::missingOnly($raw);

        self::assertSame(['P-001_p1', 'P-002', 'P-040', 'P-040_p1'], array_column($kept['printings'], 'id'));
        self::assertSame(['622901', '569901', '556901'], array_column($kept['sets'], 'seriesId'));
    }

    public function test_the_fold_adds_the_asian_cards_in_their_asian_set_after_the_english_rule(): void
    {
        $folded = OnePieceAsiaSupplement::fold(self::raw());

        self::assertContains('P-040|556901', array_map(
            static fn (array $p): string => "{$p['id']}|{$p['seriesId']}",
            $folded['printings'],
        ));
        self::assertNotContains('P-001', array_column($folded['printings'], 'id'), 'served by the French list');
        self::assertSame(['622901', '556901'], array_column($folded['sets'], 'seriesId'));
        self::assertSame(1, $folded['left']['asiaNumber']);
    }

    public function test_a_fetch_without_the_asian_pages_carries_the_tracked_asian_part_alone(): void
    {
        $tracked = self::raw();
        $tracked['supplements'] = [
            ['language' => 'en', 'source' => OnePieceCardListPage::PAGE_URLS['en'], 'retrievedOn' => null],
            ['language' => 'en', 'source' => OnePieceCardListPage::PAGE_URLS['asia-en'], 'retrievedOn' => '2026-11-22'],
        ];
        $raw = ['sets' => [self::SETS[0]], 'printings' => [self::printing('P-001_p1', '622901', 'fr')]];

        $carried = OnePieceCardsRaw::carrySupplements($raw, $tracked, 'asia-en');

        self::assertSame(['622901', '556901', '556801'], array_column($carried['sets'], 'seriesId'));
        self::assertSame(['P-001_p1', 'P-001', 'P-040', 'P-040_p1'], array_column($carried['printings'], 'id'));
        self::assertSame([$tracked['supplements'][1]], $carried['supplements']);
    }

    /**
     * @return array{sets: list<array<string, string>>, printings: list<array<string, mixed>>}
     */
    private static function raw(): array
    {
        return ['sets' => self::SETS, 'printings' => [
            self::printing('P-001_p1', '622901', 'fr'),
            self::printing('P-002', '569901', 'en'),
            self::printing('P-001', '556901', 'en'),
            self::printing('P-040', '556901', 'en'),
            self::printing('P-040_p1', '556901', 'en'),
        ]];
    }

    /**
     * @return array<string, mixed>
     */
    private static function printing(string $id, string $series, string $language): array
    {
        return ['seriesId' => $series, 'language' => $language, 'id' => $id, 'number' => strstr($id . '_', '_', true)];
    }
}
