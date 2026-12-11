<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

/**
 * How many pieces a target node asks to choose — cyberpunk E8/1.8, read from the CardAst:
 *
 * | the node | min | max |
 * |---|---|---|
 * | `quantifier: a`, `another`, `one_of` (« a rival Unit ») | 1 | 1 |
 * | `count: N`, no quantifier (« discards 1 », « Add 1 », « defeat 2 ») | N | N |
 * | `quantifier: up_to` (« up to 2 Units », 2.8) | 0 | N |
 * | `quantifier: any_number` (« any number of cards ») | 0 | all |
 *
 * **No choice** — no request — for a node that designates by itself: a `ref` (« it », « this Unit », « them »), a
 * player (`players`: in a two-player game « a Rival » is the rival), `each`, `all`, `the` (« the top 3 cards »), a
 * plural without a number (« spent rival Units »).
 *
 * Then against the candidates (`bounded()`): never more than there are, and 10.31.2 — « If you can't, choose as many
 * valid targets as possible up to that number instead » —, the minimum drops to what exists; a choice among a hidden
 * area's cards by a criterion may find nothing (5.3.2.4.1, 11.17.4.1), its minimum is 0.
 */
final readonly class TargetSpan
{
    private function __construct(public int $min, public ?int $max)
    {
    }

    /** @param array<string, mixed>|null $target null when the node designates by itself */
    public static function of(?array $target): ?self
    {
        if (null === $target || isset($target['ref']) || isset($target['players'])) {
            return null;
        }
        $count = \is_int($target['count'] ?? null) ? $target['count'] : null;

        return match ($target['quantifier'] ?? null) {
            'a', 'another', 'one_of' => new self(1, 1),
            'up_to' => new self(0, $count ?? 1),
            'any_number' => new self(0, null),
            null => null === $count ? null : new self($count, $count),
            default => null,
        };
    }

    /**
     * E8/2.23.1: « Spend a rival Unit for each friendly value-pair of Gigs », « add 1 more for each friendly min Gig »
     * — the span of one, times what `forEach` counts at the resolution (10.3.3).
     */
    public function times(int $count): self
    {
        return new self($this->min * $count, null === $this->max ? null : $this->max * $count);
    }

    public function bounded(Candidates $candidates): self
    {
        $there = count($candidates->designations);
        $max = min($this->max ?? $there, $there);

        return new self($candidates->mayFailToFind ? 0 : min($this->min, $max), $max);
    }
}
