<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values\Study;

/**
 * One campaign of the study of the values: its synthesis reduced to what the curves read, and its fingerprints.
 */
final readonly class StudyCampaign
{
    private const int FLAGS = \JSON_THROW_ON_ERROR | \JSON_PRESERVE_ZERO_FRACTION;

    /**
     * @param array<string, mixed> $synthesis its opponents carry their signature, their lists and their values only
     * @param string $fingerprint SHA-256 of the synthesis as the database stores it
     * @param string $countsFingerprint the same without the values and in the `1.0` format: what the engine of the
     *                                  first study wrote of the same games
     */
    private function __construct(
        public string $deck,
        public int $seed,
        public int $games,
        public array $synthesis,
        public string $fingerprint,
        public string $countsFingerprint,
    ) {
    }

    /** @param array<string, mixed> $synthesis one that carries its values */
    public static function of(string $deck, int $seed, array $synthesis): self
    {
        $counts = $synthesis;
        $counts['format'] = '1.0';
        $kept = [];
        foreach ($synthesis['opponents'] as $rank => $opponent) {
            unset($counts['opponents'][$rank]['values']);
            $kept[] = array_intersect_key($opponent, ['signature' => true, 'lists' => true, 'values' => true]);
        }

        return new self(
            $deck,
            $seed,
            $synthesis['games'],
            ['opponents' => $kept],
            hash('sha256', json_encode($synthesis, self::FLAGS)),
            hash('sha256', json_encode($counts, self::FLAGS)),
        );
    }
}
