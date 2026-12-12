<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\Trigger;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\Action;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\ReplacementOrder;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\Replacements;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="le-steal"></a>
 * The Steal Step — 9.18 → 9.20, 11.5, cyberpunk E8/2.9, kit B8. Two imposed steps around the attacker's choices:
 *
 * - `open_steal_step` (9.20, 9.20.1): the number of Gigs to steal is
 *   [read](AttackReading.php#combien-de-gigs) and, one or more, the attacking player is asked to choose them one at a
 *   time (`steal`, 11.5.1.4.2). `revealed`: `power`, `steals` (⌊P / 10⌋ + 1, or 0) and `toChoose` (at most what the
 *   defending Gig area holds, 9.20.1.3). With nothing to choose — power 0 (9.20.1.1), or an area emptied during the
 *   attack (9.19, 5.12.4.1) — it is not taken: the attack goes straight to `steal`, which moves nothing.
 * - `steal` (11.5.1.6, 11.5.1.6.1): the dice chosen move together from the defending Gig area to the end of the
 *   attacker's, in the order chosen, each keeping its value (11.5.1.2) and its owner (1.7.3: the controller changes,
 *   never the owner); then the attack ends (9.20.2, 9.21 → 9.24). `revealed.stolen`: `{die, owner, value}` each.
 *   « this Unit steals 1 or more Gigs » of the attacker and its Gears is skipped once, « when this Unit steals a
 *   Gig » once per Gig moved (`steal`, 11.5.1.7, [une fois par Gig](#une-fois-par-gig)). A Gig whose steal a
 *   replacement prevents does not move ([protéger](#proteger), E8/2.21, ADR 0528): `revealed.prevented`.
 *
 * <a id="victoire-d-overtime"></a>
 * **A win in overtime falls here** (1.11, 1.13: « *instantly, even in the middle of a game action* »): in overtime,
 * the attacking player who now has seven Gig dice or more in the friendly Gig area wins (`GameEnd::Overtime`); the
 * attack is over, and nobody is asked anything more (1.17). Overtime itself begins at the end of a turn (8.17, fiche
 * 2.10); the check is [`OvertimeWin`](OvertimeWin.php#victoire-d-overtime), shared with the effects (E8/2.16).
 */
final readonly class Steal
{
    public function __construct(
        private AttackReading $reading,
        private ?Triggering $triggering = null,
        private ?Replacements $replacing = null,
    ) {
    }

    /** The next step of the Steal Step, nobody asked: open it, or move the dice chosen. */
    public function next(GameState $state): StepTaken
    {
        $attack = AttackReading::of($state);
        $toChoose = $this->reading->toSteal($state);

        return [] === $attack->chosen && $toChoose > 0 ? $this->open($state, $toChoose) : $this->move($state);
    }

    private function open(GameState $state, int $toChoose): StepTaken
    {
        $active = (int) $state->activeSeat;
        $power = $this->reading->power($state, AttackReading::of($state)->attacker);

        return new StepTaken(
            TurnStep::OpenStealStep,
            $active,
            $state->withRequest(new PendingRequest($active, RequestKind::Steal)),
            ['power' => $power, 'steals' => AttackReading::steals($power), 'toChoose' => $toChoose],
        );
    }

    private function move(GameState $state): StepTaken
    {
        $attack = AttackReading::of($state);
        $active = (int) $state->activeSeat;
        [$state, $chosen, $prevented, $opened] = $this->protected($state, $attack->chosen, $attack->attacker);
        if (null !== $opened) {
            return $opened;
        }
        $defending = $state->seat(1 - $active);
        $attacking = $state->seat($active);
        $area = $defending->dice(ZoneKind::Gig);
        $moved = array_map(static fn (DieIdentity $die): GigDie => self::die($area, $die), $chosen);
        $kept = array_values(array_filter(
            $area,
            static fn (GigDie $die): bool => !in_array($die, $moved, true),
        ));
        $attacking = $attacking->withDice(ZoneKind::Gig, [...$attacking->dice(ZoneKind::Gig), ...$moved]);
        $after = $state->withSeat($defending->withDice(ZoneKind::Gig, $kept))->withSeat($attacking);
        if (null !== OvertimeWin::winner($after)) {
            $after = OvertimeWin::checked($after->withAttack(null));
            $skipped = [];
        } else {
            [$after, $skipped] = $this->heard($after, $attack->attacker, $moved);
        }
        $stolen = array_map(static fn (GigDie $die): array => [
            'die' => Designation::die(new DieIdentity($die->owner, $die->shape)),
            'owner' => $die->owner,
            'value' => $die->value,
        ], $moved);

        $revealed = ['stolen' => $stolen, ...([] === $prevented ? [] : ['prevented' => $prevented])];

        return new StepTaken(TurnStep::Steal, $active, $after, $revealed, [], $skipped);
    }

    /**
     * <a id="proteger"></a>
     * E8/2.21, 11.5.1.5, 11.5.1.6, ADR 0528: every Gig chosen, **before any moves**, each one's « would be stolen »
     * replacements are offered (Alt Cunningham: « … If you do, the Gig isn't stolen »): the first still to decide
     * opens (`open_replacement`), the attack waiting at this step; every one decided, a Gig whose steal was replaced
     * stays where it is — its die does not move — and the others move together.
     *
     * @param list<DieIdentity> $chosen
     *
     * @return array{0: GameState, 1: list<DieIdentity>, 2: list<array{owner: int, shape: string}>, 3: ?StepTaken}
     */
    private function protected(GameState $state, array $chosen, string $attacker): array
    {
        if (null === $this->replacing || [] === $chosen) {
            return [$state, $chosen, [], null];
        }
        $seat = 1 - (int) $state->activeSeat;
        $actions = array_map(static fn (DieIdentity $die): Action => Action::steal($seat, $die, $attacker), $chosen);
        $pass = $this->replacing->pass($state, $actions);
        if (null !== $pass->open && null !== $pass->for) {
            [$opened, $revealed] = $this->replacing->open($pass->state, $pass->open, $pass->for);
            $taken = ReplacementOrder::step($revealed); // E8/2.23.4: or asked, 10.28.1
            $step = new StepTaken($taken, (int) $revealed['controller'], $opened, $revealed);

            return [$opened, $chosen, [], $step];
        }
        $kept = array_values(array_filter($chosen, static fn (DieIdentity $die): bool => !$pass->replaces(
            Action::steal($seat, $die, $attacker),
        )));
        $prevented = array_map(static fn (Action $action): array => $action->toArray()['dice'][0], $pass->replaced);

        return [$this->replacing->cleared($pass->state, $actions), $kept, $prevented, null];
    }

    /**
     * <a id="le-vol-entendu"></a>
     * E8/2.18, 11.5.1.7, 9.20.2: the Gigs moved, the steal is heard — each line it meets pending, once per Gig moved
     * for « steals a Gig », once for « steals 1 or more Gigs »
     * ([`EventMatch`](../Effect/Event/EventMatch.php#entendre)) — then the attack ends; with an effect pending the Main
     * Phase request stays closed until it is resolved (`resume_main_phase`). Nothing is pending while the `steal`
     * request is open: choosing a Gig triggers nothing. Without the engine of the effects, the attacker's own steal
     * triggers are skipped as at the palier B.
     *
     * @param list<GigDie> $moved
     *
     * @return array{0: GameState, 1: list<SkippedEffect>}
     */
    private function heard(GameState $after, string $attacker, array $moved): array
    {
        $active = (int) $after->activeSeat;
        if ([] === $moved) {
            return [AttackReading::ended($after), []];
        }
        $dice = array_map(static fn (GigDie $die): array => [
            'die' => new DieIdentity($die->owner, $die->shape),
            'value' => $die->value,
            'seat' => 1 - $active,
        ], $moved);
        $seen = $this->triggering?->seen($after, $attacker);
        $event = null === $seen ? null : new Occurrence('steal', $active, $seen, null, $dice);
        $heard = null === $event ? null : $this->triggering->heard($after, $event);
        if (null === $heard) {
            $reached = fn (Trigger $trigger): array => $this->reading->skipped(
                $after->seat($active),
                ZoneKind::Field,
                $attacker,
                $trigger,
                SkippedGenre::Steal,
            );

            return [AttackReading::ended($after), [
                ...$reached(Trigger::Steals),
                ...self::perGig(count($moved), $reached(Trigger::StealsAGig)),
            ]];
        }
        $ended = AttackReading::ended($heard->state);

        return [$heard->count > 0 ? $ended->withRequest(null) : $ended, $heard->skipped];
    }

    /**
     * <a id="une-fois-par-gig"></a>
     * 11.5.1.6.2: « *If multiple Gigs are stolen at the same time, each Gig is considered a separate stolen Gig* », and
     * 11.5.1.7 makes an effect pending after EACH stolen Gig is moved — the FAQ says so of « when this Unit steals a
     * Gig » (A162, Maelstrom Goons: « *Yes* », one trigger per Gig; A26 likewise for a friendly Unit's). So such an
     * effect is skipped once per Gig moved (cyberpunk E8/5.2); « steals 1 or more Gigs » (Gorilla Arms) once.
     *
     * @param list<SkippedEffect> $effects
     *
     * @return list<SkippedEffect>
     */
    private static function perGig(int $gigs, array $effects): array
    {
        $skipped = [];
        for ($gig = 0; $gig < $gigs; ++$gig) {
            array_push($skipped, ...$effects);
        }

        return $skipped;
    }

    /** @param list<GigDie> $area */
    private static function die(array $area, DieIdentity $identity): GigDie
    {
        foreach ($area as $die) {
            if ($identity->names($die)) {
                return $die;
            }
        }

        throw new \LogicException(sprintf(
            'The %s of seat %d is not in the defending Gig area (11.5.1.4).',
            $identity->shape->value,
            $identity->owner,
        ));
    }
}
