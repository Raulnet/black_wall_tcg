<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Ledger;

/**
 * **The questions the ledger answers** (one-piece E4/4.3.1): which cards are in a state, in a Set, carry a family,
 * keep an `unnamed` remainder — and the SINGLETONS, where the unique mechanics live.
 *
 * A singleton is, over the whole corpus:
 *
 * - a **form**: the text of a remainder that one card only carries — compared lower-cased, spaces collapsed, the
 *   punctuation at its ends dropped (« Your opponent » and « your opponent » are one form);
 * - a **family**: a family that the remainders of one card only carry.
 *
 * What it cannot see: two different wordings of the same unique mechanic are two forms, each carried by one card —
 * or two singletons for one mechanic; and a family exists only for the remainders someone named, so the families of a
 * Set still `unnamed` count for nothing.
 */
final class LedgerQuery
{
    /**
     * @param list<array<string, mixed>>                                                    $cards    the lines
     * @param array{status?: string, numbers?: list<string>, family?: string, unnamed?: bool} $criteria all hold
     *
     * @return list<array<string, mixed>>
     */
    public function select(array $cards, array $criteria): array
    {
        return array_values(array_filter($cards, static function (array $line) use ($criteria): bool {
            $families = array_merge([], ...array_map(
                static fn (array $r): array => \is_array($r['families']) ? $r['families'] : [$r['families']],
                (array) $line['remainders'],
            ));

            return (!isset($criteria['status']) || $line['state'] === $criteria['status'])
                && (!isset($criteria['numbers']) || \in_array($line['number'], $criteria['numbers'], true))
                && (!isset($criteria['family']) || \in_array($criteria['family'], $families, true))
                && (!($criteria['unnamed'] ?? false) || \in_array(CardLedger::UNNAMED, $families, true));
        }));
    }

    /**
     * @param list<array<string, mixed>> $corpus every line of the ledger: a singleton is one over the whole corpus
     * @param list<array<string, mixed>> $shown  the lines whose singletons are listed
     *
     * @return array{forms: list<array<string, mixed>>, families: list<array<string, mixed>>}
     */
    public function singletons(array $corpus, array $shown): array
    {
        $forms = [];
        $families = [];
        foreach ($corpus as $line) {
            foreach ((array) $line['remainders'] as $remainder) {
                $forms[self::form((string) $remainder['text'])][$line['number']] = true;
                foreach (\is_array($remainder['families']) ? $remainder['families'] : [] as $family) {
                    $families[$family][$line['number']] = true;
                }
            }
        }
        $shownNumbers = array_flip(array_column($shown, 'number'));
        $result = ['forms' => [], 'families' => []];
        foreach ($shown as $line) {
            foreach ((array) $line['remainders'] as $remainder) {
                if (\count($forms[self::form((string) $remainder['text'])]) === 1) {
                    $result['forms'][] = ['card' => $line['number'], 'text' => $remainder['text'],
                        'families' => $remainder['families']];
                }
            }
        }
        foreach ($families as $family => $numbers) {
            $number = (string) array_key_first($numbers);
            if (\count($numbers) === 1 && isset($shownNumbers[$number])) {
                $result['families'][] = ['family' => (string) $family, 'card' => $number];
            }
        }

        return $result;
    }

    private static function form(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', mb_strtolower($text)), " .,;:");
    }
}
