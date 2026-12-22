<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Replacement;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use App\Plugin\CyberpunkTCG\Game\Effect\Handlers;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\Effect\ReplacedMark;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Resolution;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="les-remplacements"></a>
 * The replacement effects — cyberpunk E8/2.21, 10.24 to 10.29: **a replacement is an effect resolved in place of an
 * action, before it** (10.25). Where the engine performs an action a line replaces —
 * [`Turn\Fight`](../../Turn/Fight.php#le-fight) and [`DefeatHandler`](../Handler/DefeatHandler.php#defeat) for a
 * defeat, [`Turn\Steal`](../../Turn/Steal.php#le-steal) and [`StealHandler`](../Handler/StealHandler.php) for a Gig
 * stolen — it asks [`pass()`](#le-passage) first: the action happens only once every replacement it meets is decided.
 *
 * **Where a replacement is active** — the rules say nothing for this genre; read as a persistent effect (10.22.3,
 * `Persistent\Persistents`): the line of a Unit on the field, of a Legend on the field or face up in the Legends area
 * (FAQ A123, A124: Jackie Welles in either), of a Gear on its holder while it is equipped (4.11.3). Only a line the
 * register says executed applies (ADR 0692).
 *
 * **One opens at a time**, as an effect (`effects.resolving`) whose event binds the action's piece or die: the
 * executor asks its « may » (10.26, `optional_effect`), its targets, and resolves it. An effect already resolving —
 * the action comes from one of its instructions — waits in `effects.suspended` and resumes at that instruction
 * ([`open()`](#ouvrir)). The mark of each replacement met is `effects.replaced`
 * ([`ReplacedMark`](../../State/Effect/ReplacedMark.php)), decided when it [finishes](#fini).
 */
final class Replacements
{
    /** @var \WeakMap<Abilities, array<string, list<AbilityLine>>>|null the executed replacement lines, by card */
    private static ?\WeakMap $lines = null;

    public function __construct(
        private readonly Abilities $abilities,
        private readonly CharacteristicsReader $cards,
        private readonly Handlers $handlers,
    ) {
    }

    /** The reader of a game whose characteristics carry the CardAst, `null` for the palier B (no effect at all). */
    public static function of(CharacteristicsReader $cards, ?Handlers $handlers = null): ?self
    {
        return $cards instanceof AbilityCharacteristics
            ? new self($cards->abilities(), $cards, $handlers ?? Handlers::standard())
            : null;
    }

    /**
     * The replacements `$action` meets now and not met already (10.29.1), **the mandatory ones if any, else the
     * optional ones** (10.28), in the order of the areas — seat by seat, field then Legends area. Two or more of the
     * same kind wait for the affected player's choice ([the order](ReplacementOrder.php#l-ordre), 10.28.1, 10.28.2).
     *
     * @return list<ReplacedMark>
     */
    private function met(GameState $state, Action $action): array
    {
        $met = [[], []];
        foreach ($state->seats as $seat) {
            foreach ([ZoneKind::Field, ZoneKind::Legends] as $zone) {
                $area = $seat->cards($zone);
                foreach ($area as $card) {
                    $holder = $this->holder($card, $area);
                    if (false === $holder) {
                        continue;
                    }
                    foreach ($this->lines($card) as $line) {
                        if ($this->meets($state, $action, $seat->seat, $card, $holder, $line)) {
                            $met[ReplacementForms::optional($line) ? 1 : 0][] = $action->mark($card->id, $line->index);
                        }
                    }
                }
            }
        }

        return [] === $met[0] ? $met[1] : $met[0];
    }

    /** Whether the line of `$card`, active, replaces `$action` and has not met it yet (10.29.1). */
    private function meets(
        GameState $state,
        Action $action,
        int $seat,
        CardInstance $card,
        ?string $holder,
        AbilityLine $line,
    ): bool {
        $event = ReplacementForms::event($line);
        if (null === $event || (null !== $holder) !== ('equipped_card' === $line->bearer?->by)) {
            return false;
        }

        return ReplacementForms::meets($event[1], $action, $seat, $holder ?? $card->id, $state, $this->cards)
            && !self::marked($state, $action->mark($card->id, $line->index));
    }

    /**
     * <a id="le-passage"></a>
     * The actions of one gesture, before any happens: each one's replacements marked (those of one kind at a time,
     * the others once they are declined — 10.29), `open` the first still to be offered, those that happen (none met,
     * or every one declined) and those that were replaced (10.25: they do not happen at all). An action still waiting
     * is in neither list: a gesture does none of them while one is open, except a fight, whose losers met by nothing
     * are defeated at once.
     *
     * 10.28.1 and 10.28.2 let the affected player choose among several of the same kind
     * ([the order](ReplacementOrder.php#l-ordre), E8/2.23.4): FAQ A72, two Deadman Transmitters on one piece.
     *
     * A mark whose card has left since is impossible, so not applied (10.27, E8/2.23.13): Jackie Welles, Mama's
     * Favorite, defeated instead of one Unit, replaces no other defeat of « Defeat all other Units ».
     *
     * @param list<Action> $actions
     */
    public function pass(GameState $state, array $actions): Pass
    {
        $marks = array_map(
            static fn (ReplacedMark $mark): ReplacedMark => null === $mark->applied
                && null === self::area($state, $mark->card) ? $mark->decided(false) : $mark,
            $state->effects->replaced,
        );
        $happen = [];
        $replaced = [];
        foreach ($actions as $action) {
            $own = array_values(array_filter($marks, $action->names(...)));
            $applied = array_filter($own, static fn (ReplacedMark $mark): bool => true === $mark->applied);
            $waiting = array_filter($own, static fn (ReplacedMark $mark): bool => null === $mark->applied);
            $next = [] === $applied && [] === $waiting ? $this->met($state, $action) : [];
            if ([] !== $applied) {
                $replaced[] = $action;
            } elseif ([] !== $next) {
                array_push($marks, ...$next);
            } elseif ([] === $waiting) {
                $happen[] = $action;
            }
        }
        $state = $state->withEffects($state->effects->withReplaced($marks));
        foreach ($marks as $mark) {
            foreach ($actions as $action) {
                if (null === $mark->applied && $action->names($mark)) {
                    return new Pass($state, $happen, $replaced, $mark, $action);
                }
            }
        }

        return new Pass($state, $happen, $replaced);
    }

    /**
     * The marks of these actions cleared: done or replaced, they wait no more — and those not applied whose card and
     * whose pieces have all left, such as Jackie Welles' on her own defeat (E8/2.23.13): that action comes no more.
     *
     * @param list<Action> $actions
     */
    public function cleared(GameState $state, array $actions): GameState
    {
        $kept = array_values(array_filter(
            $state->effects->replaced,
            static function (ReplacedMark $mark) use ($state, $actions): bool {
                if (self::gone($state, $mark)) {
                    return false;
                }
                foreach ($actions as $action) {
                    if ($action->names($mark)) {
                        return false;
                    }
                }

                return true;
            },
        ));

        return $state->withEffects($state->effects->withReplaced($kept));
    }

    /**
     * <a id="ouvrir"></a>
     * The replacement `$mark` opens as the effect resolving, at its first instruction, its event binding the action's
     * piece or die (and the piece that steals) — an effect already resolving waits in `effects.suspended` (10.25).
     * It ranks after the last (`effects.sequence`); its controller is the seat that controls its piece (10.1.6).
     * **With two or more of the same kind met, none opens**: `order_replacements` is asked of the affected player
     * ([the order](ReplacementOrder.php#l-ordre), E8/2.23.4), `revealed.request` saying so.
     *
     * @return array{0: GameState, 1: array<string, mixed>} the state, and what the step shows
     */
    public function open(GameState $state, ReplacedMark $mark, Action $action): array
    {
        if (ReplacementOrder::asks($state, $action)) {
            return ReplacementOrder::asked($state, $action);
        }
        [$seat, $zone, $card] = self::located($state, $mark->card);
        $line = $this->line($card->card, $mark->line);
        [$at, $event] = ReplacementForms::event($line)
            ?? throw new \LogicException('A replacement waits for « would ».');
        $bound = [$action->binding($at . '.target')];
        if (null !== $action->actor && isset($event['actor'])) {
            $bound[] = new Binding($at . '.actor', [$action->actor]);
        }
        $source = new EffectSource($card->id, $card->card, $card->owner, $seat, $zone, $card->faceUp, $this->power(
            $state,
            $card,
        ));
        $sequence = $state->effects->sequence + 1;
        $trigger = str_starts_with($at, 'triggers.') ? 0 : null;
        $effect = new EffectInstance($sequence, $seat, $source, $line->index, $trigger, null, $bound);
        $resolution = new Resolution($effect, 'effects.0');
        $effects = $state->effects;
        $effects = null === $effects->resolving
            ? $effects->queued($effects->pending, $resolution, $sequence)
            : $effects->queued($effects->pending, $effects->resolving, $sequence)->replacing($resolution);

        return [$state->withEffects($effects)->withRequest(null), [
            'effect' => $effect->id,
            'controller' => $seat,
            'card' => $card->id,
            'printed' => $card->card,
            'line' => $line->index,
            'optional' => ReplacementForms::optional($line),
            'action' => $action->toArray(),
            'suspended' => null !== $state->effects->resolving,
        ]];
    }

    /**
     * <a id="fini"></a>
     * The replacement resolving has no instruction left (10.11.3): **applied when its last instruction was done**
     * (« defeat … instead », « the Gig isn't stolen ») — declined (10.26) or impossible (10.27) otherwise, and then the
     * action happens. Its mark is decided, and the effect it suspended resolves again.
     *
     * @return array{0: GameState, 1: array<string, mixed>}
     */
    public function finished(Resolving $context): array
    {
        $effect = $context->effect();
        $applied = null !== $context->bound(ReplacementForms::replacing($context->line));
        $state = $context->state;
        $own = self::own($context);
        $marks = [];
        foreach ($state->effects->replaced as $mark) {
            $marks[] = null === $mark->applied && $mark->same($own) ? $mark->decided($applied) : $mark;
        }
        $decided = $own->decided($applied);
        $effects = $state->effects->withReplaced($marks);
        $effects = null === $effects->suspended
            ? $effects->queued($effects->pending, null)
            : $effects->replacing(null);
        $effects = [] === $effects->pending && null === $effects->resolving ? $effects->resolvedBy(null) : $effects;

        return [$state->withEffects($effects), [
            'effect' => $effect->id,
            'card' => $effect->source->id,
            'printed' => $effect->source->card,
            'replacement' => $decided->toArray(),
        ]];
    }

    /** The mark of the replacement resolving: its piece, its line, and the action its event bound. */
    private static function own(Resolving $context): ReplacedMark
    {
        $effect = $context->effect();
        [$at, $event] = ReplacementForms::event($context->line)
            ?? throw new \LogicException('A replacement waits for « would ».');
        $bound = $context->bound($at . '.target') ?? throw new \LogicException('A replacement binds its action.');

        return new ReplacedMark(
            $effect->source->id,
            $effect->line,
            (string) ($event['verbs'][0] ?? ''),
            $bound->cards,
            $bound->dice,
        );
    }

    /** @return list<AbilityLine> the replacement lines of the card the register says executed */
    private function lines(CardInstance $card): array
    {
        self::$lines ??= new \WeakMap();
        $byCard = self::$lines[$this->abilities] ?? [];
        if (!isset($byCard[$card->card])) {
            $coverage = new EngineCoverage(new EngineCapabilities($this->handlers->capabilities(), $this->handlers));
            $byCard[$card->card] = array_values(array_filter(
                $this->abilities->abilities($card->card)->lines,
                static fn (AbilityLine $line): bool => LineGenre::Replacement === $line->genre
                    && 'executed' === $coverage->verdict($line)->state,
            ));
            self::$lines[$this->abilities] = $byCard;
        }

        return $byCard[$card->card];
    }

    private function line(string $card, int $index): AbilityLine
    {
        foreach ($this->abilities->abilities($card)->lines as $line) {
            if ($line->index === $index && null !== $line->ability) {
                return $line;
            }
        }

        throw new \LogicException(sprintf('%s has no line %d to replace with.', $card, $index));
    }

    /**
     * `null` for a card's own lines, its holder's identity for a Gear's, `false` when none is active (a face-down
     * card, a Gear equipped to nothing).
     *
     * @param list<CardInstance> $area
     */
    private function holder(CardInstance $card, array $area): string|false|null
    {
        if (!$card->faceUp) {
            return false;
        }
        if (CardType::Gear !== $this->cards->characteristics($card->card)->type) {
            return null;
        }
        foreach ($area as $holder) {
            if ($holder->id === $card->equippedTo && $holder->faceUp) {
                return $holder->id;
            }
        }

        return false;
    }

    private static function marked(GameState $state, ReplacedMark $mark): bool
    {
        foreach ($state->effects->replaced as $one) {
            if ($one->same($mark)) {
                return true;
            }
        }

        return false;
    }

    private static function gone(GameState $state, ReplacedMark $mark): bool
    {
        if (true === $mark->applied || [] === $mark->cards) {
            return false;
        }
        foreach ([$mark->card, ...$mark->cards] as $id) {
            if (null !== self::area($state, $id)) {
                return false;
            }
        }

        return true;
    }

    /** @return array{0: int, 1: ZoneKind, 2: CardInstance} */
    private static function located(GameState $state, string $id): array
    {
        return self::area($state, $id)
            ?? throw new \LogicException(sprintf('%s is in no area where a replacement is active.', $id));
    }

    /** @return array{0: int, 1: ZoneKind, 2: CardInstance}|null */
    private static function area(GameState $state, string $id): ?array
    {
        foreach ($state->seats as $seat) {
            foreach ([ZoneKind::Field, ZoneKind::Legends] as $zone) {
                foreach ($seat->cards($zone) as $card) {
                    if ($card->id === $id) {
                        return [$seat->seat, $zone, $card];
                    }
                }
            }
        }

        return null;
    }

    private function power(GameState $state, CardInstance $card): ?int
    {
        $type = $this->cards->characteristics($card->card)->type;

        return CardType::Unit === $type || CardType::Legend === $type
            ? (new CurrentPower($this->cards))->of($state, $card->id)
            : null;
    }
}
