<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Gestures;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Persistents;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="bloquer"></a>
 * `block` — cyberpunk E8/2.22, 9.9, 11.28: a reaction of the React Step, the defending player « may spend this Unit to
 * redirect the attack to it instead ». Offered for each friendly Unit of the field — a Legend played to the field is
 * one (4.2.1), never one of the Legends area (FAQ A7, A102) — that is ready (9.9: « on a ready Unit »; 3.6: spending
 * it is its cost), has {Blocker} now (printed, inherited from a Gear, given this turn or had — [the
 * reader](../../Effect/Persistent/Persistents.php#les-mots-clefs)) and is not already the attack's target (11.28.3.1,
 * FAQ A4, A277), never on an attacker that « can't be blocked » now (E8/2.23.4, FAQ A183). Lag does not forbid it
 * (FAQ A2, A107: {Blocker} is no `{Spend}` effect, 8.14.1). Blocking twice in
 * one React Step is allowed (FAQ A3, A153): the second Unit becomes the target in turn.
 *
 * The consequence is [`Turn\Block`](../../Turn/Block.php). Without the CardAst (the palier B) it is not offered
 * (ADR 0692).
 */
final readonly class BlockRules implements ActionRules
{
    public function __construct(private Persistents $persistents, private ?Gestures $gestures = null)
    {
    }

    public function kinds(): array
    {
        return [ActionKind::Block];
    }

    public function candidates(GameState $state, int $seat): array
    {
        return array_map(
            static fn (CardInstance $unit): LegalAction => new LegalAction(ActionKind::Block, [$unit->id]),
            Board::bodies($state->seat($seat), ZoneKind::Field),
        );
    }

    public function refusal(GameState $state, int $seat, LegalAction $action): ?ActionVerdict
    {
        $arity = Board::arity($action, 1);
        if (null !== $arity) {
            return $arity;
        }
        $id = $action->designates[0];
        $unit = Board::card($state->seat($seat), ZoneKind::Field, $id);
        if (null === $unit || null !== $unit->equippedTo || Readiness::Ready !== $unit->readiness) {
            return ActionVerdict::refuse('9.9', sprintf('%s is not a ready friendly Unit of the field.', $id));
        }
        if (!$this->persistents->hasKeyword($state, $id, 'blocker')) {
            return ActionVerdict::refuse('11.28.1', sprintf('%s has no {Blocker}.', $id));
        }

        $attacker = (string) $state->attack?->attacker;
        if (true === $this->gestures?->unblockable($state, $attacker)) { // E8/2.23.4: « … can't be blocked » (FAQ A183)
            return ActionVerdict::refuse('10.22', sprintf('%s, the attacking Unit, can\'t be blocked.', $attacker));
        }

        return $id === $state->attack?->target
            ? ActionVerdict::refuse('11.28.3.1', sprintf('%s is already the target of the attack.', $id))
            : null;
    }
}
