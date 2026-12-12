<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\Effect\Lasting;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * The consequences of the answers of an attack — cyberpunk E8/2.9, kit B6, B7, B8. The offer judged each first
 * (`Request\Turn\AttackRules`, `GestureRules`, `StealRules`); the imposed steps that follow are
 * [`AttackSteps`](AttackSteps.php)'.
 *
 * <a id="les-reponses"></a>
 * - `attack` (9.3, Main Phase): the attacker spent (9.3.3), the attack declared against its target — a Unit, or the
 *   Gig area (`target: null`) — at its step `declare` (9.4), and the Main Phase request closed: the turn player takes
 *   an action (8.9). Its {ATTACK} and that of its Gears [become pending](Triggering.php#les-declencheurs) (11.25.2,
 *   E8/2.13), resolved before the React Step opens (11.25.2.2, 9.6); a line the engine does not execute is skipped.
 * - `react_call_legend` (9.8, 11.14.2.2, React Step): the defending player calls a Legend — the same consequence as in
 *   the Main Phase ([`CallALegend`](CallALegend.php)), the `react` request staying open (9.7: « as many reactions as
 *   they want ») — closed while its {CALL} resolves, then open again (`resume_react_step`, 9.11, E8/2.13).
 * - `end_react_step` (9.12): the React Step ends and the attack continues (9.14): to the Fight Step against a Unit,
 *   the Steal Step against the Gig area; nobody is asked.
 * - `steal_gig` (11.5.1.4.2, Steal Step): one Gig chosen, none moved (11.5.1.4); the `steal` request stays open while
 *   a Gig is [left to choose](AttackReading.php#combien-de-gigs), and closes on the last.
 */
final readonly class AttackAnswers
{
    public function __construct(private AttackReading $reading, private Triggering $triggering)
    {
    }

    public function declare(GameState $state, int $seat, string $attacker, string $target): Played
    {
        $owner = $state->seat($seat);
        $owner = $owner->withCards(ZoneKind::Field, array_map(
            static fn (CardInstance $card): CardInstance => $card->id === $attacker
                ? $card->withReadiness(Readiness::Spent)
                : $card,
            $owner->cards(ZoneKind::Field),
        ));
        $aimed = null === Designation::gigAreaOf($target) ? $target : null;
        $declared = Lasting::attacked($state, $attacker)->withSeat($owner) // E8/2.23.2: « the next time … attacks »
            ->withAttack(new Attack($attacker, $aimed, AttackStep::Declare))
            ->withRequest(null);
        $reached = $this->triggering->reach($declared, SkippedGenre::Attack, AttackReading::piece(
            $owner->cards(ZoneKind::Field),
            $attacker,
        ));
        $seen = $this->triggering->seen($reached->state, $attacker); // E8/2.18: « a friendly ARASAKA Unit attacks »
        if (null !== $seen) {
            $attacks = new Occurrence('attack', $seat, $seen);
            $reached = $reached->then($this->triggering->heard($reached->state, $attacks));
        }
        $reached = $reached->then($this->triggering->spent($reached->state, [$attacker])); // 9.4: spent to declare

        return new Played($reached->state, [], $reached->skipped);
    }

    public static function endReactStep(GameState $state): Played
    {
        $attack = AttackReading::of($state);
        $next = null === $attack->target ? AttackStep::Steal : AttackStep::Fight;

        return new Played($state->withAttack($attack->withStep($next))->withRequest(null));
    }

    public function steal(GameState $state, int $seat, string $die): Played
    {
        $attack = AttackReading::of($state);
        $chosen = Designation::dieOf($die) ?? throw new \LogicException(sprintf('%s names no Gig die.', $die));
        $chosenState = $state->withAttack($attack->withChosen(...$attack->chosen, ...[$chosen]));
        $left = $this->reading->toSteal($chosenState) - count($attack->chosen) - 1;

        return new Played($chosenState->withRequest($left > 0 ? new PendingRequest($seat, RequestKind::Steal) : null));
    }
}
