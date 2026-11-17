<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\DonOrigin;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;

/**
 * 8.3.1.6, 10.2.10.1 — the ways to pay what is still owed of a `DON!! −X` in ONE answer, by ORIGIN (`DonOrigin`).
 *
 * <a id="une-reponse-par-repartition"></a>
 * **The player chooses which DON!! go back** — from the cost area, active or rested, or given to the Leader or a
 * Character — and that choice changes the game: a given one takes its power with it (6.5.5.2), an active one leaves
 * fewer to pay with. The mechanics does not choose for them (ADR 0065), so `pay_cost` is offered once per DISTRIBUTION
 * of the DON!! still owed over the origins — two DON!! of one origin are interchangeable (3.9.2), two of different
 * origins are not. Each answer designates, for each origin, its first DON!! in identity order. A distribution is left
 * out when it would leave fewer active DON!! than the cost still has to rest (8.3.1.5).
 *
 * `returnable()` lists the DON!! a `return_don` gesture may take: on the field, not yet engaged.
 */
#[Draft]
final class ReturnChoices
{
    /** @return list<list<string>> each distribution, as the DON!! it returns, sorted by identity */
    public static function of(LiveGame $game): array
    {
        $buffer = $game->buffer;

        return self::distributions(
            self::returnable($game),
            $buffer->dueReturn - count($buffer->returning),
            $buffer->dueRest - count($buffer->resting),
        );
    }

    /**
     * Every way to return `$owed` of these DON!!, by origin — each as the first DON!! of each origin it takes, sorted
     * by identity —, leaving at least `$restOwed` active ones. Also the choice of a replacement « return 1 DON!! card
     * from your field to your DON!! deck » (8.1.3.4, `Resolve/KoReplacements`), which rests none.
     *
     * @param list<DonCard> $dons
     *
     * @return list<list<string>>
     */
    public static function distributions(array $dons, int $owed, int $restOwed = 0): array
    {
        $groups = [];
        foreach ($dons as $don) {
            $groups[DonOrigin::of($don)->value][] = $don->id;
        }
        ksort($groups, SORT_STRING);
        $active = count($groups['cost:active'] ?? []);
        $choices = [];
        foreach (self::splits(array_values($groups), $owed) as $split) {
            $taken = [];
            foreach (array_values($groups) as $index => $ids) {
                array_push($taken, ...array_slice($ids, 0, $split[$index]));
            }
            if ($active - count(array_intersect($taken, $groups['cost:active'] ?? [])) >= $restOwed) {
                sort($taken, SORT_STRING);
                $choices[] = $taken;
            }
        }

        return $choices;
    }

    /** @return list<DonCard> the paying seat's DON!! on the field that no gesture has engaged, in identity order */
    public static function returnable(LiveGame $game): array
    {
        $buffer = $game->buffer;
        $seat = ($buffer->for ?? throw new \LogicException('No payment is in progress.'))->seat;
        $engaged = [...$buffer->resting, ...$buffer->returning];

        return array_values(array_filter(
            $game->state->seat($seat)->dons,
            static fn (DonCard $don): bool => DonState::Deck !== $don->state && !in_array($don->id, $engaged, true),
        ));
    }

    /**
     * @param list<list<string>> $groups
     *
     * @return list<list<int>> every way to take `$owed` from the groups, at most a group's size from each
     */
    private static function splits(array $groups, int $owed): array
    {
        if ([] === $groups) {
            return 0 === $owed ? [[]] : [];
        }
        $first = array_shift($groups);
        $splits = [];
        for ($take = 0; $take <= min($owed, count($first)); ++$take) {
            foreach (self::splits($groups, $owed - $take) as $rest) {
                $splits[] = [$take, ...$rest];
            }
        }

        return $splits;
    }
}
