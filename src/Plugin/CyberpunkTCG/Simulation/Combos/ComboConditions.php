<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Combos;

use App\Plugin\CyberpunkTCG\Native\CyberpunkSearchSettings;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCpuBehaviour;

/**
 * How the games of a campaign were played, seen from one of its seats: what must be the same for two lines of a combo to
 * be added, beside the signature they face and their position (`document/engine/combos.md#additionner`).
 *
 * **Seen from a seat** (`own`, `rival`), so that a deck studied by one campaign and faced in another is told the same way.
 *
 * @phpstan-type Conditions array{behaviours: array{own: string, rival: string},
 *     variants: list<array{own: string|null, rival: string|null, first: string|null}>,
 *     search: array{playouts: int, exploration: float}|null}
 */
final class ComboConditions
{
    private const int LENGTH = 12;

    /**
     * @param array<string, mixed>      $configuration of the campaign
     * @param array<string, mixed>|null $settings      those it copied
     * @param string                    $seat          `deck` or `opponent`
     *
     * @return Conditions
     */
    public static function of(array $configuration, ?array $settings, string $seat): array
    {
        $rival = 'deck' === $seat ? 'opponent' : 'deck';
        $sides = [$seat => 'own', $rival => 'rival'];
        $variants = array_map(static fn (array $variant): array => [
            'own' => $variant[$seat.'Hand'],
            'rival' => $variant[$rival.'Hand'],
            'first' => null === $variant['first'] ? null : $sides[$variant['first']],
        ], $configuration['variants']);
        sort($variants);
        $searches = \in_array(CyberpunkCpuBehaviour::Mcts->value, $configuration['behaviours'], true);

        return [
            'behaviours' => [
                'own' => $configuration['behaviours'][$seat],
                'rival' => $configuration['behaviours'][$rival],
            ],
            'variants' => $variants,
            'search' => $searches
                ? CyberpunkSearchSettings::of($settings ?? [], CyberpunkSearchSettings::CAMPAIGN)
                : null,
        ];
    }

    /**
     * The same for two campaigns exactly when these conditions and the scale of the values are.
     *
     * @param Conditions         $conditions
     * @param array<string, int> $points     the scale the synthesis publishes
     */
    public static function id(array $conditions, array $points): string
    {
        ksort($points);
        $said = json_encode(
            [...$conditions, 'points' => $points],
            \JSON_THROW_ON_ERROR | \JSON_PRESERVE_ZERO_FRACTION,
        );

        return substr(hash('sha256', $said), 0, self::LENGTH);
    }
}
