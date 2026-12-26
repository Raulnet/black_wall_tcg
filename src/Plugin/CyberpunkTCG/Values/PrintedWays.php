<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Values;

/**
 * The ways to use a card its printed fields give, before any text (cyberpunk E16/2.2): play it from the hand, sell it,
 * call a Legend, play a Legend by {Go Solo}. The rules behind each are in `document/values/README.md#conversions`.
 */
final class PrintedWays
{
    /**
     * @param array<string, mixed>       $printed the printed fields of the export
     * @param list<array<string, mixed>> $lines   the lines of its CardAst
     *
     * @return list<CardStep>
     */
    public static function of(array $printed, array $lines): array
    {
        $type = strtolower($printed['card_type']);
        $keywords = array_merge(...array_column($lines, 'keywords'));
        $ways = match (true) {
            'legend' !== $type => $printed['is_eddiable'] ? ['played', 'sold'] : ['played'],
            \in_array('go_solo', $keywords, true) => ['called', 'solo'],
            default => ['called'],
        };
        $power = (int) $printed['power'];
        $facts = [
            'card' => [$type],
            'sell_tag' => [$printed['is_eddiable'] ? 'yes' : 'no'],
            'attack_gigs' => $power > 0 ? [(string) (intdiv($power, 10) + 1)] : [],
        ];

        return array_map(static fn (string $way): CardStep => new CardStep(
            null,
            $printed['name'],
            ['part' => [$way]] + $facts,
            ['printedCost' => $printed['cost'], 'printedPower' => $printed['power']],
            ['kind' => $way],
            [],
            ['attacks' => self::attacks('solo' === $way || \in_array('adrenaline', $keywords, true), $lines)],
        ), $ways);
    }

    /**
     * When a card played this turn can attack, read from its keywords and from what its own lines permit or forbid.
     *
     * @param list<array<string, mixed>> $lines
     *
     * @return array{from: string, thisTurnIf?: string, when?: list<array{kind: string, text: string}>}
     */
    private static function attacks(bool $noLag, array $lines): array
    {
        $entry = ['from' => $noLag ? 'this_turn' : 'next_turn'];
        foreach ($lines as $line) {
            foreach ('persistent' === $line['genre'] ? $line['ability']['effects'] ?? [] : [] as $node) {
                if ('attack' !== ($node['verb'] ?? null) || 'this' !== ($node['actor']['ref'] ?? null)) {
                    continue;
                }
                $modality = $node['modality'] ?? null;
                $condition = $node['condition'] ?? null;
                if ('cannot' === $modality) {
                    $entry = null === $condition ? ['from' => 'never'] : ['when' => [self::kept($condition)]] + $entry;
                }
                if ('can' === $modality && 'turn_played' === ($node['duration'] ?? null)) {
                    $entry = null === $condition
                        ? ['from' => 'this_turn']
                        : ['thisTurnIf' => $condition['text']] + $entry;
                }
            }
        }

        return $entry;
    }

    /**
     * « can't attack unless X » reads « it attacks if X »; « can't attack if X » reads « unless X ».
     *
     * @param array<string, mixed> $condition
     *
     * @return array{kind: string, text: string}
     */
    private static function kept(array $condition): array
    {
        return ['kind' => ($condition['negated'] ?? false) ? 'condition' : 'unless', 'text' => $condition['text']];
    }
}
