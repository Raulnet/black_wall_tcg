<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

use App\Core\Math\Hypergeometric;

/**
 * The targets of a search — one-piece E3/2.9, `effect_search_targets`, documented in
 * `document/deck-analyse/kpi-search.md#effect-search-targets`.
 *
 * Every row of the index family `deck_search` (an effect looks at or reveals cards of the deck, 11.3.1) is a SITE.
 * {@see OnePieceSearchSelection} reads what it looks at and what it takes; {@see OnePieceCardDescription} counts the
 * cards of the deck that answer the description. With `pool` the deck WITHOUT the searching card — it is on the field
 * or resolving when its effect looks (4.7.1), the Leader is never in the deck — and `k` the copies of the pool that
 * answer, `p_none = C(pool − k, n) / C(pool, n)` is the probability that none of the `n` cards looked at answers:
 * the deck is shuffled and secret (3.2.2, 3.2.4), so the top `n` cards of the pool are a draw without replacement.
 * The hand, the Life and the cards already drawn are not removed from the pool (`limits.md#cible-de-recherche`).
 */
final class OnePieceSearchTargetKpi
{
    public const ID = 'effect_search_targets';
    public const FAMILIES = ['deck_search'];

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
        $rows = $this->rows->rows($deck, $population, $leader, self::FAMILIES);
        $modifiers = OnePieceSelfModifiers::of($deck, $population, $leader);
        $sites = array_map(fn (OnePieceEffectRow $row): array => $this->site($row, $population, $modifiers), $rows);
        $unread = [];
        foreach ($sites as $site) {
            if (null !== $site['reason']) {
                $unread[] = ['effect' => $site['effect'], 'node' => $site['node'], 'number' => $site['number'],
                    'reason' => $site['reason']];
            }
        }

        return [
            'copies' => $this->rows->copies($rows),
            'leader' => array_values(array_filter($sites, static fn (array $s): bool => $s['leader'])),
            'modified_values' => $modifiers->payload(),
            'population' => $population->size(),
            'sites' => array_values(array_filter($sites, static fn (array $s): bool => !$s['leader'])),
            'status' => 'measured',
            'unread' => $deck->unreadList(),
            'unread_descriptions' => $unread,
        ];
    }

    /**
     * The cards of the deck that answer one of the descriptions, other than `$self`'s own copy in play.
     *
     * @param list<array<string, mixed>> $descriptions
     *
     * @return list<array{copies: int, number: string}>
     */
    public static function answering(
        array $descriptions,
        OnePiecePopulation $population,
        string $self,
        ?OnePieceSelfModifiers $modifiers = null,
    ): array {
        $cards = [];
        foreach ($population->cards as $card) {
            foreach ($descriptions as $description) {
                if (OnePieceCardDescription::matches($description, $card, $self, $modifiers)) {
                    $cards[] = ['copies' => $card->copies, 'number' => $card->number];
                    break;
                }
            }
        }

        return $cards;
    }

    /** @return array<string, mixed> */
    private function site(
        OnePieceEffectRow $row,
        OnePiecePopulation $population,
        OnePieceSelfModifiers $modifiers,
    ): array {
        $selection = OnePieceSearchSelection::of($row->effect, $row->node);
        $reason = $selection['reason'];
        foreach ($selection['descriptions'] as $description) {
            $reason ??= OnePieceCardDescription::unread($description);
        }
        $pool = $population->size() - ($row->leader ? 0 : 1);
        $site = $row->describe() + [
            'copies' => $row->copies,
            'descriptions' => array_map(
                static fn (array $d): array => OnePieceCardDescription::summary($d),
                $selection['descriptions'],
            ),
            'leader' => $row->leader,
            'looked' => $selection['looked'],
            'matches' => null,
            'matching' => [],
            'number' => $row->card,
            'p_none' => null,
            'pool' => $pool,
            'reason' => $reason,
            'selection' => $selection['selection'],
        ];
        if (null === $reason && null !== $selection['looked']) {
            $matching = self::answering($selection['descriptions'], $population, $row->card, $modifiers);
            $matches = array_sum(array_column($matching, 'copies'));
            $matches -= !$row->leader && \in_array($row->card, array_column($matching, 'number'), true) ? 1 : 0;
            $site['matching'] = $matching;
            $site['matches'] = $matches;
            $site['p_none'] = $this->hypergeometric->none($pool, $matches, min($selection['looked'], $pool));
        }
        ksort($site, \SORT_STRING);

        return $site;
    }
}
