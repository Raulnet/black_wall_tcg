<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Chance\Chance;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What an accepted answer of the turn does to the state — cyberpunk E8/2.6, the twin of `Setup\SetupAnswers`: the
 * consequence of the gesture, and nothing more; the imposed steps that follow are `TurnSteps`'.
 *
 * <a id="ce-qui-se-joue"></a>
 * **The requests the engine plays** (`plays()`): `roll_in` (8.6.5, [`RollIn`](RollIn.php)). The other three —
 * `main_phase`, `react`, `steal` — have their offer (fiche 1.5) but no consequence yet: fiches 2.7 to 2.10 write
 * them, each adding its family here, one class per family of answers. Until then the game stops on them:
 * `Engine\Referee::answer()` refuses an action it does not play (`notPlayedYet()`), its offer intact, and the callers
 * that advance a game (`/advance`, a declared game) stop at the request.
 */
final readonly class TurnAnswers
{
    private RollIn $rollIn;

    public function __construct(Chance $chance)
    {
        $this->rollIn = new RollIn($chance);
    }

    public static function plays(RequestKind $kind): bool
    {
        return $kind->isSetup() || RequestKind::RollIn === $kind;
    }

    /** The fact is legal and its request one the engine [plays](#ce-qui-se-joue). */
    public function consequence(GameState $state, Fact $fact): GameState
    {
        return match ($fact->action->kind) {
            ActionKind::RollGig => $this->rollIn->consequence($state, $fact->seat, $fact->action->designates[0]),
            default => throw new \LogicException(self::notPlayedYet($fact->action->id)),
        };
    }

    /** Why a legal action of a request the engine does not play yet is refused. */
    public static function notPlayedYet(string $actionId): string
    {
        return sprintf(
            '"%s" is legal here, but the engine does not play the actions of the Main Phase, the React Step nor the '
            . 'Steal Step yet (cyberpunk E8/2.7 to 2.10): the game stops at this request.',
            $actionId,
        );
    }
}
