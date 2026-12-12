<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\Counting;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Gestures;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Persistents;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Placed;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Standing;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="le-cout-d-un-program"></a>
 * What a card of the hand asks to be paid — cyberpunk E8/2.17 for a Program, E8/2.20 for a Unit and a Gear (the class
 * keeps the name of the first): its printed cost changed by the cost changes it prints (`Ability::$costChanges`,
 * 10.19.1, 11.1, 11.1.2.1 — paid, never resolved), the offer of a play (`Request\Turn\PlayRules`) judging the €$ to
 * pay by it and `Turn\PlayACard` paying it. FAQ A56, A168, A196, A270: only the €$ to pay change, never the cost of
 * the card.
 *
 * **The forms read**: « Play this Program / Unit / Gear for -1 €$ for each …, to a minimum of 1 €$ » (`verb: play`,
 * `target.ref: this`, `costChange.value`, `minimum`) — « for each » friendly Gig by value, of a Rival's Units, Unit in
 * your trash, friendly face-up Legend, counted by [`Counting`](Handler/Counting.php#compter) — and « play this
 * Program for N €$ » (`amount.value`), under a condition or not (« If a Rival controls at least 2 more Gigs than you »,
 * checked when the card is offered and paid, [`Standing`](Persistent/Standing.php#une-condition-qui-tient)). **Where
 * it is active (10.22.3)**: in the hand, the card it changes being the one played — a cost change of another card
 * (« Play your first CYBERWARE Gear each turn for -3 €$ », « Your next Program this turn plays for -1 €$ … ») is
 * read after the card's own, by [`Gestures`](Persistent/Gestures.php#les-gestes) (E8/2.23.4). **Only a line the
 * register says executed changes the cost**: a line skipped is skipped whole (ADR 0692), its cost change with it.
 */
final readonly class ProgramCost
{
    private const array THIS = [['program'], ['unit'], ['gear']];

    private EngineCoverage $coverage;

    private Handlers $handlers;

    public function __construct(
        private Abilities $abilities,
        ?Handlers $handlers = null,
        private ?CharacteristicsReader $cards = null,
    ) {
        $this->handlers = $handlers ?? Handlers::standard();
        $this->coverage = new EngineCoverage(new EngineCapabilities($this->handlers->capabilities(), $this->handlers));
    }

    /** What of a cost change no reader reads, `null` when it is read (its condition is the handlers'). */
    public static function unread(Effect $change): ?string
    {
        $target = $change->fields['target'] ?? null;
        $self = \is_array($target) && 'this' === ($target['ref'] ?? null)
            && \in_array($target['types'] ?? null, self::THIS, true);
        if ('play' !== $change->verb || !$self) {
            return sprintf('« %s »: a cost change of another card than this one', $change->text);
        }
        $forEach = $change->fields['forEach'] ?? null;
        if (null !== $forEach && null === self::gigsBy($forEach) && null !== Counting::unread($forEach)) {
            return sprintf('« %s »: its « for each »', $change->text);
        }

        return null;
    }

    /** The €$ to pay for the card `$card` of seat `$seat`, printed `$printed` (11.1.2). */
    public function of(GameState $state, int $seat, string $card, int $printed): int
    {
        $cost = $printed;
        $hand = new CardInstance('cost-of-' . $card, $card, $seat, true); // the card played, read from the hand
        foreach ($this->abilities->abilities($card)->lines as $line) {
            if (null === $line->ability || [] === $line->ability->costChanges || !$this->executes($line)) {
                continue;
            }
            foreach ($line->ability->costChanges as $index => $change) {
                $placed = new Placed($hand, $seat, ZoneKind::Hand, $line, 'effects.' . $index);
                if ($this->holds($state, $placed, $change)) {
                    $cost = $this->changed($state, $placed, $change, $cost);
                }
            }
        }
        $gestures = null === $this->cards
            ? null : new Gestures($this->abilities, $this->cards, new Persistents($this->abilities, $this->cards));

        return $gestures?->playCost($state, $seat, $card, $cost) ?? $cost; // E8/2.23.4: another card's line
    }

    private function executes(AbilityLine $line): bool
    {
        return 'executed' === $this->coverage->verdict($line)->state;
    }

    private function holds(GameState $state, Placed $placed, Effect $change): bool
    {
        $condition = $change->fields['condition'] ?? null;

        return !\is_array($condition) || Standing::holds($this->handlers, $this->reader(), $state, $placed, $condition);
    }

    private function changed(GameState $state, Placed $placed, Effect $change, int $cost): int
    {
        $set = $change->fields['amount']['value'] ?? null;
        if (\is_int($set)) {
            return $set;
        }
        $delta = $change->fields['costChange']['value'] ?? 0;
        $forEach = $change->fields['forEach'] ?? null;
        $times = \is_array($forEach) ? $this->times($state, $placed, $forEach) : 1;
        $minimum = $change->fields['minimum'] ?? null;
        $changed = $cost + (\is_int($delta) ? $delta : 0) * $times;

        return \is_int($minimum) ? max(min($cost, $minimum), $changed) : max(0, $changed);
    }

    /** @param array<mixed> $forEach */
    private function times(GameState $state, Placed $placed, array $forEach): int
    {
        $filters = self::gigsBy($forEach);
        if (null === $filters) {
            return Counting::count(Standing::context($this->reader(), $state, $placed), $forEach);
        }

        return \count(array_filter(
            $state->seat($placed->seat)->dice(ZoneKind::Gig),
            static fn (GigDie $die): bool => self::matches($die, $filters),
        ));
    }

    private function reader(): CharacteristicsReader
    {
        return $this->cards ?? throw new \LogicException('A cost change counted or conditioned reads the cards.');
    }

    /**
     * « each friendly Gig with 8+ value »: the value filters of a `forEach` over the friendly Gigs, `null` for another.
     *
     * @return list<array{string, int}>|null each `[comparison, value]`
     */
    public static function gigsBy(mixed $forEach): ?array
    {
        if (!\is_array($forEach) || ['gig'] !== ($forEach['types'] ?? null)
            || 'friendly' !== ($forEach['allegiance'] ?? null)
            || isset($forEach['states'])) {
            return null;
        }
        $filters = [];
        foreach ((array) ($forEach['filters'] ?? []) as $filter) {
            $value = \is_array($filter) ? $filter['value'] ?? null : null;
            if (!\is_array($filter) || 'value' !== ($filter['property'] ?? null) || !\is_int($value)) {
                return null;
            }
            $filters[] = [(string) ($filter['comparison'] ?? ''), $filter['value']];
        }

        return $filters;
    }

    /** @param list<array{string, int}> $filters */
    public static function matches(GigDie $die, array $filters): bool
    {
        foreach ($filters as [$comparison, $value]) {
            $holds = match ($comparison) {
                'ge' => $die->value >= $value,
                'le' => $die->value <= $value,
                'gt' => $die->value > $value,
                'lt' => $die->value < $value,
                'eq' => $die->value === $value,
                default => false,
            };
            if (!$holds) {
                return false;
            }
        }

        return true;
    }
}
