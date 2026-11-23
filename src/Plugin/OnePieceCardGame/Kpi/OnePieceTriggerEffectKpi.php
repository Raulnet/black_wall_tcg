<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

use App\Core\Math\Hypergeometric;

/**
 * What the `[Déclenchement]` of a deck do — one-piece E3/2.9, `effect_triggers`, documented in
 * `document/deck-analyse/kpi-triggers.md#effect-triggers`, beside `life_triggers`, which it does not modify.
 *
 * Every effect of the `trigger` section of a card read whole is one trigger. Its GENRE is that of its first useful
 * instruction, in a closed list read from the index and the artifact: `play` (verb `play`), `draw` (family
 * `card_draw`), `search` (family `deck_search`), `removal` (families `removal`, `resting`, an opponent's Character
 * as `effect_removal` counts it), `don_gain` (family `don_gain`), `life` (a card added to your Life), `power`
 * (family `power_gain`), `protection` (family `protection`); « activate this card's [X] effect » takes the genre of
 * that effect (`via: activate`). A trigger none of whose instructions has a genre is `other`.
 *
 * The copies are counted by distinct card in three groups: `all`, `possible` (no condition that can never hold with
 * this Leader) and `unconditional`. When the Leader takes a damage, the top card of the Life is added to the hand,
 * and a `[Déclenchement]` may be activated instead (7.1.4.1.1.2, 10.1.5.1): with `t` the copies of a genre, `N` the
 * deck and `V` the Life, one damage reveals that genre with probability `t / N`, and the Life holds at least one with
 * probability `1 − C(N − t, V) / C(N, V)` (5.2.1.7, 2.9.2) — the draw of `life_triggers`, by genre.
 */
final class OnePieceTriggerEffectKpi
{
    public const ID = 'effect_triggers';
    public const GENRES = ['don_gain', 'draw', 'life', 'other', 'play', 'power', 'protection', 'removal', 'search'];

    /** The index families and the genre each one gives. */
    private const FAMILIES = ['card_draw' => 'draw', 'deck_search' => 'search', 'removal' => 'removal',
        'resting' => 'removal', 'don_gain' => 'don_gain', 'power_gain' => 'power', 'protection' => 'protection'];

    public function __construct(
        private readonly OnePieceEffectRows $rows,
        private readonly Hypergeometric $hypergeometric,
    ) {
    }

    /** @return array<string, mixed> */
    public function payload(
        OnePieceCompiledDeck $deck,
        OnePiecePopulation $population,
        OnePieceLeaderConditions $leader,
    ): array {
        if (!$deck->isMeasured()) {
            return $deck->notMeasuredPayload();
        }
        $families = $this->families($deck);
        $triggers = [];
        foreach ($deck->artifacts as $number => $artifact) {
            foreach (array_filter((array) ($artifact['trigger'] ?? []), 'is_array') as $effect) {
                $triggers[] = $this->trigger((string) $number, $artifact, $effect, $families, $population, $leader);
            }
        }
        $main = array_values(array_filter($triggers, static fn (array $t): bool => !$t['leader']));
        $life = min($population->life, $population->size());

        return [
            'by_genre' => $this->byGenre($main, $population->size(), $life),
            'copies' => self::copies($main),
            'life' => $life,
            'population' => $population->size(),
            'status' => 'measured',
            'trigger_copies' => array_sum(array_map(
                static fn (OnePiecePopulationCard $c): int => $c->hasTrigger ? $c->copies : 0,
                $population->cards,
            )),
            'triggers' => array_map(static function (array $t): array {
                unset($t['leader']);

                return $t;
            }, $main),
            'unread' => $deck->unreadList(),
        ];
    }

    /**
     * The copies of distinct cards in the three groups.
     *
     * @param list<array<string, mixed>> $triggers
     *
     * @return array<string, int>
     */
    private static function copies(array $triggers): array
    {
        $copies = array_fill_keys(OnePieceEffectRows::GROUPS, 0);
        foreach (OnePieceEffectRows::GROUPS as $group) {
            $seen = [];
            foreach ($triggers as $t) {
                $in = match ($group) {
                    'possible' => !$t['never'],
                    'unconditional' => !$t['conditional'],
                    default => true,
                };
                if ($in && !isset($seen[$t['number']])) {
                    $seen[$t['number']] = true;
                    $copies[$group] += $t['copies'];
                }
            }
        }

        return $copies;
    }

    /**
     * @param list<array<string, mixed>> $triggers
     *
     * @return array<string, array<string, mixed>>
     */
    private function byGenre(array $triggers, int $size, int $life): array
    {
        $byGenre = [];
        foreach (self::GENRES as $genre) {
            $copies = self::copies(array_values(array_filter(
                $triggers,
                static fn (array $t): bool => $t['genre'] === $genre,
            )));
            $draw = fn (int $k): array => [
                'in_life' => $this->hypergeometric->atLeastOne($size, $k, $life),
                'per_damage' => $size > 0 ? $k / $size : 0.0,
            ];
            $byGenre[$genre] = ['copies' => $copies, 'possible' => $draw($copies['possible']),
                'unconditional' => $draw($copies['unconditional'])];
        }

        return $byGenre;
    }

    /**
     * One trigger: its genre, the node that gives it, the genres of all its instructions, its groups.
     *
     * @param array<string, mixed>                $artifact
     * @param array<string, mixed>                $effect
     * @param array<string, list<string>>         $families card|effect|node => families
     *
     * @return array<string, mixed>
     */
    private function trigger(
        string $number,
        array $artifact,
        array $effect,
        array $families,
        OnePiecePopulation $population,
        OnePieceLeaderConditions $leader,
    ): array {
        [$genre, $node, $via, $genres, $read] = $this->genre(
            $number,
            $artifact,
            $effect,
            $families,
            $population,
            $leader,
        );
        $first = OnePieceEffectNodes::flatten((array) ($effect['instructions'] ?? []))[0] ?? ['id' => ''];
        $row = $this->rows->row($population, $leader, 'trigger', $number, ['section' => 'trigger',
            'effect' => $read], $node ?? $first);
        $conditional = $row->conditional || ($read !== $effect && $this->rows->row(
            $population,
            $leader,
            'trigger',
            $number,
            ['section' => 'trigger', 'effect' => $effect],
            $first,
        )->conditional);
        $entry = [
            'conditional' => $conditional,
            'copies' => $row->copies,
            'effect' => (string) ($effect['id'] ?? ''),
            'genre' => $genre,
            'genres' => $genres,
            'leader' => $row->leader,
            'never' => $row->never,
            'node' => null === $node ? null : (string) ($node['id'] ?? ''),
            'number' => $number,
            'via' => $via,
        ];

        return $entry;
    }

    /**
     * @param array<string, mixed>        $artifact
     * @param array<string, mixed>        $effect
     * @param array<string, list<string>> $families
     *
     * The genre, the node that gives it, `via`, every genre met, and the effect that node belongs to (the activated
     * effect for « activate this card's [X] effect »).
     *
     * @return array{string, array<string, mixed>|null, string|null, list<string>, array<string, mixed>}
     */
    private function genre(
        string $number,
        array $artifact,
        array $effect,
        array $families,
        OnePiecePopulation $population,
        OnePieceLeaderConditions $leader,
    ): array {
        $found = null;
        $genres = [];
        foreach (OnePieceEffectNodes::flatten((array) ($effect['instructions'] ?? [])) as $node) {
            [$genre, $via, $inner] = $this->nodeGenre(
                $number,
                $artifact,
                $effect,
                $node,
                $families,
                $population,
                $leader,
            );
            if (null === $genre) {
                continue;
            }
            $genres[] = $genre;
            $found ??= null === $inner ? [$genre, $node, $via, $effect] : [$genre, $inner[1], $via, $inner[0]];
        }
        $genres = array_values(array_unique($genres));

        return null === $found ? ['other', null, null, $genres, $effect]
            : [$found[0], $found[1], $found[2], $genres, $found[3]];
    }

    /**
     * @param array<string, mixed>        $artifact
     * @param array<string, mixed>        $effect
     * @param array<string, mixed>        $node
     * @param array<string, list<string>> $families
     *
     * @return array{string|null, string|null, array{array<string, mixed>, array<string, mixed>|null}|null}
     */
    private function nodeGenre(
        string $number,
        array $artifact,
        array $effect,
        array $node,
        array $families,
        OnePiecePopulation $population,
        OnePieceLeaderConditions $leader,
    ): array {
        $verb = $node['verb'] ?? null;
        if ('play' === $verb) {
            return ['play', null, null];
        }
        if ('activate' === $verb) {
            $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
            foreach (OnePieceEffectNodes::effects($artifact) as [$section, $other]) {
                $windows = OnePieceEffectNodes::timing($other)['windows'];
                $opened = \in_array($target['window'] ?? null, $windows, true);
                if ('text' === $section && $other !== $effect && $opened) {
                    $inner = $this->genre($number, $artifact, $other, $families, $population, $leader);

                    return [$inner[0], 'activate', [$other, $inner[1]]];
                }
            }

            return [null, null, null];
        }
        if ('add' === $verb && 'life_zone' === OnePieceEffectNodes::zone($node, 'to')
            && \in_array(self::owner($node, 'to'), ['your', null], true)) {
            return ['life', null, null];
        }
        foreach ($families[$number . '|' . ($effect['id'] ?? '') . '|' . ($node['id'] ?? '')] ?? [] as $family) {
            if ('removal' === self::FAMILIES[$family]) {
                $row = $this->rows->row($population, $leader, $family, $number, ['section' => 'trigger',
                    'effect' => $effect], $node);
                if (null !== OnePieceEffectRemovalKpi::excluded($row)) {
                    continue;
                }
            }

            return [self::FAMILIES[$family], null, null];
        }

        return [null, null, null];
    }

    /** @param array<string, mixed> $node */
    private static function owner(array $node, string $key): ?string
    {
        $zone = \is_array($node[$key] ?? null) ? $node[$key] : [];

        return \is_string($zone['owner'] ?? null) ? $zone['owner'] : null;
    }

    /**
     * Every node the index ranges, keyed `card|effect|node`, with its families.
     *
     * @return array<string, list<string>>
     */
    private function families(OnePieceCompiledDeck $deck): array
    {
        $map = [];
        foreach (array_keys(self::FAMILIES) as $family) {
            foreach ($deck->entries($family) as $entry) {
                foreach ((array) ($entry['nodes'] ?? []) as $named) {
                    $key = (string) $entry['card'] . '|' . (string) ($entry['effect'] ?? '') . '|'
                        . (string) ($named['id'] ?? '');
                    $map[$key][] = $family;
                }
            }
        }

        return $map;
    }
}
