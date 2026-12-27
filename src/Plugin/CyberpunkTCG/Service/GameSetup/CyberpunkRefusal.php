<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/**
 * The closed vocabulary of the refusals a Cyberpunk session answers with — `session_decisions.refused_code` and the
 * `error.code` of a `422` on `/action` or `/advance` (cyberpunk E8/4.2). Opaque to the Core, like `rule`.
 */
enum CyberpunkRefusal: string
{
    /** The request open waits for the other seat. */
    case NotAsked = 'not_asked';

    /** The identifier is not an action of the offer of the request open. */
    case NotOffered = 'not_offered';

    /** No request is open: an imposed step comes first (7.4, through `/advance`), or the game is over. */
    case NothingAsked = 'nothing_asked';

    /** The game has ended (1.13, 1.17): nothing is answered nor conceded any more; the rule cited is its end's. */
    case GameOver = 'game_over';

    /** A concession during the setup: the session concludes only once its first turn has begun (8.2.1, E8/4.6). */
    case GameNotStarted = 'game_not_started';

    /** A CPU seat whose behaviour is not one of `CyberpunkCpuBehaviour`. */
    case UnknownBehaviour = 'unknown_behaviour';

    /** A CPU seat that searches, on a machine that no longer retains a budget (`native_config.json`, ADR 0913). */
    case NoSearchBudget = 'no_search_budget';

    /** A CPU seat whose profile has no policy for the request it is asked. */
    case NoPolicy = 'no_policy';

    /** A session without a seed whose declaration is not found, or that declares a draw the game cannot take. */
    case Undeclared = 'undeclared';

    /** A declared answer that the offer refuses where it is read. */
    case DeclarationRefused = 'declaration_refused';

    /** The latest snapshot does not read as a state of a version this engine knows. */
    case UnreadableState = 'unreadable_state';

    /** The engine has no request open, no step to take, and the first turn has not begun. */
    case EngineDefect = 'engine_defect';

    /** The code of a seat's answer that the engine refused. */
    public static function ofAnswer(?int $askedSeat, int $bySeat): self
    {
        return match (true) {
            null === $askedSeat => self::NothingAsked,
            $askedSeat !== $bySeat => self::NotAsked,
            default => self::NotOffered,
        };
    }
}
