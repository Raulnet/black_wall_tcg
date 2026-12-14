<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use App\Plugin\CyberpunkTCG\Game\Effect\ActivationCost;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\EffectOffer;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Reference;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Resolution;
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
 * card spent for `{Spend}` is set aside (11.1.2, 10.19.2, the example of 11.20.1.1); [an invalid effect](#valide)
 * (10.20.1, 10.7). A line that changes its own cost pays what
 * [`Effect\ActivationCost`](../../Effect/ActivationCost.php#le-cout-d-une-activation) counts (E8/2.23.2). No
 * corpus cost asks a choice or a target (10.8: the CardAst's `cost` is `eddies` and `spend` only), and no line
 * prints an activation condition (10.9).
 */
final readonly class ActivateRules implements ActionRules
{
    private EngineCoverage $coverage;

    private EffectOffer $offers;

    public function __construct(
        private Abilities $abilities,
        private CharacteristicsReader $cards,
        private Payment $payment,
        ?EngineCapabilities $capabilities = null,
    ) {
        $this->coverage = new EngineCoverage($capabilities ?? EngineCapabilities::declared());
        $this->offers = new EffectOffer($cards, $abilities);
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

        return $this->cost($state, $owner, $card, $line) ?? $this->invalid($state, $seat, $card, $line);
    }

    /**
     * <a id="valide"></a>
     * E8/2.19, 10.20.1, 10.5 to 10.7: an effect that cannot apply is not activated — read as « every instruction that
     * chooses a piece has none to choose ». Each instruction that stands on its own is asked (`EffectOffer::applies()`,
     * the effect set resolving there on a copy of the state): not one tied to the one before (`if_you_do`,
     * `otherwise`, `instead`) or naming its pieces by an antecedent (« that Unit »). One that can apply makes the
     * effect valid (10.6.2: the rest is ignored); an instruction that chooses nothing (« draw 2 ») always can, which is
     * why an empty deck or hand does not forbid it (FAQ A146, A202) and nor do Gigs of one value (A206).
     *
     * <a id="jouer-depuis-la-main"></a>
     * **« Play … from your hand » is not asked** — E8/2.23.12, ADR 0811, FAQ A219 (River Ward: Detective on the Hunt,
     * the only activated line of the corpus of that form): the effect is activated with no card of the hand it could
     * play, its source spent, and plays nothing (`PlayHandler`, 11.7.1.1). Only that form: 10.20.1 is not read any
     * wider here (« Play a Program from your trash » is still asked).
     */
    private function invalid(GameState $state, int $seat, CardInstance $card, AbilityLine $line): ?ActionVerdict
    {
        $zone = $state->seat($seat)->zoneOf($card->id);
        $source = new EffectSource($card->id, $card->card, $card->owner, $seat, $zone, true);
        $effect = new EffectInstance($state->effects->sequence + 1, $seat, $source, $line->index);
        $asked = false;
        foreach ($line->ability->effects ?? [] as $index => $node) {
            if (!self::standsAlone($node)) {
                continue;
            }
            $asked = true;
            $at = new Resolution($effect, 'effects.' . $index);
            $resolving = $state->withEffects($state->effects->queued($state->effects->pending, $at));
            if ($this->offers->applies($resolving, $seat)) {
                return null;
            }
        }

        return $asked ? ActionVerdict::refuse('10.20.1', sprintf(
            'Line %d of %s has no piece to choose: the effect is invalid (10.7) and cannot be activated.',
            $line->index,
            $card->card,
        )) : null;
    }

    private static function standsAlone(Effect $node): bool
    {
        $tied = \in_array($node->link, ['if_you_do', 'otherwise', 'instead'], true);
        // E8/2.23.1, FAQ A202: « Discard 1 » with an empty hand does not forbid it; a filter on « the discarded card »
        // is tied to that discard
        $tied = $tied || 'discard' === $node->verb;
        // E8/2.23.12, FAQ A219: « Play a Gear … from your hand » does not forbid it either — see #jouer-depuis-la-main
        $tied = $tied || ('play' === $node->verb && ['hand'] === ($node->fields['from'] ?? null));
        if (EffectKind::Instruction !== $node->kind || $tied) {
            return false;
        }
        foreach ((array) ($node->fields['target']['filters'] ?? []) as $filter) {
            if ('discarded' === Reference::form(((array) $filter)['reference'] ?? null)) {
                return false;
            }
        }
        foreach (['actor', 'target', 'object'] as $role) {
            if (\is_array($node->fields[$role] ?? null) && isset($node->fields[$role]['antecedent'])) {
                return false;
            }
        }

        return true;
    }

    /** 10.19.2, 10.19.3: the costs in printed order — `{Spend}` the card (or the Gear's holder), then `N €$`. */
    private function cost(GameState $state, SeatState $owner, CardInstance $card, AbilityLine $line): ?ActionVerdict
    {
        $ability = $line->ability ?? throw new \LogicException('An activated line carries an ability.');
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
        $eddies = ActivationCost::eddies($ability, $owner); // E8/2.23.2: « This effect costs -1 €$ for each … »

        return $eddies > 0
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
