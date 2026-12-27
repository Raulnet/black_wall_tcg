<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

/**
 * The combos of a stored synthesis as the API serves them (cyberpunk E15/3.3): one opponent and one position at a time,
 * the campaign itself without their rows. It computes nothing, and changes none of their numbers.
 */
final class CampaignCombos
{
    public const array POSITIONS = ['first', 'second'];

    /**
     * @param array<string, mixed> $synthesis
     *
     * @return array<string, mixed>|null `null` when it did not count its combos
     *
     * @throws \OutOfBoundsException the campaign did not play this signature
     */
    public static function at(array $synthesis, string $signature, string $position): ?array
    {
        foreach ($synthesis['opponents'] as $opponent) {
            if ($signature === $opponent['signature']) {
                return $opponent[$position]['combos'] ?? null;
            }
        }

        throw new \OutOfBoundsException(\sprintf(
            'Cette campagne n\'a pas joué la signature « %s » ; elle a joué : %s.',
            $signature,
            implode(', ', array_column($synthesis['opponents'], 'signature')),
        ));
    }

    /**
     * @param array<string, mixed> $synthesis
     *
     * @return array<string, mixed> the synthesis, its combos reduced to their limit and their points
     */
    public static function without(array $synthesis): array
    {
        foreach (array_keys($synthesis['opponents']) as $rank) {
            foreach (self::POSITIONS as $position) {
                foreach (SynthesisCombos::SEATS as $seat) {
                    unset($synthesis['opponents'][$rank][$position]['combos'][$seat]);
                }
            }
        }

        return $synthesis;
    }
}
