<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;

/**
 * The guard of the opening hand of a playbook (cyberpunk E18/3.2, `document/playbook/README.md#main-garde`): the counts
 * that no kept hand could give, and every number written that is not the one computed again from these counts, the
 * plans and the plays. It reads hands the schema accepts.
 *
 * It has no deck list at hand: that `cards` is the main deck is held by the derivation, which reads it there.
 */
final class HandsGuard
{
    private const string PATH = '$.hands';

    /**
     * @param array<string, mixed> $playbook one that has `hands`
     * @param list<string>         $known    the campaigns of the library, by `id`
     *
     * @return iterable<string, string> what is wrong, by its path
     */
    public static function violations(array $playbook, array $known): iterable
    {
        $hands = $playbook['hands'];
        $copies = array_column($hands['cards'], 'copies', 'card');
        $sorted = $copies;
        ksort($sorted, \SORT_STRING);
        $legends = array_intersect_key($copies, array_flip($playbook['deck']['legends']));
        if ($sorted !== $copies || \count($copies) !== \count($hands['cards']) || [] !== $legends) {
            yield self::PATH.'.cards' => 'pas dans l\'ordre des octets, une carte deux fois, ou une Legend';

            return;
        }
        if (array_column($hands['matchups'], 'signature') !== array_column($playbook['matchups'], 'signature')) {
            yield self::PATH.'.matchups' => 'pas une ligne par signature jouée, dans leur ordre';

            return;
        }
        $draws = new DeckDraws($copies);
        $pools = PositionHands::pools($playbook['plays']);
        foreach (CampaignCombos::POSITIONS as $position) {
            if ($hands['functional'][$position] !== DeckHands::functional($draws, $playbook, $position)) {
                yield self::PATH.'.functional.'.$position => 'pas le premier pas du plan généraliste, ou pas sa chance';
            }
            $weighed = [];
            foreach ($hands['matchups'] as $rank => $row) {
                $path = \sprintf('%s.matchups[%d].%s', self::PATH, $rank, $position);
                $played = $playbook['matchups'][$rank][$position]['campaigns'];
                $plans = DeckHands::plans($playbook, $row['signature'], $position);
                yield from self::answer($row[$position], array_column($played, 'id'), $draws, $plans, $pools, $path);
                if ('weighed' === $row[$position]['answer']) {
                    yield from self::played($row[$position], $played, $path);
                    $weighed[] = $row[$position];
                }
            }
            $path = \sprintf('%s.generalist.%s', self::PATH, $position);
            $plans = DeckHands::plans($playbook, null, $position);
            yield from self::answer($hands['generalist'][$position], $known, $draws, $plans, $pools, $path);
            yield from self::added($hands['generalist'][$position], $weighed, $path);
        }
    }

    /**
     * @param array<string, mixed>        $answer
     * @param list<string>                $campaigns those it may cite, in their order
     * @param list<array<string, mixed>>  $plans     of the same position
     * @param array<string, list<string>> $pools     of the plays
     *
     * @return iterable<string, string>
     */
    private static function answer(
        array $answer,
        array $campaigns,
        DeckDraws $draws,
        array $plans,
        array $pools,
        string $path,
    ): iterable {
        if ('weighed' !== $answer['answer']) {
            return;
        }
        if (array_values(array_intersect($campaigns, $answer['campaigns'])) !== $answer['campaigns']) {
            yield $path.'.campaigns' => 'une campagne que cette position n\'a pas, ou pas dans leur ordre';
        }
        if (array_column($answer['cards'], 'card') !== array_keys($draws->copies)) {
            yield $path.'.cards' => 'pas une ligne par carte du main deck, dans leur ordre';

            return;
        }
        yield from self::cards($answer, $draws, $plans, $pools, $path);
        $weights = new HandWeights($draws, array_column($answer['cards'], 'weight', 'card'));
        if ($weights->redraw() !== $answer['redraw']) {
            yield $path.'.redraw' => 'pas celle que ses poids donnent';
        }
        if (PositionHands::ultimate($weights, $plans) !== $answer['ultimate']) {
            yield $path.'.ultimate' => 'pas une par plan, dans leur ordre, ou pas celles que ses poids donnent';
        }
    }

    /**
     * @param array<string, mixed>        $answer
     * @param list<array<string, mixed>>  $plans
     * @param array<string, list<string>> $pools
     *
     * @return iterable<string, string>
     */
    private static function cards(array $answer, DeckDraws $draws, array $plans, array $pools, string $path): iterable
    {
        $kept = $answer['kept'];
        if (!self::isCount($kept)) {
            yield $path.'.kept' => 'moins de parties que de mains, ou plus de victoires que de parties';
        }
        $facts = PositionHands::facts(array_keys($draws->copies), $plans, $pools);
        foreach ($answer['cards'] as $rank => $card) {
            $at = \sprintf('%s.cards[%d]', $path, $rank);
            $without = [
                'hands' => $kept['hands'] - $card['hands'],
                'games' => $kept['games'] - $card['games'],
                'wins' => $kept['wins'] - $card['wins'],
            ];
            if (!self::isCount($card) || !self::isCount($without)) {
                yield $at => 'des comptes que les mains gardées ne permettent pas, avec elle ou sans elle';

                continue;
            }
            if (PositionHands::weight($card, $kept) !== $card['weight']) {
                yield $at.'.weight' => 'pas celui que ses parties donnent';
            }
            if ($facts[$card['card']] !== ['plans' => $card['plans'], 'otherPlay' => $card['otherPlay']]) {
                yield $at.'.plans' => 'pas les plans dont elle est une pièce, ou pas `otherPlay`';
            }
        }
    }

    /**
     * Whether some hands may have these games and these wins: none has neither.
     *
     * @param array<string, mixed> $of
     */
    private static function isCount(array $of): bool
    {
        return 0 <= $of['wins'] && $of['wins'] <= $of['games'] && 0 <= $of['hands'] && $of['hands'] <= $of['games']
            && (0 === $of['hands']) === (0 === $of['games']);
    }

    /**
     * A kept hand is one of the games of its campaigns.
     *
     * @param array<string, mixed>       $answer
     * @param list<array<string, mixed>> $played the campaigns of the matchup
     *
     * @return iterable<string, string>
     */
    private static function played(array $answer, array $played, string $path): iterable
    {
        $cited = array_filter($played, static fn (array $of): bool => \in_array($of['id'], $answer['campaigns'], true));
        foreach (['games', 'wins'] as $count) {
            if ($answer['kept'][$count] > array_sum(array_column($cited, $count))) {
                yield $path.'.kept' => \sprintf('plus de `%s` que les campagnes qu\'elle cite', $count);
            }
        }
    }

    /**
     * All the opponents are the sum of the matchups, but for `hands`: the same one may have been dealt against several.
     *
     * @param array<string, mixed>       $generalist its answer
     * @param list<array<string, mixed>> $matchups   the answers that are weighed
     *
     * @return iterable<string, string>
     */
    private static function added(array $generalist, array $matchups, string $path): iterable
    {
        if (('weighed' === $generalist['answer']) !== ([] !== $matchups)) {
            yield $path => 'écrit quand une signature l\'est, et seulement alors';

            return;
        }
        if ([] === $matchups) {
            return;
        }
        if (!self::isSum($generalist['kept'], array_column($matchups, 'kept'))) {
            yield $path.'.kept' => 'pas la somme des signatures';
        }
        foreach ($generalist['cards'] as $rank => $card) {
            $of = array_map(static fn (array $answer): array => $answer['cards'][$rank] ?? [], $matchups);
            if (!\in_array([], $of, true) && !self::isSum($card, $of)) {
                yield \sprintf('%s.cards[%d]', $path, $rank) => 'pas la somme des signatures';
            }
        }
    }

    /**
     * @param array<string, mixed>       $all
     * @param list<array<string, mixed>> $of
     */
    private static function isSum(array $all, array $of): bool
    {
        $hands = array_column($of, 'hands');

        return array_sum(array_column($of, 'games')) === $all['games']
            && array_sum(array_column($of, 'wins')) === $all['wins']
            && max([0, ...$hands]) <= $all['hands'] && $all['hands'] <= array_sum($hands);
    }
}
