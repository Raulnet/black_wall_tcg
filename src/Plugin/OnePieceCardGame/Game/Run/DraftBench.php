<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Fact\FactLog;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\StatePolicy;

/**
 * The measurement of the Draft (fiche 5.1), on games `DraftGame` has played: what the traces and the report of the
 * skipped effects do not aggregate.
 *
 * - **how games end**, their turns, facts and answers (min, mean, median, max), by pair;
 * - **the replay**: the log REPLAYED by `Referee::replay()` gives the state the game stopped on, byte for byte, the
 *   counter of the policies aside (`State/StatePolicy#hors-du-rejeu`: a replay asks no policy); and the log applied
 *   fact after fact from its advanced origin, `GameStateInvariants` read after EACH fact;
 * - **the sizes**: the origin, the final state, the largest state after a fact, the log and one fact, in bytes of
 *   compact JSON;
 * - **what the payment buffer keeps out of the log** (ADR 0224): the facts that paid in DON!!, the DON!! they rested and
 *   returned — each of which a log of DON!! moves would have recorded as a fact —, the answers that recorded no fact,
 *   and the `give_don` facts against the DON!! they gave (E5-4);
 * - **the size of the offers**, by request kind and by action kind (`OfferSizes`);
 * - **the windows**: the effects opened, executed, skipped and not activated.
 *
 * No duration: two runs give the same bytes; the command shows the throughput beside it.
 */
#[Draft]
final readonly class DraftBench
{
    public function __construct(private Referee $referee)
    {
    }

    /**
     * @param list<array{decks: array{0: string, 1: string}, seed: int, result: DraftResult}> $games
     *
     * @return array<string, mixed>
     */
    public function measure(array $games): array
    {
        $rows = array_map($this->game(...), $games);
        $offers = array_reduce(
            $games,
            static fn (OfferSizes $sizes, array $game): OfferSizes => $sizes->with($game['result']->tally->offers),
            new OfferSizes(),
        );

        return [
            'games' => count($rows),
            'ends' => self::counted(array_column($rows, 'end')),
            'turns' => self::stats(array_column($rows, 'turns')),
            'facts' => self::stats(array_column($rows, 'facts')),
            'answers' => self::stats(array_column($rows, 'answers')),
            'pairs' => self::pairs($rows),
            'replay' => [
                'identical' => count(array_filter(array_column($rows, 'identical'))),
                'factsChecked' => array_sum(array_column($rows, 'checked')),
                'violations' => array_merge(...array_column($rows, 'violations')),
            ],
            'bytes' => self::bytes($rows),
            'buffer' => self::summed($rows, ['facts', 'bufferAnswers', 'paidFacts', 'paidRested', 'paidReturned',
                'giveDonFacts', 'donsGiven']),
            'offers' => ['requests' => $offers->requests, 'actions' => $offers->actions, 'idle' => $offers->idle,
                'verified' => $offers->verified],
            'windows' => self::windows(array_column($rows, 'windows')),
            'events' => self::summedEvents(array_column($rows, 'events')),
        ];
    }

    /**
     * @param array{decks: array{0: string, 1: string}, seed: int, result: DraftResult} $game
     *
     * @return array<string, mixed>
     */
    private function game(array $game): array
    {
        $result = $game['result'];
        $log = $result->game->log;
        $end = $result->end;
        $byKind = array_count_values(array_map(static fn ($fact): string => $fact->kind->value, $log->facts));
        $effects = EffectCounts::of($result->tally->effects);

        return [
            'pair' => $game['decks'][0] . ' — ' . $game['decks'][1],
            'end' => $end->kind->value . (null === $end->cause ? '' : ':' . $end->cause),
            'turns' => $result->turnsPlayed(),
            'facts' => $log->count(),
            'answers' => $result->tally->answers,
            'bufferAnswers' => $result->tally->bufferAnswers,
            'giveDonFacts' => $byKind[FactKind::GiveDon->value] ?? 0,
            'donsGiven' => array_sum(array_map(
                static fn ($fact): int => FactKind::GiveDon === $fact->kind ? (int) $fact->count : 0,
                $log->facts,
            )),
            'windows' => $effects['byWindow'],
            'events' => EffectCounts::events($result->tally->effects),
            'originBytes' => self::size($log->origin->toArray()),
            'finalBytes' => self::size($result->game->state->toArray()),
            'logBytes' => self::size($log->toArray()),
            ...self::payments($log),
            ...$this->replayed($log, $result->game->state, $game['seed']),
        ];
    }

    /**
     * The log replayed by the referee, against the state the game stopped on; then applied fact after fact from its
     * advanced origin, the invariants read after each.
     *
     * @return array{identical: bool, checked: int, violations: list<string>, maxStateBytes: int, factBytes: list<int>}
     */
    private function replayed(FactLog $log, GameState $final, int $seed): array
    {
        $identical = json_encode(StatePolicy::engine($this->referee->replay($log)))
            === json_encode(StatePolicy::engine($final));
        $state = $this->referee->start($log->origin)->state;
        $rules = $this->referee->rules();
        $violations = [];
        $largest = self::size($state->toArray());
        $factBytes = [];
        foreach ($log->facts as $position => $fact) {
            $state = $rules->apply($state, $fact);
            $largest = max($largest, self::size($state->toArray()));
            $factBytes[] = self::size($fact->toArray());
            foreach (GameStateInvariants::violations($state) as $violation) {
                $violations[] = sprintf('graine %d, fait %d : %s', $seed, $position, $violation);
            }
        }

        return ['identical' => $identical, 'checked' => count($log->facts), 'violations' => $violations,
            'maxStateBytes' => $largest, 'factBytes' => $factBytes];
    }

    /** @return array{paidFacts: int, paidRested: int, paidReturned: int} the facts that paid in DON!!, and how many */
    private static function payments(FactLog $log): array
    {
        $paid = ['paidFacts' => 0, 'paidRested' => 0, 'paidReturned' => 0];
        foreach ($log->facts as $fact) {
            if ($fact->payment->rested + count($fact->payment->returned) > 0) {
                ++$paid['paidFacts'];
                $paid['paidRested'] += $fact->payment->rested;
                $paid['paidReturned'] += count($fact->payment->returned);
            }
        }

        return $paid;
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array<string, mixed>
     */
    private static function bytes(array $rows): array
    {
        return [
            'origin' => self::stats(array_column($rows, 'originBytes')),
            'finalState' => self::stats(array_column($rows, 'finalBytes')),
            'largestState' => self::stats(array_column($rows, 'maxStateBytes')),
            'log' => self::stats(array_column($rows, 'logBytes')),
            'fact' => self::stats(array_values(array_merge(...array_column($rows, 'factBytes')))),
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array<string, array<string, mixed>>
     */
    private static function pairs(array $rows): array
    {
        $pairs = [];
        foreach (array_unique(array_column($rows, 'pair')) as $pair) {
            $of = array_values(array_filter($rows, static fn (array $row): bool => $row['pair'] === $pair));
            $pairs[$pair] = ['games' => count($of), 'ends' => self::counted(array_column($of, 'end')),
                'turns' => self::stats(array_column($of, 'turns')), 'facts' => self::stats(array_column($of, 'facts'))];
        }

        return $pairs;
    }

    /**
     * @param list<array<string, array<string, int>>> $games by game, by window, by issue
     *
     * @return array<string, array<string, int>>
     */
    private static function windows(array $games): array
    {
        $windows = [];
        foreach ($games as $byWindow) {
            foreach ($byWindow as $window => $issues) {
                foreach ($issues as $issue => $count) {
                    $windows[$window][$issue] = ($windows[$window][$issue] ?? 0) + $count;
                }
            }
        }
        uasort($windows, static fn (array $a, array $b): int => $b['opened'] <=> $a['opened']);

        return $windows;
    }

    /**
     * @param list<array<string, array<string, int>>> $games by game, by Event effect and window, by issue
     *
     * @return array<string, array<string, int>> summed, sorted by key
     */
    private static function summedEvents(array $games): array
    {
        $events = [];
        foreach ($games as $byEvent) {
            foreach ($byEvent as $key => $issues) {
                foreach ($issues as $issue => $count) {
                    $events[$key][$issue] = ($events[$key][$issue] ?? 0) + $count;
                }
            }
        }
        ksort($events, SORT_STRING);

        return $events;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param list<string>               $keys
     *
     * @return array<string, int>
     */
    private static function summed(array $rows, array $keys): array
    {
        $sums = array_map(static fn (string $key): int => (int) array_sum(array_column($rows, $key)), $keys);

        return array_combine($keys, $sums);
    }

    /**
     * @param list<string> $values
     *
     * @return array<string, int>
     */
    private static function counted(array $values): array
    {
        $counted = array_count_values($values);
        ksort($counted, SORT_STRING);

        return $counted;
    }

    /**
     * @param list<int> $values
     *
     * @return array{min: int, mean: float, median: int, max: int}
     */
    private static function stats(array $values): array
    {
        sort($values);
        $count = max(1, count($values));

        return ['min' => $values[0] ?? 0, 'mean' => round(array_sum($values) / $count, 1),
            'median' => $values[intdiv(count($values), 2)] ?? 0, 'max' => $values[count($values) - 1] ?? 0];
    }

    /** @param array<mixed> $data */
    private static function size(array $data): int
    {
        return strlen(json_encode($data, JSON_THROW_ON_ERROR));
    }
}
