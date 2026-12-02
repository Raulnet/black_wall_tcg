<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step\DraftRank;

/**
 * ONE rank of the probe of one-piece E5/5.5, written whole for the fiche's relevé (`GameSessionOnePieceHumanGamesTest
 * #un-rang`): its fact, the moves each reader is served and whether `partial`, and the two states where they differ —
 * each key of the state's array whose value is not the same before and after.
 */
final class OnePieceHumanRank
{
    public static function write(DraftRank $rank, string $path): void
    {
        $served = [];
        foreach (['seat 0' => 0, 'seat 1' => 1, 'spectator' => null] as $reader => $seat) {
            $served[$reader] = $rank->read()->served(new StepNames($seat));
        }
        $data = [
            'at' => $rank->at,
            'fact' => null === $rank->fact ? null : (array) $rank->fact,
            'partial' => $rank->read()->partial,
            'served' => $served,
            'difference' => self::difference($rank->before->toArray(), $rank->after->toArray()),
        ];
        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n");
    }

    /**
     * @param array<mixed> $before
     * @param array<mixed> $after
     *
     * @return array<string, mixed> each path whose value differs: `[before, after]`, descended into maps
     */
    private static function difference(array $before, array $after, string $at = ''): array
    {
        $out = [];
        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $key) {
            [$one, $other] = [$before[$key] ?? null, $after[$key] ?? null];
            if ($one === $other) {
                continue;
            }
            $path = '' === $at ? (string) $key : $at . '.' . $key;
            $out += is_array($one) && is_array($other) && (!array_is_list($one) || count($one) === count($other))
                ? self::difference($one, $other, $path) : [$path => [$one, $other]];
        }

        return $out;
    }
}
