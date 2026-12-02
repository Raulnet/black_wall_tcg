<?php

declare(strict_types=1);

namespace App\Tests\Api;

/**
 * The HUMAN seat of the probe of one-piece E5/5.5 — the answer a player at seat 0 gives to what the projection serves
 * it, ported word for word from `answerOf()` of `tests/js/e2e/session-onepiece-trigger-ranks.spec.js` (E6/4.41), itself
 * the `accept` of `-battle-effect` corrected by the instruction E5/5.3 (`#correctif-propose`):
 *
 * - in `main`: the first card offered not played yet this turn, else the first effect not activated yet, else an attack
 *   by a card that has not attacked yet, else `end_main_phase`; the Leader targeted when it may be;
 * - any other request: the first kind of `ACCEPT` offered, else of `DECLINES`, else the first action; with no action
 *   offered, what `arrangements` serves, composed (`place_in_order`, `choose_target`), never from the raw state;
 * - an answer refused is never sent again.
 *
 * Three variants: `accept`; `apply` — a replacement applied rather than declined (`apply_replacement` first); `keep` —
 * no `[Trigger]` revealed, the Life card kept in hand. One instance per game, its memory per turn.
 */
final class OnePieceHumanSeat
{
    public const array POLICIES = ['accept', 'apply', 'keep'];

    private const array ACCEPT = ['pay_cost', 'choose_target', 'apply_effect', 'choose_option', 'choose_value',
        'reveal_trigger', 'resolve_first', 'no_block', 'no_counter', 'keep_hand', 'play_first', 'decline_replacement',
        'discard_character'];

    private const array DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost',
        'decline_play', 'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];

    /** @var array<string, true> the cards that attacked and the effects activated this turn */
    private array $used = [];

    /** @var array<string, true> every answer refused in the game */
    private array $refused = [];

    private ?int $turn = null;

    public function __construct(private readonly string $policy)
    {
        if (!in_array($policy, self::POLICIES, true)) {
            throw new \InvalidArgumentException(sprintf('No policy "%s".', $policy));
        }
    }

    /**
     * @param array<string, mixed> $projection the projection served to seat 0, which it awaits
     *
     * @return string|null the answer, null when none is left
     */
    public function answer(array $projection): ?string
    {
        if ($projection['state']['turn'] !== $this->turn) {
            [$this->used, $this->turn] = [[], $projection['state']['turn']];
        }
        $acts = array_values(array_filter(
            $projection['legalActions'],
            fn (array $one): bool => !isset($this->refused[$one['id']]),
        ));

        return match ($projection['awaiting']['kind']) {
            'main' => $this->main($acts),
            'attack_target' => $this->target($projection, $acts),
            default => $this->first($acts) ?? ([] === $projection['legalActions'] ? $this->arranged($projection)
                : null),
        };
    }

    public function refused(string $actionId): void
    {
        $this->refused[$actionId] = true;
    }

    /** @param list<array<string, mixed>> $acts */
    private function main(array $acts): ?string
    {
        $find = static function (string $kind, callable $fresh) use ($acts): ?array {
            foreach ($acts as $one) {
                if ($kind === $one['kind'] && $fresh($one)) {
                    return $one;
                }
            }

            return null;
        };
        $next = $find('play_card', fn (array $one): bool => !isset($this->used[$one['id']]));
        if (null === $next && null !== ($act = $find('activate_effect', fn (array $one): bool
            => !isset($this->used[$one['id']])))) {
            $this->used[$act['id']] = true;

            return $act['id'];
        }
        if (null === $next && null !== ($attack = $find('declare_attack', fn (array $one): bool
            => !isset($this->used[$one['designates'][0]])))) {
            $this->used[$attack['designates'][0]] = true;

            return $attack['id'];
        }

        return ($next ?? $find('end_main_phase', static fn (): bool => true))['id'] ?? null;
    }

    /**
     * @param array<string, mixed>       $projection
     * @param list<array<string, mixed>> $acts
     */
    private function target(array $projection, array $acts): ?string
    {
        $leader = $projection['state']['seats'][1]['zones']['leader'][0]['id'];
        foreach ($acts as $one) {
            if ($leader === ($one['designates'][0] ?? null)) {
                return $one['id'];
            }
        }

        return $acts[0]['id'] ?? null;
    }

    /** @param list<array<string, mixed>> $acts */
    private function first(array $acts): ?string
    {
        $accept = match ($this->policy) {
            'keep' => array_values(array_diff(self::ACCEPT, ['reveal_trigger'])),
            'apply' => ['apply_replacement', ...self::ACCEPT],
            default => self::ACCEPT,
        };
        foreach ([[$accept, true], [self::DECLINES, false]] as [$kinds, $fresh]) {
            foreach ($kinds as $kind) {
                foreach ($acts as $one) {
                    if ($kind === $one['kind'] && (!$fresh || !isset($this->used[$one['id']]))) {
                        return $one['id'];
                    }
                }
            }
        }

        return $acts[0]['id'] ?? null;
    }

    /** @param array<string, mixed> $projection what `arrangements` serves, composed; never an answer refused */
    private function arranged(array $projection): ?string
    {
        foreach ($projection['arrangements'] as $one) {
            if (!in_array($one['kind'], ['place_in_order', 'choose_target'], true)) {
                continue;
            }
            $side = 'place_in_order' === $one['kind'] && ($one['sides'] ?? false) ? '=0' : '';
            $id = $one['kind'] . ':' . implode(',', array_slice($one['candidates'], 0, $one['sizes'][0])) . $side;
            if (!isset($this->refused[$id])) {
                return $id;
            }
        }

        return null;
    }
}
