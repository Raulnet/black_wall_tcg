<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\Battle;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 7.1.1.1, 7.1.1.2 — the two facts of an attack: declaring it, then choosing its target.
 *
 * <a id="deux-faits"></a>
 * **Two facts, not one.** The rulebook writes two acts — « D'abord, le joueur […] déclare son attaque en épuisant »,
 * « Puis, le joueur choisit la cible » — and the first one CHANGES THE BOARD: the attacker is rested before any target
 * exists. That state (`Battle::$target` null, the `attack_target` request pending) is a state of the game a rewind
 * must find again, and the state only changes by a fact (fiche 1.2); keeping the declaration out of the state until
 * the target is chosen would need a second buffer, which ADR 0224 grants the payment alone.
 *
 * - **`declare_attack`** (7.1.1.1) answers the `main` request of the active seat: the one card designated must be one
 *   `AttackRights` allows, with a target to attack (1.3.2). It is RESTED (in its Leader or Character area), the battle
 *   starts at its Attack step (6.5.6, 7.1.1) with no target, and the `attack_target` request is posed to the same seat.
 * - **`choose_attack_target`** (7.1.1.2) answers that request: the one card designated must be a legal target. The
 *   battle gets its target and nothing is pending: the steps of `BattleSteps` take it from there.
 *
 * It refuses (`\DomainException`, with the rule) what the request pending does not allow.
 */
#[Draft]
final readonly class BattleApplier implements FactApplier
{
    public function __construct(private AttackRights $rights)
    {
    }

    public function kinds(): array
    {
        return [FactKind::DeclareAttack, FactKind::ChooseAttackTarget];
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        return match ($fact->kind) {
            FactKind::DeclareAttack => $this->declare($state, $fact),
            FactKind::ChooseAttackTarget => $this->target($state, $fact),
            default => throw new \LogicException(sprintf('A battle does not apply a %s fact.', $fact->kind->value)),
        };
    }

    private function declare(GameState $state, Fact $fact): GameState
    {
        self::asked($state, $fact, RequestKind::Main, '6.5.2');
        $attacker = self::one($fact, $this->rights->attackers($state), '7.1.1.1');
        if ([] === $this->rights->targets($state)) {
            throw new \DomainException('An attack is declared only with a target to attack (7.1.1.2, 1.3.2).');
        }
        $seat = $state->seat($fact->seat);
        $zone = in_array($attacker, $seat->zone(ZoneKind::Leader)->ids(), true)
            ? ZoneKind::Leader
            : ZoneKind::Character;

        return $state->withSeat(self::rest($seat, $zone, $attacker))
            ->withBattle(new Battle(BattleStep::Attack, $attacker))
            ->withPending(new PendingRequest($fact->seat, RequestKind::AttackTarget));
    }

    private function target(GameState $state, Fact $fact): GameState
    {
        self::asked($state, $fact, RequestKind::AttackTarget, '7.1.1.2');
        $battle = $state->battle;
        if (null === $battle || null !== $battle->target) {
            throw new \DomainException('A target is chosen for an attack declared and not yet aimed (7.1.1.2).');
        }
        $target = self::one($fact, $this->rights->targets($state), '7.1.1.2');

        return $state->withBattle($battle->withTarget($target))->withPending(null);
    }

    private static function asked(GameState $state, Fact $fact, RequestKind $kind, string $rule): void
    {
        $pending = $state->pending;
        if (null === $pending || $kind !== $pending->kind || $pending->seat !== $fact->seat
            || $state->activeSeat !== $fact->seat) {
            throw new \DomainException(sprintf(
                'Seat %d is not asked the `%s` request of its turn (%s).',
                $fact->seat,
                $kind->value,
                $rule,
            ));
        }
    }

    /** @param list<string> $allowed */
    private static function one(Fact $fact, array $allowed, string $rule): string
    {
        if (1 !== count($fact->cards) || !in_array($fact->cards[0], $allowed, true)) {
            throw new \DomainException(sprintf(
                '"%s" is not one of the cards the rule allows here: %s (%s).',
                implode(',', $fact->cards),
                implode(', ', $allowed),
                $rule,
            ));
        }

        return $fact->cards[0];
    }

    private static function rest(SeatState $seat, ZoneKind $zone, string $cardId): SeatState
    {
        return $seat->withZone(new CardZone($zone, array_map(
            static fn (CardInstance $card): CardInstance => $card->id === $cardId
                ? $card->withOrientation(Orientation::Rested)
                : $card,
            $seat->zone($zone)->cards,
        )));
    }
}
