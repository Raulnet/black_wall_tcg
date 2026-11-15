<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * **The order of the One Piece Sets: by family, then by number** (one-piece E1/3.1.1, ADR 0191). Pure.
 *
 * A Set is read off its selector label (`BOOSTER -AVENTURE SUR L'ÎLE DE DIEU- [OP15-EB04]`): its family is the
 * letters that open the code between the last brackets (`OP15-EB04` is of the `OP` family), its number the first run
 * of digits of that code (`15`). The families come in {@see self::FAMILIES} order — `OP`, `EB`, `PRB`, `ST` —, then
 * the two Sets that print no code, in {@see self::CODELESS} order (the promo cards, then the cards of other products).
 *
 * **What it does not know is put LAST, never refused**: a code of another family or a codeless label of another name
 * sorts after every known one, by label. Within a rank the tie is broken by the `seriesId`, so the answer is the same
 * whatever order the Sets are given in.
 *
 * The same order is written into the corpus (`sets`, 1.3) by the normalizer and read back by the catalogue of `/cards`
 * (`OnePieceCardVocabulary::sets()`) from the `CardSet` names, which carry the same label: `CardSet` has no column for
 * a position, and the Core is not changed for it.
 */
final class OnePieceSetOrder
{
    /** The families of a coded Set, in order: the letters that open its code. */
    public const FAMILIES = ['OP', 'EB', 'PRB', 'ST'];

    /** The Sets that print no code, in order, by their whole label. */
    public const CODELESS = ['Carte promo', "Carte d'autres produits"];

    private const CODE = '/\[([^\[\]]+)\]\s*$/u';
    private const FAMILY = '/^([A-Z]+)/';
    private const NUMBER = '/[0-9]+/';

    /**
     * @param array<array-key, string> $labels seriesId => selector label
     * @return list<string> the seriesIds, in order
     */
    public static function sort(array $labels): array
    {
        $keys = [];
        foreach ($labels as $seriesId => $label) {
            $keys[(string) $seriesId] = self::key($label);
        }
        uksort($keys, static fn (string $a, string $b): int => [...$keys[$a], $a] <=> [...$keys[$b], $b]
            ?: strnatcmp($a, $b));

        return array_map('strval', array_keys($keys));
    }

    /**
     * @return array{0: int, 1: int, 2: string} the rank of the family, the number, the label for an unknown one
     */
    private static function key(string $label): array
    {
        $unknown = \count(self::FAMILIES) + \count(self::CODELESS);
        if (preg_match(self::CODE, $label, $code) !== 1) {
            $rank = array_search($label, self::CODELESS, true);

            return $rank === false ? [$unknown, 0, $label] : [\count(self::FAMILIES) + $rank, 0, ''];
        }
        preg_match(self::FAMILY, $code[1], $family);
        preg_match(self::NUMBER, $code[1], $number);
        $rank = array_search($family[1] ?? '', self::FAMILIES, true);

        return $rank === false ? [$unknown, 0, $label] : [$rank, (int) ($number[0] ?? 0), ''];
    }
}
