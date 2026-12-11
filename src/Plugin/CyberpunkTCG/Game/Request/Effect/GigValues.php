<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * The values a filter's `reference` names — cyberpunk E8/2.14, the one form the corpus prints that needs no antecedent:
 * « cost equal to any friendly Gig values » (Hanako Arasaka: In a Gilded Cage) — the values of the Gigs of a side
 * (6.3), a card's cost equal to ANY of them. A reference to an antecedent (« that Gig's value ») is not read.
 */
final class GigValues
{
    /**
     * The Gigs a reference names, `null` when it is not that form.
     *
     * @return array<string, mixed>|null
     */
    public static function reference(mixed $reference): ?array
    {
        if (!\is_array($reference) || 'value' !== ($reference['property'] ?? null)) {
            return null;
        }
        $of = $reference['of'] ?? null;
        if (!\is_array($of) || ['gig'] !== ($of['types'] ?? null) || isset($of['ref'])) {
            return null;
        }
        if (!\in_array($of['quantifier'] ?? null, ['any', 'a'], true)) {
            return null;
        }
        $fields = [];
        foreach ($of as $key => $value) {
            $fields[(string) $key] = $value;
        }

        return $fields;
    }

    /**
     * The values of the Gigs of the side the node names, seen from the effect's controller (6.8: a Gig area's dice).
     *
     * @param array<string, mixed> $of
     *
     * @return list<int>
     */
    public static function of(GameState $state, int $controller, array $of): array
    {
        $seats = match ($of['allegiance'] ?? null) {
            'friendly' => [$controller],
            'rival' => [1 - $controller],
            default => [$controller, 1 - $controller],
        };
        $values = [];
        foreach ($seats as $seat) {
            foreach ($state->seat($seat)->dice(ZoneKind::Gig) as $die) {
                $values[] = $die->value;
            }
        }

        return $values;
    }
}
