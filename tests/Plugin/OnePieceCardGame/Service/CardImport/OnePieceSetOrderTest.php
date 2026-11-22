<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceSetOrder;
use PHPUnit\Framework\TestCase;

/**
 * **The Sets by family, then by number** (one-piece E1/3.1.1, ADR 0191), on the 39 selector labels of the tracked raw
 * corpus — the order the fiche writes down, whatever order the labels come in.
 */
final class OnePieceSetOrderTest extends TestCase
{
    private const RAW = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame/Cards/cards.json';

    /**
     * The order of the fiche, on the 64 labels of both lists (E1/2.1.6): the English Sets the French selector does not
     * serve take their place by number among the French ones (`OP-01` before `OP-09`, `EB-01` before `EB-02`, `ST-01`
     * before `ST-15`); the two codeless English pages, which never enter as Sets, come last by label.
     */
    public function test_the_tracked_sets_come_by_family_then_by_number(): void
    {
        $labels = self::labels();

        $codes = array_map(
            static fn (string $seriesId): string => self::code($labels[$seriesId]),
            OnePieceSetOrder::sort($labels),
        );

        self::assertSame([
            ...array_map(static fn (int $n): string => \sprintf('OP-%02d', $n), range(1, 13)),
            'OP14-EB04', 'OP15-EB04', 'OP-16', 'OP-17', 'OP-18',
            'EB-01', 'EB-02', 'EB-03', 'EB-05', 'PRB-01', 'PRB-02',
            ...array_map(static fn (int $n): string => \sprintf('ST-%02d', $n), range(1, 36)),
            'Carte promo', "Carte d'autres produits", 'Limited Product Card', 'Other Product Card', 'Promotion card',
            'Promotion card',
        ], $codes);
    }

    /** The English labels read as the French ones: the code between the last brackets, whatever the product kind. */
    public function test_an_english_label_sorts_by_its_code(): void
    {
        self::assertSame(['1', '9', '13', '15'], OnePieceSetOrder::sort([
            '15' => 'STARTER DECK -Red Edward.Newgate- [ST-15]',
            '13' => 'ULTRA DECK -The Three Brothers- [ST-13]',
            '9' => 'BOOSTER -EMPEREURS DU NOUVEAU MONDE- [OP-09]',
            '1' => 'BOOSTER PACK -ROMANCE DAWN- [OP-01]',
        ]));
    }

    public function test_the_answer_does_not_depend_on_the_order_given(): void
    {
        $labels = self::labels();
        $reversed = array_reverse($labels, true);
        $shuffled = $labels;
        uksort($shuffled, static fn (int|string $a, int|string $b): int => crc32((string) $a) <=> crc32((string) $b));

        self::assertSame(OnePieceSetOrder::sort($labels), OnePieceSetOrder::sort($reversed));
        self::assertSame(OnePieceSetOrder::sort($labels), OnePieceSetOrder::sort($shuffled));
    }

    /** What the order does not know is put last, never refused: a family of another code, a codeless label. */
    public function test_an_unknown_family_or_codeless_label_comes_last_by_label(): void
    {
        self::assertSame(['3', '1', '4', '2'], OnePieceSetOrder::sort([
            '1' => 'DECK -UN AUTRE- [XY-01]',
            '2' => 'Un produit inconnu',
            '3' => 'Carte promo',
            '4' => 'DECK -UN TROISIÈME- [XY-02]',
        ]));
        self::assertSame(['5', '6'], OnePieceSetOrder::sort(['6' => 'BOOSTER -A- [OP-01]', '5' => 'BOOSTER -B- [OP-01]']));
    }

    /**
     * seriesId => label, the `<br>` folded as the corpus does — the French Sets and the English ones whose code the
     * French selector does not serve: since the raw 1.4 (E4/1.1) carries the whole English list, its other Sets are
     * left out here as the supplement leaves them out.
     *
     * @return array<string, string>
     */
    private static function labels(): array
    {
        $raw = json_decode((string) file_get_contents(self::RAW), true, 512, \JSON_THROW_ON_ERROR);
        $french = [];
        foreach ($raw['sets'] as $set) {
            if ($set['source'] === 'fr') {
                $french[self::code(str_replace("\n", ' ', $set['label']))] = true;
            }
        }
        $labels = [];
        foreach ($raw['sets'] as $set) {
            $label = str_replace("\n", ' ', $set['label']);
            if ($set['source'] === 'fr' || !isset($french[self::code($label)])) {
                $labels[(string) $set['seriesId']] = $label;
            }
        }

        return $labels;
    }

    private static function code(string $label): string
    {
        return preg_match('/\[([^\]]+)\]$/', $label, $match) === 1 ? $match[1] : $label;
    }
}
