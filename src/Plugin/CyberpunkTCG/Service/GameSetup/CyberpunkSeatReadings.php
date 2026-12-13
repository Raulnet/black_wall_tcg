<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * Three readings of the projection the state does not write — cyberpunk E9/4.2, readings 5, 9 and 16, derived at each
 * reading and never stored.
 *
 * <a id="lectures"></a>
 * - **`costs`** — the €$ each card of a hand asks to be played now, `[{id, cost}]` in hand order: its printed cost
 *   changed by the cost changes in force (11.1.2.1, [the price of an offer](CyberpunkOfferPrices.php#le-prix)),
 *   `null` for a card with a null cost (3.11.2). **The hand of the seat reading only**: a cost would tell a card the
 *   seat does not see (5.4.4); both hands without a seat;
 * - **`cards`** — what « Info » shows of every corpus card the seat sees in the state it is served, by the slug the
 *   state names (`card`): `{name, text, keywords, keywordDefinitions, ram}` — its printed name, the text of each line
 *   of its CardAst in order, the keywords those lines carry (their identifiers, the list the screen reads), the same
 *   keywords each with its name, its definition and its rule (`{id, name, definition, rule}`, in the order of
 *   `keywords`, [a keyword](CyberpunkKeywordRules.php#un-mot-clef), E9/4.4, ADR 0788), its RAM `{color, amount}` or
 *   `null` (3.20.1). A card served by its place has no slug, so nothing of it is read here;
 * - **`result`** — `null` while the game goes on, otherwise `{winner, cause, rule}`: the state's result and the rule
 *   of its end (`GameEnd::rule()`, the rule `/action` cites in its `422 game_over`).
 */
final class CyberpunkSeatReadings
{
    /**
     * @param array<string, mixed> $served the state as the seat is served it (masked for a seat)
     *
     * @return array{costs: list<array{id: string, cost: int|null}>, cards: array<string, array<string, mixed>>,
     *     result: array{winner: int|null, cause: string, rule: string}|null}
     */
    public static function of(GameState $state, ?int $viewer, array $served, CyberpunkCards $cards): array
    {
        $prices = new CyberpunkOfferPrices($cards->reader(), $cards->abilities());
        $costs = [];
        foreach ($state->seats as $seat) {
            if (null !== $viewer && $viewer !== $seat->seat) {
                continue;
            }
            foreach ($seat->cards(ZoneKind::Hand) as $card) {
                $costs[] = ['id' => $card->id, 'cost' => $prices->ofHand($state, $seat->seat, $card->id)];
            }
        }
        $result = $state->result;

        return [
            'costs' => $costs,
            'cards' => self::cards($served, $cards),
            'result' => null === $result ? null : [...$result->toArray(), 'rule' => $result->cause->rule()],
        ];
    }

    /**
     * @param array<string, mixed> $served
     *
     * @return array<string, array<string, mixed>>
     */
    private static function cards(array $served, CyberpunkCards $cards): array
    {
        $info = [];
        foreach ((array) ($served['seats'] ?? []) as $seat) {
            foreach (ZoneKind::cardZones() as $zone) {
                foreach ((array) ($seat['zones'][$zone->value] ?? []) as $card) {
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
    private static function card(string $slug, CyberpunkCards $cards): array
    {
        $printed = $cards->corpus()->card($slug);
        $lines = $cards->abilities()->abilities($slug)->lines;
        $ram = $printed->ram();
        $keywords = [];
        foreach ($lines as $line) {
            $keywords = [...$keywords, ...$line->keywords];
        }

        $keywords = array_values(array_unique($keywords));

        return [
            'name' => $printed->displayName(),
            'text' => array_map(static fn (AbilityLine $line): string => $line->text, $lines),
            'keywords' => $keywords,
            'keywordDefinitions' => array_map($cards->keywords()->of(...), $keywords),
            'ram' => null === $ram ? null : ['color' => $ram->color->value, 'amount' => $ram->amount],
        ];
    }
}
