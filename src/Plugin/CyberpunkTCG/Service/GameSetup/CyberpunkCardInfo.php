<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/**
 * `projection.cards` — what « Info » shows of every corpus card a seat sees ([the reading](CyberpunkSeatReadings.php#lectures)),
 * read from the state as that seat is served it, whichever engine masked it (cyberpunk E12/4.2). A die has no `card`.
 */
final class CyberpunkCardInfo
{
    /**
     * @param array<string, mixed> $served
     *
     * @return array<string, array<string, mixed>>
     */
    public static function of(array $served, CyberpunkPrintedCards $cards): array
    {
        $info = [];
        foreach ((array) ($served['seats'] ?? []) as $seat) {
            foreach ((array) $seat['zones'] as $pieces) {
                foreach ((array) $pieces as $card) {
                    $slug = $card['card'] ?? null;
                    if (\is_string($slug) && !isset($info[$slug])) {
                        $info[$slug] = self::card($slug, $cards);
                    }
                }
            }
        }
        ksort($info, SORT_STRING);

        return $info;
    }

    /** @return array<string, mixed> */
    private static function card(string $slug, CyberpunkPrintedCards $cards): array
    {
        $lines = $cards->lines($slug);
        $ram = $cards->ram($slug);
        $keywords = array_values(array_unique(array_merge(...array_column($lines, 'keywords'))));

        return [
            'name' => $cards->displayName($slug),
            'text' => array_column($lines, 'text'),
            'keywords' => $keywords,
            'keywordDefinitions' => array_map($cards->keywords()->of(...), $keywords),
            'ram' => null === $ram ? null : ['color' => $ram->color->value, 'amount' => $ram->amount],
        ];
    }
}
