<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;

/** Campaigns the library is derived from: what a test needs of their configuration and of their synthesis. */
final class LibrarySyntheses
{
    private const string DOCUMENT = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/document/';

    private const array CONFIGURATION = [
        'format' => '1.0',
        'deck' => 'yyr_river',
        'opponents' => ['lists' => ['hanako_control_bbg']],
        'behaviours' => ['deck' => 'mcts', 'opponent' => 'mcts'],
        'seeds' => 1,
        'variants' => [['deckHand' => null, 'opponentHand' => null, 'first' => 'deck']],
        'synthesis' => ['combos', 'starts', 'counters'],
        'threads' => 1,
    ];

    /**
     * @param array<string, mixed> $synthesis
     * @param array<string, mixed> $change    of its configuration
     */
    public static function campaign(
        array $synthesis,
        int $seed = 1,
        array $change = [],
        ?string $scenario = null,
        ?Game $game = null,
    ): SimulationCampaign {
        $campaign = new SimulationCampaign($game ?? new Game(), $change + self::CONFIGURATION, $seed, $scenario);

        return $campaign
            ->setSettings(['search' => ['campaignPlayouts' => 200, 'exploration' => 1.5, 'playouts' => 1000]])
            ->setSynthesis($synthesis);
    }

    /**
     * One matchup, played at one position.
     *
     * @param array<string, mixed> $deck     what the studied seat has: `chains`, `counters`
     * @param array<string, mixed> $opponent the same for the other
     *
     * @return array<string, mixed>
     */
    public static function of(array $deck, array $opponent = [], int $limit = 100): array
    {
        $none = ['chains' => ['suites' => [], 'starts' => []]];

        return ['format' => '3.5', 'opponents' => [[
            'signature' => 'bbg',
            'lists' => ['hanako_control_bbg'],
            'first' => ['games' => 2, 'combos' => [
                'limit' => $limit, 'deck' => $deck + $none, 'opponent' => $opponent + $none,
            ]],
            'second' => ['games' => 0],
        ]]];
    }

    /**
     * A chain, its links read from their text: `1>0:equipped`.
     *
     * @return array<string, mixed>
     */
    public static function chain(string $cards, string $links, int $value = 5, int $games = 1): array
    {
        return [
            'cards' => explode(' ', $cards), 'links' => self::links($links), 'games' => $games,
            'value' => ['total' => $value, 'inWins' => 0],
        ];
    }

    /** @return list<array{from: int, to: int, form: string}> */
    public static function links(string $text): array
    {
        return array_map(static function (string $link): array {
            [$from, $to, $form] = preg_split('/[>:]/', $link) ?: [];

            return ['from' => (int) $from, 'to' => (int) $to, 'form' => $form];
        }, explode(' ', $text));
    }

    /** @return array<string, mixed> a JSON file of `document/` */
    public static function document(string $file): array
    {
        return json_decode((string) file_get_contents(self::DOCUMENT.$file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
