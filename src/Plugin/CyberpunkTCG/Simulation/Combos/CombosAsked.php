<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Combos;

use App\Plugin\CyberpunkTCG\Deck\Interaction\Report\CyberpunkCorpusPopulations;
use App\Plugin\CyberpunkTCG\Simulation\Values\DeclaredValues;

/**
 * What the engine needs to count the combos of a campaign and does not have (cyberpunk E15/3.3,
 * `document/engine/http.md#campaign`): the links between the cards of its lists, how many suites it keeps, and the scale
 * of a value — the points of each reading and what the rule gives turn by turn, read from
 * `Resources/Values/values.json`.
 */
final readonly class CombosAsked
{
    /**
     * The suites kept by seat, family and length when the settings say nothing (`document/engine/combos.md#limite`): the
     * number of every campaign stored before `combos.limit` was a setting, so that each replays to the byte.
     */
    public const int LIMIT = 100;

    /** A reading of `values.json` => its name in `points`. */
    private const array NAMES = [
        'eddies' => 'eddies',
        'cardsReceived' => 'cards',
        'attackPower' => 'power',
        'gigs' => 'gigs',
    ];

    public function __construct(
        private CyberpunkCorpusPopulations $corpus,
        private CardLinks $links,
        private DeclaredValues $values,
    ) {
    }

    /** @param array<string, mixed> $settings the settings a campaign copied (`document/engine/native-config.md#clefs`) */
    public static function limit(array $settings): int
    {
        return (int) ($settings['combos']['limit'] ?? self::LIMIT);
    }

    /**
     * @param list<string> $lists the texts of every list of the campaign
     *
     * @return array{limit: int, links: list<array{string, string}>, readings: array<string, array{points: int, lines: list<array<string, int|string>>}>}
     */
    public function of(array $lists, int $limit): array
    {
        $cards = [];
        foreach ($lists as $list) {
            $cards += $this->corpus->played($list);
        }

        return ['limit' => $limit, 'links' => $this->links->between($cards), 'readings' => $this->readings()];
    }

    /** @return array<string, array{points: int, lines: list<array<string, int|string>>}> in the order of `points` */
    private function readings(): array
    {
        $readings = array_fill_keys(array_values(self::NAMES), null);
        foreach ($this->values->all() as $value) {
            if (null !== $value->points) {
                $readings[self::NAMES[$value->reading]] = ['points' => $value->points, 'lines' => $value->lines()];
            }
        }

        return array_filter($readings);
    }
}
