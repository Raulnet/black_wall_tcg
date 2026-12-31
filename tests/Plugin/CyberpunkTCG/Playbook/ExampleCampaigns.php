<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Playbook\DeckPlaybook;
use App\Plugin\CyberpunkTCG\Playbook\PlaybookGuard;

/**
 * The examples of the contract put the plans of made up campaigns in the playbook of the short campaign of E17
 * (`document/playbook/README.md#exemple-plan`): here is that playbook had it been derived from them too, which is
 * what its guard reads (cyberpunk E18/3.1).
 */
final class ExampleCampaigns
{
    /**
     * @param array<string, mixed> $book    a playbook with plans, with hands or not
     * @param array<string, mixed> $library the one of the short campaign
     *
     * @return array<string, string> what the guard says, once the campaigns of the plans and the hands are cited
     */
    public static function faults(array $book, array $library): array
    {
        $known = $library['campaigns'][0];
        foreach (['plans', 'hands'] as $part) {
            foreach ($book[$part]['matchups'] ?? [] as $rank => $matchup) {
                foreach (['first', 'second'] as $position) {
                    $of = $matchup[$position];
                    $left = array_intersect_key($of['kept'] ?? $of, ['games' => 0, 'wins' => 0]);
                    foreach ($of['campaigns'] ?? [] as $id) {
                        $cited = &$book['matchups'][$rank][$position]['campaigns'];
                        if (!\in_array($id, array_column($cited, 'id'), true)) {
                            $cited[] = ['id' => $id] + $left;
                            $left = ['games' => 0, 'wins' => 0];
                        }
                        unset($cited);
                        if (!\in_array($id, array_column($library['campaigns'], 'id'), true)) {
                            $library['campaigns'][] = ['id' => $id] + $known;
                        }
                    }
                }
            }
        }
        $book['fingerprint'] = DeckPlaybook::fingerprint($book);

        return iterator_to_array(PlaybookGuard::violations($book, $library));
    }
}
