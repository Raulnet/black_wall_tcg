<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Combos;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkCardInteractions;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionDemand;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionIndex;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionProvision;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionSide;

/**
 * The links between cards that make a combo (cyberpunk E15/3.3, ADR 0915): two cards are linked when one provides a key
 * the other demands. **Read on the two cards alone, never in the graph of a deck**, where a third card may widen what a
 * key accepts (`document/engine/combos.md#graphe`). A link has no direction, and a card may be linked to itself.
 */
final readonly class CardLinks
{
    public function __construct(private CyberpunkInteractionIndex $index)
    {
    }

    /**
     * @param array<string, CyberpunkPopulationCard> $cards by slug
     *
     * @return list<array{string, string}> each pair once, its slugs in order, the pairs in order
     */
    public function between(array $cards): array
    {
        ksort($cards, \SORT_STRING);
        $read = array_map($this->index->of(...), $cards);
        $links = [];
        foreach (array_keys($cards) as $rank => $one) {
            foreach (\array_slice(array_keys($cards), $rank) as $other) {
                if ($this->feeds($cards[$one], $read[$one], $read[$other])
                    || $this->feeds($cards[$other], $read[$other], $read[$one])) {
                    $links[] = [(string) $one, (string) $other];
                }
            }
        }

        return $links;
    }

    /** Whether the first card provides a key the second demands. */
    private function feeds(
        CyberpunkPopulationCard $provider,
        CyberpunkCardInteractions $provides,
        CyberpunkCardInteractions $asks,
    ): bool {
        foreach ($asks->demands as $demand) {
            if ($this->index->vocabulary()->isRival($demand->key) || $this->isItsOwn($demand)) {
                continue;
            }
            foreach ($provides->provisions as $provision) {
                if ($provision->key === $demand->key && self::reaches($provider, $provision, $demand)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** A demand on the card itself that no rule feeds links nothing (ADR 0600). */
    private function isItsOwn(CyberpunkInteractionDemand $demand): bool
    {
        return CyberpunkInteractionSide::Self === $demand->side
            && [] === $this->index->vocabulary()->rules($demand->key);
    }

    /** A text always does, except on the rival; a printed characteristic, only from a type THIS demand names. */
    private static function reaches(
        CyberpunkPopulationCard $provider,
        CyberpunkInteractionProvision $provision,
        CyberpunkInteractionDemand $demand,
    ): bool {
        return !$provision->toRival && (
            CyberpunkInteractionProvision::CHARACTERISTIC !== $provision->by
            || [] === $demand->accepts
            || \in_array(mb_strtolower($provider->type), $demand->accepts, true)
        );
    }
}
