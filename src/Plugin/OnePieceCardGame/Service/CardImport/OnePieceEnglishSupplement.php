<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * **What the English list adds to the French one, and nothing else** (one-piece E1/2.1.6, ADR 0199, ADR 0203). Pure.
 *
 * The raw corpus (1.3) carries both harvests, each printing with its `language`; this class says which of the English
 * printings the corpus takes — **the French wins**:
 *
 * - **A coded English Set enters only when the French selector serves no Set of that code** (`OP-01` … `OP-08`,
 *   `ST-01` … `ST-14`, `EB-01`): it is a Set of its own (`source: en`, its English label). Its printings whose id the
 *   French list prints are the same printings, and stay out — the French one is kept.
 * - **A codeless English Set (the promo cards, the cards of other products) never enters as a Set**: its printings
 *   enter only when the French list does not know their NUMBER, and they are attached to the French Set it stands for
 *   ({@see self::COUNTERPARTS}, by label). A codeless English label with no counterpart is refused, never guessed.
 * - **A coded English Set the French selector also serves** contributes nothing: what the French serves stays French.
 * - **Save the BASE the French list does not print** (4.1.2): an English base printing (its id is its number) that one
 *   of the two rules above leaves out enters all the same when the French list prints no base of that number — only
 *   parallels or reprints —, attached to the French Set of its code, or to the French Set its codeless label answers
 *   to: the card then has its base, and keeps its French text ({@see PrintingLanguages}). A reprint is never promoted
 *   (⚖️ E1-10): only a printing without suffix enters this way.
 *
 * {@see self::selection()} gives the English Sets worth reading (the fetch reads no other page, the site being slow);
 * {@see self::fold()} applies the rule to a raw document, and says what it left out — a document of ONE list (the
 * French alone, or an English page read alone) has nothing to fold and is given back as it is.
 */
final class OnePieceEnglishSupplement
{
    /** A codeless English Set label => the label of the French Set its printings are attached to. */
    public const COUNTERPARTS = [
        'Promotion card' => 'Carte promo',
        'Other Product Card' => "Carte d'autres produits",
    ];

    public const FRENCH = 'fr';
    public const ENGLISH = 'en';

    /**
     * The series ids of the English Sets the supplement reads: the coded ones the French selector does not serve,
     * and the codeless ones — in English selector order.
     *
     * @param list<CardListSet> $french the French selector
     * @param list<CardListSet> $english the English selector
     *
     * @return list<string>
     */
    public static function selection(array $french, array $english): array
    {
        $codes = array_flip(array_filter(array_map(OnePieceCardListHarvester::code(...), $french), 'is_string'));
        $selected = [];
        foreach ($english as $set) {
            $code = OnePieceCardListHarvester::code($set);
            if ($code === null || !isset($codes[$code])) {
                $selected[] = $set->seriesId;
            }
        }

        return $selected;
    }

    /**
     * The raw document with the rule applied: the Sets that enter (every French Set, the coded English ones the French
     * does not serve), the printings that enter, each codeless English printing moved to its French counterpart.
     *
     * @param array{sets: list<array<string, string>>, printings: list<array<string, mixed>>} $raw
     *
     * @return array{sets: list<array<string, string>>, printings: list<array<string, mixed>>,
     *               left: array<string, int>}
     */
    public static function fold(array $raw): array
    {
        $sources = array_column($raw['sets'], 'source');
        if (!\in_array(self::FRENCH, $sources, true) || !\in_array(self::ENGLISH, $sources, true)) {
            return ['sets' => $raw['sets'], 'printings' => $raw['printings'], 'left' => []];
        }
        [$sets, $moved, $dropped] = self::sets($raw['sets']);
        $numbers = [];
        $ids = [];
        foreach ($raw['printings'] as $printing) {
            if (($printing['language'] ?? self::FRENCH) === self::FRENCH) {
                $numbers[(string) $printing['number']] = true;
                $ids[(string) $printing['id']] = true;
            }
        }
        $left = ['frenchSet' => 0, 'frenchPrinting' => 0, 'frenchNumber' => 0];
        $printings = [];
        foreach ($raw['printings'] as $printing) {
            $series = (string) $printing['seriesId'];
            $why = null;
            if (($printing['language'] ?? self::FRENCH) === self::FRENCH) {
                $printings[] = $printing;
            } elseif (isset($dropped[$series])) {
                $why = 'frenchSet';
            } elseif (isset($moved[$series]) && isset($numbers[(string) $printing['number']])) {
                $why = 'frenchNumber';
            } elseif (isset($moved[$series])) {
                $printings[] = ['seriesId' => $moved[$series]] + $printing;
            } elseif (isset($ids[(string) $printing['id']])) {
                ++$left['frenchPrinting'];
            } else {
                $printings[] = $printing;
            }
            if ($why === null) {
                continue;
            }
            if (self::savedBase($printing, $ids)) {
                $printings[] = ['seriesId' => $dropped[$series] ?? $moved[$series]] + $printing;
                continue;
            }
            ++$left[$why];
        }

        return ['sets' => $sets, 'printings' => $printings, 'left' => $left];
    }

    /**
     * An English printing left out by the French rule enters all the same when it is the BASE of its number and the
     * French list prints no base of that number (4.1.2) — never a parallel nor a reprint (⚖️ E1-10).
     *
     * @param array<string, mixed> $printing
     * @param array<string, true>  $frenchIds
     */
    private static function savedBase(array $printing, array $frenchIds): bool
    {
        return $printing['id'] === $printing['number'] && !isset($frenchIds[(string) $printing['number']]);
    }

    /**
     * @param list<array<string, string>> $raw
     *
     * @return array{0: list<array<string, string>>, 1: array<string, string>, 2: array<string, string>} the Sets that
     *         enter; codeless English series => French series; coded English series the French serves => the French
     *         series of that code
     */
    private static function sets(array $raw): array
    {
        $french = array_values(array_filter($raw, static fn (array $set): bool => $set['source'] === self::FRENCH));
        $index = PrintedSetIndex::fromRaw($raw);
        $codes = [];
        $codeless = [];
        foreach ($french as $set) {
            $code = $index->describe($set['seriesId'])['code'];
            if ($code === null) {
                $codeless[$set['label']] = $set['seriesId'];
            } else {
                $codes[$code] ??= $set['seriesId'];
            }
        }
        $sets = $french;
        $moved = [];
        $dropped = [];
        foreach ($raw as $set) {
            if ($set['source'] === self::FRENCH) {
                continue;
            }
            $code = $index->describe($set['seriesId'])['code'];
            if ($code === null) {
                $moved[$set['seriesId']] = self::counterpart($set, $codeless);
            } elseif (isset($codes[$code])) {
                $dropped[$set['seriesId']] = $codes[$code];
            } else {
                $sets[] = $set;
            }
        }

        return [$sets, $moved, $dropped];
    }

    /**
     * @param array<string, string> $set
     * @param array<string, string> $codeless French label => series id
     */
    private static function counterpart(array $set, array $codeless): string
    {
        $label = self::COUNTERPARTS[$set['label']] ?? throw new \InvalidArgumentException(
            "Le Set anglais {$set['seriesId']} « {$set['label']} » n'a pas de code ni de Set français qui lui réponde.",
        );

        return $codeless[$label] ?? throw new \InvalidArgumentException(
            "Le Set anglais {$set['seriesId']} répond au Set français « {$label} », que le sélecteur ne porte pas.",
        );
    }
}
