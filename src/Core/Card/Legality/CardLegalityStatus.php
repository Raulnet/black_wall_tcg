<?php

declare(strict_types=1);

namespace App\Core\Card\Legality;

/**
 * What one `card_legality` row says of its card in its format — ADR 0185.
 *
 * Two states, because a published list names two for a single card: the card is **banned**
 * (no copy may be played), or it is **restricted** to a number of copies lower than the game's
 * copy limit. That number lives next to the state (`CardLegality::$copies`), never inside it:
 * a closed vocabulary of states cannot enumerate every count a list may print.
 *
 * The third notion such a list publishes — two cards that may not share a deck — is not a state
 * of ONE card and therefore not a case here: it has its own table, `card_legality_pair`.
 *
 * Core, like the table: every TCG that publishes a list publishes it in these words. What a game
 * does with a restricted card (how it counts copies, whether its Leader is concerned) belongs to
 * that game's deck legality, never to this enum.
 */
enum CardLegalityStatus: string
{
    /** No copy may be played in the format — the only state modelled before ADR 0185. */
    case Banned = 'banned';

    /** Legal in at most `CardLegality::$copies` copies, a number of at least one. */
    case Restricted = 'restricted';
}
