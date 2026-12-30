<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

/**
 * The plans that cards open, and the plan beliefs they leave (cyberpunk E18/2.3,
 * `document/playbook/README.md#main-ouvre` and `#croyance`), before the first turn.
 *
 * It reads the pools of the plans and not the index of the plays: a plan may name a pool the index no longer has, that
 * of a discarded play (`document/playbook/README.md#plan-ecarts`).
 *
 * @phpstan-type Missing array{card: string, turn: int, chance: int|float}
 * @phpstan-type Opened array{plan: int, ultimate: bool|null, faceDown: list<string>, missing: list<Missing>}
 * @phpstan-type Belief array{
 *     pool: list<string>, plans: list<int>, faceDown: list<string>,
 *     missing: list<string>, turn: int, chance: int|float,
 * }
 */
final readonly class PlanReach
{
    /** @param list<array<string, mixed>> $plans those of one position, in their order */
    public function __construct(private DeckDraws $draws, private array $plans)
    {
    }

    /**
     * @param HandWeights $weights those the ultimate hand of these plans is read from
     *
     * @return list<Opened> in the order of the plans
     */
    public function opened(AskedHand $asked, HandWeights $weights): array
    {
        $held = $asked->held();
        $opened = [];
        foreach ($this->plans as $rank => $plan) {
            if ([] !== array_diff($plan['steps'][0]['pool'], $held)) {
                continue;
            }
            $ultimate = $weights->ultimate($plan)['cards'];
            $opened[] = [
                'plan' => $rank,
                'ultimate' => null === $ultimate ? null : [] === array_diff($ultimate, $asked->hand),
                'faceDown' => array_values(array_intersect(
                    $asked->faceDown,
                    array_merge(...array_column($plan['steps'], 'pool')),
                )),
                'missing' => $this->missing($plan, $held),
            ];
        }

        return $opened;
    }

    /**
     * One by first step, a pool and an intention, that the held cards approach without completing it.
     *
     * @return list<Belief> in the order of the plans, without those that can no longer be joined in time
     *
     * @throws \InvalidArgumentException the plan of that single step is not written
     */
    public function beliefs(AskedHand $asked): array
    {
        $held = $asked->held();
        $beliefs = [];
        foreach ($this->byFirstStep() as $ranks) {
            $pool = $this->plans[$ranks[0]]['steps'][0]['pool'];
            $missing = array_values(array_diff($pool, $held));
            if ([] === $missing || \count($missing) === \count($pool)) {
                continue;
            }
            $turn = self::turn($this->single($ranks), 0);
            $chance = $this->draws->by($missing, $turn);
            if (0.0 === $chance) {
                continue;
            }
            $beliefs[] = [
                'pool' => $pool,
                'plans' => $ranks,
                'faceDown' => array_values(array_intersect($asked->faceDown, $pool)),
                'missing' => $missing,
                'turn' => $turn,
                'chance' => DeckDraws::written($chance, DeckDraws::CHANCE),
            ];
        }

        return $beliefs;
    }

    /**
     * @param array<string, mixed> $plan
     * @param list<string>         $held
     *
     * @return list<Missing> step by step, each card once, at the first step that needs it
     */
    private function missing(array $plan, array $held): array
    {
        $missing = [];
        foreach ($plan['steps'] as $place => $step) {
            $turn = self::turn($plan, $place);
            foreach (array_diff($step['pool'], $held) as $card) {
                $missing[$card] ??= [
                    'card' => $card,
                    'turn' => $turn,
                    'chance' => DeckDraws::written($this->draws->by([$card], $turn), DeckDraws::CHANCE),
                ];
            }
        }

        return array_values($missing);
    }

    /** @return array<string, non-empty-list<int>> the ranks of the plans, by the name of their first step */
    private function byFirstStep(): array
    {
        $ranks = [];
        foreach ($this->plans as $rank => $plan) {
            $step = $plan['steps'][0];
            $ranks[json_encode([$step['pool'], $step['intention']], \JSON_THROW_ON_ERROR)][] = $rank;
        }

        return $ranks;
    }

    /**
     * @param non-empty-list<int> $ranks of the plans that share a first step
     *
     * @return array<string, mixed> the one that is this step alone
     */
    private function single(array $ranks): array
    {
        foreach ($ranks as $rank) {
            if (1 === \count($this->plans[$rank]['steps'])) {
                return $this->plans[$rank];
            }
        }

        throw new \InvalidArgumentException(\sprintf(
            'Le plan de rang %d prolonge un premier pas qui n\'est pas écrit seul : le playbook est à redériver.',
            $ranks[0],
        ));
    }

    /** @param array<string, mixed> $plan the average turn of a step, the whole one before */
    private static function turn(array $plan, int $place): int
    {
        return intdiv($plan['steps'][$place]['startTurn']['total'], $plan['games']);
    }
}
