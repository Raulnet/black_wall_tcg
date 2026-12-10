<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="devenir-en-attente"></a>
 * A trigger met — cyberpunk E8/2.12, 10.16.1: each line of the card that this trigger keyword fires becomes a pending
 * effect (`effects.pending`, ranked after the last, `effects.sequence`), controlled by the card's controller (10.1.6),
 * its source the card where it stands now, its Power kept.
 *
 * **Only a line the engine executes is pending**: its capabilities declared (`EngineCoverage`, the register) AND every
 * node of it read by a handler (`Handlers::unread()`), and the trigger handler firing for the card's type. Any other
 * line on that trigger stays skipped and counted (ADR 0692): `Pended::$left` says so to the gesture that skips it.
 */
final readonly class Triggered
{
    private EngineCoverage $coverage;

    public function __construct(
        private Abilities $abilities,
        private CharacteristicsReader $cards,
        private Handlers $handlers,
    ) {
        $this->coverage = new EngineCoverage(new EngineCapabilities($handlers->capabilities()));
    }

    public function pend(GameState $state, string $keyword, string $cardId): Pended
    {
        $seat = $state->controllerOf($cardId);
        if (null === $seat) {
            throw new \LogicException(sprintf('%s is in no area: its trigger has no controller (10.1.6).', $cardId));
        }
        $zone = $state->seat($seat)->zoneOf($cardId);
        $card = array_values(array_filter(
            $state->seat($seat)->cards($zone ?? throw new \LogicException('A card controlled lies in an area.')),
            static fn (CardInstance $one): bool => $one->id === $cardId,
        ))[0];
        $handler = $this->handlers->trigger($keyword);
        $fires = null !== $handler && $handler->fires($this->cards->characteristics($card->card)->type);
        $source = new EffectSource(
            $card->id,
            $card->card,
            $card->owner,
            $seat,
            $zone,
            $card->faceUp,
            $this->power($state, $card->id, $card->card),
        );
        $pending = $state->effects->pending;
        $sequence = $state->effects->sequence;
        $left = false;
        foreach ($this->abilities->abilities($card->card)->lines as $line) {
            $trigger = self::trigger($line, $keyword);
            if (null === $trigger) {
                continue;
            }
            if (!$fires || !$this->executes($line)) {
                $left = true;
                continue;
            }
            $pending[] = new EffectInstance(++$sequence, $seat, $source, $line->index, $trigger);
        }

        return new Pended(
            $state->withEffects($state->effects->queued($pending, $state->effects->resolving, $sequence)),
            \count($pending) - \count($state->effects->pending),
            $left,
        );
    }

    private function executes(AbilityLine $line): bool
    {
        return 'executed' === $this->coverage->verdict($line)->state && null === $this->handlers->unread($line);
    }

    /** The index of the trigger of this line that is this keyword, `null` when none is (10.17.1). */
    private static function trigger(AbilityLine $line, string $keyword): ?int
    {
        foreach ($line->ability->triggers ?? [] as $index => $trigger) {
            if ($keyword === $trigger->keyword) {
                return $index;
            }
        }

        return null;
    }

    private function power(GameState $state, string $id, string $card): ?int
    {
        $type = $this->cards->characteristics($card)->type;

        return CardType::Unit === $type || CardType::Legend === $type
            ? (new CurrentPower($this->cards))->of($state, $id)
            : null;
    }
}
