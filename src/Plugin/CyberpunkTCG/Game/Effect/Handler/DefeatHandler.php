<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\Action;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\Replaced;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\AttackReading;
use App\Plugin\CyberpunkTCG\Game\Turn\Defeat;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedGenre;

/**
 * <a id="defeat"></a>
 * The verb `defeat` — cyberpunk E8/2.15, 11.6: each piece the target designates that still lies in the field or the
 * Legends area ({@see Designated}: chosen, `this`, `it`, or every candidate of « all other Units ») is defeated by
 * [`Turn\Defeat`](../../Turn/Defeat.php#vaincre), the same process as a fight's: to its owner's trash with its Gears
 * (11.6.3), a Legend removed from the game (4.4.1).
 *
 * **Its {DEFEATED} goes through `Turn\Triggering`**, the one entry of the trigger keywords (E8/2.13): a Unit or a
 * Legend reached with its Gears, at the trash, its Power of the field read before it left (11.6.2, 11.23.3,
 * `CurrentPower`, effects included) — the pending effects wait for this one to finish (10.2.4) and are served by
 * 10.13, 10.14.1. **A Gear defeated alone triggers nothing**: its bottom textbox is its holder's (4.11.3.1), and no
 * Gear of the corpus prints a {DEFEATED} of its own.
 *
 * **Each defeat meets its replacements first** (E8/2.21, 10.25,
 * [`Replaced`](../Replacement/Replaced.php#avant-l-instruction)): a replacement met opens and this effect waits,
 * suspended, to do this instruction again once it has finished; a piece whose defeat was replaced is not defeated.
 *
 * **Who defeats** is the actor (10.2.2, E8/2.23.1): « Each player defeats one of their Units » — each chooses one of
 * their own, the turn player first (10.33, [each player](../../Request/Effect/Asked.php#chaque-joueur)), and both are
 * defeated together. A filter « with power 4 or less » reads the CURRENT power (`Request\Effect\PieceFilter`, FAQ
 * A231). Its binding lists the pieces defeated, none defeated no binding (10.6.1: « If you do » reads it).
 */
final readonly class DefeatHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'defeat';
    }

    public function unread(Effect $node): ?string
    {
        if (!\is_array($node->fields['target'] ?? null)) {
            return 'defeat: its target';
        }

        return Actor::unread($node) ?? NodeForm::unread($node, ['target', 'actor']);
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $triggering = $context->triggering ?? throw new \LogicException('A defeat meets {DEFEATED}: no Triggering.');
        $replacing = Replaced::of($context, $this->actions($context, $node, $at));
        if ($replacing->opened instanceof Resolved) {
            return $replacing->opened; // E8/2.21, 10.25: a replacement first, this instruction done again after it
        }
        $state = $replacing->state;
        $defeated = [];
        $skipped = [];
        $pending = 0;
        foreach ($replacing->happen as $action) {
            $id = (string) $action->card;
            $where = self::inPlay($state, $id);
            if (null === $where) {
                continue; // 10.6.2: gone already — an earlier defeat of this instruction took it with its holder
            }
            [$seat, $area] = $where;
            $gear = CardType::Gear === $context->cards->characteristics(self::printed($area, $id))->type;
            $power = $gear ? null : (new CurrentPower($context->cards))->of($state, $id);
            $before = $state;
            [$state, $zone, $gears] = (new Defeat($context->cards))->of($state, $seat, $id);
            if (null !== $power) {
                $piece = AttackReading::piece($area, $id);
                $reached = $triggering->reach($state, SkippedGenre::Defeated, $piece, $seat, [$id => $power]);
                $by = $context->effect()->controller;
                $reached = $reached->then($triggering->defeated($before, $reached->state, $id, $by)); // E8/2.18
                $state = $reached->state;
                $pending += $reached->count;
                array_push($skipped, ...$reached->skipped);
            }
            $defeated[] = ['card' => $id, 'zone' => $zone->value, 'gears' => $gears, 'seat' => $seat];
        }
        $ids = array_column($defeated, 'card');

        return new Resolved(
            $state,
            [] === $ids ? null : new Binding($at, $ids),
            ['defeated' => $defeated, 'pending' => $pending, ...$replacing->revealed()],
            $skipped,
        );
    }

    /**
     * The defeats this instruction would make, one per piece designated still in play (E8/2.21).
     *
     * @return list<Action>
     */
    private function actions(Resolving $context, Effect $node, string $at): array
    {
        $actions = [];
        foreach ((new Designated($context))->cards($context, $node, $at) as $id) {
            $where = self::inPlay($context->state, $id);
            if (null !== $where) {
                $actions[] = Action::defeat($where[0], $id);
            }
        }

        return $actions;
    }

    /**
     * The seat whose field or Legends area holds the card, and that area — `null` when neither does.
     *
     * @return array{0: int, 1: list<CardInstance>}|null
     */
    private static function inPlay(GameState $state, string $id): ?array
    {
        foreach ($state->seats as $seat) {
            $zone = $seat->zoneOf($id);
            if (ZoneKind::Field === $zone || ZoneKind::Legends === $zone) {
                return [$seat->seat, $seat->cards($zone)];
            }
        }

        return null;
    }

    /** @param list<CardInstance> $area */
    private static function printed(array $area, string $id): string
    {
        foreach ($area as $card) {
            if ($card->id === $id) {
                return $card->card;
            }
        }

        throw new \LogicException(sprintf('%s is not in its area.', $id));
    }
}
