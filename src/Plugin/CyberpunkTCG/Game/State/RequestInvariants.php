<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;

/**
 * The request open, against the moment of the game — the part of `GameStateInvariants::violations()` that reads
 * `GameState::$request` (fiches 1.2 and 1.5). One line per broken invariant, with its rule.
 *
 * - **the setup**: its two requests only before the first turn (7.4), who goes first while nobody has said it (7.5.2),
 *   the mulligan once somebody has (7.9.2 names « the player going first »);
 * - **the turn**: its four requests only from the first turn on (8.1), asked to the seat the rule names —
 *   `roll_in` to the turn player in its Start Phase once it has drawn, its fixer area holding a Gig (8.6.5,
 *   8.6.5.1); `main_phase` to the turn player in its Main Phase, outside an attack (8.9, 8.10, 9.24); `react` to the defending player in the React
 *   Step of the attack (9.7, 9.7.1); `steal` to the attacker in the Steal Step, a Gig left to choose (11.5.1.4).
 *
 * - **the effects** (fiche 1.8): `order_effects` while no effect resolves, to a seat with two pending effects or more
 *   (10.2.3, 10.12); the four others while an effect resolves (10.31: a choice is made when the effect instructs
 *   it). They are not actions of the turn: `EffectInvariants` keeps the four of the turn away while an effect waits
 *   or resolves (10.11.1) and lets these through. `order_replacements` (E8/2.23.4) while an action has met several
 *   replacements of the same kind, none of them decided (10.28.1, 10.28.2). Who may choose reads the CardAst (10.1.6,
 *   10.2.2): the offer checks it, not the state.
 *
 * How many Gigs a steal takes (9.20.1) reads the power of the attacker, a card: the state alone cannot say when the
 * steal is over — the step that asks again says it (fiche 2.9).
 */
final class RequestInvariants
{
    /** @return list<string> */
    public static function violations(GameState $state): array
    {
        $request = $state->request;
        if (null === $request) {
            return [];
        }
        if ($request->kind->isSetup()) {
            return self::setup($state, $request);
        }
        if (0 === $state->turn) {
            return [sprintf('The `%s` request is asked during a turn only (8.1).', $request->kind->value)];
        }

        return match ($request->kind) {
            RequestKind::RollIn => self::rollIn($state, $request),
            RequestKind::MainPhase => self::mainPhase($state, $request),
            RequestKind::React => self::react($state, $request),
            RequestKind::Steal => self::steal($state, $request),
            default => self::effect($state, $request),
        };
    }

    /** @return list<string> */
    private static function setup(GameState $state, PendingRequest $request): array
    {
        $violations = [];
        if (0 !== $state->turn) {
            $violations[] = sprintf(
                'The `%s` request is asked during the pre-game setup only (7.4).',
                $request->kind->value,
            );
        }
        $decided = null !== $state->firstPlayer;
        if (RequestKind::FirstOrSecond === $request->kind && $decided) {
            $violations[] = 'Who goes first is asked while nobody has said it (7.5.2).';
        }
        if (RequestKind::Mulligan === $request->kind && !$decided) {
            $violations[] = 'The mulligan is asked once the player going first is known (7.9.2).';
        }

        return $violations;
    }

    /** @return list<string> */
    private static function rollIn(GameState $state, PendingRequest $request): array
    {
        $violations = self::turnPlayer($state, $request, Phase::Start, '8.6.5');
        if ([] === $state->seat($request->seat)->dice(ZoneKind::Fixer)) {
            $violations[] = sprintf('Seat %d is asked to roll in from an empty fixer area (8.6.5.1).', $request->seat);
        }
        if (PhaseStep::Draw !== $state->phaseStep) {
            $violations[] = 'A Gig is rolled in after the draw of the Start Phase (8.6, 8.6.4, 8.6.5).';
        }

        return $violations;
    }

    /** @return list<string> */
    private static function mainPhase(GameState $state, PendingRequest $request): array
    {
        $violations = self::turnPlayer($state, $request, Phase::Main, '8.10');
        if (null !== $state->attack) {
            $violations[] = 'The Main Phase is open only once the attack has ended (8.9, 9.24).';
        }

        return $violations;
    }

    /** @return list<string> */
    private static function react(GameState $state, PendingRequest $request): array
    {
        $violations = [];
        if (AttackStep::React !== $state->attack?->step) {
            $violations[] = 'The `react` request is asked in the React Step of an attack only (9.7).';
        }
        if ($request->seat === $state->activeSeat) {
            $violations[] = 'The `react` request is asked to the defending player (9.7.1).';
        }

        return $violations;
    }

    /** @return list<string> */
    private static function steal(GameState $state, PendingRequest $request): array
    {
        $attack = $state->attack;
        if (null === $attack || AttackStep::Steal !== $attack->step) {
            return ['The `steal` request is asked in the Steal Step of an attack only (11.5.1.4).'];
        }
        $violations = $request->seat === $state->activeSeat
            ? []
            : ['The `steal` request is asked to the attacking player (11.5.1.1.1).'];
        $left = count($state->seat(1 - $request->seat)->dice(ZoneKind::Gig)) - count($attack->chosen);
        if ($left <= 0) {
            $violations[] = 'The `steal` request is asked while a Gig is left to choose (9.20.1.3).';
        }

        return $violations;
    }

    /** @return list<string> */
    private static function effect(GameState $state, PendingRequest $request): array
    {
        $effects = $state->effects;
        if (RequestKind::OrderReplacements === $request->kind) {
            return self::replacements($effects);
        }
        if (RequestKind::OrderEffects !== $request->kind) {
            return null === $effects->resolving
                ? [sprintf('The `%s` request is asked while an effect resolves (10.31).', $request->kind->value)]
                : [];
        }
        $own = array_filter(
            $effects->pending,
            static fn (Effect\EffectInstance $e): bool => $e->controller === $request->seat,
        );
        $violations = null === $effects->resolving ? [] : ['No pending effect is chosen while one resolves (10.2.3).'];
        if (count($own) < 2) {
            $violations[] = sprintf(
                'Seat %d chooses among its pending effects only when it has several (10.12).',
                $request->seat,
            );
        }

        return $violations;
    }

    /** @return list<string> 10.28.1, 10.28.2: two replacements met by one action wait, at least */
    private static function replacements(Effect\Effects $effects): array
    {
        foreach ($effects->replaced as $one) {
            $same = array_filter(
                $effects->replaced,
                static fn (Effect\ReplacedMark $other): bool => null === $other->applied && $other->about($one),
            );
            if (null === $one->applied && count($same) > 1) {
                return [];
            }
        }

        return ['The affected player chooses among the replacements one action meets only when it meets several '
            . '(10.28.1).'];
    }

    /** @return list<string> */
    private static function turnPlayer(GameState $state, PendingRequest $request, Phase $phase, string $rule): array
    {
        $violations = [];
        if ($phase !== $state->phase) {
            $violations[] = sprintf(
                'The `%s` request is asked in the %s phase only (%s).',
                $request->kind->value,
                $phase->value,
                $rule,
            );
        }
        if ($request->seat !== $state->activeSeat) {
            $violations[] = sprintf('The `%s` request is asked to the turn player (%s).', $request->kind->value, $rule);
        }

        return $violations;
    }
}
