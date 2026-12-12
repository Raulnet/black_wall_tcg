<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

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
        $this->coverage = new EngineCoverage(new EngineCapabilities($handlers->capabilities(), $handlers));
    }

    /**
     * The lines of `$cardId` on this trigger keyword, made pending where the card stands now.
     *
     * `$controller` and `$power` say what the piece WAS when it has just left the area that gave them (10.10.1,
     * 11.23.3: a {DEFEATED} piece is in its owner's trash, controlled by the seat whose field held it, its Power that
     * of the field); `null`, they are read from where it stands — its controller there (10.1.6), its current Power.
     * `$equippedTo` is the card a Gear was equipped to when its holder was defeated with it (E8/2.23.5, 11.6.3): kept
     * at the place of the trigger (`triggers.N`), what « this Unit » of its line designates once no longer equipped.
     */
    public function pend(
        GameState $state,
        string $keyword,
        string $cardId,
        ?int $controller = null,
        ?int $power = null,
        ?string $equippedTo = null,
    ): Pended {
        [$holder, $zone, $card] = self::located($state, $cardId);
        $seat = $controller ?? $state->controllerOf($cardId)
            ?? throw new \LogicException(sprintf('%s is in no area: its trigger has no controller (10.1.6).', $cardId));
        $handler = $this->handlers->trigger($keyword);
        $fires = null !== $handler && $handler->fires($this->cards->characteristics($card->card)->type);
        $source = new EffectSource(
            $card->id,
            $card->card,
            $card->owner,
            $holder,
            $zone,
            $card->faceUp,
            $power ?? $this->power($state, $card->id, $card->card, $zone),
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
            $bound = null === $equippedTo ? [] : [new Binding('triggers.' . $trigger, [$equippedTo])]; // E8/2.23.5
            $pending[] = new EffectInstance(++$sequence, $seat, $source, $line->index, $trigger, null, $bound);
        }

        return new Pended(
            $state->withEffects($state->effects->queued($pending, $state->effects->resolving, $sequence)),
            \count($pending) - \count($state->effects->pending),
            $left,
        );
    }

    /**
     * <a id="le-texte-d-un-program"></a>
     * E8/2.17, 4.14, 4.14.2: the text of a Program just paid — each of its lines (`program_effect`) the engine executes
     * becomes a pending effect of the seat that played it, its source the card in no area, face up, with no Power (the
     * Program is held by its effects, [`Held`](Held.php#un-program-joue)); `Pended::$left` says a line is skipped.
     */
    public function played(GameState $state, CardInstance $card, int $seat): Pended
    {
        $source = new EffectSource($card->id, $card->card, $card->owner, null, null, true);
        $pending = $state->effects->pending;
        $sequence = $state->effects->sequence;
        $left = false;
        foreach ($this->abilities->abilities($card->card)->lines as $line) {
            if (LineGenre::ProgramEffect !== $line->genre) {
                continue;
            }
            if (!$this->executes($line)) {
                $left = true;
                continue;
            }
            $pending[] = new EffectInstance(++$sequence, $seat, $source, $line->index);
        }

        return new Pended(
            $state->withEffects($state->effects->queued($pending, $state->effects->resolving, $sequence)),
            \count($pending) - \count($state->effects->pending),
            $left,
        );
    }

    /**
     * <a id="un-declencheur-ecrit"></a>
     * E8/2.18, 10.16.1: ONE line met by a trigger written in words — an event heard, or a moment of the turn — pending
     * once, its trigger `$trigger` (10.17.1), what the event bound at its places (`triggers.N.event.target`, 10.16.3:
     * one effect per occurrence), its source the card where it stands now, read with `$controller` and `$power` when it
     * has just left the area that gave them (10.10.1). `null` when the engine does not execute the line: the gesture
     * names it skipped (ADR 0692).
     *
     * @param list<Binding> $bound
     */
    public function line(
        GameState $state,
        string $cardId,
        int $line,
        int $trigger,
        array $bound,
        ?int $controller = null,
        ?int $power = null,
    ): ?GameState {
        [$holder, $zone, $card] = self::located($state, $cardId);
        $printed = null;
        foreach ($this->abilities->abilities($card->card)->lines as $one) {
            $printed = $one->index === $line ? $one : $printed;
        }
        if (null === $printed || !$this->executes($printed)) {
            return null;
        }
        $seat = $controller ?? $state->controllerOf($cardId) ?? $holder;
        $source = new EffectSource(
            $card->id,
            $card->card,
            $card->owner,
            $holder,
            $zone,
            $card->faceUp,
            $power ?? $this->power($state, $card->id, $card->card, $zone),
        );
        $sequence = $state->effects->sequence + 1;
        $instance = new EffectInstance($sequence, $seat, $source, $line, $trigger, null, $bound);
        $pending = [...$state->effects->pending, $instance];

        return $state->withEffects($state->effects->queued($pending, $state->effects->resolving, $sequence));
    }

    /**
     * <a id="un-effet-active"></a>
     * E8/2.19, 10.20: the activated line `$line` of `$cardId` as an effect of `$seat`, ranked after the last
     * (`effects.sequence`), its source the card where it stands now with its Power — what 10.21 resolves even if the
     * source leaves that area. Never pending: the activation opens it at once (10.20.6, 11.19.3).
     */
    public function activated(GameState $state, string $cardId, int $line, int $seat): EffectInstance
    {
        [$holder, $zone, $card] = self::located($state, $cardId);
        $source = new EffectSource(
            $card->id,
            $card->card,
            $card->owner,
            $holder,
            $zone,
            $card->faceUp,
            $this->power($state, $card->id, $card->card, $zone),
        );

        return new EffectInstance($state->effects->sequence + 1, $seat, $source, $line);
    }

    /** @return array{int, ZoneKind, CardInstance} the seat whose area holds the card, that area, the card */
    private static function located(GameState $state, string $cardId): array
    {
        foreach ($state->seats as $seat) {
            $zone = $seat->zoneOf($cardId);
            if (null === $zone) {
                continue;
            }
            foreach ($seat->cards($zone) as $card) {
                if ($card->id === $cardId) {
                    return [$seat->seat, $zone, $card];
                }
            }
        }

        throw new \LogicException(sprintf('%s is in no area of either seat: nothing of it can trigger.', $cardId));
    }

    private function executes(AbilityLine $line): bool
    {
        return 'executed' === $this->coverage->verdict($line)->state; // its forms included: cause `form` (E8/2.13)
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

    private function power(GameState $state, string $id, string $card, ZoneKind $zone): ?int
    {
        $type = $this->cards->characteristics($card)->type;
        $board = ZoneKind::Field === $zone || ZoneKind::Legends === $zone;

        return $board && (CardType::Unit === $type || CardType::Legend === $type)
            ? (new CurrentPower($this->cards))->of($state, $id)
            : null;
    }
}
