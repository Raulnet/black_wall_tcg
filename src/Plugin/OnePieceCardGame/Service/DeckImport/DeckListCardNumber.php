<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

/**
 * What a card number of a One Piece deck list is, whatever the form of the list — one-piece E2/2.1, E2/2.1.1.
 *
 * The card number has the three forms the corpus prints (`Cards/cards.normalized.json`, measured 2026-11-15 over its
 * 1 647 cards): two letters and two digits (`OP16-001`, `ST21-014`, `EB02-001` — 1 597), three letters and two digits
 * (`PRB02-001` — 19), and the promotional `P-001` (31). A printing id is that number followed by `_p1` or `_r1`, and
 * is refused: a list names the CARD, never a printing (ADR 0191).
 */
final class DeckListCardNumber
{
    private const CARD_NUMBER = '(?:[A-Z]{2,3}[0-9]{2}|P)-[0-9]{3}';

    /**
     * Null when `$token` is a card number, otherwise the refusal it is reported as.
     */
    public static function refusalOf(string $token): ?DeckListIssueKind
    {
        if (1 === preg_match('/^' . self::CARD_NUMBER . '_[a-z][0-9]+$/', $token)) {
            return DeckListIssueKind::PrintingId;
        }

        return 1 === preg_match('/^' . self::CARD_NUMBER . '$/', $token) ? null : DeckListIssueKind::Unreadable;
    }

    /**
     * Whether `$token` names a card or a printing — what a deck name must not be.
     */
    public static function namesACard(string $token): bool
    {
        return DeckListIssueKind::Unreadable !== self::refusalOf($token);
    }
}
