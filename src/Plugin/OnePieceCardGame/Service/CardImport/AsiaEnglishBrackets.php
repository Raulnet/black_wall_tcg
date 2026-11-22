<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;

/**
 * **The Japanese brackets an Asian English page prints around a keyword, read as the brackets of the two other
 * lists** (one-piece E1/4.1.3). Pure: the same printings always give the same answer.
 *
 * The Asian English list prints its English text with the typography of the Japanese one: `P-159` prints
 * `【On K.O.】` where the English list prints `[On K.O.]`. On a printing an Asian Set served (`source: asia-en`),
 * a span `【…】` whose content, put between `[` and `]`, is a keyword the closed dictionary declares in English — and
 * nothing else — is read `[…]`. This class knows no keyword: it asks {@see OnePieceKeywordExtractor}. A span that is
 * not a declared keyword is left as printed, and the extractor reports it as it would any unknown bracket.
 *
 * The raw corpus keeps what the source printed; only the normalized corpus reads the correction, and every corrected
 * printing is counted, its id with the number of spans it had read — the report lists them.
 */
final readonly class AsiaEnglishBrackets
{
    private const SPAN = '/\x{3010}([^\x{3010}\x{3011}\n]*)\x{3011}/u';
    private const FIELDS = ['text', 'trigger'];

    public function __construct(private OnePieceKeywordExtractor $keywords)
    {
    }

    /**
     * @param list<array<string, string>> $sets      the Sets of the folded document
     * @param list<array<string, mixed>>  $printings the printings of the folded document
     *
     * @return array{0: list<array<string, mixed>>, 1: array<string, int>} the printings, corrected; printing id =>
     *         spans read, ids sorted
     */
    public function read(array $sets, array $printings): array
    {
        $asian = [];
        foreach ($sets as $set) {
            if (($set['source'] ?? null) === OnePieceCardListPage::ASIA_ENGLISH) {
                $asian[$set['seriesId']] = true;
            }
        }
        $corrected = [];
        foreach ($printings as $index => $printing) {
            if (!isset($asian[(string) ($printing['seriesId'] ?? '')])) {
                continue;
            }
            $spans = 0;
            foreach (self::FIELDS as $field) {
                if (\is_string($printing[$field] ?? null)) {
                    $printings[$index][$field] = $this->field($printing[$field], $spans);
                }
            }
            if ($spans > 0) {
                $corrected[(string) $printing['id']] = $spans;
            }
        }
        ksort($corrected, \SORT_STRING);

        return [$printings, $corrected];
    }

    private function field(string $printed, int &$spans): string
    {
        return (string) preg_replace_callback(self::SPAN, function (array $match) use (&$spans): string {
            $bracketed = '[' . $match[1] . ']';
            $extraction = $this->keywords->extract($bracketed, '', 'en');
            if (\count($extraction->keywords) !== 1 || $extraction->undeclared !== []) {
                return $match[0];
            }
            ++$spans;

            return $bracketed;
        }, $printed);
    }
}
