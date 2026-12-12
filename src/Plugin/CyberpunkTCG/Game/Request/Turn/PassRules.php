<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\AttackPermits;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="passer"></a>
 * `pass_turn` when the CardAst is read — cyberpunk E8/2.23.2, 2.1, FAQ A92, A93: « A rival Unit must attack next turn
 * if it can » (Evelyn Parker: Beautiful Enigma, Mox Inciters). The Main Phase is not ended while a Unit that must
 * attack has an attack the offer accepts ([`AttackRules`](AttackRules.php)): it may do other actions first (A93), and
 * readied again it must attack again (A92). A Unit that can't attack — no target, Lag, a prohibition (FAQ A181:
 * « can't » wins, 2.6) — no longer holds the turn.
 *
 * The attack it makes is an ordinary one, declared by the seat that controls the Unit, its target of that seat's
 * choosing: the same gesture (`Turn\AttackAnswers`), the same React Step, fight and steal.
 */
final readonly class PassRules implements ActionRules
{
    public function __construct(private AttackRules $attacks, private AttackPermits $permits)
    {
    }

    public function kinds(): array
    {
        return [ActionKind::PassTurn];
    }

    public function candidates(GameState $state, int $seat): array
    {
        return [new LegalAction(ActionKind::PassTurn)];
    }

    public function refusal(GameState $state, int $seat, LegalAction $action): ?ActionVerdict
    {
        $arity = Board::arity($action, 0);
        if (null !== $arity) {
            return $arity;
        }
        $obliged = $this->permits->obliged($state, $seat);
        if ([] === $obliged) {
            return null;
        }
        foreach ($this->attacks->candidates($state, $seat) as $attack) {
            if (\in_array($attack->designates[0], $obliged, true)
                && null === $this->attacks->refusal($state, $seat, $attack)) {
                return ActionVerdict::refuse('2.1', sprintf(
                    '%s must attack this turn if it can, and it can.',
                    $attack->designates[0],
                ));
            }
        }

        return null;
    }
}
