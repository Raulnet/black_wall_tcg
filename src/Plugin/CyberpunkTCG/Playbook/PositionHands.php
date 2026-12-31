<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

/**
 * The opening hands of ONE position, against a signature or against all of them (cyberpunk E18/3.2,
 * `document/playbook/README.md#main-derivee`): the kept hands of the campaigns added card by card, the weight of each,
 * its facts, then what {@see HandWeights} computes from these weights.
 *
 * **A hand is counted once, its games every time**: a seed deals the same six cards against every opponent, so `hands`
 * is not a sum over them.
 *
 * @phpstan-type Kept array{hands: int, games: int, wins: int}
 */
final class PositionHands
{
    private const array NONE = ['hands' => [], 'games' => 0, 'wins' => 0];

    /**
     * @param list<DeckMatchup>          $campaigns those that kept a hand, by campaign, then by signature
     * @param DeckDraws                  $draws     of the list
     * @param list<array<string, mixed>> $plans     those of the same position, in their order
     * @param array<string, list<string>> $pools    {@see pools()}
     *
     * @return array<string, mixed> the answer of the position
     */
    public static function of(array $campaigns, DeckDraws $draws, array $plans, array $pools): array
    {
        if ([] === $campaigns) {
            return PlayWeight::UNWRITTEN;
        }
        $kept = self::NONE;
        $with = array_fill_keys(array_keys($draws->copies), self::NONE);
        foreach ($campaigns as $of) {
            foreach ($of->kept ?? [] as $row) {
                self::add($kept, $row);
                foreach (array_unique($row['hand']) as $card) {
                    if (!isset($with[$card])) {
                        throw new \InvalidArgumentException(\sprintf(
                            'La campagne `%s` a gardé une main avec `%s`, que le main deck de `%s` n\'a pas.',
                            $of->campaign,
                            $card,
                            $of->deck,
                        ));
                    }
                    self::add($with[$card], $row);
                }
            }
        }
        $kept = self::counted($kept);
        $facts = self::facts(array_keys($with), $plans, $pools);
        $cards = [];
        foreach ($with as $card => $sum) {
            $sum = self::counted($sum);
            $cards[] = ['card' => $card] + $sum + ['weight' => self::weight($sum, $kept)] + $facts[$card];
        }
        $weights = new HandWeights($draws, array_column($cards, 'weight', 'card'));

        return [
            'answer' => 'weighed',
            'campaigns' => array_values(array_unique(PlayWeight::ids($campaigns))),
            'kept' => $kept,
            'redraw' => $weights->redraw(),
            'cards' => $cards,
            'ultimate' => self::ultimate($weights, $plans),
        ];
    }

    /**
     * What the presence of a card changes to the win rate, in points: `document/playbook/README.md#main-poids`.
     *
     * @param array<string, mixed> $card its games and its wins in the kept hands
     * @param array<string, mixed> $kept all of them
     *
     * @return int|float|null `null` when every kept hand held it, or none: nothing to compare
     */
    public static function weight(array $card, array $kept): int|float|null
    {
        $without = $kept['games'] - $card['games'];
        if (0 === $card['games'] || 0 === $without) {
            return null;
        }

        return DeckDraws::written(
            100 * ($card['wins'] / $card['games'] - ($kept['wins'] - $card['wins']) / $without),
            DeckDraws::VALUE,
        );
    }

    /**
     * @param list<string>                $cards of the main deck
     * @param list<array<string, mixed>>  $plans
     * @param array<string, list<string>> $pools
     *
     * @return array<string, array{plans: list<int>, otherPlay: bool}> by card
     */
    public static function facts(array $cards, array $plans, array $pools): array
    {
        $steps = $of = $other = [];
        foreach ($plans as $rank => $plan) {
            foreach ($plan['steps'] as ['pool' => $pool]) {
                $steps[implode(' ', $pool)] = true;
            }
            foreach (array_intersect($cards, array_merge(...array_column($plan['steps'], 'pool'))) as $card) {
                $of[$card][] = $rank;
            }
        }
        foreach (array_diff_key($pools, $steps) as $pool) {
            foreach (array_intersect($cards, $pool) as $card) {
                $other[$card] = true;
            }
        }

        $facts = [];
        foreach ($cards as $card) {
            $facts[$card] = ['plans' => $of[$card] ?? [], 'otherPlay' => isset($other[$card])];
        }

        return $facts;
    }

    /**
     * @param list<array<string, mixed>> $plays those of the playbook
     *
     * @return array<string, list<string>> their pools, once each, by their cards
     */
    public static function pools(array $plays): array
    {
        $pools = [];
        foreach ($plays as $play) {
            $pool = PlayIndex::pool($play['cards']);
            $pools[implode(' ', $pool)] = $pool;
        }

        return $pools;
    }

    /**
     * @param list<array<string, mixed>> $plans
     *
     * @return list<array{plan: int, cards: list<string>|null, chance: int|float|null}> one by plan, in their order
     */
    public static function ultimate(HandWeights $weights, array $plans): array
    {
        $ultimate = [];
        foreach ($plans as $rank => $plan) {
            $ultimate[] = ['plan' => $rank] + $weights->ultimate($plan);
        }

        return $ultimate;
    }

    /**
     * @param array{hands: array<string, true>, games: int, wins: int} $sum
     * @param array{hand: list<string>, games: int, wins: int}         $row
     */
    private static function add(array &$sum, array $row): void
    {
        $sum['hands'][implode(' ', $row['hand'])] = true;
        $sum['games'] += $row['games'];
        $sum['wins'] += $row['wins'];
    }

    /**
     * @param array{hands: array<string, true>, games: int, wins: int} $sum
     *
     * @return Kept
     */
    private static function counted(array $sum): array
    {
        return ['hands' => \count($sum['hands'])] + $sum;
    }
}
