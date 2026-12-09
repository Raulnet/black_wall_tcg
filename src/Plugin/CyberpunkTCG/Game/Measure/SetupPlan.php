<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Measure;

use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;

/**
 * Who answers the three requests of a measured setup — cyberpunk E8/5.1.
 *
 * <a id="deux-sortes"></a>
 * Two kinds, and the measure keeps them apart:
 * - **`baseline`** — both seats CPU, answered by `CpuBehaviour::Baseline` through the offer, as `/advance` does
 *   (ADR 0663): it always goes first and keeps, so no mulligan is ever taken. This is THE CPU-against-CPU measure.
 * - **a scripted plan** (`go_first/keep/mulligan`…) — the answers written in advance, in the order of the requests:
 *   first or second, then the first player's mulligan, then the second player's. Not a policy, never a decision of
 *   a seat: it exists so that the measure also crosses `mulligan_redraw` and the seat that goes second, which
 *   `baseline` never reaches. The eight plans are every combination (`all()`).
 */
final readonly class SetupPlan
{
    public const string BASELINE = 'baseline';

    /** @param list<string> $answers the scripted action identifiers, in the order the requests come */
    private function __construct(
        public string $name,
        private array $answers,
    ) {
    }

    public static function baseline(): self
    {
        return new self(self::BASELINE, []);
    }

    /** @return list<self> the eight scripted plans: first or second × the first player's mulligan × the second's */
    public static function all(): array
    {
        $plans = [];
        foreach (['go_first', 'go_second'] as $order) {
            foreach (['keep_hand', 'use_mulligan'] as $first) {
                foreach (['keep_hand', 'use_mulligan'] as $second) {
                    $plans[] = new self(
                        sprintf('%s/%s/%s', $order, self::short($first), self::short($second)),
                        [$order, $first, $second],
                    );
                }
            }
        }

        return $plans;
    }

    /** The identifier this plan gives to the `$asked`-th request of the setup (0, 1, 2). */
    public function answer(Offer $offer, int $asked): string
    {
        if ([] === $this->answers) {
            return CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
        }

        return $this->answers[$asked] ?? throw new \LogicException(sprintf(
            'The plan "%s" has no answer for request %d (`%s`).',
            $this->name,
            $asked,
            $offer->request->kind->value,
        ));
    }

    private static function short(string $actionId): string
    {
        return 'keep_hand' === $actionId ? 'keep' : 'mulligan';
    }
}
