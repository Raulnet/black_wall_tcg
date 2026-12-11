<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="le-cout-d-un-program"></a>
 * What a Program asks to be paid — cyberpunk E8/2.17: its printed cost changed by the cost changes it prints
 * (`Ability::$costChanges`, 10.19.1, 11.1, 11.1.2.1 — paid, never resolved), the offer of `play_program` judging
 * the €$ to pay by it and `Turn\PlayACard` paying it. FAQ A56: only the €$ to pay change, never the cost of the card.
 *
 * **The forms read**: « Play this Program for -1 €$ for each friendly Gig with 8+ value, to a minimum of 1 €$ »
 * (`verb: play`, `target.ref: this` of type `program`, `costChange.value`, a `forEach` over the friendly Gigs by value,
 * `minimum`) and « play this Program for N €$ » (`amount.value`) — without a condition: a cost change under a
 * condition (« If your fixer area is empty, … », « If a Rival controls … ») is not read, nor one of a Unit or a Gear
 * (the persistent effects, the fiche 2.20). **Only a line the register says executed changes the cost**: a line skipped
 * is skipped whole (ADR 0692), its cost change with it.
 */
final readonly class ProgramCost
{
    private EngineCoverage $coverage;

    public function __construct(private Abilities $abilities, ?Handlers $handlers = null)
    {
        $handlers ??= Handlers::standard();
        $this->coverage = new EngineCoverage(new EngineCapabilities($handlers->capabilities(), $handlers));
    }

    /** What of a cost change no reader reads, `null` when it is read. */
    public static function unread(Effect $change): ?string
    {
        $target = $change->fields['target'] ?? null;
        $program = \is_array($target) && 'this' === ($target['ref'] ?? null)
            && ['program'] === ($target['types'] ?? null);
        if ('play' !== $change->verb || !$program) {
            return sprintf('« %s »: a cost change of another card than this Program', $change->text);
        }
        if (isset($change->fields['condition'])) {
            return sprintf('« %s »: a cost change under a condition', $change->text);
        }
        $forEach = $change->fields['forEach'] ?? null;
        if (null !== $forEach && null === self::gigsBy($forEach)) {
            return sprintf('« %s »: its « for each »', $change->text);
        }

        return null;
    }

    /** The €$ to pay for the card `$card` of seat `$seat`, printed `$printed` (11.1.2). */
    public function of(GameState $state, int $seat, string $card, int $printed): int
    {
        $cost = $printed;
        foreach ($this->abilities->abilities($card)->lines as $line) {
            if (null === $line->ability || [] === $line->ability->costChanges || !$this->executes($line)) {
                continue;
            }
            foreach ($line->ability->costChanges as $change) {
                $cost = self::changed($state, $seat, $change, $cost);
            }
        }

        return $cost;
    }

    private function executes(AbilityLine $line): bool
    {
        return 'executed' === $this->coverage->verdict($line)->state;
    }

    private static function changed(GameState $state, int $seat, Effect $change, int $cost): int
    {
        $set = $change->fields['amount']['value'] ?? null;
        if (\is_int($set)) {
            return $set;
        }
        $delta = $change->fields['costChange']['value'] ?? 0;
        $times = 1;
        $forEach = $change->fields['forEach'] ?? null;
        if (\is_array($forEach)) {
            $filters = self::gigsBy($forEach) ?? [];
            $times = \count(array_filter(
                $state->seat($seat)->dice(ZoneKind::Gig),
                static fn (GigDie $die): bool => self::matches($die, $filters),
            ));
        }
        $minimum = $change->fields['minimum'] ?? null;
        $changed = $cost + (\is_int($delta) ? $delta : 0) * $times;

        return \is_int($minimum) ? max(min($cost, $minimum), $changed) : max(0, $changed);
    }

    /**
     * « each friendly Gig with 8+ value »: the value filters of a `forEach` over the friendly Gigs, `null` for another.
     *
     * @return list<array{string, int}>|null each `[comparison, value]`
     */
    private static function gigsBy(mixed $forEach): ?array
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
    private static function matches(GigDie $die, array $filters): bool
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
