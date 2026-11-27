<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

/**
 * The closed vocabulary of what refuses a gesture of a One Piece game played through the Core's routes — the
 * `refusalCode` of a `SessionActionRefusedException` and the `refused_code` of its journal line, opaque to the Core
 * (one-piece E5/4.4). The sentence says what did not fit; the code counts it.
 */
enum OnePieceRefusal: string
{
    /** The request pending waits for the other seat. */
    case NotYourSeat = 'not_your_seat';

    /** The identifier is not in the offer of the request pending (`Offer::judge()`). */
    case NotOffered = 'not_offered';

    /**
     * The action would open a payment of a HUMAN seat the routes do not serve: an activated effect's cost, an Event's
     * `[Principale]` cost, a `[Contre]`'s own cost returning DON!! or choosing cards — only the cost of a card played
     * or of an Event `[Contre]`, by resting DON!!, is (`OnePiecePayments#servi`).
     */
    case PaymentNotServed = 'payment_not_served';

    /** The state is not at rest: imposed steps come first, through `/advance`. */
    case GameAdvancing = 'game_advancing';

    /** The game is over (1.2.1): nothing is asked of anyone. */
    case GameOver = 'game_over';

    /** The game has not begun (5.2.1): its setup is before the game, which cannot be conceded yet. */
    case GameNotStarted = 'game_not_started';

    /** The engine stopped with neither request nor end, or a CPU seat could not answer its own offer. */
    case EngineDefect = 'engine_defect';

    /** A CPU seat whose behaviour the plugin does not offer. */
    case UnknownBehaviour = 'unknown_behaviour';

    /** The state names other CardAst artefacts than those served: it re-reads, it does not resume (ADR 0366). */
    case OtherArtefacts = 'other_artefacts';
}
