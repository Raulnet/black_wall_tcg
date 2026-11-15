<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;

/**
 * **The Sets of the raw list, and the Set a printing belongs to** (one-piece E1/2.1, 2.1.3). Pure.
 *
 * A Set is a selector option (`seriesId`, `label`, `source` — the language of the list that names it, 1.2.1),
 * whose label prefixes the product kind
 * (`BOOSTER\n-L'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]`, the `\n` being the source's `<br class="spInline">`;
 * `BOOSTER -SANG ROYAL- [OP-10]` without it).
 *
 * **The Set of a printing is the series that SERVED it** — `seriesId` of the raw 1.1 (⚖️ E1-15, ADR 0187), never its
 * printed `extension`, which stays a product label (ADR 0188). When the same printing is served by several series,
 * {@see self::seriesOf()} retains ONE by a rule that reads only the selector: the smallest series whose code names the
 * prefix of the card's number (`OP-16` for `OP16-…`, either half of `OP15-EB04`), else the smallest series id.
 *
 * **A Set in the corpus** (1.3, ADR 0191): its `seriesId`; its `code`, the text between the last brackets of the label
 * (`OP-16`, `OP15-EB04`, `PRB-02`) or `null` when there are none (`Carte promo`); its `name`, the label ENTIRE — the
 * product kind and the code kept as printed (`BOOSTER -L'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]`,
 * `DECK DE DÉMARRAGE EX -LUFFY ET ACE-[ST-30]`), the line break and every run of layout whitespace folded to one space.
 * Its `source` is copied from the raw Set (1.4, ADR 0200). {@see self::ordered()} gives them in the order of
 * {@see OnePieceSetOrder}.
 */
final readonly class PrintedSetIndex
{
    private const CODE = '/\s*\[([^\[\]]+)\]\s*$/u';
    private const DOUBLE_CODE = '/^([A-Z]+[0-9]+)-([A-Z]+[0-9]+)$/';
    private const LAYOUT_SPACE = '/[ \t\r\n]+/';

    /**
     * @param array<string, string> $labels  seriesId => label
     * @param array<string, string> $sources seriesId => language of its list
     */
    private function __construct(private array $labels, private array $sources)
    {
    }

    /**
     * The raw `sets` (`seriesId`, `label`, `source`); a seriesId met twice must carry the same label and source, and a
     * source is a value of {@see OnePieceCardLanguage}.
     *
     * @param list<array<string, string>> $sets
     */
    public static function fromRaw(array $sets): self
    {
        $labels = [];
        $sources = [];
        foreach ($sets as $set) {
            $known = $labels[$set['seriesId']] ?? null;
            if ($known !== null && $known !== $set['label']) {
                throw new \InvalidArgumentException("Le Set {$set['seriesId']} porte deux libellés.");
            }
            $source = $sources[$set['seriesId']] ?? null;
            if ($source !== null && $source !== $set['source']) {
                throw new \InvalidArgumentException("Le Set {$set['seriesId']} porte deux sources.");
            }
            if (OnePieceCardLanguage::tryFrom($set['source']) === null) {
                throw new \InvalidArgumentException("Le Set {$set['seriesId']} a une source ni fr ni en.");
            }
            $labels[$set['seriesId']] = $set['label'];
            $sources[$set['seriesId']] = $set['source'];
        }

        return new self($labels, $sources);
    }

    /** The selector lists this series. */
    public function has(string $seriesId): bool
    {
        return isset($this->labels[$seriesId]);
    }

    /**
     * The ONE series a printing of that number is in, among the series that served it (all listed): the smallest
     * whose code names the number's prefix, else the smallest — the same answer whatever order the pages were read in.
     *
     * @param non-empty-list<string> $served
     */
    public function seriesOf(string $number, array $served): string
    {
        usort($served, strnatcmp(...));
        $prefix = strstr($number, '-', true);
        foreach ($served as $seriesId) {
            $code = $this->describe($seriesId)['code'];
            if ($code !== null && \in_array($prefix, self::prefixes($code), true)) {
                return $seriesId;
            }
        }

        return $served[0];
    }

    /**
     * @return array{seriesId: string, code: string|null, name: string, source: string}
     */
    public function describe(string $seriesId): array
    {
        $label = $this->labels[$seriesId] ?? throw new \OutOfBoundsException("Set {$seriesId} inconnu.");
        $code = preg_match(self::CODE, $label, $match) === 1 ? $match[1] : null;
        $name = trim((string) preg_replace(self::LAYOUT_SPACE, ' ', $label));

        return ['seriesId' => $seriesId, 'code' => $code, 'name' => $name, 'source' => $this->sources[$seriesId]];
    }

    /**
     * These Sets described, in the order of {@see OnePieceSetOrder} — family, then number.
     *
     * @param list<string> $seriesIds
     * @return list<array{seriesId: string, code: string|null, name: string, source: string}>
     */
    public function ordered(array $seriesIds): array
    {
        $names = [];
        foreach ($seriesIds as $seriesId) {
            $names[$seriesId] = $this->describe($seriesId)['name'];
        }

        return array_map($this->describe(...), OnePieceSetOrder::sort($names));
    }

    /**
     * The number prefixes a Set code names: `OP-16` → `OP16`, `OP15-EB04` → `OP15` and `EB04`.
     *
     * @return list<string>
     */
    private static function prefixes(string $code): array
    {
        return preg_match(self::DOUBLE_CODE, $code, $halves) === 1
            ? [$halves[1], $halves[2]]
            : [str_replace('-', '', $code)];
    }
}
