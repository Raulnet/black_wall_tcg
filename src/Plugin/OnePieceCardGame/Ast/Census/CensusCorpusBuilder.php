<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

use App\Plugin\OnePieceCardGame\Service\CardImport\CardListPrinting;

/**
 * **Printings of the English list → one card per number** (one-piece E4/0.2, ADR 0206). Pure.
 *
 * The retained printing of a number is the first, in selector order, whose id is the number itself (the base printing:
 * `OP01-001` and not `OP01-001_p1`); when the list serves no such block, the first printing of the number. The list
 * prints `-` for a card without text: that is `null`, never a text of one character. A number whose printings print
 * more than one pair (text, trigger) is a {@see CensusDivergence} — counted and listed, the retained text unchanged.
 */
final class CensusCorpusBuilder
{
    private const NO_TEXT = '-';

    /**
     * @param list<CardListPrinting> $printings in selector order
     * @param list<string>           $reported  the ids of the blocks the page reader reported
     */
    public static function build(array $printings, array $reported = []): CensusCorpus
    {
        $byNumber = [];
        $names = [];
        $types = [];
        foreach ($printings as $printing) {
            $byNumber[$printing->number][] = $printing;
            $names[$printing->name] = true;
            foreach (explode('/', $printing->types) as $type) {
                $type = trim($type);
                if ($type !== '' && $type !== self::NO_TEXT) {
                    $types[$type] = true;
                }
            }
        }
        $cards = [];
        $divergences = [];
        foreach ($byNumber as $number => $group) {
            $retained = self::retained((string) $number, $group);
            $cards[] = new CensusCard(
                (string) $number,
                $retained->name,
                $retained->category,
                self::text($retained->text),
                self::text($retained->trigger),
                \count($group),
                $retained->id,
            );
            $divergence = self::divergence((string) $number, $retained, $group);
            if ($divergence !== null) {
                $divergences[] = $divergence;
            }
        }
        $names = array_map('strval', array_keys($names));
        $types = array_map('strval', array_keys($types));
        sort($names, \SORT_STRING);
        sort($types, \SORT_STRING);

        return new CensusCorpus($cards, $names, $types, \count($printings), $reported, $divergences);
    }

    /**
     * @param non-empty-list<CardListPrinting> $group
     */
    private static function retained(string $number, array $group): CardListPrinting
    {
        foreach ($group as $printing) {
            if ($printing->id === $number) {
                return $printing;
            }
        }

        return $group[0];
    }

    private static function text(?string $text): ?string
    {
        return $text === null || trim($text) === '' || trim($text) === self::NO_TEXT ? null : $text;
    }

    /**
     * @param non-empty-list<CardListPrinting> $group
     */
    private static function divergence(string $number, CardListPrinting $retained, array $group): ?CensusDivergence
    {
        $variants = [];
        foreach ($group as $printing) {
            $key = $printing->text . "\u{0}" . ($printing->trigger ?? "\u{1}");
            $variants[$key] ??= ['ids' => [], 'text' => $printing->text, 'trigger' => $printing->trigger];
            if (!\in_array($printing->id, $variants[$key]['ids'], true)) {
                $variants[$key]['ids'][] = $printing->id;
            }
        }

        return \count($variants) > 1 ? new CensusDivergence($number, $retained->id, array_values($variants)) : null;
    }
}
