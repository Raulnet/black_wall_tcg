<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * The Leader conditions of a deck — one-piece E3/2.8, `leader_conditions`, documented in
 * `document/deck-analyse/kpi-leader-conditions.md`.
 *
 * Every effect of the cards the compiler reads whole, the Leader's included, in their text and `[Déclenchement]`
 * (the effects themselves, not an index family: a condition may sit on any effect). A **condition site** is the
 * `condition` of an effect or of one of its instructions (options of a choice included); a site whose tree holds a
 * Leader leaf is read by {@see OnePieceLeaderConditions} against the deck's Leader. Published: the share of effects
 * with at least one such site (distinct, and weighted by copies), each site with its leaves and verdict, the sites
 * that can NEVER hold with this Leader (8.3.3), and the unread forms counted by name.
 */
final class OnePieceLeaderConditionKpi
{
    public const ID = 'leader_conditions';

    /** @return array<string, mixed> */
    public function payload(
        OnePieceCompiledDeck $deck,
        OnePiecePopulation $population,
        OnePieceLeaderConditions $leader,
    ): array {
        if (!$deck->isMeasured()) {
            return $deck->notMeasuredPayload();
        }
        $tally = ['effects' => 0, 'conditioned' => 0, 'copies' => 0, 'conditioned_copies' => 0];
        $sites = [];
        foreach ($deck->artifacts as $number => $artifact) {
            $copies = $number === $leader->number ? 1 : ($population->card((string) $number)->copies ?? 0);
            foreach (['text', 'trigger'] as $section) {
                foreach (array_filter((array) ($artifact[$section] ?? []), 'is_array') as $effect) {
                    $found = $this->sites((string) $number, $copies, $effect, $leader);
                    $tally['effects'] += 1;
                    $tally['copies'] += $copies;
                    $tally['conditioned'] += [] === $found ? 0 : 1;
                    $tally['conditioned_copies'] += [] === $found ? 0 : $copies;
                    array_push($sites, ...$found);
                }
            }
        }

        return $this->assemble($deck, $leader, $tally, $sites);
    }

    /**
     * @param array<string, int>              $tally
     * @param list<array<string, mixed>>      $sites
     *
     * @return array<string, mixed>
     */
    private function assemble(
        OnePieceCompiledDeck $deck,
        OnePieceLeaderConditions $leader,
        array $tally,
        array $sites,
    ): array {
        $byVerdict = array_fill_keys([OnePieceLeaderConditions::MET, OnePieceLeaderConditions::NEVER,
            OnePieceLeaderConditions::OTHER_BRANCH, OnePieceLeaderConditions::UNREAD], 0);
        $unreadForms = [];
        $never = [];
        foreach ($sites as $site) {
            ++$byVerdict[$site['verdict']];
            foreach ($site['leaves'] as $leaf) {
                if (OnePieceLeaderConditions::UNREAD === $leaf['verdict']) {
                    $unreadForms[$leaf['form']] = ($unreadForms[$leaf['form']] ?? 0) + 1;
                }
            }
            if (OnePieceLeaderConditions::NEVER === $site['verdict']) {
                $never[] = ['effect' => $site['effect'], 'number' => $site['number'], 'site' => $site['site']];
            }
        }
        ksort($unreadForms, \SORT_STRING);
        ksort($byVerdict, \SORT_STRING);

        return [
            'by_verdict' => $byVerdict,
            'effect_copies' => self::share($tally['copies'], $tally['conditioned_copies']),
            'effects' => self::share($tally['effects'], $tally['conditioned']),
            'leader' => ['attributes' => $leader->attributes, 'colors' => $leader->colors, 'name' => $leader->name,
                'number' => $leader->number, 'types' => $leader->types],
            'never' => $never,
            'sites' => $sites,
            'status' => 'measured',
            'unread' => $deck->unreadList(),
            'unread_forms' => $unreadForms,
        ];
    }

    /** @return array{share: float|null, total: int, with_leader_condition: int} */
    private static function share(int $total, int $with): array
    {
        return ['share' => $total > 0 ? $with / $total : null, 'total' => $total, 'with_leader_condition' => $with];
    }

    /**
     * The condition sites of one effect that hold a Leader leaf.
     *
     * @param array<string, mixed> $effect
     *
     * @return list<array<string, mixed>>
     */
    private function sites(string $number, int $copies, array $effect, OnePieceLeaderConditions $leader): array
    {
        $trees = [(string) ($effect['id'] ?? '') => $effect['condition'] ?? null];
        foreach (self::instructions((array) ($effect['instructions'] ?? [])) as $instruction) {
            $trees[(string) ($instruction['id'] ?? '')] = $instruction['condition'] ?? null;
        }
        $sites = [];
        foreach ($trees as $site => $tree) {
            $verdict = $leader->verdict(\is_array($tree) ? $tree : null);
            if (null === $verdict) {
                continue;
            }
            $sites[] = [
                'copies' => $copies,
                'effect' => (string) ($effect['id'] ?? ''),
                'leaves' => array_map(
                    static fn (array $leaf): array => $leader->read($leaf),
                    OnePieceLeaderConditions::leaves((array) $tree),
                ),
                'number' => $number,
                'site' => (string) $site,
                'verdict' => $verdict,
            ];
        }

        return $sites;
    }

    /**
     * @param array<mixed> $instructions
     *
     * @return list<array<string, mixed>>
     */
    private static function instructions(array $instructions): array
    {
        $all = [];
        foreach (array_filter($instructions, 'is_array') as $instruction) {
            $all[] = $instruction;
            foreach ((array) ($instruction['choices'] ?? []) as $option) {
                array_push($all, ...self::instructions((array) $option));
            }
        }

        return $all;
    }
}
