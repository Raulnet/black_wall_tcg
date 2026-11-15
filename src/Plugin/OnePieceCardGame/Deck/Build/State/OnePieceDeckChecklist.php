<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\State;

use App\Core\Deck\Legality\LegalityCheck;

/**
 * The checklist of `OnePieceDeckLegality` as the builder shows it — one-piece E2/3.5, design spec §5.2. Pure.
 *
 * Each line keeps its order, status, rule and figures, and gets the screen's **English** label by its `subject` (the
 * spec's table); the legality's French sentence, which names the cards and the figures, stays in `detail`. The
 * accused cards are written as CARD NUMBERS — the screen scrolls to the number's line —, never as database ids.
 *
 * A size check accuses no card: it says what is missing (`shortfall`, « 3 more to add », « 2 over »).
 *
 * A subject this map does not know is refused: a new check of the legality needs its label, not a silent blank.
 */
final class OnePieceDeckChecklist
{
    private const LABELS = [
        'leaderCount' => 'Exactly one Leader card',
        'deckSize' => 'Deck of 50 cards',
        'deckCategories' => 'Only Characters, Events and Stages',
        'deckColours' => 'Every card shares a colour with the Leader',
        'copiesByNumber' => 'At most 4 cards per card number',
        'donDeckSize' => 'DON!! deck — 10 cards (rule)',
        'formatLegality' => 'Format legality',
        'constructionOverrides' => 'Cards that change deck construction',
    ];

    /**
     * The DON!! line is `OPEN` only when the Leader resizes the DON!! deck (5.1.2.4): « 10 cards » would then be
     * false, so the line says who changes it — the one label not in the spec's table.
     */
    private const DON_RESIZED = 'DON!! deck — size changed by the Leader';

    /** The two checks that count, and whose gap the line writes in words. */
    private const SIZES = ['leaderCount', 'deckSize'];

    /**
     * @param list<LegalityCheck> $checks
     * @param array<int, string>  $numberOf card id → card number, for every row of the deck
     *
     * @return list<array<string, mixed>>
     */
    public static function of(array $checks, array $numberOf): array
    {
        return array_map(static fn (LegalityCheck $check): array => [
            'subject' => $check->subject,
            'status' => $check->status,
            'rule' => $check->rule,
            'label' => self::label($check),
            'detail' => $check->label,
            'culprits' => self::numbers($check->cardIds, $numberOf),
            'actual' => $check->actual,
            'expected' => $check->expected,
            'shortfall' => self::shortfall($check),
        ], $checks);
    }

    /**
     * Card number → the subjects of the `FAIL` checks accusing it, in checklist order.
     *
     * @param list<LegalityCheck> $checks
     * @param array<int, string>  $numberOf
     *
     * @return array<string, list<string>>
     */
    public static function failingByNumber(array $checks, array $numberOf): array
    {
        $failing = [];
        foreach ($checks as $check) {
            if ($check->status !== LegalityCheck::FAIL) {
                continue;
            }
            foreach (self::numbers($check->cardIds, $numberOf) as $number) {
                if (!\in_array($check->subject, $failing[$number] ?? [], true)) {
                    $failing[$number][] = $check->subject;
                }
            }
        }

        return $failing;
    }

    /**
     * @param list<int>          $cardIds
     * @param array<int, string> $numberOf
     *
     * @return list<string> the numbers, once each, in the order of the ids
     */
    public static function numbers(array $cardIds, array $numberOf): array
    {
        $numbers = [];
        foreach ($cardIds as $id) {
            $number = $numberOf[$id] ?? throw new \UnexpectedValueException(sprintf(
                'Card id %d is accused by the checklist but held by no row of the deck.',
                $id,
            ));
            $numbers[$number] = true;
        }

        return array_map('strval', array_keys($numbers));
    }

    /** « 3 more to add », « 2 over », or `null` when nothing is missing (or the line is no count). */
    public static function gap(int $actual, int $expected): ?string
    {
        return match (true) {
            $actual < $expected => sprintf('%d more to add', $expected - $actual),
            $actual > $expected => sprintf('%d over', $actual - $expected),
            default => null,
        };
    }

    private static function label(LegalityCheck $check): string
    {
        if ($check->subject === 'donDeckSize' && $check->status === LegalityCheck::OPEN) {
            return self::DON_RESIZED;
        }

        return self::LABELS[$check->subject] ?? throw new \UnexpectedValueException(sprintf(
            'No label for the check « %s » (%s).',
            $check->subject,
            $check->label,
        ));
    }

    private static function shortfall(LegalityCheck $check): ?string
    {
        if (!\in_array($check->subject, self::SIZES, true)
            || !\is_int($check->actual) || !\is_int($check->expected)) {
            return null;
        }

        return self::gap($check->actual, $check->expected);
    }
}
