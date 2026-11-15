<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Legality;

use App\Core\Deck\Legality\LegalityCheck;
use InvalidArgumentException;

/**
 * A checklist → its verdict (one-piece E2/2.3, design spec §5.1). Pure: it recomputes no check and reads no database.
 *
 * Three states, in this order of priority: **not legal** (at least one `FAIL`), **to check** (no `FAIL`, at least one
 * `OPEN`), **legal** (every check `PASS`). An `OPEN` never counts as a pass — two checks of {@see
 * \App\Plugin\OnePieceCardGame\Deck\OnePieceDeckLegality} are `OPEN` by construction (the format, which no rule of
 * the document founds, and the cards that modify construction, 5.1.2.4), so no deck reaches « Legal » until the
 * official list is entered, and that is right.
 *
 * An empty checklist is refused: it verified nothing, and « every check passes » over nothing would certify it legal.
 */
final readonly class OnePieceDeckVerdict
{
    /** @param list<LegalityCheck> $checks the checklist, in its order */
    public function of(array $checks): DeckVerdict
    {
        if ($checks === []) {
            throw new InvalidArgumentException('An empty checklist has no verdict: it verified nothing.');
        }

        $failing = [];
        $open = 0;
        foreach ($checks as $check) {
            match ($check->status) {
                LegalityCheck::FAIL => $failing[] = $check,
                LegalityCheck::OPEN => ++$open,
                LegalityCheck::PASS => null,
                default => throw new InvalidArgumentException(sprintf(
                    'Unknown check status « %s » on « %s ».',
                    $check->status,
                    $check->subject,
                )),
            };
        }

        $cardIds = array_merge([], ...array_map(static fn (LegalityCheck $c): array => $c->cardIds, $failing));

        return new DeckVerdict(
            self::state(count($failing), $open),
            count($failing),
            $open,
            array_values(array_unique(array_map(static fn (LegalityCheck $c): string => $c->subject, $failing))),
            array_values(array_unique($cardIds)),
        );
    }

    /** §5.1's order of priority: one failing check outweighs any number of open ones. */
    private static function state(int $failing, int $open): DeckVerdictState
    {
        if ($failing > 0) {
            return DeckVerdictState::NotLegal;
        }

        return $open > 0 ? DeckVerdictState::ToCheck : DeckVerdictState::Legal;
    }
}
