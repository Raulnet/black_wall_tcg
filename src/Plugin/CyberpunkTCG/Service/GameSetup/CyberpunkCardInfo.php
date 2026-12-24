<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/**
 * `projection.cards` — what « Info » shows of every corpus card a seat sees ([the reading](#lectures)),
 * read from the state as that seat is served it (cyberpunk E12/4.2). A die has no `card`.
 *
 * <a id="lectures"></a>
 * By the slug the state names (`card`): `{name, text, keywords, keywordDefinitions, ram}` — the printed name, the text of
 * each line of its CardAst in order, the keywords those lines carry (their identifiers), the same keywords each with its
 * name, its definition and its rule (`{id, name, definition, rule}`,
 * [a keyword](CyberpunkKeywordRules.php#un-mot-clef), ADR 0788), its RAM `{color, amount}` or `null` (3.20.1). A card
 * served by its place has no slug, so nothing of it is read here.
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
