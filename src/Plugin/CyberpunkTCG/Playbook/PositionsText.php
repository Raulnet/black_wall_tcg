<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;

/**
 * The answers of a playbook that are filed by matchup, then for all the opponents, as its file holds them: one row a
 * line for the keys that say many, so that a diff shows what moves.
 */
final class PositionsText
{
    /**
     * @param array<string, mixed>   $part has `matchups` and `generalist`
     * @param non-empty-list<string> $many the keys of an answer whose rows have a line each
     *
     * @return string these two keys, without the braces around
     */
    public static function of(array $part, array $many): string
    {
        $rows = array_map(static fn (array $row): string => \sprintf(
            '    {"signature": %s, %s}',
            self::json($row['signature']),
            self::positions($row, $many),
        ), $part['matchups']);

        return \sprintf(
            "\"matchups\": [\n%s\n  ], \"generalist\": {%s}",
            implode(",\n", $rows),
            self::positions($part['generalist'], $many),
        );
    }

    /** @param list<array<string, mixed>> $rows */
    public static function rows(array $rows, string $margin = '    '): string
    {
        $line = static fn (array $row): string => $margin.'  '.self::json($row);

        return [] === $rows ? '[]' : "[\n".implode(",\n", array_map($line, $rows))."\n".$margin.']';
    }

    public static function json(mixed $value): string
    {
        return json_encode($value, LibraryCampaign::COMPACT);
    }

    /**
     * @param array<string, mixed>   $of   a matchup, or all of them
     * @param non-empty-list<string> $many
     */
    private static function positions(array $of, array $many): string
    {
        return implode(', ', array_map(static function (string $position) use ($of, $many): string {
            $keys = [];
            foreach ($of[$position] as $key => $value) {
                $text = \in_array($key, $many, true) ? self::rows($value) : self::json($value);
                $keys[] = \sprintf('"%s": %s', $key, $text);
            }

            return \sprintf('"%s": {%s}', $position, implode(', ', $keys));
        }, CampaignCombos::POSITIONS));
    }
}
