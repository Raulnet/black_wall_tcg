<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * `activate` — cyberpunk E8/1.8: activate an activated effect, an action of the Main Phase (8.14, 10.18), designating
 * the card whose CardAst carries the line, then the line: `activate:s0-m05,l2`.
 *
 * <a id="candidats"></a>
 * **Its candidates** are the activated lines (`LineGenre::Activated`, 10.19) of the friendly face-up Units and Legends
 * of the field and the Legends area (8.14), and of the Gears equipped to them whose line the equipped card inherits
 * (`bearer: equipped_card`, 4.11.3): a face-down card shows no effect, and no corpus line is activated from a hidden
 * area (10.20.2 has nothing to reveal).
 *
 * <a id="refus"></a>
 * **Its refusals**, the first that fails: not a friendly face-up card of those areas (8.14); not an activated line
 * (10.18); **a line the engine does not execute yet** (8.14, the register's cause, `Coverage\EngineCoverage`) — what
 * keeps today's games unchanged: while `EngineCapabilities::declared()` has no `genre:activated`, no line is
 * offered; `{Spend}` on a spent card (10.19.2) or on a lagging Unit (8.14.1, 11.3.1.2); `N €$` not paid in full by
 * what is left once the
 * card spent for `{Spend}` is set aside (11.1.2, 10.19.2, the example of 11.20.1.1). A line that changes its own cost
 * (`costChanges`) throws: its reading is fiche 2.19's. No corpus cost asks a choice or a target (10.8: the CardAst's
 * `cost` is `eddies` and `spend` only), and no line prints an activation condition (10.9).
 */
final readonly class ActivateRules implements ActionRules
{
    private EngineCoverage $coverage;

    public function __construct(
        private Abilities $abilities,
        private CharacteristicsReader $cards,
        private Payment $payment,
        ?EngineCapabilities $capabilities = null,
    ) {
        $this->coverage = new EngineCoverage($capabilities ?? EngineCapabilities::declared());
    }

    public function kinds(): array
    {
        return [ActionKind::Activate];
    }

    public function candidates(GameState $state, int $seat): array
    {
        $actions = [];
        foreach ([ZoneKind::Field, ZoneKind::Legends] as $zone) {
            foreach ($state->seat($seat)->cards($zone) as $card) {
                if (!$card->faceUp) {
                    continue;
                }
                foreach ($this->abilities->abilities($card->card)->lines as $line) {
                    if (LineGenre::Activated === $line->genre) {
                        $designates = [$card->id, Designation::line($line->index)];
                        $actions[] = new LegalAction(ActionKind::Activate, $designates);
                    }
                }
            }
        }

        return $actions;
    }

    public function refusal(GameState $state, int $seat, LegalAction $action): ?ActionVerdict
    {
        $owner = $state->seat($seat);
        $card = 2 === count($action->designates) ? $this->friendly($owner, $action->designates[0]) : null;
        if (null === $card) {
            return ActionVerdict::refuse('8.14', sprintf(
                '`%s` does not name a friendly face-up Unit or Legend, or a Gear equipped to one, and a line.',
                $action->id,
            ));
        }
        $line = $this->line($card, $action->designates[1]);
        if (null === $line?->ability) {
            return ActionVerdict::refuse('10.18', sprintf(
                '%s has no activated effect at %s.',
                $card->id,
                $action->designates[1],
            ));
        }
        $verdict = $this->coverage->verdict($line);
        if ('executed' !== $verdict->state) {
            return ActionVerdict::refuse('8.14', sprintf(
                'The engine does not execute line %d of %s yet (%s): it is not offered.',
                $line->index,
                $card->card,
                $verdict->cause->value ?? $verdict->state,
            ));
        }

        return $this->cost($state, $owner, $card, $line);
    }

    /** 10.19.2, 10.19.3: the costs in printed order — `{Spend}` the card (or the Gear's holder), then `N €$`. */
    private function cost(GameState $state, SeatState $owner, CardInstance $card, AbilityLine $line): ?ActionVerdict
    {
        $ability = $line->ability ?? throw new \LogicException('An activated line carries an ability.');
        if ([] !== $ability->costChanges) {
            throw new \LogicException(sprintf(
                'The cost change of %s, line %d, is read by fiche 2.19.',
                $card->card,
                $line->index,
            ));
        }
        $spend = true === ($ability->cost['spend'] ?? false);
        $spender = $this->spender($owner, $card);
        if ($spend && Readiness::Ready !== $spender->readiness) {
            return ActionVerdict::refuse('10.19.2', sprintf('%s is spent: {Spend} cannot be paid.', $spender->id));
        }
        if ($spend && $spender->lag) {
            return ActionVerdict::refuse('8.14.1', sprintf(
                '%s is lagging: it cannot activate a {Spend} effect.',
                $spender->id,
            ));
        }
        $eddies = $ability->cost['eddies'] ?? null;

        return \is_int($eddies) && $eddies > 0
            ? $this->payment->shortfall($owner, $eddies, 'This effect', $spend ? $spender->id : null)
            : null;
    }

    private function friendly(SeatState $owner, string $id): ?CardInstance
    {
        foreach ([ZoneKind::Field, ZoneKind::Legends] as $zone) {
            $card = Board::card($owner, $zone, $id);
            if (null !== $card && $card->faceUp) {
                return null === $card->equippedTo || null !== Board::card($owner, $zone, $card->equippedTo)
                    ? $card
                    : null;
            }
        }

        return null;
    }

    private function line(CardInstance $card, string $designation): ?AbilityLine
    {
        $index = Designation::indexOf('l', $designation);
        $gear = CardType::Gear === $this->cards->characteristics($card->card)->type;
        foreach ($this->abilities->abilities($card->card)->lines as $line) {
            $inherited = !$gear || 'equipped_card' === $line->bearer?->by;
            if ($line->index === $index && LineGenre::Activated === $line->genre && $inherited) {
                return $line;
            }
        }

        return null;
    }

    /** 11.19.1: the card spent — a Gear's holder, which is spent with it (ADR 0559). */
    private function spender(SeatState $owner, CardInstance $card): CardInstance
    {
        if (null === $card->equippedTo) {
            return $card;
        }
        $zone = $owner->zoneOf($card->equippedTo);

        return (null === $zone ? null : Board::card($owner, $zone, $card->equippedTo)) ?? $card;
    }
}
