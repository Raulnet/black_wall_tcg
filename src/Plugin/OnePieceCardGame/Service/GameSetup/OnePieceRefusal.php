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

    /** The action would open the payment buffer of a HUMAN seat, which no task serves yet (ADR 0224). */
    case PaymentNotServed = 'payment_not_served';

    /** The state is not at rest: imposed steps come first, through `/advance`. */
    case GameAdvancing = 'game_advancing';

    /** The game is over (1.2.1): nothing is asked of anyone. */
    case GameOver = 'game_over';

    /** The engine stopped with neither request nor end, or a CPU seat could not answer its own offer. */
    case EngineDefect = 'engine_defect';

    /** A CPU seat whose behaviour the plugin does not offer. */
    case UnknownBehaviour = 'unknown_behaviour';

    /** The state names other CardAst artefacts than those served: it re-reads, it does not resume (ADR 0366). */
    case OtherArtefacts = 'other_artefacts';
}
