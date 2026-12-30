<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Core\Math\Hypergeometric;

/**
 * **The opening hand of a list, as its contract says it** (`document/playbook/README.md#main`): the reading the example is
 * held to. **A second computation, on purpose**: it adds up the splits of a draw where `Playbook/DeckDraws` counts the ways to
 * hold the cards, so that a fault of one is seen by the other. Nothing derives a weight before E18/3.2.
 *
 * @phpstan-type Row array<string, mixed>
 */
final class OpeningHands
{
    private const int HAND = 6;

    /** @param array<string, int> $copies the main deck, by card, in byte order */
    public function __construct(private readonly array $copies)
    {
    }

    /**
     * @param Row $card its games and wins in the kept hands
     * @param Row $kept all of them
     */
    public static function weight(array $card, array $kept): int|float|null
    {
        $without = $kept['games'] - $card['games'];
        if (0 === $card['games'] || 0 === $without) {
            return null;
        }

        return self::rounded(
            100 * ($card['wins'] / $card['games'] - ($kept['wins'] - $card['wins']) / $without),
            2,
        );
    }

    /** @param array<string, int|float|null> $weights by card */
    public function redraw(array $weights): int|float|null
    {
        if (\in_array(null, $weights, true)) {
            return null;
        }
        $sum = 0.0;
        foreach ($weights as $card => $weight) {
            $sum += $weight * $this->drawingAll([$card], array_sum($this->copies), self::HAND);
        }

        return self::rounded($sum, 2);
    }

    /**
     * @param Row                           $plan
     * @param array<string, int|float|null> $weights
     *
     * @return array{cards: list<string>|null, chance: int|float|null}
     */
    public function ultimate(array $plan, array $weights): array
    {
        $pieces = $this->pieces($plan);
        $unweighed = array_filter($pieces, static fn (string $card): bool => null === $weights[$card]);
        if (\count($pieces) > self::HAND && [] !== $unweighed) {
            return ['cards' => null, 'chance' => null];
        }
        usort($pieces, static fn (string $one, string $other): int
            => [-($weights[$one] ?? -\INF), $one] <=> [-($weights[$other] ?? -\INF), $other]);
        $cards = \array_slice($pieces, 0, self::HAND);

        return ['cards' => $cards, 'chance' => $this->opening($cards)];
    }

    /** @param list<string> $cards of the main deck: the chance that six drawn cards hold them all */
    public function opening(array $cards): int|float
    {
        return self::rounded($this->drawingAll($cards, array_sum($this->copies), self::HAND), 6);
    }

    /**
     * What the function gives for a hand and a board, before the first turn.
     *
     * @param Row       $asked      the hand, the board, its face-down Legends
     * @param list<Row> $plans
     * @param list<Row> $ultimate   the ultimate hand of each of these plans
     * @param Row       $weighed    the answer the weights come from
     * @param Row|null  $functional
     *
     * @return Row
     */
    public function answer(array $asked, array $plans, array $ultimate, array $weighed, ?array $functional): array
    {
        $weights = array_column($weighed['cards'], 'weight', 'card');
        $hand = array_values(array_unique($asked['hand']));
        $held = array_values([...$hand, ...$asked['board']]);
        $own = array_map(static fn (string $card): int|float|null => $weights[$card], $hand);
        $value = \in_array(null, $own, true) ? null : self::rounded(array_sum($own), 2);
        $redraw = $weighed['redraw'];

        return [
            'decision' => null === $value || null === $redraw ? 'unmeasured' : ($value >= $redraw ? 'keep' : 'mulligan'),
            'value' => $value,
            'redraw' => $redraw,
            'unweighed' => array_keys($weights, null, true),
            'functional' => null === $functional ? null : [] === array_diff($functional['pool'], $held),
            'opened' => $this->opened($asked, $plans, $ultimate, $held),
            'beliefs' => array_values(array_filter(
                $this->beliefs($asked, $plans, $held),
                static fn (array $belief): bool => $belief['chance'] > 0,
            )),
        ];
    }

    /**
     * @param Row          $asked
     * @param list<Row>    $plans
     * @param list<string> $held
     *
     * @return list<Row> one by first step some card is missing from and some card is held of, whatever its chance
     */
    public function beliefs(array $asked, array $plans, array $held): array
    {
        $beliefs = [];
        foreach ($plans as $rank => $plan) {
            $pool = $plan['steps'][0]['pool'];
            $missing = array_values(array_diff($pool, $held));
            if ([] === $missing || \count($missing) === \count($pool)) {
                continue;
            }
            $name = JourneysOfGames::name($plan['steps'][0]);
            $beliefs[$name] ??= [
                'pool' => $pool,
                'plans' => [],
                'faceDown' => array_values(array_intersect($asked['faceDown'], $pool)),
                'missing' => $missing,
            ];
            $beliefs[$name]['plans'][] = $rank;
            if (1 === \count($plan['steps'])) {
                $turn = self::turn($plan, 0);
                $beliefs[$name] += ['turn' => $turn, 'chance' => $this->drawnBy($missing, $turn)];
            }
        }

        return array_values($beliefs);
    }

    /**
     * @param Row          $asked
     * @param list<Row>    $plans
     * @param list<Row>    $ultimate
     * @param list<string> $held
     *
     * @return list<Row>
     */
    private function opened(array $asked, array $plans, array $ultimate, array $held): array
    {
        $opened = [];
        foreach ($plans as $rank => $plan) {
            if ([] !== array_diff($plan['steps'][0]['pool'], $held)) {
                continue;
            }
            $missing = [];
            foreach ($plan['steps'] as $place => $step) {
                foreach (array_diff($step['pool'], $held, array_column($missing, 'card')) as $card) {
                    $turn = self::turn($plan, $place);
                    $missing[] = ['card' => $card, 'turn' => $turn, 'chance' => $this->drawnBy([$card], $turn)];
                }
            }
            $cards = $ultimate[$rank]['cards'];
            $opened[] = [
                'plan' => $rank,
                'ultimate' => null === $cards ? null : [] === array_diff($cards, $asked['hand']),
                'faceDown' => array_values(array_intersect(
                    $asked['faceDown'],
                    array_merge(...array_column($plan['steps'], 'pool')),
                )),
                'missing' => $missing,
            ];
        }

        return $opened;
    }

    /**
     * @param Row $plan
     *
     * @return list<string> the cards of its pools that are of the main deck
     */
    private function pieces(array $plan): array
    {
        return array_values(array_intersect(
            array_keys($this->copies),
            array_merge(...array_column($plan['steps'], 'pool')),
        ));
    }

    /** @param Row $plan its average turn, the last whole one */
    private static function turn(array $plan, int $place): int
    {
        return intdiv($plan['steps'][$place]['startTurn']['total'], $plan['games']);
    }

    /** @param list<string> $cards none of which is in the hand: a card a turn, of the deck left by six cards */
    private function drawnBy(array $cards, int $turn): int|float
    {
        return self::rounded($this->drawingAll($cards, array_sum($this->copies) - self::HAND, $turn), 6);
    }

    /** @param list<string> $cards the chance to draw one copy of each at least, by the splits of the draw */
    private function drawingAll(array $cards, int $population, int $drawn): float
    {
        $groups = array_map(fn (string $card): int => $this->copies[$card], $cards);
        $chance = 0.0;
        foreach ((new Hypergeometric())->multivariateOutcomes([...$groups, $population - array_sum($groups)], $drawn) as $split) {
            if (!\in_array(0, \array_slice($split['counts'], 0, \count($cards)), true)) {
                $chance += $split['probability'];
            }
        }

        return $chance;
    }

    /** Written as JSON reads it back: a whole number has no decimal part. */
    private static function rounded(float|int $number, int $decimals): int|float
    {
        $rounded = round($number, $decimals);

        return $rounded === floor($rounded) ? (int) $rounded : $rounded;
    }
}
